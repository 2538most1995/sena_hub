<?php
// =====================================================
// Common Functions
// =====================================================

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/facebook_news.php';
require_once __DIR__ . '/portraits.php';
require_once __DIR__ . '/activity_reports.php';
require_once __DIR__ . '/home_news_layout.php';

/**
 * Get a setting value by key
 */
function getSetting($key, $default = '') {
    $settings = getSettings([$key]);
    return array_key_exists($key, $settings) ? $settings[$key] : $default;
}

/**
 * Get multiple settings
 */
function getSettings($keys = []) {
    static $allSettings = null;
    static $settingsCache = [];

    if (empty($keys)) {
        if ($allSettings !== null) {
            return $allSettings;
        }

        $db = getDB();
        $stmt = $db->query("SELECT setting_key, setting_value FROM settings");
    } else {
        $keys = array_values(array_unique(array_filter(array_map('strval', $keys), static function ($key) {
            return $key !== '';
        })));

        if (empty($keys)) {
            return [];
        }

        if ($allSettings !== null) {
            return array_intersect_key($allSettings, array_flip($keys));
        }

        $missingKeys = array_values(array_filter($keys, static function ($key) use ($settingsCache) {
            return !array_key_exists($key, $settingsCache);
        }));

        if (empty($missingKeys)) {
            return array_intersect_key($settingsCache, array_flip($keys));
        }

        $db = getDB();
        $placeholders = implode(',', array_fill(0, count($missingKeys), '?'));
        $stmt = $db->prepare("SELECT setting_key, setting_value FROM settings WHERE setting_key IN ($placeholders)");
        $stmt->execute($missingKeys);
    }
    $settings = [];
    while ($row = $stmt->fetch()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }

    $settingsCache = array_merge($settingsCache, $settings);
    if (empty($keys)) {
        $allSettings = $settingsCache;
        return $allSettings;
    }

    return array_intersect_key($settingsCache, array_flip($keys));
}

/**
 * Available contact form types.
 */
function getContactTypeOptions() {
    return [
        'admin' => 'ติดต่อผู้ดูแล',
        'issue' => 'แจ้งปัญหา',
        'general' => 'สอบถามทั่วไป',
        'complaint' => 'ร้องเรียน / แจ้งเบาะแสการทุจริต',
    ];
}

/**
 * Normalize incoming contact type values.
 */
function normalizeContactType($value) {
    $value = strtolower(trim((string)$value));
    $options = getContactTypeOptions();
    return array_key_exists($value, $options) ? $value : 'general';
}

/**
 * Labels used by the contact request inbox.
 */
function getContactRequestStatusOptions() {
    return [
        'new' => 'ใหม่',
        'in_progress' => 'กำลังดำเนินการ',
        'done' => 'ดำเนินการแล้ว',
    ];
}

/**
 * Create a contact request and optionally notify Telegram.
 */
function createContactRequest($input, $meta = []) {
    $db = getDB();

    $contactType = normalizeContactType($input['contact_type'] ?? '');
    $name = mb_substr(trim((string)($input['name'] ?? '')), 0, 150);
    $phone = preg_replace('/[^0-9+\-\s]/', '', (string)($input['phone'] ?? ''));
    $phone = mb_substr(trim((string)$phone), 0, 50);
    $email = mb_substr(trim((string)($input['email'] ?? '')), 0, 190);
    $subject = mb_substr(trim((string)($input['subject'] ?? '')), 0, 255);
    $message = trim((string)($input['message'] ?? ''));
    $pageUrl = mb_substr(trim((string)($input['page_url'] ?? ($meta['page_url'] ?? ''))), 0, 500);
    $ipAddress = mb_substr(trim((string)($meta['ip_address'] ?? '')), 0, 45);
    $userAgent = mb_substr(trim((string)($meta['user_agent'] ?? '')), 0, 255);

    $errors = [];
    if ($name === '') {
        $errors['name'] = 'กรุณากรอกชื่อผู้ติดต่อ';
    }
    if ($subject === '') {
        $errors['subject'] = 'กรุณากรอกหัวข้อ';
    }
    if ($message === '') {
        $errors['message'] = 'กรุณากรอกรายละเอียด';
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'รูปแบบอีเมลไม่ถูกต้อง';
    }

    if (!empty($errors)) {
        return [
            'success' => false,
            'message' => reset($errors),
            'errors' => $errors,
        ];
    }

    $trackingCode = !empty($meta['tracking']) ? strtoupper(bin2hex(random_bytes(16))) : '';
    if ($trackingCode !== '') $db->beginTransaction();
    try {
        $stmt = $db->prepare("
            INSERT INTO contact_requests (
                contact_type, name, phone, email, subject, message,
                page_url, ip_address, user_agent, status, telegram_sent, telegram_error
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'new', 0, NULL)
        ");
        $stmt->execute([
            $contactType,
            $name,
            $phone !== '' ? $phone : null,
            $email !== '' ? $email : null,
            $subject,
            $message,
            $pageUrl !== '' ? $pageUrl : null,
            $ipAddress !== '' ? $ipAddress : null,
            $userAgent !== '' ? $userAgent : null,
        ]);

        $requestId = (int)$db->lastInsertId();
        if ($trackingCode !== '') {
            $saveTracking = $db->prepare('INSERT INTO sena_request_tracking (request_id,code_hash) VALUES (?,?)');
            $saveTracking->execute([$requestId,hash('sha256',$trackingCode)]);
            $db->commit();
        }
    } catch (Throwable $e) {
        if ($trackingCode !== '' && $db->inTransaction()) $db->rollBack();
        throw $e;
    }
    $contactRequest = $db->prepare("SELECT * FROM contact_requests WHERE id = ? LIMIT 1");
    $contactRequest->execute([$requestId]);
    $savedRow = $contactRequest->fetch() ?: [
        'id' => $requestId,
        'contact_type' => $contactType,
        'name' => $name,
        'phone' => $phone,
        'email' => $email,
        'subject' => $subject,
        'message' => $message,
        'page_url' => $pageUrl,
    ];

    $telegramResult = sendContactRequestTelegramNotification($savedRow);
    $updateStmt = $db->prepare("UPDATE contact_requests SET telegram_sent = ?, telegram_error = ? WHERE id = ?");
    $updateStmt->execute([
        !empty($telegramResult['sent']) ? 1 : 0,
        !empty($telegramResult['error']) ? mb_substr((string)$telegramResult['error'], 0, 65535) : null,
        $requestId,
    ]);

    return [
        'success' => true,
        'message' => 'ส่งข้อความเรียบร้อยแล้ว ทีมงานจะติดต่อกลับโดยเร็วที่สุด',
        'id' => $requestId,
        'telegram' => $telegramResult,
        'tracking_code' => $trackingCode !== '' ? implode('-',str_split($trackingCode,8)) : '',
    ];
}

/**
 * Check if Telegram notifications are configured and enabled.
 */
function isTelegramNotificationEnabled($settings = null) {
    $settings = is_array($settings) ? $settings : getSettings([
        'telegram_enabled',
        'telegram_bot_token',
        'telegram_chat_id',
    ]);

    return ((string)($settings['telegram_enabled'] ?? '0')) === '1'
        && trim((string)($settings['telegram_bot_token'] ?? '')) !== ''
        && trim((string)($settings['telegram_chat_id'] ?? '')) !== '';
}

/**
 * Send a Telegram bot message using either cURL or the stream fallback.
 */
function sendTelegramMessage($botToken, $chatId, $message) {
    $botToken = trim((string)$botToken);
    $chatId = trim((string)$chatId);
    $message = trim((string)$message);

    if ($botToken === '' || $chatId === '' || $message === '') {
        return ['sent' => false, 'error' => 'Telegram ยังตั้งค่าไม่ครบ'];
    }

    $url = 'https://api.telegram.org/bot' . rawurlencode($botToken) . '/sendMessage';
    $payload = [
        'chat_id' => $chatId,
        'text' => $message,
        'disable_web_page_preview' => 'true',
    ];

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($payload),
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
        ]);

        $response = curl_exec($ch);
        $error = curl_error($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        if ($response === false || $status >= 400) {
            return ['sent' => false, 'error' => $error !== '' ? $error : 'ไม่สามารถส่งข้อความไป Telegram ได้'];
        }

        $decoded = json_decode((string)$response, true);
        if (!is_array($decoded) || empty($decoded['ok'])) {
            return ['sent' => false, 'error' => trim((string)($decoded['description'] ?? 'Telegram ตอบกลับไม่สำเร็จ'))];
        }

        return ['sent' => true, 'response' => $decoded];
    }

    $context = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
            'content' => http_build_query($payload),
            'timeout' => 15,
            'ignore_errors' => true,
        ],
    ]);

    $response = @file_get_contents($url, false, $context);
    if ($response === false || $response === '') {
        return ['sent' => false, 'error' => 'ไม่สามารถเชื่อมต่อ Telegram API ได้'];
    }

    $decoded = json_decode((string)$response, true);
    if (!is_array($decoded) || empty($decoded['ok'])) {
        return ['sent' => false, 'error' => trim((string)($decoded['description'] ?? 'Telegram ตอบกลับไม่สำเร็จ'))];
    }

    return ['sent' => true, 'response' => $decoded];
}

/**
 * Compose and send Telegram notifications for incoming contact requests.
 */
function sendContactRequestTelegramNotification($contactRequest, $settings = null) {
    $settings = is_array($settings) ? $settings : getSettings([
        'telegram_enabled',
        'telegram_bot_token',
        'telegram_chat_id',
        'telegram_message_prefix',
    ]);

    if (!isTelegramNotificationEnabled($settings)) {
        return ['sent' => false, 'skipped' => true, 'error' => 'Telegram notifications disabled'];
    }

    $typeOptions = getContactTypeOptions();
    $contactType = normalizeContactType($contactRequest['contact_type'] ?? '');
    $typeLabel = $typeOptions[$contactType] ?? $typeOptions['general'];
    $prefix = trim((string)($settings['telegram_message_prefix'] ?? ''));
    $requestId = (int)($contactRequest['id'] ?? 0);

    $lines = [];
    $lines[] = $prefix !== '' ? $prefix : 'มีข้อความใหม่จากฟอร์มติดต่อหน้าเว็บไซต์';
    $lines[] = 'เลขที่: #' . $requestId;
    $lines[] = 'ประเภท: ' . $typeLabel;
    $lines[] = 'ชื่อ: ' . trim((string)($contactRequest['name'] ?? '-'));
    $lines[] = 'หัวข้อ: ' . trim((string)($contactRequest['subject'] ?? '-'));

    if (trim((string)($contactRequest['phone'] ?? '')) !== '') {
        $lines[] = 'โทรศัพท์: ' . trim((string)$contactRequest['phone']);
    }
    if (trim((string)($contactRequest['email'] ?? '')) !== '') {
        $lines[] = 'อีเมล: ' . trim((string)$contactRequest['email']);
    }
    if (trim((string)($contactRequest['page_url'] ?? '')) !== '') {
        $lines[] = 'หน้าเว็บ: ' . trim((string)$contactRequest['page_url']);
    }

    $lines[] = 'ข้อความ:';
    $lines[] = trim((string)($contactRequest['message'] ?? '-'));

    return sendTelegramMessage(
        $settings['telegram_bot_token'] ?? '',
        $settings['telegram_chat_id'] ?? '',
        implode("\n", $lines)
    );
}

/**
 * Format Thai date
 */
function thaiDate($date) {
    $months = [
        1 => 'มกราคม', 2 => 'กุมภาพันธ์', 3 => 'มีนาคม', 4 => 'เมษายน',
        5 => 'พฤษภาคม', 6 => 'มิถุนายน', 7 => 'กรกฎาคม', 8 => 'สิงหาคม',
        9 => 'กันยายน', 10 => 'ตุลาคม', 11 => 'พฤศจิกายน', 12 => 'ธันวาคม'
    ];
    $timestamp = strtotime($date);
    if ($timestamp === false) {
        return '';
    }
    $day = date('j', $timestamp);
    $month = $months[(int)date('n', $timestamp)];
    $year = date('Y', $timestamp) + 543;
    return "$day $month $year";
}

/**
 * Short Thai date
 */
function thaiDateShort($date) {
    $months = [
        1 => 'ม.ค.', 2 => 'ก.พ.', 3 => 'มี.ค.', 4 => 'เม.ย.',
        5 => 'พ.ค.', 6 => 'มิ.ย.', 7 => 'ก.ค.', 8 => 'ส.ค.',
        9 => 'ก.ย.', 10 => 'ต.ค.', 11 => 'พ.ย.', 12 => 'ธ.ค.'
    ];
    $timestamp = strtotime($date);
    if ($timestamp === false) {
        return '';
    }
    $day = date('j', $timestamp);
    $month = $months[(int)date('n', $timestamp)];
    $year = (date('Y', $timestamp) + 543) % 100;
    return "$day $month $year";
}

/**
 * Truncate text
 */
function truncateText($text, $length = 100) {
    $text = strip_tags($text);
    if (mb_strlen($text) <= $length) return $text;
    return mb_substr($text, 0, $length) . '...';
}

/**
 * Normalize SQL LIMIT values before binding them as integers.
 */
function normalizeQueryLimit($limit, $default = 10, $max = 200) {
    $limit = (int)$limit;
    if ($limit <= 0) {
        $limit = (int)$default;
    }

    return min($limit, (int)$max);
}

