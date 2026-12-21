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
    $pageRobots = 'noindex, follow';
    include __DIR__ . '/includes/header.php';
    ?>
    <header class="public-page-heading">
        <div class="container">
            <nav class="breadcrumb" aria-label="เส้นทางนำทาง">
                <a href="<?= BASE_URL ?>/">หน้าแรก</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">ข้อมูลพื้นฐาน</span>
            </nav>
            <h1>ไม่พบข้อมูล</h1>
        </div>
    </header>

    <main class="section-padding" style="background:#fff;">
        <div class="container">
            <div class="empty-state" style="max-width:720px;margin:0 auto;text-align:center;">
                <i data-lucide="file-warning" style="width:56px;height:56px;display:inline-block;color:var(--primary);margin-bottom:16px;" aria-hidden="true"></i>
                <h2 style="margin-bottom:12px;">ไม่พบหน้าข้อมูลที่ต้องการ</h2>
                <p style="color:var(--text-secondary);margin-bottom:20px;">กรุณาเลือกหัวข้อจากเมนูข้อมูลพื้นฐาน หรือกลับไปยังหน้าแรกของเว็บไซต์</p>
                <a href="<?= BASE_URL ?>/" class="site-action site-action-primary">
                    <i data-lucide="arrow-left" aria-hidden="true"></i> กลับหน้าแรก
                </a>
            </div>
        </div>
    </main>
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
$pageCanonical = absoluteUrl(BASE_URL . '/basic_page.php?slug=' . rawurlencode((string)$page['slug']));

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

    <?php if (!$canvas):
        $basicSiblings = [
            'history' => ['ประวัติความเป็นมา', 'landmark'],
            'vision-mission-philosophy' => ['วิสัยทัศน์ / พันธกิจ / ปรัชญา', 'compass'],
            'organization-structure' => ['โครงสร้างองค์กร', 'network'],
            'authority' => ['อำนาจหน้าที่', 'scale'],
            'personnel' => ['ทำเนียบบุคลากร', 'users'],
        ];
    ?>
    <div class="container" style="padding-bottom:44px;">
        <nav class="basic-sibling-wrap" aria-label="หัวข้อข้อมูลพื้นฐานอื่นของหน่วยงาน">
            <h2>ข้อมูลพื้นฐานของ สกร.ระดับอำเภอเสนา</h2>
            <div class="basic-sibling-nav">
                <?php foreach ($basicSiblings as $sibSlug => [$sibLabel, $sibIcon]):
                    $isCurrent = $page['slug'] === $sibSlug;
                ?>
                <a
                    href="<?= BASE_URL ?>/basic_page.php?slug=<?= e($sibSlug) ?>"
                    class="sena-pill<?= $isCurrent ? ' is-active' : '' ?>"
                    <?= $isCurrent ? 'aria-current="page"' : '' ?>
                >
                    <i data-lucide="<?= e($sibIcon) ?>" style="width:14px;height:14px" aria-hidden="true"></i>
                    <span><?= e($sibLabel) ?></span>
                </a>
                <?php endforeach; ?>
                <a href="<?= BASE_URL ?>/subdistricts.php" class="sena-pill">
                    <i data-lucide="map-pinned" style="width:14px;height:14px" aria-hidden="true"></i>
                    <span>ศกร. 17 ตำบล</span>
                </a>
                <a href="<?= BASE_URL ?>/about.php" class="sena-pill">
                    <i data-lucide="building-2" style="width:14px;height:14px" aria-hidden="true"></i>
                    <span>ภาพรวมหน่วยงาน</span>
                </a>
            </div>
        </nav>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
