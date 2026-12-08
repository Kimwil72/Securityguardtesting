<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';

if (!db()->query('SELECT 1 FROM users LIMIT 1')->fetchColumn()) { header('Location: setup.php'); exit; }

// Lead story: newest article marked "Lead story", else the newest article.
$st = db()->prepare('SELECT * FROM articles WHERE ' . published_where() . ' ORDER BY featured DESC, published_at DESC LIMIT 1');
$st->execute([':now' => now()]);
$lead = $st->fetch() ?: null;
$used = $lead ? [$lead['id']] : [];

$field = find_articles(['section' => 'articles', 'exclude' => $used], 1);
$side  = find_articles(['section' => 'articles', 'exclude' => array_merge($used, array_column($field, 'id'))], 4);
$grid  = find_articles(['section' => 'articles', 'exclude' => $used], 8);
$human = find_articles(['section' => 'human', 'exclude' => $used], 5);
$hfeat = array_shift($human);
$recent = find_articles([], 10);

$schema = [[
    '@context' => 'https://schema.org', '@type' => 'Blog', 'name' => SITE_NAME, 'url' => SITE_URL,
    'description' => SITE_TAG . ': news and guidance on Texas and New Mexico security officer licensing, compliance, hiring and liability.',
    'inLanguage' => 'en-US', 'publisher' => ORG,
    'blogPost' => array_map(fn($a) => ['@type' => 'BlogPosting', 'headline' => $a['title'], 'url' => art_url($a, true), 'datePublished' => iso($a['published_at'])], $recent),
], breadcrumbs([['Safeguard Testing Services', MAIN_SITE], [SITE_NAME, SITE_URL]])];

page_head('The Guardian Gazette: Texas & New Mexico Security Compliance News', 'home', [
    'desc' => 'News and guidance on Texas and New Mexico security officer licensing, MMPI-3 evaluations, compliance, hiring and liability, from Safeguard Testing Services.',
    'canonical' => SITE_URL, 'home' => true, 'schema' => $schema,
]);
?>
<main class="wrap">
<?php if (!$lead): ?>
  <p class="empty" style="margin-top:20px">No articles yet.<?php if (is_admin()): ?> <a href="<?= BASE ?>admin/edit.php" style="color:var(--blue)">Write the first one ›</a><?php endif ?></p>
<?php else: $lu = art_url($lead); ?>
  <section class="front" style="margin-top:20px">
    <article class="lead">
      <a href="<?= e($lu) ?>" tabindex="-1" aria-hidden="true"><?= art_img($lead) ?></a>
      <span class="tag red"><?= e($lead['section'] === 'human' ? 'Human Interest' : $lead['category']) ?></span>
      <h2 class="lh"><a href="<?= e($lu) ?>"><?= e($lead['title']) ?></a></h2>
      <p class="by"><?= byline($lead) ?> · <?= read_minutes($lead['body']) ?> min read</p>
      <p><?= e($lead['summary']) ?></p>
      <p><a href="<?= e($lu) ?>" style="color:var(--blue);font-weight:600">Read the full article →</a></p>
    </article>

    <div class="col">
      <h2>Latest</h2>
      <?php if ($f = $field[0] ?? null): $fu = art_url($f); ?>
        <a href="<?= e($fu) ?>" tabindex="-1" aria-hidden="true"><?= art_img($f) ?></a>
        <h3 style="font-size:22px;margin:12px 0 6px"><a href="<?= e($fu) ?>"><?= e($f['title']) ?></a></h3>
        <p><?= e($f['summary']) ?></p>
        <a class="more" href="<?= e($fu) ?>">Read more ›</a>
      <?php endif ?>
      <?php if ($side): ?>
        <ul class="list" style="margin-top:16px">
        <?php foreach ($side as $s): ?>
          <li><a href="<?= e(art_url($s)) ?>"><h3><?= e($s['title']) ?></h3></a><small><?= e($s['category']) ?> · <?= read_minutes($s['body']) ?> min read</small></li>
        <?php endforeach ?>
        </ul>
      <?php endif ?>
    </div>
    <?php sidebar() ?>
  </section>
<?php endif ?>
</main>

<?php if ($grid): ?>
<section class="band" id="articles"><div class="wrap">
  <div class="sec-h"><h2>Security Guard Articles</h2>
    <div class="filters" aria-label="Topics">
      <?php foreach (CATEGORIES as $c): if (!count_articles(['category' => $c])) continue; ?>
        <a href="<?= cat_url($c) ?>"><?= e($c) ?></a>
      <?php endforeach ?>
    </div></div>
  <div class="grid"><?= implode('', array_map('card', $grid)) ?></div>
  <div class="pager"><a href="<?= section_url('articles') ?>">See all articles ›</a></div>
</div></section>
<?php endif ?>

<div class="wrap"><?= ad('feed') ?></div>
<?php if ($hfeat): $u = art_url($hfeat); ?>
<section class="band hi" id="human"><div class="wrap">
  <div class="sec-h"><h2>Human Interest</h2><p>The people behind the badge</p></div>
  <div class="feat">
    <a href="<?= e($u) ?>" tabindex="-1" aria-hidden="true"><?= art_img($hfeat) ?></a>
    <div>
      <span class="tag blue"><?= e($hfeat['category'] ?: 'Human Interest') ?></span>
      <h3><a href="<?= e($u) ?>"><?= e($hfeat['title']) ?></a></h3>
      <p><?= e($hfeat['summary']) ?></p>
      <a class="more" href="<?= e($u) ?>" style="justify-content:flex-start;box-shadow:none;padding-left:0">Read the story ›</a>
    </div>
  </div>
  <?php if ($human): ?><div class="grid"><?= implode('', array_map('card', $human)) ?></div><?php endif ?>
</div></section>
<?php endif ?>
<?php page_foot();
