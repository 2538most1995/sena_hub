<?php
declare(strict_types=1);

/**
 * Optional read-only bridge from SENA Digital Hub (/hub/) to the agency CMS (sena_web) database.
 * Gracefully degrades to empty results if sena_web is not present or DB is unavailable.
 */

function sena_web_root_dir(): string {
    return dirname(__DIR__, 2);
}

function sena_web_installed(): bool {
    $root = sena_web_root_dir();
    return is_file($root . '/config/database.php') && is_file($root . '/news.php');
}

function sena_web_db(): ?PDO {
    static $checked = false;
    static $pdo = null;
    if ($checked) {
        return $pdo;
    }
    $checked = true;
    if (!sena_web_installed()) {
        return null;
    }

    $dbName = getenv('SENA_DB_NAME') !== false ? (string)getenv('SENA_DB_NAME') : 'sena_web';
    $dbUser = getenv('SENA_DB_USER') !== false ? (string)getenv('SENA_DB_USER') : 'root';
    $dbPass = getenv('SENA_DB_PASS') !== false ? (string)getenv('SENA_DB_PASS') : 'root';
    $dbHost = getenv('SENA_DB_HOST') !== false ? (string)getenv('SENA_DB_HOST') : '127.0.0.1';
    $dbPort = getenv('SENA_DB_PORT') !== false ? (string)getenv('SENA_DB_PORT') : '8889';

    $dsns = [];
    if (getenv('SENA_DB_HOST') === false && is_file('/Applications/MAMP/tmp/mysql/mysql.sock') || file_exists('/Applications/MAMP/tmp/mysql/mysql.sock')) {
        $dsns[] = "mysql:unix_socket=/Applications/MAMP/tmp/mysql/mysql.sock;dbname={$dbName};charset=utf8mb4";
    }
    $dsns[] = "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4";

    foreach ($dsns as $dsn) {
        try {
            $pdo = new PDO($dsn, $dbUser, $dbPass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_TIMEOUT => 2,
            ]);
            return $pdo;
        } catch (Throwable $ignored) {
            $pdo = null;
        }
    }
    return null;
}

function sena_web_asset_href(?string $relativePath): string {
    $path = ltrim(trim((string)$relativePath), '/');
    if ($path === '' || str_contains($path, '..') || str_contains($path, "\0")) {
        return '';
    }
    $full = sena_web_root_dir() . '/' . $path;
    return is_file($full) ? '../' . $path : '';
}

function sena_web_thai_date(?string $datetime): string {
    if (!$datetime) {
        return '';
    }
    $ts = strtotime($datetime);
    if ($ts === false) {
        return '';
    }
    $months = [1 => 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
    $d = (int)date('j', $ts);
    $m = $months[(int)date('n', $ts)] ?? '';
    $y = (int)date('Y', $ts) + 543;
    return "{$d} {$m} {$y}";
}

function sena_web_latest_news(int $limit = 4): array {
    $pdo = sena_web_db();
    if (!$pdo) {
        return [];
    }
    try {
        $stmt = $pdo->prepare(
            'SELECT n.id, n.title, n.excerpt, n.content, n.image, n.is_pinned, n.views, n.created_at, c.name AS category_name
             FROM news n
             LEFT JOIN categories c ON c.id = n.category_id
             WHERE n.is_active = 1
             ORDER BY n.is_pinned DESC, n.created_at DESC, n.id DESC
             LIMIT ?'
        );
        $stmt->bindValue(1, max(1, min(20, $limit)), PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();
        $result = [];
        foreach ($rows as $row) {
            $excerpt = trim((string)($row['excerpt'] ?? ''));
            if ($excerpt === '') {
                $plain = trim(preg_replace('/\s+/u', ' ', strip_tags((string)($row['content'] ?? ''))));
                $excerpt = mb_strlen($plain) > 110 ? mb_substr($plain, 0, 110) . '...' : $plain;
            }
            $result[] = [
                'id' => (int)$row['id'],
                'title' => (string)$row['title'],
                'excerpt' => $excerpt,
                'image' => sena_web_asset_href($row['image'] ?? ''),
                'is_pinned' => !empty($row['is_pinned']),
                'views' => (int)($row['views'] ?? 0),
                'date' => sena_web_thai_date($row['created_at'] ?? ''),
                'category' => (string)($row['category_name'] ?? 'ข่าวประชาสัมพันธ์'),
                'href' => '../news_detail.php?id=' . (int)$row['id'],
            ];
        }
        return $result;
    } catch (Throwable $ignored) {
        return [];
    }
}

function sena_web_latest_downloads(int $limit = 6): array {
    $pdo = sena_web_db();
    if (!$pdo) {
        return [];
    }
    try {
        $stmt = $pdo->prepare(
            'SELECT id, title, description, file_path, file_url, file_type, file_size, doc_category, download_count
             FROM downloads
             WHERE is_active = 1
             ORDER BY sort_order ASC, id DESC
             LIMIT ?'
        );
        $stmt->bindValue(1, max(1, min(20, $limit)), PDO::PARAM_INT);
        $stmt->execute();
        $items = [];
        foreach ($stmt->fetchAll() as $row) {
            $hasLocal = sena_web_asset_href($row['file_path'] ?? '') !== '';
            $extUrl = trim((string)($row['file_url'] ?? ''));
            $isExtValid = $extUrl !== '' && valid_url($extUrl);
            $href = $hasLocal
                ? '../download.php?id=' . (int)$row['id']
                : ($isExtValid ? $extUrl : '../downloads.php');
            $items[] = [
                'id' => (int)$row['id'],
                'title' => (string)$row['title'],
                'description' => trim((string)($row['description'] ?? '')),
                'file_type' => strtoupper(trim((string)($row['file_type'] ?? 'DOC')) ?: 'DOC'),
                'file_size' => trim((string)($row['file_size'] ?? '')),
                'category' => trim((string)($row['doc_category'] ?? 'เอกสารราชการ')),
                'downloads' => (int)($row['download_count'] ?? 0),
                'href' => $href,
                'external' => !$hasLocal && $isExtValid,
                'ready' => $hasLocal || $isExtValid,
            ];
        }
        return $items;
    } catch (Throwable $ignored) {
        return [];
    }
}

function sena_web_executives(): array {
    $pdo = sena_web_db();
    if (!$pdo) {
        return [];
    }
    try {
        $rows = $pdo->query(
            'SELECT name, position, image, image_position_x, image_position_y
             FROM sidebar_executives
             WHERE is_active = 1
             ORDER BY sort_order ASC, id ASC
             LIMIT 4'
        )->fetchAll();
        $out = [];
        foreach ($rows as $row) {
            $out[] = [
                'name' => trim((string)($row['name'] ?? '')),
                'position' => trim((string)($row['position'] ?? '')),
                'image' => sena_web_asset_href($row['image'] ?? ''),
                'pos_x' => (int)($row['image_position_x'] ?? 50),
                'pos_y' => (int)($row['image_position_y'] ?? 15),
            ];
        }
        return $out;
    } catch (Throwable $ignored) {
        return [];
    }
}

function sena_web_contact_info(): array {
    $pdo = sena_web_db();
    if (!$pdo) {
        return [];
    }
    try {
        $keys = ['site_name', 'site_description', 'address', 'phone', 'email', 'line_id', 'facebook', 'working_hours'];
        $placeholders = implode(',', array_fill(0, count($keys), '?'));
        $stmt = $pdo->prepare("SELECT setting_key, setting_value FROM settings WHERE setting_key IN ($placeholders)");
        $stmt->execute($keys);
        return $stmt->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];
    } catch (Throwable $ignored) {
        return [];
    }
}
