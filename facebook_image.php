<?php
declare(strict_types=1);

/**
 * Self-healing, locally-cached cover image endpoint for Facebook posts.
 * Runs session-free so browsers fetch multiple covers on news.php in parallel.
 */
define('SENA_NO_SESSION', true);
define('SENA_FAST_ENDPOINT', true);

header('X-Content-Type-Options: nosniff');

$postId = is_string($_GET['post'] ?? null) ? trim($_GET['post']) : '';
if ($postId === '' || !preg_match('/\A[A-Za-z0-9_-]{1,190}\z/', $postId)) {
    http_response_code(400);
    exit;
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/facebook_news.php';

try {
    $db = getDB();
    $feed = $db->query('SELECT page_id, enabled FROM facebook_news_feed WHERE id = 1')->fetch();
    $pageId = is_array($feed) && !empty($feed['page_id']) ? (string)$feed['page_id'] : '';
    if ($pageId === '' || empty($feed['enabled'])) {
        http_response_code(404);
        exit;
    }

    $relative = facebookNewsEnsureLocalCover($db, $pageId, $postId, true);
    if ($relative === '') {
        header('Cache-Control: public, max-age=300');
        http_response_code(404);
        exit;
    }

    $fullPath = __DIR__ . '/' . ltrim($relative, '/');
    if (!is_file($fullPath)) {
        http_response_code(404);
        exit;
    }

    $mtime = (int)filemtime($fullPath);
    $size = (int)filesize($fullPath);
    $etag = '"' . sha1($relative . '|' . $mtime . '|' . $size) . '"';

    header('Content-Type: image/jpeg');
    header('Cache-Control: public, max-age=2592000');
    header('ETag: ' . $etag);
    header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $mtime) . ' GMT');

    if (trim((string)($_SERVER['HTTP_IF_NONE_MATCH'] ?? '')) === $etag) {
        http_response_code(304);
        exit;
    }

    header('Content-Length: ' . $size);
    readfile($fullPath);
} catch (Throwable $error) {
    error_log('Facebook cover proxy failed: ' . $error->getMessage());
    http_response_code(503);
}
