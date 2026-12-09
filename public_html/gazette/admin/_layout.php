<?php
require dirname(__DIR__) . '/inc/bootstrap.php';

function admin_head(string $title): void
{ ?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?= e($title) ?> · Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&display=swap" rel="stylesheet">
<link rel="icon" href="../assets/logo-mark.png"><link rel="stylesheet" href="../assets/style.css">
</head><body>
<div class="strip"><div class="wrap"><span><b><?= e(SITE_NAME) ?></b> · Admin</span>
<?php if (is_admin()): ?><span><a href="index.php">Articles</a> · <a href="edit.php">New article</a> · <a href="sponsors.php">Sponsors</a> · <a href="ads.php">Ad codes</a><?php if (is_owner()): ?> · <a href="users.php">Users</a><?php endif ?> · <a href="password.php">Password</a> · <a href="../index.php">View site</a> · <a href="logout.php?csrf=<?= csrf_token() ?>">Sign out</a></span><?php endif ?>
</div></div>
<main class="adm">
<?php }

function admin_foot(): void { echo '</main></body></html>'; }

function flash(?string $msg = null, bool $err = false): string
{
    if ($msg !== null) { $_SESSION['flash'] = [$msg, $err]; return ''; }
    if (empty($_SESSION['flash'])) return '';
    [$m, $e] = $_SESSION['flash']; unset($_SESSION['flash']);
    return '<p class="msg' . ($e ? ' err' : '') . '">' . e($m) . '</p>';
}
