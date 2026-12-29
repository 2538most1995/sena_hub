<?php
/**
 * ผังโครงสร้างบุคลากร สไตล์ลายไทยวิจิตร (สกร.ระดับอำเภอเสนา)
 * รองรับ 12 โทนสี (โทนสะอาดสีอ่อน + ลายไทยวิจิตร + โทนเข้มมินิมอล)
 * 5 รูปแบบผัง (4col / 6x3 / 9x2 / wings / horizontal), 4 ทรงกรอบรูป, 3 ระดับลายพื้นหลัง
 * ตั้งค่าและจัดการบุคลากรทั้งหมดได้จากหลังบ้าน admin/personnel.php
 */
require_once __DIR__ . '/agency_personnel.php';

$db = getDB();
ensureAgencyPersonnelTable($db);

$boardConfig = agencyPersonnelGetBoardConfig($db);
$allPersonnel = agencyPersonnelGetAll($db, true);
$grouped = agencyPersonnelGroupByTier($allPersonnel);
$tiersMeta = agencyPersonnelTiers();

$totalStaff = count($allPersonnel);
$siteLogoSrc = $boardConfig['site_logo'] !== '' ? BASE_URL . '/' . ltrim($boardConfig['site_logo'], '/') : '';
$layoutMode = $boardConfig['layout'];
$frameStyle = $boardConfig['frame_style'];
$patternLevel = $boardConfig['pattern_level'];
$themeKey = $boardConfig['theme'];

$autoPrintMode = isset($_GET['print']) && (string)$_GET['print'] === '1';
$autoPngMode = isset($_GET['export_png']) && (string)$_GET['export_png'] === '1';

$frameClassMap = [
    'arch' => 'is-frame-arch',
    'medallion' => 'is-frame-medallion',
    'oval' => 'is-frame-oval',
    'square' => 'is-frame-square',
];
$frameClass = $frameClassMap[$frameStyle] ?? 'is-frame-arch';

