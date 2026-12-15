<?php
/**
 * Admin - CMS Builder
 */
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$view = $_GET['view'] ?? (isset($_GET['section_id'], $_GET['id']) || isset($_GET['block_id']) ? 'sections' : 'visual');
if ($view === 'layout' || $view === 'visual') {
    require __DIR__ . '/smart_builder.php';
    return;
}
if ($view === 'settings') {
    require __DIR__ . '/smart_settings.php';
    return;
}
require_once __DIR__ . '/../includes/smart_documents.php';
$adminTitle = 'แก้ไขหน้าเว็บไซต์';
$db = getDB();
$page = cmsGetPageForBuilder($db, $_GET);

if (!$page) {
    $pageId = cmsCreatePage($db, [
        'title' => 'หน้าใหม่',
        'slug' => 'new-page',
        'page_type' => 'custom',
        'status' => 'draft',
    ]);
    header('Location: ' . BASE_URL . '/admin/cms_builder.php?id=' . $pageId);
    exit;
}
$isHomePage = $page['page_type'] === 'home';
$homeAdvancedPublished = $isHomePage && smartRelease($db,$page) !== null;
if ($isHomePage) {
    $adminTitle = 'แก้ไขหน้าแรก';
    $homeWorkspaceTab = 'sections';
}
$isPersonnelPage = $page['slug'] === 'personnel';

$sections = cmsGetSectionsByPageId($db, (int)$page['id'], true);
$selectedSectionId = (int)($_GET['section_id'] ?? ($sections[0]['id'] ?? 0));
$selectedSection = $selectedSectionId ? cmsGetSectionById($db, $selectedSectionId) : null;
if ($selectedSection && (int)$selectedSection['page_id'] !== (int)$page['id']) {
    $selectedSection = null;
    $selectedSectionId = 0;
}
if (!$selectedSection && !empty($sections)) {
    $selectedSection = $sections[0];
    $selectedSectionId = (int)$selectedSection['id'];
}
$selectedBlockId = (int)($_GET['block_id'] ?? 0);
$selectedBlock = $selectedBlockId ? cmsGetBlockById($db, $selectedBlockId) : null;
if ($selectedBlock && (!$selectedSection || (int)$selectedBlock['section_id'] !== (int)$selectedSection['id'])) {
    $selectedBlock = null;
    $selectedBlockId = 0;
}
$sectionTypes = cmsGetSectionTypeOptions();
$pageTypes = cmsGetPageTypeOptions();
$mediaAssets = cmsGetMediaAssets($db);
$mediaFolders = cmsGetMediaFolders($db);
$renderCmsImagePickerField = function ($name, $value, $label = 'Image URL', $guidance = '') {
    $value = trim((string)$value);
    ?>
    <label class="cms-image-field">
        <span><?= e($label) ?></span>
        <div class="cms-image-input-row">
            <input type="text" name="<?= e($name) ?>" class="form-control" value="<?= e($value) ?>" placeholder="uploads/cms/image.jpg" data-cms-image-input>
            <button type="button" class="btn btn-sm btn-outline" data-cms-open-image-picker>
                <i data-lucide="images" style="width:14px;height:14px"></i> เลือกรูป
            </button>
            <button type="button" class="btn btn-sm btn-outline" data-cms-upload-image-trigger>
                <i data-lucide="upload" style="width:14px;height:14px"></i> อัปโหลด
            </button>
        </div>
        <div class="cms-image-field-preview" data-cms-image-preview>
            <?php if ($value !== ''): ?>
                <img src="<?= e(normalizeRichContentUrl($value)) ?>" alt="">
            <?php else: ?>
                <span>ยังไม่ได้เลือกรูป</span>
            <?php endif; ?>
        </div>
        <?php if ($guidance !== ''): ?>
            <small><?= e($guidance) ?></small>
        <?php endif; ?>
    </label>
    <?php
};
$previewSections = $selectedSection ? [$selectedSection] : [];
$previewHtml = cmsRenderSectionsHtml($page, $previewSections, true);
$selectedSectionTypeLabel = $selectedSection ? ($sectionTypes[$selectedSection['section_type']]['label'] ?? $selectedSection['section_type']) : '';
$builderSettings = getSettings(['google_calendar_embed_url']);
$builderStats = [
    'news' => 0,
    'menus' => 0,
    'downloads' => 0,
];
try {
    $builderStats['news'] = (int)$db->query("SELECT COUNT(*) FROM news WHERE is_active = 1")->fetchColumn();
    $builderStats['menus'] = (int)$db->query("SELECT COUNT(*) FROM menus WHERE is_active = 1")->fetchColumn();
    $builderStats['downloads'] = (int)$db->query("SELECT COUNT(*) FROM downloads WHERE is_active = 1")->fetchColumn();
} catch (Throwable $e) {}

include __DIR__ . '/includes/admin_header.php';
include __DIR__ . '/includes/admin_sidebar.php';
?>

<?php if ($isHomePage): ?>
    <?php include __DIR__ . '/includes/home_workspace_nav.php'; ?>
    <?php if ($homeAdvancedPublished): ?>
        <div class="alert home-workspace-status">
            หน้าแรกกำลังใช้เวอร์ชันที่เผยแพร่จาก Visual Builder เปิด Visual Builder เพื่อส่งตรวจและเผยแพร่การแก้ไข
        </div>
    <?php endif; ?>
