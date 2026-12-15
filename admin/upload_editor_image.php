<?php
require_once __DIR__ . '/../includes/functions.php';

if (!isLoggedIn()) {
    jsonResponse([
        'message' => 'กรุณาเข้าสู่ระบบใหม่ก่อนอัปโหลดรูปภาพ',
    ], 401);
}
if (isReportTeacher()) {
    jsonResponse(['message' => 'บัญชีครูมีสิทธิ์ใช้งานเมนูรายงานผลการดำเนินงาน'], 403);
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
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

$upload = uploadFile($_FILES['file'], 'editor', ['orient_jpeg' => true]);

if (empty($upload['success'])) {
    jsonResponse([
        'message' => $upload['message'] ?? 'ไม่สามารถอัปโหลดรูปภาพได้',
    ], 422);
}

jsonResponse([
    'location' => BASE_URL . '/' . ltrim((string)$upload['path'], '/'),
]);
