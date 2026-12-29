<?php
/**
 * Admin - คลังเก็บไฟล์ Google Drive (sena_hub) & จัดการหมวดหมู่เอกสาร/จัดซื้อจัดจ้าง
 */
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/gdrive_storage.php';
require_once __DIR__ . '/../includes/sena_operations.php';
requireAdmin();

$adminTitle = 'คลังเก็บไฟล์ Google Drive';
$adminLoadRichEditor = false;
$adminLoadMediaPicker = false;
$db = getDB();

$message = $_SESSION['message'] ?? '';
$messageType = $_SESSION['message_type'] ?? 'success';
$testResult = $_SESSION['gdrive_test_result'] ?? null;
unset($_SESSION['message'], $_SESSION['message_type'], $_SESSION['gdrive_test_result']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken((string)($_POST['csrf_token'] ?? ''))) {
        $_SESSION['message'] = 'แบบฟอร์มหมดอายุ กรุณาลองใหม่อีกครั้ง';
        $_SESSION['message_type'] = 'danger';
        header('Location: ' . BASE_URL . '/admin/gdrive_storage.php');
        exit;
    }

    $formAction = (string)($_POST['form_action'] ?? 'save_config');

    if ($formAction === 'save_config' || $formAction === 'save_and_test') {
        $rootId = trim((string)($_POST['root_folder_id'] ?? GDRIVE_DEFAULT_ROOT_FOLDER_ID));
        if (preg_match('#drive\.google\.com/drive/folders/([A-Za-z0-9_-]{10,})#i', $rootId, $m)) {
            $rootId = $m[1];
        }
        if ($rootId === '' || !preg_match('/^[A-Za-z0-9_-]{10,100}$/', $rootId)) {
            $rootId = GDRIVE_DEFAULT_ROOT_FOLDER_ID;
        }

        // Accept clean Deployment ID (WAF/ModSecurity safe — avoids posting raw "script.../exec" string)
        $rawBridge = trim((string)($_POST['bridge_deployment_id'] ?? ($_POST['apps_script_url'] ?? '')));
        $scriptUrl = '';
        if ($rawBridge !== '') {
            if (preg_match('#/macros/s/([A-Za-z0-9_-]{20,180})/exec#i', $rawBridge, $dm)) {
                $scriptUrl = 'https://script.google.com/macros/s/' . $dm[1] . '/exec';
            } elseif (preg_match('/^[A-Za-z0-9_-]{20,180}$/', $rawBridge)) {
                $scriptUrl = 'https://script.google.com/macros/s/' . $rawBridge . '/exec';
            } else {
                $_SESSION['message'] = 'รูปแบบลิงก์ Web App หรือ Deployment ID ไม่ถูกต้อง กรุณาวางลิงก์ที่ขึ้นต้นด้วย https://script.google.com/macros/s/.../exec หรือรหัส AKfycb...';
                $_SESSION['message_type'] = 'danger';
                header('Location: ' . BASE_URL . '/admin/gdrive_storage.php');
                exit;
            }
        }

        gdriveSettingWrite($db, 'gdrive_root_folder_id', $rootId);
        gdriveSettingWrite($db, 'gdrive_apps_script_url', $scriptUrl);
        $postedSecret = trim((string)($_POST['bridge_token'] ?? ''));
        if ($postedSecret !== '') {
            if (!preg_match('/^[A-Za-z0-9_-]{12,128}$/', $postedSecret)) {
                $_SESSION['message'] = 'รหัสความปลอดภัย (API Secret) ต้องเป็นตัวอักษรภาษาอังกฤษ/ตัวเลข 12–128 ตัวอักษร';
                $_SESSION['message_type'] = 'danger';
                header('Location: ' . BASE_URL . '/admin/gdrive_storage.php');
                exit;
            }
            gdriveSettingWrite($db, 'gdrive_api_secret', $postedSecret);
        }
        gdriveSettingWrite($db, 'gdrive_enable_downloads', isset($_POST['enable_downloads']) ? '1' : '0');
        gdriveSettingWrite($db, 'gdrive_enable_procurement', isset($_POST['enable_procurement']) ? '1' : '0');
        gdriveSettingWrite($db, 'gdrive_enable_news', isset($_POST['enable_news']) ? '1' : '0');
        gdriveSettingWrite($db, 'gdrive_enable_reports', isset($_POST['enable_reports']) ? '1' : '0');
        gdriveSettingWrite($db, 'gdrive_fallback_local', isset($_POST['fallback_local']) ? '1' : '0');
        senaSafeAudit($db, 'gdrive_config_save', null, $formAction);

        if ($formAction === 'save_and_test' && $scriptUrl !== '') {
            $test = gdriveTestConnection($db);
            $_SESSION['gdrive_test_result'] = $test;
            $_SESSION['message'] = $test['message'];
            $_SESSION['message_type'] = !empty($test['success']) ? 'success' : 'danger';
        } else {
            $_SESSION['message'] = 'บันทึกการตั้งค่าคลังเก็บไฟล์ Google Drive เรียบร้อยแล้ว';
            $_SESSION['message_type'] = 'success';
        }
        header('Location: ' . BASE_URL . '/admin/gdrive_storage.php');
        exit;
    }

    if ($formAction === 'test_connection') {
        $test = gdriveTestConnection($db);
        $_SESSION['gdrive_test_result'] = $test;
        $_SESSION['message'] = $test['message'];
        $_SESSION['message_type'] = !empty($test['success']) ? 'success' : 'danger';
        header('Location: ' . BASE_URL . '/admin/gdrive_storage.php');
        exit;
    }

    if ($formAction === 'regen_secret') {
        gdriveSettingWrite($db, 'gdrive_api_secret', bin2hex(random_bytes(24)));
        senaSafeAudit($db, 'gdrive_secret_regen', null, 'bridge_api_secret');
        $_SESSION['message'] = 'สร้างรหัสความปลอดภัย (API Secret) ใหม่แล้ว กรุณาอัปเดตโค้ดใน Apps Script และกด Deploy ใหม่';
        $_SESSION['message_type'] = 'success';
        header('Location: ' . BASE_URL . '/admin/gdrive_storage.php');
        exit;
    }

    if ($formAction === 'add_doc_category') {
        $res = gdriveAddCustomDocCategory($db, (string)($_POST['category_name'] ?? ''));
        $_SESSION['message'] = $res['message'];
        $_SESSION['message_type'] = !empty($res['success']) ? 'success' : 'danger';
        header('Location: ' . BASE_URL . '/admin/gdrive_storage.php#categories');
        exit;
    }

    if ($formAction === 'delete_doc_category') {
        gdriveDeleteCustomDocCategory($db, (string)($_POST['category_name'] ?? ''));
        $_SESSION['message'] = 'ลบหมวดหมู่เอกสารที่เพิ่มเองออกจากรายการแล้ว (ไฟล์เดิมไม่ถูกลบ)';
        $_SESSION['message_type'] = 'success';
        header('Location: ' . BASE_URL . '/admin/gdrive_storage.php#categories');
        exit;
    }

    if ($formAction === 'add_proc_type') {
        $res = gdriveAddCustomProcurementType($db, (string)($_POST['proc_label'] ?? ''), (string)($_POST['proc_tone'] ?? 'teal'));
        $_SESSION['message'] = $res['message'];
        $_SESSION['message_type'] = !empty($res['success']) ? 'success' : 'danger';
        header('Location: ' . BASE_URL . '/admin/gdrive_storage.php#categories');
        exit;
    }

    if ($formAction === 'delete_proc_type') {
        gdriveDeleteCustomProcurementType($db, (string)($_POST['proc_slug'] ?? ''));
        $_SESSION['message'] = 'ลบหมวดหมู่จัดซื้อจัดจ้างที่เพิ่มเองเรียบร้อยแล้ว';
        $_SESSION['message_type'] = 'success';
        header('Location: ' . BASE_URL . '/admin/gdrive_storage.php#categories');
        exit;
    }

    if ($formAction === 'migrate_module') {
        $table = (string)($_POST['table'] ?? '');
        $res = gdriveMigrateModuleLocalFiles($db, $table, 10);
        $_SESSION['message'] = $res['message'];
        $_SESSION['message_type'] = !empty($res['success']) ? 'success' : 'danger';
        header('Location: ' . BASE_URL . '/admin/gdrive_storage.php#migration');
        exit;
    }

    if ($formAction === 'save_ai_publisher') {
        gdriveSettingWrite($db, 'ai_publish_enabled', isset($_POST['ai_publish_enabled']) ? '1' : '0');
        $tok = trim((string)($_POST['ai_pub_token'] ?? ''));
        if ($tok !== '') {
            if (!preg_match('/^[A-Za-z0-9_-]{16,128}$/', $tok)) {
                $_SESSION['message'] = 'AI API Token ต้องเป็นตัวอักษรภาษาอังกฤษหรือตัวเลข 16–128 ตัวอักษร';
                $_SESSION['message_type'] = 'danger';
                header('Location: ' . BASE_URL . '/admin/gdrive_storage.php#ai-publisher');
                exit;
            }
            gdriveSettingWrite($db, 'ai_publish_api_token', $tok);
        }
        senaSafeAudit($db, 'ai_publisher_save', null, isset($_POST['ai_publish_enabled']) ? 'enabled' : 'disabled');
        $_SESSION['message'] = 'บันทึกการตั้งค่า AI Auto-Publisher API เรียบร้อยแล้ว';
        $_SESSION['message_type'] = 'success';
        header('Location: ' . BASE_URL . '/admin/gdrive_storage.php#ai-publisher');
        exit;
    }

    if ($formAction === 'regen_ai_token') {
        gdriveSettingWrite($db, 'ai_publish_api_token', bin2hex(random_bytes(32)));
        senaSafeAudit($db, 'ai_token_regen', null, 'ai_publish_api_token');
        $_SESSION['message'] = 'สร้าง AI API Token ใหม่เรียบร้อยแล้ว (อย่าลืมอัปเดตในเครื่อง Mac ที่ ~/.config/sena-hub/config.env)';
        $_SESSION['message_type'] = 'success';
        header('Location: ' . BASE_URL . '/admin/gdrive_storage.php#ai-publisher');
        exit;
    }
}

