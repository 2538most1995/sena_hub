<?php
require_once __DIR__.'/includes/functions.php';
require_once __DIR__.'/includes/sena_operations.php';

$db = getDB();
$trackingReady = senaOperationsReady($db);
$serviceUrl = buildAppUrl('services.php');
$result = null;
$trackingResult = null;
$action = $_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['action'] ?? '') : '';
if ($action !== '') {
    header('Cache-Control: private, no-store');
    header('Referrer-Policy: same-origin');
    try {
        if ($action === 'submit') {
            $result = senaSubmitContact($_POST);
            http_response_code($result['status']);
        } elseif ($action === 'track') {
            $token = $_POST['csrf_token'] ?? '';
            $rawCode = $_POST['tracking_code'] ?? '';
            $code = is_string($rawCode) && strlen($rawCode) <= 80 ? strtoupper(preg_replace('/[\s-]+/','',$rawCode)) : '';
            if (!is_string($token) || !verifyCsrfToken($token)) {
                http_response_code(403);
                $trackingResult = ['error'=>'แบบฟอร์มหมดอายุ กรุณาลองอีกครั้ง'];
            } elseif (!$trackingReady) {
                http_response_code(503);
                $trackingResult = ['error'=>'ระบบติดตามสถานะยังไม่พร้อมใช้งาน'];
            } elseif (!senaRateAllowed($db,'track',60,600)) {
                http_response_code(429);
                $trackingResult = ['error'=>'มีการค้นหาหลายครั้ง กรุณาลองภายหลัง'];
            } elseif (!preg_match('/^[0-9A-F]{32}$/D',$code)) {
                http_response_code(422);
                $trackingResult = ['error'=>'ตรวจสอบรหัสติดตามที่ได้รับตอนส่งคำร้อง'];
            } else {
                $stmt = $db->prepare('SELECT r.status,r.updated_at FROM sena_request_tracking t
                    JOIN contact_requests r ON r.id=t.request_id WHERE t.code_hash=? LIMIT 1');
                $stmt->execute([hash('sha256',$code)]);
                $trackingResult = $stmt->fetch() ?: ['error'=>'ไม่พบคำร้องสำหรับรหัสที่ระบุ'];
            }
        } else {
            http_response_code(400);
        }
    } catch (Throwable $e) {
        error_log('SENA public service request failed');
        http_response_code(500);
        if ($action === 'submit') $result = ['success'=>false,'message'=>'ส่งข้อความไม่สำเร็จ กรุณาลองอีกครั้ง'];
        if ($action === 'track') $trackingResult = ['error'=>'ตรวจสอบสถานะไม่สำเร็จ กรุณาลองอีกครั้ง'];
    }
}

$csrf = getCsrfToken();
$preselectType = is_string($_GET['type'] ?? null) ? normalizeContactType($_GET['type']) : '';
$preselectSubject = is_string($_GET['subject'] ?? null) ? mb_substr(trim($_GET['subject']), 0, 200) : '';
$fieldValue = static function (string $name) use ($action, $result, $preselectType, $preselectSubject): string {
    if ($action === 'submit' && empty($result['success']) && is_string($_POST[$name] ?? null)) {
        return $_POST[$name];
    }
    if ($name === 'contact_type' && $preselectType !== '') {
        return $preselectType;
    }
    if ($name === 'subject' && $preselectSubject !== '') {
        return $preselectSubject;
    }
    return '';
};
$pageTitle = 'ศูนย์บริการประชาชน';
$pageDescription = 'ติดต่อหน่วยงาน แจ้งปัญหา ร้องเรียน/แจ้งเบาะแสการทุจริต และติดตามสถานะคำร้องออนไลน์';
include __DIR__.'/includes/header.php';
?>
<main>
    <header class="public-page-heading"><div class="container">
        <nav aria-label="เส้นทางนำทาง"><a href="<?= e(buildAppUrl('')) ?>">หน้าแรก</a> / ศูนย์บริการประชาชน</nav>
        <h1><?= e($pageTitle) ?></h1><p><?= e($pageDescription) ?></p>
    </div></header>
    <div class="container service-workspace">
        <section aria-labelledby="service-submit">
            <h2 id="service-submit">ส่งคำร้องหรือข้อความ</h2>
            <?php if ($fieldValue('contact_type') === 'complaint'): ?>
            <div class="service-feedback" style="border-inline-start-color:#be123c;background:#fff1f2;">
                <p><strong>ช่องทางรับเรื่องร้องเรียน / แจ้งเบาะแสการทุจริต (ITA):</strong> ข้อมูลของผู้แจ้งจะถูกเก็บรักษาเป็นความลับตาม พ.ร.บ. คุ้มครองข้อมูลส่วนบุคคล ท่านจะได้รับรหัสติดตามสถานะทันทีหลังส่งเรื่อง</p>
            </div>
            <?php endif; ?>
            <?php if ($result): ?>
            <div class="service-feedback" role="<?= !empty($result['success']) ? 'status' : 'alert' ?>">
                <p><?= e($result['message']) ?></p>
                <?php if (!empty($result['tracking_code'])): ?>
                <p>เก็บรหัสนี้ไว้สำหรับติดตามสถานะ <strong class="service-code"><?= e($result['tracking_code']) ?></strong></p>
                <a href="#request-status">ไปที่แบบฟอร์มติดตามสถานะ</a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            <form method="post" action="<?= e($serviceUrl) ?>#service-submit">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="action" value="submit">
                <label hidden>เว็บไซต์<input name="website" tabindex="-1" autocomplete="off"></label>
                <label>ประเภทข้อความ
                    <select name="contact_type">
                        <?php foreach (getContactTypeOptions() as $key=>$label): ?>
                        <option value="<?= e($key) ?>" <?= $key === $fieldValue('contact_type') ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>ชื่อผู้ติดต่อ <input name="name" autocomplete="name" maxlength="150" value="<?= e($fieldValue('name')) ?>" required></label>
                <label>อีเมลสำหรับติดต่อกลับ <input type="email" name="email" autocomplete="email" maxlength="190" value="<?= e($fieldValue('email')) ?>"></label>
                <label>โทรศัพท์สำหรับติดต่อกลับ <input type="tel" name="phone" autocomplete="tel" maxlength="50" value="<?= e($fieldValue('phone')) ?>"></label>
                <label>หัวข้อ <input name="subject" maxlength="255" value="<?= e($fieldValue('subject')) ?>" required></label>
                <label>รายละเอียด <textarea name="message" rows="5" maxlength="5000" required><?= e($fieldValue('message')) ?></textarea></label>
                <p>ข้อมูลในแบบฟอร์มใช้เพื่อดำเนินการและติดต่อกลับ กรุณาระบุเฉพาะข้อมูลที่จำเป็นสำหรับคำร้อง</p>
                <button class="btn btn-primary" type="submit">ส่งคำร้อง</button>
            </form>
        </section>
        <section aria-labelledby="request-status">
            <h2 id="request-status">ติดตามสถานะคำร้อง</h2>
            <?php if ($trackingResult): ?>
            <?php if (isset($trackingResult['error'])): ?>
                <p role="alert" class="service-feedback"><?= e($trackingResult['error']) ?></p>
            <?php else: ?>
                <div class="service-feedback" role="status">
                    <p><strong><?= e(getContactRequestStatusOptions()[$trackingResult['status']] ?? 'รับเรื่องแล้ว') ?></strong></p>
                    <p>อัปเดต <?= e(thaiDateShort($trackingResult['updated_at'])) ?></p>
                </div>
            <?php endif; ?>
            <?php endif; ?>
            <?php if ($trackingReady): ?>
            <form method="post" action="<?= e($serviceUrl) ?>#request-status">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="action" value="track">
                <label>รหัสติดตาม <input name="tracking_code" spellcheck="false" autocapitalize="characters" autocomplete="off" maxlength="64" required></label>
                <button class="btn btn-primary" type="submit">ตรวจสอบสถานะ</button>
            </form>
            <?php else: ?><p>ระบบติดตามสถานะยังไม่พร้อมใช้งาน</p><?php endif; ?>
            <h2>คำถามที่พบบ่อย</h2>
            <details><summary>รหัสติดตามอยู่ที่ไหน</summary><p>ระบบจะแสดงรหัสหลังส่งคำร้องสำเร็จ คัดลอกหรือจดไว้ใช้ตรวจสอบสถานะครั้งถัดไป</p></details>
            <details><summary>มีช่องทางติดต่ออื่นหรือไม่</summary><p>ดูเบอร์โทรและอีเมลของหน่วยงานที่ <a href="<?= e(buildAppUrl('contact.php')) ?>">หน้าติดต่อเรา</a> หรือค้นหา <a href="<?= e(buildAppUrl('subdistricts.php')) ?>">ศกร.ระดับตำบลทั้ง 17 ตำบล</a> และ <a href="<?= e(buildAppUrl('ita.php')) ?>">ศูนย์ข้อมูลโปร่งใส ITA/OIT</a></p></details>
        </section>
    </div>
</main>
<?php include __DIR__.'/includes/footer.php'; ?>
