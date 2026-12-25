<?php
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/smart_documents.php';

function publicCatalogTypes(): array {
    return [
        'all' => 'ทุกประเภท',
        'news' => 'ข่าวประชาสัมพันธ์',
        'page' => 'หน้าเว็บไซต์',
        'document' => 'เอกสารดาวน์โหลด',
    ];
}

function publicCatalogQuery(mixed $input): string {
    return is_string($input) ? trim(mb_substr(trim($input), 0, 100)) : '';
}

function publicCatalogPattern(string $query): string {
    return '%' . strtr($query, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
}

function publicCatalogFixedPages(): array {
    return [
        '/' => ['หน้าแรก', 'ศูนย์ส่งเสริมการเรียนรู้ระดับอำเภอเสนา'],
        '/news.php' => ['ข่าวประชาสัมพันธ์', 'ประกาศและกิจกรรมล่าสุดของหน่วยงาน'],
        '/calendar.php' => ['ปฏิทินงานและกิจกรรม', 'ปฏิทินปฏิบัติงาน 4 หมวดหมู่ (เพื่อคุณวุฒิ พัฒนาตนเอง ตลอดชีวิต อื่นๆ) รองรับ JSON'],
        '/monthly_reports.php' => ['รายงานผลการดำเนินงานประจำเดือน', 'รวมการ์ดรายงานผลประจำเดือน วิดีโอ E-Book เอกสาร PDF และลิงก์รายงาน'],
        '/procurement.php' => ['ประกาศจัดซื้อจัดจ้าง', 'ประกาศเชิญชวน ราคากลาง ผู้ชนะการเสนอราคา แผนและสรุปผลการจัดซื้อจัดจ้าง'],
        '/services.php' => ['ศูนย์บริการประชาชน', 'ช่องทางบริการ แจ้งปัญหา ร้องเรียน/แจ้งเบาะแสทุจริต และติดตามคำร้อง'],
        '/ita.php' => ['ศูนย์ข้อมูลคุณธรรมและความโปร่งใส (ITA / OIT)', 'การเปิดเผยข้อมูลสาธารณะ โครงสร้าง แผนงาน งบประมาณ การจัดซื้อจัดจ้าง และช่องทางร้องเรียนทุจริต'],
        '/subdistricts.php' => ['ทำเนียบ ศกร.ระดับตำบล (17 ตำบล)', 'รายชื่อที่ตั้ง ช่องทางติดต่อ และแผนที่ ศกร.ระดับตำบล ทั้ง 17 ตำบลในอำเภอเสนา'],
        '/policy.php' => ['นโยบายเว็บไซต์และการคุ้มครองข้อมูลส่วนบุคคล (PDPA)', 'ประกาศความเป็นส่วนตัว นโยบายเว็บไซต์ ความมั่นคงปลอดภัยสารสนเทศ และการใช้คุกกี้'],
        '/downloads.php' => ['ศูนย์ดาวน์โหลดเอกสาร', 'เอกสาร คู่มือ และแบบฟอร์ม'],
        '/about.php' => ['เกี่ยวกับหน่วยงาน', 'ประวัติ ผู้บริหาร และข้อมูลหน่วยงาน'],
        '/contact.php' => ['ติดต่อเรา', 'ช่องทางติดต่อและสอบถามข้อมูล'],
        '/information.php' => ['สารสนเทศ', 'ข้อมูลและระบบสารสนเทศของสถานศึกษา'],
        '/learning_promotion.php' => ['จัดและส่งเสริมการเรียนรู้', 'ภารกิจส่งเสริมการเรียนรู้ของหน่วยงาน'],
        '/population_stats.php' => ['สถิติประชากร', 'ข้อมูลสถิติประชากรระดับอำเภอ'],
        '/hub/' => ['ศูนย์รวมบริการดิจิทัลครู (SENA Digital Hub)', 'พอร์ทัลรวมระบบงาน 6 หมวดภารกิจสำหรับครูและบุคลากร สกร.อำเภอเสนา'],
    ];
}

function publicCatalogSourceSql(string $kind, string $source, string $reference, string $title, string $summary, string $stamp, string $from = ''): string {
    // Installed sites can mix inherited and current table collations.
    // Explicit column aliases ensure compatibility across both MySQL 8 and MariaDB/older MySQL.
    $text = static fn(string $field): string => "CONVERT($field USING utf8mb4) COLLATE utf8mb4_unicode_ci";
    return "SELECT '$kind' AS kind, {$text($source)} AS source, {$text($reference)} AS reference, {$text($title)} AS title, {$text($summary)} AS summary, $stamp AS stamp $from";
}

function publicCatalogSources(PDO $db, string $type): array {
    $sources = [];
    $params = [];
    if ($type === 'all' || $type === 'news') {
        $sources[] = publicCatalogSourceSql('news', "'local_news'", 'id', 'title', 'excerpt', 'UNIX_TIMESTAMP(created_at)',
            'FROM news WHERE is_active = 1');
        foreach (['newsletter' => 'newsletters', 'article' => 'articles'] as $kind => $table) {
            $sources[] = publicCatalogSourceSql('news', "'$kind'", 'id', 'title', 'excerpt', 'UNIX_TIMESTAMP(created_at)',
                "FROM $table WHERE is_active = 1");
        }
        $feed = getPublicFacebookNewsState($db);
        if (!empty($feed['enabled'])) {
            $sources[] = publicCatalogSourceSql('news', "'facebook'", 'post_id', 'title', 'excerpt', 'published_at',
                'FROM facebook_news_posts WHERE page_id = ?');
            $params[] = $feed['page_id'];
        }
    }

    if ($type === 'all' || $type === 'page') {
        foreach (publicCatalogFixedPages() as $path => [$title, $summary]) {
            $sources[] = publicCatalogSourceSql('page', "'fixed'", '?', '?', '?', '0');
            array_push($params, $path, $title, $summary);
        }
        $sources[] = publicCatalogSourceSql('page', "'basic'", 'slug', 'page_title', 'intro_text', 'UNIX_TIMESTAMP(updated_at)',
            'FROM basic_pages WHERE is_active = 1');
        $visibility = "p.status = 'published'";
        if (getenv('SMART_CMS_DISABLED') !== '1' && smartAvailable($db) && cmsTableExists($db, 'smart_versions')) {
            // Match smartRelease(): a newer expired release falls back to legacy, not an older release.
            $visibility .= " OR (
                SELECT v.expires_at IS NULL OR v.expires_at > UTC_TIMESTAMP()
                FROM smart_versions v JOIN smart_documents d ON d.page_id = v.page_id
                WHERE v.page_id = p.id AND v.event = 'release' AND v.starts_at <= UTC_TIMESTAMP()
                AND v.id > COALESCE((SELECT MAX(id) FROM smart_versions WHERE page_id = p.id AND event = 'disable'), 0)
                ORDER BY v.starts_at DESC, v.id DESC LIMIT 1
            )";
        }
        $publicCmsPage = "p.page_type <> 'home' AND p.status <> 'archived' AND ($visibility)";
        $sources[] = publicCatalogSourceSql('page', "'custom'", 'c.slug', 'c.title', 'c.intro_text', 'UNIX_TIMESTAMP(c.updated_at)',
            "FROM custom_pages c WHERE c.is_active = 1 AND NOT EXISTS (
                SELECT 1 FROM cms_pages p WHERE $publicCmsPage
                AND p.legacy_source COLLATE utf8mb4_unicode_ci = CONCAT('custom:', c.id) COLLATE utf8mb4_unicode_ci
            )");
        $sources[] = publicCatalogSourceSql('page', "COALESCE(p.legacy_source, 'cms')", 'p.slug', 'p.title', 'p.summary',
            'UNIX_TIMESTAMP(COALESCE(p.published_at, p.updated_at))',
            "FROM cms_pages p WHERE $publicCmsPage AND NOT EXISTS (
                SELECT 1 FROM basic_pages b WHERE b.is_active = 1
                AND p.legacy_source COLLATE utf8mb4_unicode_ci = CONCAT('basic:', b.slug) COLLATE utf8mb4_unicode_ci
            )");
    }
    if ($type === 'all' || $type === 'document') {
        $sources[] = publicCatalogSourceSql('document', "'document'", 'id', 'title', 'description', 'UNIX_TIMESTAMP(created_at)',
            'FROM downloads WHERE ' . publicDocumentConditions());
    }
    return [implode(' UNION ALL ', $sources), $params];
}

