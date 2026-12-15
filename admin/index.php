<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/sena_operations.php';
require_once __DIR__ . '/../includes/smart_documents.php';
requireLogin();

$adminTitle = 'ภาพรวมเว็บไซต์';
$adminBase = BASE_URL . '/admin/';
$db = getDB();
$facebookState = getFacebookNewsState($db);
$smartHealthy = smartAvailable($db);
$opsHealthy = senaOperationsReady($db);
$isAdmin = ($_SESSION['admin_role'] ?? '') === 'admin';
$reviewCount = 0;
$reviewItems = $recentOperations = [];
if ($smartHealthy) {
    $reviewCount = (int)$db->query("SELECT COUNT(*) FROM smart_documents d JOIN cms_pages p ON p.id=d.page_id
        WHERE d.stage='review' AND p.status<>'archived'")->fetchColumn();
    $reviewItems = $db->query("SELECT d.page_id,d.updated_at,p.title FROM smart_documents d JOIN cms_pages p ON p.id=d.page_id
        WHERE d.stage='review' AND p.status<>'archived' ORDER BY d.updated_at DESC,d.page_id DESC LIMIT 5")->fetchAll();
}
if ($opsHealthy && $isAdmin) {
    $recentOperations = $db->query('SELECT a.event,a.subject_id,a.created_at,u.fullname FROM sena_operator_audit a
        LEFT JOIN users u ON a.actor_id=u.id ORDER BY a.id DESC LIMIT 6')->fetchAll();
}
$backupDirectory = $isAdmin ? getenv('SENA_BACKUP_DIR') : false;
$backupMarker = $backupDirectory ? rtrim($backupDirectory,'/').'/last-success' : '';
$backupTime = $backupMarker !== '' && is_file($backupMarker) ? filemtime($backupMarker) : false;
$auditLabels = [
    'account_create'=>'เพิ่มบัญชี','account_update'=>'แก้ไขบัญชี','account_disable'=>'ระงับบัญชี',
    'account_enable'=>'เปิดใช้งานบัญชี','contact_status'=>'เปลี่ยนสถานะคำร้อง','theme'=>'บันทึกรูปแบบเว็บไซต์',
];
$facebookStatus = facebookNewsStatus($facebookState);
$newRequests = (int)$db->query("SELECT COUNT(*) FROM contact_requests WHERE status = 'new'")->fetchColumn();
$visits = getVisitorStats();
$stats = [
    ['ข่าวบนเว็บไซต์', (int)getCount('news'), 'newspaper', 'news.php'],
    ['ข้อความใหม่', $newRequests, 'inbox', 'contact_requests.php?status=new'],
    ['ไฟล์และเอกสาร', (int)getCount('downloads'), 'folder-open', 'downloads.php'],
    ['ยอดเข้าชมวันนี้', (int)$visits['today'], 'activity', ''],
];

$quickActions = [
    ['จัดการข่าว', 'ตรวจรายการข่าวและสถานะเผยแพร่', 'newspaper', 'news.php'],
    ['หน้าเว็บไซต์', 'เลือกหน้าและเปิด Smart Builder', 'layout-template', 'cms_pages.php'],
    ['เปลี่ยนแบนเนอร์', 'จัดภาพประชาสัมพันธ์หน้าแรก', 'image', 'banners.php'],
    ['จัดการเอกสาร', 'เพิ่มไฟล์และลิงก์ดาวน์โหลด', 'folder-open', 'downloads.php'],
];

$recentUpdates = $db->query("SELECT id, title, created_at, source FROM (
    SELECT id, title, created_at, 'news' AS source FROM news
    UNION ALL SELECT id, title, created_at, 'newsletter' AS source FROM newsletters
    UNION ALL SELECT id, title, created_at, 'article' AS source FROM articles
    UNION ALL SELECT id, title, created_at, 'report' AS source FROM operation_reports
) recent_content ORDER BY created_at DESC, source, id DESC LIMIT 6")->fetchAll();
$sourceLabels = [
    'news' => ['ข่าวประชาสัมพันธ์', 'newspaper', 'news.php'],
    'newsletter' => ['จดหมายข่าว', 'mail-open', 'newsletter.php'],
    'article' => ['บทความ', 'book-open', 'articles.php'],
    'report' => ['รายงานผลดำเนินงาน', 'clipboard-list', 'reports.php'],
];

include __DIR__ . '/includes/admin_header.php';
include __DIR__ . '/includes/admin_sidebar.php';
?>

<div class="workspace-dashboard">
    <section class="workspace-stats" aria-label="สถิติเบื้องต้น">
        <?php foreach ($stats as [$label, $value, $icon, $path]): ?>
            <article class="workspace-stat">
                <i data-lucide="<?= e($icon) ?>" aria-hidden="true"></i>
                <div><strong><?= number_format($value) ?></strong>
                    <?php if ($path !== ''): ?>
                        <a href="<?= e($adminBase . $path) ?>"><?= e($label) ?></a>
                    <?php else: ?>
                        <span><?= e($label) ?></span>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </section>

    <div class="workspace-dashboard-grid">
        <section class="workspace-panel" aria-labelledby="workspace-actions-title">
            <div class="workspace-panel-heading">
                <h2 id="workspace-actions-title">งานที่ใช้บ่อย</h2>
                <a class="btn btn-primary" href="<?= e($adminBase . 'news.php?action=add') ?>"><i data-lucide="plus" aria-hidden="true"></i> เพิ่มข่าว</a>
            </div>
            <div class="workspace-quick-actions">
                <?php foreach ($quickActions as [$label, $description, $icon, $path]): ?>
                    <a href="<?= e($adminBase . $path) ?>">
                        <span class="workspace-quick-icon"><i data-lucide="<?= e($icon) ?>" aria-hidden="true"></i></span>
                        <span class="workspace-quick-copy"><strong><?= e($label) ?></strong><small><?= e($description) ?></small></span>
                        <i data-lucide="chevron-right" aria-hidden="true"></i>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="workspace-social-panel" aria-labelledby="workspace-facebook-title">
            <span class="workspace-social-icon" aria-hidden="true"><?= renderSocialIcon('facebook', 24) ?></span>
            <h2 id="workspace-facebook-title">ข่าวจาก Facebook</h2>
            <span class="workspace-status workspace-status-<?= e($facebookStatus['tone']) ?>"><?= e($facebookStatus['label']) ?></span>
            <?php if ($facebookState['synced_at']): ?>
                <p><?= number_format($facebookState['post_count']) ?> โพสต์ <span aria-hidden="true">·</span> <?= e(facebookNewsSyncTime($facebookState['synced_at'])) ?></p>
            <?php endif; ?>
            <a href="<?= e($adminBase . 'facebook_news.php') ?>">จัดการการเชื่อมต่อ <i data-lucide="arrow-right" aria-hidden="true"></i></a>
        </section>
    </div>

    <div class="workspace-dashboard-grid">
        <section class="workspace-panel" aria-labelledby="workspace-review-title">
            <div class="workspace-panel-heading">
                <h2 id="workspace-review-title">เพจรอตรวจ <?= number_format($reviewCount) ?></h2>
                <a href="<?= e($adminBase.'cms_pages.php') ?>">หน้าเว็บไซต์ทั้งหมด</a>
            </div>
            <?php if (!$smartHealthy): ?>
                <p role="status">ยังไม่ติดตั้งตาราง Smart CMS</p>
            <?php elseif (!$reviewItems): ?>
                <p>ยังไม่มีฉบับร่างที่ส่งตรวจ</p>
            <?php else: ?>
                <ul class="workspace-recent-list">
                <?php foreach ($reviewItems as $item): ?>
                    <li><a href="<?= e($adminBase.'smart_builder.php?id='.(int)$item['page_id']) ?>">
                        <i data-lucide="file-check" aria-hidden="true"></i>
                        <strong><?= e($item['title']) ?></strong>
                        <time datetime="<?= e(substr($item['updated_at'],0,10)) ?>"><?= e(thaiDateShort($item['updated_at'])) ?></time>
                    </a></li>
                <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
        <section class="workspace-panel" aria-labelledby="workspace-system-title">
            <div class="workspace-panel-heading"><h2 id="workspace-system-title">สถานะระบบ</h2></div>
            <ul>
                <li>ฐานข้อมูล MySQL ตอบสนอง</li>
                <li>Smart Builder <?= $smartHealthy ? 'พร้อมใช้งาน' : 'รอติดตั้ง' ?></li>
                <li>ติดตามคำร้อง <?= $opsHealthy ? 'พร้อมใช้งาน' : 'รอติดตั้ง' ?></li>
                <?php if ($isAdmin): ?>
                <li>สำรองข้อมูลรายวัน <?= $backupTime ? 'ล่าสุด '.e(thaiDateShort(date('Y-m-d',$backupTime))) : ($backupDirectory ? 'ยังไม่มีผลสำรอง' : 'ยังไม่ได้กำหนดตารางงาน') ?></li>
                <?php endif; ?>
            </ul>
            <p><a href="<?= e($adminBase.'smart_settings.php') ?>">สถานะ Smart CMS และตรวจลิงก์</a></p>
        </section>
    </div>

    <?php if ($isAdmin && $opsHealthy): ?>
    <section class="workspace-panel">
        <div class="workspace-panel-heading"><h2>การเปลี่ยนแปลงล่าสุดโดยเจ้าหน้าที่</h2><a href="<?= e($adminBase.'site_users.php') ?>">จัดการบัญชี</a></div>
        <?php if (!$recentOperations): ?><p>ยังไม่มีการเปลี่ยนแปลงที่บันทึกไว้</p><?php else: ?>
        <ul>
            <?php foreach ($recentOperations as $row): ?>
            <li><?= e($auditLabels[$row['event']] ?? $row['event']) ?> · <?= e($row['fullname'] ?? 'บัญชีเดิม') ?> · <?= e(thaiDateShort($row['created_at'])) ?></li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </section>
    <?php endif; ?>

    <section class="workspace-panel workspace-recent" aria-labelledby="workspace-recent-title">
        <div class="workspace-panel-heading"><h2 id="workspace-recent-title">รายการล่าสุด</h2></div>
        <?php if ($recentUpdates): ?>
            <ul class="workspace-recent-list">
                <?php foreach ($recentUpdates as $update): ?>
                    <?php [$label, $icon, $path] = $sourceLabels[$update['source']]; ?>
                    <li>
                        <a href="<?= e($adminBase . $path . '?action=edit&id=' . (int)$update['id']) ?>">
                            <span class="workspace-quick-icon"><i data-lucide="<?= e($icon) ?>" aria-hidden="true"></i></span>
                            <span class="workspace-quick-copy"><strong><?= e($update['title']) ?></strong><small><?= e($label) ?></small></span>
                            <time datetime="<?= e(substr($update['created_at'], 0, 10)) ?>"><?= e(thaiDateShort($update['created_at'])) ?></time>
                            <i data-lucide="chevron-right" aria-hidden="true"></i>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="workspace-field-help">ยังไม่มีรายการ</p>
        <?php endif; ?>
    </section>
</div>

    </div>
</main>
<script src="<?= e(assetUrl('admin/js/admin.js')) ?>"></script>
<script>window.lucide?.createIcons();</script>
</body>
</html>
