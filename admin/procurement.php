<?php
/**
 * Admin - จัดการประกาศจัดซื้อจัดจ้าง
 */
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/sena_operations.php';
require_once __DIR__ . '/../includes/home_agency_blocks.php';
require_once __DIR__ . '/../includes/gdrive_storage.php';
requireLogin();

$adminTitle = 'จัดการประกาศจัดซื้อจัดจ้าง';
$adminLoadRichEditor = false;
$adminLoadMediaPicker = false;
$db = getDB();
ensureProcurementNoticesTable($db);

$types = procurementNoticeTypes();
$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);
$message = $_SESSION['message'] ?? '';
$messageType = $_SESSION['message_type'] ?? 'success';
unset($_SESSION['message'], $_SESSION['message_type']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken((string)($_POST['csrf_token'] ?? ''))) {
        $_SESSION['message'] = 'แบบฟอร์มหมดอายุ กรุณาลองใหม่อีกครั้ง';
        $_SESSION['message_type'] = 'danger';
        header('Location: ' . BASE_URL . '/admin/procurement.php');
        exit;
    }

    $formAction = (string)($_POST['form_action'] ?? '');
    if ($formAction === 'delete') {
        $delId = (int)($_POST['id'] ?? 0);
        if ($delId > 0) {
            $old = $db->prepare('SELECT file_path, external_url FROM procurement_notices WHERE id = ?');
            $old->execute([$delId]);
            $row = $old->fetch();
            if ($row) {
                if (!empty($row['file_path'])) deleteStoredUploadFile($row['file_path']);
                $db->prepare('DELETE FROM procurement_notices WHERE id = ?')->execute([$delId]);
                senaSafeAudit($db, 'procurement_delete', $delId, 'procurement_notices');
                $trashedDrive = !empty($row['external_url']) ? gdriveTrashUrlsIfUnused($db, [(string)$row['external_url']]) : 0;
                $_SESSION['message'] = 'ลบประกาศจัดซื้อจัดจ้างเรียบร้อยแล้ว' . ($trashedDrive > 0 ? ' (ย้ายไฟล์ใน Google Drive ลงถังขยะแล้ว)' : '');
                $_SESSION['message_type'] = 'success';
            }
        }
        header('Location: ' . BASE_URL . '/admin/procurement.php');
        exit;
    }

    if ($formAction === 'toggle') {
        $togId = (int)($_POST['id'] ?? 0);
        if ($togId > 0) {
            $db->prepare('UPDATE procurement_notices SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?')->execute([$togId]);
            $_SESSION['message'] = 'อัปเดตสถานะประกาศเรียบร้อยแล้ว';
            $_SESSION['message_type'] = 'success';
        }
        header('Location: ' . BASE_URL . '/admin/procurement.php');
        exit;
    }

    $title = trim((string)($_POST['title'] ?? ''));
    $noticeType = trim((string)($_POST['notice_type'] ?? 'invitation'));
    $newProcLabel = trim((string)($_POST['new_procurement_type'] ?? ''));
    if ($newProcLabel !== '') {
        $pRes = gdriveAddCustomProcurementType($db, $newProcLabel, (string)($_POST['new_procurement_tone'] ?? 'teal'));
        if (!empty($pRes['success']) && !empty($pRes['slug'])) {
            $types = procurementNoticeTypes();
            $noticeType = (string)$pRes['slug'];
        }
    }
    if (!isset($types[$noticeType])) {
        $noticeType = 'invitation';
    }
    $referenceNo = trim((string)($_POST['reference_no'] ?? ''));
    $fiscalYear = trim((string)($_POST['fiscal_year'] ?? ''));
    if ($fiscalYear !== '' && !preg_match('/\A[0-9]{4}\z/', $fiscalYear)) {
        $fiscalYear = (string)((int)date('Y') + 543);
    }
    $budgetRaw = str_replace(',', '', trim((string)($_POST['budget_amount'] ?? '')));
    $budgetAmount = ($budgetRaw !== '' && is_numeric($budgetRaw) && (float)$budgetRaw >= 0) ? round((float)$budgetRaw, 2) : null;
    $publishedDate = trim((string)($_POST['published_date'] ?? date('Y-m-d')));
    if (!preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $publishedDate)) {
        $publishedDate = date('Y-m-d');
    }
    $externalUrl = monthlyReportSafeUrl((string)($_POST['external_url'] ?? ''));
    $isActive = isset($_POST['is_active']) ? 1 : 0;

    $filePath = trim((string)($_POST['current_file_path'] ?? ''));
    if (!empty($_POST['remove_file']) && $filePath !== '') {
        deleteStoredUploadFile($filePath);
        $filePath = '';
    }

    $uploadedToDrive = false;
    $uploadNotice = '';
    if (!empty($_FILES['pdf_file']['name'])) {
        $upload = gdriveHandleAdminUpload($db, $_FILES['pdf_file'], 'procurement', '', 'documents', false, $title);
        if (!empty($upload['success'])) {
            if (($upload['storage'] ?? '') === 'gdrive') {
                $externalUrl = (string)$upload['view_url'];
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
            $_SESSION['message'] = 'อัปโหลดไฟล์ประกาศไม่สำเร็จ: ' . ($upload['message'] ?? '');
            $_SESSION['message_type'] = 'danger';
            $target = $formAction === 'edit' ? '?action=edit&id=' . (int)($_POST['id'] ?? 0) : '?action=add';
            header('Location: ' . BASE_URL . '/admin/procurement.php' . $target);
            exit;
        }
    }

    if ($title === '') {
        $_SESSION['message'] = 'กรุณากรอกชื่อเรื่องประกาศจัดซื้อจัดจ้าง';
        $_SESSION['message_type'] = 'danger';
        $target = $formAction === 'edit' ? '?action=edit&id=' . (int)($_POST['id'] ?? 0) : '?action=add';
        header('Location: ' . BASE_URL . '/admin/procurement.php' . $target);
        exit;
    }

    $driveSuffix = $uploadedToDrive ? ' (เก็บไฟล์บน Google Drive โฟลเดอร์ 07_ประกาศจัดซื้อจัดจ้าง แล้ว)' : ($uploadNotice !== '' ? ' · ' . $uploadNotice : '');
    if ($formAction === 'edit') {
        $editId = (int)($_POST['id'] ?? 0);
        $oldStmt = $db->prepare('SELECT external_url FROM procurement_notices WHERE id = ?');
        $oldStmt->execute([$editId]);
        $oldExtUrl = (string)($oldStmt->fetchColumn() ?: '');
        $stmt = $db->prepare('UPDATE procurement_notices SET title=?, notice_type=?, reference_no=?, fiscal_year=?, budget_amount=?, published_date=?, file_path=?, external_url=?, is_active=? WHERE id=?');
        $stmt->execute([$title, $noticeType, $referenceNo, $fiscalYear, $budgetAmount, $publishedDate, $filePath, $externalUrl, $isActive, $editId]);
        $trashedOld = ($oldExtUrl !== '' && $oldExtUrl !== $externalUrl) ? gdriveTrashUrlsIfUnused($db, [$oldExtUrl]) : 0;
        $_SESSION['message'] = 'แก้ไขประกาศจัดซื้อจัดจ้างเรียบร้อยแล้ว' . $driveSuffix . ($trashedOld > 0 ? ' · ย้ายไฟล์เดิมใน Drive ลงถังขยะแล้ว' : '');
    } else {
        $stmt = $db->prepare('INSERT INTO procurement_notices (title, notice_type, reference_no, fiscal_year, budget_amount, published_date, file_path, external_url, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$title, $noticeType, $referenceNo, $fiscalYear, $budgetAmount, $publishedDate, $filePath, $externalUrl, $isActive]);
        $_SESSION['message'] = 'เพิ่มประกาศจัดซื้อจัดจ้างเรียบร้อยแล้ว' . $driveSuffix;
    }
    $_SESSION['message_type'] = 'success';
    header('Location: ' . BASE_URL . '/admin/procurement.php');
    exit;
}

$item = null;
if ($action === 'edit' && $id > 0) {
    $stmt = $db->prepare('SELECT * FROM procurement_notices WHERE id = ?');
    $stmt->execute([$id]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

$items = $action === 'list' ? getProcurementNotices($db, 100, '', '', '', false) : [];
$csrf = getCsrfToken();
$defaultFiscal = (string)((int)date('Y') + 543 + ((int)date('n') >= 10 ? 1 : 0));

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
        <h2>ประกาศจัดซื้อจัดจ้างทั้งหมด (<?= count($items) ?>)</h2>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="<?= e(gdriveDefaultFolders()['modules']['procurement']['url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm"><i data-lucide="folder-open" style="width:15px;height:15px"></i> โฟลเดอร์ Drive</a>
            <a href="<?= BASE_URL ?>/admin/gdrive_storage.php" class="btn btn-outline btn-sm"><i data-lucide="cloud-upload" style="width:15px;height:15px"></i> ตั้งค่า Drive</a>
            <a href="<?= BASE_URL ?>/procurement.php" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm"><i data-lucide="external-link" style="width:15px;height:15px"></i> ดูหน้าเว็บ</a>
            <a href="?action=add" class="btn btn-primary btn-sm"><i data-lucide="plus" style="width:16px;height:16px"></i> เพิ่มประกาศใหม่</a>
        </div>
    </div>
    <div class="card-body" style="padding:0;overflow-x:auto;">
        <table class="data-table">
            <thead>
                <tr>
                    <th>วันที่ประกาศ</th>
                    <th>ชื่อเรื่องประกาศ</th>
                    <th>ประเภท</th>
                    <th>ปีงบฯ / วงเงิน</th>
                    <th>เอกสาร</th>
                    <th>สถานะ</th>
                    <th>จัดการ</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $row):
                    $tMeta = $types[$row['notice_type']] ?? $types['invitation'];
                ?>
                <tr>
                    <td style="white-space:nowrap;"><?= e(thaiDateShort((string)$row['published_date'])) ?></td>
                    <td>
                        <strong><?= e(truncateText((string)$row['title'], 70)) ?></strong>
                        <?php if (!empty($row['reference_no'])): ?>
                            <div style="font-size:.78rem;color:#64748b;">เลขที่ <?= e((string)$row['reference_no']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td><span class="badge badge-info"><?= e($tMeta['label']) ?></span></td>
                    <td>
                        <?= e((string)($row['fiscal_year'] ?: '-')) ?>
                        <?php if ($row['budget_amount'] !== null && (float)$row['budget_amount'] > 0): ?>
                            <div style="font-size:.78rem;color:#047857;"><?= number_format((float)$row['budget_amount'], 2) ?> บ.</div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (!empty($row['external_url']) && gdriveIsUrl((string)$row['external_url'])): ?>
                            <span class="badge badge-gdrive">☁️ Google Drive</span>
                        <?php elseif (!empty($row['file_path'])): ?>
                            <span class="badge badge-warning">เซิร์ฟเวอร์</span>
                        <?php elseif (!empty($row['external_url'])): ?>
                            <span class="badge badge-secondary">ลิงก์</span>
                        <?php else: ?>
                            <span class="badge badge-warning">ไม่มีไฟล์</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                            <input type="hidden" name="form_action" value="toggle">
                            <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                            <button type="submit" class="badge <?= !empty($row['is_active']) ? 'badge-success' : 'badge-warning' ?>" style="border:0;cursor:pointer;">
                                <?= !empty($row['is_active']) ? 'เผยแพร่' : 'ซ่อนอยู่' ?>
                            </button>
                        </form>
                    </td>
                    <td>
                        <div class="actions">
                            <a href="?action=edit&id=<?= (int)$row['id'] ?>" class="btn btn-sm btn-warning" title="แก้ไข"><i data-lucide="edit" style="width:14px;height:14px"></i></a>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('ยืนยันลบประกาศนี้?');">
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
                    <tr><td colspan="7" class="empty-state"><p>ยังไม่มีประกาศจัดซื้อจัดจ้าง กดปุ่ม “เพิ่มประกาศใหม่” เพื่อเผยแพร่</p></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php else: ?>
<div class="card">
    <div class="card-header">
        <h2><?= $action === 'edit' ? 'แก้ไขประกาศจัดซื้อจัดจ้าง' : 'เพิ่มประกาศจัดซื้อจัดจ้างใหม่' ?></h2>
        <a href="<?= BASE_URL ?>/admin/procurement.php" class="btn btn-sm btn-outline"><i data-lucide="arrow-left" style="width:16px;height:16px"></i> กลับ</a>
    </div>
    <div class="card-body">
        <?php renderAdminDriveStatusBanner($db, 'procurement'); ?>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="form_action" value="<?= $action === 'edit' ? 'edit' : 'add' ?>">
            <?php if ($item): ?><input type="hidden" name="id" value="<?= (int)$item['id'] ?>"><?php endif; ?>
            <input type="hidden" name="current_file_path" value="<?= e($item['file_path'] ?? '') ?>">

            <div class="form-group">
                <label>ชื่อเรื่องประกาศจัดซื้อจัดจ้าง *</label>
                <input type="text" name="title" class="form-control" value="<?= e($item['title'] ?? '') ?>" placeholder="เช่น ประกาศผู้ชนะการเสนอราคา จ้างเหมาบริการจัดทำสื่อการเรียนรู้..." required>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>ประเภทประกาศ *</label>
                    <div class="gd-cat-row">
                        <select name="notice_type" class="form-control">
                            <?php foreach ($types as $key => $info): ?>
                                <option value="<?= e($key) ?>" <?= ($item['notice_type'] ?? 'invitation') === $key ? 'selected' : '' ?>><?= e($info['label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="button" class="btn btn-sm btn-outline" data-toggle-new-cat="#newProcTypeBox" title="เพิ่มประเภทประกาศจัดซื้อจัดจ้างใหม่">
                            <i data-lucide="plus" style="width:15px;height:15px"></i> เพิ่มหมวดใหม่
                        </button>
                    </div>
                    <div id="newProcTypeBox" class="gd-new-cat-box" hidden>
                        <input type="text" name="new_procurement_type" class="form-control" style="flex:1 1 170px;" placeholder="เช่น ประกาศยกเลิก, TOR, สัญญาจ้าง" maxlength="60">
                        <select name="new_procurement_tone" class="form-control" style="width:120px;">
                            <option value="teal">เขียวมิ้นต์</option>
                            <option value="blue">น้ำเงิน</option>
                            <option value="emerald">เขียว</option>
                            <option value="purple">ม่วง</option>
                            <option value="amber">ส้มทอง</option>
                            <option value="rose">แดงกุหลาบ</option>
                        </select>
                        <small style="color:#6d28d9;width:100%;">เพิ่มหมวดใหม่พร้อมเลือกใช้กับประกาศนี้ทันทีเมื่อกดบันทึก</small>
                    </div>
                </div>
                <div class="form-group">
                    <label>วันที่ประกาศ *</label>
                    <input type="date" name="published_date" class="form-control" value="<?= e($item['published_date'] ?? date('Y-m-d')) ?>" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>เลขที่ประกาศ / โครงการ</label>
                    <input type="text" name="reference_no" class="form-control" value="<?= e($item['reference_no'] ?? '') ?>" placeholder="เช่น 12/2569">
                </div>
                <div class="form-group">
                    <label>ปีงบประมาณ (พ.ศ.)</label>
                    <input type="text" name="fiscal_year" class="form-control" value="<?= e($item['fiscal_year'] ?? $defaultFiscal) ?>" maxlength="4" placeholder="<?= e($defaultFiscal) ?>">
                </div>
                <div class="form-group">
                    <label>วงเงินงบประมาณ (บาท)</label>
                    <input type="text" name="budget_amount" class="form-control" value="<?= isset($item['budget_amount']) && $item['budget_amount'] !== null ? e((string)$item['budget_amount']) : '' ?>" placeholder="เช่น 45000">
                </div>
            </div>

            <div class="form-group">
                <label>อัปโหลดไฟล์ประกาศจัดซื้อจัดจ้าง (เก็บในโฟลเดอร์ 07_ประกาศจัดซื้อจัดจ้าง บน Google Drive)</label>
                <?php renderAdminDriveDropzone([
                    'name' => 'pdf_file',
                    'accept' => '.pdf,.doc,.docx,.xls,.xlsx',
                    'title' => 'ลากไฟล์ประกาศ PDF / เอกสารมาวางที่นี่ หรือคลิกเพื่อเลือกไฟล์',
                    'hint' => 'รองรับ PDF, Word, Excel สูงสุด 25 MB · รองรับปุ่มเปิดอ่าน PDF บนหน้าแรกทันที',
                    'current_url' => !empty($item['external_url']) ? $item['external_url'] : ($item['file_path'] ?? ''),
                ]); ?>
                <?php if (!empty($item['file_path'])): ?>
                    <label style="display:inline-flex;align-items:center;gap:6px;margin-top:8px;font-size:.82rem;"><input type="checkbox" name="remove_file" value="1"> ลบไฟล์แนบบนเซิร์ฟเวอร์เดิม</label>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label>หรือ วางลิงก์เอกสารภายนอก (e-GP / Google Drive)</label>
                <input type="url" name="external_url" class="form-control" value="<?= e($item['external_url'] ?? '') ?>" placeholder="https://process3.gprocurement.go.th/... หรือ Google Drive">
            </div>

            <div class="toggle-grid">
                <div class="toggle-field">
                    <div class="toggle-copy">
                        <strong>เผยแพร่บนหน้าเว็บไซต์</strong>
                        <span>แสดงในโซนประกาศจัดซื้อจัดจ้างหน้าแรกและหน้า ITA</span>
                    </div>
                    <label class="toggle-switch">
                        <input type="checkbox" name="is_active" value="1" <?= ($item['is_active'] ?? 1) ? 'checked' : '' ?>>
                        <span class="toggle-slider"></span>
                    </label>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><i data-lucide="save" style="width:18px;height:18px"></i> บันทึก</button>
                <a href="<?= BASE_URL ?>/admin/procurement.php" class="btn btn-outline">ยกเลิก</a>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

    </div></main>
<script src="<?= e(assetUrl('admin/js/admin.js')) ?>"></script>
<script>lucide.createIcons();</script>
</body></html>
