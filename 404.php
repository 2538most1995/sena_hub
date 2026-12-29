<?php
/**
 * หน้าไม่พบเนื้อหา (HTTP 404) — ศูนย์ส่งเสริมการเรียนรู้ระดับอำเภอเสนา
 */
require_once __DIR__ . '/includes/functions.php';

http_response_code(404);
$pageTitle = 'ไม่พบหน้าที่ต้องการ (404)';
$pageDescription = 'ไม่พบหน้าเว็บหรือเอกสารที่ท่านร้องขอ กรุณาค้นหาหรือเลือกเมนูหลักของศูนย์ส่งเสริมการเรียนรู้ระดับอำเภอเสนา';
$pageRobots = 'noindex, follow';

include __DIR__ . '/includes/header.php';
?>
<header class="public-page-heading">
    <div class="container">
        <nav class="breadcrumb" aria-label="เส้นทางนำทาง">
            <a href="<?= BASE_URL ?>/">หน้าแรก</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">ไม่พบหน้าที่ต้องการ (404)</span>
        </nav>
        <h1>ไม่พบหน้าที่ต้องการ</h1>
        <p>ลิงก์ที่ท่านเปิดอาจถูกย้าย เปลี่ยนชื่อ หรือไม่มีอยู่ในระบบ กรุณาค้นหาหรือเลือกบริการที่ต้องการด้านล่าง</p>
    </div>
</header>

<main class="container gov-page-body">
    <section class="gov-card" style="max-width:780px;margin:0 auto;text-align:center;padding:36px 28px;">
        <div style="display:inline-grid;place-items:center;width:68px;height:68px;margin:0 auto 8px;border-radius:18px;background:#f5f3ff;color:#6d28d9;font-size:1.5rem;font-weight:800;" aria-hidden="true">404</div>
        <h2>ขออภัย ไม่พบหน้าเว็บที่ท่านร้องขอ</h2>
        <p>ลองค้นหาข่าวประชาสัมพันธ์ เอกสาร คู่มือ หรือหน้าบริการที่ต้องการจากช่องค้นหาด้านล่าง</p>

        <form method="get" action="<?= BASE_URL ?>/search.php" role="search" aria-label="ค้นหาทั้งเว็บไซต์" style="display:flex;flex-wrap:wrap;gap:10px;max-width:540px;width:100%;margin:8px auto 12px;">
            <label for="notFoundSearch" class="sr-only">ค้นหาข่าว เอกสาร หรือหน้าเว็บ</label>
            <input id="notFoundSearch" type="search" name="q" placeholder="พิมพ์คำค้นหา เช่น สมัครเรียน, ข่าว, คู่มือ, ศกร.ตำบล..." maxlength="100" required style="flex:1 1 260px;min-height:44px;padding:10px 14px;border-radius:10px;border:1px solid #cbd5e1;font:inherit;">
            <button type="submit" class="btn btn-primary" style="min-height:44px;padding:0 20px;border-radius:10px;background:#6d28d9;color:#fff;border:0;font-weight:700;cursor:pointer;">ค้นหา</button>
        </form>

        <div class="sena-pill-bar" style="justify-content:center;margin-top:8px;margin-bottom:0;">
            <a href="<?= BASE_URL ?>/" class="sena-pill is-active"><i data-lucide="home" aria-hidden="true"></i><span>กลับหน้าแรก</span></a>
            <a href="<?= BASE_URL ?>/news.php" class="sena-pill"><i data-lucide="newspaper" aria-hidden="true"></i><span>ข่าวประชาสัมพันธ์</span></a>
            <a href="<?= BASE_URL ?>/downloads.php" class="sena-pill"><i data-lucide="folder-down" aria-hidden="true"></i><span>คลังเอกสาร</span></a>
            <a href="<?= BASE_URL ?>/services.php" class="sena-pill"><i data-lucide="clipboard-check" aria-hidden="true"></i><span>ศูนย์บริการประชาชน</span></a>
            <a href="<?= BASE_URL ?>/subdistricts.php" class="sena-pill"><i data-lucide="map-pinned" aria-hidden="true"></i><span>ศกร. 17 ตำบล</span></a>
            <a href="<?= BASE_URL ?>/hub/" class="sena-pill"><i data-lucide="layout-grid" aria-hidden="true"></i><span>ศูนย์บริการครู</span></a>
        </div>
    </section>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
