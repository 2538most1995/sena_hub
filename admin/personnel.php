<?php
/**
 * Admin - จัดการข้อมูลบุคลากรและผังโครงสร้างบุคลากร (4 ระดับ + ตำบล/กลุ่มเรียนที่รับผิดชอบ)
 */
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/agency_personnel.php';
requireLogin();

$adminTitle = 'จัดการบุคลากร (ผังโครงสร้าง)';
$db = getDB();
ensureAgencyPersonnelTable($db);

$tiers = agencyPersonnelTiers();
$themes = agencyPersonnelThemes();
$layouts = agencyPersonnelLayouts();
$frameStyles = agencyPersonnelFrameStyles();
$patternLevels = agencyPersonnelPatternLevels();
$subdistrictSuggestions = agencyPersonnelSubdistrictSuggestions();

$action = (string)($_GET['action'] ?? 'list');
$id = (int)($_GET['id'] ?? 0);
$filterTier = is_string($_GET['tier'] ?? null) && isset($tiers[$_GET['tier']]) ? $_GET['tier'] : '';

$adminLoadMediaPicker = ($action === 'add' || $action === 'edit');
$adminLoadRichEditor = false;

$message = $_SESSION['message'] ?? '';
$messageType = $_SESSION['message_type'] ?? 'success';
unset($_SESSION['message'], $_SESSION['message_type']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken((string)($_POST['csrf_token'] ?? ''))) {
        $_SESSION['message'] = 'แบบฟอร์มหมดอายุ กรุณาลองใหม่อีกครั้ง';
        $_SESSION['message_type'] = 'danger';
        header('Location: ' . BASE_URL . '/admin/personnel.php');
        exit;
    }

    $formAction = (string)($_POST['form_action'] ?? '');

    if ($formAction === 'save_board_config') {
        agencyPersonnelSaveBoardConfig($db, [
            'title' => $_POST['board_title'] ?? 'ทำเนียบบุคลากร',
            'subtitle' => $_POST['board_subtitle'] ?? '',
            'theme' => $_POST['board_theme'] ?? 'royal-purple',
            'layout' => $_POST['board_layout'] ?? '4col',
            'frame_style' => $_POST['board_frame'] ?? 'arch',
            'pattern_level' => $_POST['board_pattern'] ?? 'rich',
            'tier3_title' => $_POST['tier3_title'] ?? 'พนักงานราชการ / ครูศูนย์การเรียนรู้',
            'tier4_title' => $_POST['tier4_title'] ?? 'จ้างเหมาบริการ',
        ]);
        $_SESSION['message'] = 'บันทึกการตั้งค่าเทมเพลตผังโครงสร้างบุคลากรเรียบร้อยแล้ว';
        $_SESSION['message_type'] = 'success';
        header('Location: ' . BASE_URL . '/admin/personnel.php' . ($filterTier !== '' ? '?tier=' . urlencode($filterTier) : ''));
        exit;
    }

    if ($formAction === 'delete') {
        $delId = (int)($_POST['id'] ?? 0);
        if ($delId > 0) {
            $db->prepare('DELETE FROM agency_personnel WHERE id = ?')->execute([$delId]);
            $_SESSION['message'] = 'ลบข้อมูลบุคลากรเรียบร้อยแล้ว';
            $_SESSION['message_type'] = 'success';
        }
        header('Location: ' . BASE_URL . '/admin/personnel.php' . ($filterTier !== '' ? '?tier=' . urlencode($filterTier) : ''));
        exit;
    }

    if ($formAction === 'add' || $formAction === 'edit') {
        $tier = agencyPersonnelNormalizeTier((string)($_POST['tier'] ?? 'employee'));
        $fullName = mb_substr(trim((string)($_POST['full_name'] ?? '')), 0, 255, 'UTF-8');
        $position = mb_substr(trim(str_replace(["\r\n", "\r"], "\n", (string)($_POST['position'] ?? ''))), 0, 255, 'UTF-8');
        $subdistrict = mb_substr(trim((string)($_POST['subdistrict'] ?? '')), 0, 255, 'UTF-8');
        $studyGroup = mb_substr(trim((string)($_POST['study_group'] ?? '')), 0, 255, 'UTF-8');
        $phone = mb_substr(trim((string)($_POST['phone'] ?? '')), 0, 60, 'UTF-8');
        $email = mb_substr(trim((string)($_POST['email'] ?? '')), 0, 180, 'UTF-8');
        $sortOrder = (int)($_POST['sort_order'] ?? 0);
        $isActive = isset($_POST['is_active']) ? 1 : 0;
        $framing = normalizePortraitFraming($_POST, 'image_', 'cover');
        $image = trim((string)($_POST['current_image'] ?? ''));

        if ($fullName === '') {
            $_SESSION['message'] = 'กรุณากรอกชื่อ–นามสกุลของบุคลากร';
            $_SESSION['message_type'] = 'danger';
            $target = $formAction === 'edit' ? '?action=edit&id=' . (int)($_POST['id'] ?? 0) : '?action=add';
            header('Location: ' . BASE_URL . '/admin/personnel.php' . $target);
            exit;
        }

        if (!empty($_FILES['image']['name'])) {
            $upload = uploadFile($_FILES['image'], 'personnel', [
                'allowed_extensions' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
                'max_width' => 1200,
                'max_height' => 1400,
                'quality' => 84,
            ]);
            if (!empty($upload['success'])) {
                $image = $upload['path'];
            } else {
                $_SESSION['message'] = $upload['message'] ?? 'อัปโหลดรูปภาพไม่สำเร็จ';
                $_SESSION['message_type'] = 'danger';
                $target = $formAction === 'edit' ? '?action=edit&id=' . (int)($_POST['id'] ?? 0) : '?action=add';
                header('Location: ' . BASE_URL . '/admin/personnel.php' . $target);
                exit;
            }
        }

        $params = [
            $tier,
            $fullName,
            $position,
            $subdistrict,
            $studyGroup,
            $phone,
            $email,
            $image,
            $framing['position_x'],
            $framing['position_y'],
            $framing['zoom'],
            $framing['fit'],
            $sortOrder,
            $isActive,
        ];

        if ($formAction === 'add') {
            $stmt = $db->prepare(
                "INSERT INTO agency_personnel
                    (tier, full_name, position, subdistrict, study_group, phone, email, image, image_position_x, image_position_y, image_zoom, image_fit, sort_order, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute($params);
            $_SESSION['message'] = 'เพิ่มข้อมูลบุคลากรเรียบร้อยแล้ว';
        } else {
            $editId = (int)($_POST['id'] ?? 0);
            $stmt = $db->prepare(
                "UPDATE agency_personnel
                 SET tier=?, full_name=?, position=?, subdistrict=?, study_group=?, phone=?, email=?, image=?, image_position_x=?, image_position_y=?, image_zoom=?, image_fit=?, sort_order=?, is_active=?
                 WHERE id=?"
            );
            $stmt->execute([...$params, $editId]);
            $_SESSION['message'] = 'แก้ไขข้อมูลบุคลากรเรียบร้อยแล้ว';
        }
        $_SESSION['message_type'] = 'success';
        header('Location: ' . BASE_URL . '/admin/personnel.php' . ($filterTier !== '' ? '?tier=' . urlencode($filterTier) : ''));
        exit;
    }
}

$boardConfig = agencyPersonnelGetBoardConfig($db);
$item = null;
if ($action === 'edit' && $id > 0) {
    $stmt = $db->prepare('SELECT * FROM agency_personnel WHERE id = ?');
    $stmt->execute([$id]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

$allItems = agencyPersonnelGetAll($db, false);
$tierCounts = [
    'executive' => 0,
    'civil_servant' => 0,
    'employee' => 0,
    'contractor' => 0,
];
foreach ($allItems as $r) {
    $tk = agencyPersonnelNormalizeTier((string)($r['tier'] ?? 'employee'));
    $tierCounts[$tk]++;
}
$items = $filterTier !== ''
    ? array_values(array_filter($allItems, static fn(array $r): bool => ($r['tier'] ?? '') === $filterTier))
    : $allItems;

$defaultSortOrder = 1;
if ($action === 'add') {
    $targetTier = $filterTier !== '' ? $filterTier : 'employee';
    $defaultSortOrder = ($tierCounts[$targetTier] ?? 0) + 1;
}

include __DIR__ . '/includes/admin_header.php';
include __DIR__ . '/includes/admin_sidebar.php';
?>

<style>
.psn-admin-grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
.psn-admin-grid-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; }
.psn-admin-theme-groups { display: flex; flex-direction: column; gap: 10px; }
.psn-admin-theme-group-label { display: block; font-size: 0.76rem; font-weight: 700; color: #64748b; margin-bottom: 5px; }
.psn-admin-theme-radios { display: flex; flex-wrap: wrap; gap: 8px; }
.psn-admin-theme-option { display: inline-flex; align-items: center; gap: 7px; padding: 7px 12px; border-radius: 10px; border: 1px solid #cbd5e1; background: #fff; cursor: pointer; font-size: 0.83rem; font-weight: 600; transition: border-color 0.15s ease, background-color 0.15s ease; }
.psn-admin-theme-option:has(input:checked) { border-color: #6d28d9; background: #f5f3ff; color: #4c1d95; }
.psn-admin-theme-option input { margin: 0; }
.psn-admin-swatch { width: 17px; height: 17px; border-radius: 999px; border: 2px solid var(--swatch-ring, #e6c26b); display: inline-block; box-shadow: inset 0 0 0 1px rgba(15, 23, 42, 0.1); }
.psn-admin-tabs { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; padding: 14px 20px; border-bottom: 1px solid #f1f5f9; background: #f8fafc; }
.psn-admin-tab { display: inline-flex; align-items: center; gap: 5px; padding: 6px 12px; border-radius: 999px; border: 1px solid #cbd5e1; background: #fff; color: #334155; font-size: 0.82rem; font-weight: 600; text-decoration: none; }
.psn-admin-tab.is-active { background: #5b21b6; border-color: #5b21b6; color: #fff; }
.psn-admin-search { margin-left: auto; min-width: 240px; padding: 7px 12px; border-radius: 9px; border: 1px solid #cbd5e1; font-size: 0.84rem; }
.psn-tier-chip { display: inline-flex; align-items: center; padding: 3px 9px; border-radius: 999px; font-size: 0.74rem; font-weight: 700; white-space: nowrap; }
.psn-tier-chip.is-executive { background: #fef3c7; color: #92400e; }
.psn-tier-chip.is-civil_servant { background: #dbeafe; color: #1e40af; }
.psn-tier-chip.is-employee { background: #ede9fe; color: #5b21b6; }
.psn-tier-chip.is-contractor { background: #e2e8f0; color: #334155; }
.psn-cell-sub { display: block; font-size: 0.78rem; color: #64748b; margin-top: 2px; }
@media (max-width: 820px) {
    .psn-admin-grid-2,
    .psn-admin-grid-3 { grid-template-columns: minmax(0, 1fr); }
    .psn-admin-search { margin-left: 0; width: 100%; }
}
</style>

<?php if ($message): ?>
<div class="alert alert-<?= e($messageType) ?>">
    <i data-lucide="<?= $messageType === 'danger' ? 'alert-circle' : 'check-circle' ?>" style="width:18px;height:18px;flex-shrink:0"></i>
    <?= e($message) ?>
</div>
<?php endif; ?>

<?php if ($action === 'list'): ?>
<div class="card" style="margin-bottom: 18px;">
    <div class="card-header">
        <div>
            <h2 style="margin:0;">ตั้งค่าหน้าผังโครงสร้างบุคลากร</h2>
            <small style="color:#64748b;">กำหนดหัวข้อ โทนสีลายไทยเริ่มต้น และรูปแบบคอลัมน์บนหน้า <a href="<?= BASE_URL ?>/basic_page.php?slug=personnel" target="_blank" rel="noopener noreferrer">ข้อมูลบุคลากร ↗</a></small>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a href="<?= BASE_URL ?>/basic_page.php?slug=personnel&export_png=1" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline">
                <i data-lucide="download" style="width:15px;height:15px"></i> ดาวน์โหลด PNG
            </a>
            <a href="<?= BASE_URL ?>/basic_page.php?slug=personnel&print=1" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline">
                <i data-lucide="printer" style="width:15px;height:15px"></i> พิมพ์ / PDF
            </a>
            <a href="<?= BASE_URL ?>/basic_page.php?slug=personnel" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-primary">
                <i data-lucide="external-link" style="width:15px;height:15px"></i> ดูผังหน้าเว็บ
            </a>
        </div>
    </div>
    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
            <input type="hidden" name="form_action" value="save_board_config">
            <div class="psn-admin-grid-2">
                <div class="form-group">
                    <label>หัวข้อหลักบนผังโครงสร้าง</label>
                    <input type="text" name="board_title" class="form-control" value="<?= e($boardConfig['title']) ?>" required>
                </div>
                <div class="form-group">
                    <label>ชื่อหน่วยงาน / ข้อความรอง</label>
                    <input type="text" name="board_subtitle" class="form-control" value="<?= e($boardConfig['subtitle']) ?>">
                </div>
            </div>
            <div class="psn-admin-grid-2">
                <div class="form-group">
                    <label>หัวข้อแถบระดับที่ 3 (พนักงานราชการ)</label>
                    <input type="text" name="tier3_title" class="form-control" value="<?= e($boardConfig['tier3_title']) ?>">
                </div>
                <div class="form-group">
                    <label>หัวข้อแถบระดับที่ 4 (จ้างเหมาบริการ)</label>
                    <input type="text" name="tier4_title" class="form-control" value="<?= e($boardConfig['tier4_title']) ?>">
                </div>
            </div>
            <div class="form-group">
                <label>ธีมสีผังบุคลากร (12 โทน — เลือกได้ทั้งโทนสะอาดพื้นสว่างและลายไทยวิจิตร)</label>
                <div class="psn-admin-theme-groups">
                    <div>
                        <span class="psn-admin-theme-group-label">โทนสะอาด / ราชพิธีพื้นสว่าง (4 โทน)</span>
                        <div class="psn-admin-theme-radios">
                            <?php foreach ($themes as $tKey => $tInfo): if (($tInfo['group'] ?? '') !== 'light') continue; ?>
                            <label class="psn-admin-theme-option">
                                <input type="radio" name="board_theme" value="<?= e($tKey) ?>" <?= $boardConfig['theme'] === $tKey ? 'checked' : '' ?>>
                                <span class="psn-admin-swatch" style="background:<?= e($tInfo['swatch']) ?>;--swatch-ring:<?= e($tInfo['ring'] ?? '#cbd5e1') ?>;"></span>
                                <span><?= e($tInfo['label']) ?></span>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div>
                        <span class="psn-admin-theme-group-label">โทนเข้ม — ลายไทยวิจิตร &amp; มินิมอล (8 โทน)</span>
                        <div class="psn-admin-theme-radios">
                            <?php foreach ($themes as $tKey => $tInfo): if (($tInfo['group'] ?? '') !== 'dark') continue; ?>
                            <label class="psn-admin-theme-option">
                                <input type="radio" name="board_theme" value="<?= e($tKey) ?>" <?= $boardConfig['theme'] === $tKey ? 'checked' : '' ?>>
                                <span class="psn-admin-swatch" style="background:<?= e($tInfo['swatch']) ?>;--swatch-ring:<?= e($tInfo['ring'] ?? '#e6c26b') ?>;"></span>
                                <span><?= e($tInfo['label']) ?></span>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="psn-admin-grid-3">
                <div class="form-group">
                    <label>รูปแบบผังพนักงานราชการ (5 แบบ)</label>
                    <select name="board_layout" class="form-control">
                        <?php foreach ($layouts as $lKey => $lLabel): ?>
                        <option value="<?= e($lKey) ?>" <?= $boardConfig['layout'] === $lKey ? 'selected' : '' ?>><?= e($lLabel) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>ทรงกรอบรูปบุคลากร (4 แบบ)</label>
                    <select name="board_frame" class="form-control">
                        <?php foreach ($frameStyles as $fKey => $fLabel): ?>
                        <option value="<?= e($fKey) ?>" <?= $boardConfig['frame_style'] === $fKey ? 'selected' : '' ?>><?= e($fLabel) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>ความเข้มลายไทยพื้นหลัง (3 ระดับ)</label>
                    <select name="board_pattern" class="form-control">
                        <?php foreach ($patternLevels as $pKey => $pLabel): ?>
                        <option value="<?= e($pKey) ?>" <?= $boardConfig['pattern_level'] === $pKey ? 'selected' : '' ?>><?= e($pLabel) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div style="display:flex; justify-content:flex-end;">
                <button type="submit" class="btn btn-primary btn-sm" style="height:40px;">
                    <i data-lucide="save" style="width:15px;height:15px"></i> บันทึกการตั้งค่าเทมเพลตผัง
                </button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div>
            <h2 style="margin:0;">รายชื่อบุคลากรทั้งหมด (<?= count($items) ?><?= $filterTier !== '' ? ' / ' . count($allItems) : '' ?> ท่าน)</h2>
            <?php if ($filterTier !== '' && count($items) >= 2): ?>
                <small style="color:#64748b;">ลากไอคอน ⋮⋮ ด้านซ้ายเพื่อจัดลำดับการแสดงผลในกลุ่มนี้ได้ทันที</small>
            <?php else: ?>
                <small style="color:#64748b;">เลือกกรองกลุ่มด้านล่างหากต้องการลากจัดลำดับรายบุคคลในกลุ่มเดียวกัน</small>
            <?php endif; ?>
        </div>
        <a href="?action=add<?= $filterTier !== '' ? '&tier=' . urlencode($filterTier) : '' ?>" class="btn btn-primary btn-sm">
            <i data-lucide="user-plus" style="width:16px;height:16px"></i> เพิ่มบุคลากร
        </a>
    </div>

    <div class="psn-admin-tabs">
        <a href="<?= BASE_URL ?>/admin/personnel.php" class="psn-admin-tab <?= $filterTier === '' ? 'is-active' : '' ?>">
            ทั้งหมด (<?= count($allItems) ?>)
        </a>
        <?php foreach ($tiers as $tk => $tInfo): ?>
        <a href="?tier=<?= urlencode($tk) ?>" class="psn-admin-tab <?= $filterTier === $tk ? 'is-active' : '' ?>">
            <?= e($tInfo['short']) ?> (<?= (int)($tierCounts[$tk] ?? 0) ?>)
        </a>
        <?php endforeach; ?>
        <input type="search" id="adminPersonnelSearch" class="psn-admin-search" placeholder="ค้นหาชื่อ ตำบล กลุ่มเรียน เบอร์โทร..." aria-label="ค้นหารายชื่อบุคลากร">
    </div>

    <div class="card-body" style="padding:0; overflow-x:auto;">
        <table class="data-table">
            <thead>
                <tr>
                    <?php if ($filterTier !== ''): ?><th style="width:74px">ลาก</th><?php endif; ?>
                    <th style="width:68px">รูป</th>
                    <th>ชื่อ–นามสกุล / ตำแหน่ง</th>
                    <th>ระดับ</th>
                    <th>ตำบล / หน่วยงานที่รับผิดชอบ</th>
                    <th>กลุ่มเรียนที่รับผิดชอบ</th>
                    <th>เบอร์โทร</th>
                    <th>ลำดับ</th>
                    <th>แสดงผล</th>
                    <th style="width:110px">จัดการ</th>
                </tr>
            </thead>
            <tbody
                id="adminPersonnelTbody"
                <?php if ($filterTier !== ''): ?>
                    data-sortable-list
                    data-sortable-entity="agency_personnel"
                    data-sortable-scope="<?= e($filterTier) ?>"
                <?php endif; ?>
            >
                <?php foreach ($items as $i => $row):
                    $rowTier = agencyPersonnelNormalizeTier((string)($row['tier'] ?? 'employee'));
                    $tierLabel = $tiers[$rowTier]['short'] ?? $rowTier;
                    $phoneFmt = agencyPersonnelFormatPhone($row['phone'] ?? '');
                    $searchHay = implode(' ', array_filter([
                        $row['full_name'] ?? '',
                        $row['position'] ?? '',
                        $row['subdistrict'] ?? '',
                        $row['study_group'] ?? '',
                        $row['phone'] ?? '',
                        $phoneFmt,
                        $row['email'] ?? '',
                    ]));
                ?>
                <tr data-sortable-id="<?= (int)$row['id'] ?>" data-psn-row="<?= e($searchHay) ?>">
                    <?php if ($filterTier !== ''): ?>
                    <td data-sequence-cell><span class="drag-handle"><i data-lucide="grip-vertical" style="width:16px;height:16px"></i><?= $i + 1 ?></span></td>
                    <?php endif; ?>
                    <td>
                        <div class="portrait-frame admin-portrait-thumb" <?= portraitFrameAttributes(normalizePortraitFraming($row)) ?>>
                            <?php if (!empty($row['image'])): ?>
                                <img src="<?= e(normalizeRichContentUrl($row['image'])) ?>" alt="<?= e($row['full_name']) ?>">
                            <?php else: ?>
                                <i data-lucide="user" aria-hidden="true"></i>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td>
                        <strong><?= e($row['full_name']) ?></strong>
                        <span class="psn-cell-sub"><?= nl2br(e($row['position'] ?? '')) ?></span>
                    </td>
                    <td><span class="psn-tier-chip is-<?= e($rowTier) ?>"><?= e($tierLabel) ?></span></td>
                    <td><?= e($row['subdistrict'] ?: '-') ?></td>
                    <td><?= e($row['study_group'] ?: '-') ?></td>
                    <td style="white-space:nowrap;"><?= e($phoneFmt ?: '-') ?></td>
                    <td><?= (int)$row['sort_order'] ?></td>
                    <td>
                        <label class="toggle-switch ajax-status-toggle">
                            <input type="checkbox" data-table="agency_personnel" data-id="<?= (int)$row['id'] ?>" <?= !empty($row['is_active']) ? 'checked' : '' ?>>
                            <span class="toggle-slider"></span>
                        </label>
                    </td>
                    <td>
                        <div class="actions">
                            <a href="?action=edit&id=<?= (int)$row['id'] ?><?= $filterTier !== '' ? '&tier=' . urlencode($filterTier) : '' ?>" class="btn btn-sm btn-warning" title="แก้ไข"><i data-lucide="edit" style="width:14px;height:14px"></i></a>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('ยืนยันการลบข้อมูลบุคลากร <?= e(addslashes($row['full_name'])) ?> ?');">
                                <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
                                <input type="hidden" name="form_action" value="delete">
                                <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger" title="ลบ"><i data-lucide="trash-2" style="width:14px;height:14px"></i></button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($items)): ?>
                <tr><td colspan="<?= $filterTier !== '' ? 10 : 9 ?>" class="empty-state"><p>ยังไม่มีข้อมูลบุคลากรในกลุ่มนี้</p></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php else: ?>
<div class="card">
    <div class="card-header">
        <h2><?= $action === 'edit' ? 'แก้ไขข้อมูลบุคลากร' : 'เพิ่มบุคลากรใหม่' ?></h2>
        <a href="<?= BASE_URL ?>/admin/personnel.php<?= $filterTier !== '' ? '?tier=' . urlencode($filterTier) : '' ?>" class="btn btn-sm btn-outline">
            <i data-lucide="arrow-left" style="width:16px;height:16px"></i> กลับหน้ารายชื่อ
        </a>
    </div>
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
            <input type="hidden" name="form_action" value="<?= $action === 'edit' ? 'edit' : 'add' ?>">
            <?php if ($item): ?><input type="hidden" name="id" value="<?= (int)$item['id'] ?>"><?php endif; ?>

            <?php renderAdminMediaImageField([
                'label' => 'รูปภาพบุคลากร',
                'value' => $item['image'] ?? '',
                'preview_id' => 'personnelPortrait',
                'portrait' => normalizePortraitFraming(!empty($item['image']) ? $item : [], 'image_', 'cover'),
            ]); ?>

            <div class="form-row">
                <div class="form-group">
                    <label>ระดับ / ประเภทบุคลากรในผัง *</label>
                    <select name="tier" class="form-control" required>
                        <?php
                        $selectedTier = $item['tier'] ?? ($filterTier !== '' ? $filterTier : 'employee');
                        foreach ($tiers as $tKey => $tInfo):
                        ?>
                        <option value="<?= e($tKey) ?>" <?= $selectedTier === $tKey ? 'selected' : '' ?>><?= e($tInfo['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>ชื่อ–นามสกุล *</label>
                    <input type="text" name="full_name" class="form-control" required value="<?= e($item['full_name'] ?? '') ?>" placeholder="เช่น นางสาวขนิษฐา ศรีลูกหว้า">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>ตำแหน่ง</label>
                    <textarea name="position" class="form-control" rows="2" placeholder="เช่น ครูศูนย์การเรียนรู้ หรือ ครู รักษาการในตำแหน่ง ผู้อำนวยการ สกร.ระดับอำเภอเสนา"><?= e($item['position'] ?? '') ?></textarea>
                </div>
                <div class="form-group">
                    <label>ตำบล / หน่วยงานที่รับผิดชอบ</label>
                    <input type="text" name="subdistrict" class="form-control" list="senaSubdistrictList" value="<?= e($item['subdistrict'] ?? '') ?>" placeholder="เช่น ศกร.ระดับตำบลบ้านแพน">
                    <datalist id="senaSubdistrictList">
                        <?php foreach ($subdistrictSuggestions as $sug): ?>
                        <option value="<?= e($sug) ?>"></option>
                        <?php endforeach; ?>
                    </datalist>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>กลุ่มเรียน / ภารกิจที่รับผิดชอบ</label>
                    <input type="text" name="study_group" class="form-control" value="<?= e($item['study_group'] ?? '') ?>" placeholder="เช่น กลุ่มเรียนตำบลบ้านแพน (ประถม–ม.ปลาย) หรือ งานห้องสมุดประชาชน">
                </div>
                <div class="form-group">
                    <label>ลำดับการแสดงผลในกลุ่ม</label>
                    <input type="number" name="sort_order" class="form-control" value="<?= (int)($item['sort_order'] ?? $defaultSortOrder) ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>เบอร์โทรศัพท์ติดต่อ</label>
                    <input type="text" name="phone" class="form-control" value="<?= e($item['phone'] ?? '') ?>" placeholder="เช่น 082-364-2948">
                </div>
                <div class="form-group">
                    <label>อีเมล</label>
                    <input type="email" name="email" class="form-control" value="<?= e($item['email'] ?? '') ?>" placeholder="เช่น name@ayutt.nfe.go.th">
                </div>
            </div>

            <div class="toggle-grid">
                <div class="toggle-field">
                    <div class="toggle-copy">
                        <strong>แสดงผลบนหน้าเว็บไซต์</strong>
                        <span>เปิดเพื่อแสดงการ์ดบุคลากรท่านนี้บนหน้าผังโครงสร้างบุคลากร</span>
                    </div>
                    <label class="toggle-switch">
                        <input type="checkbox" name="is_active" value="1" <?= ($item['is_active'] ?? 1) ? 'checked' : '' ?>>
                        <span class="toggle-slider"></span>
                    </label>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><i data-lucide="save" style="width:18px;height:18px"></i> บันทึกข้อมูล</button>
                <a href="<?= BASE_URL ?>/admin/personnel.php<?= $filterTier !== '' ? '?tier=' . urlencode($filterTier) : '' ?>" class="btn btn-outline">ยกเลิก</a>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

    </div></main>
<script src="<?= e(assetUrl('admin/js/admin.js')) ?>"></script>
<script>
lucide.createIcons();
document.addEventListener('DOMContentLoaded', function () {
    const search = document.getElementById('adminPersonnelSearch');
    const rows = Array.from(document.querySelectorAll('#adminPersonnelTbody tr[data-psn-row]'));
    if (!search || !rows.length) return;
    search.addEventListener('input', function () {
        const q = search.value.trim().toLowerCase();
        rows.forEach(function (tr) {
            const hay = (tr.dataset.psnRow || '').toLowerCase();
            tr.style.display = (q === '' || hay.includes(q)) ? '' : 'none';
        });
    });
});
</script>
</body></html>