$renderOrgCard = static function (array $p, string $tierKey, bool $isHorizontal = false) use ($frameClass): void {
    $name = trim((string)($p['full_name'] ?? ''));
    $position = trim((string)($p['position'] ?? ''));
    $subdistrict = trim((string)($p['subdistrict'] ?? ''));
    $studyGroup = trim((string)($p['study_group'] ?? ''));
    $phoneRaw = trim((string)($p['phone'] ?? ''));
    $phoneFmt = agencyPersonnelFormatPhone($phoneRaw);
    $phoneTel = preg_replace('/\D+/', '', $phoneRaw);
    $email = trim((string)($p['email'] ?? ''));
    $image = trim((string)($p['image'] ?? ''));
    $imageSrc = $image !== '' ? normalizeRichContentUrl($image) : '';

    $captionParts = array_filter([
        $name,
        $position,
        $subdistrict !== '' ? 'รับผิดชอบ: ' . $subdistrict : '',
        $studyGroup !== '' ? 'กลุ่มเรียน: ' . $studyGroup : '',
    ]);
    $lightboxCaption = implode(' · ', $captionParts);

    $searchHay = implode(' ', array_filter([
        $name, $position, $subdistrict, $studyGroup, $phoneRaw, $phoneFmt, $email,
    ]));

    $framing = normalizePortraitFraming($p, 'image_', 'cover');
    $cardClass = 'sena-org-card';
    if ($tierKey === 'executive') $cardClass .= ' is-exec';
    elseif ($tierKey === 'civil_servant') $cardClass .= ' is-civil';
    elseif ($tierKey === 'contractor') $cardClass .= ' is-contractor';
    if ($isHorizontal && $tierKey === 'employee') $cardClass .= ' is-horizontal';
    ?>
    <article
        class="<?= e($cardClass) ?>"
        data-org-card
        data-org-tier="<?= e($tierKey) ?>"
        data-org-search="<?= e($searchHay) ?>"
    >
        <div class="sena-org-photo-wrap">
            <div class="sena-org-photo-frame portrait-frame <?= e($frameClass) ?>" <?= portraitFrameAttributes($framing) ?>>
                <?php if ($imageSrc !== ''): ?>
                    <img
                        src="<?= e($imageSrc) ?>"
                        alt="<?= e($name) ?>"
                        width="180"
                        height="220"
                        loading="<?= $tierKey === 'executive' ? 'eager' : 'lazy' ?>"
                        <?= $tierKey === 'executive' ? 'fetchpriority="high"' : '' ?>
                        data-lightbox-image
                        data-lightbox-caption="<?= e($lightboxCaption) ?>"
                    >
                <?php else: ?>
                    <div class="sena-org-avatar-fallback" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="currentColor">
                            <path d="M12 12c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm0 2c-3.33 0-10 1.67-10 5v3h20v-3c0-3.33-6.67-5-10-5z"/>
                        </svg>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="sena-org-card-body">
            <div class="sena-org-nameplate">
                <h4 class="sena-org-name"><?= e($name) ?></h4>
                <?php if ($position !== ''): ?>
                    <p class="sena-org-position"><?= nl2br(e($position)) ?></p>
                <?php endif; ?>
            </div>

            <?php if ($subdistrict !== '' || $studyGroup !== ''): ?>
                <div class="sena-org-assignments">
                    <?php if ($subdistrict !== ''): ?>
                        <div class="sena-org-assign-pill is-area" title="ตำบล / หน่วยงานที่รับผิดชอบ">
                            <i data-lucide="map-pin" style="width:12px;height:12px" aria-hidden="true"></i>
                            <span><?= e($subdistrict) ?></span>
                        </div>
                    <?php endif; ?>
                    <?php if ($studyGroup !== ''): ?>
                        <div class="sena-org-assign-pill is-group" title="กลุ่มเรียน / ภารกิจที่รับผิดชอบ">
                            <i data-lucide="graduation-cap" style="width:12px;height:12px" aria-hidden="true"></i>
                            <span><?= e($studyGroup) ?></span>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ($phoneTel !== ''): ?>
                <div class="sena-org-contact-row">
                    <a href="tel:<?= e($phoneTel) ?>" class="sena-org-phone-btn" title="โทรติดต่อ <?= e($name) ?>">
                        <i data-lucide="phone" style="width:12px;height:12px" aria-hidden="true"></i>
                        <span><?= e($phoneFmt) ?></span>
                    </a>
                </div>
            <?php endif; ?>

            <?php if ($tierKey === 'executive'): ?>
                <svg class="sena-lotus-pedestal" viewBox="0 0 120 18" fill="none" aria-hidden="true">
                    <path d="M10 14 Q35 2 60 12 Q85 2 110 14 Z" fill="url(#senaGoldLeafGrad)"/>
                    <path d="M30 14 Q60 0 90 14 Z" fill="#FCF6BA"/>
                </svg>
            <?php endif; ?>
        </div>
    </article>
    <?php
};
?>

