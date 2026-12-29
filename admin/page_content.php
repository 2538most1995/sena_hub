<?php
/**
 * Admin - จัดการหน้ารายงานผลการดำเนินงาน
 */
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
require_once __DIR__.'/includes/cms_visual_links.php';

$adminTitle = 'จัดการหน้ารายงานผลดำเนินงาน';
$db = getDB();
$reportPages = getReportPageDefinitions();
$hasType = isset($_GET['type']) || ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
$type = $hasType ? normalizeReportType($_GET['type'] ?? $_POST['type'] ?? 'lifelong') : '';
$message = $_SESSION['message'] ?? '';
$messageType = $_SESSION['message_type'] ?? 'success';
unset($_SESSION['message'], $_SESSION['message_type']);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verifyCsrfToken((string)($_POST['csrf_token'] ?? ''))) {
        $_SESSION['message'] = 'แบบฟอร์มหมดอายุ กรุณาลองอีกครั้ง';
        $_SESSION['message_type'] = 'danger';
        header('Location: ' . BASE_URL . '/admin/page_content.php');
        exit;
    }
    $type = normalizeReportType($_POST['type'] ?? 'lifelong');
    $definition = $reportPages[$type];
    $prefix = 'report_' . $type . '_';
    $currentHeroImage = trim((string)($_POST['current_hero_image'] ?? ''));
    $heroImage = $currentHeroImage;

    if (isset($_POST['remove_hero_image'])) {
        if ($currentHeroImage !== '') {
            deleteStoredUploadFile($currentHeroImage);
        }
        $heroImage = '';
        $currentHeroImage = '';
    }

    if (!empty($_FILES['hero_image']['name'])) {
        $upload = uploadFile($_FILES['hero_image'], 'reports');
        if (!empty($upload['success'])) {
            $heroImage = $upload['path'];
            if ($currentHeroImage !== '' && $currentHeroImage !== $heroImage) {
                deleteStoredUploadFile($currentHeroImage);
            }
        } else {
            $_SESSION['message'] = $upload['message'] ?? 'ไม่สามารถอัปโหลดรูปภาพได้';
            $_SESSION['message_type'] = 'danger';
            header('Location: ' . BASE_URL . '/admin/page_content.php?type=' . rawurlencode($type));
            exit;
        }
    }

    $introTitle = mb_substr(trim((string)($_POST['intro_title'] ?? '')), 0, 180);
    $introText = trim((string)($_POST['intro_text'] ?? ''));
    $highlightItems = implode("\n", parseLineItems($_POST['highlight_items'] ?? ''));
    $dropdownLabel = mb_substr(trim((string)($_POST['dropdown_label'] ?? '')), 0, 180);
    $dropdownLinks = trim((string)($_POST['dropdown_links'] ?? ''));
    $accentColor = normalizeHexColor($_POST['accent_color'] ?? '', $definition['accent_color']);
    $cardColumns = (string)normalizeReportCardColumns($_POST['card_columns'] ?? 3);
    $cardImageHeight = (string)normalizeReportCardImageHeight($_POST['card_image_height'] ?? 200);
    $cardRadius = (string)normalizeManagedCardRadius($_POST['card_radius'] ?? 18, 18);

    $settingsToSave = [
        $prefix . 'intro_title' => $introTitle,
        $prefix . 'intro_text' => $introText,
        $prefix . 'highlight_items' => $highlightItems,
        $prefix . 'dropdown_label' => $dropdownLabel,
        $prefix . 'dropdown_links' => $dropdownLinks,
        $prefix . 'accent_color' => $accentColor,
        $prefix . 'hero_image' => $heroImage,
        $prefix . 'card_columns' => $cardColumns,
        $prefix . 'card_image_height' => $cardImageHeight,
        $prefix . 'card_radius' => $cardRadius,
    ];

    $stmt = $db->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?');
    foreach ($settingsToSave as $key => $value) {
        $stmt->execute([$key, $value, $value]);
    }

    $_SESSION['message'] = 'บันทึกหน้ารายงานผลดำเนินงานเรียบร้อยแล้ว';
    $_SESSION['message_type'] = 'success';
    header('Location: ' . BASE_URL . '/admin/page_content.php?type=' . rawurlencode($type));
    exit;
}

$settings = getSettings();
$current = $type !== '' ? getReportPageDisplayConfig($type, $settings) : null;

$visualBuilderUrls = cmsLegacyBuilderUrls($db);
include __DIR__ . '/includes/admin_header.php';
include __DIR__ . '/includes/admin_sidebar.php';
?>

<?php if ($message): ?>
<div class="alert alert-<?= e($messageType) ?>"><i data-lucide="<?= $messageType === 'danger' ? 'alert-circle' : 'check-circle' ?>" style="width:18px;height:18px;flex-shrink:0"></i> <?= e($message) ?></div>
<?php endif; ?>

