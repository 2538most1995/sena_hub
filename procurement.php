<?php
/**
 * หน้ารวมประกาศจัดซื้อจัดจ้าง (สกร.ระดับอำเภอเสนา)
 */
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/home_agency_blocks.php';

$db = getDB();
$types = procurementNoticeTypes();
$selectedType = is_string($_GET['type'] ?? null) && isset($types[$_GET['type']]) ? $_GET['type'] : '';
$fiscalYear = is_string($_GET['year'] ?? null) && preg_match('/\A[0-9]{4}\z/', $_GET['year']) ? $_GET['year'] : '';
$query = is_string($_GET['q'] ?? null) ? trim(mb_substr(trim($_GET['q']), 0, 100)) : '';

$allActiveNotices = getProcurementNotices($db, 500, '', '', '', true);
$typeCounts = [];
$availableYears = [];
foreach ($allActiveNotices as $an) {
    $tk = (string)($an['notice_type'] ?? 'invitation');
    $typeCounts[$tk] = ($typeCounts[$tk] ?? 0) + 1;
    $fy = trim((string)($an['fiscal_year'] ?? ''));
    if ($fy !== '' && !in_array($fy, $availableYears, true)) {
        $availableYears[] = $fy;
    }
}
rsort($availableYears);

$notices = getProcurementNotices($db, 100, $selectedType, $fiscalYear, $query, true);
$rows = [];
$totalBudget = 0.0;
foreach ($notices as $n) {
    $url = '';
    $external = false;
    if (!empty($n['file_path']) && resolveStoredUploadPath((string)$n['file_path']) !== null) {
        $url = BASE_URL . '/' . ltrim((string)$n['file_path'], '/');
    } elseif (!empty($n['external_url'])) {
        $url = monthlyReportSafeUrl((string)$n['external_url']);
        $external = true;
    }
    if ($n['budget_amount'] !== null && (float)$n['budget_amount'] > 0) {
        $totalBudget += (float)$n['budget_amount'];
    }
    $rows[] = [
        'title' => (string)$n['title'],
        'notice_type' => (string)$n['notice_type'],
        'reference_no' => (string)$n['reference_no'],
        'fiscal_year' => (string)$n['fiscal_year'],
        'budget_amount' => $n['budget_amount'],
        'published_date' => (string)$n['published_date'],
        'url' => $url,
        'external' => $external,
    ];
}
if (empty($rows) && $selectedType === '' && $fiscalYear === '' && $query === '') {
    $rows = getFallbackProcurementItems($db, 30);
}

$pageTitle = 'ประกาศจัดซื้อจัดจ้าง';
$pageDescription = 'ประกาศเชิญชวน ราคากลาง ผู้ชนะการเสนอราคา แผนและสรุปผลการจัดซื้อจัดจ้างของศูนย์ส่งเสริมการเรียนรู้ระดับอำเภอเสนา';
$pageCanonical = absoluteUrl(BASE_URL . '/procurement.php');
if ($query !== '' || $selectedType !== '' || $fiscalYear !== '') {
    $pageRobots = 'noindex, follow';
}

include __DIR__ . '/includes/header.php';
?>
<header class="public-page-heading">
    <div class="container">
        <nav class="breadcrumb" aria-label="เส้นทางนำทาง">
            <a href="<?= BASE_URL ?>/">หน้าแรก</a>
            <span aria-hidden="true">/</span>
            <a href="<?= BASE_URL ?>/ita.php">ศูนย์ข้อมูล ITA / OIT</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">ประกาศจัดซื้อจัดจ้าง</span>
        </nav>
        <h1>ประกาศจัดซื้อจัดจ้าง</h1>
        <p>เปิดเผยข้อมูลการจัดซื้อจัดจ้าง ประกาศเชิญชวน ราคากลาง ผู้ชนะการเสนอราคา และสรุปผลการจัดซื้อจัดจ้าง (สขร.1) อย่างโปร่งใส</p>
    </div>
</header>

