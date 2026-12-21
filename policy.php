<?php
/**
 * นโยบายเว็บไซต์ การคุ้มครองข้อมูลส่วนบุคคล (PDPA) และความมั่นคงปลอดภัยสารสนเทศ
 * ศูนย์ส่งเสริมการเรียนรู้ระดับอำเภอเสนา
 */
require_once __DIR__ . '/includes/functions.php';

$settings = getSettings();
$siteName = $settings['site_name'] ?? 'ศูนย์ส่งเสริมการเรียนรู้ระดับอำเภอเสนา';
$address = $settings['address'] ?? 'อำเภอเสนา จังหวัดพระนครศรีอยุธยา 13110';
$phone = $settings['phone'] ?? '035-900-091';
$email = $settings['email'] ?? 'sena.dole@gmail.com';

$pageTitle = 'นโยบายเว็บไซต์และการคุ้มครองข้อมูลส่วนบุคคล (PDPA)';
$pageDescription = 'ประกาศความเป็นส่วนตัว (PDPA) นโยบายเว็บไซต์ นโยบายความมั่นคงปลอดภัยสารสนเทศ และการใช้คุกกี้ของ ' . $siteName;
$pageCanonical = absoluteUrl(BASE_URL . '/policy.php');

include __DIR__ . '/includes/header.php';
?>
<header class="public-page-heading">
    <div class="container">
        <nav class="breadcrumb" aria-label="เส้นทางนำทาง">
            <a href="<?= BASE_URL ?>/">หน้าแรก</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">นโยบายเว็บไซต์และ PDPA</span>
        </nav>
        <h1>นโยบายเว็บไซต์และการคุ้มครองข้อมูลส่วนบุคคล (PDPA)</h1>
        <p><?= e($siteName) ?> · ปฏิบัติตามพระราชบัญญัติคุ้มครองข้อมูลส่วนบุคคล พ.ศ. 2562 และมาตรฐานเว็บไซต์ภาครัฐ</p>
    </div>
</header>

