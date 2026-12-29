<?php
/**
 * หน้าสารสนเทศ
 */
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/sena_official_docs_library.php';

$pageTitle = 'สารสนเทศ';
$pageDescription = 'ระบบสารสนเทศ ลิงก์บริการดิจิทัล และเอกสารเผยแพร่ล่าสุดของศูนย์ส่งเสริมการเรียนรู้ระดับอำเภอเสนา';
$pageCanonical = absoluteUrl(BASE_URL . '/information.php');
ensureDownloadsCoverColumn(getDB());
$quickLinks = getQuickLinks();
$downloads = getAllDownloads();
$downloadCount = count($downloads);
$recentDownloads = array_slice($downloads, 0, 8);
$quickLinkCount = count($quickLinks);

include __DIR__ . '/includes/header.php';
?>

<header class="public-page-heading">
    <div class="container">
        <nav class="breadcrumb" aria-label="เส้นทางนำทาง">
            <a href="<?= BASE_URL ?>/">หน้าแรก</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">สารสนเทศ</span>
        </nav>
        <h1>ระบบสารสนเทศและข้อมูลสถานศึกษา</h1>
        <p><?= e($pageDescription) ?></p>
        <div class="sena-pill-bar" style="margin-top:14px;margin-bottom:0;">
            <a href="<?= BASE_URL ?>/downloads.php" class="sena-pill is-active">
                <i data-lucide="folder-down" aria-hidden="true"></i>
                <span>คลังเอกสารทั้งหมด</span>
                <span class="pill-count">(<?= number_format($downloadCount) ?>)</span>
            </a>
            <a href="<?= BASE_URL ?>/population_stats.php" class="sena-pill">
                <i data-lucide="bar-chart-3" aria-hidden="true"></i>
                <span>สถิติประชากร อ.เสนา</span>
            </a>
            <a href="<?= BASE_URL ?>/hub/" class="sena-pill is-emerald">
                <i data-lucide="layout-grid" aria-hidden="true"></i>
                <span>SENA Digital Hub</span>
                <i data-lucide="arrow-right" aria-hidden="true"></i>
            </a>
        </div>
    </div>
</header>

<main>
<section class="info-landing">
    <div class="container">
        <div class="info-command">
            <div>
                <span class="info-command-label">Information Workspace</span>
                <h2>ระบบข้อมูลและลิงก์สำคัญ</h2>
                <p>เข้าถึงระบบงานดิจิทัล ฐานข้อมูล สกร. และเอกสารประกอบสำคัญได้จากจุดเดียว</p>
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
            <a href="<?= e(resolveUrl($link['url'])) ?>" target="_blank" rel="noopener noreferrer" class="info-link-card">
                <span class="info-link-icon" style="--link-color: <?= e($link['color']) ?>;">
                    <?php if ($useQuickLinkImage): ?>
                    <img src="<?= e($quickLinkImage) ?>" alt="<?= e($link['title']) ?>" loading="lazy" decoding="async" referrerpolicy="no-referrer">
                    <?php else: ?>
                    <i data-lucide="<?= e($link['icon'] ?: 'link') ?>" style="width:28px;height:28px" aria-hidden="true"></i>
                    <?php endif; ?>
                </span>
                <span class="info-link-copy">
                    <strong><?= e($link['title']) ?></strong>
                    <small>เปิดระบบหรือแหล่งข้อมูล</small>
                </span>
                <i data-lucide="arrow-up-right" class="info-link-arrow" style="width:18px;height:18px" aria-hidden="true"></i>
            </a>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="population-empty">
            <i data-lucide="link-2" style="width:54px;height:54px" aria-hidden="true"></i>
            <h3>ยังไม่มีลิงก์สารสนเทศ</h3>
            <p>สามารถเพิ่มลิงก์ระบบต่าง ๆ ได้จากหลังบ้านในเมนูจัดการลิงก์ด่วน</p>
        </div>
        <?php endif; ?>
    </div>
</section>

