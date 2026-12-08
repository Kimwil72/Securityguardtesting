<?php
/* Organization data, used in footer and structured data (keep in step with the main site). */
const ORG = [
    '@type' => 'ProfessionalService', 'name' => PUBLISHER, 'url' => MAIN_SITE,
    'logo' => PUBLISHER_LOGO, 'email' => 'info@securityguardtesting.com', 'telephone' => '+1-817-533-0823',
    'address' => ['@type' => 'PostalAddress', 'streetAddress' => '4108 SW Green Oaks Blvd, Ste 170571',
                  'addressLocality' => 'Arlington', 'addressRegion' => 'TX', 'postalCode' => '76003', 'addressCountry' => 'US'],
    'areaServed' => [['@type' => 'State', 'name' => 'Texas'], ['@type' => 'State', 'name' => 'New Mexico']],
];

function json_ld(array $data): string
{
    return '<script type="application/ld+json">' . json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . '</script>';
}

function breadcrumbs(array $items): array
{
    $list = [];
    foreach ($items as $i => [$name, $url]) $list[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $name, 'item' => $url];
    return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $list];
}

/* $seo keys: desc, canonical (absolute), robots, image, type (website|article), schema (list of arrays), home (bool), published, modified, section */
function page_head(string $title, string $active = 'home', array $seo = []): void
{
    $desc  = excerpt($seo['desc'] ?? SITE_TAG);
    $canon = $seo['canonical'] ?? null;
    $image = $seo['image'] ?? DEFAULT_IMAGE;
    $type  = $seo['type'] ?? 'website';
    $nav = ['home' => ['Gazette Home', BASE], 'articles' => ['Guard Articles', section_url('articles')],
            'human' => ['Human Interest', section_url('human')]];
    foreach (['Texas Compliance' => 'Texas', 'New Mexico Compliance' => 'New Mexico'] as $c => $label) $nav['cat:' . $c] = [$label, cat_url($c)];
    $nav['main'] = ['Get Evaluated ↗', MAIN_SITE];
    ?><!DOCTYPE html>
<html lang="en-US">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<?php if ($canon): ?><link rel="canonical" href="<?= e($canon) ?>"><?php endif ?>
<?php if (!empty($seo['robots'])): ?><meta name="robots" content="<?= e($seo['robots']) ?>"><?php endif ?>
<meta property="og:site_name" content="<?= e(SITE_NAME) ?>">
<meta property="og:type" content="<?= e($type) ?>">
<meta property="og:title" content="<?= e($seo['og_title'] ?? $title) ?>">
<meta property="og:description" content="<?= e($desc) ?>">
<?php if ($canon): ?><meta property="og:url" content="<?= e($canon) ?>"><?php endif ?>
<meta property="og:image" content="<?= e($image) ?>">
<meta property="og:locale" content="en_US">
<?php if ($type === 'article'): ?>
<meta property="article:published_time" content="<?= e($seo['published']) ?>">
<meta property="article:modified_time" content="<?= e($seo['modified']) ?>">
<meta property="article:section" content="<?= e($seo['section'] ?? '') ?>">
<?php endif ?>
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= e($seo['og_title'] ?? $title) ?>">
<meta name="twitter:description" content="<?= e($desc) ?>">
<meta name="twitter:image" content="<?= e($image) ?>">
<link rel="alternate" type="application/rss+xml" title="<?= e(SITE_NAME) ?>" href="<?= BASE ?>feed.xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&display=swap" rel="stylesheet">
<link rel="icon" href="<?= BASE ?>assets/logo-mark.png">
<link rel="stylesheet" href="<?= BASE ?>assets/style.css">
<?php foreach ($seo['schema'] ?? [] as $s) echo json_ld($s), "\n"; ?>
<?php $gtm = setting('gtm_id') ?: GTM_ID; $ga = setting('ga4_id'); if (!is_admin() && ($gtm !== '' || $ga !== '')): ?>
<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}</script>
<?php if ($gtm !== ''): ?><script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','<?= e($gtm) ?>');</script><?php endif ?>
<?php if ($ga !== ''): ?><script async src="https://www.googletagmanager.com/gtag/js?id=<?= e($ga) ?>"></script><script>gtag('js',new Date());gtag('config','<?= e($ga) ?>');</script><?php endif ?>
<script>document.addEventListener('click',function(ev){var a=ev.target.closest&&ev.target.closest('a');if(!a)return;
if(a.href.indexOf('/gazette/go.php')>-1)dataLayer.push({event:'sponsor_click',link_url:a.href});
else if(a.href.indexOf('<?= e(MAIN_SITE) ?>')===0&&a.href.indexOf('/gazette/')<0)dataLayer.push({event:'get_started_click',link_text:a.textContent.trim().slice(0,40),page_path:location.pathname});});</script>
<?php endif ?>
<?= setting('head_code') ?>
</head>
<body>
<div class="topbar"><div class="wrap">
  <a class="brand" href="<?= e(MAIN_SITE) ?>"><img src="<?= BASE ?>assets/logo-mark.png" width="26" height="26" alt="Safeguard Testing Services logo"> <span>Safeguard <b>Testing Services</b></span></a>
  <span class="tb-r"><?= date('D, M j, Y') ?><?php if (is_admin()): ?> · <a href="<?= BASE ?>admin/index.php">Admin ›</a><?php endif ?></span>
