<?php
declare(strict_types=1);

/**
 * Homepage Agency Showcase Blocks:
 * 1. รายงานผลการดำเนินงานประจำเดือน (Video / E-Book / PDF / Link Cards + Preview Modal)
 * 2. ประกาศจัดซื้อจัดจ้าง (Official Thai Government Procurement Notices + e-GP)
 */

function monthlyReportMediaTypes(): array {
    return [
        'video' => ['label' => 'วิดีโอ', 'icon' => 'play-circle', 'tone' => 'video', 'cta' => 'ชมวิดีโอ'],
        'ebook' => ['label' => 'E-Book', 'icon' => 'book-open', 'tone' => 'ebook', 'cta' => 'อ่าน E-Book'],
        'pdf'   => ['label' => 'เอกสาร PDF', 'icon' => 'file-text', 'tone' => 'pdf', 'cta' => 'เปิดอ่าน PDF'],
        'link'  => ['label' => 'ลิงก์ข้อมูล', 'icon' => 'external-link', 'tone' => 'link', 'cta' => 'เปิดลิงก์'],
    ];
}

function procurementNoticeTypes(): array {
    require_once __DIR__ . '/gdrive_storage.php';
    try {
        if (function_exists('getDB')) {
            return gdriveGetAllProcurementTypes(getDB());
        }
    } catch (Throwable $e) {
    }
    return [
        'invitation' => ['label' => 'ประกาศเชิญชวน', 'tone' => 'blue'],
        'winner'     => ['label' => 'ผู้ชนะการเสนอราคา', 'tone' => 'emerald'],
        'plan'       => ['label' => 'แผนจัดซื้อจัดจ้าง', 'tone' => 'purple'],
        'median'     => ['label' => 'ประกาศราคากลาง', 'tone' => 'amber'],
        'summary'    => ['label' => 'สรุปผล (สขร.1)', 'tone' => 'slate'],
    ];
}

