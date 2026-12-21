<?php
/**
 * ทำเนียบ ศกร.ระดับตำบล ทั้ง 17 ตำบล อำเภอเสนา จังหวัดพระนครศรีอยุธยา
 */
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/sena_subdistricts_data.php';

$settings = getSettings();
$siteName = $settings['site_name'] ?? 'สกร.ระดับอำเภอเสนา';
$hours = $settings['working_hours'] ?? 'จันทร์ - ศุกร์ 08:30 - 16:30 น.';

$mainUnits = getSenaMainUnitsDirectory();
$officialPhone = trim((string)($settings['phone'] ?? ''));
if ($officialPhone !== '' && !empty($mainUnits[0])) {
    $mainUnits[0]['phone'] = $officialPhone;
}
$subdistricts = getSenaSubdistrictsDirectory();

$facebookCount = 0;
$teacherCount = 0;
foreach ($subdistricts as $sd) {
    if (!empty($sd['facebook'])) $facebookCount++;
    if (!empty($sd['teacher'])) $teacherCount++;
}

$pageTitle = 'ทำเนียบ ศกร.ระดับตำบล (17 ตำบล)';
$pageDescription = 'ทำเนียบศูนย์การเรียนรู้ระดับตำบลทั้ง 17 ตำบล ในสังกัดศูนย์ส่งเสริมการเรียนรู้ระดับอำเภอเสนา จังหวัดพระนครศรีอยุธยา พร้อมรายชื่อครูผู้รับผิดชอบ เบอร์ติดต่อ แผนที่พิกัด และเพจ Facebook';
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
        <p>ข้อมูลสถานศึกษา ห้องสมุดประชาชน และศูนย์การเรียนรู้ระดับตำบลทั้ง 17 แห่ง ในสังกัด <?= e($siteName) ?> จังหวัดพระนครศรีอยุธยา · เวลาทำการ <?= e($hours) ?></p>
        <div class="subdistrict-stat-strip" aria-label="สรุปข้อมูลทำเนียบ">
            <span class="subdistrict-stat-pill"><i data-lucide="map-pinned" style="width:15px;height:15px" aria-hidden="true"></i> 17 ศกร.ระดับตำบล</span>
            <span class="subdistrict-stat-pill"><i data-lucide="user-check" style="width:15px;height:15px" aria-hidden="true"></i> ครูผู้รับผิดชอบ <?= $teacherCount ?> ตำบล</span>
            <span class="subdistrict-stat-pill"><i data-lucide="share-2" style="width:15px;height:15px" aria-hidden="true"></i> เพจ Facebook <?= $facebookCount ?> แห่ง</span>
            <span class="subdistrict-stat-pill"><i data-lucide="library" style="width:15px;height:15px" aria-hidden="true"></i> 1 ห้องสมุดประชาชนเฉลิมราชกุมารี</span>
        </div>
    </div>
</header>

