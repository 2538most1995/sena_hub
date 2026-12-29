<?php
/**
 * หน้ารวมรายงานผลการดำเนินงานประจำเดือน (วิดีโอ / E-Book / PDF / ลิงก์)
 */
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/home_agency_blocks.php';

$db = getDB();
$types = monthlyReportMediaTypes();
$selectedType = is_string($_GET['type'] ?? null) && isset($types[$_GET['type']]) ? $_GET['type'] : '';
$query = is_string($_GET['q'] ?? null) ? trim(mb_substr(trim($_GET['q']), 0, 100)) : '';
$allForCounts = getMonthlyReports($db, 200, '', $query, true);
$mediaCounts = ['all' => count($allForCounts)];
foreach ($types as $k => $_) {
    $mediaCounts[$k] = 0;
}
foreach ($allForCounts as $row) {
    $mt = strtolower(trim((string)($row['media_type'] ?? 'pdf')));
    if (isset($mediaCounts[$mt])) {
        $mediaCounts[$mt]++;
    }
}
$items = $selectedType === ''
    ? array_slice($allForCounts, 0, 100)
    : getMonthlyReports($db, 100, $selectedType, $query, true);

$pageTitle = 'รายงานผลการดำเนินงานประจำเดือน';
$pageDescription = 'รวบรวมรายงานสรุปผลการดำเนินงานประจำเดือนในรูปแบบวิดีโอ E-Book เอกสาร PDF และลิงก์รายงานของ สกร.ระดับอำเภอเสนา';
$pageCanonical = absoluteUrl(BASE_URL . '/monthly_reports.php');
if ($query !== '' || $selectedType !== '') {
    $pageRobots = 'noindex, follow';
}

include __DIR__ . '/includes/header.php';
?>
<header class="public-page-heading">
    <div class="container">
        <nav class="breadcrumb" aria-label="เส้นทางนำทาง">
            <a href="<?= BASE_URL ?>/">หน้าแรก</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">รายงานผลประจำเดือน</span>
        </nav>
        <h1>รายงานผลการดำเนินงานประจำเดือน</h1>
        <p>รวมรายงานสรุปผลกิจกรรม สื่อวิดีโอ E-Book และเอกสาร PDF ประจำเดือนของศูนย์ส่งเสริมการเรียนรู้ระดับอำเภอเสนา</p>
    </div>
</header>

<main class="container gov-page-body">
    <search aria-label="ค้นหารายงานผลการดำเนินงานประจำเดือน">
        <form class="news-category-controls" method="get" action="<?= BASE_URL ?>/monthly_reports.php">
            <div class="news-search-field">
                <label for="mrepSearch">ค้นหารายงาน</label>
                <input id="mrepSearch" type="search" name="q" value="<?= e($query) ?>" placeholder="พิมพ์ชื่อรายงาน เดือน หรือปี พ.ศ." maxlength="100">
            </div>
            <div class="news-filter-field">
                <label for="mrepType">ประเภทสื่อ</label>
                <select id="mrepType" name="type">
                    <option value="">ทุกประเภทสื่อ (<?= number_format($mediaCounts['all']) ?>)</option>
                    <?php foreach ($types as $key => $info): ?>
                        <option value="<?= e($key) ?>" <?= $selectedType === $key ? 'selected' : '' ?>><?= e($info['label']) ?> (<?= number_format($mediaCounts[$key] ?? 0) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="site-action site-action-secondary"><i data-lucide="search" aria-hidden="true"></i> ค้นหา</button>
            <?php if ($query !== '' || $selectedType !== ''): ?>
                <a href="<?= BASE_URL ?>/monthly_reports.php">ล้างตัวกรอง</a>
            <?php endif; ?>
        </form>
    </search>

    <nav class="sena-pill-bar" aria-label="เลือกประเภทสื่อรายงานประจำเดือน">
        <?php $mrepBase = $query !== '' ? '?' . http_build_query(['q' => $query]) : ''; ?>
        <a class="sena-pill<?= $selectedType === '' ? ' is-active' : '' ?>" href="<?= e(BASE_URL . '/monthly_reports.php' . $mrepBase) ?>">
            <i data-lucide="layers" aria-hidden="true"></i>
            <span>ทั้งหมด</span>
            <span class="pill-count">(<?= number_format($mediaCounts['all']) ?>)</span>
        </a>
        <?php foreach ($types as $key => $info): ?>
            <?php
            $mParams = ['type' => $key];
            if ($query !== '') $mParams['q'] = $query;
            ?>
            <a class="sena-pill<?= $selectedType === $key ? ' is-active' : '' ?>" href="<?= e(BASE_URL . '/monthly_reports.php?' . http_build_query($mParams)) ?>">
                <i data-lucide="<?= e($info['icon']) ?>" aria-hidden="true"></i>
                <span><?= e($info['label']) ?></span>
                <span class="pill-count">(<?= number_format($mediaCounts[$key] ?? 0) ?>)</span>
            </a>
        <?php endforeach; ?>
    </nav>

    <h2 class="sr-only">รายการรายงานผลการดำเนินงานประจำเดือน</h2>
    <p class="news-archive-count" style="margin-bottom:16px;">แสดง <?= number_format(count($items)) ?> รายการ<?= $query !== '' ? ' สำหรับ “' . e($query) . '”' : '' ?></p>

    <?php if (!empty($items)): ?>
        <div class="mrep-grid is-archive">
            <?php foreach ($items as $item): ?>
                <?= renderMonthlyReportCardHtml($item) ?>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="agency-empty-box">
            <i data-lucide="folder-open" style="width:22px;height:22px" aria-hidden="true"></i>
            <span>ไม่พบรายงานผลประจำเดือนที่ตรงกับเงื่อนไขที่ค้นหา</span>
        </div>
    <?php endif; ?>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
