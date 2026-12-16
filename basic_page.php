<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/smart_renderer.php';
require_once __DIR__ . '/includes/cms_visual_layout.php';

$slug = $smartBasicSlug ?? ($_GET['slug'] ?? 'history');
$slug = is_string($slug) ? $slug : '';
$page = cmsBasicPageMetadata($slug);
if (empty($smartPreviewForRoute) && empty($page['is_active'])) $page = null;

if (!$page) {
    http_response_code(404);
    $pageTitle = 'ไม่พบข้อมูล';
    include __DIR__ . '/includes/header.php';
    ?>
    <div class="page-header">
        <div class="container">
            <h1>ไม่พบข้อมูล</h1>
            <div class="breadcrumb">
                <a href="<?= BASE_URL ?>/">หน้าแรก</a> / ข้อมูลพื้นฐาน
            </div>
        </div>
    </div>

    <section class="section-padding" style="background:#fff;">
        <div class="container">
            <div class="empty-state" style="max-width:720px;margin:0 auto;text-align:center;">
                <i data-lucide="file-warning" style="width:56px;height:56px;display:inline-block;color:var(--primary);margin-bottom:16px;"></i>
                <h2 style="margin-bottom:12px;">ไม่พบหน้าข้อมูลที่ต้องการ</h2>
                <p style="color:var(--text-secondary);margin-bottom:20px;">กรุณาเลือกหัวข้อจากเมนูข้อมูลพื้นฐาน หรือกลับไปยังหน้าแรกของเว็บไซต์</p>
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
$smartBasic = $smartPreviewForRoute ?? smartLegacyRelease($db,'basic:'.$page['slug']);
$smartStyles = $smartBasic !== null;
$canvas = !empty($smartCanvas);
$loadPortraitsStyles = $page['slug'] === 'personnel';
$loadThaiSerifFont = $page['slug'] === 'personnel';
$pageTitle = ($smartBasic['document']['theme']['seoTitle'] ?? '') ?: (
    $page['slug'] === 'history'
        ? 'ประวัติความเป็นมา · ตำนานบ้านแพน · หลวงพ่อปาน วัดบางนมโค'
        : ($page['slug'] === 'personnel' ? 'ข้อมูลบุคลากรและผังโครงสร้างบุคลากร' : $page['menu_title'])
);
$pageDescription = $page['slug'] === 'history'
    ? 'ประวัติความเป็นมาห้องสมุดประชาชน เฉลิมราชกุมารี และ สกร.ระดับอำเภอเสนา ตำนานบ้านแพน คลองเจ้าเจ็ด หลวงพ่อปาน วัดบางนมโค และประวัติอำเภอเสนา พร้อมภาพประกอบประวัติศาสตร์'
    : ($page['slug'] === 'personnel'
        ? 'ทำเนียบและผังโครงสร้างบุคลากร สกร.ระดับอำเภอเสนา ครบทั้งผู้บริหาร ข้าราชการ ครูศูนย์การเรียนรู้ บรรณารักษ์ และเจ้าหน้าที่ พร้อมตำบลและกลุ่มเรียนที่รับผิดชอบ'
        : truncateText(($smartBasic['document']['theme']['description'] ?? '') ?: ($page['intro_text'] ?: strip_tags($page['content'] ?? '')), 155));

include __DIR__ . '/includes/header.php';
?>

<div class="basic-info-page basic-theme-<?= e($page['theme']) ?> basic-media-ratio-<?= e($page['media_ratio']) ?>" style="--basic-accent:<?= e($page['accent_color']) ?>;--basic-card-radius:<?= (int)$page['card_radius'] ?>px;">
    <?php cmsVisualLayout($db,$smartBasic,$canvas,static function () use ($db,$page,$smartBasic,$canvas) { ?>
        <?php if (empty($smartBasic['document']['managedLayout'])): ?>
            <?php if ($page['slug'] === 'history' && !$canvas): ?>
                <?php include __DIR__ . '/includes/sena_history_showcase.php'; ?>
            <?php elseif ($page['slug'] === 'personnel' && !$canvas): ?>
                <?php include __DIR__ . '/includes/sena_personnel_showcase.php'; ?>
            <?php else: ?>
                <?php cmsRenderBasicPart('basic_cover',[
                    'kicker'=>$page['hero_kicker'],'title'=>$page['page_title'],'text'=>$page['intro_text'],
                ],$page,'original'); ?>
                <section class="basic-info-content" id="basic-info-detail">
                    <div class="container basic-info-workspace">
                        <main class="basic-info-main">
                            <?php if ($smartBasic): ?>
                                <div class="cms-public-page" <?= $canvas ? 'data-smart-canvas-output' : '' ?>>
                                    <?= smartRender($db,$smartBasic['page'],$smartBasic['document'],$smartBasic['legacy'],editing:$canvas,frozen:$smartBasic['frozen'] ?? false) ?>
                                </div>
                            <?php endif; ?>
                            <?php
                            cmsRenderBasicPart('basic_image',['image'=>$page['hero_image'],'alt'=>$page['page_title']],$page,'original');
                            $summary = trim(strip_tags(html_entity_decode((string)$page['summary_text'],ENT_QUOTES | ENT_HTML5,'UTF-8')));
                            cmsRenderBasicPart('basic_summary',['title'=>$page['summary_title'],'text'=>$summary],$page,'original');
                            cmsRenderBasicPart('basic_highlights',['items'=>implode("\n",$page['highlights'])],$page,'original');
                            cmsRenderBasicPart('basic_article',['text'=>$page['content']],$page,'original');
                            ?>
                        </main>
                    </div>
                </section>
            <?php endif; ?>
        <?php else: ?>
            <main class="cms-managed-content" id="basic-info-detail" <?= $canvas ? 'data-smart-canvas-output' : '' ?>>
                <?= smartRender($db,$smartBasic['page'],$smartBasic['document'],$smartBasic['legacy'],editing:$canvas,frozen:$smartBasic['frozen'] ?? false) ?>
            </main>
        <?php endif; ?>
    <?php }); ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
