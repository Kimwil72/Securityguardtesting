<?php
require __DIR__ . '/_layout.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $u = db()->prepare('SELECT pass_hash FROM users WHERE id=?');
    $u->execute([$_SESSION['uid']]);
    $new = (string)($_POST['new'] ?? '');
    if (!password_verify((string)($_POST['current'] ?? ''), (string)$u->fetchColumn())) flash('Current password is wrong.', true);
    elseif (strlen($new) < 10) flash('New password must be at least 10 characters.', true);
    elseif ($new !== ($_POST['confirm'] ?? '')) flash('New passwords do not match.', true);
    else {
        // Bumping ver signs this account out everywhere else
        db()->prepare('UPDATE users SET pass_hash=?, ver=ver+1 WHERE id=?')->execute([password_hash($new, PASSWORD_DEFAULT), $_SESSION['uid']]);
        $_SESSION['ver'] = (int)($_SESSION['ver'] ?? 0) + 1;
        flash('Password changed.');
    }
    header('Location: password.php');
    exit;
}

admin_head('Change password'); ?>
<div style="max-width:420px">
  <h1>Change password</h1>
  <p>Signed in as <b><?= e(current_user()['username']) ?></b>. Changing your password signs you out on other devices.</p>
  <?= flash() ?>
  <form method="post">
    <?= csrf_field() ?>
    <label for="c">Current password</label><input type="password" id="c" name="current" autocomplete="current-password" required>
    <label for="n">New password (10+ characters)</label><input type="password" id="n" name="new" autocomplete="new-password" minlength="10" required>
    <label for="f">Confirm new password</label><input type="password" id="f" name="confirm" autocomplete="new-password" minlength="10" required>
    <p><button class="abtn red" style="margin-top:16px">Save password</button></p>
  </form>
</div>
<?php admin_foot();
