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
$items = getMonthlyReports($db, 100, $selectedType, $query, true);

$pageTitle = 'รายงานผลการดำเนินงานประจำเดือน';
$pageDescription = 'รวบรวมรายงานสรุปผลการดำเนินงานประจำเดือนในรูปแบบวิดีโอ E-Book เอกสาร PDF และลิงก์รายงานของ สกร.ระดับอำเภอเสนา';
$pageCanonical = absoluteUrl(BASE_URL . '/monthly_reports.php');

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
    <form class="news-category-controls" method="get" action="<?= BASE_URL ?>/monthly_reports.php" role="search">
        <div class="news-search-field">
            <label for="mrepSearch">ค้นหารายงาน</label>
            <input id="mrepSearch" type="search" name="q" value="<?= e($query) ?>" placeholder="พิมพ์ชื่อรายงาน เดือน หรือปี พ.ศ." maxlength="100">
        </div>
        <div class="news-filter-field">
            <label for="mrepType">ประเภทสื่อ</label>
            <select id="mrepType" name="type">
                <option value="">ทุกประเภทสื่อ</option>
                <?php foreach ($types as $key => $info): ?>
                    <option value="<?= e($key) ?>" <?= $selectedType === $key ? 'selected' : '' ?>><?= e($info['label']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="site-action site-action-secondary"><i data-lucide="search" aria-hidden="true"></i> ค้นหา</button>
        <?php if ($query !== '' || $selectedType !== ''): ?>
            <a href="<?= BASE_URL ?>/monthly_reports.php">ล้างตัวกรอง</a>
        <?php endif; ?>
    </form>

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
