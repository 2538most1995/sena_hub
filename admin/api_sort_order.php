<?php
/**
 * API for saving drag-and-drop sort orders
 */
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    jsonResponse(['success' => false, 'message' => 'Invalid method'], 405);
}

requireValidCsrfToken();

$entity = trim((string)($_POST['entity'] ?? ''));
$rawIds = $_POST['ids'] ?? [];
$scopeValue = $_POST['scope_value'] ?? null;

if (!is_array($rawIds)) {
    $rawIds = [$rawIds];
}

$ids = [];
foreach ($rawIds as $rawId) {
    $id = (int)$rawId;
    if ($id > 0 && !in_array($id, $ids, true)) {
        $ids[] = $id;
    }
}

if (count($ids) < 2) {
    jsonResponse(['success' => false, 'message' => 'ต้องมีอย่างน้อย 2 รายการในการจัดลำดับ'], 422);
}

$configs = [
    'banners' => [
        'table' => 'banners',
        'start_at' => 0,
    ],
    'downloads' => [
        'table' => 'downloads',
        'start_at' => 0,
    ],
    'quick_links' => [
        'table' => 'quick_links',
        'start_at' => 0,
    ],
    'homepage_sections' => [
        'table' => 'homepage_sections',
        'start_at' => 0,
    ],
    'sidebar_executives' => [
        'table' => 'sidebar_executives',
        'start_at' => 0,
    ],
    'operation_reports' => [
        'table' => 'operation_reports',
        'scope_field' => 'report_type',
        'allowed_scopes' => ['lifelong', 'self_development', 'qualification'],
        'start_at' => 0,
    ],
    'agency_personnel' => [
        'table' => 'agency_personnel',
        'scope_field' => 'tier',
        'allowed_scopes' => ['executive', 'civil_servant', 'employee', 'contractor'],
        'start_at' => 1,
    ],
    'menus' => [
        'table' => 'menus',
        'scope_field' => 'parent_id',
        'start_at' => 1,
    ],
];

if (!isset($configs[$entity])) {
    jsonResponse(['success' => false, 'message' => 'ไม่รองรับการจัดลำดับของรายการนี้'], 422);
}

$config = $configs[$entity];
$table = $config['table'];
$db = getDB();

$whereSql = '';
$params = [];
$normalizedScopeValue = $scopeValue;

if (!empty($config['scope_field'])) {
    $scopeField = $config['scope_field'];

    if ($entity === 'menus') {
        if ($scopeValue === '__root__' || $scopeValue === '' || $scopeValue === null) {
            $normalizedScopeValue = null;
            $whereSql = " WHERE {$scopeField} IS NULL";
        } else {
            $normalizedScopeValue = (int)$scopeValue;
            $whereSql = " WHERE {$scopeField} = ?";
            $params[] = $normalizedScopeValue;
        }
    } else {
        $normalizedScopeValue = trim((string)$scopeValue);
        if ($normalizedScopeValue === '' || !in_array($normalizedScopeValue, $config['allowed_scopes'] ?? [], true)) {
            jsonResponse(['success' => false, 'message' => 'ไม่พบกลุ่มลำดับที่ต้องการจัดเรียง'], 422);
        }
        $whereSql = " WHERE {$scopeField} = ?";
        $params[] = $normalizedScopeValue;
    }
}

$stmt = $db->prepare("SELECT id FROM `{$table}`{$whereSql} ORDER BY sort_order ASC, id ASC");
$stmt->execute($params);
$existingIds = array_map(static function ($row) {
    return (int)$row['id'];
}, $stmt->fetchAll());

$sortedExisting = $existingIds;
$sortedIncoming = $ids;
sort($sortedExisting);
sort($sortedIncoming);

if ($sortedExisting !== $sortedIncoming) {
    jsonResponse(['success' => false, 'message' => 'ข้อมูลลำดับไม่ตรงกับรายการปัจจุบัน กรุณารีเฟรชหน้าแล้วลองใหม่'], 409);
}

$updateStmt = $db->prepare("UPDATE `{$table}` SET sort_order = ? WHERE id = ?");

try {
    $db->beginTransaction();

    foreach ($ids as $index => $id) {
        $updateStmt->execute([(int)$config['start_at'] + $index, $id]);
    }

    if ($entity === 'menus') {
        normalizeMenuSortOrders($db, $normalizedScopeValue);
    }

    $db->commit();
} catch (Throwable $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    jsonResponse(['success' => false, 'message' => 'บันทึกลำดับไม่สำเร็จ'], 500);
}

jsonResponse(['success' => true]);
