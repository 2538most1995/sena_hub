<?php
require dirname(__DIR__).'/app/bootstrap.php';
require_admin();
require_once dirname(__DIR__).'/app/favicon.php';
require_once dirname(__DIR__).'/app/uploads.php';
require dirname(__DIR__).'/app/admin-layout.php';

$error = '';
$draft = null;
$draftMeta = null;
$newUpload = null;

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        check_csrf();
        $action = (string)($_POST['action'] ?? '');
        if ($action === 'logout') {
            $_SESSION = [];
            session_destroy();
            header('Location: login.php');
            exit;
        }
        if ($action === 'save') {
            $submittedCategories = $_POST['categories'] ?? (isset($_POST['category']) ? [$_POST['category']] : []);
            $validCategories = is_array($submittedCategories) && count($submittedCategories) > 0 && count($submittedCategories) <= count(categories());
            if ($validCategories) {
                foreach ($submittedCategories as $key) {
                    if (!is_string($key) || !isset(categories()[$key])) {
                        $validCategories = false;
                        break;
                    }
                }
            }
            $selectedCategories = is_array($submittedCategories)
                ? array_values(array_filter(array_keys(categories()), fn($key) => in_array($key, $submittedCategories, true)))
                : [];

            $hasMetaForm = (string)($_POST['meta_present'] ?? '') === '1';
            $parsedMeta = null;
            if ($hasMetaForm) {
                try {
                    $parsedMeta = parse_portal_meta_input($_POST);
                    $draftMeta = $parsedMeta;
                } catch (InvalidArgumentException $metaErr) {
                    $error = $metaErr->getMessage();
                    $draftMeta = [
                        'tags' => (string)($_POST['tags'] ?? ''),
                        'roles' => is_array($_POST['roles'] ?? null) ? $_POST['roles'] : array_keys(portal_roles()),
                        'system_type' => (string)($_POST['system_type'] ?? 'internal'),
                        'login_hint' => (string)($_POST['login_hint'] ?? ''),
                        'pinned' => isset($_POST['pinned']),
                        'urgent_label' => (string)($_POST['urgent_label'] ?? ''),
                        'urgent_tone' => (string)($_POST['urgent_tone'] ?? 'info'),
                        'guide_steps' => array_filter(array_map('trim', explode("\n", str_replace("\r\n", "\n", (string)($_POST['guide_steps'] ?? ''))))),
                        'guide_tip' => (string)($_POST['guide_tip'] ?? ''),
                        'guide_video_url' => (string)($_POST['guide_video_url'] ?? ''),
                    ];
                }
            }

            $draft = [
                'id' => (int)($_POST['id'] ?? 0),
                'name' => trim((string)($_POST['name'] ?? '')),
                'description' => trim((string)($_POST['description'] ?? '')),
                'url' => trim((string)($_POST['url'] ?? '')),
                'icon' => (string)($_POST['icon'] ?? ''),
                'category' => $selectedCategories[0] ?? '',
                'categories' => $selectedCategories,
                'color' => (string)($_POST['color'] ?? ''),
                'sort_order' => (int)($_POST['sort_order'] ?? 0),
                'active' => isset($_POST['active']) ? 1 : 0,
                'featured' => $parsedMeta ? ($parsedMeta['pinned'] ? 1 : 0) : 0,
                'icon_mode' => (string)($_POST['icon_mode'] ?? 'favicon'),
            ];

            if (!$error) {
                if ($draft['name'] === '' || mb_strlen($draft['name']) > 150 || mb_strlen($draft['description']) > 255) {
                    $error = 'กรุณาระบุชื่อไม่เกิน 150 ตัวอักษร และรายละเอียดไม่เกิน 255 ตัวอักษร';
                } elseif (!is_scalar($_POST['sort_order'] ?? 0) || filter_var($_POST['sort_order'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => -2147483648, 'max_range' => 2147483647]]) === false) {
                    $error = 'ลำดับต้องเป็นจำนวนเต็มในช่วงที่รองรับ';
                } elseif ($draft['url'] !== '' && (!valid_system_url($draft['url']) || strlen($draft['url']) > 2048)) {
                    $error = 'URL ต้องขึ้นต้นด้วย http:// หรือ https:// หรือเส้นทางภายใน /... และยาวไม่เกิน 2,048 ตัวอักษร';
                } elseif (!in_array($draft['icon_mode'], ['favicon', 'icon', 'upload'], true)) {
                    $error = 'รูปแบบไอคอนไม่ถูกต้อง';
                } elseif (!$validCategories) {
                    $error = 'กรุณาเลือกอย่างน้อย 1 หมวดหมู่ และใช้หมวดหมู่ที่มีในระบบ';
                } elseif (!isset(categories()[$draft['category']]) || !in_array($draft['icon'], icons(), true) || !preg_match('/^#[0-9a-fA-F]{6}$/', $draft['color'])) {
                    $error = 'หมวดหมู่ ไอคอน หรือสีไม่ถูกต้อง';
                }
            }

            if (!$error) {
                $previousUpload = uploaded_icon_filename(settings_for_systems(db(), [$draft['id']]), $draft['id']);
                if ($draft['id']) {
                    $exists = db()->prepare('SELECT id FROM systems WHERE id=?');
                    $exists->execute([$draft['id']]);
                    if (!$exists->fetchColumn()) {
                        $error = 'ไม่พบระบบที่ต้องการแก้ไข';
                    }
                }
                if (!$error && isset($_FILES['icon_file']) && ($_FILES['icon_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                    try {
                        $newUpload = uploaded_icon_save($_FILES['icon_file']);
                        $draft['icon_mode'] = 'upload';
                    } catch (InvalidArgumentException $uploadError) {
                        $error = $uploadError->getMessage();
                    }
                }
                if (!$error && $draft['icon_mode'] === 'upload' && !$newUpload && (!$previousUpload || !is_file(uploaded_icon_directory().'/'.$previousUpload))) {
                    $error = 'กรุณาอัปโหลดรูปไอคอนก่อนเลือกใช้รูปที่อัปโหลด';
                }
            }

            if (!$error) {
                $values = [$draft['name'], $draft['description'], $draft['url'] ?: null, $draft['icon'], $draft['category'], $draft['color'], $draft['sort_order'], $draft['active'], $draft['featured']];
                db()->beginTransaction();
                if ($draft['id']) {
                    $stmt = db()->prepare('UPDATE systems SET name=?,description=?,url=?,icon=?,category=?,color=?,sort_order=?,active=?,featured=? WHERE id=?');
                    $stmt->execute([...$values, $draft['id']]);
                } else {
                    $stmt = db()->prepare('INSERT INTO systems(name,description,url,icon,category,color,sort_order,active,featured) VALUES (?,?,?,?,?,?,?,?,?)');
                    $stmt->execute($values);
                }
                $savedId = $draft['id'] ?: (int)db()->lastInsertId();
                $stmt = db()->prepare('INSERT INTO settings(setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
                $stmt->execute(['system_categories_'.$savedId, json_encode($draft['categories'], JSON_UNESCAPED_UNICODE)]);
                if (management_ready(db())) {
                    $rel = db()->prepare('DELETE FROM system_categories WHERE system_id=?');
                    $rel->execute([$savedId]);
                    $rel = db()->prepare('INSERT INTO system_categories(system_id,category_key) VALUES (?,?)');
                    foreach ($draft['categories'] as $key) {
                        $rel->execute([$savedId, $key]);
                    }
                }
                $stmt->execute(['system_icon_'.$savedId, $draft['icon_mode']]);
                $stmt->execute(['favicon_rev_'.$savedId, bin2hex(random_bytes(8))]);
                if ($newUpload) {
                    $stmt->execute(['system_upload_'.$savedId, $newUpload]);
                }
                if ($parsedMeta !== null) {
                    $stmt->execute(['system_meta_'.$savedId, json_encode($parsedMeta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
                }
                audit_change(db(), $draft['id'] ? 'system.update' : 'system.create', $draft['name']);
                db()->commit();
                if ($newUpload) {
                    uploaded_icon_remove($previousUpload);
                    $newUpload = null;
                }
                $cacheFile = favicon_cache_file($draft['url'], dirname(__DIR__).'/config/favicon-cache');
                if (is_file($cacheFile)) {
                    @unlink($cacheFile);
                }
            }
        } elseif ($action === 'bulk') {
            $ids = $_POST['ids'] ?? [];
            $operation = (string)($_POST['operation'] ?? '');
            if (!is_array($ids) || !$ids || count($ids) > 100 || !in_array($operation, ['show', 'hide'], true)) {
                $error = 'เลือกระบบและคำสั่งให้ถูกต้อง (ไม่เกิน 100 รายการ)';
            } else {
                foreach ($ids as $id) {
                    if (!is_scalar($id) || !ctype_digit((string)$id) || (int)$id < 1) {
                        $error = 'รายการระบบไม่ถูกต้อง';
                    }
                }
                if (!$error) {
                    $ids = array_unique(array_map('intval', $ids));
                    db()->beginTransaction();
                    $stmt = db()->prepare('UPDATE systems SET active=? WHERE id IN ('.implode(',', array_fill(0, count($ids), '?')).')');
                    $stmt->execute([$operation === 'show' ? 1 : 0, ...$ids]);
                    audit_change(db(), 'system.bulk', $operation.' · '.count($ids).' ระบบ');
                    db()->commit();
                }
            }
        } elseif ($action === 'refresh_favicon') {
            $id = (int)($_POST['id'] ?? 0);
            $stmt = db()->prepare('SELECT url FROM systems WHERE id=?');
            $stmt->execute([$id]);
            $url = $stmt->fetchColumn();
            if (!$url || !valid_url($url)) {
                $error = 'กรุณาใส่ URL แบบ http(s):// ก่อนดึง Favicon ใหม่';
            } else {
                $file = favicon_cache_file($url, dirname(__DIR__).'/config/favicon-cache');
                if (is_file($file) && !@unlink($file)) {
                    $error = 'ล้างแคชไม่ได้ กรุณาตรวจสิทธิ์โฟลเดอร์ config/favicon-cache';
                } else {
                    $stmt = db()->prepare('INSERT INTO settings(setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
                    $stmt->execute(['favicon_rev_'.$id, bin2hex(random_bytes(8))]);
                    $_SESSION['flash'] = 'ล้างแคชแล้ว หน้า Hub จะลองดึง Favicon ใหม่';
                    header('Location: index.php?edit='.$id.'#editor');
                    exit;
                }
            }
        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $deletedUpload = uploaded_icon_filename(settings_for_systems(db(), [$id]), $id);
            db()->beginTransaction();
            audit_change(db(), 'system.delete', 'ระบบ #'.$id);
            $stmt = db()->prepare('DELETE FROM systems WHERE id=?');
            $stmt->execute([$id]);
            $stmt = db()->prepare('DELETE FROM settings WHERE setting_key=?');
            foreach (['system_icon_', 'favicon_rev_', 'system_categories_', 'system_upload_', 'system_meta_'] as $prefix) {
                $stmt->execute([$prefix.$id]);
            }
            db()->commit();
            uploaded_icon_remove($deletedUpload);
        } elseif ($action === 'settings') {
            $public = trim((string)($_POST['public_url'] ?? ''));
            $contact = trim((string)($_POST['contact'] ?? ''));
            $notice = trim((string)($_POST['notice'] ?? ''));
            if ($public !== '' && (!valid_url($public) || parse_url($public, PHP_URL_SCHEME) !== 'https' || strlen($public) > 2048 || parse_url($public, PHP_URL_FRAGMENT) || parse_url($public, PHP_URL_QUERY))) {
                $error = 'กรุณาใช้ URL สาธารณะแบบ https:// โดยไม่มี query หรือ #';
            } elseif (mb_strlen($contact) > 2000 || mb_strlen($notice) > 2000) {
                $error = 'ข้อความต้องไม่เกิน 2,000 ตัวอักษร';
            } else {
                $stmt = db()->prepare('INSERT INTO settings(setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
                db()->beginTransaction();
                foreach (['public_url' => $public, 'contact' => $contact, 'notice' => $notice] as $k => $v) {
                    $stmt->execute([$k, $v]);
                }
                audit_change(db(), 'settings.update', 'ข้อมูลหน้าเว็บ');
                db()->commit();
            }
        } else {
            $error = 'คำสั่งไม่ถูกต้อง';
        }
        if (!$error) {
            $_SESSION['flash'] = 'บันทึกเรียบร้อยแล้ว';
            header('Location: index.php'.($action === 'settings' ? '#settings' : ($action === 'password' ? '#security' : '')));
            exit;
        }
    }

    $settings = [];
    $q = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 100);
    $filter = (string)($_GET['category'] ?? '');
    $status = (string)($_GET['status'] ?? '');
    $where = [];
    $params = [];
    if ($q !== '') {
        $where[] = '(name LIKE ? OR description LIKE ?)';
        $params[] = '%'.$q.'%';
        $params[] = '%'.$q.'%';
    }
    if (isset(categories()[$filter])) {
        $where[] = management_ready(db())
            ? 'EXISTS (SELECT 1 FROM system_categories sc WHERE sc.system_id=systems.id AND sc.category_key=?)'
            : 'category=?';
        $params[] = $filter;
    }
    if (in_array($status, ['visible', 'hidden', 'pending'], true)) {
        $where[] = ['visible' => 'active=1', 'hidden' => 'active=0', 'pending' => "(url IS NULL OR url='')"] [$status];
    }
    $clause = $where ? ' WHERE '.implode(' AND ', $where) : '';
    $stmt = db()->prepare('SELECT COUNT(*) FROM systems'.$clause);
    $stmt->execute($params);
    $total = (int)$stmt->fetchColumn();
    $page = max(1, min((int)($_GET['page'] ?? 1), max(1, (int)ceil($total / 25))));
    $offset = ($page - 1) * 25;
    $stmt = db()->prepare('SELECT * FROM systems'.$clause.' ORDER BY sort_order,id LIMIT 25 OFFSET '.$offset);
    $stmt->execute($params);
    $systems = $stmt->fetchAll();
    $stats = db()->query("SELECT COUNT(*) total, COALESCE(SUM(active=1 AND url IS NOT NULL AND url<>''),0) ready, COALESCE(SUM(active=1 AND (url IS NULL OR url='')),0) pending FROM systems")->fetch();
    $edit = $draft ?? [
        'id' => 0,
        'name' => '',
        'description' => '',
        'url' => '',
        'icon' => 'apps',
        'category' => 'student',
        'color' => '#6d28d9',
        'sort_order' => (int)db()->query('SELECT COALESCE(MAX(sort_order),0)+1 FROM systems')->fetchColumn(),
        'active' => 1,
        'featured' => 0,
    ];
    if (!$draft && isset($_GET['edit'])) {
        $stmt = db()->prepare('SELECT * FROM systems WHERE id=?');
        $stmt->execute([(int)$_GET['edit']]);
        $found = $stmt->fetch();
        if ($found) {
            $edit = $found;
        } else {
            $error = 'ไม่พบระบบที่ต้องการแก้ไข';
        }
    }
    $settings = settings_for_systems(db(), [...array_column($systems, 'id'), $edit['id']]);
} catch (Throwable $err) {
    uploaded_icon_remove($newUpload);
    try {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
    } catch (Throwable $ignored) {
    }
    unavailable($err);
}

$edit['categories'] = $edit['categories'] ?? system_categories($edit, $settings);
$edit['icon_mode'] = $edit['icon_mode'] ?? ($edit['id'] ? ($settings['system_icon_'.$edit['id']] ?? 'favicon') : 'favicon');
$editMeta = $draftMeta ?? system_portal_meta($edit, $settings);

admin_open('catalog', 'ระบบและเว็บไซต์', 'จัดการบริการ คำค้นหาอัจฉริยะ บทบาทหน้าที่ ป้ายประเภท คำใบ้ล็อกอิน และคู่มือย่อ 1 นาที');
admin_feedback($error);
?>
<div class="admin-status-strip" aria-label="System status">
    <div class="status-tile status-purple"><?= icon('apps') ?><div><strong><?= number_format($stats['total']) ?></strong><span>ระบบทั้งหมด</span></div></div>
    <div class="status-tile status-green"><?= icon('link') ?><div><strong><?= number_format($stats['ready']) ?></strong><span>พร้อมใช้งาน</span></div></div>
    <div class="status-tile status-amber"><?= icon('clipboard') ?><div><strong><?= number_format($stats['pending']) ?></strong><span>รอเพิ่มลิงก์</span></div></div>
</div>
<div class="admin-layout">
    <section class="panel">
        <div class="panel-heading"><h2>รายการระบบ <span class="count"><?= number_format($total) ?></span></h2><a href="index.php#editor">เพิ่มระบบ</a></div>
        <form method="get" class="catalog-toolbar">
            <label class="sr-only" for="catalogQuery">ค้นหาระบบ</label>
            <input type="search" id="catalogQuery" name="q" placeholder="ค้นหาชื่อหรือรายละเอียด" value="<?= e($q) ?>">
            <select name="category" aria-label="กรองหมวดหมู่">
                <option value="">ทุกหมวดหมู่</option>
                <?php foreach (categories() as $k => $v): ?>
                    <option value="<?= e($k) ?>" <?= $filter === $k ? 'selected' : '' ?>><?= e($v) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="status" aria-label="กรองสถานะ">
                <option value="">ทุกสถานะ</option>
                <?php foreach (['visible' => 'แสดงอยู่', 'hidden' => 'ซ่อนแล้ว', 'pending' => 'รอเพิ่มลิงก์'] as $k => $v): ?>
                    <option value="<?= $k ?>" <?= $status === $k ? 'selected' : '' ?>><?= $v ?></option>
                <?php endforeach; ?>
            </select>
            <button class="button secondary">ค้นหา</button>
            <a href="index.php">ล้าง</a>
        </form>
        <form method="post" id="bulkSystems" class="bulk-toolbar">
            <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
            <input type="hidden" name="action" value="bulk">
            <label class="checkbox"><input type="checkbox" data-select-all="system-selection">เลือกทั้งหน้านี้</label>
            <select name="operation" aria-label="คำสั่งสำหรับรายการที่เลือก">
                <option value="show">แสดงบน Hub</option>
                <option value="hide">ซ่อนจาก Hub</option>
            </select>
            <button class="button secondary">ใช้กับที่เลือก</button>
        </form>
        <p class="search-result" role="status">พบ <?= number_format($total) ?> รายการ · แสดงครั้งละ 25 รายการ</p>
        <div class="admin-list">
            <?php foreach ($systems as $s):
                $rowMeta = system_portal_meta($s, $settings);
                $rowType = portal_system_types()[$rowMeta['system_type']]['short'] ?? '';
                ?>
                <div class="admin-row">
                    <input class="system-selection" type="checkbox" name="ids[]" form="bulkSystems" value="<?= (int)$s['id'] ?>" aria-label="เลือก <?= e($s['name']) ?>">
                    <span class="system-icon" style="--system-color:<?= e($s['color']) ?>">
                        <?php $rowUpload = uploaded_icon_filename($settings, (int)$s['id']);
                        if (($settings['system_icon_'.$s['id']] ?? 'favicon') === 'upload' && $rowUpload): ?>
                            <img class="uploaded-row-icon" src="../system-icon.php?id=<?= (int)$s['id'] ?>&amp;v=<?= e($rowUpload) ?>" alt="" width="30" height="30">
                        <?php else: ?>
                            <?= icon($s['icon']) ?>
                        <?php endif; ?>
                    </span>
                    <div class="row-info">
                        <strong><?= e($s['name']) ?><?= $rowMeta['pinned'] ? ' · ปักหมุด' : '' ?></strong>
                        <small><?= e(system_category_labels($s, $settings)) ?> · ลำดับ <?= e($s['sort_order']) ?> · <?= !$s['active'] ? 'ซ่อนแล้ว' : ($s['url'] ? 'พร้อมใช้งาน' : 'รอเพิ่มลิงก์') ?><?= $rowType ? ' · '.e($rowType) : '' ?></small>
                    </div>
                    <a class="edit-link" href="?edit=<?= $s['id'] ?>#editor">แก้ไข</a>
                    <form method="post" data-confirm="ลบระบบ <?= e($s['name']) ?>? การลบนี้ไม่กระทบเว็บไซต์เดิม">
                        <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
                        <input type="hidden" name="id" value="<?= $s['id'] ?>">
                        <button class="delete-button" name="action" value="delete">ลบ</button>
                    </form>
                </div>
            <?php endforeach; ?>
            <?php if (!$systems): ?>
                <p>ไม่พบรายการ ล้างตัวกรองหรือเพิ่มระบบใหม่</p>
            <?php endif; ?>
        </div>
        <?php pagination($page, $total); ?>
    </section>

    <section class="panel" id="editor">
        <div class="editor-symbol"><?= icon($edit['id'] ? 'file-text' : 'plus') ?></div>
        <h2><?= $edit['id'] ? 'แก้ไขระบบ' : 'เพิ่มระบบใหม่' ?></h2>
        <form method="post" enctype="multipart/form-data" data-dirty-form>
            <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="meta_present" value="1">
            <input type="hidden" name="id" value="<?= e($edit['id']) ?>">
            <label>ชื่อระบบ<input name="name" required maxlength="150" value="<?= e($edit['name']) ?>"></label>
            <label>รายละเอียด<textarea name="description" maxlength="255" rows="2"><?= e($edit['description']) ?></textarea></label>
            <label>URL เว็บไซต์<input name="url" type="text" maxlength="2048" placeholder="https://your-system.com หรือ /downloads.php" value="<?= e($edit['url']) ?>"><small>ใส่ลิงก์ https:// หรือเส้นทางหน้าเว็บหน่วยงาน เช่น /downloads.php (เว้นว่างเพื่อแสดง “รอเพิ่มลิงก์ระบบ”)</small></label>

            <fieldset class="category-picker">
                <legend>หมวดหมู่ <span>เลือกได้หลายหมวด</span></legend>
                <p id="categoryHint">เลือกอย่างน้อย 1 หมวด เว็บไซต์จะแสดงในทุกหมวดที่เลือก โดยใช้ข้อมูลเดียวกัน</p>
                <div class="category-options">
                    <?php foreach (categories() as $k => $v): ?>
                        <label><input type="checkbox" name="categories[]" value="<?= e($k) ?>" <?= in_array($k, $edit['categories'], true) ? 'checked' : '' ?> aria-describedby="categoryHint"><span><?= e($v) ?></span></label>
                    <?php endforeach; ?>
                </div>
            </fieldset>

            <details class="profile-details" open>
                <summary>ข้อมูลช่วยค้นหาและ UX สำหรับครู (Tags / บทบาท / ป้าย / คู่มือ 1 นาที)</summary>
                <label>คำค้นหาเพิ่มเติม (Smart Search Tags)
                    <input name="tags" maxlength="400" placeholder="เช่น ใบลา, กรอกเกรด, กผ-04, ข้อสอบ, SAR" value="<?= e($editMeta['tags']) ?>">
                    <small>ใส่คำที่ครูคุ้นเคยคั่นด้วยเครื่องหมายจุลภาค (,) เพื่อให้ค้นหาเจอใน 5 วินาที</small>
                </label>

                <fieldset class="category-picker">
                    <legend>บทบาทผู้ใช้งาน (Role Filter)</legend>
                    <p>เลือกบทบาทที่ใช้งานระบบนี้ (หากไม่เลือกจะแสดงให้ทุกบทบาท)</p>
                    <div class="category-options">
                        <?php foreach (portal_roles() as $rKey => $rDef): ?>
                            <label><input type="checkbox" name="roles[]" value="<?= e($rKey) ?>" <?= in_array($rKey, $editMeta['roles'], true) ? 'checked' : '' ?>><span><?= e($rDef['label']) ?></span></label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>

                <div class="two-columns">
                    <label>ป้ายประเภทระบบ (Badge)
                        <select name="system_type">
                            <?php foreach (portal_system_types() as $tKey => $tDef): ?>
                                <option value="<?= e($tKey) ?>" <?= $editMeta['system_type'] === $tKey ? 'selected' : '' ?>><?= e($tDef['label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>คำใบ้การเข้าสู่ระบบ (Login Hint)
                        <input name="login_hint" maxlength="120" list="loginHintPresets" placeholder="เช่น ใช้เลขบัตรประชาชน 13 หลัก" value="<?= e($editMeta['login_hint']) ?>">
                        <datalist id="loginHintPresets">
                            <?php foreach (portal_login_hint_presets() as $preset): ?>
                                <option value="<?= e($preset) ?>"></option>
                            <?php endforeach; ?>
                        </datalist>
                    </label>
                </div>

                <label class="checkbox"><input type="checkbox" name="pinned" <?= $editMeta['pinned'] ? 'checked' : '' ?>>ปักหมุดไว้ในโซน “ปักหมุดและงานด่วนช่วงนี้” ด้านบนสุด</label>

                <div class="two-columns">
                    <label>ป้ายแจ้งเตือนด่วน (ถ้ามี)
                        <input name="urgent_label" maxlength="60" placeholder="เช่น ด่วน! ส่งภายใน 20 ธ.ค." value="<?= e($editMeta['urgent_label']) ?>">
                    </label>
                    <label>สีป้ายแจ้งเตือน
                        <select name="urgent_tone">
                            <?php foreach (portal_urgent_tones() as $uKey => $uLabel): ?>
                                <option value="<?= e($uKey) ?>" <?= $editMeta['urgent_tone'] === $uKey ? 'selected' : '' ?>><?= e($uLabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </div>

                <label>คู่มือย่อ 1 นาที (พิมพ์ขั้นตอนละ 1 บรรทัด แนะนำ 3-4 ข้อ)
                    <textarea name="guide_steps" rows="4" placeholder="1 บรรทัดต่อ 1 ขั้นตอน"><?= e(implode("\n", $editMeta['guide_steps'])) ?></textarea>
                </label>
                <label>ข้อแนะนำเพิ่มเติมในหน้าต่างคู่มือ
                    <input name="guide_tip" maxlength="240" placeholder="เช่น หากลืมรหัสผ่าน ติดต่องานทะเบียน สกร.อ.เสนา" value="<?= e($editMeta['guide_tip']) ?>">
                </label>
                <label>ลิงก์วิดีโอหรือคู่มือฉบับเต็ม (ไม่บังคับ)
                    <input name="guide_video_url" type="url" maxlength="2048" placeholder="https://..." value="<?= e($editMeta['guide_video_url']) ?>">
                </label>
            </details>

            <label>รูปภาพของระบบ
                <select name="icon_mode">
                    <option value="favicon" <?= $edit['icon_mode'] === 'favicon' ? 'selected' : '' ?>>ดึง Favicon จากเว็บไซต์เดิม</option>
                    <option value="icon" <?= $edit['icon_mode'] === 'icon' ? 'selected' : '' ?>>ใช้ไอคอนที่เลือกด้านล่าง</option>
                    <option value="upload" <?= $edit['icon_mode'] === 'upload' ? 'selected' : '' ?>>ใช้รูปที่อัปโหลดเอง</option>
                </select>
                <small>หากเว็บไม่มี Favicon หรือดึงไม่ได้ ระบบจะใช้ไอคอนด้านล่างแทน</small>
            </label>
            <div class="icon-upload">
                <label for="iconFile">อัปโหลดรูปไอคอน<input id="iconFile" type="file" name="icon_file" accept="image/png,image/jpeg,image/webp" aria-describedby="uploadHint"></label>
                <p id="uploadHint">PNG, JPG หรือ WebP ไม่เกิน 2 MB ระบบย่อรูปให้พอดีและจัดกึ่งกลาง เมื่อเลือกรูปใหม่จะใช้รูปนี้แทนไอคอนเดิม</p>
                <?php $uploadedPreview = uploaded_icon_filename($settings, (int)$edit['id']); ?>
                <div class="upload-preview" <?= !$uploadedPreview ? 'hidden' : '' ?>>
                    <img id="iconPreview" <?= $uploadedPreview ? 'src="../system-icon.php?id='.(int)$edit['id'].'&amp;v='.e($uploadedPreview).'"' : '' ?> alt="ตัวอย่างรูปไอคอน" width="64" height="64">
                    <span id="iconPreviewLabel">รูปที่อัปโหลดไว้ (เว้นช่องไฟล์ว่างเพื่อเก็บรูปนี้)</span>
                </div>
                <p class="upload-feedback" role="status" id="uploadFeedback"></p>
            </div>
            <div class="form-grid">
                <label>ไอคอน<select name="icon"><?php foreach (icons() as $i): ?><option <?= $edit['icon'] === $i ? 'selected' : '' ?>><?= e($i) ?></option><?php endforeach; ?></select></label>
                <label>สีไอคอน<input type="color" name="color" value="<?= e($edit['color']) ?>"></label>
                <label>ลำดับ<input type="number" name="sort_order" min="-2147483648" max="2147483647" value="<?= e($edit['sort_order']) ?>"></label>
            </div>
            <label class="checkbox"><input type="checkbox" name="active" <?= $edit['active'] ? 'checked' : '' ?>>แสดงบนหน้า Hub</label>
            <div class="form-actions">
                <button class="button">บันทึกระบบ</button>
                <?php if ($edit['id']): ?><a href="index.php#editor">ยกเลิก</a><?php endif; ?>
            </div>
        </form>
        <?php if ($edit['id'] && $edit['url'] && valid_url($edit['url'])): ?>
            <form method="post" class="favicon-refresh">
                <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
                <input type="hidden" name="id" value="<?= (int)$edit['id'] ?>">
                <button class="button secondary" name="action" value="refresh_favicon">ดึง Favicon ใหม่</button>
                <p>ใช้เมื่อเว็บเดิมเปลี่ยนรูป หรือการดึงครั้งก่อนขัดข้อง</p>
            </form>
        <?php endif; ?>
    </section>
</div>
<?php admin_close(); ?>