<section class="personnel-page-head no-print">
    <div class="container">
        <nav class="breadcrumb" aria-label="เส้นทางนำทาง">
            <a href="<?= BASE_URL ?>/">หน้าแรก</a>
            <span aria-hidden="true">/</span>
            <span>ข้อมูลพื้นฐาน</span>
            <span aria-hidden="true">/</span>
            <span aria-current="page">ข้อมูลบุคลากร</span>
        </nav>

        <div class="personnel-head-row">
            <div class="personnel-head-copy">
                <span class="personnel-head-kicker">
                    <i data-lucide="users" style="width:15px;height:15px" aria-hidden="true"></i>
                    ทำเนียบและผังโครงสร้างบุคลากร
                </span>
                <h1>ข้อมูลบุคลากร สกร.ระดับอำเภอเสนา</h1>
                <p>
                    รายชื่อผู้บริหาร ข้าราชการ ครูศูนย์การเรียนรู้ บรรณารักษ์ และเจ้าหน้าที่ จำนวน <strong><?= number_format($totalStaff) ?> ท่าน</strong>
                    พร้อมตำบลและกลุ่มเรียนที่รับผิดชอบ สามารถค้นหาและกรองดูข้อมูลตามระดับหรือพื้นที่ได้สะดวก
                </p>
            </div>
            <div class="personnel-head-actions">
                <a href="<?= BASE_URL ?>/subdistricts.php" class="personnel-top-btn is-outline">
                    <i data-lucide="map-pinned" style="width:16px;height:16px" aria-hidden="true"></i>
                    ทำเนียบ ศกร. 17 ตำบล
                </a>
            </div>
        </div>

        <div class="personnel-controls-card" id="senaOrgControls">
            <div class="personnel-controls-top">
                <div class="personnel-search-box" style="max-width: 560px;">
                    <i data-lucide="search" style="width:17px;height:17px" aria-hidden="true"></i>
                    <input
                        type="search"
                        id="senaOrgSearch"
                        placeholder="ค้นหาชื่อบุคลากร ตำบล กลุ่มเรียน หรือเบอร์โทร เช่น บ้านแพน, บางนมโค..."
                        aria-label="ค้นหาบุคลากร ตำบล หรือกลุ่มเรียนที่รับผิดชอบ"
                    >
                </div>
            </div>

            <div class="personnel-tier-pills" role="group" aria-label="กรองตามระดับบุคลากร">
                <button type="button" class="personnel-tier-pill is-active" data-org-tier-filter="all" aria-pressed="true">
                    ทั้งหมด <span>(<?= $totalStaff ?>)</span>
                </button>
                <?php foreach ($tiersMeta as $tKey => $tInfo):
                    $cnt = count($grouped[$tKey] ?? []);
                ?>
                <button type="button" class="personnel-tier-pill" data-org-tier-filter="<?= e($tKey) ?>" aria-pressed="false">
                    <?= e($tInfo['short']) ?> <span>(<?= $cnt ?>)</span>
                </button>
                <?php endforeach; ?>
                <span class="personnel-match-count" id="senaOrgMatchCount">แสดงครบ <?= $totalStaff ?> ท่าน</span>
            </div>
        </div>
    </div>
</section>

