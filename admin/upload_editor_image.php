<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/gdrive_storage.php';

if (!isLoggedIn()) {
    jsonResponse([
        'message' => 'กรุณาเข้าสู่ระบบใหม่ก่อนอัปโหลดรูปภาพ',
    ], 401);
}
if (isReportTeacher()) {
    jsonResponse(['message' => 'บัญชีครูมีสิทธิ์ใช้งานเมนูรายงานผลการดำเนินงาน'], 403);
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    jsonResponse([
        'message' => 'คำขอไม่ถูกต้อง',
    ], 405);
}

requireValidCsrfToken();

if (empty($_FILES['file']['name'])) {
    jsonResponse([
        'message' => 'กรุณาเลือกไฟล์รูปภาพก่อนอัปโหลด',
    ], 422);
}

$extension = strtolower(pathinfo((string)$_FILES['file']['name'], PATHINFO_EXTENSION));
$allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

if (!in_array($extension, $allowedExtensions, true)) {
    jsonResponse([
        'message' => 'รองรับเฉพาะไฟล์รูปภาพประเภท JPG, PNG, GIF และ WEBP',
    ], 422);
}

$db = getDB();
$upload = gdriveHandleAdminUpload($db, $_FILES['file'], 'editor', '', 'editor', true, 'news_photo');

if (empty($upload['success'])) {
    jsonResponse([
        'message' => $upload['message'] ?? 'ไม่สามารถอัปโหลดรูปภาพได้',
    ], 422);
}

$location = ($upload['storage'] ?? '') === 'gdrive'
    ? (string)$upload['image_url']
    : BASE_URL . '/' . ltrim((string)$upload['path'], '/');

jsonResponse([
    'location' => $location,
    'storage' => (string)($upload['storage'] ?? 'local'),
]);
