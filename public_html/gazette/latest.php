<?php
/* /gazette/latest.php — the newest articles as JSON, for the main site's home page. */
require __DIR__ . '/inc/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=300');
header('X-Robots-Tag: noindex');
$n = max(1, min(8, (int)($_GET['n'] ?? 4)));
echo json_encode(array_map(fn($a) => [
    'title' => $a['title'], 'url' => art_url($a), 'topic' => $a['section'] === 'human' ? 'Human Interest' : $a['category'],
    'date' => nice_date($a['published_at']), 'summary' => excerpt($a['summary'], 140),
], find_articles([], $n)), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
