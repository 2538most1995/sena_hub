<?php
/**
 * Admin - จัดการรายงานผลประจำเดือน (วิดีโอ / E-Book / PDF / ลิงก์)
 */
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/home_agency_blocks.php';
require_once __DIR__ . '/../includes/gdrive_storage.php';
requireLogin();

$adminTitle = 'จัดการรายงานผลประจำเดือน';
$adminLoadRichEditor = false;
$adminLoadMediaPicker = false;
$db = getDB();
ensureMonthlyReportsTable($db);

$types = monthlyReportMediaTypes();
$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);
$message = $_SESSION['message'] ?? '';
$messageType = $_SESSION['message_type'] ?? 'success';
unset($_SESSION['message'], $_SESSION['message_type']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken((string)($_POST['csrf_token'] ?? ''))) {
        $_SESSION['message'] = 'แบบฟอร์มหมดอายุ กรุณาลองใหม่อีกครั้ง';
        $_SESSION['message_type'] = 'danger';
        header('Location: ' . BASE_URL . '/admin/monthly_reports.php');
        exit;
    }

    $formAction = (string)($_POST['form_action'] ?? '');
    if ($formAction === 'delete') {
        $delId = (int)($_POST['id'] ?? 0);
        if ($delId > 0) {
            $old = $db->prepare('SELECT file_path, media_url, cover_image FROM monthly_reports WHERE id = ?');
            $old->execute([$delId]);
            $row = $old->fetch();
            if ($row) {
                if (!empty($row['file_path'])) deleteStoredUploadFile($row['file_path']);
                if (!empty($row['cover_image']) && !gdriveIsUrl((string)$row['cover_image'])) deleteStoredUploadFile($row['cover_image']);
                $db->prepare('DELETE FROM monthly_reports WHERE id = ?')->execute([$delId]);
                $trashedDrive = gdriveTrashUrlsIfUnused($db, [(string)($row['media_url'] ?? ''), (string)($row['cover_image'] ?? '')]);
                $_SESSION['message'] = 'ลบรายงานผลประจำเดือนเรียบร้อยแล้ว' . ($trashedDrive > 0 ? " (ย้ายไฟล์ใน Google Drive ลงถังขยะ {$trashedDrive} ไฟล์)" : '');
                $_SESSION['message_type'] = 'success';
            }
        }
        header('Location: ' . BASE_URL . '/admin/monthly_reports.php');
        exit;
    }

    if ($formAction === 'toggle') {
        $togId = (int)($_POST['id'] ?? 0);
        if ($togId > 0) {
            $db->prepare('UPDATE monthly_reports SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?')->execute([$togId]);
            $_SESSION['message'] = 'อัปเดตสถานะการแสดงผลเรียบร้อยแล้ว';
            $_SESSION['message_type'] = 'success';
        }
        header('Location: ' . BASE_URL . '/admin/monthly_reports.php');
        exit;
    }

    $title = trim((string)($_POST['title'] ?? ''));
    $summary = trim((string)($_POST['summary'] ?? ''));
    $reportMonth = trim((string)($_POST['report_month'] ?? ''));
    $mediaType = trim((string)($_POST['media_type'] ?? 'pdf'));
    if (!isset($types[$mediaType])) {
        $mediaType = 'pdf';
    }
    $mediaUrl = monthlyReportSafeUrl((string)($_POST['media_url'] ?? ''));
    $sortOrder = (int)($_POST['sort_order'] ?? 0);
    $isActive = isset($_POST['is_active']) ? 1 : 0;

    $filePath = trim((string)($_POST['current_file_path'] ?? ''));
    $coverImage = trim((string)($_POST['current_cover_image'] ?? ''));

    if (!empty($_POST['remove_file']) && $filePath !== '') {
        deleteStoredUploadFile($filePath);
        $filePath = '';
    }
    if (!empty($_POST['remove_cover']) && $coverImage !== '') {
        deleteStoredUploadFile($coverImage);
        $coverImage = '';
    }

    $uploadedToDrive = false;
    $uploadNotice = '';
    if (!empty($_FILES['pdf_file']['name'])) {
        $upload = gdriveHandleAdminUpload($db, $_FILES['pdf_file'], 'monthly_reports', '', 'documents', false, $title);
        if (!empty($upload['success'])) {
            if (($upload['storage'] ?? '') === 'gdrive') {
                $mediaUrl = (string)$upload['view_url'];
                if ($filePath !== '') {
                    deleteStoredUploadFile($filePath);
                    $filePath = '';
                }
                $uploadedToDrive = true;
            } else {
                if ($filePath !== '' && $filePath !== $upload['path']) {
                    deleteStoredUploadFile($filePath);
                }
                $filePath = (string)$upload['path'];
            }
            $uploadNotice = (string)($upload['notice'] ?? '');
        } else {
            $_SESSION['message'] = 'อัปโหลดไฟล์เอกสารไม่สำเร็จ: ' . ($upload['message'] ?? '');
            $_SESSION['message_type'] = 'danger';
            $target = $formAction === 'edit' ? '?action=edit&id=' . (int)($_POST['id'] ?? 0) : '?action=add';
            header('Location: ' . BASE_URL . '/admin/monthly_reports.php' . $target);
            exit;
        }
    }

    if (!empty($_FILES['cover_file']['name'])) {
        $upload = gdriveHandleAdminUpload($db, $_FILES['cover_file'], 'monthly_reports', '', 'news', true, 'cover_' . $title);
        if (!empty($upload['success'])) {
            if (($upload['storage'] ?? '') === 'gdrive') {
                if ($coverImage !== '' && !gdriveIsUrl($coverImage)) {
                    deleteStoredUploadFile($coverImage);
                }
                $coverImage = (string)$upload['image_url'];
                $uploadedToDrive = true;
            } else {
                if ($coverImage !== '' && $coverImage !== $upload['path'] && !gdriveIsUrl($coverImage)) {
                    deleteStoredUploadFile($coverImage);
                }
                $coverImage = (string)$upload['path'];
            }
            if ($uploadNotice === '') $uploadNotice = (string)($upload['notice'] ?? '');
        } else {
            $_SESSION['message'] = 'อัปโหลดภาพปกไม่สำเร็จ: ' . ($upload['message'] ?? '');
            $_SESSION['message_type'] = 'danger';
            $target = $formAction === 'edit' ? '?action=edit&id=' . (int)($_POST['id'] ?? 0) : '?action=add';
            header('Location: ' . BASE_URL . '/admin/monthly_reports.php' . $target);
            exit;
        }
    }

    if ($title === '') {
        $_SESSION['message'] = 'กรุณากรอกชื่อรายงานผลประจำเดือน';
        $_SESSION['message_type'] = 'danger';
        $target = $formAction === 'edit' ? '?action=edit&id=' . (int)($_POST['id'] ?? 0) : '?action=add';
        header('Location: ' . BASE_URL . '/admin/monthly_reports.php' . $target);
        exit;
    }

    $driveSuffix = $uploadedToDrive ? ' (เก็บไฟล์ใน Google Drive โฟลเดอร์ 08_รายงานผลประจำเดือน แล้ว)' : ($uploadNotice !== '' ? ' · ' . $uploadNotice : '');
    if ($formAction === 'edit') {
        $editId = (int)($_POST['id'] ?? 0);
        $oldStmt = $db->prepare('SELECT media_url, cover_image FROM monthly_reports WHERE id = ?');
        $oldStmt->execute([$editId]);
        $oldRow = $oldStmt->fetch() ?: [];
        $stmt = $db->prepare('UPDATE monthly_reports SET title=?, summary=?, report_month=?, media_type=?, media_url=?, file_path=?, cover_image=?, sort_order=?, is_active=? WHERE id=?');
        $stmt->execute([$title, $summary, $reportMonth, $mediaType, $mediaUrl, $filePath, $coverImage, $sortOrder, $isActive, $editId]);
        $trashedOld = gdriveTrashUrlsIfUnused($db, [(string)($oldRow['media_url'] ?? ''), (string)($oldRow['cover_image'] ?? '')]);
        $_SESSION['message'] = 'แก้ไขรายงานผลประจำเดือนเรียบร้อยแล้ว' . $driveSuffix . ($trashedOld > 0 ? " · ย้ายไฟล์เดิมใน Drive ลงถังขยะ {$trashedOld} ไฟล์" : '');
    } else {
        $stmt = $db->prepare('INSERT INTO monthly_reports (title, summary, report_month, media_type, media_url, file_path, cover_image, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$title, $summary, $reportMonth, $mediaType, $mediaUrl, $filePath, $coverImage, $sortOrder, $isActive]);
        $_SESSION['message'] = 'เพิ่มรายงานผลประจำเดือนเรียบร้อยแล้ว' . $driveSuffix;
    }
    $_SESSION['message_type'] = 'success';
    header('Location: ' . BASE_URL . '/admin/monthly_reports.php');
    exit;
}

