<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$db = getDB();
$feed = getFacebookNewsState($db);
$adminUrl = buildAppUrl('admin/facebook_posts.php');
$postId = is_string($_GET['post'] ?? null) ? $_GET['post'] : '';
$viewMode = ($_GET['view'] ?? '') === 'deleted' ? 'deleted' : 'list';
$categories = getCategoriesByType('news');
$categoryIds = array_map('intval', array_column($categories, 'id'));
$selectedCategory = (int)filter_input(INPUT_GET, 'category', FILTER_VALIDATE_INT, ['options' => ['min_range' => -1]]);
$search = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 120) : '';
$requestedPage = max(1, (int)filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]));
$listUrl = static function (int $page, string $post = '', string $view = '') use ($adminUrl, $search, $selectedCategory): string {
    $query = array_filter([
        'q' => $view === 'deleted' ? '' : $search,
        'category' => $view === 'deleted' ? 0 : $selectedCategory,
        'page' => ($view === 'deleted' || $page <= 1) ? '' : $page,
        'post' => $post,
        'view' => $view,
    ]);
    return $query ? $adminUrl . '?' . http_build_query($query) : $adminUrl;
};

$post = null;
$error = '';
$notice = $_SESSION['facebook_post_notice'] ?? '';
unset($_SESSION['facebook_post_notice']);
if ($postId !== '') {
    if (preg_match('/\A[A-Za-z0-9_-]{1,190}\z/', $postId)) {
        $post = getFacebookNewsPost($db, $feed['page_id'], $postId);
    }
    if (!$post) {
        http_response_code(404);
        $error = 'ไม่พบโพสต์ที่ต้องการแก้ไข';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    $postAction = (string)($_POST['post_action'] ?? 'save');
    if (!is_string($csrf) || !verifyCsrfToken($csrf)) {
        http_response_code(403);
        $error = 'เซสชันหมดอายุหรือไฟล์มีขนาดเกินกำหนด กรุณาเปิดหน้าใหม่แล้วลองอีกครั้ง';
    } elseif ($postAction === 'delete') {
        $targetPostId = is_string($_POST['post_id'] ?? null) ? trim($_POST['post_id']) : '';
        try {
            if (($_POST['page_id'] ?? '') !== $feed['page_id']) {
                throw new RuntimeException('เพจที่เชื่อมต่อมีการเปลี่ยนแปลง กรุณาเปิดรายการโพสต์อีกครั้ง');
            }
            if ($targetPostId === '' || !preg_match('/\A[A-Za-z0-9_-]{1,190}\z/', $targetPostId)) {
                throw new InvalidArgumentException('ไม่พบรหัสโพสต์ที่ต้องการลบ');
            }
            deleteFacebookNewsPost($db, $feed['page_id'], $targetPostId);
            $_SESSION['facebook_post_notice'] = 'ลบโพสต์ออกจากเว็บไซต์เรียบร้อยแล้ว (ระบบจะไม่ดึงโพสต์นี้กลับมาซ้ำ)';
            header('Location: ' . $listUrl($requestedPage), true, 303);
            exit;
        } catch (PDOException $exception) {
            $error = 'ลบโพสต์ไม่สำเร็จ กรุณาลองอีกครั้ง';
            error_log('Could not delete a Facebook post: ' . $exception->getMessage());
        } catch (InvalidArgumentException | RuntimeException $exception) {
            $error = $exception->getMessage();
        }
    } elseif ($postAction === 'restore_deleted') {
        $targetPostId = is_string($_POST['post_id'] ?? null) ? trim($_POST['post_id']) : '';
        try {
            if (($_POST['page_id'] ?? '') !== $feed['page_id']) {
                throw new RuntimeException('เพจที่เชื่อมต่อมีการเปลี่ยนแปลง กรุณาเปิดรายการโพสต์อีกครั้ง');
            }
            if ($targetPostId === '' || !preg_match('/\A[A-Za-z0-9_-]{1,190}\z/', $targetPostId)) {
                throw new InvalidArgumentException('ไม่พบรหัสโพสต์ที่ต้องการกู้คืน');
            }
            restoreFacebookNewsDeletedPost($db, $feed['page_id'], $targetPostId);
            $_SESSION['facebook_post_notice'] = 'กู้คืนโพสต์กลับเข้าสู่ระบบเรียบร้อยแล้ว';
            header('Location: ' . $listUrl(1, '', 'deleted'), true, 303);
            exit;
        } catch (PDOException $exception) {
            $error = 'กู้คืนโพสต์ไม่สำเร็จ กรุณาลองอีกครั้ง';
            error_log('Could not restore a deleted Facebook post: ' . $exception->getMessage());
        } catch (InvalidArgumentException | RuntimeException $exception) {
            $error = $exception->getMessage();
        }
    } elseif ($post) {
        $categoryInput = $_POST['category_id'] ?? '';
        $category = $categoryInput === '' ? null : filter_var($categoryInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $reset = ($_POST['cover_action'] ?? '') === 'reset';
        $previousCover = (string)($post['cover_image'] ?? '');
        $cover = $reset ? '' : (is_string($_POST['current_image'] ?? null) ? trim($_POST['current_image']) : $previousCover);
        $uploadedCover = '';
        try {
            if (($_POST['page_id'] ?? '') !== $feed['page_id']) {
                throw new RuntimeException('เพจที่เชื่อมต่อมีการเปลี่ยนแปลง กรุณาเปิดรายการโพสต์อีกครั้ง');
            }
            if ($category !== null && !in_array($category, $categoryIds, true)) {
                throw new InvalidArgumentException('กรุณาเลือกหมวดหมู่ข่าวที่มีอยู่');
            }

            if (!$reset && isset($_FILES['image']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $upload = uploadFile($_FILES['image'], 'news');
                if (!$upload['success']) {
                    throw new InvalidArgumentException($upload['message']);
                }
                $cover = $uploadedCover = $upload['path'];
            } elseif ($cover !== '' && $cover !== $previousCover) {
                $file = resolveStoredUploadPath($cover);
                if (strlen($cover) > 255 || $file === null || !isValidUploadedImage($file)) {
                    throw new InvalidArgumentException('รูปปกที่เลือกใช้ไม่ได้ กรุณาเลือกรูปจากคลังหรืออัปโหลดรูปใหม่');
                }
                $cover = ltrim($cover, '/');
            }

            saveFacebookNewsPost($db, $feed['page_id'], $postId, $category, $cover);
            $_SESSION['facebook_post_notice'] = $reset ? 'คืนรูปปกจาก Facebook แล้ว' : 'บันทึกการตั้งค่าโพสต์แล้ว';
            header('Location: ' . $listUrl($requestedPage, $postId), true, 303);
            exit;
        } catch (PDOException $exception) {
            $error = 'บันทึกไม่สำเร็จ กรุณาลองอีกครั้ง';
            error_log('Could not save a Facebook post display setting.');
        } catch (InvalidArgumentException | RuntimeException $exception) {
            $error = $exception->getMessage();
        }
        if ($uploadedCover !== '') {
            deleteStoredUploadFile($uploadedCover);
        }
    }
}

$deletedCount = countFacebookNewsDeletedPosts($db, $feed['page_id']);
$deletedPosts = [];
if ($postId === '' && $viewMode === 'deleted') {
    $deletedPosts = listFacebookNewsDeletedPosts($db, $feed['page_id'], 100);
} elseif ($postId === '') {
    $params = [$feed['page_id']];
    $from = 'FROM facebook_news_posts p LEFT JOIN facebook_news_overrides o
        ON o.page_id = p.page_id AND o.post_id = p.post_id WHERE p.page_id = ?';
    if ($search !== '') {
        $from .= ' AND (p.title LIKE ? OR p.excerpt LIKE ?)';
        $pattern = '%' . $search . '%';
        array_push($params, $pattern, $pattern);
    }
    if ($selectedCategory === -1) {
        $from .= ' AND o.category_id IS NULL';
    } elseif ($selectedCategory > 0) {
        $from .= ' AND o.category_id = ?';
        $params[] = $selectedCategory;
    }

    $perPage = 18;
    if ($search === '' && $selectedCategory === 0) {
        $total = $feed['post_count'];
    } else {
        $stmt = $db->prepare("SELECT COUNT(*) $from");
        $stmt->execute($params);
        $total = (int)$stmt->fetchColumn();
    }
    $totalPages = max(1, (int)ceil($total / $perPage));
    $page = min($requestedPage, $totalPages);
    $offset = ($page - 1) * $perPage;
    $select = "SELECT p.post_id, p.title, p.published_at, p.image, p.permalink AS external_url, o.category_id, o.cover_image
               $from ORDER BY p.published_at DESC, p.post_id DESC LIMIT $perPage OFFSET $offset";
    $stmt = $db->prepare($select);
    $stmt->execute($params);
    $posts = $stmt->fetchAll();
}

$categoryNames = array_column($categories, 'name', 'id');
$adminTitle = $post ? 'แก้ไขโพสต์ Facebook' : 'จัดการโพสต์ Facebook';
$adminLoadMediaPicker = (bool)$post;
$adminLoadRichEditor = false;
include __DIR__ . '/includes/admin_header.php';
include __DIR__ . '/includes/admin_sidebar.php';
?>

<?php if ($error !== '' || $notice !== ''): ?>
    <div class="alert alert-<?= $error !== '' ? 'danger' : 'success' ?>" role="status" data-persistent-alert><?= e($error ?: $notice) ?></div>
<?php endif; ?>

<?php if ($post): ?>
    <div class="workspace-page-heading">
        <a class="btn btn-outline" href="<?= e($listUrl($requestedPage)) ?>"><i data-lucide="arrow-left" aria-hidden="true"></i> กลับไปรายการโพสต์</a>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a class="btn btn-outline" href="<?= e($post['permalink']) ?>" target="_blank" rel="noopener noreferrer"><i data-lucide="external-link" aria-hidden="true"></i> เปิดโพสต์ต้นฉบับ</a>
            <form method="post" action="<?= e($listUrl($requestedPage)) ?>" style="display:inline;" onsubmit="return confirm('ยืนยันลบโพสต์นี้ออกจากเว็บไซต์? ระบบจะไม่ดึงโพสต์นี้กลับมาซ้ำในการซิงก์รอบถัดไป');">
                <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
                <input type="hidden" name="page_id" value="<?= e($feed['page_id']) ?>">
                <input type="hidden" name="post_action" value="delete">
                <input type="hidden" name="post_id" value="<?= e($post['post_id']) ?>">
                <button type="submit" class="btn btn-danger"><i data-lucide="trash-2" aria-hidden="true"></i> ลบโพสต์นี้</button>
            </form>
        </div>
    </div>
    <div class="workspace-feed-layout facebook-post-editor">
        <section class="workspace-panel" aria-labelledby="facebook-post-display">
            <div class="workspace-panel-heading"><h2 id="facebook-post-display">การแสดงบนเว็บไซต์</h2></div>
            <form method="post" enctype="multipart/form-data" action="<?= e($listUrl($requestedPage, $postId)) ?>">
                <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
                <input type="hidden" name="page_id" value="<?= e($feed['page_id']) ?>">
                <div class="form-group">
                    <label for="facebook-post-category">หมวดหมู่ข่าว</label>
                    <select class="form-control" id="facebook-post-category" name="category_id">
                        <option value="">ไม่ระบุหมวดหมู่</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= (int)$category['id'] ?>" <?= (int)$post['category_id'] === (int)$category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php renderAdminMediaImageField([
                    'label' => 'รูปปกข่าว',
                    'value' => $post['cover_image'] ?? '',
                    'fallback_image' => publishedNewsImageUrl(['post_id' => $post['post_id'], 'image' => $post['image'], 'external_url' => $post['permalink']]),
                    'note' => 'เลือกรูปจากคลังหรืออัปโหลดรูปเพื่อใช้บนหน้าแรกและหน้ารวมข่าว',
                    'preview_class' => 'facebook-cover-preview',
                ]); ?>
                <div class="workspace-form-actions">
                    <button class="btn btn-primary" type="submit"><i data-lucide="save" aria-hidden="true"></i> บันทึก</button>
                    <?php if (!empty($post['cover_image'])): ?>
                        <button class="btn btn-outline" type="submit" name="cover_action" value="reset"><i data-lucide="rotate-ccw" aria-hidden="true"></i> ใช้รูปจาก Facebook</button>
                    <?php endif; ?>
                </div>
            </form>
        </section>
        <aside class="workspace-panel facebook-post-context" aria-label="โพสต์ต้นฉบับ">
            <div class="workspace-field-help"><?= e(publishedNewsDate($post)) ?></div>
            <h2><?= e($post['title']) ?></h2>
            <?php if ($post['excerpt'] !== ''): ?><p><?= e($post['excerpt']) ?></p><?php endif; ?>
        </aside>
    </div>
<?php elseif ($postId !== ''): ?>
    <a class="btn btn-outline" href="<?= e($listUrl($requestedPage)) ?>">กลับไปรายการโพสต์</a>
<?php elseif ($viewMode === 'deleted'): ?>
    <div class="card workspace-news-list">
        <div class="card-header">
            <h2>โพสต์ที่ลบออกจากเว็บไซต์ <small>(<?= number_format(count($deletedPosts)) ?>)</small></h2>
            <a class="btn btn-outline" href="<?= e($adminUrl) ?>"><i data-lucide="arrow-left" aria-hidden="true"></i> กลับไปรายการโพสต์ทั้งหมด</a>
        </div>
        <?php if ($deletedPosts): ?>
            <ul class="workspace-news-items facebook-post-rows">
                <?php foreach ($deletedPosts as $del): ?>
                    <li>
                        <span class="workspace-news-image" aria-hidden="true"><i data-lucide="trash-2"></i></span>
                        <div class="workspace-news-title">
                            <strong><?= e($del['title'] ?: $del['post_id']) ?></strong>
                            <small>โพสต์เมื่อ <?= e($del['published_at'] ? publishedNewsDate(['published_at' => $del['published_at']]) : '-') ?> · ลบเมื่อ <?= e(thaiDateShort(substr((string)$del['deleted_at'], 0, 10))) ?></small>
                        </div>
                        <div class="workspace-news-actions">
                            <form method="post" action="<?= e($listUrl(1, '', 'deleted')) ?>" style="display:inline;" onsubmit="return confirm('ต้องการกู้คืนโพสต์นี้กลับมาแสดงบนเว็บไซต์หรือไม่?');">
                                <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
                                <input type="hidden" name="page_id" value="<?= e($feed['page_id']) ?>">
                                <input type="hidden" name="post_action" value="restore_deleted">
                                <input type="hidden" name="post_id" value="<?= e($del['post_id']) ?>">
                                <button type="submit" class="btn btn-sm btn-outline"><i data-lucide="rotate-ccw" style="width:14px;height:14px" aria-hidden="true"></i> กู้คืน</button>
                            </form>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="card-body">ไม่มีโพสต์ที่ถูกลบ</p>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="card workspace-news-list">
        <div class="card-header">
            <h2>โพสต์จากเพจ <small>(<?= number_format($total) ?>)</small></h2>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <?php if ($deletedCount > 0): ?>
                    <a class="btn btn-outline" href="<?= e($listUrl(1, '', 'deleted')) ?>"><i data-lucide="trash-2" aria-hidden="true"></i> รายการที่ลบแล้ว (<?= number_format($deletedCount) ?>)</a>
                <?php endif; ?>
                <a class="btn btn-outline" href="<?= e(buildAppUrl('admin/facebook_news.php')) ?>"><i data-lucide="settings" aria-hidden="true"></i> ตั้งค่าการเชื่อมต่อ</a>
            </div>
        </div>
        <form class="workspace-news-filters" method="get" action="<?= e($adminUrl) ?>">
            <label>ค้นหาโพสต์<input class="form-control" type="search" name="q" value="<?= e($search) ?>" maxlength="120" placeholder="ชื่อหรือข้อความในโพสต์"></label>
            <label>หมวดหมู่
                <select class="form-control" name="category">
                    <option value="0">ทุกหมวดหมู่</option>
                    <option value="-1" <?= $selectedCategory === -1 ? 'selected' : '' ?>>ยังไม่ระบุหมวดหมู่</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int)$category['id'] ?>" <?= $selectedCategory === (int)$category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button type="submit" class="btn btn-outline"><i data-lucide="search" aria-hidden="true"></i> ค้นหา</button>
            <?php if ($search !== '' || $selectedCategory !== 0): ?><a class="btn btn-outline" href="<?= e($adminUrl) ?>">ล้างตัวกรอง</a><?php endif; ?>
        </form>
        <?php if ($posts): ?>
            <ul class="workspace-news-items facebook-post-rows">
                <?php foreach ($posts as $item): ?>
                    <li>
                        <span class="workspace-news-image" aria-hidden="true">
                            <?php if ($image = publishedNewsImageUrl($item)): ?>
                                <img src="<?= e($image) ?>" alt="" loading="lazy" decoding="async">
                            <?php else: ?><i data-lucide="image"></i><?php endif; ?>
                        </span>
                        <div class="workspace-news-title">
                            <a href="<?= e($listUrl($page, $item['post_id'])) ?>"><?= e($item['title']) ?></a>
                            <small><?= e(publishedNewsDate($item)) ?> · <?= e($categoryNames[$item['category_id']] ?? 'ยังไม่ระบุหมวดหมู่') ?></small>
                        </div>
                        <div class="workspace-news-actions" style="display:flex;align-items:center;gap:6px;flex-wrap:nowrap;">
                            <a class="btn btn-sm btn-outline" href="<?= e($listUrl($page, $item['post_id'])) ?>">แก้ไข</a>
                            <form method="post" action="<?= e($listUrl($page)) ?>" style="display:inline;margin:0;" onsubmit="return confirm('ยืนยันลบโพสต์นี้ออกจากเว็บไซต์? ระบบจะไม่ดึงโพสต์นี้กลับมาซ้ำในการซิงก์รอบถัดไป');">
                                <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
                                <input type="hidden" name="page_id" value="<?= e($feed['page_id']) ?>">
                                <input type="hidden" name="post_action" value="delete">
                                <input type="hidden" name="post_id" value="<?= e($item['post_id']) ?>">
                                <button type="submit" class="btn btn-sm btn-danger" aria-label="ลบโพสต์ <?= e($item['title']) ?>">ลบ</button>
                            </form>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="card-body"><?= $search !== '' || $selectedCategory !== 0 ? 'ไม่พบโพสต์ตามตัวกรอง' : 'ยังไม่มีโพสต์ในคลัง' ?></p>
        <?php endif; ?>
        <?php if ($totalPages > 1): ?>
            <nav class="facebook-post-pagination" aria-label="หน้ารายการโพสต์">
                <?php if ($page > 1): ?><a class="btn btn-sm btn-outline" href="<?= e($listUrl($page - 1)) ?>">ก่อนหน้า</a><?php endif; ?>
                <span>หน้า <?= $page ?> / <?= $totalPages ?></span>
                <?php if ($page < $totalPages): ?><a class="btn btn-sm btn-outline" href="<?= e($listUrl($page + 1)) ?>">ถัดไป</a><?php endif; ?>
            </nav>
        <?php endif; ?>
    </div>
<?php endif; ?>

    </div>
</main>
<script src="<?= e(assetUrl('admin/js/admin.js')) ?>"></script>
<script>window.lucide?.createIcons();</script>
</body>
</html>