<?php if ($type === ''): ?>
<div class="page-manager-hero">
    <div>
        <span class="admin-kicker">Report Pages</span>
        <h1>หน้ารายงานผลดำเนินงาน</h1>
        <p>แก้หัวหน้า คำอธิบาย สี รูป และรูปแบบการ์ดของหน้ารายงานแต่ละประเภทได้จากที่นี่</p>
    </div>
    <a href="<?= BASE_URL ?>/admin/pages.php" class="btn btn-outline"><i data-lucide="arrow-left" style="width:18px;height:18px"></i> กลับหน้าทั้งหมด</a>
</div>

<div class="managed-page-grid">
    <?php foreach ($reportPages as $pageType => $meta): ?>
        <?php $config = getReportPageDisplayConfig($pageType, $settings); ?>
        <article class="managed-page-card" style="--managed-accent:<?= e($config['accent_color']) ?>;">
            <div class="managed-page-card-icon"><i data-lucide="<?= e($meta['icon']) ?>" style="width:22px;height:22px"></i></div>
            <div class="managed-page-card-copy">
                <span><?= number_format(getOperationReportCount($pageType, false)) ?> รายงาน</span>
                <h3><?= e($meta['label']) ?></h3>
                <p><?= e(truncateText($config['intro_text'], 130)) ?></p>
            </div>
            <div class="managed-page-card-actions">
                <a href="<?= BASE_URL ?>/admin/page_content.php?type=<?= e($pageType) ?>" class="btn btn-primary btn-sm"><i data-lucide="edit" style="width:14px;height:14px"></i> แก้หน้า</a>
                <?php if ($visualUrl = $visualBuilderUrls['report:'.$pageType] ?? null): ?>
                    <a href="<?= e($visualUrl) ?>" class="btn btn-outline btn-sm">Visual Builder</a>
                <?php endif; ?>
                <a href="<?= e($meta['url']) ?>" class="btn btn-outline btn-sm" target="_blank"><i data-lucide="external-link" style="width:14px;height:14px"></i></a>
            </div>
        </article>
    <?php endforeach; ?>
</div>
<?php else: ?>
<div class="page-manager-hero">
    <div>
        <span class="admin-kicker">Report Page Editor</span>
        <h1><?= e($current['label']) ?></h1>
        <p>แก้ข้อมูลหน้า สี รูปหัวหน้า และขนาดการ์ด พร้อมดูตัวอย่างระหว่างแก้ไข</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a href="<?= BASE_URL ?>/admin/page_content.php" class="btn btn-outline"><i data-lucide="arrow-left" style="width:18px;height:18px"></i> เลือกหน้า</a>
        <?php if ($visualUrl = $visualBuilderUrls['report:'.$type] ?? null): ?>
            <a href="<?= e($visualUrl) ?>" class="btn btn-outline">
                <i data-lucide="layout-template" style="width:18px;height:18px"></i> Visual Builder
            </a>
        <?php endif; ?>
        <a href="<?= e($current['url']) ?>" class="btn btn-primary" target="_blank"><i data-lucide="external-link" style="width:18px;height:18px"></i> ดูหน้าเว็บ</a>
    </div>
</div>

