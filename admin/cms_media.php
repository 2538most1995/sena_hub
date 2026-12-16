<?php
/**
 * Admin - CMS Media Library
 */
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/cms_media_usage.php';
requireLogin();

$adminTitle = 'คลังรูปภาพ';
$db = getDB();
$q = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 120) : '';
$folderId = max(0, (int)filter_input(INPUT_GET, 'folder_id', FILTER_VALIDATE_INT));
$requestedPage = max(1, (int)filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT));
$usageId = max(0, (int)filter_input(INPUT_GET, 'usage', FILTER_VALIDATE_INT));
$folders = cmsGetMediaFolders($db);
$library = cmsMediaLibraryPage($db, $q, $folderId, $requestedPage);
$assets = $library['assets'];
$page = $library['page'];
$url = static function (int $targetFolder, int $targetPage = 1, int $targetUsage = 0) use ($q): string {
    $query = http_build_query(array_filter(['q' => $q, 'folder_id' => $targetFolder, 'page' => $targetPage > 1 ? $targetPage : 0,
        'usage' => $targetUsage], static fn($value) => $value !== '' && $value !== 0));
    return buildAppUrl('admin/cms_media.php') . ($query === '' ? '' : '?' . $query);
};
$usageAsset = null;
$usage = [];
$usageError = '';
if ($usageId) {
    try {
        $usageAsset = cmsGetMediaAssetById($db, $usageId);
        if ($usageAsset) {
            $usage = cmsMediaUsage($db, $usageAsset);
        } else {
            $usageError = 'ไม่พบไฟล์ที่ต้องการตรวจสอบ';
        }
    } catch (PDOException) {
        error_log('Unable to read CMS media references.');
        $usageError = 'ตรวจสอบการใช้งานไฟล์ไม่สำเร็จ กรุณาลองอีกครั้ง';
    }
}

include __DIR__ . '/includes/admin_header.php';
include __DIR__ . '/includes/admin_sidebar.php';
?>

<div class="cms-dashboard-hero">
    <div>
        <h1>คลังรูปภาพ</h1>
        <p>อัปโหลด จัดโฟลเดอร์ และตรวจสอบว่ารูปถูกใช้อยู่ที่ไหน</p>
    </div>
    <div class="cms-hero-actions">
        <form data-cms-api-form action="api_cms.php" method="POST" class="cms-inline-action-form">
            <input type="hidden" name="action" value="sync_media_uploads">
            <button type="submit" class="btn btn-outline"><i data-lucide="refresh-cw" style="width:18px;height:18px"></i> ดึงรูปเก่าเข้าคลัง</button>
        </form>
        <a href="<?= BASE_URL ?>/admin/cms_pages.php" class="btn btn-outline"><i data-lucide="panel-top" style="width:18px;height:18px"></i> หน้าทั้งหมด</a>
    </div>
</div>

