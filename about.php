<?php
/**
 * หน้าเกี่ยวกับเรา
 */
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'เกี่ยวกับหน่วยงาน';
$pageDescription = 'ประวัติความเป็นมา พันธกิจ ผู้บริหาร และเครือข่ายการเรียนรู้ของศูนย์ส่งเสริมการเรียนรู้ระดับอำเภอเสนา จังหวัดพระนครศรีอยุธยา';
$pageCanonical = absoluteUrl(BASE_URL . '/about.php');
include __DIR__ . '/includes/header.php';

$siteDisplayName = trim((string)($settings['site_name'] ?? '')) ?: 'สกร.ระดับอำเภอเสนา';
$defaultAboutIntro1 = $siteDisplayName . ' เป็นหน่วยงานสังกัดกรมส่งเสริมการเรียนรู้ กระทรวงศึกษาธิการ มีหน้าที่จัดและส่งเสริมการเรียนรู้ตลอดชีวิต การเรียนรู้เพื่อการพัฒนาตนเอง และการเรียนรู้เพื่อคุณวุฒิตามระดับ';
$defaultAboutIntro2 = 'มุ่งมั่นพัฒนาโอกาสทางการศึกษาแก่ประชาชนทุกช่วงวัยในพื้นที่อำเภอเสนา จังหวัดพระนครศรีอยุธยา ทั้ง 17 ตำบล พร้อมห้องสมุดประชาชนเฉลิมราชกุมารีและแหล่งเรียนรู้ดิจิทัล';

$rawAboutTitle = trim((string)($settings['about_title'] ?? ''));
$aboutTitle = $rawAboutTitle !== '' ? $rawAboutTitle : 'ประวัติและความเป็นมา';
$rawIntro1 = trim((string)($settings['about_intro_1'] ?? ''));
$aboutIntro1 = $rawIntro1 !== '' ? $rawIntro1 : $defaultAboutIntro1;
$rawIntro2 = trim((string)($settings['about_intro_2'] ?? ''));
$aboutIntro2 = $rawIntro2 !== '' ? $rawIntro2 : $defaultAboutIntro2;

$aboutMissionItems = parseLineItems($settings['about_mission_items'] ?? '');
if (empty($aboutMissionItems)) {
    $aboutMissionItems = [
        'จัดและส่งเสริมการเรียนรู้ตลอดชีวิต การพัฒนาตนเอง และคุณวุฒิตามระดับที่มีคุณภาพ',
        'ส่งเสริมการมีส่วนร่วมของภาคีเครือข่ายและภูมิปัญญาท้องถิ่นในการจัดการเรียนรู้',
        'พัฒนาศักยภาพบุคลากรและระบบบริหารจัดการสถานศึกษาตามหลักธรรมาภิบาล',
        'นำเทคโนโลยีดิจิทัลมาใช้ขับเคลื่อนบริการการศึกษาและคลังความรู้สาธารณะ',
    ];
}

$directorImage = trim((string)($settings['director_image'] ?? ''));
$aboutImage = trim((string)($settings['about_image'] ?? ''));
if (($aboutImage === '' || $aboutImage === $directorImage) && is_file(__DIR__ . '/uploads/history/royal-opening-02.jpg')) {
    $aboutImage = 'uploads/history/royal-opening-02.jpg';
}
$aboutImageSrc = $aboutImage !== '' ? normalizeRichContentUrl($aboutImage) : '';
$directorImageSrc = $directorImage !== '' ? normalizeRichContentUrl($directorImage) : '';
$contactPhone = trim((string)($settings['phone'] ?? ''));
$contactPhoneTel = preg_replace('/\D+/', '', $contactPhone);
?>

<header class="public-page-heading">
    <div class="container">
        <nav class="breadcrumb" aria-label="เส้นทางนำทาง">
            <a href="<?= BASE_URL ?>/">หน้าแรก</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">เกี่ยวกับเรา</span>
        </nav>
        <h1>เกี่ยวกับ<?= e($siteDisplayName) ?></h1>
        <p><?= e($pageDescription) ?></p>
    </div>
</header>

