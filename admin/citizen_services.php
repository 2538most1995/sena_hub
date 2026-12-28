<?php
/**
 * Admin - จัดการแถบบริการด่วนสำหรับประชาชนและนักศึกษา (หน้าแรก)
 */
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/citizen_services.php';
requireLogin();

$adminTitle = 'จัดการบริการด่วนประชาชน';
$adminLoadRichEditor = false;
$adminLoadMediaPicker = false;

$db = getDB();
$config = getCitizenServicesConfig();
$toneOptions = senaCitizenServicesToneOptions();
$iconOptions = senaCitizenServicesIconOptions();
$presetPages = senaCitizenServicesPresetPages();

$action = (string)($_GET['action'] ?? 'list');
$editId = trim((string)($_GET['id'] ?? ''));

$message = (string)($_SESSION['message'] ?? '');
$messageType = (string)($_SESSION['message_type'] ?? 'success');
unset($_SESSION['message'], $_SESSION['message_type']);

$redirectBack = static function (string $query = '', string $hash = ''): void {
    $url = BASE_URL . '/admin/citizen_services.php' . ($query !== '' ? '?' . $query : '') . $hash;
    header('Location: ' . $url);
    exit;
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = (string)($_POST['csrf_token'] ?? '');
    if (!verifyCsrfToken($csrf)) {
        $_SESSION['message'] = 'เซสชันหมดอายุหรือไม่ถูกต้อง กรุณาลองใหม่อีกครั้ง';
        $_SESSION['message_type'] = 'danger';
        $redirectBack();
    }

    $formAction = (string)($_POST['form_action'] ?? '');
    $items = is_array($config['items'] ?? null) ? array_values($config['items']) : [];

    if ($formAction === 'save_header') {
        $config['enabled'] = isset($_POST['enabled']);
        $config['title'] = trim((string)($_POST['title'] ?? ''));
        $config['icon'] = trim((string)($_POST['icon'] ?? 'landmark'));
        $config['show_search'] = isset($_POST['show_search']);
        $config['search_label'] = trim((string)($_POST['search_label'] ?? ''));
        $config['search_url'] = trim((string)($_POST['search_url'] ?? 'search.php'));
        saveCitizenServicesConfig($db, $config);
        $_SESSION['message'] = 'บันทึกการตั้งค่าแถบบริการด่วนเรียบร้อยแล้ว';
        $_SESSION['message_type'] = 'success';
        $redirectBack();
    }

    if ($formAction === 'save_item') {
        $itemId = trim((string)($_POST['item_id'] ?? ''));
        $title = trim((string)($_POST['item_title'] ?? ''));
        $subtitle = trim((string)($_POST['item_subtitle'] ?? ''));
        $rawUrl = trim((string)($_POST['item_url'] ?? ''));
        $safeUrl = senaCitizenServicesSanitizeUrl($rawUrl, '');
        $icon = trim((string)($_POST['item_icon'] ?? 'link'));
        $tone = trim((string)($_POST['item_tone'] ?? 'blue'));
        $target = (string)($_POST['item_target'] ?? '_self') === '_blank' ? '_blank' : '_self';
        $isActive = isset($_POST['item_is_active']);

        if ($title === '' || $safeUrl === '') {
            $_SESSION['message'] = 'กรุณากรอกชื่อปุ่มและลิงก์ปลายทาง (URL) ให้ถูกต้อง';
            $_SESSION['message_type'] = 'danger';
            $redirectBack($itemId !== '' ? 'action=edit&id=' . urlencode($itemId) : 'action=add', '#tileFormCard');
        }

        $newItem = senaCitizenServicesNormalizeItem([
            'id'        => $itemId !== '' ? $itemId : ('cs-' . bin2hex(random_bytes(4))),
            'title'     => $title,
            'subtitle'  => $subtitle,
            'url'       => $safeUrl,
            'icon'      => $icon,
            'tone'      => $tone,
            'target'    => $target,
            'is_active' => $isActive,
        ], count($items));

        $updated = false;
        if ($itemId !== '') {
            foreach ($items as $idx => $existing) {
                if ((string)($existing['id'] ?? '') === $itemId) {
                    $items[$idx] = $newItem;
                    $updated = true;
                    break;
                }
            }
        }
        if (!$updated) {
            if (count($items) >= 18) {
                $_SESSION['message'] = 'เพิ่มได้สูงสุด 18 ปุ่ม กรุณาลบปุ่มที่ไม่ใช้งานออกก่อน';
                $_SESSION['message_type'] = 'danger';
                $redirectBack();
            }
            $items[] = $newItem;
        }

        $config['items'] = $items;
        saveCitizenServicesConfig($db, $config);
        $_SESSION['message'] = $updated ? 'บันทึกการแก้ไขปุ่มบริการเรียบร้อยแล้ว' : 'เพิ่มปุ่มบริการด่วนเรียบร้อยแล้ว';
        $_SESSION['message_type'] = 'success';
        $redirectBack();
    }

    if ($formAction === 'toggle_item') {
        $itemId = trim((string)($_POST['item_id'] ?? ''));
        foreach ($items as $idx => $existing) {
            if ((string)($existing['id'] ?? '') === $itemId) {
                $items[$idx]['is_active'] = empty($existing['is_active']);
                $config['items'] = $items;
                saveCitizenServicesConfig($db, $config);
                $_SESSION['message'] = !empty($items[$idx]['is_active'])
                    ? 'เปิดแสดงปุ่ม "' . $existing['title'] . '" แล้ว'
                    : 'ซ่อนปุ่ม "' . $existing['title'] . '" ชั่วคราวแล้ว';
                $_SESSION['message_type'] = 'success';
                break;
            }
        }
        $redirectBack();
    }

    if ($formAction === 'move_item') {
        $itemId = trim((string)($_POST['item_id'] ?? ''));
        $dir = (string)($_POST['direction'] ?? '');
        $pos = null;
        foreach ($items as $idx => $existing) {
            if ((string)($existing['id'] ?? '') === $itemId) {
                $pos = $idx;
                break;
            }
        }
        if ($pos !== null) {
            $swapWith = $dir === 'up' ? $pos - 1 : ($dir === 'down' ? $pos + 1 : -1);
            if ($swapWith >= 0 && $swapWith < count($items)) {
                $tmp = $items[$swapWith];
                $items[$swapWith] = $items[$pos];
                $items[$pos] = $tmp;
                $config['items'] = $items;
                saveCitizenServicesConfig($db, $config);
                $_SESSION['message'] = 'ปรับลำดับการแสดงผลเรียบร้อยแล้ว';
                $_SESSION['message_type'] = 'success';
            }
        }
        $redirectBack();
    }

    if ($formAction === 'delete_item') {
        $itemId = trim((string)($_POST['item_id'] ?? ''));
        $before = count($items);
        $items = array_values(array_filter(
            $items,
            static fn(array $existing): bool => (string)($existing['id'] ?? '') !== $itemId
        ));
        if (count($items) < $before) {
            $config['items'] = $items;
            saveCitizenServicesConfig($db, $config);
            $_SESSION['message'] = 'ลบปุ่มบริการด่วนเรียบร้อยแล้ว';
            $_SESSION['message_type'] = 'success';
        }
        $redirectBack();
    }

    if ($formAction === 'reset_defaults') {
        saveCitizenServicesConfig($db, senaCitizenServicesDefaultConfig());
        $_SESSION['message'] = 'คืนค่าเริ่มต้นแถบบริการด่วนทั้ง 6 ปุ่มเรียบร้อยแล้ว';
        $_SESSION['message_type'] = 'success';
        $redirectBack();
    }

    $redirectBack();
}

