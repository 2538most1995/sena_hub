<?php
/**
 * Admin - จัดการ Main Content หน้าแรก
 */
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$adminTitle = 'Main Content หน้าแรก';
$db = getDB();
$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);
$pageId = max(0, (int)($_GET['page_id'] ?? $_POST['page_id'] ?? 0));
$managedPage = $pageId > 0 ? getCustomPageById($pageId) : null;
if ($pageId > 0 && !$managedPage) {
    $_SESSION['message'] = 'ไม่พบหน้าที่ต้องการจัดการ Main Content';
    $_SESSION['message_type'] = 'danger';
    header('Location: ' . BASE_URL . '/admin/pages.php');
    exit;
}
$pageQuery = $pageId > 0 ? '&page_id=' . $pageId : '';
$pageQueryPrefix = $pageId > 0 ? '?page_id=' . $pageId : '';
$managedPageTitle = $pageId > 0 ? (string)$managedPage['title'] : 'หน้าแรก';
$managedPageUrl = $pageId > 0 ? BASE_URL . '/page.php?slug=' . rawurlencode((string)$managedPage['slug']) : BASE_URL . '/';
$adminTitle = 'Main Content: ' . $managedPageTitle;
$message = $_SESSION['message'] ?? '';
$messageType = $_SESSION['message_type'] ?? 'success';
unset($_SESSION['message'], $_SESSION['message_type']);

$typeOptions = getHomepageSectionTypeOptions();
if ($pageId > 0) {
    unset($typeOptions['preset']);
}
$presetOptions = getHomepagePresetOptions();
$layoutOptions = getHomepageSectionLayoutOptions();
$backgroundOptions = getHomepageSectionBackgroundOptions();
$paddingOptions = getHomepageSectionPaddingOptions();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken((string)($_POST['csrf_token'] ?? ''))) {
        $_SESSION['message'] = 'แบบฟอร์มหมดอายุ กรุณาลองอีกครั้ง';
        $_SESSION['message_type'] = 'danger';
        header('Location: ' . BASE_URL . '/admin/homepage_sections.php' . $pageQueryPrefix);
        exit;
    }

    $formAction = $_POST['form_action'] ?? 'add';
    if ($formAction === 'delete') {
        $deleteId = (int)($_POST['id'] ?? 0);
        if ($deleteId > 0) {
            $deleted = getHomepageSectionById($deleteId);
            if ($deleted && $pageId === 0 && !empty($deleted['page_id'])) {
                $pageId = (int)$deleted['page_id'];
                $pageQueryPrefix = '?page_id=' . $pageId;
            }
            $db->prepare("DELETE FROM homepage_sections WHERE id = ?")->execute([$deleteId]);
            $_SESSION['message'] = 'ลบส่วน Main Content เรียบร้อยแล้ว';
            $_SESSION['message_type'] = 'success';
        }
        header('Location: ' . BASE_URL . '/admin/homepage_sections.php' . $pageQueryPrefix);
        exit;
    }
    $sectionType = normalizeHomepageSectionType($_POST['section_type'] ?? 'content');
    if ($pageId > 0 && $sectionType === 'preset') {
        $sectionType = 'content';
    }
    $presetKey = $sectionType === 'preset' ? normalizeHomepagePresetKey($_POST['preset_key'] ?? '') : null;
    $title = mb_substr(trim((string)($_POST['title'] ?? '')), 0, 255);
    $subtitle = mb_substr(trim((string)($_POST['subtitle'] ?? '')), 0, 500);
    $icon = normalizeLucideIconName($_POST['icon'] ?? 'layout-template', 'layout-template');
    $content = sanitizeRichContent($_POST['content'] ?? '');
    $embedsJson = buildHomepageEmbedsJsonFromPost($_POST);
    $embedItems = decodeHomepageEmbeds($embedsJson);
    $embedUrl = $embedItems[0]['url'] ?? '';
    $embedCode = $embedItems[0]['code'] ?? '';
    $cardsJson = buildHomepageCardsJsonFromPost($_POST);
    $layout = normalizeHomepageLayout($_POST['layout'] ?? 'default');
    $backgroundStyle = normalizeHomepageBackgroundStyle($_POST['background_style'] ?? 'plain');
    $accentColor = normalizeHexColor($_POST['accent_color'] ?? '#0d47a1', '#0d47a1');
    $paddingSize = normalizeHomepagePaddingSize($_POST['padding_size'] ?? 'normal');
    $showHeader = isset($_POST['show_header']) ? 1 : 0;
    $sortOrder = (int)($_POST['sort_order'] ?? 0);
    $isActive = isset($_POST['is_active']) ? 1 : 0;

    if ($sectionType === 'preset' && $presetKey === '') {
        $_SESSION['message'] = 'กรุณาเลือกส่วนมาตรฐานของระบบ';
        $_SESSION['message_type'] = 'danger';
        $redirect = $formAction === 'edit'
            ? BASE_URL . '/admin/homepage_sections.php?action=edit&id=' . (int)($_POST['id'] ?? 0) . $pageQuery
            : BASE_URL . '/admin/homepage_sections.php?action=add' . $pageQuery;
        header('Location: ' . $redirect);
        exit;
    }

    if ($sectionType === 'embed') {
        $content = $embedCode;
    } elseif ($sectionType !== 'content') {
        $content = '';
    }

    if ($sectionType !== 'embed') {
        $embedUrl = '';
        $embedsJson = json_encode([], JSON_UNESCAPED_UNICODE);
    }

    if ($sectionType !== 'cards') {
        $cardsJson = json_encode([], JSON_UNESCAPED_UNICODE);
    }

    if ($title === '') {
        $title = $sectionType === 'preset'
            ? ($presetOptions[$presetKey] ?? 'ส่วนหน้าแรก')
            : 'ส่วนเนื้อหาใหม่';
    }

    if ($formAction === 'add') {
        $stmt = $db->prepare("
            INSERT INTO homepage_sections (
                page_id, section_type, preset_key, title, subtitle, icon, content, embed_url, embeds_json, cards_json,
                layout, background_style, accent_color, padding_size, show_header, sort_order, is_active
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $pageId > 0 ? $pageId : null, $sectionType, $presetKey, $title, $subtitle, $icon, $content, $embedUrl, $embedsJson, $cardsJson,
            $layout, $backgroundStyle, $accentColor, $paddingSize, $showHeader, $sortOrder, $isActive,
        ]);
        $_SESSION['message'] = 'เพิ่มส่วน Main Content เรียบร้อยแล้ว';
    } elseif ($formAction === 'edit') {
        $stmt = $db->prepare("
            UPDATE homepage_sections
            SET section_type = ?, preset_key = ?, title = ?, subtitle = ?, icon = ?, content = ?,
                embed_url = ?, embeds_json = ?, cards_json = ?, layout = ?, background_style = ?, accent_color = ?,
                padding_size = ?, show_header = ?, sort_order = ?, is_active = ?
            WHERE id = ?
        ");
        $stmt->execute([
            $sectionType, $presetKey, $title, $subtitle, $icon, $content, $embedUrl, $embedsJson, $cardsJson,
            $layout, $backgroundStyle, $accentColor, $paddingSize, $showHeader, $sortOrder, $isActive,
            (int)($_POST['id'] ?? 0),
        ]);
        $_SESSION['message'] = 'แก้ไขส่วน Main Content เรียบร้อยแล้ว';
    }

    $_SESSION['message_type'] = 'success';
    header('Location: ' . BASE_URL . '/admin/homepage_sections.php' . $pageQueryPrefix);
    exit;
}

