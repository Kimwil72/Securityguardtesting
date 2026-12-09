<?php
require __DIR__ . '/_layout.php';

$ip = $_SERVER['REMOTE_ADDR'] ?? '';
$err = '';
db()->prepare('DELETE FROM login_attempts WHERE ts < ?')->execute([time() - 900]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $q = db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip=?');
    $q->execute([$ip]);
    if ($q->fetchColumn() >= 5) {
        $err = 'Too many failed attempts. Try again in 15 minutes.';
    } else {
        $u = db()->prepare('SELECT * FROM users WHERE username=? COLLATE NOCASE AND active=1');
        $u->execute([trim((string)($_POST['username'] ?? ''))]);
        $user = $u->fetch();
        if ($user && password_verify((string)($_POST['password'] ?? ''), $user['pass_hash'])) {
            session_regenerate_id(true);
            $_SESSION['uid'] = (int)$user['id'];
            $_SESSION['ver'] = (int)$user['ver'];
            $_SESSION['seen'] = time();
            db()->prepare('UPDATE users SET last_login=? WHERE id=?')->execute([now(), $user['id']]);
            db()->prepare('DELETE FROM login_attempts WHERE ip=?')->execute([$ip]);
            header('Location: index.php');
            exit;
        }
        db()->prepare('INSERT INTO login_attempts(ip, ts) VALUES(?, ?)')->execute([$ip, time()]);
        usleep(400000);
        $err = 'Wrong username or password.';
    }
}

admin_head('Sign in'); ?>
<div style="max-width:380px;margin:40px auto">
  <h1>Staff sign in</h1>
  <?php if (isset($_GET['timeout'])): ?><p class="msg">You were signed out after 2 hours of inactivity.</p><?php endif ?>
  <?php if ($err): ?><p class="msg err"><?= e($err) ?></p><?php endif ?>
  <form method="post">
    <?= csrf_field() ?>
    <label for="u">Username</label><input type="text" id="u" name="username" autocomplete="username" required autofocus>
    <label for="p">Password</label><input type="password" id="p" name="password" autocomplete="current-password" required>
    <p><button class="abtn red" style="width:100%;margin-top:16px">Sign in</button></p>
  </form>
</div>
<?php admin_foot();
