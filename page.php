<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/smart_renderer.php';
require_once __DIR__ . '/includes/cms_visual_layout.php';

$slug = $_GET['slug'] ?? '';
$page = isset($smartCustomId) ? getCustomPageById($smartCustomId) : (is_string($slug) ? getCustomPageBySlug($slug,true) : null);
if ($page && empty($smartPreviewForRoute) && trim((string)($page['slug'] ?? '')) === 'ad-1') {
    $page = null;
}

if (!$page) {
    http_response_code(404);
    $pageTitle = 'ไม่พบหน้า';
    include __DIR__ . '/includes/header.php';
    ?>
    <div class="page-header">
        <div class="container">
            <h1>ไม่พบหน้า</h1>
            <div class="breadcrumb"><a href="<?= BASE_URL ?>/">หน้าแรก</a> / หน้าเว็บไซต์</div>
        </div>
    </div>
    <section class="section-padding" style="background:#fff;">
        <div class="container">
            <div class="empty-state" style="max-width:720px;margin:0 auto;text-align:center;">
                <i data-lucide="file-warning" style="width:56px;height:56px;display:inline-block;color:var(--primary);margin-bottom:16px;"></i>
                <h2 style="margin-bottom:12px;">ไม่พบหน้าที่ต้องการ</h2>
                <p style="color:var(--text-secondary);margin-bottom:20px;">หน้านี้อาจถูกซ่อน ลบ หรือ URL ไม่ถูกต้อง</p>
                <a href="<?= BASE_URL ?>/" class="hero-btn" style="display:inline-flex;">
                    <i data-lucide="arrow-left" style="width:18px;height:18px"></i> กลับหน้าแรก
                </a>
            </div>
        </div>
    </section>
    <?php
    include __DIR__ . '/includes/footer.php';
    exit;
}

$db = getDB();
$smartCustom = $smartPreviewForRoute ?? smartLegacyRelease($db,'custom:'.(int)$page['id']);
if (empty($smartPreviewForRoute) && empty($smartCustom['document']['managedLayout'])) $smartCustom = null;
$smartStyles = $smartCustom !== null;
$canvas = !empty($smartCanvas);
$pageTitle = ($smartCustom['document']['theme']['seoTitle'] ?? '') ?: (string)$page['title'];
$pageDescription = truncateText(($smartCustom['document']['theme']['description'] ?? '') ?: (string)($page['intro_text'] ?? ''),155);
$managedSections = empty($smartCustom['document']['managedLayout']) ? getHomepageSections(false,(int)$page['id']) : [];

include __DIR__ . '/includes/header.php';
?>

<div class="managed-page">
    <?php cmsVisualLayout($db,$smartCustom,$canvas,static function () use ($db,$page,$smartCustom,$managedSections,$canvas) { ?>
        <?php if (empty($smartCustom['document']['managedLayout'])): ?>
            <?php cmsRenderCustomCover(['title'=>$page['title'],'text'=>(string)($page['intro_text'] ?? '')]); ?>
        <?php endif; ?>
        <main class="homepage-main managed-page-main">
            <?php if ($smartCustom): ?>
                <div class="cms-managed-content" <?= $canvas ? 'data-smart-canvas-output' : '' ?>>
                    <?= smartRender($db,$smartCustom['page'],$smartCustom['document'],$smartCustom['legacy'],editing:$canvas,frozen:$smartCustom['frozen'] ?? false) ?>
                </div>
            <?php endif; ?>
            <?php foreach ($managedSections as $homepageSection): ?>
                <?php cmsRenderCustomSection($homepageSection); ?>
            <?php endforeach; ?>

            <?php if (!$smartCustom && empty($managedSections)): ?>
                <section class="section-padding" style="background:#fff;">
                    <div class="container">
                        <div class="empty-state" style="text-align:center;color:var(--text-muted);">
                            <i data-lucide="layout-template" style="width:54px;height:54px;display:inline-block;margin-bottom:14px;"></i>
                            <p>ยังไม่มี Main Content สำหรับหน้านี้</p>
                        </div>
                    </div>
                </section>
            <?php endif; ?>
        </main>
    <?php }); ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