$item = null;
if ($action === 'edit' && $id > 0) {
    $stmt = $db->prepare('SELECT * FROM monthly_reports WHERE id = ?');
    $stmt->execute([$id]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

$items = $action === 'list' ? getMonthlyReports($db, 100, '', '', false) : [];
$csrf = getCsrfToken();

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
<div class="card">
    <div class="card-header">
        <h2>รายงานผลประจำเดือนทั้งหมด (<?= count($items) ?>)</h2>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="<?= e(gdriveDefaultFolders()['modules']['monthly_reports']['url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm"><i data-lucide="folder-open" style="width:15px;height:15px"></i> โฟลเดอร์ Drive</a>
            <a href="<?= BASE_URL ?>/admin/gdrive_storage.php" class="btn btn-outline btn-sm"><i data-lucide="cloud-upload" style="width:15px;height:15px"></i> ตั้งค่า Drive</a>
            <a href="<?= BASE_URL ?>/monthly_reports.php" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm"><i data-lucide="external-link" style="width:15px;height:15px"></i> ดูหน้าเว็บ</a>
            <a href="?action=add" class="btn btn-primary btn-sm"><i data-lucide="plus" style="width:16px;height:16px"></i> เพิ่มรายงานใหม่</a>
        </div>
    </div>
    <div class="card-body" style="padding:0;overflow-x:auto;">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ลำดับ</th>
                    <th>ชื่อรายงาน</th>
                    <th>เดือน / พ.ศ.</th>
                    <th>ประเภทสื่อ</th>
                    <th>แหล่งสื่อ</th>
                    <th>สถานะ</th>
                    <th>จัดการ</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $row):
                    $tMeta = $types[$row['media_type']] ?? $types['link'];
                ?>
                <tr>
                    <td><?= (int)$row['sort_order'] ?></td>
                    <td><strong><?= e(truncateText((string)$row['title'], 65)) ?></strong></td>
                    <td><?= e((string)$row['report_month'] ?: '-') ?></td>
                    <td><span class="badge badge-info"><?= e($tMeta['label']) ?></span></td>
                    <td>
                        <?php if (!empty($row['media_url']) && gdriveIsUrl((string)$row['media_url'])): ?>
                            <span class="badge badge-gdrive">☁️ Google Drive</span>
                        <?php elseif (!empty($row['file_path'])): ?>
                            <span class="badge badge-warning">เซิร์ฟเวอร์</span>
                        <?php elseif (!empty($row['media_url'])): ?>
                            <span class="badge badge-secondary">ลิงก์/ฝังสื่อ</span>
                        <?php else: ?>
                            <span class="badge badge-warning">ยังไม่แนบ</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                            <input type="hidden" name="form_action" value="toggle">
                            <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                            <button type="submit" class="badge <?= !empty($row['is_active']) ? 'badge-success' : 'badge-warning' ?>" style="border:0;cursor:pointer;">
                                <?= !empty($row['is_active']) ? 'แสดงผล' : 'ซ่อนอยู่' ?>
                            </button>
                        </form>
                    </td>
                    <td>
                        <div class="actions">
                            <a href="?action=edit&id=<?= (int)$row['id'] ?>" class="btn btn-sm btn-warning" title="แก้ไข"><i data-lucide="edit" style="width:14px;height:14px"></i></a>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('ยืนยันลบรายงานนี้?');">
                                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                <input type="hidden" name="form_action" value="delete">
                                <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger" title="ลบ"><i data-lucide="trash-2" style="width:14px;height:14px"></i></button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($items)): ?>
                    <tr><td colspan="7" class="empty-state"><p>ยังไม่มีรายงานผลประจำเดือน กดปุ่ม “เพิ่มรายงานใหม่” เพื่อเริ่มต้น</p></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php else: ?>
<div class="card">
    <div class="card-header">
        <h2><?= $action === 'edit' ? 'แก้ไขรายงานผลประจำเดือน' : 'เพิ่มรายงานผลประจำเดือนใหม่' ?></h2>
        <a href="<?= BASE_URL ?>/admin/monthly_reports.php" class="btn btn-sm btn-outline"><i data-lucide="arrow-left" style="width:16px;height:16px"></i> กลับ</a>
    </div>
    <div class="card-body">
        <?php renderAdminDriveStatusBanner($db, 'monthly_reports'); ?>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="form_action" value="<?= $action === 'edit' ? 'edit' : 'add' ?>">
            <?php if ($item): ?><input type="hidden" name="id" value="<?= (int)$item['id'] ?>"><?php endif; ?>
            <input type="hidden" name="current_file_path" value="<?= e($item['file_path'] ?? '') ?>">
            <input type="hidden" name="current_cover_image" value="<?= e($item['cover_image'] ?? '') ?>">

            <div class="form-group">
                <label>ชื่อรายงานผลประจำเดือน *</label>
                <input type="text" name="title" class="form-control" value="<?= e($item['title'] ?? '') ?>" placeholder="เช่น สรุปผลการดำเนินงานประจำเดือน มีนาคม พ.ศ. 2569" required>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>เดือน / ปี พ.ศ. (ป้ายกำกับบนการ์ด)</label>
                    <input type="text" name="report_month" class="form-control" value="<?= e($item['report_month'] ?? '') ?>" placeholder="เช่น มีนาคม 2569">
                </div>
                <div class="form-group">
                    <label>ประเภทสื่อ *</label>
                    <select name="media_type" class="form-control">
                        <?php foreach ($types as $key => $info): ?>
                            <option value="<?= e($key) ?>" <?= ($item['media_type'] ?? 'pdf') === $key ? 'selected' : '' ?>><?= e($info['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label>คำอธิบายสั้นๆ</label>
                <textarea name="summary" class="form-control" rows="3" maxlength="500" placeholder="สรุปสาระสำคัญของรายงาน 1-2 บรรทัด"><?= e($item['summary'] ?? '') ?></textarea>
            </div>

            <div class="form-group">
                <label>อัปโหลดไฟล์ PDF รายงานผล (ส่งเก็บใน Google Drive โฟลเดอร์ 08_รายงานผลประจำเดือน)</label>
                <?php renderAdminDriveDropzone([
                    'name' => 'pdf_file',
                    'accept' => '.pdf',
                    'title' => 'ลากไฟล์ PDF รายงานผลมาวางที่นี่ หรือคลิกเพื่อเลือกไฟล์',
                    'hint' => 'รองรับ PDF สูงสุด 25 MB · ประหยัดพื้นที่เซิร์ฟเวอร์และพรีวิวในเว็บได้ทันที',
                    'current_url' => !empty($item['media_url']) && gdriveIsUrl((string)$item['media_url']) ? $item['media_url'] : ($item['file_path'] ?? ''),
                ]); ?>
                <?php if (!empty($item['file_path'])): ?>
                    <label style="display:inline-flex;align-items:center;gap:6px;margin-top:8px;font-size:.82rem;"><input type="checkbox" name="remove_file" value="1"> ลบไฟล์แนบเดิม</label>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label>หรือ วางลิงก์วิดีโอ / E-Book / Google Drive / URL</label>
                <input type="url" name="media_url" class="form-control" value="<?= e($item['media_url'] ?? '') ?>" placeholder="https://youtu.be/... หรือ https://online.fliphtml5.com/... หรือลิงก์ Google Drive">
                <small style="color:#64748b;">รองรับ YouTube (ดึงปกอัตโนมัติ), Google Drive PDF, FlipHTML5 / AnyFlip / Canva E-Book และลิงก์เว็บไซต์ทั่วไป</small>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>ภาพหน้าปกการ์ด (ส่งเก็บใน Google Drive · วิดีโอ YouTube ดึงปกอัตโนมัติ)</label>
                    <?php renderAdminDriveDropzone([
                        'name' => 'cover_file',
                        'accept' => 'image/jpeg,image/png,image/webp',
                        'title' => 'ลากภาพหน้าปกการ์ดมาวางที่นี่ หรือคลิกเลือกรูป',
                        'hint' => 'รองรับ JPG, PNG, WebP (ย่อขนาดอัตโนมัติก่อนส่งเข้า Drive)',
                        'is_image' => true,
                        'current_url' => $item['cover_image'] ?? '',
                    ]); ?>
                    <?php if (!empty($item['cover_image'])): ?>
                        <label style="display:inline-flex;align-items:center;gap:6px;margin-top:8px;font-size:.82rem;"><input type="checkbox" name="remove_cover" value="1"> ลบภาพปก</label>
                    <?php endif; ?>
                </div>
                <div class="form-group">
                    <label>ลำดับแสดงผล (เลขน้อยขึ้นก่อน)</label>
                    <input type="number" name="sort_order" class="form-control" value="<?= e((string)($item['sort_order'] ?? 0)) ?>">
                </div>
            </div>

            <div class="toggle-grid">
                <div class="toggle-field">
                    <div class="toggle-copy">
                        <strong>แสดงผลบนหน้าแรก</strong>
                        <span>เปิดแสดงการ์ดนี้ในโซนรายงานผลประจำเดือน</span>
                    </div>
                    <label class="toggle-switch">
                        <input type="checkbox" name="is_active" value="1" <?= ($item['is_active'] ?? 1) ? 'checked' : '' ?>>
                        <span class="toggle-slider"></span>
                    </label>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><i data-lucide="save" style="width:18px;height:18px"></i> บันทึก</button>
                <a href="<?= BASE_URL ?>/admin/monthly_reports.php" class="btn btn-outline">ยกเลิก</a>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

    </div></main>
<script src="<?= e(assetUrl('admin/js/admin.js')) ?>"></script>
<script>lucide.createIcons();</script>
</body></html>