if ($action === 'delete' && $id) {
    $_SESSION['message'] = 'กรุณากดปุ่มลบจากรายการเพื่อยืนยันความปลอดภัย';
    $_SESSION['message_type'] = 'danger';
    header('Location: ' . BASE_URL . '/admin/homepage_sections.php' . $pageQueryPrefix);
    exit;
}

$item = null;
if ($action === 'edit' && $id) {
    $item = getHomepageSectionById($id);
    if (!$item) {
        $_SESSION['message'] = 'ไม่พบส่วน Main Content ที่ต้องการแก้ไข';
        $_SESSION['message_type'] = 'danger';
        header('Location: ' . BASE_URL . '/admin/homepage_sections.php');
        exit;
    }
    if ($pageId === 0 && !empty($item['page_id'])) {
        $pageId = (int)$item['page_id'];
        $managedPage = getCustomPageById($pageId);
        $pageQuery = '&page_id=' . $pageId;
        $pageQueryPrefix = '?page_id=' . $pageId;
        $managedPageTitle = $managedPage ? (string)$managedPage['title'] : 'หน้ากำหนดเอง';
        $managedPageUrl = $managedPage ? BASE_URL . '/page.php?slug=' . rawurlencode((string)$managedPage['slug']) : BASE_URL . '/';
    }
}

if ($pageId > 0) {
    unset($typeOptions['preset']);
}
$adminTitle = 'Main Content: ' . $managedPageTitle;

$items = [];
if ($action === 'list') {
    $items = getHomepageSections(true, $pageId > 0 ? $pageId : null);
}

