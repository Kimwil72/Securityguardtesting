<?php
require __DIR__ . '/_layout.php';
require_owner();

$me = current_user();
$owners = fn() => (int)db()->query("SELECT COUNT(*) FROM users WHERE role='owner' AND active=1")->fetchColumn();
$find = function (int $id) { $q = db()->prepare('SELECT * FROM users WHERE id=?'); $q->execute([$id]); return $q->fetch() ?: null; };
$pwErr = function (string $p, string $c): string {
    if (strlen($p) < 10) return 'Password must be at least 10 characters.';
    if ($p !== $c) return 'Passwords do not match.';
    return '';
};
$errors = [];
$form = ['username' => '', 'name' => '', 'role' => 'editor'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $do = (string)($_POST['do'] ?? '');
    $id = (int)($_POST['id'] ?? 0);

    if ($do === 'add') {
        $form = ['username' => trim((string)($_POST['username'] ?? '')), 'name' => mb_substr(trim((string)($_POST['name'] ?? '')), 0, 100),
                 'role' => ($_POST['role'] ?? '') === 'owner' ? 'owner' : 'editor'];
        $q = db()->prepare('SELECT 1 FROM users WHERE username=? COLLATE NOCASE');
        $q->execute([$form['username']]);
        if (!preg_match('/^[A-Za-z0-9_.-]{3,40}$/', $form['username'])) $errors[] = 'Username: 3–40 letters, numbers, dots, dashes or underscores.';
        elseif ($q->fetchColumn()) $errors[] = 'That username is taken.';
        if ($e = $pwErr((string)($_POST['password'] ?? ''), (string)($_POST['confirm'] ?? ''))) $errors[] = $e;
        if (!$errors) {
            db()->prepare('INSERT INTO users(username, pass_hash, role, name, created_at) VALUES(?,?,?,?,?)')
                ->execute([$form['username'], password_hash((string)$_POST['password'], PASSWORD_DEFAULT), $form['role'], $form['name'], now()]);
            flash('Added ' . $form['username'] . '. Give them the password privately and ask them to change it under Password.');
            header('Location: users.php');
            exit;
        }
    } elseif ($u = $find($id)) {
        $self = (int)$u['id'] === (int)$me['id'];
        $lastOwner = $u['role'] === 'owner' && $u['active'] && $owners() <= 1;
        if ($do === 'save') {
            $role = $self ? $u['role'] : (($_POST['role'] ?? '') === 'owner' ? 'owner' : 'editor');
            $name = mb_substr(trim((string)($_POST['name'] ?? '')), 0, 100);
            if ($role !== $u['role'] && ($self || $lastOwner)) flash('You can’t change your own role or remove the last owner.', true);
            else { db()->prepare('UPDATE users SET name=?, role=? WHERE id=?')->execute([$name, $role, $id]); flash('Saved ' . $u['username'] . '.'); }
        } elseif ($do === 'toggle') {
            if ($self || $lastOwner) flash('You can’t turn off your own account or the last owner.', true);
            else {
                db()->prepare('UPDATE users SET active=?, ver=ver+1 WHERE id=?')->execute([$u['active'] ? 0 : 1, $id]);
                flash($u['username'] . ($u['active'] ? ' is turned off and signed out.' : ' can sign in again.'));
            }
        } elseif ($do === 'reset') {
            if ($e = $pwErr((string)($_POST['password'] ?? ''), (string)($_POST['confirm'] ?? ''))) flash($e, true);
            elseif ($self) flash('Change your own password on the Password page.', true);
            else {
                db()->prepare('UPDATE users SET pass_hash=?, ver=ver+1 WHERE id=?')->execute([password_hash((string)$_POST['password'], PASSWORD_DEFAULT), $id]);
                flash('New password set for ' . $u['username'] . '. They have been signed out.');
            }
        } elseif ($do === 'delete') {
            if ($self || $lastOwner) flash('You can’t delete your own account or the last owner.', true);
            else { db()->prepare('DELETE FROM users WHERE id=?')->execute([$id]); flash('Deleted ' . $u['username'] . '.'); }
        }
        header('Location: users.php' . ($do === 'delete' ? '' : '?id=' . $id));
        exit;
    }
}

$edit = isset($_GET['id']) ? $find((int)$_GET['id']) : null;
$users = db()->query("SELECT * FROM users ORDER BY active DESC, role='owner' DESC, username COLLATE NOCASE")->fetchAll();
$roleName = ['owner' => 'Owner', 'editor' => 'Editor'];

admin_head('Users'); ?>
<h1>Users</h1>
<?= flash() ?>
<p><b>Editors</b> can write and publish articles, manage sponsors and paste ad codes. <b>Owners</b> can also add, turn off and reset other users. Give each person their own login, and turn it off when they no longer need it.</p>

