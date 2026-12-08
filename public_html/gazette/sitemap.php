<?php
/* /gazette/sitemap.xml — lists every public Gazette page, updated automatically. */
require __DIR__ . '/inc/bootstrap.php';
header('Content-Type: application/xml; charset=utf-8');
$items = find_articles([], 5000);
$latest = $items ? max(array_map(fn($a) => max($a['updated_at'], $a['published_at']), $items)) : now();
$urls = [[SITE_URL, $latest]];
foreach (SECTIONS as $k => $_) if (count_articles(['section' => $k])) $urls[] = [section_url($k, true), $latest];
foreach (CATEGORIES as $c) if (count_articles(['category' => $c])) $urls[] = [cat_url($c, true), $latest];
foreach ($items as $a) $urls[] = [art_url($a, true), max($a['updated_at'], $a['published_at'])];
echo '<?xml version="1.0" encoding="UTF-8"?>', "\n", '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', "\n";
foreach ($urls as [$u, $d]) echo '<url><loc>', e($u), '</loc><lastmod>', e(iso($d)), "</lastmod></url>\n";
echo '</urlset>';
