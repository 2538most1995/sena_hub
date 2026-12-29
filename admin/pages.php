<?php
/**
 * Admin - จัดการหน้าเว็บไซต์
 */
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/sena_operations.php';
requireLogin();
require_once __DIR__.'/includes/cms_visual_links.php';

$adminTitle = 'จัดการหน้าเว็บไซต์';
$db = getDB();
$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);
$message = $_SESSION['message'] ?? '';
$messageType = $_SESSION['message_type'] ?? 'success';
unset($_SESSION['message'], $_SESSION['message_type']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken((string)($_POST['csrf_token'] ?? ''))) {
        $_SESSION['message'] = 'แบบฟอร์มหมดอายุ กรุณาลองอีกครั้ง';
        $_SESSION['message_type'] = 'danger';
        header('Location: ' . BASE_URL . '/admin/pages.php');
        exit;
    }

    $formAction = $_POST['form_action'] ?? 'add';
    if ($formAction === 'delete') {
        $deleteId = (int)($_POST['id'] ?? 0);
        if ($deleteId > 0) {
            $page = getCustomPageById($deleteId);
            if ($page) {
                $db->prepare('DELETE FROM homepage_sections WHERE page_id = ?')->execute([$deleteId]);
                $db->prepare('DELETE FROM menus WHERE url = ?')->execute(['/page.php?slug=' . $page['slug']]);
                $db->prepare('DELETE FROM custom_pages WHERE id = ?')->execute([$deleteId]);
                senaSafeAudit($db, 'page_delete', $deleteId, (string)($page['slug'] ?? ''));
                $_SESSION['message'] = 'ลบหน้าและ Main Content ของหน้านี้เรียบร้อยแล้ว';
                $_SESSION['message_type'] = 'success';
            }
        }
        header('Location: ' . BASE_URL . '/admin/pages.php');
        exit;
    }
    $pageId = (int)($_POST['id'] ?? 0);
    $oldSlug = normalizeCustomPageSlug($_POST['old_slug'] ?? '');
    $title = mb_substr(trim((string)($_POST['title'] ?? '')), 0, 255);
    $slug = normalizeCustomPageSlug($_POST['slug'] ?? '');
    $introText = trim((string)($_POST['intro_text'] ?? ''));
    $sortOrder = (int)($_POST['sort_order'] ?? 0);
    $isActive = isset($_POST['is_active']) ? 1 : 0;
    $addToMenu = isset($_POST['add_to_menu']);

    if ($title === '') {
        $_SESSION['message'] = 'กรุณากรอกชื่อหน้า';
        $_SESSION['message_type'] = 'danger';
        header('Location: ' . BASE_URL . '/admin/pages.php?action=' . ($formAction === 'edit' ? 'edit&id=' . $pageId : 'add'));
        exit;
    }

    if ($slug === '') {
        $slug = normalizeCustomPageSlug($title);
    }

    if ($slug === '') {
        $_SESSION['message'] = 'กรุณากรอก slug เป็นภาษาอังกฤษหรือตัวเลข เช่น about-center';
        $_SESSION['message_type'] = 'danger';
        header('Location: ' . BASE_URL . '/admin/pages.php?action=' . ($formAction === 'edit' ? 'edit&id=' . $pageId : 'add'));
        exit;
    }

    $duplicateSql = 'SELECT id FROM custom_pages WHERE slug = ?';
    $duplicateParams = [$slug];
    if ($formAction === 'edit') {
        $duplicateSql .= ' AND id <> ?';
        $duplicateParams[] = $pageId;
    }
    $duplicateStmt = $db->prepare($duplicateSql . ' LIMIT 1');
    $duplicateStmt->execute($duplicateParams);
    if ($duplicateStmt->fetch()) {
        $_SESSION['message'] = 'slug นี้ถูกใช้แล้ว กรุณาเปลี่ยนเป็นค่าอื่น';
        $_SESSION['message_type'] = 'danger';
        header('Location: ' . BASE_URL . '/admin/pages.php?action=' . ($formAction === 'edit' ? 'edit&id=' . $pageId : 'add'));
        exit;
    }

    if ($formAction === 'add') {
        $stmt = $db->prepare('INSERT INTO custom_pages (slug, title, intro_text, sort_order, is_active) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$slug, $title, $introText, $sortOrder, $isActive]);
        $pageId = (int)$db->lastInsertId();
        senaSafeAudit($db, 'page_add', $pageId, $slug);
        $_SESSION['message'] = 'เพิ่มหน้าใหม่เรียบร้อยแล้ว';
    } else {
        $stmt = $db->prepare('UPDATE custom_pages SET slug = ?, title = ?, intro_text = ?, sort_order = ?, is_active = ? WHERE id = ?');
        $stmt->execute([$slug, $title, $introText, $sortOrder, $isActive, $pageId]);
        senaSafeAudit($db, 'page_edit', $pageId, $slug);
        if ($oldSlug !== '' && $oldSlug !== $slug) {
            $oldUrl = '/page.php?slug=' . $oldSlug;
            $newUrl = '/page.php?slug=' . $slug;
            $db->prepare('UPDATE menus SET url = ?, title = ? WHERE url = ?')->execute([$newUrl, $title, $oldUrl]);
        } else {
            $db->prepare('UPDATE menus SET title = ? WHERE url = ?')->execute([$title, '/page.php?slug=' . $slug]);
        }
        $_SESSION['message'] = 'บันทึกหน้าเรียบร้อยแล้ว';
    }

    if ($addToMenu) {
        $pageUrl = '/page.php?slug=' . $slug;
        $menuStmt = $db->prepare('SELECT id FROM menus WHERE url = ? LIMIT 1');
        $menuStmt->execute([$pageUrl]);
        if (!$menuStmt->fetch()) {
            $orderStmt = $db->query('SELECT COALESCE(MAX(sort_order), 0) + 1 AS next_order FROM menus WHERE parent_id IS NULL');
            $nextOrder = (int)($orderStmt->fetch()['next_order'] ?? 99);
            $insertMenu = $db->prepare("
                INSERT INTO menus (parent_id, title, url, type, icon, target, sort_order, is_active, location, show_header, show_sidebar, show_mobile)
                VALUES (NULL, ?, ?, 'link', 'file-text', '_self', ?, 1, 'header', 1, 1, 1)
            ");
            $insertMenu->execute([$title, $pageUrl, $nextOrder]);
        }
    }

    $_SESSION['message_type'] = 'success';
    header('Location: ' . BASE_URL . '/admin/pages.php');
    exit;
}

if ($action === 'delete' && $id) {
    $_SESSION['message'] = 'กรุณากดปุ่มลบจากรายการเพื่อยืนยันความปลอดภัย';
    $_SESSION['message_type'] = 'danger';
    header('Location: ' . BASE_URL . '/admin/pages.php');
    exit;
}

$item = null;
if ($action === 'edit' && $id) {
    $item = getCustomPageById($id);
    if (!$item) {
        $_SESSION['message'] = 'ไม่พบหน้าที่ต้องการแก้ไข';
        $_SESSION['message_type'] = 'danger';
        header('Location: ' . BASE_URL . '/admin/pages.php');
        exit;
    }
}

$pages = $action === 'list' ? getManagedPageLibrary() : [];
$visualBuilderUrls = $pages ? cmsLegacyBuilderUrls($db) : [];
$pageGroups = [];
foreach ($pages as $managedPage) {
    if (in_array($managedPage['kind'],['basic','report_page'],true)) {
        parse_str((string)parse_url($managedPage['edit_url'],PHP_URL_QUERY),$editParameters);
        $managedPage['visual_key'] = $editParameters['slug'] ?? $editParameters['type'] ?? '';
    }
    $pageGroups[$managedPage['group'] ?? 'หน้าเว็บไซต์'][] = $managedPage;
}

include __DIR__ . '/includes/admin_header.php';
include __DIR__ . '/includes/admin_sidebar.php';
?>

<?php if ($message): ?>
<div class="alert alert-<?= e($messageType) ?>">
    <i data-lucide="<?= $messageType === 'danger' ? 'alert-circle' : 'check-circle' ?>" style="width:18px;height:18px;flex-shrink:0"></i>
    <?= e($message) ?>
</div>
<?php endif; ?>

<?php if ($action === 'list'): ?>
<div class="page-manager-hero">
    <div>
        <span class="admin-kicker">Page Manager</span>
        <h1>จัดการหน้าเว็บไซต์</h1>
        <p>รวมหน้าแรก หน้ากำหนดเอง ข้อมูลพื้นฐาน และหน้ารายงานไว้ในที่เดียว เพื่อแก้ไขต่อได้เร็วขึ้น</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a href="<?= BASE_URL ?>/admin/homepage_sections.php" class="btn btn-outline"><i data-lucide="layout-template" style="width:18px;height:18px"></i> Main Content หน้าแรก</a>
        <a href="?action=add" class="btn btn-primary"><i data-lucide="plus" style="width:18px;height:18px"></i> เพิ่มหน้าใหม่</a>
    </div>
</div>

<?php foreach ($pageGroups as $groupTitle => $groupPages): ?>
    <section class="card page-library-section">
        <div class="card-header">
            <h2><?= e($groupTitle) ?> (<?= count($groupPages) ?>)</h2>
        </div>
        <div class="card-body">
            <div class="managed-page-grid">
                <?php foreach ($groupPages as $page): ?>
                    <article class="managed-page-card" style="--managed-accent:<?= e($page['accent'] ?? '#0d47a1') ?>;">
                        <div class="managed-page-card-icon">
                            <i data-lucide="<?= e($page['icon'] ?? 'file-text') ?>" style="width:22px;height:22px"></i>
                        </div>
                        <div class="managed-page-card-copy">
                            <span><?= e($page['meta'] ?? $page['status'] ?? '') ?></span>
                            <h3><?= e($page['title']) ?></h3>
                            <p><?= e(truncateText($page['subtitle'] ?? '', 135)) ?></p>
                        </div>
                        <div class="managed-page-card-actions">
                            <?php
                            $visualSource = match ($page['kind'] ?? '') {
                                'home' => 'home',
                                'custom' => 'custom:'.(int)$page['id'],
                                'basic' => 'basic:'.($page['visual_key'] ?? ''),
                                'report_page' => 'report:'.($page['visual_key'] ?? ''),
                                default => '',
                            };
                            if ($visualUrl = $visualBuilderUrls[$visualSource] ?? null):
                            ?>
                                <a href="<?= e($visualUrl) ?>" class="btn btn-outline btn-sm">Visual Builder</a>
                            <?php endif; ?>
                            <a href="<?= e($page['edit_url']) ?>" class="btn btn-primary btn-sm"><i data-lucide="edit" style="width:14px;height:14px"></i> แก้ไข</a>
                            <?php if (!empty($page['content_url']) && $page['content_url'] !== $page['edit_url']): ?>
                                <a href="<?= e($page['content_url']) ?>" class="btn btn-outline btn-sm"><i data-lucide="layout-template" style="width:14px;height:14px"></i> Main Content</a>
                            <?php endif; ?>
                            <a href="<?= e($page['public_url']) ?>" class="btn btn-outline btn-sm" target="_blank"><i data-lucide="external-link" style="width:14px;height:14px"></i></a>
                            <?php if (!empty($page['delete_url']) && !empty($page['id'])): ?>
                                <form method="POST" style="display:inline-flex;" data-confirm-form="ลบหน้านี้และเนื้อหาที่เกี่ยวข้อง?">
                                    <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
                                    <input type="hidden" name="form_action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$page['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm" aria-label="ลบหน้า"><i data-lucide="trash-2" style="width:14px;height:14px"></i></button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endforeach; ?>
<?php else: ?>
<div class="card">
    <div class="card-header">
        <h2><?= $action === 'edit' ? 'แก้ไขหน้า' : 'เพิ่มหน้าใหม่' ?></h2>
        <a href="<?= BASE_URL ?>/admin/pages.php" class="btn btn-sm btn-outline"><i data-lucide="arrow-left" style="width:16px;height:16px"></i> กลับ</a>
    </div>
    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
            <input type="hidden" name="form_action" value="<?= $action === 'edit' ? 'edit' : 'add' ?>">
            <?php if ($item): ?>
                <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                <input type="hidden" name="old_slug" value="<?= e($item['slug']) ?>">
            <?php endif; ?>
            <div class="form-row">
                <div class="form-group">
                    <label>ชื่อหน้า *</label>
                    <input type="text" name="title" class="form-control" value="<?= e($item['title'] ?? '') ?>" required placeholder="เช่น แผนงานประจำปี">
                </div>
                <div class="form-group">
                    <label>Slug URL *</label>
                    <input type="text" name="slug" class="form-control" value="<?= e($item['slug'] ?? '') ?>" placeholder="annual-plan">
                    <small style="display:block;margin-top:8px;color:var(--admin-text-muted);">ใช้ภาษาอังกฤษ ตัวเลข และขีดกลาง เช่น annual-plan</small>
                </div>
            </div>
            <div class="form-group">
                <label>คำอธิบายหน้า</label>
                <textarea name="intro_text" class="form-control" rows="4" placeholder="คำอธิบายสั้นที่แสดงบนหัวหน้า"><?= e($item['intro_text'] ?? '') ?></textarea>
            </div>
            <div class="form-row">
                <div class="form-group"><label>ลำดับ</label><input type="number" name="sort_order" class="form-control" value="<?= e($item['sort_order'] ?? 0) ?>"></div>
                <div class="form-group">
                    <label>การแสดงผล</label>
                    <div class="toggle-grid" style="grid-template-columns:1fr;">
                        <div class="toggle-field">
                            <div class="toggle-copy"><strong>เผยแพร่</strong><span>ให้ผู้เข้าชมเปิดหน้านี้ได้</span></div>
                            <label class="toggle-switch"><input type="checkbox" name="is_active" value="1" <?= ($item['is_active'] ?? 1) ? 'checked' : '' ?>><span class="toggle-slider"></span></label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="toggle-grid" style="grid-template-columns:1fr;margin-bottom:20px;">
                <div class="toggle-field">
                    <div class="toggle-copy"><strong>เพิ่มในเมนูเว็บไซต์</strong><span>สร้างลิงก์ไปหน้านี้ใน Header, Sidebar และ Mobile menu อัตโนมัติ</span></div>
                    <label class="toggle-switch"><input type="checkbox" name="add_to_menu" value="1" <?= $action === 'add' ? 'checked' : '' ?>><span class="toggle-slider"></span></label>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><i data-lucide="save" style="width:18px;height:18px"></i> บันทึกหน้า</button>
                <a href="<?= BASE_URL ?>/admin/pages.php" class="btn btn-outline">ยกเลิก</a>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
    </div></main>
<script src="<?= e(assetUrl('admin/js/admin.js')) ?>"></script>
<script>lucide.createIcons();</script>
</body></html>