$itemType = normalizeHomepageSectionType($item['section_type'] ?? 'content');
$itemEmbeds = decodeHomepageEmbeds($item['embeds_json'] ?? '[]', $item['embed_url'] ?? '', $itemType === 'embed' ? ($item['content'] ?? '') : '');
if (empty($itemEmbeds)) {
    $itemEmbeds = [
        ['title' => '', 'url' => '', 'code' => '', 'width' => 0, 'x' => 0, 'y' => 0, 'height' => 0],
        ['title' => '', 'url' => '', 'code' => '', 'width' => 0, 'x' => 0, 'y' => 0, 'height' => 0],
        ['title' => '', 'url' => '', 'code' => '', 'width' => 0, 'x' => 0, 'y' => 0, 'height' => 0],
    ];
}
$itemCards = decodeHomepageCards($item['cards_json'] ?? '[]');
if (empty($itemCards)) {
    $itemCards = [
        ['title' => '', 'text' => '', 'icon' => 'info', 'link' => '', 'button' => '', 'color' => '#0d47a1', 'width' => 0, 'x' => 0, 'y' => 0, 'height' => 0],
        ['title' => '', 'text' => '', 'icon' => 'sparkles', 'link' => '', 'button' => '', 'color' => '#0891b2', 'width' => 0, 'x' => 0, 'y' => 0, 'height' => 0],
        ['title' => '', 'text' => '', 'icon' => 'book-open', 'link' => '', 'button' => '', 'color' => '#d97706', 'width' => 0, 'x' => 0, 'y' => 0, 'height' => 0],
    ];
}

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
        <div>
            <h2>Main Content: <?= e($managedPageTitle) ?> (<?= count($items) ?>)</h2>
            <p style="color:var(--admin-text-muted);font-size:0.9rem;margin-top:4px;">ลากแถวเพื่อเรียงตำแหน่ง เปิด/ปิดส่วน และเพิ่มเนื้อหา การ์ด หรือ Embed ได้จากหน้านี้</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="<?= e($managedPageUrl) ?>" class="btn btn-outline btn-sm" target="_blank"><i data-lucide="external-link" style="width:16px;height:16px"></i> ดูหน้าเว็บ</a>
            <a href="?action=add<?= e($pageQuery) ?>" class="btn btn-primary btn-sm"><i data-lucide="plus" style="width:16px;height:16px"></i> เพิ่มส่วนใหม่</a>
        </div>
    </div>
    <div class="card-body" style="padding:0;overflow-x:auto;">
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width:88px">ลาก</th>
                    <th>ชื่อส่วน</th>
                    <th>ประเภท</th>
                    <th>รูปแบบ</th>
                    <th>ลำดับ</th>
                    <th>แสดงผล</th>
                    <th>จัดการ</th>
                </tr>
            </thead>
            <tbody data-sortable-list data-sortable-entity="homepage_sections" data-sortable-mode="flat">
                <?php foreach ($items as $i => $section): ?>
                    <?php
                    $sectionType = normalizeHomepageSectionType($section['section_type'] ?? '');
                    $presetKey = (string)($section['preset_key'] ?? '');
                    ?>
                    <tr data-sortable-id="<?= (int)$section['id'] ?>">
                        <td data-sequence-cell>
                            <span class="drag-handle">
                                <i data-lucide="grip-vertical" style="width:16px;height:16px"></i>
                                <?= $i + 1 ?>
                            </span>
                        </td>
                        <td>
                            <div style="display:flex;align-items:center;gap:10px;">
                                <span class="homepage-section-admin-icon" style="--section-color:<?= e(normalizeHexColor($section['accent_color'] ?? '#0d47a1')) ?>;">
                                    <i data-lucide="<?= e(normalizeLucideIconName($section['icon'] ?? 'layout-template', 'layout-template')) ?>" style="width:16px;height:16px"></i>
                                </span>
                                <div>
                                    <strong><?= e($section['title'] ?? '-') ?></strong>
                                    <?php if (!empty($section['subtitle'])): ?><div style="color:var(--admin-text-muted);font-size:0.82rem;"><?= e(truncateText($section['subtitle'], 80)) ?></div><?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge badge-info"><?= e($typeOptions[$sectionType] ?? $sectionType) ?></span>
                            <?php if ($presetKey !== ''): ?><div style="font-size:0.8rem;color:var(--admin-text-muted);margin-top:4px;"><?= e($presetOptions[$presetKey] ?? $presetKey) ?></div><?php endif; ?>
                        </td>
                        <td>
                            <?= e($layoutOptions[$section['layout'] ?? 'default'] ?? '-') ?><br>
                            <span style="color:var(--admin-text-muted);font-size:0.8rem;"><?= e($backgroundOptions[$section['background_style'] ?? 'plain'] ?? '-') ?> / <?= e($paddingOptions[$section['padding_size'] ?? 'normal'] ?? '-') ?></span>
                        </td>
                        <td><?= (int)$section['sort_order'] ?></td>
                        <td>
                            <label class="toggle-switch ajax-status-toggle">
                                <input type="checkbox" data-table="homepage_sections" data-id="<?= (int)$section['id'] ?>" <?= !empty($section['is_active']) ? 'checked' : '' ?>>
                                <span class="toggle-slider"></span>
                            </label>
                        </td>
                        <td>
                            <div class="actions">
                                <a href="?action=edit&id=<?= (int)$section['id'] ?><?= e($pageQuery) ?>" class="btn btn-sm btn-warning"><i data-lucide="edit" style="width:14px;height:14px"></i></a>
                                <form method="POST" style="display:inline-flex;" data-confirm-form="ลบส่วนนี้?">
                                    <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
                                    <input type="hidden" name="form_action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$section['id'] ?>">
                                    <input type="hidden" name="page_id" value="<?= (int)$pageId ?>">
                                    <button type="submit" class="btn btn-sm btn-danger" aria-label="ลบส่วน"><i data-lucide="trash-2" style="width:14px;height:14px"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($items)): ?><tr><td colspan="7" class="empty-state"><p>ยังไม่มีส่วน Main Content</p></td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php else: ?>
