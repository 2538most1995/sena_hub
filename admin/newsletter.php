<?php
/**
 * Admin - จัดการจดหมายข่าว
 */
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/sena_operations.php';
require_once __DIR__ . '/../includes/gdrive_storage.php';
requireLogin();

$adminTitle = 'จัดการจดหมายข่าว';
$db = getDB();
$action = $_GET['action'] ?? 'list';
$id = intval($_GET['id'] ?? 0);
$message = $_SESSION['message'] ?? '';
$messageType = $_SESSION['message_type'] ?? 'success';
unset($_SESSION['message']);
unset($_SESSION['message_type']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken((string)($_POST['csrf_token'] ?? ''))) {
        $_SESSION['message'] = 'แบบฟอร์มหมดอายุ กรุณาลองอีกครั้ง';
        $_SESSION['message_type'] = 'danger';
        header('Location: ' . BASE_URL . '/admin/newsletter.php');
        exit;
    }

    if (($_POST['form_action'] ?? '') === 'delete') {
        $deleteId = intval($_POST['id'] ?? 0);
        if ($deleteId > 0) {
            $stmt = $db->prepare("SELECT image, content FROM newsletters WHERE id = ?");
            $stmt->execute([$deleteId]);
            $deleted = $stmt->fetch();
            if (!empty($deleted['image']) && !gdriveIsUrl((string)$deleted['image'])) {
                deleteStoredUploadFile($deleted['image']);
            }
            $db->prepare("DELETE FROM newsletters WHERE id = ?")->execute([$deleteId]);
            senaSafeAudit($db, 'newsletter_delete', $deleteId, 'newsletters');
            $trashedDrive = $deleted ? gdriveTrashUrlsIfUnused($db, array_merge(
                [(string)($deleted['image'] ?? '')],
                gdriveExtractAllFileIdsFromHtml((string)($deleted['content'] ?? ''))
            )) : 0;
            $_SESSION['message'] = 'ลบจดหมายข่าวเรียบร้อยแล้ว' . ($trashedDrive > 0 ? " (ย้ายไฟล์ใน Google Drive ลงถังขยะ {$trashedDrive} ไฟล์)" : '');
            $_SESSION['message_type'] = 'success';
        }
        header('Location: ' . BASE_URL . '/admin/newsletter.php');
        exit;
    }

    $title = $_POST['title'] ?? '';
    $content = sanitizeRichContent($_POST['content'] ?? '');
    $excerpt = $_POST['excerpt'] ?? '';
    $category_id = intval($_POST['category_id'] ?? 0) ?: null;
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $currentImage = trim((string)($_POST['current_image'] ?? ''));
    $image = $currentImage;
    
    $uploadedToDrive = false;
    $uploadNotice = '';
    if (!empty($_FILES['image']['name'])) {
        $upload = gdriveHandleAdminUpload($db, $_FILES['image'], 'newsletters', '', 'newsletters', true, (string)$title);
        if (!empty($upload['success'])) {
            if (($upload['storage'] ?? '') === 'gdrive') {
                $image = (string)$upload['image_url'];
                $uploadedToDrive = true;
                if ($currentImage !== '' && !gdriveIsUrl($currentImage)) {
                    deleteStoredUploadFile($currentImage);
                }
            } else {
                $image = (string)$upload['path'];
                if ($currentImage !== '' && $currentImage !== $image && !gdriveIsUrl($currentImage)) {
                    deleteStoredUploadFile($currentImage);
                }
            }
            $uploadNotice = (string)($upload['notice'] ?? '');
        } else {
            $_SESSION['message'] = (string)($upload['message'] ?? 'อัปโหลดรูปไม่สำเร็จ');
            $_SESSION['message_type'] = 'danger';
            $redirectTarget = ($_POST['form_action'] ?? 'add') === 'edit'
                ? BASE_URL . '/admin/newsletter.php?action=edit&id=' . intval($_POST['id'] ?? 0)
                : BASE_URL . '/admin/newsletter.php?action=add';
            header('Location: ' . $redirectTarget);
            exit;
        }
    }
    
    $driveSuffix = $uploadedToDrive ? ' (เก็บรูปบน Google Drive แล้ว)' : ($uploadNotice !== '' ? ' · ' . $uploadNotice : '');
    if ($_POST['form_action'] === 'add') {
        $stmt = $db->prepare("INSERT INTO newsletters (title, content, excerpt, image, category_id, is_active, author_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$title, $content, $excerpt, $image, $category_id, $is_active, $_SESSION['admin_id']]);
        senaSafeAudit($db, 'newsletter_add', (int)$db->lastInsertId(), (string)$title);
        $_SESSION['message'] = 'เพิ่มจดหมายข่าวเรียบร้อยแล้ว' . $driveSuffix;
        $_SESSION['message_type'] = 'success';
    } elseif ($_POST['form_action'] === 'edit') {
        $oldStmt = $db->prepare("SELECT image, content FROM newsletters WHERE id = ?");
        $oldStmt->execute([intval($_POST['id'] ?? 0)]);
        $oldRow = $oldStmt->fetch() ?: [];
        $stmt = $db->prepare("UPDATE newsletters SET title=?, content=?, excerpt=?, image=?, category_id=?, is_active=? WHERE id=?");
        $stmt->execute([$title, $content, $excerpt, $image, $category_id, $is_active, $_POST['id']]);
        senaSafeAudit($db, 'newsletter_edit', intval($_POST['id'] ?? 0), (string)$title);
        $trashedOld = gdriveTrashUrlsIfUnused($db, array_merge(
            [(string)($oldRow['image'] ?? '')],
            gdriveExtractAllFileIdsFromHtml((string)($oldRow['content'] ?? ''))
        ));
        $_SESSION['message'] = 'แก้ไขจดหมายข่าวเรียบร้อยแล้ว' . $driveSuffix . ($trashedOld > 0 ? " · ย้ายรูปเดิมใน Drive ลงถังขยะ {$trashedOld} ไฟล์" : '');
        $_SESSION['message_type'] = 'success';
    }
    header('Location: ' . BASE_URL . '/admin/newsletter.php');
    exit;
}

