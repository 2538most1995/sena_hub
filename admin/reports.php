<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin(true);

$adminTitle = 'รายงานผลการดำเนินงาน';
$db = getDB();
$teacherWorkspace = isReportTeacher();
$currentUserId = (int)$_SESSION['admin_id'];
$canManageTeachers = ($_SESSION['admin_role'] ?? '') === 'admin';
$reportTypes = getReportPageDefinitions();
$reportTypes['qualification']['label'] = 'พัฒนาผู้เรียน (คุณวุฒิตามระดับ)';
$reportsUrl = buildAppUrl('admin/reports.php');
$urlFor = static function (string $type = '', string $year = '', array $extra = []) use ($reportsUrl): string {
    $query = array_filter(['type' => $type, 'year' => $year] + $extra, static fn($value) => $value !== '');
    return $reportsUrl . ($query ? '?' . http_build_query($query) : '');
};

$filterType = activityReportText($_GET, 'type');
$filterType = isset($reportTypes[$filterType]) ? $filterType : '';
$filterYear = activityReportText($_GET, 'year');
$filterYear = mb_strlen($filterYear) <= 20 ? $filterYear : '';
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$action = $isPost ? activityReportText($_POST, 'form_action') : (activityReportText($_GET, 'action') ?: 'list');
if (!in_array($action, ['list', 'add', 'edit', 'delete'], true) || ($isPost && $action === 'list')) {
    http_response_code(404);
    exit('ไม่พบหน้ารายงาน');
}
if ($isPost && !verifyCsrfToken()) {
    http_response_code(403);
    exit('เซสชันหมดอายุ กรุณาเปิดหน้ารายงานอีกครั้ง');
}
if ($action === 'delete' && (!$isPost || $teacherWorkspace)) {
    http_response_code($teacherWorkspace ? 403 : 405);
    exit('ไม่สามารถลบรายงานจากคำขอนี้');
}

$id = (int)activityReportText($isPost ? $_POST : $_GET, 'id');
$item = null;
if ($action === 'edit' || $action === 'delete') {
    $stmt = $db->prepare('SELECT * FROM operation_reports WHERE id = ?' . ($teacherWorkspace ? ' AND responsible_user_id = ?' : ''));
    $stmt->execute($teacherWorkspace ? [$id, $currentUserId] : [$id]);
    $item = $stmt->fetch();
    if (!$item) {
        http_response_code(404);
        exit('ไม่พบกิจกรรมที่คุณมีสิทธิ์แก้ไข');
    }
}

if ($action === 'delete') {
    $db->prepare('DELETE FROM operation_reports WHERE id = ?')->execute([$id]);
    $_SESSION['activity_report_message'] = 'ลบรายงานแล้ว';
    header('Location: ' . $urlFor($filterType, $filterYear), true, 303);
    exit;
}

