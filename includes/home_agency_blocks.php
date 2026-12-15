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
                        'วิดีโอรายงานผลการดำเนินงาน สกร.ระดับอำเภอเสนา',
                        'นำเสนอภาพรวมกิจกรรม โครงการพัฒนาผู้เรียน และการส่งเสริมการเรียนรู้ในพื้นที่อำเภอเสนา',
                        'วิดีโอรายงานผล',
                        'video',
                        'https://youtu.be/8XXPxLLgwt8',
                        2,
                    ],
                    [
                        'บทบาทหน้าที่ จาก กศน. สู่ สกร.',
                        'คลิปประชาสัมพันธ์ภารกิจและบทบาทของกรมส่งเสริมการเรียนรู้ (สกร.) เพื่อการเรียนรู้ตลอดชีวิตของประชาชน',
                        'สื่อประชาสัมพันธ์',
                        'video',
                        'https://www.youtube.com/watch?v=dMBizTGYtgs',
                        3,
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
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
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

function classifyDownloadBucket(array $dl): array {
    $title = (string)($dl['title'] ?? '');
    $cat = (string)($dl['doc_category'] ?? '');
    $hay = $cat . ' ' . $title;

    if (preg_match('/คำสั่ง/u', $hay)) {
        return ['bucket' => 'order', 'label' => 'คำสั่ง', 'tone' => 'amber'];
    }
    if (preg_match('/คู่มือ|หลักสูตร|แนวทาง|กรอบการ|วิชาการ/u', $hay)) {
        return ['bucket' => 'manual', 'label' => 'คู่มือ / แนวทาง', 'tone' => 'purple'];
    }
    if (preg_match('/หนังสือราชการ|กฎหมาย|ระเบียบ|ประกาศ/u', $hay)) {
        return ['bucket' => 'letter', 'label' => 'หนังสือราชการ', 'tone' => 'blue'];
    }
    return ['bucket' => 'letter', 'label' => 'หนังสือราชการ / แบบฟอร์ม', 'tone' => 'slate'];
}

function renderHomeProcurementSection(PDO $db, int $limit = 8): string {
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
        $procRows[] = [
            'bucket' => 'procurement',
            'badge_label' => $types[$tKey]['label'],
            'badge_tone' => $types[$tKey]['tone'],
            'title' => (string)$n['title'],
            'reference_no' => (string)$n['reference_no'],
            'fiscal_year' => (string)$n['fiscal_year'],
            'budget_amount' => $n['budget_amount'],
            'published_date' => (string)$n['published_date'],
            'file_meta' => '',
            'url' => $url,
            'external' => $external,
            'is_pdf' => $url !== '' && str_ends_with(strtolower(parse_url($url, PHP_URL_PATH) ?? ''), '.pdf'),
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
                'reference_no' => '',
                'fiscal_year' => (string)($fb['fiscal_year'] ?? ''),
                'budget_amount' => null,
                'published_date' => (string)($fb['published_date'] ?? ''),
                'file_meta' => '',
                'url' => (string)$fb['url'],
                'external' => !empty($fb['external']),
                'is_pdf' => str_ends_with(strtolower(parse_url((string)$fb['url'], PHP_URL_PATH) ?? ''), '.pdf'),
            ];
        }
    }

    // Pull active official documents (คู่มือ / คำสั่ง / หนังสือราชการ) directly from downloads
    $docRows = [];
    try {
        $downloads = function_exists('getDownloads') ? getDownloads(24) : [];
        foreach ($downloads as $dl) {
            $url = function_exists('getDownloadUrl') ? getDownloadUrl($dl) : '';
            $cls = classifyDownloadBucket($dl);
            $fType = strtoupper(trim((string)($dl['file_type'] ?? 'PDF')));
            $fSize = trim((string)($dl['file_size'] ?? ''));
            $isLocalPdf = !empty($dl['file_path']) && str_ends_with(strtolower((string)$dl['file_path']), '.pdf')
                && resolveStoredUploadPath((string)$dl['file_path']) !== null;
            $previewUrl = $isLocalPdf ? BASE_URL . '/' . ltrim((string)$dl['file_path'], '/') : '';
            $docRows[] = [
                'bucket' => $cls['bucket'],
                'badge_label' => $cls['label'],
                'badge_tone' => $cls['tone'],
                'title' => (string)($dl['title'] ?? ''),
                'reference_no' => '',
                'fiscal_year' => '',
                'budget_amount' => null,
                'published_date' => !empty($dl['created_at']) ? substr((string)$dl['created_at'], 0, 10) : '',
                'file_meta' => $fType . ($fSize !== '' ? ' · ' . $fSize : ''),
                'url' => $url,
                'preview_url' => $previewUrl,
                'external' => !empty($dl['file_url']),
                'is_pdf' => $isLocalPdf,
            ];
        }
    } catch (Throwable $e) {
    }

    $allRows = array_merge($procRows, $docRows);
    $counts = [
        'all' => count($allRows),
        'procurement' => count($procRows),
        'manual' => 0,
        'order' => 0,
        'letter' => 0,
    ];
    foreach ($docRows as $r) {
        if (isset($counts[$r['bucket']])) {
            $counts[$r['bucket']]++;
        }
    }

    $tabs = [
        'all' => ['label' => 'ทั้งหมด', 'icon' => 'layers'],
        'procurement' => ['label' => 'จัดซื้อจัดจ้าง', 'icon' => 'file-check-2'],
        'manual' => ['label' => 'คู่มือ / แนวทาง', 'icon' => 'book-open'],
        'order' => ['label' => 'คำสั่ง', 'icon' => 'file-badge'],
        'letter' => ['label' => 'หนังสือราชการ', 'icon' => 'mail-open'],
    ];

    // Show "ทั้งหมด" by default when documents exist so published คู่มือ/คำสั่ง/หนังสือราชการ are visible immediately
    $defaultTab = $counts['all'] > 0 ? 'all' : 'procurement';

    ob_start();
    ?>
    <section class="home-agency-section home-procurement fade-in" id="procurement" aria-labelledby="procurement-heading">
        <div class="agency-sec-head">
            <div class="agency-sec-title">
                <span class="agency-sec-icon is-emerald" aria-hidden="true"><i data-lucide="file-check-2"></i></span>
                <div>
                    <h2 id="procurement-heading">ประกาศจัดซื้อจัดจ้าง · คู่มือ · คำสั่ง · หนังสือราชการ</h2>
                    <p>ศูนย์เผยแพร่ประกาศจัดซื้อจัดจ้าง คู่มือปฏิบัติงาน คำสั่ง และหนังสือราชการ (ITA / OIT)</p>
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

        <div class="mrep-filter-bar proc-tabs-bar" role="tablist" aria-label="หมวดประกาศและเอกสารเผยแพร่" data-proc-tabs>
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
            <?php foreach ($allRows as $row):
                $hidden = ($defaultTab !== 'all' && $row['bucket'] !== $defaultTab);
                $previewHref = (string)($row['preview_url'] ?? ($row['is_pdf'] ? $row['url'] : ''));
            ?>
            <article class="proc-item" data-proc-bucket="<?= e($row['bucket']) ?>"<?= $hidden ? ' hidden' : '' ?>>
                <div class="proc-item-main">
                    <div class="proc-item-meta">
                        <span class="proc-badge tone-<?= e($row['badge_tone']) ?>"><?= e($row['badge_label']) ?></span>
                        <?php if (!empty($row['published_date'])): ?>
                            <time datetime="<?= e($row['published_date']) ?>"><i data-lucide="calendar" style="width:13px;height:13px" aria-hidden="true"></i> <?= e(thaiDateShort($row['published_date'])) ?></time>
                        <?php endif; ?>
                        <?php if (!empty($row['file_meta'])): ?>
                            <span class="proc-ref"><?= e($row['file_meta']) ?></span>
                        <?php endif; ?>
                        <?php if (!empty($row['reference_no'])): ?>
                            <span class="proc-ref">เลขที่ <?= e($row['reference_no']) ?></span>
                        <?php endif; ?>
                        <?php if (!empty($row['fiscal_year'])): ?>
                            <span class="proc-ref">ปีงบฯ <?= e($row['fiscal_year']) ?></span>
                        <?php endif; ?>
                        <?php if ($row['budget_amount'] !== null && (float)$row['budget_amount'] > 0): ?>
                            <span class="proc-budget">วงเงิน <?= number_format((float)$row['budget_amount'], 2) ?> บาท</span>
                        <?php endif; ?>
                    </div>
                    <h3>
                        <?php if ($row['url'] !== ''): ?>
                            <a href="<?= e($row['url']) ?>"<?= $row['external'] ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><?= e($row['title']) ?></a>
                        <?php else: ?>
                            <?= e($row['title']) ?>
                        <?php endif; ?>
                    </h3>
                </div>
                <?php if ($row['url'] !== ''): ?>
                <div class="proc-item-action">
                    <?php if ($previewHref !== ''): ?>
                        <button
                            type="button"
                            class="proc-doc-btn"
                            data-media-preview
                            data-media-title="<?= e($row['title']) ?>"
                            data-media-embed="<?= e($previewHref) ?>"
                            data-media-open="<?= e($row['url']) ?>"
                            data-media-mode="doc"
                            data-media-label="<?= e($row['badge_label']) ?> (PDF)"
                        >
                            <i data-lucide="eye" style="width:14px;height:14px" aria-hidden="true"></i>
                            <span>เปิดอ่าน</span>
                        </button>
                    <?php endif; ?>
                    <a href="<?= e($row['url']) ?>" class="proc-doc-btn<?= $previewHref !== '' ? ' is-secondary' : '' ?>"<?= $row['external'] ? ' target="_blank" rel="noopener noreferrer"' : '' ?>>
                        <i data-lucide="<?= $row['external'] ? 'external-link' : 'download' ?>" style="width:14px;height:14px" aria-hidden="true"></i>
                        <span><?= $row['external'] ? 'เปิดเอกสาร' : 'ดาวน์โหลด' ?></span>
                    </a>
                </div>
                <?php endif; ?>
            </article>
            <?php endforeach; ?>
        </div>

        <div class="agency-empty-box" data-proc-empty<?= $counts[$defaultTab] > 0 ? ' hidden' : '' ?>>
            <i data-lucide="file-search" style="width:22px;height:22px" aria-hidden="true"></i>
            <div>
                <strong data-proc-empty-title>ยังไม่มีรายการในหมวดนี้ขณะนี้</strong>
                <p style="margin:2px 0 0;font-size:.82rem;">สามารถตรวจสอบประกาศเพิ่มเติมผ่าน <a href="https://process3.gprocurement.go.th/" target="_blank" rel="noopener noreferrer">ระบบจัดซื้อจัดจ้างภาครัฐ (e-GP) กรมบัญชีกลาง</a> หรือ <a href="<?= BASE_URL ?>/downloads.php">คลังเอกสารทั้งหมด</a></p>
            </div>
        </div>
    </section>
    <?php
    return (string)ob_get_clean();
}