<main class="container gov-page-body">
    <div class="subdistrict-toolbar">
        <search aria-label="ค้นหาประกาศจัดซื้อจัดจ้าง" style="flex:1 1 560px;">
            <form class="news-category-controls" method="get" action="<?= BASE_URL ?>/procurement.php" style="margin-bottom:0;">
                <div class="news-search-field">
                    <label for="procSearch">ค้นหาประกาศ</label>
                    <input id="procSearch" type="search" name="q" value="<?= e($query) ?>" placeholder="พิมพ์ชื่อโครงการ หรือเลขที่ประกาศ" maxlength="100">
                </div>
                <div class="news-filter-field">
                    <label for="procType">ประเภทประกาศ</label>
                    <select id="procType" name="type">
                        <option value="">ทุกประเภท (<?= number_format(count($allActiveNotices)) ?>)</option>
                        <?php foreach ($types as $key => $info): ?>
                            <option value="<?= e($key) ?>" <?= $selectedType === $key ? 'selected' : '' ?>><?= e($info['label']) ?> (<?= number_format($typeCounts[$key] ?? 0) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php if (!empty($availableYears)): ?>
                <div class="news-filter-field" style="flex:0 1 165px;">
                    <label for="procYear">ปีงบประมาณ</label>
                    <select id="procYear" name="year">
                        <option value="">ทุกปีงบฯ</option>
                        <?php foreach ($availableYears as $yr): ?>
                            <option value="<?= e($yr) ?>" <?= $fiscalYear === $yr ? 'selected' : '' ?>>พ.ศ. <?= e($yr) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                <button type="submit" class="site-action site-action-secondary"><i data-lucide="search" aria-hidden="true"></i> ค้นหา</button>
                <?php if ($query !== '' || $selectedType !== '' || $fiscalYear !== ''): ?>
                    <a href="<?= BASE_URL ?>/procurement.php">ล้างตัวกรอง</a>
                <?php endif; ?>
            </form>
        </search>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="https://process3.gprocurement.go.th/" target="_blank" rel="noopener noreferrer" class="agency-egp-pill" style="min-height:44px;padding:8px 16px;">
                <span>ระบบจัดซื้อจัดจ้างภาครัฐ (e-GP)</span>
                <i data-lucide="external-link" style="width:15px;height:15px" aria-hidden="true"></i>
            </a>
        </div>
    </div>

    <nav class="sena-pill-bar" aria-label="เลือกประเภทประกาศจัดซื้อจัดจ้าง">
        <?php
        $procBaseParams = array_filter(['q' => $query, 'year' => $fiscalYear], static fn($v) => $v !== '');
        ?>
        <a class="sena-pill<?= $selectedType === '' ? ' is-active' : '' ?>" href="<?= e(BASE_URL . '/procurement.php' . ($procBaseParams ? '?' . http_build_query($procBaseParams) : '')) ?>">
            <i data-lucide="layers" aria-hidden="true"></i>
            <span>ทุกประเภท</span>
            <span class="pill-count">(<?= number_format(count($allActiveNotices)) ?>)</span>
        </a>
        <?php foreach ($types as $key => $info): ?>
            <?php $pParams = $procBaseParams + ['type' => $key]; ?>
            <a class="sena-pill<?= $selectedType === $key ? ' is-active' : '' ?>" href="<?= e(BASE_URL . '/procurement.php?' . http_build_query($pParams)) ?>">
                <span><?= e($info['label']) ?></span>
                <span class="pill-count">(<?= number_format($typeCounts[$key] ?? 0) ?>)</span>
            </a>
        <?php endforeach; ?>
    </nav>

    <?php if (!empty($rows)): ?>
        <div class="gov-summary-grid" style="margin-bottom:20px;">
            <div class="gov-stat-box">
                <strong><?= number_format(count($rows)) ?> รายการ</strong>
                <span>ประกาศที่แสดงตามเงื่อนไข</span>
            </div>
            <?php if ($totalBudget > 0): ?>
            <div class="gov-stat-box">
                <strong><?= number_format($totalBudget, 2) ?> บาท</strong>
                <span>วงเงินงบประมาณรวมที่แสดง</span>
            </div>
            <?php endif; ?>
            <div class="gov-stat-box">
                <strong>ระบบ e-GP</strong>
                <span>ช่องทางตรวจสอบกลาง กรมบัญชีกลาง</span>
            </div>
        </div>
        <h2 class="sr-only">รายการประกาศจัดซื้อจัดจ้าง</h2>
        <div class="proc-list">
            <?php foreach ($rows as $row):
                $tKey = isset($types[$row['notice_type']]) ? $row['notice_type'] : 'invitation';
                $tInfo = $types[$tKey];
                $isPdf = $row['url'] !== '' && str_ends_with(strtolower(parse_url($row['url'], PHP_URL_PATH) ?? ''), '.pdf');
                $previewHref = $isPdf ? $row['url'] : ($row['url'] !== '' && function_exists('senaDocumentEmbedPreviewUrl') ? senaDocumentEmbedPreviewUrl($row['url']) : '');
                $coverThumb = $row['url'] !== '' && function_exists('senaDocumentCoverThumbUrl') ? senaDocumentCoverThumbUrl((string)$row['url'], 220) : '';
                $coverLarge = $row['url'] !== '' && function_exists('senaDocumentCoverThumbUrl') ? senaDocumentCoverThumbUrl((string)$row['url'], 1200) : '';
            ?>
            <article class="proc-item">
                <div class="proc-item-body">
                    <?php if ($coverThumb !== ''): ?>
                        <button
                            type="button"
                            class="doc-cover-thumb"
                            data-media-preview
                            data-media-mode="image"
                            data-media-title="<?= e($row['title']) ?>"
                            data-media-embed="<?= e($coverLarge) ?>"
                            data-media-doc-embed="<?= e($previewHref) ?>"
                            data-media-open="<?= e($row['url']) ?>"
                            data-media-label="ภาพปกประกาศ · <?= e($tInfo['label']) ?>"
                            title="คลิกดูภาพปกขนาดใหญ่"
                            aria-label="ดูภาพปก: <?= e($row['title']) ?>"
                        >
                            <img src="<?= e($coverThumb) ?>" width="56" height="74" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer" data-doc-cover-img>
                            <span class="doc-cover-fallback" aria-hidden="true">PDF</span>
                            <span class="doc-cover-badge" aria-hidden="true">PDF</span>
                        </button>
                    <?php elseif ($previewHref !== ''): ?>
                        <button
                            type="button"
                            class="doc-cover-thumb is-fallback"
                            data-media-preview
                            data-media-mode="doc"
                            data-media-title="<?= e($row['title']) ?>"
                            data-media-embed="<?= e($previewHref) ?>"
                            data-media-open="<?= e($row['url']) ?>"
                            data-media-label="ประกาศจัดซื้อจัดจ้าง (PDF)"
                            title="คลิกเปิดอ่านประกาศ"
                            aria-label="เปิดอ่าน: <?= e($row['title']) ?>"
                        >
                            <span class="doc-cover-fallback" aria-hidden="true">PDF</span>
                        </button>
                    <?php else: ?>
                        <span class="doc-cover-thumb is-fallback is-static" aria-hidden="true">
                            <span class="doc-cover-fallback">DOC</span>
                        </span>
                    <?php endif; ?>
                    <div class="proc-item-main">
                        <div class="proc-item-meta">
                            <span class="proc-badge tone-<?= e($tInfo['tone']) ?>"><?= e($tInfo['label']) ?></span>
                            <?php if (!empty($row['published_date'])): ?>
                                <time datetime="<?= e($row['published_date']) ?>"><i data-lucide="calendar" style="width:13px;height:13px" aria-hidden="true"></i> <?= e(thaiDateShort($row['published_date'])) ?></time>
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
                                <a href="<?= e($row['url']) ?>"<?= $row['external'] || $isPdf ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><?= e($row['title']) ?></a>
                            <?php else: ?>
                                <?= e($row['title']) ?>
                            <?php endif; ?>
                        </h3>
                    </div>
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
                            data-media-label="ประกาศจัดซื้อจัดจ้าง (PDF)"
                        >
                            <i data-lucide="eye" style="width:14px;height:14px" aria-hidden="true"></i>
                            <span>เปิดอ่าน</span>
                        </button>
                    <?php endif; ?>
                    <a href="<?= e($row['url']) ?>" class="proc-doc-btn<?= $previewHref !== '' ? ' is-secondary' : '' ?>"<?= $row['external'] || $isPdf ? ' target="_blank" rel="noopener noreferrer"' : '' ?>>
                        <i data-lucide="<?= $row['external'] ? 'external-link' : 'arrow-right' ?>" style="width:14px;height:14px" aria-hidden="true"></i>
                        <span><?= $row['external'] ? 'เปิดเอกสาร' : 'ดูรายละเอียด' ?></span>
                    </a>
                </div>
                <?php endif; ?>
            </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="agency-empty-box">
            <i data-lucide="file-search" style="width:22px;height:22px" aria-hidden="true"></i>
            <div>
                <strong>ยังไม่มีประกาศจัดซื้อจัดจ้างที่ตรงกับเงื่อนไข</strong>
                <p style="margin:2px 0 0;font-size:.84rem;">สามารถตรวจสอบประกาศเพิ่มเติมได้ที่ <a href="https://process3.gprocurement.go.th/" target="_blank" rel="noopener noreferrer">ระบบจัดซื้อจัดจ้างภาครัฐ (e-GP) กรมบัญชีกลาง</a></p>
            </div>
        </div>
    <?php endif; ?>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