<main class="container gov-page-body">
    <section class="subdistrict-main-units" aria-label="สถานศึกษาหลักและห้องสมุดประชาชน">
        <?php foreach ($mainUnits as $unit):
            $unitMap = senaGoogleMapUrl($unit['lat'], $unit['lng'], $unit['name']);
            $unitPhoneFmt = senaFormatPhone($unit['phone']);
            $unitPhoneTel = preg_replace('/\D+/', '', $unit['phone']);
        ?>
        <article class="subdistrict-unit-banner">
            <div class="subdistrict-unit-head">
                <span class="subdistrict-unit-badge"><?= e($unit['badge']) ?></span>
                <span class="subdistrict-code">รหัส <?= e($unit['school_id']) ?></span>
            </div>
            <h2><?= e($unit['name']) ?></h2>
            <p class="subdistrict-address"><i data-lucide="map-pin" style="width:14px;height:14px" aria-hidden="true"></i> <?= e($unit['address']) ?></p>
            <div class="subdistrict-teacher-box">
                <span class="subdistrict-teacher-label"><?= e($unit['staff_label']) ?></span>
                <div class="subdistrict-staff-list">
                    <?php foreach ($unit['staff'] as $person): ?>
                    <div class="subdistrict-staff-row">
                        <strong><?= e($person['name']) ?></strong>
                        <span><?= e($person['position']) ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="subdistrict-actions">
                <?php if ($unitPhoneTel !== ''): ?>
                <a href="tel:<?= e($unitPhoneTel) ?>" class="is-phone">
                    <i data-lucide="phone" style="width:14px;height:14px" aria-hidden="true"></i> <?= e($unitPhoneFmt) ?>
                </a>
                <?php endif; ?>
                <a href="<?= e($unitMap) ?>" target="_blank" rel="noopener noreferrer" class="is-map">
                    <i data-lucide="map-pin" style="width:14px;height:14px" aria-hidden="true"></i> แผนที่ GPS
                </a>
                <?php if (!empty($unit['facebook'])): ?>
                <a href="<?= e($unit['facebook']) ?>" target="_blank" rel="noopener noreferrer" class="is-facebook">
                    <i data-lucide="facebook" style="width:14px;height:14px" aria-hidden="true"></i> Facebook
                </a>
                <?php endif; ?>
                <?php if (!empty($unit['website'])): ?>
                <a href="<?= e($unit['website']) ?>" target="_blank" rel="noopener noreferrer">
                    <i data-lucide="globe" style="width:14px;height:14px" aria-hidden="true"></i> เว็บไซต์
                </a>
                <?php endif; ?>
            </div>
        </article>
        <?php endforeach; ?>
    </section>

    <div class="subdistrict-toolbar">
        <div class="subdistrict-search-wrap">
            <i data-lucide="search" style="width:17px;height:17px" aria-hidden="true"></i>
            <input type="search" id="subdistrictFilter" class="subdistrict-search" placeholder="ค้นหาตำบล ชื่อครูผู้รับผิดชอบ เบอร์โทร หรือสถานที่..." aria-label="ค้นหา ศกร.ระดับตำบล หรือครูผู้รับผิดชอบ">
        </div>
        <div class="subdistrict-filter-pills" role="group" aria-label="กรองตามช่องทางออนไลน์">
            <button type="button" class="subdistrict-pill is-active" data-sd-filter="all" aria-pressed="true">ทั้งหมด (<?= count($subdistricts) ?>)</button>
            <button type="button" class="subdistrict-pill" data-sd-filter="facebook" aria-pressed="false">มีเพจ Facebook (<?= $facebookCount ?>)</button>
        </div>
        <span class="news-archive-count" id="subdistrictCount">แสดงทั้งหมด <?= count($subdistricts) ?> ตำบล</span>
    </div>

    <section class="subdistrict-grid" id="subdistrictGrid" aria-label="รายชื่อ ศกร.ระดับตำบลทั้ง 17 แห่ง">
        <?php foreach ($subdistricts as $idx => $sd):
            $mapUrl = senaGoogleMapUrl($sd['lat'], $sd['lng'], 'ศกร.ตำบล' . $sd['name'] . ' อำเภอเสนา จังหวัดพระนครศรีอยุธยา');
            $inquiryUrl = BASE_URL . '/services.php?type=general&subject=' . rawurlencode('สอบถามการเรียน ศกร.ตำบล' . $sd['name']) . '#service-submit';
            $phoneFmt = senaFormatPhone($sd['phone']);
            $phoneTel = preg_replace('/\D+/', '', $sd['phone']);
            $hasFacebook = !empty($sd['facebook']);
            $searchHaystack = implode(' ', array_filter([
                'ตำบล' . $sd['name'],
                $sd['school_id'],
                $sd['teacher'],
                $sd['address'],
                $sd['note'] ?? '',
                $sd['phone'],
                $phoneFmt,
                $sd['email'],
                $sd['facebook_label'] ?? '',
            ]));
        ?>
        <article class="subdistrict-card" data-subdistrict="<?= e($searchHaystack) ?>" data-has-facebook="<?= $hasFacebook ? '1' : '0' ?>">
            <div class="subdistrict-card-top">
                <span class="subdistrict-num">ตำบลที่ <?= $idx + 1 ?></span>
                <span class="subdistrict-code" title="รหัสสถานศึกษา"><?= e($sd['school_id']) ?></span>
            </div>

            <h3>ศกร.ระดับตำบล<?= e($sd['name']) ?></h3>

            <div class="subdistrict-teacher-box">
                <span class="subdistrict-teacher-label">ครูผู้รับผิดชอบ</span>
                <?php if ($sd['teacher'] !== ''): ?>
                <div class="subdistrict-teacher-name">
                    <i data-lucide="user-round" style="width:15px;height:15px" aria-hidden="true"></i>
                    <div>
                        <strong><?= e($sd['teacher']) ?></strong>
                        <span><?= e($sd['teacher_position']) ?></span>
                    </div>
                </div>
                <?php else: ?>
                <div class="subdistrict-teacher-name is-muted">
                    <i data-lucide="building-2" style="width:15px;height:15px" aria-hidden="true"></i>
                    <div>
                        <strong>ประสานงาน ศกร.ระดับตำบล<?= e($sd['name']) ?></strong>
                        <span>ติดต่อผ่านเบอร์โทรศัพท์ประจำตำบล</span>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <div class="subdistrict-info-rows">
                <p class="subdistrict-meta">
                    <i data-lucide="map-pin" style="width:14px;height:14px" aria-hidden="true"></i>
                    <span><?= e($sd['address']) ?><?php if (!empty($sd['note'])): ?> <em class="subdistrict-note-inline">(<?= e($sd['note']) ?>)</em><?php endif; ?></span>
                </p>
                <?php if (!empty($sd['email'])): ?>
                <p class="subdistrict-meta">
                    <i data-lucide="mail" style="width:14px;height:14px" aria-hidden="true"></i>
                    <a href="mailto:<?= e($sd['email']) ?>" class="subdistrict-email-link"><?= e($sd['email']) ?></a>
                </p>
                <?php endif; ?>
                <?php if (!empty($sd['facebook_label']) && !$hasFacebook): ?>
                <p class="subdistrict-meta">
                    <i data-lucide="facebook" style="width:14px;height:14px" aria-hidden="true"></i>
                    <span>ชื่อเพจ: <?= e($sd['facebook_label']) ?></span>
                </p>
                <?php endif; ?>
            </div>

            <div class="subdistrict-actions">
                <?php if ($phoneTel !== ''): ?>
                <a href="tel:<?= e($phoneTel) ?>" class="is-phone">
                    <i data-lucide="phone" style="width:14px;height:14px" aria-hidden="true"></i> <?= e($phoneFmt) ?>
                </a>
                <?php endif; ?>
                <a href="<?= e($mapUrl) ?>" target="_blank" rel="noopener noreferrer" class="is-map" title="พิกัด <?= e($sd['lat'] . ', ' . $sd['lng']) ?>">
                    <i data-lucide="map-pin" style="width:14px;height:14px" aria-hidden="true"></i> แผนที่
                </a>
                <?php if ($hasFacebook): ?>
                <a href="<?= e($sd['facebook']) ?>" target="_blank" rel="noopener noreferrer" class="is-facebook">
                    <i data-lucide="facebook" style="width:14px;height:14px" aria-hidden="true"></i> Facebook
                </a>
                <?php endif; ?>
                <?php if (!empty($sd['website'])): ?>
                <a href="<?= e($sd['website']) ?>" target="_blank" rel="noopener noreferrer">
                    <i data-lucide="globe" style="width:14px;height:14px" aria-hidden="true"></i> เว็บไซต์
                </a>
                <?php endif; ?>
                <a href="<?= e($inquiryUrl) ?>">
                    <i data-lucide="message-square" style="width:14px;height:14px" aria-hidden="true"></i> สอบถาม
                </a>
            </div>
        </article>
        <?php endforeach; ?>
    </section>

    <p class="subdistrict-source-note">
        ข้อมูลทำเนียบ ศกร.ระดับตำบล พิกัดที่ตั้ง หมายเลขติดต่อ และครูผู้รับผิดชอบ อ้างอิงจากระบบข้อมูลพื้นฐานและบุคลากร สกร.ประจำจังหวัดพระนครศรีอยุธยา (ayutt.me)
    </p>
