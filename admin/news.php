<?php
/**
 * Admin - จัดการข่าวประชาสัมพันธ์
 */
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/sena_operations.php';
require_once __DIR__ . '/../includes/gdrive_storage.php';
requireLogin();

$adminTitle = 'จัดการข่าวประชาสัมพันธ์';
$db = getDB();
$newsAdminUrl = BASE_URL . '/admin/news.php';
$action = $_GET['action'] ?? 'list';
$action = in_array($action, ['add', 'edit'], true) ? $action : 'list';
$categories = getCategoriesByType('news');
$categoryIds = array_map('intval', array_column($categories, 'id'));
$id = (int)filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$message = $_SESSION['message'] ?? '';
$messageType = $_SESSION['message_type'] ?? 'success';
unset($_SESSION['message'], $_SESSION['message_type']);

$getNews = static function (int $newsId) use ($db) {
    $stmt = $db->prepare('SELECT * FROM news WHERE id = ?');
    $stmt->execute([$newsId]);
    return $stmt->fetch() ?: null;
};
$item = $action === 'edit' ? $getNews($id) : null;
if ($action === 'edit' && $item === null && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['message'] = 'ไม่พบข่าวที่ต้องการแก้ไข';
    $_SESSION['message_type'] = 'danger';
    header('Location: ' . $newsAdminUrl);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!is_string($csrf) || !verifyCsrfToken($csrf)) {
        http_response_code(403);
        exit('เซสชันหมดอายุ กรุณาเปิดหน้าจัดการข่าวอีกครั้ง');
    }
    $formAction = $_POST['form_action'] ?? '';
    $postedId = (int)filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($formAction === 'delete') {
        $targetRow = $getNews($postedId);
        $stmt = $db->prepare('DELETE FROM news WHERE id = ?');
        $stmt->execute([$postedId]);
        $deleted = $stmt->rowCount() === 1;
        $trashedDrive = 0;
        if ($deleted && $targetRow) {
            senaSafeAudit($db, 'news_delete', $postedId, (string)($targetRow['title'] ?? ''));
            if (!empty($targetRow['image']) && !gdriveIsUrl((string)$targetRow['image'])) {
                deleteStoredUploadFile((string)$targetRow['image']);
            }
            $driveCandidates = array_merge(
                [(string)($targetRow['image'] ?? '')],
                gdriveExtractAllFileIdsFromHtml((string)($targetRow['content'] ?? ''))
            );
            $trashedDrive = gdriveTrashUrlsIfUnused($db, $driveCandidates);
        }
        $_SESSION['message'] = $deleted
            ? ('ลบข่าวเรียบร้อยแล้ว' . ($trashedDrive > 0 ? " (ย้ายไฟล์ใน Google Drive ลงถังขยะ {$trashedDrive} ไฟล์)" : ''))
            : 'ไม่พบข่าวที่ต้องการลบ';
        $_SESSION['message_type'] = $deleted ? 'success' : 'danger';
        header('Location: ' . $newsAdminUrl, true, 303);
        exit;
    }
    if (!in_array($formAction, ['add', 'edit'], true)) {
        http_response_code(400);
        exit('คำขอแก้ไขข่าวไม่ถูกต้อง');
    }
    $action = $formAction;
    $existing = $action === 'edit' ? $getNews($postedId) : null;
    if ($action === 'edit' && $existing === null) {
        $_SESSION['message'] = 'ไม่พบข่าวที่ต้องการแก้ไข';
        $_SESSION['message_type'] = 'danger';
        header('Location: ' . $newsAdminUrl, true, 303);
        exit;
    }

    $title = is_string($_POST['title'] ?? null) ? trim($_POST['title']) : '';
    $content = sanitizeRichContent(is_string($_POST['content'] ?? null) ? $_POST['content'] : '');
    $excerpt = is_string($_POST['excerpt'] ?? null) ? trim($_POST['excerpt']) : '';
    $categoryId = (int)filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
    $newNewsCat = trim((string)($_POST['new_news_category'] ?? ''));
    if ($newNewsCat !== '' && mb_strlen($newNewsCat) <= 80) {
        $chkCat = $db->prepare("SELECT id FROM categories WHERE name = ? AND type = 'news' LIMIT 1");
        $chkCat->execute([$newNewsCat]);
        $foundCatId = (int)$chkCat->fetchColumn();
        if ($foundCatId > 0) {
            $categoryId = $foundCatId;
        } else {
            $slugBase = 'news-' . substr(md5($newNewsCat), 0, 8);
            $insCat = $db->prepare("INSERT INTO categories (name, slug, type) VALUES (?, ?, 'news')");
            $insCat->execute([$newNewsCat, $slugBase]);
            $categoryId = (int)$db->lastInsertId();
            $categoryIds[] = $categoryId;
        }
    }
    $isPinned = ($_POST['is_pinned'] ?? '') === '1' ? 1 : 0;
    $isActive = ($_POST['is_active'] ?? '') === '1' ? 1 : 0;
    $existingImage = (string)($existing['image'] ?? '');
    $image = is_string($_POST['current_image'] ?? null) ? trim($_POST['current_image']) : $existingImage;
    $message = '';
    $messageType = 'danger';
    $uploaded = false;
    $uploadedToDrive = false;
    $uploadNotice = '';

    if ($title === '' || mb_strlen($title) > 500 || mb_strlen($excerpt) > 500) {
        $message = 'กรอกหัวข้อข่าว และใช้ข้อความไม่เกิน 500 ตัวอักษรต่อช่อง';
    } elseif ($categoryId !== null && !in_array($categoryId, $categoryIds, true)) {
        $message = 'ไม่พบหมวดหมู่ข่าวที่เลือก กรุณาเลือกหมวดหมู่อีกครั้ง';
    } elseif (!empty($_FILES['image']['name'])) {
        $upload = gdriveHandleAdminUpload($db, $_FILES['image'], 'news', '', 'news', true, $title);
        if (!empty($upload['success'])) {
            if (($upload['storage'] ?? '') === 'gdrive') {
                $image = (string)$upload['image_url'];
                $uploadedToDrive = true;
            } else {
                $image = (string)$upload['path'];
                $uploaded = true;
            }
            $uploadNotice = (string)($upload['notice'] ?? '');
        } else {
            $message = (string)($upload['message'] ?? 'อัปโหลดรูปข่าวไม่สำเร็จ');
        }
    } elseif ($image !== '' && $image !== $existingImage) {
        if (!gdriveIsUrl($image)) {
            $imagePath = resolveStoredUploadPath($image);
            if ($imagePath === null || !isValidUploadedImage($imagePath)) {
                $image = $existingImage;
                $message = 'ไม่พบรูปข่าวที่เลือก กรุณาเลือกรูปอีกครั้ง';
            }
        }
    }

    if ($message === '') {
        try {
            $values = [$title, $content, $excerpt, $image, $categoryId, $isPinned, $isActive];
            if ($action === 'add') {
                $stmt = $db->prepare('INSERT INTO news (title, content, excerpt, image, category_id, is_pinned, is_active, author_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute(array_merge($values, [$_SESSION['admin_id']]));
                senaSafeAudit($db, 'news_add', (int)$db->lastInsertId(), $title);
                $trashedOld = 0;
            } else {
                $oldDriveCandidates = array_merge(
                    [$existingImage],
                    gdriveExtractAllFileIdsFromHtml((string)($existing['content'] ?? ''))
                );
                $stmt = $db->prepare('UPDATE news SET title = ?, content = ?, excerpt = ?, image = ?, category_id = ?, is_pinned = ?, is_active = ? WHERE id = ?');
                $stmt->execute(array_merge($values, [$postedId]));
                senaSafeAudit($db, 'news_edit', $postedId, $title);
                if ($existingImage !== '' && $existingImage !== $image && !gdriveIsUrl($existingImage)) {
                    deleteStoredUploadFile($existingImage);
                }
                $trashedOld = gdriveTrashUrlsIfUnused($db, $oldDriveCandidates);
            }
            $driveSuffix = $uploadedToDrive ? ' (เก็บรูปปกบน Google Drive แล้ว)' : ($uploadNotice !== '' ? ' · ' . $uploadNotice : '');
            if ($trashedOld > 0) {
                $driveSuffix .= " · ย้ายรูปเดิมใน Drive ลงถังขยะ {$trashedOld} ไฟล์";
            }
            $_SESSION['message'] = ($action === 'add' ? 'เพิ่มข่าวเรียบร้อยแล้ว' : 'แก้ไขข่าวเรียบร้อยแล้ว') . $driveSuffix;
            $_SESSION['message_type'] = 'success';
            header('Location: ' . $newsAdminUrl, true, 303);
            exit;
        } catch (PDOException $error) {
            if ($uploaded) {
                deleteStoredUploadFile($image);
                $image = $existingImage;
            }
            error_log('Unable to save news.');
            $message = 'บันทึกข่าวไม่สำเร็จ กรุณาลองอีกครั้ง';
        }
    }
    $item = ['id' => $postedId, 'title' => $title, 'excerpt' => $excerpt, 'content' => $content, 'image' => $image,
        'category_id' => $categoryId, 'is_pinned' => $isPinned, 'is_active' => $isActive];
}

