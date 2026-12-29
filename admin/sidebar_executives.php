<?php
/**
 * Admin - จัดการผู้บริหาร (Sidebar)
 */
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$adminTitle = 'จัดการผู้บริหาร';
$db = getDB();
$action = $_GET['action'] ?? 'list';
$adminLoadMediaPicker = $action === 'add' || $action === 'edit';
$adminLoadRichEditor = false;
$id = intval($_GET['id'] ?? 0);
$message = $_SESSION['message'] ?? '';
$messageType = $_SESSION['message_type'] ?? 'success';
unset($_SESSION['message']);
unset($_SESSION['message_type']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken((string)($_POST['csrf_token'] ?? ''))) {
        $_SESSION['message'] = 'แบบฟอร์มหมดอายุ กรุณาลองอีกครั้ง';
        $_SESSION['message_type'] = 'danger';
        header('Location: ' . BASE_URL . '/admin/sidebar_executives.php');
        exit;
    }

    if (($_POST['form_action'] ?? '') === 'delete') {
        $deleteId = intval($_POST['id'] ?? 0);
        if ($deleteId > 0) {
            $db->prepare("DELETE FROM sidebar_executives WHERE id = ?")->execute([$deleteId]);
            $_SESSION['message'] = 'ลบผู้บริหารเรียบร้อยแล้ว';
            $_SESSION['message_type'] = 'success';
        }
        header('Location: ' . BASE_URL . '/admin/sidebar_executives.php');
        exit;
    }

    $name = trim(str_replace(["\r\n", "\r"], "\n", (string)($_POST['name'] ?? '')));
    $position = trim(str_replace(["\r\n", "\r"], "\n", (string)($_POST['position'] ?? '')));
    $name_font_size = normalizeFontSizeValue($_POST['name_font_size'] ?? 17, 17, 12, 32);
    $position_font_size = normalizeFontSizeValue($_POST['position_font_size'] ?? 13, 13, 10, 28);
    $framing = normalizePortraitFraming($_POST);
    $sort_order = intval($_POST['sort_order'] ?? 0);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $image = trim((string)($_POST['current_image'] ?? ''));
    
    if (!empty($_FILES['image']['name'])) {
        $upload = uploadFile($_FILES['image'], 'executives');
        if ($upload['success']) {
            $image = $upload['path'];
        } else {
            $_SESSION['message'] = $upload['message'];
            $_SESSION['message_type'] = 'danger';
            $redirectTarget = ($_POST['form_action'] ?? 'add') === 'edit'
                ? BASE_URL . '/admin/sidebar_executives.php?action=edit&id=' . intval($_POST['id'] ?? 0)
                : BASE_URL . '/admin/sidebar_executives.php?action=add';
            header('Location: ' . $redirectTarget);
            exit;
        }
    }
    
    $values = [
        $name, $position, $name_font_size, $position_font_size, $image,
        $framing['position_x'], $framing['position_y'], $framing['zoom'], $framing['fit'], $sort_order, $is_active,
    ];
    if ($_POST['form_action'] === 'add') {
        $stmt = $db->prepare("INSERT INTO sidebar_executives (name, position, name_font_size, position_font_size, image, image_position_x, image_position_y, image_zoom, image_fit, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute($values);
        $_SESSION['message'] = 'เพิ่มผู้บริหารเรียบร้อยแล้ว';
        $_SESSION['message_type'] = 'success';
    } elseif ($_POST['form_action'] === 'edit') {
        $stmt = $db->prepare("UPDATE sidebar_executives SET name=?, position=?, name_font_size=?, position_font_size=?, image=?, image_position_x=?, image_position_y=?, image_zoom=?, image_fit=?, sort_order=?, is_active=? WHERE id=?");
        $stmt->execute([...$values, (int)($_POST['id'] ?? 0)]);
        $_SESSION['message'] = 'แก้ไขผู้บริหารเรียบร้อยแล้ว';
        $_SESSION['message_type'] = 'success';
    }
    header('Location: ' . BASE_URL . '/admin/sidebar_executives.php');
    exit;
}

if ($action === 'delete' && $id) {
    $_SESSION['message'] = 'กรุณากดปุ่มลบจากรายการเพื่อยืนยันความปลอดภัย';
    $_SESSION['message_type'] = 'danger';
    header('Location: ' . BASE_URL . '/admin/sidebar_executives.php');
    exit;
}

$item = null;
if ($action === 'edit' && $id) {
    $item = $db->prepare("SELECT * FROM sidebar_executives WHERE id = ?");
    $item->execute([$id]);
    $item = $item->fetch();
}

