<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/sena_operations.php';
requireLogin();

$adminTitle = 'ข่าวจาก Facebook';
$adminLoadRichEditor = false;
$adminLoadMediaPicker = false;
$db = getDB();
$adminUrl = BASE_URL . '/admin/facebook_news.php';
$canManageCredentials = ($_SESSION['admin_role'] ?? '') === 'admin';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $notice = ['tone' => 'danger', 'message' => 'คำขอไม่ถูกต้อง กรุณาลองอีกครั้ง'];
    $csrf = $_POST['csrf_token'] ?? '';
    if (is_string($csrf) && verifyCsrfToken($csrf)) {
        try {
            $action = $_POST['feed_action'] ?? '';
            if ($action === 'save') {
                if (!$canManageCredentials) {
                    http_response_code(403);
                    exit('บัญชีนี้ไม่มีสิทธิ์เปลี่ยนการเชื่อมต่อ Facebook');
                }
                $pageId = is_string($_POST['page_id'] ?? null) ? trim($_POST['page_id']) : '';
                $token = is_string($_POST['page_access_token'] ?? null) ? trim($_POST['page_access_token']) : '';
                $enabled = ($_POST['enabled'] ?? '') === '1';
                saveFacebookNewsSettings($db, $pageId, $token, $enabled);
                senaSafeAudit($db, 'facebook_settings', null, 'page=' . $pageId . ' enabled=' . ($enabled ? '1' : '0'));
                $notice = ['tone' => 'success', 'message' => 'บันทึกการตั้งค่าแล้ว'];
            }

            if ($action === 'cache_covers') {
                if (function_exists('set_time_limit')) {
                    set_time_limit(180);
                }
                $feedState = getFacebookNewsState($db);
                session_write_close();
                try {
                    $batch = facebookNewsBatchCacheCovers($db, $feedState['page_id'], 50);
                } finally {
                    session_start();
                }
                $notice = [
                    'tone' => $batch['cached'] > 0 ? 'success' : 'info',
                    'message' => 'แคชภาพปกใหม่สำเร็จ ' . number_format($batch['cached']) . ' โพสต์ (รวมแคชบนเซิร์ฟเวอร์แล้ว ' . number_format($batch['total_cached']) . ' ภาพ' . ($batch['failed'] > 0 ? ', ไม่มีภาพ/ข้าม ' . number_format($batch['failed']) : '') . ')',
                ];
            }

            if (in_array($action, ['sync', 'retry'], true) || ($action === 'save' && $enabled)) {
                if (function_exists('set_time_limit')) {
                    set_time_limit(120);
                }
                $full = $action === 'sync' || ($action === 'save' && getFacebookNewsState($db)['post_count'] === 0);
                session_write_close();
                try {
                    $state = syncFacebookNews($db, true, 'manual', $full);
                } finally {
                    session_start();
                }
                switch ($state['refresh']) {
                    case 'updated':
                        $notice = ['tone' => 'success', 'message' => 'อ่าน ' . number_format($state['fetched_count']) . ' โพสต์จาก Facebook คลังมีทั้งหมด ' . number_format($state['post_count']) . ' โพสต์'];
                        break;
                    case 'failed':
                        $notice = ['tone' => 'danger', 'message' => facebookNewsErrorMessage($state['error_code'])];
                        break;
                    case 'busy':
                        $notice = ['tone' => 'info', 'message' => 'ระบบกำลังอัปเดตโพสต์ กรุณาเปิดหน้านี้ใหม่เพื่อดูสถานะ'];
                        break;
                    default:
                        $notice = ['tone' => 'info', 'message' => 'ตรวจสอบโทเคนและเปิดการแสดงโพสต์ก่อนอัปเดต'];
                }
            }
        } catch (PDOException $error) {
            error_log('Unable to save or refresh the Facebook news feed.');
            $notice = ['tone' => 'danger', 'message' => 'ดำเนินการไม่สำเร็จ กรุณาลองอีกครั้ง'];
        } catch (InvalidArgumentException | RuntimeException $error) {
            $notice = ['tone' => 'danger', 'message' => $error->getMessage()];
        }
    }
    $_SESSION['facebook_news_notice'] = $notice;
    header('Location: ' . $adminUrl, true, 303);
    exit;
}