<div class="report-page-editor-layout">
    <form method="POST" enctype="multipart/form-data" class="report-page-editor-form" data-report-page-form>
        <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
        <input type="hidden" name="type" value="<?= e($type) ?>">

        <section class="card">
            <div class="card-header">
                <h2>ข้อมูลหัวหน้า</h2>
                <span class="badge badge-info"><?= e($current['english']) ?></span>
            </div>
            <div class="card-body">
                <div class="form-group">
                    <label>หัวข้อเกริ่นนำ</label>
                    <input type="text" name="intro_title" class="form-control" maxlength="180" value="<?= e($current['intro_title']) ?>" data-report-preview-input="intro-title">
                </div>
                <div class="form-group">
                    <label>ข้อความแนะนำ</label>
                    <textarea name="intro_text" class="form-control" rows="4" data-report-preview-input="intro-text"><?= e($current['intro_text']) ?></textarea>
                </div>
                <div class="form-group">
                    <label>ประเด็นไฮไลต์ (1 บรรทัดต่อ 1 ข้อ)</label>
                    <textarea name="highlight_items" class="form-control" rows="5" data-report-preview-input="highlights"><?= e($current['highlight_text']) ?></textarea>
                </div>
                <div class="form-row">
                    <?php renderAdminMediaImageField([
                        'label' => 'รูปหัวหน้า/รูปประกอบ',
                        'hidden_name' => 'current_hero_image',
                        'file_name' => 'hero_image',
                        'value' => $current['hero_image'],
                        'note' => 'เลือกภาพจาก Media Library หรืออัปโหลดภาพใหม่สำหรับหัวหน้ารายงาน',
                    ]); ?>
                    <?php if ($current['hero_image'] !== ''): ?>
                        <label class="basic-editor-check"><input type="checkbox" name="remove_hero_image" value="1"> ลบรูปเดิม</label>
                    <?php endif; ?>
                    <div class="form-group">
                        <label>โทนสีหน้า</label>
                        <input type="color" name="accent_color" class="form-control color-input" value="<?= e($current['accent_color']) ?>" data-report-preview-input="accent">
                    </div>
                </div>
            </div>
        </section>

        <section class="card">
            <div class="card-header"><h2>การ์ดและลิงก์</h2></div>
            <div class="card-body">
                <div class="form-row">
                    <div class="form-group">
                        <label>จำนวนคอลัมน์การ์ด</label>
                        <input type="range" name="card_columns" min="1" max="4" step="1" class="form-control" value="<?= (int)$current['card_columns'] ?>" data-report-preview-input="columns">
                    </div>
                    <div class="form-group">
                        <label>ความสูงรูปการ์ด</label>
                        <input type="range" name="card_image_height" min="140" max="360" step="10" class="form-control" value="<?= (int)$current['card_image_height'] ?>" data-report-preview-input="image-height">
                    </div>
                    <div class="form-group">
                        <label>ความโค้งการ์ด</label>
                        <input type="range" name="card_radius" min="8" max="32" step="1" class="form-control" value="<?= (int)$current['card_radius'] ?>" data-report-preview-input="radius">
                    </div>
                </div>
                <div class="form-group">
                    <label>ข้อความบนปุ่ม Dropdown</label>
                    <input type="text" name="dropdown_label" class="form-control" value="<?= e($current['dropdown_label'] ?? '') ?>" placeholder="เช่น เอกสารที่เกี่ยวข้อง">
                </div>
                <div class="form-group">
                    <label>รายการลิงก์ Dropdown (ชื่อลิงก์ | URL แบบ 1 บรรทัดต่อ 1 ลิงก์)</label>
                    <textarea name="dropdown_links" class="form-control" rows="4" placeholder="ดาวน์โหลดเอกสาร PDF | /files/doc1.pdf"><?= e($current['dropdown_links_raw'] ?? '') ?></textarea>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><i data-lucide="save" style="width:18px;height:18px"></i> บันทึกหน้า</button>
                    <a href="<?= BASE_URL ?>/admin/reports.php?type=<?= e($type) ?>" class="btn btn-outline"><i data-lucide="clipboard-list" style="width:18px;height:18px"></i> จัดการรายการรายงาน</a>
                </div>
            </div>
        </section>
    </form>

    <aside class="report-page-preview-panel card" data-report-page-preview style="--preview-accent:<?= e($current['accent_color']) ?>;--preview-radius:<?= (int)$current['card_radius'] ?>px;--preview-image-height:<?= (int)$current['card_image_height'] ?>px;">
        <div class="card-header"><h2>ตัวอย่างระหว่างแก้ไข</h2></div>
        <div class="card-body">
            <div class="report-preview-cover">
                <div class="report-preview-icon"><i data-lucide="<?= e($current['icon']) ?>" style="width:24px;height:24px"></i></div>
                <span><?= e($current['english']) ?></span>
                <h3><?= e($current['label']) ?></h3>
            </div>
            <div class="report-preview-media" data-report-preview-image>
                <?php if ($current['hero_image'] !== ''): ?>
                    <img src="<?= BASE_URL ?>/<?= e($current['hero_image']) ?>" alt="">
                <?php else: ?>
                    <i data-lucide="image" style="width:28px;height:28px"></i>
                <?php endif; ?>
            </div>
            <div class="report-preview-copy">
                <h4 data-report-preview-output="intro-title"><?= e($current['intro_title']) ?></h4>
                <p data-report-preview-output="intro-text"><?= e($current['intro_text']) ?></p>
                <div class="report-preview-highlights" data-report-preview-output="highlight-list"></div>
            </div>
            <div class="report-preview-meta">
                <span><strong data-report-preview-output="highlight-count"><?= count($current['highlight_items']) ?></strong> ไฮไลต์</span>
                <span><strong data-report-preview-output="columns"><?= (int)$current['card_columns'] ?></strong> คอลัมน์</span>
                <span><strong data-report-preview-output="image-height"><?= (int)$current['card_image_height'] ?>px</strong> รูป</span>
                <span><strong data-report-preview-output="radius"><?= (int)$current['card_radius'] ?>px</strong> มุม</span>
            </div>
            <div class="report-preview-grid" data-report-preview-grid style="grid-template-columns:repeat(<?= (int)$current['card_columns'] ?>, minmax(0, 1fr));">
                <div></div><div></div><div></div><div></div>
            </div>
        </div>
    </aside>
</div>
<?php endif; ?>

</div></main>
<script src="<?= e(assetUrl('admin/js/admin.js')) ?>"></script>
<script>lucide.createIcons();</script>
</body></html>
