<?php
declare(strict_types=1);

/* ---- Settings you may change ---- */
const SITE_NAME   = 'The Guardian Gazette';
const PUBLISHER   = 'Safeguard Testing Services';
const MAIN_SITE   = 'https://securityguardtesting.com/';
const SITE_URL    = 'https://securityguardtesting.com/gazette/';   // full public address of the Gazette, with trailing slash
const BASE        = '/gazette/';                                   // the same, path only
const DEFAULT_IMAGE = 'https://securityguardtesting.com/hero-guard.jpg'; // share image when an article has no photo
const GTM_ID      = 'GTM-WL6DJZ7X';  // Google Tag Manager container (can be changed in Admin › Ad codes)
const PUBLISHER_LOGO = 'https://securityguardtesting.com/logo-white.png';
const SITE_TAG    = 'Texas & New Mexico Security Compliance Journal';
const TIMEZONE    = 'America/Chicago';
const MAX_UPLOAD  = 5 * 1024 * 1024;           // 5 MB per image
const PER_PAGE    = 12;
const CATEGORIES  = ['Texas Compliance', 'New Mexico Compliance', 'Hiring & Liability', 'Industry News', 'Licensing', 'Training', 'Safety', 'Community'];
/* One-line intro shown on each category page (also its meta description). */
const CATEGORY_INFO = [
    'Texas Compliance'      => 'Texas DPS licensing rules for security officers: Level III and IV commissions, Form PSP-13 and the MMPI-3 requirement.',
    'New Mexico Compliance' => 'New Mexico security guard licensing, including the Level 3 firearm suitability evaluation.',
    'Hiring & Liability'    => 'Pre-employment screening, negligent-hiring risk and documentation for security agencies.',
    'Industry News'         => 'Changes in psychological testing and security officer licensing that affect guards and agencies.',
    'Licensing'             => 'How security officer licenses work, from application to renewal.',
    'Training'              => 'Practical training guidance for security officers.',
    'Safety'                => 'On-the-job safety for security officers.',
    'Community'             => 'Stories about the people who work in security.',
];
/* Ad slots: key => [label, size hint]. Paste ad code for each in Admin > Ads. */
const AD_SLOTS    = ['header' => ['Top banner', '728×90'], 'sidebar' => ['Sidebar', '300×250'], 'article' => ['Inside articles', '728×90 or responsive'], 'feed' => ['Between home sections', '728×90']];
const SECTIONS    = ['articles' => 'Security Guard Articles', 'human' => 'Human Interest'];
/* --------------------------------- */

/* PHP 7.4 support: functions that only exist in PHP 8 */
if (!function_exists('str_starts_with')) { function str_starts_with(string $h, string $n): bool { return $n === '' || strncmp($h, $n, strlen($n)) === 0; } }
if (!function_exists('str_contains'))    { function str_contains(string $h, string $n): bool { return $n === '' || strpos($h, $n) !== false; } }

define('ROOT', dirname(__DIR__));
define('DATA_DIR', ROOT . '/data');
define('UPLOAD_DIR', ROOT . '/uploads');

