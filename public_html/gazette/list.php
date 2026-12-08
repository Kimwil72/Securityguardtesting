<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';

$cat = '';
foreach (CATEGORIES as $c) if (slugify($c) === ($_GET['catslug'] ?? '') || $c === ($_GET['cat'] ?? '')) $cat = $c;
$f = [
    'section'  => isset(SECTIONS[$_GET['section'] ?? '']) ? $_GET['section'] : '',
    'category' => $cat,
    'q'        => mb_substr(trim((string)($_GET['q'] ?? '')), 0, 100),
];
if (($_GET['catslug'] ?? '') !== '' && $cat === '') { http_response_code(404); }

$page  = max(1, (int)($_GET['p'] ?? 1));
$total = count_articles($f);
$items = find_articles($f, PER_PAGE, ($page - 1) * PER_PAGE);
$pages = max(1, (int)ceil($total / PER_PAGE));

if ($f['q'] !== '')      { $title = 'Search: ' . $f['q']; $base = BASE . 'list.php?q=' . urlencode($f['q']); $active = 'none'; }
elseif ($cat !== '')     { $title = $cat; $base = cat_url($cat); $active = 'cat:' . $cat; }
elseif ($f['section'])   { $title = SECTIONS[$f['section']]; $base = section_url($f['section']); $active = $f['section']; }
else                     { $title = 'All Stories'; $base = BASE . 'list.php'; $active = 'none'; }
$intro = $cat !== '' ? (CATEGORY_INFO[$cat] ?? '') : ($f['section'] === 'human' ? 'Stories about the people who work in security.' : ($f['section'] ? 'Guidance on licensing, compliance, hiring and liability for security officers and agencies.' : ''));
$link  = fn(int $p) => $base . ($p > 1 ? (str_contains($base, '?') ? '&' : '?') . 'p=' . $p : '');
$abs   = 'https://' . parse_url(SITE_URL, PHP_URL_HOST) . $link($page);

$crumbs = [['Safeguard Testing Services', MAIN_SITE], [SITE_NAME, SITE_URL], [$title, $abs]];
page_head($title . ($page > 1 ? " (page $page)" : '') . ' | ' . SITE_NAME, $active, [
    'desc' => $intro ?: SITE_TAG, 'canonical' => $f['q'] === '' ? $abs : null,
    // Search results and empty lists stay out of search engines.
    'robots' => ($f['q'] !== '' || !$items) ? 'noindex, follow' : null,
    'schema' => [['@context' => 'https://schema.org', '@type' => 'CollectionPage', 'name' => $title, 'url' => $abs, 'description' => $intro,
                  'isPartOf' => ['@type' => 'Blog', 'name' => SITE_NAME, 'url' => SITE_URL]], breadcrumbs($crumbs)],
]);
?>
<main class="band"><div class="wrap">
  <nav class="crumb" aria-label="Breadcrumb" style="padding-top:0"><a href="<?= BASE ?>">Gazette</a> › <?= e($title) ?></nav>
  <div class="sec-h"><h1 style="font-size:clamp(30px,4vw,40px);text-transform:uppercase"><?= e($title) ?></h1><p><?= $total ?> stor<?= $total === 1 ? 'y' : 'ies' ?></p></div>
  <?php if ($intro): ?><p style="max-width:70ch;font-size:17px;margin-top:-8px"><?= e($intro) ?></p><?php endif ?>
  <form class="search" role="search" action="<?= BASE ?>list.php" style="max-width:420px">
    <input name="q" value="<?= e($f['q']) ?>" aria-label="Search articles" placeholder="Search articles"><button>Go</button>
  </form>
  <?php if ($items): ?>
    <div class="grid"><?= implode('', array_map('card', $items)) ?></div>
  <?php else: ?>
    <p class="empty">No stories here yet. <a href="<?= BASE ?>" style="color:var(--blue)">Back to the Gazette ›</a></p>
  <?php endif ?>
  <?php if ($pages > 1): ?>
    <div class="pager">
      <?php if ($page > 1): ?><a href="<?= e($link($page - 1)) ?>" rel="prev">‹ Newer</a><?php endif ?>
      <span style="padding:10px">Page <?= $page ?> of <?= $pages ?></span>
      <?php if ($page < $pages): ?><a href="<?= e($link($page + 1)) ?>" rel="next">Older ›</a><?php endif ?>
    </div>
  <?php endif ?>
</div></main>
<?php page_foot();
