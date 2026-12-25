<?php
declare(strict_types=1);
@ini_set('display_errors', '0');

/**
 * HTTPS Cached Cover Proxy for External Document Covers (e.g. http://pattana.dole.go.th/...)
 * - Zero SSRF: fetches ONLY the trusted cover_url stored in the `downloads` table by numeric ID.
 * - Eliminates Mixed Content blocking on HTTPS sites when upstream hosts are HTTP-only.
 * - Caches verified raster images locally in cache/doc-covers/ for 30 days.
 */
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/sena_official_docs_library.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) {
    http_response_code(400);
    exit;
}

try {
    $db = getDB();
    ensureDownloadsCoverColumn($db);
    $stmt = $db->prepare('SELECT cover_url FROM downloads WHERE id = ? AND is_active = 1 LIMIT 1');
    $stmt->execute([$id]);
    $coverUrl = trim((string)($stmt->fetchColumn() ?: ''));
} catch (Throwable $e) {
    http_response_code(503);
    exit;
}

if ($coverUrl === '' || !preg_match('#^https?://#i', $coverUrl)) {
    http_response_code(404);
    exit;
}

$parsed = parse_url($coverUrl);
$host = strtolower((string)($parsed['host'] ?? ''));
if ($host === '' || $host === 'localhost' || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
    http_response_code(403);
    exit;
}
if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
    if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
        http_response_code(403);
        exit;
    }
}

$cacheDir = __DIR__ . '/cache/doc-covers';
if (!is_dir($cacheDir)) {
    @mkdir($cacheDir, 0755, true);
}

$hash = substr(sha1($coverUrl), 0, 12);
$baseKey = $id . '_' . $hash;
$ttl = 30 * 86400; // 30 days
$mimeByExt = [
    'jpg' => 'image/jpeg',
    'png' => 'image/png',
    'webp' => 'image/webp',
    'gif' => 'image/gif',
];

$serveImage = static function (string $filePath, string $mime): never {
    $mtime = (int)@filemtime($filePath);
    $etag = '"' . md5($filePath . '|' . $mtime . '|' . (int)@filesize($filePath)) . '"';
    header('Content-Type: ' . $mime);
    header('Cache-Control: public, max-age=2592000, immutable');
    header('X-Content-Type-Options: nosniff');
    header('ETag: ' . $etag);
    if (isset($_SERVER['HTTP_IF_NONE_MATCH']) && trim((string)$_SERVER['HTTP_IF_NONE_MATCH']) === $etag) {
        http_response_code(304);
        exit;
    }
    $size = @filesize($filePath);
    if ($size !== false) {
        header('Content-Length: ' . $size);
    }
    readfile($filePath);
    exit;
};

// 1. Serve from local disk cache if fresh
foreach ($mimeByExt as $ext => $mime) {
    $cached = $cacheDir . '/' . $baseKey . '.' . $ext;
    if (is_file($cached) && (time() - (int)filemtime($cached)) < $ttl && filesize($cached) > 0) {
        $serveImage($cached, $mime);
    }
}

// 2. Fetch upstream cover image (max 5 MB)
$maxBytes = 5 * 1024 * 1024;
$body = '';
$ok = false;

if (function_exists('curl_init')) {
    $ch = curl_init($coverUrl);
    if ($ch !== false) {
        $buffer = '';
        $overflow = false;
        curl_setopt_array($ch, [
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_USERAGENT => 'SenaHubCoverProxy/1.0',
            CURLOPT_WRITEFUNCTION => static function ($ch, string $chunk) use (&$buffer, &$overflow, $maxBytes): int {
                if (strlen($buffer) + strlen($chunk) > $maxBytes) {
                    $overflow = true;
                    return 0;
                }
                $buffer .= $chunk;
                return strlen($chunk);
            },
        ]);
        $execOk = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($execOk !== false && !$overflow && $httpCode >= 200 && $httpCode < 300 && $buffer !== '') {
            $body = $buffer;
            $ok = true;
        }
    }
}

if (!$ok) {
    // Fallback to stale cache if upstream is temporarily unavailable
    foreach ($mimeByExt as $ext => $mime) {
        $stale = $cacheDir . '/' . $baseKey . '.' . $ext;
        if (is_file($stale) && filesize($stale) > 0) {
            $serveImage($stale, $mime);
        }
    }
    http_response_code(502);
    exit;
}

// 3. Strictly validate image payload (reject HTML/SVG/non-image)
$info = @getimagesizefromstring($body);
$allowedMimes = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp',
    'image/gif' => 'gif',
];
$detectedMime = is_array($info) ? (string)($info['mime'] ?? '') : '';
if ($detectedMime === '' || !isset($allowedMimes[$detectedMime])) {
    http_response_code(415);
    exit;
}

$ext = $allowedMimes[$detectedMime];
$targetFile = $cacheDir . '/' . $baseKey . '.' . $ext;
$tmpFile = $targetFile . '.tmp.' . bin2hex(random_bytes(4));
if (@file_put_contents($tmpFile, $body) !== false) {
    @rename($tmpFile, $targetFile);
    $serveImage($targetFile, $detectedMime);
}

header('Content-Type: ' . $detectedMime);
header('Cache-Control: public, max-age=86400');
header('X-Content-Type-Options: nosniff');
echo $body;
