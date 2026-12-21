<?php
/**
 * หน้าข้อมูลสถิติประชากร
 */
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/population_stats.php';

$pageTitle = 'ข้อมูลสถิติประชากร';
$pageDescription = 'สถิติจำนวนประชากร เพศ และช่วงอายุ จากสำนักบริหารการทะเบียน แยกตามจังหวัด อำเภอ ตำบล และหมู่บ้าน';

$type = $_GET['type'] ?? 'population';
if (!in_array($type, ['population', 'age'], true)) {
    $type = 'population';
}

$levelLabels = populationStatsLevelLabels();
$level = $_GET['level'] ?? 'province';
if (!isset($levelLabels[$level])) {
    $level = 'province';
}

$annualAvailability = populationStatsGetAnnualAvailability();
$ageAvailability = populationStatsGetAgeAvailability();
$latestAnnualYearCode = populationStatsGetLatestAnnualYearCode($annualAvailability);
[$latestAgeYearCode, $latestAgeMonthCode] = populationStatsGetLatestAgeYearMonth($ageAvailability);

$filters = [
    'province_code' => populationStatsCleanCode($_GET['province_code'] ?? ''),
    'district_code' => populationStatsCleanCode($_GET['district_code'] ?? ''),
    'subdistrict_code' => populationStatsCleanCode($_GET['subdistrict_code'] ?? ''),
    'search' => trim((string)($_GET['search'] ?? '')),
];

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = $type === 'age' ? 30 : 50;
$yearCode = '';
$monthCode = '';
$hierarchyYearCode = $latestAnnualYearCode;
$monthsForYear = [];
$selectedYearLabel = '';
$selectedDateLabel = '';
$sourcePageUrl = '';
$directSourceUrl = '';
$errorMessage = '';
$noticeMessage = '';
$areaHierarchy = [
    'provinces' => [],
    'districts' => [],
    'subdistricts' => [],
];

if (isset($_GET['refresh']) && $_GET['refresh'] === '1') {
    try {
        populationStatsClearCurrentViewCache($type, [
            'year_code' => $_GET['year'] ?? '',
            'month_code' => $_GET['month'] ?? '',
            'level' => $level,
            'province_code' => $filters['province_code'] ?? '',
        ]);
        $noticeMessage = 'รีเฟรชข้อมูลล่าสุดจากเว็บต้นทางเรียบร้อยแล้ว';
    } catch (Throwable $e) {
        $errorMessage = $e->getMessage();
    }
}

$provinceOptions = populationStatsGetProvinceOptions($latestAnnualYearCode);
$result = populationStatsEmptyQueryResult($page, $perPage, $provinceOptions);

