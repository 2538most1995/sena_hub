<?php

const FACEBOOK_NEWS_DEFAULT_PAGE = '791541687594516';
const FACEBOOK_NEWS_API_VERSION = 'v27.0';
const FACEBOOK_NEWS_PAGE_SIZE = 100;
const FACEBOOK_NEWS_REFRESH_INTERVAL = 900;
const FACEBOOK_NEWS_TOKEN_PREFIX = 'sodium:v1:';

function ensureFacebookNewsTables(PDO $db): void {
    $db->exec("CREATE TABLE IF NOT EXISTS facebook_news_feed (
        id TINYINT UNSIGNED PRIMARY KEY,
        page_id VARCHAR(30) NOT NULL,
        enabled TINYINT(1) NOT NULL DEFAULT 0,
        access_token TEXT NOT NULL,
        posts_json MEDIUMTEXT DEFAULT NULL,
        synced_at BIGINT UNSIGNED DEFAULT NULL,
        attempted_at BIGINT UNSIGNED DEFAULT NULL,
        error_code VARCHAR(32) DEFAULT NULL,
        revision INT UNSIGNED NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $db->exec("CREATE TABLE IF NOT EXISTS facebook_news_posts (
        page_id VARCHAR(30) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        post_id VARCHAR(190) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        permalink_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        published_at BIGINT UNSIGNED NOT NULL,
        title VARCHAR(255) NOT NULL,
        excerpt VARCHAR(500) NOT NULL,
        permalink TEXT NOT NULL,
        image TEXT NOT NULL,
        PRIMARY KEY (page_id, post_id),
        UNIQUE KEY facebook_news_permalink (page_id, permalink_hash),
        KEY facebook_news_date (page_id, published_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $db->exec("CREATE TABLE IF NOT EXISTS facebook_news_overrides (
        page_id VARCHAR(30) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        post_id VARCHAR(190) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        category_id INT DEFAULT NULL,
        cover_image VARCHAR(255) NOT NULL DEFAULT '',
        PRIMARY KEY (page_id, post_id),
        KEY facebook_news_category_posts (page_id, category_id, post_id),
        CONSTRAINT facebook_news_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function ensureNewsPublicationSchema(PDO $db): void {
    static $ready = false;
    if ($ready) {
        return;
    }

    $version = $db->query("SELECT setting_value FROM settings WHERE setting_key = 'news_publication_schema'")->fetchColumn();
    if ($version !== '1') {
        ensureFacebookNewsTables($db);
        $indexes = array_column($db->query('SHOW INDEX FROM news')->fetchAll(), 'Key_name');
        foreach ([
            'news_active_date' => 'is_active, created_at, id',
            'news_category_active_date' => 'category_id, is_active, created_at, id',
        ] as $index => $columns) {
            if (!in_array($index, $indexes, true)) {
                try {
                    $db->exec("ALTER TABLE news ADD INDEX $index ($columns)");
                } catch (PDOException $error) {
                    if ((int)($error->errorInfo[1] ?? 0) !== 1061) {
                        throw $error;
                    }
                }
            }
        }
        $db->exec("INSERT INTO settings (setting_key, setting_value) VALUES ('news_publication_schema', '1')
            ON DUPLICATE KEY UPDATE setting_value = '1'");
    }
    $ready = true;
}

function getFacebookNewsState(PDO $db, bool $includeCount = true): array {
    ensureNewsPublicationSchema($db);
    $count = $includeCount ? ", (SELECT COUNT(*) FROM facebook_news_posts p WHERE p.page_id = f.page_id) AS post_count,
        f.access_token LIKE 'sodium:v1:%' AS token_protected" : '';
    $query = "SELECT f.page_id, f.enabled, f.access_token <> '' AS has_token, f.posts_json IS NOT NULL AS legacy_cache,
                     f.synced_at, f.attempted_at, f.error_code, f.revision $count
              FROM facebook_news_feed f WHERE f.id = 1";
    try {
        $row = $db->query($query)->fetch();
    } catch (PDOException $error) {
        if ((int)($error->errorInfo[1] ?? 0) !== 1146) {
            throw $error;
        }
        ensureFacebookNewsTables($db);
        $row = $db->query($query)->fetch();
    }

    if (!empty($row['legacy_cache'])) {
        migrateFacebookNewsCache($db);
        $row = $db->query($query)->fetch();
    }

    $state = [
        'page_id' => $row['page_id'] ?? FACEBOOK_NEWS_DEFAULT_PAGE,
        'enabled' => !empty($row['enabled']),
        'has_token' => !empty($row['has_token']),
        'token_protected' => !empty($row['token_protected']),
        'post_count' => (int)($row['post_count'] ?? 0),
        'synced_at' => (int)($row['synced_at'] ?? 0),
        'attempted_at' => (int)($row['attempted_at'] ?? 0),
        'error_code' => $row['error_code'] ?? '',
        'revision' => isset($row['revision']) ? (int)$row['revision'] : null,
    ];
    if ($state['error_code'] !== '') {
        $run = getFacebookNewsLatestFailedRun($db, $state['page_id'], (int)$state['revision']);
        $state['failure_count'] = (int)($run['failure_count'] ?? 0);
        $state['retry_at'] = (int)($run['retry_at'] ?? 0);
    }
    return $state;
}

function getPublicFacebookNewsState(PDO $db): array {
    static $state;
    if ($state === null) {
        try {
            $state = getFacebookNewsState($db, false);
        } catch (PDOException $error) {
            error_log('Facebook news archive is unavailable.');
            $state = ['enabled' => false, 'has_token' => false];
        }
    }
    return $state;
}

function getFacebookNewsPost(PDO $db, string $pageId, string $postId): ?array {
    $stmt = $db->prepare('SELECT p.*, o.category_id, o.cover_image FROM facebook_news_posts p
        LEFT JOIN facebook_news_overrides o ON o.page_id = p.page_id AND o.post_id = p.post_id
        WHERE p.page_id = ? AND p.post_id = ?');
    $stmt->execute([$pageId, $postId]);
    return $stmt->fetch() ?: null;
}

function saveFacebookNewsPost(PDO $db, string $pageId, string $postId, ?int $category, string $cover): void {
    $db->beginTransaction();
    try {
        $currentPage = $db->query('SELECT page_id FROM facebook_news_feed WHERE id = 1 FOR UPDATE')->fetchColumn();
        if ($currentPage !== $pageId || !getFacebookNewsPost($db, $pageId, $postId)) {
            throw new RuntimeException('ไม่พบโพสต์นี้ในเพจที่เชื่อมต่อ กรุณาเปิดรายการโพสต์อีกครั้ง');
        }

        if ($category === null && $cover === '') {
            $stmt = $db->prepare('DELETE FROM facebook_news_overrides WHERE page_id = ? AND post_id = ?');
            $stmt->execute([$pageId, $postId]);
        } else {
            $stmt = $db->prepare('INSERT INTO facebook_news_overrides (page_id, post_id, category_id, cover_image)
                VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE category_id = ?, cover_image = ?');
            $stmt->execute([$pageId, $postId, $category, $cover, $category, $cover]);
        }
        $db->commit();
    } catch (Throwable $error) {
        $db->rollBack();
        throw $error;
    }
}

function ensureFacebookNewsDeletedTable(PDO $db): void {
    static $ready = false;
    if ($ready) {
        return;
    }
    $db->exec("CREATE TABLE IF NOT EXISTS facebook_news_deleted (
        page_id VARCHAR(30) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        post_id VARCHAR(190) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
        permalink_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT '',
        title VARCHAR(255) NOT NULL DEFAULT '',
        published_at BIGINT UNSIGNED NOT NULL DEFAULT 0,
        deleted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (page_id, post_id),
        KEY idx_deleted_permalink (page_id, permalink_hash)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $ready = true;
}

function getFacebookNewsDeletedLookup(PDO $db, string $pageId): array {
    $ids = [];
    $hashes = [];
    try {
        $stmt = $db->prepare('SELECT post_id, permalink_hash FROM facebook_news_deleted WHERE page_id = ?');
        $stmt->execute([$pageId]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $ids[(string)$row['post_id']] = true;
            if (!empty($row['permalink_hash'])) {
                $hashes[(string)$row['permalink_hash']] = true;
            }
        }
    } catch (PDOException $e) {
        // Table not yet created; no deleted posts.
    }
    return ['ids' => $ids, 'hashes' => $hashes];
}

function countFacebookNewsDeletedPosts(PDO $db, string $pageId): int {
    try {
        $stmt = $db->prepare('SELECT COUNT(*) FROM facebook_news_deleted WHERE page_id = ?');
        $stmt->execute([$pageId]);
        return (int)$stmt->fetchColumn();
    } catch (PDOException $e) {
        return 0;
    }
}

function listFacebookNewsDeletedPosts(PDO $db, string $pageId, int $limit = 100): array {
    try {
        $stmt = $db->prepare('SELECT post_id, title, published_at, deleted_at FROM facebook_news_deleted WHERE page_id = ? ORDER BY deleted_at DESC LIMIT ' . max(1, min(200, $limit)));
        $stmt->execute([$pageId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return [];
    }
}

function deleteFacebookNewsPost(PDO $db, string $pageId, string $postId): array {
    ensureFacebookNewsDeletedTable($db);
    $db->beginTransaction();
    try {
        $currentPage = $db->query('SELECT page_id FROM facebook_news_feed WHERE id = 1 FOR UPDATE')->fetchColumn();
        $post = $currentPage === $pageId ? getFacebookNewsPost($db, $pageId, $postId) : null;
        if (!$post) {
            throw new RuntimeException('ไม่พบโพสต์นี้ในเพจที่เชื่อมต่อ กรุณาเปิดรายการโพสต์อีกครั้ง');
        }

        $record = $db->prepare('INSERT INTO facebook_news_deleted (page_id, post_id, permalink_hash, title, published_at)
            VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE title = VALUES(title), published_at = VALUES(published_at), deleted_at = CURRENT_TIMESTAMP');
        $record->execute([
            $pageId,
            $postId,
            (string)($post['permalink_hash'] ?? hash('sha256', (string)($post['permalink'] ?? ''))),
            (string)($post['title'] ?? ''),
            (int)($post['published_at'] ?? 0),
        ]);

        $db->prepare('DELETE FROM facebook_news_overrides WHERE page_id = ? AND post_id = ?')->execute([$pageId, $postId]);
        $db->prepare('DELETE FROM facebook_news_posts WHERE page_id = ? AND post_id = ?')->execute([$pageId, $postId]);
        $db->commit();
    } catch (Throwable $error) {
        $db->rollBack();
        throw $error;
    }

    // Remove locally cached cover & miss marker so disk stays tidy.
    $coverFile = facebookNewsCoverFile($pageId, $postId);
    if (is_file($coverFile)) {
        @unlink($coverFile);
    }
    facebookNewsCoverClearMiss($pageId, $postId);

    return $post;
}

function restoreFacebookNewsDeletedPost(PDO $db, string $pageId, string $postId): bool {
    ensureFacebookNewsDeletedTable($db);
    $stmt = $db->prepare('DELETE FROM facebook_news_deleted WHERE page_id = ? AND post_id = ?');
    $stmt->execute([$pageId, $postId]);
    if ($stmt->rowCount() < 1) {
        return false;
    }

    // Best-effort immediate re-fetch of the single post from Graph API so it reappears right away.
    try {
        $storedToken = (string)$db->query('SELECT access_token FROM facebook_news_feed WHERE id = 1')->fetchColumn();
        $token = $storedToken !== '' ? facebookNewsReadToken($storedToken) : '';
        if ($token !== '' && function_exists('curl_init') && preg_match('/\A[A-Za-z0-9_-]{1,190}\z/', $postId)) {
            $params = [
                'fields' => 'id,message,created_time,permalink_url,full_picture,attachments.limit(1){media{image{src}},subattachments.limit(1){media{image{src}}}}',
            ];
            $ch = curl_init('https://graph.facebook.com/' . FACEBOOK_NEWS_API_VERSION . '/' . rawurlencode($postId) . '?' . http_build_query($params));
            curl_setopt_array($ch, [
                CURLOPT_HTTPHEADER => ['Accept: application/json', 'Authorization: Bearer ' . $token],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 3,
                CURLOPT_TIMEOUT => 8,
            ]);
            $body = curl_exec($ch);
            $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            unset($ch);
            if ($status === 200 && is_string($body)) {
                $payload = json_decode($body, true);
                if (is_array($payload) && !isset($payload['error'])) {
                    $normalized = normalizeFacebookNewsPosts([$payload]);
                    if ($normalized) {
                        storeFacebookNewsPosts($db, $pageId, $normalized);
                        facebookNewsWarmCoversFromPosts($pageId, $normalized, 1);
                    }
                }
            }
        }
    } catch (Throwable $e) {
        // Post is unblocked and will reappear on next sync even if instant fetch fails.
    }
    return true;
}

function storeFacebookNewsPosts(PDO $db, string $pageId, array $posts): void {
    $deleted = getFacebookNewsDeletedLookup($db, $pageId);
    if (!empty($deleted['ids']) || !empty($deleted['hashes'])) {
        $posts = array_values(array_filter($posts, static function (array $post) use ($deleted): bool {
            $pid = (string)($post['id'] ?? '');
            $pHash = hash('sha256', (string)($post['url'] ?? ''));
            return !isset($deleted['ids'][$pid]) && !isset($deleted['hashes'][$pHash]);
        }));
    }
    if (!$posts) {
        return;
    }
    foreach (array_chunk($posts, FACEBOOK_NEWS_PAGE_SIZE) as $batch) {
        $values = [];
        foreach ($batch as $post) {
            array_push($values, $pageId, $post['id'], hash('sha256', $post['url']), $post['published_at'],
                $post['title'], $post['excerpt'], $post['url'], $post['image']);
        }
        $rows = implode(', ', array_fill(0, count($batch), '(?, ?, ?, ?, ?, ?, ?, ?)'));
        $stmt = $db->prepare("INSERT INTO facebook_news_posts (page_id, post_id, permalink_hash, published_at, title, excerpt, permalink, image)
            VALUES $rows ON DUPLICATE KEY UPDATE post_id = IF(LEFT(post_id, 7) = 'legacy-', VALUES(post_id), post_id), permalink_hash = VALUES(permalink_hash),
            published_at = VALUES(published_at), title = VALUES(title), excerpt = VALUES(excerpt),
            permalink = VALUES(permalink), image = VALUES(image)");
        $stmt->execute($values);
    }
}

function migrateFacebookNewsCache(PDO $db): void {
    $db->beginTransaction();
    try {
        $stored = $db->query('SELECT page_id, posts_json FROM facebook_news_feed WHERE id = 1 FOR UPDATE')->fetch();
        if (isset($stored['posts_json'])) {
            $legacy = json_decode($stored['posts_json'], true);
            $posts = [];
            foreach (is_array($legacy) ? $legacy : [] as $post) {
                $url = facebookNewsSafeUrl($post['url'] ?? '', ['facebook.com', 'fb.com']);
                $date = strtotime($post['created_at'] ?? '');
                if ($url === '' || $date === false || $date < 0) {
                    continue;
                }
                $posts[] = [
                    'id' => 'legacy-' . hash('sha256', $url),
                    'published_at' => $date,
                    'title' => (string)($post['title'] ?? ''),
                    'excerpt' => (string)($post['summary'] ?? ''),
                    'url' => $url,
                    'image' => facebookNewsSafeUrl($post['image'] ?? '', ['fbcdn.net', 'facebook.com', 'fbsbx.com']),
                ];
            }
            storeFacebookNewsPosts($db, $stored['page_id'], $posts);
            $db->exec('UPDATE facebook_news_feed SET posts_json = NULL WHERE id = 1');
        }
        $db->commit();
    } catch (Throwable $error) {
        $db->rollBack();
        throw $error;
    }
}

function facebookNewsTokenKey(): string {
    $configured = getenv('SENA_FACEBOOK_TOKEN_KEY');
    if ($configured === false || $configured === '') {
        return '';
    }

    $key = base64_decode($configured, true);
    if (!function_exists('sodium_crypto_secretbox') || !is_string($key) || strlen($key) !== SODIUM_CRYPTO_SECRETBOX_KEYBYTES) {
        throw new RuntimeException('ตั้งค่าคีย์เข้ารหัสโทเคน Facebook ไม่ถูกต้อง');
    }
    return $key;
}

function facebookNewsProtectToken(string $token): string {
    $key = facebookNewsTokenKey();
    if ($key === '' || $token === '') {
        return $token;
    }
    $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    return FACEBOOK_NEWS_TOKEN_PREFIX . base64_encode($nonce . sodium_crypto_secretbox($token, $nonce, $key));
}

function facebookNewsReadToken(string $stored): string {
    if (!str_starts_with($stored, FACEBOOK_NEWS_TOKEN_PREFIX)) {
        return $stored;
    }

    $key = facebookNewsTokenKey();
    $payload = base64_decode(substr($stored, strlen(FACEBOOK_NEWS_TOKEN_PREFIX)), true);
    if ($key === '' || !is_string($payload) || strlen($payload) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES + SODIUM_CRYPTO_SECRETBOX_MACBYTES) {
        throw new RuntimeException('ไม่สามารถอ่านโทเคน Facebook ที่เข้ารหัสไว้');
    }
    $nonce = substr($payload, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    $token = sodium_crypto_secretbox_open(substr($payload, strlen($nonce)), $nonce, $key);
    if ($token === false) {
        throw new RuntimeException('ไม่สามารถอ่านโทเคน Facebook ที่เข้ารหัสไว้');
    }
    return $token;
}

function facebookNewsReencodeStoredToken(PDO $db, bool $protect): bool {
    if (facebookNewsTokenKey() === '') {
        throw new RuntimeException('กรุณาตั้งค่าคีย์เข้ารหัสโทเคน Facebook ก่อน');
    }
    $db->beginTransaction();
    try {
        $token = $db->query('SELECT access_token FROM facebook_news_feed WHERE id = 1 FOR UPDATE')->fetchColumn();
        $changed = is_string($token) && $token !== '' && str_starts_with($token, FACEBOOK_NEWS_TOKEN_PREFIX) !== $protect;
        if ($changed) {
            $stmt = $db->prepare('UPDATE facebook_news_feed SET access_token = ? WHERE id = 1');
            $encoded = $protect ? facebookNewsProtectToken($token) : facebookNewsReadToken($token);
            $stmt->execute([$encoded]);
        }
        $db->commit();
        return $changed;
    } catch (Throwable $error) {
        $db->rollBack();
        throw $error;
    }
}

function saveFacebookNewsSettings(PDO $db, string $pageId, string $token, bool $enabled): void {
    if (!preg_match('/\A[0-9]{5,30}\z/', $pageId)) {
        throw new InvalidArgumentException('กรอก Page ID เป็นตัวเลข 5 ถึง 30 หลัก');
    }
    if ($token !== '' && !preg_match('/\A[A-Za-z0-9._~-]{20,2048}\z/', $token)) {
        throw new InvalidArgumentException('กรุณาตรวจสอบ Page Access Token แล้วกรอกอีกครั้ง');
    }

    $current = getFacebookNewsState($db);
    $pageChanged = $pageId !== $current['page_id'];
    $replaceToken = $pageChanged || $token !== '';
    if ($enabled && $token === '' && ($pageChanged || !$current['has_token'])) {
        throw new InvalidArgumentException('กรอก Page Access Token ของเพจนี้เพื่อเปิดแสดงโพสต์');
    }

    $storedToken = $token === '' ? '' : facebookNewsProtectToken($token);

    if ($current['revision'] === null) {
        $stmt = $db->prepare('INSERT IGNORE INTO facebook_news_feed (id, page_id, enabled, access_token) VALUES (1, ?, ?, ?)');
        $stmt->execute([$pageId, (int)$enabled, $storedToken]);
    } else {
        $stmt = $db->prepare('UPDATE facebook_news_feed SET
            page_id = ?, enabled = ?, access_token = IF(?, ?, access_token),
            synced_at = IF(?, NULL, synced_at),
            attempted_at = NULL, error_code = NULL, revision = revision + 1
            WHERE id = 1 AND revision = ?');
        $stmt->execute([$pageId, (int)$enabled, (int)$replaceToken, $storedToken, (int)$pageChanged, $current['revision']]);
    }
    if ($stmt->rowCount() !== 1) {
        throw new RuntimeException('การตั้งค่าเพิ่งถูกแก้ไข กรุณาโหลดหน้านี้ใหม่แล้วบันทึกอีกครั้ง');
    }
}

function facebookNewsSafeUrl($value, array $domains): string {
    if (!is_string($value) || !filter_var($value, FILTER_VALIDATE_URL)) {
        return '';
    }
    $parts = parse_url($value);
    if (($parts['scheme'] ?? '') !== 'https' || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
        return '';
    }
    if (preg_match('/(?:^|[&;])(?:access_token|appsecret_proof)=/i', rawurldecode($parts['query'] ?? ''))) {
        return '';
    }
    $host = strtolower($parts['host'] ?? '');
    foreach ($domains as $domain) {
        if ($host === $domain || substr($host, -strlen('.' . $domain)) === '.' . $domain) {
            return $value;
        }
    }
    return '';
}

function extractFacebookPostImageUrl(array $post): string {
    $candidates = [
        $post['full_picture'] ?? '',
        $post['attachments']['data'][0]['media']['image']['src'] ?? '',
        $post['attachments']['data'][0]['subattachments']['data'][0]['media']['image']['src'] ?? '',
    ];
    foreach ($candidates as $candidate) {
        $safe = facebookNewsSafeUrl($candidate, ['fbcdn.net', 'facebook.com', 'fbsbx.com']);
        if ($safe !== '') {
            return $safe;
        }
    }
    return '';
}

function normalizeFacebookNewsPosts(array $data): array {
    $posts = [];
    foreach ($data as $post) {
        if (!is_array($post)) {
            continue;
        }
        $id = $post['id'] ?? '';
        $url = facebookNewsSafeUrl($post['permalink_url'] ?? '', ['facebook.com', 'fb.com']);
        if (!is_string($id) || !preg_match('/\A[A-Za-z0-9_-]{1,190}\z/', $id) || $url === '' || !is_string($post['created_time'] ?? null)) {
            continue;
        }
        $createdAt = strtotime($post['created_time']);
        if ($createdAt === false || $createdAt < 0) {
            continue;
        }

        $message = is_string($post['message'] ?? null) ? trim($post['message']) : '';
        $lines = preg_split('/\R+/u', $message, 2);
        $title = trim($lines[0] ?? '');
        $summary = trim(preg_replace('/\s+/u', ' ', $lines[1] ?? '') ?? '');
        $posts[$id] = [
            'id' => $id,
            'title' => $title !== '' ? mb_strimwidth($title, 0, 130, '…', 'UTF-8') : 'โพสต์จาก Facebook',
            'excerpt' => mb_strimwidth($summary, 0, 235, '…', 'UTF-8'),
            'published_at' => $createdAt,
            'url' => $url,
            'image' => extractFacebookPostImageUrl($post),
        ];
    }
    return $posts;
}

function fetchFacebookNewsPage(string $pageId, string $token, string $cursor, int $limit): array {
    if (!function_exists('curl_init')) {
        return ['error' => 'curl_unavailable'];
    }
    $params = [
        'fields' => 'id,message,created_time,permalink_url,full_picture,attachments.limit(1){media{image{src}},subattachments.limit(1){media{image{src}}}}',
        'limit' => $limit,
    ];
    if ($cursor !== '') {
        $params['after'] = $cursor;
    }
    $request = curl_init('https://graph.facebook.com/' . FACEBOOK_NEWS_API_VERSION . '/' . rawurlencode($pageId) . '/published_posts?' . http_build_query($params));
    curl_setopt_array($request, [
        CURLOPT_HTTPHEADER => ['Accept: application/json', 'Authorization: Bearer ' . $token],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 2,
        CURLOPT_TIMEOUT => 8,
    ]);
    $body = curl_exec($request);
    $status = curl_getinfo($request, CURLINFO_HTTP_CODE);
    unset($request);
    if ($body === false) {
        return ['error' => 'connection'];
    }

    $payload = json_decode($body, true);
    if ($status === 200 && is_array($payload['data'] ?? null) && !isset($payload['error'])) {
        $nextCursor = '';
        if (!empty($payload['paging']['next'])) {
            $nextCursor = $payload['paging']['cursors']['after'] ?? '';
            if (!is_string($nextCursor) || $nextCursor === '') {
                return ['error' => 'pagination'];
            }
        }
        return ['posts' => normalizeFacebookNewsPosts($payload['data']), 'next_cursor' => $nextCursor];
    }
    $code = (int)($payload['error']['code'] ?? 0);
    if (in_array($code, [102, 190], true) || $status === 401) {
        return ['error' => (int)($payload['error']['error_subcode'] ?? 0) === 463 ? 'token_expired' : 'token'];
    }
    if (in_array($code, [4, 17, 32, 341, 613, 80001], true) || $status === 429) {
        return ['error' => 'rate_limit'];
    }
    if ($status >= 500 || in_array($code, [1, 2, 368], true) || !empty($payload['error']['is_transient'])) {
        return ['error' => 'temporarily_unavailable'];
    }
    if (in_array($code, [3, 10], true) || ($code >= 200 && $code <= 299) || $status === 403) {
        return ['error' => 'permissions'];
    }
    return ['error' => 'response'];
}

function fetchFacebookNews(string $pageId, string $token, bool $full, int $newestStored): array {
    $posts = [];
    $seenCursors = [];
    $cursor = '';
    $limit = $full ? FACEBOOK_NEWS_PAGE_SIZE : 25;
    do {
        $result = fetchFacebookNewsPage($pageId, $token, $cursor, $limit);
        if (isset($result['error'])) {
            return $result;
        }
        $posts += $result['posts'];
        if (!$full && ($newestStored === 0 || ($result['posts'] && min(array_column($result['posts'], 'published_at')) < $newestStored))) {
            break;
        }

        $cursor = $result['next_cursor'];
        if (isset($seenCursors[$cursor])) {
            return ['error' => 'pagination'];
        }
        $seenCursors[$cursor] = true;
    } while ($cursor !== '');

    return ['posts' => $posts];
}

function facebookNewsRefreshDue(array $state, bool $force): bool {
    if (!$state['enabled'] || !$state['has_token']) {
        return false;
    }
    if ($force) {
        return true;
    }
    if (!facebookNewsCanRetry($state['error_code'])) {
        return false;
    }
    return time() >= facebookNewsNextRefresh($state);
}

function facebookNewsCanRetry(string $code): bool {
    return !in_array($code, ['token', 'token_expired', 'token_storage', 'permissions', 'curl_unavailable'], true);
}

function facebookNewsNextRefresh(array $state): int {
    $cacheLifetime = $state['error_code'] === '' ? FACEBOOK_NEWS_REFRESH_INTERVAL : 300;
    return (int)($state['retry_at'] ?? 0) ?: ($state['attempted_at'] + $cacheLifetime);
}

function facebookNewsRetryAt(string $code, int $failures, int $endedAt): int {
    if ($code === '' || !facebookNewsCanRetry($code)) {
        return 0;
    }
    $delay = 60 * (2 ** min(6, max(0, $failures - 1)));
    if ($code === 'rate_limit') {
        return $endedAt + min(3600, max(900, $delay));
    }
    return $endedAt + min(1800, $delay);
}

function getFacebookNewsLatestFailedRun(PDO $db, string $pageId, int $revision): array {
    try {
        $stmt = $db->prepare('SELECT failure_count, retry_at FROM facebook_news_sync_runs WHERE page_id = ? AND feed_revision = ? ORDER BY id DESC LIMIT 1');
        $stmt->execute([$pageId, $revision]);
        return $stmt->fetch() ?: [];
    } catch (PDOException $error) {
        if ((int)($error->errorInfo[1] ?? 0) !== 1146) {
            throw $error;
        }
        return [];
    }
}

function getFacebookNewsSyncHistory(PDO $db, string $pageId): ?array {
    try {
        $stmt = $db->prepare('SELECT trigger_kind, sync_mode, outcome, ended_at, fetched_count, error_code
            FROM facebook_news_sync_runs WHERE page_id = ? ORDER BY id DESC LIMIT 20');
        $stmt->execute([$pageId]);
        return $stmt->fetchAll();
    } catch (PDOException $error) {
        if ((int)($error->errorInfo[1] ?? 0) !== 1146) {
            throw $error;
        }
        return null;
    }
}

function saveFacebookNewsSyncResult(PDO $db, array $state, array $result, bool $full, string $trigger, int $startedAt): bool {
    $code = $result['error'] ?? '';
    $posts = $result['posts'] ?? [];
    $endedAt = time();
    $failures = $code === '' ? 0 : (int)($state['failure_count'] ?? 0) + 1;
    $db->beginTransaction();
    try {
        $revision = $db->query('SELECT revision FROM facebook_news_feed WHERE id = 1 FOR UPDATE')->fetchColumn();
        if ($revision === false || (int)$revision !== $state['revision']) {
            $db->rollBack();
            return false;
        }
        if ($code === '') {
            // A full read can omit older posts when Graph changes what it returns.
            storeFacebookNewsPosts($db, $state['page_id'], $posts);
            // Old cached posts were keyed by permalink until a Graph post ID was available.
            $stmt = $db->prepare("UPDATE IGNORE facebook_news_overrides o
                JOIN facebook_news_posts p ON p.page_id = o.page_id AND p.permalink_hash = SUBSTRING(o.post_id, 8)
                SET o.post_id = p.post_id WHERE o.page_id = ? AND o.post_id LIKE 'legacy-%' AND p.post_id <> o.post_id");
            $stmt->execute([$state['page_id']]);
        }
        $stmt = $db->prepare('UPDATE facebook_news_feed SET synced_at = COALESCE(?, synced_at), attempted_at = ?, error_code = ? WHERE id = 1');
        $stmt->execute([$code === '' ? $endedAt : null, $endedAt, $code ?: null]);
        try {
            $stmt = $db->prepare('INSERT INTO facebook_news_sync_runs
                (page_id, feed_revision, trigger_kind, sync_mode, outcome, started_at, ended_at, fetched_count, error_code, failure_count, retry_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$state['page_id'], $state['revision'], $trigger, $full ? 'full' : 'incremental',
                $code === '' ? 'updated' : 'failed', $startedAt, $endedAt, count($posts), $code ?: null, $failures,
                facebookNewsRetryAt($code, $failures, $endedAt)]);
        } catch (PDOException $error) {
            // Legacy deployments can continue to refresh until the history migration is applied.
            if ((int)($error->errorInfo[1] ?? 0) !== 1146) {
                throw $error;
            }
        }
        $db->commit();
        return true;
    } catch (Throwable $error) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $error;
    }
}

function syncFacebookNews(PDO $db, bool $force = false, string $trigger = 'traffic', bool $full = false): array {
    $state = getFacebookNewsState($db);
    if (!facebookNewsRefreshDue($state, $force)) {
        return $state + ['refresh' => 'skipped'];
    }

    $lockName = 'facebook-news-' . sha1(DB_NAME);
    $lock = $db->prepare('SELECT GET_LOCK(?, 0)');
    $lock->execute([$lockName]);
    if ((int)$lock->fetchColumn() !== 1) {
        return $state + ['refresh' => 'busy'];
    }

    try {
        $state = getFacebookNewsState($db);
        if (!facebookNewsRefreshDue($state, $force)) {
            return $state + ['refresh' => 'skipped'];
        }

        $stmt = $db->prepare('SELECT access_token FROM facebook_news_feed WHERE id = 1 AND revision = ?');
        $stmt->execute([$state['revision']]);
        $storedToken = $stmt->fetchColumn();
        if (!is_string($storedToken) || $storedToken === '') {
            return getFacebookNewsState($db) + ['refresh' => 'skipped'];
        }

        $newestStored = 0;
        if (!$full && $state['post_count'] > 0) {
            $stmt = $db->prepare('SELECT MAX(published_at) FROM facebook_news_posts WHERE page_id = ?');
            $stmt->execute([$state['page_id']]);
            $newestStored = (int)$stmt->fetchColumn();
        }
        $startedAt = time();
        try {
            $token = facebookNewsReadToken($storedToken);
        } catch (RuntimeException) {
            $token = '';
        }
        $result = $token === '' ? ['error' => 'token_storage'] : fetchFacebookNews($state['page_id'], $token, $full, $newestStored);
        if (!saveFacebookNewsSyncResult($db, $state, $result, $full, $trigger, $startedAt)) {
            return getFacebookNewsState($db) + ['refresh' => 'skipped'];
        }

        $stateAfterSync = getFacebookNewsState($db);
        if ($stateAfterSync['revision'] !== $state['revision']) {
            return $stateAfterSync + ['refresh' => 'skipped'];
        }
        if (!isset($result['error']) && !empty($result['posts'])) {
            // Warm local permanent cover cache for freshly fetched posts without extra Graph API calls.
            facebookNewsWarmCoversFromPosts($state['page_id'], $result['posts'], $full ? 20 : 12);
        }
        return $stateAfterSync + ['refresh' => isset($result['error']) ? 'failed' : 'updated', 'fetched_count' => count($result['posts'] ?? [])];
    } finally {
        $release = $db->prepare('SELECT RELEASE_LOCK(?)');
        $release->execute([$lockName]);
    }
}

function facebookNewsErrorMessage(string $code): string {
    return [
        'token' => 'Facebook ปฏิเสธโทเคน กรุณาบันทึก Page Access Token ใหม่',
        'token_expired' => 'Page Access Token หมดอายุ กรุณาบันทึกโทเคนใหม่เพื่อดึงโพสต์จาก Facebook',
        'token_storage' => 'เซิร์ฟเวอร์อ่านโทเคนที่เข้ารหัสไม่ได้ กรุณาตรวจสอบคีย์เข้ารหัส',
        'permissions' => 'Facebook ยังไม่อนุญาตให้แอปอ่านโพสต์ของเพจ กรุณาตรวจสอบสิทธิ์ของโทเคน',
        'rate_limit' => 'Facebook จำกัดจำนวนคำขอชั่วคราว ระบบจะลองใหม่อัตโนมัติ',
        'connection' => 'เชื่อมต่อ Facebook ไม่สำเร็จ ระบบจะลองใหม่อัตโนมัติ',
        'temporarily_unavailable' => 'Facebook ขัดข้องชั่วคราว ระบบจะลองใหม่อัตโนมัติ',
        'curl_unavailable' => 'เซิร์ฟเวอร์ยังไม่เปิดใช้งาน PHP cURL',
        'response' => 'Facebook ส่งข้อมูลที่อ่านไม่ได้ กรุณาตรวจสอบ Page ID และลองอีกครั้ง',
        'pagination' => 'Facebook ส่งข้อมูลหน้าถัดไปไม่ครบ กรุณาลองดึงโพสต์ทั้งหมดอีกครั้ง',
    ][$code] ?? '';
}

function facebookNewsStatus(array $state): array {
    if (!$state['has_token']) {
        return ['label' => 'ยังไม่ได้ตั้งค่า', 'tone' => 'neutral'];
    }
    if (!$state['enabled']) {
        return ['label' => 'ปิดการแสดงโพสต์', 'tone' => 'neutral'];
    }
    if ($state['error_code'] === 'token_expired') {
        return ['label' => 'โทเคนหมดอายุ', 'tone' => 'warning'];
    }
    if ($state['error_code'] === 'token') {
        return ['label' => 'Facebook ปฏิเสธโทเคน', 'tone' => 'warning'];
    }
    if ($state['error_code'] === 'token_storage') {
        return ['label' => 'เซิร์ฟเวอร์อ่านโทเคนไม่ได้', 'tone' => 'warning'];
    }
    if ($state['error_code'] !== '') {
        return ['label' => 'อัปเดตไม่สำเร็จ', 'tone' => 'warning'];
    }
    if ($state['synced_at'] === 0) {
        return ['label' => 'รออัปเดตโพสต์', 'tone' => 'neutral'];
    }
    return ['label' => 'เชื่อมต่อแล้ว', 'tone' => 'success'];
}

function facebookNewsSyncTime(int $timestamp): string {
    $local = (new DateTimeImmutable('@' . $timestamp))->setTimezone(new DateTimeZone('Asia/Bangkok'));
    return thaiDateShort($local->format('Y-m-d')) . ' เวลา ' . $local->format('H:i') . ' น.';
}


// =====================================================
// Local Permanent Facebook Cover Cache & Auto-Refresh
// =====================================================

const FACEBOOK_COVER_MAX_BYTES = 5242880; // 5 MB
const FACEBOOK_COVER_MAX_WIDTH = 900;
const FACEBOOK_COVER_MISS_TTL = 21600;    // 6 hours for text-only posts

function facebookNewsCoverHash(string $pageId, string $postId): string {
    return sha1($pageId . '|' . $postId);
}

function facebookNewsCoverDir(): string {
    return dirname(__DIR__) . '/uploads/facebook-covers';
}

function facebookNewsCoverFile(string $pageId, string $postId): string {
    return facebookNewsCoverDir() . '/' . facebookNewsCoverHash($pageId, $postId) . '.jpg';
}

function facebookNewsCoverPublicPath(string $pageId, string $postId): string {
    $hash = facebookNewsCoverHash($pageId, $postId);
    $file = facebookNewsCoverDir() . '/' . $hash . '.jpg';
    return is_file($file) && filesize($file) > 100 ? 'uploads/facebook-covers/' . $hash . '.jpg' : '';
}

function facebookNewsCoverMissFile(string $pageId, string $postId): string {
    return dirname(__DIR__) . '/cache/facebook-image-miss/' . facebookNewsCoverHash($pageId, $postId) . '.ts';
}

function facebookNewsCoverHasRecentMiss(string $pageId, string $postId, int $ttl = FACEBOOK_COVER_MISS_TTL): bool {
    $file = facebookNewsCoverMissFile($pageId, $postId);
    if (!is_file($file)) {
        return false;
    }
    $recorded = (int)trim((string)@file_get_contents($file));
    if ($recorded <= 0) {
        $recorded = (int)@filemtime($file);
    }
    return $recorded > 0 && (time() - $recorded) < $ttl;
}

function facebookNewsCoverMarkMiss(string $pageId, string $postId, int $backoffSeconds = FACEBOOK_COVER_MISS_TTL): void {
    $dir = dirname(__DIR__) . '/cache/facebook-image-miss';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $stamp = time() - max(0, FACEBOOK_COVER_MISS_TTL - $backoffSeconds);
    @file_put_contents(facebookNewsCoverMissFile($pageId, $postId), (string)$stamp, LOCK_EX);
}

function facebookNewsCoverClearMiss(string $pageId, string $postId): void {
    $file = facebookNewsCoverMissFile($pageId, $postId);
    if (is_file($file)) {
        @unlink($file);
    }
}

function facebookNewsImageUrlExpired(string $url, int $skewSeconds = 600): bool {
    if ($url === '') {
        return true;
    }
    if (preg_match('/[?&]oe=([0-9A-Fa-f]{6,12})(?:&|$)/', $url, $matches)) {
        $expiresAt = (int)hexdec($matches[1]);
        if ($expiresAt > 0 && $expiresAt <= (time() + $skewSeconds)) {
            return true;
        }
    }
    return false;
}

function facebookNewsDownloadImageBytes(string $url): ?string {
    if (!function_exists('curl_init')) {
        return null;
    }
    $allowedDomains = ['fbcdn.net', 'facebook.com', 'fbsbx.com'];
    $currentUrl = facebookNewsSafeUrl($url, $allowedDomains);
    if ($currentUrl === '') {
        return null;
    }

    for ($hop = 0; $hop < 4; $hop++) {
        $ch = curl_init($currentUrl);
        $buffer = '';
        $aborted = false;
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_HEADER => false,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 7,
            CURLOPT_USERAGENT => 'SENA-Digital-Hub/2.0',
            CURLOPT_WRITEFUNCTION => static function ($handle, string $chunk) use (&$buffer, &$aborted): int {
                if (strlen($buffer) + strlen($chunk) > FACEBOOK_COVER_MAX_BYTES) {
                    $aborted = true;
                    return 0;
                }
                $buffer .= $chunk;
                return strlen($chunk);
            },
        ]);
        $ok = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $redirect = (string)curl_getinfo($ch, CURLINFO_REDIRECT_URL);
        unset($ch);

        if ($aborted || $ok === false) {
            return null;
        }
        if ($status >= 300 && $status < 400 && $redirect !== '') {
            $nextUrl = facebookNewsSafeUrl($redirect, $allowedDomains);
            if ($nextUrl === '') {
                return null;
            }
            $currentUrl = $nextUrl;
            continue;
        }
        if ($status === 200 && strlen($buffer) > 100) {
            return $buffer;
        }
        return null;
    }
    return null;
}

function facebookNewsSaveCoverBytes(string $targetPath, string $bytes): bool {
    $info = @getimagesizefromstring($bytes);
    if (!is_array($info) || empty($info[0]) || empty($info[1])) {
        return false;
    }
    $mime = strtolower((string)($info['mime'] ?? ''));
    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) {
        return false;
    }
    if ($info[0] > 8000 || $info[1] > 8000) {
        return false;
    }

    $dir = dirname($targetPath);
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
        return false;
    }

    $tmpPath = $targetPath . '.' . bin2hex(random_bytes(4)) . '.tmp';
    $written = false;

    if (function_exists('imagecreatefromstring') && function_exists('imagejpeg')) {
        $src = @imagecreatefromstring($bytes);
        if ($src !== false) {
            $w = imagesx($src);
            $h = imagesy($src);
            if ($w > FACEBOOK_COVER_MAX_WIDTH) {
                $newW = FACEBOOK_COVER_MAX_WIDTH;
                $newH = max(1, (int)round($h * ($newW / $w)));
                $dst = imagecreatetruecolor($newW, $newH);
                $bg = imagecolorallocate($dst, 255, 255, 255);
                imagefill($dst, 0, 0, $bg);
                imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $w, $h);
                imagedestroy($src);
                $src = $dst;
            } else {
                $dst = imagecreatetruecolor($w, $h);
                $bg = imagecolorallocate($dst, 255, 255, 255);
                imagefill($dst, 0, 0, $bg);
                imagecopy($dst, $src, 0, 0, 0, 0, $w, $h);
                imagedestroy($src);
                $src = $dst;
            }
            imageinterlace($src, true);
            $written = @imagejpeg($src, $tmpPath, 82);
            imagedestroy($src);
        }
    } elseif ($mime === 'image/jpeg') {
        $written = @file_put_contents($tmpPath, $bytes) !== false;
    }

    if (!$written || !is_file($tmpPath) || filesize($tmpPath) < 100) {
        @unlink($tmpPath);
        return false;
    }
    if (!@rename($tmpPath, $targetPath)) {
        @unlink($tmpPath);
        return false;
    }
    return true;
}

function facebookNewsFetchSinglePostImage(string $postId, string $token): array {
    if (!function_exists('curl_init') || $token === '' || !preg_match('/\A[A-Za-z0-9_-]{1,190}\z/', $postId)) {
        return ['image' => '', 'status' => 0, 'error' => 'invalid'];
    }
    $params = [
        'fields' => 'full_picture,attachments.limit(1){media{image{src}},subattachments.limit(1){media{image{src}}}}',
    ];
    $url = 'https://graph.facebook.com/' . FACEBOOK_NEWS_API_VERSION . '/' . rawurlencode($postId) . '?' . http_build_query($params);
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_HTTPHEADER => ['Accept: application/json', 'Authorization: Bearer ' . $token],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 8,
    ]);
    $body = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    unset($ch);

    if ($body === false) {
        return ['image' => '', 'status' => 0, 'error' => 'connection'];
    }
    $payload = json_decode($body, true);
    if ($status === 200 && is_array($payload) && !isset($payload['error'])) {
        return ['image' => extractFacebookPostImageUrl($payload), 'status' => 200, 'error' => ''];
    }
    return ['image' => '', 'status' => $status, 'error' => (string)($payload['error']['code'] ?? 'api')];
}

function facebookNewsEnsureLocalCover(PDO $db, string $pageId, string $postId, bool $allowGraphRefresh = true): string {
    if (!preg_match('/\A[A-Za-z0-9_-]{1,190}\z/', $postId) || !preg_match('/\A[0-9]{5,30}\z/', $pageId)) {
        return '';
    }
    $existing = facebookNewsCoverPublicPath($pageId, $postId);
    if ($existing !== '') {
        return $existing;
    }
    if (facebookNewsCoverHasRecentMiss($pageId, $postId)) {
        return '';
    }

    $lockDir = dirname(__DIR__) . '/cache/facebook-image-locks';
    if (!is_dir($lockDir)) {
        @mkdir($lockDir, 0755, true);
    }
    $lockHandle = @fopen($lockDir . '/' . facebookNewsCoverHash($pageId, $postId) . '.lock', 'c+');
    if ($lockHandle) {
        @flock($lockHandle, LOCK_EX);
    }

    try {
        // Re-check after acquiring lock in case another parallel request just finished caching it.
        $existing = facebookNewsCoverPublicPath($pageId, $postId);
        if ($existing !== '') {
            return $existing;
        }
        if (facebookNewsCoverHasRecentMiss($pageId, $postId)) {
            return '';
        }

        $stmt = $db->prepare('SELECT image FROM facebook_news_posts WHERE page_id = ? AND post_id = ? LIMIT 1');
        $stmt->execute([$pageId, $postId]);
        $row = $stmt->fetch();
        if (!$row) {
            return '';
        }

        $targetFile = facebookNewsCoverFile($pageId, $postId);
        $storedImage = trim((string)($row['image'] ?? ''));

        // 1. Try stored fbcdn URL directly ONLY if it has not expired yet.
        if ($storedImage !== '' && !facebookNewsImageUrlExpired($storedImage)) {
            $bytes = facebookNewsDownloadImageBytes($storedImage);
            if ($bytes !== null && facebookNewsSaveCoverBytes($targetFile, $bytes)) {
                facebookNewsCoverClearMiss($pageId, $postId);
                return facebookNewsCoverPublicPath($pageId, $postId);
            }
        }

        // 2. Stored URL is missing, expired (oe <= now), or returned 403/404 -> refresh JUST this post via Graph API.
        if ($allowGraphRefresh) {
            $storedToken = (string)$db->query('SELECT access_token FROM facebook_news_feed WHERE id = 1')->fetchColumn();
            $token = '';
            if ($storedToken !== '') {
                try {
                    $token = facebookNewsReadToken($storedToken);
                } catch (RuntimeException) {
                    $token = '';
                }
            }
            if ($token !== '') {
                $fresh = facebookNewsFetchSinglePostImage($postId, $token);
                if ($fresh['image'] !== '') {
                    $upd = $db->prepare('UPDATE facebook_news_posts SET image = ? WHERE page_id = ? AND post_id = ?');
                    $upd->execute([$fresh['image'], $pageId, $postId]);
                    $bytes = facebookNewsDownloadImageBytes($fresh['image']);
                    if ($bytes !== null && facebookNewsSaveCoverBytes($targetFile, $bytes)) {
                        facebookNewsCoverClearMiss($pageId, $postId);
                        return facebookNewsCoverPublicPath($pageId, $postId);
                    }
                    // Temporary CDN hiccup; retry again after 10 minutes.
                    facebookNewsCoverMarkMiss($pageId, $postId, 600);
                    return '';
                }
                if ($fresh['status'] === 200 && $fresh['image'] === '') {
                    // Confirmed text-only post on Facebook; avoid re-querying for 6 hours.
                    facebookNewsCoverMarkMiss($pageId, $postId, FACEBOOK_COVER_MISS_TTL);
                    return '';
                }
                // Transient Graph API or network issue; back off for 5 minutes.
                facebookNewsCoverMarkMiss($pageId, $postId, 300);
                return '';
            }
        }

        // No token or Graph refresh disabled; short backoff so page renders cleanly.
        facebookNewsCoverMarkMiss($pageId, $postId, 300);
        return '';
    } finally {
        if ($lockHandle) {
            @flock($lockHandle, LOCK_UN);
            @fclose($lockHandle);
        }
    }
}

function facebookNewsWarmCoversFromPosts(string $pageId, array $posts, int $maxCount = 12): int {
    $saved = 0;
    foreach ($posts as $post) {
        if ($saved >= $maxCount) {
            break;
        }
        $postId = (string)($post['id'] ?? '');
        $img = (string)($post['image'] ?? '');
        if ($postId === '' || $img === '' || facebookNewsImageUrlExpired($img)) {
            continue;
        }
        if (facebookNewsCoverPublicPath($pageId, $postId) !== '') {
            continue;
        }
        $bytes = facebookNewsDownloadImageBytes($img);
        if ($bytes !== null && facebookNewsSaveCoverBytes(facebookNewsCoverFile($pageId, $postId), $bytes)) {
            facebookNewsCoverClearMiss($pageId, $postId);
            $saved++;
        }
    }
    return $saved;
}

function facebookNewsCountCachedCovers(): int {
    $dir = facebookNewsCoverDir();
    if (!is_dir($dir)) {
        return 0;
    }
    $files = glob($dir . '/*.jpg');
    return is_array($files) ? count($files) : 0;
}

function facebookNewsBatchCacheCovers(PDO $db, string $pageId, int $limit = 50): array {
    $stmt = $db->prepare('SELECT post_id FROM facebook_news_posts WHERE page_id = ? ORDER BY published_at DESC');
    $stmt->execute([$pageId]);
    $cached = 0;
    $skipped = 0;
    $failed = 0;
    $processed = 0;

    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $postId) {
        $postId = (string)$postId;
        if (facebookNewsCoverPublicPath($pageId, $postId) !== '') {
            $skipped++;
            continue;
        }
        if ($processed >= $limit) {
            break;
        }
        facebookNewsCoverClearMiss($pageId, $postId);
        $result = facebookNewsEnsureLocalCover($db, $pageId, $postId, true);
        if ($result !== '') {
            $cached++;
        } else {
            $failed++;
        }
        $processed++;
    }

    return ['cached' => $cached, 'skipped' => $skipped, 'failed' => $failed, 'total_cached' => facebookNewsCountCachedCovers()];
}
