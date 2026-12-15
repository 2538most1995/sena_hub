<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

function isHttpSuccessStatus($statusLine) {
    return is_string($statusLine) && (bool)preg_match('#\s2\d\d\s#', $statusLine);
}

function getHttpStatusCodeFromHeaders($headers) {
    if (!is_array($headers) || !isset($headers[0])) {
        return 0;
    }

    $statusLine = is_array($headers[0]) ? (string)end($headers[0]) : (string)$headers[0];
    if (preg_match('#\s(\d{3})\s#', $statusLine, $matches)) {
        return (int)$matches[1];
    }

    return 0;
}

function parseHeaderValue($headers, $key) {
    if (!is_array($headers)) {
        return '';
    }

    $target = strtolower($key);
    foreach ($headers as $headerKey => $headerValue) {
        if (strtolower((string)$headerKey) !== $target) {
            continue;
        }

        if (is_array($headerValue)) {
            $headerValue = end($headerValue);
        }

        return trim((string)$headerValue);
    }

    return '';
}

function isPublicIpAddress($ip) {
    return filter_var(
        $ip,
        FILTER_VALIDATE_IP,
        FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
    ) !== false;
}

function resolvePublicHostAddresses($host) {
    $host = strtolower(trim((string)$host, " \t\n\r\0\x0B."));
    if ($host === '' || $host === 'localhost' || str_ends_with($host, '.localhost')) {
        return [];
    }

    if (filter_var($host, FILTER_VALIDATE_IP)) {
        return isPublicIpAddress($host) ? [$host] : [];
    }

    $addresses = [];
    if (function_exists('dns_get_record')) {
        $records = @dns_get_record($host, DNS_A + DNS_AAAA);
        if (is_array($records)) {
            foreach ($records as $record) {
                if (!empty($record['ip'])) {
                    $addresses[] = $record['ip'];
                }
                if (!empty($record['ipv6'])) {
                    $addresses[] = $record['ipv6'];
                }
            }
        }
    }

    if (empty($addresses)) {
        $ipv4Addresses = @gethostbynamel($host);
        if (is_array($ipv4Addresses)) {
            $addresses = array_merge($addresses, $ipv4Addresses);
        }
    }

    $addresses = array_values(array_unique(array_filter($addresses)));
    if (empty($addresses)) {
        return [];
    }

    foreach ($addresses as $address) {
        if (!isPublicIpAddress($address)) {
            return [];
        }
    }

    return $addresses;
}

function isSafeFaviconUrl($url) {
    $parsed = parse_url((string)$url);
    if (!$parsed || empty($parsed['host'])) {
        return false;
    }

    $scheme = strtolower((string)($parsed['scheme'] ?? ''));
    if (!in_array($scheme, ['http', 'https'], true)) {
        return false;
    }

    return !empty(resolvePublicHostAddresses((string)$parsed['host']));
}

function createFaviconRequestContext() {
    return stream_context_create([
        'http' => [
            'timeout' => 4,
            'follow_location' => 0,
            'ignore_errors' => true,
            'user_agent' => 'Mozilla/5.0 (compatible; SenaWebBot/1.0)',
        ],
        'ssl' => [
            'verify_peer' => false,
            'verify_peer_name' => false,
        ],
    ]);
}

function resolveRedirectUrl($location, $currentUrl) {
    $location = trim((string)$location);
    if ($location === '') {
        return '';
    }

    if (preg_match('#^https?://#i', $location)) {
        return $location;
    }

    $parsed = parse_url((string)$currentUrl);
    if (!$parsed || empty($parsed['scheme']) || empty($parsed['host'])) {
        return '';
    }

    $origin = $parsed['scheme'] . '://' . $parsed['host'];
    if (!empty($parsed['port'])) {
        $origin .= ':' . (int)$parsed['port'];
    }

    if (strpos($location, '//') === 0) {
        return $parsed['scheme'] . ':' . $location;
    }

    if (strpos($location, '/') === 0) {
        return $origin . $location;
    }

    $basePath = (string)($parsed['path'] ?? '/');
    $basePath = preg_replace('#/[^/]*$#', '/', $basePath);
    return $origin . $basePath . $location;
}

