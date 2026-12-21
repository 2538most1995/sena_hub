<?php
/**
 * แผนผังเว็บไซต์สำหรับผู้ใช้งาน (HTML Sitemap)
 */
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'แผนผังเว็บไซต์';
$pageDescription = 'รวมโครงสร้างหน้าเว็บทั้งหมดของศูนย์ส่งเสริมการเรียนรู้ระดับอำเภอเสนา เพื่อเข้าถึงข้อมูล ข่าวสาร บริการประชาชน และศูนย์โปร่งใส ITA/OIT ได้อย่างรวดเร็ว';
$pageCanonical = absoluteUrl(BASE_URL . '/site_map.php');

$sitemapGroups = [
    [
        'title' => 'หน้าหลักและข้อมูลพื้นฐานหน่วยงาน',
        'icon' => 'building-2',
        'links' => [
            ['label' => 'หน้าแรกเว็บไซต์หน่วยงาน', 'url' => BASE_URL . '/'],
            ['label' => 'เกี่ยวกับเรา', 'url' => BASE_URL . '/about.php'],
            ['label' => 'ประวัติความเป็นมา · ตำนานบ้านแพน · หลวงพ่อปาน', 'url' => BASE_URL . '/basic_page.php?slug=history'],
            ['label' => 'วิสัยทัศน์ พันธกิจ และปรัชญา', 'url' => BASE_URL . '/basic_page.php?slug=vision-mission-philosophy'],
            ['label' => 'โครงสร้างองค์กร', 'url' => BASE_URL . '/basic_page.php?slug=organization-structure'],
            ['label' => 'อำนาจหน้าที่ของหน่วยงาน', 'url' => BASE_URL . '/basic_page.php?slug=authority'],
            ['label' => 'ข้อมูลบุคลากรและผังโครงสร้างบุคลากร', 'url' => BASE_URL . '/basic_page.php?slug=personnel'],
            ['label' => 'ทำเนียบ ศกร.ระดับตำบล (17 ตำบล)', 'url' => BASE_URL . '/subdistricts.php'],
        ],
    ],
    [
        'title' => 'ข่าวสาร ปฏิทิน และรายงานผลการดำเนินงาน',
        'icon' => 'newspaper',
        'links' => [
            ['label' => 'ข่าวประชาสัมพันธ์ทั้งหมด', 'url' => BASE_URL . '/news.php'],
            ['label' => 'รายงานผลการดำเนินงานประจำเดือน', 'url' => BASE_URL . '/monthly_reports.php'],
            ['label' => 'ปฏิทินงานและกิจกรรม (4 หมวดหมู่)', 'url' => BASE_URL . '/calendar.php'],
            ['label' => 'จัดและส่งเสริมการเรียนรู้', 'url' => BASE_URL . '/learning_promotion.php'],
            ['label' => 'การเรียนรู้ตลอดชีวิต', 'url' => BASE_URL . '/lifelong_learning.php'],
            ['label' => 'การเรียนรู้เพื่อการพัฒนาตนเอง', 'url' => BASE_URL . '/self_development.php'],
            ['label' => 'การเรียนรู้เพื่อคุณวุฒิตามระดับ', 'url' => BASE_URL . '/qualification_learning.php'],
        ],
    ],
    [
        'title' => 'คลังเอกสาร จัดซื้อจัดจ้าง และข้อมูลสารสนเทศ',
        'icon' => 'folder-down',
        'links' => [
            ['label' => 'ศูนย์ดาวน์โหลดเอกสาร คู่มือ กฎหมาย และหนังสือราชการ', 'url' => BASE_URL . '/downloads.php'],
            ['label' => 'ประกาศจัดซื้อจัดจ้างภาครัฐ (ITA / OIT)', 'url' => BASE_URL . '/procurement.php'],
            ['label' => 'ศูนย์ข้อมูลสารสนเทศและลิงก์ระบบงาน', 'url' => BASE_URL . '/information.php'],
            ['label' => 'ข้อมูลสถิติประชากร (สำนักบริหารการทะเบียน)', 'url' => BASE_URL . '/population_stats.php'],
            ['label' => 'ค้นหาข้อมูลทั้งเว็บไซต์', 'url' => BASE_URL . '/search.php'],
            ['label' => 'ศูนย์รวมบริการดิจิทัลครู (SENA Digital Hub)', 'url' => BASE_URL . '/hub/'],
        ],
    ],
    [
        'title' => 'บริการประชาชน ความโปร่งใส และนโยบาย',
        'icon' => 'shield-check',
        'links' => [
            ['label' => 'ศูนย์บริการประชาชนและติดตามสถานะคำร้อง', 'url' => BASE_URL . '/services.php'],
            ['label' => 'ช่องทางแจ้งเรื่องร้องเรียน / แจ้งเบาะแสการทุจริต', 'url' => BASE_URL . '/services.php?type=complaint#service-submit'],
            ['label' => 'ศูนย์ข้อมูลคุณธรรมและความโปร่งใส (ITA / OIT)', 'url' => BASE_URL . '/ita.php'],
            ['label' => 'ติดต่อเราและแผนที่ตั้งหน่วยงาน', 'url' => BASE_URL . '/contact.php'],
            ['label' => 'นโยบายคุ้มครองข้อมูลส่วนบุคคล (PDPA)', 'url' => BASE_URL . '/policy.php#pdpa'],
            ['label' => 'นโยบายเว็บไซต์และความมั่นคงปลอดภัยสารสนเทศ', 'url' => BASE_URL . '/policy.php#website'],
            ['label' => 'XML Sitemap (สำหรับเครื่องมือค้นหา)', 'url' => BASE_URL . '/sitemap.php'],
        ],
    ],
];

include __DIR__ . '/includes/header.php';
?>
<header class="public-page-heading">
    <div class="container">
        <nav class="breadcrumb" aria-label="เส้นทางนำทาง">
            <a href="<?= BASE_URL ?>/">หน้าแรก</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">แผนผังเว็บไซต์</span>
        </nav>
        <h1>แผนผังเว็บไซต์</h1>
        <p><?= e($pageDescription) ?></p>
    </div>
</header>

<main class="container gov-page-body">
    <div class="gov-section-grid">
        <?php foreach ($sitemapGroups as $group): ?>
        <section class="gov-card">
            <div class="gov-card-head">
                <span class="gov-card-badge"><i data-lucide="<?= e($group['icon']) ?>" style="width:20px;height:20px" aria-hidden="true"></i></span>
                <div><h2><?= e($group['title']) ?></h2></div>
            </div>
            <ul class="gov-link-list">
                <?php foreach ($group['links'] as $item): ?>
                <li>
                    <a href="<?= e($item['url']) ?>">
                        <span><?= e($item['label']) ?></span>
                        <i data-lucide="arrow-right" style="width:15px;height:15px" aria-hidden="true"></i>
                    </a>
                </li>
                <?php endforeach; ?>
            </ul>
        </section>
        <?php endforeach; ?>
    </div>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
