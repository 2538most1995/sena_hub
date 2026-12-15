<?php
/**
 * CMS Core
 *
 * A small service layer for the new page builder. It intentionally avoids
 * depending on includes/functions.php so it can be loaded by config/database.php.
 */

function cmsNormalizeSlug($value) {
    $slug = strtolower(trim((string)$value));
    $slug = preg_replace('/\s+/', '-', $slug);
    $slug = preg_replace('/[^a-z0-9\-]/', '', $slug);
    $slug = preg_replace('/-+/', '-', $slug);
    return trim((string)$slug, '-');
}

function cmsCleanText($value, $maxLength = null) {
    $value = trim((string)$value);
    if ($maxLength !== null && function_exists('mb_substr')) {
        return mb_substr($value, 0, (int)$maxLength);
    }
    if ($maxLength !== null) {
        return substr($value, 0, (int)$maxLength);
    }
    return $value;
}

function cmsEscape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function cmsBaseUrl() {
    return defined('BASE_URL') ? BASE_URL : '';
}

function cmsJsonEncode($value) {
    return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

function cmsJsonDecode($value, $fallback = []) {
    $decoded = json_decode((string)$value, true);
    return is_array($decoded) ? $decoded : $fallback;
}

function cmsTableExists(PDO $pdo, $table) {
    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) AS total
            FROM information_schema.TABLES
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = ?
        ");
        $stmt->execute([$table]);
        return (int)$stmt->fetchColumn() > 0;
    } catch (Throwable $e) {
        return false;
    }
}

function cmsColumnExists(PDO $pdo, $table, $column) {
    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) AS total
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = ?
              AND COLUMN_NAME = ?
        ");
        $stmt->execute([$table, $column]);
        return (int)$stmt->fetchColumn() > 0;
    } catch (Throwable $e) {
        return false;
    }
}