$cfg = gdriveGetConfig($db, true);
$aiPubCfg = gdriveGetAiPublisherConfig($db, true);
$defaults = gdriveDefaultFolders();
$serverUsage = gdriveScanServerUploads();
$migratable = gdriveCountMigratableLocalRecords($db);
$totalMigratable = array_sum($migratable);
$appsScriptCode = gdriveGenerateAppsScriptCode($cfg);
$currentDeploymentId = '';
if (preg_match('#/macros/s/([A-Za-z0-9_-]{20,180})/exec#i', (string)$cfg['apps_script_url'], $dmCur)) {
    $currentDeploymentId = $dmCur[1];
}
$csrf = getCsrfToken();

$driveFolderCards = [
    ['code' => '01', 'title' => 'คู่มือ / แนวทาง สกร.', 'info' => $defaults['categories']['คู่มือ/แนวทาง สกร.'], 'badge' => 'เอกสาร/ดาวน์โหลด'],
    ['code' => '02', 'title' => 'นโยบาย / แผนการศึกษา', 'info' => $defaults['categories']['นโยบาย/แผนการศึกษา'], 'badge' => 'เอกสาร/ดาวน์โหลด'],
    ['code' => '03', 'title' => 'พ.ร.บ. / กฎหมายการศึกษา', 'info' => $defaults['categories']['พ.ร.บ./กฎหมายการศึกษา'], 'badge' => 'เอกสาร/ดาวน์โหลด'],
    ['code' => '04', 'title' => 'ข้าราชการครู / วPA', 'info' => $defaults['categories']['ข้าราชการครู/วPA'], 'badge' => 'เอกสาร/ดาวน์โหลด'],
    ['code' => '05', 'title' => 'พนักงานราชการ / สิทธิประโยชน์', 'info' => $defaults['categories']['พนักงานราชการ/สิทธิประโยชน์'], 'badge' => 'เอกสาร/ดาวน์โหลด'],
    ['code' => '06', 'title' => 'เรื่องน่ารู้พระราชประวัติ ร.9', 'info' => $defaults['categories']['เรื่องน่ารู้พระราชประวัติ ร.9'], 'badge' => 'เอกสาร/ดาวน์โหลด'],
    ['code' => '07', 'title' => 'ประกาศจัดซื้อจัดจ้าง', 'info' => $defaults['modules']['procurement'], 'badge' => 'จัดซื้อจัดจ้าง'],
    ['code' => '08', 'title' => 'รายงานผลประจำเดือน', 'info' => $defaults['modules']['monthly_reports'], 'badge' => 'รายงานผล'],
    ['code' => '09', 'title' => 'ข่าวประชาสัมพันธ์ และสื่อ', 'info' => $defaults['modules']['news'], 'badge' => 'ข่าว/จดหมายข่าว/บทความ'],
    ['code' => '10', 'title' => 'คำสั่ง และหนังสือราชการ', 'info' => $defaults['modules']['orders'], 'badge' => 'เอกสาร/ดาวน์โหลด'],
    ['code' => '11', 'title' => 'เอกสารทั่วไป และหมวดเพิ่มเติม', 'info' => $defaults['modules']['general'], 'badge' => 'ทั่วไป'],
];

