<?php
require __DIR__ . '/_layout.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    csrf_check();
    $q = db()->prepare('SELECT image, name FROM sponsors WHERE id=?');
    $q->execute([(int)$_POST['delete']]);
    if ($row = $q->fetch()) {
        if ($row['image'] !== '') @unlink(UPLOAD_DIR . '/' . basename($row['image']));
        db()->prepare('DELETE FROM sponsor_stats WHERE sponsor_id=?')->execute([(int)$_POST['delete']]);
        db()->prepare('DELETE FROM sponsors WHERE id=?')->execute([(int)$_POST['delete']]);
        flash('Deleted sponsor “' . $row['name'] . '”.');
    }
    header('Location: sponsors.php');
    exit;
}

// Report download (CSV) for one sponsor
if (isset($_GET['csv'])) {
    $q = db()->prepare('SELECT * FROM sponsors WHERE id=?');
    $q->execute([(int)$_GET['csv']]);
    if ($s = $q->fetch()) {
        $r = db()->prepare('SELECT day, views, clicks FROM sponsor_stats WHERE sponsor_id=? ORDER BY day');
        $r->execute([$s['id']]);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . slugify($s['name']) . '-ad-report.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Date', 'Views', 'Clicks', 'Click rate']);
        foreach ($r as $row) fputcsv($out, [$row['day'], $row['views'], $row['clicks'], $row['views'] ? round($row['clicks'] / $row['views'] * 100, 2) . '%' : '']);
        exit;
    }
}

$since = date('Y-m-d', strtotime('-29 days'));
$rows = db()->query("SELECT s.*,
    COALESCE((SELECT SUM(views)  FROM sponsor_stats WHERE sponsor_id=s.id), 0) AS tv,
    COALESCE((SELECT SUM(clicks) FROM sponsor_stats WHERE sponsor_id=s.id), 0) AS tc,
    COALESCE((SELECT SUM(views)  FROM sponsor_stats WHERE sponsor_id=s.id AND day>='$since'), 0) AS mv,
    COALESCE((SELECT SUM(clicks) FROM sponsor_stats WHERE sponsor_id=s.id AND day>='$since'), 0) AS mc
    FROM sponsors s ORDER BY s.slot, s.name")->fetchAll();
$rate = fn($c, $v) => $v ? number_format($c / $v * 100, 1) . '%' : '—';

admin_head('Sponsors'); ?>
<div class="abar"><h1 style="margin:0">Sponsors (<?= count($rows) ?>)</h1><a class="abtn red" href="sponsor.php">+ New sponsor</a></div>
<?= flash() ?>
<p>Upload a sponsor’s banner, choose where it shows and for which dates. Several sponsors in one spot take turns. When a spot has no live sponsor, your AdSense code from <a href="ads.php" style="color:var(--blue)">Ad codes</a> shows instead.</p>
<?php if (!$rows): ?>
  <p class="empty">No sponsors yet. Click “New sponsor” to add the first one.</p>
<?php else: ?>
<table>
  <thead><tr><th>Sponsor</th><th>Spot</th><th>Status</th><th style="text-align:right">Last 30 days</th><th style="text-align:right">All time</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $s): $st = sponsor_status($s); ?>
    <tr>
      <td><a href="sponsor.php?id=<?= (int)$s['id'] ?>" style="font-weight:600"><?= e($s['name']) ?></a>
        <?php if ($s['image']): ?><br><img src="../uploads/<?= e(basename($s['image'])) ?>" alt="" style="max-width:160px;max-height:60px;margin-top:6px"><?php endif ?></td>
      <td><?= e(AD_SLOTS[$s['slot']][0] ?? $s['slot']) ?></td>
      <td><span class="pill <?= $st === 'Live' ? 'pub' : ($st === 'Scheduled' ? 'sch' : '') ?>"><?= $st ?></span>
        <br><small><?= $s['starts_on'] ? e(nice_date($s['starts_on'])) : 'Now' ?> – <?= $s['ends_on'] ? e(nice_date($s['ends_on'])) : 'no end' ?></small></td>
      <td style="text-align:right;white-space:nowrap"><?= number_format((int)$s['mv']) ?> views<br><?= number_format((int)$s['mc']) ?> click<?= $s['mc'] == 1 ? '' : 's' ?> · <?= $rate($s['mc'], $s['mv']) ?></td>
      <td style="text-align:right;white-space:nowrap"><?= number_format((int)$s['tv']) ?> views<br><?= number_format((int)$s['tc']) ?> click<?= $s['tc'] == 1 ? '' : 's' ?> · <?= $rate($s['tc'], $s['tv']) ?></td>
      <td style="white-space:nowrap">
        <a href="sponsor.php?id=<?= (int)$s['id'] ?>">Edit</a> ·
        <a href="sponsors.php?csv=<?= (int)$s['id'] ?>">Report (CSV)</a> ·
        <form method="post" style="display:inline" onsubmit="return confirm('Delete this sponsor and its stats?')">
          <?= csrf_field() ?><button name="delete" value="<?= (int)$s['id'] ?>" style="background:none;border:0;color:var(--red);cursor:pointer;font:inherit;padding:0">Delete</button>
        </form>
      </td>
    </tr>
  <?php endforeach ?>
  </tbody>
</table>
<p class="hint">Views and clicks leave out signed-in staff and known search-engine bots. The report download lists views and clicks per day, ready to send to the sponsor.</p>
<?php endif ?>
<?php admin_foot();
