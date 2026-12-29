<?php
declare(strict_types=1);

/**
 * Shared Quick-Link Favicon Fetcher & Custom Icon Uploader
 * Used by admin/api_fetch_favicon.php, admin/links.php, and api/ai_publish.php
 */

function senaFaviconIsPublicIp(string $ip): bool {
    return filter_var(
        $ip,
        FILTER_VALIDATE_IP,
        FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
    ) !== false;
}

function senaFaviconResolvePublicHost(string $host): array {
    $host = strtolower(trim($host, " \t\n\r\0\x0B."));
    if ($host === '' || $host === 'localhost' || str_ends_with($host, '.localhost')) {
        return [];
    }

    if (filter_var($host, FILTER_VALIDATE_IP)) {
        return senaFaviconIsPublicIp($host) ? [$host] : [];
    }

    $addresses = [];
    if (function_exists('dns_get_record')) {
        $records = @dns_get_record($host, DNS_A + DNS_AAAA);
        if (is_array($records)) {
            foreach ($records as $record) {
                if (!empty($record['ip'])) $addresses[] = (string)$record['ip'];
                if (!empty($record['ipv6'])) $addresses[] = (string)$record['ipv6'];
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
        if (!senaFaviconIsPublicIp($address)) {
            return [];
        }
    }

    return $addresses;
}

function senaFaviconIsSafeUrl(string $url): bool {
    $parsed = parse_url($url);
    if (!$parsed || empty($parsed['host'])) {
        return false;
    }
    $scheme = strtolower((string)($parsed['scheme'] ?? ''));
    if (!in_array($scheme, ['http', 'https'], true)) {
        return false;
    }
    return !empty(senaFaviconResolvePublicHost((string)$parsed['host']));
}

function senaFaviconResolveRelativeUrl(string $href, string $currentUrl): string {
    $href = html_entity_decode(trim($href), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    if ($href === '' || str_starts_with(strtolower($href), 'data:') || str_starts_with(strtolower($href), 'javascript:')) {
        return '';
    }
    if (preg_match('#^https?://#i', $href)) {
        return $href;
    }

    $parsed = parse_url($currentUrl);
    if (!$parsed || empty($parsed['scheme']) || empty($parsed['host'])) {
        return '';
    }

    $scheme = strtolower((string)$parsed['scheme']);
    $origin = $scheme . '://' . $parsed['host'] . (!empty($parsed['port']) ? ':' . (int)$parsed['port'] : '');

    if (str_starts_with($href, '//')) {
        return $scheme . ':' . $href;
    }
    if (str_starts_with($href, '/')) {
        return $origin . $href;
    }

    $basePath = (string)($parsed['path'] ?? '/');
    if ($basePath === '' || !str_contains($basePath, '/')) {
        $dirPath = '/';
    } elseif (str_ends_with($basePath, '/')) {
        $dirPath = $basePath;
    } else {
        $dirPath = (string)preg_replace('#/[^/]*$#', '/', $basePath);
    }

    $parts = explode('/', $dirPath . $href);
    $stack = [];
    foreach ($parts as $part) {
        if ($part === '' || $part === '.') continue;
        if ($part === '..') {
            array_pop($stack);
        } else {
            $stack[] = $part;
        }
    }
    return $origin . '/' . implode('/', $stack);
}

/**
 * @return array{ok:bool,status:int,content_type:string,body:string,final_url:string}
 */
function senaFaviconFetchUrlSafely(string $url, int $maxBytes = 1048576, int $maxRedirects = 5): array {
    $currentUrl = $url;
    $userAgent = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';

    for ($hop = 0; $hop <= $maxRedirects; $hop++) {
        $hopParsed = parse_url($currentUrl);
        $hopScheme = strtolower((string)($hopParsed['scheme'] ?? ''));
        $hopHost = strtolower((string)($hopParsed['host'] ?? ''));
        if (!in_array($hopScheme, ['http', 'https'], true) || $hopHost === '') {
            return ['ok' => false, 'status' => 0, 'content_type' => '', 'body' => '', 'final_url' => $currentUrl];
        }
        $resolvedIps = senaFaviconResolvePublicHost($hopHost);
        if (empty($resolvedIps)) {
            return ['ok' => false, 'status' => 0, 'content_type' => '', 'body' => '', 'final_url' => $currentUrl];
        }
        $pinnedIp = $resolvedIps[0];
        foreach ($resolvedIps as $candidateIp) {
            if (filter_var($candidateIp, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                $pinnedIp = $candidateIp;
                break;
            }
        }
        $hopPort = !empty($hopParsed['port']) ? (int)$hopParsed['port'] : ($hopScheme === 'https' ? 443 : 80);

        $status = 0;
        $contentType = '';
        $location = '';
        $body = '';

        if (function_exists('curl_init')) {
            $ch = curl_init($currentUrl);
            if ($ch === false) {
                return ['ok' => false, 'status' => 0, 'content_type' => '', 'body' => '', 'final_url' => $currentUrl];
            }

            $buffer = '';
            $headersMap = [];
            $curlOpts = [
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => 10,
                CURLOPT_ENCODING => '',
                CURLOPT_USERAGENT => $userAgent,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_HTTPHEADER => [
                    'Accept: text/html,application/xhtml+xml,image/avif,image/webp,image/png,image/svg+xml,image/x-icon,*/*;q=0.8',
                    'Accept-Language: th-TH,th;q=0.9,en;q=0.8',
                ],
                CURLOPT_HEADERFUNCTION => static function ($ch, string $headerLine) use (&$headersMap): int {
                    $len = strlen($headerLine);
                    $pos = strpos($headerLine, ':');
                    if ($pos !== false) {
                        $k = strtolower(trim(substr($headerLine, 0, $pos)));
                        $v = trim(substr($headerLine, $pos + 1));
                        $headersMap[$k] = $v;
                    }
                    return $len;
                },
                CURLOPT_WRITEFUNCTION => static function ($ch, string $chunk) use (&$buffer, $maxBytes): int {
                    if (strlen($buffer) + strlen($chunk) > $maxBytes) {
                        $remaining = $maxBytes - strlen($buffer);
                        if ($remaining > 0) {
                            $buffer .= substr($chunk, 0, $remaining);
                        }
                        return 0;
                    }
                    $buffer .= $chunk;
                    return strlen($chunk);
                },
            ];
            if (filter_var($hopHost, FILTER_VALIDATE_IP) === false) {
                $curlOpts[CURLOPT_RESOLVE] = ["{$hopHost}:{$hopPort}:{$pinnedIp}"];
            }
            curl_setopt_array($ch, $curlOpts);

            curl_exec($ch);
            $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $contentType = (string)($headersMap['content-type'] ?? curl_getinfo($ch, CURLINFO_CONTENT_TYPE) ?? '');
            $location = (string)($headersMap['location'] ?? '');
            if (PHP_VERSION_ID < 80000) {
                curl_close($ch);
            }
            $body = $buffer;
        } else {
            $ctx = stream_context_create([
                'http' => [
                    'timeout' => 8,
                    'follow_location' => 0,
                    'ignore_errors' => true,
                    'user_agent' => $userAgent,
                ],
                'ssl' => [
                    'verify_peer' => true,
                    'verify_peer_name' => true,
                ],
            ]);
            $raw = @file_get_contents($currentUrl, false, $ctx, 0, $maxBytes);
            $respHeaders = $http_response_header ?? [];
            foreach ($respHeaders as $hLine) {
                if (preg_match('#^HTTP/\S+\s+(\d{3})#i', $hLine, $m)) {
                    $status = (int)$m[1];
                } elseif (stripos($hLine, 'content-type:') === 0) {
                    $contentType = trim(substr($hLine, 13));
                } elseif (stripos($hLine, 'location:') === 0) {
                    $location = trim(substr($hLine, 9));
                }
            }
            $body = is_string($raw) ? $raw : '';
        }

        if ($status >= 300 && $status < 400 && $location !== '') {
            $nextUrl = senaFaviconResolveRelativeUrl($location, $currentUrl);
            if ($nextUrl === '' || $nextUrl === $currentUrl) {
                return ['ok' => false, 'status' => $status, 'content_type' => $contentType, 'body' => '', 'final_url' => $currentUrl];
            }
            $currentUrl = $nextUrl;
            continue;
        }

        return [
            'ok' => $status >= 200 && $status < 300 && $body !== '',
            'status' => $status,
            'content_type' => strtolower($contentType),
            'body' => $body,
            'final_url' => $currentUrl,
        ];
    }

    return ['ok' => false, 'status' => 0, 'content_type' => '', 'body' => '', 'final_url' => $currentUrl];
}

function senaFaviconExtractFromHtml(string $html, string $pageUrl): array {
    if ($html === '') return [];

    $resolveBase = $pageUrl;
    if (preg_match('/<base\b[^>]*\bhref\s*=\s*(?:"([^"]+)"|\'([^\']+)\'|([^\s>]+))/i', $html, $baseMatch)) {
        $baseHref = $baseMatch[1] ?: ($baseMatch[2] ?: ($baseMatch[3] ?? ''));
        $resolvedBase = senaFaviconResolveRelativeUrl($baseHref, $pageUrl);
        if ($resolvedBase !== '') {
            $resolveBase = $resolvedBase;
        }
    }

    $found = [];
    if (preg_match_all('/<link\b[^>]*>/i', $html, $linkMatches)) {
        foreach ($linkMatches[0] as $tag) {
            if (!preg_match('/\brel\s*=\s*(?:"([^"]+)"|\'([^\']+)\'|([^\s>]+))/i', $tag, $relMatch)) {
                continue;
            }
            $relValue = strtolower(trim((string)($relMatch[1] ?: ($relMatch[2] ?: ($relMatch[3] ?? '')))));
            if (!str_contains($relValue, 'icon')) {
                continue;
            }
            if (!preg_match('/\bhref\s*=\s*(?:"([^"]+)"|\'([^\']+)\'|([^\s>]+))/i', $tag, $hrefMatch)) {
                continue;
            }
            $rawHref = trim((string)($hrefMatch[1] ?: ($hrefMatch[2] ?: ($hrefMatch[3] ?? ''))));
            $resolved = senaFaviconResolveRelativeUrl($rawHref, $resolveBase);
            if ($resolved === '') continue;

            $priority = 10;
            if (str_contains($relValue, 'apple-touch-icon')) {
                $priority = 1;
            } elseif (preg_match('/\.(png|svg|webp)(\?|$)/i', $resolved)) {
                $priority = 2;
            } elseif (preg_match('/\.ico(\?|$)/i', $resolved)) {
                $priority = 3;
            }
            $found[] = ['url' => $resolved, 'priority' => $priority];
        }
    }

    usort($found, static fn($a, $b) => $a['priority'] <=> $b['priority']);
    return array_column($found, 'url');
}

function senaFaviconDetectExtension(string $contents, string $contentType = '', string $hintExt = ''): string {
    $size = strlen($contents);
    if ($size < 16 || $size > 2097152) {
        return '';
    }

    $headSample = ltrim(substr($contents, 0, 128));
    if (preg_match('/^(?:<!doctype\s+html|<html\b|<head\b|<body\b|\{)/i', $headSample)) {
        return '';
    }

    if (preg_match('/^(?:<\?xml[^>]*>\s*)?<svg\b/i', $headSample)) {
        if (preg_match('/<script\b|on\w+\s*=/i', $contents)) {
            return '';
        }
        return 'svg';
    }

    $magic4 = substr($contents, 0, 4);
    if ($magic4 === "\x00\x00\x01\x00" || $magic4 === "\x00\x00\x02\x00") {
        return 'ico';
    }

    $info = @getimagesizefromstring($contents);
    if (is_array($info) && !empty($info['mime'])) {
        $mimeMap = [
            'image/png' => 'png',
            'image/jpeg' => 'jpg',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            'image/x-icon' => 'ico',
            'image/vnd.microsoft.icon' => 'ico',
        ];
        $mime = strtolower((string)$info['mime']);
        if (isset($mimeMap[$mime])) {
            return $mimeMap[$mime];
        }
    }

    if (str_contains(strtolower($contentType), 'icon') || strtolower($hintExt) === 'ico') {
        return 'ico';
    }

    return '';
}

function senaSaveUploadedQuickLinkIcon(array $file): array {
    $err = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($err !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'อัปโหลดรูปไอคอนไม่สำเร็จ (รหัสผิดพลาด ' . $err . ')'];
    }
    $tmpPath = (string)($file['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_file($tmpPath)) {
        return ['success' => false, 'message' => 'ไม่พบไฟล์ไอคอนชั่วคราวที่อัปโหลด'];
    }
    $size = (int)@filesize($tmpPath);
    if ($size < 16 || $size > 2 * 1024 * 1024) {
        return ['success' => false, 'message' => 'รูปไอคอนต้องมีขนาดไม่เกิน 2 MB'];
    }
    $contents = @file_get_contents($tmpPath);
    if (!is_string($contents) || $contents === '') {
        return ['success' => false, 'message' => 'ไม่สามารถอ่านไฟล์ไอคอนที่อัปโหลดได้'];
    }

    $origExt = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
    $ext = senaFaviconDetectExtension($contents, (string)($file['type'] ?? ''), $origExt);
    if ($ext === '') {
        return ['success' => false, 'message' => 'รองรับเฉพาะไฟล์ภาพ PNG, JPG, WEBP, GIF, ICO หรือ SVG (ที่ปลอดภัย)'];
    }

    $uploadDir = rtrim(UPLOAD_DIR, '/\\') . '/favicons/';
    if (!is_dir($uploadDir) && !@mkdir($uploadDir, 0755, true)) {
        return ['success' => false, 'message' => 'ไม่สามารถสร้างโฟลเดอร์เก็บไอคอนได้'];
    }

    $filename = 'custom-' . sha1($contents) . '.' . $ext;
    $filepath = $uploadDir . $filename;
    if (!is_file($filepath) && @file_put_contents($filepath, $contents, LOCK_EX) === false) {
        return ['success' => false, 'message' => 'บันทึกไฟล์ไอคอนไม่สำเร็จ'];
    }

    return [
        'success' => true,
        'path' => 'uploads/favicons/' . $filename,
        'ext' => $ext,
    ];
}

function senaFetchAndCacheWebsiteFavicon(string $rawUrl): array {
    $rawUrl = trim($rawUrl);
    if ($rawUrl === '') {
        return ['success' => false, 'message' => 'กรุณากรอก URL ก่อน'];
    }
    if (!preg_match('#^[a-z][a-z0-9+.-]*://#i', $rawUrl)) {
        $rawUrl = 'https://' . ltrim($rawUrl, '/');
    }

    $url = function_exists('normalizeUrlValue') ? normalizeUrlValue($rawUrl) : $rawUrl;
    $parsed = parse_url($url);
    if (!$parsed || empty($parsed['host'])) {
        return ['success' => false, 'message' => 'URL ไม่ถูกต้อง'];
    }

    $scheme = strtolower((string)($parsed['scheme'] ?? 'https'));
    if (!in_array($scheme, ['http', 'https'], true)) {
        return ['success' => false, 'message' => 'รองรับเฉพาะลิงก์แบบ http หรือ https'];
    }

    $host = (string)$parsed['host'];
    if (empty(senaFaviconResolvePublicHost($host))) {
        return ['success' => false, 'message' => 'ไม่พบโดเมนนี้ในระบบ'];
    }

    $origin = $scheme . '://' . $host . (!empty($parsed['port']) ? ':' . (int)$parsed['port'] : '');
    $candidates = [];

    // 1. Inspect EXACT URL first (critical for sub-path web apps like /sso/login)
    $pageRes = senaFaviconFetchUrlSafely($url, 524288, 5);
    if (!empty($pageRes['ok'])) {
        foreach (senaFaviconExtractFromHtml($pageRes['body'], $pageRes['final_url']) as $iconUrl) {
            $candidates[] = $iconUrl;
        }
    }

    // 2. Also inspect root origin HTML if input had a sub-path
    if (rtrim($url, '/') !== rtrim($origin, '/')) {
        $rootRes = senaFaviconFetchUrlSafely($origin . '/', 524288, 5);
        if (!empty($rootRes['ok'])) {
            foreach (senaFaviconExtractFromHtml($rootRes['body'], $rootRes['final_url']) as $iconUrl) {
                $candidates[] = $iconUrl;
            }
        }
    }

    // 3. Check sub-directory default icon paths
    $pathSegments = array_values(array_filter(explode('/', trim((string)($parsed['path'] ?? ''), '/'))));
    if (!empty($pathSegments)) {
        $firstDir = $origin . '/' . $pathSegments[0];
        $candidates[] = $firstDir . '/favicon.ico';
        $candidates[] = $firstDir . '/favicon.png';
        $candidates[] = $firstDir . '/apple-touch-icon.png';
    }

    // 4. Root domain default icon locations
    $candidates[] = $origin . '/favicon.ico';
    $candidates[] = $origin . '/favicon.png';
    $candidates[] = $origin . '/favicon.svg';
    $candidates[] = $origin . '/apple-touch-icon.png';
    $candidates[] = $origin . '/apple-touch-icon-precomposed.png';

    // 5. Fallback to Google Favicon Service for bot-protected / JS-only sites
    $candidates[] = 'https://www.google.com/s2/favicons?domain=' . rawurlencode($host) . '&sz=128';

    $uniqueCandidates = array_values(array_unique(array_filter($candidates)));
    foreach ($uniqueCandidates as $candidateUrl) {
        $res = senaFaviconFetchUrlSafely($candidateUrl, 1048576, 5);
        if (empty($res['ok']) || $res['body'] === '') {
            continue;
        }
        $ext = senaFaviconDetectExtension($res['body'], $res['content_type']);
        if ($ext === '') {
            continue;
        }

        $uploadDir = rtrim(UPLOAD_DIR, '/\\') . '/favicons/';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0755, true);
        }

        $filename = 'favicon-' . sha1($res['final_url'] . '|' . $res['body']) . '.' . $ext;
        $filepath = $uploadDir . $filename;
        $cached = false;
        if (is_dir($uploadDir) && (is_file($filepath) || @file_put_contents($filepath, $res['body'], LOCK_EX) !== false)) {
            $cached = true;
        }

        return [
            'success' => true,
            'favicon' => $cached ? ('uploads/favicons/' . $filename) : $res['final_url'],
            'source' => $res['final_url'],
            'cached' => $cached,
        ];
    }

    return ['success' => false, 'message' => 'ไม่พบไอคอนจากเว็บไซต์นี้'];
}
