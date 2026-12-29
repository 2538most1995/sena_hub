<?php
declare(strict_types=1);
header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' blob:; font-src 'self'; script-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
if (PHP_SAPI !== 'cli') {
    session_name('SENA_HUB_SESSION');
    session_set_cookie_params(['httponly'=>true,'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off','samesite'=>'Lax']);
    ini_set('session.use_strict_mode', '1');
    session_start();
}
function e($value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function db(): PDO {
    static $pdo;
    if (!$pdo) {
        $file = dirname(__DIR__).'/config/local.php';
        if (!is_file($file)) {
            $legacyFile = dirname(__DIR__, 2).'/config/local.php';
            if (is_file($legacyFile)) $file = $legacyFile;
        }
        if (!is_file($file)) throw new RuntimeException('ยังไม่ได้ตั้งค่าฐานข้อมูล');
        $c = require $file;
        $pdo = new PDO($c['dsn'], $c['username'], $c['password'], [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES=>false]);
        $pdo->exec("SET time_zone = '+07:00'");
    }
    return $pdo;
}
require_once __DIR__.'/navigation.php';
require_once __DIR__.'/management.php';
require_once __DIR__.'/portal-meta.php';
require_once __DIR__.'/sena-web-bridge.php';
function categories(): array { return array_column(category_definitions(),'label','key'); }
/** Read additional categories without changing the existing database schema. */
function system_categories(array $system, array $settings): array {
    $stored = json_decode($settings['system_categories_'.($system['id'] ?? 0)] ?? '', true);
    if (is_array($stored)) {
        $selected = array_values(array_filter(array_keys(categories()), fn($key)=>in_array($key, $stored, true)));
        if ($selected) return $selected;
    }
    $legacy = $system['category'] ?? '';
    return isset(categories()[$legacy]) ? [$legacy] : [];
}
function system_category_labels(array $system, array $settings): string {
    return implode(' · ', array_map(fn($key)=>categories()[$key], system_categories($system, $settings)));
}
function icons(): array { return ['school','users','building','book','chart-bar','file-text','compass','clipboard','certificate','apps']; }
function icon(string $name, string $class=''): string {
    if (!in_array($name, array_merge(icons(), ['search','arrow-up-right','arrow-right','menu-2','x','shield-lock','logout','plus','adjustments','home','device-mobile','link','star','star-filled','bell','user','phone','speakerphone','arrow-left','heart','stack']), true)) $name='apps';
    return '<img class="icon '.e($class).'" src="'.e(asset_base()).'assets/icons/'.e($name).'.svg" alt="" width="24" height="24">';
}
function asset_base(): string { return str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/admin/') ? '../' : ''; }
function settings(): array { return db()->query('SELECT setting_key, setting_value FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR); }
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function check_csrf(): void { if (!hash_equals(csrf(), (string)($_POST['csrf'] ?? ''))) { http_response_code(403); exit('คำขอหมดอายุ กรุณาโหลดหน้าใหม่'); } }
function valid_url(string $url): bool { return filter_var($url, FILTER_VALIDATE_URL) && in_array(strtolower((string)parse_url($url, PHP_URL_SCHEME)), ['http','https'], true) && !parse_url($url, PHP_URL_USER) && !parse_url($url, PHP_URL_PASS); }
function valid_agency_path(string $url): bool { return strlen($url) <= 2048 && (bool)preg_match('/^\/(?!\/)[a-zA-Z0-9._\/?#&=%-]*$/', $url) && !str_contains($url, '..'); }
function valid_system_url(string $url): bool { return valid_url($url) || valid_agency_path($url); }
function resolve_system_href(string $url): string { return valid_agency_path($url) ? '..'.$url : $url; }
function hub_public_url(string $url): string {
    $base = rtrim(trim($url), '/');
    $path = (string)parse_url($base, PHP_URL_PATH);
    return preg_match('/\.[a-z0-9]{1,8}$/i', $path) ? $base : $base.'/';
}
function require_account(): array {
    header('Cache-Control: no-store');
    if (empty($_SESSION['admin_id'])) { header('Location: login.php'); exit; }
    try {
        $stmt = db()->prepare('SELECT * FROM admins WHERE id=?'); $stmt->execute([$_SESSION['admin_id']]); $account = $stmt->fetch();
    } catch (Throwable $error) { unavailable($error); }
    if (!$account || !($account['active'] ?? 1) || !in_array($account['role'] ?? 'admin', ['admin','teacher'], true)) { $_SESSION=[]; header('Location: login.php'); exit; }
    $fingerprint = hash('sha256', $account['password_hash']);
    if (isset($_SESSION['account_fingerprint']) && !hash_equals($_SESSION['account_fingerprint'], $fingerprint)) { $_SESSION=[]; header('Location: login.php'); exit; }
    $_SESSION['account_fingerprint'] = $fingerprint;
    $_SESSION['admin_username'] = $account['username'];
    return $account;
}
function require_admin(): void {
    $account = require_account();
    if (($account['role'] ?? 'admin') !== 'admin') { header('Location: account.php'); exit; }
}
function head(string $title, string $bodyClass='', string $description='ศูนย์รวมบริการดิจิทัลสำหรับครูและบุคลากร สกร.ระดับอำเภอเสนา รวมระบบงานการศึกษา ห้องสมุด และเอกสารออนไลน์ไว้ในที่เดียว'): void {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = (string)($_SERVER['HTTP_HOST'] ?? '');
    $path = strtok((string)($_SERVER['REQUEST_URI'] ?? '/'), '?') ?: '/';
    $canonical = $host !== '' ? $scheme . '://' . $host . $path : '';
?>
<!doctype html><html lang="th"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#6d28d9"><meta name="description" content="<?= e($description) ?>"><?php if ($canonical !== '' && $bodyClass === 'portal'): ?><link rel="canonical" href="<?= e($canonical) ?>"><?php endif; ?><title><?= e($title) ?> · SENA Digital Hub</title><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Noto+Sans+Thai:wght@400;500;600;700&display=swap"><link rel="icon" type="image/png" sizes="32x32" href="<?= asset_base() ?>assets/favicon/favicon-32.png"><link rel="icon" type="image/png" sizes="16x16" href="<?= asset_base() ?>assets/favicon/favicon-16.png"><link rel="apple-touch-icon" sizes="180x180" href="<?= asset_base() ?>assets/favicon/apple-touch-icon.png"><link rel="stylesheet" href="<?= asset_base() ?>assets/css/app.css?v=portal-v6"><script defer src="<?= asset_base() ?>assets/js/app.js?v=portal-v6"></script><?php if($bodyClass==='portal'): ?><link rel="stylesheet" href="assets/css/portal.css?v=portal-v6"><?php elseif(str_contains($bodyClass,'admin-ui')): ?><link rel="stylesheet" href="<?= asset_base() ?>assets/css/admin.css?v=portal-v6"><?php endif; ?></head><body class="<?= e($bodyClass) ?>"><?php if ($bodyClass === 'portal'): ?><a class="hub-skip-link" href="#hub-main-content">ข้ามไปยังเนื้อหา</a><?php endif; ?>
<?php }
function brand(string $home='./'): void { ?><a class="brand" href="<?= e($home) ?>"><img class="brand-logo" src="<?= asset_base() ?>assets/images/sena-logo.png" width="49" height="49" alt="ตรา สกร.เสนา"><span><strong>SENA <span>DIGITAL HUB</span></strong><small>ศูนย์รวมระบบดิจิทัล สกร.เสนา</small></span></a><?php }
function unavailable(Throwable $error): void { error_log((string)$error); http_response_code(503); head('ระบบยังไม่พร้อม'); echo '<main class="auth-card"><h1>กำลังเตรียมระบบ</h1><p>กรุณาตรวจสอบการตั้งค่าฐานข้อมูล หรือติดต่อผู้ดูแลระบบ</p><a href="./">ลองอีกครั้ง</a></main></body></html>'; exit; }
