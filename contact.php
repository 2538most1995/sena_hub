<?php
/**
 * หน้าติดต่อเรา
 */
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'ติดต่อเรา';
$pageDescription = 'ที่ตั้ง หมายเลขโทรศัพท์ อีเมล เวลาทำการ และแผนที่นำทาง ศูนย์ส่งเสริมการเรียนรู้ระดับอำเภอเสนา จังหวัดพระนครศรีอยุธยา';
$pageCanonical = absoluteUrl(BASE_URL . '/contact.php');
include __DIR__ . '/includes/header.php';

$defaultMapEmbedUrl = 'https://maps.google.com/maps?q=14.322524,100.402105&z=16&output=embed';
$googleMapsNavUrl = 'https://www.google.com/maps/search/?api=1&query=14.322524,100.402105';
$mapEmbedUrl = trim((string)($settings['map_embed_url'] ?? ''));
if ($mapEmbedUrl === '' || str_contains($mapEmbedUrl, '0x30e27c!2s!')) {
    $mapEmbedUrl = $defaultMapEmbedUrl;
}

$phoneText = trim((string)($settings['phone'] ?? '')) ?: '035-900-091';
$phoneTel = preg_replace('/\D+/', '', $phoneText);
$faxText = trim((string)($settings['fax'] ?? ''));
$faxTel = preg_replace('/\D+/', '', $faxText);
$emailText = trim((string)($settings['email'] ?? '')) ?: 'sena.dole@gmail.com';
?>

<header class="public-page-heading">
    <div class="container">
        <nav class="breadcrumb" aria-label="เส้นทางนำทาง">
            <a href="<?= BASE_URL ?>/">หน้าแรก</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">ติดต่อเรา</span>
        </nav>
        <h1>ติดต่อเรา</h1>
        <p><?= e($pageDescription) ?></p>
    </div>
</header>

<main class="container gov-page-body">
    <div class="contact-grid">
        <div class="contact-info-card">
            <h2>ข้อมูลการติดต่อ</h2>
            
            <div class="contact-info-item">
                <div class="icon"><i data-lucide="building-2" style="width:22px;height:22px" aria-hidden="true"></i></div>
                <div class="text">
                    <h3><?= e($settings['site_name'] ?? 'สกร.อำเภอเสนา') ?></h3>
                    <p><?= e($settings['site_description'] ?? '') ?></p>
                </div>
            </div>
            
            <div class="contact-info-item">
                <div class="icon"><i data-lucide="map-pin" style="width:22px;height:22px" aria-hidden="true"></i></div>
                <div class="text">
                    <h3>ที่อยู่</h3>
                    <p><?= e($settings['address'] ?? '115 หมู่ 6 ต.เสนา อ.เสนา จ.พระนครศรีอยุธยา 13110') ?></p>
                </div>
            </div>
            
            <div class="contact-info-item">
                <div class="icon"><i data-lucide="phone" style="width:22px;height:22px" aria-hidden="true"></i></div>
                <div class="text">
                    <h3>โทรศัพท์</h3>
                    <p><a href="tel:<?= e($phoneTel) ?>"><?= e($phoneText) ?></a></p>
                </div>
            </div>
            
            <?php if ($faxText !== ''): ?>
            <div class="contact-info-item">
                <div class="icon"><i data-lucide="printer" style="width:22px;height:22px" aria-hidden="true"></i></div>
                <div class="text">
                    <h3>โทรสาร</h3>
                    <p><a href="tel:<?= e($faxTel) ?>"><?= e($faxText) ?></a></p>
                </div>
            </div>
            <?php endif; ?>
            
            <div class="contact-info-item">
                <div class="icon"><i data-lucide="mail" style="width:22px;height:22px" aria-hidden="true"></i></div>
                <div class="text">
                    <h3>อีเมล</h3>
                    <p><a href="mailto:<?= e($emailText) ?>"><?= e($emailText) ?></a></p>
                </div>
            </div>
            
            <div class="contact-info-item">
                <div class="icon"><i data-lucide="clock" style="width:22px;height:22px" aria-hidden="true"></i></div>
                <div class="text">
                    <h3>เวลาทำการ</h3>
                    <p><?= e($settings['working_hours'] ?? 'จันทร์-ศุกร์ 08:30-16:30 น.') ?></p>
                </div>
            </div>
            
            <?php if (!empty($settings['facebook'])): ?>
            <div class="contact-info-item">
                <div class="icon" style="background:rgba(59,89,152,0.1); color:#3b5998;"><?= renderSocialIcon('facebook', 22) ?></div>
                <div class="text">
                    <h3>Facebook</h3>
                    <p><a href="<?= e($settings['facebook']) ?>" target="_blank" rel="noopener noreferrer" style="color:var(--primary);">เพจ Facebook สกร.ระดับอำเภอเสนา</a></p>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if (!empty($settings['line_id'])): ?>
            <div class="contact-info-item">
                <div class="icon" style="background:rgba(0,195,0,0.1); color:#00c300;"><i data-lucide="message-circle" style="width:22px;height:22px" aria-hidden="true"></i></div>
                <div class="text">
                    <h3>Line</h3>
                    <p><?= e($settings['line_id']) ?></p>
                </div>
            </div>
            <?php endif; ?>

            <div class="contact-actions-row">
                <a href="<?= e($googleMapsNavUrl) ?>" target="_blank" rel="noopener noreferrer" class="site-action site-action-primary">
                    <i data-lucide="navigation" aria-hidden="true"></i>
                    <span>เปิดนำทาง Google Maps</span>
                </a>
                <a href="<?= BASE_URL ?>/services.php#service-submit" class="site-action site-action-secondary">
                    <i data-lucide="message-square" aria-hidden="true"></i>
                    <span>ส่งคำร้อง / ติดต่อออนไลน์</span>
                </a>
                <a href="<?= BASE_URL ?>/subdistricts.php" class="site-action site-action-secondary">
                    <i data-lucide="map-pinned" aria-hidden="true"></i>
                    <span>ทำเนียบ ศกร. 17 ตำบล</span>
                </a>
            </div>
        </div>
        
        <div class="contact-map">
            <iframe
                src="<?= e($mapEmbedUrl) ?>"
                title="แผนที่ตั้งศูนย์ส่งเสริมการเรียนรู้ระดับอำเภอเสนา จังหวัดพระนครศรีอยุธยา"
                allowfullscreen=""
                loading="lazy"
                referrerpolicy="no-referrer-when-downgrade"
            ></iframe>
        </div>
    </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
