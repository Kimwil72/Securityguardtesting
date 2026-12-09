<?php
/* One-time setup: creates the admin account. Locks itself once an account exists. */
require __DIR__ . '/inc/bootstrap.php';

$done = (bool)db()->query('SELECT 1 FROM users LIMIT 1')->fetchColumn();
$err = '';

if (!$done && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $user = trim((string)($_POST['username'] ?? ''));
    $pass = (string)($_POST['password'] ?? '');
    if (!preg_match('/^[A-Za-z0-9_.-]{3,40}$/', $user)) $err = 'Username: 3–40 letters, numbers, dots, dashes or underscores.';
    elseif (strlen($pass) < 10) $err = 'Password must be at least 10 characters.';
    elseif ($pass !== ($_POST['confirm'] ?? '')) $err = 'Passwords do not match.';
    else {
        db()->prepare('INSERT INTO users(username, pass_hash, role, created_at) VALUES(?, ?, ?, ?)')->execute([$user, password_hash($pass, PASSWORD_DEFAULT), 'owner', now()]);
        if (isset($_POST['samples'])) seed_samples();
        session_regenerate_id(true);
        $_SESSION['uid'] = (int)db()->lastInsertId() ?: 1;
        $_SESSION['ver'] = 1;
        $_SESSION['seen'] = time();
        header('Location: admin/index.php');
        exit;
    }
}

function seed_samples(): void
{
    /* Imports the articles that were on the old static Gazette, keeping their web addresses. */
    $list = json_decode((string)file_get_contents(__DIR__ . '/inc/gazette-import.json'), true) ?: [];
    $q = db()->prepare("INSERT OR IGNORE INTO articles(slug,title,section,category,summary,body,author,featured,status,published_at,created_at,updated_at) VALUES(?,?,'articles',?,?,?,?,0,'published',?,?,?)");
    foreach ($list as $a) {
        $d = date('Y-m-d H:i:s', strtotime($a['date']));
        $q->execute([$a['slug'], $a['title'], $a['category'], $a['summary'], $a['body'], $a['author'], $d, $d, $d]);
    }
}
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>Setup</title><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;800&display=swap" rel="stylesheet"><link rel="stylesheet" href="assets/style.css"></head><body>
<main class="adm" style="max-width:440px">
<h1>Site setup</h1>
<?php if ($done): ?>
  <p class="msg">Setup is complete. You can delete <b>setup.php</b> from the server.</p>
  <p><a class="abtn" href="admin/login.php">Go to sign in</a></p>
<?php else: ?>
  <p>Create the admin account.</p>
  <?php if ($err): ?><p class="msg err"><?= e($err) ?></p><?php endif ?>
  <form method="post">
    <?= csrf_field() ?>
    <label for="u">Username</label><input type="text" id="u" name="username" required autocomplete="username">
    <label for="p">Password (10+ characters)</label><input type="password" id="p" name="password" minlength="10" required autocomplete="new-password">
    <label for="c">Confirm password</label><input type="password" id="c" name="confirm" minlength="10" required autocomplete="new-password">
    <label style="font-weight:400"><input type="checkbox" name="samples" checked> Import the 4 existing Guardian Gazette articles</label>
    <p><button class="abtn red" style="margin-top:12px">Create account</button></p>
  </form>
<?php endif ?>
</main></body></html>
