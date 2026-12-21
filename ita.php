<?php
/**
 * ศูนย์ข้อมูลคุณธรรมและความโปร่งใสในการดำเนินงาน (ITA / OIT)
 * ศูนย์ส่งเสริมการเรียนรู้ระดับอำเภอเสนา
 */
require_once __DIR__ . '/includes/functions.php';

$db = getDB();
$settings = getSettings();
$siteName = $settings['site_name'] ?? 'สกร.ระดับอำเภอเสนา';

// Pull dynamic Smart CMS entries if administrator published ITA/OIT/Open Data items
$publishedOit = [];
try {
    $stmt = $db->prepare("SELECT type_slug, title, category, fiscal_year, fields
        FROM smart_content_entries
        WHERE type_slug IN ('ita', 'oit', 'open_data') AND is_published = 1
        ORDER BY fiscal_year DESC, id DESC LIMIT 30");
    $stmt->execute();
    $publishedOit = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $publishedOit = [];
}

$recentDownloads = getDownloads(6);
$fiscalYear = (int)date('Y') + 543 + ((int)date('n') >= 10 ? 1 : 0);

$pageTitle = 'ศูนย์ข้อมูลคุณธรรมและความโปร่งใส (ITA / OIT)';
$pageDescription = 'การเปิดเผยข้อมูลสาธารณะ (Open Data Integrity and Transparency Assessment) ของศูนย์ส่งเสริมการเรียนรู้ระดับอำเภอเสนา จังหวัดพระนครศรีอยุธยา';
$pageCanonical = absoluteUrl(BASE_URL . '/ita.php');

include __DIR__ . '/includes/header.php';
?>
<header class="public-page-heading">
    <div class="container">
        <nav class="breadcrumb" aria-label="เส้นทางนำทาง">
            <a href="<?= BASE_URL ?>/">หน้าแรก</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">ศูนย์ข้อมูล ITA / OIT</span>
        </nav>
        <h1>ศูนย์ข้อมูลคุณธรรมและความโปร่งใส (ITA / OIT)</h1>
        <p>การเปิดเผยข้อมูลสาธารณะ ประจำปีงบประมาณ พ.ศ. <?= e((string)$fiscalYear) ?> · <?= e($siteName) ?> กรมส่งเสริมการเรียนรู้ กระทรวงศึกษาธิการ</p>
    </div>
</header>

<main class="container gov-page-body">
    <section class="gov-summary-grid" aria-label="ภาพรวมความโปร่งใส">
        <div class="gov-stat-box">
            <strong>ปีงบฯ <?= e((string)$fiscalYear) ?></strong>
            <span>รอบการเปิดเผยข้อมูลสาธารณะ (OIT)</span>
        </div>
        <div class="gov-stat-box">
            <strong>5 หมวดหลัก</strong>
            <span>ข้อมูลพื้นฐาน · แผน/งบ · จัดซื้อจัดจ้าง · บุคคล · โปร่งใส</span>
        </div>
        <div class="gov-stat-box">
            <strong>17 ตำบล</strong>
            <span>เครือข่าย ศกร.ระดับตำบลในความรับผิดชอบ</span>
        </div>
        <div class="gov-stat-box">
            <strong>No Gift Policy</strong>
            <span>งดรับ งดให้ ของขวัญและของกำนัลทุกชนิดจากการปฏิบัติหน้าที่</span>
        </div>
    </section>

    <section class="gov-alert-box" aria-labelledby="ita-complaint-heading">
        <div>
            <h2 id="ita-complaint-heading">ช่องทางแจ้งเรื่องร้องเรียน / แจ้งเบาะแสการทุจริตและประพฤติมิชอบ</h2>
            <p>ประชาชนและผู้รับบริการสามารถส่งเรื่องร้องเรียนหรือแจ้งเบาะแสการทุจริต พร้อมรับรหัสติดตามสถานะออนไลน์ ข้อมูลผู้แจ้งจะถูกเก็บรักษาเป็นความลับตาม พ.ร.บ. คุ้มครองข้อมูลส่วนบุคคล</p>
        </div>
        <a href="<?= BASE_URL ?>/services.php?type=complaint#service-submit" class="gov-alert-btn">
            <i data-lucide="shield-alert" style="width:18px;height:18px" aria-hidden="true"></i>
            <span>แจ้งเรื่องร้องเรียน / เบาะแสทุจริต</span>
        </a>
    </section>

    <search class="ita-filter-bar" aria-label="ค้นหารหัสหรือหัวข้อข้อมูล OIT">
        <div class="ita-filter-input-wrap">
            <i data-lucide="search" style="width:17px;height:17px" aria-hidden="true"></i>
            <input type="search" id="itaSearchInput" placeholder="ค้นหารหัส O1–O17 หรือหัวข้อ เช่น โครงสร้าง, จัดซื้อจัดจ้าง, วPA, PDPA..." aria-label="ค้นหารหัสหรือหัวข้อการเปิดเผยข้อมูล OIT">
        </div>
        <span class="news-archive-count" id="itaSearchCount">แสดงครบทั้ง 5 หมวดหลัก</span>
    </search>

    <section class="gov-section-grid" id="itaOitGrid" aria-label="หมวดหมู่การเปิดเผยข้อมูลสาธารณะ OIT">
        <article class="gov-card">
            <div class="gov-card-head">
                <span class="gov-card-badge"><i data-lucide="building-2" style="width:20px;height:20px" aria-hidden="true"></i></span>
                <div>
                    <h2>หมวดที่ 1 · ข้อมูลพื้นฐานและโครงสร้างหน่วยงาน</h2>
                </div>
            </div>
            <p>ข้อมูลโครงสร้างการแบ่งส่วนราชการ อำนาจหน้าที่ ผู้บริหาร ข้อมูลการติดต่อ และเครือข่ายสถานศึกษาในพื้นที่</p>
            <ul class="gov-link-list">
                <li><a href="<?= BASE_URL ?>/basic_page.php?slug=organization-structure"><span><span class="gov-link-code">O1</span>โครงสร้างองค์กรและการแบ่งส่วนงาน</span><i data-lucide="arrow-right" style="width:15px;height:15px" aria-hidden="true"></i></a></li>
                <li><a href="<?= BASE_URL ?>/basic_page.php?slug=personnel"><span><span class="gov-link-code">O2</span>ข้อมูลผู้บริหารและบุคลากร</span><i data-lucide="arrow-right" style="width:15px;height:15px" aria-hidden="true"></i></a></li>
                <li><a href="<?= BASE_URL ?>/basic_page.php?slug=authority"><span><span class="gov-link-code">O3</span>อำนาจหน้าที่และภารกิจตามกฎหมาย</span><i data-lucide="arrow-right" style="width:15px;height:15px" aria-hidden="true"></i></a></li>
                <li><a href="<?= BASE_URL ?>/basic_page.php?slug=vision-mission-philosophy"><span><span class="gov-link-code">O4</span>วิสัยทัศน์ พันธกิจ และแผนยุทธศาสตร์</span><i data-lucide="arrow-right" style="width:15px;height:15px" aria-hidden="true"></i></a></li>
                <li><a href="<?= BASE_URL ?>/contact.php"><span><span class="gov-link-code">O5</span>ข้อมูลการติดต่อ แผนที่ตั้ง และ Q&amp;A</span><i data-lucide="arrow-right" style="width:15px;height:15px" aria-hidden="true"></i></a></li>
                <li><a href="<?= BASE_URL ?>/subdistricts.php"><span><span class="gov-link-code">O6</span>ทำเนียบ ศกร.ระดับตำบล (17 ตำบล อ.เสนา)</span><i data-lucide="arrow-right" style="width:15px;height:15px" aria-hidden="true"></i></a></li>
            </ul>
        </article>

        <article class="gov-card">
            <div class="gov-card-head">
                <span class="gov-card-badge"><i data-lucide="bar-chart-3" style="width:20px;height:20px" aria-hidden="true"></i></span>
                <div>
                    <h2>หมวดที่ 2 · การบริหารงาน แผนดำเนินงาน และผลการปฏิบัติงาน</h2>
                </div>
            </div>
            <p>รายงานผลการดำเนินงานตามภารกิจ 3 รูปแบบ ข้อมูลสารสนเทศทางการศึกษา สถิติประชากร และคลังเอกสารราชการ</p>
            <ul class="gov-link-list">
                <li><a href="<?= BASE_URL ?>/lifelong_learning.php"><span><span class="gov-link-code">O7</span>รายงานผลการจัดการเรียนรู้ตลอดชีวิต</span><i data-lucide="arrow-right" style="width:15px;height:15px" aria-hidden="true"></i></a></li>
                <li><a href="<?= BASE_URL ?>/self_development.php"><span><span class="gov-link-code">O8</span>รายงานผลการเรียนรู้เพื่อการพัฒนาตนเอง</span><i data-lucide="arrow-right" style="width:15px;height:15px" aria-hidden="true"></i></a></li>
                <li><a href="<?= BASE_URL ?>/qualification_learning.php"><span><span class="gov-link-code">O9</span>รายงานผลการเรียนรู้เพื่อคุณวุฒิตามระดับ</span><i data-lucide="arrow-right" style="width:15px;height:15px" aria-hidden="true"></i></a></li>
                <li><a href="<?= BASE_URL ?>/information.php"><span><span class="gov-link-code">O10</span>ข้อมูลสารสนเทศและรายงานประจำปี</span><i data-lucide="arrow-right" style="width:15px;height:15px" aria-hidden="true"></i></a></li>
                <li><a href="<?= BASE_URL ?>/population_stats.php"><span><span class="gov-link-code">O11</span>ข้อมูลสถิติประชากรและกลุ่มเป้าหมาย (Open Data)</span><i data-lucide="arrow-right" style="width:15px;height:15px" aria-hidden="true"></i></a></li>
                <li><a href="<?= BASE_URL ?>/downloads.php"><span><span class="gov-link-code">O12</span>คู่มือปฏิบัติงาน กฎหมาย และระเบียบที่เกี่ยวข้อง</span><i data-lucide="arrow-right" style="width:15px;height:15px" aria-hidden="true"></i></a></li>
            </ul>
        </article>

        <article class="gov-card">
            <div class="gov-card-head">
                <span class="gov-card-badge"><i data-lucide="landmark" style="width:20px;height:20px" aria-hidden="true"></i></span>
                <div>
                    <h2>หมวดที่ 3 · การจัดซื้อจัดจ้าง งบประมาณ และการให้บริการ</h2>
                </div>
            </div>
            <p>การเปิดเผยข้อมูลการจัดซื้อจัดจ้างภาครัฐ ข่าวประกาศประกวดราคา คู่มือการให้บริการ และช่องทางรับบริการออนไลน์</p>
            <ul class="gov-link-list">
                <li><a href="<?= BASE_URL ?>/procurement.php"><span><span class="gov-link-code">O13</span>ประกาศจัดซื้อจัดจ้าง / ประกาศผู้ชนะการเสนอราคา</span><i data-lucide="arrow-right" style="width:15px;height:15px" aria-hidden="true"></i></a></li>
                <li><a href="https://process3.gprocurement.go.th/" target="_blank" rel="noopener noreferrer"><span><span class="gov-link-code">e-GP</span>ระบบจัดซื้อจัดจ้างภาครัฐ กรมบัญชีกลาง</span><i data-lucide="external-link" style="width:15px;height:15px" aria-hidden="true"></i></a></li>
                <li><a href="<?= BASE_URL ?>/services.php"><span><span class="gov-link-code">E-Service</span>ศูนย์บริการประชาชนและติดตามสถานะคำร้อง</span><i data-lucide="arrow-right" style="width:15px;height:15px" aria-hidden="true"></i></a></li>
                <li><a href="<?= BASE_URL ?>/news.php"><span><span class="gov-link-code">News</span>ข่าวประชาสัมพันธ์และประกาศราชการทั้งหมด</span><i data-lucide="arrow-right" style="width:15px;height:15px" aria-hidden="true"></i></a></li>
            </ul>
        </article>

        <article class="gov-card">
            <div class="gov-card-head">
                <span class="gov-card-badge"><i data-lucide="scale" style="width:20px;height:20px" aria-hidden="true"></i></span>
                <div>
                    <h2>หมวดที่ 4 · การส่งเสริมความโปร่งใส ธรรมาภิบาล และ PDPA</h2>
                </div>
            </div>
            <p>เจตจำนงสุจริตของผู้บริหาร นโยบายไม่รับของขวัญ (No Gift Policy) การคุ้มครองข้อมูลส่วนบุคคล และการมีส่วนร่วมของประชาชน</p>
            <ul class="gov-link-list">
                <li><a href="<?= BASE_URL ?>/services.php?type=complaint#service-submit"><span><span class="gov-link-code">ITA</span>ช่องทางแจ้งเรื่องร้องเรียนการทุจริตและประพฤติมิชอบ</span><i data-lucide="arrow-right" style="width:15px;height:15px" aria-hidden="true"></i></a></li>
                <li><a href="<?= BASE_URL ?>/policy.php#pdpa"><span><span class="gov-link-code">PDPA</span>ประกาศความเป็นส่วนตัวและการคุ้มครองข้อมูลส่วนบุคคล</span><i data-lucide="arrow-right" style="width:15px;height:15px" aria-hidden="true"></i></a></li>
                <li><a href="<?= BASE_URL ?>/policy.php#security"><span><span class="gov-link-code">SEC</span>นโยบายเว็บไซต์และความมั่นคงปลอดภัยสารสนเทศ</span><i data-lucide="arrow-right" style="width:15px;height:15px" aria-hidden="true"></i></a></li>
                <li><a href="https://itas.nacc.go.th/" target="_blank" rel="noopener noreferrer"><span><span class="gov-link-code">NACC</span>ระบบประเมิน ITA สำนักงาน ป.ป.ช.</span><i data-lucide="external-link" style="width:15px;height:15px" aria-hidden="true"></i></a></li>
            </ul>
        </article>

        <article class="gov-card">
            <div class="gov-card-head">
                <span class="gov-card-badge"><i data-lucide="users" style="width:20px;height:20px" aria-hidden="true"></i></span>
                <div>
                    <h2>หมวดที่ 5 · การบริหารและพัฒนาทรัพยากรบุคคล</h2>
                </div>
            </div>
            <p>นโยบายการบริหารทรัพยากรบุคคล หลักเกณฑ์การประเมินวิทยฐานะ (วPA) สิทธิประโยชน์พนักงานราชการ และข้อมูลบุคลากรของหน่วยงาน</p>
            <ul class="gov-link-list">
                <li><a href="<?= BASE_URL ?>/basic_page.php?slug=personnel"><span><span class="gov-link-code">O14</span>ทำเนียบและผังโครงสร้างการบริหารทรัพยากรบุคคล</span><i data-lucide="arrow-right" style="width:15px;height:15px" aria-hidden="true"></i></a></li>
                <li><a href="<?= BASE_URL ?>/downloads.php?<?= e(http_build_query(['category' => 'ข้าราชการครู/วPA'])) ?>"><span><span class="gov-link-code">O15</span>หลักเกณฑ์การบริหารและพัฒนาข้าราชการครู (วPA)</span><i data-lucide="arrow-right" style="width:15px;height:15px" aria-hidden="true"></i></a></li>
                <li><a href="<?= BASE_URL ?>/downloads.php?<?= e(http_build_query(['category' => 'พนักงานราชการ/สิทธิประโยชน์'])) ?>"><span><span class="gov-link-code">O16</span>ระเบียบและสิทธิประโยชน์พนักงานราชการ</span><i data-lucide="arrow-right" style="width:15px;height:15px" aria-hidden="true"></i></a></li>
                <li><a href="<?= BASE_URL ?>/downloads.php?<?= e(http_build_query(['category' => 'คู่มือ/แนวทาง สกร.'])) ?>"><span><span class="gov-link-code">O17</span>คู่มือและแนวทางการปฏิบัติงานของบุคลากร สกร.</span><i data-lucide="arrow-right" style="width:15px;height:15px" aria-hidden="true"></i></a></li>
            </ul>
        </article>
    </section>

    <?php if (!empty($publishedOit)): ?>
    <section class="gov-card" aria-labelledby="ita-dynamic-heading">
        <div class="gov-card-head">
            <span class="gov-card-badge"><i data-lucide="database" style="width:20px;height:20px" aria-hidden="true"></i></span>
            <div>
                <h2 id="ita-dynamic-heading">รายการข้อมูลเปิดเผยเพิ่มเติม (OIT / Open Data)</h2>
            </div>
        </div>
        <ul class="gov-link-list">
            <?php foreach ($publishedOit as $entry):
                $fields = cmsJsonDecode($entry['fields'] ?? '{}', []);
                $url = smartLink((string)($fields['url'] ?? ''));
                $tag = strtoupper((string)$entry['type_slug']);
            ?>
            <li>
                <?php if ($url !== ''): ?>
                <a href="<?= e($url) ?>"<?= str_starts_with($url, 'http') ? ' target="_blank" rel="noopener noreferrer"' : '' ?>>
                    <span><span class="gov-link-code"><?= e($tag) ?></span><?= e($entry['title']) ?><?php if (!empty($entry['fiscal_year'])): ?> (ปีงบฯ <?= e($entry['fiscal_year']) ?>)<?php endif; ?></span>
                    <i data-lucide="arrow-right" style="width:15px;height:15px" aria-hidden="true"></i>
                </a>
                <?php else: ?>
                <span style="display:block;padding:10px 12px;border:1px solid #e2e8f0;border-radius:10px;background:#f8fafc;font-size:.88rem;">
                    <span class="gov-link-code"><?= e($tag) ?></span><?= e($entry['title']) ?>
                </span>
                <?php endif; ?>
            </li>
            <?php endforeach; ?>
        </ul>
    </section>
    <?php endif; ?>

    <?php if (!empty($recentDownloads)): ?>
    <section class="gov-card" aria-labelledby="ita-docs-heading">
        <div class="gov-card-head">
            <span class="gov-card-badge"><i data-lucide="folder-down" style="width:20px;height:20px" aria-hidden="true"></i></span>
            <div>
                <h2 id="ita-docs-heading">เอกสารและประกาศเผยแพร่ล่าสุด</h2>
            </div>
        </div>
        <ul class="gov-link-list">
            <?php foreach ($recentDownloads as $dl): ?>
            <li>
                <a href="<?= e(getDownloadUrl($dl)) ?>">
                    <span><span class="gov-link-code"><?= e(strtoupper((string)($dl['file_type'] ?? 'PDF'))) ?></span><?= e($dl['title']) ?></span>
                    <i data-lucide="download" style="width:15px;height:15px" aria-hidden="true"></i>
                </a>
            </li>
            <?php endforeach; ?>
        </ul>
    </section>
    <?php endif; ?>
</main>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const input = document.getElementById('itaSearchInput');
    const grid = document.getElementById('itaOitGrid');
    const countEl = document.getElementById('itaSearchCount');
    if (!input || !grid) return;
    const cards = Array.from(grid.querySelectorAll('.gov-card'));
    const allItems = cards.flatMap(function (card) {
        return Array.from(card.querySelectorAll('.gov-link-list li'));
    });
    const totalCount = allItems.length;

    input.addEventListener('input', function () {
        const q = input.value.trim().toLowerCase();
        let visibleItems = 0;
        let visibleCards = 0;
        cards.forEach(function (card) {
            const items = Array.from(card.querySelectorAll('.gov-link-list li'));
            const cardHeading = (card.querySelector('h2') ? card.querySelector('h2').textContent : '').toLowerCase();
            let cardMatches = 0;
            items.forEach(function (li) {
                const hay = (li.textContent + ' ' + cardHeading).toLowerCase();
                const show = q === '' || hay.includes(q);
                li.hidden = !show;
                if (show) {
                    cardMatches++;
                    visibleItems++;
                }
            });
            card.hidden = q !== '' && cardMatches === 0;
            if (!card.hidden) visibleCards++;
        });
        if (countEl) {
            countEl.textContent = q === ''
                ? ('แสดงครบทั้ง ' + cards.length + ' หมวดหลัก (' + totalCount + ' รายการ)')
                : ('พบ ' + visibleItems + ' รายการ ใน ' + visibleCards + ' หมวด');
        }
    });
});
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
