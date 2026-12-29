<?php
/**
 * Admin - จัดการปฏิทินงาน (4 หมวดหมู่ + นำเข้า/ส่งออก JSON + ตั้งค่ารหัสสถานศึกษา + วันหยุดราชการอัตโนมัติ)
 */
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/agency_calendar.php';
require_once __DIR__ . '/../includes/sena_operations.php';
requireLogin();

$isAdminRole = ($_SESSION['admin_role'] ?? '') === 'admin';

$adminTitle = 'จัดการปฏิทินงาน (JSON)';
$adminLoadRichEditor = false;
$adminLoadMediaPicker = false;
$db = getDB();
ensureAgencyCalendarTable($db);

$categories = agencyCalendarCategories();
$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);
$filterCategory = is_string($_GET['category'] ?? null) && isset($categories[$_GET['category']]) ? $_GET['category'] : '';
$filterMonth = is_string($_GET['month'] ?? null) && preg_match('/^\d{4}-\d{2}$/', $_GET['month']) ? $_GET['month'] : '';

$message = $_SESSION['message'] ?? '';
$messageType = $_SESSION['message_type'] ?? 'success';
unset($_SESSION['message'], $_SESSION['message_type']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken((string)($_POST['csrf_token'] ?? ''))) {
        $_SESSION['message'] = 'แบบฟอร์มหมดอายุ กรุณาลองใหม่อีกครั้ง';
        $_SESSION['message_type'] = 'danger';
        header('Location: ' . BASE_URL . '/admin/calendar.php');
        exit;
    }

    $formAction = (string)($_POST['form_action'] ?? '');

    if ($formAction === 'save_school_code') {
        if (!$isAdminRole) {
            http_response_code(403);
            exit('เฉพาะผู้ดูแลระบบ (Admin) เท่านั้นที่แก้ไขรหัสสถานศึกษาได้');
        }
        $newCode = trim((string)($_POST['school_code'] ?? ''));
        if ($newCode !== '' && mb_strlen($newCode, 'UTF-8') < 4) {
            $_SESSION['message'] = 'รหัสสถานศึกษาควรมีความยาวอย่างน้อย 4 ตัวอักษร (หรือเว้นว่างเพื่อปิดการแก้ไขหน้าเว็บ)';
            $_SESSION['message_type'] = 'danger';
        } else {
            agencyCalendarSaveSchoolCode($db, $newCode);
            senaSafeAudit($db, 'calendar_school_code', null, $newCode !== '' ? 'updated' : 'disabled');
            $_SESSION['message'] = $newCode !== ''
                ? 'บันทึกรหัสสถานศึกษาสำหรับครูแก้ไขปฏิทินหน้าเว็บเรียบร้อยแล้ว'
                : 'ปิดสิทธิ์การเพิ่ม/แก้ไขปฏิทินหน้าเว็บสำหรับครูเรียบร้อยแล้ว';
            $_SESSION['message_type'] = 'success';
        }
        header('Location: ' . BASE_URL . '/admin/calendar.php');
        exit;
    }

    if ($formAction === 'refresh_holidays') {
        $holMap = agencyCalendarFetchThaiHolidayMap(true);
        $_SESSION['message'] = 'อัปเดตข้อมูลวันหยุดราชการไทยอัตโนมัติเรียบร้อยแล้ว (พบข้อมูลรวม ' . count($holMap) . ' วัน)';
        $_SESSION['message_type'] = 'success';
        header('Location: ' . BASE_URL . '/admin/calendar.php');
        exit;
    }

    if ($formAction === 'import_json') {
        $mode = ($_POST['import_mode'] ?? 'merge') === 'replace' ? 'replace' : 'merge';
        if ($mode === 'replace' && !$isAdminRole) {
            http_response_code(403);
            exit('เฉพาะผู้ดูแลระบบ (Admin) เท่านั้นที่ใช้โหมดแทนที่ข้อมูลปฏิทินทั้งหมดได้');
        }
        $jsonRaw = '';
        if (!empty($_FILES['json_file']['tmp_name']) && is_uploaded_file($_FILES['json_file']['tmp_name'])) {
            $jsonRaw = (string)file_get_contents($_FILES['json_file']['tmp_name']);
        } elseif (!empty($_POST['json_payload'])) {
            $jsonRaw = (string)$_POST['json_payload'];
        }
        $res = agencyCalendarImportJson($db, $jsonRaw, $mode);
        if (!empty($res['ok'])) {
            senaSafeAudit($db, 'calendar_import', null, 'mode=' . $mode);
        }
        $_SESSION['message'] = $res['message'];
        $_SESSION['message_type'] = !empty($res['ok']) ? 'success' : 'danger';
        header('Location: ' . BASE_URL . '/admin/calendar.php');
        exit;
    }

    if ($formAction === 'delete') {
        $delId = (int)($_POST['id'] ?? 0);
        if ($delId > 0) {
            $db->prepare('DELETE FROM agency_calendar_events WHERE id = ?')->execute([$delId]);
            senaSafeAudit($db, 'calendar_delete', $delId, 'event');
            $_SESSION['message'] = 'ลบกิจกรรมออกจากปฏิทินเรียบร้อยแล้ว';
            $_SESSION['message_type'] = 'success';
        }
        header('Location: ' . BASE_URL . '/admin/calendar.php');
        exit;
    }

    if ($formAction === 'toggle') {
        $togId = (int)($_POST['id'] ?? 0);
        if ($togId > 0) {
            $db->prepare('UPDATE agency_calendar_events SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?')->execute([$togId]);
            $_SESSION['message'] = 'อัปเดตสถานะการแสดงผลเรียบร้อยแล้ว';
            $_SESSION['message_type'] = 'success';
        }
        header('Location: ' . BASE_URL . '/admin/calendar.php');
        exit;
    }

    // Add or Edit single event
    $title = mb_substr(trim((string)($_POST['title'] ?? '')), 0, 255, 'UTF-8');
    $category = agencyCalendarNormalizeCategory((string)($_POST['category'] ?? 'other'));
    $startDate = agencyCalendarNormalizeDate((string)($_POST['start_date'] ?? ''));
    $endDateRaw = trim((string)($_POST['end_date'] ?? ''));
    $endDate = $endDateRaw !== '' ? agencyCalendarNormalizeDate($endDateRaw) : $startDate;
    if ($endDate === '' || ($startDate !== '' && $endDate < $startDate)) {
        $endDate = $startDate;
    }
    $startTime = agencyCalendarNormalizeTime((string)($_POST['start_time'] ?? ''));
    $endTime = agencyCalendarNormalizeTime((string)($_POST['end_time'] ?? ''));
    $location = mb_substr(trim((string)($_POST['location'] ?? '')), 0, 255, 'UTF-8');
    $description = trim((string)($_POST['description'] ?? ''));
    $url = agencyCalendarSafeUrl((string)($_POST['url'] ?? ''));
    $isActive = isset($_POST['is_active']) ? 1 : 0;

    if ($title === '' || $startDate === '') {
        $_SESSION['message'] = 'กรุณากรอกชื่อกิจกรรมและวันที่เริ่มต้นให้ถูกต้อง';
        $_SESSION['message_type'] = 'danger';
        $target = $formAction === 'edit' ? '?action=edit&id=' . (int)($_POST['id'] ?? 0) : '?action=add';
        header('Location: ' . BASE_URL . '/admin/calendar.php' . $target);
        exit;
    }

    if ($formAction === 'edit') {
        $editId = (int)($_POST['id'] ?? 0);
        $stmt = $db->prepare(
            'UPDATE agency_calendar_events
             SET title=?, category=?, start_date=?, end_date=?, start_time=?, end_time=?, location=?, description=?, url=?, is_active=?
             WHERE id=?'
        );
        $stmt->execute([$title, $category, $startDate, $endDate, $startTime, $endTime, $location, $description, $url, $isActive, $editId]);
        $_SESSION['message'] = 'แก้ไขกิจกรรมในปฏิทินเรียบร้อยแล้ว';
    } else {
        $stmt = $db->prepare(
            'INSERT INTO agency_calendar_events (title, category, start_date, end_date, start_time, end_time, location, description, url, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$title, $category, $startDate, $endDate, $startTime, $endTime, $location, $description, $url, $isActive]);
        $_SESSION['message'] = 'เพิ่มกิจกรรมลงในปฏิทินเรียบร้อยแล้ว';
    }
    $_SESSION['message_type'] = 'success';
    header('Location: ' . BASE_URL . '/admin/calendar.php');
    exit;
}