$moduleLabels = [
    'downloads' => ['label' => 'เอกสาร / ดาวน์โหลด', 'folder' => 'แยกตามโฟลเดอร์หมวดหมู่ 01–11'],
    'procurement_notices' => ['label' => 'ประกาศจัดซื้อจัดจ้าง', 'folder' => '07_ประกาศจัดซื้อจัดจ้าง'],
    'monthly_reports' => ['label' => 'รายงานผลประจำเดือน (PDF/ภาพปก)', 'folder' => '08_รายงานผลประจำเดือน'],
    'news' => ['label' => 'ข่าวประชาสัมพันธ์ (บนเว็บไซต์)', 'folder' => '09_ข่าวประชาสัมพันธ์_และสื่อ'],
    'newsletters' => ['label' => 'จดหมายข่าว', 'folder' => '09_ข่าวประชาสัมพันธ์_และสื่อ'],
    'articles' => ['label' => 'บทความ', 'folder' => '09_ข่าวประชาสัมพันธ์_และสื่อ'],
];

include __DIR__ . '/includes/admin_header.php';
include __DIR__ . '/includes/admin_sidebar.php';
?>

<?php if ($message): ?>
<div class="alert alert-<?= e($messageType) ?>">
    <i data-lucide="<?= $messageType === 'danger' ? 'alert-circle' : 'check-circle' ?>" style="width:18px;height:18px;flex-shrink:0"></i>
    <span><?= e($message) ?></span>
</div>
<?php endif; ?>

