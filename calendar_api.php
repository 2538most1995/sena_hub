<?php
declare(strict_types=1);

/**
 * JSON API for Custom Agency Calendar
 * Public:
 * - GET  calendar_api.php?month=YYYY-MM[&category=...] (returns events + auto Thai public holidays)
 * - POST calendar_api.php?action=verify_code  (CSRF + school code unlock for teacher editing)
 * - POST calendar_api.php?action=lock_teacher (CSRF + clear teacher session unlock)
 * - POST calendar_api.php?action=save_event   (CSRF + teacher unlocked or admin)
 * - POST calendar_api.php?action=delete_event (CSRF + teacher unlocked or admin)
 *
 * Backend Admin Only (requires isLoggedIn()):
 * - GET  calendar_api.php?action=export[&month=YYYY-MM&category=...]
 * - GET  calendar_api.php?action=sample
 * - POST calendar_api.php?action=import
 */

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/agency_calendar.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$db = getDB();
ensureAgencyCalendarTable($db);

$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$action = trim((string)($_GET['action'] ?? ($_POST['action'] ?? 'list')));

$readJsonBody = static function (): array {
    $contentType = strtolower((string)($_SERVER['CONTENT_TYPE'] ?? ''));
    if (str_contains($contentType, 'application/json')) {
        $decoded = json_decode((string)file_get_contents('php://input'), true);
        return is_array($decoded) ? $decoded : [];
    }
    return [];
};

$extractCsrf = static function (array $body): string {
    $token = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? ''));
    if ($token === '' && isset($body['csrf_token']) && is_string($body['csrf_token'])) {
        $token = $body['csrf_token'];
    }
    return $token;
};