<section class="info-documents-section">
    <div class="container">
        <div class="info-documents-head">
            <div>
                <span>Document Library</span>
                <h2>เอกสารและข้อมูลประกอบล่าสุด</h2>
                <p>แสดง <?= number_format(count($recentDownloads)) ?> รายการล่าสุดจากคลังเอกสารทั้งหมด <?= number_format($downloadCount) ?> รายการ</p>
            </div>
            <a href="<?= BASE_URL ?>/downloads.php" class="site-action site-action-primary">
                <span>ดูคลังเอกสารทั้งหมด (<?= number_format($downloadCount) ?>)</span>
                <i data-lucide="arrow-right" aria-hidden="true"></i>
            </a>
        </div>

        <?php if (!empty($recentDownloads)): ?>
        <div class="info-documents-list">
            <?php foreach ($recentDownloads as $download):
                $docUrl = getDownloadUrl($download);
                $extUrl = trim((string)($download['file_url'] ?? ''));
                $isExternal = isValidDownloadExternalUrl($extUrl);
                $isLocalPdf = !empty($download['file_path']) && str_ends_with(strtolower((string)$download['file_path']), '.pdf')
                    && resolveStoredUploadPath((string)$download['file_path']) !== null;
                $previewUrl = $isLocalPdf
                    ? BASE_URL . '/' . ltrim((string)$download['file_path'], '/')
                    : ($isExternal ? senaDocumentEmbedPreviewUrl($extUrl) : '');
                $resolvedCover = senaResolveDocumentCoverUrls($download, 220, 1200);
                $coverThumb = $resolvedCover['thumb'];
                $coverLarge = $resolvedCover['large'];
                $fileTypeBadge = strtoupper(trim((string)($download['file_type'] ?? 'PDF'))) ?: 'PDF';
                $catLabel = trim((string)($download['doc_category'] ?? '')) ?: 'เอกสารหน่วยงาน';
                $displayTitle = trim((string)preg_replace('/\s*\(COURSE_\d+_\d+\)\s*/u', ' ', (string)$download['title'])) ?: (string)$download['title'];
            ?>
            <article class="info-document-row">
                <?php if ($coverThumb !== ''): ?>
                    <button
                        type="button"
                        class="doc-cover-thumb"
                        data-media-preview
                        data-media-mode="image"
                        data-media-title="<?= e($displayTitle) ?>"
                        data-media-embed="<?= e($coverLarge) ?>"
                        data-media-doc-embed="<?= e($previewUrl) ?>"
                        data-media-open="<?= e($docUrl) ?>"
                        data-media-label="ภาพปกเอกสาร · <?= e($catLabel) ?>"
                        title="คลิกดูภาพปกขนาดใหญ่"
                        aria-label="ดูภาพปก: <?= e($displayTitle) ?>"
                    >
                        <img src="<?= e($coverThumb) ?>" width="56" height="74" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer" data-doc-cover-img>
                        <span class="doc-cover-fallback" aria-hidden="true"><?= e($fileTypeBadge) ?></span>
                        <span class="doc-cover-badge" aria-hidden="true"><?= e($fileTypeBadge) ?></span>
                    </button>
                <?php else: ?>
                    <div class="info-document-icon">
                        <i data-lucide="<?= $isExternal ? 'external-link' : 'file-text' ?>" style="width:24px;height:24px" aria-hidden="true"></i>
                    </div>
                <?php endif; ?>
                <div class="info-document-main">
                    <div class="info-document-meta">
                        <span><?= e($catLabel) ?></span>
                        <span>
                            <i data-lucide="file-text" style="width:14px;height:14px" aria-hidden="true"></i>
                            <?= e($fileTypeBadge) ?>
                        </span>
                        <?php if (!empty($download['created_at'])): ?>
                        <span>
                            <i data-lucide="calendar" style="width:14px;height:14px" aria-hidden="true"></i>
                            <?= e(thaiDateShort((string)$download['created_at'])) ?>
                        </span>
                        <?php endif; ?>
                        <?php if (!empty($download['file_size'])): ?>
                        <span><?= e($download['file_size']) ?></span>
                        <?php endif; ?>
                    </div>
                    <h3><?= e($displayTitle) ?></h3>
                    <p><?= e(truncateText((string)($download['description'] ?: 'เอกสารประกอบการใช้งานและข้อมูลหน่วยงาน'), 150)) ?></p>
                </div>
                <div class="proc-item-action" style="flex-shrink:0;">
                    <?php if ($previewUrl !== ''): ?>
                    <button
                        type="button"
                        class="proc-doc-btn"
                        data-media-preview
                        data-media-title="<?= e($download['title']) ?>"
                        data-media-embed="<?= e($previewUrl) ?>"
                        data-media-open="<?= e($docUrl) ?>"
                        data-media-mode="doc"
                        data-media-label="<?= e($catLabel) ?> (<?= e($fileTypeBadge) ?>)"
                    >
                        <i data-lucide="eye" style="width:14px;height:14px" aria-hidden="true"></i>
                        <span>เปิดอ่าน</span>
                    </button>
                    <?php endif; ?>
                    <a href="<?= e($docUrl) ?>" class="proc-doc-btn<?= $previewUrl !== '' ? ' is-secondary' : '' ?>"<?= $isExternal ? ' target="_blank" rel="noopener noreferrer"' : '' ?>>
                        <i data-lucide="<?= $isExternal ? 'external-link' : 'download' ?>" style="width:14px;height:14px" aria-hidden="true"></i>
                        <span><?= $isExternal ? 'เปิดเอกสาร' : 'ดาวน์โหลด' ?></span>
                    </a>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        <?php if ($downloadCount > count($recentDownloads)): ?>
        <div style="margin-top:24px;text-align:center;">
            <a href="<?= BASE_URL ?>/downloads.php" class="site-action site-action-primary">
                <i data-lucide="folder-search" aria-hidden="true"></i>
                <span>ค้นหาและเปิดดูเอกสารทั้งหมด <?= number_format($downloadCount) ?> รายการ</span>
                <i data-lucide="arrow-right" aria-hidden="true"></i>
            </a>
        </div>
        <?php endif; ?>
        <?php else: ?>
        <div class="population-empty">
            <i data-lucide="folder-open" style="width:54px;height:54px" aria-hidden="true"></i>
            <h3>ยังไม่มีเอกสารเผยแพร่</h3>
            <p>เพิ่มเอกสารดาวน์โหลดได้จากหลังบ้าน แล้วรายการจะมาแสดงที่หน้านี้อัตโนมัติ</p>
        </div>
        <?php endif; ?>
    </div>
</section>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