function publicCatalogResults(PDO $db, string $type, string $query, int $requestedPage, int $perPage = 12): array {
    $type = array_key_exists($type, publicCatalogTypes()) ? $type : 'all';
    [$sources, $params] = publicCatalogSources($db, $type);
    // Explicit aliases are declared in every UNION branch for MySQL & MariaDB portability.
    $from = "FROM ($sources) AS catalog";
    if ($query !== '') {
        $from .= " WHERE (title LIKE ? ESCAPE '!' OR summary LIKE ? ESCAPE '!')";
        $pattern = publicCatalogPattern($query);
        array_push($params, $pattern, $pattern);
    }
    $count = $db->prepare("SELECT COUNT(*) $from");
    $count->execute($params);
    $total = (int)$count->fetchColumn();

    $perPage = max(1, min(200, $perPage));
    $pages = max(1, (int)ceil($total / $perPage));
    $page = min(max(1, $requestedPage), $pages);
    $rows = [];
    if ($total > 0) {
        $offset = ($page - 1) * $perPage;
        $stmt = $db->prepare("SELECT * $from ORDER BY stamp DESC, source, reference LIMIT $perPage OFFSET $offset");
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
    }
    return compact('rows', 'total', 'pages', 'page');
}

function publicCatalogKindCounts(PDO $db, string $query): array {
    $counts = ['all' => 0, 'news' => 0, 'page' => 0, 'document' => 0];
    if ($query === '') return $counts;
    [$sources, $params] = publicCatalogSources($db, 'all');
    $pattern = publicCatalogPattern($query);
    array_push($params, $pattern, $pattern);
    $stmt = $db->prepare("SELECT kind, COUNT(*) AS cnt FROM ($sources) AS catalog WHERE (title LIKE ? ESCAPE '!' OR summary LIKE ? ESCAPE '!') GROUP BY kind");
    $stmt->execute($params);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $k = (string)($r['kind'] ?? '');
        $c = (int)($r['cnt'] ?? 0);
        if (isset($counts[$k])) {
            $counts[$k] = $c;
            $counts['all'] += $c;
        }
    }
    return $counts;
}

