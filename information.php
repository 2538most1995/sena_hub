<?php
/**
 * หน้าสารสนเทศ
 */
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'สารสนเทศ';
$pageDescription = 'ระบบสารสนเทศและลิงก์สำคัญสำหรับการให้บริการข้อมูลของหน่วยงาน';
$quickLinks = getQuickLinks();
$downloads = getAllDownloads();
$downloadCount = count($downloads);
$quickLinkCount = count($quickLinks);

include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div class="container">
        <h1>สารสนเทศ</h1>
        <div class="breadcrumb">
            <a href="<?= BASE_URL ?>/">หน้าแรก</a> / สารสนเทศ
        </div>
    </div>
</div>

<section class="info-landing">
    <div class="container">
        <div class="info-command fade-in">
            <div>
                <span class="info-command-label">Information Workspace</span>
                <h2>ระบบข้อมูลและลิงก์สำคัญ</h2>
                <p>เข้าถึงระบบงาน เอกสาร และแหล่งข้อมูลของหน่วยงานได้จากเมนูเดียว พร้อมแสดงเอกสารทั้งหมดที่เผยแพร่ล่าสุด</p>
            </div>
            <div class="info-command-stats" aria-label="สรุปจำนวนข้อมูล">
                <span><strong><?= number_format($quickLinkCount) ?></strong> ระบบ</span>
                <span><strong><?= number_format($downloadCount) ?></strong> เอกสาร</span>
            </div>
        </div>

        <?php if (!empty($quickLinks)): ?>
        <div class="info-links-grid">
            <?php foreach ($quickLinks as $link): ?>
            <?php
                $quickLinkImage = getQuickLinkImageSrc($link['image_url'] ?? '');
                $useQuickLinkImage = quickLinkUsesImageIcon($link);
            ?>
            <a href="<?= e(resolveUrl($link['url'])) ?>" target="_blank" class="info-link-card fade-in">
                <span class="info-link-icon" style="--link-color: <?= e($link['color']) ?>;">
                    <?php if ($useQuickLinkImage): ?>
                    <img src="<?= e($quickLinkImage) ?>" alt="<?= e($link['title']) ?>" referrerpolicy="no-referrer">
                    <?php else: ?>
                    <i data-lucide="<?= e($link['icon'] ?: 'link') ?>" style="width:28px;height:28px"></i>
                    <?php endif; ?>
                </span>
                <span class="info-link-copy">
                    <strong><?= e($link['title']) ?></strong>
                    <small>เปิดระบบหรือแหล่งข้อมูล</small>
                </span>
                <i data-lucide="arrow-up-right" class="info-link-arrow" style="width:18px;height:18px"></i>
            </a>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="population-empty fade-in">
            <i data-lucide="link-2" style="width:54px;height:54px"></i>
            <h4>ยังไม่มีลิงก์สารสนเทศ</h4>
            <p>สามารถเพิ่มลิงก์ระบบต่าง ๆ ได้จากหลังบ้านในเมนูจัดการลิงก์ด่วน</p>
        </div>
        <?php endif; ?>
    </div>
</section>

<section class="info-documents-section">
    <div class="container">
        <div class="info-documents-head fade-in">
            <div>
                <span>Document Library</span>
                <h2>เอกสารและข้อมูลประกอบ</h2>
                <p>ไฟล์ดาวน์โหลดทั้งหมดที่เผยแพร่สำหรับการใช้งานระบบ งานบริการ และข้อมูลประกอบของหน่วยงาน</p>
            </div>
            <strong><?= number_format($downloadCount) ?> รายการ</strong>
        </div>

        <?php if (!empty($downloads)): ?>
        <div class="info-documents-list">
            <?php foreach ($downloads as $download): ?>
            <article class="info-document-row fade-in">
                <div class="info-document-icon">
                    <i data-lucide="<?= isValidDownloadExternalUrl($download['file_url'] ?? '') ? 'external-link' : 'file-text' ?>" style="width:24px;height:24px"></i>
                </div>
                <div class="info-document-main">
                    <div class="info-document-meta">
                        <span>
                            <i data-lucide="file-text" style="width:14px;height:14px"></i>
                            <?= e($download['file_type'] ?: 'เอกสาร') ?>
                        </span>
                        <span>
                            <i data-lucide="download" style="width:14px;height:14px"></i>
                            <?= number_format((int)($download['download_count'] ?? 0)) ?> ครั้ง
                        </span>
                    </div>
                    <h3><?= e($download['title']) ?></h3>
                    <p><?= e($download['description'] ?: 'เอกสารประกอบการใช้งานและข้อมูลหน่วยงาน') ?></p>
                </div>
                <a href="<?= e(getDownloadUrl($download)) ?>" class="info-document-action">
                    ดาวน์โหลด
                    <i data-lucide="arrow-right" style="width:16px;height:16px"></i>
                </a>
            </article>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="population-empty fade-in">
            <i data-lucide="folder-open" style="width:54px;height:54px"></i>
            <h4>ยังไม่มีเอกสารเผยแพร่</h4>
            <p>เพิ่มเอกสารดาวน์โหลดได้จากหลังบ้าน แล้วรายการจะมาแสดงที่หน้านี้อัตโนมัติ</p>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
