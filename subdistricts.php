<?php
/**
 * ทำเนียบ ศกร.ระดับตำบล ทั้ง 17 ตำบล อำเภอเสนา จังหวัดพระนครศรีอยุธยา
 */
require_once __DIR__ . '/includes/functions.php';

$settings = getSettings();
$siteName = $settings['site_name'] ?? 'สกร.ระดับอำเภอเสนา';
$phone = $settings['phone'] ?? '035-900-091';
$phoneTel = preg_replace('/[^0-9+]/', '', $phone);
$hours = $settings['working_hours'] ?? 'จันทร์ - ศุกร์ 08:30 - 16:30 น.';

$subdistricts = [
    ['name' => 'เสนา', 'note' => 'เขตเทศบาลเมืองเสนา · ศูนย์กลางประสานงานอำเภอ', 'services' => 'การศึกษานอกระบบ, ห้องสมุดประชาชน, ศูนย์ดิจิทัลชุมชน'],
    ['name' => 'บ้านแพน', 'note' => 'ชุมชนตลาดบ้านแพนและพื้นที่ใกล้เคียง', 'services' => 'เทียบระดับ/คุณวุฒิ, ฝึกอาชีพชุมชน, ส่งเสริมการอ่าน'],
    ['name' => 'สามกอ', 'note' => 'พื้นที่ตำบลสามกอ อำเภอเสนา', 'services' => 'พบกลุ่มนักศึกษา, หลักสูตรระยะสั้น, แหล่งเรียนรู้ท้องถิ่น'],
    ['name' => 'เจ้าเจ็ด', 'note' => 'พื้นที่ตำบลเจ้าเจ็ด อำเภอเสนา', 'services' => 'การศึกษานอกระบบ, พัฒนาทักษะอาชีพ, ภูมิปัญญาชุมชน'],
    ['name' => 'บางนมโค', 'note' => 'ชุมชนวัดบางนมโคและพื้นที่ใกล้เคียง', 'services' => 'การศึกษาขั้นพื้นฐาน, ฝึกอาชีพ, การเรียนรู้ตลอดชีวิต'],
    ['name' => 'หัวเวียง', 'note' => 'พื้นที่ตำบลหัวเวียง อำเภอเสนา', 'services' => 'การศึกษาขั้นพื้นฐาน, เกษตร/อาชีพชุมชน, ส่งเสริมการอ่าน'],
    ['name' => 'บ้านกระทุ่ม', 'note' => 'พื้นที่ตำบลบ้านกระทุ่ม อำเภอเสนา', 'services' => 'พบกลุ่มนักศึกษา, พัฒนาคุณภาพชีวิต, ห้องสมุดชุมชน'],
    ['name' => 'บ้านแถว', 'note' => 'พื้นที่ตำบลบ้านแถว อำเภอเสนา', 'services' => 'คุณวุฒิตามระดับ, การศึกษาต่อเนื่อง, ศูนย์เรียนรู้ชุมชน'],
    ['name' => 'ชายนา', 'note' => 'พื้นที่ตำบลชายนา อำเภอเสนา', 'services' => 'การศึกษาขั้นพื้นฐาน, ฝึกอาชีพระยะสั้น, แหล่งเรียนรู้'],
    ['name' => 'สามตุ่ม', 'note' => 'พื้นที่ตำบลสามตุ่ม อำเภอเสนา', 'services' => 'พบกลุ่มนักศึกษา, พัฒนาอาชีพ, ส่งเสริมการอ่าน'],
    ['name' => 'เจ้าเสด็จ', 'note' => 'พื้นที่ตำบลเจ้าเสด็จ อำเภอเสนา', 'services' => 'การศึกษานอกระบบ, หลักสูตรอาชีพ, แหล่งเรียนรู้ชุมชน'],
    ['name' => 'ดอนทอง', 'note' => 'พื้นที่ตำบลดอนทอง อำเภอเสนา', 'services' => 'คุณวุฒิตามระดับ, พัฒนาทักษะชีวิต, ส่งเสริมการเรียนรู้'],
    ['name' => 'บ้านหลวง', 'note' => 'พื้นที่ตำบลบ้านหลวง อำเภอเสนา', 'services' => 'พบกลุ่มนักศึกษา, ฝึกอาชีพชุมชน, ภูมิปัญญาท้องถิ่น'],
    ['name' => 'มารวิชัย', 'note' => 'พื้นที่ตำบลมารวิชัย อำเภอเสนา', 'services' => 'การศึกษาขั้นพื้นฐาน, การเรียนรู้ตลอดชีวิต, ห้องสมุดชุมชน'],
    ['name' => 'บ้านโพธิ์', 'note' => 'พื้นที่ตำบลบ้านโพธิ์ อำเภอเสนา', 'services' => 'การศึกษานอกระบบ, พัฒนาอาชีพ, กิจกรรมผู้สูงอายุ'],
    ['name' => 'รางจรเข้', 'note' => 'พื้นที่ตำบลรางจรเข้ อำเภอเสนา', 'services' => 'พบกลุ่มนักศึกษา, การศึกษาต่อเนื่อง, แหล่งเรียนรู้ชุมชน'],
    ['name' => 'ลาดงา', 'note' => 'พื้นที่ตำบลลาดงา อำเภอเสนา', 'services' => 'คุณวุฒิตามระดับ, หลักสูตรระยะสั้น, ส่งเสริมการอ่าน'],
];