if ($action === 'delete' && $id) {
    $_SESSION['message'] = 'กรุณากดปุ่มลบจากรายการเพื่อยืนยันความปลอดภัย';
    $_SESSION['message_type'] = 'danger';
    header('Location: ' . BASE_URL . '/admin/newsletter.php');
    exit;
}

$categories = getCategoriesByType('newsletter');

$item = null;
if ($action === 'edit' && $id) {
    $stmt = $db->prepare("SELECT * FROM newsletters WHERE id = ?");
    $stmt->execute([$id]);
    $item = $stmt->fetch();
}

$items = [];
$listPage = max(1, (int)($_GET['page'] ?? 1));
$listPerPage = 40;
$listTotalItems = 0;
$listTotalPages = 1;
if ($action === 'list') {
    $listTotalItems = (int)$db->query("SELECT COUNT(*) FROM newsletters")->fetchColumn();
    $listTotalPages = max(1, (int)ceil($listTotalItems / $listPerPage));
    $listPage = min($listPage, $listTotalPages);
    $offset = ($listPage - 1) * $listPerPage;
    $items = $db->query("
        SELECT n.*, c.name as category_name
        FROM newsletters n
        LEFT JOIN categories c ON n.category_id = c.id
        ORDER BY n.created_at DESC, n.id DESC
        LIMIT {$listPerPage} OFFSET {$offset}
    ")->fetchAll();
}

include __DIR__ . '/includes/admin_header.php';
include __DIR__ . '/includes/admin_sidebar.php';
?>

<?php if ($message): ?>
<div class="alert alert-<?= e($messageType) ?>"><i data-lucide="<?= $messageType === 'danger' ? 'alert-circle' : 'check-circle' ?>" style="width:18px;height:18px;flex-shrink:0"></i> <?= e($message) ?></div>
<?php endif; ?>

<?php if ($action === 'list'): ?>
<div class="card">
    <div class="card-header">
        <h2>จดหมายข่าวทั้งหมด (<?= number_format($listTotalItems) ?>)</h2>
        <div style="display:flex; gap:10px; flex-wrap:wrap;">
            <a href="<?= BASE_URL ?>/admin/categories.php" class="btn btn-sm btn-outline"><i data-lucide="folders" style="width:16px;height:16px"></i> จัดการหมวดหมู่</a>
            <a href="?action=add" class="btn btn-primary btn-sm"><i data-lucide="plus" style="width:16px;height:16px"></i> เพิ่มใหม่</a>
        </div>
    </div>
    <div class="card-body" style="padding:0; overflow-x:auto;">
        <table class="data-table">
            <thead><tr><th>#</th><th>รูป</th><th>หัวข้อ</th><th>หมวดหมู่</th><th>สถานะ</th><th>วันที่</th><th>จัดการ</th></tr></thead>
            <tbody>
                <?php foreach ($items as $i => $n): ?>
                <tr>
                    <td><?= (($listPage - 1) * $listPerPage) + $i + 1 ?></td>
                    <td><?php if ($n['image']): ?><img src="<?= e(normalizeRichContentUrl($n['image'])) ?>" class="thumb"><?php else: ?><div class="thumb" style="background:#f1f5f9;display:flex;align-items:center;justify-content:center;"><i data-lucide="image" style="width:16px;height:16px;color:#ccc"></i></div><?php endif; ?></td>
                    <td style="max-width:300px;"><?= e(truncateText($n['title'], 60)) ?></td>
                    <td><span class="badge badge-info"><?= e($n['category_name'] ?? '-') ?></span></td>
                    <td>
                        <label class="toggle-switch ajax-status-toggle">
                            <input type="checkbox" data-table="newsletters" data-id="<?= $n['id'] ?>" <?= $n['is_active'] ? 'checked' : '' ?>>
                            <span class="toggle-slider"></span>
                        </label>
                    </td>
                    <td style="white-space:nowrap;"><?= thaiDateShort($n['created_at']) ?></td>
                    <td><div class="actions">
                        <a href="?action=edit&id=<?= $n['id'] ?>" class="btn btn-sm btn-warning"><i data-lucide="edit" style="width:14px;height:14px"></i></a>
                        <form method="POST" style="display:inline-flex;" data-confirm-form="ลบจดหมายข่าวนี้?">
                            <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
                            <input type="hidden" name="form_action" value="delete">
                            <input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-danger" aria-label="ลบจดหมายข่าว"><i data-lucide="trash-2" style="width:14px;height:14px"></i></button>
                        </form>
                    </div></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($items)): ?><tr><td colspan="7" class="empty-state"><p>ยังไม่มีจดหมายข่าว</p></td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php renderAdminPagination($listPage, $listTotalPages, $listTotalItems); ?>