<div class="card">
    <div class="card-header">
        <h2><?= $action === 'edit' ? 'แก้ไข' : 'เพิ่ม' ?>ส่วน Main Content: <?= e($managedPageTitle) ?></h2>
        <a href="<?= BASE_URL ?>/admin/homepage_sections.php<?= e($pageQueryPrefix) ?>" class="btn btn-sm btn-outline"><i data-lucide="arrow-left" style="width:16px;height:16px"></i> กลับ</a>
    </div>
    <div class="card-body">
        <form method="POST" id="homepageSectionForm">
            <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
            <input type="hidden" name="form_action" value="<?= $action === 'edit' ? 'edit' : 'add' ?>">
            <input type="hidden" name="page_id" value="<?= (int)$pageId ?>">
            <?php if ($item): ?><input type="hidden" name="id" value="<?= (int)$item['id'] ?>"><?php endif; ?>

            <div class="form-row">
                <div class="form-group">
                    <label>ประเภทส่วน *</label>
                    <select name="section_type" id="sectionTypeSelect" class="form-control">
                        <?php foreach ($typeOptions as $value => $label): ?>
                            <option value="<?= e($value) ?>" <?= $itemType === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group homepage-section-field" data-section-field="preset">
                    <label>ส่วนมาตรฐาน</label>
                    <select name="preset_key" class="form-control">
                        <option value="">-- เลือก --</option>
                        <?php foreach ($presetOptions as $value => $label): ?>
                            <option value="<?= e($value) ?>" <?= ($item['preset_key'] ?? '') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group"><label>หัวข้อ</label><input type="text" name="title" class="form-control" value="<?= e($item['title'] ?? '') ?>"></div>
                <div class="form-group"><label>คำอธิบายใต้หัวข้อ</label><input type="text" name="subtitle" class="form-control" value="<?= e($item['subtitle'] ?? '') ?>"></div>
            </div>

            <div class="form-row">
                <div class="form-group"><label>Lucide icon</label><input type="text" name="icon" class="form-control" value="<?= e($item['icon'] ?? 'layout-template') ?>" placeholder="เช่น megaphone, calendar, info"></div>
                <div class="form-group"><label>สีหลัก</label><input type="color" name="accent_color" class="form-control" value="<?= e(normalizeHexColor($item['accent_color'] ?? '#0d47a1', '#0d47a1')) ?>"></div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>พื้นหลัง</label>
                    <select name="background_style" class="form-control">
                        <?php foreach ($backgroundOptions as $value => $label): ?>
                            <option value="<?= e($value) ?>" <?= ($item['background_style'] ?? 'plain') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>ระยะห่าง</label>
                    <select name="padding_size" class="form-control">
                        <?php foreach ($paddingOptions as $value => $label): ?>
                            <option value="<?= e($value) ?>" <?= ($item['padding_size'] ?? 'normal') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>เลย์เอาต์การ์ด / Embed</label>
                    <select name="layout" class="form-control">
                        <?php foreach ($layoutOptions as $value => $label): ?>
                            <option value="<?= e($value) ?>" <?= ($item['layout'] ?? 'default') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label>ลำดับ</label><input type="number" name="sort_order" class="form-control" value="<?= e((string)($item['sort_order'] ?? 0)) ?>"></div>
            </div>

            <div class="homepage-section-field" data-section-field="content">
                <div class="form-group">
                    <label>เนื้อหา</label>
                    <textarea name="content" class="form-control rich-editor" rows="10"><?= e($itemType === 'content' ? ($item['content'] ?? '') : '') ?></textarea>
                    <small style="display:block;margin-top:8px;color:var(--admin-text-muted);">รองรับหัวข้อ รายการ ตาราง รูปภาพ และ iframe จากโดเมนที่อนุญาต</small>
                </div>
            </div>

            <div class="homepage-section-field" data-section-field="embed">
                <div class="form-group">
                    <label>Embed / วิดีโอ</label>
                    <div id="homepageEmbedsList" class="homepage-card-editor-list">
                        <?php foreach ($itemEmbeds as $embed): ?>
                            <div class="homepage-card-editor homepage-embed-editor">
                                <div class="form-group"><label>หัวข้อ Embed</label><textarea name="embed_title[]" class="form-control" rows="2" placeholder="เช่น วิดีโอแนะนำหลักสูตร"><?= e($embed['title'] ?? '') ?></textarea><?= renderAdminFontSizeControl('embed_title_font_size[]', $embed['title_font_size'] ?? 16, 16, 12, 34, '[name="embed_title[]"]', '.homepage-embed-editor') ?></div>
                                <div class="form-group"><label>Embed URL</label><input type="text" name="embed_url[]" class="form-control" value="<?= e($embed['url'] ?? '') ?>" placeholder="เช่น YouTube embed URL, Google Calendar, Google Maps"></div>
                                <div class="form-group"><label>หรือวาง iframe code</label><textarea name="embed_code[]" class="form-control" rows="5"><?= e($embed['code'] ?? '') ?></textarea></div>
                                <input type="hidden" name="embed_width[]" class="homepage-item-width-input" value="<?= e((string)normalizeHomepageItemWidth($embed['width'] ?? 0)) ?>">
                                <input type="hidden" name="embed_x[]" class="homepage-item-x-input" value="<?= e((string)normalizeHomepageItemPosition($embed['x'] ?? 0)) ?>">
                                <input type="hidden" name="embed_y[]" class="homepage-item-y-input" value="<?= e((string)normalizeHomepageItemOffset($embed['y'] ?? 0)) ?>">
                                <input type="hidden" name="embed_height[]" class="homepage-item-height-input" value="<?= e((string)normalizeHomepageItemHeight($embed['height'] ?? 0)) ?>">
                                <button type="button" class="btn btn-sm btn-outline homepage-remove-embed"><i data-lucide="trash-2" style="width:14px;height:14px"></i> ลบ Embed นี้</button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="btn btn-outline btn-sm" id="addHomepageEmbed"><i data-lucide="plus" style="width:14px;height:14px"></i> เพิ่ม Embed / วิดีโอ</button>
                    <small style="display:block;margin-top:8px;color:var(--admin-text-muted);">ถ้าต้องการ 3 วิดีโอในแถวเดียว ให้เพิ่ม Embed 3 รายการ แล้วเลือกเลย์เอาต์ 3 คอลัมน์</small>
                </div>
            </div>

            <div class="homepage-section-field" data-section-field="cards">
                <div class="form-group">
                    <label>การ์ดข้อมูล</label>
                    <div id="homepageCardsList" class="homepage-card-editor-list">
                        <?php foreach ($itemCards as $card): ?>
                            <div class="homepage-card-editor">
                                <div class="form-row">
                                    <div class="form-group"><label>หัวข้อการ์ด</label><textarea name="card_title[]" class="form-control" rows="2" placeholder="กด Enter เพื่อขึ้นบรรทัดใหม่ได้"><?= e($card['title'] ?? '') ?></textarea><?= renderAdminFontSizeControl('card_title_font_size[]', $card['title_font_size'] ?? 17, 17, 12, 34, '[name="card_title[]"]', '.homepage-card-editor') ?></div>
                                    <div class="form-group"><label>Icon</label><input type="text" name="card_icon[]" class="form-control" value="<?= e($card['icon'] ?? 'info') ?>"></div>
                                    <div class="form-group"><label>สี</label><input type="color" name="card_color[]" class="form-control" value="<?= e(normalizeHexColor($card['color'] ?? '#0d47a1', '#0d47a1')) ?>"></div>
                                </div>
                                <div class="form-group"><label>รายละเอียด</label><textarea name="card_text[]" class="form-control" rows="3"><?= e($card['text'] ?? '') ?></textarea><?= renderAdminFontSizeControl('card_text_font_size[]', $card['text_font_size'] ?? 15, 15, 12, 28, '[name="card_text[]"]', '.homepage-card-editor') ?></div>
                                <div class="form-row">
                                    <div class="form-group"><label>ลิงก์</label><input type="text" name="card_link[]" class="form-control" value="<?= e($card['link'] ?? '') ?>" placeholder="/about.php หรือ https://..."></div>
                                    <div class="form-group"><label>ข้อความปุ่ม</label><input type="text" name="card_button[]" class="form-control" value="<?= e($card['button'] ?? '') ?>" placeholder="ดูเพิ่มเติม"></div>
                                </div>
                                <input type="hidden" name="card_width[]" class="homepage-item-width-input" value="<?= e((string)normalizeHomepageItemWidth($card['width'] ?? 0)) ?>">
                                <input type="hidden" name="card_x[]" class="homepage-item-x-input" value="<?= e((string)normalizeHomepageItemPosition($card['x'] ?? 0)) ?>">
                                <input type="hidden" name="card_y[]" class="homepage-item-y-input" value="<?= e((string)normalizeHomepageItemOffset($card['y'] ?? 0)) ?>">
                                <input type="hidden" name="card_height[]" class="homepage-item-height-input" value="<?= e((string)normalizeHomepageItemHeight($card['height'] ?? 0)) ?>">
                                <button type="button" class="btn btn-sm btn-outline homepage-remove-card"><i data-lucide="trash-2" style="width:14px;height:14px"></i> ลบการ์ดนี้</button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="btn btn-outline btn-sm" id="addHomepageCard"><i data-lucide="plus" style="width:14px;height:14px"></i> เพิ่มการ์ด</button>
                </div>
            </div>

            <div class="toggle-grid">
                <div class="toggle-field">
                    <div class="toggle-copy"><strong>แสดงหัวข้อ section</strong><span>ปิดได้ถ้าต้องการวาง embed หรือเนื้อหาแบบเต็มพื้นที่</span></div>
                    <label class="toggle-switch"><input type="checkbox" name="show_header" value="1" <?= ($item['show_header'] ?? 1) ? 'checked' : '' ?>><span class="toggle-slider"></span></label>
                </div>
                <div class="toggle-field">
                                    <div class="toggle-copy"><strong>เผยแพร่</strong><span>แสดงส่วนนี้ใน Main Content ของ <?= e($managedPageTitle) ?></span></div>
                    <label class="toggle-switch"><input type="checkbox" name="is_active" value="1" <?= ($item['is_active'] ?? 1) ? 'checked' : '' ?>><span class="toggle-slider"></span></label>
                </div>
            </div>

            <div class="form-actions">
                <button type="button" class="btn btn-outline" id="homepagePreviewButton"><i data-lucide="eye" style="width:18px;height:18px"></i> พรีวิวก่อนบันทึก</button>
                <button type="button" class="btn btn-outline" id="homepageResetLayoutButton"><i data-lucide="rotate-ccw" style="width:18px;height:18px"></i> ล้างตำแหน่ง/ขนาด</button>
                <button type="submit" class="btn btn-primary"><i data-lucide="save" style="width:18px;height:18px"></i> บันทึก</button>
                <a href="<?= BASE_URL ?>/admin/homepage_sections.php<?= e($pageQueryPrefix) ?>" class="btn btn-outline">ยกเลิก</a>
            </div>
        </form>
    </div>