$editingItem = null;
if ($action === 'edit' && $editId !== '') {
    foreach ($config['items'] as $row) {
        if ((string)($row['id'] ?? '') === $editId) {
            $editingItem = $row;
            break;
        }
    }
    if ($editingItem === null) {
        $action = 'list';
    }
}

$showForm = ($action === 'add' || $editingItem !== null);
$activePreviewItems = array_values(array_filter(
    $config['items'],
    static fn(array $row): bool => !empty($row['is_active'])
));
$previewCols = senaCitizenServicesColumnCount(count($activePreviewItems));
$csrfToken = getCsrfToken();

include __DIR__ . '/includes/admin_header.php';
include __DIR__ . '/includes/admin_sidebar.php';
?>
<style>
.cs-admin-stack {
    display: flex;
    flex-direction: column;
    gap: 20px;
}
.cs-preview-shell {
    padding: 16px 18px 18px;
    border-radius: 16px;
    background: #ffffff;
    border: 1px solid #d9e2ee;
    box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
}
.cs-preview-shell.is-disabled {
    opacity: 0.55;
    filter: grayscale(0.4);
}
.cs-preview-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 12px;
    flex-wrap: wrap;
}
.cs-preview-kicker {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    font-size: 0.9rem;
    font-weight: 800;
    color: #122b48;
}
.cs-preview-kicker svg {
    width: 15px;
    height: 15px;
    color: #0f766e;
}
.cs-preview-search-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 12px;
    border-radius: 999px;
    border: 1px solid #cbd5e1;
    background: #f8fafc;
    color: #334155;
    font-size: 0.8rem;
    font-weight: 600;
}
.cs-preview-grid {
    display: grid;
    grid-template-columns: repeat(var(--cs-cols, 6), minmax(0, 1fr));
    gap: 10px;
}
@media (max-width: 1200px) {
    .cs-preview-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
}
@media (max-width: 720px) {
    .cs-preview-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
.cs-preview-tile {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 11px 12px;
    border-radius: 12px;
    border: 1px solid #e2e8f0;
    background: #f8fafc;
    color: #0f172a;
    min-width: 0;
}
.cs-preview-icon {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    display: inline-grid;
    place-items: center;
    flex-shrink: 0;
    background: var(--tile-bg, #dbeafe);
    color: var(--tile-accent, #1d4ed8);
}
.cs-preview-icon svg {
    width: 19px;
    height: 19px;
}
.cs-preview-copy {
    display: flex;
    flex-direction: column;
    min-width: 0;
}
.cs-preview-copy strong {
    font-size: 0.85rem;
    font-weight: 750;
    line-height: 1.3;
    color: #0f172a;
}
.cs-preview-copy small {
    font-size: 0.74rem;
    color: #64748b;
    line-height: 1.35;
}
.cs-header-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px 18px;
}
@media (max-width: 820px) {
    .cs-header-grid { grid-template-columns: 1fr; }
}
.cs-check-card {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 11px 14px;
    border-radius: 10px;
    border: 1px solid #e2e8f0;
    background: #f8fafc;
    cursor: pointer;
    font-weight: 600;
    color: #0f172a;
}
.cs-check-card input[type="checkbox"] {
    width: 18px;
    height: 18px;
    accent-color: #2563eb;
    flex-shrink: 0;
}
.cs-tile-cell {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 210px;
}
.cs-tile-cell-badge {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    display: inline-grid;
    place-items: center;
    flex-shrink: 0;
}
.cs-tile-cell-badge svg {
    width: 18px;
    height: 18px;
}
.cs-tile-cell-text strong {
    display: block;
    font-size: 0.9rem;
    color: #0f172a;
}
.cs-tile-cell-text small {
    display: block;
    font-size: 0.78rem;
    color: #64748b;
}
.cs-order-actions {
    display: inline-flex;
    align-items: center;
    gap: 4px;
}
.cs-order-btn {
    width: 28px;
    height: 28px;
    padding: 0;
    display: inline-grid;
    place-items: center;
    border-radius: 7px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #334155;
    cursor: pointer;
}
.cs-order-btn:hover:not(:disabled) {
    border-color: #2563eb;
    color: #2563eb;
    background: #eff6ff;
}
.cs-order-btn:disabled {
    opacity: 0.35;
    cursor: not-allowed;
}
.cs-status-btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 4px 10px;
    border-radius: 999px;
    border: 1px solid transparent;
    font-size: 0.78rem;
    font-weight: 700;
    cursor: pointer;
}
.cs-status-btn.is-on {
    background: #dcfce7;
    border-color: #86efac;
    color: #166534;
}
.cs-status-btn.is-off {
    background: #f1f5f9;
    border-color: #cbd5e1;
    color: #475569;
}
.cs-tone-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 8px;
}
@media (max-width: 720px) {
    .cs-tone-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
.cs-tone-option {
    position: relative;
}
.cs-tone-option input {
    position: absolute;
    opacity: 0;
    pointer-events: none;
}
.cs-tone-chip {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 8px 10px;
    border-radius: 10px;
    border: 2px solid #e2e8f0;
    background: #ffffff;
    cursor: pointer;
    font-size: 0.8rem;
    font-weight: 600;
    color: #1e293b;
    transition: border-color 140ms ease, box-shadow 140ms ease;
}
.cs-tone-option input:checked + .cs-tone-chip {
    border-color: #2563eb;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.14);
}
.cs-tone-dot {
    width: 22px;
    height: 22px;
    border-radius: 7px;
    flex-shrink: 0;
    display: inline-grid;
    place-items: center;
}
.cs-tone-dot::after {
    content: '';
    width: 9px;
    height: 9px;
    border-radius: 999px;
    background: currentColor;
}
.cs-icon-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(44px, 1fr));
    gap: 6px;
    padding: 10px;
    border-radius: 12px;
    border: 1px solid #e2e8f0;
    background: #f8fafc;
    max-height: 180px;
    overflow-y: auto;
}
.cs-icon-pick {
    height: 40px;
    border-radius: 9px;
    border: 1.5px solid transparent;
    background: #ffffff;
    color: #334155;
    display: inline-grid;
    place-items: center;
    cursor: pointer;
    transition: border-color 120ms ease, background-color 120ms ease, color 120ms ease;
}
.cs-icon-pick:hover {
    border-color: #94a3b8;
    color: #0f172a;
}
.cs-icon-pick.is-selected {
    border-color: #2563eb;
    background: #eff6ff;
    color: #1d4ed8;
}
.cs-live-draft-wrap {
    padding: 14px 16px;
    border-radius: 12px;
    background: #f8fafc;
    border: 1px dashed #cbd5e1;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    flex-wrap: wrap;
    margin-bottom: 18px;
}
.cs-live-draft-wrap .cs-preview-tile {
    background: #ffffff;
    min-width: 240px;
    max-width: 320px;
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.05);
}
.cs-url-code {
    display: inline-block;
    max-width: 250px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    vertical-align: bottom;
    font-size: 0.8rem;
    color: #475569;
    background: #f1f5f9;
    padding: 2px 7px;
    border-radius: 6px;
}
.cs-row-actions {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
}
</style>