<?php endif; ?>
<div class="cms-builder-shell" data-cms-builder>
    <header class="cms-builder-topbar">
        <div class="cms-builder-topbar-main">
            <a href="<?= BASE_URL ?>/admin/cms_pages.php" class="btn btn-sm btn-outline"><i data-lucide="arrow-left" style="width:16px;height:16px"></i> กลับ</a>
            <div>
                <span><?= e($pageTypes[$page['page_type']]['label'] ?? 'CMS Page') ?></span>
                <h1><?= e($page['title']) ?></h1>
            </div>
        </div>
        <div class="cms-builder-topbar-actions">
            <a href="<?= e(cmsPublicPageUrl($page)) ?>" class="btn btn-outline" target="_blank"><i data-lucide="eye" style="width:17px;height:17px"></i> Preview</a>
            <?php if ($homeAdvancedPublished): ?>
                <a class="btn btn-primary" href="<?= e($homeWorkspaceUrl . '&view=layout') ?>">จัดการฉบับเผยแพร่</a>
            <?php else: ?>
                <form data-cms-api-form action="api_cms.php" method="POST">
                    <input type="hidden" name="action" value="publish_page">
                    <input type="hidden" name="page_id" value="<?= (int)$page['id'] ?>">
                    <button type="submit" class="btn btn-primary"><i data-lucide="send" style="width:17px;height:17px"></i> เผยแพร่</button>
                </form>
            <?php endif; ?>
        </div>
    </header>

    <div class="cms-builder-grid">
        <aside class="cms-builder-sidebar">
            <section class="cms-panel">
                <div class="cms-panel-head">
                    <div>
                        <span>Sections</span>
                        <h2>โครงสร้างหน้า</h2>
                    </div>
                    <button type="button" class="btn btn-sm btn-primary" data-cms-open-modal="add-section"><i data-lucide="plus" style="width:15px;height:15px"></i></button>
                </div>
                <div class="cms-section-nav">
                    <?php $sectionCount = count($sections); ?>
                    <?php foreach ($sections as $index => $section): ?>
                        <article class="cms-section-nav-item <?= (int)$section['id'] === $selectedSectionId ? 'active' : '' ?>">
                            <a href="<?= BASE_URL ?>/admin/cms_builder.php?id=<?= (int)$page['id'] ?>&section_id=<?= (int)$section['id'] ?>" class="cms-section-nav-link">
                                <span class="drag-handle"><i data-lucide="grip-vertical"></i></span>
                                <i data-lucide="<?= e($section['icon'] ?: ($sectionTypes[$section['section_type']]['icon'] ?? 'layout-template')) ?>"></i>
                                <span>
                                    <strong><?= e($section['title'] ?: ($sectionTypes[$section['section_type']]['label'] ?? 'Section')) ?></strong>
                                    <small><?= e($sectionTypes[$section['section_type']]['label'] ?? $section['section_type']) ?></small>
                                </span>
                                <?php if (empty($section['is_active'])): ?><em>ซ่อน</em><?php endif; ?>
                            </a>
                            <div class="cms-inline-actions" aria-label="จัดการ Section">
                                <form data-cms-api-form action="api_cms.php" method="POST">
                                    <input type="hidden" name="action" value="move_section">
                                    <input type="hidden" name="section_id" value="<?= (int)$section['id'] ?>">
                                    <input type="hidden" name="direction" value="up">
                                    <button type="submit" class="cms-icon-button" title="เลื่อนขึ้น" <?= $index === 0 ? 'disabled' : '' ?>><i data-lucide="chevron-up"></i></button>
                                </form>
                                <form data-cms-api-form action="api_cms.php" method="POST">
                                    <input type="hidden" name="action" value="move_section">
                                    <input type="hidden" name="section_id" value="<?= (int)$section['id'] ?>">
                                    <input type="hidden" name="direction" value="down">
                                    <button type="submit" class="cms-icon-button" title="เลื่อนลง" <?= $index >= $sectionCount - 1 ? 'disabled' : '' ?>><i data-lucide="chevron-down"></i></button>
                                </form>
                                <form data-cms-api-form action="api_cms.php" method="POST">
                                    <input type="hidden" name="action" value="duplicate_section">
                                    <input type="hidden" name="section_id" value="<?= (int)$section['id'] ?>">
                                    <button type="submit" class="cms-icon-button" title="คัดลอก"><i data-lucide="copy"></i></button>
                                </form>
                                <form data-cms-api-form data-cms-confirm="ลบ Section นี้?" action="api_cms.php" method="POST">
                                    <input type="hidden" name="action" value="delete_section">
                                    <input type="hidden" name="section_id" value="<?= (int)$section['id'] ?>">
                                    <button type="submit" class="cms-icon-button danger" title="ลบ"><i data-lucide="trash-2"></i></button>
                                </form>
                            </div>
                        </article>
                    <?php endforeach; ?>
                    <?php if (empty($sections)): ?>
                        <div class="cms-sidebar-empty">ยังไม่มี Section</div>
                    <?php endif; ?>
                </div>
            </section>

            <section class="cms-panel">
                <div class="cms-panel-head">
                    <div>
                        <span>Publish</span>
                        <h2>สถานะหน้า</h2>
                    </div>
                </div>
                <div class="cms-publish-summary">
                    <mark class="cms-status cms-status-<?= e($page['status']) ?>"><?= e(cmsStatusLabel($page['status'])) ?></mark>
                    <p>อัปเดตล่าสุด <?= e(thaiDate($page['updated_at'])) ?></p>
                    <p><?= (int)count($sections) ?> sections · <?= e($page['slug']) ?></p>
                </div>
            </section>
        </aside>

        <main class="cms-builder-canvas">
            <div class="cms-canvas-toolbar">
                <div>
                    <strong>Main Builder</strong>
                    <span>แสดงเฉพาะ Section ที่เลือก เพื่อแก้ตำแหน่งและตรวจองค์ประกอบให้ใกล้หน้าจริง</span>
                </div>
                <?php if ($selectedSection): ?>
                    <mark><?= e($selectedSection['title'] ?: 'Section') ?> · <?= e($selectedSectionTypeLabel) ?></mark>
                <?php endif; ?>
            </div>
            <div class="cms-preview-frame" style="--cms-accent:<?= e($page['accent_color'] ?: '#0d47a1') ?>;--cms-card-radius:<?= (int)($page['card_radius'] ?? 18) ?>px;--cms-preview-width:<?= (int)($page['layout_width'] ?? 1280) ?>px;--cms-preview-container:<?= (int)($page['layout_width'] ?? 1280) ?>px;">
                <?php if ($selectedSection): ?>
                    <div class="homepage-main cms-public-page cms-builder-live-preview" data-cms-selected-section-id="<?= (int)$selectedSection['id'] ?>">
                        <?= $previewHtml ?>
                    </div>
                <?php else: ?>
                    <div class="cms-preview-empty">
                        <i data-lucide="layout-template"></i>
                        <strong>ยังไม่มี Section ให้แสดง</strong>
                        <span>เพิ่ม Section จากเมนูด้านซ้ายเพื่อเริ่มจัดหน้า</span>
                    </div>
                <?php endif; ?>
            </div>
        </main>

        <aside class="cms-builder-settings">
            <section class="cms-panel cms-editor-launcher">
                <div class="cms-panel-head">
                    <div>
                        <span>Editor</span>
                        <h2>แก้ไขข้อมูล</h2>
                    </div>
                </div>
                <div class="cms-editor-launcher-actions">
                    <button type="button" class="btn btn-primary btn-block" data-cms-open-editor="page-settings"><i data-lucide="settings" style="width:17px;height:17px"></i> เปิด Page Settings</button>
                    <?php if ($selectedSection): ?>
                        <button type="button" class="btn btn-outline btn-block" data-cms-open-editor="section-settings"><i data-lucide="panel-right-open" style="width:17px;height:17px"></i> แก้ Section ที่เลือก</button>
                    <?php endif; ?>
                    <a href="<?= e(cmsPublicPageUrl($page)) ?>" class="btn btn-outline btn-block" target="_blank"><i data-lucide="external-link" style="width:17px;height:17px"></i> ดูหน้าจริง</a>
                </div>
            </section>

            <section class="cms-panel cms-source-panel">
                <div class="cms-panel-head">
                    <div>
                        <span>Data Sources</span>
                        <h2>ข้อมูลที่ Section ดึงมาใช้</h2>
                    </div>
                </div>
                <div class="cms-source-list">
                    <a href="<?= BASE_URL ?>/admin/news.php" class="cms-source-link">
                        <i data-lucide="newspaper"></i>
                        <span><strong>ข่าว / ข่าวแถบเลื่อน</strong><small><?= number_format($builderStats['news']) ?> ข่าวที่เผยแพร่ · ใช้ในข่าวแถบเลื่อนและข่าวประชาสัมพันธ์</small></span>
                    </a>
                    <a href="<?= BASE_URL ?>/admin/menus.php" class="cms-source-link">
                        <i data-lucide="menu"></i>
                        <span><strong>เมนูเว็บไซต์</strong><small><?= number_format($builderStats['menus']) ?> เมนูที่เปิดใช้ · Navbar / Sidebar / Hamburger / Footer</small></span>
                    </a>
                    <a href="<?= BASE_URL ?>/admin/downloads.php" class="cms-source-link">
                        <i data-lucide="download"></i>
                        <span><strong>เอกสารดาวน์โหลด</strong><small><?= number_format($builderStats['downloads']) ?> ไฟล์ที่เผยแพร่ · ใช้ในเอกสารและดาวน์โหลด</small></span>
                    </a>
                    <a href="<?= BASE_URL ?>/admin/settings.php#calendar-settings" class="cms-source-link">
                        <i data-lucide="calendar-days"></i>
                        <span><strong>ปฏิทินงาน</strong><small><?= trim((string)($builderSettings['google_calendar_embed_url'] ?? '')) !== '' ? 'ตั้งค่า Calendar แล้ว' : 'ยังไม่ได้ตั้งค่า Calendar' ?></small></span>
                    </a>
                </div>
            </section>

            <section class="cms-panel cms-editor-modal" data-cms-editor-modal="page-settings" hidden>
                <div class="cms-panel-head">
                    <div>
                        <span>Page Settings</span>
                        <h2>ข้อมูลหน้า</h2>
                    </div>
                    <button type="button" class="cms-icon-button" data-cms-close-editor="page-settings" title="ปิด"><i data-lucide="x"></i></button>
                </div>
                <form data-cms-api-form action="api_cms.php" method="POST" class="cms-settings-form">
                    <input type="hidden" name="action" value="save_page">
                    <input type="hidden" name="page_id" value="<?= (int)$page['id'] ?>">
                    <input type="hidden" name="section_id" value="<?= (int)$selectedSectionId ?>">
                    <input type="hidden" name="template" value="<?= e($page['template']) ?>">
                    <input type="hidden" name="sort_order" value="<?= (int)$page['sort_order'] ?>">
                    <label>ชื่อหน้า<input type="text" name="title" class="form-control" value="<?= e($page['title']) ?>"></label>
                    <label>Slug<input type="text" name="slug" class="form-control" value="<?= e($page['slug']) ?>"></label>
                    <label>คำอธิบาย<textarea name="summary" class="form-control" rows="3"><?= e($page['summary']) ?></textarea></label>
                    <div class="cms-form-2col">
                        <label>ประเภท
                            <select name="page_type" class="form-control">
                                <?php foreach ($pageTypes as $key => $info): ?>
                                    <option value="<?= e($key) ?>" <?= $page['page_type'] === $key ? 'selected' : '' ?>><?= e($info['label']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>Status
                            <select name="status" class="form-control">
                                <?php foreach (['draft', 'review', 'published', 'archived'] as $statusKey): ?>
                                    <option value="<?= e($statusKey) ?>" <?= $page['status'] === $statusKey ? 'selected' : '' ?>><?= e(cmsStatusLabel($statusKey)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                    </div>
                    <div class="cms-form-3col">
                        <label>สี<input type="color" name="accent_color" class="form-control" value="<?= e($page['accent_color'] ?: '#0d47a1') ?>"></label>
                        <label>Radius<input type="number" name="card_radius" class="form-control" min="4" max="40" value="<?= (int)$page['card_radius'] ?>"></label>
                        <label>Width<input type="number" name="layout_width" class="form-control" min="960" max="1600" value="<?= (int)$page['layout_width'] ?>"></label>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block"><i data-lucide="save" style="width:17px;height:17px"></i> Save Page</button>
                </form>
            </section>

            <?php if ($selectedSection): ?>
                <?php $settings = is_array($selectedSection['settings'] ?? null) ? $selectedSection['settings'] : []; ?>
                <?php $selectedSectionType = cmsNormalizeSectionType($selectedSection['section_type'] ?? 'rich_text'); ?>
                <?php $selectedLegacyHome = cmsGetLegacyHomeRowFromSettings($settings); ?>
                <?php $selectedLegacyType = (string)($selectedLegacyHome['section_type'] ?? ''); ?>
                <?php $selectedLegacyPreset = (string)($settings['legacy_preset'] ?? ($selectedLegacyHome['preset_key'] ?? '')); ?>
                <?php
                $selectedSourceInfo = null;
                if (in_array($selectedLegacyPreset, ['news_ticker', 'latest_news'], true)) {
                    $selectedSourceInfo = [
                        'icon' => 'newspaper',
                        'title' => 'ดึงข่าวจากเมนูข่าวประชาสัมพันธ์',
                        'detail' => 'รายการนี้ใช้ข่าวที่เปิดเผยแพร่และเรียงตามปักหมุด/วันที่ล่าสุด',
                        'href' => BASE_URL . '/admin/news.php',
                        'button' => 'จัดการข่าว',
                    ];
                } elseif ($selectedLegacyPreset === 'calendar') {
                    $selectedSourceInfo = [
                        'icon' => 'calendar-days',
                        'title' => 'ดึงปฏิทินจาก Google Calendar Embed',
                        'detail' => 'แก้ Embed URL ได้ในฟอร์ม Section นี้ หรือที่ Settings หมวดผู้บริหาร/ปฏิทิน',
                        'href' => BASE_URL . '/admin/settings.php#calendar-settings',
                        'button' => 'เปิด Settings ปฏิทิน',
                    ];
                } elseif (in_array($selectedLegacyPreset, ['downloads', 'document_tabs'], true)) {
                    $selectedSourceInfo = [
                        'icon' => 'download',
                        'title' => 'ดึงเอกสารจากเมนูเอกสารดาวน์โหลด',
                        'detail' => 'รายการและหมวดเอกสารถูกจัดการจากหน้าเอกสารดาวน์โหลด',
                        'href' => BASE_URL . '/admin/downloads.php',
                        'button' => 'จัดการเอกสาร',
                    ];
                }
                ?>
                <?php $selectedLegacyEmbeds = $selectedLegacyType === 'embed' ? cmsJsonDecode($selectedLegacyHome['embeds_json'] ?? '[]', []) : []; ?>
                <?php if ($selectedLegacyType === 'embed' && empty($selectedLegacyEmbeds)): ?>
                    <?php $selectedLegacyEmbeds = decodeHomepageEmbeds($selectedLegacyHome['embeds_json'] ?? '[]', $selectedLegacyHome['embed_url'] ?? '', $selectedLegacyHome['content'] ?? ''); ?>
                <?php endif; ?>
                <?php if ($selectedLegacyType === 'embed' && empty($selectedLegacyEmbeds)): ?>
                    <?php $selectedLegacyEmbeds = [['title' => '', 'url' => '', 'code' => '', 'title_font_size' => 16, 'width' => 0, 'x' => 0, 'y' => 0, 'height' => 0]]; ?>
                <?php endif; ?>
                <?php
                $selectedVideoEmbeds = [];
                if ($selectedSectionType === 'video') {
                    $selectedVideoEmbeds = cmsNormalizeSectionEmbeds($settings['embeds'] ?? []);
                    if (empty($selectedVideoEmbeds) && $selectedLegacyType === 'embed') {
                        $selectedVideoEmbeds = cmsNormalizeSectionEmbeds($selectedLegacyEmbeds);
                    }
                    if (empty($selectedVideoEmbeds)) {
                        $selectedVideoEmbeds = cmsNormalizeSectionEmbeds([[
                            'title' => 'วิดีโอ 1',
                            'url' => $settings['embed_url'] ?? '',
                            'code' => $selectedSection['content'] ?? '',
                            'width' => 100,
                            'x' => 0,
                            'y' => 0,
                            'height' => 360,
                        ]]);
                    }
                }
                $sectionUsesCards = $selectedLegacyPreset === '' && in_array($selectedSectionType, ['card_grid', 'gallery', 'faq'], true);
                $sectionUsesPositionManager = in_array($selectedSectionType, ['card_grid', 'gallery'], true);
                ?>
                <section class="cms-panel cms-editor-modal" data-cms-editor-modal="section-settings" hidden>
                    <div class="cms-panel-head">
                        <div>
                            <span>Section Settings</span>
                            <h2><?= e($selectedSection['title'] ?: 'Section') ?></h2>
                        </div>
                        <div class="cms-panel-actions">
                            <form data-cms-api-form action="api_cms.php" method="POST">
                                <input type="hidden" name="action" value="move_section">
                                <input type="hidden" name="section_id" value="<?= (int)$selectedSection['id'] ?>">
                                <input type="hidden" name="direction" value="up">
                                <button type="submit" class="cms-icon-button" title="เลื่อนขึ้น"><i data-lucide="chevron-up"></i></button>
                            </form>
                            <form data-cms-api-form action="api_cms.php" method="POST">
                                <input type="hidden" name="action" value="move_section">
                                <input type="hidden" name="section_id" value="<?= (int)$selectedSection['id'] ?>">
                                <input type="hidden" name="direction" value="down">
                                <button type="submit" class="cms-icon-button" title="เลื่อนลง"><i data-lucide="chevron-down"></i></button>
                            </form>
                            <form data-cms-api-form action="api_cms.php" method="POST">
                                <input type="hidden" name="action" value="duplicate_section">
                                <input type="hidden" name="section_id" value="<?= (int)$selectedSection['id'] ?>">
                                <button type="submit" class="cms-icon-button" title="คัดลอก"><i data-lucide="copy"></i></button>
                            </form>
                            <form data-cms-api-form data-cms-confirm="ลบ Section นี้?" action="api_cms.php" method="POST">
                                <input type="hidden" name="action" value="delete_section">
                                <input type="hidden" name="section_id" value="<?= (int)$selectedSection['id'] ?>">
                                <button type="submit" class="cms-icon-button danger" title="ลบ"><i data-lucide="trash-2"></i></button>
                            </form>
                            <button type="button" class="cms-icon-button" data-cms-close-editor="section-settings" title="ปิด"><i data-lucide="x"></i></button>
                        </div>
                    </div>
                    <form data-cms-api-form action="api_cms.php" method="POST" class="cms-settings-form">
                        <input type="hidden" name="action" value="save_section">
                        <input type="hidden" name="section_id" value="<?= (int)$selectedSection['id'] ?>">
                        <label>Title<input type="text" name="title" class="form-control" value="<?= e($selectedSection['title']) ?>"></label>
                        <label>Subtitle<textarea name="subtitle" class="form-control" rows="2"><?= e($selectedSection['subtitle']) ?></textarea></label>
                        <div class="cms-form-2col">
                            <label>Type
                                <select name="section_type" class="form-control">
                                    <?php foreach ($sectionTypes as $key => $info): ?>
                                        <option value="<?= e($key) ?>" <?= $selectedSection['section_type'] === $key ? 'selected' : '' ?>><?= e($info['label']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label>Icon<input type="text" name="icon" class="form-control" value="<?= e($selectedSection['icon']) ?>"></label>
                        </div>
                        <div class="cms-form-3col">
                            <label>Layout
                                <select name="layout" class="form-control">
                                    <?php foreach (['default' => 'Default', 'one' => '1 Column', 'two' => '2 Columns', 'three' => '3 Columns', 'four' => '4 Columns', 'wide' => 'Wide', 'free' => 'Free Position'] as $layoutValue => $layoutLabel): ?>
                                        <option value="<?= e($layoutValue) ?>" <?= ($settings['layout'] ?? 'default') === $layoutValue ? 'selected' : '' ?>><?= e($layoutLabel) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label>BG
                                <select name="background" class="form-control">
                                    <?php foreach (['plain', 'white', 'soft', 'tint', 'accent'] as $bg): ?>
                                        <option value="<?= e($bg) ?>" <?= ($settings['background'] ?? 'white') === $bg ? 'selected' : '' ?>><?= e($bg) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label>Spacing
                                <select name="spacing" class="form-control">
                                    <?php foreach (['compact', 'normal', 'large'] as $spacing): ?>
                                        <option value="<?= e($spacing) ?>" <?= ($settings['spacing'] ?? 'normal') === $spacing ? 'selected' : '' ?>><?= e($spacing) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                        </div>
                        <div class="cms-form-2col">
                            <label>Columns<input type="number" name="columns" class="form-control" min="1" max="4" value="<?= e($settings['columns'] ?? 3) ?>"></label>
                            <label>Accent<input type="color" name="accent" class="form-control" value="<?= e(cmsNormalizeHexColor($settings['accent'] ?? $page['accent_color'])) ?>"></label>
                        </div>
                        <?php if ($selectedLegacyHome): ?>
                            <div class="cms-legacy-editor-note">
                                <strong>เชื่อมกับ Main Content หน้าแรก</strong>
                                <span>ส่วนนี้บันทึกกลับไปที่ข้อมูลหน้าแรกจริงด้วย จึงแก้แล้วแสดงผลตรงทั้งหลังบ้านและหน้าบ้าน</span>
                            </div>
                            <div class="cms-form-2col">
                                <label>แสดงหัวข้อ
                                    <select name="show_header" class="form-control">
                                        <option value="1" <?= !empty($selectedLegacyHome['show_header']) ? 'selected' : '' ?>>แสดง</option>
                                        <option value="0" <?= empty($selectedLegacyHome['show_header']) ? 'selected' : '' ?>>ซ่อน</option>
                                    </select>
                                </label>
                                <label>Legacy Type<input type="text" class="form-control" value="<?= e($selectedLegacyPreset !== '' ? $selectedLegacyPreset : $selectedLegacyType) ?>" disabled></label>
                            </div>
                        <?php endif; ?>
                        <?php if ($selectedSourceInfo): ?>
                            <div class="cms-source-callout">
                                <i data-lucide="<?= e($selectedSourceInfo['icon']) ?>"></i>
                                <div>
                                    <strong><?= e($selectedSourceInfo['title']) ?></strong>
                                    <span><?= e($selectedSourceInfo['detail']) ?></span>
                                </div>
                                <a href="<?= e($selectedSourceInfo['href']) ?>" class="btn btn-sm btn-outline" target="_blank"><?= e($selectedSourceInfo['button']) ?></a>
                            </div>
                        <?php endif; ?>
                        <?php if ($selectedLegacyPreset === 'latest_news'): ?>
                            <p class="cms-legacy-editor-note">
                                <a href="<?= e(buildAppUrl('admin/news_layout.php')) ?>" class="btn btn-sm btn-outline">ดูตัวอย่างรูปแบบข่าวหน้าแรก 25 แบบ</a>
                                <?php if (publishedHomeNewsTemplate() !== ''): ?><span>หน้าแรกกำลังใช้รูปแบบที่เผยแพร่จากเมนูรูปแบบข่าวหน้าแรก</span><?php endif; ?>
                            </p>
                            <?php
                            $selectedNewsGridStyle = function_exists('cmsNormalizeNewsGridStyle') ? cmsNormalizeNewsGridStyle($settings['news_grid_style'] ?? '') : (string)($settings['news_grid_style'] ?? 'dynamic-grid');
                            $selectedNewsLimit = max(4, min(12, (int)($settings['news_items_limit'] ?? ($selectedNewsGridStyle === 'classic-grid' ? 6 : 7))));
                            $newsGridOptions = [
                                'classic-grid' => [
                                    'icon' => 'layout-grid',
                                    'title' => 'Classic Uniform Grid',
                                    'desc' => 'การ์ดเท่ากัน เหมาะกับข่าวจำนวนมากแบบ 3x2',
                                ],
                                'bento-grid' => [
                                    'icon' => 'blocks',
                                    'title' => 'Bento Box Grid',
                                    'desc' => 'การ์ดใหญ่เล็กสลับกัน ให้หน้าข่าวดูทันสมัย',
                                ],
                                'masonry-grid' => [
                                    'icon' => 'panel-top',
                                    'title' => 'Alternating Masonry',
                                    'desc' => 'ข่าวแนวนอนและแนวตั้งสลับกัน อ่านต่อเนื่อง',
                                ],
                                'dynamic-grid' => [
                                    'icon' => 'sparkles',
                                    'title' => 'Modern Dynamic Grid',
                                    'desc' => 'ข่าวเด่นภาพใหญ่ พร้อมข่าวรองแบบ visual-heavy',
                                ],
                                'spotlight-list' => [
                                    'icon' => 'rows-3',
                                    'title' => 'Spotlight + List',
                                    'desc' => 'ภาพเด่นเต็มแถว ตามด้วยข่าวรองเป็นรายการแนวนอน',
                                ],
                            ];
                            ?>
                            <section class="cms-news-layout-picker">
                                <div class="cms-mini-section-head">
                                    <span>News Display</span>
                                    <strong>เลือกรูปแบบ Grid ข่าวประชาสัมพันธ์</strong>
                                </div>
                                <div class="cms-choice-grid">
                                    <?php foreach ($newsGridOptions as $styleKey => $styleInfo): ?>
                                        <label class="cms-choice-card <?= $selectedNewsGridStyle === $styleKey ? 'active' : '' ?>">
                                            <input type="radio" name="news_grid_style" value="<?= e($styleKey) ?>" <?= $selectedNewsGridStyle === $styleKey ? 'checked' : '' ?>>
                                            <i data-lucide="<?= e($styleInfo['icon']) ?>"></i>
                                            <span>
                                                <strong><?= e($styleInfo['title']) ?></strong>
                                                <small><?= e($styleInfo['desc']) ?></small>
                                            </span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                                <label>จำนวนข่าวที่แสดง
                                    <input type="number" name="news_items_limit" class="form-control" min="4" max="12" value="<?= (int)$selectedNewsLimit ?>">
                                    <small>แนะนำ 6 ข่าวสำหรับ Classic และ 7 ข่าวสำหรับ Bento / Masonry / Dynamic</small>
                                </label>
                                <?php
                                $newsLayoutItems = is_array($settings['news_layout_items'] ?? null) ? $settings['news_layout_items'] : [];
                                $newsFreeEnabled = !empty($settings['news_layout_free']);
                                $newsPreviewItems = function_exists('getLatestNews') ? getLatestNews($selectedNewsLimit) : [];
                                $newsLayoutDefaults = [
                                    ['width' => 54, 'x' => 0, 'y' => 0, 'height' => 620],
                                    ['width' => 42, 'x' => 58, 'y' => 0, 'height' => 190],
                                    ['width' => 20, 'x' => 58, 'y' => 220, 'height' => 260],
                                    ['width' => 20, 'x' => 80, 'y' => 220, 'height' => 260],
                                    ['width' => 20, 'x' => 58, 'y' => 510, 'height' => 260],
                                    ['width' => 20, 'x' => 80, 'y' => 510, 'height' => 260],
                                ];
                                ?>
                                <section class="cms-news-layout-manager" data-cms-news-layout-manager>
                                    <div class="cms-embed-manager-head">
                                        <div>
                                            <span>Free Layout</span>
                                            <h3>ลากจัดตำแหน่งข่าวด้วยเมาส์</h3>
                                            <p>ลากกล่องข่าวเพื่อย้ายตำแหน่ง ลากขอบขวา/ขอบล่าง/มุมเพื่อปรับความกว้างและความสูง แล้วกด Save Section เพื่อใช้บนหน้าแรกจริง</p>
                                        </div>
                                        <button type="button" class="btn btn-sm btn-outline" data-cms-news-layout-reset><i data-lucide="refresh-cw" style="width:14px;height:14px"></i> จัดวางเริ่มต้น</button>
                                    </div>
                                    <div class="toggle-field cms-toggle-inline">
                                        <div class="toggle-copy"><strong>ใช้ Layout อิสระ</strong><span>เปิดเพื่อให้หน้าแรกใช้ตำแหน่ง/ขนาดที่ลากเองแทน grid auto</span></div>
                                        <label class="toggle-switch"><input type="checkbox" name="news_layout_free" value="1" data-cms-news-free-toggle <?= $newsFreeEnabled ? 'checked' : '' ?>><span class="toggle-slider"></span></label>
                                    </div>
                                    <div class="cms-news-layout-editor-grid">
                                        <div class="cms-embed-list cms-news-layout-list" data-cms-news-layout-list>
                                            <?php foreach ($newsPreviewItems as $newsIndex => $newsItem): ?>
                                                <?php
                                                $storedLayout = is_array($newsLayoutItems[$newsIndex] ?? null) ? $newsLayoutItems[$newsIndex] : [];
                                                $defaultLayout = $newsLayoutDefaults[$newsIndex] ?? ['width' => 30, 'x' => ($newsIndex % 3) * 34, 'y' => 800 + (intdiv($newsIndex, 3) * 240), 'height' => 220];
                                                $layoutWidth = max(10, min(100, (int)($storedLayout['width'] ?? $defaultLayout['width'])));
                                                $layoutX = max(0, min(100, (int)($storedLayout['x'] ?? $defaultLayout['x'])));
                                                $layoutY = max(0, min(4000, (int)($storedLayout['y'] ?? $defaultLayout['y'])));
                                                $layoutHeight = max(100, min(1600, (int)($storedLayout['height'] ?? $defaultLayout['height'])));
                                                $newsImage = trim((string)($newsItem['image'] ?? ''));
                                                $newsImageUrl = $newsImage !== '' ? BASE_URL . '/' . ltrim($newsImage, '/') : '';
                                                ?>
                                                <article class="cms-embed-editor cms-news-layout-item" data-cms-news-layout-item data-cms-news-title="<?= e($newsItem['title'] ?? ('ข่าว ' . ($newsIndex + 1))) ?>" data-cms-news-image="<?= e($newsImageUrl) ?>">
                                                    <div class="cms-embed-editor-head">
                                                        <strong><?= e($newsItem['title'] ?? ('ข่าว ' . ($newsIndex + 1))) ?></strong>
                                                    </div>
                                                    <input type="hidden" name="news_item_index[]" value="<?= (int)$newsIndex ?>">
                                                    <div class="cms-form-4col cms-news-position-grid">
                                                        <label>Width %<input type="number" name="news_item_width[]" class="form-control" min="10" max="100" value="<?= (int)$layoutWidth ?>"></label>
                                                        <label>X %<input type="number" name="news_item_x[]" class="form-control" min="0" max="100" value="<?= (int)$layoutX ?>"></label>
                                                        <label>Y px<input type="number" name="news_item_y[]" class="form-control" min="0" max="4000" value="<?= (int)$layoutY ?>"></label>
                                                        <label>Height px<input type="number" name="news_item_height[]" class="form-control" min="100" max="1600" value="<?= (int)$layoutHeight ?>"></label>
                                                    </div>
                                                </article>
                                            <?php endforeach; ?>
                                            <?php if (empty($newsPreviewItems)): ?>
                                                <div class="cms-source-empty"><i data-lucide="newspaper"></i><span>ยังไม่มีข่าวให้จัดตำแหน่ง</span></div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="cms-embed-preview cms-news-layout-preview" data-cms-news-layout-preview></div>
                                    </div>
                                </section>
                            </section>
                        <?php endif; ?>
                        <?php if ($selectedSectionType === 'hero'): ?>
                            <label>Kicker<input type="text" name="kicker" class="form-control" value="<?= e($settings['kicker'] ?? '') ?>"></label>
                            <?php $renderCmsImagePickerField(
                                'image_url',
                                $settings['image_url'] ?? '',
                                'Image URL',
                                $isPersonnelPage ? 'ถ้าใช้รูปบุคลากร แนะนำ ' . PERSONNEL_PHOTO_SIZE : ''
                            ); ?>
                        <?php elseif ($selectedSectionType === 'cta'): ?>
                            <div class="cms-form-2col">
                                <label>Button Text<input type="text" name="button_text" class="form-control" value="<?= e($settings['button_text'] ?? 'ดูเพิ่มเติม') ?>"></label>
                                <label>Link URL<input type="text" name="link_url" class="form-control" value="<?= e($settings['link_url'] ?? '#') ?>" placeholder="https://... หรือ /contact.php"></label>
                            </div>
                        <?php elseif (!in_array($selectedSectionType, ['video', 'card_grid', 'gallery', 'faq'], true)): ?>
                            <?php $renderCmsImagePickerField(
                                'image_url',
                                $settings['image_url'] ?? '',
                                'Image URL',
                                $isPersonnelPage ? 'ถ้าใช้รูปบุคลากร แนะนำ ' . PERSONNEL_PHOTO_SIZE : ''
                            ); ?>
                        <?php endif; ?>
                        <?php if ($selectedLegacyPreset === 'calendar'): ?>
                            <label>Google Calendar Embed URL
                                <input type="text" name="calendar_embed_url" class="form-control" value="<?= e(normalizeGoogleCalendarEmbedUrl($builderSettings['google_calendar_embed_url'] ?? '', '')) ?>" placeholder="https://calendar.google.com/calendar/embed?src=...">
                                <small>รองรับการวาง iframe เต็ม ระบบจะดึงเฉพาะ src ที่ปลอดภัยให้อัตโนมัติ</small>
                            </label>
                        <?php endif; ?>
                        <?php if ($selectedSectionType === 'video'): ?>
                            <section class="cms-embed-manager" data-cms-embed-manager>
                                <div class="cms-embed-manager-head">
                                    <div>
                                        <span>Video / Embed Layout</span>
                                        <h3>จัดการวิดีโอและตำแหน่ง</h3>
                                        <p>ลากกล่องในพรีวิวเพื่อย้ายตำแหน่ง ลากขอบขวา/ขอบล่าง/มุมเพื่อปรับขนาด ระบบจะอัปเดตค่า X/Y/Width/Height ให้อัตโนมัติ</p>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline" data-cms-add-embed><i data-lucide="plus" style="width:14px;height:14px"></i> เพิ่มวิดีโอ</button>
                                </div>
                                <div class="cms-embed-list" data-cms-embed-list>
                                    <?php foreach ($selectedVideoEmbeds as $embedIndex => $embed): ?>
                                        <article class="cms-embed-editor" data-cms-embed-item>
                                            <div class="cms-embed-editor-head">
                                                <strong>วิดีโอ <?= (int)$embedIndex + 1 ?></strong>
                                                <div class="cms-embed-actions">
                                                    <button type="button" class="cms-icon-button" data-cms-embed-reorder="up" title="เลื่อนรายการขึ้น"><i data-lucide="chevron-up"></i></button>
                                                    <button type="button" class="cms-icon-button" data-cms-embed-reorder="down" title="เลื่อนรายการลง"><i data-lucide="chevron-down"></i></button>
                                                    <button type="button" class="cms-icon-button danger" data-cms-remove-embed title="ลบวิดีโอ"><i data-lucide="trash-2"></i></button>
                                                </div>
                                            </div>
                                            <label>หัวข้อวิดีโอ<textarea name="embed_title[]" class="form-control" rows="2"><?= e($embed['title'] ?? '') ?></textarea></label>
                                            <div class="cms-form-2col">
                                                <label>Embed URL<input type="text" name="embed_url[]" class="form-control" value="<?= e($embed['url'] ?? '') ?>" placeholder="https://www.youtube.com/embed/..."></label>
                                                <label>ขนาดหัวข้อ<input type="number" name="embed_title_font_size[]" class="form-control" min="12" max="34" value="<?= (int)($embed['title_font_size'] ?? 16) ?>"></label>
                                            </div>
                                            <label>หรือ iframe code<textarea name="embed_code[]" class="form-control" rows="4"><?= e($embed['code'] ?? '') ?></textarea></label>
                                            <div class="cms-form-4col cms-embed-position-grid">
                                                <label>Width %<input type="number" name="embed_width[]" class="form-control" min="0" max="100" value="<?= (int)($embed['width'] ?? 0) ?>" data-cms-embed-pos="width"></label>
                                                <label>X %<input type="number" name="embed_x[]" class="form-control" min="0" max="100" value="<?= (int)($embed['x'] ?? 0) ?>" data-cms-embed-pos="x"></label>
                                                <label>Y px<input type="number" name="embed_y[]" class="form-control" min="0" max="2000" value="<?= (int)($embed['y'] ?? 0) ?>" data-cms-embed-pos="y"></label>
                                                <label>Height px<input type="number" name="embed_height[]" class="form-control" min="0" max="1200" value="<?= (int)($embed['height'] ?? 0) ?>" data-cms-embed-pos="height"></label>
                                            </div>
                                            <div class="cms-embed-nudge">
                                                <button type="button" class="btn btn-sm btn-outline" data-cms-embed-nudge="left"><i data-lucide="arrow-left" style="width:14px;height:14px"></i> ซ้าย</button>
                                                <button type="button" class="btn btn-sm btn-outline" data-cms-embed-nudge="right">ขวา <i data-lucide="arrow-right" style="width:14px;height:14px"></i></button>
                                                <button type="button" class="btn btn-sm btn-outline" data-cms-embed-nudge="up"><i data-lucide="arrow-up" style="width:14px;height:14px"></i> ขึ้น</button>
                                                <button type="button" class="btn btn-sm btn-outline" data-cms-embed-nudge="down">ลง <i data-lucide="arrow-down" style="width:14px;height:14px"></i></button>
                                                <button type="button" class="btn btn-sm btn-outline" data-cms-embed-nudge="wider">กว้างขึ้น</button>
                                                <button type="button" class="btn btn-sm btn-outline" data-cms-embed-nudge="narrower">แคบลง</button>
                                            </div>
                                        </article>
                                    <?php endforeach; ?>
                                </div>
                                <div class="cms-embed-preview" data-cms-embed-preview></div>
                            </section>
                        <?php endif; ?>
                        <?php if ($sectionUsesPositionManager && !empty($selectedSection['blocks'])): ?>
                            <section class="cms-embed-manager cms-card-position-manager" data-cms-card-position-manager>
                                <div class="cms-embed-manager-head">
                                    <div>
                                        <span><?= $selectedSectionType === 'gallery' ? 'Gallery Layout' : 'Card Layout' ?></span>
                                        <h3><?= $selectedSectionType === 'gallery' ? 'จัดตำแหน่งรูปภาพใน Section' : 'จัดตำแหน่งการ์ดใน Section' ?></h3>
                                        <p>ลากรายการในพรีวิวเพื่อย้ายตำแหน่ง ลากขอบขวา/ขอบล่าง/มุมเพื่อปรับขนาด แล้วบันทึก Section เพื่อให้หน้าเว็บจริงใช้ตำแหน่งเดียวกัน</p>
                                    </div>
                                </div>
                                <div class="cms-embed-list" data-cms-card-position-list>
                                    <?php foreach (($selectedSection['blocks'] ?? []) as $blockIndex => $block): ?>
                                        <?php $blockSettings = is_array($block['settings'] ?? null) ? $block['settings'] : []; ?>
                                        <article class="cms-embed-editor cms-card-position-editor" data-cms-card-position-item data-cms-card-title="<?= e($block['title'] ?: ('การ์ด ' . ((int)$blockIndex + 1))) ?>">
                                            <div class="cms-embed-editor-head">
                                                <strong><?= e($block['title'] ?: ('การ์ด ' . ((int)$blockIndex + 1))) ?></strong>
                                                <?php if (empty($block['is_active'])): ?><span class="cms-status">ซ่อน</span><?php endif; ?>
                                            </div>
                                            <input type="hidden" name="block_position_id[]" value="<?= (int)$block['id'] ?>">
                                            <div class="cms-form-4col cms-card-position-grid">
                                                <label>Width %<input type="number" name="block_width[]" class="form-control" min="0" max="100" value="<?= (int)($blockSettings['width'] ?? 0) ?>" data-cms-card-pos="width"></label>
                                                <label>X %<input type="number" name="block_x[]" class="form-control" min="0" max="100" value="<?= (int)($blockSettings['x'] ?? 0) ?>" data-cms-card-pos="x"></label>
                                                <label>Y px<input type="number" name="block_y[]" class="form-control" min="0" max="4000" value="<?= (int)($blockSettings['y'] ?? 0) ?>" data-cms-card-pos="y"></label>
                                                <label>Height px<input type="number" name="block_height[]" class="form-control" min="0" max="1400" value="<?= (int)($blockSettings['height'] ?? 0) ?>" data-cms-card-pos="height"></label>
                                            </div>
                                        </article>
                                    <?php endforeach; ?>
                                </div>
                                <div class="cms-embed-preview" data-cms-card-position-preview></div>
                            </section>
                        <?php endif; ?>
                        <label>Content
                            <textarea name="content" class="form-control rich-editor" rows="8"><?= e($selectedSection['content']) ?></textarea>
                            <?php if ($isPersonnelPage): ?>
                                <small>รูปบุคลากรแนะนำ <?= PERSONNEL_PHOTO_SIZE ?> เผื่อที่เหนือศีรษะประมาณ 10–15%</small>
                            <?php endif; ?>
                        </label>
                        <div class="cms-section-form-footer">
                            <div class="toggle-field cms-toggle-inline">
                                <div class="toggle-copy"><strong>แสดง Section</strong><span>ปิดได้โดยไม่ลบข้อมูล</span></div>
                                <label class="toggle-switch"><input type="checkbox" name="is_active" value="1" <?= !empty($selectedSection['is_active']) ? 'checked' : '' ?>><span class="toggle-slider"></span></label>
                            </div>
                            <button type="submit" class="btn btn-primary btn-block"><i data-lucide="save" style="width:17px;height:17px"></i> Save Section</button>
                        </div>
                        <input type="hidden" name="sort_order" value="<?= (int)$selectedSection['sort_order'] ?>">
                    </form>
                </section>

                <?php $canManageCards = $sectionUsesCards; ?>
                <?php if ($canManageCards): ?>
                <section class="cms-panel">
                    <div class="cms-panel-head">
                        <div>
                            <span><?= $selectedSectionType === 'gallery' ? 'Gallery Items' : ($selectedSectionType === 'faq' ? 'FAQ Items' : 'Card Builder') ?></span>
                            <h2><?= $selectedSectionType === 'gallery' ? 'รูปภาพใน Section' : ($selectedSectionType === 'faq' ? 'คำถามใน Section' : 'การ์ดใน Section') ?></h2>
                        </div>
                        <form data-cms-api-form action="api_cms.php" method="POST">
                            <input type="hidden" name="action" value="add_block">
                            <input type="hidden" name="section_id" value="<?= (int)$selectedSection['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-primary"><i data-lucide="plus" style="width:15px;height:15px"></i></button>
                        </form>
                    </div>
                    <div class="cms-block-list">
                        <?php $blockCount = count($selectedSection['blocks'] ?? []); ?>
                        <?php foreach (($selectedSection['blocks'] ?? []) as $index => $block): ?>
                            <article class="cms-block-item <?= (int)$block['id'] === $selectedBlockId ? 'active' : '' ?>">
                                <a href="<?= BASE_URL ?>/admin/cms_builder.php?id=<?= (int)$page['id'] ?>&section_id=<?= (int)$selectedSection['id'] ?>&block_id=<?= (int)$block['id'] ?>" class="cms-block-link">
                                    <i data-lucide="<?= e($block['icon'] ?: 'sparkles') ?>"></i>
                                    <span><?= e($block['title'] ?: 'Untitled Card') ?></span>
                                </a>
                                <div class="cms-inline-actions" aria-label="จัดการการ์ด">
                                    <form data-cms-api-form action="api_cms.php" method="POST">
                                        <input type="hidden" name="action" value="move_block">
                                        <input type="hidden" name="block_id" value="<?= (int)$block['id'] ?>">
                                        <input type="hidden" name="direction" value="up">
                                        <button type="submit" class="cms-icon-button" title="เลื่อนขึ้น" <?= $index === 0 ? 'disabled' : '' ?>><i data-lucide="chevron-up"></i></button>
                                    </form>
                                    <form data-cms-api-form action="api_cms.php" method="POST">
                                        <input type="hidden" name="action" value="move_block">
                                        <input type="hidden" name="block_id" value="<?= (int)$block['id'] ?>">
                                        <input type="hidden" name="direction" value="down">
                                        <button type="submit" class="cms-icon-button" title="เลื่อนลง" <?= $index >= $blockCount - 1 ? 'disabled' : '' ?>><i data-lucide="chevron-down"></i></button>
                                    </form>
                                    <form data-cms-api-form action="api_cms.php" method="POST">
                                        <input type="hidden" name="action" value="duplicate_block">
                                        <input type="hidden" name="block_id" value="<?= (int)$block['id'] ?>">
                                        <button type="submit" class="cms-icon-button" title="คัดลอก"><i data-lucide="copy"></i></button>
                                    </form>
                                    <form data-cms-api-form data-cms-confirm="ลบการ์ดนี้?" action="api_cms.php" method="POST">
                                        <input type="hidden" name="action" value="delete_block">
                                        <input type="hidden" name="block_id" value="<?= (int)$block['id'] ?>">
                                        <button type="submit" class="cms-icon-button danger" title="ลบ"><i data-lucide="trash-2"></i></button>
                                    </form>
                                </div>
                            </article>
                        <?php endforeach; ?>
                        <?php if (empty($selectedSection['blocks'])): ?>
                            <div class="cms-sidebar-empty">ยังไม่มีการ์ดใน Section นี้</div>
                        <?php endif; ?>
                    </div>
                </section>
                <?php else: ?>
                <section class="cms-panel cms-card-source-note">
                    <div class="cms-panel-head">
                        <div>
                            <span>Content Source</span>
                            <h2>Section นี้ไม่ใช้ Card Builder</h2>
                        </div>
                    </div>
                    <div class="cms-source-list">
                        <div class="cms-source-empty">
                            <i data-lucide="database"></i>
                            <span>ข้อมูลจะแสดงจากแหล่งต้นทาง เช่น ข่าว เอกสาร วิดีโอ หรือปฏิทิน ตามชนิดของ Section</span>
                        </div>
                    </div>
                </section>
                <?php endif; ?>
            <?php endif; ?>
        </aside>
    </div>

    <?php if ($selectedBlock): ?>
        <aside class="cms-card-drawer cms-editor-modal" data-cms-card-drawer data-cms-editor-modal="card-editor">
            <div class="cms-card-drawer-head">
                <div>
                    <span>Card Editor</span>
                    <h2>แก้ไขการ์ด</h2>
                </div>
                <div class="cms-panel-actions">
                    <form data-cms-api-form action="api_cms.php" method="POST">
                        <input type="hidden" name="action" value="move_block">
                        <input type="hidden" name="block_id" value="<?= (int)$selectedBlock['id'] ?>">
                        <input type="hidden" name="direction" value="up">
                        <button type="submit" class="cms-icon-button" title="เลื่อนขึ้น"><i data-lucide="chevron-up"></i></button>
                    </form>
                    <form data-cms-api-form action="api_cms.php" method="POST">
                        <input type="hidden" name="action" value="move_block">
                        <input type="hidden" name="block_id" value="<?= (int)$selectedBlock['id'] ?>">
                        <input type="hidden" name="direction" value="down">
                        <button type="submit" class="cms-icon-button" title="เลื่อนลง"><i data-lucide="chevron-down"></i></button>
                    </form>
                    <form data-cms-api-form action="api_cms.php" method="POST">
                        <input type="hidden" name="action" value="duplicate_block">
                        <input type="hidden" name="block_id" value="<?= (int)$selectedBlock['id'] ?>">
                        <button type="submit" class="cms-icon-button" title="คัดลอก"><i data-lucide="copy"></i></button>
                    </form>
                    <a href="<?= BASE_URL ?>/admin/cms_builder.php?id=<?= (int)$page['id'] ?>&section_id=<?= (int)$selectedSectionId ?>" class="cms-icon-button" title="ปิด"><i data-lucide="x"></i></a>
                </div>
            </div>
            <form data-cms-api-form action="api_cms.php" method="POST" class="cms-settings-form">
                <input type="hidden" name="action" value="save_block">
                <input type="hidden" name="block_id" value="<?= (int)$selectedBlock['id'] ?>">
                <input type="hidden" name="block_type" value="<?= e($selectedBlock['block_type'] ?: 'card') ?>">
                <label>Title<input type="text" name="title" class="form-control" value="<?= e($selectedBlock['title']) ?>"></label>
                <label>Description<textarea name="content" class="form-control" rows="4"><?= e($selectedBlock['content']) ?></textarea></label>
                <div class="cms-form-2col">
                    <label>Icon<input type="text" name="icon" class="form-control" value="<?= e($selectedBlock['icon']) ?>"></label>
                    <label>Color<input type="color" name="color" class="form-control" value="<?= e(cmsNormalizeHexColor($selectedBlock['settings']['color'] ?? '#0d47a1')) ?>"></label>
                </div>
                <div class="cms-form-4col cms-card-position-grid">
                    <label>Width %<input type="number" name="width" class="form-control" min="0" max="100" value="<?= (int)($selectedBlock['settings']['width'] ?? 0) ?>"></label>
                    <label>X %<input type="number" name="x" class="form-control" min="0" max="100" value="<?= (int)($selectedBlock['settings']['x'] ?? 0) ?>"></label>
                    <label>Y px<input type="number" name="y" class="form-control" min="0" max="4000" value="<?= (int)($selectedBlock['settings']['y'] ?? 0) ?>"></label>
                    <label>Height px<input type="number" name="height" class="form-control" min="0" max="1400" value="<?= (int)($selectedBlock['settings']['height'] ?? 0) ?>"></label>
                </div>
                <?php
                $photoGuidance = '';
                if ($isPersonnelPage) {
                    $photoGuidance = $selectedSection['section_type'] === 'card_grid'
                        ? 'ภาพปกการ์ดแนะนำ 1280 × 800 พิกเซล (16:10) เผื่อพื้นที่เหนือศีรษะประมาณ 10–15%'
                        : 'รูปบุคลากรแนะนำ ' . PERSONNEL_PHOTO_SIZE;
                }
                $renderCmsImagePickerField('image_url', $selectedBlock['image_url'], 'Image URL', $photoGuidance);
                ?>
                <label>Button Text<input type="text" name="button_text" class="form-control" value="<?= e($selectedBlock['button_text']) ?>"></label>
                <label>Link URL<input type="text" name="link_url" class="form-control" value="<?= e($selectedBlock['link_url']) ?>"></label>
                <div class="toggle-field cms-toggle-inline">
                    <div class="toggle-copy"><strong>แสดงการ์ด</strong><span>ปิดได้โดยไม่ลบข้อมูล</span></div>
                    <label class="toggle-switch"><input type="checkbox" name="is_active" value="1" <?= !empty($selectedBlock['is_active']) ? 'checked' : '' ?>><span class="toggle-slider"></span></label>
                </div>
                <input type="hidden" name="sort_order" value="<?= (int)$selectedBlock['sort_order'] ?>">
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><i data-lucide="save" style="width:17px;height:17px"></i> Save Card</button>
                    <button type="submit" form="deleteBlockForm" class="btn btn-danger"><i data-lucide="trash-2" style="width:17px;height:17px"></i></button>
                </div>
            </form>
            <form id="deleteBlockForm" data-cms-api-form data-cms-confirm="ลบการ์ดนี้?" action="api_cms.php" method="POST">
                <input type="hidden" name="action" value="delete_block">
                <input type="hidden" name="block_id" value="<?= (int)$selectedBlock['id'] ?>">
            </form>
        </aside>
    <?php endif; ?>

    <section class="cms-image-picker-modal" data-cms-image-picker hidden>
        <div class="cms-image-picker-card">
            <div class="cms-modal-head">
                <div>
                    <span>Image Library</span>
                    <h2>เลือกรูปภาพ</h2>
                </div>
                <button type="button" class="btn btn-sm btn-outline" data-cms-close-image-picker>
                    <i data-lucide="x" style="width:15px;height:15px"></i> ปิด
                </button>
            </div>
            <div class="cms-image-picker-tools">
                <label class="cms-image-picker-search">
                    <span>ค้นหารูป</span>
                    <input type="search" class="form-control" data-cms-image-search placeholder="ค้นหาชื่อไฟล์ หรือ alt text">
                </label>
                <label class="cms-image-picker-folder">
                    <span>โฟลเดอร์</span>
                    <select class="form-control" data-cms-image-folder-filter>
                        <option value="">ทุกโฟลเดอร์</option>
                        <?php foreach ($mediaFolders as $folder): ?>
                            <option value="<?= (int)$folder['id'] ?>" data-folder-slug="<?= e($folder['slug']) ?>"><?= e($folder['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <div class="cms-image-picker-count" data-cms-image-count aria-live="polite"></div>
                <label class="cms-image-picker-upload">
                    <span>อัปโหลดรูปใหม่</span>
                    <input type="file" class="form-control" data-cms-image-upload accept="image/png,image/jpeg,image/webp,image/gif">
                    <?php if ($isPersonnelPage): ?>
                        <small>รูปบุคลากรแนะนำ <?= PERSONNEL_PHOTO_SIZE ?> ภาพปกการ์ดใช้ 1280 × 800 พิกเซล</small>
                    <?php endif; ?>
                </label>
            </div>
            <div class="cms-image-picker-grid" data-cms-image-grid>
                <?php foreach ($mediaAssets as $asset): ?>
                    <?php
                    $assetPath = trim((string)($asset['path'] ?? ''));
                    if ($assetPath === '') {
                        continue;
                    }
                    $assetName = trim((string)($asset['original_name'] ?: $asset['filename'] ?: basename($assetPath)));
                    $assetFolderId = (int)($asset['folder_id'] ?? 0);
                    $assetFolderName = trim((string)($asset['folder_name'] ?? ''));
                    $assetFolderSlug = trim((string)($asset['folder_slug'] ?? ''));
                    $assetSearch = strtolower($assetName . ' ' . (string)($asset['alt_text'] ?? '') . ' ' . $assetPath . ' ' . $assetFolderName . ' ' . (string)($asset['folder_slug'] ?? ''));
                    ?>
                    <button type="button" class="cms-image-picker-item" data-cms-image-choice data-image-path="<?= e($assetPath) ?>" data-image-folder="<?= $assetFolderId ?>" data-image-folder-slug="<?= e($assetFolderSlug) ?>" data-image-folder-name="<?= e($assetFolderName) ?>" data-image-search="<?= e($assetSearch) ?>">
                        <img src="<?= BASE_URL ?>/<?= e(ltrim($assetPath, '/')) ?>" alt="<?= e($asset['alt_text'] ?: $assetName) ?>" loading="lazy">
                        <span><?= e($assetName) ?></span>
                        <small><?= e($assetFolderName !== '' ? $assetFolderName : $assetPath) ?></small>
                    </button>
                <?php endforeach; ?>
                <?php if (empty($mediaAssets)): ?>
                    <div class="cms-image-picker-empty" data-cms-image-empty>
                        <i data-lucide="images"></i>
                        <span>ยังไม่มีรูปใน Media Library อัปโหลดรูปใหม่ได้จากช่องด้านบน</span>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <section class="cms-add-section-modal" data-cms-modal="add-section" hidden>
        <div class="cms-modal-card">
            <div class="cms-modal-head">
                <div>
                    <span>Add New Section</span>
                    <h2>เลือกชนิด Section</h2>
                </div>
                <button type="button" class="btn btn-sm btn-outline" data-cms-close-modal="add-section"><i data-lucide="x" style="width:15px;height:15px"></i></button>
            </div>
            <div class="cms-section-type-grid">
                <?php foreach ($sectionTypes as $typeKey => $info): ?>
                    <form data-cms-api-form action="api_cms.php" method="POST">
                        <input type="hidden" name="action" value="add_section">
                        <input type="hidden" name="page_id" value="<?= (int)$page['id'] ?>">
                        <input type="hidden" name="section_type" value="<?= e($typeKey) ?>">
                        <button type="submit">
                            <i data-lucide="<?= e($info['icon']) ?>"></i>
                            <strong><?= e($info['label']) ?></strong>
                            <span><?= e($info['description']) ?></span>
                        </button>
                    </form>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <div class="cms-sticky-bar">
        <span><i data-lucide="check-circle" style="width:16px;height:16px"></i> Saved · <?= e(thaiDate($page['updated_at'])) ?></span>
        <div>
            <a href="<?= e(cmsPublicPageUrl($page)) ?>" class="btn btn-sm btn-outline" target="_blank">Preview</a>
            <form data-cms-api-form action="api_cms.php" method="POST">
                <input type="hidden" name="action" value="publish_page">
                <input type="hidden" name="page_id" value="<?= (int)$page['id'] ?>">
                <button type="submit" class="btn btn-sm btn-primary">Publish</button>
            </form>
        </div>
    </div>
</div>

    </div></main>
<script src="<?= e(assetUrl('admin/js/admin.js')) ?>"></script>
<script>lucide.createIcons();</script>
</body></html>
