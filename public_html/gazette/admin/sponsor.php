<?php
require __DIR__ . '/_layout.php';
require_login();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$s = ['id' => 0, 'name' => '', 'slot' => array_key_first(AD_SLOTS), 'image' => '', 'link' => '', 'alt' => '',
      'starts_on' => date('Y-m-d'), 'ends_on' => '', 'weight' => 1, 'active' => 1, 'notes' => ''];
if ($id) {
    $q = db()->prepare('SELECT * FROM sponsors WHERE id=?');
    $q->execute([$id]);
    $s = $q->fetch() ?: exit('Sponsor not found.');
}
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $in = fn(string $k, int $max) => mb_substr(trim((string)($_POST[$k] ?? '')), 0, $max);
    $date = fn(string $k) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $_POST[$k] ?? '') ? $_POST[$k] : '';
    $s['name']      = $in('name', 120);
    $s['slot']      = isset(AD_SLOTS[$_POST['slot'] ?? '']) ? $_POST['slot'] : array_key_first(AD_SLOTS);
    $s['link']      = $in('link', 500);
    $s['alt']       = $in('alt', 200);
    $s['starts_on'] = $date('starts_on');
    $s['ends_on']   = $date('ends_on');
    $s['weight']    = max(1, min(10, (int)($_POST['weight'] ?? 1)));
    $s['active']    = isset($_POST['active']) ? 1 : 0;
    $s['notes']     = $in('notes', 2000);

    if ($s['name'] === '') $errors[] = 'Sponsor name is required.';
    if ($s['link'] !== '' && !filter_var($s['link'], FILTER_VALIDATE_URL) || ($s['link'] !== '' && !preg_match('#^https?://#i', $s['link']))) $errors[] = 'Link must be a full web address starting with https://';
    if ($s['starts_on'] && $s['ends_on'] && $s['ends_on'] < $s['starts_on']) $errors[] = 'End date is before the start date.';
    $new = save_upload('image', $errors);
    if ($new) {
        if ($s['image'] !== '') @unlink(UPLOAD_DIR . '/' . basename($s['image']));
        $s['image'] = $new;
    }
    if ($s['image'] === '' && !$errors) $errors[] = 'Upload the sponsor’s banner image.';

    if (!$errors) {
        $cols = ['name', 'slot', 'image', 'link', 'alt', 'starts_on', 'ends_on', 'weight', 'active', 'notes'];
        $vals = array_map(fn($c) => $s[$c], $cols);
        if ($id) {
            db()->prepare('UPDATE sponsors SET ' . implode('=?,', $cols) . '=? WHERE id=?')->execute([...$vals, $id]);
        } else {
            db()->prepare('INSERT INTO sponsors(' . implode(',', $cols) . ',created_at) VALUES(' . str_repeat('?,', count($cols)) . '?)')->execute([...$vals, now()]);
            $id = (int)db()->lastInsertId();
        }
        flash('Sponsor saved — status: ' . sponsor_status($s) . '.');
        header('Location: sponsors.php');
        exit;
    }
}

admin_head($id ? 'Edit sponsor' : 'New sponsor'); ?>
<div class="abar"><h1 style="margin:0"><?= $id ? 'Edit sponsor' : 'New sponsor' ?></h1><a class="abtn ghost" href="sponsors.php">‹ All sponsors</a></div>
<?php foreach ($errors as $er): ?><p class="msg err"><?= e($er) ?></p><?php endforeach ?>
<form method="post" enctype="multipart/form-data">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$id ?>">
  <div class="row">
    <div><label for="name">Sponsor name</label><input type="text" id="name" name="name" value="<?= e($s['name']) ?>" required maxlength="120"></div>
    <div><label for="slot">Where it shows</label>
      <select id="slot" name="slot"><?php foreach (AD_SLOTS as $k => [$label, $size]): ?><option value="<?= e($k) ?>"<?= $s['slot'] === $k ? ' selected' : '' ?>><?= e("$label ($size)") ?></option><?php endforeach ?></select></div>
  </div>

  <label for="image">Banner image</label>
  <?php if ($s['image'] !== ''): ?><p><img src="../uploads/<?= e(basename($s['image'])) ?>" alt="" style="max-width:100%;max-height:200px;display:block;border:1px solid var(--rule)"></p><?php endif ?>
  <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp,image/gif"<?= $s['image'] === '' ? ' required' : '' ?>>
  <p class="hint">Use the size shown next to the spot (for example 728×90 or 300×250). Upload it at double size for sharp screens. JPG, PNG, WebP or GIF, under <?= MAX_UPLOAD >> 20 ?> MB.</p>

  <label for="link">Link (where a click goes)</label>
  <input type="text" id="link" name="link" value="<?= e($s['link']) ?>" placeholder="https://sponsor-website.com/offer" maxlength="500">
  <label for="alt">Image description</label>
  <input type="text" id="alt" name="alt" value="<?= e($s['alt']) ?>" placeholder="e.g. Lone Star Security Academy — Level III classes enrolling now" maxlength="200">
  <p class="hint">Read aloud by screen readers and shown if the image can’t load.</p>

  <div class="row">
    <div><label for="starts_on">Start date</label><input type="date" id="starts_on" name="starts_on" value="<?= e($s['starts_on']) ?>" style="width:100%;font-size:16px;padding:10px"></div>
    <div><label for="ends_on">End date</label><input type="date" id="ends_on" name="ends_on" value="<?= e($s['ends_on']) ?>" style="width:100%;font-size:16px;padding:10px"><p class="hint">Leave empty to run until you pause it.</p></div>
    <div><label for="weight">Share of rotation</label>
      <select id="weight" name="weight"><?php for ($w = 1; $w <= 10; $w++): ?><option value="<?= $w ?>"<?= (int)$s['weight'] === $w ? ' selected' : '' ?>><?= $w === 1 ? '1 (normal)' : $w . '× as often' ?></option><?php endfor ?></select>
      <p class="hint">Only matters when several sponsors share a spot.</p></div>
  </div>

  <label for="notes">Private notes</label>
  <textarea id="notes" name="notes" style="min-height:90px" placeholder="e.g. Paid $300 for 3 months, invoice #1042, contact Maria"><?= e($s['notes']) ?></textarea>

  <label style="font-weight:400;margin-top:16px"><input type="checkbox" name="active"<?= $s['active'] ? ' checked' : '' ?>> <b>Active</b> — untick to pause without deleting</label>
  <p style="margin-top:24px"><button class="abtn red">Save sponsor</button> <a class="abtn ghost" href="sponsors.php">Cancel</a></p>
</form>
<?php admin_foot();
