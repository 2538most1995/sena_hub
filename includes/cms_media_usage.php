<?php

function cmsMediaLibraryPage(PDO $db, string $query, int $folderId, int $page): array {
    $where = [];
    $params = [];
    if ($query !== '') {
        $needle = '%' . strtr($query, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $where[] = "(m.filename LIKE ? ESCAPE '!' OR m.original_name LIKE ? ESCAPE '!' OR m.alt_text LIKE ? ESCAPE '!' OR m.path LIKE ? ESCAPE '!')";
        $params = array_fill(0, 4, $needle);
    }
    if ($folderId > 0) {
        $where[] = 'm.folder_id = ?';
        $params[] = $folderId;
    }
    $filter = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    $stmt = $db->prepare('SELECT COUNT(*) FROM media_assets m' . $filter);
    $stmt->execute($params);
    $total = (int)$stmt->fetchColumn();
    $limit = 24;
    $pages = max(1, (int)ceil($total / $limit));
    $page = max(1, min($page, $pages));
    $offset = ($page - 1) * $limit;
    $stmt = $db->prepare('SELECT m.*, f.name AS folder_name FROM media_assets m LEFT JOIN media_folders f ON f.id = m.folder_id' .
        $filter . " ORDER BY m.created_at DESC, m.id DESC LIMIT $limit OFFSET $offset");
    $stmt->execute($params);
    return ['assets' => $stmt->fetchAll(), 'total' => $total, 'page' => $page, 'pages' => $pages];
}

function cmsMediaUsage(PDO $db, array $asset): array {
    $path = ltrim((string)$asset['path'], '/');
    if (!str_starts_with($path, 'uploads/')) {
        return [];
    }

    // Match a complete stored path, including absolute URLs and JSON with escaped slashes.
    $pattern = '(^|[^[:alnum:]_.%+-])' . preg_quote($path) . '($|[^[:alnum:]_.%/+-])';
    $escapedSlash = chr(92) . '/';
    $sources = [
        'news' => ['ข่าวประชาสัมพันธ์', 'admin/news.php?action=edit&id=', 'id', 'title', 'image, content'],
        'newsletters' => ['จดหมายข่าว', 'admin/newsletter.php?action=edit&id=', 'id', 'title', 'image, content'],
        'articles' => ['บทความ', 'admin/articles.php?action=edit&id=', 'id', 'title', 'image, content'],
        'banners' => ['แบนเนอร์', 'admin/banners.php?action=edit&id=', 'id', 'title', 'image'],
        'downloads' => ['เอกสาร', 'admin/downloads.php?action=edit&id=', 'id', 'title', 'file_path, file_url'],
        'quick_links' => ['ลิงก์บริการ', 'admin/links.php?action=edit&id=', 'id', 'title', 'image_url'],
        'sidebar_executives' => ['ผู้บริหาร', 'admin/sidebar_executives.php?action=edit&id=', 'id', 'name', 'image'],
        'basic_pages' => ['หน้าข้อมูล', 'admin/basic_pages.php?action=edit&slug=', 'slug', 'page_title', 'hero_image, content, highlight_items'],
        'homepage_sections' => ['ส่วนหน้าแรกเดิม', 'admin/homepage_sections.php?action=edit&id=', 'id', 'title', 'content, cards_json, embeds_json'],
        'operation_reports' => ['รายงานผล', 'admin/reports.php?action=edit&id=', 'id', 'title', 'image, content'],
        'smart_content_entries' => ['เนื้อหา Smart CMS', '', 'id', 'title', 'fields'],
    ];
    $tables = array_fill_keys($db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN), true);
    $results = [];
    foreach ($sources as $table => [$label, $route, $id, $title, $columns]) {
        if (!isset($tables[$table])) {
            continue;
        }
        $stmt = $db->prepare("SELECT $id AS id, $title AS title FROM $table
            WHERE REGEXP_LIKE(REPLACE(CONCAT_WS(' ', $columns), ?, '/'), ?, 'c') ORDER BY $id DESC LIMIT 20");
        $stmt->execute([$escapedSlash, $pattern]);
        if ($rows = $stmt->fetchAll()) {
            $results[] = ['label' => $label, 'route' => $route, 'rows' => $rows];
        }
    }

    $references = [
        'cms_sections' => ['Page Builder เดิม', 'admin/cms_builder.php?id=', "SELECT p.id, p.title FROM cms_pages p
          WHERE EXISTS (SELECT 1 FROM cms_sections s LEFT JOIN cms_blocks b ON b.section_id = s.id WHERE s.page_id = p.id
            AND (b.image_id = ? OR REGEXP_LIKE(REPLACE(CONCAT_WS(' ', s.content, s.settings_json,
                b.image_url, b.content, b.link_url, b.settings_json), ?, '/'), ?, 'c'))) ORDER BY p.id DESC LIMIT 20", [(int)$asset['id'], $escapedSlash, $pattern]],
        'smart_documents' => ['ฉบับร่าง Smart Builder', 'admin/smart_builder.php?id=', 'SELECT p.id, p.title FROM smart_documents d
            JOIN cms_pages p ON p.id = d.page_id WHERE REGEXP_LIKE(REPLACE(d.draft, ?, \'/\'), ?, \'c\') ORDER BY p.id DESC LIMIT 20', [$escapedSlash, $pattern]],
        'smart_versions' => ['ประวัติ Smart Builder', 'admin/smart_builder.php?id=', 'SELECT p.id, p.title FROM cms_pages p
            WHERE EXISTS (SELECT 1 FROM smart_versions v WHERE v.page_id = p.id AND REGEXP_LIKE(REPLACE(v.document, ?, \'/\'), ?, \'c\'))
            ORDER BY p.id DESC LIMIT 20', [$escapedSlash, $pattern]],
        'settings' => ['การตั้งค่าเว็บไซต์', 'admin/settings.php', "SELECT id, CASE setting_key WHEN 'site_logo' THEN 'ตราหน่วยงาน'
            WHEN 'director_image' THEN 'รูปผู้บริหาร' END AS title FROM settings
            WHERE setting_key IN ('site_logo', 'director_image') AND REGEXP_LIKE(setting_value, ?, 'c')", [$pattern]],
        'facebook_news_overrides' => ['ปกข่าว Facebook', 'admin/facebook_posts.php?post=', 'SELECT o.post_id AS id, p.title FROM facebook_news_overrides o
            JOIN facebook_news_posts p ON p.page_id = o.page_id AND p.post_id = o.post_id
            JOIN facebook_news_feed f ON f.id = 1 AND f.page_id = o.page_id WHERE REGEXP_LIKE(o.cover_image, ?, \'c\')
            ORDER BY p.published_at DESC LIMIT 20', [$pattern]],
    ];
    foreach ($references as $table => [$label, $route, $query, $params]) {
        if (isset($tables[$table])) {
            $stmt = $db->prepare($query);
            $stmt->execute($params);
            if ($rows = $stmt->fetchAll()) {
                $results[] = ['label' => $label, 'route' => $route, 'rows' => $rows];
            }
        }
    }
    return $results;
}
