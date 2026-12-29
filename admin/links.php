<?php
/**
 * Admin - จัดการลิงก์ด่วน
 */
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/favicon_fetcher.php';
requireLogin();

if (!function_exists('sanitizeQuickLinkImageUrl')) {
    function sanitizeQuickLinkImageUrl($url) {
        $url = trim((string)$url);
        if ($url === '' || !preg_match('#^https?://#i', $url)) {
            return '';
        }

        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return '';
        }

        return $url;
    }
}

$adminTitle = 'จัดการลิงก์ด่วน';
$db = getDB();
$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);
$message = $_SESSION['message'] ?? '';
$messageType = $_SESSION['message_type'] ?? 'success';
unset($_SESSION['message'], $_SESSION['message_type']);

$icons = [
    'link', 'mail', 'database', 'calculator', 'wallet', 'book-open', 'folder',
    'file-text', 'globe', 'users', 'settings', 'search', 'home', 'star', 'heart',
    'bell', 'graduation-cap', 'clipboard-list', 'briefcase', 'newspaper'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken((string)($_POST['csrf_token'] ?? ''))) {
        $_SESSION['message'] = 'แบบฟอร์มหมดอายุ กรุณาลองอีกครั้ง';
        $_SESSION['message_type'] = 'danger';
        header('Location: ' . BASE_URL . '/admin/links.php');
        exit;
    }

    if (($_POST['form_action'] ?? '') === 'delete') {
        $deleteId = (int)($_POST['id'] ?? 0);
        if ($deleteId > 0) {
            $db->prepare("DELETE FROM quick_links WHERE id = ?")->execute([$deleteId]);
            $_SESSION['message'] = 'ลบลิงก์เรียบร้อยแล้ว';
            $_SESSION['message_type'] = 'success';
        }
        header('Location: ' . BASE_URL . '/admin/links.php');
        exit;
    }

    $title = trim((string)($_POST['title'] ?? ''));
    $url = normalizeUrlValue($_POST['url'] ?? '');
    $icon = normalizeLucideIconName($_POST['icon'] ?? 'link', 'link');
    $color = normalizeHexColor($_POST['color'] ?? '#3b82f6', '#3b82f6');
    $sort_order = (int)($_POST['sort_order'] ?? 0);
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    $iconType = (($_POST['icon_type'] ?? 'lucide') === 'image') ? 'image' : 'lucide';
    $imageUrl = sanitizeQuickLinkImageUrl($_POST['image_url'] ?? '');

    // Allow administrator to upload a custom Favorite Icon image directly
    if (!empty($_FILES['icon_file']['name'])) {
        $uploadRes = senaSaveUploadedQuickLinkIcon($_FILES['icon_file']);
        if (!empty($uploadRes['success'])) {
            $imageUrl = (string)$uploadRes['path'];
            $iconType = 'image';
        } else {
            $_SESSION['message'] = (string)($uploadRes['message'] ?? 'อัปโหลดรูปไอคอนไม่สำเร็จ');
            $_SESSION['message_type'] = 'danger';
            $redirect = BASE_URL . '/admin/links.php?action=' . ($_POST['form_action'] === 'edit' ? 'edit&id=' . (int)($_POST['id'] ?? 0) : 'add');
            header('Location: ' . $redirect);
            exit;
        }
    }

    if ($iconType === 'image' && $imageUrl === '') {
        $iconType = 'lucide';
    }

    if ($title === '' || $url === '#') {
        $_SESSION['message'] = 'กรุณากรอกชื่อและ URL ให้ครบถ้วน';
        $_SESSION['message_type'] = 'danger';
        $redirect = BASE_URL . '/admin/links.php?action=' . ($_POST['form_action'] === 'edit' ? 'edit&id=' . (int)($_POST['id'] ?? 0) : 'add');
        header('Location: ' . $redirect);
        exit;
    }

    if ($_POST['form_action'] === 'add') {
        $stmt = $db->prepare("
            INSERT INTO quick_links (title, url, icon_type, image_url, icon, color, sort_order, is_active)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$title, $url, $iconType, $imageUrl !== '' ? $imageUrl : null, $icon, $color, $sort_order, $is_active]);
        $_SESSION['message'] = 'เพิ่มลิงก์เรียบร้อยแล้ว';
    } elseif ($_POST['form_action'] === 'edit') {
        $stmt = $db->prepare("
            UPDATE quick_links
            SET title = ?, url = ?, icon_type = ?, image_url = ?, icon = ?, color = ?, sort_order = ?, is_active = ?
            WHERE id = ?
        ");
        $stmt->execute([$title, $url, $iconType, $imageUrl !== '' ? $imageUrl : null, $icon, $color, $sort_order, $is_active, (int)($_POST['id'] ?? 0)]);
        $_SESSION['message'] = 'แก้ไขลิงก์เรียบร้อยแล้ว';
    }

    header('Location: ' . BASE_URL . '/admin/links.php');
    exit;
}