$items = [];
if ($action === 'list') {
    $items = $db->query("SELECT * FROM sidebar_executives ORDER BY sort_order ASC, id ASC")->fetchAll();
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
        <h2>ผู้บริหารทั้งหมด (<?= count($items) ?>)</h2>
        <a href="?action=add" class="btn btn-primary btn-sm"><i data-lucide="plus" style="width:16px;height:16px"></i> เพิ่มผู้บริหาร</a>
    </div>
    <div class="card-body" style="padding:0; overflow-x:auto;">
        <table class="data-table">
            <thead><tr><th style="width:88px">ลาก</th><th>รูป</th><th>ชื่อ</th><th>ตำแหน่ง</th><th>ลำดับ</th><th>สถานะ</th><th>จัดการ</th></tr></thead>
            <tbody data-sortable-list data-sortable-entity="sidebar_executives" data-sortable-mode="flat">
                <?php foreach ($items as $i => $n): ?>
                <tr data-sortable-id="<?= (int)$n['id'] ?>">
                    <td data-sequence-cell><span class="drag-handle"><i data-lucide="grip-vertical" style="width:16px;height:16px"></i><?= $i + 1 ?></span></td>
                    <td>
                        <div class="portrait-frame admin-portrait-thumb" <?= portraitFrameAttributes(normalizePortraitFraming($n)) ?>>
                            <?php if ($n['image']): ?>
                                <img src="<?= e(normalizeRichContentUrl($n['image'])) ?>" alt="<?= e($n['name']) ?>">
                            <?php else: ?>
                                <i data-lucide="user" aria-hidden="true"></i>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td><?= nl2br(e($n['name'])) ?></td>
                    <td><?= !empty($n['position']) ? nl2br(e($n['position'])) : '-' ?></td>
                    <td><?= $n['sort_order'] ?></td>
                    <td>
                        <label class="toggle-switch ajax-status-toggle">
                            <input type="checkbox" data-table="sidebar_executives" data-id="<?= $n['id'] ?>" <?= $n['is_active'] ? 'checked' : '' ?>>
                            <span class="toggle-slider"></span>
                        </label>
                    </td>
                    <td><div class="actions">
                        <a href="?action=edit&id=<?= $n['id'] ?>" class="btn btn-sm btn-warning"><i data-lucide="edit" style="width:14px;height:14px"></i></a>
                        <form method="POST" style="display:inline-flex;" data-confirm-form="ลบผู้บริหารนี้?">
                            <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
                            <input type="hidden" name="form_action" value="delete">
                            <input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-danger" aria-label="ลบผู้บริหาร"><i data-lucide="trash-2" style="width:14px;height:14px"></i></button>
                        </form>
                    </div></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($items)): ?><tr><td colspan="7" class="empty-state"><p>ยังไม่มีข้อมูลผู้บริหาร</p></td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php else: ?>
<div class="card">
    <div class="card-header">
        <h2><?= $action === 'edit' ? 'แก้ไข' : 'เพิ่ม' ?>ผู้บริหาร</h2>
        <a href="<?= BASE_URL ?>/admin/sidebar_executives.php" class="btn btn-sm btn-outline"><i data-lucide="arrow-left" style="width:16px;height:16px"></i> กลับ</a>
    </div>
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
            <input type="hidden" name="form_action" value="<?= $action === 'edit' ? 'edit' : 'add' ?>">
            <?php if ($item): ?><input type="hidden" name="id" value="<?= $item['id'] ?>"><?php endif; ?>
            
            <?php renderAdminMediaImageField([
                'label' => 'รูปผู้บริหาร',
                'value' => $item['image'] ?? '',
                'preview_id' => 'executivePortrait',
                'portrait' => normalizePortraitFraming(!empty($item['image']) ? $item : [], 'image_', 'contain'),
            ]); ?>
            <div class="form-row">
                <div class="form-group"><label>ชื่อ-นามสกุล *</label><textarea name="name" class="form-control" rows="2" required placeholder="กด Enter เพื่อขึ้นบรรทัดใหม่ได้"><?= e($item['name'] ?? '') ?></textarea><?= renderAdminFontSizeControl('name_font_size', $item['name_font_size'] ?? 17, 17, 12, 32, '[name="name"]', '.form-group') ?></div>
                <div class="form-group"><label>ตำแหน่ง</label><textarea name="position" class="form-control" rows="3" placeholder="กด Enter เพื่อขึ้นบรรทัดใหม่ได้"><?= e($item['position'] ?? '') ?></textarea><?= renderAdminFontSizeControl('position_font_size', $item['position_font_size'] ?? 13, 13, 10, 28, '[name="position"]', '.form-group') ?></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label>ลำดับการแสดง</label><input type="number" name="sort_order" class="form-control" value="<?= e($item['sort_order'] ?? 0) ?>"></div>
            </div>
            <div class="toggle-grid">
                <div class="toggle-field">
                    <div class="toggle-copy">
                        <strong>แสดงผล</strong>
                        <span>เปิดใช้งานการแสดงผลบน Sidebar ของเว็บไซต์</span>
                    </div>
                    <label class="toggle-switch">
                        <input type="checkbox" name="is_active" value="1" <?= ($item['is_active'] ?? 1) ? 'checked' : '' ?>>
                        <span class="toggle-slider"></span>
                    </label>
                </div>
            </div>
            <div class="form-actions"><button type="submit" class="btn btn-primary"><i data-lucide="save" style="width:18px;height:18px"></i> บันทึก</button><a href="<?= BASE_URL ?>/admin/sidebar_executives.php" class="btn btn-outline">ยกเลิก</a></div>
        </form>
    </div>
</div>
<?php endif; ?>
    </div></main>
<script src="<?= e(assetUrl('admin/js/admin.js')) ?>"></script>
<script>lucide.createIcons();</script>
</body></html>
