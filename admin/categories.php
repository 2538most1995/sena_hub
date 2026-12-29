<?php
/**
 * Admin - จัดการหมวดหมู่
 */
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$adminTitle = 'จัดการหมวดหมู่';
$db = getDB();
$action = $_GET['action'] ?? 'list';
$id = intval($_GET['id'] ?? 0);
$message = $_SESSION['message'] ?? '';
$messageType = $_SESSION['message_type'] ?? 'success';
unset($_SESSION['message']);
unset($_SESSION['message_type']);

/**
 * Normalize slug text to URL-safe lowercase format.
 */
function normalizeCategorySlug($value) {
    $slug = strtolower(trim((string)$value));
    $slug = preg_replace('/\s+/', '-', $slug);
    $slug = preg_replace('/[^a-z0-9\-]/', '', $slug);
    $slug = preg_replace('/-+/', '-', $slug);
    return trim((string)$slug, '-');
}

/**
 * Resolve an available unique slug. Returns null when slug cannot be generated.
 */
function resolveUniqueCategorySlug(PDO $db, $slugSeed, $ignoreId = null) {
    $baseSlug = normalizeCategorySlug($slugSeed);
    if ($baseSlug === '') {
        return null;
    }

    $candidate = $baseSlug;
    $counter = 2;

    while (true) {
        if ($ignoreId) {
            $stmt = $db->prepare("SELECT id FROM categories WHERE slug = ? AND id != ? LIMIT 1");
            $stmt->execute([$candidate, $ignoreId]);
        } else {
            $stmt = $db->prepare("SELECT id FROM categories WHERE slug = ? LIMIT 1");
            $stmt->execute([$candidate]);
        }

        if (!$stmt->fetch()) {
            return $candidate;
        }

        $candidate = $baseSlug . '-' . $counter;
        $counter++;
    }
}

function categoryNameExists(PDO $db, $name, $ignoreId = null) {
    $sql = "SELECT id FROM categories WHERE type = 'news' AND name = ?";
    $params = [$name];
    if ($ignoreId) {
        $sql .= " AND id != ?";
        $params[] = $ignoreId;
    }
    $sql .= " LIMIT 1";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return (bool)$stmt->fetch();
}

