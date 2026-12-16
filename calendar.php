<?php
/**
 * ปฏิทินงานและกิจกรรม (สกร.ระดับอำเภอเสนา)
 */
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/agency_calendar.php';

$db = getDB();
$initialMonth = is_string($_GET['month'] ?? null) && preg_match('/^\d{4}-\d{2}$/', $_GET['month'])
    ? $_GET['month']
    : null;

$pageTitle = 'ปฏิทินงานและกิจกรรม';
$pageDescription = 'ปฏิทินแผนปฏิบัติงานและกิจกรรมของศูนย์ส่งเสริมการเรียนรู้ระดับอำเภอเสนา แยกตาม 4 หมวดหมู่การเรียนรู้ พร้อมรองรับการนำเข้าและส่งออกข้อมูล JSON';
$pageCanonical = absoluteUrl(BASE_URL . '/calendar.php');

include __DIR__ . '/includes/header.php';
?>
<header class="public-page-heading">
    <div class="container">
        <nav class="breadcrumb" aria-label="เส้นทางนำทาง">
            <a href="<?= BASE_URL ?>/">หน้าแรก</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">ปฏิทินงานและกิจกรรม</span>
        </nav>
        <h1>ปฏิทินงานและกิจกรรม</h1>
        <p>ติดตามกำหนดการและแผนปฏิบัติงานแยกตาม 4 หมวดหมู่หลัก: การเรียนรู้เพื่อคุณวุฒิ การเรียนรู้เพื่อการพัฒนาตนเอง การเรียนรู้ตลอดชีวิต และอื่นๆ</p>
    </div>
</header>

<main id="main-content" class="container gov-page-body" style="padding-bottom:48px;">
    <?= renderAgencyCalendarWidget($db, true, $initialMonth) ?>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