<main>
<section class="container gov-page-body" style="padding-bottom:12px;">
    <div class="gov-summary-grid" aria-label="ข้อมูลสำคัญของหน่วยงาน">
        <div class="gov-stat-box">
            <strong>17 ตำบล</strong>
            <span>เครือข่าย ศกร.ระดับตำบลครอบคลุมทุกพื้นที่ อ.เสนา</span>
        </div>
        <div class="gov-stat-box">
            <strong>3 ภารกิจหลัก</strong>
            <span>ตลอดชีวิต · พัฒนาตนเอง · คุณวุฒิตามระดับ</span>
        </div>
        <div class="gov-stat-box">
            <strong>1 ห้องสมุดฯ</strong>
            <span>ห้องสมุดประชาชนเฉลิมราชกุมารี อำเภอเสนา</span>
        </div>
        <div class="gov-stat-box">
            <strong>สกร. / ศธ.</strong>
            <span>สังกัดกรมส่งเสริมการเรียนรู้ กระทรวงศึกษาธิการ</span>
        </div>
    </div>

    <nav class="about-quick-grid" aria-label="ลิงก์ข้อมูลพื้นฐานของหน่วยงาน">
        <a href="<?= BASE_URL ?>/basic_page.php?slug=history" class="about-quick-card">
            <i data-lucide="landmark" style="width:18px;height:18px" aria-hidden="true"></i>
            <span>ประวัติความเป็นมา</span>
        </a>
        <a href="<?= BASE_URL ?>/basic_page.php?slug=vision-mission-philosophy" class="about-quick-card">
            <i data-lucide="compass" style="width:18px;height:18px" aria-hidden="true"></i>
            <span>วิสัยทัศน์และพันธกิจ</span>
        </a>
        <a href="<?= BASE_URL ?>/basic_page.php?slug=organization-structure" class="about-quick-card">
            <i data-lucide="network" style="width:18px;height:18px" aria-hidden="true"></i>
            <span>โครงสร้างองค์กร</span>
        </a>
        <a href="<?= BASE_URL ?>/basic_page.php?slug=personnel" class="about-quick-card">
            <i data-lucide="users" style="width:18px;height:18px" aria-hidden="true"></i>
            <span>ทำเนียบบุคลากร</span>
        </a>
        <a href="<?= BASE_URL ?>/subdistricts.php" class="about-quick-card">
            <i data-lucide="map-pinned" style="width:18px;height:18px" aria-hidden="true"></i>
            <span>ศกร. 17 ตำบล</span>
        </a>
    </nav>
</section>

<!-- About -->
<section class="about-section">
    <div class="container">
        <div class="about-content">
            <div class="about-text">
                <h2><?= e($aboutTitle) ?></h2>
                <p><?= e($aboutIntro1) ?></p>
                <p><?= e($aboutIntro2) ?></p>
                <p><strong>พันธกิจหลัก:</strong></p>
                <ul style="padding-left:20px; margin-top:8px;">
                    <?php foreach ($aboutMissionItems as $mission): ?>
                    <li style="list-style:disc; margin-bottom:6px; color:var(--text-secondary);"><?= e($mission) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div class="about-image">
                <?php if ($aboutImageSrc !== ''): ?>
                <img src="<?= e($aboutImageSrc) ?>" alt="<?= e($siteDisplayName) ?>" loading="lazy" decoding="async">
                <?php else: ?>
                <div class="placeholder-img" style="height:350px; border-radius:var(--radius-lg);">
                    <i data-lucide="building-2" style="width:80px;height:80px" aria-hidden="true"></i>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- Director -->
<section class="director-section">
    <div class="container">
        <div class="section-title">
            <h2>ผู้บริหารหน่วยงาน</h2>
        </div>
        <div class="director-card">
            <div class="director-image portrait-frame" <?= portraitFrameAttributes(normalizePortraitFraming($settings, 'director_image_')) ?>>
                <?php if ($directorImageSrc !== ''): ?>
                <img src="<?= e($directorImageSrc) ?>" alt="<?= e($settings['director_name'] ?? 'ผู้บริหาร') ?>" loading="lazy" decoding="async">
                <?php else: ?>
                <div class="placeholder-img" style="border-radius:50%;">
                    <i data-lucide="user" style="width:60px;height:60px" aria-hidden="true"></i>
                </div>
                <?php endif; ?>
            </div>
            <h3><?= nl2br(e($settings['director_name'] ?? 'ผู้อำนวยการ สกร.อำเภอเสนา')) ?></h3>
            <p><?= nl2br(e($settings['director_position'] ?? 'ผู้อำนวยการ')) ?></p>
        </div>
    </div>
</section>

<!-- Contact Info Brief -->
<section class="section-padding" style="background:#fff;">
    <div class="container">
        <div class="section-title">
            <h2>ข้อมูลติดต่อ</h2>
        </div>
        <div style="max-width:620px; margin:0 auto; text-align:center;">
            <p style="font-size:1.1rem; margin-bottom:8px;"><strong><?= e($siteDisplayName) ?></strong></p>
            <?php if (!empty($settings['address'])): ?>
            <p style="color:var(--text-secondary); margin-bottom:4px;"><?= e($settings['address']) ?></p>
            <?php endif; ?>
            <?php if ($contactPhone !== ''): ?>
            <p style="color:var(--text-secondary); margin-bottom:4px;">โทร. <a href="tel:<?= e($contactPhoneTel) ?>"><?= e($contactPhone) ?></a></p>
            <?php endif; ?>
            <?php if (!empty($settings['working_hours'])): ?>
            <p style="color:var(--text-secondary); margin-bottom:20px;"><?= e($settings['working_hours']) ?></p>
            <?php endif; ?>
            <div class="contact-actions-row" style="justify-content:center;">
                <a href="<?= BASE_URL ?>/contact.php" class="site-action site-action-primary"><i data-lucide="map-pin" aria-hidden="true"></i> ดูแผนที่และข้อมูลติดต่อ</a>
                <a href="<?= BASE_URL ?>/services.php" class="site-action site-action-secondary"><i data-lucide="message-square" aria-hidden="true"></i> ส่งคำร้องออนไลน์</a>
            </div>
        </div>
    </div>
</section>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
