<?php

function senaOperationsReady(PDO $db): bool {
    static $ready = null;
    return $ready ??= cmsTableExists($db, 'sena_rate_windows');
}

function senaAudit(PDO $db, string $event, ?int $subject = null, string $detail = ''): void {
    $write = $db->prepare('INSERT INTO sena_operator_audit (actor_id,event,subject_id,detail) VALUES (?,?,?,?)');
    $write->execute([(int)($_SESSION['admin_id'] ?? 0), $event, $subject, $detail]);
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