$listPage = max(1, (int)($_GET['page'] ?? 1));
$listPerPage = 40;
$listTotalItems = 0;
$listTotalPages = 1;
if ($action === 'list') {
    $query = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 100) : '';
    $status = $_GET['status'] ?? '';
    $statuses = ['' => 'ทุกสถานะ', 'published' => 'เผยแพร่', 'hidden' => 'ซ่อนอยู่'];
    $status = is_string($status) && array_key_exists($status, $statuses) ? $status : '';
    $conditions = [];
    $params = [];
    if ($query !== '') {
        $conditions[] = '(n.title LIKE ? OR n.excerpt LIKE ?)';
        $params = ['%' . $query . '%', '%' . $query . '%'];
    }
    if ($status !== '') {
        $conditions[] = 'n.is_active = ?';
        $params[] = $status === 'published' ? 1 : 0;
    }
    $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
    $countStmt = $db->prepare("SELECT COUNT(*) FROM news n $where");
    $countStmt->execute($params);
    $listTotalItems = (int)$countStmt->fetchColumn();
    $listTotalPages = max(1, (int)ceil($listTotalItems / $listPerPage));
    $listPage = min($listPage, $listTotalPages);
    $offset = ($listPage - 1) * $listPerPage;

    $stmt = $db->prepare("SELECT n.*, c.name AS category_name FROM news n LEFT JOIN categories c ON n.category_id = c.id $where ORDER BY n.created_at DESC, n.id DESC LIMIT {$listPerPage} OFFSET {$offset}");
    $stmt->execute($params);
    $items = $stmt->fetchAll();
}

