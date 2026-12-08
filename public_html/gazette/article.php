<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';

$slug = (string)($_GET['s'] ?? '');
$st = db()->prepare('SELECT * FROM articles WHERE slug=:s AND (' . published_where() . ')');
$st->execute([':s' => $slug, ':now' => now()]);
$a = $st->fetch();
$preview = false;

// Signed-in staff can preview drafts and scheduled posts.
if (!$a && is_admin()) {
    $st = db()->prepare('SELECT * FROM articles WHERE slug=?');
    $st->execute([$slug]);
    $a = $st->fetch();
    $preview = (bool)$a;
}
if (!$a) {
    http_response_code(404);
    page_head('Article not found · ' . SITE_NAME, 'none', ['robots' => 'noindex']);
    echo '<main class="wrap band"><p class="empty">That article could not be found. <a href="' . BASE . '">Back to the Gazette ›</a></p></main>';
    page_foot();
    exit;
}

// One address per article: send old-style links to the clean URL.
if (!$preview && str_contains($_SERVER['REQUEST_URI'] ?? '', 'article.php')) {
    header('Location: ' . art_url($a, true), true, 301);
    exit;
}

$url      = art_url($a, true);
$sectionN = SECTIONS[$a['section']] ?? '';
$topic    = $a['section'] === 'human' ? 'Human Interest' : $a['category'];
$modified = $a['updated_at'] > $a['published_at'] ? $a['updated_at'] : $a['published_at'];
$showUpd  = strtotime($modified) - strtotime($a['published_at']) > 86400;
$faqs     = faq_items($a['body']);
$more     = find_articles(['section' => $a['section'], 'exclude' => [$a['id']]], 4);

$author = $a['author'] !== ''
    ? array_filter(['@type' => 'Person', 'name' => $a['author'], 'jobTitle' => $a['author_title'] ?: null, 'worksFor' => ['@type' => 'Organization', 'name' => PUBLISHER, 'url' => MAIN_SITE]])
    : ['@type' => 'Organization', 'name' => PUBLISHER, 'url' => MAIN_SITE];
$schema = [array_filter([
    '@context' => 'https://schema.org', '@type' => 'BlogPosting',
    'headline' => $a['title'], 'description' => $a['summary'], 'image' => [art_image_abs($a)],
    'datePublished' => iso($a['published_at']), 'dateModified' => iso($modified),
    'author' => $author,
    'publisher' => ['@type' => 'Organization', 'name' => PUBLISHER, 'url' => MAIN_SITE, 'logo' => ['@type' => 'ImageObject', 'url' => PUBLISHER_LOGO]],
    'mainEntityOfPage' => array_filter(['@type' => 'WebPage', '@id' => $url,
        'reviewedBy' => $a['reviewer'] !== '' ? ['@type' => 'Person', 'name' => $a['reviewer']] : null,
        'lastReviewed' => $a['reviewer'] !== '' ? iso($modified) : null]),
    'articleSection' => $topic, 'wordCount' => str_word_count($a['body']), 'inLanguage' => 'en-US', 'url' => $url,
    'isPartOf' => ['@type' => 'Blog', 'name' => SITE_NAME, 'url' => SITE_URL],
])];
$crumbs = [['Safeguard Testing Services', MAIN_SITE], [SITE_NAME, SITE_URL]];
if ($a['section'] === 'human') $crumbs[] = ['Human Interest', section_url('human', true)];
elseif ($a['category']) $crumbs[] = [$a['category'], cat_url($a['category'], true)];
$crumbs[] = [$a['title'], $url];
$schema[] = breadcrumbs($crumbs);
if ($faqs) $schema[] = ['@context' => 'https://schema.org', '@type' => 'FAQPage',
    'mainEntity' => array_map(fn($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faqs)];

page_head($a['title'] . ' | ' . SITE_NAME, $a['section'] === 'human' ? 'human' : 'cat:' . $a['category'], [
    'desc' => $a['summary'] ?: excerpt(strip_tags(render_body($a['body']))), 'canonical' => $url, 'og_title' => $a['title'],
    'robots' => $preview ? 'noindex' : null, 'image' => art_image_abs($a), 'type' => 'article',
    'published' => iso($a['published_at']), 'modified' => iso($modified), 'section' => $topic, 'schema' => $preview ? [] : $schema,
]);
?>
<main class="wrap">
  <nav class="crumb" aria-label="Breadcrumb"><a href="<?= BASE ?>">Gazette</a><?php foreach (array_slice($crumbs, 2, -1) as [$n, $u]): ?> › <a href="<?= e($u) ?>"><?= e($n) ?></a><?php endforeach ?></nav>
  <?php if ($preview): ?>
    <p class="msg err">Preview only — this article is <?= $a['status'] === 'draft' ? 'a draft' : 'scheduled for ' . e(nice_date($a['published_at'])) ?> and is not public.</p>
  <?php endif ?>
  <article class="story">
    <?= $a['image'] !== '' ? art_img($a) : '' ?>
    <span class="tag <?= $a['section'] === 'human' ? 'blue' : 'red' ?>"><?= e($topic) ?></span>
    <h1><?= e($a['title']) ?></h1>
    <p class="by"><?= byline($a) ?><?php if ($showUpd): ?> · Updated <time datetime="<?= e(iso($modified)) ?>"><?= nice_date($modified) ?></time><?php endif ?> · <?= read_minutes($a['body']) ?> min read</p>
    <?php if ($a['reviewer']): ?><p class="by" style="margin-top:-6px">Reviewed by <?= e($a['reviewer']) ?></p><?php endif ?>
    <?php if ($a['summary']): ?><div class="answer"><b>Quick answer</b><p><?= e($a['summary']) ?></p></div><?php endif ?>
    <div class="body"><?php $parts = explode('</p>', render_body($a['body']), 3);
      echo count($parts) === 3 ? $parts[0] . '</p>' . $parts[1] . '</p>' . ad('article') . $parts[2] : implode('</p>', $parts); ?></div>
    <div class="answer" style="margin-top:28px"><b>Need an evaluation?</b><p><?= e(PUBLISHER) ?> provides remote MMPI-3 psychological evaluations for Texas Level III/IV (Form PSP-13) and New Mexico Level 3 security officers. <a href="<?= e(MAIN_SITE) ?>" style="color:var(--blue);font-weight:600">Get started ›</a></p></div>
    <?php if (is_admin()): ?><p><a class="abtn" href="<?= BASE ?>admin/edit.php?id=<?= (int)$a['id'] ?>">Edit this article</a></p><?php endif ?>
  </article>
</main>
<?php if ($more): ?>
<section class="band hi"><div class="wrap">
  <div class="sec-h"><h2>More from the Gazette</h2></div>
  <div class="grid"><?= implode('', array_map('card', $more)) ?></div>
</div></section>
<?php endif ?>
<?php page_foot();