</div>

<template id="homepageCardTemplate">
    <div class="homepage-card-editor">
        <div class="form-row">
            <div class="form-group"><label>หัวข้อการ์ด</label><textarea name="card_title[]" class="form-control" rows="2" placeholder="กด Enter เพื่อขึ้นบรรทัดใหม่ได้"></textarea><?= renderAdminFontSizeControl('card_title_font_size[]', 17, 17, 12, 34, '[name="card_title[]"]', '.homepage-card-editor') ?></div>
            <div class="form-group"><label>Icon</label><input type="text" name="card_icon[]" class="form-control" value="info"></div>
            <div class="form-group"><label>สี</label><input type="color" name="card_color[]" class="form-control" value="#0d47a1"></div>
        </div>
        <div class="form-group"><label>รายละเอียด</label><textarea name="card_text[]" class="form-control" rows="3"></textarea><?= renderAdminFontSizeControl('card_text_font_size[]', 15, 15, 12, 28, '[name="card_text[]"]', '.homepage-card-editor') ?></div>
        <div class="form-row">
            <div class="form-group"><label>ลิงก์</label><input type="text" name="card_link[]" class="form-control" placeholder="/about.php หรือ https://..."></div>
            <div class="form-group"><label>ข้อความปุ่ม</label><input type="text" name="card_button[]" class="form-control" placeholder="ดูเพิ่มเติม"></div>
        </div>
        <input type="hidden" name="card_width[]" class="homepage-item-width-input" value="0">
        <input type="hidden" name="card_x[]" class="homepage-item-x-input" value="0">
        <input type="hidden" name="card_y[]" class="homepage-item-y-input" value="0">
        <input type="hidden" name="card_height[]" class="homepage-item-height-input" value="0">
        <button type="button" class="btn btn-sm btn-outline homepage-remove-card"><i data-lucide="trash-2" style="width:14px;height:14px"></i> ลบการ์ดนี้</button>
    </div>
</template>

<template id="homepageEmbedTemplate">
    <div class="homepage-card-editor homepage-embed-editor">
        <div class="form-group"><label>หัวข้อ Embed</label><textarea name="embed_title[]" class="form-control" rows="2" placeholder="เช่น วิดีโอแนะนำหลักสูตร"></textarea><?= renderAdminFontSizeControl('embed_title_font_size[]', 16, 16, 12, 34, '[name="embed_title[]"]', '.homepage-embed-editor') ?></div>
        <div class="form-group"><label>Embed URL</label><input type="text" name="embed_url[]" class="form-control" placeholder="เช่น YouTube embed URL, Google Calendar, Google Maps"></div>
        <div class="form-group"><label>หรือวาง iframe code</label><textarea name="embed_code[]" class="form-control" rows="5"></textarea></div>
        <input type="hidden" name="embed_width[]" class="homepage-item-width-input" value="0">
        <input type="hidden" name="embed_x[]" class="homepage-item-x-input" value="0">
        <input type="hidden" name="embed_y[]" class="homepage-item-y-input" value="0">
        <input type="hidden" name="embed_height[]" class="homepage-item-height-input" value="0">
        <button type="button" class="btn btn-sm btn-outline homepage-remove-embed"><i data-lucide="trash-2" style="width:14px;height:14px"></i> ลบ Embed นี้</button>
    </div>
</template>

<div class="homepage-preview-modal" id="homepagePreviewModal" aria-hidden="true">
    <div class="homepage-preview-dialog" role="dialog" aria-modal="true" aria-labelledby="homepagePreviewTitle">
        <div class="homepage-preview-toolbar">
            <div>
                <h3 id="homepagePreviewTitle">พรีวิว Main Content</h3>
                <p>ลากตัวชิ้นเพื่อย้ายตำแหน่ง ลากขอบขวาเพื่อปรับความกว้าง และลากขอบล่างเพื่อปรับความสูง</p>
            </div>
            <button type="button" class="btn btn-outline btn-sm" id="homepagePreviewClose"><i data-lucide="x" style="width:16px;height:16px"></i> ปิด</button>
        </div>
        <div class="homepage-preview-canvas" id="homepagePreviewCanvas"></div>
    </div>