date_default_timezone_set(TIMEZONE);
ini_set('display_errors', '0');
ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;
    if (!is_dir(DATA_DIR)) mkdir(DATA_DIR, 0750, true);
    $pdo = new PDO('sqlite:' . DATA_DIR . '/site.db');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA journal_mode=WAL');
    $pdo->exec("
      CREATE TABLE IF NOT EXISTS users(
        id INTEGER PRIMARY KEY, username TEXT UNIQUE NOT NULL, pass_hash TEXT NOT NULL);
      CREATE TABLE IF NOT EXISTS articles(
        id INTEGER PRIMARY KEY,
        slug TEXT UNIQUE NOT NULL,
        title TEXT NOT NULL,
        section TEXT NOT NULL DEFAULT 'articles',
        category TEXT NOT NULL DEFAULT '',
        summary TEXT NOT NULL DEFAULT '',
        body TEXT NOT NULL DEFAULT '',
        author TEXT NOT NULL DEFAULT '',
        image TEXT NOT NULL DEFAULT '',
        featured INTEGER NOT NULL DEFAULT 0,
        status TEXT NOT NULL DEFAULT 'draft',
        published_at TEXT NOT NULL,
        created_at TEXT NOT NULL,
        updated_at TEXT NOT NULL);
      CREATE INDEX IF NOT EXISTS idx_pub ON articles(status, published_at);
      CREATE TABLE IF NOT EXISTS sponsors(
        id INTEGER PRIMARY KEY, name TEXT NOT NULL, slot TEXT NOT NULL, image TEXT NOT NULL DEFAULT '',
        link TEXT NOT NULL DEFAULT '', alt TEXT NOT NULL DEFAULT '', starts_on TEXT NOT NULL DEFAULT '',
        ends_on TEXT NOT NULL DEFAULT '', weight INTEGER NOT NULL DEFAULT 1, active INTEGER NOT NULL DEFAULT 1,
        notes TEXT NOT NULL DEFAULT '', created_at TEXT NOT NULL);
      CREATE TABLE IF NOT EXISTS sponsor_stats(
        sponsor_id INTEGER NOT NULL, day TEXT NOT NULL, views INTEGER NOT NULL DEFAULT 0, clicks INTEGER NOT NULL DEFAULT 0,
        PRIMARY KEY(sponsor_id, day));
      CREATE TABLE IF NOT EXISTS settings(key TEXT PRIMARY KEY, value TEXT NOT NULL);
      CREATE TABLE IF NOT EXISTS login_attempts(ip TEXT NOT NULL, ts INTEGER NOT NULL);
    ");
    // Columns added after the first release
    $cols = array_column($pdo->query('PRAGMA table_info(articles)')->fetchAll(), 'name');
    foreach (['author_title' => "TEXT NOT NULL DEFAULT ''", 'reviewer' => "TEXT NOT NULL DEFAULT ''"] as $c => $def) {
        if (!in_array($c, $cols, true)) $pdo->exec("ALTER TABLE articles ADD COLUMN $c $def");
    }
    $ucols = array_column($pdo->query('PRAGMA table_info(users)')->fetchAll(), 'name');
    // Existing accounts (made by setup.php) become owners
    foreach (['role' => "TEXT NOT NULL DEFAULT 'owner'", 'name' => "TEXT NOT NULL DEFAULT ''", 'active' => 'INTEGER NOT NULL DEFAULT 1',
              'ver' => 'INTEGER NOT NULL DEFAULT 1', 'last_login' => "TEXT NOT NULL DEFAULT ''", 'created_at' => "TEXT NOT NULL DEFAULT ''"] as $c => $def) {
        if (!in_array($c, $ucols, true)) $pdo->exec("ALTER TABLE users ADD COLUMN $c $def");
    }
    return $pdo;
}

/* ---------- helpers ---------- */
function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function now(): string { return date('Y-m-d H:i:s'); }

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_check(): void
{
    $t = $_POST['csrf'] ?? $_GET['csrf'] ?? '';
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) { http_response_code(400); exit('Invalid form token. Go back and try again.'); }
}

function is_admin(): bool { return !empty($_SESSION['uid']); }
/* The signed-in account, or null. Disabled accounts and changed passwords end other sessions at once. */
function current_user(): ?array
{
    static $u = false;
    if ($u !== false) return $u;
    $u = null;
    if (!is_admin()) return null;
    $q = db()->prepare('SELECT * FROM users WHERE id=? AND active=1');
    $q->execute([(int)$_SESSION['uid']]);
    $row = $q->fetch();
    if ($row && (int)$row['ver'] === (int)($_SESSION['ver'] ?? 0)) $u = $row;
    return $u;
}
function is_owner(): bool { $u = current_user(); return $u !== null && $u['role'] === 'owner'; }
function require_login(): void
{
    if (!is_admin()) { header('Location: login.php'); exit; }
    if (!current_user()) { $_SESSION = []; session_destroy(); header('Location: login.php'); exit; }
    // sign out after 2 hours idle
    if (time() - ($_SESSION['seen'] ?? 0) > 7200) { session_destroy(); header('Location: login.php?timeout=1'); exit; }
    $_SESSION['seen'] = time();
}
function require_owner(): void
{
    require_login();
    if (!is_owner()) { http_response_code(403); exit('Only an owner can do this.'); }
}

