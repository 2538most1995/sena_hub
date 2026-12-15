<?php
/**
 * หน้าเกี่ยวกับเรา
 */
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'เกี่ยวกับเรา';
include __DIR__ . '/includes/header.php';

$defaultAboutIntro1 = ($settings['site_name'] ?? 'สกร.อำเภอเสนา') . ' เป็นหน่วยงานสังกัดกรมส่งเสริมการเรียนรู้ กระทรวงศึกษาธิการ มีหน้าที่จัดการศึกษานอกระบบและการศึกษาตามอัธยาศัย เพื่อให้ประชาชนได้เรียนรู้ตลอดชีวิต';
$defaultAboutIntro2 = 'ศูนย์ส่งเสริมการเรียนรู้อำเภอเสนา มุ่งมั่นพัฒนาการศึกษาแก่ประชาชนในพื้นที่อำเภอเสนา จังหวัดพระนครศรีอยุธยา โดยจัดการศึกษาขั้นพื้นฐาน การศึกษาต่อเนื่อง และการศึกษาตามอัธยาศัย';
$aboutTitle = trim((string)($settings['about_title'] ?? 'ประวัติและความเป็นมา'));
$aboutIntro1 = trim((string)($settings['about_intro_1'] ?? $defaultAboutIntro1));
$aboutIntro2 = trim((string)($settings['about_intro_2'] ?? $defaultAboutIntro2));
$aboutMissionItems = parseLineItems($settings['about_mission_items'] ?? '');
if (empty($aboutMissionItems)) {
    $aboutMissionItems = [
        'จัดและส่งเสริมการจัดการศึกษานอกระบบและการศึกษาตามอัธยาศัยที่มีคุณภาพ',
        'ส่งเสริมการมีส่วนร่วมของภาคีเครือข่ายในการจัดการศึกษา',
        'พัฒนาศักยภาพบุคลากรและระบบการบริหารจัดการให้มีประสิทธิภาพ',
        'ส่งเสริมการใช้เทคโนโลยีดิจิทัลในการจัดการเรียนรู้',
    ];
}
$aboutImage = trim((string)($settings['about_image'] ?? ''));
$directorImage = trim((string)($settings['director_image'] ?? ''));
?>

<div class="page-header">
    <div class="container">
        <h1>เกี่ยวกับเรา</h1>
        <div class="breadcrumb">
            <a href="<?= BASE_URL ?>/">หน้าแรก</a> / เกี่ยวกับเรา
        </div>
    </div>
</div>

<!-- About -->
<section class="about-section">
    <div class="container">
        <div class="about-content">
            <div class="about-text fade-in-left">
                <h2><?= e($aboutTitle) ?></h2>
                <p><?= e($aboutIntro1) ?></p>
                <p><?= e($aboutIntro2) ?></p>
                <p>พันธกิจหลัก:</p>
                <ul style="padding-left:20px; margin-top:8px;">
                    <?php foreach ($aboutMissionItems as $mission): ?>
                    <li style="list-style:disc; margin-bottom:6px; color:var(--text-secondary);"><?= e($mission) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div class="about-image fade-in-right">
                <?php if ($aboutImage !== ''): ?>
                <img src="<?= BASE_URL ?>/<?= e($aboutImage) ?>" alt="<?= e($settings['site_name'] ?? 'สกร.อำเภอเสนา') ?>" loading="lazy">
                <?php else: ?>
                <div class="placeholder-img" style="height:350px; border-radius:var(--radius-lg);">
                    <i data-lucide="building-2" style="width:80px;height:80px"></i>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- Director -->
<section class="director-section">
    <div class="container">
        <div class="section-title fade-in">
            <h2>ผู้บริหาร</h2>
        </div>
        <div class="director-card fade-in">
            <div class="director-image portrait-frame" <?= portraitFrameAttributes(normalizePortraitFraming($settings, 'director_image_')) ?>>
                <?php if ($directorImage !== ''): ?>
                <img src="<?= e(normalizeRichContentUrl($directorImage)) ?>" alt="<?= e($settings['director_name'] ?? 'ผู้บริหาร') ?>" loading="lazy">
                <?php else: ?>
                <div class="placeholder-img" style="border-radius:50%;">
                    <i data-lucide="user" style="width:60px;height:60px"></i>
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
        <div class="section-title fade-in">
            <h2>ข้อมูลติดต่อ</h2>
        </div>
        <div style="max-width:600px; margin:0 auto; text-align:center;" class="fade-in">
            <p style="font-size:1.1rem; margin-bottom:8px;"><strong><?= e($settings['site_name'] ?? 'สกร.อำเภอเสนา') ?></strong></p>
            <p style="color:var(--text-secondary); margin-bottom:4px;"><?= e($settings['address'] ?? '') ?></p>
            <p style="color:var(--text-secondary); margin-bottom:4px;">โทร. <?= e($settings['phone'] ?? '') ?></p>
            <p style="color:var(--text-secondary); margin-bottom:20px;"><?= e($settings['working_hours'] ?? '') ?></p>
            <a href="<?= BASE_URL ?>/contact.php" class="hero-btn" style="display:inline-flex;"><i data-lucide="map-pin" style="width:18px;height:18px"></i> ดูแผนที่และข้อมูลเพิ่มเติม</a>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
