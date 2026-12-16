<?php
/**
 * ผังโครงสร้างบุคลากรและทำเนียบบุคลากรสไตล์ลายไทย (สกร.ระดับอำเภอเสนา)
 * ดึงข้อมูลจากตาราง agency_personnel (แก้ไข/เพิ่ม/ลบ/อัปโหลดรูปได้จากหลังบ้าน admin/personnel.php)
 */
require_once __DIR__ . '/agency_personnel.php';

$db = getDB();
ensureAgencyPersonnelTable($db);

$boardConfig = agencyPersonnelGetBoardConfig($db);
$allPersonnel = agencyPersonnelGetAll($db, true);
$grouped = agencyPersonnelGroupByTier($allPersonnel);
$tiersMeta = agencyPersonnelTiers();
$themesMeta = agencyPersonnelThemes();

$totalStaff = count($allPersonnel);
$siteLogoSrc = $boardConfig['site_logo'] !== '' ? BASE_URL . '/' . ltrim($boardConfig['site_logo'], '/') : '';
$isAdminViewer = function_exists('isLoggedIn') && isLoggedIn() && !(function_exists('isReportTeacher') && isReportTeacher());

$renderOrgCard = static function (array $p, string $tierKey): void {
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
    ?>
    <article
        class="<?= e($cardClass) ?>"
        data-org-card
        data-org-tier="<?= e($tierKey) ?>"
        data-org-search="<?= e($searchHay) ?>"
    >
        <div class="sena-org-photo-wrap">
            <div class="sena-org-photo-frame portrait-frame <?= $tierKey === 'executive' ? 'is-arched' : '' ?>" <?= portraitFrameAttributes($framing) ?>>
                <?php if ($imageSrc !== ''): ?>
                    <img
                        src="<?= e($imageSrc) ?>"
                        alt="<?= e($name) ?>"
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
            <h4 class="sena-org-name"><?= e($name) ?></h4>
            <?php if ($position !== ''): ?>
                <p class="sena-org-position"><?= nl2br(e($position)) ?></p>
            <?php endif; ?>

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
                    พร้อมตำบลและกลุ่มเรียนที่รับผิดชอบ สามารถค้นหา เปลี่ยนโทนสีลายไทย หรือสั่งพิมพ์ผังโครงสร้างได้ทันที
                </p>
            </div>
            <div class="personnel-head-actions">
                <a href="<?= BASE_URL ?>/subdistricts.php" class="personnel-top-btn is-outline">
                    <i data-lucide="map-pinned" style="width:16px;height:16px" aria-hidden="true"></i>
                    ทำเนียบ ศกร. 17 ตำบล
                </a>
                <?php if ($isAdminViewer): ?>
                <a href="<?= BASE_URL ?>/admin/personnel.php" class="personnel-top-btn is-primary">
                    <i data-lucide="sliders-horizontal" style="width:16px;height:16px" aria-hidden="true"></i>
                    จัดการบุคลากร (หลังบ้าน)
                </a>
                <?php endif; ?>
            </div>
        </div>

        <div class="personnel-controls-card" id="senaOrgControls">
            <div class="personnel-controls-top">
                <div class="personnel-search-box">
                    <i data-lucide="search" style="width:17px;height:17px" aria-hidden="true"></i>
                    <input
                        type="search"
                        id="senaOrgSearch"
                        placeholder="ค้นหาชื่อบุคลากร ตำบล กลุ่มเรียน หรือเบอร์โทร เช่น บ้านแพน, บางนมโค..."
                        aria-label="ค้นหาบุคลากร ตำบล หรือกลุ่มเรียนที่รับผิดชอบ"
                    >
                </div>

                <div class="personnel-controls-right">
                    <div class="personnel-theme-picker" role="group" aria-label="เลือกโทนสีผังบุคลากร">
                        <span class="personnel-picker-label">โทนสีผัง:</span>
                        <?php
                        $prevGroup = '';
                        foreach ($themesMeta as $themeKey => $themeInfo):
                            $grp = (string)($themeInfo['group'] ?? 'dark');
                            if ($prevGroup !== '' && $prevGroup !== $grp):
                        ?>
                            <span class="personnel-theme-sep" aria-hidden="true"></span>
                        <?php
                            endif;
                            $prevGroup = $grp;
                        ?>
                            <button
                                type="button"
                                class="personnel-theme-dot is-group-<?= e($grp) ?> <?= $boardConfig['theme'] === $themeKey ? 'is-active' : '' ?>"
                                style="--dot-color:<?= e($themeInfo['swatch']) ?>;--dot-ring:<?= e($themeInfo['ring'] ?? '#e6c26b') ?>;"
                                title="<?= e($themeInfo['label']) ?>"
                                aria-label="โทนสี <?= e($themeInfo['label']) ?>"
                                aria-pressed="<?= $boardConfig['theme'] === $themeKey ? 'true' : 'false' ?>"
                                data-org-theme-btn="<?= e($themeKey) ?>"
                            ></button>
                        <?php endforeach; ?>
                    </div>

                    <button
                        type="button"
                        id="senaOrgLayoutToggle"
                        class="personnel-ctrl-btn"
                        data-layout="<?= e($boardConfig['layout']) ?>"
                        title="สลับจำนวนคอลัมน์ของพนักงานราชการ"
                    >
                        <i data-lucide="layout-grid" style="width:15px;height:15px" aria-hidden="true"></i>
                        <span id="senaOrgLayoutLabel"><?= $boardConfig['layout'] === '6col' ? 'ผังกระชับ (6 คอลัมน์)' : 'การ์ดละเอียด (4 คอลัมน์)' ?></span>
                    </button>

                    <button type="button" id="senaOrgPrintBtn" class="personnel-ctrl-btn is-gold">
                        <i data-lucide="printer" style="width:15px;height:15px" aria-hidden="true"></i>
                        <span>พิมพ์ / PDF</span>
                    </button>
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

<section class="personnel-board-section">
    <div class="container personnel-board-container">
        <div
            id="senaOrgBoard"
            class="sena-thai-board sena-gold-outer-frame <?= $boardConfig['layout'] === '6col' ? 'is-compact-grid' : 'is-detail-grid' ?>"
            data-org-theme="<?= e($boardConfig['theme']) ?>"
            data-default-theme="<?= e($boardConfig['theme']) ?>"
            data-default-layout="<?= e($boardConfig['layout']) ?>"
        >
            <!-- 4 Ornate Thai Kanok SVG Corners -->
            <svg class="sena-kanok-corner is-tl" viewBox="0 0 100 100" fill="none" aria-hidden="true">
                <path d="M4 96 V12 C4 7 7 4 12 4 H96" stroke="currentColor" stroke-width="3"/>
                <path d="M12 72 C12 42 22 24 44 16 C32 28 28 42 28 56 C38 38 54 24 76 16 C56 16 34 12 12 12 Z" fill="currentColor" fill-opacity="0.85"/>
                <path d="M18 18 C30 18 42 24 48 34 C38 32 30 38 28 48 C22 38 18 28 18 18 Z" fill="#fae4a3"/>
                <circle cx="16" cy="16" r="3" fill="#fff3c4"/>
            </svg>
            <svg class="sena-kanok-corner is-tr" viewBox="0 0 100 100" fill="none" aria-hidden="true">
                <path d="M4 96 V12 C4 7 7 4 12 4 H96" stroke="currentColor" stroke-width="3"/>
                <path d="M12 72 C12 42 22 24 44 16 C32 28 28 42 28 56 C38 38 54 24 76 16 C56 16 34 12 12 12 Z" fill="currentColor" fill-opacity="0.85"/>
                <path d="M18 18 C30 18 42 24 48 34 C38 32 30 38 28 48 C22 38 18 28 18 18 Z" fill="#fae4a3"/>
                <circle cx="16" cy="16" r="3" fill="#fff3c4"/>
            </svg>
            <svg class="sena-kanok-corner is-bl" viewBox="0 0 100 100" fill="none" aria-hidden="true">
                <path d="M4 96 V12 C4 7 7 4 12 4 H96" stroke="currentColor" stroke-width="3"/>
                <path d="M12 72 C12 42 22 24 44 16 C32 28 28 42 28 56 C38 38 54 24 76 16 C56 16 34 12 12 12 Z" fill="currentColor" fill-opacity="0.85"/>
                <path d="M18 18 C30 18 42 24 48 34 C38 32 30 38 28 48 C22 38 18 28 18 18 Z" fill="#fae4a3"/>
                <circle cx="16" cy="16" r="3" fill="#fff3c4"/>
            </svg>
            <svg class="sena-kanok-corner is-br" viewBox="0 0 100 100" fill="none" aria-hidden="true">
                <path d="M4 96 V12 C4 7 7 4 12 4 H96" stroke="currentColor" stroke-width="3"/>
                <path d="M12 72 C12 42 22 24 44 16 C32 28 28 42 28 56 C38 38 54 24 76 16 C56 16 34 12 12 12 Z" fill="currentColor" fill-opacity="0.85"/>
                <path d="M18 18 C30 18 42 24 48 34 C38 32 30 38 28 48 C22 38 18 28 18 18 Z" fill="#fae4a3"/>
                <circle cx="16" cy="16" r="3" fill="#fff3c4"/>
            </svg>

            <!-- Board Header -->
            <header class="sena-org-board-header">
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

            <!-- TIER 1: ผู้บริหารสถานศึกษา -->
            <?php if (!empty($grouped['executive'])): ?>
            <div class="sena-org-tier" data-org-tier-section="executive">
                <div class="sena-org-tier-exec">
                    <?php foreach ($grouped['executive'] as $person) $renderOrgCard($person, 'executive'); ?>
                </div>
                <div class="sena-org-connector is-stem" data-org-connector aria-hidden="true">
                    <span class="sena-gold-line-v"></span>
                </div>
            </div>
            <?php endif; ?>

            <!-- TIER 2: ข้าราชการ -->
            <?php if (!empty($grouped['civil_servant'])): ?>
            <div class="sena-org-tier" data-org-tier-section="civil_servant">
                <div class="sena-thai-banner is-compact">
                    <span class="sena-banner-diamond" aria-hidden="true">❖</span>
                    <h3><?= e($tiersMeta['civil_servant']['banner']) ?></h3>
                    <span class="sena-banner-diamond" aria-hidden="true">❖</span>
                </div>
                <div class="sena-org-tier-civil">
                    <?php foreach ($grouped['civil_servant'] as $person) $renderOrgCard($person, 'civil_servant'); ?>
                </div>
                <div class="sena-org-connector is-stem" data-org-connector aria-hidden="true">
                    <span class="sena-gold-line-v"></span>
                </div>
            </div>
            <?php endif; ?>

            <!-- TIER 3: พนักงานราชการ / ครูศูนย์การเรียนรู้ -->
            <?php if (!empty($grouped['employee'])): ?>
            <div class="sena-org-tier" data-org-tier-section="employee">
                <div class="sena-thai-banner">
                    <span class="sena-banner-diamond" aria-hidden="true">❖</span>
                    <h3><?= e($tiersMeta['employee']['banner']) ?></h3>
                    <span class="sena-banner-diamond" aria-hidden="true">❖</span>
                </div>
                <div class="sena-org-tier-employees" id="senaOrgEmployeesGrid">
                    <?php foreach ($grouped['employee'] as $person) $renderOrgCard($person, 'employee'); ?>
                </div>
                <?php if (!empty($grouped['contractor'])): ?>
                <div class="sena-org-connector is-stem" data-org-connector aria-hidden="true">
                    <span class="sena-gold-line-v"></span>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- TIER 4: จ้างเหมาบริการ -->
            <?php if (!empty($grouped['contractor'])): ?>
            <div class="sena-org-tier" data-org-tier-section="contractor">
                <div class="sena-thai-banner is-compact">
                    <span class="sena-banner-diamond" aria-hidden="true">❖</span>
                    <h3><?= e($tiersMeta['contractor']['banner']) ?></h3>
                    <span class="sena-banner-diamond" aria-hidden="true">❖</span>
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
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const board = document.getElementById('senaOrgBoard');
    if (!board) return;

    const searchInput = document.getElementById('senaOrgSearch');
    const tierButtons = Array.from(document.querySelectorAll('[data-org-tier-filter]'));
    const themeButtons = Array.from(document.querySelectorAll('[data-org-theme-btn]'));
    const layoutToggle = document.getElementById('senaOrgLayoutToggle');
    const layoutLabel = document.getElementById('senaOrgLayoutLabel');
    const printBtn = document.getElementById('senaOrgPrintBtn');
    const matchCount = document.getElementById('senaOrgMatchCount');
    const emptyBox = document.getElementById('senaOrgEmpty');
    const resetBtn = document.getElementById('senaOrgResetFilter');

    const cards = Array.from(board.querySelectorAll('[data-org-card]'));
    const tierSections = Array.from(board.querySelectorAll('[data-org-tier-section]'));
    let activeTier = 'all';

    // Theme switching (adopts admin default immediately whenever admin updates it, while remembering visitor preview choice)
    const THEME_KEY = 'sena_org_theme_pref_v2';
    const defaultTheme = board.dataset.defaultTheme || 'purple';
    const applyTheme = (theme, persist) => {
        board.setAttribute('data-org-theme', theme);
        themeButtons.forEach((btn) => {
            const on = btn.dataset.orgThemeBtn === theme;
            btn.classList.toggle('is-active', on);
            btn.setAttribute('aria-pressed', on ? 'true' : 'false');
        });
        if (persist) {
            try {
                window.localStorage.setItem(THEME_KEY, JSON.stringify({ base: defaultTheme, picked: theme }));
            } catch (e) {}
        }
    };

    try {
        const rawPref = window.localStorage.getItem(THEME_KEY);
        if (rawPref) {
            const parsed = JSON.parse(rawPref);
            if (parsed && parsed.base === defaultTheme && parsed.picked && themeButtons.some((b) => b.dataset.orgThemeBtn === parsed.picked)) {
                applyTheme(parsed.picked, false);
            }
        }
    } catch (e) {}

    themeButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            applyTheme(btn.dataset.orgThemeBtn || defaultTheme, true);
        });
    });

    // Layout toggle (4col detail vs 6col compact org board)
    const applyLayout = (mode) => {
        const compact = mode === '6col';
        board.classList.toggle('is-compact-grid', compact);
        board.classList.toggle('is-detail-grid', !compact);
        if (layoutToggle) layoutToggle.dataset.layout = compact ? '6col' : '4col';
        if (layoutLabel) layoutLabel.textContent = compact ? 'ผังกระชับ (6 คอลัมน์)' : 'การ์ดละเอียด (4 คอลัมน์)';
    };

    if (layoutToggle) {
        layoutToggle.addEventListener('click', () => {
            const next = layoutToggle.dataset.layout === '6col' ? '4col' : '6col';
            applyLayout(next);
        });
    }

    if (printBtn) {
        printBtn.addEventListener('click', () => window.print());
    }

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

        // Show connectors only between consecutive visible tiers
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