try {
    if ($type === 'age') {
        $availableYearCodes = array_map(static function ($year) {
            return $year['code'];
        }, $ageAvailability);
        $requestedYearCode = str_pad((string)($_GET['year'] ?? ''), 2, '0', STR_PAD_LEFT);
        $yearCode = in_array($requestedYearCode, $availableYearCodes, true) ? $requestedYearCode : $latestAgeYearCode;
        $monthsForYear = populationStatsGetAgeMonthsForYear($ageAvailability, $yearCode);

        $availableMonthCodes = array_map(static function ($month) {
            return $month['code'];
        }, $monthsForYear);
        $requestedMonthCode = str_pad((string)($_GET['month'] ?? ''), 2, '0', STR_PAD_LEFT);
        $defaultMonthCode = $availableMonthCodes ? (string)end($availableMonthCodes) : $latestAgeMonthCode;
        if ($availableMonthCodes) {
            reset($availableMonthCodes);
        }
        $monthCode = in_array($requestedMonthCode, $availableMonthCodes, true) ? $requestedMonthCode : $defaultMonthCode;

        $selectedYearLabel = 'ปี พ.ศ. ' . populationStatsBeYear($yearCode);
        $selectedDateLabel = populationStatsMonthLabel($monthCode) . ' ' . populationStatsBeYear($yearCode);
        $sourcePageUrl = populationStatsBaseUrl() . '/webPage/statByAgeMonth.php';
        $hierarchyYearCode = in_array($yearCode, array_map(static fn($year) => $year['code'], $annualAvailability), true) ? $yearCode : $latestAnnualYearCode;
        $areaHierarchy = populationStatsGetAreaHierarchy($hierarchyYearCode);

        if ($filters['province_code'] !== '' && !isset($areaHierarchy['provinces'][$filters['province_code']])) {
            $filters['province_code'] = '';
            $filters['district_code'] = '';
            $filters['subdistrict_code'] = '';
        }
        if ($filters['province_code'] !== '' && $filters['district_code'] !== '' && !isset($areaHierarchy['districts'][$filters['province_code']][$filters['district_code']])) {
            $filters['district_code'] = '';
            $filters['subdistrict_code'] = '';
        }
        if ($filters['district_code'] !== '' && $filters['subdistrict_code'] !== '' && !isset($areaHierarchy['subdistricts'][$filters['district_code']][$filters['subdistrict_code']])) {
            $filters['subdistrict_code'] = '';
        }

        if ($level === 'village' && $filters['province_code'] === '') {
            $noticeMessage = 'ข้อมูลรายอายุระดับหมู่บ้านของต้นทางต้องระบุจังหวัดก่อน จึงจะดึงข้อมูลได้';
        }

        $result = populationStatsQueryAge([
            'year_code' => $yearCode,
            'month_code' => $monthCode,
            'level' => $level,
            'filters' => $filters,
            'page' => $page,
            'per_page' => $perPage,
        ]);
    } else {
        $availableYearCodes = array_map(static function ($year) {
            return $year['code'];
        }, $annualAvailability);
        $requestedYearCode = str_pad((string)($_GET['year'] ?? ''), 2, '0', STR_PAD_LEFT);
        $yearCode = in_array($requestedYearCode, $availableYearCodes, true) ? $requestedYearCode : $latestAnnualYearCode;

        $selectedYearLabel = 'ปี พ.ศ. ' . populationStatsBeYear($yearCode);
        $selectedDateLabel = $selectedYearLabel;
        $sourcePageUrl = populationStatsBaseUrl() . '/webPage/statByYear.php';
        $directSourceUrl = populationStatsGetAnnualSourceUrl($yearCode, $level);
        $hierarchyYearCode = $yearCode;
        $areaHierarchy = populationStatsGetAreaHierarchy($hierarchyYearCode);

        if ($filters['province_code'] !== '' && !isset($areaHierarchy['provinces'][$filters['province_code']])) {
            $filters['province_code'] = '';
            $filters['district_code'] = '';
            $filters['subdistrict_code'] = '';
        }
        if ($filters['province_code'] !== '' && $filters['district_code'] !== '' && !isset($areaHierarchy['districts'][$filters['province_code']][$filters['district_code']])) {
            $filters['district_code'] = '';
            $filters['subdistrict_code'] = '';
        }
        if ($filters['district_code'] !== '' && $filters['subdistrict_code'] !== '' && !isset($areaHierarchy['subdistricts'][$filters['district_code']][$filters['subdistrict_code']])) {
            $filters['subdistrict_code'] = '';
        }

        $result = populationStatsQueryAnnual([
            'year_code' => $yearCode,
            'level' => $level,
            'filters' => $filters,
            'page' => $page,
            'per_page' => $perPage,
        ]);
    }
} catch (Throwable $e) {
    $errorMessage = $e->getMessage();
}

if (empty($monthsForYear) && $type === 'age') {
    $monthsForYear = populationStatsGetAgeMonthsForYear($ageAvailability, $yearCode ?: $latestAgeYearCode);
}

$provinceOptions = $result['options']['provinces'] ?? $provinceOptions;
$areaHierarchy = $areaHierarchy ?: populationStatsGetAreaHierarchy($hierarchyYearCode);
$provinceOptions = $areaHierarchy['provinces'] ?? $provinceOptions;
$districtOptions = [];
if ($filters['province_code'] !== '' && isset($areaHierarchy['districts'][$filters['province_code']])) {
    $districtOptions = $areaHierarchy['districts'][$filters['province_code']];
}
$subdistrictOptions = [];
if ($filters['district_code'] !== '' && isset($areaHierarchy['subdistricts'][$filters['district_code']])) {
    $subdistrictOptions = $areaHierarchy['subdistricts'][$filters['district_code']];
}