function publishedNewsSources(PDO $db, int $category, string $query = ''): array {
    $local = 'WHERE n.is_active = 1';
    $localParams = [];
    if ($category > 0) {
        $local .= ' AND n.category_id = ?';
        $localParams[] = $category;
    }

    $feed = getPublicFacebookNewsState($db);
    $facebook = '';
    $facebookParams = [];
    if ($feed['enabled']) {
        $facebook = 'FROM facebook_news_posts p WHERE p.page_id = ?';
        $facebookParams = [$feed['page_id']];
        if ($category > 0) {
            $facebook = 'FROM facebook_news_overrides o JOIN facebook_news_posts p
                ON p.page_id = o.page_id AND p.post_id = o.post_id WHERE o.page_id = ? AND o.category_id = ?';
            $facebookParams[] = $category;
        }
    }
    if ($query !== '') {
        $pattern = '%' . strtr($query, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $local .= " AND (n.title LIKE ? ESCAPE '!' OR n.excerpt LIKE ? ESCAPE '!')";
        array_push($localParams, $pattern, $pattern);
        if ($facebook !== '') {
            $facebook .= " AND (p.title LIKE ? ESCAPE '!' OR p.excerpt LIKE ? ESCAPE '!')";
            array_push($facebookParams, $pattern, $pattern);
        }
    }
    return [$local, $localParams, $facebook, $facebookParams];
}

function getPublishedNewsCount(PDO $db, int $category = 0, string $query = ''): int {
    [$local, $localParams, $facebook, $facebookParams] = publishedNewsSources($db, $category, $query);
    $count = "SELECT (SELECT COUNT(*) FROM news n $local)";
    if ($facebook !== '') {
        $count .= " + (SELECT COUNT(*) $facebook)";
    }
    $stmt = $db->prepare($count);
    $stmt->execute(array_merge($localParams, $facebookParams));
    return (int)$stmt->fetchColumn();
}

function getPublishedNewsItems(PDO $db, int $limit, int $offset = 0, int $category = 0, string $query = '', string $publicationDay = ''): array {
    $limit = normalizeQueryLimit($limit, 6, 100);
    $offset = max(0, $offset);
    [$local, $params, $facebook, $facebookParams] = publishedNewsSources($db, $category, $query);
    if (homeNewsDay($publicationDay) !== '') {
        $start = new DateTimeImmutable($publicationDay, new DateTimeZone('Asia/Bangkok'));
        $end = $start->modify('+1 day');
        $local .= ' AND n.created_at >= FROM_UNIXTIME(?) AND n.created_at < FROM_UNIXTIME(?)';
        array_push($params, $start->getTimestamp(), $end->getTimestamp());
        if ($facebook !== '') {
            $facebook .= ' AND p.published_at >= ? AND p.published_at < ?';
            array_push($facebookParams, $start->getTimestamp(), $end->getTimestamp());
        }
    }
    if ($facebook === '') {
        $sql = "SELECT n.id, n.title, n.excerpt, n.content, n.image, n.views, n.is_pinned,
                       UNIX_TIMESTAMP(n.created_at) AS published_at, c.name AS category_name,
                       NULL AS external_url, NULL AS facebook_id, NULL AS cover_image
                FROM news n LEFT JOIN categories c ON c.id = n.category_id $local";
        $sql .= " ORDER BY n.created_at DESC, n.id DESC LIMIT $limit OFFSET $offset";
    } else {
        // Merge only the indexed date and ID columns before fetching image URLs and article content.
        $window = $offset + $limit;
        $sql = "SELECT ranked.id, ranked.facebook_id, ranked.published_at, COALESCE(n.title, p.title) AS title,
                       COALESCE(n.excerpt, p.excerpt) AS excerpt, n.content, COALESCE(n.image, p.image) AS image,
                       n.views, n.is_pinned, c.name AS category_name, p.permalink AS external_url, o.cover_image
                FROM (
                    SELECT * FROM (
                        (SELECT n.id, NULL AS facebook_id, UNIX_TIMESTAMP(n.created_at) AS published_at
                            FROM news n $local ORDER BY n.created_at DESC, n.id DESC LIMIT $window)
                        UNION ALL
                        (SELECT NULL, p.post_id, p.published_at
                            $facebook ORDER BY p.published_at DESC, p.post_id DESC LIMIT $window)
                    ) candidates ORDER BY published_at DESC, id DESC, facebook_id DESC LIMIT $limit OFFSET $offset
                ) ranked
                LEFT JOIN news n ON n.id = ranked.id
                LEFT JOIN facebook_news_posts p ON p.page_id = ? AND p.post_id = ranked.facebook_id
                LEFT JOIN facebook_news_overrides o ON o.page_id = p.page_id AND o.post_id = p.post_id
                LEFT JOIN categories c ON c.id = COALESCE(n.category_id, o.category_id)
                ORDER BY ranked.published_at DESC, ranked.id DESC, ranked.facebook_id DESC";
        $params = array_merge($params, $facebookParams, [$facebookParams[0]]);
    }
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/** Get the newest announcements across the website and Facebook. */
function getLatestNews($limit = 6) {
    return getPublishedNewsItems(getDB(), normalizeQueryLimit($limit, 6, 100));
}

function publishedNewsUrl(array $item): string {
    if (!empty($item['facebook_id'])) {
        return BASE_URL . '/news_detail.php?facebook=' . rawurlencode((string)$item['facebook_id']);
    }
    $path = BASE_URL . '/news_detail.php?id=' . (int)$item['id'];
    $type = $item['publication_type'] ?? 'news';
    return in_array($type, ['newsletter', 'article'], true) ? $path . '&type=' . $type : $path;
}

function publishedNewsLinkAttributes(array $item): string {
    return 'href="' . e(publishedNewsUrl($item)) . '"';
}

function publishedNewsImageUrl(array $item): string {
    if (!empty($item['cover_image'])) {
        $cover = trim((string)$item['cover_image']);
        return preg_match('#^https?://#i', $cover) === 1 ? $cover : buildAppUrl($cover);
    }
    $fbId = (string)($item['facebook_id'] ?? $item['post_id'] ?? '');
    if ($fbId !== '') {
        $state = getPublicFacebookNewsState(getDB());
        $pageId = (string)($state['page_id'] ?? '');
        if ($pageId !== '') {
            $cached = facebookNewsCoverPublicPath($pageId, $fbId);
            if ($cached !== '') {
                return BASE_URL . '/' . $cached;
            }
            if (facebookNewsCoverHasRecentMiss($pageId, $fbId)) {
                return '';
            }
            return BASE_URL . '/facebook_image.php?post=' . rawurlencode($fbId);
        }
    }
    $image = trim((string)($item['image'] ?? ''));
    if ($image === '') {
        return '';
    }
    if (!empty($item['external_url']) || preg_match('#^https?://#i', $image) === 1) {
        return $image;
    }
    return BASE_URL . '/' . ltrim($image, '/');
}

function publishedNewsUsesFacebookImage(array $item): bool {
    return !empty($item['external_url']) && empty($item['cover_image']);
}

function publishedNewsDate(array $item): string {
    $timestamp = (int)($item['published_at'] ?? 0);
    if ($timestamp <= 0) {
        return '';
    }
    $local = (new DateTimeImmutable('@' . $timestamp))->setTimezone(new DateTimeZone('Asia/Bangkok'));
    return thaiDateShort($local->format('Y-m-d'));
}

/**
 * Get latest newsletters
 */
function getLatestNewsletters($limit = 6) {
    $db = getDB();
    $limit = normalizeQueryLimit($limit, 6, 100);
    $stmt = $db->prepare("
        SELECT n.*, c.name as category_name
        FROM newsletters n
        LEFT JOIN categories c ON n.category_id = c.id
        WHERE n.is_active = 1
        ORDER BY n.created_at DESC
        LIMIT ?
    ");
    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Get latest articles
 */
function getLatestArticles($limit = 6) {
    $db = getDB();
    $limit = normalizeQueryLimit($limit, 6, 100);
    $stmt = $db->prepare("SELECT a.*, c.name as category_name FROM articles a LEFT JOIN categories c ON a.category_id = c.id WHERE a.is_active = 1 ORDER BY a.created_at DESC LIMIT ?");
    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Get active banners
 */
function getActiveBanners() {
    $db = getDB();
    $stmt = $db->query("SELECT * FROM banners WHERE is_active = 1 ORDER BY sort_order ASC");
    return $stmt->fetchAll();
}

/**
 * Get active quick links
 */
function getQuickLinks() {
    $db = getDB();
    $stmt = $db->query("SELECT * FROM quick_links WHERE is_active = 1 ORDER BY sort_order ASC, id ASC");
    return $stmt->fetchAll();
}

function sanitizeQuickLinkImageUrl($url) {
    $url = trim((string)$url);
    if ($url === '') {
        return '';
    }

    if (preg_match('#^https?://#i', $url)) {
        return filter_var($url, FILTER_VALIDATE_URL) ? $url : '';
    }

    $baseUrl = trim((string)BASE_URL, '/');
    $normalized = ltrim($url, '/');
    if ($baseUrl !== '' && str_starts_with($normalized, $baseUrl . '/')) {
        $normalized = substr($normalized, strlen($baseUrl) + 1);
    }

    if (resolveStoredUploadPath($normalized)) {
        return $normalized;
    }

    return '';
}

function getQuickLinkImageSrc($url) {
    $url = sanitizeQuickLinkImageUrl($url);
    if ($url === '') {
        return '';
    }

    if (preg_match('#^https?://#i', $url)) {
        return $url;
    }

    return BASE_URL . '/' . ltrim($url, '/');
}

function quickLinkUsesImageIcon($link) {
    return (($link['icon_type'] ?? 'lucide') === 'image') && getQuickLinkImageSrc($link['image_url'] ?? '') !== '';
}

function renderAdminMediaImageField($options = []) {
    $label = (string)($options['label'] ?? 'รูปภาพ');
    $hiddenName = (string)($options['hidden_name'] ?? 'current_image');
    $fileName = (string)($options['file_name'] ?? 'image');
    $value = trim((string)($options['value'] ?? ''));
    $note = trim((string)($options['note'] ?? 'เลือกรูปจาก Media Library หรืออัปโหลดรูปใหม่ได้ทันที'));
    $previewClass = trim((string)($options['preview_class'] ?? ''));
    $previewId = trim((string)($options['preview_id'] ?? ''));
    $previewAttributes = trim((string)($options['preview_attributes'] ?? ''));
    $imageStyle = trim((string)($options['image_style'] ?? ''));
    $fallbackImage = trim((string)($options['fallback_image'] ?? ''));
    $required = !empty($options['required']) && $value === '';
    $portrait = $options['portrait'] ?? null;
    ?>
    <div class="form-group admin-media-control">
        <label><?= e($label) ?><?= $required ? ' *' : '' ?></label>
        <div class="cms-image-field admin-media-image-field" <?= $fallbackImage !== '' ? 'data-cms-image-default="' . e($fallbackImage) . '"' : '' ?> <?= $portrait ? 'data-portrait-editor' : '' ?>>
            <input type="hidden" name="<?= e($hiddenName) ?>" value="<?= e($value) ?>" data-cms-image-input>
            <?php if ($portrait): ?>
                <p class="admin-media-note admin-portrait-guidance" id="<?= e($previewId) ?>-guide">
                    <strong>แนะนำ <?= PERSONNEL_PHOTO_SIZE ?></strong>
                    <span>วางใบหน้าไว้กลางภาพและเผื่อพื้นที่เหนือศีรษะประมาณ 10–15% รองรับ JPG, PNG, WebP และ GIF</span>
                </p>
            <?php endif; ?>
            <div class="admin-media-toolbar">
                <button type="button" class="btn btn-sm btn-outline" data-cms-open-image-picker>
                    <i data-lucide="images" style="width:14px;height:14px"></i> <?= $portrait ? 'เลือกจากคลังรูป' : 'เลือกจาก Media Library' ?>
                </button>
                <button type="button" class="btn btn-sm btn-outline" data-cms-upload-image-trigger>
                    <i data-lucide="upload" style="width:14px;height:14px"></i> อัปโหลดเข้าคลัง
                </button>
                <label class="admin-media-file-fallback">
                    <i data-lucide="hard-drive-upload" style="width:14px;height:14px"></i>
                    แนบไฟล์ตอนบันทึก
                    <input type="file" name="<?= e($fileName) ?>" data-admin-media-file
                        <?php if ($portrait): ?>accept="image/jpeg,image/png,image/webp,image/gif" aria-describedby="<?= e($previewId) ?>-guide"<?php else: ?>accept="image/*"<?php endif; ?>>
                </label>
            </div>
            <?php if ($portrait): ?>
                <?php renderAdminPortraitEditor($value, $previewId, $portrait, $options['portrait_prefix'] ?? 'image_'); ?>
            <?php else: ?>
                <div class="cms-image-field-preview admin-media-preview <?= e($previewClass) ?>" <?= $previewId !== '' ? 'id="' . e($previewId) . '"' : '' ?> data-cms-image-preview <?= $previewAttributes ?>>
                    <?php if ($value !== '' || $fallbackImage !== ''): ?>
                        <img src="<?= e($value !== '' ? normalizeRichContentUrl($value) : $fallbackImage) ?>" alt="" <?= $imageStyle !== '' ? 'style="' . e($imageStyle) . '"' : '' ?>>
                    <?php else: ?>
                        <span>ยังไม่ได้เลือกรูป</span>
                    <?php endif; ?>
                </div>
                <?php if ($note !== ''): ?>
                    <small class="admin-media-note"><?= e($note) ?></small>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
    <?php
}

function renderAdminMediaPickerModal() {
    $db = getDB();
    $mediaAssets = function_exists('cmsGetMediaAssets') ? cmsGetMediaAssets($db) : [];
    $mediaFolders = function_exists('cmsGetMediaFolders') ? cmsGetMediaFolders($db) : [];
    ?>
    <section class="cms-image-picker-modal" data-cms-image-picker hidden>
        <div class="cms-image-picker-card">
            <div class="cms-modal-head">
                <div>
                    <span>Media Library</span>
                    <h2>เลือกรูปภาพ</h2>
                </div>
                <button type="button" class="btn btn-sm btn-outline" data-cms-close-image-picker>
                    <i data-lucide="x" style="width:15px;height:15px"></i> ปิด
                </button>
            </div>
            <div class="cms-image-picker-tools">
                <label class="cms-image-picker-search">
                    <span>ค้นหารูป</span>
                    <input type="search" class="form-control" data-cms-image-search placeholder="ค้นหาชื่อไฟล์ หรือ alt text">
                </label>
                <label class="cms-image-picker-folder">
                    <span>โฟลเดอร์</span>
                    <select class="form-control" data-cms-image-folder-filter>
                        <option value="">ทุกโฟลเดอร์</option>
                        <?php foreach ($mediaFolders as $folder): ?>
                            <option value="<?= (int)$folder['id'] ?>" data-folder-slug="<?= e($folder['slug']) ?>"><?= e($folder['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <div class="cms-image-picker-count" data-cms-image-count aria-live="polite"></div>
                <label class="cms-image-picker-upload">
                    <span>อัปโหลดรูปใหม่</span>
                    <input type="file" class="form-control" data-cms-image-upload accept="image/png,image/jpeg,image/webp,image/gif">
                </label>
            </div>
            <p class="admin-media-note" id="admin-media-portrait-guide" data-cms-portrait-guide hidden>รูปบุคลากรแนะนำ <?= PERSONNEL_PHOTO_SIZE ?> เผื่อที่เหนือศีรษะประมาณ 10–15%</p>
            <div class="cms-image-picker-grid" data-cms-image-grid>
                <?php foreach ($mediaAssets as $asset): ?>
                    <?php
                    $assetPath = trim((string)($asset['path'] ?? ''));
                    if ($assetPath === '') {
                        continue;
                    }
                    $assetName = trim((string)($asset['original_name'] ?: $asset['filename'] ?: basename($assetPath)));
                    $assetFolderId = (int)($asset['folder_id'] ?? 0);
                    $assetFolderName = trim((string)($asset['folder_name'] ?? ''));
                    $assetFolderSlug = trim((string)($asset['folder_slug'] ?? ''));
                    $assetSearch = strtolower($assetName . ' ' . (string)($asset['alt_text'] ?? '') . ' ' . $assetPath . ' ' . $assetFolderName . ' ' . (string)($asset['folder_slug'] ?? ''));
                    ?>
                    <button type="button" class="cms-image-picker-item" data-cms-image-choice data-image-path="<?= e($assetPath) ?>" data-image-folder="<?= $assetFolderId ?>" data-image-folder-slug="<?= e($assetFolderSlug) ?>" data-image-folder-name="<?= e($assetFolderName) ?>" data-image-search="<?= e($assetSearch) ?>">
                        <img src="<?= BASE_URL ?>/<?= e(ltrim($assetPath, '/')) ?>" alt="<?= e($asset['alt_text'] ?: $assetName) ?>" loading="lazy">
                        <span><?= e($assetName) ?></span>
                        <small><?= e($assetFolderName !== '' ? $assetFolderName : $assetPath) ?></small>
                    </button>
                <?php endforeach; ?>
                <?php if (empty($mediaAssets)): ?>
                    <div class="cms-image-picker-empty" data-cms-image-empty>
                        <i data-lucide="images"></i>
                        <span>ยังไม่มีรูปใน Media Library อัปโหลดรูปใหม่ได้จากช่องด้านบน</span>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
    <?php
}

/**
 * Get downloads
 */
function getDownloads($limit = 10) {
    $db = getDB();
    $limit = normalizeQueryLimit($limit, 10, 600);
    $fetchLimit = max($limit * 2, 20);

    $stmt = $db->prepare("SELECT * FROM downloads WHERE is_active = 1 ORDER BY sort_order ASC, id DESC LIMIT ?");
    $stmt->bindValue(1, $fetchLimit, PDO::PARAM_INT);
    $stmt->execute();

    $items = [];
    foreach ($stmt->fetchAll() as $download) {
        if (!isDownloadAvailable($download)) {
            continue;
        }

        $items[] = $download;
        if (count($items) >= $limit) {
            break;
        }
    }

    return $items;
}

/**
 * Get all active downloads that are currently available.
 */
function getAllDownloads() {
    $db = getDB();
    $stmt = $db->query("SELECT * FROM downloads WHERE is_active = 1 ORDER BY sort_order ASC, id DESC");

    $items = [];
    foreach ($stmt->fetchAll() as $download) {
        if (isDownloadAvailable($download)) {
            $items[] = $download;
        }
    }

    return $items;
}

/**
 * Get a single download item by id.
 */
function getDownloadById($id, $onlyActive = true) {
    $db = getDB();
    $sql = 'SELECT * FROM downloads WHERE id = ?';
    if ($onlyActive) {
        $sql .= ' AND is_active = 1';
    }

    $stmt = $db->prepare($sql . ' LIMIT 1');
    $stmt->execute([(int)$id]);
    return $stmt->fetch() ?: null;
}

/**
 * Increase the download counter for a file.
 */
function incrementDownloadCount($id) {
    $db = getDB();
    $stmt = $db->prepare('UPDATE downloads SET download_count = download_count + 1 WHERE id = ?');
    $stmt->execute([(int)$id]);
}

/**
 * Track visitor
 */
function trackVisitor() {
    $db = getDB();
    $today = (new DateTimeImmutable('today', new DateTimeZone('Asia/Bangkok')))->format('Y-m-d');
    $stmt = $db->prepare("INSERT INTO visitor_stats (visit_date, visit_count) VALUES (?, 1) ON DUPLICATE KEY UPDATE visit_count = visit_count + 1");
    $stmt->execute([$today]);
}

/**
 * Get visitor stats
 */
function getVisitorStats() {
    $db = getDB();
    $today = (new DateTimeImmutable('today', new DateTimeZone('Asia/Bangkok')))->format('Y-m-d');
    
    // Today
    $stmt = $db->prepare("SELECT COALESCE(visit_count, 0) as cnt FROM visitor_stats WHERE visit_date = ?");
    $stmt->execute([$today]);
    $todayCount = $stmt->fetch()['cnt'] ?? 0;
    
    // Total
    $stmt = $db->query("SELECT COALESCE(SUM(visit_count), 0) as cnt FROM visitor_stats");
    $totalCount = $stmt->fetch()['cnt'];
    
    return ['today' => $todayCount, 'total' => $totalCount];
}

/**
 * Normalize Lucide icon name.
 */
function normalizeLucideIconName($icon, $default = 'activity') {
    $icon = strtolower(trim((string)$icon));
    $icon = preg_replace('/[^a-z0-9-]/', '', $icon);
    return $icon !== '' ? $icon : $default;
}

/**
 * Normalize HEX color values.
 */
function normalizeHexColor($color, $default = '#0d47a1') {
    $color = trim((string)$color);
    if (preg_match('/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $color)) {
        return strtolower($color);
    }
    return $default;
}

/**
 * Get count of active records for frontend metrics.
 */
function getActiveCount($table) {
    $allowed = ['news', 'newsletters', 'articles', 'downloads', 'operation_reports'];
    if (!in_array($table, $allowed, true)) {
        return 0;
    }

    $db = getDB();
    $stmt = $db->query("SELECT COUNT(*) as cnt FROM `$table` WHERE is_active = 1");
    return (int)($stmt->fetch()['cnt'] ?? 0);
}

/**
 * Quick stat source options for admin.
 */
function getQuickStatSourceOptions() {
    return [
        'news' => 'ข่าวประกาศ (ที่เผยแพร่)',
        'newsletters' => 'จดหมายข่าว (ที่เผยแพร่)',
        'articles' => 'บทความ (ที่เผยแพร่)',
        'downloads' => 'เอกสารดาวน์โหลด (ที่เผยแพร่)',
        'operation_reports' => 'รายงานผลการดำเนินงาน (ที่เผยแพร่)',
        'visitors_total' => 'ผู้เข้าชมทั้งหมด',
        'visitors_today' => 'ผู้เข้าชมวันนี้',
    ];
}

/**
 * Resolve automatic quick stat values.
 */
function resolveQuickStatAutoValue($source) {
    $source = trim((string)$source);

    switch ($source) {
        case 'news':
        case 'newsletters':
        case 'articles':
        case 'downloads':
        case 'operation_reports':
            return getActiveCount($source);
        case 'visitors_today':
            $stats = getVisitorStats();
            return (int)($stats['today'] ?? 0);
        case 'visitors_total':
            $stats = getVisitorStats();
            return (int)($stats['total'] ?? 0);
        default:
            return 0;
    }
}

/**
 * Build Quick Stats configuration used by frontend and admin.
 */
function getQuickStatsConfig($settings = null, $includeDisabled = false) {
    if (!is_array($settings)) {
        $settings = getSettings();
    }

    $sourceOptions = getQuickStatSourceOptions();
    $defaultCards = [
        1 => [
            'enabled' => '1',
            'label' => 'ข่าวประกาศ',
            'icon' => 'newspaper',
            'color' => '#2563eb',
            'mode' => 'auto',
            'source' => 'news',
            'manual_value' => '',
        ],
        2 => [
            'enabled' => '1',
            'label' => 'จดหมายข่าว',
            'icon' => 'mail-open',
            'color' => '#0891b2',
            'mode' => 'auto',
            'source' => 'newsletters',
            'manual_value' => '',
        ],
        3 => [
            'enabled' => '1',
            'label' => 'บทความ',
            'icon' => 'book-open',
            'color' => '#d97706',
            'mode' => 'auto',
            'source' => 'articles',
            'manual_value' => '',
        ],
    ];

    $cards = [];
    foreach ($defaultCards as $id => $defaults) {
        $prefix = "quick_stats_card_{$id}_";
        $enabled = ((string)($settings[$prefix . 'enabled'] ?? $defaults['enabled'])) === '1';
        $label = trim((string)($settings[$prefix . 'label'] ?? $defaults['label']));
        $icon = normalizeLucideIconName($settings[$prefix . 'icon'] ?? $defaults['icon'], $defaults['icon']);
        $color = normalizeHexColor($settings[$prefix . 'color'] ?? $defaults['color'], $defaults['color']);

        $mode = trim((string)($settings[$prefix . 'mode'] ?? $defaults['mode']));
        if (!in_array($mode, ['auto', 'manual'], true)) {
            $mode = $defaults['mode'];
        }

        $source = trim((string)($settings[$prefix . 'source'] ?? $defaults['source']));
        if (!array_key_exists($source, $sourceOptions)) {
            $source = $defaults['source'];
        }

        $manualValue = trim((string)($settings[$prefix . 'manual_value'] ?? $defaults['manual_value']));
        $displayValue = '';
        $numericValue = null;

        if ($mode === 'manual') {
            $manualNumeric = str_replace(',', '', $manualValue);
            if ($manualValue !== '' && is_numeric($manualNumeric)) {
                $numericValue = (int)round((float)$manualNumeric);
                $displayValue = number_format($numericValue);
            } else {
                $displayValue = $manualValue !== '' ? $manualValue : '0';
            }
        } else {
            $numericValue = resolveQuickStatAutoValue($source);
            $displayValue = number_format($numericValue);
        }

        $cards[] = [
            'id' => $id,
            'enabled' => $enabled,
            'label' => $label !== '' ? $label : $defaults['label'],
            'icon' => $icon,
            'color' => $color,
            'mode' => $mode,
            'source' => $source,
            'manual_value' => $manualValue,
            'display_value' => $displayValue,
            'numeric_value' => $numericValue,
            'animate' => $numericValue !== null,
        ];
    }

    if (!$includeDisabled) {
        $cards = array_values(array_filter($cards, static function ($card) {
            return !empty($card['enabled']);
        }));
    }

    $enabled = ((string)($settings['quick_stats_enabled'] ?? '1')) === '1';

    return [
        'enabled' => $enabled,
        'cards' => $cards,
        'source_options' => $sourceOptions,
    ];
}

/**
 * Homepage main content presets that can be arranged in admin.
 */
function getHomepagePresetOptions() {
    return [
        'news_ticker' => 'ข่าวแถบเลื่อน',
        'latest_news' => 'ข่าวประชาสัมพันธ์',
        'downloads' => 'เอกสาร / ดาวน์โหลด',
        'document_tabs' => 'แท็บเอกสาร',
        'calendar' => 'แผนปฏิบัติงาน / Calendar',
    ];
}

function getHomepageSectionTypeOptions() {
    return [
        'preset' => 'ส่วนมาตรฐานของระบบ',
        'content' => 'เนื้อหาอิสระ',
        'cards' => 'ชุดการ์ดข้อมูล',
        'embed' => 'Embed / iframe',
    ];
}

function getHomepageSectionLayoutOptions() {
    return [
        'default' => 'ค่าเริ่มต้น',
        'one' => '1 คอลัมน์',
        'two' => '2 คอลัมน์',
        'three' => '3 คอลัมน์',
    ];
}

function getHomepageSectionBackgroundOptions() {
    return [
        'plain' => 'พื้นหลังโปร่ง',
        'card' => 'กล่องสีขาว',
        'tint' => 'พื้นอ่อนตามสีหลัก',
    ];
}

function getHomepageSectionPaddingOptions() {
    return [
        'compact' => 'กระชับ',
        'normal' => 'ปกติ',
        'spacious' => 'โปร่ง',
    ];
}

function normalizeHomepageSectionType($type) {
    $type = trim((string)$type);
    return array_key_exists($type, getHomepageSectionTypeOptions()) ? $type : 'content';
}

function normalizeHomepagePresetKey($key) {
    $key = trim((string)$key);
    return array_key_exists($key, getHomepagePresetOptions()) ? $key : '';
}

function normalizeHomepageLayout($layout) {
    $layout = trim((string)$layout);
    return array_key_exists($layout, getHomepageSectionLayoutOptions()) ? $layout : 'default';
}

function normalizeHomepageBackgroundStyle($style) {
    $style = trim((string)$style);
    return array_key_exists($style, getHomepageSectionBackgroundOptions()) ? $style : 'plain';
}

function normalizeHomepagePaddingSize($size) {
    $size = trim((string)$size);
    return array_key_exists($size, getHomepageSectionPaddingOptions()) ? $size : 'normal';
}

function normalizeHomepageItemWidth($width, $default = 0) {
    $width = (int)round((float)$width);
    if ($width <= 0) {
        return (int)$default;
    }
    return max(20, min(100, $width));
}

function normalizeHomepageItemPosition($position, $default = 0) {
    $position = (float)$position;
    if ($position <= 0) {
        return (float)$default;
    }
    return max(0, min(100, $position));
}

function normalizeHomepageItemOffset($offset, $default = 0) {
    $offset = (int)round((float)$offset);
    if ($offset <= 0) {
        return (int)$default;
    }
    return max(0, min(4000, $offset));
}

function normalizeHomepageItemHeight($height, $default = 0) {
    $height = (int)round((float)$height);
    if ($height <= 0) {
        return (int)$default;
    }
    return max(120, min(1400, $height));
}

function normalizeFontSizeValue($size, $default = 16, $min = 10, $max = 40) {
    $size = (int)round((float)$size);
    if ($size <= 0) {
        $size = (int)$default;
    }
    return max((int)$min, min((int)$max, $size));
}

function renderAdminFontSizeControl($name, $value, $default = 16, $min = 10, $max = 40, $target = '', $scope = '') {
    $size = normalizeFontSizeValue($value, $default, $min, $max);
    $targetAttr = $target !== '' ? ' data-font-size-target="' . e($target) . '"' : '';
    $scopeAttr = $scope !== '' ? ' data-font-size-scope="' . e($scope) . '"' : '';

    return '<div class="font-size-control" data-font-size-control data-min="' . (int)$min . '" data-max="' . (int)$max . '" data-default="' . (int)$default . '"' . $targetAttr . $scopeAttr . '>'
        . '<input type="hidden" name="' . e($name) . '" class="font-size-value" value="' . (int)$size . '">'
        . '<span class="font-size-label">ขนาดตัวอักษร</span>'
        . '<div class="font-size-stepper" role="group" aria-label="ปรับขนาดตัวอักษร">'
        . '<button type="button" class="font-size-button" data-font-size-step="-1" aria-label="ลดขนาดตัวอักษร"><i data-lucide="minus" style="width:14px;height:14px"></i></button>'
        . '<span class="font-size-display" data-font-size-display>' . (int)$size . 'px</span>'
        . '<button type="button" class="font-size-button" data-font-size-step="1" aria-label="เพิ่มขนาดตัวอักษร"><i data-lucide="plus" style="width:14px;height:14px"></i></button>'
        . '</div>'
        . '</div>';
}

function homepageItemHasFreeLayout($item) {
    return normalizeHomepageItemPosition($item['x'] ?? 0) > 0
        || normalizeHomepageItemOffset($item['y'] ?? 0) > 0
        || normalizeHomepageItemHeight($item['height'] ?? 0) > 0;
}

function getHomepageFreeLayoutHeight(array $items, $defaultHeight = 240) {
    $max = 0;
    foreach ($items as $item) {
        $y = normalizeHomepageItemOffset($item['y'] ?? 0);
        $height = normalizeHomepageItemHeight($item['height'] ?? 0, $defaultHeight);
        $max = max($max, $y + $height);
    }
    return max($defaultHeight, $max + 24);
}

function getHomepageLayoutDefaultWidth($layout) {
    $layout = normalizeHomepageLayout($layout);
    if ($layout === 'one') {
        return 100;
    }
    if ($layout === 'two') {
        return 50;
    }
    return 33;
}

function applyHomepageFreeLayoutFallback(array $items, $layout = 'default', $defaultHeight = 240) {
    $defaultWidth = getHomepageLayoutDefaultWidth($layout);
    $startY = 0;

    foreach ($items as $item) {
        if (!homepageItemHasFreeLayout($item)) {
            continue;
        }
        $startY = max(
            $startY,
            normalizeHomepageItemOffset($item['y'] ?? 0) + normalizeHomepageItemHeight($item['height'] ?? 0, $defaultHeight) + 28
        );
    }

    $x = 0;
    $y = $startY;
    $rowHeight = 0;

    foreach ($items as $index => $item) {
        if (homepageItemHasFreeLayout($item)) {
            continue;
        }

        $width = normalizeHomepageItemWidth($item['width'] ?? 0, $defaultWidth);
        $height = normalizeHomepageItemHeight($item['height'] ?? 0, $defaultHeight);
        if ($x > 0 && $x + $width > 100) {
            $x = 0;
            $y += $rowHeight + 28;
            $rowHeight = 0;
        }

        $items[$index]['width'] = $width;
        $items[$index]['x'] = $x;
        $items[$index]['y'] = $y;
        $items[$index]['height'] = $height;

        $x += $width + 2;
        $rowHeight = max($rowHeight, $height);
    }

    return $items;
}

function getHomepageSections($includeDisabled = false, $pageId = null) {
    $db = getDB();
    $sql = "SELECT * FROM homepage_sections";
    $conditions = [];
    $params = [];

    if ($pageId === null || (int)$pageId <= 0) {
        $conditions[] = "page_id IS NULL";
    } else {
        $conditions[] = "page_id = ?";
        $params[] = (int)$pageId;
    }

    if (!$includeDisabled) {
        $conditions[] = "is_active = 1";
    }

    if (!empty($conditions)) {
        $sql .= " WHERE " . implode(" AND ", $conditions);
    }

    $sql .= " ORDER BY sort_order ASC, id ASC";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function getHomepageSectionById($id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM homepage_sections WHERE id = ?");
    $stmt->execute([(int)$id]);
    return $stmt->fetch();
}

function normalizeCustomPageSlug($slug) {
    $slug = strtolower(trim((string)$slug));
    $slug = preg_replace('/[^a-z0-9-]+/', '-', $slug);
    $slug = trim((string)$slug, '-');
    return mb_substr($slug, 0, 160);
}

function getCustomPages($onlyActive = false) {
    $db = getDB();
    $sql = "SELECT * FROM custom_pages";
    if ($onlyActive) {
        $sql .= " WHERE is_active = 1";
    }
    $sql .= " ORDER BY sort_order ASC, id ASC";
    return $db->query($sql)->fetchAll();
}

function getCustomPageById($id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM custom_pages WHERE id = ? LIMIT 1");
    $stmt->execute([(int)$id]);
    return $stmt->fetch();
}

function getCustomPageBySlug($slug, $onlyActive = true) {
    $db = getDB();
    $slug = normalizeCustomPageSlug($slug);
    if ($slug === '') {
        return null;
    }
    $sql = "SELECT * FROM custom_pages WHERE slug = ?";
    $params = [$slug];
    if ($onlyActive) {
        $sql .= " AND is_active = 1";
    }
    $sql .= " LIMIT 1";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetch();
}

function getManagedPageTargets() {
    $targets = [[
        'id' => 0,
        'label' => 'หน้าแรก',
        'url' => BASE_URL . '/',
        'sections_url' => BASE_URL . '/admin/homepage_sections.php',
        'is_home' => true,
    ]];

    foreach (getCustomPages(false) as $page) {
        $targets[] = [
            'id' => (int)$page['id'],
            'label' => (string)$page['title'],
            'url' => BASE_URL . '/page.php?slug=' . rawurlencode((string)$page['slug']),
            'sections_url' => BASE_URL . '/admin/homepage_sections.php?page_id=' . (int)$page['id'],
            'is_home' => false,
            'is_active' => (int)($page['is_active'] ?? 0),
        ];
    }

    return $targets;
}

function getManagedPageLibrary() {
    $pages = [];

    $pages[] = [
        'kind' => 'home',
        'group' => 'หน้าแรก',
        'title' => 'หน้าแรก',
        'subtitle' => 'หน้าแรกของเว็บไซต์และ Main Content หลัก',
        'status' => 'เผยแพร่',
        'icon' => 'home',
        'accent' => '#0d47a1',
        'public_url' => BASE_URL . '/',
        'edit_url' => BASE_URL . '/admin/homepage_sections.php',
        'content_url' => BASE_URL . '/admin/homepage_sections.php',
        'can_delete' => false,
        'can_toggle' => false,
    ];

    foreach (getCustomPages(false) as $page) {
        $pages[] = [
            'kind' => 'custom',
            'group' => 'หน้ากำหนดเอง',
            'id' => (int)$page['id'],
            'title' => (string)$page['title'],
            'subtitle' => (string)($page['intro_text'] ?? ''),
            'status' => !empty($page['is_active']) ? 'เผยแพร่' : 'ซ่อน',
            'icon' => 'file-text',
            'accent' => '#2563eb',
            'public_url' => BASE_URL . '/page.php?slug=' . rawurlencode((string)$page['slug']),
            'edit_url' => BASE_URL . '/admin/pages.php?action=edit&id=' . (int)$page['id'],
            'content_url' => BASE_URL . '/admin/homepage_sections.php?page_id=' . (int)$page['id'],
            'delete_url' => BASE_URL . '/admin/pages.php?action=delete&id=' . (int)$page['id'],
            'can_delete' => true,
            'can_toggle' => true,
            'meta' => (string)$page['slug'],
        ];
    }

    foreach (getBasicInfoPages(false) as $page) {
        $pages[] = [
            'kind' => 'basic',
            'group' => 'ข้อมูลพื้นฐาน',
            'id' => (int)$page['id'],
            'title' => (string)$page['menu_title'],
            'subtitle' => (string)($page['intro_text'] ?? ''),
            'status' => !empty($page['is_active']) ? 'เผยแพร่' : 'ซ่อน',
            'icon' => (string)$page['icon'],
            'accent' => (string)$page['accent_color'],
            'public_url' => (string)$page['url'],
            'edit_url' => BASE_URL . '/admin/basic_pages.php?action=edit&slug=' . rawurlencode((string)$page['slug']),
            'content_url' => BASE_URL . '/admin/basic_pages.php?action=edit&slug=' . rawurlencode((string)$page['slug']),
            'can_delete' => false,
            'can_toggle' => true,
            'meta' => 'ข้อมูลพื้นฐาน',
        ];
    }

    $settings = getSettings();
    foreach (getReportPageDefinitions() as $type => $definition) {
        $content = getReportPageDisplayConfig($type, $settings);
        $pages[] = [
            'kind' => 'report_page',
            'group' => 'หน้ารายงานผลดำเนินงาน',
            'title' => (string)$definition['label'],
            'subtitle' => (string)$content['intro_text'],
            'status' => 'เผยแพร่',
            'icon' => (string)$definition['icon'],
            'accent' => (string)$content['accent_color'],
            'public_url' => (string)$definition['url'],
            'edit_url' => BASE_URL . '/admin/page_content.php?type=' . rawurlencode($type),
            'content_url' => BASE_URL . '/admin/page_content.php?type=' . rawurlencode($type),
            'can_delete' => false,
            'can_toggle' => false,
            'meta' => number_format(getOperationReportCount($type, false)) . ' รายงาน',
        ];
    }

    $pages[] = [
        'kind' => 'report_items',
        'group' => 'หน้ารายงานผลดำเนินงาน',
        'title' => 'รายการรายงานผลดำเนินงาน',
        'subtitle' => 'เพิ่ม ลบ แก้ไข และจัดลำดับรายการรายงานทั้งหมด',
        'status' => number_format(getCount('operation_reports')) . ' รายการ',
        'icon' => 'clipboard-list',
        'accent' => '#0d47a1',
        'public_url' => BASE_URL . '/lifelong_learning.php',
        'edit_url' => BASE_URL . '/admin/reports.php',
        'content_url' => BASE_URL . '/admin/reports.php',
        'can_delete' => false,
        'can_toggle' => false,
        'meta' => 'ข้อมูลรายงาน',
    ];

    return $pages;
}

function decodeHomepageCards($cardsJson) {
    $cards = json_decode((string)$cardsJson, true);
    if (!is_array($cards)) {
        return [];
    }

    return array_values(array_filter(array_map(static function ($card) {
        if (!is_array($card)) {
            return null;
        }

        $title = trim(str_replace(["\r\n", "\r"], "\n", (string)($card['title'] ?? '')));
        $text = trim((string)($card['text'] ?? ''));
        $link = normalizeUrlValue($card['link'] ?? '');
        $button = trim((string)($card['button'] ?? ''));

        if ($title === '' && $text === '') {
            return null;
        }

        return [
            'title' => mb_substr($title, 0, 180),
            'text' => $text,
            'icon' => normalizeLucideIconName($card['icon'] ?? 'info', 'info'),
            'link' => $link === '#' ? '' : $link,
            'button' => mb_substr($button, 0, 80),
            'color' => normalizeHexColor($card['color'] ?? '#0d47a1', '#0d47a1'),
            'title_font_size' => normalizeFontSizeValue($card['title_font_size'] ?? 17, 17, 12, 34),
            'text_font_size' => normalizeFontSizeValue($card['text_font_size'] ?? 15, 15, 12, 28),
            'width' => normalizeHomepageItemWidth($card['width'] ?? 0),
            'x' => normalizeHomepageItemPosition($card['x'] ?? 0),
            'y' => normalizeHomepageItemOffset($card['y'] ?? 0),
            'height' => normalizeHomepageItemHeight($card['height'] ?? 0),
        ];
    }, $cards)));
}

function buildHomepageCardsJsonFromPost($input) {
    $titles = is_array($input['card_title'] ?? null) ? $input['card_title'] : [];
    $texts = is_array($input['card_text'] ?? null) ? $input['card_text'] : [];
    $icons = is_array($input['card_icon'] ?? null) ? $input['card_icon'] : [];
    $links = is_array($input['card_link'] ?? null) ? $input['card_link'] : [];
    $buttons = is_array($input['card_button'] ?? null) ? $input['card_button'] : [];
    $colors = is_array($input['card_color'] ?? null) ? $input['card_color'] : [];
    $titleFontSizes = is_array($input['card_title_font_size'] ?? null) ? $input['card_title_font_size'] : [];
    $textFontSizes = is_array($input['card_text_font_size'] ?? null) ? $input['card_text_font_size'] : [];
    $widths = is_array($input['card_width'] ?? null) ? $input['card_width'] : [];
    $xs = is_array($input['card_x'] ?? null) ? $input['card_x'] : [];
    $ys = is_array($input['card_y'] ?? null) ? $input['card_y'] : [];
    $heights = is_array($input['card_height'] ?? null) ? $input['card_height'] : [];

    $cards = [];
    $count = max(count($titles), count($texts), count($icons), count($links), count($buttons), count($colors), count($titleFontSizes), count($textFontSizes), count($widths), count($xs), count($ys), count($heights));
    for ($i = 0; $i < $count; $i++) {
        $title = trim(str_replace(["\r\n", "\r"], "\n", (string)($titles[$i] ?? '')));
        $text = trim((string)($texts[$i] ?? ''));
        if ($title === '' && $text === '') {
            continue;
        }

        $link = normalizeUrlValue($links[$i] ?? '');
        $cards[] = [
            'title' => mb_substr($title, 0, 180),
            'text' => $text,
            'icon' => normalizeLucideIconName($icons[$i] ?? 'info', 'info'),
            'link' => $link === '#' ? '' : $link,
            'button' => mb_substr(trim((string)($buttons[$i] ?? '')), 0, 80),
            'color' => normalizeHexColor($colors[$i] ?? '#0d47a1', '#0d47a1'),
            'title_font_size' => normalizeFontSizeValue($titleFontSizes[$i] ?? 17, 17, 12, 34),
            'text_font_size' => normalizeFontSizeValue($textFontSizes[$i] ?? 15, 15, 12, 28),
            'width' => normalizeHomepageItemWidth($widths[$i] ?? 0),
            'x' => normalizeHomepageItemPosition($xs[$i] ?? 0),
            'y' => normalizeHomepageItemOffset($ys[$i] ?? 0),
            'height' => normalizeHomepageItemHeight($heights[$i] ?? 0),
        ];
    }

    return json_encode($cards, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

function decodeHomepageEmbeds($embedsJson, $legacyUrl = '', $legacyCode = '') {
    $embeds = json_decode((string)$embedsJson, true);
    if (!is_array($embeds)) {
        $embeds = [];
    }

    $items = array_values(array_filter(array_map(static function ($embed) {
        if (!is_array($embed)) {
            return null;
        }

        $title = mb_substr(trim(str_replace(["\r\n", "\r"], "\n", (string)($embed['title'] ?? ''))), 0, 180);
        $url = sanitizeHomepageEmbedUrl($embed['url'] ?? '');
        $code = sanitizeRichContent($embed['code'] ?? '');

        if ($url === '' && trim(strip_tags($code, '<iframe>')) === '') {
            return null;
        }

        return [
            'title' => $title,
            'url' => $url,
            'code' => $code,
            'title_font_size' => normalizeFontSizeValue($embed['title_font_size'] ?? 16, 16, 12, 34),
            'width' => normalizeHomepageItemWidth($embed['width'] ?? 0),
            'x' => normalizeHomepageItemPosition($embed['x'] ?? 0),
            'y' => normalizeHomepageItemOffset($embed['y'] ?? 0),
            'height' => normalizeHomepageItemHeight($embed['height'] ?? 0),
        ];
    }, $embeds)));

    if (!empty($items)) {
        return $items;
    }

    $url = sanitizeHomepageEmbedUrl($legacyUrl);
    $code = sanitizeRichContent($legacyCode);
    if ($url !== '' || trim(strip_tags($code, '<iframe>')) !== '') {
        return [[
            'title' => '',
            'url' => $url,
            'code' => $code,
            'title_font_size' => 16,
            'width' => 0,
            'x' => 0,
            'y' => 0,
            'height' => 0,
        ]];
    }

    return [];
}

function buildHomepageEmbedsJsonFromPost($input) {
    $titles = is_array($input['embed_title'] ?? null) ? $input['embed_title'] : [];
    $urls = is_array($input['embed_url'] ?? null) ? $input['embed_url'] : [];
    $codes = is_array($input['embed_code'] ?? null) ? $input['embed_code'] : [];
    $titleFontSizes = is_array($input['embed_title_font_size'] ?? null) ? $input['embed_title_font_size'] : [];
    $widths = is_array($input['embed_width'] ?? null) ? $input['embed_width'] : [];
    $xs = is_array($input['embed_x'] ?? null) ? $input['embed_x'] : [];
    $ys = is_array($input['embed_y'] ?? null) ? $input['embed_y'] : [];
    $heights = is_array($input['embed_height'] ?? null) ? $input['embed_height'] : [];

    $embeds = [];
    $count = max(count($titles), count($urls), count($codes), count($titleFontSizes), count($widths), count($xs), count($ys), count($heights));
    for ($i = 0; $i < $count; $i++) {
        $url = sanitizeHomepageEmbedUrl($urls[$i] ?? '');
        $code = sanitizeRichContent($codes[$i] ?? '');
        if ($url === '' && trim(strip_tags($code, '<iframe>')) === '') {
            continue;
        }

        $embeds[] = [
            'title' => mb_substr(trim(str_replace(["\r\n", "\r"], "\n", (string)($titles[$i] ?? ''))), 0, 180),
            'url' => $url,
            'code' => $code,
            'title_font_size' => normalizeFontSizeValue($titleFontSizes[$i] ?? 16, 16, 12, 34),
            'width' => normalizeHomepageItemWidth($widths[$i] ?? 0),
            'x' => normalizeHomepageItemPosition($xs[$i] ?? 0),
            'y' => normalizeHomepageItemOffset($ys[$i] ?? 0),
            'height' => normalizeHomepageItemHeight($heights[$i] ?? 0),
        ];
    }

    return json_encode($embeds, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

function sanitizeHomepageEmbedUrl($url) {
    $url = trim((string)$url);
    if ($url === '' || !preg_match('#^https?://#i', $url) || !filter_var($url, FILTER_VALIDATE_URL)) {
        return '';
    }

    $host = strtolower((string)parse_url($url, PHP_URL_HOST));
    $allowedHosts = [
        'www.youtube.com', 'youtube.com', 'www.youtube-nocookie.com', 'youtube-nocookie.com',
        'player.vimeo.com', 'www.google.com', 'maps.google.com', 'calendar.google.com',
        'docs.google.com', 'drive.google.com', 'www.facebook.com', 'web.facebook.com',
        'www.canva.com',
    ];

    return in_array($host, $allowedHosts, true) ? $url : '';
}

/**
 * Accept a Google Calendar embed URL or a pasted iframe and keep only a safe src.
 */
function normalizeGoogleCalendarEmbedUrl($input, $fallback = '') {
    $raw = html_entity_decode(trim((string)$input), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    if ($raw === '') {
        return (string)$fallback;
    }

    if (preg_match('/src=["\']([^"\']+)["\']/i', $raw, $matches)) {
        $raw = trim((string)($matches[1] ?? ''));
    }

    $raw = preg_split('/[\s"\']+/', $raw, 2)[0] ?? '';
    $raw = trim((string)$raw);
    if ($raw === '' || !preg_match('#^https?://#i', $raw) || !filter_var($raw, FILTER_VALIDATE_URL)) {
        return (string)$fallback;
    }

    $host = strtolower((string)parse_url($raw, PHP_URL_HOST));
    $path = strtolower((string)parse_url($raw, PHP_URL_PATH));
    if (in_array($host, ['calendar.google.com', 'www.google.com'], true) && strpos($path, '/calendar/embed') !== false) {
        return $raw;
    }

    return (string)$fallback;
}

/**
 * Get categories by type
 */
function getCategoriesByType($type = 'news') {
    $db = getDB();
    $sharedContentTypes = ['news', 'newsletter', 'article'];
    $categoryType = in_array($type, $sharedContentTypes, true) ? 'news' : $type;
    $stmt = $db->prepare("SELECT * FROM categories WHERE type = ? ORDER BY name ASC");
    $stmt->execute([$categoryType]);
    return $stmt->fetchAll();
}

/**
 * Upload file
 */
function uploadFile($file, $directory = 'news', $options = []) {
    $options = array_merge(getUploadDefaults($directory), $options);
    $directory = normalizeUploadDirectory($directory);

    if ($directory === '') {
        return ['success' => false, 'message' => 'โฟลเดอร์อัปโหลดไม่ถูกต้อง'];
    }

    if (!is_array($file) || !isset($file['error'], $file['name'], $file['tmp_name'])) {
        return ['success' => false, 'message' => 'ไม่พบไฟล์ที่ต้องการอัปโหลด'];
    }

    if ((int)$file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => getUploadErrorMessage((int)$file['error'])];
    }

    if (!is_uploaded_file($file['tmp_name'])) {
        return ['success' => false, 'message' => 'ไม่พบไฟล์ชั่วคราวสำหรับอัปโหลด'];
    }

    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = normalizeUploadExtensions($options['allowed_extensions'] ?? []);
    
    if (!in_array($extension, $allowed, true)) {
        return ['success' => false, 'message' => 'ไฟล์ประเภทนี้ไม่ได้รับอนุญาต'];
    }

    if (isImageUploadExtension($extension) && !isValidUploadedImage($file['tmp_name'])) {
        return ['success' => false, 'message' => 'ไฟล์รูปภาพไม่ถูกต้องหรือเสียหาย'];
    }

    $maxSize = (int)($options['max_size'] ?? 0);
    $fileSize = (int)($file['size'] ?? 0);
    if ($maxSize > 0 && $fileSize > $maxSize) {
        return ['success' => false, 'message' => 'ไฟล์มีขนาดใหญ่เกินไป อัปได้ไม่เกิน ' . formatBytes($maxSize)];
    }

    $uploadDir = rtrim(UPLOAD_DIR, '/\\') . '/' . $directory . '/';
    if (!ensureUploadDirectory($uploadDir)) {
        return ['success' => false, 'message' => 'ไม่สามารถสร้างโฟลเดอร์อัปโหลดได้ กรุณาตรวจสอบสิทธิ์ของเซิร์ฟเวอร์'];
    }

    $filename = generateUploadFilename($extension);
    $filepath = $uploadDir . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        $maxWidth = (int)($options['max_width'] ?? 0);
        $maxHeight = (int)($options['max_height'] ?? 0);
        $quality = (int)($options['quality'] ?? 82);
        $orientation = 1;
        if (!empty($options['orient_jpeg']) && in_array($extension, ['jpg', 'jpeg'], true)) {
            $orientation = function_exists('exif_read_data')
                ? (int)(@exif_read_data($filepath, 'IFD0')['Orientation'] ?? 1)
                : 0;
        }

        $canResize = $maxWidth > 0 && $maxHeight > 0 && in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true);
        if ($canResize && $orientation >= 1) {
            resizeImageToFit($filepath, $filepath, $maxWidth, $maxHeight, $quality, $orientation);
        }

        // A JPEG with camera orientation must keep its metadata if resizing could not rotate it.
        if ($orientation === 1 && in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            compressImage($filepath, $filepath, $quality);
        }

        clearstatcache(true, $filepath);
        return [
            'success' => true,
            'filename' => $filename,
            'path' => 'uploads/' . $directory . '/' . $filename,
            'size' => (int)(filesize($filepath) ?: 0),
            'original_size' => $fileSize,
        ];
    }
    
    return ['success' => false, 'message' => 'ไม่สามารถอัพโหลดไฟล์ได้'];
}

function normalizeUploadDirectory($directory) {
    $directory = trim(str_replace('\\', '/', (string)$directory), '/');
    $directory = preg_replace('#/+#', '/', $directory);

    if ($directory === '' || strpos($directory, '..') !== false) {
        return '';
    }

    return preg_match('#^[A-Za-z0-9/_-]+$#', $directory) ? $directory : '';
}

function normalizeUploadExtensions($extensions) {
    $fallback = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'];
    if (!is_array($extensions) || empty($extensions)) {
        $extensions = $fallback;
    }

    $normalized = [];
    foreach ($extensions as $extension) {
        $extension = strtolower(ltrim(trim((string)$extension), '.'));
        if ($extension !== '' && preg_match('/^[a-z0-9]+$/', $extension)) {
            $normalized[] = $extension;
        }
    }

    return array_values(array_unique($normalized ?: $fallback));
}

function isImageUploadExtension($extension) {
    return in_array(strtolower((string)$extension), ['jpg', 'jpeg', 'png', 'gif', 'webp'], true);
}

function isValidUploadedImage($path) {
    $info = @getimagesize($path);
    if ($info === false || empty($info['mime'])) {
        return false;
    }

    return in_array($info['mime'], ['image/jpeg', 'image/png', 'image/gif', 'image/webp'], true);
}

/**
 * Provide upload defaults by destination.
 */
function getUploadDefaults($directory) {
    $imageExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $documentExtensions = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'];
    $defaults = [
        'max_size' => 5 * 1024 * 1024,
        'max_width' => 1600,
        'max_height' => 1600,
        'quality' => 82,
        'allowed_extensions' => array_merge($imageExtensions, $documentExtensions),
    ];

    $map = [
        'news' => [
            'max_size' => 6 * 1024 * 1024,
            'max_width' => 1600,
            'max_height' => 1600,
            'quality' => 82,
            'allowed_extensions' => $imageExtensions,
        ],
        'newsletters' => [
            'max_size' => 6 * 1024 * 1024,
            'max_width' => 1600,
            'max_height' => 1600,
            'quality' => 82,
            'allowed_extensions' => $imageExtensions,
        ],
        'articles' => [
            'max_size' => 6 * 1024 * 1024,
            'max_width' => 1600,
            'max_height' => 1600,
            'quality' => 82,
            'allowed_extensions' => $imageExtensions,
        ],
        'basic-pages' => [
            'max_size' => 6 * 1024 * 1024,
            'max_width' => 1800,
            'max_height' => 1800,
            'quality' => 84,
            'allowed_extensions' => $imageExtensions,
        ],
        'editor' => [
            'max_size' => 6 * 1024 * 1024,
            'max_width' => 1800,
            'max_height' => 1800,
            'quality' => 84,
            'allowed_extensions' => $imageExtensions,
        ],
        'cms' => [
            'max_size' => 10 * 1024 * 1024,
            'max_width' => 2200,
            'max_height' => 2200,
            'quality' => 84,
            'allowed_extensions' => $imageExtensions,
        ],
        'banners' => [
            'max_size' => 8 * 1024 * 1024,
            'max_width' => 1920,
            'max_height' => 900,
            'quality' => 84,
            'allowed_extensions' => $imageExtensions,
        ],
        'reports' => [
            'max_size' => 6 * 1024 * 1024,
            'max_width' => 1800,
            'max_height' => 1800,
            'quality' => 84,
            'allowed_extensions' => $imageExtensions,
        ],
        'executives' => [
            'max_size' => 6 * 1024 * 1024,
            'max_width' => 1200,
            'max_height' => 1200,
            'quality' => 84,
            'allowed_extensions' => $imageExtensions,
            'orient_jpeg' => true,
        ],
        'settings' => [
            'max_size' => 3 * 1024 * 1024,
            'max_width' => 320,
            'max_height' => 320,
            'quality' => 85,
            'allowed_extensions' => $imageExtensions,
        ],
        'site-assets' => [
            'max_size' => 6 * 1024 * 1024,
            'max_width' => 1800,
            'max_height' => 1800,
            'quality' => 84,
            'allowed_extensions' => $imageExtensions,
        ],
        'documents' => [
            'max_size' => 20 * 1024 * 1024,
            'max_width' => 0,
            'max_height' => 0,
            'quality' => 82,
            'allowed_extensions' => $documentExtensions,
        ],
    ];

    return array_merge($defaults, $map[$directory] ?? []);
}

/**
 * Ensure the upload directory exists and can be written to.
 */
function ensureUploadDirectory($uploadDir) {
    if (!is_dir($uploadDir) && !@mkdir($uploadDir, 0755, true)) {
        return false;
    }

    if (!is_writable($uploadDir)) {
        @chmod($uploadDir, 0755);
    }

    return is_dir($uploadDir) && is_writable($uploadDir);
}

/**
 * Generate a unique filename for uploaded assets.
 */
function generateUploadFilename($extension) {
    try {
        $random = bin2hex(random_bytes(6));
    } catch (Throwable $e) {
        $random = uniqid();
    }

    return time() . '_' . $random . '.' . $extension;
}

/**
 * Convert upload errors into clear Thai messages.
 */
function getUploadErrorMessage($errorCode) {
    switch ($errorCode) {
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            $serverLimit = minPositiveBytes([
                parsePhpSizeToBytes(ini_get('upload_max_filesize')),
                parsePhpSizeToBytes(ini_get('post_max_size')),
            ]);
            $limitMessage = $serverLimit > 0 ? ' สูงสุดประมาณ ' . formatBytes($serverLimit) : '';
            return 'ไฟล์มีขนาดใหญ่เกินค่าที่เซิร์ฟเวอร์อนุญาต' . $limitMessage;
        case UPLOAD_ERR_PARTIAL:
            return 'อัปโหลดไฟล์ไม่สมบูรณ์ กรุณาลองใหม่อีกครั้ง';
        case UPLOAD_ERR_NO_FILE:
            return 'กรุณาเลือกไฟล์ก่อนอัปโหลด';
        case UPLOAD_ERR_NO_TMP_DIR:
            return 'เซิร์ฟเวอร์ไม่พบโฟลเดอร์ชั่วคราวสำหรับอัปโหลด';
        case UPLOAD_ERR_CANT_WRITE:
            return 'เซิร์ฟเวอร์ไม่สามารถเขียนไฟล์ลงดิสก์ได้';
        case UPLOAD_ERR_EXTENSION:
            return 'การอัปโหลดถูกหยุดโดยส่วนขยายของ PHP บนเซิร์ฟเวอร์';
        default:
            return 'เกิดข้อผิดพลาดระหว่างอัปโหลดไฟล์';
    }
}

/**
 * Find the smallest positive size from an array.
 */
function minPositiveBytes(array $values) {
    $values = array_values(array_filter($values, static function ($value) {
        return is_numeric($value) && (int)$value > 0;
    }));

    if (empty($values)) {
        return 0;
    }

    return (int)min($values);
}

/**
 * Format bytes as a short human-readable string.
 */
function formatBytes($bytes) {
    $bytes = (int)$bytes;
    if ($bytes <= 0) {
        return '0 B';
    }

    $units = ['B', 'KB', 'MB', 'GB'];
    $power = (int)floor(log($bytes, 1024));
    $power = min($power, count($units) - 1);
    $value = $bytes / (1024 ** $power);

    return round($value, $power === 0 ? 0 : 1) . ' ' . $units[$power];
}

/**
 * Compress image
 */
function compressImage($source, $destination, $quality = 80) {
    $info = getimagesize($source);
    if ($info === false) return false;

    if (!canProcessImageWithGD($info)) {
        return false;
    }

    $image = null;
    $result = false;
    switch ($info['mime']) {
        case 'image/jpeg':
            $image = imagecreatefromjpeg($source);
            break;
        case 'image/png':
            $image = imagecreatefrompng($source);
            break;
        case 'image/webp':
            if (!function_exists('imagecreatefromwebp') || !function_exists('imagewebp')) {
                return false;
            }
            $image = imagecreatefromwebp($source);
            break;
        default:
            return false;
    }

    if (!$image) {
        return false;
    }

    switch ($info['mime']) {
        case 'image/jpeg':
            $result = imagejpeg($image, $destination, $quality);
            break;
        case 'image/png':
            $result = imagepng($image, $destination, round(9 * (100 - $quality) / 100));
            break;
        case 'image/webp':
            $result = imagewebp($image, $destination, $quality);
            break;
    }

    imagedestroy($image);
    
    return (bool)$result;
}

/**
 * Resize an image to fit within the given box while preserving aspect ratio.
 */
function resizeImageToFit($source, $destination, $maxWidth, $maxHeight, $quality = 82, $orientation = 1) {
    $info = getimagesize($source);
    if ($info === false || !canProcessImageWithGD($info)) {
        return false;
    }

    $sourceWidth = (int)($info[0] ?? 0);
    $sourceHeight = (int)($info[1] ?? 0);
    if ($sourceWidth <= 0 || $sourceHeight <= 0) {
        return false;
    }

    if ($sourceWidth <= $maxWidth && $sourceHeight <= $maxHeight && $orientation === 1) {
        return true;
    }

    if (in_array($orientation, [5, 6, 7, 8], true)) {
        if (!canProcessImageWithGD([$sourceWidth * 2, $sourceHeight])) {
            return false;
        }
        [$sourceWidth, $sourceHeight] = [$sourceHeight, $sourceWidth];
    }
    $scale = min(1, $maxWidth / $sourceWidth, $maxHeight / $sourceHeight);
    $targetWidth = max(1, (int)round($sourceWidth * $scale));
    $targetHeight = max(1, (int)round($sourceHeight * $scale));
    $targetInfo = [$targetWidth, $targetHeight];

    if (!canProcessImageWithGD($targetInfo)) {
        return false;
    }

    switch ($info['mime']) {
        case 'image/jpeg':
            $sourceImage = imagecreatefromjpeg($source);
            if ($sourceImage && $orientation !== 1) {
                if (in_array($orientation, [2, 5, 7], true)) {
                    imageflip($sourceImage, IMG_FLIP_HORIZONTAL);
                } elseif ($orientation === 3) {
                    imageflip($sourceImage, IMG_FLIP_BOTH);
                } elseif ($orientation === 4) {
                    imageflip($sourceImage, IMG_FLIP_VERTICAL);
                }
                $angle = match ($orientation) {
                    5, 8 => 90,
                    6, 7 => -90,
                    default => 0,
                };
                if ($angle !== 0) {
                    $rotatedImage = imagerotate($sourceImage, $angle, 0);
                    imagedestroy($sourceImage);
                    $sourceImage = $rotatedImage;
                }
            }
            break;
        case 'image/png':
            $sourceImage = imagecreatefrompng($source);
            break;
        case 'image/webp':
            if (!function_exists('imagecreatefromwebp')) {
                return false;
            }
            $sourceImage = imagecreatefromwebp($source);
            break;
        default:
            return false;
    }

    if (!$sourceImage) {
        return false;
    }

    $targetImage = imagecreatetruecolor($targetWidth, $targetHeight);
    if (!$targetImage) {
        imagedestroy($sourceImage);
        return false;
    }

    if (in_array($info['mime'], ['image/png', 'image/webp'], true)) {
        imagealphablending($targetImage, false);
        imagesavealpha($targetImage, true);
        $transparent = imagecolorallocatealpha($targetImage, 0, 0, 0, 127);
        imagefill($targetImage, 0, 0, $transparent);
    }

    imagecopyresampled(
        $targetImage,
        $sourceImage,
        0,
        0,
        0,
        0,
        $targetWidth,
        $targetHeight,
        $sourceWidth,
        $sourceHeight
    );

    $result = false;
    switch ($info['mime']) {
        case 'image/jpeg':
            $result = imagejpeg($targetImage, $destination, $quality);
            break;
        case 'image/png':
            $result = imagepng($targetImage, $destination, round(9 * (100 - $quality) / 100));
            break;
        case 'image/webp':
            if (function_exists('imagewebp')) {
                $result = imagewebp($targetImage, $destination, $quality);
            }
            break;
    }

    imagedestroy($sourceImage);
    imagedestroy($targetImage);

    return $result;
}

/**
 * Avoid exhausting PHP memory on very large uploads.
 */
function canProcessImageWithGD($imageInfo) {
    $width = (int)($imageInfo[0] ?? 0);
    $height = (int)($imageInfo[1] ?? 0);

    if ($width <= 0 || $height <= 0) {
        return false;
    }

    // GD commonly needs several bytes per pixel plus overhead while decoding.
    $estimatedBytes = (int)ceil($width * $height * 5);
    $memoryLimit = parsePhpSizeToBytes(ini_get('memory_limit'));
    $currentUsage = function_exists('memory_get_usage') ? memory_get_usage(true) : 0;
    $safetyBuffer = 20 * 1024 * 1024;

    if ($memoryLimit > 0 && ($currentUsage + $estimatedBytes + $safetyBuffer) >= $memoryLimit) {
        return false;
    }

    return true;
}

/**
 * Convert shorthand php.ini memory values like 128M to bytes.
 */
function parsePhpSizeToBytes($value) {
    $value = trim((string)$value);
    if ($value === '' || $value === '-1') {
        return -1;
    }

    $unit = strtolower(substr($value, -1));
    $number = (float)$value;

    switch ($unit) {
        case 'g':
            $number *= 1024;
            // no break
        case 'm':
            $number *= 1024;
            // no break
        case 'k':
            $number *= 1024;
            break;
    }

    return (int)round($number);
}

/**
 * Recursively builds a tree from a flat array of menu elements
 */
function buildMenuTree(array &$elements, $parentId = null) {
    $branch = array();
    foreach ($elements as $element) {
        if ($element['parent_id'] == $parentId) {
            $children = buildMenuTree($elements, $element['id']);
            if ($children) {
                $element['children'] = $children;
            } else {
                $element['children'] = [];
            }
            $branch[] = $element;
        }
    }
    return $branch;
}

/**
 * Get menus by location (header/footer/both) with children
 */
function getMenus($location = 'header') {
    $db = getDB();
    ensureBasicInfoMenus($db);

    $visibilityColumns = [
        'header' => 'show_header',
        'sidebar' => 'show_sidebar',
        'mobile' => 'show_mobile',
    ];

    if (isset($visibilityColumns[$location])) {
        $column = $visibilityColumns[$location];
        $stmt = $db->query("SELECT * FROM menus WHERE is_active = 1 AND `$column` = 1 ORDER BY sort_order ASC, id ASC");
    } else {
        $stmt = $db->prepare(
            "SELECT * FROM menus WHERE is_active = 1 AND (location = ? OR location = 'both') ORDER BY sort_order ASC, id ASC"
        );
        $stmt->execute([$location]);
    }

    $allMenus = $stmt->fetchAll();
    
    $normalized = array_map('normalizeMenuItem', $allMenus);
    $tree = buildMenuTree($normalized, null);
    
    return appendBuiltInMenus($tree, $location);
}

/**
 * Get all menus (for admin panel)
 */
function getAllMenus() {
    $db = getDB();
    ensureBasicInfoMenus($db);
    $stmt = $db->query("SELECT * FROM menus ORDER BY sort_order ASC, id ASC");
    $allMenus = array_map('normalizeMenuItem', $stmt->fetchAll());
    
    return buildMenuTree($allMenus, null);
}

/**
 * Get parent menus (for dropdown select in admin form) - recursive flat list with depths
 */
function getParentMenus() {
    $db = getDB();
    ensureBasicInfoMenus($db);
    $allMenusStmt = $db->query("SELECT id, parent_id, title FROM menus WHERE type = 'dropdown' ORDER BY sort_order ASC, id ASC");
    $allMenus = $allMenusStmt->fetchAll();
    
    $tree = buildMenuTree($allMenus, null);
    
    $flatList = [];
    $flatten = function($items, $depth = 0) use (&$flatten, &$flatList) {
        foreach ($items as $item) {
            $item['depth'] = $depth;
            $flatList[] = $item;
            if (!empty($item['children'])) {
                $flatten($item['children'], $depth + 1);
            }
        }
    };
    
    $flatten($tree);
    return $flatList;
}

/**
 * Re-sequence menu sort orders within the same parent group so ordering is deterministic.
 */
function normalizeMenuSortOrders(PDO $db, $parentId = null) {
    if ($parentId === null) {
        $stmt = $db->query("SELECT id, sort_order FROM menus WHERE parent_id IS NULL ORDER BY sort_order ASC, id ASC");
    } else {
        $stmt = $db->prepare("SELECT id, sort_order FROM menus WHERE parent_id = ? ORDER BY sort_order ASC, id ASC");
        $stmt->execute([(int)$parentId]);
    }

    $menus = $stmt->fetchAll();
    if (empty($menus)) {
        return;
    }

    $updateStmt = $db->prepare("UPDATE menus SET sort_order = ? WHERE id = ?");
    foreach ($menus as $index => $menu) {
        $newOrder = $index + 1;
        if ((int)$menu['sort_order'] === $newOrder) {
            continue;
        }

        $updateStmt->execute([$newOrder, (int)$menu['id']]);
    }
}

/**
 * Normalize menu ordering for every parent and child group recursively.
 */
function normalizeAllMenuSortOrders(PDO $db) {
    normalizeMenuSortOrders($db, null);

    $stmt = $db->query("SELECT id FROM menus");
    foreach ($stmt->fetchAll() as $menu) {
        normalizeMenuSortOrders($db, (int)$menu['id']);
    }
}

/**
 * Move a menu item up or down within its sibling group.
 */
function moveMenuPosition(PDO $db, $menuId, $direction) {
    $stmt = $db->prepare("SELECT id, parent_id FROM menus WHERE id = ? LIMIT 1");
    $stmt->execute([(int)$menuId]);
    $menu = $stmt->fetch();

    if (!$menu) {
        return false;
    }

    $parentId = $menu['parent_id'] !== null ? (int)$menu['parent_id'] : null;
    normalizeMenuSortOrders($db, $parentId);

    if ($parentId === null) {
        $siblingsStmt = $db->query("SELECT id FROM menus WHERE parent_id IS NULL ORDER BY sort_order ASC, id ASC");
    } else {
        $siblingsStmt = $db->prepare("SELECT id FROM menus WHERE parent_id = ? ORDER BY sort_order ASC, id ASC");
        $siblingsStmt->execute([$parentId]);
    }

    $siblings = $siblingsStmt->fetchAll();
    $ids = array_map(static function ($row) {
        return (int)$row['id'];
    }, $siblings);

    $currentIndex = array_search((int)$menu['id'], $ids, true);
    if ($currentIndex === false) {
        return false;
    }

    $targetIndex = $direction === 'up' ? $currentIndex - 1 : $currentIndex + 1;
    if (!isset($ids[$targetIndex])) {
        return false;
    }

    $ids[$currentIndex] = (int)$ids[$targetIndex];
    $ids[$targetIndex] = (int)$menu['id'];

    $updateStmt = $db->prepare("UPDATE menus SET sort_order = ? WHERE id = ?");
    foreach ($ids as $index => $id) {
        $updateStmt->execute([$index + 1, $id]);
    }

    return true;
}

/**
 * Ensure essential built-in menus still render even on older databases that do not contain them yet.
 */
function appendBuiltInMenus($menus, $location = 'header') {
    static $existingMenuUrls = null;
    static $existingMenuTitles = null;

    $builtInMenus = [
        [
            'title' => 'สารสนเทศ',
            'url' => '/information.php',
            'type' => 'link',
            'icon' => 'database',
            'target' => '_self',
            'sort_order' => 5,
            'location' => 'both',
        ],
        [
            'title' => 'จัดและส่งเสริมการเรียนรู้',
            'url' => '/learning_promotion.php',
            'type' => 'link',
            'icon' => 'graduation-cap',
            'target' => '_self',
            'sort_order' => 6,
            'location' => 'both',
        ],
        [
            'title' => 'การเรียนรู้ตลอดชีวิต',
            'url' => '/lifelong_learning.php',
            'type' => 'link',
            'icon' => 'infinity',
            'target' => '_self',
            'sort_order' => 7,
            'location' => 'both',
        ],
        [
            'title' => 'การเรียนรู้เพื่อพัฒนาตนเอง',
            'url' => '/self_development.php',
            'type' => 'link',
            'icon' => 'sparkles',
            'target' => '_self',
            'sort_order' => 8,
            'location' => 'both',
        ],
        [
            'title' => 'การเรียนรู้เพื่อคุณวุฒิตามระดับ',
            'url' => '/qualification_learning.php',
            'type' => 'link',
            'icon' => 'award',
            'target' => '_self',
            'sort_order' => 9,
            'location' => 'both',
        ],
        [
            'title' => 'ข้อมูลสถิติประชากร',
            'url' => '/population_stats.php',
            'type' => 'link',
            'icon' => 'users',
            'target' => '_self',
            'sort_order' => 10,
            'location' => 'both',
        ],
    ];

    if ($existingMenuUrls === null || $existingMenuTitles === null) {
        $existingMenuUrls = [];
        $existingMenuTitles = [];

        try {
            $db = getDB();
            $stmt = $db->query("SELECT title, url FROM menus");
            foreach ($stmt->fetchAll() as $menuRow) {
                $normalizedUrl = normalizeUrlValue($menuRow['url'] ?? '');
                if ($normalizedUrl !== '') {
                    $existingMenuUrls[$normalizedUrl] = true;
                }

                $title = trim((string)($menuRow['title'] ?? ''));
                if ($title !== '') {
                    $existingMenuTitles[$title] = true;
                }
            }
        } catch (Throwable $e) {
            // Ignore DB lookup failures and fall back to the already-loaded menu list.
        }
    }

    foreach ($builtInMenus as $builtInMenu) {
        if (!in_array($location, ['header', 'footer', 'sidebar', 'mobile'], true)) {
            continue;
        }

        $pagePath = __DIR__ . '/../' . ltrim($builtInMenu['url'], '/');
        if (!is_file($pagePath)) {
            continue;
        }

        $alreadyExists = false;
        foreach ($menus as $menu) {
            if (($menu['title'] ?? '') === $builtInMenu['title'] || normalizeUrlValue($menu['url'] ?? '') === normalizeUrlValue($builtInMenu['url'])) {
                $alreadyExists = true;
                break;
            }
        }

        if (!$alreadyExists) {
            $alreadyExists = !empty($existingMenuTitles[$builtInMenu['title']])
                || !empty($existingMenuUrls[normalizeUrlValue($builtInMenu['url'])]);
        }

        if ($alreadyExists) {
            continue;
        }

        $menus[] = $builtInMenu + [
            'id' => 0,
            'parent_id' => null,
            'children' => [],
            'is_active' => 1,
        ];
    }

    usort($menus, function ($left, $right) {
        $leftOrder = (int)($left['sort_order'] ?? 0);
        $rightOrder = (int)($right['sort_order'] ?? 0);
        if ($leftOrder === $rightOrder) {
            return strcmp((string)($left['title'] ?? ''), (string)($right['title'] ?? ''));
        }

        return $leftOrder <=> $rightOrder;
    });

    return $menus;
}

/**
 * Normalize menu data so malformed external links still render correctly.
 */
function normalizeMenuItem($item) {
    if (!is_array($item)) {
        return $item;
    }

    if (array_key_exists('url', $item)) {
        $item['url'] = normalizeUrlValue($item['url']);
    }

    if (array_key_exists('target', $item)) {
        $target = trim((string)$item['target']);
        $item['target'] = $target !== '' ? $target : '_self';
    }

    foreach (['show_header', 'show_sidebar', 'show_mobile'] as $visibilityColumn) {
        if (!array_key_exists($visibilityColumn, $item)) {
            $location = (string)($item['location'] ?? 'header');
            $item[$visibilityColumn] = in_array($location, ['header', 'both'], true) ? 1 : 0;
        } else {
            $item[$visibilityColumn] = !empty($item[$visibilityColumn]) ? 1 : 0;
        }
    }

    return $item;
}

/**
 * Clean up common URL mistakes from admin data entry.
 */
function normalizeUrlValue($url) {
    $url = trim((string)$url);
    if ($url === '') {
        return '#';
    }

    if (stripos($url, '/http') !== false
        && !preg_match('~^(?:[a-z][a-z0-9+.-]*:|//[^/])~i', $url)
        && preg_match('~^[^?#]*?/(https?:/{1,2}.+)$~i', $url, $match)) {
        $url = $match[1];
    }

    $url = preg_replace('#^(https?):/([^/])#i', '$1://$2', $url) ?? $url;

    if (preg_match('#^www\.#i', $url)) {
        return 'https://' . $url;
    }

    return $url;
}

/**
 * Check whether a URL points outside this site or uses a special scheme.
 */
function isExternalUrl($url) {
    $url = normalizeUrlValue($url);
    if ($url === '') {
        return false;
    }

    return (bool)preg_match('/^(?:[a-z][a-z0-9+.-]*:)?\/\//i', $url)
        || preg_match('/^(?:mailto:|tel:|sms:|javascript:|#)/i', $url);
}

/**
 * Prefix internal paths with BASE_URL and leave external URLs untouched.
 */
function resolveUrl($url) {
    $url = normalizeUrlValue($url);
    if ($url === '' || $url === '/') {
        return BASE_URL . '/';
    }

    if (isExternalUrl($url)) {
        return $url;
    }

    return BASE_URL . '/' . ltrim($url, '/');
}

/**
 * Render social brand icons that are not available in Lucide.
 */
function renderSocialIcon($platform, $size = 18) {
    $size = max(12, (int)$size);
    $attrs = 'width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"';

    switch (strtolower((string)$platform)) {
        case 'facebook':
            return '<svg ' . $attrs . '><path d="M24 12.073C24 5.405 18.627 0 12 0S0 5.405 0 12.073c0 6.019 4.388 11.01 10.125 11.927v-8.437H7.078v-3.49h3.047V9.413c0-3.017 1.792-4.683 4.533-4.683 1.313 0 2.686.236 2.686.236v2.962H15.83c-1.49 0-1.955.929-1.955 1.882v2.263h3.328l-.532 3.49h-2.796V24C19.612 23.083 24 18.092 24 12.073z"/></svg>';
        case 'youtube':
            return '<svg ' . $attrs . '><path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.376.505A3.016 3.016 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.376-.505a3.016 3.016 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg>';
        case 'tiktok':
            return '<svg ' . $attrs . '><path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.35V2h-3.2v12.39a2.89 2.89 0 1 1-2.89-2.89c.23 0 .45.02.66.08V8.31a6.13 6.13 0 0 0-.66-.04A6.11 6.11 0 1 0 15.82 14.38V8.09a8.05 8.05 0 0 0 4.7 1.51V6.69c-.32 0-.63-.03-.93-.1z"/></svg>';
        default:
            return '<i data-lucide="circle" style="width:' . $size . 'px;height:' . $size . 'px"></i>';
    }
}

/**
 * Build a versioned asset URL to reduce stale browser cache issues after deploys.
 */
function assetUrl($path) {
    $relativePath = ltrim((string)$path, '/');
    $url = BASE_URL . '/' . $relativePath;
    $absolutePath = realpath(__DIR__ . '/../' . $relativePath);

    if ($absolutePath && is_file($absolutePath)) {
        return $url . '?v=' . filemtime($absolutePath);
    }

    return $url;
}

/**
 * Resolve an uploaded file path stored in the database to an absolute local path.
 */
function resolveStoredUploadPath($relativePath) {
    $relativePath = trim((string)$relativePath);
    if ($relativePath === '') {
        return null;
    }

    $relativePath = ltrim(str_replace('\\', '/', $relativePath), '/');
    if (!str_starts_with($relativePath, 'uploads/')) {
        return null;
    }

    $baseUploadsPath = realpath(__DIR__ . '/../uploads');
    if ($baseUploadsPath === false) {
        return null;
    }

    $candidate = realpath(__DIR__ . '/../' . $relativePath);
    if ($candidate === false || !is_file($candidate)) {
        return null;
    }

    $normalizedBase = rtrim(str_replace('\\', '/', $baseUploadsPath), '/') . '/';
    $normalizedCandidate = str_replace('\\', '/', $candidate);

    if (strpos($normalizedCandidate, $normalizedBase) !== 0) {
        return null;
    }

    return $candidate;
}

/**
 * Delete a stored upload file if it exists and belongs to /uploads.
 */
function deleteStoredUploadFile($relativePath) {
    $absolutePath = resolveStoredUploadPath($relativePath);
    if ($absolutePath === null) {
        return false;
    }

    return @unlink($absolutePath);
}

/**
 * Determine whether a download row points to a valid external URL.
 */
function isValidDownloadExternalUrl($url) {
    $url = normalizeUrlValue($url);

    $parts = parse_url($url);
    return $parts !== false && in_array(strtolower($parts['scheme'] ?? ''), ['https', 'http'], true)
        && !empty($parts['host']) && !isset($parts['user']) && !preg_match('~[\x00-\x20\x7f\\\\]~', $url);
}

/**
 * Determine what source a download row currently has.
 */
function getDownloadSourceType($download) {
    if (resolveStoredUploadPath($download['file_path'] ?? '')) {
        return 'local';
    }

    if (isValidDownloadExternalUrl($download['file_url'] ?? '')) {
        return 'external';
    }

    return 'none';
}

/**
 * Check whether a download can actually be opened by visitors.
 */
function isDownloadAvailable($download) {
    return getDownloadSourceType($download) !== 'none';
}

/**
 * Build the public download URL for a download item.
 */
function getDownloadUrl($download) {
    $id = (int)($download['id'] ?? 0);
    if ($id <= 0 || !isDownloadAvailable($download)) {
        return '#';
    }

    return BASE_URL . '/download.php?id=' . $id;
}

/**
 * Generate a friendly file name for downloads.
 */
function buildDownloadFilename($title, $sourcePath = '', $fileType = '') {
    $title = trim(strip_tags((string)$title));
    if ($title === '') {
        $title = 'download';
    }

    $extension = strtolower(pathinfo((string)$sourcePath, PATHINFO_EXTENSION));
    if ($extension === '') {
        $map = [
            'PDF' => 'pdf',
            'DOC' => 'doc',
            'DOCX' => 'docx',
            'XLS' => 'xls',
            'XLSX' => 'xlsx',
            'PPT' => 'ppt',
            'PPTX' => 'pptx',
        ];
        $extension = $map[strtoupper(trim((string)$fileType))] ?? '';
    }

    return $title . ($extension !== '' ? '.' . $extension : '');
}

/**
 * Create an ASCII-safe fallback filename for the Content-Disposition header.
 */
function buildAsciiDownloadFilename($filename) {
    $filename = (string)$filename;
    $transliterated = function_exists('iconv') ? @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $filename) : $filename;
    $fallback = preg_replace('/[^A-Za-z0-9._-]+/', '-', (string)$transliterated);
    $fallback = trim($fallback, '-.');

    if ($fallback === '') {
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $fallback = 'download' . ($extension !== '' ? '.' . $extension : '');
    }

    return $fallback;
}

/**
 * Detect a download MIME type from a file path.
 */
function detectDownloadMimeType($absolutePath, $fallbackType = '') {
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $mime = finfo_file($finfo, $absolutePath);
            finfo_close($finfo);
            if (is_string($mime) && $mime !== '') {
                return $mime;
            }
        }
    }

    $extension = strtolower(pathinfo($absolutePath, PATHINFO_EXTENSION));
    $map = [
        'pdf' => 'application/pdf',
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xls' => 'application/vnd.ms-excel',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'ppt' => 'application/vnd.ms-powerpoint',
        'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
    ];

    if (isset($map[$extension])) {
        return $map[$extension];
    }

    $fallbackType = strtoupper(trim((string)$fallbackType));
    $typeMap = [
        'PDF' => 'application/pdf',
        'DOC' => 'application/msword',
        'DOCX' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'XLS' => 'application/vnd.ms-excel',
        'XLSX' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'PPT' => 'application/vnd.ms-powerpoint',
        'PPTX' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    ];

    return $typeMap[$fallbackType] ?? 'application/octet-stream';
}

/**
 * Stream a local file to the browser as an attachment.
 */
function sendFileDownload($absolutePath, $downloadName, $fallbackType = '') {
    if (!is_file($absolutePath) || !is_readable($absolutePath)) {
        http_response_code(404);
        exit('ไม่พบไฟล์ที่ต้องการดาวน์โหลด');
    }

    $mimeType = detectDownloadMimeType($absolutePath, $fallbackType);
    $downloadName = buildDownloadFilename($downloadName, $absolutePath, $fallbackType);
    $asciiName = buildAsciiDownloadFilename($downloadName);
    $fileSize = filesize($absolutePath);

    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    header('Content-Description: File Transfer');
    header('Content-Type: ' . $mimeType);
    header('Content-Disposition: attachment; filename="' . addslashes($asciiName) . '"; filename*=UTF-8\'\'' . rawurlencode($downloadName));
    header('Content-Transfer-Encoding: binary');
    header('Cache-Control: private, max-age=0, must-revalidate');
    header('Pragma: public');
    if ($fileSize !== false) {
        header('Content-Length: ' . (int)$fileSize);
    }

    readfile($absolutePath);
    exit;
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    static $verified = false;
    if (empty($_SESSION['admin_id'])) return false;
    if ($verified) return true;
    require_once __DIR__ . '/sena_operations.php';
    $account = senaAccount(getDB(), (int)$_SESSION['admin_id']);
    if (!$account || !empty($account['disabled_at']) ||
        (!empty($_SESSION['sena_session_stamp']) && !hash_equals($_SESSION['sena_session_stamp'], senaSessionStamp($account)))) {
        unset($_SESSION['admin_id'], $_SESSION['admin_username'], $_SESSION['admin_fullname'],
            $_SESSION['admin_role'], $_SESSION['sena_session_stamp'], $_SESSION['csrf_token']);
        return false;
    }
    $_SESSION['admin_role'] = $account['role'];
    $_SESSION['admin_fullname'] = $account['fullname'];
    $_SESSION['sena_session_stamp'] = senaSessionStamp($account);
    return $verified = true;
}

function isReportTeacher(): bool {
    return ($_SESSION['admin_role'] ?? '') === 'teacher';
}

/**
 * Require a website management account unless the page supports teachers.
 */
function requireLogin(bool $allowReportTeacher = false) {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . '/admin/login.php');
        exit;
    }
    if (!$allowReportTeacher && isReportTeacher()) {
        http_response_code(403);
        exit('บัญชีครูมีสิทธิ์ใช้งานเมนูรายงานผลการดำเนินงาน');
    }
}

/**
 * Require full administrator role (`admin`) for privileged system configuration.
 */
function requireAdmin(): void {
    requireLogin(false);
    if (($_SESSION['admin_role'] ?? '') !== 'admin') {
        http_response_code(403);
        exit('เฉพาะผู้ดูแลระบบ (Admin) เท่านั้นที่มีสิทธิ์เข้าถึงหน้านี้');
    }
}

/**
 * Return the per-session CSRF token used by admin mutating requests.
 */
function getCsrfToken() {
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        try {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        } catch (Throwable $e) {
            $_SESSION['csrf_token'] = hash('sha256', uniqid('', true) . mt_rand());
        }
    }

    return $_SESSION['csrf_token'];
}

function getRequestCsrfToken() {
    $headerToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (is_string($headerToken) && trim($headerToken) !== '') {
        return trim($headerToken);
    }

    $token = $_POST['csrf_token'] ?? $_GET['csrf_token'] ?? '';
    return is_string($token) ? trim($token) : '';
}

function verifyCsrfToken($token = null) {
    $token = $token === null ? getRequestCsrfToken() : trim((string)$token);
    return $token !== '' && hash_equals(getCsrfToken(), $token);
}

function requireValidCsrfToken() {
    if (!verifyCsrfToken()) {
        jsonResponse([
            'success' => false,
            'message' => 'Session หมดอายุหรือคำขอไม่ถูกต้อง กรุณารีเฟรชหน้าแล้วลองใหม่',
        ], 403);
    }
}

/**
 * Sanitize output
 */
function e($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Build an app-relative URL that always respects BASE_URL.
 */
function buildAppUrl($path) {
    $path = '/' . ltrim((string)$path, '/');
    return rtrim(BASE_URL, '/') . $path;
}

/**
 * Detect the active request scheme, including reverse-proxy HTTPS headers.
 */
function getRequestScheme() {
    $forwardedProto = trim((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
    if ($forwardedProto !== '') {
        $proto = strtolower(trim(explode(',', $forwardedProto)[0] ?? ''));
        if (in_array($proto, ['http', 'https'], true)) {
            return $proto;
        }
    }

    $requestScheme = strtolower(trim((string)($_SERVER['REQUEST_SCHEME'] ?? '')));
    if (in_array($requestScheme, ['http', 'https'], true)) {
        return $requestScheme;
    }

    $https = strtolower(trim((string)($_SERVER['HTTPS'] ?? '')));
    if ($https !== '' && $https !== 'off' && $https !== '0') {
        return 'https';
    }

    $serverPort = (int)($_SERVER['SERVER_PORT'] ?? 0);
    if ($serverPort === 443) {
        return 'https';
    }

    return 'http';
}

/**
 * Return the current site origin (scheme + host).
 */
function getSiteOrigin() {
    $host = trim((string)($_SERVER['HTTP_HOST'] ?? ''));
    if ($host === '') {
        return '';
    }

    return getRequestScheme() . '://' . $host;
}

/**
 * Convert internal paths into absolute URLs for social sharing and meta tags.
 */
function absoluteUrl($path = '') {
    $path = trim((string)$path);
    $origin = getSiteOrigin();

    if ($origin === '') {
        return $path;
    }

    if ($path === '') {
        return $origin . (BASE_URL !== '' ? BASE_URL . '/' : '/');
    }

    if (preg_match('#^https?://#i', $path) === 1) {
        return $path;
    }

    if (BASE_URL !== '' && str_starts_with($path, BASE_URL . '/')) {
        return $origin . $path;
    }

    if (str_starts_with($path, '/')) {
        return $origin . $path;
    }

    return $origin . buildAppUrl($path);
}

/**
 * Return the current page URL as an absolute URL.
 */
function getCurrentAbsoluteUrl() {
    $requestUri = trim((string)($_SERVER['REQUEST_URI'] ?? '/'));
    if ($requestUri === '') {
        $requestUri = '/';
    }

    if (!str_starts_with($requestUri, '/')) {
        $requestUri = '/' . $requestUri;
    }

    $origin = getSiteOrigin();
    return $origin !== '' ? $origin . $requestUri : $requestUri;
}

/**
 * Normalize rich-content asset/page URLs so old relative editor paths keep working
 * after deployment under a subdirectory such as /sena_web.
 */
function normalizeRichContentUrl($value) {
    $value = trim((string)$value);
    if ($value === '') {
        return '';
    }

    if (preg_match('/^(#|mailto:|tel:|data:)/i', $value) === 1) {
        return $value;
    }

    $value = str_replace('\\', '/', $value);
    $currentHost = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));

    if (preg_match('#^https?://#i', $value) === 1) {
        $host = strtolower((string)(parse_url($value, PHP_URL_HOST) ?? ''));
        $path = (string)(parse_url($value, PHP_URL_PATH) ?? '');
        $query = (string)(parse_url($value, PHP_URL_QUERY) ?? '');

        if ($path !== '' && strpos($path, '/uploads/') !== false) {
            $uploadsPath = ltrim(substr($path, strpos($path, '/uploads/')), '/');
            $isLocalSource = in_array($host, ['localhost', '127.0.0.1'], true);
            $isDifferentHost = $currentHost !== '' && $host !== '' && $host !== $currentHost;

            if ($isLocalSource || $isDifferentHost) {
                $normalized = buildAppUrl($uploadsPath);
                return $query !== '' ? $normalized . '?' . $query : $normalized;
            }
        }

        return $value;
    }

    if (BASE_URL !== '' && str_starts_with($value, BASE_URL . '/')) {
        return $value;
    }

    if (str_starts_with($value, '/uploads/')) {
        return buildAppUrl(ltrim($value, '/'));
    }

    $trimmedRelative = preg_replace('#^(?:\.\./|\./)+#', '', ltrim($value, '/'));
    if (strpos($trimmedRelative, 'uploads/') !== false) {
        return buildAppUrl(substr($trimmedRelative, strpos($trimmedRelative, 'uploads/')));
    }

    if (str_starts_with($value, '/')) {
        return $value;
    }

    return buildAppUrl($trimmedRelative);
}

/**
 * Sanitize rich content from the admin editor while allowing trusted iframe embeds.
 */
function sanitizeRichContent($html) {
    $html = trim((string)($html ?? ''));
    if ($html === '') {
        return '';
    }

    $html = preg_replace('#<script\b[^>]*>.*?</script>#is', '', $html);

    if (!class_exists('DOMDocument')) {
        return $html;
    }

    $allowedTags = [
        'p', 'br', 'strong', 'em', 'b', 'i', 'u', 's', 'ul', 'ol', 'li',
        'a', 'img', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'blockquote',
        'table', 'thead', 'tbody', 'tr', 'td', 'th', 'hr', 'span', 'div',
        'figure', 'figcaption', 'iframe'
    ];

    $dropWithChildren = ['script', 'style', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select'];
    $globalAttributes = ['class', 'style'];
    $allowedAttributes = [
        'a' => ['href', 'target', 'rel', 'title'],
        'img' => ['src', 'alt', 'width', 'height', 'loading'],
        'td' => ['colspan', 'rowspan'],
        'th' => ['colspan', 'rowspan'],
        'iframe' => ['src', 'width', 'height', 'allow', 'allowfullscreen', 'loading', 'referrerpolicy', 'title', 'frameborder']
    ];
    $allowedIframeHosts = [
        'www.youtube.com',
        'youtube.com',
        'www.youtube-nocookie.com',
        'youtube-nocookie.com',
        'player.vimeo.com',
        'www.google.com',
        'maps.google.com',
        'calendar.google.com',
        'docs.google.com',
        'drive.google.com',
        'www.facebook.com',
        'web.facebook.com',
        'www.canva.com'
    ];

    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    $doc->loadHTML(
        '<?xml encoding="utf-8" ?><div id="rich-content-root">' . $html . '</div>',
        LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
    );
    libxml_clear_errors();

    $root = $doc->getElementById('rich-content-root');
    if (!$root) {
        return $html;
    }

    $sanitizeNode = function ($node) use (&$sanitizeNode, $doc, $allowedTags, $dropWithChildren, $globalAttributes, $allowedAttributes, $allowedIframeHosts) {
        if (!$node instanceof DOMElement) {
            return;
        }

        for ($child = $node->firstChild; $child !== null; ) {
            $nextChild = $child->nextSibling;

            if ($child instanceof DOMElement) {
                $tagName = strtolower($child->tagName);

                if (in_array($tagName, $dropWithChildren, true)) {
                    $node->removeChild($child);
                    $child = $nextChild;
                    continue;
                }

                if (!in_array($tagName, $allowedTags, true)) {
                    while ($child->firstChild) {
                        $node->insertBefore($child->firstChild, $child);
                    }
                    $node->removeChild($child);
                    $child = $nextChild;
                    continue;
                }

                $allowedForTag = array_merge($globalAttributes, $allowedAttributes[$tagName] ?? []);
                for ($i = $child->attributes->length - 1; $i >= 0; $i--) {
                    $attribute = $child->attributes->item($i);
                    $name = strtolower($attribute->nodeName);
                    $value = trim($attribute->nodeValue);

                    if (strpos($name, 'on') === 0 || !in_array($name, $allowedForTag, true)) {
                        $child->removeAttributeNode($attribute);
                        continue;
                    }

                    if ($name === 'style') {
                        $safeStyle = sanitizeInlineStyle($value);
                        if ($safeStyle === '') {
                            $child->removeAttributeNode($attribute);
                            continue;
                        }
                        $child->setAttribute('style', $safeStyle);
                        continue;
                    }

                    if (in_array($name, ['href', 'src'], true)) {
                        if ($value === '') {
                            $child->removeAttributeNode($attribute);
                            continue;
                        }

                        $isRelative = str_starts_with($value, '/') || str_starts_with($value, './') || str_starts_with($value, '../');
                        $isMailOrTel = preg_match('/^(mailto:|tel:)/i', $value) === 1;
                        $isHttp = preg_match('/^https?:\/\//i', $value) === 1;

                        if (!$isRelative && !$isMailOrTel && !$isHttp) {
                            $child->removeAttributeNode($attribute);
                            continue;
                        }

                        if ($tagName !== 'iframe') {
                            $normalizedUrl = normalizeRichContentUrl($value);
                            if ($normalizedUrl === '') {
                                $child->removeAttributeNode($attribute);
                                continue;
                            }

                            if ($normalizedUrl !== $value) {
                                $child->setAttribute($name, $normalizedUrl);
                                $value = $normalizedUrl;
                            }
                        }

                        if ($tagName === 'iframe' && $name === 'src') {
                            if (!$isHttp) {
                                $node->removeChild($child);
                                $child = $nextChild;
                                continue 2;
                            }

                            $host = strtolower(parse_url($value, PHP_URL_HOST) ?? '');
                            if (!in_array($host, $allowedIframeHosts, true)) {
                                $node->removeChild($child);
                                $child = $nextChild;
                                continue 2;
                            }
                        }
                    }
                }

                if ($tagName === 'a' && $child->hasAttribute('target') && strtolower($child->getAttribute('target')) === '_blank') {
                    $rel = strtolower(trim($child->getAttribute('rel')));
                    $parts = array_filter(array_unique(array_merge(
                        $rel !== '' ? preg_split('/\s+/', $rel) : [],
                        ['noopener', 'noreferrer']
                    )));
                    $child->setAttribute('rel', implode(' ', $parts));
                }

                if ($tagName === 'iframe') {
                    if (!$child->hasAttribute('loading')) {
                        $child->setAttribute('loading', 'lazy');
                    }
                    if (!$child->hasAttribute('referrerpolicy')) {
                        $child->setAttribute('referrerpolicy', 'strict-origin-when-cross-origin');
                    }
                    $style = trim($child->getAttribute('style'));
                    $style .= ($style !== '' ? ';' : '') . 'width:100%;max-width:100%;';
                    $child->setAttribute('style', $style);
                }

                $sanitizeNode($child);
            }

            $child = $nextChild;
        }
    };

    $sanitizeNode($root);

    $output = '';
    foreach ($root->childNodes as $child) {
        $output .= $doc->saveHTML($child);
    }

    return $output;
}

function sanitizeInlineStyle($style) {
    $style = trim((string)$style);
    if ($style === '') {
        return '';
    }

    if (preg_match('/(?:expression\s*\(|url\s*\(|@import|behavior\s*:|-moz-binding|javascript\s*:|data\s*:)/i', $style)) {
        return '';
    }

    $safeRules = [];
    foreach (explode(';', $style) as $rule) {
        $rule = trim($rule);
        if ($rule === '' || strpos($rule, ':') === false) {
            continue;
        }

        [$property, $value] = array_map('trim', explode(':', $rule, 2));
        $property = strtolower($property);
        if (!preg_match('/^-?[a-z][a-z0-9-]*$/', $property)) {
            continue;
        }

        if ($value === '' || preg_match('/[<>{}\\\\]/', $value)) {
            continue;
        }

        $safeRules[] = $property . ':' . $value;
    }

    return implode(';', $safeRules);
}

/**
 * JSON response
 */
function jsonResponse($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Get count of records
 */
function getCount($table) {
    $db = getDB();
    $allowed = ['news', 'newsletters', 'articles', 'downloads', 'banners', 'quick_links', 'categories', 'menus', 'operation_reports', 'basic_pages', 'custom_pages', 'contact_requests', 'homepage_sections'];
    if (!in_array($table, $allowed)) return 0;
    $stmt = $db->query("SELECT COUNT(*) as cnt FROM $table");
    return $stmt->fetch()['cnt'];
}

// =====================================================
// Basic Info Pages Functions
// =====================================================

/**
 * Static metadata used to theme and label each basic info page.
 */
function getBasicInfoDefinitions() {
    return [
        'history' => [
            'menu_title' => 'ประวัติความเป็นมา',
            'page_title' => 'ประวัติความเป็นมาของหน่วยงาน',
            'hero_kicker' => 'เรื่องราวของหน่วยงาน',
            'summary_title' => 'พัฒนาการของ สกร.อำเภอเสนา',
            'icon' => 'landmark',
            'theme' => 'heritage',
            'accent_color' => '#9a6a22',
        ],
        'vision-mission-philosophy' => [
            'menu_title' => 'วิสัยทัศน์ / พันธกิจ/ปรัชญา',
            'page_title' => 'วิสัยทัศน์ พันธกิจ และปรัชญา',
            'hero_kicker' => 'ทิศทางการพัฒนาองค์กร',
            'summary_title' => 'กรอบคิดที่ใช้ขับเคลื่อนงาน',
            'icon' => 'compass',
            'theme' => 'vision',
            'accent_color' => '#0f766e',
        ],
        'organization-structure' => [
            'menu_title' => 'โครงสร้างองค์กร',
            'page_title' => 'โครงสร้างองค์กร',
            'hero_kicker' => 'ภาพรวมการบริหารงาน',
            'summary_title' => 'การทำงานที่เชื่อมกันเป็นระบบ',
            'icon' => 'network',
            'theme' => 'structure',
            'accent_color' => '#1d4ed8',
        ],
        'authority' => [
            'menu_title' => 'อำนาจหน้าที่',
            'page_title' => 'อำนาจหน้าที่ของหน่วยงาน',
            'hero_kicker' => 'ขอบเขตภารกิจและบทบาท',
            'summary_title' => 'ภารกิจที่รับผิดชอบโดยตรง',
            'icon' => 'scale',
            'theme' => 'authority',
            'accent_color' => '#6d28d9',
        ],
        'personnel' => [
            'menu_title' => 'ข้อมูลบุคลากร',
            'page_title' => 'ข้อมูลบุคลากร',
            'hero_kicker' => 'ทีมงานของหน่วยงาน',
            'summary_title' => 'ทีมผู้ขับเคลื่อนการเรียนรู้',
            'icon' => 'users',
            'theme' => 'personnel',
            'accent_color' => '#b45309',
        ],
    ];
}

/**
 * Build the frontend URL for a basic info page.
 */
function getBasicInfoPageUrl($slug) {
    return BASE_URL . '/basic_page.php?slug=' . rawurlencode((string)$slug);
}

/**
 * Convert a plain textarea into a clean list of bullet items.
 */
function parseLineItems($text) {
    $lines = preg_split('/\r\n|\r|\n/', (string)$text) ?: [];
    $items = [];

    foreach ($lines as $line) {
        $line = trim((string)$line);
        if ($line === '') {
            continue;
        }

        $items[] = $line;
    }

    return $items;
}

/**
 * Report landing pages managed from the page manager.
 */
function getReportPageDefinitions() {
    return [
        'lifelong' => [
            'label' => 'การเรียนรู้ตลอดชีวิต',
            'english' => 'Lifelong Learning',
            'icon' => 'infinity',
            'url' => BASE_URL . '/lifelong_learning.php',
            'type_url' => '/lifelong_learning.php',
            'accent_color' => '#0d9488',
            'theme_class' => 'lifelong',
            'highlight_icons' => ['target', 'heart', 'users'],
        ],
        'self_development' => [
            'label' => 'การเรียนรู้เพื่อการพัฒนาตนเอง',
            'english' => 'Learning for Self-Development',
            'icon' => 'sparkles',
            'url' => BASE_URL . '/self_development.php',
            'type_url' => '/self_development.php',
            'accent_color' => '#6d28d9',
            'theme_class' => 'selfdev',
            'highlight_icons' => ['lightbulb', 'trending-up', 'compass'],
        ],
        'qualification' => [
            'label' => 'การเรียนรู้เพื่อคุณวุฒิตามระดับ',
            'english' => 'Learning for Qualification by Level',
            'icon' => 'award',
            'url' => BASE_URL . '/qualification_learning.php',
            'type_url' => '/qualification_learning.php',
            'accent_color' => '#d97706',
            'theme_class' => 'qualification',
            'highlight_icons' => ['graduation-cap', 'file-check', 'shield-check'],
        ],
    ];
}

function normalizeReportType($type) {
    $type = trim((string)$type);
    $definitions = getReportPageDefinitions();
    return array_key_exists($type, $definitions) ? $type : 'lifelong';
}

/**
 * Default copy used in the 3 operation-report landing pages.
 */
function getReportPageContentDefaults() {
    return [
        'lifelong' => [
            'intro_title' => 'ส่งเสริมการเรียนรู้ที่ไม่มีวันสิ้นสุด',
            'intro_text' => 'การเรียนรู้ตลอดชีวิต คือกระบวนการเรียนรู้ที่เกิดขึ้นได้ในทุกช่วงวัย ทุกเวลา และทุกสถานที่ เพื่อพัฒนาคุณภาพชีวิตของประชาชนให้ดียิ่งขึ้น ผ่านกิจกรรมและโครงการต่างๆ ที่จัดขึ้นโดย สกร.อำเภอเสนา',
            'highlight_items' => [
                'ส่งเสริมการเรียนรู้ทุกช่วงวัย',
                'พัฒนาคุณภาพชีวิตอย่างยั่งยืน',
                'เข้าถึงชุมชนและประชาชนทุกกลุ่ม',
            ],
        ],
        'self_development' => [
            'intro_title' => 'พัฒนาศักยภาพเพื่ออนาคตที่ดีกว่า',
            'intro_text' => 'การเรียนรู้เพื่อการพัฒนาตนเอง เป็นกระบวนการที่ช่วยให้ผู้เรียนได้เสริมสร้างทักษะ ความรู้ และสมรรถนะที่จำเป็นต่อการดำรงชีวิตและการประกอบอาชีพ ผ่านหลักสูตรระยะสั้น การฝึกอบรม และกิจกรรมเชิงปฏิบัติการ',
            'highlight_items' => [
                'เสริมสร้างทักษะชีวิตและอาชีพ',
                'Re-Skill & Up-Skill อย่างต่อเนื่อง',
                'เรียนรู้ตามความสนใจและศักยภาพ',
            ],
        ],
        'qualification' => [
            'intro_title' => 'สร้างโอกาสทางการศึกษาอย่างเป็นระบบ',
            'intro_text' => 'การเรียนรู้เพื่อคุณวุฒิตามระดับ เป็นการจัดการศึกษาเพื่อให้ผู้เรียนได้รับวุฒิการศึกษาตามหลักสูตรที่กำหนด ตั้งแต่ระดับประถมศึกษา มัธยมศึกษาตอนต้น และมัธยมศึกษาตอนปลาย เพื่อเพิ่มโอกาสในการเข้าถึงการศึกษาที่มีคุณภาพ',
            'highlight_items' => [
                'จัดการศึกษา ม.ต้น และ ม.ปลาย',
                'ได้รับวุฒิการศึกษาที่รับรอง',
                'มาตรฐานตามหลักสูตรกระทรวงศึกษาธิการ',
            ],
        ],
    ];
}

/**
 * Resolve editable report-page copy from settings with sensible defaults.
 */
function getReportPageContent($type, $settings = null) {
    $defaults = getReportPageContentDefaults();
    $type = normalizeReportType($type);

    if (!is_array($settings)) {
        $settings = getSettings();
    }

    $prefix = 'report_' . $type . '_';
    $introTitle = trim((string)($settings[$prefix . 'intro_title'] ?? ''));
    if ($introTitle === '') {
        $introTitle = $defaults[$type]['intro_title'];
    }

    $introText = trim((string)($settings[$prefix . 'intro_text'] ?? ''));
    if ($introText === '') {
        $introText = $defaults[$type]['intro_text'];
    }

    $highlights = parseLineItems($settings[$prefix . 'highlight_items'] ?? '');
    if (empty($highlights)) {
        $highlights = $defaults[$type]['highlight_items'];
    }

    $dropdownLabel = trim((string)($settings[$prefix . 'dropdown_label'] ?? ''));
    $dropdownLinksRaw = trim((string)($settings[$prefix . 'dropdown_links'] ?? ''));
    $dropdownLinks = [];
    if (!empty($dropdownLinksRaw)) {
        $lines = preg_split('/\r\n|\r|\n/', $dropdownLinksRaw);
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') continue;
            $parts = explode('|', $line, 2);
            $dropdownLinks[] = [
                'title' => trim($parts[0]),
                'url' => isset($parts[1]) ? trim($parts[1]) : '#'
            ];
        }
    }

    return [
        'type' => $type,
        'intro_title' => $introTitle,
        'intro_text' => $introText,
        'highlight_items' => $highlights,
        'highlight_text' => implode("\n", $highlights),
        'dropdown_label' => $dropdownLabel !== '' ? $dropdownLabel : 'เอกสารที่เกี่ยวข้อง',
        'dropdown_links' => $dropdownLinks,
        'dropdown_links_raw' => $dropdownLinksRaw,
    ];
}

function normalizeManagedMediaRatio($ratio, $default = '16-7') {
    $ratio = trim((string)$ratio);
    $allowed = ['21-9', '16-7', '16-9', '4-3', '1-1'];
    return in_array($ratio, $allowed, true) ? $ratio : $default;
}

function normalizeManagedCardRadius($radius, $default = 20) {
    return max(8, min(32, (int)($radius !== '' ? $radius : $default)));
}

function normalizeReportCardColumns($columns, $default = 3) {
    return max(1, min(4, (int)($columns !== '' ? $columns : $default)));
}

function normalizeReportCardImageHeight($height, $default = 200) {
    return max(140, min(360, (int)($height !== '' ? $height : $default)));
}

function getReportPageDisplayConfig($type, $settings = null) {
    $type = normalizeReportType($type);
    $definitions = getReportPageDefinitions();
    $definition = $definitions[$type];

    if (!is_array($settings)) {
        $settings = getSettings();
    }

    $prefix = 'report_' . $type . '_';
    $content = getReportPageContent($type, $settings);
    $accent = normalizeHexColor($settings[$prefix . 'accent_color'] ?? '', $definition['accent_color']);
    $heroImage = trim((string)($settings[$prefix . 'hero_image'] ?? ''));

    return $content + [
        'label' => $definition['label'],
        'english' => $definition['english'],
        'icon' => $definition['icon'],
        'url' => $definition['url'],
        'type_url' => $definition['type_url'],
        'theme_class' => $definition['theme_class'],
        'highlight_icons' => $definition['highlight_icons'],
        'accent_color' => $accent,
        'hero_image' => $heroImage,
        'card_columns' => normalizeReportCardColumns($settings[$prefix . 'card_columns'] ?? 3),
        'card_image_height' => normalizeReportCardImageHeight($settings[$prefix . 'card_image_height'] ?? 200),
        'card_radius' => normalizeManagedCardRadius($settings[$prefix . 'card_radius'] ?? 18, 18),
    ];
}

/**
 * Normalize a basic info page row and enrich it with theme metadata.
 */
function normalizeBasicInfoPage($page) {
    if (!is_array($page)) {
        return null;
    }

    $slug = preg_replace('/[^a-z0-9-]/', '', strtolower(trim((string)($page['slug'] ?? ''))));
    if ($slug === '') {
        return null;
    }

    $definitions = getBasicInfoDefinitions();
    $meta = $definitions[$slug] ?? [];

    $highlights = json_decode((string)($page['highlight_items'] ?? '[]'), true);
    if (!is_array($highlights)) {
        $highlights = parseLineItems((string)($page['highlight_items'] ?? ''));
    }

    $highlights = array_values(array_filter(array_map(static function ($item) {
        $item = trim((string)$item);
        return $item !== '' ? $item : null;
    }, $highlights)));

    $page['slug'] = $slug;
    $page['menu_title'] = trim((string)($page['menu_title'] ?? ($meta['menu_title'] ?? '')));
    $page['page_title'] = trim((string)($page['page_title'] ?? ($meta['page_title'] ?? $page['menu_title'])));
    $page['hero_kicker'] = trim((string)($page['hero_kicker'] ?? ($meta['hero_kicker'] ?? 'ข้อมูลพื้นฐาน')));
    $page['summary_title'] = trim((string)($page['summary_title'] ?? ($meta['summary_title'] ?? $page['page_title'])));
    $page['intro_text'] = trim((string)($page['intro_text'] ?? ''));
    $page['summary_text'] = trim((string)($page['summary_text'] ?? ''));
    $page['hero_image'] = trim((string)($page['hero_image'] ?? ''));
    $page['icon'] = $meta['icon'] ?? 'file-text';
    $page['theme'] = $meta['theme'] ?? 'default';
    $page['accent_color'] = normalizeHexColor($page['accent_color'] ?? '', $meta['accent_color'] ?? '#1d4ed8');
    $page['card_radius'] = normalizeManagedCardRadius($page['card_radius'] ?? 20, 20);
    $page['media_ratio'] = normalizeManagedMediaRatio($page['media_ratio'] ?? '16-7', '16-7');
    $page['highlights'] = $highlights;
    $page['url'] = getBasicInfoPageUrl($slug);

    return $page;
}

/**
 * Fetch all basic info pages in display order.
 */
function getBasicInfoPages($onlyActive = true) {
    $db = getDB();
    $sql = "SELECT * FROM basic_pages";
    if ($onlyActive) {
        $sql .= " WHERE is_active = 1";
    }
    $sql .= " ORDER BY sort_order ASC, id ASC";

    $stmt = $db->query($sql);
    $pages = [];
    foreach ($stmt->fetchAll() as $page) {
        $normalized = normalizeBasicInfoPage($page);
        if ($normalized !== null) {
            $pages[] = $normalized;
        }
    }

    return $pages;
}

/**
 * Fetch a single basic info page by slug.
 */
function getBasicInfoPageBySlug($slug, $onlyActive = true) {
    $slug = preg_replace('/[^a-z0-9-]/', '', strtolower(trim((string)$slug)));
    if ($slug === '') {
        return null;
    }

    $db = getDB();
    $sql = "SELECT * FROM basic_pages WHERE slug = ?";
    if ($onlyActive) {
        $sql .= " AND is_active = 1";
    }
    $sql .= " LIMIT 1";

    $stmt = $db->prepare($sql);
    $stmt->execute([$slug]);
    $page = $stmt->fetch();

    return $page ? normalizeBasicInfoPage($page) : null;
}

/**
 * Ensure the "ข้อมูลพื้นฐาน" menu and its child links exist.
 */
function ensureBasicInfoMenus(PDO $db) {
    static $ensured = false;
    if ($ensured) {
        return;
    }
    $ensured = true;

    try {
        $parentStmt = $db->prepare("SELECT id FROM menus WHERE title = ? LIMIT 1");
        $parentStmt->execute(['ข้อมูลพื้นฐาน']);
        $parentId = (int)($parentStmt->fetch()['id'] ?? 0);

        if ($parentId <= 0) {
            $insertParentStmt = $db->prepare("
                INSERT INTO menus (parent_id, title, url, type, icon, target, sort_order, is_active, location)
                VALUES (NULL, ?, '#', 'dropdown', 'info', '_self', 2, 1, 'header')
            ");
            $insertParentStmt->execute(['ข้อมูลพื้นฐาน']);
            $parentId = (int)$db->lastInsertId();
        }

        $definitions = getBasicInfoDefinitions();
        $existsStmt = $db->prepare("SELECT id FROM menus WHERE parent_id = ? AND (title = ? OR url = ?) LIMIT 1");
        $insertChildStmt = $db->prepare("
            INSERT INTO menus (parent_id, title, url, type, icon, target, sort_order, is_active, location)
            VALUES (?, ?, ?, 'link', ?, '_self', ?, 1, 'header')
        ");

        $order = 1;
        foreach ($definitions as $slug => $definition) {
            $url = '/basic_page.php?slug=' . $slug;
            $existsStmt->execute([$parentId, $definition['menu_title'], $url]);
            if (!$existsStmt->fetch()) {
                $insertChildStmt->execute([
                    $parentId,
                    $definition['menu_title'],
                    $url,
                    $definition['icon'],
                    $order,
                ]);
            }
            $order++;
        }

        normalizeMenuSortOrders($db, $parentId);
    } catch (Throwable $e) {
        // Ignore menu bootstrap failures so the site can continue rendering.
    }
}

/**
 * Keep the visible child menu label aligned with the editable page record.
 */
function syncBasicInfoMenuTitle(PDO $db, $slug, $menuTitle) {
    $slug = preg_replace('/[^a-z0-9-]/', '', strtolower(trim((string)$slug)));
    $menuTitle = trim((string)$menuTitle);

    if ($slug === '' || $menuTitle === '') {
        return;
    }

    try {
        $stmt = $db->prepare("UPDATE menus SET title = ? WHERE url = ?");
        $stmt->execute([$menuTitle, '/basic_page.php?slug=' . $slug]);
    } catch (Throwable $e) {
        // Ignore menu sync failures because the page content is still more important.
    }
}

// =====================================================
// Operation Reports Functions
// =====================================================

/**
 * Get operation reports by type
 */
function getOperationReports($type, $limit = 50, $onlyActive = true, $offset = 0) {
    $db = getDB();
    $limit = normalizeQueryLimit($limit, 50, 200);
    $sql = "SELECT * FROM operation_reports WHERE report_type = ?";
    if ($onlyActive) {
        $sql .= " AND is_active = 1 AND NOT (TRIM(title) = 'ทดสอบ' AND (COALESCE(content,'') LIKE '%ดหดกหด%' OR COALESCE(result_summary,'') LIKE '%ดหดกหด%'))";
    }
    $sql .= " ORDER BY sort_order ASC, created_at DESC, id DESC LIMIT ? OFFSET ?";
    $stmt = $db->prepare($sql);
    $stmt->bindValue(1, $type);
    $stmt->bindValue(2, $limit, PDO::PARAM_INT);
    $stmt->bindValue(3, max(0, (int)$offset), PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Get operation report by ID
 */
function getOperationReportById($id, $onlyActive = true) {
    $db = getDB();
    $sql = "SELECT r.*, NULLIF(u.fullname, '') AS responsible_name
            FROM operation_reports r
            LEFT JOIN users u ON u.id = r.responsible_user_id
            WHERE r.id = ?";
    if ($onlyActive) {
        $sql .= " AND r.is_active = 1";
    }
    $stmt = $db->prepare($sql . " LIMIT 1");
    $stmt->execute([(int)$id]);
    return $stmt->fetch() ?: null;
}

/**
 * Get count of operation reports by type
 */
function getOperationReportCount($type, $onlyActive = true) {
    $db = getDB();
    $sql = "SELECT COUNT(*) as cnt FROM operation_reports WHERE report_type = ?";
    if ($onlyActive) {
        $sql .= " AND is_active = 1 AND NOT (TRIM(title) = 'ทดสอบ' AND (COALESCE(content,'') LIKE '%ดหดกหด%' OR COALESCE(result_summary,'') LIKE '%ดหดกหด%'))";
    }
    $stmt = $db->prepare($sql);
    $stmt->execute([$type]);
    return (int)$stmt->fetch()['cnt'];
}

/**
 * Increment views for operation report
 */
function incrementReportViews($id) {
    $db = getDB();
    $stmt = $db->prepare("UPDATE operation_reports SET views = views + 1 WHERE id = ?");
    $stmt->execute([(int)$id]);
}

/**
 * Report type labels in Thai
 */
function getReportTypeLabel($type) {
    $definitions = getReportPageDefinitions();
    return $definitions[$type]['label'] ?? $type;
}

/**
 * Get the front-end page URL for a report type
 */
function getReportTypeUrl($type) {
    $definitions = getReportPageDefinitions();
    return $definitions[$type]['type_url'] ?? '/';
}

// =====================================================
// Sidebar Executives & Documents
// =====================================================

/**
 * Get sidebar executives
 */
function getSidebarExecutives($onlyActive = true) {
    $db = getDB();
    $sql = "SELECT * FROM sidebar_executives";
    if ($onlyActive) {
        $sql .= " WHERE is_active = 1";
    }
    $sql .= " ORDER BY sort_order ASC, id ASC";
    $stmt = $db->query($sql);
    return $stmt->fetchAll();
}

/**
 * Show only available document groups on public previews.
 */
function getPublicDownloadGroups(): array {
    static $groups;
    if ($groups !== null) return $groups;
    $groups = [];
    $rows = getDB()->query("SELECT id, title, file_path, file_url, category FROM (
        SELECT id, title, file_path, file_url, COALESCE(NULLIF(TRIM(doc_category), ''), 'ทั่วไป') AS category,
            ROW_NUMBER() OVER (PARTITION BY COALESCE(NULLIF(TRIM(doc_category), ''), 'ทั่วไป') ORDER BY sort_order, id DESC) AS position
        FROM downloads WHERE is_active = 1 AND (COALESCE(file_path, '') <> '' OR COALESCE(file_url, '') <> '')
    ) ranked WHERE position <= 10 ORDER BY category, position");
    foreach ($rows as $row) {
        if (isDownloadAvailable($row)) $groups[$row['category']][] = $row;
    }
    return $groups;
}

/**
 * Get doc categories
 */
function getDocCategories() {
    require_once __DIR__ . '/gdrive_storage.php';
    try {
        return gdriveAllDocCategories(getDB());
    } catch (Throwable $e) {
        return [
            'คู่มือ/แนวทาง สกร.',
            'นโยบาย/แผนการศึกษา',
            'พ.ร.บ./กฎหมายการศึกษา',
            'ข้าราชการครู/วPA',
            'พนักงานราชการ/สิทธิประโยชน์',
            'คำสั่ง',
            'หนังสือราชการ',
            'เรื่องน่ารู้พระราชประวัติ ร.9',
            'คู่มือ/แนวทาง',
            'กฎหมาย',
            'หลักสูตร',
            'เอกสารวิชาการ',
            'ทั่วไป'
        ];
    }
}

/**
 * Get downloads by category
 */
function getDownloadsByCategory($category, $limit = 50, $onlyActive = true) {
    $db = getDB();
    $limit = normalizeQueryLimit($limit, 50, 200);
    $sql = "SELECT * FROM downloads WHERE doc_category = ?";
    if ($onlyActive) {
        $sql .= " AND is_active = 1";
    }
    $sql .= " ORDER BY sort_order ASC, id DESC LIMIT ?";
    $stmt = $db->prepare($sql);
    $stmt->bindValue(1, $category);
    $stmt->bindValue(2, $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Shorten long Thai news category labels into compact micro-tag badges for card footers.
 */
function newsCategoryShortTag(string $raw): array {
    $full = trim($raw);
    if ($full === '') {
        return ['label' => '', 'full' => '', 'tone' => 'neutral'];
    }
    $lower = mb_strtolower($full, 'UTF-8');
    if (str_contains($lower, 'คุณวุฒิ')) {
        return ['label' => 'คุณวุฒิ', 'full' => $full, 'tone' => 'blue'];
    }
    if (str_contains($lower, 'พัฒนาตนเอง') || str_contains($lower, 'พัฒนาตน')) {
        return ['label' => 'พัฒนาตนเอง', 'full' => $full, 'tone' => 'emerald'];
    }
    if (str_contains($lower, 'ตลอดชีวิต')) {
        return ['label' => 'ตลอดชีวิต', 'full' => $full, 'tone' => 'violet'];
    }
    if (str_contains($lower, 'ประชาสัมพันธ์')) {
        return ['label' => 'ประชาสัมพันธ์', 'full' => $full, 'tone' => 'slate'];
    }
    if (str_contains($lower, 'กิจกรรม')) {
        return ['label' => 'กิจกรรม', 'full' => $full, 'tone' => 'sky'];
    }
    if (str_contains($lower, 'วิชาการ') || str_contains($lower, 'บทความ')) {
        return ['label' => 'วิชาการ', 'full' => $full, 'tone' => 'amber'];
    }
    if (str_contains($lower, 'วิจัย') || str_contains($lower, 'ผลงาน')) {
        return ['label' => 'ผลงาน/วิจัย', 'full' => $full, 'tone' => 'teal'];
    }
    if (str_contains($lower, 'ประกาศ')) {
        return ['label' => 'ประกาศ', 'full' => $full, 'tone' => 'rose'];
    }
    if (str_contains($lower, 'คำสั่ง')) {
        return ['label' => 'คำสั่ง', 'full' => $full, 'tone' => 'amber'];
    }
    $short = preg_replace('/^การเรียนรู้(?:เพื่อ(?:การ)?)?/u', '', $full) ?? $full;
    $short = trim($short) !== '' ? trim($short) : $full;
    if (mb_strlen($short, 'UTF-8') > 16) {
        $short = mb_substr($short, 0, 15, 'UTF-8') . '…';
    }
    return ['label' => $short, 'full' => $full, 'tone' => 'neutral'];
}

function renderNewsCategoryTag(string $raw, bool $onCover = false): string {
    $tag = newsCategoryShortTag($raw);
    if ($tag['label'] === '') {
        return '';
    }
    $extra = $onCover ? ' is-on-cover' : '';
    return '<span class="news-cat-tag' . $extra . ' is-tone-' . e($tag['tone']) . '" title="' . e($tag['full']) . '">' . e($tag['label']) . '</span>';
}