<!-- Hero Summary Strip -->
<section class="gd-hero-grid">
    <div class="gd-kpi-card <?= $cfg['is_connected'] ? 'is-connected' : 'is-pending' ?>">
        <div class="gd-kpi-head">
            <span class="gd-kpi-icon"><i data-lucide="<?= $cfg['is_connected'] ? 'cloud' : 'cloud-off' ?>"></i></span>
            <span class="gd-pill <?= $cfg['is_connected'] ? 'is-ok' : 'is-warn' ?>">
                <?= $cfg['is_connected'] ? 'เชื่อมต่อ Google Drive แล้ว' : 'รอวาง Web App URL (1 นาที)' ?>
            </span>
        </div>
        <h3>โฟลเดอร์หลัก: sena_hub</h3>
        <p class="gd-kpi-sub">ID: <code><?= e($cfg['root_folder_id']) ?></code></p>
        <div class="gd-kpi-actions">
            <a href="<?= e($cfg['root_folder_url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline">
                <i data-lucide="external-link" style="width:14px;height:14px"></i> เปิดโฟลเดอร์ Drive
            </a>
            <?php if ($cfg['is_connected']): ?>
            <form method="POST" style="display:inline;margin:0;">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="form_action" value="test_connection">
                <button type="submit" class="btn btn-sm btn-primary"><i data-lucide="wifi" style="width:14px;height:14px"></i> ทดสอบเชื่อมต่อ</button>
            </form>
            <?php endif; ?>
        </div>
    </div>

    <div class="gd-kpi-card">
        <div class="gd-kpi-head">
            <span class="gd-kpi-icon is-purple"><i data-lucide="hard-drive"></i></span>
            <span class="gd-pill is-info">พื้นที่เซิร์ฟเวอร์</span>
        </div>
        <h3><?= e(formatBytes($serverUsage['total_bytes'])) ?></h3>
        <p class="gd-kpi-sub">ไฟล์ในโฟลเดอร์ <code>uploads/</code> ทั้งหมด <?= number_format($serverUsage['total_files']) ?> ไฟล์</p>
        <div class="gd-kpi-actions">
            <a href="#migration" class="btn btn-sm btn-outline">
                <i data-lucide="arrow-up-from-line" style="width:14px;height:14px"></i>
                ย้ายขึ้น Drive (<?= number_format($totalMigratable) ?> รายการ)
            </a>
        </div>
    </div>

    <div class="gd-kpi-card">
        <div class="gd-kpi-head">
            <span class="gd-kpi-icon is-emerald"><i data-lucide="folder-tree"></i></span>
            <span class="gd-pill is-ok">จัดหมวดหมู่อัตโนมัติ</span>
        </div>
        <h3><?= count($driveFolderCards) + count($cfg['custom_doc_categories']) ?> โฟลเดอร์</h3>
        <p class="gd-kpi-sub">แยกเอกสาร สกร. จัดซื้อจัดจ้าง รายงานผล และข่าวประชาสัมพันธ์</p>
        <div class="gd-kpi-actions">
            <a href="#categories" class="btn btn-sm btn-outline">
                <i data-lucide="folder-plus" style="width:14px;height:14px"></i> เพิ่มหมวดหมู่ใหม่
            </a>
        </div>
    </div>
</section>

<?php if (is_array($testResult) && !empty($testResult['success'])): ?>
<div class="card" style="margin-bottom:20px;border-color:#86efac;background:#f0fdf4;">
    <div class="card-body" style="display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;padding:16px 20px;">
        <div>
            <strong style="color:#166534;">เชื่อมต่อโฟลเดอร์ “<?= e($testResult['folder_name']) ?>” สำเร็จ!</strong>
            <div style="font-size:.86rem;color:#15803d;margin-top:3px;">
                พบโฟลเดอร์ย่อย <?= (int)$testResult['subfolder_count'] ?> โฟลเดอร์
                <?php if (!empty($testResult['storage_limit'])): ?>
                    · พื้นที่ Google Drive ใช้ไป <?= e(formatBytes((int)$testResult['storage_used'])) ?> / <?= e(formatBytes((int)$testResult['storage_limit'])) ?>
                <?php endif; ?>
            </div>
        </div>
        <a href="<?= e($testResult['folder_url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-primary">เปิดใน Google Drive ↗</a>
    </div>
</div>
<?php endif; ?>