function deleteCategoryAndClearReferences(PDO $db, $id) {
    $db->beginTransaction();
    try {
        foreach (['news', 'newsletters', 'articles'] as $table) {
            $stmt = $db->prepare("UPDATE `$table` SET category_id = NULL WHERE category_id = ?");
            $stmt->execute([$id]);
        }
        $stmt = $db->prepare("DELETE FROM categories WHERE id = ? AND type = 'news'");
        $stmt->execute([$id]);
        $db->commit();
        return $stmt->rowCount() > 0;
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $e;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken((string)($_POST['csrf_token'] ?? ''))) {
        $_SESSION['message'] = 'แบบฟอร์มหมดอายุ กรุณาลองอีกครั้ง';
        $_SESSION['message_type'] = 'danger';
        header('Location: ' . BASE_URL . '/admin/categories.php');
        exit;
    }
    $postedAction = $_POST['form_action'] ?? 'add';

    if ($postedAction === 'delete') {
        $deleteId = intval($_POST['id'] ?? 0);
        try {
            if ($deleteId && deleteCategoryAndClearReferences($db, $deleteId)) {
                $_SESSION['message'] = 'ลบหมวดหมู่และล้างการอ้างอิงเรียบร้อยแล้ว';
                $_SESSION['message_type'] = 'success';
            } else {
                $_SESSION['message'] = 'ไม่พบหมวดหมู่ที่ต้องการลบ';
                $_SESSION['message_type'] = 'danger';
            }
        } catch (Throwable $e) {
            $_SESSION['message'] = 'ไม่สามารถลบหมวดหมู่ได้ กรุณาลองใหม่';
            $_SESSION['message_type'] = 'danger';
        }
        header('Location: ' . BASE_URL . '/admin/categories.php');
        exit;
    }

    $name = trim((string)($_POST['name'] ?? ''));
    $slugInput = trim((string)($_POST['slug'] ?? ''));
    $type = 'news';
    $formAction = $postedAction;
    $editId = intval($_POST['id'] ?? 0);

    if ($name === '') {
        $_SESSION['message'] = 'กรุณาระบุชื่อหมวดหมู่';
        $_SESSION['message_type'] = 'danger';
        $redirectTarget = $formAction === 'edit'
            ? BASE_URL . '/admin/categories.php?action=edit&id=' . $editId
            : BASE_URL . '/admin/categories.php?action=add';
        header('Location: ' . $redirectTarget);
        exit;
    }

    if (categoryNameExists($db, $name, $formAction === 'edit' ? $editId : null)) {
        $_SESSION['message'] = 'มีชื่อหมวดหมู่นี้อยู่แล้ว กรุณาใช้ชื่ออื่น';
        $_SESSION['message_type'] = 'danger';
        $redirectTarget = $formAction === 'edit'
            ? BASE_URL . '/admin/categories.php?action=edit&id=' . $editId
            : BASE_URL . '/admin/categories.php?action=add';
        header('Location: ' . $redirectTarget);
        exit;
    }

    $slugSeed = $slugInput !== '' ? $slugInput : $name;
    $slug = resolveUniqueCategorySlug($db, $slugSeed, $formAction === 'edit' ? $editId : null);

    try {
        if ($formAction === 'add') {
            $stmt = $db->prepare("INSERT INTO categories (name, slug, type) VALUES (?, ?, ?)");
            $stmt->execute([$name, $slug, $type]);
            $_SESSION['message'] = 'เพิ่มหมวดหมู่เรียบร้อยแล้ว';
            $_SESSION['message_type'] = 'success';
        } elseif ($formAction === 'edit') {
            $stmt = $db->prepare("UPDATE categories SET name=?, slug=?, type=? WHERE id=?");
            $stmt->execute([$name, $slug, $type, $editId]);
            $_SESSION['message'] = 'แก้ไขหมวดหมู่เรียบร้อยแล้ว';
            $_SESSION['message_type'] = 'success';
        }
        header('Location: ' . BASE_URL . '/admin/categories.php');
    } catch (PDOException $e) {
        $_SESSION['message'] = 'ไม่สามารถบันทึกหมวดหมู่ได้ กรุณาตรวจสอบชื่อ/slug และลองใหม่';
        $_SESSION['message_type'] = 'danger';
        $redirectTarget = $formAction === 'edit'
            ? BASE_URL . '/admin/categories.php?action=edit&id=' . $editId
            : BASE_URL . '/admin/categories.php?action=add';
        header('Location: ' . $redirectTarget);
    }
    exit;
}

if ($action === 'delete' && $id) {
    $_SESSION['message'] = 'กรุณากดปุ่มลบจากรายการเพื่อยืนยันความปลอดภัย';
    $_SESSION['message_type'] = 'danger';
    header('Location: ' . BASE_URL . '/admin/categories.php');
    exit;
}

$item = null;
if ($action === 'edit' && $id) {
    $item = $db->prepare("SELECT * FROM categories WHERE id = ?");
    $item->execute([$id]);
    $item = $item->fetch();
}