$pageTitle = 'ทำเนียบ ศกร.ระดับตำบล (17 ตำบล)';
$pageDescription = 'ศูนย์การเรียนรู้ระดับตำบลทั้ง 17 ตำบล ในสังกัดศูนย์ส่งเสริมการเรียนรู้ระดับอำเภอเสนา จังหวัดพระนครศรีอยุธยา พร้อมแผนที่และช่องทางติดต่อ';
$pageCanonical = absoluteUrl(BASE_URL . '/subdistricts.php');

include __DIR__ . '/includes/header.php';
?>
<header class="public-page-heading">
    <div class="container">
        <nav class="breadcrumb" aria-label="เส้นทางนำทาง">
            <a href="<?= BASE_URL ?>/">หน้าแรก</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">ทำเนียบ ศกร.ระดับตำบล (17 ตำบล)</span>
        </nav>
        <h1>ทำเนียบ ศกร.ระดับตำบล อำเภอเสนา (17 ตำบล)</h1>
        <p>ศูนย์การเรียนรู้ระดับตำบลในสังกัด <?= e($siteName) ?> จังหวัดพระนครศรีอยุธยา รหัสไปรษณีย์ 13110 · เปิดให้บริการ <?= e($hours) ?></p>
    </div>
</header>

<main class="container gov-page-body">
    <div class="subdistrict-toolbar">
        <input type="search" id="subdistrictFilter" class="subdistrict-search" placeholder="ค้นหาชื่อตำบล เช่น บ้านแพน, บางนมโค, เจ้าเจ็ด..." aria-label="ค้นหาชื่อตำบล">
        <span class="news-archive-count" id="subdistrictCount">แสดงทั้งหมด 17 ตำบล</span>
    </div>

    <section class="subdistrict-grid" id="subdistrictGrid" aria-label="รายชื่อ ศกร.ระดับตำบลทั้ง 17 แห่ง">
        <?php foreach ($subdistricts as $idx => $sd):
            $mapQuery = rawurlencode('ศกร.ตำบล' . $sd['name'] . ' อำเภอเสนา จังหวัดพระนครศรีอยุธยา');
            $mapUrl = 'https://www.google.com/maps/search/?api=1&query=' . $mapQuery;
            $inquiryUrl = BASE_URL . '/services.php?type=general&subject=' . rawurlencode('สอบถามการเรียน ศกร.ตำบล' . $sd['name']) . '#service-submit';
        ?>
        <article class="subdistrict-card" data-subdistrict="<?= e('ตำบล' . $sd['name'] . ' ' . $sd['note'] . ' ' . $sd['services']) ?>">
            <div class="subdistrict-card-top">
                <span class="subdistrict-num">ตำบลที่ <?= $idx + 1 ?></span>
                <span style="font-size:0.78rem;color:#64748b;">อ.เสนา · 13110</span>
            </div>
            <h3>ศกร.ระดับตำบล<?= e($sd['name']) ?></h3>
            <p class="subdistrict-meta"><?= e($sd['note']) ?></p>
            <p class="subdistrict-meta"><strong>บริการหลัก:</strong> <?= e($sd['services']) ?></p>
            <div class="subdistrict-actions">
                <a href="<?= e($mapUrl) ?>" target="_blank" rel="noopener noreferrer">
                    <i data-lucide="map-pin" style="width:14px;height:14px" aria-hidden="true"></i> เปิดแผนที่
                </a>
                <a href="<?= e($inquiryUrl) ?>">
                    <i data-lucide="message-square" style="width:14px;height:14px" aria-hidden="true"></i> สอบถาม / สมัครเรียน
                </a>
                <?php if ($phoneTel !== ''): ?>
                <a href="tel:<?= e($phoneTel) ?>">
                    <i data-lucide="phone" style="width:14px;height:14px" aria-hidden="true"></i> <?= e($phone) ?>
                </a>
                <?php endif; ?>
            </div>
        </article>
        <?php endforeach; ?>
    </section>
</main>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const input = document.getElementById('subdistrictFilter');
    const cards = Array.from(document.querySelectorAll('#subdistrictGrid .subdistrict-card'));
    const count = document.getElementById('subdistrictCount');
    if (!input || !cards.length) return;
    input.addEventListener('input', function () {
        const q = input.value.trim().toLowerCase();
        let visible = 0;
        cards.forEach(function (card) {
            const hay = (card.dataset.subdistrict || '').toLowerCase();
            const show = q === '' || hay.includes(q);
            card.hidden = !show;
            if (show) visible++;
        });
        if (count) count.textContent = 'แสดง ' + visible + ' จาก ' + cards.length + ' ตำบล';
    });
});
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