<section class="card cms-media-folder-card">
    <div class="card-header">
        <div>
            <h2>โฟลเดอร์รูปภาพ</h2>
            <p>สร้างหมวดรูปสำหรับจัดระเบียบคลัง เช่น ข่าวประชาสัมพันธ์ บุคลากร หรือแบนเนอร์</p>
        </div>
    </div>
    <div class="card-body">
        <form data-cms-api-form data-no-font-size-controls action="api_cms.php" method="POST" class="cms-folder-create-form">
            <input type="hidden" name="action" value="create_media_folder">
            <div class="form-group">
                <label for="media-folder-name">ชื่อโฟลเดอร์</label>
                <input id="media-folder-name" type="text" name="name" class="form-control" placeholder="เช่น ข่าวประชาสัมพันธ์" maxlength="120" required>
            </div>
            <div class="form-group">
                <label for="media-folder-slug">ชื่อโฟลเดอร์ในที่อยู่ไฟล์</label>
                <input id="media-folder-slug" type="text" name="slug" class="form-control" placeholder="เช่น news หรือ personnel" maxlength="120">
            </div>
            <button type="submit" class="btn btn-primary"><i data-lucide="folder-plus" style="width:18px;height:18px"></i> สร้างโฟลเดอร์</button>
        </form>
        <div class="cms-folder-chips" aria-label="กรองตามโฟลเดอร์">
            <a href="<?= e($url(0)) ?>" class="cms-folder-chip <?= $folderId === 0 ? 'active' : '' ?>" <?= $folderId === 0 ? 'aria-current="true"' : '' ?>>ทั้งหมด</a>
            <?php foreach ($folders as $folder): ?>
                <a href="<?= e($url((int)$folder['id'])) ?>" class="cms-folder-chip <?= $folderId === (int)$folder['id'] ? 'active' : '' ?>" <?= $folderId === (int)$folder['id'] ? 'aria-current="true"' : '' ?>>
                    <i data-lucide="folder" style="width:15px;height:15px"></i><?= e($folder['name']) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="card cms-media-upload-card">
    <div class="card-header">
        <h2>อัปโหลดรูปภาพ</h2>
    </div>
    <div class="card-body">
        <form data-cms-api-form data-no-font-size-controls action="api_cms.php" method="POST" enctype="multipart/form-data" class="cms-media-upload-form">
            <input type="hidden" name="action" value="upload_media">
            <label class="cms-upload-drop">
                <i data-lucide="upload-cloud"></i>
                <strong>เลือกไฟล์รูปภาพ</strong>
                <span>รองรับ JPG, PNG, WEBP, GIF ขนาดไม่เกิน 10MB</span>
                <span>รูปบุคลากรแนะนำ <?= PERSONNEL_PHOTO_SIZE ?></span>
                <span>ปรับขนาดและบีบอัด JPG, PNG และ WEBP เมื่ออัปโหลด</span>
                <input type="file" name="file" accept="image/png,image/jpeg,image/webp,image/gif" required>
            </label>
            <div class="form-group">
                <label for="media-upload-folder">โฟลเดอร์</label>
                <select id="media-upload-folder" name="folder_id" class="form-control">
                    <?php foreach ($folders as $folder): ?>
                        <option value="<?= (int)$folder['id'] ?>" <?= $folderId === (int)$folder['id'] ? 'selected' : '' ?>><?= e($folder['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="media-upload-alt">คำอธิบายภาพ</label>
                <input id="media-upload-alt" type="text" name="alt_text" class="form-control" placeholder="คำอธิบายรูปสำหรับการเข้าถึง" maxlength="255">
            </div>
            <button type="submit" class="btn btn-primary"><i data-lucide="upload" style="width:18px;height:18px"></i> อัปโหลด</button>
        </form>
    </div>
</section>

<?php if ($usageId): ?>
    <section class="card" id="file-usage" aria-labelledby="file-usage-title" tabindex="-1">
        <div class="card-header">
            <h2 id="file-usage-title">การใช้งานไฟล์</h2>
            <a class="btn btn-sm btn-outline" href="<?= e($url($folderId, $page)) ?>">ปิดรายละเอียด</a>
        </div>
        <div class="card-body">
            <?php if ($usageError !== ''): ?>
                <p role="alert"><?= e($usageError) ?></p>
            <?php elseif ($usageAsset): ?>
                <p><strong><?= e($usageAsset['original_name'] ?: $usageAsset['filename']) ?></strong></p>
                <p class="workspace-field-help">ตรวจสอบข้อมูลในเว็บไซต์ รวมถึงฉบับร่างและประวัติของ Smart Builder แสดงได้สูงสุด 20 รายการต่อประเภท</p>
                <?php if ($usage === []): ?>
                    <p>ไม่พบการอ้างอิงในข้อมูลที่ตรวจสอบ</p>
                <?php else: ?>
                    <?php foreach ($usage as $group): ?>
                        <h3><?= e($group['label']) ?></h3>
                        <ul>
                            <?php foreach ($group['rows'] as $reference): ?>
                                <?php
                                $title = $reference['title'] ?: 'รายการ #' . $reference['id'];
                                $route = $group['route'];
                                if (str_ends_with($route, '=')) {
                                    $route .= rawurlencode((string)$reference['id']);
                                }
                                ?>
                                <li><?php if ($route !== ''): ?><a href="<?= e(buildAppUrl($route)) ?>"><?= e($title) ?></a><?php else: ?><?= e($title) ?><?php endif; ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endforeach; ?>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>

<section class="card cms-page-library-card">
    <div class="card-header cms-page-library-head">
        <div>
            <h2>ไฟล์ทั้งหมด</h2>
            <p><?= number_format($library['total']) ?> รายการ<?= $q !== '' || $folderId !== 0 ? 'ตรงกับตัวกรอง' : 'ในคลังรูปภาพ' ?></p>
        </div>
        <form method="GET" class="cms-page-filter">
            <input type="search" name="q" class="form-control" value="<?= e($q) ?>" placeholder="ค้นหาชื่อไฟล์หรือคำอธิบายภาพ" aria-label="ค้นหาชื่อไฟล์หรือคำอธิบายภาพ" maxlength="120">
            <select name="folder_id" class="form-control" aria-label="เลือกโฟลเดอร์">
                <option value="0">ทุกโฟลเดอร์</option>
                <?php foreach ($folders as $folder): ?>
                    <option value="<?= (int)$folder['id'] ?>" <?= $folderId === (int)$folder['id'] ? 'selected' : '' ?>><?= e($folder['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-outline"><i data-lucide="search" aria-hidden="true" style="width:17px;height:17px"></i> ค้นหา</button>
        </form>
    </div>
    <div class="card-body">
        <div class="cms-media-grid">
            <?php foreach ($assets as $asset): ?>
                <article class="cms-media-card">
                    <?php $previewId = 'cmsMediaPreview' . (int)$asset['id']; ?>
                    <?php $settingsId = 'cmsMediaSettings' . (int)$asset['id']; ?>
                    <?php $focalX = max(0, min(100, (int)($asset['focal_x'] ?? 50))); ?>
                    <?php $focalY = max(0, min(100, (int)($asset['focal_y'] ?? 50))); ?>
                    <figure class="cms-media-focus-preview image-preview-enhanced" id="<?= e($previewId) ?>" data-image-position-preview style="--image-position-x:<?= $focalX ?>%;--image-position-y:<?= $focalY ?>%;">
                        <img src="<?= e(normalizeRichContentUrl($asset['path'])) ?>" alt="<?= e($asset['alt_text'] ?: $asset['original_name']) ?>" loading="lazy" decoding="async" style="object-position:<?= $focalX ?>% <?= $focalY ?>%;">
                    </figure>
                    <div class="cms-media-card-body">
                        <div class="cms-media-card-summary">
                            <div class="cms-media-card-title-row">
                                <strong><?= e($asset['original_name'] ?: $asset['filename']) ?></strong>
                                <?php if (!empty($asset['folder_name'])): ?>
                                    <span class="cms-media-folder-badge"><i data-lucide="folder" style="width:13px;height:13px"></i><?= e($asset['folder_name']) ?></span>
                                <?php endif; ?>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline cms-media-settings-toggle" data-media-settings-toggle aria-expanded="false" aria-controls="<?= e($settingsId) ?>">
                                <i data-lucide="settings" style="width:14px;height:14px"></i> <span data-media-settings-label>ตั้งค่า</span>
                            </button>
                        </div>
                        <div class="cms-media-settings-panel" id="<?= e($settingsId) ?>" data-media-settings-panel hidden>
                            <code><?= e($asset['path']) ?></code>
                            <small><?= (int)$asset['width'] ?>×<?= (int)$asset['height'] ?> · <?= e(formatBytes($asset['file_size'])) ?> · <?= e(thaiDate($asset['created_at'])) ?></small>
                            <form data-cms-api-form action="api_cms.php" method="POST" class="cms-media-inline-form">
                                <input type="hidden" name="action" value="update_media">
                                <input type="hidden" name="asset_id" value="<?= (int)$asset['id'] ?>">
                                <input type="text" name="original_name" class="form-control" value="<?= e($asset['original_name'] ?: $asset['filename']) ?>" aria-label="ชื่อไฟล์ในคลัง" maxlength="255">
                                <select name="folder_id" class="form-control" aria-label="โฟลเดอร์">
                                    <?php foreach ($folders as $folder): ?>
                                        <option value="<?= (int)$folder['id'] ?>" <?= (int)($asset['folder_id'] ?? 0) === (int)$folder['id'] ? 'selected' : '' ?>><?= e($folder['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="text" name="alt_text" class="form-control" value="<?= e($asset['alt_text']) ?>" aria-label="คำอธิบายภาพ" placeholder="คำอธิบายภาพ" maxlength="255">
                                <input type="hidden" name="focal_x" value="<?= $focalX ?>" data-image-position-axis="x" data-image-position-preview="<?= e($previewId) ?>">
                                <input type="hidden" name="focal_y" value="<?= $focalY ?>" data-image-position-axis="y" data-image-position-preview="<?= e($previewId) ?>">
                                <button type="submit" class="btn btn-sm btn-outline"><i data-lucide="save" style="width:14px;height:14px"></i> บันทึก</button>
                            </form>
                        </div>
                        <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;margin-top:6px;">
                            <a class="btn btn-sm btn-outline" href="<?= e($url($folderId, $page, (int)$asset['id'])) ?>#file-usage">ตรวจสอบการใช้งาน</a>
                            <form data-cms-api-form data-cms-confirm="ลบภาพนี้จากคลังสื่อและย้ายไฟล์ใน Google Drive / เซิร์ฟเวอร์ออกใช่หรือไม่?" action="api_cms.php" method="POST" style="margin:0;">
                                <input type="hidden" name="action" value="delete_media">
                                <input type="hidden" name="asset_id" value="<?= (int)$asset['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger" title="ลบภาพนี้"><i data-lucide="trash-2" style="width:14px;height:14px"></i> ลบภาพ</button>
                            </form>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
            <?php if (empty($assets)): ?>
                <div class="empty-state cms-empty-state">
                    <i data-lucide="images" style="width:44px;height:44px"></i>
                    <p>ยังไม่มีรูปภาพในคลัง หรือไม่พบจากคำค้นหา</p>
                </div>
            <?php endif; ?>
        </div>
        <?php if ($library['pages'] > 1): ?>
            <nav class="facebook-post-pagination" aria-label="หน้ารายการไฟล์">
                <?php if ($page > 1): ?><a class="btn btn-sm btn-outline" href="<?= e($url($folderId, $page - 1)) ?>">ก่อนหน้า</a><?php endif; ?>
                <span>หน้า <?= $page ?> / <?= $library['pages'] ?></span>
                <?php if ($page < $library['pages']): ?><a class="btn btn-sm btn-outline" href="<?= e($url($folderId, $page + 1)) ?>">ถัดไป</a><?php endif; ?>
            </nav>
        <?php endif; ?>
    </div>
</section>

    </div></main>
<script src="<?= e(assetUrl('admin/js/admin.js')) ?>"></script>
<script>lucide.createIcons();</script>
</body></html>