function publicCatalogUrl(array $row): string {
    $reference = (string)$row['reference'];
    return match ($row['source']) {
        'local_news' => publishedNewsUrl(['id' => (int)$reference]),
        'newsletter', 'article' => publishedNewsUrl(['id' => (int)$reference, 'publication_type' => $row['source']]),
        'facebook' => publishedNewsUrl(['facebook_id' => $reference]),
        'document' => BASE_URL . '/download.php?id=' . (int)$reference,
        'fixed' => BASE_URL . $reference,
        'basic' => BASE_URL . '/basic_page.php?slug=' . rawurlencode($reference),
        'custom' => BASE_URL . '/page.php?slug=' . rawurlencode($reference),
        'report:lifelong', 'report:self_development', 'report:qualification' => BASE_URL . getReportTypeUrl(substr($row['source'], 7)),
        default => BASE_URL . '/cms_page.php?slug=' . rawurlencode($reference),
    };
}

function publicDocumentConditions(): string {
    return "is_active = 1 AND (COALESCE(file_path, '') <> '' OR file_url LIKE 'https://%' OR file_url LIKE 'http://%')";
}

function publicDocumentCategories(PDO $db): array {
    $category = "COALESCE(NULLIF(TRIM(doc_category), ''), 'ทั่วไป')";
    return $db->query("SELECT DISTINCT $category AS name FROM downloads WHERE " . publicDocumentConditions()
        . " ORDER BY name")->fetchAll(PDO::FETCH_COLUMN);
}

function publicDocumentCategoryCounts(PDO $db, string $query = '', string $fileType = ''): array {
    $conditions = publicDocumentConditions();
    $params = [];
    if ($query !== '') {
        $conditions .= " AND (title LIKE ? ESCAPE '!' OR description LIKE ? ESCAPE '!')";
        $pattern = publicCatalogPattern($query);
        array_push($params, $pattern, $pattern);
    }
    if ($fileType !== '') {
        $conditions .= " AND UPPER(TRIM(COALESCE(file_type, ''))) LIKE ?";
        $params[] = strtoupper($fileType) . '%';
    }
    $categoryExpr = "COALESCE(NULLIF(TRIM(doc_category), ''), 'ทั่วไป')";
    $stmt = $db->prepare("SELECT $categoryExpr AS name, COUNT(*) AS cnt FROM downloads WHERE $conditions GROUP BY $categoryExpr ORDER BY name");
    $stmt->execute($params);
    $map = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $map[(string)$row['name']] = (int)$row['cnt'];
    }
    return $map;
}

