<?php
/**
 * Admin - จัดการเมนูเว็บไซต์
 */
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/sena_operations.php';
require_once __DIR__ . '/../includes/public_navigation.php';
requireLogin();

$adminTitle = 'จัดการเมนู';
$db = getDB();
$csrf = getCsrfToken();
$error = '';
$action = $_GET['action'] ?? 'list';
$id = intval($_GET['id'] ?? 0);
$message = $_SESSION['message'] ?? '';
unset($_SESSION['message']);

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !verifyCsrfToken($token)) {
        http_response_code(403);
        exit('แบบฟอร์มหมดอายุ กรุณาเปิดหน้านี้อีกครั้ง');
    }
    $formAction = $_POST['form_action'] ?? '';
    if ($formAction === 'toggle_status') {
        $toggleId = intval($_POST['id'] ?? 0);
        if ($toggleId > 0) {
            $stmt = $db->prepare("SELECT id, title, is_active, parent_id FROM menus WHERE id = ? LIMIT 1");
            $stmt->execute([$toggleId]);
            $menuToToggle = $stmt->fetch();

            if ($menuToToggle) {
                $nextStatus = !empty($menuToToggle['is_active']) ? 0 : 1;
                $db->prepare("UPDATE menus SET is_active = ? WHERE id = ?")->execute([$nextStatus, $toggleId]);

                if ($nextStatus === 0 && empty($menuToToggle['parent_id'])) {
                    $db->prepare("UPDATE menus SET is_active = 0 WHERE parent_id = ?")->execute([$toggleId]);
                }

                $_SESSION['message'] = $nextStatus
                    ? 'เปิดใช้งานเมนูเรียบร้อยแล้ว'
                    : 'ปิดใช้งานเมนูเรียบร้อยแล้ว';
            }
        }

        header('Location: ' . BASE_URL . '/admin/menus.php');
        exit;
    }

    if (($_POST['form_action'] ?? '') === 'move') {
        $moveId = intval($_POST['id'] ?? 0);
        $direction = $_POST['direction'] ?? '';

        if ($moveId > 0 && in_array($direction, ['up', 'down'], true)) {
            if (moveMenuPosition($db, $moveId, $direction)) {
                $_SESSION['message'] = $direction === 'up'
                    ? 'เลื่อนเมนูขึ้นเรียบร้อยแล้ว'
                    : 'เลื่อนเมนูลงเรียบร้อยแล้ว';
            }
        }

        header('Location: ' . BASE_URL . '/admin/menus.php');
        exit;
    }

    if ($formAction === 'delete') {
        $deleteId = filter_var($_POST['id'] ?? 0,FILTER_VALIDATE_INT) ?: 0;
        $db->beginTransaction();
        try {
            $parent = $db->prepare('SELECT parent_id FROM menus WHERE id=? FOR UPDATE');
            $parent->execute([$deleteId]);
            $row = $parent->fetch();
            if ($row) {
                $db->prepare('DELETE FROM menus WHERE id=?')->execute([$deleteId]);
                normalizeMenuSortOrders($db,$row['parent_id'] !== null ? (int)$row['parent_id'] : null);
                senaSafeAudit($db, 'menu_delete', $deleteId, 'menus');
                $_SESSION['message'] = 'ลบเมนูเรียบร้อยแล้ว';
            }
            $db->commit();
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
        header('Location: '.BASE_URL.'/admin/menus.php',true,303);
        exit;
    }

    $input = static fn (string $key, string $default = ''): string => is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : $default;
    $title = $input('title');
    $url = normalizeUrlValue($input('url','#'));
    $type = $_POST['type'] ?? 'link';
    $icon = $input('icon') ?: null;
    $target = $_POST['target'] ?? '_self';
    $sort_order = intval($_POST['sort_order'] ?? 0);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $location = $_POST['location'] ?? 'header';
    $show_header = isset($_POST['show_header']) ? 1 : 0;
    $show_sidebar = isset($_POST['show_sidebar']) ? 1 : 0;
    $show_mobile = isset($_POST['show_mobile']) ? 1 : 0;
    $parent_id = !empty($_POST['parent_id']) ? intval($_POST['parent_id']) : null;
    


    if (in_array($formAction,['add','edit'],true)) {
        $editing = $formAction === 'edit' ? (filter_var($_POST['id'] ?? 0,FILTER_VALIDATE_INT) ?: 0) : 0;
        $db->beginTransaction();
        $nodes = array_column($db->query('SELECT id,parent_id,type FROM menus ORDER BY id FOR UPDATE')->fetchAll(),null,'id');
        if ($formAction === 'edit' && !isset($nodes[$editing])) {
            $error = 'ไม่พบเมนูที่ต้องการแก้ไข';
        } elseif ($title === '' || mb_strlen($title) > 255 || mb_strlen($url) > 500 ||
            ($url !== '#' && publicMenuUrlKey($url) === '') ||
            !in_array($type,['link','dropdown'],true) || !in_array($target,['_self','_blank'],true) ||
            !in_array($location,['header','footer','both'],true)) {
            $error = 'ตรวจสอบชื่อเมนู URL และตัวเลือกการแสดงผล';
        } elseif ($parent_id !== null && ($nodes[$parent_id]['type'] ?? '') !== 'dropdown') {
            $error = 'เลือกเมนูหลักประเภทเมนูแบบเลื่อนลง';
        } else {
            $seen = [$editing=>true];
            for ($ancestor = $parent_id; $ancestor !== null;) {
                if (isset($seen[$ancestor])) {
                    $error = 'เลือกเมนูหลักที่อยู่นอกกลุ่มเมนูนี้';
                    break;
                }
                $seen[$ancestor] = true;
                $ancestor = isset($nodes[$ancestor]['parent_id']) ? (int)$nodes[$ancestor]['parent_id'] : null;
            }
        }
        if ($error !== '') {
            $db->rollBack();
            http_response_code(422);
            $action = $formAction;
            $id = $editing;
        }
    }

    if ($error === '' && $formAction === 'add') {
        $stmt = $db->prepare("INSERT INTO menus (parent_id, title, url, type, icon, target, sort_order, is_active, location, show_header, show_sidebar, show_mobile) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$parent_id, $title, $url, $type, $icon, $target, $sort_order, $is_active, $location, $show_header, $show_sidebar, $show_mobile]);
        normalizeMenuSortOrders($db, $parent_id);
        $_SESSION['message'] = 'เพิ่มเมนูเรียบร้อยแล้ว';
    } elseif ($error === '' && $formAction === 'edit') {
        $oldParentStmt = $db->prepare("SELECT parent_id FROM menus WHERE id = ? LIMIT 1");
        $oldParentStmt->execute([intval($_POST['id'])]);
        $oldParent = $oldParentStmt->fetchColumn();
        $oldParent = $oldParent !== false && $oldParent !== null ? (int)$oldParent : null;

        $stmt = $db->prepare("UPDATE menus SET parent_id=?, title=?, url=?, type=?, icon=?, target=?, sort_order=?, is_active=?, location=?, show_header=?, show_sidebar=?, show_mobile=? WHERE id=?");
        $stmt->execute([$parent_id, $title, $url, $type, $icon, $target, $sort_order, $is_active, $location, $show_header, $show_sidebar, $show_mobile, $_POST['id']]);
        normalizeMenuSortOrders($db, $oldParent);
        if ($oldParent !== $parent_id) {
            normalizeMenuSortOrders($db, $parent_id);
        }
        $_SESSION['message'] = 'แก้ไขเมนูเรียบร้อยแล้ว';
    } elseif ($formAction === 'reorder') {
        $orders = is_array($_POST['order'] ?? null) ? $_POST['order'] : [];
        $db->beginTransaction();
        $update = $db->prepare('UPDATE menus SET sort_order=? WHERE id=?');
        foreach ($orders as $menuId => $order) {
            $update->execute([max(0,(int)$order),(int)$menuId]);
        }
        normalizeAllMenuSortOrders($db);
        $_SESSION['message'] = 'บันทึกลำดับเมนูเรียบร้อยแล้ว';
    }
    if ($db->inTransaction()) $db->commit();
    if ($error === '') {
        header('Location: ' . BASE_URL . '/admin/menus.php',true,303);
        exit;
    }
}

if (!in_array($action,['list','add','edit'],true)) {
    http_response_code(404);
    exit('ไม่พบหน้าที่ขอ');
}

// Get single item for edit
$item = null;
if ($action === 'edit' && $id) {
    $item = $db->prepare("SELECT * FROM menus WHERE id = ?");
    $item->execute([$id]);
    $item = normalizeMenuItem($item->fetch());
    if (!$item) {
        header('Location: ' . BASE_URL . '/admin/menus.php');
        exit;
    }
}
if ($error) {
    $item = array_replace($item ?: [],[
        'title'=>$title,'url'=>$url,'type'=>$type,'icon'=>$icon,'target'=>$target,'location'=>$location,
        'parent_id'=>$parent_id,'sort_order'=>$sort_order,'is_active'=>$is_active,
        'show_header'=>$show_header,'show_sidebar'=>$show_sidebar,'show_mobile'=>$show_mobile,
    ]);
}

// Get all menus for list
$allMenus = [];
if ($action === 'list') {
    $allMenus = getAllMenus();
}

// Get parent menus for form dropdown
$parentMenus = getParentMenus();

// Available icons
$icons = ['', 'home', 'landmark', 'compass', 'network', 'scale', 'users', 'user-round', 'newspaper', 'mail-open',
           'book-open', 'info', 'phone', 'settings', 'link', 'file-text', 'download', 'globe', 'star',
           'heart', 'bell', 'search', 'calendar', 'folder', 'database', 'calculator', 'wallet',
           'image', 'video', 'music', 'map-pin', 'award', 'briefcase', 'clipboard', 'layers',
           'shield', 'zap', 'target', 'flag'];

include __DIR__ . '/includes/admin_header.php';
include __DIR__ . '/includes/admin_sidebar.php';
?>

<?php if ($error): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>
<?php if ($message): ?><div class="alert alert-success"><i data-lucide="check-circle" style="width:18px;height:18px;flex-shrink:0"></i> <?= e($message) ?></div><?php endif; ?>

<?php if ($action === 'list'): ?>

<!-- Menu Tree View -->
<div class="card">
    <div class="card-header">
        <h2>เมนูทั้งหมด</h2>
        <a href="<?= e(buildAppUrl('admin/smart_settings.php?check-links=1#smart-links')) ?>" class="btn btn-outline btn-sm">ตรวจลิงก์ภายใน</a>
        <a href="?action=add" class="btn btn-primary btn-sm"><i data-lucide="plus" style="width:16px;height:16px"></i> เพิ่มเมนู</a>
    </div>
    <div style="padding:14px 24px;border-bottom:1px solid var(--admin-border);font-size:0.85rem;color:var(--admin-text-muted);">
        ลากเมนูขึ้นลงได้อัตโนมัติภายในระดับเดียวกัน เมนูหลักจะย้ายพร้อมเมนูย่อยของมันเสมอ
    </div>
    <div class="card-body" style="padding:0;">
        <?php if (!empty($allMenus)): ?>
            <table class="data-table" id="menuTable">
                <thead>
                    <tr>
                        <th style="width:88px">ลาก</th>
                        <th>เมนู</th>
                        <th style="width:100px">ประเภท</th>
                        <th style="width:220px">การแสดงผล</th>
                        <th style="width:96px">วิธี</th>
                        <th style="width:80px">ลำดับ</th>
                        <th style="width:120px">สถานะ</th>
                        <th style="width:90px">จัดการ</th>
                    </tr>
                </thead>
                <tbody data-sortable-list data-sortable-entity="menus" data-sortable-mode="tree">
                    <?php 
                    $counter = 0; 
                    $locBadge = ['header' => 'Footer: ไม่แสดง', 'footer' => 'Footer', 'both' => 'Footer'];
                    
                    $renderMenuRow = function($menus, $depth = 0) use (&$renderMenuRow, &$counter, $locBadge, $csrf) {
                        foreach ($menus as $menu) {
                            $counter++;
                            $isChild = $depth > 0;
                            $paddingLeft = $depth * 28;
                            ?>
                            <tr class="menu-row <?= $isChild ? 'child-row' : '' ?>"
                                data-id="<?= $menu['id'] ?>"
                                data-sortable-id="<?= $menu['id'] ?>"
                                data-sort-depth="<?= $depth ?>"
                                data-sort-group="<?= $menu['parent_id'] !== null ? (int)$menu['parent_id'] : '__root__' ?>"
                                <?= $isChild ? 'data-parent="'.$menu['parent_id'].'"' : '' ?>>
                                <td data-sequence-cell>
                                    <span class="drag-handle">
                                        <i data-lucide="grip-vertical" style="width:16px;height:16px"></i>
                                        <?= $counter ?>
                                    </span>
                                </td>
                                <td>
                                    <div style="display:flex;align-items:center;gap:10px;<?= $isChild ? 'padding-left:'.$paddingLeft.'px;' : '' ?>">
                                        <?php if ($isChild): ?>
                                        <div style="width:2px;height:20px;background:var(--admin-border);margin-right:4px;flex-shrink:0;"></div>
                                        <i data-lucide="corner-down-right" style="width:14px;height:14px;color:var(--admin-text-muted);flex-shrink:0;"></i>
                                        <?php endif; ?>
                                        
                                        <?php if ($menu['icon']): ?>
                                            <?php if ($isChild): ?>
                                                <div style="width:28px;height:28px;border-radius:6px;background:rgba(0,137,123,0.08);color:#00897b;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                                                    <i data-lucide="<?= e($menu['icon']) ?>" style="width:14px;height:14px"></i>
                                                </div>
                                            <?php else: ?>
                                                <div style="width:32px;height:32px;border-radius:8px;background:rgba(13,71,161,0.08);color:var(--admin-primary);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                                                    <i data-lucide="<?= e($menu['icon']) ?>" style="width:16px;height:16px"></i>
                                                </div>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                        
                                        <div>
                                            <<?= $isChild ? 'span style="font-weight:500;"' : 'strong' ?>><?= e($menu['title']) ?></<?= $isChild ? 'span' : 'strong' ?>>
                                            <div style="font-size:0.8rem;color:var(--admin-text-muted);"><?= e($menu['url']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($menu['type'] === 'dropdown'): ?>
                                        <span class="badge badge-info">Dropdown</span>
                                    <?php else: ?>
                                        <span class="badge badge-success">Link</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                        <?php if (!empty($menu['show_header'])): ?>
                                            <span class="badge badge-blue">Navbar</span>
                                        <?php endif; ?>
                                        <?php if (!empty($menu['show_sidebar'])): ?>
                                            <span class="badge" style="background:rgba(20,184,166,0.12);color:#0f766e;">Sidebar</span>
                                        <?php endif; ?>
                                        <?php if (!empty($menu['show_mobile'])): ?>
                                            <span class="badge" style="background:rgba(245,158,11,0.14);color:#b45309;">Hamburger</span>
                                        <?php endif; ?>
                                        <?php if (in_array(($menu['location'] ?? ''), ['footer', 'both'], true)): ?>
                                            <span class="badge" style="background:rgba(139,92,246,0.1);color:#8b5cf6;"><?= $locBadge[$menu['location']] ?? 'Footer' ?></span>
                                        <?php endif; ?>
                                        <?php if (empty($menu['show_header']) && empty($menu['show_sidebar']) && empty($menu['show_mobile']) && !in_array(($menu['location'] ?? ''), ['footer', 'both'], true)): ?>
                                            <span class="badge">ไม่แสดงในตำแหน่งหลัก</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge badge-blue">ลากด้วยเมาส์</span>
                                </td>
                                <td>
                                    <input type="number" name="order[<?= $menu['id'] ?>]" value="<?= $menu['sort_order'] ?>" 
                                           style="width:60px;padding:4px 8px;border:1px solid var(--admin-border);border-radius:6px;text-align:center;font-size:0.85rem;" class="order-input" form="reorderForm">
                                </td>
                                <td>
                                    <form method="POST" class="menu-status-form">
                                        <input type="hidden" name="form_action" value="toggle_status">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                        <input type="hidden" name="id" value="<?= $menu['id'] ?>">
                                        <label class="toggle-switch menu-status-toggle" title="<?= $menu['is_active'] ? 'ปิดเมนู' : 'เปิดเมนู' ?>">
                                            <input type="checkbox" value="1" <?= $menu['is_active'] ? 'checked' : '' ?> onchange="this.form.submit()">
                                            <span class="toggle-slider"></span>
                                        </label>
                                    </form>
                                </td>
                                <td>
                                    <div class="actions">
                                        <a href="?action=edit&id=<?= $menu['id'] ?>" class="btn btn-sm btn-warning" title="แก้ไข"><i data-lucide="edit" style="width:14px;height:14px"></i></a>
                                        <form method="post" onsubmit="return confirm('ต้องการลบเมนูและรายการย่อยทั้งหมดหรือไม่')">
                                            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                            <input type="hidden" name="form_action" value="delete">
                                            <input type="hidden" name="id" value="<?= (int)$menu['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-danger" aria-label="ลบ <?= e($menu['title']) ?>"><i data-lucide="trash-2" style="width:14px;height:14px"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php
                            if (!empty($menu['children'])) {
                                $renderMenuRow($menu['children'], $depth + 1);
                            }
                        }
                    };
                    $renderMenuRow($allMenus);
                    ?>
                </tbody>
            </table>
            <div style="padding:16px 24px;border-top:1px solid var(--admin-border);display:flex;justify-content:flex-end;">
                <form method="POST" id="reorderForm">
                    <input type="hidden" name="form_action" value="reorder">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                    <button type="submit" class="btn btn-primary btn-sm"><i data-lucide="save" style="width:16px;height:16px"></i> บันทึกลำดับ</button>
                </form>
            </div>
        <?php else: ?>
        <div class="empty-state">
            <i data-lucide="menu" style="width:48px;height:48px;display:inline-block;"></i>
            <p>ยังไม่มีเมนู</p>
            <a href="?action=add" class="btn btn-primary btn-sm" style="margin-top:16px;">เพิ่มเมนูแรก</a>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Menu Preview -->
<?php
$renderAdminMenuPreview = function ($menus, $mode = 'sidebar') use (&$renderAdminMenuPreview) {
    foreach ($menus as $pm) {
        if (($pm['type'] ?? 'link') === 'dropdown' && !empty($pm['children'])) {
            ?>
            <div class="admin-menu-preview-group">
                <div class="admin-menu-preview-group-title">
                    <span><?= e($pm['title']) ?></span>
                    <i data-lucide="chevron-down" style="width:14px;height:14px"></i>
                </div>
                <div class="admin-menu-preview-children">
                    <?php $renderAdminMenuPreview($pm['children'], $mode); ?>
                </div>
            </div>
            <?php
            continue;
        }

        $iconName = !empty($pm['icon']) ? $pm['icon'] : 'link';
        $editContentUrl = '';
        if (preg_match('/basic_page\.php\?slug=([a-z0-9-]+)/', (string)($pm['url'] ?? ''), $matches)) {
            $editContentUrl = BASE_URL . '/admin/basic_pages.php?action=edit&slug=' . rawurlencode($matches[1]);
        }
        ?>
        <div class="admin-menu-preview-row <?= $mode === 'header' ? 'is-chip' : '' ?>">
            <span class="admin-menu-preview-icon">
                <i data-lucide="<?= e($iconName) ?>" style="width:18px;height:18px"></i>
            </span>
            <span class="admin-menu-preview-text"><?= e($pm['title']) ?></span>
            <?php if ($editContentUrl !== ''): ?>
                <a href="<?= e($editContentUrl) ?>" class="admin-menu-preview-edit" title="แก้เนื้อหาหน้านี้">
                    <i data-lucide="pencil" style="width:13px;height:13px"></i>
                    แก้เนื้อหา
                </a>
            <?php endif; ?>
        </div>
        <?php
    }
};
?>
<div class="card admin-menu-preview-card">
    <div class="card-header">
        <h2><i data-lucide="eye" style="width:18px;height:18px"></i> ตัวอย่างเมนู</h2>
        <span class="badge badge-info">ดูตามตำแหน่งที่เปิดใช้งาน</span>
    </div>
    <div class="card-body">
        <div class="admin-menu-preview-grid">
            <section class="admin-menu-preview-panel">
                <div class="admin-menu-preview-head">
                    <i data-lucide="monitor" style="width:18px;height:18px"></i>
                    <div>
                        <h3>Navbar</h3>
                        <p>เมนูด้านบนสำหรับจอ Desktop</p>
                    </div>
                </div>
                <div class="admin-menu-preview-list is-horizontal">
                    <?php $renderAdminMenuPreview(getMenus('header'), 'header'); ?>
                </div>
            </section>

            <section class="admin-menu-preview-panel">
                <div class="admin-menu-preview-head">
                    <i data-lucide="panel-left" style="width:18px;height:18px"></i>
                    <div>
                        <h3>Sidebar หน้าแรก</h3>
                        <p>รายการเมนูซ้ายแบบใหม่ สะอาดและอ่านง่าย</p>
                    </div>
                </div>
                <div class="admin-menu-preview-list">
                    <?php $renderAdminMenuPreview(getMenus('sidebar'), 'sidebar'); ?>
                </div>
            </section>

            <section class="admin-menu-preview-panel">
                <div class="admin-menu-preview-head">
                    <i data-lucide="menu" style="width:18px;height:18px"></i>
                    <div>
                        <h3>Hamburger มือถือ/iPad</h3>
                        <p>เมนูที่เปิดจากปุ่มสามขีด</p>
                    </div>
                </div>
                <div class="admin-menu-preview-list">
                    <?php $renderAdminMenuPreview(getMenus('mobile'), 'mobile'); ?>
                </div>
            </section>
        </div>
        <p class="admin-menu-preview-note">เลือกไอคอน, ลำดับ, เมนูหลัก และตำแหน่งแสดงผลได้จากหน้าแก้ไขเมนู ส่วนเนื้อหาหน้าข้อมูลพื้นฐานกด “แก้เนื้อหา” ได้จากตัวอย่าง Sidebar</p>
    </div>
</div>

<?php else: ?>
<!-- Add / Edit Form -->
<div class="card">
    <div class="card-header">
        <h2><?= $action === 'edit' ? 'แก้ไข' : 'เพิ่ม' ?>เมนู</h2>
        <a href="<?= BASE_URL ?>/admin/menus.php" class="btn btn-sm btn-outline"><i data-lucide="arrow-left" style="width:16px;height:16px"></i> กลับ</a>
    </div>
    <div class="card-body">
        <form method="POST" id="menuForm">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="form_action" value="<?= $action === 'edit' ? 'edit' : 'add' ?>">
            <?php if ($action === 'edit' && $item): ?><input type="hidden" name="id" value="<?= (int)$item['id'] ?>"><?php endif; ?>
            
            <div class="form-row">
                <div class="form-group">
                    <label>ชื่อเมนู *</label>
                    <input type="text" name="title" maxlength="255" class="form-control" value="<?= e($item['title'] ?? '') ?>" required placeholder="เช่น หน้าแรก, ข่าวสาร">
                </div>
                <div class="form-group">
                    <label>URL</label>
                    <input type="text" name="url" maxlength="500" class="form-control" value="<?= e($item['url'] ?? '#') ?>" placeholder="เช่น /about.php, https://...">
                    <small style="color:var(--admin-text-muted);font-size:0.8rem;">ลิงก์ภายใน เช่น /about.php หรือลิงก์ภายนอก เช่น https://google.com</small>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>ประเภทเมนู</label>
                    <select name="type" class="form-control" id="menuType" onchange="toggleMenuType(this.value)">
                        <option value="link" <?= ($item['type'] ?? 'link') === 'link' ? 'selected' : '' ?>>ลิงก์ปกติ</option>
                        <option value="dropdown" <?= ($item['type'] ?? '') === 'dropdown' ? 'selected' : '' ?>>Dropdown (เมนูแบบเลื่อนลง)</option>
                    </select>
                    <small style="color:var(--admin-text-muted);font-size:0.8rem;">Dropdown = มีเมนูย่อยด้านล่าง</small>
                </div>
                <div class="form-group">
                    <label>เมนูหลัก (Parent)</label>
                    <select name="parent_id" class="form-control" id="parentSelect">
                        <option value="">— ไม่มี (เมนูหลัก) —</option>
                        <?php foreach ($parentMenus as $pm): ?>
                            <?php if ($item && $pm['id'] == $item['id']) continue; // ไม่ให้เลือกตัวเอง ?>
                            <option value="<?= $pm['id'] ?>" <?= ($item['parent_id'] ?? '') == $pm['id'] ? 'selected' : '' ?>>
                                <?= str_repeat('&nbsp;&nbsp;&nbsp;&nbsp;', $pm['depth']) ?><?= $pm['depth'] > 0 ? '└ ' : '' ?><?= e($pm['title']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small style="color:var(--admin-text-muted);font-size:0.8rem;">เลือกเมนูหลักถ้าต้องการให้เป็นเมนูย่อย</small>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>ไอคอน (Lucide)</label>
                    <select name="icon" class="form-control" id="iconSelect">
                        <?php foreach ($icons as $ic): ?>
                            <option value="<?= $ic ?>" <?= ($item['icon'] ?? '') === $ic ? 'selected' : '' ?>>
                                <?= $ic ?: '-- ไม่มีไอคอน --' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>เปิดลิงก์ใน</label>
                    <select name="target" class="form-control">
                        <option value="_self" <?= ($item['target'] ?? '_self') === '_self' ? 'selected' : '' ?>>หน้าต่างเดิม (_self)</option>
                        <option value="_blank" <?= ($item['target'] ?? '') === '_blank' ? 'selected' : '' ?>>หน้าต่างใหม่ (_blank)</option>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>ลำดับการแสดง</label>
                    <input type="number" name="sort_order" class="form-control" value="<?= e($item['sort_order'] ?? 0) ?>" min="0">
                </div>
                <div class="form-group">
                    <label>Footer</label>
                    <select name="location" class="form-control">
                        <option value="header" <?= ($item['location'] ?? 'header') === 'header' ? 'selected' : '' ?>>ไม่แสดงใน Footer</option>
                        <option value="footer" <?= ($item['location'] ?? '') === 'footer' ? 'selected' : '' ?>>Footer เท่านั้น</option>
                        <option value="both" <?= ($item['location'] ?? '') === 'both' ? 'selected' : '' ?>>แสดงใน Footer ด้วย</option>
                    </select>
                    <small style="color:var(--admin-text-muted);font-size:0.8rem;">Navbar, Sidebar และ Hamburger ตั้งค่าแยกด้วยสวิตช์ด้านล่าง</small>
                </div>
            </div>
            
            <div class="toggle-grid">
                <div class="toggle-field">
                    <div class="toggle-copy">
                        <strong>แสดงใน Navbar</strong>
                        <span>เมนูด้านบนสำหรับจอ Desktop</span>
                    </div>
                    <label class="toggle-switch">
                        <input type="checkbox" name="show_header" value="1" <?= ($item['show_header'] ?? 1) ? 'checked' : '' ?>>
                        <span class="toggle-slider"></span>
                    </label>
                </div>
                <div class="toggle-field">
                    <div class="toggle-copy">
                        <strong>แสดงใน Sidebar</strong>
                        <span>กล่องเมนูนำทางด้านซ้ายของหน้าแรกบนจอใหญ่</span>
                    </div>
                    <label class="toggle-switch">
                        <input type="checkbox" name="show_sidebar" value="1" <?= ($item['show_sidebar'] ?? 1) ? 'checked' : '' ?>>
                        <span class="toggle-slider"></span>
                    </label>
                </div>
                <div class="toggle-field">
                    <div class="toggle-copy">
                        <strong>แสดงใน Hamburger</strong>
                        <span>เมนูที่เปิดจากปุ่มสามขีดบนมือถือและ iPad</span>
                    </div>
                    <label class="toggle-switch">
                        <input type="checkbox" name="show_mobile" value="1" <?= ($item['show_mobile'] ?? 1) ? 'checked' : '' ?>>
                        <span class="toggle-slider"></span>
                    </label>
                </div>
                <div class="toggle-field">
                    <div class="toggle-copy">
                        <strong>เปิดใช้งานเมนู</strong>
                        <span>เปิดหรือปิดเมนูนี้ทุกตำแหน่ง</span>
                    </div>
                    <label class="toggle-switch">
                        <input type="checkbox" name="is_active" value="1" <?= ($item['is_active'] ?? 1) ? 'checked' : '' ?>>
                        <span class="toggle-slider"></span>
                    </label>
                </div>
            </div>
            
            <!-- Icon Preview -->
            <div class="admin-menu-form-preview" id="iconPreview" style="display:none;">
                <div class="admin-menu-form-preview-copy">
                    <label>ตัวอย่างที่จะแสดงบนเมนู</label>
                    <p>ใช้ตรวจไอคอนและความยาวชื่อก่อนบันทึก</p>
                </div>
                <div class="admin-menu-preview-row">
                    <span class="admin-menu-preview-icon">
                        <i data-lucide="home" id="iconPreviewIcon" style="width:18px;height:18px"></i>
                    </span>
                    <span class="admin-menu-preview-text" id="menuTitlePreview"><?= e($item['title'] ?? 'ชื่อเมนู') ?></span>
                    <i data-lucide="chevron-right" style="width:15px;height:15px;color:#cbd5e1"></i>
                </div>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><i data-lucide="save" style="width:18px;height:18px"></i> บันทึก</button>
                <a href="<?= BASE_URL ?>/admin/menus.php" class="btn btn-outline">ยกเลิก</a>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

    </div></main>
<script src="<?= e(assetUrl('admin/js/admin.js')) ?>"></script>
<script>
// Menu type logic (kept minimal as all types can have parents now)
function toggleMenuType(type) {
    // Both 'dropdown' and 'link' can have parents for multi-level menus
}

// Icon preview
const iconSelect = document.getElementById('iconSelect');
if (iconSelect) {
    const iconPreview = document.getElementById('iconPreview');
    const titleInput = document.querySelector('input[name="title"]');
    const titlePreview = document.getElementById('menuTitlePreview');
    const iconPreviewSlot = document.getElementById('iconPreviewIcon')?.parentElement;
    
    function updateIconPreview() {
        if (iconSelect.value) {
            iconPreview.style.display = 'block';
            if (iconPreviewSlot) {
                iconPreviewSlot.innerHTML = `<i data-lucide="${iconSelect.value}" id="iconPreviewIcon" style="width:18px;height:18px"></i>`;
            }
        } else {
            iconPreview.style.display = 'none';
        }

        if (titlePreview && titleInput) {
            titlePreview.textContent = titleInput.value.trim() || 'ชื่อเมนู';
        }
    }

    iconSelect.addEventListener('change', function() {
        updateIconPreview();
        lucide.createIcons();
    });

    if (titleInput) {
        titleInput.addEventListener('input', updateIconPreview);
    }
    
    // Initial state
    updateIconPreview();
}

// Initial menu type toggle
const menuType = document.getElementById('menuType');
if (menuType) {
    toggleMenuType(menuType.value);
}
</script>
<script>lucide.createIcons();</script>
</body></html>