$item = null;
if ($action === 'edit' && $id > 0) {
    $stmt = $db->prepare('SELECT * FROM agency_calendar_events WHERE id = ?');
    $stmt->execute([$id]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

$items = $action === 'list'
    ? agencyCalendarGetEvents($db, $filterMonth !== '' ? $filterMonth : null, $filterCategory, false)
    : [];

$schoolCode = agencyCalendarGetSchoolCode($db);
$currentYearHolCount = count(array_filter(
    agencyCalendarFetchThaiHolidayMap(),
    static fn(string $title, string $dt): bool => str_starts_with($dt, date('Y') . '-'),
    ARRAY_FILTER_USE_BOTH
));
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
<!-- School Code & Auto Thai Public Holidays Settings Card -->
<div class="card" style="margin-bottom:20px;">
    <div class="card-header">
        <div>
            <h2 style="margin:0;">สิทธิ์ครูแก้ไขหน้าเว็บ (รหัสสถานศึกษา) และวันหยุดราชการอัตโนมัติ</h2>
            <p style="margin:4px 0 0;font-size:.82rem;color:#64748b;">
                ครูสามารถเพิ่ม/แก้ไข/ลบกิจกรรมหน้าปฏิทินได้เมื่อยืนยันรหัสสถานศึกษา · วันหยุดราชการไทยปี <?= (int)date('Y') + 543 ?> โหลดอัตโนมัติแล้ว <?= $currentYearHolCount ?> วัน
            </p>
        </div>
        <form method="POST" style="display:inline;">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="form_action" value="refresh_holidays">
            <button type="submit" class="btn btn-outline btn-sm">
                <i data-lucide="refresh-cw" style="width:14px;height:14px"></i> อัปเดตวันหยุดราชการตอนนี้
            </button>
        </form>
    </div>
    <div class="card-body">
        <?php if ($isAdminRole): ?>
        <form method="POST" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="form_action" value="save_school_code">
            <div class="form-group" style="margin:0;flex:1 1 260px;max-width:380px;">
                <label>รหัสสถานศึกษา (สำหรับยืนยันตัวตนครูหน้าเว็บไซต์)</label>
                <input type="text" name="school_code" class="form-control" value="<?= e($schoolCode) ?>" placeholder="เช่น 1214120000 (เว้นว่างเพื่อปิดการแก้ไขหน้าเว็บ)" maxlength="40">
            </div>
            <button type="submit" class="btn btn-primary btn-sm" style="height:38px;">
                <i data-lucide="key-round" style="width:14px;height:14px"></i> บันทึกรหัสสถานศึกษา
            </button>
        </form>
        <?php else: ?>
        <p style="margin:0;font-size:.86rem;color:#64748b;">
            สถานะการแก้ไขด้วยรหัสสถานศึกษา: <strong><?= $schoolCode !== '' ? 'เปิดใช้งาน' : 'ปิดใช้งาน' ?></strong> (เฉพาะผู้ดูแลระบบ Admin เท่านั้นที่เปลี่ยนแปลงได้)
        </p>
        <?php endif; ?>
    </div>
</div>

<!-- Backend-Only JSON Import & Export Card -->
<div class="card" style="margin-bottom:20px;">
    <div class="card-header">
        <div>
            <h2 style="margin:0;">นำเข้า / ส่งออกปฏิทินด้วยไฟล์ JSON <span class="badge badge-info" style="font-size:.72rem;vertical-align:middle;margin-left:6px;">เฉพาะหลังบ้าน</span></h2>
            <p style="margin:4px 0 0;font-size:.82rem;color:#64748b;">รองรับ 4 หมวดหมู่: การเรียนรู้เพื่อคุณวุฒิ · การเรียนรู้เพื่อการพัฒนาตนเอง · การเรียนรู้ตลอดชีวิต · อื่นๆ</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="<?= BASE_URL ?>/calendar_api.php?action=sample" download="sena-calendar-template.json" class="btn btn-outline btn-sm">
                <i data-lucide="file-code" style="width:15px;height:15px"></i> ตัวอย่าง JSON
            </a>
            <a href="<?= BASE_URL ?>/calendar_api.php?action=export" download="sena-calendar.json" class="btn btn-outline btn-sm">
                <i data-lucide="download" style="width:15px;height:15px"></i> ส่งออก JSON ปัจจุบัน
            </a>
            <a href="<?= BASE_URL ?>/calendar.php" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm">
                <i data-lucide="external-link" style="width:15px;height:15px"></i> ดูหน้าปฏิทิน
            </a>
        </div>
    </div>
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="form_action" value="import_json">

            <div class="form-row">
                <div class="form-group">
                    <label>อัปโหลดไฟล์ .json</label>
                    <input type="file" name="json_file" accept=".json,application/json" class="form-control">
                    <small style="color:#64748b;">รองรับทั้งไฟล์ array <code>[...]</code> และ <code>{"events":[...]}</code> รวมถึงวันที่ พ.ศ. เช่น <code>2569-12-21</code></small>
                </div>
                <div class="form-group">
                    <label>โหมดการนำเข้า</label>
                    <select name="import_mode" class="form-control">
                        <option value="merge">เพิ่มกิจกรรมใหม่ / อัปเดตรายการที่ตรงกัน (เก็บของเดิมไว้)</option>
                        <?php if ($isAdminRole): ?>
                        <option value="replace">แทนที่ข้อมูลปฏิทินทั้งหมดด้วยไฟล์ JSON นี้</option>
                        <?php endif; ?>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label>หรือวางข้อความ JSON โดยตรง (ใช้เมื่อไม่ได้เลือกไฟล์ด้านบน)</label>
                <textarea name="json_payload" rows="4" class="form-control" style="font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:.8rem;" placeholder='{"events":[{"title":"โครงการพัฒนาผู้เรียน","category":"การเรียนรู้เพื่อคุณวุฒิ","start_date":"2026-12-21","end_date":"2026-12-21","start_time":"08:30","end_time":"16:30","location":"สกร.ระดับอำเภอเสนา"}]}'></textarea>
            </div>

            <button type="submit" class="btn btn-primary btn-sm">
                <i data-lucide="upload" style="width:15px;height:15px"></i> นำเข้า JSON เข้าสู่ปฏิทิน
            </button>
        </form>
    </div>
</div>

<!-- Event List Card -->
<div class="card">
    <div class="card-header">
        <h2>รายการกิจกรรมทั้งหมด (<?= count($items) ?>)</h2>
        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
            <form method="GET" style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                <select name="category" class="form-control" style="width:auto;min-width:170px;height:34px;padding:4px 10px;font-size:.82rem;" onchange="this.form.submit()">
                    <option value="">ทุกหมวดหมู่ (4 หมวด)</option>
                    <?php foreach ($categories as $k => $cat): ?>
                        <option value="<?= e($k) ?>" <?= $filterCategory === $k ? 'selected' : '' ?>><?= e($cat['label']) ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="month" name="month" value="<?= e($filterMonth) ?>" class="form-control" style="width:auto;height:34px;padding:4px 10px;font-size:.82rem;" onchange="this.form.submit()">
                <?php if ($filterCategory !== '' || $filterMonth !== ''): ?>
                    <a href="<?= BASE_URL ?>/admin/calendar.php" class="btn btn-outline btn-sm">ล้างตัวกรอง</a>
                <?php endif; ?>
            </form>
            <a href="?action=add" class="btn btn-primary btn-sm">
                <i data-lucide="plus" style="width:16px;height:16px"></i> เพิ่มกิจกรรมใหม่
            </a>
        </div>
    </div>
    <div class="card-body" style="padding:0;overflow-x:auto;">
        <table class="data-table">
            <thead>
                <tr>
                    <th>วันที่</th>
                    <th>ชื่อกิจกรรม / สถานที่</th>
                    <th>หมวดหมู่</th>
                    <th>เวลา</th>
                    <th>สถานะ</th>
                    <th>จัดการ</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $row):
                    $cat = $categories[$row['category']] ?? $categories['other'];
                    $dateText = thaiDateShort($row['start_date']);
                    if ($row['end_date'] !== '' && $row['end_date'] !== $row['start_date']) {
                        $dateText .= ' – ' . thaiDateShort($row['end_date']);
                    }
                    $timeText = $row['start_time'] !== ''
                        ? ($row['end_time'] !== '' ? "{$row['start_time']}–{$row['end_time']} น." : "{$row['start_time']} น.")
                        : 'ตลอดวัน';
                ?>
                <tr>
                    <td style="white-space:nowrap;font-size:.85rem;"><?= e($dateText) ?></td>
                    <td>
                        <strong><?= e(truncateText($row['title'], 80)) ?></strong>
                        <?php if ($row['location'] !== ''): ?>
                            <div style="font-size:.78rem;color:#64748b;"><?= e($row['location']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="badge" style="background:<?= e($cat['bg']) ?>;color:<?= e($cat['text']) ?>;border:1px solid <?= e($cat['border']) ?>;white-space:nowrap;">
                            <?= e($cat['label']) ?>
                        </span>
                    </td>
                    <td style="white-space:nowrap;font-size:.84rem;color:#475569;"><?= e($timeText) ?></td>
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
                            <form method="POST" style="display:inline;" onsubmit="return confirm('ยืนยันลบกิจกรรมนี้ออกจากปฏิทิน?');">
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
                    <tr><td colspan="6" class="empty-state"><p>ยังไม่มีกิจกรรมในเงื่อนไขที่เลือก สามารถกดปุ่ม “เพิ่มกิจกรรมใหม่” หรือนำเข้าจากไฟล์ JSON ด้านบนได้ทันที</p></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php else: ?>
<div class="card">
    <div class="card-header">
        <h2><?= $action === 'edit' ? 'แก้ไขกิจกรรมในปฏิทิน' : 'เพิ่มกิจกรรมใหม่ในปฏิทิน' ?></h2>
        <a href="<?= BASE_URL ?>/admin/calendar.php" class="btn btn-sm btn-outline"><i data-lucide="arrow-left" style="width:16px;height:16px"></i> กลับ</a>
    </div>
    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="form_action" value="<?= $action === 'edit' ? 'edit' : 'add' ?>">
            <?php if ($item): ?><input type="hidden" name="id" value="<?= (int)$item['id'] ?>"><?php endif; ?>

            <div class="form-group">
                <label>ชื่อกิจกรรม / โครงการ *</label>
                <input type="text" name="title" class="form-control" value="<?= e($item['title'] ?? '') ?>" placeholder="เช่น โครงการพัฒนาผู้เรียน" required>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>หมวดหมู่ (4 หมวดหลัก) *</label>
                    <select name="category" class="form-control">
                        <?php foreach ($categories as $k => $cat): ?>
                            <option value="<?= e($k) ?>" <?= ($item['category'] ?? 'qualification') === $k ? 'selected' : '' ?>><?= e($cat['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>สถานที่จัดกิจกรรม</label>
                    <input type="text" name="location" class="form-control" value="<?= e($item['location'] ?? '') ?>" placeholder="เช่น สกร.ระดับอำเภอเสนา">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>วันที่เริ่มต้น *</label>
                    <input type="date" name="start_date" class="form-control" value="<?= e($item['start_date'] ?? date('Y-m-d')) ?>" required>
                </div>
                <div class="form-group">
                    <label>วันที่สิ้นสุด (กรณีจัดหลายวัน ปฏิทินจะขีดแถบยาวต่อเนื่องอัตโนมัติ)</label>
                    <input type="date" name="end_date" class="form-control" value="<?= e($item['end_date'] ?? '') ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>เวลาเริ่มต้น (เช่น 08:30)</label>
                    <input type="time" name="start_time" class="form-control" value="<?= e($item['start_time'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>เวลาสิ้นสุด (เช่น 16:30)</label>
                    <input type="time" name="end_time" class="form-control" value="<?= e($item['end_time'] ?? '') ?>">
                </div>
            </div>

            <div class="form-group">
                <label>รายละเอียดเพิ่มเติม</label>
                <textarea name="description" rows="4" class="form-control" placeholder="รายละเอียดกิจกรรม กลุ่มเป้าหมาย หรือหมายเหตุ"><?= e($item['description'] ?? '') ?></textarea>
            </div>

            <div class="form-group">
                <label>ลิงก์เอกสาร / รายละเอียดเพิ่มเติม (ถ้ามี)</label>
                <input type="url" name="url" class="form-control" value="<?= e($item['url'] ?? '') ?>" placeholder="https://...">
            </div>

            <div class="form-group">
                <label style="display:inline-flex;align-items:center;gap:8px;cursor:pointer;">
                    <input type="checkbox" name="is_active" value="1" <?= !isset($item['is_active']) || !empty($item['is_active']) ? 'checked' : '' ?>>
                    <span>เผยแพร่บนหน้าเว็บไซต์ทันที</span>
                </label>
            </div>

            <div style="display:flex;gap:10px;margin-top:16px;">
                <button type="submit" class="btn btn-primary">
                    <i data-lucide="save" style="width:16px;height:16px"></i> บันทึกกิจกรรม
                </button>
                <a href="<?= BASE_URL ?>/admin/calendar.php" class="btn btn-outline">ยกเลิก</a>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>