function publicDocumentResults(PDO $db, string $category, string $query, int $requestedPage, string $sort = 'default', string $fileType = ''): array {
    $conditions = publicDocumentConditions();
    $params = [];
    if ($category !== '') {
        $conditions .= " AND COALESCE(NULLIF(TRIM(doc_category), ''), 'ทั่วไป') = ?";
        $params[] = $category;
    }
    if ($query !== '') {
        $conditions .= " AND (title LIKE ? ESCAPE '!' OR description LIKE ? ESCAPE '!')";
        $pattern = publicCatalogPattern($query);
        array_push($params, $pattern, $pattern);
    }
    if ($fileType !== '') {
        $conditions .= " AND UPPER(TRIM(COALESCE(file_type, ''))) LIKE ?";
        $params[] = strtoupper($fileType) . '%';
    }
    $stmt = $db->prepare("SELECT COUNT(*) FROM downloads WHERE $conditions");
    $stmt->execute($params);
    $total = (int)$stmt->fetchColumn();
    $perPage = 12;
    $pages = max(1, (int)ceil($total / $perPage));
    $page = min(max(1, $requestedPage), $pages);
    $offset = ($page - 1) * $perPage;
    $orderBy = match ($sort) {
        'newest' => 'created_at DESC, id DESC',
        'title' => 'title ASC, id DESC',
        'popular' => 'download_count DESC, id DESC',
        default => 'sort_order ASC, id DESC',
    };
    $rows = [];
    if ($total > 0) {
        if (function_exists('ensureDownloadsCoverColumn')) {
            ensureDownloadsCoverColumn($db);
        }
        $stmt = $db->prepare("SELECT id, title, description, doc_category, file_path, file_url, cover_url, file_type, file_size, created_at, download_count
            FROM downloads WHERE $conditions ORDER BY $orderBy LIMIT $perPage OFFSET $offset");
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
    }
    return compact('rows', 'total', 'pages', 'page');
}

function renderPublicCatalogPagination(string $path, array $filters, int $page, int $pages): void {
    if ($pages < 2) return;

    $url = static function (int $number) use ($path, $filters): string {
        $params = array_filter($filters, static fn($value) => $value !== '');
        if ($number > 1) $params['page'] = $number;
        return $params ? $path . '?' . http_build_query($params) : $path;
    };

    $window = [];
    for ($i = 1; $i <= $pages; $i++) {
        if ($i === 1 || $i === $pages || abs($i - $page) <= 1) {
            $window[] = $i;
        }
    }
    ?>
    <nav class="pagination public-catalog-pagination" aria-label="หน้ารายการ">
        <?php if ($page > 1): ?>
            <a class="is-nav" href="<?= e($url($page - 1)) ?>" rel="prev">‹ ก่อนหน้า</a>
        <?php else: ?>
            <span class="is-nav is-disabled" aria-disabled="true">‹ ก่อนหน้า</span>
        <?php endif; ?>

        <?php
        $prevNum = 0;
        foreach ($window as $num):
            if ($prevNum > 0 && $num - $prevNum > 1):
        ?>
            <span class="is-ellipsis" aria-hidden="true">…</span>
        <?php
            endif;
            if ($num === $page):
        ?>
            <span class="is-page active" aria-current="page"><?= number_format($num) ?></span>
        <?php else: ?>
            <a class="is-page" href="<?= e($url($num)) ?>"><?= number_format($num) ?></a>
        <?php
            endif;
            $prevNum = $num;
        endforeach;
        ?>

        <?php if ($page < $pages): ?>
            <a class="is-nav" href="<?= e($url($page + 1)) ?>" rel="next">ถัดไป ›</a>
        <?php else: ?>
            <span class="is-nav is-disabled" aria-disabled="true">ถัดไป ›</span>
        <?php endif; ?>

        <span class="is-summary">หน้า <?= number_format($page) ?> / <?= number_format($pages) ?></span>
    </nav>
    <?php
}
