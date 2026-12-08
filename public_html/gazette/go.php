<?php
/* Sponsor click: counts the click, then sends the visitor to the sponsor's saved link. */
require __DIR__ . '/inc/bootstrap.php';
$q = db()->prepare('SELECT id, link FROM sponsors WHERE id=?');
$q->execute([(int)($_GET['id'] ?? 0)]);
$s = $q->fetch();
if (!$s || !preg_match('#^https?://#i', $s['link'])) { header('Location: ' . BASE); exit; }
sponsor_count((int)$s['id'], 'clicks');
header('X-Robots-Tag: noindex, nofollow');
header('Location: ' . $s['link'], true, 302);
