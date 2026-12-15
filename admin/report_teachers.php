<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

if (($_SESSION['admin_role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('ผู้ดูแลระบบเป็นผู้จัดการบัญชีครู');
}

$db = getDB();
$adminTitle = 'บัญชีครูผู้รายงาน';
$adminLoadMediaPicker = false;
$adminLoadRichEditor = false;
$reportsUrl = buildAppUrl('admin/reports.php');
$teachersUrl = buildAppUrl('admin/report_teachers.php');
$created = $_SESSION['report_teacher_created'] ?? '';
unset($_SESSION['report_teacher_created']);
$fullname = '';
$username = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        http_response_code(403);
        exit('เซสชันหมดอายุ กรุณาเปิดหน้านี้อีกครั้ง');
    }
    $fullname = activityReportText($_POST, 'fullname');
    $username = activityReportText($_POST, 'username');
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if ($fullname === '' || mb_strlen($fullname) > 100) {
        $error = 'กรอกชื่อและนามสกุลครูให้ครบ โดยใช้ไม่เกิน 100 ตัวอักษร';
    } elseif (!preg_match('/\A[\p{L}\p{N}._-]{3,50}\z/u', $username)) {
        $error = 'ชื่อผู้ใช้ต้องมี 3–50 ตัวอักษร และใช้ตัวอักษร ตัวเลข จุด ขีดกลาง หรือขีดล่างได้';
    } elseif (mb_strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
        $error = 'รหัสผ่านต้องมีอย่างน้อย 8 ตัวอักษรและไม่เกิน 72 ไบต์';
    } else {
        try {
            $stmt = $db->prepare("INSERT INTO users (username, password, fullname, role) VALUES (?, ?, ?, 'teacher')");
            $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT), $fullname]);
            $_SESSION['report_teacher_created'] = $fullname;
            header('Location: ' . $teachersUrl, true, 303);
            exit;
        } catch (PDOException $e) {
            if ((int)($e->errorInfo[1] ?? 0) !== 1062) {
                throw $e;
            }
            $error = 'ชื่อผู้ใช้นี้ถูกใช้แล้ว กรุณาใช้ชื่ออื่น';
        }
    }
    http_response_code(422);
}

$teachers = $db->query("SELECT id, fullname, username FROM users WHERE role = 'teacher' ORDER BY fullname, id")->fetchAll();
include __DIR__ . '/includes/admin_header.php';
include __DIR__ . '/includes/admin_sidebar.php';
?>

<?php if ($created !== ''): ?>
    <div class="alert alert-success" role="status">สร้างบัญชีของ <?= e($created) ?> แล้ว ครูสามารถใช้ชื่อผู้ใช้และรหัสผ่านที่ตั้งไว้เพื่อเข้าสู่ระบบรายงานได้</div>
<?php endif; ?>
<?php if ($error !== ''): ?>
    <div class="alert alert-danger" role="alert" data-persistent-alert><?= e($error) ?></div>
<?php endif; ?>

<div class="activity-report-account-grid">
    <section class="card">
        <div class="card-header">
            <h2>เพิ่มบัญชีครู</h2>
            <a href="<?= e($reportsUrl) ?>" class="btn btn-outline btn-sm">กลับไปรายงาน</a>
        </div>
        <div class="card-body">
            <form method="post" action="<?= e($teachersUrl) ?>" data-no-font-size-controls autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
                <div class="form-group">
                    <label for="teacher_fullname">ชื่อ–นามสกุลครู</label>
                    <input class="form-control" id="teacher_fullname" name="fullname" value="<?= e($fullname) ?>" maxlength="100" required>
                </div>
                <div class="form-group">
                    <label for="teacher_username">ชื่อผู้ใช้</label>
                    <input class="form-control" id="teacher_username" name="username" value="<?= e($username) ?>" minlength="3" maxlength="50" autocapitalize="none" required>
                </div>
                <div class="form-group">
                    <label for="teacher_password">รหัสผ่านสำหรับเข้าสู่ระบบ</label>
                    <input class="form-control" id="teacher_password" name="password" type="password" minlength="8" maxlength="72" autocomplete="new-password" required aria-describedby="teacher_password_hint">
                    <small id="teacher_password_hint" class="activity-report-help">อย่างน้อย 8 ตัวอักษร</small>
                </div>
                <button class="btn btn-primary" type="submit"><i data-lucide="user-plus" aria-hidden="true"></i> สร้างบัญชีครู</button>
            </form>
        </div>
    </section>

    <section class="card">
        <div class="card-header"><h2>บัญชีครูทั้งหมด (<?= count($teachers) ?>)</h2></div>
        <?php if ($teachers): ?>
            <ul class="activity-report-accounts">
                <?php foreach ($teachers as $teacher): ?>
                    <li><strong><?= e($teacher['fullname']) ?></strong><span><?= e($teacher['username']) ?></span></li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <div class="card-body">ยังไม่มีบัญชีครู</div>
        <?php endif; ?>
    </section>
</div>

    </div>
</main>
<script src="<?= e(assetUrl('admin/js/admin.js')) ?>"></script>
<script>window.lucide?.createIcons();</script>
</body>
</html>