$state = getFacebookNewsState($db);
$status = facebookNewsStatus($state);
$history = getFacebookNewsSyncHistory($db, $state['page_id']);
$canSync = $state['enabled'] && $state['has_token'];
$canAutoSync = $canSync && facebookNewsCanRetry($state['error_code']);
$triggerNames = ['manual' => 'ผู้ดูแล', 'traffic' => 'เมื่อมีผู้เข้าชม', 'schedule' => 'งานตามเวลา'];
$notice = $_SESSION['facebook_news_notice'] ?? null;
unset($_SESSION['facebook_news_notice']);

include __DIR__ . '/includes/admin_header.php';
include __DIR__ . '/includes/admin_sidebar.php';
?>

<div class="workspace-page-heading">
    <p>ตั้งค่าโพสต์จากเพจที่แสดงร่วมกับข่าวประชาสัมพันธ์</p>
    <a class="btn btn-primary" href="<?= e(buildAppUrl('admin/facebook_posts.php')) ?>"><i data-lucide="list" aria-hidden="true"></i> จัดการหมวดหมู่และรูปปก</a>
</div>

<?php if ($notice): ?>
    <div class="alert alert-<?= e($notice['tone']) ?>" role="status" data-persistent-alert><?= e($notice['message']) ?></div>
<?php endif; ?>

<div class="workspace-feed-layout">
    <section class="workspace-panel workspace-feed-settings" aria-labelledby="facebook-settings-title">
        <div class="workspace-panel-heading"><h2 id="facebook-settings-title">ตั้งค่าเพจ</h2></div>
        <?php if (!$canManageCredentials): ?>
            <p>Page ID <?= e($state['page_id']) ?></p>
            <p>ผู้ดูแลระบบสามารถเปลี่ยนเพจและโทเคนได้</p>
        <?php else: ?>
        <form method="post" action="<?= e($adminUrl) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
            <input type="hidden" name="feed_action" value="save">
            <div class="form-group">
                <label for="facebook-page-id">Page ID</label>
                <input id="facebook-page-id" class="form-control" type="text" name="page_id" inputmode="numeric" pattern="[0-9]{5,30}" maxlength="30" value="<?= e($state['page_id']) ?>" required>
            </div>
            <div class="form-group">
                <label for="facebook-page-token">Page Access Token</label>
                <input id="facebook-page-token" class="form-control" type="password" name="page_access_token" maxlength="2048" autocomplete="new-password" spellcheck="false" aria-describedby="facebook-token-help">
                <p class="workspace-field-help" id="facebook-token-help">
                    <?= $state['has_token'] ? 'มีโทเคนที่บันทึกไว้แล้ว เว้นว่างเพื่อใช้โทเคนเดิม' : 'ใช้ Page Access Token ของเพจที่มีสิทธิ์ pages_read_engagement' ?>
                </p>
            </div>
            <label class="workspace-checkbox">
                <input type="checkbox" name="enabled" value="1" <?= $state['enabled'] ? 'checked' : '' ?>>
                <span>แสดงโพสต์จากเพจบนเว็บไซต์</span>
            </label>
            <div class="workspace-form-actions">
                <button type="submit" class="btn btn-primary"><i data-lucide="save" aria-hidden="true"></i> บันทึกการตั้งค่า</button>
            </div>
        </form>
        <?php endif; ?>
    </section>

    <section class="workspace-panel workspace-feed-status" aria-labelledby="facebook-status-title">
        <div class="workspace-panel-heading"><h2 id="facebook-status-title">สถานะ Facebook</h2></div>
        <span class="workspace-status workspace-status-<?= e($status['tone']) ?>"><?= e($status['label']) ?></span>
        <dl class="workspace-feed-details">
            <div><dt>โพสต์ที่เก็บไว้ทั้งหมด</dt><dd><?= number_format($state['post_count']) ?> โพสต์</dd></div>
            <div><dt>ภาพปกที่แคชถาวรบนเซิร์ฟเวอร์</dt><dd><?= number_format(facebookNewsCountCachedCovers()) ?> ภาพ (โหลดไว ไม่หมดอายุ)</dd></div>
            <div><dt>อัปเดตสำเร็จล่าสุด</dt><dd><?= $state['synced_at'] ? e(facebookNewsSyncTime($state['synced_at'])) : 'ยังไม่เคยอัปเดต' ?></dd></div>
            <div><dt>พยายามอัปเดตล่าสุด</dt><dd><?= $state['attempted_at'] ? e(facebookNewsSyncTime($state['attempted_at'])) : 'ยังไม่เคยอัปเดต' ?></dd></div>
            <div><dt>พร้อมอัปเดตอัตโนมัติ</dt><dd><?php if ($canAutoSync): ?><?= facebookNewsNextRefresh($state) > time() ? e(facebookNewsSyncTime(facebookNewsNextRefresh($state))) : 'รอคำขออัปเดต' ?><?php else: ?>หยุดชั่วคราว<?php endif; ?></dd></div>
            <?php if ($state['has_token']): ?>
                <div><dt>การจัดเก็บโทเคน</dt><dd><?= $state['token_protected'] ? 'เข้ารหัสในฐานข้อมูล' : 'จัดเก็บฝั่งเซิร์ฟเวอร์' ?></dd></div>
            <?php endif; ?>
        </dl>
        <?php if ($state['error_code'] !== '' && $state['enabled']): ?>
            <p class="workspace-field-help"><?= e(facebookNewsErrorMessage($state['error_code'])) ?></p>
        <?php endif; ?>
        <form method="post" action="<?= e($adminUrl) ?>" class="workspace-form-actions" id="facebook-sync-form">
            <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
            <button type="submit" name="feed_action" value="retry" class="btn btn-primary" <?= $canSync ? '' : 'disabled' ?>><i data-lucide="refresh-cw" aria-hidden="true"></i> อัปเดตโพสต์ล่าสุด</button>
            <button type="submit" name="feed_action" value="cache_covers" class="btn btn-outline" <?= $canSync ? '' : 'disabled' ?>><i data-lucide="image" aria-hidden="true"></i> แคชภาพปกเพิ่ม (50 โพสต์)</button>
            <button type="submit" name="feed_action" value="sync" class="btn btn-outline" <?= $canSync ? '' : 'disabled' ?>><i data-lucide="archive" aria-hidden="true"></i> ดึงโพสต์ทั้งหมด</button>
        </form>
        <p id="facebook-sync-progress" class="workspace-field-help" role="status" hidden>กำลังดึงโพสต์ทีละหน้า กรุณารอสักครู่</p>
    </section>
