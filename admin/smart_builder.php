<?php
require_once __DIR__.'/../includes/functions.php';
require_once __DIR__.'/../includes/smart_renderer.php';
require_once __DIR__.'/../includes/smart_templates.php';
requireLogin();
$db = getDB();
$page = cmsGetPageForBuilder($db,$_GET);
if (!$page || $page['status'] === 'archived') {
    http_response_code(404);
    exit('ไม่พบหน้าที่แก้ไขได้');
}
$id = (int)$page['id'];
$isHomePage = $page['page_type'] === 'home';
$isSidebarBuilder = ($_GET['mode'] ?? '') === 'sidebar';
$builderUrl = cmsBuilderUrl($page);
$sidebarBuilderUrl = $builderUrl.'&mode=sidebar';
$row = smartAvailable($db) ? smartLoad($db,$id) : null;
$current = cmsGetSectionsByPageId($db,$id,true);
$legacy = $row ? smartDraftSections($db,$page,$row) : $current;
$legacyEdit = cmsBuilderUrl($page).'&view=sections';
$canPublish = ($_SESSION['admin_role'] ?? '') === 'admin';
$theme = smartSiteTypography(getSettings(),$isHomePage ? 'home' : 'other');
$ready = smartVisualReady($db);
$siteAreas = [
    'header'=>['ส่วนหัวเว็บไซต์','#navbar, .top-bar','admin/menus.php'],
    'banner'=>['แบนเนอร์ประชาสัมพันธ์','.home-banner-wrap','admin/banners.php'],
    'footer'=>['ส่วนท้ายเว็บไซต์','footer.footer','admin/cms_builder.php?slug=home&view=settings'],
];
if (!$isHomePage) $siteAreas = array_intersect_key($siteAreas,array_flip(['header','footer']));
$siteAreas = array_map(static fn($area) => [$area[0],$area[1],buildAppUrl($area[2])],$siteAreas);
$bootstrap = [
    'page'=>$id,'pageTitle'=>$page['title'],'registry'=>smartRegistry(),'theme'=>smartThemeFields(),
    'hasDraft'=>$row !== null,'canPublish'=>$canPublish,'csrf'=>getCsrfToken(),
    'endpoint'=>buildAppUrl('admin/api_smart_cms.php'),'preview'=>buildAppUrl('admin/smart_preview.php?id='.$id.'&canvas=1'),
    'previewCss'=>assetUrl('css/smart-document.css'),'previewNewsCss'=>assetUrl('css/home-news-layout.css'),
    'previewSiteCss'=>assetUrl('css/style.css'),'previewFontCss'=>assetUrl('css/smart-fonts/fonts.css'),
    'previewTheme'=>$theme,'previewFontStack'=>smartFontStack($theme['font']),
    'templates'=>smartBuilderTemplates(),'sidebarTemplates'=>smartSidebarTemplates(),'sidebarReferences'=>smartSidebarReferences(),
    'sidebarSuggested'=>smartSidebarSuggestedWidgets(),'sidebarMode'=>$isSidebarBuilder,
    'visualFields'=>smartVisualFields(),'siteAreas'=>$siteAreas,
    'legacyTitles'=>array_column($legacy,'title','id'),
    'legacyFields'=>array_map('smartLegacyFields',array_column($legacy,null,'id')),
];
$unlinked = $isHomePage && $row ? count(array_diff(array_column($current,'id'),array_column($legacy,'id'))) : 0;
header('Cache-Control: private, no-store');
?>
<!doctype html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($page['title']) ?> · SENA CMS</title>
    <?php $siteLogo = getSettings(['site_logo'])['site_logo'] ?? ''; ?>
    <?php if ($siteLogo): ?><link rel="icon" href="<?= e(assetUrl($siteLogo)) ?>"><?php endif; ?>
    <link rel="stylesheet" href="<?= e(assetUrl('css/smart-fonts/fonts.css')) ?>">
    <link rel="stylesheet" href="<?= e(assetUrl('admin/css/smart-builder.css')) ?>">
