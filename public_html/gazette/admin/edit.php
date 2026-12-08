<?php
require __DIR__ . '/_layout.php';
require_login();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$a = ['id' => 0, 'title' => '', 'slug' => '', 'section' => 'articles', 'category' => CATEGORIES[0], 'summary' => '',
      'body' => '', 'author' => '', 'author_title' => '', 'reviewer' => '', 'image' => '', 'featured' => 0, 'status' => 'draft', 'published_at' => now()];
if ($id) {
    $q = db()->prepare('SELECT * FROM articles WHERE id=?');
    $q->execute([$id]);
    $a = $q->fetch() ?: exit('Article not found.');
}
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $in = fn(string $k, int $max) => mb_substr(trim((string)($_POST[$k] ?? '')), 0, $max);
    $a['title']    = $in('title', 200);
    $a['summary']  = $in('summary', 400);
    $a['body']     = $in('body', 100000);
    $a['author']   = $in('author', 100);
    $a['author_title'] = $in('author_title', 100);
    $a['reviewer'] = $in('reviewer', 150);
    $a['section']  = isset(SECTIONS[$_POST['section'] ?? '']) ? $_POST['section'] : 'articles';
    $a['category'] = in_array($_POST['category'] ?? '', CATEGORIES, true) ? $_POST['category'] : '';
    $a['status']   = ($_POST['status'] ?? '') === 'published' ? 'published' : 'draft';
    $a['featured'] = isset($_POST['featured']) ? 1 : 0;
    $ts = strtotime((string)($_POST['published_at'] ?? ''));
    $a['published_at'] = $ts ? date('Y-m-d H:i:s', $ts) : now();
    $slugIn = slugify($in('slug', 80) ?: $a['title']);

    if ($a['title'] === '') $errors[] = 'Title is required.';

    // Image upload
    $f = $_FILES['image'] ?? null;
    if ($f && $f['error'] !== UPLOAD_ERR_NO_FILE) {
        $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', IMAGETYPE_GIF => 'gif'];
        $info = $f['error'] === UPLOAD_ERR_OK ? @getimagesize($f['tmp_name']) : false;
        if ($f['error'] !== UPLOAD_ERR_OK) $errors[] = 'Image upload failed (it may be larger than the server allows).';
        elseif ($f['size'] > MAX_UPLOAD) $errors[] = 'Image must be under ' . (MAX_UPLOAD >> 20) . ' MB.';
        elseif (!$info || !isset($types[$info[2]])) $errors[] = 'Image must be a JPG, PNG, WebP or GIF.';
        else {
            if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);
            $name = date('Ymd') . '-' . bin2hex(random_bytes(6)) . '.' . $types[$info[2]];
            if (move_uploaded_file($f['tmp_name'], UPLOAD_DIR . '/' . $name)) {
                if ($a['image'] !== '') @unlink(UPLOAD_DIR . '/' . basename($a['image']));
                $a['image'] = $name;
            } else $errors[] = 'Could not save the image. Check that the uploads folder is writable.';
        }
    } elseif (isset($_POST['remove_image']) && $a['image'] !== '') {
        @unlink(UPLOAD_DIR . '/' . basename($a['image']));
        $a['image'] = '';
    }

    if (!$errors) {
        $a['slug'] = unique_slug($slugIn, $id);
        $pdo = db();
        $pdo->beginTransaction();
        if ($a['featured']) $pdo->prepare('UPDATE articles SET featured=0 WHERE id<>?')->execute([$id]);
        $cols = ['title', 'slug', 'section', 'category', 'summary', 'body', 'author', 'author_title', 'reviewer', 'image', 'featured', 'status', 'published_at'];
        $vals = array_map(fn($c) => $a[$c], $cols);
        if ($id) {
            $pdo->prepare('UPDATE articles SET ' . implode('=?,', $cols) . '=?, updated_at=? WHERE id=?')->execute([...$vals, now(), $id]);
        } else {
            $pdo->prepare('INSERT INTO articles(' . implode(',', $cols) . ',created_at,updated_at) VALUES(' . str_repeat('?,', count($cols)) . '?,?)')->execute([...$vals, now(), now()]);
            $id = (int)$pdo->lastInsertId();
        }
        $pdo->commit();
        flash('Saved' . ($a['status'] === 'published' ? ($a['published_at'] > now() ? ' — scheduled for ' . nice_date($a['published_at']) : ' and published') : ' as draft') . '.');
        header('Location: edit.php?id=' . $id);
        exit;
    }
}

