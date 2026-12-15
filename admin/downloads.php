<?php
/**
 * Admin - จัดการเอกสาร/ดาวน์โหลด
 */
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$adminTitle = 'จัดการเอกสาร/ดาวน์โหลด';
$db = getDB();
$action = $_GET['action'] ?? 'list';
$id = intval($_GET['id'] ?? 0);
$message = $_SESSION['message'] ?? '';
$messageType = $_SESSION['message_type'] ?? 'success';
unset($_SESSION['message']);
unset($_SESSION['message_type']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $file_url = normalizeUrlValue($_POST['file_url'] ?? '');
    if ($file_url === '#') {
        $file_url = '';
    }
    $file_type = strtoupper(trim($_POST['file_type'] ?? 'PDF'));
    $doc_category = trim($_POST['doc_category'] ?? 'ทั่วไป');
    $sort_order = intval($_POST['sort_order'] ?? 0);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $currentFilePath = trim((string)($_POST['current_file'] ?? ''));
    $file_path = $currentFilePath;
    $file_size = trim($_POST['current_file_size'] ?? '');
    $hasNewUpload = !empty($_FILES['file']['name']);
    
    if ($hasNewUpload) {
        $upload = uploadFile($_FILES['file'], 'documents');
        if ($upload['success']) {
            $file_path = $upload['path'];
            $file_size = !empty($upload['size']) ? formatBytes($upload['size']) : $file_size;
            $file_url = '';
            if ($currentFilePath !== '' && $currentFilePath !== $file_path) {
                deleteStoredUploadFile($currentFilePath);
            }
        } else {
            $_SESSION['message'] = $upload['message'];
            $_SESSION['message_type'] = 'danger';
            $redirectTarget = ($_POST['form_action'] ?? 'add') === 'edit'
                ? BASE_URL . '/admin/downloads.php?action=edit&id=' . intval($_POST['id'] ?? 0)
                : BASE_URL . '/admin/downloads.php?action=add';
            header('Location: ' . $redirectTarget);
            exit;
        }
    }

    if (!$hasNewUpload && isValidDownloadExternalUrl($file_url)) {
        if ($currentFilePath !== '') {
            deleteStoredUploadFile($currentFilePath);
        }
        $file_path = '';
        $file_size = '';
    }

    if (!$hasNewUpload && $file_url !== '' && !isValidDownloadExternalUrl($file_url)) {
        $_SESSION['message'] = 'กรุณากรอกลิงก์ภายนอกให้ถูกต้อง เช่น https://example.com/file.pdf';
        $_SESSION['message_type'] = 'danger';
        $redirectTarget = ($_POST['form_action'] ?? 'add') === 'edit'
            ? BASE_URL . '/admin/downloads.php?action=edit&id=' . intval($_POST['id'] ?? 0)
            : BASE_URL . '/admin/downloads.php?action=add';
        header('Location: ' . $redirectTarget);
        exit;
    }

    $hasLocalFile = resolveStoredUploadPath($file_path) !== null;
    $hasExternalFile = isValidDownloadExternalUrl($file_url);
    if ($is_active && !$hasLocalFile && !$hasExternalFile) {
        $_SESSION['message'] = 'กรุณาอัปโหลดไฟล์เอกสาร หรือใส่ลิงก์ภายนอกที่ใช้งานได้ก่อนบันทึก';
        $_SESSION['message_type'] = 'danger';
        $redirectTarget = ($_POST['form_action'] ?? 'add') === 'edit'
            ? BASE_URL . '/admin/downloads.php?action=edit&id=' . intval($_POST['id'] ?? 0)
            : BASE_URL . '/admin/downloads.php?action=add';
        header('Location: ' . $redirectTarget);
        exit;
    }
    
    if ($_POST['form_action'] === 'add') {
        $stmt = $db->prepare("INSERT INTO downloads (title, description, file_path, file_url, file_type, file_size, doc_category, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$title, $description, $file_path, $file_url, $file_type, $file_size, $doc_category, $sort_order, $is_active]);
        $_SESSION['message'] = 'เพิ่มเอกสารเรียบร้อยแล้ว';
        $_SESSION['message_type'] = 'success';
    } elseif ($_POST['form_action'] === 'edit') {
        $stmt = $db->prepare("UPDATE downloads SET title=?, description=?, file_path=?, file_url=?, file_type=?, file_size=?, doc_category=?, sort_order=?, is_active=? WHERE id=?");
        $stmt->execute([$title, $description, $file_path, $file_url, $file_type, $file_size, $doc_category, $sort_order, $is_active, $_POST['id']]);
        $_SESSION['message'] = 'แก้ไขเอกสารเรียบร้อยแล้ว';
        $_SESSION['message_type'] = 'success';
    }
    header('Location: ' . BASE_URL . '/admin/downloads.php');
    exit;
}

if ($action === 'delete' && $id) {
    $stmt = $db->prepare("SELECT file_path FROM downloads WHERE id = ?");
    $stmt->execute([$id]);
    $deleted = $stmt->fetch();
    if (!empty($deleted['file_path'])) {
        deleteStoredUploadFile($deleted['file_path']);
    }

    $db->prepare("DELETE FROM downloads WHERE id = ?")->execute([$id]);
    $_SESSION['message'] = 'ลบเอกสารเรียบร้อยแล้ว';
    header('Location: ' . BASE_URL . '/admin/downloads.php');
    exit;
}

$item = null;
if ($action === 'edit' && $id) {
    $item = $db->prepare("SELECT * FROM downloads WHERE id = ?");
    $item->execute([$id]);
    $item = $item->fetch();
}

$items = [];
if ($action === 'list') {
    $items = $db->query("SELECT * FROM downloads ORDER BY sort_order ASC")->fetchAll();
}

include __DIR__ . '/includes/admin_header.php';
include __DIR__ . '/includes/admin_sidebar.php';
?>

<?php if ($message): ?><div class="alert alert-<?= e($messageType) ?>"><i data-lucide="<?= $messageType === 'danger' ? 'alert-circle' : 'check-circle' ?>" style="width:18px;height:18px;flex-shrink:0"></i> <?= e($message) ?></div><?php endif; ?>

<?php if ($action === 'list'): ?>
<div class="card">
    <div class="card-header"><h2>เอกสารทั้งหมด (<?= count($items) ?>)</h2><a href="?action=add" class="btn btn-primary btn-sm"><i data-lucide="plus" style="width:16px;height:16px"></i> เพิ่ม</a></div>
    <div class="card-body" style="padding:0;overflow-x:auto;">
        <table class="data-table">
            <thead><tr><th style="width:88px">ลาก</th><th>ชื่อเอกสาร</th><th>หมวดหมู่</th><th>ประเภท</th><th>แหล่งไฟล์</th><th>ลำดับ</th><th>สถานะ</th><th>จัดการ</th></tr></thead>
            <tbody data-sortable-list data-sortable-entity="downloads" data-sortable-mode="flat">
                <?php foreach ($items as $i => $n): ?>
                <?php $sourceType = getDownloadSourceType($n); ?>
                <tr data-sortable-id="<?= (int)$n['id'] ?>">
                    <td data-sequence-cell><span class="drag-handle"><i data-lucide="grip-vertical" style="width:16px;height:16px"></i><?= $i+1 ?></span></td>
                    <td><?= e(truncateText($n['title'], 60)) ?></td>
                    <td><span class="badge badge-secondary"><?= e($n['doc_category'] ?? 'ทั่วไป') ?></span></td>
                    <td><span class="badge badge-info"><?= e($n['file_type']) ?></span></td>
                    <td>
                        <?php if ($sourceType === 'local'): ?>
                            <span class="badge badge-success">ไฟล์อัปโหลด</span>
                        <?php elseif ($sourceType === 'external'): ?>
                            <span class="badge badge-info">ลิงก์ภายนอก</span>
                        <?php else: ?>
                            <span class="badge badge-warning">ยังไม่มีไฟล์</span>
                        <?php endif; ?>
                    </td>
                    <td><?= $n['sort_order'] ?></td>
                    <td>
                        <label class="toggle-switch ajax-status-toggle">
                            <input type="checkbox" data-table="downloads" data-id="<?= $n['id'] ?>" <?= $n['is_active'] ? 'checked' : '' ?>>
                            <span class="toggle-slider"></span>
                        </label>
                    </td>
                    <td><div class="actions"><a href="?action=edit&id=<?= $n['id'] ?>" class="btn btn-sm btn-warning"><i data-lucide="edit" style="width:14px;height:14px"></i></a><a href="?action=delete&id=<?= $n['id'] ?>" class="btn btn-sm btn-danger" data-confirm="ลบ?"><i data-lucide="trash-2" style="width:14px;height:14px"></i></a></div></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($items)): ?><tr><td colspan="8" class="empty-state"><p>ยังไม่มีเอกสาร</p></td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php else: ?>