if ($action === 'delete' && $id) {
    $_SESSION['message'] = 'กรุณากดปุ่มลบจากรายการเพื่อยืนยันความปลอดภัย';
    $_SESSION['message_type'] = 'danger';
    header('Location: ' . BASE_URL . '/admin/links.php');
    exit;
}

$item = null;
if ($action === 'edit' && $id) {
    $itemStmt = $db->prepare("SELECT * FROM quick_links WHERE id = ?");
    $itemStmt->execute([$id]);
    $item = $itemStmt->fetch();
}

$items = [];
if ($action === 'list') {
    $items = $db->query("SELECT * FROM quick_links ORDER BY sort_order ASC, id ASC")->fetchAll();
}

$itemIcon = normalizeLucideIconName($item['icon'] ?? 'link', 'link');
if (!in_array($itemIcon, $icons, true)) {
    $itemIcon = 'link';
}

$itemImageUrl = sanitizeQuickLinkImageUrl($item['image_url'] ?? '');
$itemImageSrc = getQuickLinkImageSrc($itemImageUrl);
$itemIconType = (($item['icon_type'] ?? 'lucide') === 'image' && $itemImageUrl !== '') ? 'image' : 'lucide';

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
        <h2>ลิงก์ด่วนทั้งหมด (<?= count($items) ?>)</h2>
        <a href="?action=add" class="btn btn-primary btn-sm">
            <i data-lucide="plus" style="width:16px;height:16px"></i> เพิ่ม
        </a>
    </div>
    <div class="card-body" style="padding:0;overflow-x:auto;">
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width:88px">ลาก</th>
                    <th>ไอคอน</th>
                    <th>ชื่อ</th>
                    <th>URL</th>
                    <th>ลำดับ</th>
                    <th>แสดงผล</th>
                    <th>จัดการ</th>
                </tr>
            </thead>
            <tbody data-sortable-list data-sortable-entity="quick_links" data-sortable-mode="flat">
                <?php foreach ($items as $i => $n): ?>
                    <?php
                    $listImageUrl = sanitizeQuickLinkImageUrl($n['image_url'] ?? '');
                    $listImageSrc = getQuickLinkImageSrc($listImageUrl);
                    $useImageIcon = (($n['icon_type'] ?? 'lucide') === 'image' && $listImageUrl !== '');
                    $listIcon = normalizeLucideIconName($n['icon'] ?? 'link', 'link');
                    ?>
                    <tr data-sortable-id="<?= (int)$n['id'] ?>">
                        <td data-sequence-cell>
                            <span class="drag-handle">
                                <i data-lucide="grip-vertical" style="width:16px;height:16px"></i>
                                <?= $i + 1 ?>
                            </span>
                        </td>
                        <td>
                            <div class="quick-link-icon-badge" style="background:<?= e($n['color']) ?>15;color:<?= e($n['color']) ?>;">
                                <?php if ($useImageIcon): ?>
                                    <img src="<?= e($listImageSrc) ?>" alt="favicon" class="quick-link-favicon" referrerpolicy="no-referrer">
                                <?php else: ?>
                                    <i data-lucide="<?= e($listIcon) ?>" style="width:18px;height:18px"></i>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td><?= e($n['title']) ?></td>
                        <td style="max-width:260px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= e($n['url']) ?></td>
                        <td><?= (int)$n['sort_order'] ?></td>
                        <td>
                            <label class="toggle-switch ajax-status-toggle">
                                <input type="checkbox" data-table="quick_links" data-id="<?= (int)$n['id'] ?>" <?= !empty($n['is_active']) ? 'checked' : '' ?>>
                                <span class="toggle-slider"></span>
                            </label>
                        </td>
                        <td>
                            <div class="actions">
                                <a href="?action=edit&id=<?= (int)$n['id'] ?>" class="btn btn-sm btn-warning"><i data-lucide="edit" style="width:14px;height:14px"></i></a>
                                <form method="POST" style="display:inline-flex;" data-confirm-form="ลบลิงก์นี้ใช่หรือไม่?">
                                    <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
                                    <input type="hidden" name="form_action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-danger" aria-label="ลบลิงก์"><i data-lucide="trash-2" style="width:14px;height:14px"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($items)): ?>
                    <tr><td colspan="7" class="empty-state"><p>ยังไม่มีลิงก์</p></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php else: ?>
