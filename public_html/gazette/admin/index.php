<?php
require __DIR__ . '/_layout.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    csrf_check();
    $q = db()->prepare('SELECT image, title FROM articles WHERE id=?');
    $q->execute([(int)$_POST['delete']]);
    if ($row = $q->fetch()) {
        if ($row['image'] !== '') @unlink(UPLOAD_DIR . '/' . basename($row['image']));
        db()->prepare('DELETE FROM articles WHERE id=?')->execute([(int)$_POST['delete']]);
        flash('Deleted “' . $row['title'] . '”.');
    }
    header('Location: index.php');
    exit;
}

$rows = db()->query('SELECT id, slug, title, section, category, status, featured, published_at FROM articles ORDER BY published_at DESC, id DESC')->fetchAll();
admin_head('Articles'); ?>
<div class="abar"><h1 style="margin:0">Articles (<?= count($rows) ?>)</h1><a class="abtn red" href="edit.php">+ New article</a></div>
<?= flash() ?>
<?php if (!$rows): ?>
  <p class="empty">No articles yet. Click “New article” to write one.</p>
<?php else: ?>
<table>
  <thead><tr><th>Title</th><th>Section</th><th>Status</th><th>Date</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r):
      $sched = $r['status'] === 'published' && $r['published_at'] > now(); ?>
    <tr>
      <td><a href="edit.php?id=<?= (int)$r['id'] ?>" style="font-weight:600"><?= e($r['title']) ?></a><?= $r['featured'] ? ' <span class="pill">★ Lead</span>' : '' ?></td>
      <td><?= e(SECTIONS[$r['section']] ?? $r['section']) ?><br><small><?= e($r['category']) ?></small></td>
      <td><span class="pill <?= $sched ? 'sch' : ($r['status'] === 'published' ? 'pub' : '') ?>"><?= $sched ? 'Scheduled' : ucfirst(e($r['status'])) ?></span></td>
      <td style="white-space:nowrap"><?= e(date('M j, Y g:ia', strtotime($r['published_at']))) ?></td>
      <td style="white-space:nowrap">
        <a href="<?= e(art_url($r)) ?>">View</a> ·
        <a href="edit.php?id=<?= (int)$r['id'] ?>">Edit</a> ·
        <form method="post" style="display:inline" onsubmit="return confirm('Delete this article permanently?')">
          <?= csrf_field() ?><button name="delete" value="<?= (int)$r['id'] ?>" style="background:none;border:0;color:var(--red);cursor:pointer;font:inherit;padding:0">Delete</button>
        </form>
      </td>
    </tr>
  <?php endforeach ?>
  </tbody>
</table>
<?php endif ?>
<?php admin_foot();