function fetchHeadersSafely($url, $maxRedirects = 3) {
    for ($attempt = 0; $attempt <= $maxRedirects; $attempt++) {
        if (!isSafeFaviconUrl($url)) {
            return false;
        }

        $headers = @get_headers($url, true, createFaviconRequestContext());
        if (!$headers) {
            return false;
        }

        $status = getHttpStatusCodeFromHeaders($headers);
        if ($status >= 300 && $status < 400) {
            $location = parseHeaderValue($headers, 'Location');
            $nextUrl = resolveRedirectUrl($location, $url);
            if ($nextUrl === '' || $nextUrl === $url) {
                return false;
            }
            $url = $nextUrl;
            continue;
        }

        return $headers;
    }

    return false;
}

function fetchContentsSafely($url, $maxRedirects = 3) {
    for ($attempt = 0; $attempt <= $maxRedirects; $attempt++) {
        if (!isSafeFaviconUrl($url)) {
            return false;
        }

        $context = createFaviconRequestContext();
        $contents = @file_get_contents($url, false, $context);
        $headers = $http_response_header ?? [];
        $status = getHttpStatusCodeFromHeaders($headers);

        if ($status >= 300 && $status < 400) {
            $location = parseHeaderValue($headers, 'Location');
            $nextUrl = resolveRedirectUrl($location, $url);
            if ($nextUrl === '' || $nextUrl === $url) {
                return false;
            }
            $url = $nextUrl;
            continue;
        }

        if ($status >= 400) {
            return false;
        }

        return $contents;
    }

    return false;
}

function resolveFaviconCandidateUrl($href, $baseUrl, $scheme) {
    $href = trim((string)$href);
    if ($href === '') {
        return '';
    }

    if (preg_match('#^https?://#i', $href)) {
        return $href;
    }

    if (strpos($href, '//') === 0) {
        return $scheme . ':' . $href;
    }

    if (strpos($href, '/') === 0) {
        return $baseUrl . $href;
    }

    return $baseUrl . '/' . ltrim($href, '/');
}

function hasReachableFavicon($url) {
    if (!preg_match('#^https?://#i', $url)) {
        return false;
    }

    $headers = fetchHeadersSafely($url);
    if (!$headers) {
        return false;
    }

    $statusLine = '';
    if (isset($headers[0])) {
        if (is_array($headers[0])) {
            $statusLine = (string)end($headers[0]);
        } else {
            $statusLine = (string)$headers[0];
        }
    }

    if (!isHttpSuccessStatus($statusLine)) {
        return false;
    }

    $contentType = strtolower(parseHeaderValue($headers, 'Content-Type'));
    if ($contentType !== '' && strpos($contentType, 'image/') !== false) {
        return true;
    }

    return (bool)preg_match('/\.(ico|png|jpe?g|svg|webp)(\?.*)?$/i', $url);
}