</head>
<body>
<main id="smart-builder" class="smart-builder<?= $isSidebarBuilder ? ' sb-sidebar-mode' : '' ?>" aria-label="<?= $isSidebarBuilder ? 'จัดการแถบข้าง' : 'ตัวแก้ไขหน้าเว็บไซต์' ?>">
    <header class="sb-heading">
        <div class="sb-brand">
            <a class="sb-mark" href="<?= e(buildAppUrl('admin/cms_pages.php')) ?>" title="กลับไปหน้ารายการเว็บไซต์" aria-label="กลับไปหน้ารายการเว็บไซต์">S</a>
            <div><strong><?= $isSidebarBuilder ? 'Sidebar Builder' : 'SENA CMS' ?></strong><h1><?= e($page['title']) ?></h1></div>
        </div>
        <div class="sb-devices" aria-label="ขนาดหน้าจอ">
            <button class="sb-button" data-device="desktop" aria-pressed="true">Desktop</button>
            <button class="sb-button" data-device="tablet" aria-pressed="false">Tablet</button>
            <button class="sb-button" data-device="mobile" aria-pressed="false">Mobile</button>
        </div>
        <div class="sb-top-actions">
            <div class="sb-undo">
                <button class="sb-button" data-action="undo" title="เลิกทำ (Ctrl/⌘ Z)" aria-label="เลิกทำ" disabled>↶</button>
                <button class="sb-button" data-action="redo" title="ทำซ้ำ (Ctrl/⌘ Shift Z)" aria-label="ทำซ้ำ" disabled>↷</button>
            </div>
            <button class="sb-button" data-action="draft-preview" disabled>พรีวิว</button>
            <button class="sb-button" data-action="checkpoint" disabled>บันทึกร่าง</button>
            <button class="sb-button sb-primary" data-action="workflow" disabled><?= $canPublish ? 'การเผยแพร่' : 'ส่งตรวจ' ?></button>
        </div>
    </header>
    <section id="sb-intro" <?= $ready ? 'hidden' : '' ?>>
        <?php if ($ready): ?>
        <h2>เริ่มแก้ไข<?= e($page['title']) ?></h2>
        <p>สร้างฉบับร่างจากโครงและเนื้อหาที่มีอยู่</p>
        <button type="button" class="sb-button sb-primary" data-action="import">สร้างฉบับร่าง</button>
        <?php else: ?>
        <h2>ต้องติดตั้งฐานข้อมูล Visual Builder</h2>
        <a class="sb-button" href="<?= e($legacyEdit) ?>">เปิดตัวแก้ไขเดิม</a>
        <?php endif; ?>
    </section>
    <div id="sb-workspace" class="sb-layout" hidden>
        <aside class="sb-pane sb-left" aria-label="โครงสร้างและคลังองค์ประกอบ">
            <header class="sb-pane-head"><h2><?= $isSidebarBuilder ? 'จัดการแถบข้าง' : 'โครงสร้างหน้า' ?></h2><button class="sb-button sb-icon" data-action="toggle-left" title="ยุบแผงโครงสร้าง" aria-label="ยุบแผงโครงสร้าง">‹</button></header>
            <nav class="sb-tabs" aria-label="แผงโครงสร้าง">
                <button data-panel="sidebar-templates" aria-pressed="<?= $isSidebarBuilder ? 'true' : 'false' ?>">เทมเพลต</button>
                <button data-panel="layers" aria-pressed="<?= $isSidebarBuilder ? 'false' : 'true' ?>">Layers</button>
                <button data-panel="blocks" aria-pressed="false">Blocks</button>
            </nav>
            <div class="sb-pane-body" id="sb-sidebar-templates-panel" <?= $isSidebarBuilder ? '' : 'hidden' ?>>
                <nav class="sb-region-nav sb-sidebar-library-nav" aria-label="ฝั่งของเทมเพลต">
                    <button type="button" data-template-side="left" aria-pressed="true">แถบข้างซ้าย</button>
                    <button type="button" data-template-side="right" aria-pressed="false">แถบข้างขวา</button>
                </nav>
                <div id="sb-sidebar-library"></div>
            </div>
            <div class="sb-pane-body" id="sb-layers-panel" <?= $isSidebarBuilder ? 'hidden' : '' ?>>
                <nav id="sb-region-nav" class="sb-region-nav" aria-label="พื้นที่จัดวางหน้าเว็บ" hidden>
                    <button type="button" data-region-focus="left" aria-label="เลือกแถบซ้ายและเทมเพลต">ซ้าย</button>
                    <button type="button" data-region-focus="main">กลาง</button>
                    <button type="button" data-region-focus="right" aria-label="เลือกแถบขวาและเทมเพลต">ขวา</button>
                </nav>
                <label class="sr-only" for="sb-layer-search">ค้นหาเลเยอร์</label>
                <input id="sb-layer-search" type="search" placeholder="ค้นหาเลเยอร์…">
                <div id="sb-tree"></div>
                <button id="sb-tree-end" class="sb-tree-end" type="button">วางองค์ประกอบท้ายหน้า</button>
            </div>
            <div class="sb-pane-body" id="sb-blocks-panel" hidden>
                <label class="sr-only" for="sb-search">ค้นหาองค์ประกอบ</label>
                <input id="sb-search" type="search" placeholder="ค้นหาองค์ประกอบ…">
                <label class="sb-check"><input id="sb-favorites-only" type="checkbox"> รายการโปรด</label>
                <div id="sb-library"></div>
                <div class="sb-library-section">
                    <label for="sb-template">เทมเพลตสำเร็จรูป</label>
                    <select id="sb-template">
                        <?php foreach ($bootstrap['templates'] as $key => $template): ?>
                        <option value="<?= e($key) ?>"><?= e($template['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="button" class="sb-button" data-action="template">ดูและเพิ่มเทมเพลต</button>
                </div>
                <div class="sb-library-section" id="sb-shared"></div>
            </div>
            <div class="sb-pane-footer">
                <button class="sb-button sb-add" data-action="blocks">＋ เพิ่มองค์ประกอบ</button>
                <a class="sb-editor-link" href="<?= e($isSidebarBuilder ? $builderUrl : $sidebarBuilderUrl) ?>"><?= $isSidebarBuilder ? 'เปิด Visual Builder' : 'เปิด Sidebar Builder' ?></a>
            </div>
        </aside>
        <div class="sb-resizer" id="sb-resize-left" role="separator" aria-label="ปรับความกว้างแผงโครงสร้าง" aria-orientation="vertical" tabindex="0"></div>
        <section class="sb-center" aria-label="พื้นที่แก้ไขหน้าเว็บ">
            <header class="sb-canvas-bar">
                <button class="sb-button sb-icon" data-action="toggle-left" title="แสดงหรือซ่อนโครงสร้าง" aria-label="แสดงหรือซ่อนโครงสร้าง">☰</button>
                <nav id="sb-breadcrumb" aria-label="ตำแหน่งที่เลือก"></nav>
                <div class="sb-canvas-actions">
                    <label for="sb-width" class="sb-measure"><input id="sb-width" aria-label="ความกว้างของหน้าจอ (พิกเซล)" type="number" min="280" max="2400" step="1" value="1440"> px</label>
                    <button class="sb-button sb-icon" data-action="zoom-out" aria-label="ย่อ">−</button>
                    <button class="sb-button" id="sb-fit" data-action="fit" title="พอดีกับพื้นที่" aria-label="ปรับให้พอดีกับพื้นที่">Fit</button>
                    <button class="sb-button sb-icon" data-action="zoom-in" aria-label="ขยาย">＋</button>
                    <button class="sb-button sb-icon" data-action="focus" title="โหมดโฟกัส" aria-label="โหมดโฟกัส" aria-pressed="false">⛶</button>
                    <button class="sb-button sb-icon" data-action="toggle-right" title="แสดงหรือซ่อนการตั้งค่า" aria-label="แสดงหรือซ่อนการตั้งค่า">☷</button>
                </div>
            </header>
            <aside class="sb-sidebar-preview" id="sb-sidebar-preview" aria-label="พรีวิวเทมเพลตแถบข้าง" hidden>
                <div>
                    <strong id="sb-sidebar-preview-label"></strong>
                    <p id="sb-sidebar-preview-status" role="status"></p>
                </div>
                <button type="button" class="sb-button" data-action="exit-sidebar-preview">ออกจากพรีวิว</button>
                <button type="button" class="sb-button" data-action="apply-sidebar-style" hidden>ใช้เฉพาะรูปแบบ</button>
                <button type="button" class="sb-button sb-primary" data-action="apply-sidebar-preview">เลือกใช้งาน</button>
            </aside>
            <div class="sb-canvas" id="sb-canvas"><div id="sb-viewport"><iframe id="sb-preview" title="หน้าเว็บไซต์ในตัวแก้ไข"></iframe></div></div>
        </section>
        <div class="sb-resizer" id="sb-resize-right" role="separator" aria-label="ปรับความกว้างแผงตั้งค่า" aria-orientation="vertical" tabindex="0"></div>
        <aside class="sb-pane sb-right" aria-label="การตั้งค่าองค์ประกอบ">
            <header class="sb-pane-head"><div><h2 id="sb-inspector-heading">ตั้งค่าหน้า</h2><p id="sb-inspector-type"></p></div><button class="sb-button sb-icon" data-action="toggle-right" title="ยุบแผงตั้งค่า" aria-label="ยุบแผงตั้งค่า">›</button></header>
            <nav class="sb-tabs" aria-label="หมวดการตั้งค่า">
                <?php foreach (['content'=>'เนื้อหา','layout'=>'จัดวาง','style'=>'รูปแบบ','advanced'=>'ขั้นสูง'] as $tab=>$label): ?>
                    <button data-inspector="<?= e($tab) ?>" aria-pressed="<?= $tab === 'content' ? 'true' : 'false' ?>"><?= e($label) ?></button>
                <?php endforeach; ?>
            </nav>
            <div class="sb-pane-body" id="sb-inspector"></div>
        </aside>
    </div>
    <footer class="sb-statusbar"><p id="sb-status" role="status" aria-live="polite"><?= $ready ? 'กำลังโหลดหน้า' : 'รอติดตั้งฐานข้อมูล Visual Builder' ?></p><span id="sb-stage"></span></footer>
    <dialog id="sb-workflow" aria-labelledby="sb-workflow-title">
        <header><h2 id="sb-workflow-title">ประวัติและการเผยแพร่</h2><form method="dialog"><button class="sb-button">ปิด</button></form></header>
        <p id="sb-workflow-state"></p>
        <p id="sb-workflow-notice" role="status"></p>
        <div class="sb-workflow-actions">
            <button class="sb-button" data-action="review">ส่งตรวจ</button>
            <?php if ($canPublish): ?>
                <button class="sb-button" data-action="approve">อนุมัติ</button>
                <button class="sb-button sb-primary" data-action="release">เผยแพร่</button>
                <label class="sb-field">เวลาเริ่มเผยแพร่ (เวลาไทย)<input type="datetime-local" id="sb-start"></label>
                <label class="sb-field">เวลาสิ้นสุด (ถ้ามี)<input type="datetime-local" id="sb-end"></label>
                <button class="sb-button" data-action="disable">กลับไปใช้หน้าเดิม</button>
            <?php endif; ?>
        </div>
        <nav class="sb-workflow-links" aria-label="หน้าจัดการที่เกี่ยวข้อง">
            <a href="<?= e(smartPublicUrl($page)) ?>" target="_blank" rel="noopener">เปิดหน้าเว็บจริง</a>
            <a href="<?= e($legacyEdit) ?>" target="_blank" rel="noopener">ข้อมูล CMS เดิม</a>
            <a href="<?= e(buildAppUrl('admin/cms_media.php')) ?>" target="_blank" rel="noopener">คลังสื่อ</a>
            <?php if ($isHomePage): ?><a href="<?= e(buildAppUrl('admin/cms_builder.php?slug=home&view=settings')) ?>" target="_blank" rel="noopener">ตั้งค่าหน้าแรก</a><?php endif; ?>
        </nav>
        <?php if ($unlinked): ?><button type="button" class="sb-button" data-action="sync_sections">นำเข้าส่วนใหม่จากหน้าเดิม (<?= $unlinked ?>)</button><?php endif; ?>
        <h3>ประวัติเวอร์ชัน</h3><div id="sb-history"></div>
    </dialog>
    <dialog id="sb-layout-editor" aria-labelledby="sb-layout-title">
        <header><h2 id="sb-layout-title"></h2><form method="dialog"><button class="sb-button">ปิด</button></form></header>
        <div id="sb-layout-stage"></div><div id="sb-layout-tools"></div>
        <button id="sb-layout-apply" class="sb-button sb-primary" type="button">ใช้กับฉบับร่าง</button>
    </dialog>
    <dialog id="sb-component-preview" aria-labelledby="sb-component-name">
        <header><h2 id="sb-component-name"></h2><form method="dialog"><button class="sb-button">ปิด</button></form></header>
        <p class="sb-hint" id="sb-sample-description" hidden></p>
        <p id="sb-component-status" role="status"></p>
        <iframe id="sb-component-frame" sandbox="allow-same-origin" title="ตัวอย่างองค์ประกอบ"></iframe>
        <div id="sb-template-footer" class="sb-template-footer" hidden>
            <button type="button" class="sb-button sb-primary" id="sb-template-insert" data-action="insert-template" disabled>เพิ่มในฉบับร่าง</button>
        </div>
    </dialog>
</main>
<?php if ($ready): ?>
<script type="application/json" id="sb-bootstrap"><?= json_encode($bootstrap,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_QUOT|JSON_HEX_APOS|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR) ?></script>
<script type="module" src="<?= e(assetUrl('admin/js/builder.js')) ?>"></script>
<?php endif; ?>
</body>
</html>