</div></div>
<header class="masthead wrap">
  <p class="kicker"><?= e(PUBLISHER) ?></p>
  <?php $tag = !empty($seo['home']) ? 'h1' : 'div'; ?>
  <<?= $tag ?> class="gz"><a href="<?= BASE ?>"><?= e(SITE_NAME) ?></a></<?= $tag ?>>
  <p class="sub"><?= e(SITE_TAG) ?></p>
</header>
<nav aria-label="Main"><div class="wrap scroll">
<?php foreach ($nav as $k => [$label, $href]): ?>
  <a<?= $k === $active ? ' class="on" aria-current="page"' : '' ?> href="<?= e($href) ?>"><?= e($label) ?></a>
<?php endforeach ?>
</div></nav>
<div class="wrap"><?= ad('header') ?></div>
<?php
}

function page_foot(): void
{ ?>
<section class="band news"><div class="wrap">
  <div><h2>Need a psychological evaluation?</h2><p style="margin:8px 0 0">Remote MMPI-3 evaluations for Texas Level III/IV (Form PSP-13) and New Mexico Level 3 security officers, by licensed psychologists.</p></div>
  <div><a class="btn" href="<?= e(MAIN_SITE) ?>" style="display:inline-block;width:auto;padding:12px 26px;background:var(--char);color:#fff">Get started ›</a></div>
</div></section>
<footer class="band"><div class="wrap">
  <div class="cols">
    <div><img src="<?= BASE ?>assets/logo-white.png" alt="<?= e(PUBLISHER) ?>" width="180" height="112" style="height:auto;margin-bottom:12px"><p>Remote MMPI-3 psychological fitness evaluations for Texas and New Mexico security officers, administered by licensed psychologists.</p></div>
    <div><h4>Administrative office</h4><p style="margin:0">4108 SW Green Oaks Blvd, Ste 170571<br>Arlington, TX 76003<br>info@securityguardtesting.com<br>817.533.0823</p></div>
    <div><h4>The Gazette</h4><ul><li><a href="<?= section_url('articles') ?>">Guard articles</a></li><li><a href="<?= section_url('human') ?>">Human interest</a></li><li><a href="<?= BASE ?>feed.xml">RSS feed</a></li></ul></div>
    <div><h4>Company</h4><ul><li><a href="<?= e(MAIN_SITE) ?>about/">About us</a></li><li><a href="<?= e(MAIN_SITE) ?>privacy/">Privacy policy</a></li><li><a href="<?= e(MAIN_SITE) ?>terms/">Terms of service</a></li><li><a href="<?= BASE ?>admin/login.php" rel="nofollow">Staff login</a></li></ul></div>
  </div>
  <p class="fine">Evaluations are conducted by licensed psychologists. A psychological evaluation can result in a favorable or non-favorable determination; no outcome is guaranteed. Services are 100% telehealth for candidates in Texas and New Mexico.<br>© <?= date('Y') ?> <?= e(PUBLISHER) ?>. All rights reserved.</p>
</div></footer>
</body>
</html>
<?php }

function byline(array $a): string
{
    $by = $a['author'] ? 'By ' . e($a['author']) . ($a['author_title'] ? ', ' . e($a['author_title']) : '') . ' · ' : '';
    return $by . '<time datetime="' . e(iso($a['published_at'])) . '">' . nice_date($a['published_at']) . '</time>';
}

function card(array $a): string
{
    $url = art_url($a);
    $tag = $a['section'] === 'human' ? 'Human Interest' : $a['category'];
    return '<article class="card"><a href="' . e($url) . '" tabindex="-1" aria-hidden="true">' . art_img($a) . '</a>'
        . ($tag ? '<span class="tag' . ($a['section'] === 'human' ? ' blue' : '') . '" style="display:inline-block;margin-top:12px">' . e($tag) . '</span>' : '')
        . '<h3><a href="' . e($url) . '">' . e($a['title']) . '</a></h3><p>' . e($a['summary']) . '</p>'
        . '<div class="meta"><span>' . byline($a) . '</span><span>' . read_minutes($a['body']) . ' min read</span></div></article>';
}

function sidebar(): void
{ ?>
    <aside>
      <form class="search" role="search" action="<?= BASE ?>list.php"><input name="q" aria-label="Search articles" placeholder="Search articles"><button aria-label="Search">Go</button></form>
      <div class="box">
        <h2>Need an evaluation?</h2>
        <p>Remote MMPI-3 psychological fitness evaluations for Texas and New Mexico security officers, administered by licensed psychologists.</p>
        <a class="btn" style="display:block;text-align:center" href="<?= e(MAIN_SITE) ?>">Get started ›</a>
      </div>
      <?= ad('sidebar') ?>
      <div class="stats">
        <h2 style="font-size:20px;padding:10px 0;text-transform:uppercase">Topics</h2>
        <?php foreach (CATEGORIES as $c): $n = count_articles(['category' => $c]); if (!$n) continue; ?>
          <div><a href="<?= cat_url($c) ?>"><?= e($c) ?></a><b><?= $n ?></b></div>
        <?php endforeach ?>
      </div>
    </aside>
<?php }
