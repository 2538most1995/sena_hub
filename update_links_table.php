<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/config/database.php';
$db = getDB();
try {
    $db->exec("ALTER TABLE quick_links MODIFY icon VARCHAR(255) DEFAULT 'link'");
    $db->exec("ALTER TABLE quick_links ADD COLUMN icon_type ENUM('lucide', 'image') DEFAULT 'lucide' AFTER url");
    $db->exec("ALTER TABLE quick_links ADD COLUMN image_url VARCHAR(500) AFTER icon_type");
    echo "Success";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
