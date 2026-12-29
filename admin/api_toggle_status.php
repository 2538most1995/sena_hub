<?php
/**
 * API for toggling status of items
 */
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    jsonResponse(['success' => false, 'message' => 'Invalid method'], 405);
}

requireValidCsrfToken();

$table = trim((string)($_POST['table'] ?? ''));
$id = (int)($_POST['id'] ?? 0);
$status = !empty($_POST['status']) ? 1 : 0;

$allowedTables = ['news', 'articles', 'downloads', 'banners', 'quick_links', 'custom_pages', 'newsletters', 'operation_reports', 'homepage_sections', 'agency_personnel', 'sidebar_executives'];
if (!in_array($table, $allowedTables, true) || $id <= 0) {
    jsonResponse(['success' => false, 'message' => 'Invalid request'], 422);
}

$db = getDB();
if ($table === 'operation_reports' && $status) {
    $stmt = $db->prepare("UPDATE operation_reports SET is_active = 1 WHERE id = ? AND
                         (is_activity_report = 0 OR (target_group <> '' AND result_summary <> '' AND budget_used IS NOT NULL))");
    $stmt->execute([$id]);
    if (!$stmt->rowCount()) {
        $report = getOperationReportById($id, false);
        if (!$report) {
            jsonResponse(['success' => false, 'message' => 'ไม่พบรายงาน'], 404);
        }
        if ($report['is_activity_report'] && !activityReportHasResults($report)) {
            jsonResponse(['success' => false, 'message' => 'กรอกกลุ่มเป้าหมาย ผลการดำเนินงาน และงบประมาณที่ใช้ก่อนเผยแพร่'], 422);
        }
    }
    jsonResponse(['success' => true]);
}
$stmt = $db->prepare("UPDATE `$table` SET is_active = ? WHERE id = ?");
$stmt->execute([$status, $id]);

jsonResponse(['success' => true]);
