<?php
/**
 * Admin - ตั้งค่าเว็บไซต์
 */
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/sena_operations.php';
requireAdmin();

$adminTitle = 'ตั้งค่าเว็บไซต์';
$db = getDB();
$message = $_SESSION['message'] ?? '';
$messageType = $_SESSION['message_type'] ?? 'success';
unset($_SESSION['message']);
unset($_SESSION['message_type']);

/**
 * Accept either a raw Google Maps embed URL or a full iframe snippet.
 */
function normalizeMapEmbedValue($input, $fallback = '') {
    $raw = trim((string)$input);
    if ($raw === '') {
        return $fallback;
    }

    if (preg_match('/src=["\']([^"\']+)["\']/i', $raw, $matches)) {
        $raw = trim((string)($matches[1] ?? ''));
    }

    if (preg_match('#^https://www\.google\.com/maps/embed\?#i', $raw)) {
        return $raw;
    }

    return $fallback;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken((string)($_POST['csrf_token'] ?? ''))) {
        $_SESSION['message'] = 'แบบฟอร์มหมดอายุ กรุณาลองอีกครั้ง';
        $_SESSION['message_type'] = 'danger';
        header('Location: ' . BASE_URL . '/admin/settings.php');
        exit;
    }
    $currentLogoPath = trim((string)($_POST['current_logo'] ?? ''));
    $currentAboutImagePath = trim((string)($_POST['current_about_image'] ?? ''));
    $currentPopupImagePath = trim((string)($_POST['current_popup_image'] ?? ''));

    $logoPath = $currentLogoPath;
    $directorImagePath = trim((string)($_POST['current_director_image'] ?? ''));
    $directorFraming = normalizePortraitFraming($_POST, 'director_image_');
    $aboutImagePath = $currentAboutImagePath;
    $popupImagePath = $currentPopupImagePath;
    $quickStatDefaults = getQuickStatsConfig([], true);
    $quickStatDefaultCards = [];
    foreach ($quickStatDefaults['cards'] as $card) {
        $quickStatDefaultCards[(int)$card['id']] = $card;
    }
    $quickStatSources = array_keys(getQuickStatSourceOptions());
    $defaultMapEmbed = 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d15465.8!2d100.397!3d14.349!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x30e27c!2s!5e0!3m2!1sth!2sth!4v1';

    if (!empty($_FILES['site_logo']['name'])) {
        $upload = uploadFile($_FILES['site_logo'], 'settings', [
            'max_width' => 320,
            'max_height' => 320,
        ]);
        if ($upload['success']) {
            $logoPath = $upload['path'];
            if ($currentLogoPath !== '' && $currentLogoPath !== $logoPath) {
                deleteStoredUploadFile($currentLogoPath);
            }
        } else {
            $_SESSION['message'] = $upload['message'] ?? 'อัปโหลดโลโก้ไม่สำเร็จ';
            $_SESSION['message_type'] = 'danger';
            header('Location: ' . BASE_URL . '/admin/settings.php');
            exit;
        }
    }

    if (!empty($_POST['remove_director_image'])) {
        $directorImagePath = '';
    }

    if (!empty($_FILES['director_image']['name'])) {
        $upload = uploadFile($_FILES['director_image'], 'site-assets', [
            'max_width' => 960,
            'max_height' => 960,
            'orient_jpeg' => true,
        ]);
        if ($upload['success']) {
            $directorImagePath = $upload['path'];
        } else {
            $_SESSION['message'] = $upload['message'] ?? 'อัปโหลดรูปผู้บริหารไม่สำเร็จ';
            $_SESSION['message_type'] = 'danger';
            header('Location: ' . BASE_URL . '/admin/settings.php');
            exit;
        }
    }

    if (!empty($_POST['remove_about_image'])) {
        if ($currentAboutImagePath !== '') {
            deleteStoredUploadFile($currentAboutImagePath);
        }
        $aboutImagePath = '';
        $currentAboutImagePath = '';
    }

    if (!empty($_FILES['about_image']['name'])) {
        $upload = uploadFile($_FILES['about_image'], 'site-assets', [
            'max_width' => 1800,
            'max_height' => 1200,
        ]);
        if ($upload['success']) {
            $aboutImagePath = $upload['path'];
            if ($currentAboutImagePath !== '' && $currentAboutImagePath !== $aboutImagePath) {
                deleteStoredUploadFile($currentAboutImagePath);
            }
        } else {
            $_SESSION['message'] = $upload['message'] ?? 'อัปโหลดรูปหน้าเกี่ยวกับไม่สำเร็จ';
            $_SESSION['message_type'] = 'danger';
            header('Location: ' . BASE_URL . '/admin/settings.php');
            exit;
        }
    }

    if (!empty($_POST['remove_popup_image'])) {
        if ($currentPopupImagePath !== '') {
            deleteStoredUploadFile($currentPopupImagePath);
        }
        $popupImagePath = '';
        $currentPopupImagePath = '';
    }

    if (!empty($_FILES['popup_image']['name'])) {
        $upload = uploadFile($_FILES['popup_image'], 'site-assets', [
            'max_width' => 2200,
            'max_height' => 2200,
        ]);
        if ($upload['success']) {
            $popupImagePath = $upload['path'];
            if ($currentPopupImagePath !== '' && $currentPopupImagePath !== $popupImagePath) {
                deleteStoredUploadFile($currentPopupImagePath);
            }
        } else {
            $_SESSION['message'] = $upload['message'] ?? 'อัปโหลดรูปป๊อปอัฟไม่สำเร็จ';
            $_SESSION['message_type'] = 'danger';
            header('Location: ' . BASE_URL . '/admin/settings.php');
            exit;
        }
    }

    $_POST['quick_stats_enabled'] = isset($_POST['quick_stats_enabled']) ? '1' : '0';
    for ($i = 1; $i <= 3; $i++) {
        $prefix = "quick_stats_card_{$i}_";
        $defaults = $quickStatDefaultCards[$i] ?? [];

        $_POST[$prefix . 'enabled'] = isset($_POST[$prefix . 'enabled']) ? '1' : '0';
        $_POST[$prefix . 'label'] = mb_substr(trim((string)($_POST[$prefix . 'label'] ?? ($defaults['label'] ?? ''))), 0, 80);
        $_POST[$prefix . 'icon'] = normalizeLucideIconName($_POST[$prefix . 'icon'] ?? ($defaults['icon'] ?? 'activity'), $defaults['icon'] ?? 'activity');
        $_POST[$prefix . 'color'] = normalizeHexColor($_POST[$prefix . 'color'] ?? ($defaults['color'] ?? '#0d47a1'), $defaults['color'] ?? '#0d47a1');

        $mode = trim((string)($_POST[$prefix . 'mode'] ?? ($defaults['mode'] ?? 'auto')));
        $_POST[$prefix . 'mode'] = in_array($mode, ['auto', 'manual'], true) ? $mode : ($defaults['mode'] ?? 'auto');

        $source = trim((string)($_POST[$prefix . 'source'] ?? ($defaults['source'] ?? 'news')));
        $_POST[$prefix . 'source'] = in_array($source, $quickStatSources, true) ? $source : ($defaults['source'] ?? 'news');

        $_POST[$prefix . 'manual_value'] = mb_substr(trim((string)($_POST[$prefix . 'manual_value'] ?? '')), 0, 40);
    }

    $_POST['about_title'] = mb_substr(trim((string)($_POST['about_title'] ?? '')), 0, 150);
    $_POST['about_intro_1'] = trim((string)($_POST['about_intro_1'] ?? ''));
    $_POST['about_intro_2'] = trim((string)($_POST['about_intro_2'] ?? ''));
    $_POST['about_mission_items'] = trim((string)($_POST['about_mission_items'] ?? ''));
    $_POST['director_name'] = trim(str_replace(["\r\n", "\r"], "\n", (string)($_POST['director_name'] ?? '')));
    $_POST['director_position'] = trim(str_replace(["\r\n", "\r"], "\n", (string)($_POST['director_position'] ?? '')));
    $_POST['director_name_font_size'] = (string)normalizeFontSizeValue($_POST['director_name_font_size'] ?? 17, 17, 12, 32);
    $_POST['director_position_font_size'] = (string)normalizeFontSizeValue($_POST['director_position_font_size'] ?? 13, 13, 10, 28);
    $_POST['map_embed_url'] = normalizeMapEmbedValue($_POST['map_embed_url'] ?? '', $defaultMapEmbed);
    $_POST['google_calendar_embed_url'] = normalizeGoogleCalendarEmbedUrl($_POST['google_calendar_embed_url'] ?? '', '');
    $_POST['popup_enabled'] = isset($_POST['popup_enabled']) ? '1' : '0';
    $_POST['popup_width_desktop'] = (string)max(320, min(1400, (int)($_POST['popup_width_desktop'] ?? ($_POST['popup_width'] ?? 560))));
    $_POST['popup_height_desktop'] = (string)max(240, min(1400, (int)($_POST['popup_height_desktop'] ?? ($_POST['popup_height'] ?? 700))));
    $_POST['popup_width_tablet'] = (string)max(320, min(1200, (int)($_POST['popup_width_tablet'] ?? 520)));
    $_POST['popup_height_tablet'] = (string)max(240, min(1200, (int)($_POST['popup_height_tablet'] ?? 660)));
    $_POST['popup_width_mobile'] = (string)max(240, min(900, (int)($_POST['popup_width_mobile'] ?? 360)));
    $_POST['popup_height_mobile'] = (string)max(220, min(1000, (int)($_POST['popup_height_mobile'] ?? 500)));
    $popupMobileMode = trim((string)($_POST['popup_mobile_mode'] ?? 'fullscreen'));
    $_POST['popup_mobile_mode'] = in_array($popupMobileMode, ['fit', 'fullscreen'], true) ? $popupMobileMode : 'fullscreen';
    $_POST['contact_widget_enabled'] = isset($_POST['contact_widget_enabled']) ? '1' : '0';
    $_POST['telegram_enabled'] = isset($_POST['telegram_enabled']) ? '1' : '0';
    $_POST['contact_widget_title'] = mb_substr(trim((string)($_POST['contact_widget_title'] ?? '')), 0, 150);
    $_POST['contact_widget_subtitle'] = mb_substr(trim((string)($_POST['contact_widget_subtitle'] ?? '')), 0, 255);
    $_POST['telegram_bot_token'] = mb_substr(trim((string)($_POST['telegram_bot_token'] ?? '')), 0, 255);
    $_POST['telegram_chat_id'] = mb_substr(trim((string)($_POST['telegram_chat_id'] ?? '')), 0, 120);
    $_POST['telegram_message_prefix'] = mb_substr(trim((string)($_POST['telegram_message_prefix'] ?? '')), 0, 255);
    // Keep legacy keys in sync for backward compatibility.
    $_POST['popup_width'] = $_POST['popup_width_desktop'];
    $_POST['popup_height'] = $_POST['popup_height_desktop'];

    $settingsToSave = [
        'site_name', 'site_name_en', 'site_description',
        'address', 'phone', 'fax', 'email',
        'facebook', 'youtube', 'tiktok', 'line_url', 'line_id', 'working_hours',
        'director_name', 'director_position', 'director_name_font_size', 'director_position_font_size',
        'about_title', 'about_intro_1', 'about_intro_2', 'about_mission_items',
        'map_embed_url',
        'popup_enabled', 'popup_width', 'popup_height',
        'popup_width_desktop', 'popup_height_desktop',
        'popup_width_tablet', 'popup_height_tablet',
        'popup_width_mobile', 'popup_height_mobile',
        'popup_mobile_mode',
        'contact_widget_enabled', 'contact_widget_title', 'contact_widget_subtitle',
        'telegram_enabled', 'telegram_bot_token', 'telegram_chat_id', 'telegram_message_prefix',
        'banner_opacity', 'banner_slider_mode', 'banner_slide_duration',
        'google_calendar_embed_url', 'sidebar_executives_title',
        'quick_stats_enabled',
        'quick_stats_card_1_enabled', 'quick_stats_card_1_label', 'quick_stats_card_1_icon', 'quick_stats_card_1_color', 'quick_stats_card_1_mode', 'quick_stats_card_1_source', 'quick_stats_card_1_manual_value',
        'quick_stats_card_2_enabled', 'quick_stats_card_2_label', 'quick_stats_card_2_icon', 'quick_stats_card_2_color', 'quick_stats_card_2_mode', 'quick_stats_card_2_source', 'quick_stats_card_2_manual_value',
        'quick_stats_card_3_enabled', 'quick_stats_card_3_label', 'quick_stats_card_3_icon', 'quick_stats_card_3_color', 'quick_stats_card_3_mode', 'quick_stats_card_3_source', 'quick_stats_card_3_manual_value'
    ];
    
    foreach ($settingsToSave as $key) {
        $value = $_POST[$key] ?? '';
        $stmt = $db->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
        $stmt->execute([$key, $value, $value]);
    }

    $assetSettings = [
        'site_logo' => $logoPath,
        'director_image' => $directorImagePath,
        'about_image' => $aboutImagePath,
        'popup_image' => $popupImagePath,
    ];
    foreach ($directorFraming as $property => $value) {
        $assetSettings['director_image_' . $property] = $value;
    }
    $assetValues = [];
    foreach ($assetSettings as $key => $value) {
        $assetValues[] = $key;
        $assetValues[] = $value;
    }
    $placeholders = implode(', ', array_fill(0, count($assetSettings), '(?, ?)'));
    $stmt = $db->prepare("INSERT INTO settings (setting_key, setting_value) VALUES {$placeholders} ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
    $stmt->execute($assetValues);
    senaSafeAudit($db, 'settings_update', null, 'site_settings');
    
    $_SESSION['message'] = 'บันทึกการตั้งค่าเรียบร้อยแล้ว';
    $_SESSION['message_type'] = 'success';
    header('Location: ' . BASE_URL . '/admin/settings.php');
    exit;
}