function slugify(string $s): string
{
    $s = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $s), '-'));
    return substr($s ?: 'article', 0, 80);
}
function unique_slug(string $base, int $ignoreId = 0): string
{
    $slug = $base; $n = 2;
    $q = db()->prepare('SELECT 1 FROM articles WHERE slug=? AND id<>?');
    while (true) { $q->execute([$slug, $ignoreId]); if (!$q->fetchColumn()) return $slug; $slug = $base . '-' . $n++; }
}

function read_minutes(string $body): int { return max(1, (int)round(str_word_count(strip_tags($body)) / 220)); }
function nice_date(string $d): string { return date('M j, Y', strtotime($d)); }

/* Article body: blank line = new paragraph. "- " lines = bullet list. "Q: …" line + "A: …" line = FAQ item. "## " = subheading, "> " = pull quote,
   **bold**, *italic*, [link text](https://example.com) */
function render_body(string $text): string
{
    $out = '';
    foreach (preg_split("/\R{2,}/", trim(str_replace("\r", '', $text))) as $block) {
        $block = trim($block);
        if ($block === '') continue;
        $h = e($block);
        $h = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $h);
        $h = preg_replace('/(?<![*\w])\*(?!\s)(.+?)(?<!\s)\*(?![*\w])/s', '<em>$1</em>', $h);
        $h = preg_replace('/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/', '<a href="$2" rel="noopener">$1</a>', $h);
        if (preg_match('/^Q: (.+?)\nA: (.+)$/s', $block)) {
            [$q, $ans] = explode("\nA: ", substr($h, 3), 2);
            $out .= '<div class="faq"><h3>' . $q . '</h3><p>' . nl2br($ans, false) . '</p></div>';
        }
        elseif (preg_match('/^[•-] /', $block)) $out .= '<ul>' . implode('', array_map(fn($l) => '<li>' . preg_replace('/^[•-] /u', '', trim($l)) . '</li>', explode("\n", $h))) . '</ul>';
        elseif (str_starts_with($block, '## '))  $out .= '<h2>' . substr($h, 3) . '</h2>';
        elseif (str_starts_with($block, '> '))   $out .= '<p class="pull">' . preg_replace('/^&gt; ?/m', '', $h) . '</p>';
        else                                     $out .= '<p>' . nl2br($h, false) . '</p>';
    }
    return $out;
}

function faq_items(string $text): array
{
    $items = [];
    foreach (preg_split("/\R{2,}/", trim(str_replace("\r", '', $text))) as $b) {
        if (preg_match('/^Q: (.+?)\nA: (.+)$/s', trim($b), $m)) $items[] = [trim($m[1]), trim(preg_replace('/\*\*|\[([^\]]+)\]\([^)]+\)/', '$1', $m[2]))];
    }
    return $items;
}

function art_url(array $a, bool $abs = false): string { return ($abs ? SITE_URL : BASE) . rawurlencode($a['slug']) . '/'; }
function cat_url(string $c, bool $abs = false): string { return ($abs ? SITE_URL : BASE) . 'category/' . slugify($c) . '/'; }
function section_url(string $sec, bool $abs = false): string { return ($abs ? SITE_URL : BASE) . ($sec === 'human' ? 'human-interest/' : 'articles/'); }
function art_image_abs(array $a): string
{
    return $a['image'] !== '' ? SITE_URL . 'uploads/' . rawurlencode(basename($a['image'])) : DEFAULT_IMAGE;
}
function iso(string $d): string { return date('c', strtotime($d)); }
function excerpt(string $s, int $n = 155): string
{
    $s = trim(preg_replace('/\s+/', ' ', $s));
    return mb_strlen($s) <= $n ? $s : rtrim(mb_substr($s, 0, $n - 1), " ,.;:-") . '…';
}