if ($filters['district_code'] !== '' && !isset($districtOptions[$filters['district_code']])) {
    $filters['district_code'] = '';
    $filters['subdistrict_code'] = '';
}

if ($filters['subdistrict_code'] !== '' && !isset($subdistrictOptions[$filters['subdistrict_code']])) {
    $filters['subdistrict_code'] = '';
}
$summary = $result['summary'] ?? ['male' => 0, 'female' => 0, 'total' => 0, 'rows' => 0];
$ageSummary = $result['age_summary'] ?? [];
$rows = $result['rows'] ?? [];
$pagination = $result['pagination'] ?? ['page' => 1, 'per_page' => $perPage, 'total_rows' => 0, 'total_pages' => 0];

$latestAnnualLabel = 'ปี พ.ศ. ' . populationStatsBeYear($latestAnnualYearCode);
$latestAgeLabel = populationStatsMonthLabel($latestAgeMonthCode) . ' ' . populationStatsBeYear($latestAgeYearCode);

$buildUrl = function (array $overrides = []) {
    $params = array_merge($_GET, $overrides);
    foreach ($params as $key => $value) {
        if ($value === null || $value === '') {
            unset($params[$key]);
        }
    }

    $query = http_build_query($params);
    return BASE_URL . '/population_stats.php' . ($query !== '' ? '?' . $query : '');
};

$populationTabUrl = $buildUrl([
    'type' => 'population',
    'month' => null,
    'page' => 1,
    'refresh' => null,
]);
$ageTabUrl = $buildUrl([
    'type' => 'age',
    'page' => 1,
    'refresh' => null,
]);
$resetUrl = BASE_URL . '/population_stats.php?type=' . urlencode($type);
$refreshUrl = $buildUrl([
    'refresh' => 1,
    'page' => 1,
]);
$senaPresetUrl = BASE_URL . '/population_stats.php?type=population&level=subdistrict&province_code=14&district_code=1412';
$ayutthayaPresetUrl = BASE_URL . '/population_stats.php?type=population&level=district&province_code=14';
$senaAgePresetUrl = BASE_URL . '/population_stats.php?type=age&level=subdistrict&province_code=14&district_code=1412';
$isSenaPreset = $type === 'population' && $level === 'subdistrict' && $filters['province_code'] === '14' && $filters['district_code'] === '1412';
$isAyutthayaPreset = $type === 'population' && $level === 'district' && $filters['province_code'] === '14' && $filters['district_code'] === '';
$isSenaAgePreset = $type === 'age' && $level === 'subdistrict' && $filters['province_code'] === '14' && $filters['district_code'] === '1412';

$pageCanonical = absoluteUrl(BASE_URL . '/population_stats.php');
if (!empty($_GET)) {
    $pageRobots = 'noindex, follow';
}

include __DIR__ . '/includes/header.php';
?>

<header class="public-page-heading">
    <div class="container">
        <nav class="breadcrumb" aria-label="เส้นทางนำทาง">
            <a href="<?= BASE_URL ?>/">หน้าแรก</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">ข้อมูลสถิติประชากร</span>
        </nav>
        <h1>ข้อมูลสถิติประชากร</h1>
        <p><?= e($pageDescription) ?></p>
        <div class="sena-pill-bar" style="margin-top:14px;margin-bottom:0;" aria-label="ทางลัดพื้นที่อำเภอเสนา">
            <a href="<?= e($senaPresetUrl) ?>" class="sena-pill<?= $isSenaPreset ? ' is-active' : ' is-emerald' ?>">
                <i data-lucide="map-pin" aria-hidden="true"></i>
                <span>ดูข้อมูลอำเภอเสนา (17 ตำบล)</span>
            </a>
            <a href="<?= e($senaAgePresetUrl) ?>" class="sena-pill<?= $isSenaAgePreset ? ' is-active' : '' ?>">
                <i data-lucide="chart-column" aria-hidden="true"></i>
                <span>ช่วงอายุ อ.เสนา (รายตำบล)</span>
            </a>
            <a href="<?= e($ayutthayaPresetUrl) ?>" class="sena-pill<?= $isAyutthayaPreset ? ' is-active' : '' ?>">
                <i data-lucide="landmark" aria-hidden="true"></i>
                <span>จ.พระนครศรีอยุธยา (รายอำเภอ)</span>
            </a>
        </div>
    </div>