<main class="personnel-board-section">
    <div class="container personnel-board-container">
        <div
            id="senaOrgBoard"
            class="sena-thai-board sena-gold-outer-frame is-layout-<?= e($layoutMode) ?>"
            data-org-theme="<?= e($themeKey) ?>"
            data-org-layout="<?= e($layoutMode) ?>"
            data-org-frame="<?= e($frameStyle) ?>"
        >
            <!-- Shared Metallic Gold Leaf Gradient -->
            <svg class="sena-svg-defs" aria-hidden="true">
                <defs>
                    <linearGradient id="senaGoldLeafGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                        <stop offset="0%" stop-color="#FCF6BA" />
                        <stop offset="30%" stop-color="#E6C26B" />
                        <stop offset="60%" stop-color="#BF953F" />
                        <stop offset="85%" stop-color="#FBF5B7" />
                        <stop offset="100%" stop-color="#AA771C" />
                    </linearGradient>
                </defs>
            </svg>

            <!-- Thai Damask Watermark Layer -->
            <div class="sena-thai-damask is-pattern-<?= e($patternLevel) ?>" aria-hidden="true"></div>

            <!-- 4-Sided Repeating Prajamyam Gold Borders -->
            <div class="sena-prajamyam-h is-top" aria-hidden="true"></div>
            <div class="sena-prajamyam-h is-bottom" aria-hidden="true"></div>
            <div class="sena-prajamyam-v is-left" aria-hidden="true"></div>
            <div class="sena-prajamyam-v is-right" aria-hidden="true"></div>

            <!-- 4 Ultra-Ornate Lai Kanok Corner Flourishes -->
            <?php foreach (['is-tl', 'is-tr', 'is-bl', 'is-br'] as $cornerClass): ?>
            <svg class="sena-kanok-corner <?= e($cornerClass) ?>" viewBox="0 0 120 120" fill="none" aria-hidden="true">
                <path d="M4 116 V14 C4 8 8 4 14 4 H116" stroke="url(#senaGoldLeafGrad)" stroke-width="4"/>
                <path d="M12 92 C12 52 24 28 54 16 C38 30 32 48 32 66 C44 44 64 26 94 14 C68 14 40 10 12 10 Z" fill="url(#senaGoldLeafGrad)"/>
                <path d="M18 68 C22 44 34 28 56 22 C44 34 38 46 38 58 C48 44 62 34 80 26" stroke="#2a0845" stroke-width="1.2" stroke-opacity="0.45"/>
                <path d="M18 18 C32 18 46 26 52 38 C40 34 32 42 30 54 C22 42 18 30 18 18 Z" fill="#FCF6BA"/>
                <circle cx="18" cy="18" r="4" fill="#AA771C" stroke="#FCF6BA" stroke-width="1.2"/>
                <path d="M10 102 L16 96 L22 102 L16 108 Z M102 10 L96 16 L102 22 L108 16 Z" fill="url(#senaGoldLeafGrad)"/>
            </svg>
            <?php endforeach; ?>

            <div class="sena-org-inner">
                <!-- Board Header: Thai Lotus Crown + Agency Emblem + Ornate Charm Title -->
                <header class="sena-org-board-header">
                    <svg class="sena-top-crest" viewBox="0 0 260 60" fill="none" aria-hidden="true">
                        <path d="M130 4 C136 18 144 28 156 38 C144 36 136 42 130 52 C124 42 116 36 104 38 C116 28 124 18 130 4 Z" fill="url(#senaGoldLeafGrad)"/>
                        <path d="M130 14 C133 23 138 30 145 36 C138 35 133 39 130 45 C127 39 122 35 115 36 C122 30 127 23 130 14 Z" fill="#FCF6BA"/>
                        <path d="M102 42 C82 32 58 30 28 40 C52 44 74 44 96 50 Z" fill="url(#senaGoldLeafGrad)"/>
                        <path d="M158 42 C178 32 202 30 232 40 C208 44 186 44 164 50 Z" fill="url(#senaGoldLeafGrad)"/>
                        <path d="M10 46 H92 M168 46 H250" stroke="url(#senaGoldLeafGrad)" stroke-width="1.8"/>
                        <circle cx="130" cy="34" r="3" fill="#2a0845" stroke="#FCF6BA" stroke-width="1"/>
                    </svg>

                    <div class="sena-org-emblem">
                        <?php if ($siteLogoSrc !== ''): ?>
                            <img src="<?= e($siteLogoSrc) ?>" alt="ตราสัญลักษณ์ สกร.ระดับอำเภอเสนา" width="76" height="76">
                        <?php else: ?>
                            <span class="sena-org-emblem-text">สกร.</span>
                        <?php endif; ?>
                    </div>

                    <h2 class="sena-org-board-title"><?= e($boardConfig['title']) ?></h2>
                    <p class="sena-org-board-subtitle"><?= e($boardConfig['subtitle']) ?></p>

                    <div class="sena-org-divider" aria-hidden="true">
                        <span></span>
                        <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2L15 9L22 12L15 15L12 22L9 15L2 12L9 9L12 2Z"/></svg>
                        <span></span>
                    </div>
                </header>

                <!-- TIER 1: ผู้บริหารสถานศึกษา (พร้อมปีกกนกทองซ้าย-ขวา + ฐานบัวทอง) -->
                <?php if (!empty($grouped['executive'])): ?>
                <div class="sena-org-tier" data-org-tier-section="executive">
                    <h3 class="sr-only">ผู้บริหารสถานศึกษา</h3>
                    <div class="sena-org-exec-stage">
                        <svg class="sena-exec-wing is-left" viewBox="0 0 80 120" fill="none" aria-hidden="true">
                            <path d="M76 60 C52 54 32 36 14 14 C24 38 36 52 50 60 C36 68 24 82 14 106 C32 84 52 66 76 60 Z" fill="url(#senaGoldLeafGrad)" fill-opacity="0.9"/>
                            <path d="M76 60 C60 56 48 44 36 30 C44 46 52 54 62 60 C52 66 44 74 36 90 C48 76 60 64 76 60 Z" fill="#FCF6BA" fill-opacity="0.72"/>
                        </svg>
                        <div class="sena-org-tier-exec">
                            <?php foreach ($grouped['executive'] as $person) $renderOrgCard($person, 'executive'); ?>
                        </div>
                        <svg class="sena-exec-wing is-right" viewBox="0 0 80 120" fill="none" aria-hidden="true">
                            <path d="M76 60 C52 54 32 36 14 14 C24 38 36 52 50 60 C36 68 24 82 14 106 C32 84 52 66 76 60 Z" fill="url(#senaGoldLeafGrad)" fill-opacity="0.9"/>
                            <path d="M76 60 C60 56 48 44 36 30 C44 46 52 54 62 60 C52 66 44 74 36 90 C48 76 60 64 76 60 Z" fill="#FCF6BA" fill-opacity="0.72"/>
                        </svg>
                    </div>
                    <div class="sena-org-connector" data-org-connector aria-hidden="true">
                        <span class="sena-gold-line-v"></span>
                        <span class="sena-diamond-joint"></span>
                        <?php if (count($grouped['civil_servant'] ?? []) >= 2): ?>
                        <div class="sena-gold-branch-h">
                            <span class="sena-branch-drop is-left"></span>
                            <span class="sena-branch-drop is-right"></span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- TIER 2: ข้าราชการ -->
                <?php if (!empty($grouped['civil_servant'])): ?>
                <div class="sena-org-tier" data-org-tier-section="civil_servant">
                    <div class="sena-thai-banner is-compact">
                        <svg class="sena-banner-star" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2L15 9L22 12L15 15L12 22L9 15L2 12L9 9L12 2Z"/></svg>
                        <h3><?= e($tiersMeta['civil_servant']['banner']) ?></h3>
                        <svg class="sena-banner-star" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2L15 9L22 12L15 15L12 22L9 15L2 12L9 9L12 2Z"/></svg>
                    </div>
                    <div class="sena-org-tier-civil">
                        <?php foreach ($grouped['civil_servant'] as $person) $renderOrgCard($person, 'civil_servant'); ?>
                    </div>
                    <div class="sena-org-connector" data-org-connector aria-hidden="true">
                        <span class="sena-gold-line-v"></span>
                        <span class="sena-diamond-joint"></span>
                    </div>
                </div>
                <?php endif; ?>

                <!-- TIER 3: พนักงานราชการ / ครูศูนย์การเรียนรู้ (รองรับครบ 5 รูปแบบผัง) -->
                <?php if (!empty($grouped['employee'])): ?>
                <div class="sena-org-tier" data-org-tier-section="employee">
                    <div class="sena-thai-banner">
                        <svg class="sena-banner-star" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2L15 9L22 12L15 15L12 22L9 15L2 12L9 9L12 2Z"/></svg>
                        <h3><?= e($boardConfig['tier3_title']) ?></h3>
                        <svg class="sena-banner-star" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2L15 9L22 12L15 15L12 22L9 15L2 12L9 9L12 2Z"/></svg>
                    </div>

                    <?php if ($layoutMode === 'wings'):
                        $empList = $grouped['employee'];
                        $splitAt = (int)ceil(count($empList) / 2);
                        $leftWing = array_slice($empList, 0, $splitAt);
                        $rightWing = array_slice($empList, $splitAt);
                    ?>
                        <div class="sena-org-wings-layout" id="senaOrgEmployeesGrid">
                            <div class="sena-org-wing-grid">
                                <?php foreach ($leftWing as $person) $renderOrgCard($person, 'employee', false); ?>
                            </div>
                            <div class="sena-org-center-pillar" aria-hidden="true">
                                <span class="sena-pillar-line"></span>
                                <svg class="sena-pillar-lotus" viewBox="0 0 32 64" fill="none">
                                    <path d="M16 4 C22 16 26 24 26 32 C26 40 22 48 16 60 C10 48 6 40 6 32 C6 24 10 16 16 4 Z" fill="url(#senaGoldLeafGrad)"/>
                                    <circle cx="16" cy="32" r="4" fill="#2a0845" stroke="#FCF6BA" stroke-width="1.5"/>
                                </svg>
                                <span class="sena-pillar-line"></span>
                            </div>
                            <div class="sena-org-wing-grid">
                                <?php foreach ($rightWing as $person) $renderOrgCard($person, 'employee', false); ?>
                            </div>
                        </div>
                    <?php elseif ($layoutMode === 'horizontal'): ?>
                        <div class="sena-org-tier-employees is-horizontal-grid" id="senaOrgEmployeesGrid">
                            <?php foreach ($grouped['employee'] as $person) $renderOrgCard($person, 'employee', true); ?>
                        </div>
                    <?php else: ?>
                        <div class="sena-org-tier-employees" id="senaOrgEmployeesGrid">
                            <?php foreach ($grouped['employee'] as $person) $renderOrgCard($person, 'employee', false); ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($grouped['contractor'])): ?>
                    <div class="sena-org-connector" data-org-connector aria-hidden="true">
                        <span class="sena-gold-line-v"></span>
                        <span class="sena-diamond-joint"></span>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <!-- TIER 4: จ้างเหมาบริการ -->
                <?php if (!empty($grouped['contractor'])): ?>
                <div class="sena-org-tier" data-org-tier-section="contractor">
                    <div class="sena-thai-banner is-compact">
                        <svg class="sena-banner-star" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2L15 9L22 12L15 15L12 22L9 15L2 12L9 9L12 2Z"/></svg>
                        <h3><?= e($boardConfig['tier4_title']) ?></h3>
                        <svg class="sena-banner-star" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2L15 9L22 12L15 15L12 22L9 15L2 12L9 9L12 2Z"/></svg>
                    </div>
                    <div class="sena-org-tier-contractors">
                        <?php foreach ($grouped['contractor'] as $person) $renderOrgCard($person, 'contractor'); ?>
                    </div>
                </div>
                <?php endif; ?>

                <div class="sena-org-empty" id="senaOrgEmpty" hidden>
                    <i data-lucide="search-x" style="width:32px;height:32px" aria-hidden="true"></i>
                    <p>ไม่พบข้อมูลบุคลากรที่ตรงกับคำค้นหา</p>
                    <button type="button" id="senaOrgResetFilter" class="personnel-ctrl-btn is-gold">แสดงบุคลากรทั้งหมด</button>
                </div>
            </div>

            <!-- Bottom Lai Kruai Choeng Decorative Strip -->
            <div class="sena-kruai-choeng-strip" aria-hidden="true"></div>
        </div>
    </div>
