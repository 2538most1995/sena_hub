<?php
/**
 * Admin - จัดการแบนเนอร์
 */
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$adminTitle = 'จัดการแบนเนอร์';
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
        header('Location: ' . BASE_URL . '/admin/banners.php');
        exit;
    }

    if (($_POST['form_action'] ?? '') === 'delete') {
        $deleteId = intval($_POST['id'] ?? 0);
        if ($deleteId > 0) {
            $stmt = $db->prepare("SELECT image FROM banners WHERE id = ?");
            $stmt->execute([$deleteId]);
            $deleted = $stmt->fetch();
            if (!empty($deleted['image'])) {
                deleteStoredUploadFile($deleted['image']);
            }
            $db->prepare("DELETE FROM banners WHERE id = ?")->execute([$deleteId]);
            $_SESSION['message'] = 'ลบแบนเนอร์เรียบร้อยแล้ว';
            $_SESSION['message_type'] = 'success';
        }
        header('Location: ' . BASE_URL . '/admin/banners.php');
        exit;
    }

    $title = $_POST['title'] ?? '';
    $subtitle = $_POST['subtitle'] ?? '';
    $link = $_POST['link'] ?? '';
    $sort_order = intval($_POST['sort_order'] ?? 0);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $currentImage = trim((string)($_POST['current_image'] ?? ''));
    $image = $currentImage;
    
    if (!empty($_FILES['image']['name'])) {
        $upload = uploadFile($_FILES['image'], 'banners');
        if ($upload['success']) {
            $image = $upload['path'];
            if ($currentImage !== '' && $currentImage !== $image) {
                deleteStoredUploadFile($currentImage);
            }
        } else {
            $_SESSION['message'] = $upload['message'];
            $_SESSION['message_type'] = 'danger';
            $redirectTarget = ($_POST['form_action'] ?? 'add') === 'edit'
                ? BASE_URL . '/admin/banners.php?action=edit&id=' . intval($_POST['id'] ?? 0)
                : BASE_URL . '/admin/banners.php?action=add';
            header('Location: ' . $redirectTarget);
            exit;
        }
    }
    
    if ($_POST['form_action'] === 'add') {
        $stmt = $db->prepare("INSERT INTO banners (title, subtitle, image, link, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$title, $subtitle, $image, $link, $sort_order, $is_active]);
        $_SESSION['message'] = 'เพิ่มแบนเนอร์เรียบร้อยแล้ว';
        $_SESSION['message_type'] = 'success';
    } elseif ($_POST['form_action'] === 'edit') {
        $stmt = $db->prepare("UPDATE banners SET title=?, subtitle=?, image=?, link=?, sort_order=?, is_active=? WHERE id=?");
        $stmt->execute([$title, $subtitle, $image, $link, $sort_order, $is_active, $_POST['id']]);
        $_SESSION['message'] = 'แก้ไขแบนเนอร์เรียบร้อยแล้ว';
        $_SESSION['message_type'] = 'success';
    }
    header('Location: ' . BASE_URL . '/admin/banners.php');
    exit;
}

if ($action === 'delete' && $id) {
    $_SESSION['message'] = 'กรุณากดปุ่มลบจากรายการเพื่อยืนยันความปลอดภัย';
    $_SESSION['message_type'] = 'danger';
    header('Location: ' . BASE_URL . '/admin/banners.php');
    exit;
}

$item = null;
if ($action === 'edit' && $id) {
    $item = $db->prepare("SELECT * FROM banners WHERE id = ?");
    $item->execute([$id]);
    $item = $item->fetch();
}

