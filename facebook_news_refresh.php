<?php

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}
if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'XMLHttpRequest') {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/includes/functions.php';
session_write_close();
ignore_user_abort(true);
header('Cache-Control: no-store');

try {
    syncFacebookNews(getDB());
    http_response_code(204);
} catch (PDOException $error) {
    error_log('Facebook news background refresh failed.');
    http_response_code(503);
}