</main>

<?php if ($autoPngMode): ?>
<div id="senaOrgExportToast" class="no-print" style="position:fixed;bottom:20px;right:20px;z-index:9999;background:#1e0533;color:#fcf6ba;border:1.5px solid #e6c26b;padding:12px 18px;border-radius:12px;font-size:0.88rem;box-shadow:0 12px 28px rgba(0,0,0,0.35);">
    กำลังสร้างภาพ PNG ความละเอียดสูง กรุณารอสักครู่...
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js" integrity="sha384-ZZ1pncU3bQe8y31yfZdMFdSpttDoPmOZg2wguVK9almUodir1PghgT0eY7Mrty8H" crossorigin="anonymous" defer></script>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const board = document.getElementById('senaOrgBoard');
    if (!board) return;

    const searchInput = document.getElementById('senaOrgSearch');
    const tierButtons = Array.from(document.querySelectorAll('[data-org-tier-filter]'));
    const matchCount = document.getElementById('senaOrgMatchCount');
    const emptyBox = document.getElementById('senaOrgEmpty');
    const resetBtn = document.getElementById('senaOrgResetFilter');

    const cards = Array.from(board.querySelectorAll('[data-org-card]'));
    const tierSections = Array.from(board.querySelectorAll('[data-org-tier-section]'));
    let activeTier = 'all';

    <?php if ($autoPrintMode): ?>
    window.setTimeout(() => { window.print(); }, 450);
    <?php endif; ?>

    <?php if ($autoPngMode): ?>
    window.addEventListener('load', async () => {
        const toast = document.getElementById('senaOrgExportToast');
        if (typeof window.html2canvas !== 'function') {
            if (toast) toast.textContent = 'ไม่สามารถโหลดตัวสร้างไฟล์ PNG ได้ กรุณาใช้ปุ่ม พิมพ์ / PDF';
            return;
        }
        try {
            const canvas = await window.html2canvas(board, {
                scale: 2,
                useCORS: true,
                backgroundColor: null,
                ignoreElements: (el) => el.classList && el.classList.contains('no-print')
            });
            const link = document.createElement('a');
            link.download = 'ผังบุคลากร-สกร-อำเภอเสนา-<?= e($themeKey) ?>.png';
            link.href = canvas.toDataURL('image/png');
            link.click();
            if (toast) toast.textContent = 'ดาวน์โหลดไฟล์ PNG ความละเอียดสูงเรียบร้อยแล้ว!';
            window.setTimeout(() => { if (toast) toast.remove(); }, 3500);
        } catch (err) {
            if (toast) toast.textContent = 'เกิดข้อผิดพลาดในการสร้างไฟล์ PNG กรุณาใช้ปุ่ม พิมพ์ / PDF';
        }
    });
    <?php endif; ?>

    // Live search & tier filter
    const applyFilter = () => {
        const q = (searchInput ? searchInput.value : '').trim().toLowerCase();
        let totalVisible = 0;

        cards.forEach((card) => {
            const hay = (card.dataset.orgSearch || '').toLowerCase();
            const tierMatch = activeTier === 'all' || card.dataset.orgTier === activeTier;
            const textMatch = q === '' || hay.includes(q);
            const show = tierMatch && textMatch;
            card.hidden = !show;
            if (show) totalVisible++;
        });

        const visibleSections = [];
        tierSections.forEach((sec) => {
            const hasAny = Array.from(sec.querySelectorAll('[data-org-card]')).some((c) => !c.hidden);
            sec.hidden = !hasAny;
            if (hasAny) visibleSections.push(sec);
        });

        visibleSections.forEach((sec, idx) => {
            const conn = sec.querySelector('[data-org-connector]');
            if (conn) conn.hidden = idx === visibleSections.length - 1;
        });

        if (matchCount) {
            matchCount.textContent = (q === '' && activeTier === 'all')
                ? ('แสดงครบ ' + cards.length + ' ท่าน')
                : ('พบ ' + totalVisible + ' จาก ' + cards.length + ' ท่าน');
        }
        if (emptyBox) {
            emptyBox.hidden = totalVisible > 0;
        }
    };

    if (searchInput) searchInput.addEventListener('input', applyFilter);

    tierButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            activeTier = btn.dataset.orgTierFilter || 'all';
            tierButtons.forEach((b) => {
                const on = b === btn;
                b.classList.toggle('is-active', on);
                b.setAttribute('aria-pressed', on ? 'true' : 'false');
            });
            applyFilter();
        });
    });

    if (resetBtn) {
        resetBtn.addEventListener('click', () => {
            if (searchInput) searchInput.value = '';
            activeTier = 'all';
            tierButtons.forEach((b) => {
                const on = b.dataset.orgTierFilter === 'all';
                b.classList.toggle('is-active', on);
                b.setAttribute('aria-pressed', on ? 'true' : 'false');
            });
            applyFilter();
        });
    }
});
</script>
