<?php
require __DIR__ . '/_layout.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach (AD_SLOTS as $k => $_) set_setting('ad_' . $k, substr((string)($_POST['ad_' . $k] ?? ''), 0, 20000));
    set_setting('head_code', substr((string)($_POST['head_code'] ?? ''), 0, 20000));
    $ga = strtoupper(trim((string)($_POST['ga4_id'] ?? '')));
    set_setting('ga4_id', preg_match('/^G-[A-Z0-9]{4,20}$/', $ga) ? $ga : '');
    $gtm = strtoupper(trim((string)($_POST['gtm_id'] ?? '')));
    set_setting('gtm_id', preg_match('/^GTM-[A-Z0-9]{4,12}$/', $gtm) ? $gtm : '');
    flash('Ads saved.');
    header('Location: ads.php');
    exit;
}

admin_head('Ad codes'); ?>
<h1>Ad codes</h1>
<?= flash() ?>
<p><b>Paid sponsors come first:</b> when a slot has a live sponsor (Admin › Sponsors), their banner shows; otherwise the code below is used. Paste the ad code from your ad network (for example Google AdSense) into each slot. Leave a slot empty to hide it. Signed-in staff see empty slots as dashed boxes on the site.</p>
<form method="post">
  <?= csrf_field() ?>
  <label for="gtm_id">Google Tag Manager container ID</label>
  <input type="text" id="gtm_id" name="gtm_id" value="<?= e(setting('gtm_id')) ?>" placeholder="<?= e(GTM_ID) ?> (default)" maxlength="16" style="max-width:260px">
  <p class="hint">Leave empty to use <?= e(GTM_ID) ?>, the same container as the main site. Set up Google Analytics inside Tag Manager.</p>
  <label for="ga4_id">Google Analytics 4 measurement ID (only if not using Tag Manager)</label>
  <input type="text" id="ga4_id" name="ga4_id" value="<?= e(setting('ga4_id')) ?>" placeholder="G-XXXXXXXXXX" maxlength="24" style="max-width:260px">
  <p class="hint">From Google Analytics › Admin › Data streams. Visits by signed-in staff aren’t tracked. Clicks on “Get started” and on sponsor banners are sent as events.</p>
  <label for="head_code">Site-wide code for the page head</label>
  <textarea id="head_code" name="head_code" style="min-height:110px;font-family:monospace;font-size:14px"><?= e(setting('head_code')) ?></textarea>
  <p class="hint">For example the AdSense “auto ads” script or a verification tag. Goes into every public page.</p>
  <?php foreach (AD_SLOTS as $k => [$label, $size]): ?>
    <label for="ad_<?= e($k) ?>"><?= e($label) ?> <span class="hint">(<?= e($size) ?>)</span></label>
    <textarea id="ad_<?= e($k) ?>" name="ad_<?= e($k) ?>" style="min-height:110px;font-family:monospace;font-size:14px"><?= e(setting('ad_' . $k)) ?></textarea>
  <?php endforeach ?>
  <p style="margin-top:20px"><button class="abtn red">Save ads</button></p>
</form>
<p class="hint">Only paste code from ad networks you trust — it runs on every visitor’s page. For AdSense you also need an <b>ads.txt</b> file in the <b>securityguardtesting.com</b> folder (not public_html, which belongs to cfpsonline.com). AdSense gives you its contents.</p>
<?php admin_foot();
