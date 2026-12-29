<?php
/**
 * Admin - จัดการเอกสาร/ดาวน์โหลด
 */
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/sena_operations.php';
require_once __DIR__ . '/../includes/sena_official_docs_library.php';
require_once __DIR__ . '/../includes/gdrive_storage.php';
requireLogin();

$adminTitle = 'จัดการเอกสาร/ดาวน์โหลด';
$db = getDB();
ensureDownloadsCoverColumn($db);
ensureSenaOfficialDocsSeeded($db);
$action = $_GET['action'] ?? 'list';
$id = intval($_GET['id'] ?? 0);
$filterCat = trim((string)($_GET['cat'] ?? ''));
$filterQ = trim((string)($_GET['q'] ?? ''));
$message = $_SESSION['message'] ?? '';
$messageType = $_SESSION['message_type'] ?? 'success';
unset($_SESSION['message']);
unset($_SESSION['message_type']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken((string)($_POST['csrf_token'] ?? ''))) {
        $_SESSION['message'] = 'แบบฟอร์มหมดอายุ กรุณาลองอีกครั้ง';
        $_SESSION['message_type'] = 'danger';
        header('Location: ' . BASE_URL . '/admin/downloads.php');
        exit;
    }

    if (($_POST['form_action'] ?? '') === 'delete') {
        $deleteId = intval($_POST['id'] ?? 0);
        if ($deleteId > 0) {
            $stmt = $db->prepare("SELECT file_path, file_url FROM downloads WHERE id = ?");
            $stmt->execute([$deleteId]);
            $deleted = $stmt->fetch();
            if (!empty($deleted['file_path'])) {
                deleteStoredUploadFile($deleted['file_path']);
            }
            $db->prepare("DELETE FROM downloads WHERE id = ?")->execute([$deleteId]);
            senaSafeAudit($db, 'download_delete', $deleteId, 'downloads');
            $trashedDrive = !empty($deleted['file_url']) ? gdriveTrashUrlsIfUnused($db, [(string)$deleted['file_url']]) : 0;
            $_SESSION['message'] = 'ลบเอกสารเรียบร้อยแล้ว' . ($trashedDrive > 0 ? ' (ย้ายไฟล์ใน Google Drive ลงถังขยะแล้ว)' : '');
            $_SESSION['message_type'] = 'success';
        }
        header('Location: ' . BASE_URL . '/admin/downloads.php');
        exit;
    }

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $file_url = normalizeUrlValue($_POST['file_url'] ?? '');
    if ($file_url === '#') {
        $file_url = '';
    }
    $cover_url = trim((string)($_POST['cover_url'] ?? ''));
    if ($cover_url !== '' && preg_match('#^https?://#i', $cover_url)) {
        $cover_url = normalizeUrlValue($cover_url);
        if ($cover_url === '#') {
            $cover_url = '';
        }
    }
    $file_type = strtoupper(trim($_POST['file_type'] ?? 'PDF'));
    $doc_category = trim($_POST['doc_category'] ?? 'ทั่วไป');
    $newDocCat = trim((string)($_POST['new_doc_category'] ?? ''));
    if ($newDocCat !== '') {
        $catRes = gdriveAddCustomDocCategory($db, $newDocCat);
        if (!empty($catRes['success'])) {
            $doc_category = (string)$catRes['name'];
        }
    }
    $sort_order = intval($_POST['sort_order'] ?? 0);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $currentFilePath = trim((string)($_POST['current_file'] ?? ''));
    $file_path = $currentFilePath;
    $file_size = trim($_POST['current_file_size'] ?? '');
    $hasNewUpload = !empty($_FILES['file']['name']);
    $uploadNotice = '';
    $uploadedToDrive = false;
    
    if ($hasNewUpload) {
        $upload = gdriveHandleAdminUpload($db, $_FILES['file'], 'downloads', $doc_category, 'documents', false, $title);
        if (!empty($upload['success'])) {
            if (($upload['storage'] ?? '') === 'gdrive') {
                $file_url = (string)$upload['view_url'];
                $file_size = (string)($upload['size_text'] ?? '');
                $file_path = '';
                $uploadedToDrive = true;
                if ($currentFilePath !== '') {
                    deleteStoredUploadFile($currentFilePath);
                }
            } else {
                $file_path = (string)$upload['path'];
                $file_size = !empty($upload['size_text']) ? (string)$upload['size_text'] : (!empty($upload['size']) ? formatBytes((int)$upload['size']) : $file_size);
                $file_url = '';
                if ($currentFilePath !== '' && $currentFilePath !== $file_path) {
                    deleteStoredUploadFile($currentFilePath);
                }
            }
            $extMap = ['PDF' => 'PDF', 'DOC' => 'DOC', 'DOCX' => 'DOC', 'XLS' => 'XLS', 'XLSX' => 'XLS', 'PPT' => 'PPT', 'PPTX' => 'PPT'];
            $upExt = strtoupper((string)($upload['ext'] ?? ''));
            if (isset($extMap[$upExt])) {
                $file_type = $extMap[$upExt];
            }
            $uploadNotice = (string)($upload['notice'] ?? '');
        } else {
            $_SESSION['message'] = (string)($upload['message'] ?? 'อัปโหลดไฟล์ไม่สำเร็จ');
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
            $file_size = '';
        }
        $file_path = '';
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
    
    $driveSuffix = $uploadedToDrive ? ' (จัดเก็บบน Google Drive เรียบร้อย)' : ($uploadNotice !== '' ? ' · ' . $uploadNotice : '');
    $coverUrlVal = $cover_url !== '' ? $cover_url : null;
    if ($_POST['form_action'] === 'add') {
        $stmt = $db->prepare("INSERT INTO downloads (title, description, file_path, file_url, cover_url, file_type, file_size, doc_category, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$title, $description, $file_path, $file_url, $coverUrlVal, $file_type, $file_size, $doc_category, $sort_order, $is_active]);
        senaSafeAudit($db, 'download_add', (int)$db->lastInsertId(), $title);
        $_SESSION['message'] = 'เพิ่มเอกสารเรียบร้อยแล้ว' . $driveSuffix;
        $_SESSION['message_type'] = 'success';
    } elseif ($_POST['form_action'] === 'edit') {
        $oldStmt = $db->prepare("SELECT file_url FROM downloads WHERE id = ?");
        $oldStmt->execute([intval($_POST['id'] ?? 0)]);
        $oldUrl = (string)($oldStmt->fetchColumn() ?: '');
        $stmt = $db->prepare("UPDATE downloads SET title=?, description=?, file_path=?, file_url=?, cover_url=?, file_type=?, file_size=?, doc_category=?, sort_order=?, is_active=? WHERE id=?");
        $stmt->execute([$title, $description, $file_path, $file_url, $coverUrlVal, $file_type, $file_size, $doc_category, $sort_order, $is_active, $_POST['id']]);
        senaSafeAudit($db, 'download_edit', intval($_POST['id'] ?? 0), $title);
        $trashedOld = ($oldUrl !== '' && $oldUrl !== $file_url) ? gdriveTrashUrlsIfUnused($db, [$oldUrl]) : 0;
        $_SESSION['message'] = 'แก้ไขเอกสารเรียบร้อยแล้ว' . $driveSuffix . ($trashedOld > 0 ? ' · ย้ายไฟล์เดิมใน Drive ลงถังขยะแล้ว' : '');
        $_SESSION['message_type'] = 'success';
    }
    header('Location: ' . BASE_URL . '/admin/downloads.php');
    exit;
}

if ($action === 'delete' && $id) {
    $_SESSION['message'] = 'กรุณากดปุ่มลบจากรายการเพื่อยืนยันความปลอดภัย';
    $_SESSION['message_type'] = 'danger';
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
$allCategories = [];
$listPage = max(1, (int)($_GET['page'] ?? 1));
$listPerPage = 40;
$listTotalItems = 0;
$listTotalPages = 1;
if ($action === 'list') {
    $allCategories = $db->query("SELECT DISTINCT COALESCE(NULLIF(TRIM(doc_category), ''), 'ทั่วไป') AS c FROM downloads ORDER BY c")->fetchAll(PDO::FETCH_COLUMN);
    $where = [];
    $params = [];
    if ($filterCat !== '') {
        $where[] = "COALESCE(NULLIF(TRIM(doc_category), ''), 'ทั่วไป') = ?";
        $params[] = $filterCat;
    }
    if ($filterQ !== '') {
        $like = '%' . strtr($filterQ, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $where[] = "(title LIKE ? ESCAPE '!' OR description LIKE ? ESCAPE '!')";
        array_push($params, $like, $like);
    }
    $whereClause = $where ? " WHERE " . implode(' AND ', $where) : '';
    $countStmt = $db->prepare("SELECT COUNT(*) FROM downloads" . $whereClause);
    $countStmt->execute($params);
    $listTotalItems = (int)$countStmt->fetchColumn();
    $listTotalPages = max(1, (int)ceil($listTotalItems / $listPerPage));
    $listPage = min($listPage, $listTotalPages);
    $offset = ($listPage - 1) * $listPerPage;

    $sql = "SELECT * FROM downloads" . $whereClause . " ORDER BY sort_order ASC, id DESC LIMIT {$listPerPage} OFFSET {$offset}";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $items = $stmt->fetchAll();
}

include __DIR__ . '/includes/admin_header.php';
include __DIR__ . '/includes/admin_sidebar.php';
?>

<?php if ($message): ?><div class="alert alert-<?= e($messageType) ?>"><i data-lucide="<?= $messageType === 'danger' ? 'alert-circle' : 'check-circle' ?>" style="width:18px;height:18px;flex-shrink:0"></i> <?= e($message) ?></div><?php endif; ?>

<?php if ($action === 'list'): ?>
<div class="card">
    <div class="card-header" style="flex-wrap:wrap;gap:10px;">
        <h2>เอกสารทั้งหมด (<?= number_format($listTotalItems) ?>)</h2>
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <form method="GET" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin:0;">
                <input type="search" name="q" value="<?= e($filterQ) ?>" class="form-control" style="width:230px;min-height:36px;padding:6px 10px;" placeholder="ค้นหาชื่อเอกสาร...">
                <select name="cat" class="form-control" style="width:210px;min-height:36px;padding:6px 10px;" onchange="this.form.submit()">
                    <option value="">ทุกหมวดหมู่</option>
                    <?php foreach ($allCategories as $c): ?>
                        <option value="<?= e($c) ?>" <?= $filterCat === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-sm btn-outline"><i data-lucide="search" style="width:14px;height:14px"></i> ค้นหา</button>
                <?php if ($filterCat !== '' || $filterQ !== ''): ?>
                    <a href="<?= BASE_URL ?>/admin/downloads.php" class="btn btn-sm btn-outline">ล้างตัวกรอง</a>
                <?php endif; ?>
            </form>
            <a href="<?= BASE_URL ?>/admin/gdrive_storage.php" class="btn btn-outline btn-sm"><i data-lucide="cloud-upload" style="width:15px;height:15px"></i> คลัง Google Drive</a>
            <a href="?action=add" class="btn btn-primary btn-sm"><i data-lucide="plus" style="width:16px;height:16px"></i> เพิ่ม</a>
        </div>
    </div>
    <div class="card-body" style="padding:0;overflow-x:auto;">
        <table class="data-table">
            <thead><tr><th style="width:88px">ลาก</th><th>ชื่อเอกสาร</th><th>หมวดหมู่</th><th>ประเภท</th><th>แหล่งไฟล์</th><th>ลำดับ</th><th>สถานะ</th><th>จัดการ</th></tr></thead>
            <tbody<?= ($filterCat === '' && $filterQ === '' && $listTotalPages <= 1) ? ' data-sortable-list data-sortable-entity="downloads" data-sortable-mode="flat"' : '' ?>>
                <?php foreach ($items as $i => $n): ?>
                <?php
                    $sourceType = getDownloadSourceType($n);
                    $isDriveDoc = $sourceType === 'external' && gdriveIsUrl((string)($n['file_url'] ?? ''));
                    $adminCover = senaResolveDocumentCoverUrls($n, 120, 400)['thumb'];
                ?>
                <tr data-sortable-id="<?= (int)$n['id'] ?>">
                    <td data-sequence-cell><span class="drag-handle"><i data-lucide="grip-vertical" style="width:16px;height:16px"></i><?= (($listPage - 1) * $listPerPage) + $i + 1 ?></span></td>
                    <td>
                        <div style="display:flex;align-items:center;gap:10px;">
                            <?php if ($adminCover !== ''): ?>
                                <img src="<?= e($adminCover) ?>" alt="" width="32" height="42" loading="lazy" referrerpolicy="no-referrer" style="width:32px;height:42px;object-fit:cover;border-radius:4px;border:1px solid #e2e8f0;flex-shrink:0;">
                            <?php endif; ?>
                            <span>
                                <?= e(truncateText($n['title'], 72)) ?>
                                <?php if ($sourceType === 'external' && !empty($n['file_url'])): ?>
                                    <a href="<?= e($n['file_url']) ?>" target="_blank" rel="noopener noreferrer" title="เปิดลิงก์เอกสาร" style="margin-left:4px;color:#2563eb;"><i data-lucide="external-link" style="width:13px;height:13px;vertical-align:middle"></i></a>
                                <?php endif; ?>
                            </span>
                        </div>
                    </td>
                    <td><span class="badge badge-secondary"><?= e($n['doc_category'] ?? 'ทั่วไป') ?></span></td>
                    <td><span class="badge badge-info"><?= e($n['file_type']) ?></span></td>
                    <td>
                        <?php if ($isDriveDoc): ?>
                            <span class="badge badge-gdrive">☁️ Google Drive</span>
                        <?php elseif ($sourceType === 'local'): ?>
                            <span class="badge badge-warning">เซิร์ฟเวอร์</span>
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
                    <td><div class="actions"><a href="?action=edit&id=<?= $n['id'] ?>" class="btn btn-sm btn-warning"><i data-lucide="edit" style="width:14px;height:14px"></i></a><form method="POST" style="display:inline-flex;" data-confirm-form="ลบเอกสารนี้?"><input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>"><input type="hidden" name="form_action" value="delete"><input type="hidden" name="id" value="<?= (int)$n['id'] ?>"><button type="submit" class="btn btn-sm btn-danger" aria-label="ลบเอกสาร"><i data-lucide="trash-2" style="width:14px;height:14px"></i></button></form></div></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($items)): ?><tr><td colspan="8" class="empty-state"><p>ยังไม่มีเอกสาร</p></td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php renderAdminPagination($listPage, $listTotalPages, $listTotalItems, ['cat' => $filterCat, 'q' => $filterQ]); ?>
</div>
<?php else: ?>
<div class="card">
    <div class="card-header"><h2><?= $action === 'edit' ? 'แก้ไข' : 'เพิ่ม' ?>เอกสาร</h2><a href="<?= BASE_URL ?>/admin/downloads.php" class="btn btn-sm btn-outline"><i data-lucide="arrow-left" style="width:16px;height:16px"></i> กลับ</a></div>
    <div class="card-body">
        <?php
            $curCat = (string)($item['doc_category'] ?? 'คู่มือ/แนวทาง สกร.');
            $catFolderJsMap = [];
            foreach (getDocCategories() as $cLabel) {
                $resolvedF = gdriveResolveTargetFolder($db, 'downloads', $cLabel);
                $catFolderJsMap[$cLabel] = ['name' => $resolvedF['name'] ?? $cLabel, 'url' => $resolvedF['url'] ?? gdriveDefaultFolders()['root']['url']];
            }
            renderAdminDriveStatusBanner($db, 'downloads', $catFolderJsMap[$curCat]['name'] ?? 'sena_hub');
        ?>
        <script>window.GDRIVE_CAT_FOLDER_MAP = <?= json_encode($catFolderJsMap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;</script>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
            <input type="hidden" name="form_action" value="<?= $action === 'edit' ? 'edit' : 'add' ?>">
            <?php if ($item): ?><input type="hidden" name="id" value="<?= $item['id'] ?>"><?php endif; ?>
            <input type="hidden" name="current_file" value="<?= e($item['file_path'] ?? '') ?>">
            <input type="hidden" name="current_file_size" value="<?= e($item['file_size'] ?? '') ?>">
            
            <div class="form-group"><label>ชื่อเอกสาร *</label><input type="text" name="title" class="form-control" value="<?= e($item['title'] ?? '') ?>" placeholder="เช่น คู่มือการดำเนินงาน สกร. พ.ศ. 2569" required></div>
            <div class="form-group"><label>คำอธิบาย</label><input type="text" name="description" class="form-control" value="<?= e($item['description'] ?? '') ?>" placeholder="รายละเอียดสั้น ๆ เพื่อช่วยให้ค้นหาง่ายขึ้น"></div>
            <div class="form-row">
                <div class="form-group">
                    <label>หมวดหมู่เอกสาร (แยกโฟลเดอร์บน Google Drive อัตโนมัติ)</label>
                    <div class="gd-cat-row">
                        <select name="doc_category" class="form-control" data-gdrive-cat-select>
                            <?php foreach (getDocCategories() as $cat): ?>
                                <option value="<?= e($cat) ?>" <?= $curCat === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="button" class="btn btn-sm btn-outline" data-toggle-new-cat="#newDocCatBox" title="เพิ่มหมวดหมู่เอกสารใหม่">
                            <i data-lucide="folder-plus" style="width:15px;height:15px"></i> เพิ่มหมวดใหม่
                        </button>
                    </div>
                    <div id="newDocCatBox" class="gd-new-cat-box" hidden>
                        <input type="text" name="new_doc_category" class="form-control" style="flex:1 1 200px;" placeholder="พิมพ์ชื่อหมวดหมู่ใหม่ เช่น งานประกันคุณภาพ SAR" maxlength="80">
                        <small style="color:#6d28d9;width:100%;">เมื่อกดบันทึก ระบบจะสร้างหมวดหมู่และโฟลเดอร์ใหม่ใน Google Drive ให้ทันที</small>
                    </div>
                </div>
                <div class="form-group"><label>ประเภทไฟล์</label><select name="file_type" class="form-control"><option <?= ($item['file_type'] ?? '') === 'PDF' ? 'selected' : '' ?>>PDF</option><option <?= ($item['file_type'] ?? '') === 'DOC' ? 'selected' : '' ?>>DOC</option><option <?= ($item['file_type'] ?? '') === 'XLS' ? 'selected' : '' ?>>XLS</option><option <?= ($item['file_type'] ?? '') === 'PPT' ? 'selected' : '' ?>>PPT</option><option <?= ($item['file_type'] ?? '') === 'WEB' ? 'selected' : '' ?>>WEB</option></select></div>
            </div>
            <div class="form-group">
                <label>อัปโหลดไฟล์เอกสาร (ส่งตรงขึ้น Google Drive ตามหมวดหมู่ด้านบน)</label>
                <?php renderAdminDriveDropzone([
                    'name' => 'file',
                    'accept' => '.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip',
                    'title' => 'ลากไฟล์เอกสารมาวางที่นี่ หรือคลิกเพื่อเลือกไฟล์',
                    'hint' => 'รองรับ PDF, Word, Excel, PowerPoint สูงสุด 25 MB · ประหยัดพื้นที่เซิร์ฟเวอร์',
                    'current_url' => !empty($item['file_url']) ? $item['file_url'] : ($item['file_path'] ?? ''),
                ]); ?>
            </div>
            <div class="form-group"><label>หรือ วางลิงก์ Google Drive / URL เอกสารโดยตรง</label><input type="text" name="file_url" class="form-control" value="<?= e($item['file_url'] ?? '') ?>" placeholder="https://drive.google.com/file/d/.../view"></div>
            <div class="form-group">
                <label>ลิงก์ภาพปกเอกสาร (cover_url · ไม่บังคับ)</label>
                <input type="text" name="cover_url" class="form-control" value="<?= e($item['cover_url'] ?? '') ?>" placeholder="https://... หรือ http://pattana.dole.go.th/site/uploads/book/....jpg (เว้นว่างเพื่อดึงปกจาก Google Drive อัตโนมัติ)">
                <?php if (!empty($item)): $editCover = senaResolveDocumentCoverUrls($item, 180, 600)['thumb']; if ($editCover !== ''): ?>
                    <div style="margin-top:8px;"><img src="<?= e($editCover) ?>" alt="ตัวอย่างภาพปก" loading="lazy" referrerpolicy="no-referrer" style="height:96px;border-radius:6px;border:1px solid #cbd5e1;"></div>
                <?php endif; endif; ?>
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