<div class="card">
    <div class="card-header"><h2><?= $action === 'edit' ? 'แก้ไข' : 'เพิ่ม' ?>เอกสาร</h2><a href="<?= BASE_URL ?>/admin/downloads.php" class="btn btn-sm btn-outline"><i data-lucide="arrow-left" style="width:16px;height:16px"></i> กลับ</a></div>
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="form_action" value="<?= $action === 'edit' ? 'edit' : 'add' ?>">
            <?php if ($item): ?><input type="hidden" name="id" value="<?= $item['id'] ?>"><?php endif; ?>
            <input type="hidden" name="current_file" value="<?= e($item['file_path'] ?? '') ?>">
            <input type="hidden" name="current_file_size" value="<?= e($item['file_size'] ?? '') ?>">
            
            <div class="form-group"><label>ชื่อเอกสาร *</label><input type="text" name="title" class="form-control" value="<?= e($item['title'] ?? '') ?>" required></div>
            <div class="form-group"><label>คำอธิบาย</label><input type="text" name="description" class="form-control" value="<?= e($item['description'] ?? '') ?>"></div>
            <div class="form-row">
                <div class="form-group"><label>อัพโหลดไฟล์</label><input type="file" name="file" class="form-control" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx"></div>
                <div class="form-group"><label>หรือ ลิงก์ URL ภายนอก</label><input type="text" name="file_url" class="form-control" value="<?= e($item['file_url'] ?? '') ?>" placeholder="https://drive.google.com/..."></div>
            </div>
            <?php if (!empty($item)): ?>
            <div class="form-group">
                <?php $currentSourceType = getDownloadSourceType($item); ?>
                <?php if ($currentSourceType === 'local'): ?>
                    <small style="color:#16a34a;">ไฟล์ปัจจุบันพร้อมดาวน์โหลดแล้ว</small>
                <?php elseif ($currentSourceType === 'external'): ?>
                    <small style="color:#2563eb;">รายการนี้ใช้ลิงก์ภายนอกอยู่</small>
                <?php else: ?>
                    <small style="color:#dc2626;">รายการนี้ยังไม่มีไฟล์หรือลิงก์ที่ใช้งานได้</small>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            <div class="form-row">
                <div class="form-group">
                    <label>หมวดหมู่เอกสาร</label>
                    <select name="doc_category" class="form-control">
                        <?php foreach (getDocCategories() as $cat): ?>
                            <option value="<?= e($cat) ?>" <?= ($item['doc_category'] ?? 'ทั่วไป') === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label>ประเภทไฟล์</label><select name="file_type" class="form-control"><option <?= ($item['file_type'] ?? '') === 'PDF' ? 'selected' : '' ?>>PDF</option><option <?= ($item['file_type'] ?? '') === 'DOC' ? 'selected' : '' ?>>DOC</option><option <?= ($item['file_type'] ?? '') === 'XLS' ? 'selected' : '' ?>>XLS</option><option <?= ($item['file_type'] ?? '') === 'PPT' ? 'selected' : '' ?>>PPT</option></select></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label>ลำดับ</label><input type="number" name="sort_order" class="form-control" value="<?= e($item['sort_order'] ?? 0) ?>"></div>
            </div>
            <div class="toggle-grid">
                <div class="toggle-field">
                    <div class="toggle-copy">
                        <strong>แสดงผล</strong>
                        <span>เปิดให้เอกสารนี้แสดงในหน้าดาวน์โหลด</span>
                    </div>
                    <label class="toggle-switch">
                        <input type="checkbox" name="is_active" value="1" <?= ($item['is_active'] ?? 1) ? 'checked' : '' ?>>
                        <span class="toggle-slider"></span>
                    </label>
                </div>
            </div>
            <div class="form-actions"><button type="submit" class="btn btn-primary"><i data-lucide="save" style="width:18px;height:18px"></i> บันทึก</button><a href="<?= BASE_URL ?>/admin/downloads.php" class="btn btn-outline">ยกเลิก</a></div>
        </form>
    </div>
</div>
<?php endif; ?>
    </div></main>
<script src="<?= e(assetUrl('admin/js/admin.js')) ?>"></script>
<script>lucide.createIcons();</script>
</body></html>