<div class="cs-admin-stack">
<?php if ($message !== ''): ?>
    <div class="alert alert-<?= e($messageType) ?>">
        <i data-lucide="<?= $messageType === 'danger' ? 'alert-circle' : 'check-circle' ?>" style="width:18px;height:18px;flex-shrink:0"></i>
        <?= e($message) ?>
    </div>
<?php endif; ?>

<!-- 1. Live Homepage Preview -->
<div class="card">
    <div class="card-header">
        <div>
            <h2>ตัวอย่างแถบบริการด่วนบนหน้าแรก</h2>
            <p style="margin:4px 0 0;font-size:.82rem;color:#64748b;">
                <?= !empty($config['enabled'])
                    ? 'กำลังเปิดแสดงผลบนหน้าแรก (' . count($activePreviewItems) . ' จาก ' . count($config['items']) . ' ปุ่ม)'
                    : 'ขณะนี้ปิดการแสดงแถบบริการด่วนบนหน้าแรกอยู่' ?>
            </p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="<?= e(BASE_URL . '/') ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm">
                <i data-lucide="external-link" style="width:15px;height:15px"></i> ดูหน้าแรกจริง
            </a>
            <form method="post" data-confirm-message="ต้องการคืนค่าแถบบริการด่วนเป็น 6 ปุ่มมาตรฐานเริ่มต้นใช่หรือไม่?" style="display:inline;">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="form_action" value="reset_defaults">
                <button type="submit" class="btn btn-outline btn-sm">
                    <i data-lucide="rotate-ccw" style="width:15px;height:15px"></i> คืนค่าเริ่มต้น 6 ปุ่ม
                </button>
            </form>
        </div>
    </div>
    <div class="card-body">
        <div class="cs-preview-shell<?= empty($config['enabled']) ? ' is-disabled' : '' ?>">
            <div class="cs-preview-head">
                <span class="cs-preview-kicker">
                    <i data-lucide="<?= e($config['icon']) ?>" aria-hidden="true"></i>
                    <?= e($config['title']) ?>
                </span>
                <?php if (!empty($config['show_search'])): ?>
                    <span class="cs-preview-search-pill">
                        <i data-lucide="search" style="width:14px;height:14px" aria-hidden="true"></i>
                        <?= e($config['search_label']) ?>
                    </span>
                <?php endif; ?>
            </div>
            <?php if (!empty($activePreviewItems)): ?>
                <div class="cs-preview-grid" style="--cs-cols:<?= (int)$previewCols ?>;">
                    <?php foreach ($activePreviewItems as $tile): ?>
                        <?php $toneMeta = $toneOptions[$tile['tone']] ?? $toneOptions['blue']; ?>
                        <div class="cs-preview-tile">
                            <span class="cs-preview-icon" style="--tile-bg:<?= e($toneMeta['bg']) ?>;--tile-accent:<?= e($toneMeta['accent']) ?>;">
                                <i data-lucide="<?= e($tile['icon']) ?>" aria-hidden="true"></i>
                            </span>
                            <span class="cs-preview-copy">
                                <strong><?= e($tile['title']) ?></strong>
                                <?php if (($tile['subtitle'] ?? '') !== ''): ?>
                                    <small><?= e($tile['subtitle']) ?></small>
                                <?php endif; ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p style="margin:6px 0 0;font-size:.86rem;color:#64748b;text-align:center;">ยังไม่มีปุ่มที่เปิดแสดงผล</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- 2. Add / Edit Tile Form (shown when adding or editing) -->