</main>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const input = document.getElementById('subdistrictFilter');
    const cards = Array.from(document.querySelectorAll('#subdistrictGrid .subdistrict-card'));
    const count = document.getElementById('subdistrictCount');
    const pills = Array.from(document.querySelectorAll('[data-sd-filter]'));
    if (!cards.length) return;
    let activeFilter = 'all';

    function applyFilters() {
        const q = (input ? input.value : '').trim().toLowerCase();
        let visible = 0;
        cards.forEach(function (card) {
            const hay = (card.dataset.subdistrict || '').toLowerCase();
            const matchText = q === '' || hay.includes(q);
            const matchFb = activeFilter !== 'facebook' || card.dataset.hasFacebook === '1';
            const show = matchText && matchFb;
            card.hidden = !show;
            if (show) visible++;
        });
        if (count) {
            count.textContent = (q === '' && activeFilter === 'all')
                ? ('แสดงทั้งหมด ' + cards.length + ' ตำบล')
                : ('แสดง ' + visible + ' จาก ' + cards.length + ' ตำบล');
        }
    }

    if (input) input.addEventListener('input', applyFilters);
    pills.forEach(function (pill) {
        pill.addEventListener('click', function () {
            activeFilter = pill.dataset.sdFilter || 'all';
            pills.forEach(function (btn) {
                const active = btn === pill;
                btn.classList.toggle('is-active', active);
                btn.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
            applyFilters();
        });
    });
});
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
