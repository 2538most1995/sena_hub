<?php
/**
 * Admin Login
 */
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/sena_operations.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form_action'] ?? '') === 'logout') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!isLoggedIn() || !is_string($csrf) || !verifyCsrfToken($csrf)) {
        http_response_code(403);
        exit('เซสชันหมดอายุ กรุณาเปิดหน้าจัดการเว็บไซต์อีกครั้ง');
    }
    $_SESSION = [];
    session_destroy();
    header('Location: ' . BASE_URL . '/admin/login.php', true, 303);
    exit;
}

// Already logged in
if (isLoggedIn()) {
    header('Location: ' . BASE_URL . (isReportTeacher() ? '/admin/reports.php' : '/admin/index.php'));
    exit;
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    
    $db = getDB();
    $token = $_POST['csrf_token'] ?? null;
    if (!is_string($token) || !verifyCsrfToken($token)) {
        http_response_code(403);
        $error = 'แบบฟอร์มหมดอายุ กรุณาลองอีกครั้ง';
    } elseif (senaOperationsReady($db) && !senaRateAllowed($db, 'login', 40, 300)) {
        http_response_code(429);
        $error = 'มีการเข้าสู่ระบบหลายครั้ง กรุณารอ 5 นาทีแล้วลองอีกครั้ง';
    } elseif ($username !== '' && mb_strlen($username) <= 50 && $password !== '' && strlen($password) <= 1024) {
        $stmt = $db->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $id = $stmt->fetchColumn();
        $user = $id ? senaAccount($db, (int)$id) : null;
        $validPassword = password_verify($password, $user['password'] ?? '$2y$10$hGGOSLwm9nNtvJPgf3PyuOrLcsOKR.MqqY4tuuoAO7zgRpWgk5OfC');

        if ($user && empty($user['disabled_at']) && $validPassword) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = $user['id'];
            $_SESSION['admin_username'] = $user['username'];
            $_SESSION['admin_fullname'] = $user['fullname'];
            $_SESSION['admin_role'] = $user['role'];
            $_SESSION['sena_session_stamp'] = senaSessionStamp($user);
            unset($_SESSION['csrf_token']);
            header('Location: ' . BASE_URL . (isReportTeacher() ? '/admin/reports.php' : '/admin/index.php'));
            exit;
        } else {
            $error = 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง';
        }
    } else {
        $error = 'กรุณากรอกข้อมูลให้ครบ';
    }
}
$site = getSettings(['site_name', 'site_logo']);
$loginFavicon = !empty($site['site_logo'])
    ? BASE_URL . '/' . ltrim($site['site_logo'], '/')
    : "data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='20' fill='%236d28d9'/><text y='.9em' x='50' text-anchor='middle' font-size='70' fill='white'>ส</text></svg>";
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบ | จัดการเว็บไซต์</title>
    <link rel="icon" href="<?= e($loginFavicon) ?>">
    <link rel="stylesheet" href="<?= e(assetUrl('admin/css/admin.css')) ?>">
    <link rel="stylesheet" href="<?= e(assetUrl('admin/css/workspace.css')) ?>">
    <style>
        .admin-login .btn-primary { background: #6d28d9; border-color: #6d28d9; }
        .admin-login .btn-primary:hover { background: #5b21b6; border-color: #5b21b6; }
        .admin-login a { color: #5b21b6; }
    </style>
    <script defer src="<?= e(assetUrl('js/lucide.min.js')) ?>"></script>
</head>
<body class="admin-login">
    <main class="login-page">
        <div class="login-card">
            <div class="workspace-login-brand">
                <span class="workspace-brand-mark" aria-hidden="true">
                    <?php if (!empty($site['site_logo'])): ?>
                        <img src="<?= e(BASE_URL . '/' . ltrim($site['site_logo'], '/')) ?>" alt="" width="44" height="44">
                    <?php else: ?>สกร<?php endif; ?>
                </span>
                <h1>เข้าสู่ระบบจัดการเว็บไซต์</h1>
                <p><?= e($site['site_name'] ?? 'สกร.อำเภอเสนา') ?></p>
            </div>
            
            <?php if ($error): ?>
            <div class="alert alert-danger" role="alert">
                <i data-lucide="alert-circle" style="width:18px;height:18px;flex-shrink:0"></i>
                <?= e($error) ?>
            </div>
            <?php endif; ?>
            
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
                <div class="form-group">
                    <label for="username">ชื่อผู้ใช้</label>
                    <input type="text" id="username" name="username" class="form-control" value="<?= e($username) ?>" autocomplete="username" required>
                </div>
                <div class="form-group">
                    <label for="password">รหัสผ่าน</label>
                    <div class="workspace-password">
                        <input type="password" id="password" name="password" class="form-control" autocomplete="current-password" required>
                        <button type="button" class="btn btn-outline" id="showLoginPassword" aria-controls="password" aria-label="แสดงรหัสผ่าน" aria-pressed="false" hidden>แสดง</button>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-block">
                    <i data-lucide="log-in" style="width:18px;height:18px"></i>
                    เข้าสู่ระบบ
                </button>
            </form>
            
            <a href="<?= BASE_URL ?>/" class="workspace-login-back"><i data-lucide="arrow-left" aria-hidden="true"></i> กลับหน้าเว็บไซต์</a>
        </div>
    </main>
    <script>
        const showPassword = document.getElementById('showLoginPassword');
        const loginPassword = document.getElementById('password');
        showPassword.hidden = false;
        showPassword.addEventListener('click', () => {
            const show = loginPassword.type === 'password';
            loginPassword.type = show ? 'text' : 'password';
            showPassword.setAttribute('aria-pressed', String(show));
            showPassword.textContent = show ? 'ซ่อน' : 'แสดง';
        });
        const initLoginIcons = () => { window.lucide?.createIcons(); };
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initLoginIcons);
        } else {
            initLoginIcons();
        }
    </script>
</body>
</html>
