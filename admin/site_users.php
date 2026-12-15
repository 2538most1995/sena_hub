<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/sena_operations.php';
requireLogin();
if (($_SESSION['admin_role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('เมนูนี้สำหรับผู้ดูแลระบบ');
}

$db = getDB();
if (!senaOperationsReady($db)) {
    http_response_code(503);
    exit('ยังไม่ได้ติดตั้งระบบบัญชี');
}
$self = (int)$_SESSION['admin_id'];
$roles = ['admin'=>'ผู้ดูแลระบบ', 'editor'=>'ผู้ดูแลเนื้อหา', 'teacher'=>'ครูผู้รายงาน'];
$string = static fn (array $input, string $key): string => is_string($input[$key] ?? null) ? trim($input[$key]) : '';
$url = buildAppUrl('admin/site_users.php');
$error = '';
$message = $_SESSION['sena_users_message'] ?? '';
unset($_SESSION['sena_users_message']);
$edit = filter_var($_GET['edit'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
$userSql = 'SELECT u.id,u.username,u.fullname,u.role,d.disabled_at FROM users u LEFT JOIN sena_account_access d ON d.user_id=u.id';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($string($_POST,'csrf_token'))) {
        http_response_code(403);
        exit('แบบฟอร์มหมดอายุ กรุณาเปิดหน้านี้อีกครั้ง');
    }
    $action = $string($_POST,'action');
    $edit = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
    $fullname = $string($_POST,'fullname');
    $username = $string($_POST,'username');
    $role = $string($_POST,'role');
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    try {
        if (!in_array($action, ['create','update','disable','enable'], true)) throw new InvalidArgumentException('รายการไม่ถูกต้อง');
        if (in_array($action, ['create','update'], true)) {
            if ($fullname === '' || mb_strlen($fullname) > 100 || !isset($roles[$role])) {
                throw new InvalidArgumentException('ระบุชื่อและบทบาทให้ครบ');
            }
            if ($action === 'create' && !preg_match('/\A[\p{L}\p{N}._-]{3,50}\z/u', $username)) {
                throw new InvalidArgumentException('ชื่อผู้ใช้ต้องมี 3–50 ตัวอักษร ใช้ตัวอักษร ตัวเลข จุด ขีดกลาง หรือขีดล่างได้');
            }
            if (($action === 'create' || $password !== '') &&
                (mb_strlen($password) < 12 || strlen($password) > 72 || str_contains($password,"\0"))) {
                throw new InvalidArgumentException('รหัสผ่านต้องมีอย่างน้อย 12 ตัวอักษรและไม่เกิน 72 ไบต์');
            }
        }

        $db->beginTransaction();
        // Serialize administrator access changes and confirm authority again inside the transaction.
        $db->query("SELECT id FROM users WHERE role='admin' ORDER BY id FOR UPDATE")->fetchAll();
        $actor = senaAccount($db, $self);
        if (($actor['role'] ?? null) !== 'admin' || !empty($actor['disabled_at'])) {
            throw new InvalidArgumentException('สิทธิ์บัญชีมีการเปลี่ยนแปลง กรุณาเข้าสู่ระบบใหม่');
        }

        if ($action === 'create') {
            $stmt = $db->prepare('INSERT INTO users (username,password,fullname,role) VALUES (?,?,?,?)');
            $stmt->execute([$username,password_hash($password,PASSWORD_DEFAULT),$fullname,$role]);
            $edit = (int)$db->lastInsertId();
        } else {
            $target = senaAccount($db,$edit);
            if (!$target) throw new InvalidArgumentException('ไม่พบบัญชีที่เลือก');
            if ($edit === $self && ($action === 'disable' || ($action === 'update' && $role !== 'admin'))) {
                throw new InvalidArgumentException('กรุณาให้ผู้ดูแลระบบอีกบัญชีจัดการสิทธิ์นี้');
            }
            if ($action === 'update') {
                $db->prepare('UPDATE users SET fullname=?,role=? WHERE id=?')->execute([$fullname,$role,$edit]);
                if ($password !== '') $db->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($password,PASSWORD_DEFAULT),$edit]);
                if ($target['role'] !== $role || $password !== '') {
                    $db->prepare('INSERT INTO sena_account_access (user_id,session_version) VALUES (?,1)
                        ON DUPLICATE KEY UPDATE session_version=session_version+1')->execute([$edit]);
                }
            } else {
                $disable = (int)($action === 'disable');
                $db->prepare('INSERT INTO sena_account_access (user_id,disabled_at,session_version) VALUES (?,IF(?=1,NOW(),NULL),1)
                    ON DUPLICATE KEY UPDATE disabled_at=IF(?=1,NOW(),NULL),session_version=session_version+1')
                    ->execute([$edit,$disable,$disable]);
            }
        }
        senaAudit($db, 'account_'.$action, $edit, $action === 'update' || $action === 'create' ? $role : '');
        $db->commit();
        $_SESSION['sena_users_message'] = 'บันทึกการเปลี่ยนแปลงบัญชีแล้ว';
        header('Location: '.$url.'?edit='.$edit, true, 303);
        exit;
    } catch (InvalidArgumentException $e) {
        if ($db->inTransaction()) $db->rollBack();
        $error = $e->getMessage();
        http_response_code(422);
    } catch (PDOException $e) {
        if ($db->inTransaction()) $db->rollBack();
        if ((int)($e->errorInfo[1] ?? 0) === 1062) {
            $error = 'ชื่อผู้ใช้นี้มีอยู่ในระบบแล้ว';
            http_response_code(422);
        } else {
            error_log('SENA account write failed');
            $error = 'บันทึกบัญชีไม่สำเร็จ กรุณาลองอีกครั้ง';
            http_response_code(500);
        }
    }
}

$selected = null;
if ($edit > 0) {
    $stmt = $db->prepare($userSql.' WHERE u.id=?');
    $stmt->execute([$edit]);
    $selected = $stmt->fetch() ?: null;
}
$search = mb_substr($string($_GET,'q'),0,100);
$like = '%'.strtr($search,['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
$params = $search === '' ? [] : [$like,$like];
$where = $search === '' ? '' : " WHERE u.username LIKE ? ESCAPE '!' OR u.fullname LIKE ? ESCAPE '!'";
$count = $db->prepare('SELECT COUNT(*) FROM users u'.$where);
$count->execute($params);
$resultCount = (int)$count->fetchColumn();
$pages = max(1,(int)ceil($resultCount/25));
$page = max(1,min($pages,filter_var($_GET['page'] ?? 1,FILTER_VALIDATE_INT) ?: 1));
$users = $db->prepare($userSql.$where.' ORDER BY u.fullname,u.id LIMIT 25 OFFSET '.(($page-1)*25));
$users->execute($params);
$csrf = getCsrfToken();
$adminTitle = 'ผู้ใช้และสิทธิ์';
$adminLoadMediaPicker = $adminLoadRichEditor = false;
include __DIR__.'/includes/admin_header.php';
include __DIR__.'/includes/admin_sidebar.php';
?>
<?php if ($message): ?><p class="alert alert-success" role="status"><?= e($message) ?></p><?php endif; ?>
<?php if ($error): ?><p class="alert alert-danger" role="alert"><?= e($error) ?></p><?php endif; ?>
<div class="workspace-dashboard-grid">
    <section class="workspace-panel">
        <div class="workspace-panel-heading"><h2>บัญชีผู้ใช้งาน</h2><a class="btn btn-outline" href="<?= e($url) ?>">เพิ่มบัญชี</a></div>
        <form method="get" class="form-group">
            <label for="user-q">ค้นหาชื่อหรือชื่อผู้ใช้</label>
            <input id="user-q" class="form-control" name="q" type="search" maxlength="100" value="<?= e($search) ?>">
            <button class="btn btn-outline" type="submit">ค้นหา</button>
        </form>
        <ul class="workspace-recent-list">
        <?php foreach ($users->fetchAll() as $user): ?>
            <li><a href="<?= e($url.'?edit='.$user['id']) ?>"><strong><?= e($user['fullname'] ?: $user['username']) ?></strong></a><br>
                <small><?= e($user['username']) ?> · <?= e($roles[$user['role']] ?? $user['role']) ?><?= $user['disabled_at'] ? ' · ระงับแล้ว' : '' ?></small></li>
        <?php endforeach; ?>
        </ul>
        <?php if ($resultCount === 0): ?><p>ไม่พบบัญชีที่ค้นหา</p><?php endif; ?>
        <?php if ($pages > 1): ?>
        <nav aria-label="หน้ารายการผู้ใช้">
            <?php if ($page > 1): ?><a href="<?= e($url.'?'.http_build_query(['q'=>$search,'page'=>$page-1])) ?>">หน้าก่อน</a><?php endif; ?>
            <span>หน้า <?= $page ?> จาก <?= $pages ?></span>
            <?php if ($page < $pages): ?><a href="<?= e($url.'?'.http_build_query(['q'=>$search,'page'=>$page+1])) ?>">หน้าถัดไป</a><?php endif; ?>
        </nav>
        <?php endif; ?>
    </section>
    <section class="workspace-panel">
        <div class="workspace-panel-heading"><h2><?= $selected ? 'แก้ไขบัญชี' : 'เพิ่มบัญชี' ?></h2></div>
        <?php if ($edit > 0 && !$selected): ?><p>ไม่พบบัญชีที่เลือก</p><?php endif; ?>
        <form method="post" action="<?= e($url) ?>">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="id" value="<?= (int)($selected['id'] ?? 0) ?>">
            <input type="hidden" name="action" value="<?= $selected ? 'update' : 'create' ?>">
            <div class="form-group">
                <label for="user-name">ชื่อ–นามสกุล</label>
                <input id="user-name" class="form-control" name="fullname" value="<?= e($error && isset($fullname) ? $fullname : ($selected['fullname'] ?? '')) ?>" required maxlength="100">
            </div>
            <div class="form-group">
                <label for="user-handle">ชื่อผู้ใช้</label>
                <input id="user-handle" class="form-control" name="username" value="<?= e($selected['username'] ?? ($error ? ($username ?? '') : '')) ?>" autocomplete="off" minlength="3" maxlength="50" <?= $selected ? 'readonly' : 'required' ?>>
            </div>
            <div class="form-group">
                <label for="user-role">บทบาท</label>
                <select id="user-role" class="form-control" name="role" required>
                    <?php foreach ($roles as $key=>$label): ?>
                    <?php if ($selected && (int)$selected['id'] === $self && $key !== 'admin') continue; ?>
                    <option value="<?= e($key) ?>" <?= ($error && isset($roles[$role ?? '']) ? $role : ($selected['role'] ?? 'editor')) === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="user-password"><?= $selected ? 'ตั้งรหัสผ่านใหม่ (ถ้าต้องการ)' : 'รหัสผ่าน' ?></label>
                <input id="user-password" class="form-control" name="password" type="password" autocomplete="new-password" minlength="12" maxlength="72" <?= $selected ? '' : 'required' ?>>
                <small>อย่างน้อย 12 ตัวอักษร ไม่เกิน 72 ไบต์</small>
            </div>
            <button class="btn btn-primary" type="submit">บันทึกบัญชี</button>
        </form>
        <?php if ($selected && (int)$selected['id'] !== $self): ?>
        <form method="post" action="<?= e($url) ?>" style="margin-top:12px">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="id" value="<?= (int)$selected['id'] ?>">
            <button class="btn btn-outline" name="action" value="<?= $selected['disabled_at'] ? 'enable' : 'disable' ?>"><?= $selected['disabled_at'] ? 'เปิดใช้งานบัญชี' : 'ระงับการเข้าสู่ระบบ' ?></button>
        </form>
        <?php endif; ?>
    </section>
</div>
    </div>
</main>
<script src="<?= e(assetUrl('admin/js/admin.js')) ?>"></script>
<script>window.lucide?.createIcons()</script>
</body>
</html>