<div class="card">
    <div class="card-header">
        <h2><?= $action === 'edit' ? 'แก้ไข' : 'เพิ่ม' ?>ลิงก์</h2>
        <a href="<?= BASE_URL ?>/admin/links.php" class="btn btn-sm btn-outline">
            <i data-lucide="arrow-left" style="width:16px;height:16px"></i> กลับ
        </a>
    </div>
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
            <input type="hidden" name="form_action" value="<?= $action === 'edit' ? 'edit' : 'add' ?>">
            <?php if ($item): ?><input type="hidden" name="id" value="<?= (int)$item['id'] ?>"><?php endif; ?>
            <input type="hidden" name="image_url" id="imageUrlInput" value="<?= e($itemImageUrl) ?>">

            <div class="form-row">
                <div class="form-group">
                    <label>ชื่อ *</label>
                    <input type="text" name="title" class="form-control" value="<?= e($item['title'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>URL *</label>
                    <div class="quick-link-url-wrap">
                        <input type="text" name="url" id="quickLinkUrlInput" class="form-control" value="<?= e($item['url'] ?? '') ?>" required placeholder="https://example.com หรือ /population_stats.php">
                        <button type="button" class="btn btn-outline btn-sm quick-link-fetch-btn" id="fetchFaviconBtn">
                            <i data-lucide="image-down" style="width:14px;height:14px"></i> ดึง Favicon
                        </button>
                    </div>
                    <div class="quick-link-help">กด "ดึง Favicon" เพื่อให้ระบบตรวจสอบไอคอนจากลิงก์นี้อัตโนมัติ</div>
                </div>
            </div>

            <div class="quick-link-icon-source">
                <label>แหล่งไอคอน</label>
                <div class="quick-link-icon-mode">
                    <label>
                        <input type="radio" name="icon_type" value="image" <?= $itemIconType === 'image' ? 'checked' : '' ?>>
                        ใช้ Favorite Icon / รูปไอคอนที่อัปโหลดเอง
                    </label>
                    <label>
                        <input type="radio" name="icon_type" value="lucide" <?= $itemIconType === 'lucide' ? 'checked' : '' ?>>
                        เลือกไอคอนเอง
                    </label>
                </div>

                <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-top:10px;">
                    <label class="btn btn-sm btn-outline" style="margin:0;cursor:pointer;display:inline-flex;align-items:center;gap:6px;">
                        <i data-lucide="upload" style="width:14px;height:14px"></i>
                        <span>อัปโหลดรูปไอคอนเอง</span>
                        <input type="file" name="icon_file" id="iconFileInput" accept=".png,.jpg,.jpeg,.webp,.gif,.ico,.svg,image/*" style="display:none;">
                    </label>
                    <span class="quick-link-help" style="margin:0;">รองรับ PNG, JPG, WEBP, GIF, ICO, SVG (ไม่เกิน 2 MB) หรือกดปุ่ม "ดึง Favicon" ด้านบน</span>
                </div>

                <div class="quick-link-favicon-preview <?= $itemImageUrl !== '' ? '' : 'is-hidden' ?>" id="faviconPreviewWrap">
                    <img src="<?= e($itemImageSrc) ?>" alt="favicon preview" id="faviconPreviewImage" class="quick-link-favicon-preview-image" referrerpolicy="no-referrer">
                    <button type="button" class="btn btn-sm btn-outline" id="clearFaviconBtn">ลบรูปไอคอน</button>
                </div>
                <div class="quick-link-favicon-status" id="faviconStatus"></div>
            </div>

            <div class="form-row">
                <div class="form-group" id="manualIconWrap">
                    <label>ไอคอนสำรอง (เลือกเอง)</label>
                    <select name="icon" class="form-control" id="manualIconSelect">
                        <?php foreach ($icons as $ic): ?>
                            <option value="<?= e($ic) ?>" <?= $itemIcon === $ic ? 'selected' : '' ?>><?= e($ic) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>สี</label>
                    <input type="color" name="color" class="form-control" value="<?= e($item['color'] ?? '#3b82f6') ?>" style="height:44px;">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>ลำดับ</label>
                    <input type="number" name="sort_order" class="form-control" value="<?= e($item['sort_order'] ?? 0) ?>">
                </div>
                <div class="form-group">
                    <div class="toggle-field">
                        <div class="toggle-copy">
                            <strong>แสดงผล</strong>
                            <span>เปิดให้ลิงก์ด่วนนี้แสดงในหน้าเว็บไซต์</span>
                        </div>
                        <label class="toggle-switch">
                            <input type="checkbox" name="is_active" value="1" <?= ($item['is_active'] ?? 1) ? 'checked' : '' ?>>
                            <span class="toggle-slider"></span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><i data-lucide="save" style="width:18px;height:18px"></i> บันทึก</button>
                <a href="<?= BASE_URL ?>/admin/links.php" class="btn btn-outline">ยกเลิก</a>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
    </div></main>
