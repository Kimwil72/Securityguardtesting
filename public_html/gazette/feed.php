<?php
/* /gazette/feed.xml — RSS feed of the latest articles. */
require __DIR__ . '/inc/bootstrap.php';
header('Content-Type: application/rss+xml; charset=utf-8');
$items = find_articles([], 20);
echo '<?xml version="1.0" encoding="UTF-8"?>', "\n";
?>
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom"><channel>
<title><?= e(SITE_NAME) ?></title>
<link><?= e(SITE_URL) ?></link>
<description><?= e(SITE_TAG) ?></description>
<language>en-us</language>
<atom:link href="<?= e(SITE_URL) ?>feed.xml" rel="self" type="application/rss+xml"/>
<?php foreach ($items as $a): ?>
<item>
  <title><?= e($a['title']) ?></title>
  <link><?= e(art_url($a, true)) ?></link>
  <guid isPermaLink="true"><?= e(art_url($a, true)) ?></guid>
  <pubDate><?= date(DATE_RSS, strtotime($a['published_at'])) ?></pubDate>
  <category><?= e($a['category']) ?></category>
  <description><?= e($a['summary']) ?></description>
</item>
<?php endforeach ?>
</channel></rss>