</div>

<section class="card" aria-labelledby="facebook-history-title">
    <div class="card-header"><h2 id="facebook-history-title">ประวัติการอัปเดต Facebook</h2></div>
    <div class="card-body">
        <?php if ($history === null): ?>
            <p role="status">ยังไม่ได้ติดตั้งตารางประวัติการอัปเดต</p>
        <?php elseif ($history === []): ?>
            <p>ยังไม่มีประวัติการอัปเดตสำหรับเพจนี้</p>
        <?php else: ?>
            <div class="table-scroll" tabindex="0" role="region" aria-labelledby="facebook-history-title">
                <table class="data-table">
                    <thead><tr><th scope="col">เวลา</th><th scope="col">ช่องทาง</th><th scope="col">รูปแบบ</th><th scope="col">ผล</th></tr></thead>
                    <tbody>
                        <?php foreach ($history as $run): ?>
                            <tr>
                                <td><?= e(facebookNewsSyncTime((int)$run['ended_at'])) ?></td>
                                <td><?= e($triggerNames[$run['trigger_kind']]) ?></td>
                                <td><?= $run['sync_mode'] === 'full' ? 'ทั้งหมด' : 'ล่าสุด' ?></td>
                                <td><?= $run['outcome'] === 'updated' ? 'อ่าน ' . number_format((int)$run['fetched_count']) . ' โพสต์' : e(facebookNewsErrorMessage($run['error_code'] ?? '') ?: 'อัปเดตไม่สำเร็จ') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>

    </div>
</main>
<script src="<?= e(assetUrl('admin/js/admin.js')) ?>"></script>
<script>
    document.getElementById('facebook-sync-form').addEventListener('submit', function () {
        document.getElementById('facebook-sync-progress').hidden = false;
    });
    window.lucide?.createIcons();
</script>
</body>
</html>
