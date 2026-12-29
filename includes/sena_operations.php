<?php

function senaOperationsReady(PDO $db): bool {
    static $ready = null;
    return $ready ??= cmsTableExists($db, 'sena_rate_windows');
}

function senaAudit(PDO $db, string $event, ?int $subject = null, string $detail = ''): void {
    $write = $db->prepare('INSERT INTO sena_operator_audit (actor_id,event,subject_id,detail) VALUES (?,?,?,?)');
    $write->execute([(int)($_SESSION['admin_id'] ?? 0), $event, $subject, $detail]);
}

function senaSafeAudit(PDO $db, string $event, ?int $subject = null, string $detail = ''): void {
    try {
        if (!senaOperationsReady($db)) {
            return;
        }
        senaAudit(
            $db,
            mb_substr(trim($event), 0, 48, 'UTF-8'),
            $subject,
            mb_substr(trim($detail), 0, 255, 'UTF-8')
        );
    } catch (Throwable $e) {
        error_log('SENA audit log skipped: ' . $e->getMessage());
    }
}

function renderAdminPagination(int $page, int $totalPages, int $totalItems, array $queryParams = []): void {
    if ($totalPages <= 1) {
        return;
    }
    $buildHref = static function (int $targetPage) use ($queryParams): string {
        $params = array_filter($queryParams, static fn($v) => $v !== '' && $v !== null);
        $params['page'] = $targetPage;
        return '?' . http_build_query($params);
    };
    $start = max(1, $page - 2);
    $end = min($totalPages, $page + 2);
    echo '<nav class="admin-pagination" aria-label="การแบ่งหน้าตาราง" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;padding:14px 18px;border-top:1px solid #e2e8f0;font-size:.86rem;">';
    echo '<span style="color:#475569;">หน้า ' . number_format($page) . ' จาก ' . number_format($totalPages) . ' (ทั้งหมด ' . number_format($totalItems) . ' รายการ)</span>';
    echo '<div style="display:flex;gap:6px;flex-wrap:wrap;">';
    if ($page > 1) {
        echo '<a class="btn btn-sm btn-outline" href="' . e($buildHref($page - 1)) . '">&laquo; ก่อนหน้า</a>';
    }
    for ($p = $start; $p <= $end; $p++) {
        $cls = $p === $page ? 'btn btn-sm btn-primary' : 'btn btn-sm btn-outline';
        $aria = $p === $page ? ' aria-current="page"' : '';
        echo '<a class="' . $cls . '" href="' . e($buildHref($p)) . '"' . $aria . '>' . $p . '</a>';
    }
    if ($page < $totalPages) {
        echo '<a class="btn btn-sm btn-outline" href="' . e($buildHref($page + 1)) . '">ถัดไป &raquo;</a>';
    }
    echo '</div></nav>';
}

/** Fixed-window rate limit backed by MySQL, shared by all PHP workers. */
function senaRateAllowed(PDO $db, string $scope, int $limit, int $seconds): bool {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $key = hash('sha256', $scope . '|' . $ip);
    $window = intdiv(time(), $seconds) * $seconds;
    $write = $db->prepare('INSERT INTO sena_rate_windows (scope_key,window_start,requests) VALUES (?, ?, 1)
        ON DUPLICATE KEY UPDATE requests=IF(window_start=?, requests+1, 1), window_start=?');
    $write->execute([$key, $window, $window, $window]);
    $read = $db->prepare('SELECT requests FROM sena_rate_windows WHERE scope_key=?');
    $read->execute([$key]);
    if (random_int(1, 100) === 1) {
        $cleanup = $db->prepare('DELETE FROM sena_rate_windows WHERE window_start < ? LIMIT 500');
        $cleanup->execute([time() - 172800]);
    }
    return (int)$read->fetchColumn() <= $limit;
}

function senaAccount(PDO $db, int $id): ?array {
    $protected = senaOperationsReady($db);
    $statement = $db->prepare('SELECT u.id,u.username,u.password,u.fullname,u.role' .
        ($protected ? ',d.disabled_at,d.session_version FROM users u LEFT JOIN sena_account_access d ON d.user_id=u.id' : ' FROM users u') .
        ' WHERE u.id=? LIMIT 1');
    $statement->execute([$id]);
    return $statement->fetch() ?: null;
}

function senaSessionStamp(array $user): string {
    return hash('sha256', $user['password'] . '|' . $user['role'] . '|' . ($user['session_version'] ?? 0));
}

function senaSubmitContact(array $input, bool $checkHoneypot = true): array {
    $fail = static fn (int $status, string $message) => ['success'=>false,'status'=>$status,'message'=>$message];
    $csrf = $input['csrf_token'] ?? '';
    if (!is_string($csrf) || !verifyCsrfToken($csrf)) {
        return $fail(403, 'แบบฟอร์มหมดอายุ กรุณาโหลดหน้านี้ใหม่');
    }
    foreach (['name','email','phone','subject','message','page_url','contact_type','website'] as $key) {
        if (isset($input[$key]) && !is_string($input[$key])) return $fail(422, 'ตรวจสอบรูปแบบข้อมูลที่กรอก');
    }
    if ($checkHoneypot && trim($input['website'] ?? '') !== '') return $fail(422, 'ตรวจสอบรูปแบบข้อมูลที่กรอก');
    if (mb_strlen($input['message'] ?? '') > 5000) return $fail(422, 'รายละเอียดต้องมีไม่เกิน 5,000 ตัวอักษร');
    $db = getDB();
    $tracking = senaOperationsReady($db);
    if ($tracking && !senaRateAllowed($db, 'contact', 20, 600)) {
        return $fail(429, 'ส่งข้อความหลายครั้ง กรุณาลองอีกครั้งภายหลัง');
    }
    $result = createContactRequest($input, [
        'tracking'=>$tracking,
        'ip_address'=>$_SERVER['REMOTE_ADDR'] ?? '',
        'user_agent'=>$_SERVER['HTTP_USER_AGENT'] ?? '',
    ]);
    unset($result['telegram'], $result['id']);
    return $result + ['status'=>!empty($result['success']) ? 200 : 422];
}
