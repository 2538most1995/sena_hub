<?php
declare(strict_types=1);

/**
 * Public & Admin JSON API for Custom Agency Calendar
 * - GET  calendar_api.php?month=YYYY-MM[&category=...]
 * - GET  calendar_api.php?action=export[&month=YYYY-MM&category=...]
 * - GET  calendar_api.php?action=sample
 * - POST calendar_api.php?action=import (authenticated admin + CSRF token)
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

if ($action === 'sample') {
    header('Content-Disposition: attachment; filename="sena-calendar-template.json"');
    echo json_encode(
        agencyCalendarSamplePayload(),
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    exit;
}

if ($action === 'export') {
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
        http_response_code(405);
        echo json_encode(['ok' => false, 'message' => 'Method Not Allowed'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if (!isLoggedIn()) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'message' => 'กรุณาเข้าสู่ระบบผู้ดูแลก่อนนำเข้าข้อมูลลงฐานข้อมูล'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $csrf = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? ''));
    $mode = (string)($_POST['mode'] ?? 'merge');
    $jsonRaw = '';

    $contentType = strtolower((string)($_SERVER['CONTENT_TYPE'] ?? ''));
    if (str_contains($contentType, 'application/json')) {
        $body = json_decode((string)file_get_contents('php://input'), true);
        if (is_array($body)) {
            if ($csrf === '' && isset($body['csrf_token']) && is_string($body['csrf_token'])) {
                $csrf = $body['csrf_token'];
            }
            if (isset($body['mode']) && is_string($body['mode'])) {
                $mode = $body['mode'];
            }
            if (isset($body['json']) && is_string($body['json'])) {
                $jsonRaw = $body['json'];
            } elseif (isset($body['events']) || array_is_list($body)) {
                $jsonRaw = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '';
            }
        }
    } elseif (!empty($_FILES['json_file']['tmp_name']) && is_uploaded_file($_FILES['json_file']['tmp_name'])) {
        $jsonRaw = (string)file_get_contents($_FILES['json_file']['tmp_name']);
    } elseif (isset($_POST['json_payload']) && is_string($_POST['json_payload'])) {
        $jsonRaw = $_POST['json_payload'];
    }

    if (!verifyCsrfToken($csrf)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'message' => 'โทเคนความปลอดภัยหมดอายุ กรุณารีเฟรชหน้าแล้วลองใหม่'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $result = agencyCalendarImportJson($db, $jsonRaw, $mode);
    if (empty($result['ok'])) {
        http_response_code(400);
    }
    echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// Default: GET events for a month (or all if month=all)
$monthParam = is_string($_GET['month'] ?? null) ? trim($_GET['month']) : date('Y-m');
$monthYm = ($monthParam === 'all')
    ? null
    : (preg_match('/^\d{4}-\d{2}$/', $monthParam) ? $monthParam : date('Y-m'));
$category = is_string($_GET['category'] ?? null) ? trim($_GET['category']) : '';

$events = agencyCalendarGetEvents($db, $monthYm, $category, true);

echo json_encode([
    'ok'         => true,
    'month'      => $monthYm ?? 'all',
    'today'      => date('Y-m-d'),
    'categories' => agencyCalendarCategories(),
    'events'     => $events,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