/* Picture for an article: the uploaded photo, or a drawn placeholder. */
function art_img(array $a, string $class = 'art'): string
{
    if ($a['image'] !== '' && is_file(UPLOAD_DIR . '/' . basename($a['image']))) {
        return '<img class="' . $class . '" src="' . BASE . 'uploads/' . e(basename($a['image'])) . '" alt="' . e($a['title']) . '" loading="lazy">';
    }
    $bg = $a['section'] === 'human' ? '#a96420' : '#1e1b1d';
    $label = e(strtoupper($a['category'] ?: SECTIONS[$a['section']] ?? ''));
    return '<svg class="' . $class . '" viewBox="0 0 300 170" role="img" aria-label="' . e($a['title']) . '">'
        . '<rect width="300" height="170" fill="' . $bg . '"/><rect y="128" width="300" height="42" fill="#000" opacity=".25"/>'
        . '<path d="M150 30l34 12v27c0 22-15 38-34 46-19-8-34-24-34-46V42Z" fill="#ffba6f"/>'
        . '<path d="m136 72 10 10 18-21" fill="none" stroke="#1e1b1d" stroke-width="7" stroke-linecap="round" stroke-linejoin="round"/>'
        . '<text x="150" y="155" text-anchor="middle" font-family="Inter,sans-serif" font-weight="700" font-size="15" fill="#fff">' . $label . '</text></svg>';
}

/* Published = status "published" and publish time reached (so future dates act as scheduled posts). */
function published_where(): string { return "status='published' AND published_at<=:now"; }

function find_articles(array $f = [], int $limit = 12, int $offset = 0): array
{
    [$sql, $p] = article_filter($f);
    $st = db()->prepare("SELECT * FROM articles WHERE $sql ORDER BY published_at DESC, id DESC LIMIT $limit OFFSET $offset");
    $st->execute($p);
    return $st->fetchAll();
}
function count_articles(array $f = []): int
{
    [$sql, $p] = article_filter($f);
    $st = db()->prepare("SELECT COUNT(*) FROM articles WHERE $sql");
    $st->execute($p);
    return (int)$st->fetchColumn();
}
function article_filter(array $f): array
{
    $w = [published_where()]; $p = [':now' => now()];
    if (!empty($f['section']))  { $w[] = 'section=:sec';  $p[':sec'] = $f['section']; }
    if (!empty($f['category'])) { $w[] = 'category=:cat'; $p[':cat'] = $f['category']; }
    if (!empty($f['exclude']))  { $w[] = 'id NOT IN (' . implode(',', array_map('intval', $f['exclude'])) . ')'; }
    if (!empty($f['q']))        { $w[] = '(title LIKE :q OR summary LIKE :q OR body LIKE :q)'; $p[':q'] = '%' . $f['q'] . '%'; }
    return [implode(' AND ', $w), $p];
}

function setting(string $k): string
{
    $q = db()->prepare('SELECT value FROM settings WHERE key=?');
    $q->execute([$k]);
    return (string)$q->fetchColumn();
}
function set_setting(string $k, string $v): void
{
    db()->prepare('INSERT OR REPLACE INTO settings(key, value) VALUES(?, ?)')->execute([$k, $v]);
}