$settings = getSettings();
$quickStatsConfig = getQuickStatsConfig($settings, true);
$quickStatSources = getQuickStatSourceOptions();

include __DIR__ . '/includes/admin_header.php';
include __DIR__ . '/includes/admin_sidebar.php';
?>

<?php if ($message): ?><div class="alert alert-<?= e($messageType) ?>"><i data-lucide="<?= $messageType === 'danger' ? 'alert-circle' : 'check-circle' ?>" style="width:18px;height:18px;flex-shrink:0"></i> <?= e($message) ?></div><?php endif; ?>

<form method="POST" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
    <section class="settings-route-panel" aria-label="ทางลัดไปยังหน้าจัดการข้อมูล">
        <div class="settings-route-copy">
            <span>Website Settings Scope</span>
            <h2>ตั้งค่าเว็บไซต์ใช้เฉพาะข้อมูลกลาง</h2>
            <p>ข่าว แบนเนอร์ เมนู และโครงสร้างหน้า ถูกแยกไปอยู่หน้าจัดการของตัวเองเพื่อให้แก้แล้วเห็นผลตรงจุด ไม่ปะปนใน Settings</p>
        </div>
        <div class="settings-route-grid">
            <a href="<?= BASE_URL ?>/admin/cms_builder.php?slug=home" class="settings-route-card">
                <i data-lucide="layout-template"></i>
                <strong>CMS Builder</strong>
                <span>ข่าวแถบเลื่อน ข่าวประชาสัมพันธ์ ปฏิทิน และ Section หน้าแรก</span>
            </a>
            <a href="<?= BASE_URL ?>/admin/news.php" class="settings-route-card">
                <i data-lucide="newspaper"></i>
                <strong>ข่าวประชาสัมพันธ์</strong>
                <span>รายการข่าวที่แสดงในแถบเลื่อนและบล็อกข่าว</span>
            </a>
            <a href="<?= BASE_URL ?>/admin/menus.php" class="settings-route-card">
                <i data-lucide="menu"></i>
                <strong>เมนูเว็บไซต์</strong>
                <span>Navbar, Sidebar, Hamburger และ Footer</span>
            </a>
            <a href="<?= BASE_URL ?>/admin/banners.php" class="settings-route-card">
                <i data-lucide="images"></i>
                <strong>แบนเนอร์</strong>
                <span>รูปสไลด์หลักหน้าแรกและลิงก์ประกอบ</span>
            </a>
        </div>
    </section>
    <div class="card">
        <div class="card-header"><h2>ข้อมูลเว็บไซต์</h2></div>
        <div class="card-body">
            <div class="form-row">
                <div class="form-group"><label>ชื่อหน่วยงาน (ภาษาไทย)</label><input type="text" name="site_name" class="form-control" value="<?= e($settings['site_name'] ?? '') ?>"></div>
                <div class="form-group"><label>ชื่อหน่วยงาน (ภาษาอังกฤษ)</label><input type="text" name="site_name_en" class="form-control" value="<?= e($settings['site_name_en'] ?? '') ?>"></div>
            </div>
            <div class="form-group"><label>คำอธิบาย</label><input type="text" name="site_description" class="form-control" value="<?= e($settings['site_description'] ?? '') ?>"></div>
            <?php renderAdminMediaImageField([
                'label' => 'โลโก้เว็บไซต์',
                'hidden_name' => 'current_logo',
                'file_name' => 'site_logo',
                'value' => $settings['site_logo'] ?? '',
                'preview_id' => 'siteLogoPreview',
                'preview_class' => 'admin-media-preview-logo',
                'note' => 'แนะนำไฟล์ PNG พื้นหลังโปร่งใส ขนาดประมาณ 200x200px หรือใหญ่กว่าเล็กน้อย',
            ]); ?>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header"><h2>ข้อมูลติดต่อ</h2></div>
        <div class="card-body">
            <div class="form-group"><label>ที่อยู่</label><textarea name="address" class="form-control" rows="2"><?= e($settings['address'] ?? '') ?></textarea></div>
            <div class="form-row">
                <div class="form-group"><label>โทรศัพท์</label><input type="text" name="phone" class="form-control" value="<?= e($settings['phone'] ?? '') ?>"></div>
                <div class="form-group"><label>โทรสาร</label><input type="text" name="fax" class="form-control" value="<?= e($settings['fax'] ?? '') ?>"></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label>อีเมล</label><input type="email" name="email" class="form-control" value="<?= e($settings['email'] ?? '') ?>"></div>
                <div class="form-group"><label>เวลาทำการ</label><input type="text" name="working_hours" class="form-control" value="<?= e($settings['working_hours'] ?? '') ?>"></div>
            </div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header"><h2>โซเชียลมีเดีย</h2></div>
        <div class="card-body">
            <div class="form-row">
                <div class="form-group"><label>Facebook URL</label><input type="text" name="facebook" class="form-control" value="<?= e($settings['facebook'] ?? '') ?>" placeholder="https://www.facebook.com/..."></div>
                <div class="form-group"><label>YouTube URL</label><input type="text" name="youtube" class="form-control" value="<?= e($settings['youtube'] ?? '') ?>" placeholder="https://www.youtube.com/..."></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label>TikTok URL</label><input type="text" name="tiktok" class="form-control" value="<?= e($settings['tiktok'] ?? '') ?>" placeholder="https://www.tiktok.com/@..."></div>
                <div class="form-group"><label>Line URL</label><input type="text" name="line_url" class="form-control" value="<?= e($settings['line_url'] ?? '') ?>" placeholder="https://line.me/..."></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label>Line ID</label><input type="text" name="line_id" class="form-control" value="<?= e($settings['line_id'] ?? '') ?>" placeholder="@line_id"></div>
            </div>
            <div class="form-group">
                <label>ลิงก์แผนที่ Google Maps (Embed URL)</label>
                <input type="text" name="map_embed_url" class="form-control" value="<?= e($settings['map_embed_url'] ?? '') ?>" placeholder="วางลิงก์จาก Google Maps แบบ embed หรือโค้ด iframe">
                <small style="color:var(--admin-text-muted);font-size:0.8rem;">
                    รองรับทั้งลิงก์ Embed URL และการวางโค้ด &lt;iframe&gt; ระบบจะดึงเฉพาะ src ให้อัตโนมัติ
                </small>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2>Floating Contact + Telegram</h2>
            <a href="<?= BASE_URL ?>/admin/contact_requests.php" class="btn btn-sm btn-outline">
                <i data-lucide="inbox" style="width:16px;height:16px"></i> ดูข้อความที่ส่งเข้า
            </a>
        </div>
        <div class="card-body">
            <div class="toggle-grid" style="margin-bottom:18px;">
                <div class="toggle-field">
                    <div class="toggle-copy">
                        <strong>เปิดปุ่มลอยติดต่อทีมงาน</strong>
                        <span>แสดงฟอร์ม “ติดต่อผู้ดูแล / แจ้งปัญหา / สอบถาม” ทุกหน้าบนเว็บไซต์</span>
                    </div>
                    <label class="toggle-switch">
                        <input type="checkbox" name="contact_widget_enabled" value="1" <?= ((string)($settings['contact_widget_enabled'] ?? '1')) === '1' ? 'checked' : '' ?>>
                        <span class="toggle-slider"></span>
                    </label>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>หัวข้อบนฟอร์ม</label>
                    <input type="text" name="contact_widget_title" class="form-control" value="<?= e($settings['contact_widget_title'] ?? 'ติดต่อผู้ดูแล / แจ้งปัญหา / สอบถาม') ?>" maxlength="150">
                </div>
                <div class="form-group">
                    <label>ข้อความเกริ่นนำ</label>
                    <input type="text" name="contact_widget_subtitle" class="form-control" value="<?= e($settings['contact_widget_subtitle'] ?? 'ส่งรายละเอียดถึงทีมงานได้ทันที พร้อมแจ้งเตือนไปยัง Telegram ของผู้ดูแล') ?>" maxlength="255">
                </div>
            </div>

            <div class="toggle-grid" style="margin:6px 0 18px;">
                <div class="toggle-field">
                    <div class="toggle-copy">
                        <strong>แจ้งเตือนไป Telegram</strong>
                        <span>เมื่อมีข้อความใหม่จากเว็บไซต์ ระบบจะส่งแจ้งเตือนไปยัง Bot และ Chat ที่ตั้งค่าไว้</span>
                    </div>
                    <label class="toggle-switch">
                        <input type="checkbox" name="telegram_enabled" value="1" <?= ((string)($settings['telegram_enabled'] ?? '0')) === '1' ? 'checked' : '' ?>>
                        <span class="toggle-slider"></span>
                    </label>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Telegram Bot Token</label>
                    <input type="text" name="telegram_bot_token" id="telegramBotToken" class="form-control" value="<?= e($settings['telegram_bot_token'] ?? '') ?>" placeholder="เช่น 123456789:AA..." autocomplete="off">
                </div>
                <div class="form-group">
                    <label>Telegram Chat ID</label>
                    <input type="text" name="telegram_chat_id" id="telegramChatId" class="form-control" value="<?= e($settings['telegram_chat_id'] ?? '') ?>" placeholder="เช่น -1001234567890">
                </div>
            </div>

            <div class="form-group">
                <label>ข้อความนำหน้าการแจ้งเตือน</label>
                <input type="text" name="telegram_message_prefix" id="telegramMessagePrefix" class="form-control" value="<?= e($settings['telegram_message_prefix'] ?? 'มีข้อความใหม่จากฟอร์มติดต่อหน้าเว็บไซต์') ?>" maxlength="255">
                <small style="color:var(--admin-text-muted);font-size:0.8rem;">
                    ถ้ายังไม่ได้ค่า Chat ID ให้ลองส่งข้อความหา bot ก่อน แล้วดึง chat id จาก API หรือ bot helper ที่ใช้งานอยู่
                </small>
            </div>

            <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
                <button
                    type="button"
                    class="btn btn-success"
                    id="telegramTestButton"
                    data-endpoint="<?= e(BASE_URL . '/admin/telegram_test.php') ?>"
                >
                    <i data-lucide="send" style="width:16px;height:16px"></i> ทดสอบส่งข้อความ Telegram
                </button>
                <div
                    id="telegramTestFeedback"
                    style="display:none;padding:10px 14px;border-radius:10px;font-size:0.88rem;"
                    aria-live="polite"
                ></div>
            </div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header"><h2>ข้อมูลผู้บริหาร</h2></div>
        <div class="card-body">
            <div class="form-row">
                <div class="form-group">
                    <label>ชื่อ-สกุล ผู้บริหาร</label>
                    <textarea name="director_name" class="form-control" rows="2" placeholder="กด Enter เพื่อขึ้นบรรทัดใหม่ได้ตามต้องการ"><?= e($settings['director_name'] ?? '') ?></textarea>
                    <?= renderAdminFontSizeControl('director_name_font_size', $settings['director_name_font_size'] ?? 17, 17, 12, 32, '[name="director_name"]', '.form-group') ?>
                </div>
                <div class="form-group">
                    <label>ตำแหน่ง</label>
                    <textarea name="director_position" class="form-control" rows="3" placeholder="กด Enter เพื่อขึ้นบรรทัดใหม่ได้ตามต้องการ"><?= e($settings['director_position'] ?? '') ?></textarea>
                    <?= renderAdminFontSizeControl('director_position_font_size', $settings['director_position_font_size'] ?? 13, 13, 10, 28, '[name="director_position"]', '.form-group') ?>
                </div>
            </div>
            <?php renderAdminMediaImageField([
                'label' => 'รูปผู้บริหาร',
                'hidden_name' => 'current_director_image',
                'file_name' => 'director_image',
                'value' => $settings['director_image'] ?? '',
                'preview_id' => 'directorImagePreview',
                'portrait' => normalizePortraitFraming(
                    !empty($settings['director_image']) ? $settings : [],
                    'director_image_',
                    empty($settings['director_image']) ? 'contain' : 'cover'
                ),
                'portrait_prefix' => 'director_image_',
            ]); ?>
            <?php if (!empty($settings['director_image'])): ?>
                <label style="display:inline-flex;align-items:center;gap:8px;margin-top:10px;font-size:0.86rem;color:var(--admin-text-muted);">
                    <input type="checkbox" name="remove_director_image" value="1"> ลบรูปผู้บริหารปัจจุบัน
                </label>
            <?php endif; ?>
            
            <div class="form-row" style="margin-top:24px; padding-top:24px; border-top:1px solid var(--border-color);">
                <div class="form-group">
                    <label>หัวข้อส่วนผู้บริหาร (บนแถบด้านข้าง)</label>
                    <input type="text" name="sidebar_executives_title" class="form-control" value="<?= e($settings['sidebar_executives_title'] ?? 'ผู้บริหาร') ?>" placeholder="เช่น ผู้บริหาร">
                </div>
            </div>
            <div class="form-group" id="calendar-settings">
                <label>ปฏิทิน Google Calendar (Embed URL)</label>
                <input type="text" name="google_calendar_embed_url" class="form-control" value="<?= e(normalizeGoogleCalendarEmbedUrl($settings['google_calendar_embed_url'] ?? '', '')) ?>" placeholder="วางลิงก์จาก Google Calendar แบบ embed (src)">
                <small style="color:var(--admin-text-muted);font-size:0.8rem;">
                    ตัวอย่าง: https://calendar.google.com/calendar/embed?src=... หรือวาง iframe เต็ม ระบบจะดึงเฉพาะ src ให้
                </small>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h2>เนื้อหาหน้าเกี่ยวกับเรา</h2></div>
        <div class="card-body">
            <div class="form-group">
                <label>หัวข้อส่วนประวัติ</label>
                <input type="text" name="about_title" class="form-control" value="<?= e($settings['about_title'] ?? 'ประวัติและความเป็นมา') ?>" placeholder="เช่น ประวัติและความเป็นมา">
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>ข้อความย่อหน้า 1</label>
                    <textarea name="about_intro_1" class="form-control" rows="4" placeholder="ข้อความแนะนำหน่วยงาน"><?= e($settings['about_intro_1'] ?? '') ?></textarea>
                </div>
                <div class="form-group">
                    <label>ข้อความย่อหน้า 2</label>
                    <textarea name="about_intro_2" class="form-control" rows="4" placeholder="ข้อความขยายรายละเอียด"><?= e($settings['about_intro_2'] ?? '') ?></textarea>
                </div>
            </div>
            <div class="form-group">
                <label>พันธกิจหลัก (1 บรรทัดต่อ 1 ข้อ)</label>
                <textarea name="about_mission_items" class="form-control" rows="5" placeholder="เช่น&#10;จัดและส่งเสริมการเรียนรู้ที่มีคุณภาพ&#10;พัฒนาศักยภาพบุคลากร"><?= e($settings['about_mission_items'] ?? '') ?></textarea>
            </div>
            <?php renderAdminMediaImageField([
                'label' => 'รูปประกอบหน้าเกี่ยวกับเรา',
                'hidden_name' => 'current_about_image',
                'file_name' => 'about_image',
                'value' => $settings['about_image'] ?? '',
                'preview_id' => 'aboutImagePreview',
                'preview_class' => 'admin-media-preview-landscape',
                'note' => 'เลือกรูปจาก Media Library หรืออัปโหลดใหม่สำหรับหน้าเกี่ยวกับเรา',
            ]); ?>
            <?php if (!empty($settings['about_image'])): ?>
                <label style="display:inline-flex;align-items:center;gap:8px;margin-top:10px;font-size:0.86rem;color:var(--admin-text-muted);">
                    <input type="checkbox" name="remove_about_image" value="1"> ลบรูปหน้าเกี่ยวกับปัจจุบัน
                </label>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header"><h2>การแสดงผล</h2></div>
        <div class="card-body">
            <div class="toggle-grid" style="margin-bottom:18px;">
                <div class="toggle-field">
                    <div class="toggle-copy">
                        <strong>ป๊อปอัฟเข้าเว็บไซต์ครั้งแรก</strong>
                        <span>แสดงป๊อปอัฟครั้งแรกของแต่ละรอบเปิดเบราว์เซอร์ (บันทึกด้วย sessionStorage)</span>
                    </div>
                    <label class="toggle-switch">
                        <input type="checkbox" name="popup_enabled" value="1" <?= ((string)($settings['popup_enabled'] ?? '0')) === '1' ? 'checked' : '' ?>>
                        <span class="toggle-slider"></span>
                    </label>
                </div>
            </div>

            <?php renderAdminMediaImageField([
                'label' => 'รูปป๊อปอัฟ',
                'hidden_name' => 'current_popup_image',
                'file_name' => 'popup_image',
                'value' => $settings['popup_image'] ?? '',
                'preview_id' => 'popupImagePreview',
                'preview_class' => 'admin-media-preview-popup',
                'note' => 'แนะนำรูปแนวตั้งหรือสี่เหลี่ยมผืนผ้า เช่น 1080x1350 หรือ 1200x1600',
            ]); ?>
            <?php if (!empty($settings['popup_image'])): ?>
                <label style="display:inline-flex;align-items:center;gap:8px;margin-top:10px;font-size:0.86rem;color:var(--admin-text-muted);">
                    <input type="checkbox" name="remove_popup_image" value="1"> ลบรูปป๊อปอัฟปัจจุบัน
                </label>
            <?php endif; ?>

            <div class="form-row" style="margin-bottom:12px;">
                <div class="form-group">
                    <label>ความกว้าง Desktop (px)</label>
                    <input type="number" name="popup_width_desktop" class="form-control" min="320" max="1400" value="<?= e($settings['popup_width_desktop'] ?? $settings['popup_width'] ?? '560') ?>">
                </div>
                <div class="form-group">
                    <label>ความสูง Desktop (px)</label>
                    <input type="number" name="popup_height_desktop" class="form-control" min="240" max="1400" value="<?= e($settings['popup_height_desktop'] ?? $settings['popup_height'] ?? '700') ?>">
                </div>
            </div>

            <div class="form-row" style="margin-bottom:12px;">
                <div class="form-group">
                    <label>ความกว้าง iPad / Tablet (px)</label>
                    <input type="number" name="popup_width_tablet" class="form-control" min="320" max="1200" value="<?= e($settings['popup_width_tablet'] ?? '520') ?>">
                </div>
                <div class="form-group">
                    <label>ความสูง iPad / Tablet (px)</label>
                    <input type="number" name="popup_height_tablet" class="form-control" min="240" max="1200" value="<?= e($settings['popup_height_tablet'] ?? '660') ?>">
                </div>
            </div>

            <div class="form-row" style="margin-bottom:18px;">
                <div class="form-group">
                    <label>ความกว้างมือถือ (px)</label>
                    <input type="number" name="popup_width_mobile" class="form-control" min="240" max="900" value="<?= e($settings['popup_width_mobile'] ?? '360') ?>">
                </div>
                <div class="form-group">
                    <label>ความสูงมือถือ (px)</label>
                    <input type="number" name="popup_height_mobile" class="form-control" min="220" max="1000" value="<?= e($settings['popup_height_mobile'] ?? '500') ?>">
                </div>
            </div>

            <div class="form-group" style="margin-bottom:18px;">
                <label>โหมดแสดงผลบนมือถือ</label>
                <select name="popup_mobile_mode" class="form-control">
                    <option value="fit" <?= (($settings['popup_mobile_mode'] ?? '') === 'fit') ? 'selected' : '' ?>>พอดีกล่องตามขนาดที่กำหนด</option>
                    <option value="fullscreen" <?= (($settings['popup_mobile_mode'] ?? 'fullscreen') === 'fullscreen') ? 'selected' : '' ?>>เต็มหน้าจอมือถือ</option>
                </select>
            </div>

            <div class="form-group">
                <label>ความทึบแสงของ Overlay แบนเนอร์ (Banner Opacity)</label>
                <div style="display:flex;align-items:center;gap:15px;">
                    <input type="range" name="banner_opacity" min="0" max="100" step="1" 
                           value="<?= e($settings['banner_opacity'] ?? 85) ?>" 
                           style="flex-grow:1;cursor:pointer;"
                           oninput="document.getElementById('opacityVal').innerText = this.value + '%'">
                    <span id="opacityVal" style="width:50px;font-weight:bold;color:var(--primary);"><?= e($settings['banner_opacity'] ?? 85) ?>%</span>
                </div>
                <small style="color:var(--admin-text-muted);font-size:0.8rem;">
                    0% คือโปร่งใส 100% คือทึบแสงเพื่อให้อ่านข้อความได้ชัดเจน (ค่าเริ่มต้น 85%)
                </small>
            </div>
            <div class="form-row" style="margin-top:20px;">
                <div class="form-group">
                    <label>รูปแบบการเปลี่ยนสไลด์แบนเนอร์</label>
                    <select name="banner_slider_mode" class="form-control">
                        <option value="auto" <?= ($settings['banner_slider_mode'] ?? 'auto') === 'auto' ? 'selected' : '' ?>>อัตโนมัติ + กดเปลี่ยนได้</option>
                        <option value="manual" <?= ($settings['banner_slider_mode'] ?? '') === 'manual' ? 'selected' : '' ?>>กดเปลี่ยนเองเท่านั้น</option>
                    </select>
                    <small style="color:var(--admin-text-muted);font-size:0.8rem;">
                        โหมดอัตโนมัติจะเลื่อนเองตามเวลาที่กำหนด และผู้ใช้ยังกดเปลี่ยนสไลด์เองได้
                    </small>
                </div>
                <div class="form-group">
                    <label>ระยะเวลาเปลี่ยนสไลด์ (วินาที)</label>
                    <input type="number" name="banner_slide_duration" class="form-control" min="2" max="20" step="1" value="<?= e($settings['banner_slide_duration'] ?? 5) ?>">
                    <small style="color:var(--admin-text-muted);font-size:0.8rem;">
                        ใช้เมื่อเลือกโหมดอัตโนมัติ แนะนำ 4-7 วินาที
                    </small>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h2>Quick Stats หน้าแรก</h2></div>
        <div class="card-body">
            <div class="toggle-grid" style="margin-bottom:18px;">
                <div class="toggle-field">
                    <div class="toggle-copy">
                        <strong>เปิดใช้งานบล็อก Quick Stats</strong>
                        <span>เปิดหรือปิดการแสดงผล Quick Stats ทั้งบล็อกบนหน้าแรก</span>
                    </div>
                    <label class="toggle-switch">
                        <input type="checkbox" name="quick_stats_enabled" value="1" <?= !empty($quickStatsConfig['enabled']) ? 'checked' : '' ?>>
                        <span class="toggle-slider"></span>
                    </label>
                </div>
            </div>

            <div class="quick-stats-admin-grid">
                <?php foreach (($quickStatsConfig['cards'] ?? []) as $card): ?>
                    <?php $cardId = (int)($card['id'] ?? 0); ?>
                    <div class="quick-stat-editor">
                        <div class="quick-stat-editor-head">
                            <h3>การ์ดสถิติ <?= $cardId ?></h3>
                            <label class="toggle-switch">
                                <input type="checkbox" name="quick_stats_card_<?= $cardId ?>_enabled" value="1" <?= !empty($card['enabled']) ? 'checked' : '' ?>>
                                <span class="toggle-slider"></span>
                            </label>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label>ชื่อการ์ด</label>
                                <input type="text" name="quick_stats_card_<?= $cardId ?>_label" class="form-control" value="<?= e($card['label'] ?? '') ?>" maxlength="80" placeholder="เช่น ข่าวประกาศ">
                            </div>
                            <div class="form-group">
                                <label>ไอคอน (Lucide)</label>
                                <input type="text" name="quick_stats_card_<?= $cardId ?>_icon" class="form-control" value="<?= e($card['icon'] ?? '') ?>" maxlength="40" placeholder="เช่น newspaper">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label>สีการ์ด</label>
                                <input type="color" name="quick_stats_card_<?= $cardId ?>_color" class="form-control form-color-control" value="<?= e($card['color'] ?? '#0d47a1') ?>">
                            </div>
                            <div class="form-group">
                                <label>โหมดแสดงค่า</label>
                                <select name="quick_stats_card_<?= $cardId ?>_mode" class="form-control">
                                    <option value="auto" <?= ($card['mode'] ?? 'auto') === 'auto' ? 'selected' : '' ?>>อัตโนมัติ</option>
                                    <option value="manual" <?= ($card['mode'] ?? '') === 'manual' ? 'selected' : '' ?>>กำหนดเอง</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label>ดึงข้อมูลอัตโนมัติจาก</label>
                                <select name="quick_stats_card_<?= $cardId ?>_source" class="form-control">
                                    <?php foreach ($quickStatSources as $sourceKey => $sourceLabel): ?>
                                        <option value="<?= e($sourceKey) ?>" <?= ($card['source'] ?? '') === $sourceKey ? 'selected' : '' ?>><?= e($sourceLabel) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>ค่าที่กำหนดเอง</label>
                                <input type="text" name="quick_stats_card_<?= $cardId ?>_manual_value" class="form-control" value="<?= e($card['manual_value'] ?? '') ?>" maxlength="40" placeholder="เช่น 1,250 หรือ N/A">
                            </div>
                        </div>

                        <div class="quick-stat-editor-note">
                            แสดงผลปัจจุบัน: <strong><?= e($card['display_value'] ?? '0') ?></strong>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    
    <div style="padding:20px 0;">
        <button type="submit" class="btn btn-primary"><i data-lucide="save" style="width:18px;height:18px"></i> บันทึกการตั้งค่า</button>
    </div>
</form>

    </div></main>
<script src="<?= e(assetUrl('admin/js/admin.js')) ?>"></script>
<script>lucide.createIcons();</script>
</body></html>
