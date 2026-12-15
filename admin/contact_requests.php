<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/sena_operations.php';
requireLogin();

$adminTitle = 'ข้อความติดต่อจากหน้าเว็บ';
$db = getDB();
$message = $_SESSION['message'] ?? '';
$messageType = $_SESSION['message_type'] ?? 'success';
unset($_SESSION['message'], $_SESSION['message_type']);

$typeOptions = getContactTypeOptions();
$statusOptions = getContactRequestStatusOptions();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_status') {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !verifyCsrfToken($token)) {
        http_response_code(403);
        exit('แบบฟอร์มหมดอายุ กรุณาเปิดหน้านี้อีกครั้ง');
    }
    $requestId = filter_var($_POST['id'] ?? 0,FILTER_VALIDATE_INT) ?: 0;
    $status = is_string($_POST['status'] ?? null) ? $_POST['status'] : '';

    if ($requestId > 0 && array_key_exists($status, $statusOptions)) {
        $trackAudit = senaOperationsReady($db);
        if ($trackAudit) $db->beginTransaction();
        try {
            $stmt = $db->prepare("UPDATE contact_requests SET status = ? WHERE id = ?");
            $stmt->execute([$status, $requestId]);
            if ($trackAudit && $stmt->rowCount()) senaAudit($db,'contact_status',$requestId,$status);
            if ($trackAudit) $db->commit();
        } catch (Throwable $e) {
            if ($trackAudit && $db->inTransaction()) $db->rollBack();
            throw $e;
        }
        $_SESSION['message'] = 'อัปเดตสถานะเรียบร้อยแล้ว';
        $_SESSION['message_type'] = 'success';
    } else {
        $_SESSION['message'] = 'ไม่สามารถอัปเดตสถานะได้';
        $_SESSION['message_type'] = 'danger';
    }

    header('Location: ' . BASE_URL . '/admin/contact_requests.php');
    exit;
}

$statusFilter = trim((string)($_GET['status'] ?? ''));
$typeFilter = normalizeContactType($_GET['type'] ?? '');
$query = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 100);

$where = [];
$params = [];

if (($statusFilter !== '') && array_key_exists($statusFilter, $statusOptions)) {
    $where[] = 'status = ?';
    $params[] = $statusFilter;
}

if (!empty($_GET['type'])) {
    $where[] = 'contact_type = ?';
    $params[] = $typeFilter;
}

if ($query !== '') {
    $where[] = '(name LIKE ? OR subject LIKE ? OR message LIKE ? OR email LIKE ? OR phone LIKE ?)';
    $wildcard = '%' . $query . '%';
    array_push($params, $wildcard, $wildcard, $wildcard, $wildcard, $wildcard);
}

$sql = 'SELECT * FROM contact_requests';
if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY created_at DESC LIMIT 200';

$stmt = $db->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();

$summary = [
    'all' => (int)getCount('contact_requests'),
    'new' => (int)($db->query("SELECT COUNT(*) AS cnt FROM contact_requests WHERE status = 'new'")->fetch()['cnt'] ?? 0),
    'in_progress' => (int)($db->query("SELECT COUNT(*) AS cnt FROM contact_requests WHERE status = 'in_progress'")->fetch()['cnt'] ?? 0),
    'done' => (int)($db->query("SELECT COUNT(*) AS cnt FROM contact_requests WHERE status = 'done'")->fetch()['cnt'] ?? 0),
];

$statusBadgeMap = [
    'new' => 'badge-danger',
    'in_progress' => 'badge-warning',
    'done' => 'badge-success',
];

include __DIR__ . '/includes/admin_header.php';
include __DIR__ . '/includes/admin_sidebar.php';
?>

<?php if ($message): ?><div class="alert alert-<?= e($messageType) ?>"><i data-lucide="<?= $messageType === 'danger' ? 'alert-circle' : 'check-circle' ?>" style="width:18px;height:18px;flex-shrink:0"></i> <?= e($message) ?></div><?php endif; ?>