include __DIR__ . '/includes/admin_header.php';
include __DIR__ . '/includes/admin_sidebar.php';
?>

<?php if ($message): ?>
<div class="alert alert-<?= e($messageType) ?>" role="status" <?= $messageType === 'danger' ? 'data-persistent-alert' : '' ?>><i data-lucide="<?= $messageType === 'danger' ? 'alert-circle' : 'check-circle' ?>" aria-hidden="true"></i> <?= e($message) ?></div>
<?php endif; ?>

<?php if ($action === 'list'): ?>
<div class="card workspace-news-list">
    <div class="card-header">
        <h2>ข่าวบนเว็บไซต์ <small>(<?= number_format($listTotalItems) ?>)</small></h2>
        <div class="workspace-news-heading-actions">
            <a href="<?= e(buildAppUrl('admin/gdrive_storage.php')) ?>" class="btn btn-outline"><i data-lucide="cloud-upload" aria-hidden="true"></i> คลัง Google Drive</a>
            <a href="<?= e(buildAppUrl('admin/news_layout.php')) ?>" class="btn btn-outline">รูปแบบข่าวหน้าแรก</a>
            <a href="<?= e(buildAppUrl('admin/facebook_posts.php')) ?>" class="btn btn-outline">จัดการโพสต์ Facebook</a>
            <a href="?action=add" class="btn btn-primary"><i data-lucide="plus" aria-hidden="true"></i> เพิ่มข่าว</a>
        </div>
    </div>
    <form class="workspace-news-filters" method="get" action="<?= e($newsAdminUrl) ?>">
        <label>ค้นหาข่าว<input type="search" name="q" class="form-control" value="<?= e($query) ?>" maxlength="100" placeholder="หัวข้อหรือคำอธิบายข่าว"></label>
        <label>สถานะ
            <select name="status" class="form-control">
                <?php foreach ($statuses as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= $status === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button type="submit" class="btn btn-outline"><i data-lucide="search" aria-hidden="true"></i> ค้นหา</button>
        <?php if ($query !== '' || $status !== ''): ?><a href="<?= e($newsAdminUrl) ?>" class="btn btn-outline">ล้างตัวกรอง</a><?php endif; ?>
    </form>
    <?php if ($items): ?>
        <ul class="workspace-news-items">
            <?php foreach ($items as $news): ?>
                <?php $newsId = (int)$news['id']; ?>
                <li>
                    <span class="workspace-news-image" aria-hidden="true">
                        <?php if ($news['image']): ?>
                            <img src="<?= e(normalizeRichContentUrl($news['image'])) ?>" alt="" loading="lazy">
                        <?php else: ?><i data-lucide="newspaper"></i><?php endif; ?>
                    </span>
                    <div class="workspace-news-title">
                        <a href="?action=edit&amp;id=<?= $newsId ?>"><?= e($news['title']) ?></a>
                        <small><?= e(thaiDateShort($news['created_at'])) ?><?= $news['category_name'] ? ' · ' . e($news['category_name']) : '' ?><?= $news['is_pinned'] ? ' · ข่าวสำคัญ' : '' ?><?= !empty($news['image']) && gdriveIsUrl((string)$news['image']) ? ' · ☁️ Google Drive' : '' ?></small>
                    </div>
                    <label class="workspace-news-toggle ajax-status-toggle">
                        <input type="checkbox" data-table="news" data-id="<?= $newsId ?>" aria-label="เผยแพร่ <?= e($news['title']) ?>" <?= $news['is_active'] ? 'checked' : '' ?>>
                        <span data-status-caption><?= $news['is_active'] ? 'เผยแพร่' : 'ซ่อนอยู่' ?></span>
                    </label>
                    <div class="workspace-news-actions">
                        <a href="?action=edit&amp;id=<?= $newsId ?>" class="btn btn-sm btn-outline">แก้ไข</a>
                        <form method="post" action="<?= e($newsAdminUrl) ?>" data-confirm-form="ลบข่าวนี้ใช่หรือไม่?">
                            <input type="hidden" name="form_action" value="delete">
                            <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
                            <input type="hidden" name="id" value="<?= $newsId ?>">
                            <button type="submit" class="btn btn-sm btn-outline workspace-delete" aria-label="ลบ <?= e($news['title']) ?>" title="ลบข่าว"><i data-lucide="trash-2" aria-hidden="true"></i></button>
                        </form>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
        <?php renderAdminPagination($listPage, $listTotalPages, $listTotalItems, ['q' => $query, 'status' => $status]); ?>
    <?php else: ?>
        <p class="card-body"><?= $query !== '' || $status !== '' ? 'ไม่พบข่าวตามตัวกรอง' : 'ยังไม่มีข่าว' ?></p>
    <?php endif; ?>
</div>

<?php else: ?>
<!-- Add/Edit Form -->
<div class="card">
    <div class="card-header">
        <h2><?= $action === 'edit' ? 'แก้ไขข่าว' : 'เพิ่มข่าวใหม่' ?></h2>
        <a href="<?= BASE_URL ?>/admin/news.php" class="btn btn-sm btn-outline"><i data-lucide="arrow-left" style="width:16px;height:16px"></i> กลับ</a>
    </div>
    <div class="card-body">
        <?php renderAdminDriveStatusBanner($db, 'news'); ?>
        <form method="post" action="<?= e($newsAdminUrl) ?>" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
            <input type="hidden" name="form_action" value="<?= $action === 'edit' ? 'edit' : 'add' ?>">
            <?php if ($action === 'edit'): ?><input type="hidden" name="id" value="<?= (int)$item['id'] ?>"><?php endif; ?>
            
            <div class="form-group">
                <label for="title">หัวข้อข่าว *</label>
                <input type="text" id="title" name="title" class="form-control" value="<?= e($item['title'] ?? '') ?>" maxlength="500" required>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="category_id">หมวดหมู่ข่าว</label>
                    <div class="gd-cat-row">
                        <select id="category_id" name="category_id" class="form-control">
                            <option value="">-- เลือกหมวดหมู่ --</option>
                            <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= ($item['category_id'] ?? '') == $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="button" class="btn btn-sm btn-outline" data-toggle-new-cat="#newNewsCatBox" title="เพิ่มหมวดหมู่ข่าวใหม่">
                            <i data-lucide="plus" style="width:15px;height:15px"></i> เพิ่มหมวดใหม่
                        </button>
                    </div>
                    <div id="newNewsCatBox" class="gd-new-cat-box" hidden>
                        <input type="text" name="new_news_category" class="form-control" style="flex:1 1 180px;" placeholder="พิมพ์ชื่อหมวดหมู่ข่าวใหม่ เช่น ข่าวกิจกรรมพิเศษ" maxlength="80">
                        <small style="color:#6d28d9;width:100%;">สร้างหมวดหมู่ข่าวใหม่และผูกกับข่าวนี้ทันทีเมื่อกดบันทึก</small>
                    </div>
                </div>
                <?php renderAdminMediaImageField([
                    'label' => 'รูปภาพข่าว (อัปโหลดเก็บที่ Google Drive โฟลเดอร์ 09)',
                    'value' => $item['image'] ?? '',
                    'note' => 'รูปปกข่าวและรูปในเนื้อหาจะส่งเก็บใน Google Drive (09_ข่าวประชาสัมพันธ์_และสื่อ) เพื่อประหยัดพื้นที่เซิร์ฟเวอร์',
                ]); ?>
            </div>
            
            <div class="form-group">
                <label for="excerpt">คำอธิบายสั้น</label>
                <input type="text" id="excerpt" name="excerpt" class="form-control" value="<?= e($item['excerpt'] ?? '') ?>" maxlength="500" placeholder="สรุปเนื้อหาสั้น ๆ">
            </div>
            
            <div class="form-group">
                <label for="content">เนื้อหา</label>
                <textarea id="content" name="content" class="form-control rich-editor" rows="10"><?= e($item['content'] ?? '') ?></textarea>
                <small style="display:block;margin-top:8px;color:var(--admin-text-muted);">รองรับการฝัง `iframe` จากโดเมนที่อนุญาต เช่น YouTube, Google Maps, Google Docs, Facebook และ Canva รวมถึงปุ่ม `อัลบั้มกริด` สำหรับจัดรูปภาพแบบ 2x2, 3x3 และ 4x4</small>
            </div>
            
            <div class="toggle-grid">
                <div class="toggle-field">
                    <div class="toggle-copy">
                        <strong>ข่าวสำคัญ</strong>
                        <span>แสดงป้ายข่าวสำคัญบนการ์ด</span>
                    </div>
                    <label class="toggle-switch">
                        <input type="checkbox" name="is_pinned" value="1" <?= ($item['is_pinned'] ?? 0) ? 'checked' : '' ?>>
                        <span class="toggle-slider"></span>
                    </label>
                </div>
                <div class="toggle-field">
                    <div class="toggle-copy">
                        <strong>เผยแพร่</strong>
                        <span>เปิดให้ผู้เข้าชมเห็นข่าวนี้บนเว็บไซต์</span>
                    </div>
                    <label class="toggle-switch">
                        <input type="checkbox" name="is_active" value="1" <?= ($item['is_active'] ?? 1) ? 'checked' : '' ?>>
                        <span class="toggle-slider"></span>
                    </label>
                </div>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><i data-lucide="save" style="width:18px;height:18px"></i> บันทึก</button>
                <a href="<?= BASE_URL ?>/admin/news.php" class="btn btn-outline">ยกเลิก</a>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

    </div>
</main>
<script src="<?= e(assetUrl('admin/js/admin.js')) ?>"></script>
<script>window.lucide?.createIcons();</script>
</body>
</html>