<table>
  <tr><th>Username</th><th>Name</th><th>Role</th><th>Status</th><th>Last sign-in</th><th></th></tr>
  <?php foreach ($users as $u): ?>
  <tr<?= $u['active'] ? '' : ' style="opacity:.55"' ?>>
    <td><b><?= e($u['username']) ?></b><?= (int)$u['id'] === (int)$me['id'] ? ' (you)' : '' ?></td>
    <td><?= e($u['name']) ?></td>
    <td><?= e($roleName[$u['role']] ?? $u['role']) ?></td>
    <td><?= $u['active'] ? 'Active' : 'Turned off' ?></td>
    <td><?= $u['last_login'] ? e(nice_date($u['last_login'])) : 'Never' ?></td>
    <td><a href="users.php?id=<?= (int)$u['id'] ?>">Manage ›</a></td>
  </tr>
  <?php endforeach ?>
</table>

<?php if ($edit): $self = (int)$edit['id'] === (int)$me['id']; ?>
<section style="margin-top:36px;padding:20px;border:1px solid var(--rule)">
  <h2 style="margin-top:0">Manage <?= e($edit['username']) ?></h2>
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="do" value="save"><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>">
    <div class="row">
      <div><label for="en">Full name</label><input type="text" id="en" name="name" value="<?= e($edit['name']) ?>" maxlength="100"></div>
      <div><label for="er">Role</label>
        <select id="er" name="role"<?= $self ? ' disabled' : '' ?>><?php foreach ($roleName as $k => $v): ?><option value="<?= $k ?>"<?= $edit['role'] === $k ? ' selected' : '' ?>><?= $v ?></option><?php endforeach ?></select></div>
    </div>
    <p><button class="abtn red" style="margin-top:12px">Save</button></p>
  </form>
  <?php if (!$self): ?>
  <form method="post" style="margin-top:20px">
    <?= csrf_field() ?><input type="hidden" name="do" value="reset"><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>">
    <div class="row">
      <div><label for="rp">New password (10+ characters)</label><input type="password" id="rp" name="password" minlength="10" autocomplete="new-password" required></div>
      <div><label for="rc">Confirm new password</label><input type="password" id="rc" name="confirm" minlength="10" autocomplete="new-password" required></div>
    </div>
    <p><button class="abtn ghost" style="margin-top:12px">Set new password</button></p>
  </form>
  <form method="post" style="display:inline-block;margin-top:20px">
    <?= csrf_field() ?><input type="hidden" name="do" value="toggle"><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>">
    <button class="abtn ghost"><?= $edit['active'] ? 'Turn off account' : 'Turn account back on' ?></button>
  </form>
  <form method="post" style="display:inline-block;margin-top:20px" onsubmit="return confirm('Delete <?= e($edit['username']) ?> for good? Turning the account off is usually enough.')">
    <?= csrf_field() ?><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>">
    <button class="abtn ghost">Delete</button>
  </form>
  <p class="hint">Turning an account off or setting a new password signs that person out straight away.</p>
  <?php else: ?>
  <p class="hint">This is your account. Change your password on the <a href="password.php">Password</a> page.</p>
  <?php endif ?>
</section>
<?php endif ?>

<section style="margin-top:36px">
  <h2>Add a user</h2>
  <?php foreach ($errors as $er): ?><p class="msg err"><?= e($er) ?></p><?php endforeach ?>
  <form method="post" autocomplete="off">
    <?= csrf_field() ?><input type="hidden" name="do" value="add">
    <div class="row">
      <div><label for="nu">Username</label><input type="text" id="nu" name="username" value="<?= e($form['username']) ?>" maxlength="40" required></div>
      <div><label for="nn">Full name</label><input type="text" id="nn" name="name" value="<?= e($form['name']) ?>" maxlength="100"></div>
      <div><label for="nr">Role</label>
        <select id="nr" name="role"><?php foreach ($roleName as $k => $v): ?><option value="<?= $k ?>"<?= $form['role'] === $k ? ' selected' : '' ?>><?= $v ?></option><?php endforeach ?></select></div>
    </div>
    <div class="row">
      <div><label for="np">Starting password (10+ characters)</label><input type="password" id="np" name="password" minlength="10" autocomplete="new-password" required></div>
      <div><label for="nc">Confirm password</label><input type="password" id="nc" name="confirm" minlength="10" autocomplete="new-password" required></div>
    </div>
    <p class="hint">Share the starting password privately (phone or password manager, not email) and ask them to change it under Password after signing in.</p>
    <p><button class="abtn red" style="margin-top:12px">Add user</button></p>
  </form>
</section>
<?php admin_foot();
