<?php
require_once __DIR__ . '/includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(404);
    exit('ไม่พบเอกสารที่ต้องการดาวน์โหลด');
}

$download = getDownloadById($id, true);
if (!$download) {
    http_response_code(404);
    exit('ไม่พบเอกสารที่ต้องการดาวน์โหลด');
}

$localFilePath = resolveStoredUploadPath($download['file_path'] ?? '');
$externalUrl = normalizeUrlValue($download['file_url'] ?? '');

if ($localFilePath) {
    incrementDownloadCount($id);
    sendFileDownload($localFilePath, $download['title'] ?? 'download', $download['file_type'] ?? '');
}

if (isValidDownloadExternalUrl($externalUrl)) {
    incrementDownloadCount($id);
    header('Location: ' . $externalUrl, true, 302);
    exit;
}

http_response_code(404);
exit('ไม่พบไฟล์ที่ต้องการดาวน์โหลด');