$errors = [];
$teachers = [];
$form = [];
if ($action !== 'list') {
    if (!$teacherWorkspace) {
        $teachers = $db->query("SELECT id, COALESCE(NULLIF(fullname, ''), username) AS name
                                FROM users ORDER BY role = 'teacher' DESC, fullname, username")->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    $form = $item ?: [
        'report_type' => $filterType ?: 'lifelong',
        'fiscal_year' => $filterYear,
        'responsible_user_id' => $teacherWorkspace ? $currentUserId : null,
        'is_active' => 0,
    ];
}

if ($isPost) {
    [$activity, $errors] = validateActivityReportFields($_POST);
    $responsibleId = $teacherWorkspace ? $currentUserId : (int)activityReportText($_POST, 'responsible_user_id');
    $form = array_replace($form, $activity, [
        'title' => activityReportText($_POST, 'title'),
        'report_type' => activityReportText($_POST, 'report_type'),
        'fiscal_year' => activityReportText($_POST, 'fiscal_year'),
        'is_active' => !empty($_POST['is_active']) ? 1 : 0,
        'responsible_user_id' => $responsibleId ?: null,
    ]);
    if (!$teacherWorkspace) {
        $form['excerpt'] = activityReportText($_POST, 'excerpt');
        $form['content'] = sanitizeRichContent(activityReportText($_POST, 'content'));
        $form['sort_order'] = max(0, min(2147483647, (int)activityReportText($_POST, 'sort_order')));
        $form['image'] = activityReportText($_POST, 'current_image');
    }

    if ($form['title'] === '' || mb_strlen($form['title']) > 500) {
        $errors[] = 'กรอกชื่อกิจกรรมหรือโครงการให้ครบ โดยใช้ไม่เกิน 500 ตัวอักษร';
    }
    if (!isset($reportTypes[$form['report_type']])) {
        $errors[] = 'กรุณาเลือกงานที่รับผิดชอบ';
    }
    if (mb_strlen($form['fiscal_year']) > 20) {
        $errors[] = 'ปีงบประมาณหรือปีการศึกษาต้องไม่เกิน 20 ตัวอักษร';
    }
    if (!$teacherWorkspace && $responsibleId && !isset($teachers[$responsibleId])) {
        $errors[] = 'กรุณาเลือกครูผู้รับผิดชอบจากรายชื่อ';
    }
    if (mb_strlen((string)($form['excerpt'] ?? '')) > 500) {
        $errors[] = 'คำอธิบายสั้นต้องไม่เกิน 500 ตัวอักษร';
    }
    $isActivity = $action === 'add' || !empty($item['is_activity_report']) || activityReportHasFields($form);
    if ($isActivity && $form['is_active'] && !activityReportHasResults($form)) {
        $errors[] = 'ก่อนเผยแพร่รายงาน กรุณากรอกกลุ่มเป้าหมาย ผลการดำเนินงาน และงบประมาณที่ใช้';
    }

    if (!$errors && !$teacherWorkspace && !empty($_FILES['image']['name'])) {
        $upload = uploadFile($_FILES['image'], 'reports', ['orient_jpeg' => true]);
        if ($upload['success']) {
            $form['image'] = $upload['path'];
        } else {
            $errors[] = $upload['message'];
        }
    }

    if (!$errors) {
        $reportValues = [
            $form['report_type'], $form['title'], $form['fiscal_year'], $form['is_active'], (int)$isActivity,
            ...array_map(static fn($value) => $value === '' ? null : $value, array_values($activity)),
        ];
        $extraValues = [$form['content'] ?? '', $form['excerpt'] ?? '', $form['image'] ?? '', $form['sort_order'] ?? 0];
        if ($action === 'add') {
            $stmt = $db->prepare('INSERT INTO operation_reports
                (report_type, title, fiscal_year, is_active, is_activity_report, target_group, target_count, result_summary,
                 result_count, budget_used, content, excerpt, image, sort_order, responsible_user_id, author_id)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([...$reportValues, ...$extraValues, $form['responsible_user_id'], $currentUserId]);
        } else {
            $update = 'UPDATE operation_reports SET report_type = ?, title = ?, fiscal_year = ?, is_active = ?,
                       is_activity_report = ?, target_group = ?, target_count = ?, result_summary = ?, result_count = ?, budget_used = ?';
            if ($teacherWorkspace) {
                $stmt = $db->prepare($update . ' WHERE id = ? AND responsible_user_id = ?');
                $stmt->execute([...$reportValues, $id, $currentUserId]);
                if (!$stmt->rowCount()) {
                    $owner = $db->prepare('SELECT 1 FROM operation_reports WHERE id = ? AND responsible_user_id = ?');
                    $owner->execute([$id, $currentUserId]);
                    if (!$owner->fetchColumn()) {
                        http_response_code(404);
                        exit('ไม่พบกิจกรรมที่คุณมีสิทธิ์แก้ไข');
                    }
                }
            } else {
                $stmt = $db->prepare($update . ', content = ?, excerpt = ?, image = ?, sort_order = ?, responsible_user_id = ? WHERE id = ?');
                $stmt->execute([...$reportValues, ...$extraValues, $form['responsible_user_id'], $id]);
            }
        }
        $_SESSION['activity_report_message'] = 'บันทึกรายงานแล้ว';
        header('Location: ' . $urlFor($form['report_type'], $filterYear === $form['fiscal_year'] ? $filterYear : ''), true, 303);
        exit;
    }
    http_response_code(422);
}

$message = $_SESSION['activity_report_message'] ?? '';
unset($_SESSION['activity_report_message']);
$yearOptions = [];
$items = [];
$byType = [];
$totals = ['reports' => 0, 'target' => null, 'result' => null, 'budget' => null];
$canSort = !$teacherWorkspace && $filterYear === '';
if ($action === 'list') {
    $scope = $teacherWorkspace ? ['r.responsible_user_id = ?'] : [];
    $params = $teacherWorkspace ? [$currentUserId] : [];
    $where = static fn(array $parts) => $parts ? ' WHERE ' . implode(' AND ', $parts) : '';
    $stmt = $db->prepare("SELECT DISTINCT r.fiscal_year FROM operation_reports r"
        . $where([...$scope, "r.fiscal_year <> ''"]) . ' ORDER BY r.fiscal_year DESC');
    $stmt->execute($params);
    $yearOptions = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if ($filterYear !== '') {
        $scope[] = 'r.fiscal_year = ?';
        $params[] = $filterYear;
    }
    $stmt = $db->prepare('SELECT r.report_type, COUNT(*) AS reports, SUM(r.target_count) AS target, SUM(r.result_count) AS result, SUM(r.budget_used) AS budget
                          FROM operation_reports r' . $where($scope) . ' GROUP BY r.report_type');
    $stmt->execute($params);
    foreach ($stmt->fetchAll() as $summary) {
        $byType[$summary['report_type']] = (int)$summary['reports'];
        if ($filterType === '' || $filterType === $summary['report_type']) {
            foreach ($totals as $metric => $value) {
                if ($summary[$metric] !== null) {
                    $totals[$metric] = ($value ?? 0) + $summary[$metric];
                }
            }
        }
    }

    if ($filterType !== '') {
        $scope[] = 'r.report_type = ?';
        $params[] = $filterType;
    }
    $stmt = $db->prepare("SELECT r.id, r.title, r.report_type, r.fiscal_year, r.is_active, r.target_group, r.target_count,
                                LEFT(r.result_summary, 180) AS result_summary, r.result_count, r.budget_used,
                                COALESCE(NULLIF(u.fullname, ''), u.username) AS responsible_name
                         FROM operation_reports r LEFT JOIN users u ON u.id = r.responsible_user_id"
        . $where($scope) . ' ORDER BY r.report_type, r.sort_order, r.created_at DESC, r.id DESC');
    $stmt->execute($params);
    $items = $stmt->fetchAll();
}

$adminLoadMediaPicker = !$teacherWorkspace && $action !== 'list';
$adminLoadRichEditor = $adminLoadMediaPicker;
include __DIR__ . '/includes/admin_header.php';
include __DIR__ . '/includes/admin_sidebar.php';
?>

<?php if ($message !== ''): ?>
    <div class="alert alert-success" role="status"><?= e($message) ?></div>
<?php endif; ?>

<?php if ($action === 'list'): ?>
    <?php include __DIR__ . '/includes/activity_report_list.php'; ?>
<?php else: ?>
    <?php include __DIR__ . '/includes/activity_report_form.php'; ?>
<?php endif; ?>

    </div>
</main>
<script src="<?= e(assetUrl('admin/js/admin.js')) ?>"></script>
<script>window.lucide?.createIcons();</script>
</body>
</html>