$items = [];
if ($action === 'list') {
    $items = $db->query("SELECT * FROM banners ORDER BY sort_order ASC")->fetchAll();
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
        <h2>แบนเนอร์ทั้งหมด (<?= count($items) ?>)</h2>
        <a href="?action=add" class="btn btn-primary btn-sm"><i data-lucide="plus" style="width:16px;height:16px"></i> เพิ่มแบนเนอร์</a>
    </div>
    <div class="card-body" style="padding:0; overflow-x:auto;">
        <table class="data-table">
            <thead><tr><th style="width:88px">ลาก</th><th>รูป</th><th>หัวข้อ</th><th>ลำดับ</th><th>สถานะ</th><th>จัดการ</th></tr></thead>
            <tbody data-sortable-list data-sortable-entity="banners" data-sortable-mode="flat">
                <?php foreach ($items as $i => $n): ?>
                <tr data-sortable-id="<?= (int)$n['id'] ?>">
                    <td data-sequence-cell><span class="drag-handle"><i data-lucide="grip-vertical" style="width:16px;height:16px"></i><?= $i + 1 ?></span></td>
                    <td><?php if ($n['image']): ?><img src="<?= BASE_URL ?>/<?= e($n['image']) ?>" class="thumb" style="width:120px;"><?php else: ?><div class="thumb"><i data-lucide="image" style="width:16px;height:16px;color:#ccc"></i></div><?php endif; ?></td>
                    <td><?= e($n['title'] ?: '(ไม่มีหัวข้อ)') ?></td>
                    <td><?= $n['sort_order'] ?></td>
                    <td>
                        <label class="toggle-switch ajax-status-toggle">
                            <input type="checkbox" data-table="banners" data-id="<?= $n['id'] ?>" <?= $n['is_active'] ? 'checked' : '' ?>>
                            <span class="toggle-slider"></span>
                        </label>
                    </td>
                    <td><div class="actions">
                        <a href="?action=edit&id=<?= $n['id'] ?>" class="btn btn-sm btn-warning"><i data-lucide="edit" style="width:14px;height:14px"></i></a>
                        <form method="POST" style="display:inline-flex;" data-confirm-form="ลบแบนเนอร์นี้?">
                            <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
                            <input type="hidden" name="form_action" value="delete">
                            <input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-danger" aria-label="ลบแบนเนอร์"><i data-lucide="trash-2" style="width:14px;height:14px"></i></button>
                        </form>
                    </div></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($items)): ?><tr><td colspan="6" class="empty-state"><p>ยังไม่มีแบนเนอร์</p></td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php else: ?>
<div class="card">
    <div class="card-header">
        <h2><?= $action === 'edit' ? 'แก้ไข' : 'เพิ่ม' ?>แบนเนอร์</h2>
        <a href="<?= BASE_URL ?>/admin/banners.php" class="btn btn-sm btn-outline"><i data-lucide="arrow-left" style="width:16px;height:16px"></i> กลับ</a>
    </div>
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
            <input type="hidden" name="form_action" value="<?= $action === 'edit' ? 'edit' : 'add' ?>">
            <?php if ($item): ?><input type="hidden" name="id" value="<?= $item['id'] ?>"><?php endif; ?>
            
            <?php renderAdminMediaImageField([
                'label' => 'รูปภาพแบนเนอร์ (ขนาดแนะนำ: 1320x520 หรือ 2640x1040 อัตราส่วน 33:13)',
                'value' => $item['image'] ?? '',
                'required' => $action === 'add',
                'preview_class' => 'admin-media-preview-wide',
                'note' => 'เลือกภาพแบนเนอร์จาก Media Library หรืออัปโหลดภาพใหม่เข้าคลังแล้วใช้ได้ทันที',
            ]); ?>
            <div class="form-row">
                <div class="form-group"><label>หัวข้อ (แสดงบนแบนเนอร์)</label><input type="text" name="title" class="form-control" value="<?= e($item['title'] ?? '') ?>"></div>
                <div class="form-group"><label>คำอธิบาย</label><input type="text" name="subtitle" class="form-control" value="<?= e($item['subtitle'] ?? '') ?>"></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label>ลิงก์ (URL)</label><input type="text" name="link" class="form-control" value="<?= e($item['link'] ?? '') ?>" placeholder="https://..."></div>
                <div class="form-group"><label>ลำดับการแสดง</label><input type="number" name="sort_order" class="form-control" value="<?= e($item['sort_order'] ?? 0) ?>"></div>
            </div>
            <div class="toggle-grid">
                <div class="toggle-field">
                    <div class="toggle-copy">
                        <strong>แสดงผล</strong>
                        <span>เปิดใช้งานแบนเนอร์นี้บนหน้าแรกของเว็บไซต์</span>
                    </div>
                    <label class="toggle-switch">
                        <input type="checkbox" name="is_active" value="1" <?= ($item['is_active'] ?? 1) ? 'checked' : '' ?>>
                        <span class="toggle-slider"></span>
                    </label>
                </div>
            </div>
            <div class="form-actions"><button type="submit" class="btn btn-primary"><i data-lucide="save" style="width:18px;height:18px"></i> บันทึก</button><a href="<?= BASE_URL ?>/admin/banners.php" class="btn btn-outline">ยกเลิก</a></div>
        </form>
    </div>
</div>
<?php endif; ?>
    </div></main>
<script src="<?= e(assetUrl('admin/js/admin.js')) ?>"></script>
<script>lucide.createIcons();</script>
</body></html>
