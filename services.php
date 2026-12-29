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
$pageCanonical = absoluteUrl($serviceUrl);
$selectedContactType = $fieldValue('contact_type') ?: 'general';
$contactTypeHints = [
    'general' => 'สอบถามการสมัครเรียน หลักสูตร หรือข้อมูลทั่วไป',
    'issue' => 'แจ้งปัญหาการใช้งานเว็บไซต์ เอกสาร หรือบริการ',
    'admin' => 'ประสานงานผู้ดูแลระบบหรือปรับปรุงข้อมูล',
    'complaint' => 'ร้องเรียน / แจ้งเบาะแสการทุจริต (เก็บรักษาความลับ)',
];
include __DIR__.'/includes/header.php';
?>
<header class="public-page-heading">
    <div class="container">
        <nav class="breadcrumb" aria-label="เส้นทางนำทาง">
            <a href="<?= e(buildAppUrl('')) ?>">หน้าแรก</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">ศูนย์บริการประชาชน</span>
        </nav>
        <h1><?= e($pageTitle) ?></h1>
        <p><?= e($pageDescription) ?></p>
    </div>
</header>
<main class="container service-workspace">
    <section aria-labelledby="service-submit">
        <h2 id="service-submit">ส่งคำร้องหรือข้อความ</h2>
        <?php if ($selectedContactType === 'complaint'): ?>
        <div class="service-feedback" style="border-inline-start-color:#be123c;background:#fff1f2;">
            <p><strong>ช่องทางรับเรื่องร้องเรียน / แจ้งเบาะแสการทุจริต (ITA):</strong> ข้อมูลของผู้แจ้งจะถูกเก็บรักษาเป็นความลับตาม พ.ร.บ. คุ้มครองข้อมูลส่วนบุคคล ท่านจะได้รับรหัสติดตามสถานะทันทีหลังส่งเรื่อง</p>
        </div>
        <?php endif; ?>
        <?php if ($result): ?>
        <div class="service-feedback" role="<?= !empty($result['success']) ? 'status' : 'alert' ?>">
            <p><?= e($result['message']) ?></p>
            <?php if (!empty($result['tracking_code'])): ?>
            <p>เก็บรหัสนี้ไว้สำหรับติดตามสถานะ <strong class="service-code"><?= e($result['tracking_code']) ?></strong></p>
            <div class="contact-actions-row" style="margin-top:10px;">
                <button type="button" class="share-chip share-chip-copy" data-copy-url="<?= e($result['tracking_code']) ?>">
                    <i data-lucide="copy" style="width:15px;height:15px" aria-hidden="true"></i>
                    <span>คัดลอกรหัสติดตาม</span>
                </button>
                <a href="#request-status" class="site-action site-action-secondary">ไปที่แบบฟอร์มติดตามสถานะ</a>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        <form method="post" action="<?= e($serviceUrl) ?>#service-submit">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="submit">
            <label hidden>เว็บไซต์<input name="website" tabindex="-1" autocomplete="off"></label>
            <fieldset class="service-type-fieldset">
                <legend>ประเภทคำร้องหรือข้อความ <span class="service-req" aria-hidden="true">*</span></legend>
                <div class="service-type-grid">
                    <?php foreach (getContactTypeOptions() as $key => $label): ?>
                    <label class="service-type-card" for="svc-type-<?= e($key) ?>">
                        <input id="svc-type-<?= e($key) ?>" type="radio" name="contact_type" value="<?= e($key) ?>" <?= $key === $selectedContactType ? 'checked' : '' ?>>
                        <span>
                            <strong><?= e($label) ?></strong>
                            <small><?= e($contactTypeHints[$key] ?? '') ?></small>
                        </span>
                    </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>
            <label for="svc-name"><span class="service-label-text">ชื่อผู้ติดต่อ <span class="service-req" aria-hidden="true">*</span></span>
                <input id="svc-name" name="name" autocomplete="name" maxlength="150" placeholder="เช่น นายสมชาย ใจดี" value="<?= e($fieldValue('name')) ?>" required>
            </label>
            <label for="svc-email"><span class="service-label-text">อีเมลสำหรับติดต่อกลับ</span>
                <input id="svc-email" type="email" name="email" autocomplete="email" maxlength="190" placeholder="name@example.com" value="<?= e($fieldValue('email')) ?>">
            </label>
            <label for="svc-phone"><span class="service-label-text">โทรศัพท์สำหรับติดต่อกลับ</span>
                <input id="svc-phone" type="tel" inputmode="tel" name="phone" autocomplete="tel" maxlength="50" placeholder="เช่น 08x-xxx-xxxx" value="<?= e($fieldValue('phone')) ?>">
            </label>
            <label for="svc-subject"><span class="service-label-text">หัวข้อ <span class="service-req" aria-hidden="true">*</span></span>
                <input id="svc-subject" name="subject" maxlength="255" placeholder="ระบุเรื่องที่ต้องการติดต่อหรือสอบถาม" value="<?= e($fieldValue('subject')) ?>" required>
            </label>
            <label for="svc-message"><span class="service-label-text">รายละเอียด <span class="service-req" aria-hidden="true">*</span></span>
                <textarea id="svc-message" name="message" rows="5" maxlength="5000" placeholder="อธิบายรายละเอียด วันเวลา สถานที่ หรือข้อมูลที่ต้องการให้หน่วยงานดำเนินการ" required><?= e($fieldValue('message')) ?></textarea>
            </label>
            <p>ข้อมูลในแบบฟอร์มใช้เพื่อดำเนินการและติดต่อกลับตาม <a href="<?= BASE_URL ?>/policy.php#pdpa">ประกาศความเป็นส่วนตัว (PDPA)</a> กรุณาระบุเฉพาะข้อมูลที่จำเป็นสำหรับคำร้อง</p>
            <button class="btn btn-primary" type="submit">ส่งคำร้อง</button>
        </form>
    </section>
    <section aria-labelledby="request-status">
        <h2 id="request-status">ติดตามสถานะคำร้อง</h2>
        <?php if ($trackingResult): ?>
        <?php if (isset($trackingResult['error'])): ?>
            <p role="alert" class="service-feedback"><?= e($trackingResult['error']) ?></p>
        <?php else:
            $stKey = (string)($trackingResult['status'] ?? 'new');
            $stLabel = getContactRequestStatusOptions()[$stKey] ?? 'รับเรื่องแล้ว';
            $stepIndex = match ($stKey) {
                'done' => 3,
                'in_progress' => 2,
                default => 1,
            };
        ?>
            <div class="service-feedback" role="status">
                <p>สถานะปัจจุบัน: <strong><?= e($stLabel) ?></strong></p>
                <p>อัปเดตล่าสุด: <?= e(thaiDateShort($trackingResult['updated_at'])) ?></p>
                <ol class="service-stepper" aria-label="ขั้นตอนการดำเนินการคำร้อง">
                    <li class="<?= $stepIndex > 1 ? 'is-done' : 'is-current' ?>">1. รับเรื่องแล้ว</li>
                    <li class="<?= $stepIndex > 2 ? 'is-done' : ($stepIndex === 2 ? 'is-current' : '') ?>">2. กำลังดำเนินการ</li>
                    <li class="<?= $stepIndex >= 3 ? 'is-done' : '' ?>">3. ดำเนินการแล้ว</li>
                </ol>
            </div>
        <?php endif; ?>
        <?php endif; ?>
        <?php if ($trackingReady): ?>
        <form method="post" action="<?= e($serviceUrl) ?>#request-status">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="track">
            <label for="svc-track-code"><span class="service-label-text">รหัสติดตาม <span class="service-req" aria-hidden="true">*</span></span>
                <input id="svc-track-code" name="tracking_code" spellcheck="false" autocapitalize="characters" autocomplete="off" maxlength="64" placeholder="วางรหัสติดตาม 32 หลักที่ได้รับ" required>
            </label>
            <button class="btn btn-primary" type="submit">ตรวจสอบสถานะ</button>
        </form>
        <?php else: ?><p>ระบบติดตามสถานะยังไม่พร้อมใช้งาน</p><?php endif; ?>
        <h2>คำถามที่พบบ่อย</h2>
        <details><summary>รหัสติดตามอยู่ที่ไหน</summary><p>ระบบจะแสดงรหัสหลังส่งคำร้องสำเร็จ คัดลอกหรือจดไว้ใช้ตรวจสอบสถานะครั้งถัดไป</p></details>
        <details><summary>มีช่องทางติดต่ออื่นหรือไม่</summary><p>ดูเบอร์โทรและอีเมลของหน่วยงานที่ <a href="<?= e(buildAppUrl('contact.php')) ?>">หน้าติดต่อเรา</a> หรือค้นหา <a href="<?= e(buildAppUrl('subdistricts.php')) ?>">ศกร.ระดับตำบลทั้ง 17 ตำบล</a> และ <a href="<?= e(buildAppUrl('ita.php')) ?>">ศูนย์ข้อมูลโปร่งใส ITA/OIT</a></p></details>
    </section>
</main>
<?php include __DIR__.'/includes/footer.php'; ?>
