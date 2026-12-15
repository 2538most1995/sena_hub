<?php
/**
 * หน้าติดต่อเรา
 */
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'ติดต่อเรา';
include __DIR__ . '/includes/header.php';

$defaultMapEmbedUrl = 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d15465.8!2d100.397!3d14.349!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x30e27c!2s!5e0!3m2!1sth!2sth!4v1';
$mapEmbedUrl = trim((string)($settings['map_embed_url'] ?? ''));
if ($mapEmbedUrl === '') {
    $mapEmbedUrl = $defaultMapEmbedUrl;
}
?>

<div class="page-header">
    <div class="container">
        <h1>ติดต่อเรา</h1>
        <div class="breadcrumb">
            <a href="<?= BASE_URL ?>/">หน้าแรก</a> / ติดต่อเรา
        </div>
    </div>
</div>

<section class="contact-section">
    <div class="container">
        <div class="contact-grid">
            <div class="contact-info-card fade-in-left">
                <h3>ข้อมูลการติดต่อ</h3>
                
                <div class="contact-info-item">
                    <div class="icon"><i data-lucide="building-2" style="width:22px;height:22px"></i></div>
                    <div class="text">
                        <h4><?= e($settings['site_name'] ?? 'สกร.อำเภอเสนา') ?></h4>
                        <p><?= e($settings['site_description'] ?? '') ?></p>
                    </div>
                </div>
                
                <div class="contact-info-item">
                    <div class="icon"><i data-lucide="map-pin" style="width:22px;height:22px"></i></div>
                    <div class="text">
                        <h4>ที่อยู่</h4>
                        <p><?= e($settings['address'] ?? '115 หมู่ 6 ต.เสนา อ.เสนา จ.พระนครศรีอยุธยา 13110') ?></p>
                    </div>
                </div>
                
                <div class="contact-info-item">
                    <div class="icon"><i data-lucide="phone" style="width:22px;height:22px"></i></div>
                    <div class="text">
                        <h4>โทรศัพท์</h4>
                        <p><?= e($settings['phone'] ?? '035-201-234') ?></p>
                    </div>
                </div>
                
                <?php if (!empty($settings['fax'])): ?>
                <div class="contact-info-item">
                    <div class="icon"><i data-lucide="printer" style="width:22px;height:22px"></i></div>
                    <div class="text">
                        <h4>โทรสาร</h4>
                        <p><?= e($settings['fax']) ?></p>
                    </div>
                </div>
                <?php endif; ?>
                
                <div class="contact-info-item">
                    <div class="icon"><i data-lucide="mail" style="width:22px;height:22px"></i></div>
                    <div class="text">
                        <h4>อีเมล</h4>
                        <p><?= e($settings['email'] ?? 'sena.dole@gmail.com') ?></p>
                    </div>
                </div>
                
                <div class="contact-info-item">
                    <div class="icon"><i data-lucide="clock" style="width:22px;height:22px"></i></div>
                    <div class="text">
                        <h4>เวลาทำการ</h4>
                        <p><?= e($settings['working_hours'] ?? 'จันทร์-ศุกร์ 08:30-16:30') ?></p>
                    </div>
                </div>
                
                <?php if (!empty($settings['facebook'])): ?>
                <div class="contact-info-item">
                    <div class="icon" style="background:rgba(59,89,152,0.1); color:#3b5998;"><?= renderSocialIcon('facebook', 22) ?></div>
                    <div class="text">
                        <h4>Facebook</h4>
                        <p><a href="<?= e($settings['facebook']) ?>" target="_blank" style="color:var(--primary);">เพจ Facebook</a></p>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if (!empty($settings['line_id'])): ?>
                <div class="contact-info-item">
                    <div class="icon" style="background:rgba(0,195,0,0.1); color:#00c300;"><i data-lucide="message-circle" style="width:22px;height:22px"></i></div>
                    <div class="text">
                        <h4>Line</h4>
                        <p><?= e($settings['line_id']) ?></p>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            
            <div class="contact-map fade-in-right">
                <iframe src="<?= e($mapEmbedUrl) ?>" allowfullscreen="" loading="lazy"></iframe>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
