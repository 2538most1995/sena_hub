<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/smart_renderer.php';
require_once __DIR__ . '/includes/cms_visual_layout.php';

$slug = $_GET['slug'] ?? '';
$db = getDB();
$page = $smartPreviewForRoute['page'] ?? (is_string($slug) ? cmsGetPageBySlug($db, $slug) : null);
$smart = $smartPreviewForRoute ?? ($page && $page['status'] !== 'archived' ? smartRelease($db,$page) : null);

if (!$page || (!$smart && $page['status'] !== 'published')) {
    http_response_code(404);
    $pageTitle = 'ไม่พบหน้า';
    include __DIR__ . '/includes/header.php';
    ?>
    <div class="page-header">
        <div class="container">
            <h1>ไม่พบหน้า</h1>
            <div class="breadcrumb"><a href="<?= BASE_URL ?>/">หน้าแรก</a> / CMS</div>
        </div>
    </div>
    <section class="section-padding" style="background:#fff;">
        <div class="container">
            <div class="empty-state" style="max-width:720px;margin:0 auto;text-align:center;">
                <i data-lucide="file-warning" style="width:56px;height:56px;display:inline-block;color:var(--primary);margin-bottom:16px;"></i>
                <h2 style="margin-bottom:12px;">ไม่พบหน้าที่ต้องการ</h2>
                <p style="color:var(--text-secondary);margin-bottom:20px;">หน้านี้อาจยังไม่เผยแพร่ ถูกซ่อน หรือ URL ไม่ถูกต้อง</p>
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

if (empty($smartPreviewForRoute) && !empty($smart['document']['managedLayout'])) {
    $publicUrl = smartPublicUrl($page);
    if ($publicUrl !== cmsPublicPageUrl($page)) {
        header('Location: '.$publicUrl, true, 302);
        exit;
    }
}

$pageTitle = $smart['document']['theme']['seoTitle'] ?? '';
$pageTitle = $pageTitle ?: (string)$page['title'];
$pageDescription = truncateText(($smart['document']['theme']['description'] ?? '') ?: ($page['summary'] ?? ''), 155);
$smartStyles = $smart !== null;
$canvas = !empty($smartCanvas);
if ($smart) $smart['page'] = $page;

include __DIR__ . '/includes/header.php';
?>

<?php cmsVisualLayout($db,$smart,$canvas,static function () use ($db,$page,$smart,$canvas) { ?>
    <main <?= $canvas ? 'data-smart-canvas-output' : '' ?> class="cms-public-page cms-public-template-<?= e($page['template']) ?>" style="--cms-accent:<?= e($page['accent_color']) ?>;--cms-card-radius:<?= (int)$page['card_radius'] ?>px;">
        <?= $smart ? smartRender($db,$page,$smart['document'],$smart['legacy'],editing:$canvas,frozen:$smart['frozen'] ?? false) : cmsRenderPageHtml($db,$page,false) ?>
    </main>
<?php }); ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