/* Saves an uploaded image from $_FILES[$field]. Returns the new file name, '' if none was sent, or null on error. */
function save_upload(string $field, array &$errors): ?string
{
    $f = $_FILES[$field] ?? null;
    if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) return '';
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', IMAGETYPE_GIF => 'gif'];
    $info = $f['error'] === UPLOAD_ERR_OK ? @getimagesize($f['tmp_name']) : false;
    if ($f['error'] !== UPLOAD_ERR_OK) { $errors[] = 'Image upload failed (it may be larger than the server allows).'; return null; }
    if ($f['size'] > MAX_UPLOAD) { $errors[] = 'Image must be under ' . (MAX_UPLOAD >> 20) . ' MB.'; return null; }
    if (!$info || !isset($types[$info[2]])) { $errors[] = 'Image must be a JPG, PNG, WebP or GIF.'; return null; }
    if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);
    $name = date('Ymd') . '-' . bin2hex(random_bytes(6)) . '.' . $types[$info[2]];
    if (!move_uploaded_file($f['tmp_name'], UPLOAD_DIR . '/' . $name)) { $errors[] = 'Could not save the image. Check that the uploads folder is writable.'; return null; }
    return $name;
}

/* ---------- Sponsors ---------- */
function is_bot(): bool
{
    return (bool)preg_match('/bot|crawl|spider|slurp|preview|fetch|monitor|curl|wget|python|headless|lighthouse/i', $_SERVER['HTTP_USER_AGENT'] ?? 'bot');
}
function sponsor_status(array $s): string
{
    $today = date('Y-m-d');
    if (!$s['active']) return 'Paused';
    if ($s['starts_on'] !== '' && $s['starts_on'] > $today) return 'Scheduled';
    if ($s['ends_on'] !== '' && $s['ends_on'] < $today) return 'Ended';
    return 'Live';
}
function sponsor_count(int $id, string $col): void
{
    if (is_admin() || is_bot() || !in_array($col, ['views', 'clicks'], true)) return;
    db()->prepare('INSERT OR IGNORE INTO sponsor_stats(sponsor_id, day) VALUES(?, ?)')->execute([$id, date('Y-m-d')]);
    db()->prepare("UPDATE sponsor_stats SET $col = $col + 1 WHERE sponsor_id=? AND day=?")->execute([$id, date('Y-m-d')]);
}
/* Picks one live sponsor for a slot; sponsors with a higher weight show more often. */
function pick_sponsor(string $slot): ?array
{
    $today = date('Y-m-d');
    $q = db()->prepare("SELECT * FROM sponsors WHERE slot=? AND active=1 AND image<>''
                        AND (starts_on='' OR starts_on<=?) AND (ends_on='' OR ends_on>=?)");
    $q->execute([$slot, $today, $today]);
    $list = $q->fetchAll();
    if (!$list) return null;
    $total = array_sum(array_map(fn($s) => max(1, (int)$s['weight']), $list));
    $r = random_int(1, $total);
    foreach ($list as $s) { $r -= max(1, (int)$s['weight']); if ($r <= 0) return $s; }
    return $list[0];
}

/* Ad slot: a live paid sponsor first; otherwise the AdSense/ad-network code pasted in Admin › Ads.
   Empty slots show nothing to visitors and a dashed placeholder to signed-in staff. */
function ad(string $slot): string
{
    if ($s = pick_sponsor($slot)) {
        sponsor_count((int)$s['id'], 'views');
        $img = '<img src="' . BASE . 'uploads/' . e(basename($s['image'])) . '" alt="' . e($s['alt'] ?: $s['name']) . '" loading="lazy">';
        $inner = $s['link'] !== '' ? '<a href="' . BASE . 'go.php?id=' . (int)$s['id'] . '" rel="sponsored noopener" target="_blank">' . $img . '</a>' : $img;
        return '<div class="ad ad-' . e($slot) . '"><span class="ad-l">Sponsored</span>' . $inner . '</div>';
    }
    $code = trim(setting('ad_' . $slot));
    if ($code !== '') return '<div class="ad ad-' . e($slot) . '"><span class="ad-l">Advertisement</span>' . $code . '</div>';
    if (is_admin() && isset(AD_SLOTS[$slot])) {
        [$label, $size] = AD_SLOTS[$slot];
        return '<div class="ad ad-' . e($slot) . ' ad-empty">Ad slot: ' . e($label) . ' (' . e($size) . ') — add a sponsor or ad code in Admin</div>';
    }
    return '';
}