function cmsEnsureTables(PDO $pdo) {
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `cms_pages` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `legacy_source` VARCHAR(120) DEFAULT NULL,
                `title` VARCHAR(255) NOT NULL,
                `slug` VARCHAR(160) NOT NULL UNIQUE,
                `page_type` VARCHAR(60) NOT NULL DEFAULT 'custom',
                `summary` TEXT DEFAULT NULL,
                `status` ENUM('draft','review','published','archived') NOT NULL DEFAULT 'draft',
                `template` VARCHAR(80) NOT NULL DEFAULT 'standard',
                `accent_color` VARCHAR(20) DEFAULT '#0d47a1',
                `card_radius` INT NOT NULL DEFAULT 18,
                `layout_width` INT NOT NULL DEFAULT 1280,
                `is_system` TINYINT(1) NOT NULL DEFAULT 0,
                `sort_order` INT NOT NULL DEFAULT 0,
                `published_at` DATETIME DEFAULT NULL,
                `created_by` INT DEFAULT NULL,
                `updated_by` INT DEFAULT NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY `idx_cms_pages_legacy_source` (`legacy_source`),
                KEY `idx_cms_pages_status_order` (`status`, `sort_order`, `id`),
                KEY `idx_cms_pages_type` (`page_type`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `cms_sections` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `page_id` INT NOT NULL,
                `section_type` VARCHAR(60) NOT NULL DEFAULT 'rich_text',
                `title` VARCHAR(255) DEFAULT NULL,
                `subtitle` VARCHAR(500) DEFAULT NULL,
                `icon` VARCHAR(80) DEFAULT 'layout-template',
                `content` LONGTEXT DEFAULT NULL,
                `settings_json` LONGTEXT DEFAULT NULL,
                `sort_order` INT NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                KEY `idx_cms_sections_page_order` (`page_id`, `is_active`, `sort_order`, `id`),
                CONSTRAINT `fk_cms_sections_page` FOREIGN KEY (`page_id`) REFERENCES `cms_pages` (`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `cms_blocks` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `section_id` INT NOT NULL,
                `block_type` VARCHAR(60) NOT NULL DEFAULT 'card',
                `title` VARCHAR(255) DEFAULT NULL,
                `content` TEXT DEFAULT NULL,
                `image_id` INT DEFAULT NULL,
                `image_url` VARCHAR(500) DEFAULT NULL,
                `icon` VARCHAR(80) DEFAULT 'sparkles',
                `button_text` VARCHAR(120) DEFAULT NULL,
                `link_url` VARCHAR(500) DEFAULT NULL,
                `settings_json` LONGTEXT DEFAULT NULL,
                `sort_order` INT NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                KEY `idx_cms_blocks_section_order` (`section_id`, `is_active`, `sort_order`, `id`),
                CONSTRAINT `fk_cms_blocks_section` FOREIGN KEY (`section_id`) REFERENCES `cms_sections` (`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `media_assets` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `filename` VARCHAR(255) NOT NULL,
                `original_name` VARCHAR(255) DEFAULT NULL,
                `path` VARCHAR(500) NOT NULL,
                `folder_id` INT DEFAULT NULL,
                `mime_type` VARCHAR(120) DEFAULT NULL,
                `file_size` INT DEFAULT 0,
                `width` INT DEFAULT NULL,
                `height` INT DEFAULT NULL,
                `alt_text` VARCHAR(255) DEFAULT NULL,
                `focal_x` TINYINT UNSIGNED NOT NULL DEFAULT 50,
                `focal_y` TINYINT UNSIGNED NOT NULL DEFAULT 50,
                `created_by` INT DEFAULT NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                KEY `idx_media_assets_created` (`created_at`),
                KEY `idx_media_assets_folder` (`folder_id`),
                KEY `idx_media_assets_mime` (`mime_type`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `media_folders` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `name` VARCHAR(160) NOT NULL,
                `slug` VARCHAR(120) NOT NULL UNIQUE,
                `description` VARCHAR(255) DEFAULT NULL,
                `sort_order` INT NOT NULL DEFAULT 0,
                `is_system` TINYINT(1) NOT NULL DEFAULT 0,
                `created_by` INT DEFAULT NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                KEY `idx_media_folders_order` (`sort_order`, `name`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        cmsEnsureMediaLibrarySchema($pdo);

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `cms_revisions` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `page_id` INT NOT NULL,
                `snapshot_json` LONGTEXT NOT NULL,
                `note` VARCHAR(255) DEFAULT NULL,
                `created_by` INT DEFAULT NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                KEY `idx_cms_revisions_page` (`page_id`, `created_at`),
                CONSTRAINT `fk_cms_revisions_page` FOREIGN KEY (`page_id`) REFERENCES `cms_pages` (`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `cms_publish_logs` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `page_id` INT NOT NULL,
                `action` VARCHAR(40) NOT NULL,
                `status_from` VARCHAR(40) DEFAULT NULL,
                `status_to` VARCHAR(40) DEFAULT NULL,
                `user_id` INT DEFAULT NULL,
                `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                KEY `idx_cms_publish_logs_page` (`page_id`, `created_at`),
                CONSTRAINT `fk_cms_publish_logs_page` FOREIGN KEY (`page_id`) REFERENCES `cms_pages` (`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        cmsSeedDefaultPages($pdo);
    } catch (Throwable $e) {
        // Automatic schema sync should never take the public site down.
    }
}

function cmsGetPageTypeOptions() {
    return [
        'home' => ['label' => 'หน้าแรก', 'icon' => 'home', 'accent' => '#0d47a1'],
        'basic' => ['label' => 'ข้อมูลพื้นฐาน', 'icon' => 'landmark', 'accent' => '#0d47a1'],
        'report' => ['label' => 'รายงานผลดำเนินงาน', 'icon' => 'clipboard-list', 'accent' => '#0f766e'],
        'custom' => ['label' => 'หน้ากำหนดเอง', 'icon' => 'file-text', 'accent' => '#2563eb'],
        'landing' => ['label' => 'หน้า Landing', 'icon' => 'panel-top', 'accent' => '#7c3aed'],
    ];
}

function cmsGetSectionTypeOptions() {
    return [
        'hero' => [
            'label' => 'Hero Banner',
            'description' => 'หัวหน้าพร้อมข้อความนำ ปุ่ม และรูปภาพ',
            'icon' => 'panel-top',
            'defaults' => ['background' => 'soft', 'spacing' => 'large', 'layout' => 'split'],
        ],
        'rich_text' => [
            'label' => 'Rich Text',
            'description' => 'เนื้อหาข้อความยาว ตาราง และรายการ',
            'icon' => 'text',
            'defaults' => ['background' => 'white', 'spacing' => 'normal', 'layout' => 'article'],
        ],
        'card_grid' => [
            'label' => 'Card Grid',
            'description' => 'ชุดการ์ดข้อมูลพร้อมรูป ไอคอน และปุ่ม',
            'icon' => 'layout-grid',
            'defaults' => ['background' => 'white', 'spacing' => 'normal', 'layout' => 'grid', 'columns' => 3],
        ],
        'gallery' => [
            'label' => 'Gallery',
            'description' => 'ชุดรูปภาพหรือกิจกรรม',
            'icon' => 'images',
            'defaults' => ['background' => 'soft', 'spacing' => 'normal', 'layout' => 'masonry', 'columns' => 3],
        ],
        'video' => [
            'label' => 'Video Embed',
            'description' => 'วิดีโอ YouTube, Facebook หรือ embed code',
            'icon' => 'play-square',
            'defaults' => ['background' => 'white', 'spacing' => 'normal', 'layout' => 'wide'],
        ],
        'faq' => [
            'label' => 'FAQ',
            'description' => 'คำถามที่พบบ่อยแบบรายการ',
            'icon' => 'circle-help',
            'defaults' => ['background' => 'white', 'spacing' => 'compact', 'layout' => 'accordion'],
        ],
        'cta' => [
            'label' => 'CTA Banner',
            'description' => 'กล่องเชิญชวนพร้อมปุ่มสำคัญ',
            'icon' => 'send',
            'defaults' => ['background' => 'accent', 'spacing' => 'normal', 'layout' => 'center'],
        ],
        'announcement' => [
            'label' => 'Announcement',
            'description' => 'ประกาศหรือข้อความสำคัญ',
            'icon' => 'megaphone',
            'defaults' => ['background' => 'tint', 'spacing' => 'compact', 'layout' => 'notice'],
        ],
    ];
}

function cmsNormalizeStatus($status) {
    $status = strtolower(trim((string)$status));
    return in_array($status, ['draft', 'review', 'published', 'archived'], true) ? $status : 'draft';
}

function cmsNormalizeSectionType($type) {
    $type = strtolower(trim((string)$type));
    return array_key_exists($type, cmsGetSectionTypeOptions()) ? $type : 'rich_text';
}

function cmsDefaultSectionContent($type) {
    $type = cmsNormalizeSectionType($type);
    $defaults = [
        'hero' => '<p>เขียนข้อความนำของหน้า พร้อมเพิ่มรูปภาพและปุ่มตามต้องการ</p>',
        'rich_text' => '<p>เริ่มเขียนเนื้อหาของ Section นี้ได้ที่นี่</p>',
        'card_grid' => '<p>จัดกลุ่มข้อมูลสำคัญเป็นการ์ด พร้อมปรับจำนวนคอลัมน์หรือจัดตำแหน่งแบบอิสระได้</p>',
        'gallery' => '<p>เพิ่มรูปภาพหรือกิจกรรม แล้วจัดตำแหน่งรูปในกริดหรือแบบอิสระได้</p>',
        'video' => '<p>เพิ่มวิดีโอ YouTube, Facebook หรือ iframe embed code ได้หลายรายการ</p>',
        'faq' => '<p>เพิ่มคำถามที่พบบ่อยเพื่อช่วยให้ผู้เข้าชมค้นหาคำตอบได้เร็วขึ้น</p>',
        'cta' => '<p>เขียนข้อความเชิญชวนให้ผู้เข้าชมดำเนินการต่อ</p>',
        'announcement' => '<p>เขียนประกาศหรือข้อความสำคัญของหน่วยงาน</p>',
    ];
    return $defaults[$type] ?? '<p>เริ่มเขียนเนื้อหาของ Section นี้ได้ที่นี่</p>';
}

function cmsDefaultSectionSettings($type, array $overrides = []) {
    $type = cmsNormalizeSectionType($type);
    $options = cmsGetSectionTypeOptions();
    $settings = $options[$type]['defaults'] ?? [];

    if ($type === 'video') {
        $settings['embeds'] = [[
            'title' => 'วิดีโอ 1',
            'url' => '',
            'code' => '',
            'title_font_size' => 16,
            'width' => 100,
            'x' => 0,
            'y' => 0,
            'height' => 360,
        ]];
    } elseif ($type === 'cta') {
        $settings['button_text'] = 'ดูเพิ่มเติม';
        $settings['link_url'] = '#';
    }

    return array_merge($settings, $overrides);
}

function cmsDefaultBlocksForSection($type) {
    $type = cmsNormalizeSectionType($type);
    if ($type === 'card_grid') {
        return [
            ['block_type' => 'card', 'title' => 'หัวข้อการ์ด 1', 'content' => 'เขียนรายละเอียดสั้น ๆ ของการ์ดนี้', 'icon' => 'sparkles', 'settings' => ['color' => '#0d47a1', 'width' => 32, 'x' => 0, 'y' => 0, 'height' => 280]],
            ['block_type' => 'card', 'title' => 'หัวข้อการ์ด 2', 'content' => 'เพิ่มข้อมูล จุดเด่น หรือบริการที่ต้องการนำเสนอ', 'icon' => 'badge-check', 'settings' => ['color' => '#0f766e', 'width' => 32, 'x' => 34, 'y' => 0, 'height' => 280]],
            ['block_type' => 'card', 'title' => 'หัวข้อการ์ด 3', 'content' => 'เชื่อมลิงก์หรือเพิ่มปุ่มได้จาก Card Editor', 'icon' => 'arrow-up-right', 'settings' => ['color' => '#b45309', 'width' => 32, 'x' => 68, 'y' => 0, 'height' => 280]],
        ];
    }
    if ($type === 'gallery') {
        return [
            ['block_type' => 'image', 'title' => 'รูปภาพ 1', 'content' => 'คำบรรยายรูปภาพ', 'icon' => 'image', 'settings' => ['width' => 32, 'x' => 0, 'y' => 0, 'height' => 260]],
            ['block_type' => 'image', 'title' => 'รูปภาพ 2', 'content' => 'คำบรรยายรูปภาพ', 'icon' => 'image', 'settings' => ['width' => 32, 'x' => 34, 'y' => 0, 'height' => 260]],
            ['block_type' => 'image', 'title' => 'รูปภาพ 3', 'content' => 'คำบรรยายรูปภาพ', 'icon' => 'image', 'settings' => ['width' => 32, 'x' => 68, 'y' => 0, 'height' => 260]],
        ];
    }
    if ($type === 'faq') {
        return [
            ['block_type' => 'faq', 'title' => 'คำถามที่พบบ่อย 1', 'content' => 'เขียนคำตอบของคำถามนี้', 'icon' => 'circle-help'],
            ['block_type' => 'faq', 'title' => 'คำถามที่พบบ่อย 2', 'content' => 'เพิ่มรายละเอียดคำตอบให้ชัดเจน', 'icon' => 'circle-help'],
        ];
    }
    return [];
}

function cmsSeedSectionStarterBlocks(PDO $pdo, $sectionId, $type) {
    foreach (cmsDefaultBlocksForSection($type) as $index => $block) {
        $block['sort_order'] = ($index + 1) * 10;
        cmsCreateBlock($pdo, (int)$sectionId, $block);
    }
}

function cmsNormalizeSectionEmbeds($items) {
    if (!is_array($items)) {
        return [];
    }
    $normalized = [];
    foreach ($items as $index => $item) {
        if (!is_array($item)) {
            continue;
        }
        $title = cmsCleanText($item['title'] ?? ('วิดีโอ ' . ((int)$index + 1)), 255);
        $url = trim((string)($item['url'] ?? ''));
        $code = trim((string)($item['code'] ?? ''));
        $hasContent = $title !== '' || $url !== '' || $code !== '';
        if (!$hasContent && count($items) > 1) {
            continue;
        }
        $normalized[] = [
            'title' => $title !== '' ? $title : 'วิดีโอ ' . (count($normalized) + 1),
            'url' => $url,
            'code' => $code,
            'title_font_size' => max(12, min(34, (int)($item['title_font_size'] ?? 16))),
            'width' => max(10, min(100, (int)($item['width'] ?? 100))),
            'x' => max(0, min(100, (int)($item['x'] ?? 0))),
            'y' => max(0, min(4000, (int)($item['y'] ?? 0))),
            'height' => max(120, min(1600, (int)($item['height'] ?? 360))),
        ];
    }
    return $normalized;
}

function cmsNormalizeHexColor($value, $fallback = '#0d47a1') {
    $value = trim((string)$value);
    return preg_match('/^#[0-9a-fA-F]{6}$/', $value) ? strtolower($value) : $fallback;
}

function cmsNormalizeNewsGridStyle($value) {
    $value = strtolower(trim((string)$value));
    $allowed = ['classic-grid', 'bento-grid', 'masonry-grid', 'dynamic-grid', 'spotlight-list'];
    return in_array($value, $allowed, true) ? $value : 'dynamic-grid';
}

function cmsUniqueSlug(PDO $pdo, $slugSeed, $ignoreId = 0) {
    $base = cmsNormalizeSlug($slugSeed);
    if ($base === '') {
        $base = 'page-' . substr(md5((string)microtime(true)), 0, 8);
    }

    $candidate = $base;
    $counter = 2;
    while (true) {
        $sql = "SELECT id FROM cms_pages WHERE slug = ?";
        $params = [$candidate];
        if ((int)$ignoreId > 0) {
            $sql .= " AND id <> ?";
            $params[] = (int)$ignoreId;
        }
        $stmt = $pdo->prepare($sql . " LIMIT 1");
        $stmt->execute($params);
        if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
            return $candidate;
        }
        $candidate = $base . '-' . $counter;
        $counter++;
    }
}

function cmsSeedDefaultPages(PDO $pdo) {
    cmsUpsertSeedPage($pdo, [
        'legacy_source' => 'home',
        'title' => 'หน้าแรก',
        'slug' => 'home',
        'page_type' => 'home',
        'summary' => 'หน้าแรกของเว็บไซต์และ Main Content หลัก',
        'status' => 'published',
        'template' => 'homepage',
        'accent_color' => '#0d47a1',
        'is_system' => 1,
        'sort_order' => 1,
    ]);

    if (cmsTableExists($pdo, 'custom_pages')) {
        $rows = $pdo->query("SELECT * FROM custom_pages ORDER BY sort_order ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $row) {
            cmsUpsertSeedPage($pdo, [
                'legacy_source' => 'custom:' . (int)$row['id'],
                'title' => (string)$row['title'],
                'slug' => (string)$row['slug'],
                'page_type' => 'custom',
                'summary' => (string)($row['intro_text'] ?? ''),
                'status' => !empty($row['is_active']) ? 'published' : 'draft',
                'template' => 'standard',
                'accent_color' => '#2563eb',
                'is_system' => 0,
                'sort_order' => 100 + (int)($row['sort_order'] ?? 0),
            ]);
        }
    }

    if (cmsTableExists($pdo, 'basic_pages')) {
        $rows = $pdo->query("SELECT * FROM basic_pages ORDER BY sort_order ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $row) {
            cmsUpsertSeedPage($pdo, [
                'legacy_source' => 'basic:' . (string)$row['slug'],
                'title' => (string)($row['menu_title'] ?: $row['page_title']),
                'slug' => (string)$row['slug'],
                'page_type' => 'basic',
                'summary' => (string)($row['intro_text'] ?? ''),
                'status' => !empty($row['is_active']) ? 'published' : 'draft',
                'template' => 'basic',
                'accent_color' => (string)($row['accent_color'] ?: '#0d47a1'),
                'card_radius' => (int)($row['card_radius'] ?? 18),
                'is_system' => 1,
                'sort_order' => 200 + (int)($row['sort_order'] ?? 0),
            ]);
        }
    }

    $reportSeeds = [
        ['legacy_source' => 'report:lifelong', 'title' => 'การเรียนรู้ตลอดชีวิต', 'slug' => 'lifelong-learning', 'summary' => 'รายงานโครงการและกิจกรรมด้านการเรียนรู้ตลอดชีวิต', 'sort_order' => 310, 'accent_color' => '#0d47a1'],
        ['legacy_source' => 'report:self_development', 'title' => 'การพัฒนาตนเอง', 'slug' => 'self-development', 'summary' => 'รายงานกิจกรรมพัฒนาทักษะและศักยภาพประชาชน', 'sort_order' => 320, 'accent_color' => '#0f766e'],
        ['legacy_source' => 'report:qualification', 'title' => 'คุณวุฒิตามระดับ', 'slug' => 'qualification-learning', 'summary' => 'รายงานการเรียนรู้เพื่อยกระดับคุณวุฒิทางการศึกษา', 'sort_order' => 330, 'accent_color' => '#b45309'],
    ];
    foreach ($reportSeeds as $seed) {
        $seed['page_type'] = 'report';
        $seed['status'] = 'published';
        $seed['template'] = 'report';
        $seed['is_system'] = 1;
        cmsUpsertSeedPage($pdo, $seed);
    }
}

function cmsUpsertSeedPage(PDO $pdo, array $data) {
    $legacySource = cmsCleanText($data['legacy_source'] ?? '', 120);
    if ($legacySource === '') {
        return null;
    }

    $stmt = $pdo->prepare("SELECT * FROM cms_pages WHERE legacy_source = ? LIMIT 1");
    $stmt->execute([$legacySource]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existing) {
        $pageId = (int)$existing['id'];
        cmsEnsureStarterSections($pdo, $pageId, $data, $existing);
        return $pageId;
    }

    $slug = cmsUniqueSlug($pdo, $data['slug'] ?? $data['title'] ?? 'page');
    $insert = $pdo->prepare("
        INSERT INTO cms_pages (
            legacy_source, title, slug, page_type, summary, status, template, accent_color,
            card_radius, layout_width, is_system, sort_order, published_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $status = cmsNormalizeStatus($data['status'] ?? 'draft');
    $insert->execute([
        $legacySource,
        cmsCleanText($data['title'] ?? 'Untitled Page', 255),
        $slug,
        cmsCleanText($data['page_type'] ?? 'custom', 60),
        cmsCleanText($data['summary'] ?? ''),
        $status,
        cmsCleanText($data['template'] ?? 'standard', 80),
        cmsNormalizeHexColor($data['accent_color'] ?? '#0d47a1'),
        max(4, min(40, (int)($data['card_radius'] ?? 18))),
        max(960, min(1600, (int)($data['layout_width'] ?? 1280))),
        !empty($data['is_system']) ? 1 : 0,
        (int)($data['sort_order'] ?? 0),
        $status === 'published' ? date('Y-m-d H:i:s') : null,
    ]);

    $pageId = (int)$pdo->lastInsertId();
    cmsEnsureStarterSections($pdo, $pageId, $data, null);
    return $pageId;
}

function cmsEnsureStarterSections(PDO $pdo, $pageId, array $seed, $existingPage = null) {
    $countStmt = $pdo->prepare("SELECT COUNT(*) AS total FROM cms_sections WHERE page_id = ?");
    $countStmt->execute([(int)$pageId]);
    $total = (int)($countStmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);
    $legacySource = (string)($seed['legacy_source'] ?? '');

    if ($total > 0) {
        if ($legacySource === 'home' && cmsTableExists($pdo, 'homepage_sections') && cmsPageLooksLikeStarter($pdo, (int)$pageId)) {
            $pdo->prepare("DELETE FROM cms_sections WHERE page_id = ?")->execute([(int)$pageId]);
            cmsSeedHomeSections($pdo, (int)$pageId);
        } elseif ($legacySource === 'home' && cmsTableExists($pdo, 'homepage_sections')) {
            cmsSyncHomeLegacySections($pdo, (int)$pageId);
        }
        return;
    }

    if ($legacySource === 'home' && cmsTableExists($pdo, 'homepage_sections')) {
        cmsSeedHomeSections($pdo, (int)$pageId);
        return;
    }

    if (strpos($legacySource, 'basic:') === 0 && cmsTableExists($pdo, 'basic_pages')) {
        $slug = substr($legacySource, strlen('basic:'));
        cmsSeedBasicPageSections($pdo, (int)$pageId, $slug);
        return;
    }

    cmsCreateSection($pdo, (int)$pageId, [
        'section_type' => 'hero',
        'title' => $seed['title'] ?? 'หน้าใหม่',
        'subtitle' => $seed['summary'] ?? '',
        'content' => '',
        'settings' => ['background' => 'soft', 'spacing' => 'large', 'layout' => 'split'],
        'sort_order' => 10,
    ]);

    cmsCreateSection($pdo, (int)$pageId, [
        'section_type' => $seed['page_type'] === 'report' ? 'card_grid' : 'rich_text',
        'title' => $seed['page_type'] === 'report' ? 'รายการรายงาน' : 'เนื้อหาหลัก',
        'subtitle' => '',
        'content' => $seed['page_type'] === 'report'
            ? 'เพิ่มการ์ดหรือเชื่อมรายการรายงานผลดำเนินงานของหน้านี้'
            : '<p>เริ่มเขียนเนื้อหาของหน้านี้ได้จากแผงตั้งค่าด้านขวา</p>',
        'settings' => ['background' => 'white', 'spacing' => 'normal', 'layout' => 'article', 'columns' => 3],
        'sort_order' => 20,
    ]);
}

function cmsPageLooksLikeStarter(PDO $pdo, $pageId) {
    $legacyCount = 0;
    if (cmsTableExists($pdo, 'homepage_sections')) {
        $legacyCount = (int)$pdo->query("SELECT COUNT(*) FROM homepage_sections WHERE page_id IS NULL")->fetchColumn();
    }
    if ($legacyCount === 0) {
        return false;
    }

    $stmt = $pdo->prepare("
        SELECT title, section_type
        FROM cms_sections
        WHERE page_id = ?
        ORDER BY sort_order ASC, id ASC
    ");
    $stmt->execute([(int)$pageId]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (count($rows) > 2) {
        return false;
    }

    $titles = array_map(static function ($row) {
        return trim((string)($row['title'] ?? ''));
    }, $rows);

    return in_array('หน้าแรก', $titles, true) || in_array('เนื้อหาหลัก', $titles, true);
}

function cmsSeedHomeSections(PDO $pdo, $pageId) {
    $rows = $pdo->query("
        SELECT *
        FROM homepage_sections
        WHERE page_id IS NULL
        ORDER BY sort_order ASC, id ASC
    ")->fetchAll(PDO::FETCH_ASSOC);

    if (empty($rows)) {
        cmsCreateSection($pdo, $pageId, [
            'section_type' => 'hero',
            'title' => 'หน้าแรก',
            'subtitle' => 'ศูนย์ส่งเสริมการเรียนรู้ระดับอำเภอเสนา',
            'settings' => ['background' => 'soft', 'spacing' => 'large', 'layout' => 'split'],
            'sort_order' => 10,
        ]);
        return;
    }

    foreach ($rows as $index => $row) {
        $sectionId = cmsCreateSectionFromLegacyHomeRow($pdo, $pageId, $row, $index);

        if (($row['section_type'] ?? '') === 'cards') {
            $cards = cmsJsonDecode($row['cards_json'] ?? '[]', []);
            foreach ($cards as $cardIndex => $card) {
                if (!is_array($card)) {
                    continue;
                }
                cmsCreateBlock($pdo, $sectionId, [
                    'block_type' => 'card',
                    'title' => (string)($card['title'] ?? ''),
                    'content' => (string)($card['text'] ?? ''),
                    'icon' => (string)($card['icon'] ?? 'sparkles'),
                    'button_text' => (string)($card['button'] ?? ''),
                    'link_url' => (string)($card['link'] ?? ''),
                    'settings' => ['color' => (string)($card['color'] ?? '#0d47a1')],
                    'sort_order' => ($cardIndex + 1) * 10,
                ]);
            }
        }
    }
}

function cmsCreateSectionFromLegacyHomeRow(PDO $pdo, $pageId, array $row, $index = 0) {
    $legacyType = (string)($row['section_type'] ?? 'content');
    $type = $legacyType === 'cards' ? 'card_grid' : ($legacyType === 'embed' ? 'video' : 'rich_text');
    if ($legacyType === 'preset') {
        $type = 'announcement';
    }

    return cmsCreateSection($pdo, $pageId, [
        'section_type' => $type,
        'title' => (string)($row['title'] ?? 'Section'),
        'subtitle' => (string)($row['subtitle'] ?? ''),
        'icon' => (string)($row['icon'] ?? 'layout-template'),
        'content' => (string)($row['content'] ?? ''),
        'settings' => [
            'legacy_homepage_section_id' => (int)($row['id'] ?? 0),
            'legacy_preset' => (string)($row['preset_key'] ?? ''),
            'background' => (string)($row['background_style'] ?? 'white'),
            'spacing' => (string)($row['padding_size'] ?? 'normal'),
            'layout' => (string)($row['layout'] ?? 'default'),
            'accent' => (string)($row['accent_color'] ?? '#0d47a1'),
        ],
        'sort_order' => (int)($row['sort_order'] ?? (($index + 1) * 10)),
        'is_active' => (int)($row['is_active'] ?? 1),
    ]);
}

function cmsSyncHomeLegacySections(PDO $pdo, $pageId) {
    $rows = $pdo->query("
        SELECT *
        FROM homepage_sections
        WHERE page_id IS NULL
        ORDER BY sort_order ASC, id ASC
    ")->fetchAll(PDO::FETCH_ASSOC);

    $findByTitle = $pdo->prepare("
        SELECT id, settings_json
        FROM cms_sections
        WHERE page_id = ? AND title = ?
        ORDER BY id ASC
        LIMIT 1
    ");
    $findByLegacyId = $pdo->prepare("
        SELECT id
        FROM cms_sections
        WHERE page_id = ? AND settings_json LIKE ?
        LIMIT 1
    ");
    $updateSettings = $pdo->prepare("UPDATE cms_sections SET settings_json = ? WHERE id = ?");

    foreach ($rows as $index => $row) {
        $legacyId = (int)($row['id'] ?? 0);
        if ($legacyId > 0) {
            $findByLegacyId->execute([(int)$pageId, '%"legacy_homepage_section_id":' . $legacyId . '%']);
            if ($findByLegacyId->fetch(PDO::FETCH_ASSOC)) {
                continue;
            }
        }

        $findByTitle->execute([(int)$pageId, (string)($row['title'] ?? '')]);
        $existing = $findByTitle->fetch(PDO::FETCH_ASSOC);
        if ($existing) {
            $settings = cmsJsonDecode($existing['settings_json'] ?? '{}', []);
            if ($legacyId > 0 && empty($settings['legacy_homepage_section_id'])) {
                $settings['legacy_homepage_section_id'] = $legacyId;
                $updateSettings->execute([cmsJsonEncode($settings), (int)$existing['id']]);
            }
            continue;
        }

        cmsCreateSectionFromLegacyHomeRow($pdo, $pageId, $row, $index);
    }
}

function cmsSeedBasicPageSections(PDO $pdo, $pageId, $slug) {
    $stmt = $pdo->prepare("SELECT * FROM basic_pages WHERE slug = ? LIMIT 1");
    $stmt->execute([$slug]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return;
    }

    cmsCreateSection($pdo, $pageId, [
        'section_type' => 'hero',
        'title' => (string)($row['page_title'] ?: $row['menu_title']),
        'subtitle' => (string)($row['intro_text'] ?? ''),
        'content' => (string)($row['summary_text'] ?? ''),
        'settings' => [
            'kicker' => (string)($row['hero_kicker'] ?? ''),
            'image_url' => (string)($row['hero_image'] ?? ''),
            'background' => 'soft',
            'spacing' => 'large',
            'layout' => 'split',
        ],
        'sort_order' => 10,
    ]);

    $highlights = cmsJsonDecode($row['highlight_items'] ?? '[]', []);
    if (!empty($highlights)) {
        $sectionId = cmsCreateSection($pdo, $pageId, [
            'section_type' => 'card_grid',
            'title' => 'ประเด็นสำคัญ',
            'subtitle' => '',
            'content' => '',
            'settings' => ['background' => 'white', 'spacing' => 'normal', 'layout' => 'grid', 'columns' => 3],
            'sort_order' => 20,
        ]);
        foreach ($highlights as $index => $highlight) {
            cmsCreateBlock($pdo, $sectionId, [
                'block_type' => 'card',
                'title' => 'ประเด็นที่ ' . ($index + 1),
                'content' => (string)$highlight,
                'icon' => 'check-circle',
                'sort_order' => ($index + 1) * 10,
            ]);
        }
    }

    cmsCreateSection($pdo, $pageId, [
        'section_type' => 'rich_text',
        'title' => (string)($row['summary_title'] ?: 'รายละเอียด'),
        'subtitle' => '',
        'content' => (string)($row['content'] ?? ''),
        'settings' => ['background' => 'white', 'spacing' => 'normal', 'layout' => 'article'],
        'sort_order' => 30,
    ]);
}

function cmsGetPageList(PDO $pdo, array $filters = []) {
    $where = [];
    $params = [];

    if (!empty($filters['status']) && $filters['status'] !== 'all') {
        $where[] = 'status = ?';
        $params[] = cmsNormalizeStatus($filters['status']);
    }
    if (!empty($filters['type']) && $filters['type'] !== 'all') {
        $where[] = 'page_type = ?';
        $params[] = cmsCleanText($filters['type'], 60);
    }
    if (!empty($filters['q'])) {
        $where[] = '(title LIKE ? OR slug LIKE ? OR summary LIKE ?)';
        $query = '%' . trim((string)$filters['q']) . '%';
        $params[] = $query;
        $params[] = $query;
        $params[] = $query;
    }

    $sql = "
        SELECT p.*,
               (SELECT COUNT(*) FROM cms_sections s WHERE s.page_id = p.id) AS section_count,
               (SELECT COUNT(*) FROM cms_revisions r WHERE r.page_id = p.id) AS revision_count
        FROM cms_pages p
    ";
    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY p.sort_order ASC, p.updated_at DESC, p.id DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function cmsGetDashboardStats(PDO $pdo) {
    $stats = [
        'pages' => 0,
        'drafts' => 0,
        'published' => 0,
        'sections' => 0,
        'media' => 0,
        'recent' => [],
    ];

    try {
        $stats['pages'] = (int)$pdo->query("SELECT COUNT(*) FROM cms_pages")->fetchColumn();
        $stats['drafts'] = (int)$pdo->query("SELECT COUNT(*) FROM cms_pages WHERE status IN ('draft','review')")->fetchColumn();
        $stats['published'] = (int)$pdo->query("SELECT COUNT(*) FROM cms_pages WHERE status = 'published'")->fetchColumn();
        $stats['sections'] = (int)$pdo->query("SELECT COUNT(*) FROM cms_sections")->fetchColumn();
        $stats['media'] = (int)$pdo->query("SELECT COUNT(*) FROM media_assets")->fetchColumn();
        $stats['recent'] = $pdo->query("
            SELECT id, title, slug, status, updated_at
            FROM cms_pages
            ORDER BY updated_at DESC, id DESC
            LIMIT 6
        ")->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {}

    return $stats;
}

function cmsGetPageById(PDO $pdo, $id) {
    $stmt = $pdo->prepare("SELECT * FROM cms_pages WHERE id = ? LIMIT 1");
    $stmt->execute([(int)$id]);
    $page = $stmt->fetch(PDO::FETCH_ASSOC);
    return $page ?: null;
}

function cmsGetPageBySlug(PDO $pdo, $slug, $publishedOnly = false) {
    $slug = cmsNormalizeSlug($slug);
    if ($slug === '') {
        return null;
    }
    $sql = "SELECT * FROM cms_pages WHERE slug = ?";
    $params = [$slug];
    if ($publishedOnly) {
        $sql .= " AND status = 'published'";
    }
    $stmt = $pdo->prepare($sql . " LIMIT 1");
    $stmt->execute($params);
    $page = $stmt->fetch(PDO::FETCH_ASSOC);
    return $page ?: null;
}

function cmsGetPageForBuilder(PDO $pdo, array $query) {
    if (!empty($query['id'])) {
        return cmsGetPageById($pdo, (int)$query['id']);
    }
    if (!empty($query['slug'])) {
        return cmsGetPageBySlug($pdo, (string)$query['slug'], false);
    }

    $stmt = $pdo->query("SELECT * FROM cms_pages ORDER BY sort_order ASC, id ASC LIMIT 1");
    $page = $stmt->fetch(PDO::FETCH_ASSOC);
    return $page ?: null;
}

function cmsGetSectionsByPageId(PDO $pdo, $pageId, $includeInactive = true) {
    $sql = "
        SELECT *
        FROM cms_sections
        WHERE page_id = ?
    ";
    if (!$includeInactive) {
        $sql .= " AND is_active = 1";
    }
    $sql .= " ORDER BY sort_order ASC, id ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([(int)$pageId]);
    $sections = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$sections) return [];

    // Section editors and homepage rendering only need one block query per page.
    $sectionIds = array_map('intval',array_column($sections,'id'));
    $placeholders = implode(',',array_fill(0,count($sectionIds),'?'));
    $sql = "SELECT * FROM cms_blocks WHERE section_id IN ($placeholders)";
    if (!$includeInactive) $sql .= ' AND is_active = 1';
    $stmt = $pdo->prepare($sql . ' ORDER BY section_id ASC, sort_order ASC, id ASC');
    $stmt->execute($sectionIds);
    $blocks = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $block) {
        $block['settings'] = cmsJsonDecode($block['settings_json'] ?? '{}',[]);
        $blocks[(int)$block['section_id']][] = $block;
    }
    foreach ($sections as &$section) {
        $section['settings'] = cmsJsonDecode($section['settings_json'] ?? '{}',[]);
        $section['blocks'] = $blocks[(int)$section['id']] ?? [];
    }
    unset($section);

    return $sections;
}

function cmsGetSectionById(PDO $pdo, $id) {
    $stmt = $pdo->prepare("SELECT * FROM cms_sections WHERE id = ? LIMIT 1");
    $stmt->execute([(int)$id]);
    $section = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$section) {
        return null;
    }
    $section['settings'] = cmsJsonDecode($section['settings_json'] ?? '{}', []);
    $section['blocks'] = cmsGetBlocksBySectionId($pdo, (int)$section['id'], true);
    return $section;
}

function cmsGetBlocksBySectionId(PDO $pdo, $sectionId, $includeInactive = true) {
    $sql = "SELECT * FROM cms_blocks WHERE section_id = ?";
    if (!$includeInactive) {
        $sql .= " AND is_active = 1";
    }
    $sql .= " ORDER BY sort_order ASC, id ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([(int)$sectionId]);
    $blocks = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($blocks as &$block) {
        $block['settings'] = cmsJsonDecode($block['settings_json'] ?? '{}', []);
    }
    unset($block);
    return $blocks;
}

function cmsGetBlockById(PDO $pdo, $id) {
    $stmt = $pdo->prepare("SELECT * FROM cms_blocks WHERE id = ? LIMIT 1");
    $stmt->execute([(int)$id]);
    $block = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$block) {
        return null;
    }
    $block['settings'] = cmsJsonDecode($block['settings_json'] ?? '{}', []);
    return $block;
}

function cmsGetPageSnapshot(PDO $pdo, $pageId) {
    $page = cmsGetPageById($pdo, $pageId);
    if (!$page) {
        return null;
    }
    $page['sections'] = cmsGetSectionsByPageId($pdo, $pageId, true);
    return $page;
}

function cmsCreatePage(PDO $pdo, array $data) {
    $title = cmsCleanText($data['title'] ?? '', 255);
    if ($title === '') {
        throw new InvalidArgumentException('กรุณากรอกชื่อหน้า');
    }

    $slug = cmsUniqueSlug($pdo, $data['slug'] ?? $title);
    $type = cmsCleanText($data['page_type'] ?? 'custom', 60);
    $typeOptions = cmsGetPageTypeOptions();
    if (!array_key_exists($type, $typeOptions)) {
        $type = 'custom';
    }
    $status = cmsNormalizeStatus($data['status'] ?? 'draft');
    $accent = cmsNormalizeHexColor($data['accent_color'] ?? ($typeOptions[$type]['accent'] ?? '#0d47a1'));

    $stmt = $pdo->prepare("
        INSERT INTO cms_pages (
            title, slug, page_type, summary, status, template, accent_color,
            card_radius, layout_width, is_system, sort_order, published_at, created_by, updated_by
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $title,
        $slug,
        $type,
        cmsCleanText($data['summary'] ?? ''),
        $status,
        cmsCleanText($data['template'] ?? 'standard', 80),
        $accent,
        max(4, min(40, (int)($data['card_radius'] ?? 18))),
        max(960, min(1600, (int)($data['layout_width'] ?? 1280))),
        !empty($data['is_system']) ? 1 : 0,
        (int)($data['sort_order'] ?? 0),
        $status === 'published' ? date('Y-m-d H:i:s') : null,
        (int)($data['user_id'] ?? 0) ?: null,
        (int)($data['user_id'] ?? 0) ?: null,
    ]);

    $pageId = (int)$pdo->lastInsertId();
    cmsEnsureStarterSections($pdo, $pageId, [
        'title' => $title,
        'summary' => cmsCleanText($data['summary'] ?? ''),
        'page_type' => $type,
    ], null);
    cmsSaveRevision($pdo, $pageId, 'สร้างหน้าใหม่', (int)($data['user_id'] ?? 0));
    return $pageId;
}

function cmsUpdatePage(PDO $pdo, $id, array $data) {
    $page = cmsGetPageById($pdo, $id);
    if (!$page) {
        throw new InvalidArgumentException('ไม่พบหน้าที่ต้องการแก้ไข');
    }

    $title = cmsCleanText($data['title'] ?? $page['title'], 255);
    if ($title === '') {
        throw new InvalidArgumentException('กรุณากรอกชื่อหน้า');
    }
    $slugSeed = isset($data['slug']) ? $data['slug'] : $page['slug'];
    $slug = cmsUniqueSlug($pdo, $slugSeed, (int)$id);
    $status = cmsNormalizeStatus($data['status'] ?? $page['status']);

    $stmt = $pdo->prepare("
        UPDATE cms_pages
        SET title = ?, slug = ?, page_type = ?, summary = ?, status = ?, template = ?,
            accent_color = ?, card_radius = ?, layout_width = ?, sort_order = ?,
            published_at = CASE WHEN ? = 'published' AND published_at IS NULL THEN NOW() ELSE published_at END,
            updated_by = ?
        WHERE id = ?
    ");
    $stmt->execute([
        $title,
        $slug,
        cmsCleanText($data['page_type'] ?? $page['page_type'], 60),
        cmsCleanText($data['summary'] ?? $page['summary']),
        $status,
        cmsCleanText($data['template'] ?? $page['template'], 80),
        cmsNormalizeHexColor($data['accent_color'] ?? $page['accent_color'], '#0d47a1'),
        max(4, min(40, (int)($data['card_radius'] ?? $page['card_radius']))),
        max(960, min(1600, (int)($data['layout_width'] ?? $page['layout_width']))),
        (int)($data['sort_order'] ?? $page['sort_order']),
        $status,
        (int)($data['user_id'] ?? 0) ?: null,
        (int)$id,
    ]);

    cmsSaveRevision($pdo, (int)$id, 'บันทึกข้อมูลหน้า', (int)($data['user_id'] ?? 0));
    return true;
}

function cmsDeletePage(PDO $pdo, $id) {
    $page = cmsGetPageById($pdo, $id);
    if (!$page) {
        return false;
    }
    if (!empty($page['is_system'])) {
        throw new RuntimeException('หน้านี้เป็นหน้าระบบ ไม่สามารถลบได้');
    }
    $stmt = $pdo->prepare("DELETE FROM cms_pages WHERE id = ?");
    return $stmt->execute([(int)$id]);
}

function cmsCreateSection(PDO $pdo, $pageId, array $data) {
    $type = cmsNormalizeSectionType($data['section_type'] ?? 'rich_text');
    $options = cmsGetSectionTypeOptions();
    $settings = cmsDefaultSectionSettings($type, is_array($data['settings'] ?? null) ? $data['settings'] : []);

    $stmt = $pdo->prepare("
        INSERT INTO cms_sections (
            page_id, section_type, title, subtitle, icon, content, settings_json, sort_order, is_active
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        (int)$pageId,
        $type,
        cmsCleanText($data['title'] ?? $options[$type]['label'] ?? 'Section', 255),
        cmsCleanText($data['subtitle'] ?? '', 500),
        cmsCleanText($data['icon'] ?? $options[$type]['icon'] ?? 'layout-template', 80),
        (string)($data['content'] ?? cmsDefaultSectionContent($type)),
        cmsJsonEncode($settings),
        (int)($data['sort_order'] ?? cmsNextSectionOrder($pdo, (int)$pageId)),
        isset($data['is_active']) ? (int)!empty($data['is_active']) : 1,
    ]);
    return (int)$pdo->lastInsertId();
}

function cmsNextSectionOrder(PDO $pdo, $pageId) {
    $stmt = $pdo->prepare("SELECT COALESCE(MAX(sort_order), 0) + 10 AS next_order FROM cms_sections WHERE page_id = ?");
    $stmt->execute([(int)$pageId]);
    return (int)($stmt->fetch(PDO::FETCH_ASSOC)['next_order'] ?? 10);
}

function cmsUpdateSection(PDO $pdo, $id, array $data) {
    $section = cmsGetSectionById($pdo, $id);
    if (!$section) {
        throw new InvalidArgumentException('ไม่พบ Section ที่ต้องการแก้ไข');
    }

    $nextType = cmsNormalizeSectionType($data['section_type'] ?? $section['section_type']);
    $settings = cmsDefaultSectionSettings($nextType, $section['settings']);
    if (is_array($data['settings'] ?? null)) {
        $settings = array_merge($settings, $data['settings']);
    }

    $stmt = $pdo->prepare("
        UPDATE cms_sections
        SET section_type = ?, title = ?, subtitle = ?, icon = ?, content = ?,
            settings_json = ?, sort_order = ?, is_active = ?
        WHERE id = ?
    ");
    $stmt->execute([
        $nextType,
        cmsCleanText($data['title'] ?? $section['title'], 255),
        cmsCleanText($data['subtitle'] ?? $section['subtitle'], 500),
        cmsCleanText($data['icon'] ?? $section['icon'], 80),
        (string)($data['content'] ?? $section['content']),
        cmsJsonEncode($settings),
        (int)($data['sort_order'] ?? $section['sort_order']),
        isset($data['is_active']) ? (int)!empty($data['is_active']) : (int)$section['is_active'],
        (int)$id,
    ]);
    return true;
}

function cmsDeleteSection(PDO $pdo, $id) {
    $stmt = $pdo->prepare("DELETE FROM cms_sections WHERE id = ?");
    return $stmt->execute([(int)$id]);
}

function cmsNormalizeSectionOrders(PDO $pdo, $pageId) {
    $stmt = $pdo->prepare("SELECT id FROM cms_sections WHERE page_id = ? ORDER BY sort_order ASC, id ASC");
    $stmt->execute([(int)$pageId]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $update = $pdo->prepare("UPDATE cms_sections SET sort_order = ? WHERE id = ?");
    foreach ($rows as $index => $row) {
        $update->execute([($index + 1) * 10, (int)$row['id']]);
    }
}

function cmsMoveSection(PDO $pdo, $sectionId, $direction) {
    $section = cmsGetSectionById($pdo, $sectionId);
    if (!$section) {
        throw new InvalidArgumentException('ไม่พบ Section ที่ต้องการเลื่อน');
    }

    cmsNormalizeSectionOrders($pdo, (int)$section['page_id']);
    $section = cmsGetSectionById($pdo, $sectionId);
    $isUp = strtolower((string)$direction) === 'up';
    $operator = $isUp ? '<' : '>';
    $order = $isUp ? 'DESC' : 'ASC';

    $stmt = $pdo->prepare("
        SELECT id, sort_order
        FROM cms_sections
        WHERE page_id = ? AND sort_order {$operator} ?
        ORDER BY sort_order {$order}, id {$order}
        LIMIT 1
    ");
    $stmt->execute([(int)$section['page_id'], (int)$section['sort_order']]);
    $target = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$target) {
        return false;
    }

    $update = $pdo->prepare("UPDATE cms_sections SET sort_order = ? WHERE id = ?");
    $update->execute([(int)$target['sort_order'], (int)$section['id']]);
    $update->execute([(int)$section['sort_order'], (int)$target['id']]);
    return true;
}

function cmsDuplicateSection(PDO $pdo, $sectionId) {
    $section = cmsGetSectionById($pdo, $sectionId);
    if (!$section) {
        throw new InvalidArgumentException('ไม่พบ Section ที่ต้องการคัดลอก');
    }

    $newSectionId = cmsCreateSection($pdo, (int)$section['page_id'], [
        'section_type' => $section['section_type'],
        'title' => trim((string)$section['title']) . ' copy',
        'subtitle' => $section['subtitle'],
        'icon' => $section['icon'],
        'content' => $section['content'],
        'settings' => $section['settings'],
        'sort_order' => (int)$section['sort_order'] + 5,
        'is_active' => $section['is_active'],
    ]);

    foreach (($section['blocks'] ?? []) as $block) {
        cmsCreateBlock($pdo, $newSectionId, [
            'block_type' => $block['block_type'],
            'title' => $block['title'],
            'content' => $block['content'],
            'image_id' => $block['image_id'],
            'image_url' => $block['image_url'],
            'icon' => $block['icon'],
            'button_text' => $block['button_text'],
            'link_url' => $block['link_url'],
            'settings' => $block['settings'],
            'sort_order' => $block['sort_order'],
            'is_active' => $block['is_active'],
        ]);
    }

    cmsNormalizeSectionOrders($pdo, (int)$section['page_id']);
    return $newSectionId;
}

function cmsCreateBlock(PDO $pdo, $sectionId, array $data) {
    $stmt = $pdo->prepare("
        INSERT INTO cms_blocks (
            section_id, block_type, title, content, image_id, image_url, icon,
            button_text, link_url, settings_json, sort_order, is_active
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        (int)$sectionId,
        cmsCleanText($data['block_type'] ?? 'card', 60),
        cmsCleanText($data['title'] ?? 'การ์ดใหม่', 255),
        cmsCleanText($data['content'] ?? ''),
        !empty($data['image_id']) ? (int)$data['image_id'] : null,
        cmsCleanText($data['image_url'] ?? '', 500),
        cmsCleanText($data['icon'] ?? 'sparkles', 80),
        cmsCleanText($data['button_text'] ?? '', 120),
        cmsCleanText($data['link_url'] ?? '', 500),
        cmsJsonEncode(is_array($data['settings'] ?? null) ? $data['settings'] : []),
        (int)($data['sort_order'] ?? cmsNextBlockOrder($pdo, (int)$sectionId)),
        isset($data['is_active']) ? (int)!empty($data['is_active']) : 1,
    ]);
    return (int)$pdo->lastInsertId();
}

function cmsNextBlockOrder(PDO $pdo, $sectionId) {
    $stmt = $pdo->prepare("SELECT COALESCE(MAX(sort_order), 0) + 10 AS next_order FROM cms_blocks WHERE section_id = ?");
    $stmt->execute([(int)$sectionId]);
    return (int)($stmt->fetch(PDO::FETCH_ASSOC)['next_order'] ?? 10);
}

function cmsUpdateBlock(PDO $pdo, $id, array $data) {
    $block = cmsGetBlockById($pdo, $id);
    if (!$block) {
        throw new InvalidArgumentException('ไม่พบการ์ดที่ต้องการแก้ไข');
    }

    $settings = $block['settings'];
    if (is_array($data['settings'] ?? null)) {
        $settings = array_merge($settings, $data['settings']);
    }

    $stmt = $pdo->prepare("
        UPDATE cms_blocks
        SET block_type = ?, title = ?, content = ?, image_id = ?, image_url = ?, icon = ?,
            button_text = ?, link_url = ?, settings_json = ?, sort_order = ?, is_active = ?
        WHERE id = ?
    ");
    $stmt->execute([
        cmsCleanText($data['block_type'] ?? $block['block_type'], 60),
        cmsCleanText($data['title'] ?? $block['title'], 255),
        cmsCleanText($data['content'] ?? $block['content']),
        !empty($data['image_id']) ? (int)$data['image_id'] : ($block['image_id'] ?: null),
        cmsCleanText($data['image_url'] ?? $block['image_url'], 500),
        cmsCleanText($data['icon'] ?? $block['icon'], 80),
        cmsCleanText($data['button_text'] ?? $block['button_text'], 120),
        cmsCleanText($data['link_url'] ?? $block['link_url'], 500),
        cmsJsonEncode($settings),
        (int)($data['sort_order'] ?? $block['sort_order']),
        isset($data['is_active']) ? (int)!empty($data['is_active']) : (int)$block['is_active'],
        (int)$id,
    ]);
    return true;
}

function cmsDeleteBlock(PDO $pdo, $id) {
    $stmt = $pdo->prepare("DELETE FROM cms_blocks WHERE id = ?");
    return $stmt->execute([(int)$id]);
}

function cmsNormalizeBlockOrders(PDO $pdo, $sectionId) {
    $stmt = $pdo->prepare("SELECT id FROM cms_blocks WHERE section_id = ? ORDER BY sort_order ASC, id ASC");
    $stmt->execute([(int)$sectionId]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $update = $pdo->prepare("UPDATE cms_blocks SET sort_order = ? WHERE id = ?");
    foreach ($rows as $index => $row) {
        $update->execute([($index + 1) * 10, (int)$row['id']]);
    }
}

function cmsMoveBlock(PDO $pdo, $blockId, $direction) {
    $block = cmsGetBlockById($pdo, $blockId);
    if (!$block) {
        throw new InvalidArgumentException('ไม่พบการ์ดที่ต้องการเลื่อน');
    }

    cmsNormalizeBlockOrders($pdo, (int)$block['section_id']);
    $block = cmsGetBlockById($pdo, $blockId);
    $isUp = strtolower((string)$direction) === 'up';
    $operator = $isUp ? '<' : '>';
    $order = $isUp ? 'DESC' : 'ASC';

    $stmt = $pdo->prepare("
        SELECT id, sort_order
        FROM cms_blocks
        WHERE section_id = ? AND sort_order {$operator} ?
        ORDER BY sort_order {$order}, id {$order}
        LIMIT 1
    ");
    $stmt->execute([(int)$block['section_id'], (int)$block['sort_order']]);
    $target = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$target) {
        return false;
    }

    $update = $pdo->prepare("UPDATE cms_blocks SET sort_order = ? WHERE id = ?");
    $update->execute([(int)$target['sort_order'], (int)$block['id']]);
    $update->execute([(int)$block['sort_order'], (int)$target['id']]);
    return true;
}

function cmsDuplicateBlock(PDO $pdo, $blockId) {
    $block = cmsGetBlockById($pdo, $blockId);
    if (!$block) {
        throw new InvalidArgumentException('ไม่พบการ์ดที่ต้องการคัดลอก');
    }

    $newBlockId = cmsCreateBlock($pdo, (int)$block['section_id'], [
        'block_type' => $block['block_type'],
        'title' => trim((string)$block['title']) . ' copy',
        'content' => $block['content'],
        'image_id' => $block['image_id'],
        'image_url' => $block['image_url'],
        'icon' => $block['icon'],
        'button_text' => $block['button_text'],
        'link_url' => $block['link_url'],
        'settings' => $block['settings'],
        'sort_order' => (int)$block['sort_order'] + 5,
        'is_active' => $block['is_active'],
    ]);

    cmsNormalizeBlockOrders($pdo, (int)$block['section_id']);
    return $newBlockId;
}

function cmsSaveRevision(PDO $pdo, $pageId, $note = '', $userId = 0) {
    $snapshot = cmsGetPageSnapshot($pdo, (int)$pageId);
    if (!$snapshot) {
        return null;
    }
    $stmt = $pdo->prepare("
        INSERT INTO cms_revisions (page_id, snapshot_json, note, created_by)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([
        (int)$pageId,
        cmsJsonEncode($snapshot),
        cmsCleanText($note, 255),
        (int)$userId ?: null,
    ]);
    return (int)$pdo->lastInsertId();
}

function cmsPublishPage(PDO $pdo, $pageId, $userId = 0) {
    $page = cmsGetPageById($pdo, $pageId);
    if (!$page) {
        throw new InvalidArgumentException('ไม่พบหน้าที่ต้องการเผยแพร่');
    }
    cmsSaveRevision($pdo, (int)$pageId, 'เผยแพร่หน้า', (int)$userId);
    $stmt = $pdo->prepare("UPDATE cms_pages SET status = 'published', published_at = NOW(), updated_by = ? WHERE id = ?");
    $stmt->execute([(int)$userId ?: null, (int)$pageId]);

    $log = $pdo->prepare("
        INSERT INTO cms_publish_logs (page_id, action, status_from, status_to, user_id)
        VALUES (?, 'publish', ?, 'published', ?)
    ");
    $log->execute([(int)$pageId, (string)$page['status'], (int)$userId ?: null]);
    return true;
}

function cmsGetDefaultMediaFolders() {
    return [
        ['name' => 'CMS Media', 'slug' => 'cms', 'sort_order' => 10],
        ['name' => 'ข่าวประชาสัมพันธ์', 'slug' => 'news', 'sort_order' => 20],
        ['name' => 'จดหมายข่าว', 'slug' => 'newsletters', 'sort_order' => 30],
        ['name' => 'บทความ', 'slug' => 'articles', 'sort_order' => 40],
        ['name' => 'แบนเนอร์', 'slug' => 'banners', 'sort_order' => 50],
        ['name' => 'บุคลากร', 'slug' => 'executives', 'sort_order' => 60],
        ['name' => 'รายงาน', 'slug' => 'reports', 'sort_order' => 70],
        ['name' => 'หน้าข้อมูลพื้นฐาน', 'slug' => 'basic-pages', 'sort_order' => 80],
        ['name' => 'รูปตั้งค่าเว็บไซต์', 'slug' => 'settings', 'sort_order' => 90],
        ['name' => 'รูปในเนื้อหา', 'slug' => 'editor', 'sort_order' => 100],
        ['name' => 'ไฟล์หน้าเว็บ', 'slug' => 'site-assets', 'sort_order' => 110],
        ['name' => 'อื่น ๆ', 'slug' => 'other', 'sort_order' => 999],
    ];
}

function cmsEnsureMediaLibrarySchema(PDO $pdo) {
    try {
        if (cmsTableExists($pdo, 'media_assets') && !cmsColumnExists($pdo, 'media_assets', 'folder_id')) {
            $pdo->exec("ALTER TABLE `media_assets` ADD COLUMN `folder_id` INT DEFAULT NULL AFTER `path`");
            $pdo->exec("ALTER TABLE `media_assets` ADD KEY `idx_media_assets_folder` (`folder_id`)");
        }

        cmsSeedMediaFolders($pdo);
    } catch (Throwable $e) {
        // Media library enhancements should not prevent the CMS from loading.
    }
}

function cmsSeedMediaFolders(PDO $pdo) {
    $stmt = $pdo->prepare("
        INSERT INTO media_folders (name, slug, description, sort_order, is_system)
        VALUES (?, ?, ?, ?, 1)
        ON DUPLICATE KEY UPDATE
            name = VALUES(name),
            sort_order = VALUES(sort_order),
            is_system = 1
    ");

    foreach (cmsGetDefaultMediaFolders() as $folder) {
        $stmt->execute([
            cmsCleanText($folder['name'] ?? '', 160),
            cmsCleanText($folder['slug'] ?? '', 120),
            $folder['description'] ?? null,
            (int)($folder['sort_order'] ?? 0),
        ]);
    }
}

function cmsNormalizeMediaFolderSlug($value, $fallback = '') {
    $slug = cmsNormalizeSlug($value);
    if ($slug === '') {
        $seed = trim((string)$fallback);
        $slug = 'folder-' . substr(sha1($seed !== '' ? $seed : uniqid('', true)), 0, 8);
    }
    return substr($slug, 0, 120);
}

function cmsGetMediaFolders(PDO $pdo) {
    $stmt = $pdo->query("SELECT * FROM media_folders ORDER BY sort_order ASC, name ASC, id ASC");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function cmsGetMediaFolderById(PDO $pdo, $id) {
    $stmt = $pdo->prepare("SELECT * FROM media_folders WHERE id = ? LIMIT 1");
    $stmt->execute([(int)$id]);
    $folder = $stmt->fetch(PDO::FETCH_ASSOC);
    return $folder ?: null;
}

function cmsGetMediaFolderBySlug(PDO $pdo, $slug) {
    $stmt = $pdo->prepare("SELECT * FROM media_folders WHERE slug = ? LIMIT 1");
    $stmt->execute([cmsCleanText($slug, 120)]);
    $folder = $stmt->fetch(PDO::FETCH_ASSOC);
    return $folder ?: null;
}

function cmsResolveMediaFolderId(PDO $pdo, $folderId = 0, $fallbackSlug = 'cms') {
    $folderId = (int)$folderId;
    if ($folderId > 0 && cmsGetMediaFolderById($pdo, $folderId)) {
        return $folderId;
    }

    if ($fallbackSlug !== '') {
        $folder = cmsGetMediaFolderBySlug($pdo, $fallbackSlug);
        if ($folder) {
            return (int)$folder['id'];
        }
    }

    return null;
}

function cmsCreateMediaFolder(PDO $pdo, array $data) {
    $name = cmsCleanText($data['name'] ?? '', 160);
    if ($name === '') {
        throw new InvalidArgumentException('กรุณากรอกชื่อโฟลเดอร์');
    }

    $baseSlug = cmsNormalizeMediaFolderSlug($data['slug'] ?? $name, $name);
    $slug = $baseSlug;
    $suffix = 2;
    while (cmsGetMediaFolderBySlug($pdo, $slug)) {
        $slug = substr($baseSlug, 0, 112) . '-' . $suffix;
        $suffix++;
    }

    $stmt = $pdo->prepare("
        INSERT INTO media_folders (name, slug, description, sort_order, is_system, created_by)
        VALUES (?, ?, ?, ?, 0, ?)
    ");
    $stmt->execute([
        $name,
        $slug,
        cmsCleanText($data['description'] ?? '', 255),
        (int)($data['sort_order'] ?? 500),
        (int)($data['created_by'] ?? 0) ?: null,
    ]);

    return (int)$pdo->lastInsertId();
}

function cmsInferMediaFolderSlugFromPath($path) {
    $path = trim(str_replace('\\', '/', (string)$path), '/');
    if (strpos($path, 'uploads/') !== 0) {
        return 'other';
    }

    $parts = explode('/', $path);
    $directory = strtolower((string)($parts[1] ?? ''));
    $map = [
        'cms' => 'cms',
        'news' => 'news',
        'newsletters' => 'newsletters',
        'articles' => 'articles',
        'banners' => 'banners',
        'executives' => 'executives',
        'reports' => 'reports',
        'basic-pages' => 'basic-pages',
        'settings' => 'settings',
        'editor' => 'editor',
        'site-assets' => 'site-assets',
    ];

    return $map[$directory] ?? 'other';
}

function cmsGetMediaAssetByPath(PDO $pdo, $path) {
    $stmt = $pdo->prepare("SELECT * FROM media_assets WHERE path = ? LIMIT 1");
    $stmt->execute([cmsCleanText($path, 500)]);
    $asset = $stmt->fetch(PDO::FETCH_ASSOC);
    return $asset ?: null;
}

function cmsSyncUploadedImagesToMediaLibrary(PDO $pdo, $userId = 0) {
    $uploadsRoot = dirname(__DIR__) . '/uploads';
    $uploadsRoot = realpath($uploadsRoot);
    if (!$uploadsRoot || !is_dir($uploadsRoot)) {
        throw new RuntimeException('ไม่พบโฟลเดอร์ uploads');
    }

    $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $stats = ['scanned' => 0, 'imported' => 0, 'existing' => 0, 'updated' => 0, 'skipped' => 0];
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($uploadsRoot, FilesystemIterator::SKIP_DOTS)
    );

    foreach ($iterator as $fileInfo) {
        if (!$fileInfo->isFile()) {
            continue;
        }

        $filename = $fileInfo->getFilename();
        if ($filename === '' || $filename[0] === '.') {
            continue;
        }

        $extension = strtolower($fileInfo->getExtension());
        if (!in_array($extension, $allowedExtensions, true)) {
            $stats['skipped']++;
            continue;
        }

        $absolutePath = $fileInfo->getPathname();
        $relativePath = 'uploads/' . str_replace('\\', '/', substr($absolutePath, strlen($uploadsRoot) + 1));
        if (strpos($relativePath, '/../') !== false || strpos($relativePath, '/.') !== false) {
            $stats['skipped']++;
            continue;
        }

        $stats['scanned']++;
        $size = @getimagesize($absolutePath);
        if ($size === false || empty($size['mime'])) {
            $stats['skipped']++;
            continue;
        }

        $folderId = cmsResolveMediaFolderId($pdo, 0, cmsInferMediaFolderSlugFromPath($relativePath));
        $existing = cmsGetMediaAssetByPath($pdo, $relativePath);
        if ($existing) {
            $stats['existing']++;
            if (empty($existing['folder_id']) && $folderId) {
                $update = $pdo->prepare("UPDATE media_assets SET folder_id = ? WHERE id = ?");
                $update->execute([$folderId, (int)$existing['id']]);
                $stats['updated']++;
            }
            continue;
        }

        cmsSaveMediaAsset($pdo, [
            'filename' => $filename,
            'original_name' => $filename,
            'path' => $relativePath,
            'folder_id' => $folderId,
            'mime_type' => $size['mime'],
            'file_size' => (int)($fileInfo->getSize() ?: 0),
            'width' => $size[0] ?? null,
            'height' => $size[1] ?? null,
            'alt_text' => '',
            'created_by' => (int)$userId,
        ]);
        $stats['imported']++;
    }

    return $stats;
}

function cmsSaveMediaAsset(PDO $pdo, array $data) {
    $stmt = $pdo->prepare("
        INSERT INTO media_assets (
            filename, original_name, path, folder_id, mime_type, file_size, width, height,
            alt_text, focal_x, focal_y, created_by
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        cmsCleanText($data['filename'] ?? basename((string)($data['path'] ?? '')), 255),
        cmsCleanText($data['original_name'] ?? '', 255),
        cmsCleanText($data['path'] ?? '', 500),
        !empty($data['folder_id']) ? (int)$data['folder_id'] : null,
        cmsCleanText($data['mime_type'] ?? '', 120),
        (int)($data['file_size'] ?? 0),
        !empty($data['width']) ? (int)$data['width'] : null,
        !empty($data['height']) ? (int)$data['height'] : null,
        cmsCleanText($data['alt_text'] ?? '', 255),
        max(0, min(100, (int)($data['focal_x'] ?? 50))),
        max(0, min(100, (int)($data['focal_y'] ?? 50))),
        (int)($data['created_by'] ?? 0) ?: null,
    ]);
    return (int)$pdo->lastInsertId();
}

function cmsGetMediaAssets(PDO $pdo, array $filters = []) {
    $where = [];
    $params = [];
    if (!empty($filters['q'])) {
        $where[] = '(media_assets.filename LIKE ? OR media_assets.original_name LIKE ? OR media_assets.alt_text LIKE ? OR media_assets.path LIKE ?)';
        $q = '%' . trim((string)$filters['q']) . '%';
        $params[] = $q;
        $params[] = $q;
        $params[] = $q;
        $params[] = $q;
    }

    if (!empty($filters['folder_id'])) {
        $where[] = 'media_assets.folder_id = ?';
        $params[] = (int)$filters['folder_id'];
    }

    $sql = "
        SELECT media_assets.*, media_folders.name AS folder_name, media_folders.slug AS folder_slug
        FROM media_assets
        LEFT JOIN media_folders ON media_folders.id = media_assets.folder_id
    ";
    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY media_assets.created_at DESC, media_assets.id DESC LIMIT 180';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function cmsGetMediaAssetById(PDO $pdo, $id) {
    $stmt = $pdo->prepare("SELECT * FROM media_assets WHERE id = ? LIMIT 1");
    $stmt->execute([(int)$id]);
    $asset = $stmt->fetch(PDO::FETCH_ASSOC);
    return $asset ?: null;
}

function cmsUpdateMediaAsset(PDO $pdo, $id, array $data) {
    $asset = cmsGetMediaAssetById($pdo, $id);
    if (!$asset) {
        throw new InvalidArgumentException('ไม่พบไฟล์รูปภาพ');
    }

    $folderId = array_key_exists('folder_id', $data)
        ? cmsResolveMediaFolderId($pdo, (int)$data['folder_id'], '')
        : (!empty($asset['folder_id']) ? (int)$asset['folder_id'] : null);
    $originalName = cmsCleanText($data['original_name'] ?? $asset['original_name'] ?? '', 255);
    if ($originalName === '') {
        $originalName = cmsCleanText($asset['filename'] ?? basename((string)$asset['path']), 255);
    }

    $stmt = $pdo->prepare("
        UPDATE media_assets
        SET original_name = ?, alt_text = ?, folder_id = ?, focal_x = ?, focal_y = ?
        WHERE id = ?
    ");
    return $stmt->execute([
        $originalName,
        cmsCleanText($data['alt_text'] ?? $asset['alt_text'], 255),
        $folderId,
        max(0, min(100, (int)($data['focal_x'] ?? $asset['focal_x']))),
        max(0, min(100, (int)($data['focal_y'] ?? $asset['focal_y']))),
        (int)$id,
    ]);
}

function cmsPublicPageUrl(array $page) {
    if (($page['page_type'] ?? '') === 'home') {
        return cmsBaseUrl() . '/';
    }
    return cmsBaseUrl() . '/cms_page.php?slug=' . rawurlencode((string)$page['slug']);
}

function cmsBuilderUrl(array $page) {
    return cmsBaseUrl() . '/admin/cms_builder.php?id=' . (int)$page['id'];
}

function cmsStatusLabel($status) {
    $labels = [
        'draft' => 'ฉบับร่าง',
        'review' => 'รอตรวจ',
        'published' => 'เผยแพร่',
        'archived' => 'เก็บถาวร',
    ];
    return $labels[cmsNormalizeStatus($status)] ?? 'ฉบับร่าง';
}

function cmsSectionBackgroundClass(array $settings) {
    $value = preg_replace('/[^a-z0-9\-]/', '', strtolower((string)($settings['background'] ?? 'white')));
    return $value !== '' ? $value : 'white';
}

function cmsSectionSpacingClass(array $settings) {
    $value = preg_replace('/[^a-z0-9\-]/', '', strtolower((string)($settings['spacing'] ?? 'normal')));
    return $value !== '' ? $value : 'normal';
}

function cmsRenderPageHtml(PDO $pdo, array $page, $adminPreview = false) {
    $sections = cmsGetSectionsByPageId($pdo, (int)$page['id'], $adminPreview);
    return cmsRenderSectionsHtml($page, $sections, $adminPreview);
}

function cmsGetLegacyHomeRowFromSettings(array $settings) {
    $legacyId = (int)($settings['legacy_homepage_section_id'] ?? 0);
    if ($legacyId <= 0 || !function_exists('getDB')) {
        return null;
    }

    static $rows = [];
    if (array_key_exists($legacyId, $rows)) {
        return $rows[$legacyId];
    }

    try {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM homepage_sections WHERE id = ? LIMIT 1");
        $stmt->execute([$legacyId]);
        $rows[$legacyId] = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (Throwable $e) {
        $rows[$legacyId] = null;
    }

    return $rows[$legacyId];
}

function cmsVisualText(array $section, string $field, string $escaped): string {
    return !empty($section['_smart_edit']) ? '<span data-smart-edit="'.cmsEscape($field).'">'.$escaped.'</span>' : $escaped;
}

function cmsRenderHomePresetSection(array $page, array $section, array $settings, $adminPreview = false, ?string $templatePreview = null, ?array $newsOptions = null) {
    $preset = trim((string)($settings['legacy_preset'] ?? ''));
    if ($preset === '') {
        return '';
    }

    $legacy = $section['_smart_home_preset'] ?? cmsGetLegacyHomeRowFromSettings($settings);
    $title = trim((string)($section['title'] ?? ($legacy['title'] ?? '')));
    $subtitle = trim((string)($section['subtitle'] ?? ($legacy['subtitle'] ?? '')));
    $icon = trim((string)($section['icon'] ?? ($legacy['icon'] ?? 'layout-template'))) ?: 'layout-template';
    $accent = cmsNormalizeHexColor($settings['accent'] ?? ($legacy['accent_color'] ?? $page['accent_color'] ?? '#0d47a1'));
    $bg = cmsSectionBackgroundClass($settings);
    $spacing = cmsSectionSpacingClass($settings);
    $showHeader = $legacy ? !empty($legacy['show_header']) : true;
    $inactive = empty($section['is_active']) ? ' cms-section-inactive' : '';
    $baseUrl = cmsBaseUrl();

    $sectionOpen = static function ($class, $id = '') use ($accent, $bg, $spacing, $inactive) {
        $idAttr = $id !== '' ? ' id="' . cmsEscape($id) . '"' : '';
        return '<section class="' . $class . ' homepage-managed-section homepage-padding-' . cmsEscape($spacing) . ' homepage-bg-' . cmsEscape($bg) . $inactive . '"' . $idAttr . ' style="--section-accent:' . cmsEscape($accent) . ';--cms-accent:' . cmsEscape($accent) . ';">';
    };

    $headerHtml = static function ($defaultTitle = '') use ($showHeader, $title, $subtitle, $icon, $section) {
        if (!$showHeader) {
            return '';
        }
        $heading = $title !== '' ? $title : $defaultTitle;
        if ($heading === '' && $subtitle === '') {
            return '';
        }
        $html = '<div class="section-title fade-in">';
        if ($heading !== '') {
            $html .= '<h2><i data-lucide="' . cmsEscape($icon) . '" style="width:24px;height:24px"></i> ' . cmsVisualText($section,'title',cmsEscape($heading)) . '</h2>';
        }
        if ($subtitle !== '') {
            $html .= '<p>' . cmsVisualText($section,'subtitle',cmsEscape($subtitle)) . '</p>';
        }
        $html .= '</div>';
        return $html;
    };

    if ($preset === 'news_ticker') {
        $latestNews = function_exists('getLatestNews') ? getLatestNews(6) : [];
        if (empty($latestNews) && !$adminPreview) {
            return '';
        }
        $html = $sectionOpen('news-ticker-section', '') . '<div class="container"><div class="news-ticker-container sena-ticker fade-in" data-sena-ticker>';
        $html .= '<div class="ticker-badge"><i data-lucide="' . cmsEscape($icon) . '" style="width:16px;height:16px"></i> ' . cmsVisualText($section,'title',cmsEscape($title ?: 'ข่าวด่วน')) . '</div>';
        $html .= '<div class="ticker-content sena-ticker-viewport">';
        if (!empty($latestNews)) {
            $itemsHtml = '';
            foreach ($latestNews as $index => $news) {
                $itemsHtml .= '<a ' . publishedNewsLinkAttributes($news) . ' class="ticker-link">' . cmsEscape($news['title'] ?? '') . '</a>';
                if ($index < count($latestNews) - 1) {
                    $itemsHtml .= '<span class="ticker-separator" aria-hidden="true">•</span>';
                }
            }
            $html .= '<div class="sena-ticker-track"><div class="sena-ticker-group">' . $itemsHtml . '</div><div class="sena-ticker-group" aria-hidden="true">' . $itemsHtml . '</div></div>';
        } else {
            $html .= '<span class="ticker-link">ยังไม่มีข่าวประกาศ</span>';
        }
        $html .= '</div>';
        if (!empty($latestNews)) {
            $html .= '<button type="button" class="sena-ticker-toggle" data-ticker-toggle aria-pressed="false" aria-label="หยุดการเลื่อนข่าว" title="หยุด / เล่นข่าวแถบเลื่อน"><i data-lucide="pause" style="width:14px;height:14px" aria-hidden="true"></i><i data-lucide="play" style="width:14px;height:14px" aria-hidden="true"></i></button>';
        }
        return $html . '</div></div></section>';
    }

    if ($preset === 'latest_news') {
        $newsGridStyle = cmsNormalizeNewsGridStyle($settings['news_grid_style'] ?? 'dynamic-grid');
        $newsLimit = max(4, min(12, (int)($settings['news_items_limit'] ?? ($newsGridStyle === 'classic-grid' ? 6 : 7))));
        $template = $templatePreview ?? ($settings['_smart_news_template'] ?? (($page['page_type'] ?? '') === 'home' ? publishedHomeNewsTemplate() : ''));
        $newsOptions = homeNewsTemplateUsesOptions($template) ? ($newsOptions ?? publishedHomeNewsOptions()) : null;
        if ($templatePreview === null && isset($settings['_smart_news_limit'])) {
            $newsLimit = $settings['_smart_news_limit'];
            if ($newsOptions !== null) $newsOptions = homeNewsDisplayOptions(array_replace($newsOptions,['limit'=>$newsLimit]));
        }
        $latestNews = function_exists('getLatestNews') ? getLatestNews($newsOptions['limit'] ?? $newsLimit) : [];
        $html = $sectionOpen('news-section section-padding', 'news') . '<div class="container">' . $headerHtml('ข่าวประชาสัมพันธ์');
        $seeAll = '<div class="see-all-btn fade-in"><a href="' . cmsEscape($baseUrl . '/news.php') . '">ดูข่าวทั้งหมด <i data-lucide="arrow-right" style="width:16px;height:16px"></i></a></div>';
        $afterNewsHtml = '';
        if (!$adminPreview && $templatePreview === null && ($page['page_type'] ?? '') === 'home' && function_exists('getDB')) {
            require_once __DIR__ . '/home_agency_blocks.php';
            $afterNewsHtml = renderHomeMonthlyReportsSection(getDB(), 6) . renderHomeProcurementSection(getDB(), 6);
        }
        if ($template !== '') {
            return $html . renderHomeNewsTemplate($template, $latestNews, $newsOptions) . $seeAll . '</div></section>' . $afterNewsHtml;
        }
        if (!empty($latestNews)) {
            $newsExcerpt = static function (array $news, $length = 86) {
                $text = trim((string)($news['excerpt'] ?? ''));
                if ($text === '' && function_exists('truncateText')) {
                    $text = truncateText((string)($news['content'] ?? ''), $length);
                }
                return $text;
            };
            $newsImage = static function (array $news, $iconSize = 34) {
                $image = publishedNewsImageUrl($news);
                if ($image !== '') {
                    $remote = publishedNewsUsesFacebookImage($news) ? ' data-facebook-image referrerpolicy="no-referrer"' : '';
                    return '<img src="' . cmsEscape($image) . '" alt="" loading="lazy" decoding="async"' . $remote . '>';
                }
                return '<div class="placeholder-img"><i data-lucide="image" style="width:' . (int)$iconSize . 'px;height:' . (int)$iconSize . 'px"></i></div>';
            };
            $newsMeta = static function (array $news, $showViews = true) {
                $date = publishedNewsDate($news);
                $html = '<span><i data-lucide="calendar" style="width:12px;height:12px"></i> ' . cmsEscape($date) . '</span>';
                if (!empty($news['is_pinned'])) {
                    $html .= '<span class="news-important-label">ข่าวสำคัญ</span>';
                }
                if ($news['external_url']) {
                    $html .= '<span class="news-source-label">Facebook <i data-lucide="arrow-up-right" aria-hidden="true"></i></span>';
                } elseif ($showViews) {
                    $html .= '<span><i data-lucide="eye" style="width:12px;height:12px"></i> ' . number_format((int)($news['views'] ?? 0)) . '</span>';
                }
                return $html;
            };
            $renderNewsCard = static function (array $news, $class = '', $badge = '', $style = '') use ($newsExcerpt, $newsImage, $newsMeta) {
                $category = trim((string)($news['category_name'] ?? ''));
                $badgeText = $badge !== '' ? $badge : ($category !== '' ? $category : 'ข่าวประชาสัมพันธ์');
                $styleAttr = $style !== '' ? ' style="' . cmsEscape($style) . '"' : '';
                $html = '<a ' . publishedNewsLinkAttributes($news) . ' class="news-display-card ' . cmsEscape($class) . ' fade-in"' . $styleAttr . '>';
                $html .= '<div class="news-display-image">' . $newsImage($news) . '<span class="news-display-badge">' . cmsEscape($badgeText) . '</span></div>';
                $html .= '<div class="news-display-body"><div class="news-display-meta">' . $newsMeta($news) . '</div>';
                $html .= '<h3>' . cmsEscape($news['title'] ?? '') . '</h3><p>' . cmsEscape($newsExcerpt($news)) . '</p></div></a>';
                return $html;
            };

            $freeLayoutItems = is_array($settings['news_layout_items'] ?? null) ? $settings['news_layout_items'] : [];
            $useFreeLayout = !empty($settings['news_layout_free']) && !empty($freeLayoutItems);
            $renderedStyle = $useFreeLayout ? 'free-layout' : $newsGridStyle;
            $layoutStyleAttr = '';
            if ($useFreeLayout) {
                $maxY = 0;
                foreach ($freeLayoutItems as $item) {
                    if (!is_array($item)) {
                        continue;
                    }
                    $maxY = max($maxY, (int)($item['y'] ?? 0) + (int)($item['height'] ?? 220));
                }
                $layoutStyleAttr = ' style="--news-free-height:' . max(360, min(4600, $maxY + 32)) . 'px;"';
            }
            $html .= '<div class="news-layout news-layout-' . cmsEscape($renderedStyle) . '" data-news-grid-style="' . cmsEscape($renderedStyle) . '"' . $layoutStyleAttr . '>';
            if ($useFreeLayout) {
                $freeDefaults = [
                    ['width' => 54, 'x' => 0, 'y' => 0, 'height' => 620],
                    ['width' => 42, 'x' => 58, 'y' => 0, 'height' => 190],
                    ['width' => 20, 'x' => 58, 'y' => 220, 'height' => 260],
                    ['width' => 20, 'x' => 80, 'y' => 220, 'height' => 260],
                    ['width' => 20, 'x' => 58, 'y' => 510, 'height' => 260],
                    ['width' => 20, 'x' => 80, 'y' => 510, 'height' => 260],
                ];
                foreach ($latestNews as $index => $news) {
                    $item = is_array($freeLayoutItems[$index] ?? null) ? $freeLayoutItems[$index] : ($freeDefaults[$index] ?? ['width' => 30, 'x' => ($index % 3) * 34, 'y' => 800 + ((int)floor($index / 3) * 240), 'height' => 220]);
                    $width = max(10, min(100, (int)($item['width'] ?? 30)));
                    $x = max(0, min(100 - $width, (int)($item['x'] ?? 0)));
                    $y = max(0, min(4000, (int)($item['y'] ?? 0)));
                    $height = max(100, min(1600, (int)($item['height'] ?? 220)));
                    $freeStyle = '--news-x:' . $x . '%;--news-y:' . $y . 'px;--news-w:' . $width . '%;--news-h:' . $height . 'px;';
                    $class = 'news-free-card' . ($index === 0 ? ' is-free-featured' : '');
                    $html .= $renderNewsCard($news, $class, $index === 0 ? 'Featured' : '', $freeStyle);
                }
            } elseif ($newsGridStyle === 'classic-grid') {
                foreach ($latestNews as $news) {
                    $html .= $renderNewsCard($news);
                }
            } elseif ($newsGridStyle === 'bento-grid') {
                $bentoClasses = ['is-large', 'is-compact', 'is-compact', 'is-wide', 'is-tall', 'is-compact', 'is-wide', 'is-compact'];
                foreach ($latestNews as $index => $news) {
                    $html .= $renderNewsCard($news, $bentoClasses[$index % count($bentoClasses)]);
                }
            } elseif ($newsGridStyle === 'masonry-grid') {
                foreach ($latestNews as $index => $news) {
                    $html .= $renderNewsCard($news, $index % 3 === 0 ? 'is-vertical' : 'is-horizontal');
                }
            } elseif ($newsGridStyle === 'spotlight-list') {
                $featuredNews = $latestNews[0];
                $otherNews = array_slice($latestNews, 1, 4);
                $featuredText = $newsExcerpt($featuredNews, 120);
                $html .= '<a ' . publishedNewsLinkAttributes($featuredNews) . ' class="news-spotlight-hero fade-in">';
                $html .= '<div class="news-spotlight-image">' . $newsImage($featuredNews, 52) . '</div><div class="news-spotlight-overlay">';
                $html .= '<span class="news-display-badge">เรื่องเด่น</span><div class="news-display-meta">' . $newsMeta($featuredNews, false) . '</div>';
                $html .= '<h3>' . cmsEscape($featuredNews['title'] ?? '') . '</h3>';
                $html .= '<p>' . cmsEscape($featuredText) . '</p></div></a>';
                $html .= '<div class="news-spotlight-list">';
                foreach ($otherNews as $news) {
                    $html .= '<a ' . publishedNewsLinkAttributes($news) . ' class="news-spotlight-item fade-in">';
                    $html .= '<div class="news-spotlight-thumb">' . $newsImage($news, 30) . '</div>';
                    $html .= '<div class="news-spotlight-copy"><div class="news-display-meta">' . $newsMeta($news, false) . '</div>';
                    $html .= '<h3>' . cmsEscape($news['title'] ?? '') . '</h3><p>' . cmsEscape($newsExcerpt($news, 78)) . '</p></div></a>';
                }
                $html .= '</div>';
            } else {
                $featuredNews = $latestNews[0];
                $otherNews = array_slice($latestNews, 1, 4);
                $featuredText = $newsExcerpt($featuredNews, 120);
                $html .= '<a ' . publishedNewsLinkAttributes($featuredNews) . ' class="news-dynamic-hero fade-in">';
                $html .= '<div class="news-dynamic-image">' . $newsImage($featuredNews, 48) . '</div><div class="news-dynamic-overlay">';
                $html .= '<span class="news-display-badge">Featured</span><div class="news-display-meta">' . $newsMeta($featuredNews, false) . '</div>';
                $html .= '<h3>' . cmsEscape($featuredNews['title'] ?? '') . '</h3><p>' . cmsEscape($featuredText) . '</p></div></a>';
                $html .= '<div class="news-dynamic-side">';
                foreach ($otherNews as $index => $news) {
                    $html .= $renderNewsCard($news, $index === 0 ? 'is-wide' : '', $index === 0 ? 'เรื่องเด่น' : '');
                }
                $html .= '</div>';
            }
            $html .= '</div>';
        } else {
            $html .= '<div class="empty-state" style="text-align:center;padding:40px;color:var(--text-muted);"><p>ยังไม่มีข่าวประกาศ</p></div>';
        }
        return $html . $seeAll . '</div></section>' . $afterNewsHtml;
    }

    if ($preset === 'downloads') {
        // Merged into the unified homepage Notices & Documents section (#procurement) to avoid duplication.
        if (!$adminPreview && ($page['page_type'] ?? '') === 'home') {
            return '';
        }
        $downloads = function_exists('getDownloads') ? getDownloads(8) : [];
        if (empty($downloads) && !$adminPreview) {
            return '';
        }
        $html = $sectionOpen('downloads-section section-padding', 'downloads') . '<div class="container">' . $headerHtml('เอกสาร / ดาวน์โหลด') . '<div class="downloads-list">';
        foreach ($downloads as $download) {
            $typeClass = strtolower((string)($download['file_type'] ?? 'pdf'));
            if (in_array($typeClass, ['doc', 'docx'], true)) {
                $typeClass = 'doc';
            } elseif (in_array($typeClass, ['xls', 'xlsx'], true)) {
                $typeClass = 'xls';
            } else {
                $typeClass = 'pdf';
            }
            $iconName = $typeClass === 'doc' ? 'file-text' : ($typeClass === 'xls' ? 'file-spreadsheet' : 'file');
            $url = function_exists('getDownloadUrl') ? getDownloadUrl($download) : '#';
            $html .= '<div class="download-item fade-in"><div class="dl-icon ' . cmsEscape($typeClass) . '"><i data-lucide="' . cmsEscape($iconName) . '" style="width:22px;height:22px"></i></div>';
            $html .= '<div class="dl-info"><div class="dl-title">' . cmsEscape($download['title'] ?? '') . '</div><div class="dl-meta">' . cmsEscape(strtoupper((string)($download['file_type'] ?? 'PDF'))) . (!empty($download['file_size']) ? ' • ' . cmsEscape($download['file_size']) : '') . '</div></div>';
            $html .= '<a href="' . cmsEscape($url) . '" class="dl-btn"><i data-lucide="download" style="width:14px;height:14px"></i> ดาวน์โหลด</a></div>';
        }
        if (empty($downloads)) {
            $html .= '<div class="empty-state" style="padding:32px;text-align:center;color:var(--text-muted);">ยังไม่มีเอกสารดาวน์โหลด</div>';
        }
        return $html . '</div></div></section>';
    }

    if ($preset === 'document_tabs') {
        // Merged into the unified homepage Notices & Documents section (#procurement) to avoid duplication.
        if (!$adminPreview && ($page['page_type'] ?? '') === 'home') {
            return '';
        }
        $categories = function_exists('getDocCategories') ? getDocCategories() : [];
        if (empty($categories) && !$adminPreview) {
            return '';
        }
        $populated = [];
        foreach ($categories as $category) {
            $items = function_exists('getDownloadsByCategory') ? getDownloadsByCategory($category, 10) : [];
            if (!empty($items) || $adminPreview) {
                $populated[] = ['name' => $category, 'items' => $items];
            }
        }
        if (empty($populated) && !$adminPreview) {
            return '';
        }
        $tabPrefix = 'main-tab-' . (int)($section['id'] ?? 0) . '-';
        $html = $sectionOpen('main-document-tabs section-padding', '') . '<div class="container">' . $headerHtml('เอกสาร');
        $html .= '<div class="main-doc-container fade-in"><div class="doc-tabs-nav-main">';
        foreach ($populated as $index => $entry) {
            $category = $entry['name'];
            $catIcon = 'file';
            if (strpos($category, 'กฎหมาย') !== false) {
                $catIcon = 'scale';
            } elseif (strpos($category, 'หลักสูตร') !== false) {
                $catIcon = 'book-open';
            } elseif (strpos($category, 'คู่มือ') !== false) {
                $catIcon = 'file-text';
            } elseif (strpos($category, 'วิชาการ') !== false) {
                $catIcon = 'book';
            }
            $html .= '<button class="doc-tab-btn-main ' . ($index === 0 ? 'active' : '') . '" data-tab="' . cmsEscape($tabPrefix . $index) . '"><i data-lucide="' . cmsEscape($catIcon) . '" style="width:16px;height:16px;"></i> ' . cmsEscape($category) . '</button>';
        }
        $html .= '</div><div class="doc-tabs-content-main">';
        foreach ($populated as $index => $entry) {
            $category = $entry['name'];
            $items = $entry['items'];
            $html .= '<div class="doc-tab-pane-main ' . ($index === 0 ? 'active' : '') . '" id="' . cmsEscape($tabPrefix . $index) . '">';
            if (!empty($items)) {
                $html .= '<div class="main-doc-grid">';
                foreach ($items as $download) {
                    $url = function_exists('getDownloadUrl') ? getDownloadUrl($download) : '#';
                    $html .= '<div class="main-doc-item"><div class="doc-item-title">' . cmsEscape($download['title'] ?? '') . '</div><a href="' . cmsEscape($url) . '" class="doc-item-link"><i data-lucide="folder" style="width:14px;height:14px;"></i> ' . cmsEscape($category) . '</a></div>';
                }
                $html .= '</div>';
            } else {
                $html .= '<div class="empty-state" style="padding:40px;text-align:center;color:var(--text-muted);">ยังไม่มีเอกสารหมวดนี้</div>';
            }
            $html .= '</div>';
        }
        return $html . '</div></div></div></section>';
    }

    if ($preset === 'calendar') {
        $siteSettings = function_exists('getSettings') ? getSettings(['google_calendar_embed_url']) : [];
        $calendarUrl = function_exists('normalizeGoogleCalendarEmbedUrl')
            ? normalizeGoogleCalendarEmbedUrl($siteSettings['google_calendar_embed_url'] ?? '')
            : trim((string)($siteSettings['google_calendar_embed_url'] ?? ''));
        if ($calendarUrl === '' && !$adminPreview) {
            return '';
        }
        $html = $sectionOpen('main-calendar-section section-padding', '') . '<div class="container">' . $headerHtml('แผนปฏิบัติงาน');
        if ($calendarUrl !== '') {
            $html .= '<div class="calendar-embed-container-main fade-in" style="position:relative;padding-bottom:70%;height:0;overflow:hidden;border-radius:var(--radius-lg);border:1px solid var(--border-color);background:#fff;box-shadow:var(--shadow-sm);"><iframe src="' . cmsEscape($calendarUrl) . '" style="position:absolute;top:0;left:0;width:100%;height:100%;border:0;" frameborder="0" scrolling="no"></iframe></div>';
        } else {
            $html .= '<div class="empty-state" style="padding:40px;text-align:center;color:var(--text-muted);">ยังไม่ได้ตั้งค่า Google Calendar</div>';
        }
        return $html . '</div></section>';
    }

    return '';
}

function cmsDecodeLegacyEmbeds(array $legacy) {
    $rawEmbeds = cmsJsonDecode($legacy['embeds_json'] ?? '[]', []);
    if (!is_array($rawEmbeds)) {
        $rawEmbeds = [];
    }

    if (empty($rawEmbeds)) {
        $rawEmbeds = [[
            'title' => '',
            'url' => (string)($legacy['embed_url'] ?? ''),
            'code' => (string)($legacy['content'] ?? ''),
        ]];
    }

    $items = [];
    foreach ($rawEmbeds as $embed) {
        if (!is_array($embed)) {
            continue;
        }
        $title = trim((string)($embed['title'] ?? ''));
        $code = function_exists('sanitizeRichContent') ? sanitizeRichContent($embed['code'] ?? '') : (string)($embed['code'] ?? '');
        $urls = array_values(array_filter(array_map('trim', explode(',', (string)($embed['url'] ?? '')))));
        if (empty($urls)) {
            $urls = [''];
        }
        foreach ($urls as $urlIndex => $url) {
            $cleanUrl = function_exists('sanitizeHomepageEmbedUrl') ? sanitizeHomepageEmbedUrl($url) : $url;
            $cleanCode = $urlIndex === 0 ? $code : '';
            if ($cleanUrl === '' && trim(strip_tags($cleanCode, '<iframe>')) === '') {
                continue;
            }
            $items[] = [
                'title' => $title,
                'url' => $cleanUrl,
                'code' => $cleanCode,
                'title_font_size' => function_exists('normalizeFontSizeValue') ? normalizeFontSizeValue($embed['title_font_size'] ?? 16, 16, 12, 34) : (int)($embed['title_font_size'] ?? 16),
                'width' => function_exists('normalizeHomepageItemWidth') ? normalizeHomepageItemWidth($embed['width'] ?? 0) : (int)($embed['width'] ?? 0),
                'x' => function_exists('normalizeHomepageItemPosition') ? normalizeHomepageItemPosition($embed['x'] ?? 0) : (int)($embed['x'] ?? 0),
                'y' => function_exists('normalizeHomepageItemOffset') ? normalizeHomepageItemOffset($embed['y'] ?? 0) : (int)($embed['y'] ?? 0),
                'height' => function_exists('normalizeHomepageItemHeight') ? normalizeHomepageItemHeight($embed['height'] ?? 0) : (int)($embed['height'] ?? 0),
            ];
        }
    }

    return $items;
}

function cmsPublicVideoItems(array $items, bool $adminPreview = false): array {
    $visible = [];
    $seen = [];
    foreach ($items as $item) {
        $title = trim((string)($item['title'] ?? ''));
        if (!$adminPreview && in_array($title, ['ทดสอบ 1', 'ทดสอบ 2', 'ทดสอบ 3', 'ทดสอบ 4', 'หกดหด', 'หดหกด'], true)) {
            continue;
        }
        $item['url'] = sanitizeHomepageEmbedUrl($item['url'] ?? '');
        $item['code'] = sanitizeRichContent($item['code'] ?? '');
        $identity = $item['url'] ?: $item['code'];
        if ($adminPreview || ($identity !== '' && !isset($seen[$identity]))) {
            $seen[$identity] = true;
            $visible[] = $item;
        }
    }
    return $visible;
}

function cmsSectionVideoItems(array $section, array $settings): array {
    $embeds = cmsNormalizeSectionEmbeds($settings['embeds'] ?? []);
    if ($embeds) return $embeds;

    $legacy = $section['_smart_home_preset'] ?? cmsGetLegacyHomeRowFromSettings($settings);
    if ($legacy && ($legacy['section_type'] ?? '') === 'embed') {
        $embeds = cmsNormalizeSectionEmbeds(cmsDecodeLegacyEmbeds($legacy));
    }
    if ($embeds) return $embeds;

    $content = trim((string)($section['content'] ?? ''));
    $embedUrl = trim((string)($settings['embed_url'] ?? $content));
    if ($embedUrl === '' && $content === '') return [];

    $isUrl = preg_match('~^https?://~i', $embedUrl);
    return cmsNormalizeSectionEmbeds([[
        'title' => $section['title'] ?? 'วิดีโอ',
        'url' => $isUrl ? $embedUrl : '',
        'code' => $isUrl ? '' : $content,
    ]]);
}

function cmsPublicCardGridBlocks(array $blocks): array {
    $examples = [
        'ข้อมูลทดสอบ' => 'เขียนรายละเอียดสั้น ๆ ของการ์ดนี้',
        'หัวข้อการ์ด 1' => 'เขียนรายละเอียดสั้น ๆ ของการ์ดนี้',
        'หัวข้อการ์ด 2' => 'เพิ่มข้อมูล จุดเด่น หรือบริการที่ต้องการนำเสนอ',
        'หัวข้อการ์ด 3' => 'เชื่อมลิงก์หรือเพิ่มปุ่มได้จาก Card Editor',
        'การ์ดใหม่ 4' => 'เขียนรายละเอียดสั้น ๆ ของการ์ดนี้',
    ];
    return array_values(array_filter($blocks, static function (array $block) use ($examples): bool {
        $title = trim((string)($block['title'] ?? ''));
        $content = trim((string)($block['content'] ?? ''));
        return !empty($block['is_active']) && ($examples[$title] ?? null) !== $content;
    }));
}

function cmsRenderSectionsHtml(array $page, array $sections, $adminPreview = false) {
    $html = '';
    if (empty($sections)) {
        return '<section class="cms-empty-public"><p>ยังไม่มีเนื้อหาในหน้านี้</p></section>';
    }

    foreach ($sections as $section) {
        if (!$adminPreview && empty($section['is_active'])) {
            continue;
        }
        $settings = is_array($section['settings'] ?? null) ? $section['settings'] : cmsJsonDecode($section['settings_json'] ?? '{}', []);
        $type = cmsNormalizeSectionType($section['section_type'] ?? '');
        $sectionEmbeds = $type === 'video' ? cmsPublicVideoItems($section['_smart_videos'] ?? cmsSectionVideoItems($section, $settings), $adminPreview) : [];
        if (!$adminPreview) {
            if ($type === 'video') {
                if (!$sectionEmbeds) continue;
            } elseif ($type === 'gallery') {
                $section['blocks'] = array_values(array_filter($section['blocks'] ?? [], static fn(array $block): bool =>
                    !empty($block['is_active']) && cmsBlockImageUrl($block) !== ''
                ));
                if (!$section['blocks']) continue;
            } elseif ($type === 'card_grid') {
                $section['blocks'] = cmsPublicCardGridBlocks($section['blocks'] ?? []);
                if (!$section['blocks']) continue;
            }
        }
        $bg = cmsSectionBackgroundClass($settings);
        $spacing = cmsSectionSpacingClass($settings);
        $accent = cmsNormalizeHexColor($settings['accent'] ?? $page['accent_color'] ?? '#0d47a1');
        $inactive = empty($section['is_active']) ? ' cms-section-inactive' : '';
        $homePresetHtml = cmsRenderHomePresetSection($page, $section, $settings, $adminPreview);
        if ($homePresetHtml !== '') {
            $html .= $homePresetHtml;
            continue;
        }

        $html .= '<section class="cms-public-section cms-public-' . cmsEscape($type) . ' cms-bg-' . cmsEscape($bg) . ' cms-spacing-' . cmsEscape($spacing) . $inactive . '" style="--cms-accent:' . cmsEscape($accent) . ';--cms-card-radius:' . (int)($page['card_radius'] ?? 18) . 'px;">';
        $html .= '<div class="cms-public-container" style="max-width:' . (int)($page['layout_width'] ?? 1280) . 'px">';

        if ($type === 'hero') {
            $imageUrl = trim((string)($settings['image_url'] ?? ''));
            $kicker = trim((string)($settings['kicker'] ?? ''));
            $html .= '<div class="cms-hero-layout">';
            $html .= '<div class="cms-hero-copy">';
            if ($kicker !== '') {
                $html .= '<span>' . cmsEscape($kicker) . '</span>';
            }
            $html .= '<h1>' . cmsVisualText($section,'title',cmsEscape($section['title'] ?: $page['title'])) . '</h1>';
            if (!empty($section['subtitle'])) {
                $html .= '<p>' . cmsVisualText($section,'subtitle',nl2br(cmsEscape($section['subtitle']))) . '</p>';
            }
            if (!empty($section['content'])) {
                $html .= '<div class="cms-hero-text">' . $section['content'] . '</div>';
            }
            $html .= '</div>';
            if ($imageUrl !== '') {
                $html .= '<figure class="cms-hero-media"><img ' . (!empty($section['_smart_edit']) ? 'data-smart-field="image" ' : '') . 'src="' . cmsEscape(preg_match('~^https://~i',$imageUrl) || str_starts_with($imageUrl,'/') ? $imageUrl : cmsBaseUrl() . '/' . ltrim($imageUrl, '/')) . '" alt="' . cmsEscape($section['title']) . '"></figure>';
            }
            $html .= '</div>';
        } else {
            if (($section['title'] ?? '') !== '' || ($section['subtitle'] ?? '') !== '') {
                $html .= '<header class="cms-section-head">';
                if (!empty($section['icon'])) {
                    $html .= '<span class="cms-section-icon"><i data-lucide="' . cmsEscape($section['icon']) . '"></i></span>';
                }
                $html .= '<div>';
                if (!empty($section['title'])) {
                    $html .= '<h2>' . cmsVisualText($section,'title',cmsEscape($section['title'])) . '</h2>';
                }
                if (!empty($section['subtitle'])) {
                    $html .= '<p>' . cmsVisualText($section,'subtitle',nl2br(cmsEscape($section['subtitle']))) . '</p>';
                }
                $html .= '</div></header>';
            }

            if ($type === 'rich_text' || $type === 'announcement') {
                $html .= '<article class="cms-rich-content">' . (string)($section['content'] ?? '') . '</article>';
            } elseif ($type === 'video') {
                if (!empty($sectionEmbeds)) {
                    $visibleEmbeds = array_filter($sectionEmbeds, static fn($embed) => is_array($embed) &&
                        (trim((string)($embed['url'] ?? '')) !== '' || trim((string)($embed['code'] ?? '')) !== ''));
                    $hasFreeLayout = count($visibleEmbeds) > 1 && !empty(array_filter($sectionEmbeds, static function ($embed) {
                        return is_array($embed) && (
                            (int)($embed['width'] ?? 0) > 0 ||
                            (int)($embed['x'] ?? 0) > 0 ||
                            (int)($embed['y'] ?? 0) > 0 ||
                            (int)($embed['height'] ?? 0) > 0
                        );
                    }));
                    $stageHeight = 320;
                    if ($hasFreeLayout) {
                        foreach ($visibleEmbeds as $embed) {
                            if (!is_array($embed)) {
                                continue;
                            }
                            $stageHeight = max($stageHeight, (int)($embed['y'] ?? 0) + max(180, (int)($embed['height'] ?? 260)) + 32);
                        }
                    }
                    $html .= '<div class="cms-video-grid' . (count($visibleEmbeds) === 1 ? ' cms-video-single' : '') . ($hasFreeLayout ? ' cms-video-free-layout' : '') . '"' . ($hasFreeLayout ? ' style="min-height:' . (int)$stageHeight . 'px;"' : '') . '>';
                    foreach ($sectionEmbeds as $embedIndex => $embed) {
                        if (!is_array($embed)) {
                            continue;
                        }
                        $embedTitle = trim((string)($embed['title'] ?? ''));
                        $url = trim((string)($embed['url'] ?? ''));
                        $code = trim((string)($embed['code'] ?? ''));
                        if ($url === '' && $code === '' && !$adminPreview) {
                            continue;
                        }
                        $itemStyle = '';
                        if ($hasFreeLayout) {
                            $width = max(10, min(100, (int)($embed['width'] ?? 0) ?: 48));
                            $x = max(0, min(100 - min($width, 100), (int)($embed['x'] ?? 0)));
                            $y = max(0, min(4000, (int)($embed['y'] ?? ($embedIndex * 300))));
                            $height = max(180, min(1600, (int)($embed['height'] ?? 0) ?: 360));
                            $itemStyle = ' style="--cms-video-width:' . $width . '%;--cms-video-left:' . $x . '%;--cms-video-top:' . $y . 'px;--cms-video-height:' . $height . 'px;"';
                        }
                        $html .= '<article class="cms-video-item"' . $itemStyle . '>';
                        if ($embedTitle !== '') {
                            $html .= '<h3>' . cmsEscape($embedTitle) . '</h3>';
                        }
                        $html .= '<div class="cms-video-frame"' . (!empty($section['_smart_edit']) ? ' data-smart-field="videos"' : '') . '>';
                        if ($url !== '' && preg_match('/^https?:\/\//', $url)) {
                            $html .= '<iframe src="' . cmsEscape($url) . '" title="' . cmsEscape($embedTitle ?: 'วิดีโอ') . '" loading="lazy" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>';
                        } else {
                            $html .= $code !== '' ? $code : '<div class="cms-video-placeholder">เพิ่ม Embed URL หรือ iframe code</div>';
                        }
                        $html .= '</div></article>';
                    }
                    $html .= '</div>';
                } elseif ($adminPreview) {
                    $html .= '<div class="cms-video-placeholder">เพิ่ม Embed URL หรือ iframe code</div>';
                }
            } elseif ($type === 'faq') {
                $html .= '<div class="cms-faq-list">';
                foreach (($section['blocks'] ?? []) as $block) {
                    if (!$adminPreview && empty($block['is_active'])) {
                        continue;
                    }
                    $html .= '<details class="cms-faq-item"><summary>' . cmsEscape($block['title']) . '</summary><div>' . nl2br(cmsEscape($block['content'])) . '</div></details>';
                }
                $html .= '</div>';
            } elseif ($type === 'gallery') {
                $columns = max(1, min(4, (int)($settings['columns'] ?? 3)));
                $blocks = [];
                foreach (($section['blocks'] ?? []) as $block) {
                    if (!$adminPreview && empty($block['is_active'])) {
                        continue;
                    }
                    $blocks[] = $block;
                }
                $hasFreeLayout = strtolower((string)($settings['layout'] ?? '')) === 'free';
                foreach ($blocks as $block) {
                    $blockSettings = is_array($block['settings'] ?? null) ? $block['settings'] : [];
                    if (
                        (int)($blockSettings['width'] ?? 0) > 0 ||
                        (int)($blockSettings['x'] ?? 0) > 0 ||
                        (int)($blockSettings['y'] ?? 0) > 0 ||
                        (int)($blockSettings['height'] ?? 0) > 0
                    ) {
                        $hasFreeLayout = true;
                        break;
                    }
                }

                $positions = [];
                $stageHeight = 260;
                if ($hasFreeLayout) {
                    $defaultWidth = max(20, min(100, (int)floor(100 / $columns)));
                    $cursorX = 0;
                    $cursorY = 0;
                    $rowHeight = 0;
                    foreach ($blocks as $block) {
                        $blockSettings = is_array($block['settings'] ?? null) ? $block['settings'] : [];
                        $hasCustomPosition = (
                            (int)($blockSettings['width'] ?? 0) > 0 ||
                            (int)($blockSettings['x'] ?? 0) > 0 ||
                            (int)($blockSettings['y'] ?? 0) > 0 ||
                            (int)($blockSettings['height'] ?? 0) > 0
                        );
                        $width = max(20, min(100, (int)($blockSettings['width'] ?? 0) ?: $defaultWidth));
                        $height = max(160, min(1400, (int)($blockSettings['height'] ?? 0) ?: 260));
                        if ($hasCustomPosition) {
                            $x = max(0, min(100 - min($width, 100), (float)($blockSettings['x'] ?? 0)));
                            $y = max(0, min(4000, (int)($blockSettings['y'] ?? 0)));
                        } else {
                            if ($cursorX > 0 && $cursorX + $width > 100) {
                                $cursorX = 0;
                                $cursorY += $rowHeight + 18;
                                $rowHeight = 0;
                            }
                            $x = $cursorX;
                            $y = $cursorY;
                            $cursorX += $width + 2;
                            $rowHeight = max($rowHeight, $height);
                        }
                        $positions[(int)$block['id']] = ['width' => $width, 'x' => $x, 'y' => $y, 'height' => $height];
                        $stageHeight = max($stageHeight, $y + $height + 28);
                    }
                }

                $gridStyle = '--cms-columns:' . $columns . ';';
                if ($hasFreeLayout) {
                    $gridStyle .= 'min-height:' . (int)$stageHeight . 'px;';
                }
                $html .= '<div class="cms-gallery-grid' . ($hasFreeLayout ? ' cms-gallery-free-layout' : '') . '" style="' . $gridStyle . '">';
                foreach ($blocks as $block) {
                    $imageUrl = cmsBlockImageUrl($block);
                    if ($imageUrl === '' && !$adminPreview) {
                        continue;
                    }
                    $figureStyle = '';
                    if ($hasFreeLayout) {
                        $position = $positions[(int)$block['id']] ?? ['width' => 100, 'x' => 0, 'y' => 0, 'height' => 260];
                        $figureStyle = ' style="--cms-gallery-width:' . (float)$position['width'] . '%;--cms-gallery-left:' . (float)$position['x'] . '%;--cms-gallery-top:' . (int)$position['y'] . 'px;--cms-gallery-height:' . (int)$position['height'] . 'px;"';
                    }
                    $fieldPrefix = 'block'.(int)$block['id'].'_';
                    $html .= '<figure' . $figureStyle . '>';
                    if ($imageUrl !== '') {
                        $html .= '<img ' . (!empty($section['_smart_edit']) ? 'data-smart-field="'.$fieldPrefix.'image" ' : '') . 'src="' . cmsEscape($imageUrl) . '" alt="' . cmsEscape($block['title']) . '">';
                    } else {
                        $html .= '<div class="cms-gallery-placeholder"><i data-lucide="image"></i><span>เพิ่ม Image URL</span></div>';
                    }
                    if (!empty($block['title'])) {
                        $html .= '<figcaption>' . cmsVisualText($section,$fieldPrefix.'title',cmsEscape($block['title'])) . '</figcaption>';
                    }
                    $html .= '</figure>';
                }
                $html .= '</div>';
            } elseif ($type === 'cta') {
                $button = trim((string)($settings['button_text'] ?? 'ดูเพิ่มเติม'));
                $link = trim((string)($settings['link_url'] ?? '#'));
                $html .= '<div class="cms-cta-box">';
                if (!empty($section['content'])) {
                    $html .= '<div>' . $section['content'] . '</div>';
                }
                $html .= '<a href="' . cmsEscape($link) . '" class="cms-public-button">' . cmsEscape($button) . '</a>';
                $html .= '</div>';
            } else {
                $columns = max(1, min(4, (int)($settings['columns'] ?? 3)));
                $blocks = [];
                foreach (($section['blocks'] ?? []) as $block) {
                    if (!$adminPreview && empty($block['is_active'])) {
                        continue;
                    }
                    $blocks[] = $block;
                }

                $hasFreeLayout = strtolower((string)($settings['layout'] ?? '')) === 'free';
                foreach ($blocks as $block) {
                    $blockSettings = is_array($block['settings'] ?? null) ? $block['settings'] : [];
                    if (
                        (int)($blockSettings['width'] ?? 0) > 0 ||
                        (int)($blockSettings['x'] ?? 0) > 0 ||
                        (int)($blockSettings['y'] ?? 0) > 0 ||
                        (int)($blockSettings['height'] ?? 0) > 0
                    ) {
                        $hasFreeLayout = true;
                        break;
                    }
                }

                $positions = [];
                $stageHeight = 240;
                if ($hasFreeLayout) {
                    $defaultWidth = max(20, min(100, (int)floor(100 / $columns)));
                    $cursorX = 0;
                    $cursorY = 0;
                    $rowHeight = 0;
                    foreach ($blocks as $block) {
                        $blockSettings = is_array($block['settings'] ?? null) ? $block['settings'] : [];
                        $hasCustomPosition = (
                            (int)($blockSettings['width'] ?? 0) > 0 ||
                            (int)($blockSettings['x'] ?? 0) > 0 ||
                            (int)($blockSettings['y'] ?? 0) > 0 ||
                            (int)($blockSettings['height'] ?? 0) > 0
                        );
                        $width = max(20, min(100, (int)($blockSettings['width'] ?? 0) ?: $defaultWidth));
                        $height = max(120, min(1400, (int)($blockSettings['height'] ?? 0) ?: 280));
                        if ($hasCustomPosition) {
                            $x = max(0, min(100 - min($width, 100), (float)($blockSettings['x'] ?? 0)));
                            $y = max(0, min(4000, (int)($blockSettings['y'] ?? 0)));
                        } else {
                            if ($cursorX > 0 && $cursorX + $width > 100) {
                                $cursorX = 0;
                                $cursorY += $rowHeight + 18;
                                $rowHeight = 0;
                            }
                            $x = $cursorX;
                            $y = $cursorY;
                            $cursorX += $width + 2;
                            $rowHeight = max($rowHeight, $height);
                        }
                        $positions[(int)$block['id']] = [
                            'width' => $width,
                            'x' => $x,
                            'y' => $y,
                            'height' => $height,
                        ];
                        $stageHeight = max($stageHeight, $y + $height + 28);
                    }
                }

                $gridStyle = '--cms-columns:' . $columns . ';';
                if ($hasFreeLayout) {
                    $gridStyle .= 'min-height:' . (int)$stageHeight . 'px;';
                }
                $html .= '<div class="cms-card-grid' . ($hasFreeLayout ? ' cms-card-free-layout' : '') . '" style="' . $gridStyle . '">';
                foreach ($blocks as $block) {
                    $imageUrl = cmsBlockImageUrl($block);
                    $blockSettings = is_array($block['settings'] ?? null) ? $block['settings'] : [];
                    $cardAccent = cmsNormalizeHexColor($blockSettings['color'] ?? $accent, $accent);
                    $cardStyle = '--card-accent:' . cmsEscape($cardAccent) . ';';
                    if ($hasFreeLayout) {
                        $position = $positions[(int)$block['id']] ?? ['width' => 100, 'x' => 0, 'y' => 0, 'height' => 280];
                        $cardStyle .= '--cms-card-width:' . (float)$position['width'] . '%;';
                        $cardStyle .= '--cms-card-left:' . (float)$position['x'] . '%;';
                        $cardStyle .= '--cms-card-top:' . (int)$position['y'] . 'px;';
                        $cardStyle .= '--cms-card-height:' . (int)$position['height'] . 'px;';
                    }
                    $fieldPrefix = 'block'.(int)$block['id'].'_';
                    $html .= '<article class="cms-info-card" style="' . $cardStyle . '">';
                    if ($imageUrl !== '') {
                        $html .= '<img ' . (!empty($section['_smart_edit']) ? 'data-smart-field="'.$fieldPrefix.'image" ' : '') . 'src="' . cmsEscape($imageUrl) . '" alt="' . cmsEscape($block['title']) . '">';
                    } else {
                        $html .= '<span class="cms-card-icon"><i data-lucide="' . cmsEscape($block['icon'] ?: 'sparkles') . '"></i></span>';
                    }
                    $html .= '<h3>' . cmsVisualText($section,$fieldPrefix.'title',cmsEscape($block['title'])) . '</h3>';
                    if (!empty($block['content'])) {
                        $html .= '<p>' . cmsVisualText($section,$fieldPrefix.'content',nl2br(cmsEscape($block['content']))) . '</p>';
                    }
                    if (!empty($block['link_url'])) {
                        $html .= '<a href="' . cmsEscape($block['link_url']) . '">' . cmsEscape($block['button_text'] ?: 'อ่านเพิ่มเติม') . '</a>';
                    }
                    $html .= '</article>';
                }
                $html .= '</div>';
            }
        }

        $html .= '</div></section>';
    }

    return $html;
}

function cmsBlockImageUrl(array $block) {
    $imageUrl = trim((string)($block['image_url'] ?? ''));
    if ($imageUrl === '') {
        return '';
    }
    if (preg_match('/^https?:\/\//', $imageUrl) || ($imageUrl[0] === '/' && !str_starts_with($imageUrl,'//') && (cmsBaseUrl() === '' || str_starts_with($imageUrl,cmsBaseUrl().'/')))) {
        return $imageUrl;
    }
    return cmsBaseUrl() . '/' . ltrim($imageUrl, '/');
}