</div>
<?php else: ?>
<div class="card">
    <div class="card-header">
        <h2><?= $action === 'edit' ? 'แก้ไข' : 'เพิ่ม' ?>จดหมายข่าว</h2>
        <a href="<?= BASE_URL ?>/admin/newsletter.php" class="btn btn-sm btn-outline"><i data-lucide="arrow-left" style="width:16px;height:16px"></i> กลับ</a>
    </div>
    <div class="card-body">
        <?php renderAdminDriveStatusBanner($db, 'newsletters'); ?>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
            <input type="hidden" name="form_action" value="<?= $action === 'edit' ? 'edit' : 'add' ?>">
            <?php if ($item): ?><input type="hidden" name="id" value="<?= $item['id'] ?>"><?php endif; ?>
            
            <div class="form-group"><label>หัวข้อ *</label><input type="text" name="title" class="form-control" value="<?= e($item['title'] ?? '') ?>" required></div>
            <div class="form-row">
                <div class="form-group">
                    <label>หมวดหมู่</label>
                    <select name="category_id" class="form-control">
                        <option value="">-- เลือกหมวดหมู่ --</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= ($item['category_id'] ?? '') == $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small style="display:block;margin-top:8px;color:var(--admin-text-muted);">หากยังไม่มีหมวดหมู่ที่ต้องการ สามารถเพิ่มหรือแก้ไขได้ที่ <a href="<?= BASE_URL ?>/admin/categories.php" style="color:var(--admin-primary);font-weight:600;">หน้าจัดการหมวดหมู่</a></small>
                </div>
                <?php renderAdminMediaImageField([
                    'label' => 'รูปภาพจดหมายข่าว',
                    'value' => $item['image'] ?? '',
                    'note' => 'ใช้รูปจากคลังกลางหรืออัปโหลดรูปใหม่สำหรับจดหมายข่าว',
                ]); ?>
            </div>
            <div class="form-group"><label>คำอธิบายสั้น</label><input type="text" name="excerpt" class="form-control" value="<?= e($item['excerpt'] ?? '') ?>"></div>
            <div class="form-group"><label>เนื้อหา</label><textarea name="content" class="form-control rich-editor" rows="10"><?= e($item['content'] ?? '') ?></textarea><small style="display:block;margin-top:8px;color:var(--admin-text-muted);">รองรับการฝัง `iframe` จากโดเมนที่อนุญาต เช่น YouTube, Google Maps, Google Docs, Facebook และ Canva รวมถึงปุ่ม `อัลบั้มกริด` สำหรับจัดรูปภาพแบบ 2x2, 3x3 และ 4x4</small></div>
            <div class="toggle-grid">
                <div class="toggle-field">
                    <div class="toggle-copy">
                        <strong>เผยแพร่</strong>
                        <span>แสดงจดหมายข่าวนี้บนหน้าเว็บไซต์</span>
                    </div>
                    <label class="toggle-switch">
                        <input type="checkbox" name="is_active" value="1" <?= ($item['is_active'] ?? 1) ? 'checked' : '' ?>>
                        <span class="toggle-slider"></span>
                    </label>
                </div>
            </div>
            <div class="form-actions"><button type="submit" class="btn btn-primary"><i data-lucide="save" style="width:18px;height:18px"></i> บันทึก</button><a href="<?= BASE_URL ?>/admin/newsletter.php" class="btn btn-outline">ยกเลิก</a></div>
        </form>
    </div>
</div>
<?php endif; ?>
    </div></main>
<script src="<?= e(assetUrl('admin/js/admin.js')) ?>"></script>
<script>lucide.createIcons();</script>
</body></html>