<?php if ($showForm): ?>
<?php
$formId = (string)($editingItem['id'] ?? '');
$formTitle = (string)($editingItem['title'] ?? '');
$formSubtitle = (string)($editingItem['subtitle'] ?? '');
$formUrl = (string)($editingItem['url'] ?? '');
$formIcon = (string)($editingItem['icon'] ?? 'graduation-cap');
$formTone = (string)($editingItem['tone'] ?? 'blue');
$formTarget = (string)($editingItem['target'] ?? '_self');
$formActive = $editingItem === null ? true : !empty($editingItem['is_active']);
$formToneMeta = $toneOptions[$formTone] ?? $toneOptions['blue'];
?>
<div class="card" id="tileFormCard">
    <div class="card-header">
        <h2><?= $editingItem ? 'แก้ไขปุ่มบริการด่วน' : 'เพิ่มปุ่มบริการด่วนใหม่' ?></h2>
        <a href="<?= e(BASE_URL . '/admin/citizen_services.php') ?>" class="btn btn-outline btn-sm">กลับหน้ารายการ</a>
    </div>
    <div class="card-body">
        <div class="cs-live-draft-wrap">
            <div>
                <strong style="display:block;font-size:.86rem;color:#0f172a;">ตัวอย่างปุ่มที่จะแสดงบนหน้าแรก</strong>
                <small style="color:#64748b;">เปลี่ยนชื่อ คำอธิบาย โทนสี หรือไอคอนด้านล่างเพื่อดูตัวอย่างทันที</small>
            </div>
            <div class="cs-preview-tile" id="csDraftTilePreview">
                <span class="cs-preview-icon" id="csDraftIconBox" style="--tile-bg:<?= e($formToneMeta['bg']) ?>;--tile-accent:<?= e($formToneMeta['accent']) ?>;">
                    <i data-lucide="<?= e($formIcon) ?>" id="csDraftIconEl" aria-hidden="true"></i>
                </span>
                <span class="cs-preview-copy">
                    <strong id="csDraftTitleEl"><?= e($formTitle !== '' ? $formTitle : 'ชื่อปุ่มบริการ') ?></strong>
                    <small id="csDraftSubtitleEl"><?= e($formSubtitle !== '' ? $formSubtitle : 'คำอธิบายสั้นใต้ชื่อปุ่ม') ?></small>
                </span>
            </div>
        </div>

        <form method="post" action="<?= e(BASE_URL . '/admin/citizen_services.php') ?>">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="form_action" value="save_item">
            <input type="hidden" name="item_id" value="<?= e($formId) ?>">

            <div class="form-group">
                <label for="csPresetSelect">เลือกจากหน้าในเว็บไซต์ (เติมข้อมูลให้อัตโนมัติ)</label>
                <select id="csPresetSelect" class="form-control">
                    <option value="">-- เลือกหน้ามาตรฐานเพื่อเติมข้อมูลอัตโนมัติ (ไม่บังคับ) --</option>
                    <?php foreach ($presetPages as $preset): ?>
                        <option
                            value="<?= e($preset['url']) ?>"
                            data-title="<?= e($preset['title']) ?>"
                            data-subtitle="<?= e($preset['subtitle']) ?>"
                            data-icon="<?= e($preset['icon']) ?>"
                            data-tone="<?= e($preset['tone']) ?>"
                        ><?= e($preset['label']) ?> (<?= e($preset['url']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="cs-header-grid">
                <div class="form-group">
                    <label for="csItemTitle">ชื่อปุ่มบริการ *</label>
                    <input type="text" id="csItemTitle" name="item_title" class="form-control" maxlength="80" required placeholder="เช่น สมัครเรียน / คุณวุฒิ" value="<?= e($formTitle) ?>">
                </div>
                <div class="form-group">
                    <label for="csItemSubtitle">คำอธิบายสั้น (บรรทัดที่ 2)</label>
                    <input type="text" id="csItemSubtitle" name="item_subtitle" class="form-control" maxlength="120" placeholder="เช่น ประถม · ม.ต้น · ม.ปลาย" value="<?= e($formSubtitle) ?>">
                </div>
            </div>

            <div class="cs-header-grid">
                <div class="form-group">
                    <label for="csItemUrl">ลิงก์ปลายทาง (URL) *</label>
                    <input type="text" id="csItemUrl" name="item_url" class="form-control" required placeholder="เช่น qualification_learning.php หรือ https://..." value="<?= e($formUrl) ?>">
                    <small style="color:#64748b;display:block;margin-top:4px;">รองรับทั้งชื่อหน้าในเว็บ (เช่น <code>subdistricts.php</code>) และลิงก์ภายนอก (<code>https://...</code>)</small>
                </div>
                <div class="form-group">
                    <label for="csItemTarget">การเปิดลิงก์</label>
                    <select id="csItemTarget" name="item_target" class="form-control">
                        <option value="_self" <?= $formTarget !== '_blank' ? 'selected' : '' ?>>เปิดในหน้าต่างเดิม (เหมาะกับหน้าภายในเว็บ)</option>
                        <option value="_blank" <?= $formTarget === '_blank' ? 'selected' : '' ?>>เปิดแท็บใหม่ (เหมาะกับลิงก์ภายนอก)</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label>โทนสีปุ่ม</label>
                <div class="cs-tone-grid">
                    <?php foreach ($toneOptions as $toneKey => $toneInfo): ?>
                        <label class="cs-tone-option">
                            <input
                                type="radio"
                                name="item_tone"
                                value="<?= e($toneKey) ?>"
                                data-bg="<?= e($toneInfo['bg']) ?>"
                                data-accent="<?= e($toneInfo['accent']) ?>"
                                <?= $formTone === $toneKey ? 'checked' : '' ?>
                            >
                            <span class="cs-tone-chip">
                                <span class="cs-tone-dot" style="background:<?= e($toneInfo['bg']) ?>;color:<?= e($toneInfo['accent']) ?>;"></span>
                                <span><?= e($toneInfo['label']) ?></span>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="form-group">
                <label for="csItemIconInput">ไอคอนปุ่ม (คลิกเลือกหรือพิมพ์ชื่อ Lucide Icon)</label>
                <input type="text" id="csItemIconInput" name="item_icon" class="form-control" style="max-width:260px;margin-bottom:8px;" value="<?= e($formIcon) ?>" placeholder="เช่น graduation-cap">
                <div class="cs-icon-grid" id="csIconPickerGrid" aria-label="เลือกไอคอน">
                    <?php foreach ($iconOptions as $iconSlug => $iconLabel): ?>
                        <button
                            type="button"
                            class="cs-icon-pick<?= $formIcon === $iconSlug ? ' is-selected' : '' ?>"
                            data-pick-icon="<?= e($iconSlug) ?>"
                            title="<?= e($iconLabel . ' (' . $iconSlug . ')') ?>"
                            aria-label="<?= e($iconLabel) ?>"
                        >
                            <i data-lucide="<?= e($iconSlug) ?>" style="width:18px;height:18px" aria-hidden="true"></i>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="form-group">
                <label class="cs-check-card" style="max-width:340px;">
                    <input type="checkbox" name="item_is_active" value="1" <?= $formActive ? 'checked' : '' ?>>
                    <span>เปิดแสดงปุ่มนี้บนหน้าแรก</span>
                </label>
            </div>

            <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:16px;">
                <button type="submit" class="btn btn-primary">
                    <i data-lucide="save" style="width:16px;height:16px"></i> <?= $editingItem ? 'บันทึกการแก้ไข' : 'เพิ่มปุ่มบริการ' ?>
                </button>
                <a href="<?= e(BASE_URL . '/admin/citizen_services.php') ?>" class="btn btn-outline">ยกเลิก</a>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- 3. Tiles Management List -->
<div class="card">
    <div class="card-header">
        <div>
            <h2>ปุ่มบริการด่วนทั้งหมด (<?= count($config['items']) ?> รายการ)</h2>
            <p style="margin:4px 0 0;font-size:.82rem;color:#64748b;">แนะนำ 4–6 ปุ่มสำหรับแสดงแถวเดียวสวยพอดี หรือ 8 ปุ่มสำหรับแสดง 2 แถวสมดุล</p>
        </div>
        <a href="?action=add#tileFormCard" class="btn btn-primary btn-sm">
            <i data-lucide="plus" style="width:16px;height:16px"></i> เพิ่มปุ่มบริการ
        </a>
    </div>
    <div class="card-body" style="padding:0;overflow-x:auto;">
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width:104px;">ลำดับ</th>
                    <th>ปุ่มบริการ</th>
                    <th>ลิงก์ปลายทาง</th>
                    <th style="width:120px;">สถานะ</th>
                    <th style="width:156px;">จัดการ</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($config['items'])): ?>
                    <tr>
                        <td colspan="5" style="text-align:center;padding:28px;color:#64748b;">
                            ยังไม่มีปุ่มบริการด่วน กด <strong>+ เพิ่มปุ่มบริการ</strong> หรือ <strong>คืนค่าเริ่มต้น 6 ปุ่ม</strong> ด้านบนได้เลยครับ
                        </td>
                    </tr>
                <?php endif; ?>
                <?php $totalItems = count($config['items']); ?>
                <?php foreach ($config['items'] as $idx => $row): ?>
                    <?php
                    $rowTone = $toneOptions[$row['tone']] ?? $toneOptions['blue'];
                    $rowId = (string)$row['id'];
                    ?>
                    <tr>
                        <td>
                            <div class="cs-order-actions">
                                <span style="min-width:22px;font-weight:700;color:#475569;"><?= $idx + 1 ?></span>
                                <form method="post" style="display:inline;">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="form_action" value="move_item">
                                    <input type="hidden" name="item_id" value="<?= e($rowId) ?>">
                                    <input type="hidden" name="direction" value="up">
                                    <button type="submit" class="cs-order-btn" title="เลื่อนขึ้น" aria-label="เลื่อนขึ้น" <?= $idx === 0 ? 'disabled' : '' ?>>
                                        <i data-lucide="chevron-up" style="width:15px;height:15px"></i>
                                    </button>
                                </form>
                                <form method="post" style="display:inline;">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="form_action" value="move_item">
                                    <input type="hidden" name="item_id" value="<?= e($rowId) ?>">
                                    <input type="hidden" name="direction" value="down">
                                    <button type="submit" class="cs-order-btn" title="เลื่อนลง" aria-label="เลื่อนลง" <?= $idx === $totalItems - 1 ? 'disabled' : '' ?>>
                                        <i data-lucide="chevron-down" style="width:15px;height:15px"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                        <td>
                            <div class="cs-tile-cell">
                                <span class="cs-tile-cell-badge" style="background:<?= e($rowTone['bg']) ?>;color:<?= e($rowTone['accent']) ?>;">
                                    <i data-lucide="<?= e($row['icon']) ?>" aria-hidden="true"></i>
                                </span>
                                <span class="cs-tile-cell-text">
                                    <strong><?= e($row['title']) ?></strong>
                                    <?php if (($row['subtitle'] ?? '') !== ''): ?>
                                        <small><?= e($row['subtitle']) ?></small>
                                    <?php endif; ?>
                                </span>
                            </div>
                        </td>
                        <td>
                            <code class="cs-url-code" title="<?= e($row['url']) ?>"><?= e($row['url']) ?></code>
                            <?php if (($row['target'] ?? '_self') === '_blank'): ?>
                                <span class="badge badge-info" style="margin-left:4px;">แท็บใหม่</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="form_action" value="toggle_item">
                                <input type="hidden" name="item_id" value="<?= e($rowId) ?>">
                                <button type="submit" class="cs-status-btn <?= !empty($row['is_active']) ? 'is-on' : 'is-off' ?>" title="คลิกเพื่อสลับการแสดงผล">
                                    <i data-lucide="<?= !empty($row['is_active']) ? 'eye' : 'eye-off' ?>" style="width:13px;height:13px"></i>
                                    <?= !empty($row['is_active']) ? 'แสดงผล' : 'ซ่อนไว้' ?>
                                </button>
                            </form>
                        </td>
                        <td>
                            <div class="cs-row-actions">
                                <a href="?action=edit&id=<?= e(urlencode($rowId)) ?>#tileFormCard" class="btn btn-outline btn-sm">
                                    <i data-lucide="pencil" style="width:14px;height:14px"></i> แก้ไข
                                </a>
                                <form method="post" data-confirm-message="<?= e('ยืนยันลบปุ่ม "' . $row['title'] . '" ใช่หรือไม่?') ?>" style="display:inline;">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="form_action" value="delete_item">
                                    <input type="hidden" name="item_id" value="<?= e($rowId) ?>">
                                    <button type="submit" class="btn btn-danger btn-sm" aria-label="ลบปุ่ม">
                                        <i data-lucide="trash-2" style="width:14px;height:14px"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- 4. Strip Header & Search Pill Settings -->
<div class="card">
    <div class="card-header">
        <h2>ตั้งค่าหัวข้อแถบและปุ่มค้นหา</h2>
    </div>
    <div class="card-body">
        <form method="post" action="<?= e(BASE_URL . '/admin/citizen_services.php') ?>">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="form_action" value="save_header">

            <div class="cs-header-grid" style="margin-bottom:14px;">
                <label class="cs-check-card">
                    <input type="checkbox" name="enabled" value="1" <?= !empty($config['enabled']) ? 'checked' : '' ?>>
                    <span>เปิดแสดงแถบ "บริการด่วนสำหรับประชาชนและนักศึกษา" บนหน้าแรก</span>
                </label>
                <label class="cs-check-card">
                    <input type="checkbox" name="show_search" value="1" <?= !empty($config['show_search']) ? 'checked' : '' ?>>
                    <span>แสดงปุ่ม "ค้นหาทั้งเว็บไซต์" มุมขวาบนของแถบ</span>
                </label>
            </div>

            <div class="cs-header-grid">
                <div class="form-group">
                    <label for="csHeaderTitle">ชื่อหัวข้อแถบ</label>
                    <input type="text" id="csHeaderTitle" name="title" class="form-control" maxlength="120" value="<?= e($config['title']) ?>" required>
                </div>
                <div class="form-group">
                    <label for="csHeaderIcon">ไอคอนหัวข้อ (Lucide Icon)</label>
                    <select id="csHeaderIcon" name="icon" class="form-control">
                        <?php foreach ($iconOptions as $iconSlug => $iconLabel): ?>
                            <option value="<?= e($iconSlug) ?>" <?= $config['icon'] === $iconSlug ? 'selected' : '' ?>>
                                <?= e($iconLabel . ' (' . $iconSlug . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="csSearchLabel">ข้อความปุ่มค้นหามุมขวา</label>
                    <input type="text" id="csSearchLabel" name="search_label" class="form-control" maxlength="60" value="<?= e($config['search_label']) ?>">
                </div>
                <div class="form-group">
                    <label for="csSearchUrl">ลิงก์ของปุ่มค้นหา</label>
                    <input type="text" id="csSearchUrl" name="search_url" class="form-control" value="<?= e($config['search_url']) ?>">
                </div>
            </div>

            <button type="submit" class="btn btn-primary" style="margin-top:8px;">
                <i data-lucide="save" style="width:16px;height:16px"></i> บันทึกการตั้งค่าแถบ
            </button>
        </form>
    </div>
</div>
</div>

    </div></main>
<script src="<?= e(assetUrl('admin/js/admin.js')) ?>"></script>
<script>
(function () {
    const titleInput = document.getElementById('csItemTitle');
    const subInput = document.getElementById('csItemSubtitle');
    const urlInput = document.getElementById('csItemUrl');
    const targetSelect = document.getElementById('csItemTarget');
    const iconInput = document.getElementById('csItemIconInput');
    const iconGrid = document.getElementById('csIconPickerGrid');
    const presetSelect = document.getElementById('csPresetSelect');
    const toneRadios = document.querySelectorAll('input[name="item_tone"]');

    const draftTitle = document.getElementById('csDraftTitleEl');
    const draftSub = document.getElementById('csDraftSubtitleEl');
    const draftIconBox = document.getElementById('csDraftIconBox');

    const refreshDraftPreview = () => {
        if (draftTitle && titleInput) {
            draftTitle.textContent = titleInput.value.trim() || 'ชื่อปุ่มบริการ';
        }
        if (draftSub && subInput) {
            const sub = subInput.value.trim();
            draftSub.textContent = sub;
            draftSub.hidden = sub === '';
        }
        const checkedTone = document.querySelector('input[name="item_tone"]:checked');
        if (draftIconBox && checkedTone) {
            draftIconBox.style.setProperty('--tile-bg', checkedTone.dataset.bg || '#dbeafe');
            draftIconBox.style.setProperty('--tile-accent', checkedTone.dataset.accent || '#1d4ed8');
        }
        if (draftIconBox && iconInput) {
            const iconName = (iconInput.value.trim().toLowerCase().replace(/[^a-z0-9-]/g, '')) || 'link';
            draftIconBox.innerHTML = '<i data-lucide="' + iconName + '" aria-hidden="true"></i>';
            document.querySelectorAll('form[data-confirm-message]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const msg = form.getAttribute('data-confirm-message') || 'ยืนยันการทำรายการใช่หรือไม่?';
            if (!window.confirm(msg)) {
                event.preventDefault();
            }
        });
    });

    if (window.lucide && typeof window.lucide.createIcons === 'function') {
                window.lucide.createIcons({ root: draftIconBox });
            }
        }
    };

    if (titleInput) titleInput.addEventListener('input', refreshDraftPreview);
    if (subInput) subInput.addEventListener('input', refreshDraftPreview);
    if (iconInput) {
        iconInput.addEventListener('input', () => {
            const current = iconInput.value.trim().toLowerCase();
            if (iconGrid) {
                iconGrid.querySelectorAll('[data-pick-icon]').forEach((btn) => {
                    btn.classList.toggle('is-selected', btn.dataset.pickIcon === current);
                });
            }
            refreshDraftPreview();
        });
    }
    toneRadios.forEach((radio) => radio.addEventListener('change', refreshDraftPreview));

    if (iconGrid && iconInput) {
        iconGrid.addEventListener('click', (event) => {
            const btn = event.target.closest('[data-pick-icon]');
            if (!btn) return;
            const slug = btn.dataset.pickIcon || 'link';
            iconInput.value = slug;
            iconGrid.querySelectorAll('[data-pick-icon]').forEach((b) => {
                b.classList.toggle('is-selected', b === btn);
            });
            refreshDraftPreview();
        });
    }

    if (presetSelect) {
        presetSelect.addEventListener('change', () => {
            const opt = presetSelect.options[presetSelect.selectedIndex];
            if (!opt || !opt.value) return;
            if (urlInput) urlInput.value = opt.value;
            if (titleInput) titleInput.value = opt.dataset.title || '';
            if (subInput) subInput.value = opt.dataset.subtitle || '';
            if (iconInput) {
                iconInput.value = opt.dataset.icon || 'link';
                if (iconGrid) {
                    iconGrid.querySelectorAll('[data-pick-icon]').forEach((b) => {
                        b.classList.toggle('is-selected', b.dataset.pickIcon === iconInput.value);
                    });
                }
            }
            if (opt.dataset.tone) {
                const targetRadio = document.querySelector('input[name="item_tone"][value="' + opt.dataset.tone + '"]');
                if (targetRadio) targetRadio.checked = true;
            }
            if (targetSelect) targetSelect.value = '_self';
            refreshDraftPreview();
        });
    }

    if (urlInput && targetSelect) {
        urlInput.addEventListener('change', () => {
            const v = urlInput.value.trim();
            if (/^https?:\/\//i.test(v)) {
                targetSelect.value = '_blank';
            }
        });
    }

    document.querySelectorAll('form[data-confirm-message]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const msg = form.getAttribute('data-confirm-message') || 'ยืนยันการทำรายการใช่หรือไม่?';
            if (!window.confirm(msg)) {
                event.preventDefault();
            }
        });
    });

    if (window.lucide && typeof window.lucide.createIcons === 'function') {
        window.lucide.createIcons();
    }
})();
</script>
</body></html>