<main class="container gov-page-body">
    <nav class="policy-nav-pills" aria-label="หมวดนโยบาย">
        <a href="#pdpa"><i data-lucide="shield-check" style="width:15px;height:15px" aria-hidden="true"></i> ประกาศความเป็นส่วนตัว (PDPA)</a>
        <a href="#cookies"><i data-lucide="cookie" style="width:15px;height:15px" aria-hidden="true"></i> นโยบายการใช้คุกกี้</a>
        <a href="#website"><i data-lucide="globe" style="width:15px;height:15px" aria-hidden="true"></i> นโยบายเว็บไซต์</a>
        <a href="#security"><i data-lucide="lock" style="width:15px;height:15px" aria-hidden="true"></i> ความมั่นคงปลอดภัยสารสนเทศ</a>
    </nav>

    <article class="policy-article" id="pdpa">
        <h2>1. ประกาศความเป็นส่วนตัวและการคุ้มครองข้อมูลส่วนบุคคล (PDPA Privacy Notice)</h2>
        <p><?= e($siteName) ?> ให้ความสำคัญต่อการคุ้มครองข้อมูลส่วนบุคคลของประชาชน นักศึกษา ผู้ปกครอง ครู และบุคลากรที่เข้าใช้งานเว็บไซต์และบริการออนไลน์ของหน่วยงาน ตามพระราชบัญญัติคุ้มครองข้อมูลส่วนบุคคล พ.ศ. 2562 โดยมีหลักเกณฑ์ดังนี้:</p>
        <ul>
            <li><strong>ข้อมูลที่จัดเก็บ:</strong> เฉพาะข้อมูลที่จำเป็นต่อการให้บริการ เช่น ชื่อ-นามสกุล เบอร์โทรศัพท์ อีเมล และรายละเอียดคำร้องเมื่อท่านส่งแบบฟอร์มติดต่อหรือร้องเรียนผ่านหน้า <a href="<?= BASE_URL ?>/services.php">ศูนย์บริการประชาชน</a> รวมถึงข้อมูลจราจรทางคอมพิวเตอร์ (Log) และสถิติผู้เข้าชมภาพรวมที่ไม่ระบุตัวตน</li>
            <li><strong>วัตถุประสงค์การใช้งาน:</strong> เพื่อตอบกลับข้อซักถาม ดำเนินการตามคำร้อง/เรื่องร้องเรียน ติดตามสถานะบริการ ปรับปรุงคุณภาพเว็บไซต์ และจัดทำรายงานสถิติการให้บริการภาครัฐ</li>
            <li><strong>การเปิดเผยและเก็บรักษาข้อมูล:</strong> หน่วยงานจะไม่เปิดเผยข้อมูลส่วนบุคคลแก่บุคคลภายนอก เว้นแต่ได้รับความยินยอมจากเจ้าของข้อมูล หรือเป็นการปฏิบัติตามกฎหมาย/คำสั่งของหน่วยงานของรัฐที่มีอำนาจ</li>
            <li><strong>สิทธิของเจ้าของข้อมูลส่วนบุคคล:</strong> ท่านมีสิทธิขอเข้าถึง ขอรับสำเนา ขอแก้ไขให้ถูกต้อง ขอระงับการใช้ หรือขอให้ลบข้อมูลส่วนบุคคลของท่านได้ตามเงื่อนไขแห่งกฎหมาย โดยติดต่อหน่วยงานผ่านช่องทางด้านล่าง</li>
        </ul>
    </article>

    <article class="policy-article" id="cookies">
        <h2>2. นโยบายการใช้คุกกี้ (Cookie Policy)</h2>
        <p>เว็บไซต์นี้ใช้คุกกี้และพื้นที่จัดเก็บข้อมูลบนเบราว์เซอร์ (<code>localStorage</code>) เพื่อช่วยให้การใช้งานสะดวกรวดเร็วและรองรับการเข้าถึงอย่างเท่าเทียม:</p>
        <ul>
            <li><strong>คุกกี้ที่จำเป็นต่อการทำงานของเว็บไซต์ (Strictly Necessary):</strong> ใช้ป้องกันการส่งแบบฟอร์มซ้ำหรือปลอมแปลง (CSRF Token), การรักษาความปลอดภัยเซสชัน และการจดจำสถานะการยินยอมคุกกี้</li>
            <li><strong>คุกกี้เพื่อการเข้าถึงและปรับแต่งการแสดงผล (Preference):</strong> ใช้จดจำขนาดตัวอักษร (<kbd>ก-</kbd> / <kbd>ก</kbd> / <kbd>ก+</kbd>), โหมดสีสำหรับผู้บกพร่องทางสายตา (ปกติ / ขาว-ดำ / เหลือง) และรายการโปรดในหน้า <a href="<?= BASE_URL ?>/hub/">ศูนย์บริการครู (Digital Hub)</a> ซึ่งเก็บเฉพาะในเครื่องของท่านเท่านั้น</li>
            <li><strong>สถิติการเข้าชมภาพรวม:</strong> เว็บไซต์เก็บยอดการเข้าชมแบบไม่ระบุตัวบุคคลเพื่อใช้ประเมินและพัฒนาเนื้อหาของหน่วยงาน</li>
        </ul>
        <div class="policy-tools-row">
            <button type="button" class="site-action site-action-secondary" data-cookie-reopen>
                <i data-lucide="sliders-horizontal" aria-hidden="true"></i>
                <span>จัดการการตั้งค่าคุกกี้</span>
            </button>
            <button type="button" class="site-action site-action-secondary" data-print-page>
                <i data-lucide="printer" aria-hidden="true"></i>
                <span>พิมพ์เอกสารนโยบาย</span>
            </button>
        </div>
    </article>

    <article class="policy-article" id="website">
        <h2>3. นโยบายเว็บไซต์และเงื่อนไขการใช้งาน (Website Policy)</h2>
        <ul>
            <li>เว็บไซต์ <?= e($siteName) ?> จัดทำขึ้นเพื่อเผยแพร่ข่าวสาร ประกาศ กิจกรรมการจัดการศึกษา และให้บริการดิจิทัลแก่ประชาชน นักศึกษา และบุคลากรในอำเภอเสนา จังหวัดพระนครศรีอยุธยา</li>
            <li>การเชื่อมโยงไปยังเว็บไซต์ภายนอก (เช่น ระบบส่วนกลาง กรมส่งเสริมการเรียนรู้, กระทรวงศึกษาธิการ หรือสื่อสังคมออนไลน์) เป็นไปเพื่ออำนวยความสะดวกแก่ผู้ใช้งาน โดยเนื้อหาและนโยบายของเว็บไซต์ปลายทางอยู่ภายใต้ความรับผิดชอบของหน่วยงานนั้นๆ</li>
            <li>เว็บไซต์รองรับมาตรฐานการเข้าถึงเนื้อหาอย่างเท่าเทียม (WCAG) มีปุ่มข้ามไปยังเนื้อหา ปรับขนาดตัวอักษร และโหมดสีความคมชัดสูง</li>
        </ul>
    </article>

    <article class="policy-article" id="security">
        <h2>4. นโยบายการรักษาความมั่นคงปลอดภัยสารสนเทศ (Website Security Policy)</h2>
        <ul>
            <li>ใช้การเข้ารหัสข้อมูลระหว่างรับส่งผ่านโปรโตคอล HTTPS (TLS) ป้องกันการดักฟังและแก้ไขข้อมูลระหว่างทาง</li>
            <li>ใช้มาตรการป้องกันการโจมตีทางเว็บมาตรฐาน เช่น Prepared Statements ป้องกัน SQL Injection, CSRF Token ป้องกันการส่งคำร้องปลอม, การจำกัดอัตราการส่งคำร้อง (Rate Limiting) และการตรวจสอบสิทธิ์ผู้ดูแลระบบ</li>
            <li>จัดให้มีการสำรองข้อมูลและปรับปรุงซอฟต์แวร์อย่างสม่ำเสมอเพื่อให้ระบบพร้อมให้บริการอย่างต่อเนื่อง</li>
        </ul>
        <p style="margin-top:14px;"><strong>ช่องทางติดต่อผู้ควบคุมข้อมูลส่วนบุคคล / เจ้าหน้าที่ดูแลเว็บไซต์:</strong><br>
        <?= e($siteName) ?> · <?= e($address) ?><br>
        โทรศัพท์: <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $phone)) ?>"><?= e($phone) ?></a> · อีเมล: <a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></p>
    </article>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