</div>
<?php endif; ?>
    </div></main>
<script src="<?= e(assetUrl('admin/js/admin.js')) ?>"></script>
<script>
(function() {
    const typeSelect = document.getElementById('sectionTypeSelect');
    const fields = document.querySelectorAll('[data-section-field]');

    const syncFields = () => {
        const type = typeSelect ? typeSelect.value : 'content';
        fields.forEach((field) => {
            field.style.display = field.dataset.sectionField === type ? '' : 'none';
        });
    };

    if (typeSelect) {
        typeSelect.addEventListener('change', syncFields);
        syncFields();
    }

    const bindRemoveButtons = (selector, itemSelector, emptyColor) => {
        document.querySelectorAll(selector).forEach((button) => {
            if (button.dataset.bound === '1') {
                return;
            }
            button.dataset.bound = '1';
            button.addEventListener('click', () => {
                const item = button.closest(itemSelector);
                const group = item ? item.parentElement : null;
                const items = group ? group.querySelectorAll(itemSelector) : document.querySelectorAll(itemSelector);
                if (items.length <= 1) {
                    if (item) {
                        item.querySelectorAll('input, textarea').forEach((input) => input.value = input.type === 'color' ? emptyColor : '');
                    }
                    return;
                }
                item?.remove();
            });
        });
    };

    const bindAddButton = (buttonId, listId, templateId) => {
        const button = document.getElementById(buttonId);
        const list = document.getElementById(listId);
        const template = document.getElementById(templateId);
        if (!button || !list || !template) {
            return;
        }
        button.addEventListener('click', () => {
            list.appendChild(template.content.cloneNode(true));
            bindRemoveButtons('.homepage-remove-card', '.homepage-card-editor:not(.homepage-embed-editor)', '#0d47a1');
            bindRemoveButtons('.homepage-remove-embed', '.homepage-embed-editor', '');
            if (typeof initAutoEditorFontSizeControls === 'function') {
                initAutoEditorFontSizeControls(list);
            }
            if (typeof initFontSizeControls === 'function') {
                initFontSizeControls(list);
            }
            if (window.lucide && typeof window.lucide.createIcons === 'function') {
                window.lucide.createIcons();
            }
        });
    };

    const previewButton = document.getElementById('homepagePreviewButton');
    const resetLayoutButton = document.getElementById('homepageResetLayoutButton');
    const previewModal = document.getElementById('homepagePreviewModal');
    const previewClose = document.getElementById('homepagePreviewClose');
    const previewCanvas = document.getElementById('homepagePreviewCanvas');

    const escapeHtml = (value) => String(value || '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');

    const getTinyContent = (textarea) => {
        if (!textarea) {
            return '';
        }
        if (window.tinymce) {
            const editor = textarea.id
                ? window.tinymce.get(textarea.id)
                : window.tinymce.get().find((instance) => instance.getElement && instance.getElement() === textarea);
            if (editor) {
                return editor.getContent();
            }
        }
        return textarea.value || '';
    };

    const layoutDefaultWidth = (layout) => {
        if (layout === 'one') return 100;
        if (layout === 'two') return 50;
        return 33;
    };

    const itemBasis = (width) => Math.max(20, Math.min(100, parseInt(width || 0, 10) || 33));
    const fontSizeValue = (size, fallback, min = 10, max = 40) => Math.max(min, Math.min(max, parseInt(size || 0, 10) || fallback));

    const collectCards = () => Array.from(document.querySelectorAll('#homepageCardsList .homepage-card-editor:not(.homepage-embed-editor)')).map((card, index) => ({
        index,
        title: card.querySelector('[name="card_title[]"]')?.value || '',
        text: card.querySelector('[name="card_text[]"]')?.value || '',
        icon: card.querySelector('[name="card_icon[]"]')?.value || 'info',
        color: card.querySelector('[name="card_color[]"]')?.value || '#0d47a1',
        link: card.querySelector('[name="card_link[]"]')?.value || '',
        button: card.querySelector('[name="card_button[]"]')?.value || '',
        titleFontSize: fontSizeValue(card.querySelector('[name="card_title_font_size[]"]')?.value, 17, 12, 34),
        textFontSize: fontSizeValue(card.querySelector('[name="card_text_font_size[]"]')?.value, 15, 12, 28),
        widthInput: card.querySelector('[name="card_width[]"]'),
        xInput: card.querySelector('[name="card_x[]"]'),
        yInput: card.querySelector('[name="card_y[]"]'),
        heightInput: card.querySelector('[name="card_height[]"]'),
    })).filter(card => card.title.trim() || card.text.trim());

    const collectEmbeds = () => Array.from(document.querySelectorAll('#homepageEmbedsList .homepage-embed-editor')).map((embed, index) => ({
        index,
        title: embed.querySelector('[name="embed_title[]"]')?.value || '',
        url: embed.querySelector('[name="embed_url[]"]')?.value || '',
        code: embed.querySelector('[name="embed_code[]"]')?.value || '',
        titleFontSize: fontSizeValue(embed.querySelector('[name="embed_title_font_size[]"]')?.value, 16, 12, 34),
        widthInput: embed.querySelector('[name="embed_width[]"]'),
        xInput: embed.querySelector('[name="embed_x[]"]'),
        yInput: embed.querySelector('[name="embed_y[]"]'),
        heightInput: embed.querySelector('[name="embed_height[]"]'),
    })).filter(embed => embed.url.trim() || embed.code.trim());

    const itemHeight = (height, fallback) => Math.max(120, Math.min(1400, parseInt(height || 0, 10) || fallback));
    const itemPosition = (value) => Math.max(0, Math.min(100, parseFloat(value || 0) || 0));
    const itemOffset = (value) => Math.max(0, Math.min(4000, parseInt(value || 0, 10) || 0));
    const hasStoredHeight = (value) => (parseInt(value || 0, 10) || 0) > 0;

    const autoPlaceItems = (items, defaultWidth, defaultHeight) => {
        const explicitBottom = items.reduce((max, item) => {
            const hasExplicit = itemPosition(item.xInput?.value) > 0 || itemOffset(item.yInput?.value) > 0 || hasStoredHeight(item.heightInput?.value);
            if (!hasExplicit) {
                return max;
            }
            return Math.max(max, itemOffset(item.yInput?.value) + itemHeight(item.heightInput?.value, defaultHeight) + 28);
        }, 0);
        let x = 0;
        let y = explicitBottom;
        let rowHeight = 0;

        return items.map((item) => {
            const width = itemBasis(item.widthInput?.value || defaultWidth);
            const height = itemHeight(item.heightInput?.value, defaultHeight);
            let itemX = itemPosition(item.xInput?.value);
            let itemY = itemOffset(item.yInput?.value);
            const hasExplicit = itemX > 0 || itemY > 0 || hasStoredHeight(item.heightInput?.value);

            if (!hasExplicit) {
                if (x > 0 && x + width > 100) {
                    x = 0;
                    y += rowHeight + 28;
                    rowHeight = 0;
                }
                itemX = x;
                itemY = y;
                x += width + 2;
                rowHeight = Math.max(rowHeight, height);
            }

            return { ...item, width, height, x: itemX, y: itemY };
        });
    };

    const stageHeight = (items) => Math.max(360, items.reduce((max, item) => Math.max(max, item.y + item.height + 28), 0));

    const buildPreviewItemStyle = (item) => `--preview-width:${item.width}%;--preview-left:${item.x}%;--preview-top:${item.y}px;--preview-height:${item.height}px;`;

    const renderPreview = () => {
        if (!previewModal || !previewCanvas) {
            return;
        }

        const type = typeSelect ? typeSelect.value : 'content';
        const layout = document.querySelector('[name="layout"]')?.value || 'default';
        const defaultWidth = layoutDefaultWidth(layout);
        const title = document.querySelector('[name="title"]')?.value || 'พรีวิว Main Content';
        const subtitle = document.querySelector('[name="subtitle"]')?.value || '';
        const accent = document.querySelector('[name="accent_color"]')?.value || '#0d47a1';
        const showHeader = document.querySelector('[name="show_header"]')?.checked !== false;

        let body = '';
        if (type === 'content') {
            body = `<div class="homepage-preview-rich">${getTinyContent(document.querySelector('[name="content"]'))}</div>`;
        } else if (type === 'cards') {
            const cards = autoPlaceItems(collectCards(), defaultWidth, 220);
            body = `<div class="homepage-preview-free-stage" data-preview-kind="card" style="min-height:${stageHeight(cards)}px;">${cards.map((card) => {
                return `
                    <article class="homepage-preview-item homepage-preview-card" data-kind="card" data-index="${card.index}" style="${buildPreviewItemStyle(card)} --preview-accent:${escapeHtml(card.color)};--preview-title-size:${card.titleFontSize}px;--preview-text-size:${card.textFontSize}px;">
                        <span class="homepage-preview-move" title="ลากเพื่อย้ายตำแหน่ง"><i data-lucide="move"></i></span>
                        <span class="homepage-preview-size-label">${card.width}% / ${card.height}px</span>
                        <div class="homepage-preview-icon"><i data-lucide="${escapeHtml(card.icon)}"></i></div>
                        <h4>${escapeHtml(card.title).replace(/\n/g, '<br>')}</h4>
                        <p>${escapeHtml(card.text).replace(/\n/g, '<br>')}</p>
                        ${card.link.trim() ? `<span class="homepage-preview-link">${escapeHtml(card.button || 'ดูเพิ่มเติม')} →</span>` : ''}
                        <span class="homepage-preview-resize-x" title="ลากเพื่อปรับความกว้าง"></span>
                        <span class="homepage-preview-resize-y" title="ลากเพื่อปรับความสูง"></span>
                    </article>
                `;
            }).join('')}</div>`;
        } else if (type === 'embed') {
            const embeds = autoPlaceItems(collectEmbeds(), defaultWidth, 260);
            body = `<div class="homepage-preview-free-stage" data-preview-kind="embed" style="min-height:${stageHeight(embeds)}px;">${embeds.map((embed) => {
                const media = embed.url.trim()
                    ? `<iframe src="${escapeHtml(embed.url.trim())}" loading="lazy" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>`
                    : embed.code;
                return `
                    <article class="homepage-preview-item homepage-preview-embed" data-kind="embed" data-index="${embed.index}" style="${buildPreviewItemStyle(embed)}--preview-title-size:${embed.titleFontSize}px;">
                        <span class="homepage-preview-move" title="ลากเพื่อย้ายตำแหน่ง"><i data-lucide="move"></i></span>
                        <span class="homepage-preview-size-label">${embed.width}% / ${embed.height}px</span>
                        ${embed.title.trim() ? `<h4>${escapeHtml(embed.title).replace(/\n/g, '<br>')}</h4>` : ''}
                        <div class="homepage-preview-frame">${media}</div>
                        <span class="homepage-preview-resize-x" title="ลากเพื่อปรับความกว้าง"></span>
                        <span class="homepage-preview-resize-y" title="ลากเพื่อปรับความสูง"></span>
                    </article>
                `;
            }).join('')}</div>`;
        } else {
            body = '<div class="homepage-preview-empty">ส่วนมาตรฐานของระบบจะแสดงผลจากข้อมูลจริงบนหน้าแรก</div>';
        }

        previewCanvas.innerHTML = `
            <section class="homepage-preview-section" style="--preview-section-accent:${escapeHtml(accent)};">
                ${showHeader ? `<div class="homepage-preview-header"><h2>${escapeHtml(title)}</h2>${subtitle ? `<p>${escapeHtml(subtitle)}</p>` : ''}</div>` : ''}
                ${body || '<div class="homepage-preview-empty">ยังไม่มีข้อมูลสำหรับพรีวิว</div>'}
            </section>
        `;

        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }
        previewModal.classList.add('is-open');
        previewModal.setAttribute('aria-hidden', 'false');
    };

    const closePreview = () => {
        if (!previewModal) {
            return;
        }
        previewModal.classList.remove('is-open');
        previewModal.setAttribute('aria-hidden', 'true');
    };

    let interactionState = null;
    const updateSourceInputs = (state, values) => {
        const selector = state.kind === 'embed'
            ? '#homepageEmbedsList .homepage-embed-editor'
            : '#homepageCardsList .homepage-card-editor:not(.homepage-embed-editor)';
        const source = document.querySelectorAll(selector)[state.index];
        if (!source) {
            return;
        }

        const prefix = state.kind === 'embed' ? 'embed' : 'card';
        Object.entries(values).forEach(([key, value]) => {
            const input = source.querySelector(`[name="${prefix}_${key}[]"]`);
            if (input) {
                input.value = String(value);
            }
        });
    };

    const updateItemLabel = (item) => {
        const label = item.querySelector('.homepage-preview-size-label');
        if (!label) {
            return;
        }
        const width = Math.round(parseFloat(item.style.getPropertyValue('--preview-width')) || 33);
        const height = Math.round(parseFloat(item.style.getPropertyValue('--preview-height')) || item.getBoundingClientRect().height);
        label.textContent = width + '% / ' + height + 'px';
    };

    const updateStageHeight = (stage) => {
        const maxBottom = Array.from(stage.querySelectorAll('.homepage-preview-item')).reduce((max, item) => {
            const top = parseFloat(item.style.getPropertyValue('--preview-top')) || 0;
            const height = parseFloat(item.style.getPropertyValue('--preview-height')) || item.getBoundingClientRect().height;
            return Math.max(max, top + height + 28);
        }, 360);
        stage.style.minHeight = Math.round(maxBottom) + 'px';
    };

    document.addEventListener('pointerdown', (event) => {
        if (!previewCanvas) {
            return;
        }

        const resizeX = event.target.closest('.homepage-preview-resize-x');
        const resizeY = event.target.closest('.homepage-preview-resize-y');
        const item = event.target.closest('.homepage-preview-item');
        const stage = event.target.closest('.homepage-preview-free-stage');
        if (!item || !stage || !previewCanvas.contains(item)) {
            return;
        }

        event.preventDefault();
        interactionState = {
            mode: resizeX ? 'resize-x' : (resizeY ? 'resize-y' : 'move'),
            item,
            stage,
            startX: event.clientX,
            startY: event.clientY,
            startWidth: parseFloat(item.style.getPropertyValue('--preview-width')) || 33,
            startHeight: parseFloat(item.style.getPropertyValue('--preview-height')) || item.getBoundingClientRect().height,
            startLeft: parseFloat(item.style.getPropertyValue('--preview-left')) || 0,
            startTop: parseFloat(item.style.getPropertyValue('--preview-top')) || 0,
            kind: item.dataset.kind,
            index: parseInt(item.dataset.index || '0', 10),
        };
        event.target.setPointerCapture?.(event.pointerId);
    });

    document.addEventListener('pointermove', (event) => {
        if (!interactionState) {
            return;
        }

        const stageRect = interactionState.stage.getBoundingClientRect();
        const stageWidth = Math.max(1, stageRect.width);

        if (interactionState.mode === 'resize-x') {
            const nextWidth = Math.max(20, Math.min(100, Math.round(interactionState.startWidth + ((event.clientX - interactionState.startX) / stageWidth) * 100)));
            interactionState.item.style.setProperty('--preview-width', nextWidth + '%');
            updateSourceInputs(interactionState, { width: nextWidth });
        } else if (interactionState.mode === 'resize-y') {
            const nextHeight = Math.max(120, Math.min(1400, Math.round(interactionState.startHeight + (event.clientY - interactionState.startY))));
            interactionState.item.style.setProperty('--preview-height', nextHeight + 'px');
            updateSourceInputs(interactionState, { height: nextHeight });
        } else {
            const nextLeft = Math.max(0, Math.min(100, Math.round((interactionState.startLeft + ((event.clientX - interactionState.startX) / stageWidth) * 100) * 10) / 10));
            const nextTop = Math.max(0, Math.round(interactionState.startTop + (event.clientY - interactionState.startY)));
            interactionState.item.style.setProperty('--preview-left', nextLeft + '%');
            interactionState.item.style.setProperty('--preview-top', nextTop + 'px');
            updateSourceInputs(interactionState, { x: nextLeft, y: nextTop });
        }

        updateItemLabel(interactionState.item);
        updateStageHeight(interactionState.stage);
    });

    document.addEventListener('pointerup', () => {
        interactionState = null;
    });

    if (previewButton) {
        previewButton.addEventListener('click', renderPreview);
    }
    if (resetLayoutButton) {
        resetLayoutButton.addEventListener('click', () => {
            document.querySelectorAll(
                '[name="card_width[]"], [name="card_x[]"], [name="card_y[]"], [name="card_height[]"], ' +
                '[name="embed_width[]"], [name="embed_x[]"], [name="embed_y[]"], [name="embed_height[]"]'
            ).forEach((input) => {
                input.value = '0';
            });
            renderPreview();
        });
    }
    if (previewClose) {
        previewClose.addEventListener('click', closePreview);
    }
    if (previewModal) {
        previewModal.addEventListener('click', (event) => {
            if (event.target === previewModal) {
                closePreview();
            }
        });
    }
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closePreview();
        }
    });

    bindAddButton('addHomepageCard', 'homepageCardsList', 'homepageCardTemplate');
    bindAddButton('addHomepageEmbed', 'homepageEmbedsList', 'homepageEmbedTemplate');
    bindRemoveButtons('.homepage-remove-card', '.homepage-card-editor:not(.homepage-embed-editor)', '#0d47a1');
    bindRemoveButtons('.homepage-remove-embed', '.homepage-embed-editor', '');
})();
</script>
<script>lucide.createIcons();</script>
</body></html>