<!-- Main 2-Column Setup & Apps Script Wizard -->
<div class="gd-two-col">
    <!-- Left: Configuration Form -->
    <div class="card">
        <div class="card-header">
            <h2><i data-lucide="sliders-horizontal" style="width:18px;height:18px;vertical-align:middle;margin-right:6px"></i>ตั้งค่าการเชื่อมต่อและโมดูลเก็บไฟล์</h2>
        </div>
        <div class="card-body">
            <form method="POST" data-gdrive-config-form data-no-font-size-controls>
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="form_action" value="save_and_test">
                <input type="hidden" name="bridge_deployment_id" id="gdriveDeploymentId" value="<?= e($currentDeploymentId) ?>">

                <div class="form-group">
                    <label for="gdriveDeploymentInput">Google Apps Script Web App URL หรือ Deployment ID *</label>
                    <input type="text" id="gdriveDeploymentInput" class="form-control" value="<?= e($cfg['apps_script_url']) ?>" placeholder="วางลิงก์ https://script.google.com/macros/s/AKfycb.../exec หรือรหัส AKfycb..." autocomplete="off">
                    <small id="gdriveDeploymentHint" style="color:<?= $currentDeploymentId !== '' ? '#15803d' : 'var(--admin-text-muted)' ?>;display:block;margin-top:4px;">
                        <?php if ($currentDeploymentId !== ''): ?>
                            ✓ เชื่อมต่อ Deployment ID: <code><?= e($currentDeploymentId) ?></code> (ส่งเฉพาะรหัสอย่างปลอดภัยไม่ติด Firewall/ModSecurity ของเซิร์ฟเวอร์)
                        <?php else: ?>
                            วางลิงก์ Web App เต็มหรือรหัส Deployment ID (<code>AKfycb...</code>) ระบบจะดึงเฉพาะรหัสส่งบันทึกอย่างปลอดภัยไม่ติด 403 Firewall บนโฮสต์จริง
                        <?php endif; ?>
                    </small>
                </div>

                <div class="form-group">
                    <label for="gdriveRootFolderInput">รหัสโฟลเดอร์หลัก Google Drive (Root Folder ID)</label>
                    <input type="text" id="gdriveRootFolderInput" name="root_folder_id" class="form-control" value="<?= e($cfg['root_folder_id']) ?>" required>
                    <small style="color:var(--admin-text-muted);display:block;margin-top:4px;">วางได้ทั้ง Folder ID หรือวางลิงก์เต็ม ระบบจะตัดเอา ID ให้อัตโนมัติ</small>
                </div>

                <div class="form-group">
                    <label for="gdriveBridgeToken">รหัสความปลอดภัย (API Secret) * — ต้องตรงกับ <code>API_SECRET</code> ใน Apps Script</label>
                    <div style="display:flex;gap:8px;align-items:center;">
                        <input type="text" id="gdriveBridgeToken" name="bridge_token" class="form-control" value="<?= e($cfg['api_secret']) ?>" required style="font-family:monospace;font-size:.82rem;">
                        <button type="button" class="btn btn-sm btn-outline" data-copy-target="#gdriveBridgeToken" title="คัดลอกรหัส">
                            <i data-lucide="copy" style="width:14px;height:14px"></i> คัดลอก
                        </button>
                    </div>
                    <small style="color:var(--admin-text-muted);display:block;margin-top:4px;">หาก Deploy Apps Script ไว้แล้ว ให้วางค่า <code>API_SECRET</code> จากไฟล์ <code>Code.gs</code> ลงในช่องนี้แล้วกดบันทึก (ใช้ร่วมกันได้ทั้ง MAMP และโฮสต์จริง)</small>
                </div>

                <div class="toggle-grid" style="margin-top:16px;">
                    <div class="toggle-field">
                        <div class="toggle-copy">
                            <strong>เอกสารและดาวน์โหลด</strong>
                            <span>อัปโหลด PDF/Word/Excel ตรงเข้าโฟลเดอร์ตามหมวดหมู่ (01–11)</span>
                        </div>
                        <label class="toggle-switch">
                            <input type="checkbox" name="enable_downloads" value="1" <?= $cfg['enable_downloads'] ? 'checked' : '' ?>>
                            <span class="toggle-slider"></span>
                        </label>
                    </div>
                    <div class="toggle-field">
                        <div class="toggle-copy">
                            <strong>ประกาศจัดซื้อจัดจ้าง</strong>
                            <span>เก็บไฟล์ประกาศเชิญชวน ราคากลาง ผู้ชนะ ใน <code>07_ประกาศจัดซื้อจัดจ้าง</code></span>
                        </div>
                        <label class="toggle-switch">
                            <input type="checkbox" name="enable_procurement" value="1" <?= $cfg['enable_procurement'] ? 'checked' : '' ?>>
                            <span class="toggle-slider"></span>
                        </label>
                    </div>
                    <div class="toggle-field">
                        <div class="toggle-copy">
                            <strong>ข่าวประชาสัมพันธ์ (ไม่ใช่ Facebook) / จดหมายข่าว / บทความ / รูปในเนื้อหา</strong>
                            <span>เก็บรูปปกข่าว อัลบั้มกริด และคลังสื่อใน <code>09_ข่าวประชาสัมพันธ์_และสื่อ</code></span>
                        </div>
                        <label class="toggle-switch">
                            <input type="checkbox" name="enable_news" value="1" <?= $cfg['enable_news'] ? 'checked' : '' ?>>
                            <span class="toggle-slider"></span>
                        </label>
                    </div>
                    <div class="toggle-field">
                        <div class="toggle-copy">
                            <strong>รายงานผลประจำเดือน</strong>
                            <span>เก็บไฟล์ PDF และภาพปกรายงานผลใน <code>08_รายงานผลประจำเดือน</code></span>
                        </div>
                        <label class="toggle-switch">
                            <input type="checkbox" name="enable_reports" value="1" <?= $cfg['enable_reports'] ? 'checked' : '' ?>>
                            <span class="toggle-slider"></span>
                        </label>
                    </div>
                    <div class="toggle-field">
                        <div class="toggle-copy">
                            <strong>พักลงเซิร์ฟเวอร์สำรองเมื่อ Drive ขัดข้อง</strong>
                            <span>ป้องกันงานสะดุดหาก Google ขัดข้องชั่วคราว (ย้ายขึ้น Drive ภายหลังได้)</span>
                        </div>
                        <label class="toggle-switch">
                            <input type="checkbox" name="fallback_local" value="1" <?= $cfg['fallback_local'] ? 'checked' : '' ?>>
                            <span class="toggle-slider"></span>
                        </label>
                    </div>
                </div>

                <div class="form-actions" style="margin-top:18px;display:flex;gap:10px;flex-wrap:wrap;">
                    <button type="submit" class="btn btn-primary">
                        <i data-lucide="save" style="width:16px;height:16px"></i> บันทึกและทดสอบเชื่อมต่อ
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Right: 1-Minute Apps Script Setup Wizard -->
    <div class="card">
        <div class="card-header">
            <h2><i data-lucide="sparkles" style="width:18px;height:18px;vertical-align:middle;margin-right:6px"></i>วิธีเชื่อม Google Drive ใน 1 นาที (ฟรี ไม่มีวันหมดอายุ)</h2>
            <a href="https://script.google.com/home/projects/create" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline">
                เปิด Apps Script ↗
            </a>
        </div>
        <div class="card-body">
            <ol class="gd-steps-list">
                <li>กดปุ่ม <strong>เปิด Apps Script ↗</strong> ด้านบน (ด้วยบัญชีเจ้าของโฟลเดอร์ <code>sena_hub</code>)</li>
                <li>กดปุ่ม <strong>คัดลอกโค้ด Apps Script</strong> ด้านล่าง แล้ววางทับโค้ดทั้งหมดในไฟล์ <code>Code.gs</code> จากนั้นกดบันทึก</li>
                <li>กด <strong>ทำให้ใช้งานได้ (Deploy) → การทำให้ใช้งานได้รายการใหม่ → เว็บแอป</strong><br>
                    ตั้งค่า <strong>ดำเนินการในฐานะ: ฉัน (Me)</strong> และ <strong>ผู้ที่มีสิทธิ์เข้าถึง: ทุกคน (Anyone)</strong> แล้วกดอนุญาตสิทธิ์</li>
                <li>นำ <strong>URL ของเว็บแอป</strong> (<code>https://script.google.com/macros/s/.../exec</code>) มาวางในช่องด้านซ้าย แล้วกด <strong>บันทึกและทดสอบเชื่อมต่อ</strong></li>
            </ol>

            <div class="gd-code-toolbar">
                <span>โค้ด <code>Code.gs</code> พร้อมใช้งาน (ใส่ Folder ID และ Secret ให้แล้ว)</span>
                <button type="button" class="btn btn-sm btn-primary" data-copy-target="#gdriveAppsScriptCode">
                    <i data-lucide="copy" style="width:14px;height:14px"></i> คัดลอกโค้ด Apps Script
                </button>
            </div>
            <textarea id="gdriveAppsScriptCode" class="gd-code-box" readonly rows="13"><?= e($appsScriptCode) ?></textarea>

            <form method="POST" style="margin-top:10px;display:flex;justify-content:flex-end;" onsubmit="return confirm('หากสร้าง API Secret ใหม่ ต้องนำโค้ดไป Deploy ใน Apps Script ใหม่ด้วย ยืนยันหรือไม่?');">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="form_action" value="regen_secret">
                <button type="submit" class="btn btn-sm btn-outline">สร้างรหัส Secret ใหม่</button>
            </form>
        </div>
    </div>
</div>

<!-- Folder Map & Dynamic Category Management -->
<div class="card" id="categories" style="margin-top:20px;">
    <div class="card-header">
        <h2><i data-lucide="folder-tree" style="width:18px;height:18px;vertical-align:middle;margin-right:6px"></i>โครงสร้างโฟลเดอร์ Google Drive และจัดการหมวดหมู่เพิ่มเติม</h2>
    </div>
    <div class="card-body">
        <div class="gd-folder-grid">
            <?php foreach ($driveFolderCards as $fc): ?>
            <a class="gd-folder-tile" href="<?= e($fc['info']['url']) ?>" target="_blank" rel="noopener noreferrer">
                <span class="gd-folder-num"><?= e($fc['code']) ?></span>
                <div class="gd-folder-meta">
                    <strong><?= e($fc['title']) ?></strong>
                    <small><?= e($fc['badge']) ?> · <?= e($fc['info']['name']) ?></small>
                </div>
                <i data-lucide="external-link" style="width:14px;height:14px;flex-shrink:0;opacity:.55"></i>
            </a>
            <?php endforeach; ?>
            <?php foreach ($cfg['custom_doc_categories'] as $cName):
                $cFolder = $cfg['folder_map'][$cName] ?? null;
                $cUrl = !empty($cFolder['url']) ? $cFolder['url'] : $cfg['root_folder_url'];
            ?>
            <div class="gd-folder-tile is-custom">
                <span class="gd-folder-num">+</span>
                <div class="gd-folder-meta">
                    <strong><a href="<?= e($cUrl) ?>" target="_blank" rel="noopener noreferrer" style="color:inherit;text-decoration:none;"><?= e($cName) ?> ↗</a></strong>
                    <small><?= !empty($cFolder['id']) ? 'สร้างโฟลเดอร์บน Drive แล้ว' : 'สร้างโฟลเดอร์อัตโนมัติเมื่ออัปโหลดไฟล์แรก' ?></small>
                </div>
                <form method="POST" style="margin:0;" onsubmit="return confirm('ลบหมวดหมู่ “<?= e($cName) ?>” ออกจากรายการ?');">
                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                    <input type="hidden" name="form_action" value="delete_doc_category">
                    <input type="hidden" name="category_name" value="<?= e($cName) ?>">
                    <button type="submit" class="btn btn-sm btn-outline" style="padding:4px 8px;" title="ลบหมวดหมู่"><i data-lucide="trash-2" style="width:13px;height:13px"></i></button>
                </form>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="gd-cat-forms">
            <form method="POST" class="gd-inline-card">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="form_action" value="add_doc_category">
                <h3><i data-lucide="folder-plus" style="width:16px;height:16px"></i> เพิ่มหมวดหมู่เอกสารใหม่ (+ สร้างโฟลเดอร์ Drive)</h3>
                <p>แสดงในหน้าจัดการเอกสาร หน้าแรก และคลังเอกสารดาวน์โหลดทันที</p>
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <input type="text" name="category_name" class="form-control" style="flex:1 1 220px;" placeholder="เช่น งานประกันคุณภาพ SAR, การเงินและพัสดุ, งานทะเบียน" maxlength="80" required>
                    <button type="submit" class="btn btn-primary btn-sm"><i data-lucide="plus" style="width:15px;height:15px"></i> เพิ่มหมวดเอกสาร</button>
                </div>
            </form>

            <form method="POST" class="gd-inline-card">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="form_action" value="add_proc_type">
                <h3><i data-lucide="tags" style="width:16px;height:16px"></i> เพิ่มหมวดหมู่ประกาศจัดซื้อจัดจ้าง</h3>
                <p>เพิ่มประเภทประกาศใหม่ได้เอง นอกเหนือจาก 5 ประเภทมาตรฐาน</p>
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <input type="text" name="proc_label" class="form-control" style="flex:1 1 180px;" placeholder="เช่น ประกาศยกเลิก, สัญญาจ้าง, TOR" maxlength="60" required>
                    <select name="proc_tone" class="form-control" style="width:125px;">
                        <option value="teal">สีเขียวมิ้นต์</option>
                        <option value="blue">สีน้ำเงิน</option>
                        <option value="emerald">สีเขียว</option>
                        <option value="purple">สีม่วง</option>
                        <option value="amber">สีส้มทอง</option>
                        <option value="indigo">สีคราม</option>
                        <option value="rose">สีแดงกุหลาบ</option>
                    </select>
                    <button type="submit" class="btn btn-primary btn-sm"><i data-lucide="plus" style="width:15px;height:15px"></i> เพิ่มหมวดจัดซื้อฯ</button>
                </div>
                <?php if (!empty($cfg['custom_procurement_types'])): ?>
                <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:10px;">
                    <?php foreach ($cfg['custom_procurement_types'] as $pSlug => $pMeta): ?>
                        <span class="badge badge-info" style="display:inline-flex;align-items:center;gap:6px;">
                            <?= e($pMeta['label'] ?? $pSlug) ?>
                            <button type="submit" formnovalidate name="form_action" value="delete_proc_type" onclick="this.form.querySelector('[name=proc_slug]').value='<?= e($pSlug) ?>';return confirm('ลบหมวดหมู่นี้?');" style="border:0;background:none;color:inherit;cursor:pointer;padding:0;font-weight:800;">×</button>
                        </span>
                    <?php endforeach; ?>
                    <input type="hidden" name="proc_slug" value="">
                </div>
                <?php endif; ?>
            </form>
        </div>
    </div>
</div>

<!-- Server Space Cleanup & 1-Click Migration to Google Drive -->
<div class="card" id="migration" style="margin-top:20px;">
    <div class="card-header">
        <h2><i data-lucide="arrow-up-from-line" style="width:18px;height:18px;vertical-align:middle;margin-right:6px"></i>ย้ายไฟล์เดิมจากเซิร์ฟเวอร์ขึ้น Google Drive (คืนพื้นที่โฮสต์)</h2>
    </div>
    <div class="card-body">
        <div class="gd-two-col" style="gap:18px;">
            <div>
                <h3 style="margin:0 0 10px;font-size:.96rem;">รายการที่ยังเก็บไฟล์บนเซิร์ฟเวอร์</h3>
                <table class="data-table">
                    <thead><tr><th>โมดูล</th><th>ปลายทาง Drive</th><th>ค้างบนเซิร์ฟเวอร์</th><th>จัดการ</th></tr></thead>
                    <tbody>
                        <?php foreach ($moduleLabels as $tbl => $info): $cnt = (int)($migratable[$tbl] ?? 0); ?>
                        <tr>
                            <td><strong><?= e($info['label']) ?></strong></td>
                            <td><small><?= e($info['folder']) ?></small></td>
                            <td>
                                <span class="badge <?= $cnt > 0 ? 'badge-warning' : 'badge-success' ?>">
                                    <?= $cnt > 0 ? number_format($cnt) . ' รายการ' : 'ย้ายครบแล้ว' ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($cnt > 0 && $cfg['is_connected']): ?>
                                <form method="POST" style="margin:0;" onsubmit="return confirm('ย้ายไฟล์ชุดละ 10 รายการของ “<?= e($info['label']) ?>” ขึ้น Google Drive และลบไฟล์เดิมบนเซิร์ฟเวอร์เพื่อคืนพื้นที่?');">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                                    <input type="hidden" name="form_action" value="migrate_module">
                                    <input type="hidden" name="table" value="<?= e($tbl) ?>">
                                    <button type="submit" class="btn btn-sm btn-primary">ย้ายขึ้น Drive (ชุดละ 10)</button>
                                </form>
                                <?php elseif ($cnt > 0): ?>
                                    <small style="color:var(--admin-text-muted);">รอเชื่อม Apps Script</small>
                                <?php else: ?>
                                    <small style="color:#16a34a;">✓ ประหยัดพื้นที่แล้ว</small>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div>
                <h3 style="margin:0 0 10px;font-size:.96rem;">สรุปพื้นที่โฟลเดอร์ <code>uploads/</code> บนเซิร์ฟเวอร์</h3>
                <?php if (!empty($serverUsage['groups'])): ?>
                <div class="gd-usage-list">
                    <?php $maxB = max(1, (int)$serverUsage['total_bytes']); ?>
                    <?php foreach (array_slice($serverUsage['groups'], 0, 10) as $grp):
                        $pct = min(100, round(($grp['bytes'] / $maxB) * 100));
                    ?>
                    <div class="gd-usage-row">
                        <div class="gd-usage-top">
                            <strong>uploads/<?= e($grp['name']) ?></strong>
                            <span><?= e(formatBytes($grp['bytes'])) ?> (<?= number_format($grp['files']) ?> ไฟล์)</span>
                        </div>
                        <div class="gd-usage-bar"><span style="width:<?= $pct ?>%"></span></div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                    <p style="color:var(--admin-text-muted);">ยังไม่พบไฟล์ในโฟลเดอร์ uploads/</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- AI Auto-Publisher API (สำหรับสกิล sena-web-publisher) -->
<div class="card" id="ai-publisher" style="margin-top:20px;">
    <div class="card-header">
        <h2><i data-lucide="bot" style="width:18px;height:18px;vertical-align:middle;margin-right:6px"></i>AI Auto-Publisher API (อัปโหลดเอกสารและข่าวผ่านแชท AI)</h2>
        <span class="gd-pill <?= $aiPubCfg['enabled'] ? 'is-ok' : 'is-warn' ?>">
            <?= $aiPubCfg['enabled'] ? 'เปิดใช้งานพร้อมรับคำสั่ง AI' : 'ปิดใช้งานอยู่' ?>
        </span>
    </div>
    <div class="card-body">
        <div class="gd-two-col" style="gap:20px;">
            <form method="POST" data-no-font-size-controls>
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="form_action" value="save_ai_publisher">

                <div class="toggle-grid" style="margin-bottom:14px;">
                    <div class="toggle-field">
                        <div class="toggle-copy">
                            <strong>เปิดใช้งาน AI Auto-Publisher API</strong>
                            <span>ให้สกิล <code>sena-web-publisher</code> อัปโหลดไฟล์เข้า Drive และโพสต์ลงเว็บได้ทันทีโดยไม่ต้องล็อกอินหลังบ้าน</span>
                        </div>
                        <label class="toggle-switch">
                            <input type="checkbox" name="ai_publish_enabled" value="1" <?= $aiPubCfg['enabled'] ? 'checked' : '' ?>>
                            <span class="toggle-slider"></span>
                        </label>
                    </div>
                </div>

                <div class="form-group">
                    <label>Endpoint URL</label>
                    <div style="display:flex;gap:8px;align-items:center;">
                        <input type="text" class="form-control" value="<?= e($aiPubCfg['endpoint_url']) ?>" readonly style="font-family:monospace;font-size:.82rem;">
                        <button type="button" class="btn btn-sm btn-outline" data-copy-text="<?= e($aiPubCfg['endpoint_url']) ?>">
                            <i data-lucide="copy" style="width:14px;height:14px"></i> คัดลอก
                        </button>
                    </div>
                </div>

                <div class="form-group">
                    <label for="aiPubTokenInput">AI API Token (Header: <code>X-Sena-Api-Key</code>)</label>
                    <div style="display:flex;gap:8px;align-items:center;">
                        <input type="text" id="aiPubTokenInput" name="ai_pub_token" class="form-control" value="<?= e($aiPubCfg['token']) ?>" required style="font-family:monospace;font-size:.8rem;">
                        <button type="button" class="btn btn-sm btn-outline" data-copy-target="#aiPubTokenInput">
                            <i data-lucide="copy" style="width:14px;height:14px"></i> คัดลอก
                        </button>
                    </div>
                    <small style="color:var(--admin-text-muted);display:block;margin-top:4px;">สามารถวาง Token เดียวกันทั้งบน MAMP และโฮสต์จริงได้ เก็บเป็นความลับห้ามเปิดเผยต่อสาธารณะ</small>
                </div>

                <div class="form-actions" style="display:flex;gap:8px;flex-wrap:wrap;">
                    <button type="submit" class="btn btn-primary btn-sm"><i data-lucide="save" style="width:15px;height:15px"></i> บันทึกการตั้งค่า API</button>
                    <button type="submit" formnovalidate name="form_action" value="regen_ai_token" class="btn btn-outline btn-sm" onclick="return confirm('สร้าง AI API Token ใหม่? Token เดิมจะใช้ไม่ได้ทันที');">สร้าง Token ใหม่</button>
                </div>
            </form>

            <div>
                <h3 style="margin:0 0 8px;font-size:.94rem;">วิธีเชื่อมกับสกิล <code>sena-web-publisher</code> บนเครื่อง Mac</h3>
                <p style="margin:0 0 10px;font-size:.82rem;color:#475569;line-height:1.55;">
                    รองรับคำสั่งแชท AI ครบทั้ง <strong>เอกสาร/คู่มือ, ประกาศจัดซื้อจัดจ้าง, ข่าวประชาสัมพันธ์ (+อัลบั้มรูป), จดหมายข่าว, บทความ, รายงานผลประจำเดือน และปฏิทินงาน</strong>
                </p>
                <?php
                $envSnippet = "SENA_API_URL=\"" . $aiPubCfg['endpoint_url'] . "\"\nSENA_API_TOKEN=\"" . $aiPubCfg['token'] . "\"";
                ?>
                <div class="gd-code-toolbar">
                    <span>บันทึกไว้ที่ <code>~/.config/sena-hub/config.env</code></span>
                    <button type="button" class="btn btn-sm btn-outline" data-copy-target="#aiEnvSnippet">
                        <i data-lucide="copy" style="width:14px;height:14px"></i> คัดลอก config.env
                    </button>
                </div>
                <textarea id="aiEnvSnippet" class="gd-code-box" readonly rows="3"><?= e($envSnippet) ?></textarea>
                <small style="display:block;margin-top:8px;color:#64748b;">
                    ตัวอย่างคำสั่งในแชท AI: <em>“ช่วยลงประกาศจัดซื้อจัดจ้างจากไฟล์ PDF นี้ให้หน่อย”</em> หรือ <em>“เอารูปกิจกรรม 4 รูปนี้ลงข่าวประชาสัมพันธ์ขึ้นเว็บจริงเลย”</em>
                </small>
            </div>
        </div>
    </div>
</div>

    </div></main>
<script src="<?= e(assetUrl('admin/js/admin.js')) ?>"></script>
<script>lucide.createIcons();</script>
</body></html>
