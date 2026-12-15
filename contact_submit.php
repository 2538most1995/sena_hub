<?php
require_once __DIR__.'/includes/functions.php';
require_once __DIR__.'/includes/sena_operations.php';
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    jsonResponse(['success'=>false,'message'=>'กรุณาส่งข้อมูลผ่านแบบฟอร์ม'],405);
}
try {
    $result = senaSubmitContact($_POST);
    jsonResponse($result, $result['status']);
} catch (Throwable $e) {
    error_log('SENA contact submission failed');
    jsonResponse(['success'=>false,'message'=>'ส่งข้อความไม่สำเร็จ กรุณาลองอีกครั้ง'],500);
}