admin_head($id ? 'Edit article' : 'New article'); ?>
<div class="abar"><h1 style="margin:0"><?= $id ? 'Edit article' : 'New article' ?></h1>
  <?php if ($id): ?><a class="abtn ghost" href="<?= e(art_url($a)) ?>" target="_blank">Preview ›</a><?php endif ?></div>
<?= flash() ?>
<?php foreach ($errors as $er): ?><p class="msg err"><?= e($er) ?></p><?php endforeach ?>

<form method="post" enctype="multipart/form-data">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$id ?>">

  <label for="title">Headline</label>
  <input type="text" id="title" name="title" value="<?= e($a['title']) ?>" required maxlength="200">

  <label for="summary">Summary</label>
  <input type="text" id="summary" name="summary" value="<?= e($a['summary']) ?>" maxlength="400">
  <p class="hint">Answer the headline’s question in one or two plain sentences (about 155 characters). It appears as the “Quick answer” box, on cards, and in Google and AI search results.</p>

  <div class="row">
    <div><label for="section">Section</label>
      <select id="section" name="section"><?php foreach (SECTIONS as $k => $v): ?><option value="<?= e($k) ?>"<?= $a['section'] === $k ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach ?></select></div>
    <div><label for="category">Category</label>
      <select id="category" name="category"><?php foreach (CATEGORIES as $c): ?><option<?= $a['category'] === $c ? ' selected' : '' ?>><?= e($c) ?></option><?php endforeach ?></select></div>
    <div><label for="author">Author</label>
      <input type="text" id="author" name="author" value="<?= e($a['author']) ?>" maxlength="100"></div>
  </div>
  <div class="row">
    <div><label for="author_title">Author’s title and credentials</label>
      <input type="text" id="author_title" name="author_title" value="<?= e($a['author_title']) ?>" maxlength="100" placeholder="e.g. Licensed Psychologist">
      <p class="hint">Named, qualified authors help Google and AI tools trust health-related articles.</p></div>
    <div><label for="reviewer">Reviewed by (optional)</label>
      <input type="text" id="reviewer" name="reviewer" value="<?= e($a['reviewer']) ?>" maxlength="150" placeholder="e.g. Dr. Jane Smith, PhD, Licensed Psychologist"></div>
  </div>

  <label for="body">Article text</label>
  <textarea id="body" name="body"><?= e($a['body']) ?></textarea>
  <p class="hint">Leave a blank line between paragraphs. <b>## </b>Subheading · <b>&gt; </b>Pull quote · <b>- </b>bullet list · <b>**bold**</b> · <i>*italic*</i> · [link text](https://example.com)<br>FAQ (shows in Google and AI answers): a line starting <b>Q: </b> followed on the next line by <b>A: </b> — one blank line between each question. Tip: end articles with a “## Frequently asked questions” heading and 2–4 Q/A pairs.</p>

  <label for="image">Photo</label>
  <?php if ($a['image'] !== ''): ?>
    <p><img src="../uploads/<?= e(basename($a['image'])) ?>" alt="" style="max-width:280px;display:block;margin-bottom:8px">
    <label style="display:inline;font-weight:400"><input type="checkbox" name="remove_image"> Remove photo</label></p>
  <?php endif ?>
  <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp,image/gif">
  <p class="hint">JPG, PNG, WebP or GIF, under <?= MAX_UPLOAD >> 20 ?> MB. Wide photos (about 2:1) look best. No photo = a drawn badge placeholder.</p>

  <div class="row">
    <div><label for="status">Status</label>
      <select id="status" name="status"><option value="draft">Draft (hidden)</option><option value="published"<?= $a['status'] === 'published' ? ' selected' : '' ?>>Published</option></select></div>
    <div><label for="pa">Publish date and time</label>
      <input type="datetime-local" id="pa" name="published_at" value="<?= e(date('Y-m-d\TH:i', strtotime($a['published_at']))) ?>">
      <p class="hint">A future time schedules the post.</p></div>
    <div><label for="slug">Web address</label>
      <input type="text" id="slug" name="slug" value="<?= e($a['slug']) ?>" maxlength="80" placeholder="made from headline">
      <p class="hint"><?= e(SITE_URL) ?>…/ — don’t change it after publishing.</p></div>
  </div>

  <label style="font-weight:400"><input type="checkbox" name="featured"<?= $a['featured'] ? ' checked' : '' ?>> <b>Lead story</b> — show as the big story at the top of the home page</label>

  <p style="margin-top:24px"><button class="abtn red">Save article</button> <a class="abtn ghost" href="index.php">Cancel</a></p>
</form>
<?php admin_foot();
