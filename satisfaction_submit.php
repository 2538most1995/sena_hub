<?php
declare(strict_types=1);

/**
 * E-Satisfaction Website Survey Endpoint (JSON)
 */
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/sena_operations.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed'], JSON_UNESCAPED_UNICODE);
    exit;
}

$token = $_POST['csrf_token'] ?? '';
if (!is_string($token) || !verifyCsrfToken($token)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'แบบฟอร์มหมดอายุ กรุณารีเฟรชหน้าเว็บแล้วลองอีกครั้ง'], JSON_UNESCAPED_UNICODE);
    exit;
}

$rating = filter_var($_POST['rating'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
if ($rating === false) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'กรุณาเลือกคะแนนความพึงพอใจ 1 ถึง 5'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $db = getDB();
    if (senaOperationsReady($db) && !senaRateAllowed($db, 'satisfaction_vote', 15, 300)) {
        header('Retry-After: 300');
        http_response_code(429);
        echo json_encode(['success' => false, 'message' => 'ส่งแบบประเมินถี่เกินไป กรุณารอสักครู่แล้วลองใหม่'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (!cmsTableExists($db, 'site_satisfaction_votes')) {
        $db->exec("CREATE TABLE IF NOT EXISTS site_satisfaction_votes (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            vote_day DATE NOT NULL,
            voter_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
            rating TINYINT UNSIGNED NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_day_voter (vote_day, voter_hash)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    $today = (new DateTimeImmutable('today', new DateTimeZone('Asia/Bangkok')))->format('Y-m-d');
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    $ua = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 120);
    $voterHash = hash('sha256', $today . '|' . $ip . '|' . $ua);

    $stmt = $db->prepare('INSERT INTO site_satisfaction_votes (vote_day, voter_hash, rating) VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE rating = VALUES(rating)');
    $stmt->execute([$today, $voterHash, (int)$rating]);

    $agg = $db->query('SELECT COUNT(*) AS total, AVG(rating) AS avg_rating FROM site_satisfaction_votes')->fetch();
    echo json_encode([
        'success' => true,
        'message' => 'ขอบคุณสำหรับการประเมินความพึงพอใจครับ บันทึกคะแนนเรียบร้อยแล้ว',
        'total' => (int)($agg['total'] ?? 0),
        'average' => round((float)($agg['avg_rating'] ?? $rating), 2),
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('Satisfaction vote failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'ไม่สามารถบันทึกคะแนนได้ในขณะนี้ กรุณาลองอีกครั้ง'], JSON_UNESCAPED_UNICODE);
}