// Backend-only JSON sample / export / import
if ($action === 'sample') {
    if (!isLoggedIn()) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'message' => 'สำหรับผู้ดูแลระบบหลังบ้านเท่านั้น'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    header('Content-Disposition: attachment; filename="sena-calendar-template.json"');
    echo json_encode(
        agencyCalendarSamplePayload(),
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    exit;
}

if ($action === 'export') {
    if (!isLoggedIn()) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'message' => 'สำหรับผู้ดูแลระบบหลังบ้านเท่านั้น'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $month = is_string($_GET['month'] ?? null) && preg_match('/^\d{4}-\d{2}$/', $_GET['month']) ? $_GET['month'] : null;
    $category = is_string($_GET['category'] ?? null) ? trim($_GET['category']) : '';
    $filename = $month ? "sena-calendar-{$month}.json" : 'sena-calendar.json';
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    echo json_encode(
        agencyCalendarExportPayload($db, $month, $category),
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    exit;
}

if ($action === 'import') {
    if ($method !== 'POST') {
        header('Allow: POST');
        http_response_code(405);
        echo json_encode(['ok' => false, 'message' => 'Method Not Allowed'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if (!isLoggedIn()) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'message' => 'กรุณาเข้าสู่ระบบผู้ดูแลก่อนนำเข้าข้อมูล JSON'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $body = $readJsonBody();
    $csrf = $extractCsrf($body);
    if (!verifyCsrfToken($csrf)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'message' => 'โทเคนความปลอดภัยหมดอายุ กรุณารีเฟรชหน้าแล้วลองใหม่'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $mode = (string)($body['mode'] ?? ($_POST['mode'] ?? 'merge'));
    if ($mode === 'replace' && ($_SESSION['admin_role'] ?? '') !== 'admin') {
        http_response_code(403);
        echo json_encode(['ok' => false, 'message' => 'เฉพาะผู้ดูแลระบบ (Admin) เท่านั้นที่ใช้โหมดแทนที่ข้อมูลปฏิทินทั้งหมดได้'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $jsonRaw = '';
    if (!empty($body)) {
        if (isset($body['json']) && is_string($body['json'])) {
            $jsonRaw = $body['json'];
        } elseif (isset($body['events']) || array_is_list($body)) {
            $jsonRaw = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '';
        }
    } elseif (!empty($_FILES['json_file']['tmp_name']) && is_uploaded_file($_FILES['json_file']['tmp_name'])) {
        $jsonRaw = (string)file_get_contents($_FILES['json_file']['tmp_name']);
    } elseif (isset($_POST['json_payload']) && is_string($_POST['json_payload'])) {
        $jsonRaw = $_POST['json_payload'];
    }

    $result = agencyCalendarImportJson($db, $jsonRaw, $mode);
    if (empty($result['ok'])) {
        http_response_code(400);
    }
    echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// Teacher School-Code Unlock
if ($action === 'verify_code') {
    if ($method !== 'POST') {
        header('Allow: POST');
        http_response_code(405);
        echo json_encode(['ok' => false, 'message' => 'Method Not Allowed'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $body = $readJsonBody();
    if (!verifyCsrfToken($extractCsrf($body))) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'message' => 'แบบฟอร์มหมดอายุ กรุณารีเฟรชหน้าแล้วลองใหม่'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $code = (string)($body['school_code'] ?? ($_POST['school_code'] ?? ''));
    $result = agencyCalendarVerifySchoolCode($db, $code);
    if (empty($result['ok'])) {
        if (!empty($result['rate_limited'])) {
            header('Retry-After: 300');
            http_response_code(429);
        } else {
            http_response_code(403);
        }
    }
    echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($action === 'lock_teacher') {
    if ($method !== 'POST') {
        header('Allow: POST');
        http_response_code(405);
        echo json_encode(['ok' => false, 'message' => 'Method Not Allowed'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $body = $readJsonBody();
    if (!verifyCsrfToken($extractCsrf($body))) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'message' => 'โทเคนไม่ถูกต้อง'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    agencyCalendarLockTeacher();
    echo json_encode(['ok' => true, 'unlocked' => isLoggedIn()], JSON_UNESCAPED_UNICODE);
    exit;
}

// Teacher Add / Edit Event
if ($action === 'save_event') {
    if ($method !== 'POST') {
        header('Allow: POST');
        http_response_code(405);
        echo json_encode(['ok' => false, 'message' => 'Method Not Allowed'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $body = $readJsonBody();
    if (!verifyCsrfToken($extractCsrf($body))) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'message' => 'แบบฟอร์มหมดอายุ กรุณารีเฟรชหน้าแล้วลองใหม่'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if (!agencyCalendarTeacherUnlocked()) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'need_code' => true, 'message' => 'กรุณากรอกรหัสสถานศึกษาก่อนเพิ่มหรือแก้ไขกิจกรรม'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $input = !empty($body) ? $body : $_POST;
    $result = agencyCalendarSaveSingleEvent($db, $input);
    if (empty($result['ok'])) {
        http_response_code(400);
    }
    echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// Teacher Delete Event
if ($action === 'delete_event') {
    if ($method !== 'POST') {
        header('Allow: POST');
        http_response_code(405);
        echo json_encode(['ok' => false, 'message' => 'Method Not Allowed'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $body = $readJsonBody();
    if (!verifyCsrfToken($extractCsrf($body))) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'message' => 'แบบฟอร์มหมดอายุ กรุณารีเฟรชหน้าแล้วลองใหม่'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if (!agencyCalendarTeacherUnlocked()) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'need_code' => true, 'message' => 'กรุณากรอกรหัสสถานศึกษาก่อนลบกิจกรรม'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $delId = (int)($body['id'] ?? ($_POST['id'] ?? 0));
    if ($delId <= 0) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'ไม่พบรหัสกิจกรรมที่ต้องการลบ'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $db->prepare('DELETE FROM agency_calendar_events WHERE id = ?')->execute([$delId]);
    echo json_encode(['ok' => true, 'message' => 'ลบกิจกรรมออกจากปฏิทินเรียบร้อยแล้ว'], JSON_UNESCAPED_UNICODE);
    exit;
}

// Default: GET events + auto Thai public holidays for a month
$monthParam = is_string($_GET['month'] ?? null) ? trim($_GET['month']) : date('Y-m');
$monthYm = ($monthParam === 'all')
    ? null
    : (preg_match('/^\d{4}-\d{2}$/', $monthParam) ? $monthParam : date('Y-m'));
$category = is_string($_GET['category'] ?? null) ? trim($_GET['category']) : '';

$events = agencyCalendarGetEvents($db, $monthYm, $category, true);
$holidays = $monthYm !== null ? agencyCalendarGetMonthHolidays($monthYm) : [];

echo json_encode([
    'ok'               => true,
    'month'            => $monthYm ?? 'all',
    'today'            => date('Y-m-d'),
    'categories'       => agencyCalendarCategories(),
    'events'           => $events,
    'holidays'         => $holidays,
    'teacher_unlocked' => agencyCalendarTeacherUnlocked(),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
