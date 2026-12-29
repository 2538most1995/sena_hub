<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
require_once __DIR__.'/includes/cms_visual_links.php';

$adminTitle = 'จัดการข้อมูลพื้นฐาน';
$db = getDB();
$definitions = getBasicInfoDefinitions();
$action = $_GET['action'] ?? 'list';
$slug = preg_replace('/[^a-z0-9-]/', '', strtolower(trim((string)($_GET['slug'] ?? ''))));
$message = $_SESSION['message'] ?? '';
$messageType = $_SESSION['message_type'] ?? 'success';
unset($_SESSION['message'], $_SESSION['message_type']);

$requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($requestMethod === 'POST') {
    if (!verifyCsrfToken((string)($_POST['csrf_token'] ?? ''))) {
        $_SESSION['message'] = 'แบบฟอร์มหมดอายุ กรุณาลองอีกครั้ง';
        $_SESSION['message_type'] = 'danger';
        header('Location: ' . BASE_URL . '/admin/basic_pages.php');
        exit;
    }
    $slug = preg_replace('/[^a-z0-9-]/', '', strtolower(trim((string)($_POST['slug'] ?? ''))));
    $menuTitle = trim((string)($_POST['menu_title'] ?? ''));
    $pageTitleInput = trim((string)($_POST['page_title'] ?? ''));
    $heroKicker = trim((string)($_POST['hero_kicker'] ?? ''));
    $introText = trim((string)($_POST['intro_text'] ?? ''));
    $summaryTitle = trim((string)($_POST['summary_title'] ?? ''));
    $summaryText = trim((string)($_POST['summary_text'] ?? ''));
    $highlightItems = parseLineItems($_POST['highlight_items'] ?? '');
    $content = sanitizeRichContent($_POST['content'] ?? '');
    $definitions = getBasicInfoDefinitions();
    $accentDefault = $definitions[$slug]['accent_color'] ?? '#1d4ed8';
    $accentColor = normalizeHexColor($_POST['accent_color'] ?? '', $accentDefault);
    $cardRadius = normalizeManagedCardRadius($_POST['card_radius'] ?? 20, 20);
    $mediaRatio = normalizeManagedMediaRatio($_POST['media_ratio'] ?? '16-7', '16-7');
    $isActive = isset($_POST['is_active']) ? 1 : 0;
    $currentHeroImage = trim((string)($_POST['current_image'] ?? ''));
    $heroImage = $currentHeroImage;

    if (isset($_POST['remove_hero_image'])) {
        if ($currentHeroImage !== '') {
            deleteStoredUploadFile($currentHeroImage);
        }
        $heroImage = '';
        $currentHeroImage = '';
    }

    if (!empty($_FILES['hero_image']['name'])) {
        $upload = uploadFile($_FILES['hero_image'], 'basic-pages', ['orient_jpeg' => $slug === 'personnel']);
        if ($upload['success']) {
            $heroImage = $upload['path'];
            if ($currentHeroImage !== '' && $currentHeroImage !== $heroImage) {
                deleteStoredUploadFile($currentHeroImage);
            }
        } else {
            $_SESSION['message'] = $upload['message'];
            $_SESSION['message_type'] = 'danger';
            header('Location: ' . BASE_URL . '/admin/basic_pages.php?action=edit&slug=' . rawurlencode($slug));
            exit;
        }
    }

    if ($slug === '' || $menuTitle === '' || $pageTitleInput === '') {
        $_SESSION['message'] = 'กรุณากรอกชื่อเมนูและชื่อหน้าข้อมูลให้ครบถ้วน';
        $_SESSION['message_type'] = 'danger';
        header('Location: ' . BASE_URL . '/admin/basic_pages.php?action=edit&slug=' . rawurlencode($slug));
        exit;
    }

    $stmt = $db->prepare("
        UPDATE basic_pages
        SET menu_title = ?, page_title = ?, hero_kicker = ?, intro_text = ?, summary_title = ?, summary_text = ?,
            highlight_items = ?, content = ?, hero_image = ?, accent_color = ?, card_radius = ?, media_ratio = ?, is_active = ?
        WHERE slug = ?
    ");
    $stmt->execute([
        $menuTitle,
        $pageTitleInput,
        $heroKicker,
        $introText,
        $summaryTitle,
        $summaryText,
        json_encode($highlightItems, JSON_UNESCAPED_UNICODE),
        $content,
        $heroImage,
        $accentColor,
        $cardRadius,
        $mediaRatio,
        $isActive,
        $slug,
    ]);

    syncBasicInfoMenuTitle($db, $slug, $menuTitle);

    $_SESSION['message'] = 'บันทึกข้อมูลเรียบร้อยแล้ว';
    $_SESSION['message_type'] = 'success';
    header('Location: ' . BASE_URL . '/admin/basic_pages.php?action=edit&slug=' . rawurlencode($slug));
    exit;
}

$pages = getBasicInfoPages(false);
$pageMap = [];
foreach ($pages as $pageItem) {
    $pageMap[$pageItem['slug']] = $pageItem;
}

$currentPageItem = null;
if ($action === 'edit' && $slug !== '') {
    $currentPageItem = $pageMap[$slug] ?? getBasicInfoPageBySlug($slug, false);
    if (!$currentPageItem) {
        $_SESSION['message'] = 'ไม่พบหัวข้อข้อมูลพื้นฐานที่ต้องการแก้ไข';
        $_SESSION['message_type'] = 'danger';
        header('Location: ' . BASE_URL . '/admin/basic_pages.php');
        exit;
    }
}

$visualBuilderUrls = cmsLegacyBuilderUrls($db);
include __DIR__ . '/includes/admin_header.php';
include __DIR__ . '/includes/admin_sidebar.php';
?>

<?php if ($message): ?>
<div class="alert alert-<?= e($messageType) ?>">
    <i data-lucide="<?= $messageType === 'danger' ? 'alert-circle' : 'check-circle' ?>" style="width:18px;height:18px;flex-shrink:0"></i>
    <?= e($message) ?>
</div>
<?php endif; ?>

<?php if ($action === 'edit' && $currentPageItem): ?>
    <div class="basic-editor-hero">
        <div>
            <span class="admin-kicker">ข้อมูลพื้นฐาน</span>
            <h1>แก้ไข <?= e($currentPageItem['menu_title']) ?></h1>
            <p>จัดการชื่อหน้า สรุป ประเด็นสำคัญ รูปประกอบ และเนื้อหาหลักของเมนูนี้จากหน้าจอเดียว</p>
        </div>
        <div class="basic-editor-hero-actions">
            <a href="<?= BASE_URL ?>/admin/basic_pages.php" class="btn btn-outline">
                <i data-lucide="arrow-left" style="width:16px;height:16px"></i> กลับรายการ
            </a>
            <?php if ($visualUrl = $visualBuilderUrls['basic:'.$currentPageItem['slug']] ?? null): ?>
                <a href="<?= e($visualUrl) ?>" class="btn btn-outline">
                    <i data-lucide="layout-template" style="width:16px;height:16px"></i> Visual Builder
                </a>
            <?php endif; ?>
            <a href="<?= e($currentPageItem['url']) ?>" class="btn btn-primary" target="_blank">
                <i data-lucide="external-link" style="width:16px;height:16px"></i> ดูหน้าเว็บ
            </a>
        </div>
    </div>

    <div class="basic-editor-layout">
        <aside class="basic-editor-nav card">
            <div class="basic-editor-nav-head">
                <strong>เลือกหัวข้อ</strong>
                <span><?= count($pages) ?> หน้า</span>
            </div>
            <div class="basic-pages-nav">
                <?php foreach ($pages as $navPage): ?>
                    <a href="?action=edit&slug=<?= e($navPage['slug']) ?>" class="<?= $navPage['slug'] === $currentPageItem['slug'] ? 'active' : '' ?>">
                        <i data-lucide="<?= e($navPage['icon']) ?>" style="width:18px;height:18px"></i>
                        <span><?= e($navPage['menu_title']) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </aside>

        <form method="POST" enctype="multipart/form-data" class="basic-editor-form" data-basic-live-form>
            <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
            <input type="hidden" name="slug" value="<?= e($currentPageItem['slug']) ?>">

            <?php if ($currentPageItem['slug'] === 'personnel'): ?>
            <div class="alert alert-success" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
                <span><strong>จัดการผังโครงสร้างและรายชื่อบุคลากร (23 ท่าน):</strong> เพิ่ม/แก้ไข/ลบรายชื่อ ตำบลที่รับผิดชอบ กลุ่มเรียน รูปภาพ และโทนสีผังลายไทยได้ที่เมนู <strong>บุคลากร (ผังโครงสร้าง)</strong></span>
                <a href="<?= BASE_URL ?>/admin/personnel.php" class="btn btn-primary btn-sm"><i data-lucide="users-round" style="width:15px;height:15px"></i> ไปจัดการบุคลากร →</a>
            </div>
            <?php endif; ?>

            <section class="basic-editor-section card">
                <div class="basic-editor-section-head">
                    <div>
                        <span>01</span>
                        <h2>ชื่อหน้าและข้อความนำ</h2>
                    </div>
                    <small>ข้อมูลส่วนนี้จะแสดงบนหัวหน้าของผู้เข้าชม</small>
                </div>
                <div class="card-body">
                    <div class="form-row">
                        <div class="form-group">
                            <label>ชื่อเมนูย่อย *</label>
                            <input type="text" name="menu_title" class="form-control" value="<?= e($currentPageItem['menu_title']) ?>" required data-basic-preview-input="menu">
                        </div>
                        <div class="form-group">
                            <label>ชื่อหัวข้อหน้า *</label>
                            <input type="text" name="page_title" class="form-control" value="<?= e($currentPageItem['page_title']) ?>" required data-basic-preview-input="title">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>ป้ายหัวข้อสั้น</label>
                            <input type="text" name="hero_kicker" class="form-control" value="<?= e($currentPageItem['hero_kicker']) ?>" placeholder="เช่น เรื่องราวของหน่วยงาน" data-basic-preview-input="kicker">
                        </div>
                        <div class="form-group">
                            <label>สถานะการเผยแพร่</label>
                            <div class="toggle-grid basic-editor-toggle-grid">
                                <div class="toggle-field">
                                    <div class="toggle-copy">
                                        <strong><?= ($currentPageItem['is_active'] ?? 1) ? 'กำลังเผยแพร่' : 'ซ่อนอยู่' ?></strong>
                                        <span>เปิดหรือปิดการแสดงผลบนเว็บไซต์</span>
                                    </div>
                                    <label class="toggle-switch">
                                        <input type="checkbox" name="is_active" value="1" <?= ($currentPageItem['is_active'] ?? 1) ? 'checked' : '' ?>>
                                        <span class="toggle-slider"></span>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>คำอธิบายสั้น</label>
                        <textarea name="intro_text" class="form-control" rows="3" placeholder="สรุปเนื้อหาใน 1-2 ประโยคเพื่อช่วยให้ผู้เข้าชมเข้าใจหน้านี้เร็วขึ้น" data-basic-preview-input="intro"><?= e($currentPageItem['intro_text']) ?></textarea>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>โทนสีหน้า</label>
                            <input type="color" name="accent_color" class="form-control color-input" value="<?= e($currentPageItem['accent_color']) ?>" data-basic-preview-input="accent">
                            <small class="basic-editor-help">สีนี้ใช้กับหัวข้อ ปุ่ม และเส้นเน้นของหน้านี้</small>
                        </div>
                        <div class="form-group">
                            <label>ความโค้งการ์ด</label>
                            <input type="range" name="card_radius" class="form-control" min="8" max="32" step="1" value="<?= (int)$currentPageItem['card_radius'] ?>" data-basic-preview-input="radius">
                            <small class="basic-editor-help"><span data-basic-radius-label><?= (int)$currentPageItem['card_radius'] ?></span>px</small>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>สัดส่วนรูปประกอบ</label>
                        <select name="media_ratio" class="form-control" data-basic-preview-input="ratio">
                            <?php foreach (['21-9' => 'กว้างมาก 21:9', '16-7' => 'กว้างแบบ Homepage 16:7', '16-9' => 'มาตรฐาน 16:9', '4-3' => 'เอกสาร 4:3', '1-1' => 'จัตุรัส 1:1'] as $ratioValue => $ratioLabel): ?>
                                <option value="<?= e($ratioValue) ?>" <?= $currentPageItem['media_ratio'] === $ratioValue ? 'selected' : '' ?>><?= e($ratioLabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </section>

            <section class="basic-editor-section card">
                <div class="basic-editor-section-head">
                    <div>
                        <span>02</span>
                        <h2>สรุปและประเด็นสำคัญ</h2>
                    </div>
                    <small>ใช้จัดสาระให้สแกนง่ายก่อนอ่านเนื้อหายาว</small>
                </div>
                <div class="card-body">
                    <div class="form-group">
                        <label>หัวข้อกล่องสรุป</label>
                        <input type="text" name="summary_title" class="form-control" value="<?= e($currentPageItem['summary_title']) ?>" data-basic-preview-input="summary-title">
                    </div>
                    <div class="form-group">
                        <label>ข้อความสรุป</label>
                        <textarea name="summary_text" class="form-control" rows="4" placeholder="เขียนสรุปภาพรวมของหัวข้อนี้แบบกระชับ" data-basic-preview-input="summary-text"><?= e($currentPageItem['summary_text']) ?></textarea>
                    </div>
                    <div class="form-group">
                        <label>ประเด็นสำคัญ</label>
                        <textarea name="highlight_items" class="form-control" rows="5" placeholder="ใส่ 1 บรรทัดต่อ 1 ประเด็น" data-basic-preview-input="highlights"><?= e(implode("\n", $currentPageItem['highlights'])) ?></textarea>
                        <small class="basic-editor-help">แต่ละบรรทัดจะถูกแสดงเป็นรายการสรุปบนหน้าเว็บ เหมาะกับ 3-6 รายการ</small>
                    </div>
                </div>
            </section>

            <section class="basic-editor-section card">
                <div class="basic-editor-section-head">
                    <div>
                        <span>03</span>
                        <h2>ภาพประกอบและเนื้อหาหลัก</h2>
                    </div>
                    <small>รองรับข้อความ ตาราง รูปภาพ และ Embed</small>
                </div>
                <div class="card-body">
                    <div class="basic-editor-media-row">
                        <?php renderAdminMediaImageField([
                            'label' => 'ภาพประกอบหน้า',
                            'hidden_name' => 'current_image',
                            'file_name' => 'hero_image',
                            'value' => $currentPageItem['hero_image'],
                            'preview_id' => 'basicPageHeroPreview',
                            'preview_class' => 'basic-editor-image-preview',
                            'note' => $slug === 'personnel'
                                ? 'รูปบุคลากรแนะนำ ' . PERSONNEL_PHOTO_SIZE . ' และเลือกอัตราส่วนภาพประกอบ 1:1'
                                : 'เลือกภาพประกอบจาก Media Library หรืออัปโหลดภาพใหม่สำหรับหน้านี้',
                        ]); ?>
                        <?php if (!empty($currentPageItem['hero_image'])): ?>
                            <label class="basic-editor-check">
                                <input type="checkbox" name="remove_hero_image" value="1"> ลบภาพเดิม
                            </label>
                        <?php endif; ?>
                    </div>

                    <div class="basic-editor-template-bar" aria-label="เครื่องมือแทรกโครงเนื้อหา">
                        <button type="button" class="btn btn-sm btn-outline" data-basic-template="section">
                            <i data-lucide="heading-2" style="width:14px;height:14px"></i> เพิ่มหัวข้อ
                        </button>
                        <button type="button" class="btn btn-sm btn-outline" data-basic-template="list">
                            <i data-lucide="list-checks" style="width:14px;height:14px"></i> เพิ่มรายการ
                        </button>
                        <button type="button" class="btn btn-sm btn-outline" data-basic-template="table">
                            <i data-lucide="table-2" style="width:14px;height:14px"></i> เพิ่มตาราง
                        </button>
                    </div>

                    <div class="form-group">
                        <label>เนื้อหาหลัก</label>
                        <textarea id="basicContentEditor" name="content" class="form-control rich-editor" rows="16"><?= e($currentPageItem['content']) ?></textarea>
                        <small class="basic-editor-help">ใช้ปุ่มด้านบนเพื่อเริ่มโครงเนื้อหาได้เร็ว หรือใช้ toolbar ของ editor สำหรับรูปภาพ ตาราง และอัลบั้มรูป</small>
                        <?php if ($slug === 'personnel'): ?>
                            <small class="basic-editor-help">รูปบุคลากรแนะนำ <?= PERSONNEL_PHOTO_SIZE ?> เผื่อที่เหนือศีรษะประมาณ 10–15%</small>
                        <?php endif; ?>
                    </div>

                    <div class="form-actions basic-editor-actions">
                        <button type="submit" class="btn btn-primary">
                            <i data-lucide="save" style="width:18px;height:18px"></i> บันทึกข้อมูล
                        </button>
                        <a href="<?= e($currentPageItem['url']) ?>" class="btn btn-outline" target="_blank">
                            <i data-lucide="external-link" style="width:18px;height:18px"></i> ดูหน้าเว็บ
                        </a>
                    </div>
                </div>
            </section>
        </form>

        <aside class="basic-editor-helper card">
            <div class="basic-editor-preview-card" data-basic-live-preview style="--preview-accent:<?= e($currentPageItem['accent_color']) ?>;--preview-radius:<?= (int)$currentPageItem['card_radius'] ?>px;">
                <div class="basic-editor-preview-icon">
                    <i data-lucide="<?= e($currentPageItem['icon']) ?>" style="width:24px;height:24px"></i>
                </div>
                <span data-basic-preview-output="kicker"><?= e($currentPageItem['hero_kicker']) ?></span>
                <h2 data-basic-preview-output="title"><?= e($currentPageItem['page_title']) ?></h2>
                <p data-basic-preview-output="intro"><?= e(truncateText($currentPageItem['intro_text'] ?: $currentPageItem['summary_text'], 130)) ?></p>
                <div>
                    <span class="badge <?= ($currentPageItem['is_active'] ?? 1) ? 'badge-success' : 'badge-warning' ?>">
                        <?= ($currentPageItem['is_active'] ?? 1) ? 'เผยแพร่' : 'ซ่อน' ?>
                    </span>
                    <span class="badge badge-info"><span data-basic-preview-output="highlight-count"><?= count($currentPageItem['highlights']) ?></span> ประเด็น</span>
                </div>
            </div>
            <div class="basic-editor-live-sheet">
                <strong>ตัวอย่างระหว่างแก้ไข</strong>
                <div class="basic-editor-mini-card" data-basic-preview-card>
                    <span data-basic-preview-output="summary-title"><?= e($currentPageItem['summary_title']) ?></span>
                    <p data-basic-preview-output="summary-text"><?= e(truncateText($currentPageItem['summary_text'], 120)) ?></p>
                </div>
            </div>
            <div class="basic-editor-guide">
                <h3>แนวทางเขียนให้อ่านง่าย</h3>
                <ul>
                    <li>เริ่มด้วยสรุปสั้น 1-2 ประโยค</li>
                    <li>แบ่งเนื้อหาเป็นหัวข้อย่อยชัดเจน</li>
                    <li>ใช้รายการ bullet กับข้อมูลที่ต้องสแกนเร็ว</li>
                    <li>ใช้ตารางเมื่อมีข้อมูลเปรียบเทียบหลายแถว</li>
                </ul>
            </div>
        </aside>
    </div>
<?php else: ?>
    <div class="card">
        <div class="card-header">
            <h2>หัวข้อข้อมูลพื้นฐานทั้งหมด</h2>
            <span class="badge badge-info"><?= count($pages) ?> รายการ</span>
        </div>
        <div class="card-body">
            <div class="basic-pages-grid">
                <?php foreach ($pages as $pageItem): ?>
                    <article class="basic-page-tile">
                        <div class="basic-page-tile-icon">
                            <i data-lucide="<?= e($pageItem['icon']) ?>" style="width:22px;height:22px"></i>
                        </div>
                        <div class="basic-page-tile-body">
                            <div class="basic-page-tile-top">
                                <span class="badge <?= ($pageItem['is_active'] ?? 1) ? 'badge-success' : 'badge-warning' ?>">
                                    <?= ($pageItem['is_active'] ?? 1) ? 'เผยแพร่' : 'ซ่อน' ?>
                                </span>
                                <span class="badge badge-info"><?= e($pageItem['slug']) ?></span>
                            </div>
                            <h3><?= e($pageItem['menu_title']) ?></h3>
                            <p><?= e(truncateText($pageItem['intro_text'], 120)) ?></p>
                            <div class="basic-page-tile-meta">
                                <span><i data-lucide="calendar-clock" style="width:14px;height:14px"></i> <?= e(thaiDateShort($pageItem['updated_at'])) ?></span>
                                <span><i data-lucide="layout-list" style="width:14px;height:14px"></i> <?= count($pageItem['highlights']) ?> ประเด็น</span>
                            </div>
                            <div class="basic-page-tile-actions">
                                <a href="?action=edit&slug=<?= e($pageItem['slug']) ?>" class="btn btn-primary btn-sm">
                                    <i data-lucide="edit" style="width:14px;height:14px"></i> แก้ไข
                                </a>
                                <?php if ($visualUrl = $visualBuilderUrls['basic:'.$pageItem['slug']] ?? null): ?>
                                    <a href="<?= e($visualUrl) ?>" class="btn btn-outline btn-sm">Visual Builder</a>
                                <?php endif; ?>
                                <a href="<?= e($pageItem['url']) ?>" class="btn btn-outline btn-sm" target="_blank">
                                    <i data-lucide="external-link" style="width:14px;height:14px"></i> ดูหน้าเว็บ
                                </a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
<?php endif; ?>

    </div></main>
<script src="<?= e(assetUrl('admin/js/admin.js')) ?>"></script>
<script>lucide.createIcons();</script>
</body></html>