$items = $db->query("
    SELECT c.*,
        (SELECT COUNT(*) FROM news n WHERE n.category_id = c.id) AS news_count,
        (SELECT COUNT(*) FROM newsletters nl WHERE nl.category_id = c.id) AS newsletter_count,
        (SELECT COUNT(*) FROM articles a WHERE a.category_id = c.id) AS article_count
    FROM categories c
    WHERE c.type = 'news'
    ORDER BY c.name ASC
")->fetchAll();

include __DIR__ . '/includes/admin_header.php';
include __DIR__ . '/includes/admin_sidebar.php';
?>

<?php if ($message): ?><div class="alert alert-<?= e($messageType) ?>"><i data-lucide="<?= $messageType === 'danger' ? 'alert-circle' : 'check-circle' ?>" style="width:18px;height:18px;flex-shrink:0"></i> <?= e($message) ?></div><?php endif; ?>

<?php if ($action === 'list'): ?>
<div class="category-admin-hero">
    <div>
        <span class="admin-kicker">หมวดหมู่กลาง</span>
        <h1>จัดการหมวดหมู่เนื้อหา</h1>
        <p>ใช้หมวดชุดเดียวร่วมกันสำหรับข่าวประชาสัมพันธ์ จดหมายข่าว และบทความ เพื่อลดรายการซ้ำและค้นหาได้ง่ายขึ้น</p>
    </div>
    <a href="?action=add" class="btn btn-primary"><i data-lucide="plus" style="width:18px;height:18px"></i> เพิ่มหมวดหมู่</a>
</div>

<div class="category-summary-grid">
    <div class="category-summary-card">
        <span>หมวดทั้งหมด</span>
        <strong><?= count($items) ?></strong>
    </div>
    <div class="category-summary-card">
        <span>ใช้งานในข่าว</span>
        <strong><?= array_sum(array_map(fn($n) => (int)$n['news_count'], $items)) ?></strong>
    </div>
    <div class="category-summary-card">
        <span>ใช้งานในจดหมายข่าว</span>
        <strong><?= array_sum(array_map(fn($n) => (int)$n['newsletter_count'], $items)) ?></strong>
    </div>
    <div class="category-summary-card">
        <span>ใช้งานในบทความ</span>
        <strong><?= array_sum(array_map(fn($n) => (int)$n['article_count'], $items)) ?></strong>
    </div>
</div>

<div class="card">
    <div class="card-header"><h2>หมวดหมู่ทั้งหมด (<?= count($items) ?>)</h2></div>
    <div class="card-body" style="padding:0;">
        <table class="data-table">
            <thead><tr><th>#</th><th>ชื่อ</th><th>Slug</th><th>การใช้งาน</th><th>จัดการ</th></tr></thead>
            <tbody>
                <?php foreach ($items as $i => $n): ?>
                <tr>
                    <td><?= $i+1 ?></td>
                    <td><strong><?= e($n['name']) ?></strong></td>
                    <td style="color:var(--admin-text-muted);"><?= e($n['slug'] ?? '-') ?></td>
                    <td>
                        <div class="category-usage">
                            <span>ข่าว <?= (int)$n['news_count'] ?></span>
                            <span>จดหมาย <?= (int)$n['newsletter_count'] ?></span>
                            <span>บทความ <?= (int)$n['article_count'] ?></span>
                        </div>
                    </td>
                    <td>
                        <div class="actions">
                            <a href="?action=edit&id=<?= $n['id'] ?>" class="btn btn-sm btn-warning"><i data-lucide="edit" style="width:14px;height:14px"></i></a>
                            <form method="POST" style="display:inline-flex;" data-confirm-form="ลบหมวดหมู่นี้? เนื้อหาที่เคยใช้หมวดนี้จะถูกตั้งเป็นไม่ระบุหมวด">
                                <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
                                <input type="hidden" name="form_action" value="delete">
                                <input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger"><i data-lucide="trash-2" style="width:14px;height:14px"></i></button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($items)): ?>
                <tr><td colspan="5" class="empty-state"><p>ยังไม่มีหมวดหมู่</p></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php else: ?>
<div class="card">
    <div class="card-header"><h2><?= $action === 'edit' ? 'แก้ไข' : 'เพิ่ม' ?>หมวดหมู่</h2><a href="<?= BASE_URL ?>/admin/categories.php" class="btn btn-sm btn-outline"><i data-lucide="arrow-left" style="width:16px;height:16px"></i> กลับ</a></div>
    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
            <input type="hidden" name="form_action" value="<?= $action === 'edit' ? 'edit' : 'add' ?>">
            <?php if ($item): ?><input type="hidden" name="id" value="<?= $item['id'] ?>"><?php endif; ?>
            <div class="form-row">
                <div class="form-group"><label>ชื่อหมวดหมู่ *</label><input type="text" name="name" class="form-control" value="<?= e($item['name'] ?? '') ?>" required></div>
                <div class="form-group"><label>Slug (ภาษาอังกฤษ)</label><input type="text" name="slug" class="form-control" value="<?= e($item['slug'] ?? '') ?>" placeholder="auto-generate"></div>
            </div>
            <div class="category-type-note">
                <i data-lucide="layers-3" style="width:18px;height:18px"></i>
                หมวดหมู่นี้เป็นหมวดกลาง ใช้ร่วมกันในข่าวประชาสัมพันธ์ จดหมายข่าว และบทความ
            </div>
            <div class="form-actions"><button type="submit" class="btn btn-primary"><i data-lucide="save" style="width:18px;height:18px"></i> บันทึก</button><a href="<?= BASE_URL ?>/admin/categories.php" class="btn btn-outline">ยกเลิก</a></div>
        </form>
    </div>
</div>
<?php endif; ?>
    </div></main>
<script src="<?= e(assetUrl('admin/js/admin.js')) ?>"></script>
<script>lucide.createIcons();</script>
</body></html>