<script src="<?= e(assetUrl('admin/js/admin.js')) ?>"></script>
<script>
(function() {
    const urlInput = document.getElementById('quickLinkUrlInput');
    const fetchButton = document.getElementById('fetchFaviconBtn');
    const imageUrlInput = document.getElementById('imageUrlInput');
    const iconFileInput = document.getElementById('iconFileInput');
    const previewWrap = document.getElementById('faviconPreviewWrap');
    const previewImage = document.getElementById('faviconPreviewImage');
    const statusBox = document.getElementById('faviconStatus');
    const clearButton = document.getElementById('clearFaviconBtn');
    const manualIconWrap = document.getElementById('manualIconWrap');
    const iconTypeRadios = document.querySelectorAll('input[name="icon_type"]');

    if (!iconTypeRadios.length) {
        return;
    }

    let hasUploadedLocalPreview = false;

    const resolveQuickLinkImageSrc = (path) => {
        path = String(path || '').trim();
        if (!path) {
            return '';
        }
        if (/^(https?:)?\/\//i.test(path) || /^(data:|blob:)/i.test(path)) {
            return path;
        }
        const baseUrl = String(window.ADMIN_BASE_URL || '').replace(/\/$/, '');
        return baseUrl + '/' + path.replace(/^\/+/, '');
    };

    const setStatus = (type, message) => {
        if (!statusBox) {
            return;
        }

        statusBox.className = 'quick-link-favicon-status';
        if (!message) {
            statusBox.textContent = '';
            return;
        }

        statusBox.classList.add('is-' + type);
        statusBox.textContent = message;
    };

    const getIconType = () => {
        const checked = document.querySelector('input[name="icon_type"]:checked');
        return checked ? checked.value : 'lucide';
    };

    const updateIconModeUI = () => {
        const mode = getIconType();
        const hasImage = !!(imageUrlInput && imageUrlInput.value) || hasUploadedLocalPreview;

        if (manualIconWrap) {
            manualIconWrap.style.display = mode === 'lucide' ? '' : 'none';
        }

        if (!previewWrap) {
            return;
        }

        if (mode === 'image' && hasImage) {
            previewWrap.classList.remove('is-hidden');
        } else {
            previewWrap.classList.add('is-hidden');
        }
    };

    iconTypeRadios.forEach((radio) => {
        radio.addEventListener('change', () => {
            updateIconModeUI();
            if (radio.checked && radio.value === 'image' && (!imageUrlInput || !imageUrlInput.value) && !hasUploadedLocalPreview && urlInput && urlInput.value.trim() && fetchButton) {
                fetchButton.click();
            }
        });
    });

    if (iconFileInput) {
        iconFileInput.addEventListener('change', () => {
            const file = iconFileInput.files && iconFileInput.files[0];
            if (!file) {
                return;
            }
            if (file.size > 2 * 1024 * 1024) {
                setStatus('error', 'ไฟล์ไอคอนต้องมีขนาดไม่เกิน 2 MB');
                iconFileInput.value = '';
                return;
            }
            const reader = new FileReader();
            reader.onload = (ev) => {
                hasUploadedLocalPreview = true;
                if (previewImage && ev.target && ev.target.result) {
                    previewImage.src = String(ev.target.result);
                }
                const imageMode = document.querySelector('input[name="icon_type"][value="image"]');
                if (imageMode) {
                    imageMode.checked = true;
                }
                updateIconModeUI();
                setStatus('success', 'เลือกไฟล์ไอคอน "' + file.name + '" แล้ว กดปุ่มบันทึกเพื่อใช้งาน');
            };
            reader.readAsDataURL(file);
        });
    }

    if (clearButton) {
        clearButton.addEventListener('click', () => {
            hasUploadedLocalPreview = false;
            if (iconFileInput) {
                iconFileInput.value = '';
            }
            if (imageUrlInput) {
                imageUrlInput.value = '';
            }
            if (previewImage) {
                previewImage.src = '';
            }
            const manualMode = document.querySelector('input[name="icon_type"][value="lucide"]');
            if (manualMode) {
                manualMode.checked = true;
            }
            updateIconModeUI();
            setStatus('warning', 'ลบรูปไอคอนแล้ว สามารถอัปโหลดใหม่ ดึง Favicon หรือเลือกไอคอนเองได้');
        });
    }

    if (fetchButton) {
        fetchButton.addEventListener('click', async () => {
            const rawUrl = (urlInput && urlInput.value || '').trim();
            if (!rawUrl) {
                setStatus('warning', 'กรุณากรอก URL ก่อนดึงไอคอน');
                return;
            }

            fetchButton.disabled = true;
            setStatus('info', 'กำลังค้นหา Favorite Icon จากเว็บไซต์...');

            try {
                const endpoint = (window.ADMIN_BASE_URL || '') + '/admin/api_fetch_favicon.php';
                const body = new URLSearchParams();
                body.set('url', rawUrl);
                if (window.ADMIN_CSRF_TOKEN) {
                    body.set('csrf_token', window.ADMIN_CSRF_TOKEN);
                }
                const response = await fetch(endpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                        'X-CSRF-Token': window.ADMIN_CSRF_TOKEN || ''
                    },
                    body: body.toString()
                });
                const data = await response.json();

                if (data && data.success && data.favicon) {
                    if (imageUrlInput) {
                        imageUrlInput.value = data.favicon;
                    }
                    if (previewImage) {
                        previewImage.src = resolveQuickLinkImageSrc(data.favicon);
                    }
                    const imageMode = document.querySelector('input[name="icon_type"][value="image"]');
                    if (imageMode) {
                        imageMode.checked = true;
                    }
                    updateIconModeUI();
                    setStatus('success', 'พบไอคอนจากเว็บไซต์แล้ว ระบบจะใช้ไอคอนนี้');
                } else {
                    if (imageUrlInput) {
                        imageUrlInput.value = '';
                    }
                    if (previewImage) {
                        previewImage.src = '';
                    }
                    const manualMode = document.querySelector('input[name="icon_type"][value="lucide"]');
                    if (manualMode) {
                        manualMode.checked = true;
                    }
                    updateIconModeUI();
                    setStatus('warning', (data && data.message) ? data.message + ' กรุณาเลือกไอคอนเอง' : 'ไม่พบไอคอนจากเว็บไซต์นี้ กรุณาเลือกไอคอนเอง');
                }
            } catch (error) {
                setStatus('error', 'เกิดข้อผิดพลาดในการเชื่อมต่อ กรุณาลองใหม่อีกครั้ง');
            } finally {
                fetchButton.disabled = false;
            }
        });
    }

    updateIconModeUI();
})();
</script>
<script>lucide.createIcons();</script>
</body></html>