</header>

<main class="page-content population-stats-page">
    <div class="container">
        <div class="population-intro">
            <div class="population-intro-text">
                <span class="population-kicker">DOPA Registration Statistics</span>
                <h2>สรุปจำนวนประชากร เพศ และช่วงอายุ แยกตามพื้นที่</h2>
                <p>หน้านี้ดึงข้อมูลจากระบบสถิติทางการทะเบียนของสำนักบริหารการทะเบียน โดยแยกดูได้ตามระดับจังหวัด อำเภอ/เขต ตำบล และหมู่บ้าน</p>
            </div>
            <div class="population-meta">
                <div class="meta-pill">
                    <strong>ข้อมูลประจำปีล่าสุด</strong>
                    <span><?= e($latestAnnualLabel) ?></span>
                </div>
                <div class="meta-pill">
                    <strong>ข้อมูลรายอายุล่าสุด</strong>
                    <span><?= e($latestAgeLabel) ?></span>
                </div>
            </div>
        </div>

        <div class="population-type-switch">
            <a href="<?= e($populationTabUrl) ?>" class="type-pill <?= $type === 'population' ? 'active' : '' ?>">
                <i data-lucide="users" style="width:18px;height:18px" aria-hidden="true"></i>
                สถิติจำนวนประชากรประจำปี
            </a>
            <a href="<?= e($ageTabUrl) ?>" class="type-pill <?= $type === 'age' ? 'active' : '' ?>">
                <i data-lucide="chart-column" style="width:18px;height:18px" aria-hidden="true"></i>
                สถิติรายอายุรายเดือน
            </a>
        </div>

        <div class="population-filter-card">
            <div class="filter-head">
                <div>
                    <h3><?= $type === 'population' ? 'ตัวกรองสถิติจำนวนประชากรประจำปี' : 'ตัวกรองสถิติรายอายุรายเดือน' ?></h3>
                    <p>ชุดข้อมูลที่เลือก: <strong><?= e($selectedDateLabel) ?></strong> ระดับ <strong><?= e($levelLabels[$level]) ?></strong></p>
                </div>
                <div class="filter-actions-inline">
                    <a href="<?= e($refreshUrl) ?>" class="filter-link-btn refresh">
                        <i data-lucide="refresh-cw" style="width:16px;height:16px" aria-hidden="true"></i>
                        รีเฟรชข้อมูลล่าสุด
                    </a>
                    <a href="<?= e($sourcePageUrl) ?>" target="_blank" rel="noopener noreferrer" class="filter-link-btn">
                        <i data-lucide="external-link" style="width:16px;height:16px" aria-hidden="true"></i>
                        แหล่งข้อมูลทางการ
                    </a>
                    <?php if ($directSourceUrl): ?>
                    <a href="<?= e($directSourceUrl) ?>" target="_blank" rel="noopener noreferrer" class="filter-link-btn secondary">
                        <i data-lucide="download" style="width:16px;height:16px" aria-hidden="true"></i>
                        ไฟล์ต้นทาง
                    </a>
                    <?php endif; ?>
                </div>
            </div>

            <form method="GET" action="<?= BASE_URL ?>/population_stats.php" class="population-filter-form">
                <input type="hidden" name="type" value="<?= e($type) ?>">

                <div class="population-form-grid">
                    <?php if ($type === 'population'): ?>
                    <label class="form-field">
                        <span>ปีข้อมูล</span>
                        <select name="year" id="populationYear">
                            <?php foreach ($annualAvailability as $year): ?>
                            <option value="<?= e($year['code']) ?>" <?= $yearCode === $year['code'] ? 'selected' : '' ?>><?= e($year['label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <?php else: ?>
                    <label class="form-field">
                        <span>ปีข้อมูล</span>
                        <select name="year" id="populationYear">
                            <?php foreach ($ageAvailability as $year): ?>
                            <option value="<?= e($year['code']) ?>" <?= $yearCode === $year['code'] ? 'selected' : '' ?>><?= e($year['label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>

                    <label class="form-field">
                        <span>เดือนข้อมูล</span>
                        <select name="month" id="populationMonth">
                            <?php foreach ($monthsForYear as $month): ?>
                            <option value="<?= e($month['code']) ?>" <?= $monthCode === $month['code'] ? 'selected' : '' ?>><?= e($month['label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <?php endif; ?>

                    <label class="form-field">
                        <span>ระดับพื้นที่</span>
                        <select name="level" id="populationLevel">
                            <?php foreach ($levelLabels as $levelKey => $levelLabel): ?>
                            <option value="<?= e($levelKey) ?>" <?= $level === $levelKey ? 'selected' : '' ?>><?= e($levelLabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>

                    <label class="form-field">
                        <span>จังหวัด</span>
                        <select name="province_code" id="populationProvince" data-selected="<?= e($filters['province_code']) ?>">
                            <option value="">ทั้งหมด</option>
                            <?php foreach ($provinceOptions as $provinceCode => $provinceName): ?>
                            <option value="<?= e($provinceCode) ?>" <?= $filters['province_code'] === (string)$provinceCode ? 'selected' : '' ?>><?= e($provinceName) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>

                    <label class="form-field">
                        <span>อำเภอ / เขต</span>
                        <select name="district_code" id="populationDistrict" data-selected="<?= e($filters['district_code']) ?>">
                            <option value="">ทั้งหมด</option>
                            <?php foreach ($districtOptions as $districtCode => $districtName): ?>
                            <option value="<?= e($districtCode) ?>" <?= $filters['district_code'] === (string)$districtCode ? 'selected' : '' ?>><?= e($districtName) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>

                    <label class="form-field">
                        <span>ตำบล</span>
                        <select name="subdistrict_code" id="populationSubdistrict" data-selected="<?= e($filters['subdistrict_code']) ?>">
                            <option value="">ทั้งหมด</option>
                            <?php foreach ($subdistrictOptions as $subdistrictCode => $subdistrictName): ?>
                            <option value="<?= e($subdistrictCode) ?>" <?= $filters['subdistrict_code'] === (string)$subdistrictCode ? 'selected' : '' ?>><?= e($subdistrictName) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>

                    <label class="form-field form-field-wide">
                        <span>ค้นหาชื่อพื้นที่หรือรหัสพื้นที่</span>
                        <input type="text" name="search" value="<?= e($filters['search']) ?>" placeholder="เช่น พระนครศรีอยุธยา, เสนา, บ้านหัวเวียง">
                    </label>
                </div>

                <div class="population-form-actions">
                    <button type="submit" class="hero-btn">
                        <i data-lucide="search" style="width:18px;height:18px"></i>
                        ดูข้อมูล
                    </button>
                    <a href="<?= e($resetUrl) ?>" class="form-reset-btn">
                        <i data-lucide="rotate-ccw" style="width:16px;height:16px"></i>
                        ล้างตัวกรอง
                    </a>
                </div>
            </form>
        </div>

        <?php if ($errorMessage): ?>
        <div class="population-alert error" role="alert">
            <i data-lucide="triangle-alert" style="width:20px;height:20px" aria-hidden="true"></i>
            <div><?= e($errorMessage) ?></div>
        </div>
        <?php endif; ?>

        <?php if ($noticeMessage && !$errorMessage): ?>
        <div class="population-alert info" role="status">
            <i data-lucide="info" style="width:20px;height:20px" aria-hidden="true"></i>
            <div><?= e($noticeMessage) ?></div>
        </div>
        <?php endif; ?>

        <div class="population-summary-grid">
            <div class="population-summary-card">
                <span class="summary-label">ประชากรชาย</span>
                <strong><?= number_format($summary['male']) ?></strong>
                <small><?= e($selectedDateLabel) ?></small>
            </div>
            <div class="population-summary-card">
                <span class="summary-label">ประชากรหญิง</span>
                <strong><?= number_format($summary['female']) ?></strong>
                <small><?= e($selectedDateLabel) ?></small>
            </div>
            <div class="population-summary-card total">
                <span class="summary-label">รวมทั้งหมด</span>
                <strong><?= number_format($summary['total']) ?></strong>
                <small><?= e($levelLabels[$level]) ?> ที่ตรงตัวกรอง</small>
            </div>
            <div class="population-summary-card neutral">
                <span class="summary-label">จำนวนรายการ</span>
                <strong><?= number_format($summary['rows']) ?></strong>
                <small>แถวข้อมูลที่พบ</small>
            </div>
        </div>

        <?php if ((int)$summary['total'] > 0):
            $malePct = round(((int)$summary['male'] / (int)$summary['total']) * 100, 1);
            $femalePct = round(100 - $malePct, 1);
        ?>
        <div class="gov-card" style="margin-bottom:20px;" aria-label="สัดส่วนประชากรชายและหญิง">
            <div class="pop-ratio-legend">
                <span><strong>สัดส่วนประชากรชาย:</strong> <?= number_format($summary['male']) ?> คน (<?= number_format($malePct, 1) ?>%)</span>
                <span><strong>สัดส่วนประชากรหญิง:</strong> <?= number_format($summary['female']) ?> คน (<?= number_format($femalePct, 1) ?>%)</span>
            </div>
            <div class="pop-ratio-bar" role="img" aria-label="ชาย <?= e((string)$malePct) ?> เปอร์เซ็นต์ และ หญิง <?= e((string)$femalePct) ?> เปอร์เซ็นต์">
                <div class="pop-ratio-male" style="width:<?= e((string)$malePct) ?>%;"></div>
                <div class="pop-ratio-female" style="width:<?= e((string)$femalePct) ?>%;"></div>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($type === 'age'): ?>
        <div class="age-summary-grid">
            <?php foreach ($ageSummary as $group): ?>
            <div class="age-summary-card">
                <div class="age-summary-title">อายุ <?= e($group['label']) ?> ปี</div>
                <div class="age-summary-total"><?= number_format($group['total']) ?></div>
                <div class="age-summary-meta">ชาย <?= number_format($group['male']) ?> / หญิง <?= number_format($group['female']) ?></div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <div class="population-results-card">
            <div class="results-head">
                <div>
                    <h3>ผลลัพธ์สถิติประชากร</h3>
                    <p>
                        <?= $type === 'population' ? 'สถิติจำนวนประชากรประจำปีจากสำนักบริหารการทะเบียน' : 'สถิติรายอายุรายเดือนจากสำนักบริหารการทะเบียน' ?>
                    </p>
                </div>
                <div class="results-meta">
                    <span><?= e($selectedDateLabel) ?></span>
                    <span><?= e($levelLabels[$level]) ?></span>
                    <span><?= number_format($pagination['total_rows'] ?? 0) ?> รายการ</span>
                    <?php if (!empty($rows)): ?>
                    <button type="button" id="popExportCsvBtn" class="sena-pill" style="min-height:32px;padding:4px 12px;font-size:.8rem;">
                        <i data-lucide="download" style="width:14px;height:14px" aria-hidden="true"></i>
                        <span>ส่งออก CSV</span>
                    </button>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (!empty($rows)): ?>
            <div class="population-table-wrap">
                <table class="population-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>จังหวัด</th>
                            <th>อำเภอ / เขต</th>
                            <th>ตำบล</th>
                            <th>หมู่บ้าน</th>
                            <th class="number">ชาย</th>
                            <th class="number">หญิง</th>
                            <th class="number">รวม</th>
                            <?php if ($type === 'age'): ?>
                            <th class="number">0-14</th>
                            <th class="number">15-24</th>
                            <th class="number">25-59</th>
                            <th class="number">60+</th>
                            <th>รายละเอียดอายุ</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $index => $row): ?>
                        <tr>
                            <td><?= number_format((($pagination['page'] - 1) * $pagination['per_page']) + $index + 1) ?></td>
                            <td><?= e($row['province_name'] ?: '-') ?></td>
                            <td><?= e($row['district_name'] ?: '-') ?></td>
                            <td><?= e($row['subdistrict_name'] ?: '-') ?></td>
                            <td><?= e($row['village_name'] ?: '-') ?></td>
                            <td class="number"><?= number_format($row['male']) ?></td>
                            <td class="number"><?= number_format($row['female']) ?></td>
                            <td class="number strong"><?= number_format($row['total']) ?></td>
                            <?php if ($type === 'age'): ?>
                            <td class="number"><?= number_format($row['age_summary']['0_14']['total'] ?? 0) ?></td>
                            <td class="number"><?= number_format($row['age_summary']['15_24']['total'] ?? 0) ?></td>
                            <td class="number"><?= number_format($row['age_summary']['25_59']['total'] ?? 0) ?></td>
                            <td class="number"><?= number_format($row['age_summary']['60_plus']['total'] ?? 0) ?></td>
                            <td class="age-detail-cell">
                                <details class="age-breakdown">
                                    <summary>ดูช่วงอายุ</summary>
                                    <div class="age-breakdown-grid">
                                        <?php foreach (($row['age_bands'] ?? []) as $band): ?>
                                        <div class="age-breakdown-item">
                                            <strong><?= e($band['label']) ?> ปี</strong>
                                            <span>ชาย <?= number_format($band['male']) ?></span>
                                            <span>หญิง <?= number_format($band['female']) ?></span>
                                            <span>รวม <?= number_format($band['total']) ?></span>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </details>
                            </td>
                            <?php endif; ?>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="population-empty">
                <i data-lucide="database" style="width:54px;height:54px"></i>
                <h4>ไม่พบข้อมูลตามตัวกรองที่เลือก</h4>
                <p>ลองเปลี่ยนระดับพื้นที่ ปีข้อมูล หรือระบุจังหวัดให้แคบลงก่อน แล้วกดดูข้อมูลอีกครั้ง</p>
            </div>
            <?php endif; ?>

            <div class="population-source-note">
                <?php if ($type === 'age'): ?>
                <p>หมายเหตุ: ช่วงอายุ 0-14, 15-24, 25-59 และ 60+ คำนวณจากคอลัมน์อายุในชุดข้อมูลรายอายุรายเดือนของต้นทาง ส่วนยอดรวมชาย/หญิง/รวม ใช้ค่ารวมทั้งหมดตามที่สำนักบริหารการทะเบียนเผยแพร่</p>
                <?php else: ?>
                <p>หมายเหตุ: หน้านี้แสดงเฉพาะสถิติจำนวนประชากร ชาย หญิง และยอดรวม โดยตัดคอลัมน์บ้าน/หลังคาเรือนออกเพื่อให้ดูข้อมูลได้ง่ายขึ้น</p>
                <?php endif; ?>
            </div>
        </div>

        <?php if (($pagination['total_pages'] ?? 0) > 1): ?>
        <div class="pagination population-pagination">
            <?php
                $currentPage = (int)$pagination['page'];
                $totalPages = (int)$pagination['total_pages'];
                $startPage = max(1, $currentPage - 2);
                $endPage = min($totalPages, $currentPage + 2);
            ?>

            <?php if ($currentPage > 1): ?>
            <a href="<?= e($buildUrl(['page' => $currentPage - 1])) ?>"><i data-lucide="chevron-left" style="width:16px;height:16px"></i></a>
            <?php endif; ?>

            <?php for ($p = $startPage; $p <= $endPage; $p++): ?>
                <?php if ($p === $currentPage): ?>
                <span class="active"><?= $p ?></span>
                <?php else: ?>
                <a href="<?= e($buildUrl(['page' => $p])) ?>"><?= $p ?></a>
                <?php endif; ?>
            <?php endfor; ?>

            <?php if ($currentPage < $totalPages): ?>
            <a href="<?= e($buildUrl(['page' => $currentPage + 1])) ?>"><i data-lucide="chevron-right" style="width:16px;height:16px"></i></a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</main>

<script>
window.populationAreaHierarchy = <?= json_encode($areaHierarchy, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
document.addEventListener('DOMContentLoaded', function () {
    const btn = document.getElementById('popExportCsvBtn');
    const table = document.querySelector('.population-table');
    if (!btn || !table) return;
    btn.addEventListener('click', function () {
        const csvRows = [];
        table.querySelectorAll('tr').forEach(function (tr) {
            const cells = Array.from(tr.children).map(function (cell) {
                if (cell.classList.contains('age-detail-cell')) return null;
                const text = (cell.textContent || '').replace(/\s+/g, ' ').trim();
                return '"' + text.replace(/"/g, '""') + '"';
            }).filter(function (v) { return v !== null; });
            if (cells.length) csvRows.push(cells.join(','));
        });
        const blob = new Blob(['\uFEFF' + csvRows.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'sena-population-stats.csv';
        document.body.appendChild(a);
        a.click();
        a.remove();
        setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
    });
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
