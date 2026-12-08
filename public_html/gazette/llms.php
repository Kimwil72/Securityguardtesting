<?php
/* /gazette/llms.txt — plain-text guide to the Gazette for AI assistants and answer engines. */
require __DIR__ . '/inc/bootstrap.php';
header('Content-Type: text/plain; charset=utf-8');
echo '# ', SITE_NAME, "\n\n> ", SITE_TAG, '. Published by ', PUBLISHER, ' (', MAIN_SITE, "), which provides remote MMPI-3 psychological fitness evaluations for Texas Level III/IV and New Mexico Level 3 security officers, administered by licensed psychologists.\n\n";
foreach (CATEGORIES as $c) {
    $items = find_articles(['category' => $c], 200);
    if (!$items) continue;
    echo '## ', $c, "\n\n";
    foreach ($items as $a) echo '- [', $a['title'], '](', art_url($a, true), '): ', preg_replace('/\s+/', ' ', $a['summary']), "\n";
    echo "\n";
}
echo "## More\n\n- [All articles](", SITE_URL, "sitemap.xml): sitemap\n- [RSS feed](", SITE_URL, "feed.xml)\n";