function getFaviconExtension($url, $headers, $contents) {
    $contentType = strtolower(parseHeaderValue($headers, 'Content-Type'));
    $extension = strtolower(pathinfo((string)(parse_url($url, PHP_URL_PATH) ?: ''), PATHINFO_EXTENSION));

    $map = [
        'image/x-icon' => 'ico',
        'image/vnd.microsoft.icon' => 'ico',
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/jpg' => 'jpg',
        'image/svg+xml' => 'svg',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    foreach ($map as $type => $mappedExtension) {
        if ($contentType !== '' && strpos($contentType, $type) !== false) {
            return $mappedExtension;
        }
    }

    if (in_array($extension, ['ico', 'png', 'jpg', 'jpeg', 'svg', 'webp', 'gif'], true)) {
        return $extension === 'jpeg' ? 'jpg' : $extension;
    }

    if (is_string($contents) && preg_match('/^\s*<svg\b/i', $contents)) {
        return 'svg';
    }

    return 'png';
}

function cacheFaviconLocally($url) {
    $headers = fetchHeadersSafely($url);
    if (!$headers) {
        return '';
    }

    $contents = fetchContentsSafely($url);
    if (!is_string($contents) || $contents === '') {
        return '';
    }

    $size = strlen($contents);
    if ($size < 16 || $size > 1048576) {
        return '';
    }

    $contentType = strtolower(parseHeaderValue($headers, 'Content-Type'));
    $pathExtension = strtolower(pathinfo((string)(parse_url($url, PHP_URL_PATH) ?: ''), PATHINFO_EXTENSION));
    $looksLikeImage = strpos($contentType, 'image/') !== false
        || in_array($pathExtension, ['ico', 'png', 'jpg', 'jpeg', 'svg', 'webp', 'gif'], true)
        || preg_match('/^\s*<svg\b/i', $contents);

    if (!$looksLikeImage) {
        return '';
    }

    $extension = getFaviconExtension($url, $headers, $contents);
    if (!in_array($extension, ['ico', 'png', 'jpg', 'svg', 'webp', 'gif'], true)) {
        return '';
    }

    if ($extension === 'svg') {
        $svg = trim($contents);
        if (!preg_match('/^<svg\b/i', $svg) || preg_match('/<script\b|on\w+\s*=/i', $svg)) {
            return '';
        }
    } elseif ($extension !== 'ico' && @getimagesizefromstring($contents) === false) {
        return '';
    }

    $uploadDir = rtrim(UPLOAD_DIR, '/\\') . '/favicons/';
    if (!is_dir($uploadDir) && !@mkdir($uploadDir, 0755, true)) {
        return '';
    }

    $filename = 'favicon-' . sha1($url . '|' . $contents) . '.' . $extension;
    $filepath = $uploadDir . $filename;

    if (!is_file($filepath) && @file_put_contents($filepath, $contents, LOCK_EX) === false) {
        return '';
    }

    return 'uploads/favicons/' . $filename;
}

$rawUrl = trim((string)($_GET['url'] ?? ''));
if ($rawUrl === '') {
    jsonResponse(['success' => false, 'message' => 'กรุณากรอก URL ก่อน']);
}

if (!preg_match('#^[a-z][a-z0-9+.-]*://#i', $rawUrl)) {
    $rawUrl = 'https://' . ltrim($rawUrl, '/');
}

$url = normalizeUrlValue($rawUrl);
$parsed = parse_url($url);

if (!$parsed || empty($parsed['host'])) {
    jsonResponse(['success' => false, 'message' => 'URL ไม่ถูกต้อง']);
}

$scheme = strtolower((string)($parsed['scheme'] ?? 'https'));
if (!in_array($scheme, ['http', 'https'], true)) {
    jsonResponse(['success' => false, 'message' => 'รองรับเฉพาะลิงก์แบบ http หรือ https']);
}

$host = (string)$parsed['host'];
if (empty(resolvePublicHostAddresses($host))) {
    jsonResponse(['success' => false, 'message' => 'ไม่พบโดเมนนี้ในระบบ']);
}

$baseUrl = $scheme . '://' . $host;

$candidates = [];
$html = fetchContentsSafely($baseUrl);
if (is_string($html) && $html !== '') {
    if (preg_match_all('/<link\b[^>]*>/i', $html, $linkMatches)) {
        foreach ($linkMatches[0] as $tag) {
            if (!preg_match('/\brel\s*=\s*["\']?([^"\'>]+)["\']?/i', $tag, $relMatch)) {
                continue;
            }

            $relValue = strtolower(trim((string)$relMatch[1]));
            if (strpos($relValue, 'icon') === false) {
                continue;
            }

            if (!preg_match('/\bhref\s*=\s*["\']([^"\']+)["\']/i', $tag, $hrefMatch)) {
                continue;
            }

            $resolved = resolveFaviconCandidateUrl($hrefMatch[1], $baseUrl, $scheme);
            if ($resolved !== '') {
                $candidates[] = $resolved;
            }
        }
    }
}

$candidates[] = $baseUrl . '/favicon.ico';
$candidates[] = $baseUrl . '/favicon.png';
$candidates[] = $baseUrl . '/apple-touch-icon.png';
$candidates[] = $baseUrl . '/apple-touch-icon-precomposed.png';

$uniqueCandidates = array_values(array_unique(array_filter($candidates)));
foreach ($uniqueCandidates as $candidateUrl) {
    if (hasReachableFavicon($candidateUrl)) {
        $cachedPath = cacheFaviconLocally($candidateUrl);
        jsonResponse([
            'success' => true,
            'favicon' => $cachedPath !== '' ? $cachedPath : $candidateUrl,
            'source' => $candidateUrl,
            'cached' => $cachedPath !== '',
        ]);
    }
}

jsonResponse(['success' => false, 'message' => 'ไม่พบไอคอนจากเว็บไซต์นี้']);
