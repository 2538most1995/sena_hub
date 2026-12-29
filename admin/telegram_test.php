<?php
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    jsonResponse([
        'success' => false,
        'message' => 'Method not allowed',
    ], 405);
}

requireValidCsrfToken();

$botToken = trim((string)($_POST['telegram_bot_token'] ?? ''));
$chatId = trim((string)($_POST['telegram_chat_id'] ?? ''));
$prefix = trim((string)($_POST['telegram_message_prefix'] ?? ''));
$siteName = trim((string)getSetting('site_name', 'เว็บไซต์'));
$adminUser = trim((string)($_SESSION['admin_fullname'] ?? 'Admin'));

if ($botToken === '' || $chatId === '') {
    jsonResponse([
        'success' => false,
        'message' => 'กรุณากรอก Telegram Bot Token และ Chat ID ก่อนทดสอบ',
    ], 422);
}

$messageLines = [];
$messageLines[] = $prefix !== '' ? $prefix : 'ทดสอบการแจ้งเตือนจากระบบเว็บไซต์';
$messageLines[] = 'ประเภท: ทดสอบระบบ Telegram';
$messageLines[] = 'เว็บไซต์: ' . $siteName;
$messageLines[] = 'ผู้ทดสอบ: ' . $adminUser;
$messageLines[] = 'เวลา: ' . date('Y-m-d H:i:s');
$messageLines[] = 'ผลลัพธ์: ถ้าเห็นข้อความนี้ แปลว่า Bot Token และ Chat ID ใช้งานได้';

$result = sendTelegramMessage($botToken, $chatId, implode("\n", $messageLines));

if (!empty($result['sent'])) {
    jsonResponse([
        'success' => true,
        'message' => 'ส่งข้อความทดสอบไป Telegram เรียบร้อยแล้ว',
    ]);
}

jsonResponse([
    'success' => false,
    'message' => trim((string)($result['error'] ?? 'ไม่สามารถส่งข้อความทดสอบได้')),
], 422);