function ensureMonthlyReportsTable(PDO $db): void {
    static $ready = false;
    if ($ready) {
        return;
    }
    if (!function_exists('cmsTableExists') || !cmsTableExists($db, 'monthly_reports')) {
        $db->exec("CREATE TABLE IF NOT EXISTS monthly_reports (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            summary VARCHAR(500) NOT NULL DEFAULT '',
            report_month VARCHAR(60) NOT NULL DEFAULT '',
            media_type VARCHAR(20) NOT NULL DEFAULT 'pdf',
            media_url VARCHAR(1000) NOT NULL DEFAULT '',
            file_path VARCHAR(500) NOT NULL DEFAULT '',
            cover_image VARCHAR(500) NOT NULL DEFAULT '',
            sort_order INT NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_active_sort (is_active, sort_order, id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    // Seed authentic initial items once if table is empty and not previously seeded
    try {
        $seeded = $db->query("SELECT setting_value FROM settings WHERE setting_key = 'monthly_reports_seeded'")->fetchColumn();
        if ($seeded !== '1') {
            $count = (int)$db->query('SELECT COUNT(*) FROM monthly_reports')->fetchColumn();
            if ($count === 0) {
                $stmt = $db->prepare('INSERT INTO monthly_reports (title, summary, report_month, media_type, media_url, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)');
                $defaults = [
                    [
                        'สรุปผลการดำเนินงานประจำเดือน กุมภาพันธ์ พ.ศ. 2569',
                        'รายงานสรุปผลการจัดการเรียนรู้ตลอดชีวิต กิจกรรมส่งเสริมการอ่าน และผลการดำเนินงานประจำเดือน สกร.ระดับอำเภอเสนา',
                        'กุมภาพันธ์ 2569',
                        'pdf',
                        'https://drive.google.com/file/d/14dceZm2oye__Isu3iRkN3oLnsg27-6o6/preview',
                        1,
                    ],
                    [
                        'บทบาทหน้าที่ จาก กศน. สู่ สกร.',
                        'คลิปประชาสัมพันธ์ภารกิจและบทบาทของกรมส่งเสริมการเรียนรู้ (สกร.) เพื่อการเรียนรู้ตลอดชีวิตของประชาชน',
                        'สื่อประชาสัมพันธ์',
                        'video',
                        'https://www.youtube.com/watch?v=dMBizTGYtgs',
                        2,
                    ],
                ];
                foreach ($defaults as $row) {
                    $stmt->execute($row);
                }
            }
            $db->exec("INSERT INTO settings (setting_key, setting_value) VALUES ('monthly_reports_seeded', '1')
                ON DUPLICATE KEY UPDATE setting_value = '1'");
        }
    } catch (Throwable $e) {
        error_log('Monthly reports seed skipped: ' . $e->getMessage());
    }
    $ready = true;
}

function ensureProcurementNoticesTable(PDO $db): void {
    static $ready = false;
    if ($ready) {
        return;
    }
    if (!function_exists('cmsTableExists') || !cmsTableExists($db, 'procurement_notices')) {
        $db->exec("CREATE TABLE IF NOT EXISTS procurement_notices (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            notice_type VARCHAR(40) NOT NULL DEFAULT 'invitation',
            reference_no VARCHAR(100) NOT NULL DEFAULT '',
            fiscal_year VARCHAR(10) NOT NULL DEFAULT '',
            budget_amount DECIMAL(14,2) DEFAULT NULL,
            published_date DATE NOT NULL,
            file_path VARCHAR(500) NOT NULL DEFAULT '',
            external_url VARCHAR(1000) NOT NULL DEFAULT '',
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_active_date (is_active, published_date, id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
    $ready = true;
}

function monthlyReportSafeUrl(string $url): string {
    $url = trim($url);
    if ($url === '') {
        return '';
    }
    if (str_starts_with($url, '/')) {
        return $url;
    }
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return '';
    }
    $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
    return in_array($scheme, ['http', 'https'], true) ? $url : '';
}

function resolveMonthlyReportMedia(array $item): array {
    $type = strtolower(trim((string)($item['media_type'] ?? 'pdf')));
    $types = monthlyReportMediaTypes();
    if (!isset($types[$type])) {
        $type = 'link';
    }
    $meta = $types[$type];
    $rawUrl = monthlyReportSafeUrl((string)($item['media_url'] ?? ''));
    $filePath = trim((string)($item['file_path'] ?? ''));
    $coverPath = trim((string)($item['cover_image'] ?? ''));

    $coverUrl = '';
    if ($coverPath !== '') {
        $coverUrl = str_starts_with($coverPath, 'http') ? monthlyReportSafeUrl($coverPath) : BASE_URL . '/' . ltrim($coverPath, '/');
    }

    $openUrl = '';
    $embedUrl = '';
    $embedMode = 'doc'; // 'video' (16:9) or 'doc' (tall reader)

    if ($filePath !== '' && resolveStoredUploadPath($filePath) !== null) {
        $localUrl = BASE_URL . '/' . ltrim($filePath, '/');
        $openUrl = $localUrl;
        if (str_ends_with(strtolower($filePath), '.pdf')) {
            $embedUrl = $localUrl;
            $embedMode = 'doc';
        }
    }

    if ($openUrl === '' && $rawUrl !== '') {
        $openUrl = $rawUrl;
        $parts = parse_url($rawUrl);
        $host = strtolower((string)($parts['host'] ?? ''));
        $path = (string)($parts['path'] ?? '');
        parse_str((string)($parts['query'] ?? ''), $query);

        // YouTube detection
        $ytId = '';
        if ($host === 'youtu.be') {
            $ytId = trim($path, '/');
        } elseif (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'www.youtube-nocookie.com'], true)) {
            if (!empty($query['v']) && is_string($query['v'])) {
                $ytId = $query['v'];
            } elseif (preg_match('~^/(?:embed|shorts)/([A-Za-z0-9_-]{11})~', $path, $m)) {
                $ytId = $m[1];
            }
        }
        if ($ytId !== '' && preg_match('/\A[A-Za-z0-9_-]{11}\z/', $ytId)) {
            $embedUrl = 'https://www.youtube-nocookie.com/embed/' . $ytId . '?rel=0';
            $embedMode = 'video';
            if ($coverUrl === '') {
                $coverUrl = 'https://i.ytimg.com/vi/' . $ytId . '/hqdefault.jpg';
            }
        } elseif ($host === 'drive.google.com' && preg_match('~^/file/d/([A-Za-z0-9_-]{8,100})~', $path, $m)) {
            $embedUrl = 'https://drive.google.com/file/d/' . $m[1] . '/preview';
            $openUrl = 'https://drive.google.com/file/d/' . $m[1] . '/view';
            $embedMode = $type === 'video' ? 'video' : 'doc';
        } elseif (in_array($type, ['ebook', 'pdf'], true)) {
            $embedUrl = $rawUrl;
            $embedMode = 'doc';
        }
    }

    return [
        'type' => $type,
        'meta' => $meta,
        'cover_url' => $coverUrl,
        'open_url' => $openUrl,
        'embed_url' => $embedUrl,
        'embed_mode' => $embedMode,
    ];
}

function getMonthlyReports(PDO $db, int $limit = 6, string $mediaType = '', string $search = '', bool $onlyActive = true): array {
    ensureMonthlyReportsTable($db);
    $where = [];
    $params = [];
    if ($onlyActive) {
        $where[] = 'is_active = 1';
    }
    if ($mediaType !== '' && isset(monthlyReportMediaTypes()[$mediaType])) {
        $where[] = 'media_type = ?';
        $params[] = $mediaType;
    }
    if ($search !== '') {
        $like = '%' . strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $where[] = "(title LIKE ? ESCAPE '!' OR summary LIKE ? ESCAPE '!' OR report_month LIKE ? ESCAPE '!')";
        array_push($params, $like, $like, $like);
    }
    $sql = 'SELECT * FROM monthly_reports' . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
        . ' ORDER BY sort_order ASC, id DESC LIMIT ' . max(1, min(100, $limit));
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if ($onlyActive) {
        $rows = array_values(array_filter($rows, static function (array $row): bool {
            $url = (string)($row['media_url'] ?? '');
            return !preg_match('/(?:8XXPxLLgwt8|q6EoRBvdVPQ|oHg5SJYRHA0)/i', $url);
        }));
    }
    return $rows;
}

function getProcurementNotices(PDO $db, int $limit = 6, string $noticeType = '', string $fiscalYear = '', string $search = '', bool $onlyActive = true): array {
    ensureProcurementNoticesTable($db);
    $where = [];
    $params = [];
    if ($onlyActive) {
        $where[] = 'is_active = 1';
    }
    if ($noticeType !== '' && isset(procurementNoticeTypes()[$noticeType])) {
        $where[] = 'notice_type = ?';
        $params[] = $noticeType;
    }
    if ($fiscalYear !== '' && preg_match('/\A[0-9]{4}\z/', $fiscalYear)) {
        $where[] = 'fiscal_year = ?';
        $params[] = $fiscalYear;
    }
    if ($search !== '') {
        $like = '%' . strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $where[] = "(title LIKE ? ESCAPE '!' OR reference_no LIKE ? ESCAPE '!')";
        array_push($params, $like, $like);
    }
    $sql = 'SELECT * FROM procurement_notices' . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
        . ' ORDER BY published_date DESC, id DESC LIMIT ' . max(1, min(100, $limit));
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getFallbackProcurementItems(PDO $db, int $limit = 5): array {
    $items = [];
    try {
        $stmt = $db->prepare("SELECT id, title, file_path, file_url, file_type, created_at
            FROM downloads
            WHERE is_active = 1 AND (title LIKE '%จัดซื้อ%' OR title LIKE '%จัดจ้าง%' OR title LIKE '%ประกวดราคา%' OR title LIKE '%เสนอราคา%' OR title LIKE '%ราคากลาง%' OR title LIKE '%สขร%')
            ORDER BY created_at DESC LIMIT " . max(1, min(20, $limit)));
        $stmt->execute();
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $dl) {
            $items[] = [
                'title' => (string)$dl['title'],
                'notice_type' => 'invitation',
                'reference_no' => '',
                'fiscal_year' => '',
                'budget_amount' => null,
                'published_date' => substr((string)$dl['created_at'], 0, 10),
                'url' => getDownloadUrl($dl),
                'external' => !empty($dl['file_url']),
            ];
        }
    } catch (Throwable $e) {
    }
    if (count($items) < $limit) {
        try {
            $rem = $limit - count($items);
            $stmt = $db->prepare("SELECT post_id AS facebook_id, title, published_at, permalink AS external_url
                FROM facebook_news_posts
                WHERE title LIKE '%จัดซื้อ%' OR title LIKE '%จัดจ้าง%' OR title LIKE '%ประกวดราคา%' OR title LIKE '%เสนอราคา%' OR title LIKE '%ราคากลาง%'
                ORDER BY published_at DESC LIMIT " . max(1, $rem));
            $stmt->execute();
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fb) {
                $dt = (new DateTimeImmutable('@' . (int)$fb['published_at']))->setTimezone(new DateTimeZone('Asia/Bangkok'));
                $items[] = [
                    'title' => (string)$fb['title'],
                    'notice_type' => str_contains((string)$fb['title'], 'ผู้ชนะ') ? 'winner' : 'invitation',
                    'reference_no' => '',
                    'fiscal_year' => (string)((int)$dt->format('Y') + 543),
                    'budget_amount' => null,
                    'published_date' => $dt->format('Y-m-d'),
                    'url' => publishedNewsUrl($fb),
                    'external' => false,
                ];
            }
        } catch (Throwable $e) {
        }
    }
    return $items;
}

function renderMonthlyReportCardHtml(array $item): string {
    $resolved = resolveMonthlyReportMedia($item);
    $meta = $resolved['meta'];
    $type = $resolved['type'];
    $title = (string)($item['title'] ?? '');
    $summary = (string)($item['summary'] ?? '');
    $month = trim((string)($item['report_month'] ?? ''));
    $coverUrl = $resolved['cover_url'];
    $openUrl = $resolved['open_url'];
    $embedUrl = $resolved['embed_url'];
    $embedMode = $resolved['embed_mode'];

    ob_start();
    ?>
    <article class="mrep-card tone-<?= e($meta['tone']) ?>" data-mrep-type="<?= e($type) ?>">
        <div class="mrep-cover<?= $coverUrl !== '' ? ' has-photo' : '' ?>">
            <?php if ($coverUrl !== ''): ?>
                <img src="<?= e($coverUrl) ?>" alt="<?= e($title) ?>" loading="lazy" decoding="async">
                <?php if ($type === 'video'): ?>
                    <span class="mrep-play-badge" aria-hidden="true"><i data-lucide="play"></i></span>
                <?php endif; ?>
            <?php else: ?>
                <div class="mrep-cover-art">
                    <span class="mrep-cover-icon" aria-hidden="true"><i data-lucide="<?= e($meta['icon']) ?>"></i></span>
                    <span class="mrep-cover-label"><?= e($meta['label']) ?></span>
                </div>
            <?php endif; ?>
            <span class="mrep-type-pill tone-<?= e($meta['tone']) ?>">
                <i data-lucide="<?= e($meta['icon']) ?>" style="width:13px;height:13px" aria-hidden="true"></i>
                <?= e($meta['label']) ?>
            </span>
            <?php if ($month !== ''): ?>
                <span class="mrep-month-pill"><?= e($month) ?></span>
            <?php endif; ?>
        </div>
        <div class="mrep-body">
            <h3><?= e($title) ?></h3>
            <?php if ($summary !== ''): ?>
                <p><?= e(truncateText($summary, 115)) ?></p>
            <?php endif; ?>
            <div class="mrep-actions">
                <?php if ($embedUrl !== ''): ?>
                    <button
                        type="button"
                        class="mrep-btn-primary"
                        data-media-preview
                        data-media-title="<?= e($title) ?>"
                        data-media-embed="<?= e($embedUrl) ?>"
                        data-media-open="<?= e($openUrl ?: $embedUrl) ?>"
                        data-media-mode="<?= e($embedMode) ?>"
                        data-media-label="<?= e($meta['label']) ?>"
                    >
                        <i data-lucide="<?= e($meta['icon']) ?>" style="width:15px;height:15px" aria-hidden="true"></i>
                        <span><?= e($meta['cta']) ?></span>
                    </button>
                    <?php if ($openUrl !== ''): ?>
                        <a href="<?= e($openUrl) ?>" target="_blank" rel="noopener noreferrer" class="mrep-btn-ghost" title="เปิดหน้าเต็มในแท็บใหม่" aria-label="เปิด <?= e($title) ?> ในแท็บใหม่">
                            <i data-lucide="external-link" style="width:14px;height:14px" aria-hidden="true"></i>
                        </a>
                    <?php endif; ?>
                <?php elseif ($openUrl !== ''): ?>
                    <a href="<?= e($openUrl) ?>" target="_blank" rel="noopener noreferrer" class="mrep-btn-primary">
                        <i data-lucide="<?= e($meta['icon']) ?>" style="width:15px;height:15px" aria-hidden="true"></i>
                        <span><?= e($meta['cta']) ?></span>
                    </a>
                <?php else: ?>
                    <span class="mrep-btn-muted">รอแนบสื่อ/เอกสาร</span>
                <?php endif; ?>
            </div>
        </div>
    </article>
    <?php
    return (string)ob_get_clean();
}

function renderHomeMonthlyReportsSection(PDO $db, int $limit = 6): string {
    $items = getMonthlyReports($db, $limit);
    $types = monthlyReportMediaTypes();
    $counts = array_fill_keys(array_keys($types), 0);
    foreach ($items as $it) {
        $t = (string)($it['media_type'] ?? 'pdf');
        if (isset($counts[$t])) {
            $counts[$t]++;
        }
    }

    ob_start();
    ?>
    <section class="home-agency-section home-monthly-reports fade-in" id="monthly-reports" aria-labelledby="monthly-reports-heading">
        <div class="agency-sec-head">
            <div class="agency-sec-title">
                <span class="agency-sec-icon is-purple" aria-hidden="true"><i data-lucide="bar-chart-3"></i></span>
                <div>
                    <h2 id="monthly-reports-heading">รายงานผลการดำเนินงานประจำเดือน</h2>
                    <p>สรุปผลกิจกรรม วิดีโอ E-Book เอกสาร PDF และลิงก์รายงานสำคัญของหน่วยงาน</p>
                </div>
            </div>
            <a href="<?= BASE_URL ?>/monthly_reports.php" class="agency-sec-more">
                <span>ดูทั้งหมด</span>
                <i data-lucide="arrow-right" style="width:15px;height:15px" aria-hidden="true"></i>
            </a>
        </div>

        <div class="mrep-filter-bar" role="tablist" aria-label="กรองตามประเภทสื่อรายงานผล" data-mrep-filters>
            <button type="button" class="mrep-filter-pill is-active" data-mrep-filter="all" aria-selected="true">ทั้งหมด (<?= count($items) ?>)</button>
            <?php foreach ($types as $key => $info): ?>
                <?php if ($counts[$key] > 0): ?>
                    <button type="button" class="mrep-filter-pill" data-mrep-filter="<?= e($key) ?>" aria-selected="false">
                        <i data-lucide="<?= e($info['icon']) ?>" style="width:14px;height:14px" aria-hidden="true"></i>
                        <?= e($info['label']) ?> (<?= $counts[$key] ?>)
                    </button>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>

        <?php if (!empty($items)): ?>
            <div class="mrep-grid" data-mrep-grid>
                <?php foreach ($items as $item): ?>
                    <?= renderMonthlyReportCardHtml($item) ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="agency-empty-box">
                <i data-lucide="folder-open" style="width:22px;height:22px" aria-hidden="true"></i>
                <span>ยังไม่มีรายงานผลประจำเดือนที่เผยแพร่ในขณะนี้</span>
            </div>
        <?php endif; ?>
    </section>
    <?php
    return (string)ob_get_clean();
}

require_once __DIR__ . '/sena_official_docs_library.php';

function classifyDownloadBucket(array $dl): array {
    $title = trim((string)($dl['title'] ?? ''));
    $cat = trim((string)($dl['doc_category'] ?? ''));

    // 1. Exact curated doc_category priority (ensures 100% consistency with downloads.php)
    $exactMap = [
        'คู่มือ/แนวทาง สกร.'          => ['bucket' => 'manual',      'label' => 'คู่มือ / แนวทาง สกร.',  'tone' => 'purple'],
        'คู่มือ/แนวทาง'               => ['bucket' => 'manual',      'label' => 'คู่มือ / แนวทาง สกร.',  'tone' => 'purple'],
        'หลักสูตร'                    => ['bucket' => 'manual',      'label' => 'คู่มือ / แนวทาง สกร.',  'tone' => 'purple'],
        'นโยบาย/แผนการศึกษา'          => ['bucket' => 'policy',      'label' => 'นโยบาย / แผนการศึกษา', 'tone' => 'teal'],
        'พ.ร.บ./กฎหมายการศึกษา'       => ['bucket' => 'law',         'label' => 'พ.ร.บ. / กฎหมาย',      'tone' => 'blue'],
        'กฎหมาย'                      => ['bucket' => 'law',         'label' => 'พ.ร.บ. / กฎหมาย',      'tone' => 'blue'],
        'ข้าราชการครู/วPA'            => ['bucket' => 'teacher_reg', 'label' => 'ข้าราชการครู / วPA',   'tone' => 'indigo'],
        'พนักงานราชการ/สิทธิประโยชน์'  => ['bucket' => 'emp_reg',     'label' => 'พนักงานราชการ',         'tone' => 'sky'],
        'คำสั่ง'                      => ['bucket' => 'order',       'label' => 'คำสั่ง / หนังสือราชการ', 'tone' => 'amber'],
        'หนังสือราชการ'               => ['bucket' => 'order',       'label' => 'หนังสือราชการ',         'tone' => 'amber'],
        'เรื่องน่ารู้พระราชประวัติ ร.9' => ['bucket' => 'royal',       'label' => 'พระราชประวัติ ร.9',     'tone' => 'rose'],
    ];
    if (isset($exactMap[$cat])) {
        return $exactMap[$cat];
    }

    // 1b. Dynamic custom document categories added by admin
    $genericCats = ['', 'ทั่วไป', 'เอกสารวิชาการ', 'แบบฟอร์ม'];
    if ($cat !== '' && !in_array($cat, $genericCats, true)) {
        return [
            'bucket' => 'custom_' . substr(md5($cat), 0, 8),
            'label' => $cat,
            'tone' => 'teal',
        ];
    }

    // 2. Fallback classification by title for legacy/general records
    if (preg_match('/พระราชประวัติ|ในหลวงรัชกาลที่\s*9|พ่อหลวง|เพลงพระราชนิพนธ์/u', $title)) {
        return ['bucket' => 'royal', 'label' => 'พระราชประวัติ ร.9', 'tone' => 'rose'];
    }
    if (preg_match('/พนักงานราชการ|ประกาศ\s*คพร\./u', $title)) {
        return ['bucket' => 'emp_reg', 'label' => 'พนักงานราชการ', 'tone' => 'sky'];
    }
    if (preg_match('/พระราชบัญญัติ|พ\.ร\.บ\.|คำสั่ง\s*คสช\./u', $title)) {
        return ['bucket' => 'law', 'label' => 'พ.ร.บ. / กฎหมาย', 'tone' => 'blue'];
    }
    if (preg_match('/วิทยฐานะ|วิทยาฐานะ|วPA|ข้าราชการครู|ก\.ค\.ศ\.|ศึกษาธิการจังหวัด|ใบอนุญาตประกอบวิชาชีพ/u', $title)) {
        return ['bucket' => 'teacher_reg', 'label' => 'ข้าราชการครู / วPA', 'tone' => 'indigo'];
    }
    if (preg_match('/นโยบายและจุดเน้น|นโยบายการศึกษา|แผนการศึกษา|ยุทธศาสตร์ชาติ|มาตรฐานการศึกษา|แผนพัฒนาเศรษฐกิจ|แผนปฏิรูป|SDG|พระบรมราโชบาย/u', $title)) {
        return ['bucket' => 'policy', 'label' => 'นโยบาย / แผนการศึกษา', 'tone' => 'teal'];
    }
    if (preg_match('/คำสั่ง|หนังสือราชการ/u', $title)) {
        return ['bucket' => 'order', 'label' => 'คำสั่ง / หนังสือราชการ', 'tone' => 'amber'];
    }
    if (preg_match('/คู่มือ|หลักสูตร|แนวทาง|กรอบการ|จุดเน้นการดำเนินงานกรมส่งเสริมการเรียนรู้|วิชาการ/u', $title)) {
        return ['bucket' => 'manual', 'label' => 'คู่มือ / แนวทาง สกร.', 'tone' => 'purple'];
    }
    return ['bucket' => 'order', 'label' => 'หนังสือราชการ / แบบฟอร์ม', 'tone' => 'slate'];
}

function renderHomeProcurementSection(PDO $db, int $limit = 8): string {
    ensureSenaOfficialDocsSeeded($db);

    $notices = getProcurementNotices($db, $limit);
    $types = procurementNoticeTypes();
    $procRows = [];
    foreach ($notices as $n) {
        $url = '';
        $external = false;
        if (!empty($n['file_path']) && resolveStoredUploadPath((string)$n['file_path']) !== null) {
            $url = BASE_URL . '/' . ltrim((string)$n['file_path'], '/');
        } elseif (!empty($n['external_url'])) {
            $url = monthlyReportSafeUrl((string)$n['external_url']);
            $external = true;
        }
        $tKey = isset($types[$n['notice_type']]) ? (string)$n['notice_type'] : 'invitation';
        $isDirectPdf = $url !== '' && str_ends_with(strtolower(parse_url($url, PHP_URL_PATH) ?? ''), '.pdf');
        $procPreviewUrl = $isDirectPdf ? $url : ($url !== '' ? senaDocumentEmbedPreviewUrl($url) : '');
        $procRows[] = [
            'bucket' => 'procurement',
            'badge_label' => $types[$tKey]['label'],
            'badge_tone' => $types[$tKey]['tone'],
            'title' => (string)$n['title'],
            'description' => '',
            'reference_no' => (string)$n['reference_no'],
            'fiscal_year' => (string)$n['fiscal_year'],
            'budget_amount' => $n['budget_amount'],
            'published_date' => (string)$n['published_date'],
            'file_meta' => '',
            'url' => $url,
            'preview_url' => $procPreviewUrl,
            'external' => $external,
            'is_pdf' => $isDirectPdf || $procPreviewUrl !== '',
        ];
    }

    if (empty($procRows)) {
        foreach (getFallbackProcurementItems($db, 4) as $fb) {
            $tKey = isset($types[$fb['notice_type']]) ? (string)$fb['notice_type'] : 'invitation';
            $procRows[] = [
                'bucket' => 'procurement',
                'badge_label' => $types[$tKey]['label'],
                'badge_tone' => $types[$tKey]['tone'],
                'title' => (string)$fb['title'],
                'description' => '',
                'reference_no' => '',
                'fiscal_year' => (string)($fb['fiscal_year'] ?? ''),
                'budget_amount' => null,
                'published_date' => (string)($fb['published_date'] ?? ''),
                'file_meta' => '',
                'url' => (string)$fb['url'],
                'preview_url' => str_ends_with(strtolower(parse_url((string)$fb['url'], PHP_URL_PATH) ?? ''), '.pdf') ? (string)$fb['url'] : '',
                'external' => !empty($fb['external']),
                'is_pdf' => str_ends_with(strtolower(parse_url((string)$fb['url'], PHP_URL_PATH) ?? ''), '.pdf'),
            ];
        }
    }

    // Pull active official documents (คู่มือ สกร. / นโยบาย / พ.ร.บ. / วPA / พนักงานราชการ / คำสั่ง / หนังสือราชการ / หนังสือเรียน)
    $docRows = [];
    try {
        if (function_exists('ensureDownloadsCoverColumn')) {
            ensureDownloadsCoverColumn($db);
        }
        $downloads = function_exists('getDownloads') ? getDownloads(500) : [];
        foreach ($downloads as $dl) {
            $url = function_exists('getDownloadUrl') ? getDownloadUrl($dl) : '';
            $cls = classifyDownloadBucket($dl);
            $fType = strtoupper(trim((string)($dl['file_type'] ?? 'PDF')));
            $fSize = trim((string)($dl['file_size'] ?? ''));
            $isLocalPdf = !empty($dl['file_path']) && str_ends_with(strtolower((string)$dl['file_path']), '.pdf')
                && resolveStoredUploadPath((string)$dl['file_path']) !== null;
            $externalUrl = trim((string)($dl['file_url'] ?? ''));
            $previewUrl = $isLocalPdf
                ? BASE_URL . '/' . ltrim((string)$dl['file_path'], '/')
                : ($externalUrl !== '' ? senaDocumentEmbedPreviewUrl($externalUrl) : '');
            $docRows[] = [
                'id' => (int)($dl['id'] ?? 0),
                'bucket' => $cls['bucket'],
                'badge_label' => $cls['label'],
                'badge_tone' => $cls['tone'],
                'title' => (string)($dl['title'] ?? ''),
                'description' => trim((string)($dl['description'] ?? '')),
                'reference_no' => '',
                'fiscal_year' => '',
                'budget_amount' => null,
                'published_date' => !empty($dl['created_at']) ? substr((string)$dl['created_at'], 0, 10) : '',
                'file_meta' => $fType . ($fSize !== '' ? ' · ' . $fSize : ''),
                'url' => $url,
                'source_url' => $externalUrl,
                'cover_url' => trim((string)($dl['cover_url'] ?? '')),
                'preview_url' => $previewUrl,
                'external' => $externalUrl !== '',
                'is_pdf' => $isLocalPdf || $previewUrl !== '',
            ];
        }
    } catch (Throwable $e) {
    }

    $allRows = array_merge($procRows, $docRows);
    $counts = [
        'all' => count($allRows),
        'procurement' => count($procRows),
        'manual' => 0,
        'policy' => 0,
        'law' => 0,
        'teacher_reg' => 0,
        'emp_reg' => 0,
        'order' => 0,
        'royal' => 0,
    ];
    $customTabLabels = [];
    foreach ($docRows as $r) {
        $bk = (string)$r['bucket'];
        if (!isset($counts[$bk])) {
            $counts[$bk] = 0;
            $customTabLabels[$bk] = (string)$r['badge_label'];
        }
        $counts[$bk]++;
    }

    $tabs = [
        'all' => ['label' => 'ทั้งหมด', 'icon' => 'layers'],
        'procurement' => ['label' => 'จัดซื้อจัดจ้าง', 'icon' => 'file-check-2'],
        'manual' => ['label' => 'คู่มือ / แนวทาง สกร.', 'icon' => 'book-open'],
        'policy' => ['label' => 'นโยบาย / แผนการศึกษา', 'icon' => 'compass'],
        'law' => ['label' => 'พ.ร.บ. / กฎหมาย', 'icon' => 'scale'],
        'teacher_reg' => ['label' => 'ข้าราชการครู / วPA', 'icon' => 'award'],
        'emp_reg' => ['label' => 'พนักงานราชการ', 'icon' => 'briefcase'],
        'order' => ['label' => 'คำสั่ง / หนังสือราชการ', 'icon' => 'mail-open'],
        'royal' => ['label' => 'พระราชประวัติ ร.9', 'icon' => 'crown'],
    ];
    foreach ($customTabLabels as $bk => $lbl) {
        $tabs[$bk] = ['label' => $lbl, 'icon' => 'folder'];
    }

    $defaultTab = $counts['all'] > 0 ? 'all' : 'procurement';
    $initialVisibleLimit = 8;

    ob_start();
    ?>
    <section class="home-agency-section home-procurement fade-in" id="procurement" aria-labelledby="procurement-heading">
        <div class="agency-sec-head">
            <div class="agency-sec-title">
                <span class="agency-sec-icon is-emerald" aria-hidden="true"><i data-lucide="file-check-2"></i></span>
                <div>
                    <h2 id="procurement-heading">ประกาศจัดซื้อจัดจ้าง · คู่มือ · กฎหมาย · หนังสือราชการ</h2>
                    <p>ศูนย์เผยแพร่ประกาศจัดซื้อจัดจ้าง คู่มือ สกร. นโยบาย กฎหมาย วPA พนักงานราชการ คำสั่ง และหนังสือราชการ (ITA / OIT)</p>
                </div>
            </div>
            <div class="agency-sec-links">
                <a href="https://process3.gprocurement.go.th/" target="_blank" rel="noopener noreferrer" class="agency-egp-pill">
                    <span>ระบบ e-GP</span>
                    <i data-lucide="external-link" style="width:13px;height:13px" aria-hidden="true"></i>
                </a>
                <a href="<?= BASE_URL ?>/procurement.php" class="agency-sec-more">
                    <span>จัดซื้อจัดจ้าง</span>
                    <i data-lucide="arrow-right" style="width:14px;height:14px" aria-hidden="true"></i>
                </a>
                <a href="<?= BASE_URL ?>/downloads.php" class="agency-sec-more">
                    <span>คลังเอกสาร</span>
                    <i data-lucide="arrow-right" style="width:14px;height:14px" aria-hidden="true"></i>
                </a>
            </div>
        </div>

        <div class="proc-search-row">
            <div class="proc-search-box">
                <i data-lucide="search" style="width:16px;height:16px" aria-hidden="true"></i>
                <input
                    type="search"
                    class="proc-search-input"
                    data-proc-search
                    placeholder="ค้นหาชื่อเอกสาร คู่มือ กฎหมาย หรือ พ.ศ. เช่น วPA, หลักสูตร 2567, พ.ร.บ.สกร., พนักงานราชการ, จุดเน้น 2569..."
                    aria-label="ค้นหาชื่อเอกสาร คู่มือ คำสั่ง และหนังสือราชการ"
                >
                <button type="button" class="proc-search-clear" data-proc-clear aria-label="ล้างคำค้นหา" hidden>
                    <i data-lucide="x" style="width:14px;height:14px" aria-hidden="true"></i>
                </button>
            </div>
            <span class="proc-search-status" data-proc-status>
                แสดง <?= min($initialVisibleLimit, (int)$counts[$defaultTab]) ?> จาก <?= number_format((int)$counts[$defaultTab]) ?> รายการ
            </span>
        </div>

        <div class="mrep-filter-bar proc-tabs-bar" role="tablist" aria-label="หมวดประกาศและเอกสารเผยแพร่" data-proc-tabs data-proc-page-size="<?= $initialVisibleLimit ?>">
            <?php foreach ($tabs as $tKey => $tInfo): ?>
                <button
                    type="button"
                    class="mrep-filter-pill<?= $defaultTab === $tKey ? ' is-active' : '' ?>"
                    data-proc-tab="<?= e($tKey) ?>"
                    aria-selected="<?= $defaultTab === $tKey ? 'true' : 'false' ?>"
                >
                    <i data-lucide="<?= e($tInfo['icon']) ?>" style="width:13px;height:13px" aria-hidden="true"></i>
                    <span><?= e($tInfo['label']) ?></span>
                    <span class="proc-tab-count">(<?= (int)$counts[$tKey] ?>)</span>
                </button>
            <?php endforeach; ?>
        </div>

        <div class="proc-list" data-proc-list>
            <?php
            $svgCal = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>';
            $svgEye = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg>';
            $svgExt = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h6v6M10 14 21 3M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/></svg>';
            $svgDl = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/></svg>';
            $catalogPayload = [];
            $shownInitial = 0;
            foreach ($allRows as $row):
                $displayTitle = trim((string)preg_replace('/\s*\(COURSE_\d+_\d+\)\s*/u', ' ', (string)$row['title']));
                if ($displayTitle === '') {
                    $displayTitle = (string)$row['title'];
                }
                $previewHref = (string)($row['preview_url'] ?? ($row['is_pdf'] ? $row['url'] : ''));
                $resolvedCover = function_exists('senaResolveDocumentCoverUrls')
                    ? senaResolveDocumentCoverUrls($row, 240, 1200)
                    : ['thumb' => '', 'large' => ''];
                $coverThumb = $resolvedCover['thumb'];
                $coverLarge = $resolvedCover['large'];
                if ($coverThumb === '') {
                    $coverSource = (string)($row['source_url'] ?? '') ?: ($previewHref !== '' ? $previewHref : (string)$row['url']);
                    $coverThumb = $coverSource !== '' ? senaDocumentCoverThumbUrl($coverSource, 240) : '';
                    $coverLarge = $coverSource !== '' ? senaDocumentCoverThumbUrl($coverSource, 1200) : '';
                }
                $docExt = 'PDF';
                if (!empty($row['file_meta']) && preg_match('/\b(PDF|DOCX?|XLSX?|PPTX?|WEB)\b/i', (string)$row['file_meta'], $em)) {
                    $docExt = strtoupper(substr($em[1], 0, 3));
                }
                $pubDate = !empty($row['published_date']) ? (string)$row['published_date'] : '';
                $pubLabel = $pubDate !== '' ? thaiDateShort($pubDate) : '';
                $budgetFmt = ($row['budget_amount'] !== null && (float)$row['budget_amount'] > 0)
                    ? number_format((float)$row['budget_amount'], 2)
                    : '';
                $searchHay = trim(implode(' ', array_filter([
                    $displayTitle,
                    $row['title'],
                    $row['badge_label'],
                    $row['reference_no'],
                    $row['fiscal_year'],
                    $row['file_meta'],
                ])));
                $catalogPayload[] = [
                    'bk' => (string)$row['bucket'],
                    'bt' => (string)$row['badge_tone'],
                    'bl' => (string)$row['badge_label'],
                    't'  => $displayTitle,
                    'u'  => (string)$row['url'],
                    'p'  => $previewHref,
                    'ct' => $coverThumb,
                    'cl' => $coverLarge,
                    'ex' => $docExt,
                    'ext' => !empty($row['external']),
                    'pd' => $pubDate,
                    'pl' => $pubLabel,
                    'fm' => (string)($row['file_meta'] ?? ''),
                    'rf' => (string)($row['reference_no'] ?? ''),
                    'fy' => (string)($row['fiscal_year'] ?? ''),
                    'bg' => $budgetFmt,
                    'h'  => mb_strtolower($searchHay, 'UTF-8'),
                ];

                $matchesDefault = ($defaultTab === 'all' || $row['bucket'] === $defaultTab);
                if (!$matchesDefault || $shownInitial >= $initialVisibleLimit) {
                    continue;
                }
                $shownInitial++;
            ?>
            <article class="proc-item" data-proc-bucket="<?= e($row['bucket']) ?>" data-proc-haystack="<?= e($searchHay) ?>">
                <div class="proc-item-body">
                    <?php if ($coverThumb !== ''): ?>
                        <button
                            type="button"
                            class="doc-cover-thumb"
                            data-media-preview
                            data-media-mode="image"
                            data-media-title="<?= e($displayTitle) ?>"
                            data-media-embed="<?= e($coverLarge) ?>"
                            data-media-doc-embed="<?= e($previewHref) ?>"
                            data-media-open="<?= e($row['url']) ?>"
                            data-media-label="ภาพปกเอกสาร · <?= e($row['badge_label']) ?>"
                            title="คลิกดูภาพปกขนาดใหญ่"
                            aria-label="ดูภาพปก: <?= e($displayTitle) ?>"
                        >
                            <img src="<?= e($coverThumb) ?>" width="56" height="74" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer" data-doc-cover-img>
                            <span class="doc-cover-fallback" aria-hidden="true"><?= e($docExt) ?></span>
                            <span class="doc-cover-badge" aria-hidden="true"><?= e($docExt) ?></span>
                            <span class="doc-cover-zoom" aria-hidden="true"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/><line x1="11" y1="8" x2="11" y2="14"/><line x1="8" y1="11" x2="14" y2="11"/></svg></span>
                        </button>
                    <?php elseif ($previewHref !== ''): ?>
                        <button
                            type="button"
                            class="doc-cover-thumb is-fallback"
                            data-media-preview
                            data-media-mode="doc"
                            data-media-title="<?= e($displayTitle) ?>"
                            data-media-embed="<?= e($previewHref) ?>"
                            data-media-open="<?= e($row['url']) ?>"
                            data-media-label="<?= e($row['badge_label']) ?> (<?= e($docExt) ?>)"
                            title="คลิกเปิดอ่านเอกสาร"
                            aria-label="เปิดอ่าน: <?= e($displayTitle) ?>"
                        >
                            <span class="doc-cover-fallback" aria-hidden="true"><?= e($docExt) ?></span>
                        </button>
                    <?php else: ?>
                        <span class="doc-cover-thumb is-fallback is-static" aria-hidden="true">
                            <span class="doc-cover-fallback"><?= e($docExt) ?></span>
                        </span>
                    <?php endif; ?>
                    <div class="proc-item-main">
                        <div class="proc-item-meta">
                            <span class="proc-badge tone-<?= e($row['badge_tone']) ?>"><?= e($row['badge_label']) ?></span>
                            <?php if ($pubDate !== ''): ?><time datetime="<?= e($pubDate) ?>"><?= $svgCal ?> <?= e($pubLabel) ?></time><?php endif; ?>
                            <?php if (!empty($row['file_meta'])): ?><span class="proc-ref"><?= e($row['file_meta']) ?></span><?php endif; ?>
                            <?php if (!empty($row['reference_no'])): ?><span class="proc-ref">เลขที่ <?= e($row['reference_no']) ?></span><?php endif; ?>
                            <?php if (!empty($row['fiscal_year'])): ?><span class="proc-ref">ปีงบฯ <?= e($row['fiscal_year']) ?></span><?php endif; ?>
                            <?php if ($budgetFmt !== ''): ?><span class="proc-budget">วงเงิน <?= e($budgetFmt) ?> บาท</span><?php endif; ?>
                        </div>
                        <h3><?php if ($row['url'] !== ''): ?><a href="<?= e($row['url']) ?>"<?= $row['external'] ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><?= e($displayTitle) ?></a><?php else: ?><?= e($displayTitle) ?><?php endif; ?></h3>
                    </div>
                </div>
                <?php if ($row['url'] !== ''): ?>
                <div class="proc-item-action">
                    <?php if ($previewHref !== ''): ?><button type="button" class="proc-doc-btn" data-media-preview data-media-title="<?= e($displayTitle) ?>" data-media-embed="<?= e($previewHref) ?>" data-media-open="<?= e($row['url']) ?>" data-media-mode="doc" data-media-label="<?= e($row['badge_label']) ?> (PDF)"><?= $svgEye ?><span>เปิดอ่าน</span></button><?php endif; ?>
                    <a href="<?= e($row['url']) ?>" class="proc-doc-btn<?= $previewHref !== '' ? ' is-secondary' : '' ?>"<?= $row['external'] ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><?= $row['external'] ? $svgExt : $svgDl ?><span><?= $row['external'] ? 'เปิดเอกสาร' : 'ดาวน์โหลด' ?></span></a>
                </div>
                <?php endif; ?>
            </article>
            <?php endforeach; ?>
        </div>
        <script type="application/json" data-proc-catalog><?= json_encode($catalogPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>

        <div class="proc-more-bar" data-proc-more-bar<?= $counts[$defaultTab] <= $initialVisibleLimit ? ' hidden' : '' ?>>
            <button type="button" class="proc-more-btn" data-proc-more>
                <i data-lucide="chevrons-down" style="width:15px;height:15px" aria-hidden="true"></i>
                <span data-proc-more-label>แสดงเพิ่มเติม (เหลืออีก <?= max(0, (int)$counts[$defaultTab] - $initialVisibleLimit) ?> รายการ)</span>
            </button>
            <a href="<?= BASE_URL ?>/downloads.php" class="proc-more-all-link">
                เปิดดูในคลังเอกสารเต็มหน้า →
            </a>
        </div>

        <div class="agency-empty-box" data-proc-empty<?= $counts[$defaultTab] > 0 ? ' hidden' : '' ?>>
            <i data-lucide="file-search" style="width:22px;height:22px" aria-hidden="true"></i>
            <div>
                <strong data-proc-empty-title>ยังไม่มีรายการในหมวดนี้ขณะนี้</strong>
                <p style="margin:2px 0 0;font-size:.82rem;">ลองเปลี่ยนคำค้นหา หรือตรวจสอบเพิ่มเติมได้ที่ <a href="<?= BASE_URL ?>/downloads.php">คลังเอกสารทั้งหมด</a> และ <a href="https://process3.gprocurement.go.th/" target="_blank" rel="noopener noreferrer">ระบบจัดซื้อจัดจ้างภาครัฐ (e-GP)</a></p>
            </div>
        </div>
    </section>
    <?php
    return (string)ob_get_clean();
}