<div class="card" style="margin-bottom:20px;">
    <div class="card-header">
        <h2>กล่องข้อความจากหน้าเว็บ</h2>
        <a href="<?= BASE_URL ?>/admin/settings.php" class="btn btn-sm btn-outline"><i data-lucide="settings-2" style="width:16px;height:16px"></i> ตั้งค่า Telegram</a>
    </div>
    <div class="card-body">
        <div class="stats-grid" style="display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;">
            <div style="padding:16px;border:1px solid var(--admin-border);border-radius:14px;background:#fff;">
                <div style="font-size:0.82rem;color:var(--admin-text-muted);">ทั้งหมด</div>
                <div style="font-size:1.6rem;font-weight:700;"><?= number_format($summary['all']) ?></div>
            </div>
            <div style="padding:16px;border:1px solid var(--admin-border);border-radius:14px;background:#fff;">
                <div style="font-size:0.82rem;color:var(--admin-text-muted);">ใหม่</div>
                <div style="font-size:1.6rem;font-weight:700;color:var(--admin-danger);"><?= number_format($summary['new']) ?></div>
            </div>
            <div style="padding:16px;border:1px solid var(--admin-border);border-radius:14px;background:#fff;">
                <div style="font-size:0.82rem;color:var(--admin-text-muted);">กำลังดำเนินการ</div>
                <div style="font-size:1.6rem;font-weight:700;color:var(--admin-warning);"><?= number_format($summary['in_progress']) ?></div>
            </div>
            <div style="padding:16px;border:1px solid var(--admin-border);border-radius:14px;background:#fff;">
                <div style="font-size:0.82rem;color:var(--admin-text-muted);">ดำเนินการแล้ว</div>
                <div style="font-size:1.6rem;font-weight:700;color:var(--admin-success);"><?= number_format($summary['done']) ?></div>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2>รายการข้อความล่าสุด (<?= count($items) ?>)</h2>
    </div>
    <div class="card-body">
        <form method="GET" class="form-row" style="margin-bottom:18px;">
            <div class="form-group">
                <label>ค้นหา</label>
                <input type="text" name="q" class="form-control" value="<?= e($query) ?>" placeholder="ค้นหาจากชื่อ หัวข้อ ข้อความ อีเมล หรือเบอร์โทร">
            </div>
            <div class="form-group">
                <label>ประเภท</label>
                <select name="type" class="form-control">
                    <option value="">ทั้งหมด</option>
                    <?php foreach ($typeOptions as $typeValue => $typeLabel): ?>
                    <option value="<?= e($typeValue) ?>" <?= (!empty($_GET['type']) && $typeFilter === $typeValue) ? 'selected' : '' ?>><?= e($typeLabel) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>สถานะ</label>
                <select name="status" class="form-control">
                    <option value="">ทั้งหมด</option>
                    <?php foreach ($statusOptions as $statusValue => $statusLabel): ?>
                    <option value="<?= e($statusValue) ?>" <?= $statusFilter === $statusValue ? 'selected' : '' ?>><?= e($statusLabel) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="display:flex;align-items:flex-end;gap:10px;">
                <button type="submit" class="btn btn-primary"><i data-lucide="search" style="width:16px;height:16px"></i> ค้นหา</button>
                <a href="<?= BASE_URL ?>/admin/contact_requests.php" class="btn btn-outline">ล้างตัวกรอง</a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width:90px;">รหัส</th>
                        <th style="width:130px;">ประเภท</th>
                        <th>ผู้ติดต่อ</th>
                        <th>หัวข้อ / รายละเอียด</th>
                        <th style="width:120px;">Telegram</th>
                        <th style="width:170px;">สถานะ</th>
                        <th style="width:150px;">วันที่ส่ง</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($items)): ?>
                    <tr>
                        <td colspan="7" style="text-align:center;color:var(--admin-text-muted);padding:28px 16px;">ยังไม่มีข้อความตามเงื่อนไขที่ค้นหา</td>
                    </tr>
                    <?php endif; ?>
                    <?php foreach ($items as $item): ?>
                    <tr>
                        <td>#<?= (int)$item['id'] ?></td>
                        <td><span class="badge badge-info"><?= e($typeOptions[$item['contact_type']] ?? $item['contact_type']) ?></span></td>
                        <td>
                            <strong><?= e($item['name']) ?></strong><br>
                            <?php if (!empty($item['phone'])): ?><span style="display:block;color:var(--admin-text-muted);"><?= e($item['phone']) ?></span><?php endif; ?>
                            <?php if (!empty($item['email'])): ?><span style="display:block;color:var(--admin-text-muted);"><?= e($item['email']) ?></span><?php endif; ?>
                        </td>
                        <td>
                            <strong><?= e($item['subject']) ?></strong>
                            <div style="margin-top:6px;color:var(--admin-text-secondary, var(--admin-text-muted));line-height:1.6;white-space:pre-line;"><?= e($item['message']) ?></div>
                            <?php if (!empty($item['page_url'])): ?>
                            <div style="margin-top:8px;font-size:0.8rem;color:var(--admin-text-muted);word-break:break-all;">
                                หน้าเว็บ: <a href="<?= e($item['page_url']) ?>" target="_blank" style="color:var(--admin-primary);"><?= e($item['page_url']) ?></a>
                            </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ((int)($item['telegram_sent'] ?? 0) === 1): ?>
                                <span class="badge badge-success">ส่งแล้ว</span>
                            <?php else: ?>
                                <span class="badge badge-warning">ยังไม่ส่ง</span>
                                <?php if (!empty($item['telegram_error']) && $item['telegram_error'] !== 'Telegram notifications disabled'): ?>
                                <div style="margin-top:6px;font-size:0.78rem;color:var(--admin-danger);white-space:pre-line;"><?= e($item['telegram_error']) ?></div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <form method="POST" style="display:grid;gap:8px;">
                                <input type="hidden" name="action" value="update_status">
                                <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
                                <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                                <span class="badge <?= e($statusBadgeMap[$item['status']] ?? 'badge-info') ?>"><?= e($statusOptions[$item['status']] ?? $item['status']) ?></span>
                                <select name="status" class="form-control" onchange="this.form.submit()">
                                    <?php foreach ($statusOptions as $statusValue => $statusLabel): ?>
                                    <option value="<?= e($statusValue) ?>" <?= $item['status'] === $statusValue ? 'selected' : '' ?>><?= e($statusLabel) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </form>
                        </td>
                        <td><?= e(thaiDate($item['created_at'])) ?><br><span style="color:var(--admin-text-muted);font-size:0.8rem;"><?= e(date('H:i', strtotime((string)$item['created_at']))) ?> น.</span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</div></main>
<script src="<?= e(assetUrl('admin/js/admin.js')) ?>"></script>
<script>lucide.createIcons();</script>
</body></html>
