<?php
require __DIR__ . '/_layout.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach (AD_SLOTS as $k => $_) set_setting('ad_' . $k, substr((string)($_POST['ad_' . $k] ?? ''), 0, 20000));
    set_setting('head_code', substr((string)($_POST['head_code'] ?? ''), 0, 20000));
    flash('Ads saved.');
    header('Location: ads.php');
    exit;
}

admin_head('Ads'); ?>
<h1>Ads</h1>
<?= flash() ?>
<p>Paste the ad code from your ad network (for example Google AdSense or a direct sponsor’s banner HTML) into each slot. Leave a slot empty to hide it. Signed-in staff see empty slots as dashed boxes on the site.</p>
<form method="post">
  <?= csrf_field() ?>
  <label for="head_code">Site-wide code for the page head</label>
  <textarea id="head_code" name="head_code" style="min-height:110px;font-family:monospace;font-size:14px"><?= e(setting('head_code')) ?></textarea>
  <p class="hint">For example the AdSense “auto ads” script or a verification tag. Goes into every public page.</p>
  <?php foreach (AD_SLOTS as $k => [$label, $size]): ?>
    <label for="ad_<?= e($k) ?>"><?= e($label) ?> <span class="hint">(<?= e($size) ?>)</span></label>
    <textarea id="ad_<?= e($k) ?>" name="ad_<?= e($k) ?>" style="min-height:110px;font-family:monospace;font-size:14px"><?= e(setting('ad_' . $k)) ?></textarea>
  <?php endforeach ?>
  <p class="hint">A simple sponsor banner: <code>&lt;a href="https://sponsor.com"&gt;&lt;img src="uploads/banner.jpg" alt="Sponsor"&gt;&lt;/a&gt;</code></p>
  <p style="margin-top:20px"><button class="abtn red">Save ads</button></p>
</form>
<p class="hint">Only paste code from ad networks you trust — it runs on every visitor’s page. For AdSense you also need an <b>ads.txt</b> file in public_html (AdSense gives you its contents).</p>
<?php admin_foot();
