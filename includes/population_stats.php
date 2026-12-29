<?php
/**
 * Population statistics integration for DOPA public datasets.
 */

function populationStatsBaseUrl() {
    return 'https://stat.bora.dopa.go.th/new_stat';
}

function populationStatsCacheDir() {
    return __DIR__ . '/../cache/population_stats';
}

function populationStatsEnsureCacheDir() {
    $dir = populationStatsCacheDir();
    if (is_dir($dir)) {
        return $dir;
    }

    if (!mkdir($dir, 0775, true) && !is_dir($dir)) {
        throw new RuntimeException('ไม่สามารถสร้างโฟลเดอร์ cache สำหรับข้อมูลประชากรได้');
    }

    return $dir;
}

function populationStatsCachePath($cacheKey, $extension = 'cache') {
    $extension = preg_replace('/[^a-z0-9]+/i', '', (string)$extension) ?: 'cache';
    return populationStatsEnsureCacheDir() . '/' . sha1($cacheKey) . '.' . strtolower($extension);
}

function populationStatsClearCacheKey($cacheKey, $extension = null) {
    $extensions = $extension !== null ? [(string)$extension] : ['cache', 'txt', 'html'];

    foreach ($extensions as $ext) {
        $path = populationStatsCachePath($cacheKey, $ext);
        if (is_file($path)) {
            @unlink($path);
        }
    }
}

function populationStatsClearCurrentViewCache($type, array $params = []) {
    $type = $type === 'age' ? 'age' : 'population';

    if ($type === 'age') {
        $yearCode = str_pad((string)($params['year_code'] ?? ''), 2, '0', STR_PAD_LEFT);
        $monthCode = str_pad((string)($params['month_code'] ?? ''), 2, '0', STR_PAD_LEFT);
        $level = $params['level'] ?? 'province';
        $provinceCode = str_pad((string)($params['province_code'] ?? ''), 2, '0', STR_PAD_LEFT);
        $yearMonth = $yearCode . $monthCode;

        populationStatsClearCacheKey('population-age-availability', 'html');

        if ($level === 'village' && $provinceCode !== '') {
            populationStatsClearCacheKey('population-age-village-' . $provinceCode . '-' . $yearMonth, 'html');
        } else {
            populationStatsClearCacheKey('population-age-' . $level . '-' . $yearMonth, 'html');
        }

        return;
    }

    $yearCode = str_pad((string)($params['year_code'] ?? ''), 2, '0', STR_PAD_LEFT);
    $level = $params['level'] ?? 'province';

    populationStatsClearCacheKey('population-annual-availability', 'html');
    populationStatsClearCacheKey('population-annual-' . $level . '-' . $yearCode, 'txt');
    populationStatsClearCacheKey('population-area-hierarchy-' . $yearCode, 'json');
    populationStatsClearCacheKey('population-province-options-' . $yearCode, 'json');

    if ($level === 'province') {
        populationStatsClearCacheKey('population-annual-province-' . $yearCode, 'txt');
    }
}

function populationStatsFetchCachedFile($cacheKey, $extension, callable $fetcher, $ttl = 604800) {
    $path = populationStatsCachePath($cacheKey, $extension);
    $ttl = max(300, (int)$ttl);

    if (is_file($path) && filesize($path) > 0) {
        $age = time() - filemtime($path);
        if ($age < $ttl) {
            return $path;
        }
        // Stale-while-revalidate: serve cached census file immediately (< 5ms TTFB)
        // and refresh asynchronously after response flush to avoid 6s+ blocking LCP.
        static $queued = [];
        if (empty($queued[$path])) {
            $queued[$path] = true;
            register_shutdown_function(static function () use ($path, $fetcher): void {
                if (function_exists('fastcgi_finish_request')) {
                    @fastcgi_finish_request();
                }
                try {
                    $content = $fetcher();
                    if (is_string($content) && $content !== '') {
                        $tmp = $path . '.tmp.' . getmypid();
                        if (@file_put_contents($tmp, $content, LOCK_EX) !== false) {
                            @rename($tmp, $path);
                        }
                    }
                } catch (Throwable $e) {
                    // Keep serving last known good cache silently
                }
            });
        }
        return $path;
    }

    try {
        $content = $fetcher();
        if (!is_string($content) || $content === '') {
            throw new RuntimeException('ไม่ได้รับข้อมูลจากต้นทาง');
        }

        $tmp = $path . '.tmp.' . getmypid();
        if (@file_put_contents($tmp, $content, LOCK_EX) !== false) {
            @rename($tmp, $path);
        } else {
            file_put_contents($path, $content);
        }
        return $path;
    } catch (Throwable $e) {
        if (is_file($path) && filesize($path) > 0) {
            return $path;
        }

        throw $e;
    }
}

function populationStatsHttpRequest($url, $postFields = null, $timeout = 20) {
    $timeout = max(8, (int)$timeout);
    $userAgent = 'Mozilla/5.0 (compatible; SenaWebPopulationStats/1.0; +https://stat.bora.dopa.go.th/)';

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        $headers = ['Accept-Language: th,en;q=0.9'];

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_USERAGENT => $userAgent,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_ENCODING => '',
        ]);

        if (is_array($postFields)) {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postFields));
        }

        $response = curl_exec($ch);
        $error = curl_error($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);

        if ($response === false || $status >= 400) {
            throw new RuntimeException('ไม่สามารถเชื่อมต่อข้อมูลประชากรจากต้นทางได้' . ($error ? ': ' . $error : ''));
        }

        return (string)$response;
    }

    $headers = [
        'User-Agent: ' . $userAgent,
        'Accept-Language: th,en;q=0.9',
    ];

    $options = [
        'http' => [
            'method' => is_array($postFields) ? 'POST' : 'GET',
            'header' => implode("\r\n", $headers),
            'timeout' => $timeout,
            'ignore_errors' => true,
        ],
    ];

    if (is_array($postFields)) {
        $options['http']['header'] .= "\r\nContent-Type: application/x-www-form-urlencoded";
        $options['http']['content'] = http_build_query($postFields);
    }

    $context = stream_context_create($options);
    $response = @file_get_contents($url, false, $context);
    if ($response === false || $response === '') {
        throw new RuntimeException('ไม่สามารถเชื่อมต่อข้อมูลประชากรจากต้นทางได้');
    }

    return (string)$response;
}

function populationStatsTrimBom($value) {
    return preg_replace('/^\xEF\xBB\xBF/u', '', (string)$value) ?? (string)$value;
}

function populationStatsCleanText($value) {
    $text = html_entity_decode(strip_tags((string)$value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = populationStatsTrimBom($text);
    $text = preg_replace('/\s+/u', ' ', $text) ?? $text;
    $text = trim($text);

    if ($text === '' || $text === '-') {
        return '';
    }

    return $text;
}

function populationStatsCleanCode($value) {
    $code = populationStatsCleanText($value);
    if ($code === '-' || $code === '') {
        return '';
    }

    return trim($code);
}

function populationStatsToInt($value) {
    $value = populationStatsCleanText($value);
    if ($value === '') {
        return 0;
    }

    $normalized = str_replace([',', ' '], '', $value);
    $normalized = preg_replace('/[^\d\-]+/u', '', $normalized) ?? $normalized;

    if ($normalized === '' || $normalized === '-') {
        return 0;
    }

    return (int)$normalized;
}

function populationStatsIsEmptyCode($value) {
    $value = trim((string)$value);
    return $value === '' || $value === '0';
}

function populationStatsCanonicalProvinceCode($code) {
    $code = preg_replace('/\D+/', '', (string)$code) ?? '';
    if ($code === '' || $code === '0') {
        return '';
    }

    return str_pad(substr($code, 0, 2), 2, '0', STR_PAD_LEFT);
}

function populationStatsCanonicalDistrictCode($code) {
    $code = preg_replace('/\D+/', '', (string)$code) ?? '';
    if ($code === '' || $code === '0') {
        return '';
    }

    return str_pad(substr($code, 0, 4), 4, '0', STR_PAD_LEFT);
}

function populationStatsCanonicalSubdistrictCode($code) {
    $code = preg_replace('/\D+/', '', (string)$code) ?? '';
    if ($code === '' || $code === '0') {
        return '';
    }

    if (strlen($code) >= 8 && substr($code, -2) === '00') {
        $code = substr($code, 0, 6);
    }

    return str_pad(substr($code, 0, 6), 6, '0', STR_PAD_LEFT);
}

function populationStatsCanonicalVillageCode($code) {
    $code = preg_replace('/\D+/', '', (string)$code) ?? '';
    if ($code === '' || $code === '0') {
        return '';
    }

    return str_pad(substr($code, 0, 8), 8, '0', STR_PAD_LEFT);
}

function populationStatsRowProvinceFilterCode(array $row) {
    return populationStatsCanonicalProvinceCode($row['province_code'] ?? '');
}

function populationStatsRowDistrictFilterCode(array $row) {
    $subdistrictCode = populationStatsCanonicalSubdistrictCode($row['subdistrict_code'] ?? '');
    if ($subdistrictCode !== '') {
        return populationStatsCanonicalDistrictCode($subdistrictCode);
    }

    $villageCode = populationStatsCanonicalVillageCode($row['village_code'] ?? '');
    if ($villageCode !== '') {
        return populationStatsCanonicalDistrictCode($villageCode);
    }

    return populationStatsCanonicalDistrictCode($row['district_code'] ?? '');
}

function populationStatsRowSubdistrictFilterCode(array $row) {
    $subdistrictCode = populationStatsCanonicalSubdistrictCode($row['subdistrict_code'] ?? '');
    if ($subdistrictCode !== '') {
        return $subdistrictCode;
    }

    $villageCode = populationStatsCanonicalVillageCode($row['village_code'] ?? '');
    if ($villageCode !== '') {
        return populationStatsCanonicalSubdistrictCode($villageCode);
    }

    return '';
}

function populationStatsBeYear($yearCode) {
    return 2500 + (int)$yearCode;
}

function populationStatsMonthLabel($monthCode) {
    $months = [
        '01' => 'มกราคม',
        '02' => 'กุมภาพันธ์',
        '03' => 'มีนาคม',
        '04' => 'เมษายน',
        '05' => 'พฤษภาคม',
        '06' => 'มิถุนายน',
        '07' => 'กรกฎาคม',
        '08' => 'สิงหาคม',
        '09' => 'กันยายน',
        '10' => 'ตุลาคม',
        '11' => 'พฤศจิกายน',
        '12' => 'ธันวาคม',
    ];

    $monthCode = str_pad((string)$monthCode, 2, '0', STR_PAD_LEFT);
    return $months[$monthCode] ?? $monthCode;
}

function populationStatsLevelLabels() {
    return [
        'province' => 'จังหวัด',
        'district' => 'อำเภอ/เขต',
        'subdistrict' => 'ตำบล',
        'village' => 'หมู่บ้าน',
    ];
}

function populationStatsDetermineLevel(array $row) {
    if (!populationStatsIsEmptyCode($row['village_code'] ?? '')) {
        return 'village';
    }

    if (!populationStatsIsEmptyCode($row['subdistrict_code'] ?? '')) {
        return 'subdistrict';
    }

    if (!populationStatsIsEmptyCode($row['district_code'] ?? '')) {
        return 'district';
    }

    if (!populationStatsIsEmptyCode($row['province_code'] ?? '')) {
        return 'province';
    }

    return 'national';
}

function populationStatsNormalizeRow(array $row) {
    $row['province_name'] = $row['province_name'] ?: '';
    $row['district_name'] = $row['district_name'] ?: '';
    $row['subdistrict_name'] = $row['subdistrict_name'] ?: '';
    $row['village_name'] = $row['village_name'] ?: '';
    $row['level'] = populationStatsDetermineLevel($row);

    return $row;
}

function populationStatsGetAnnualAvailability() {
    $path = populationStatsFetchCachedFile(
        'population-annual-availability',
        'html',
        function () {
            return populationStatsHttpRequest(populationStatsBaseUrl() . '/webPage/statByYear.php');
        },
        43200
    );

    $html = file_get_contents($path) ?: '';
    preg_match_all('#file/(\d{2})/stat_c\1\.txt#i', $html, $matches);
    $codes = array_values(array_unique($matches[1] ?? []));
    rsort($codes, SORT_NUMERIC);

    $result = [];
    foreach ($codes as $code) {
        $result[] = [
            'code' => $code,
            'label' => 'ปี พ.ศ. ' . populationStatsBeYear($code),
        ];
    }

    return $result;
}

function populationStatsGetLatestAnnualYearCode(array $availability) {
    return $availability[0]['code'] ?? date('y');
}

function populationStatsGetAgeAvailability() {
    $path = populationStatsFetchCachedFile(
        'population-age-availability',
        'html',
        function () {
            return populationStatsHttpRequest(populationStatsBaseUrl() . '/webPage/statByAgeMonth.php');
        },
        43200
    );

    $html = file_get_contents($path) ?: '';
    $available = [];

    if (preg_match_all('#file/(\d{2})/[123]_(\d{2})(\d{2})\.xls#i', $html, $matches, PREG_SET_ORDER)) {
        foreach ($matches as $match) {
            $yearCode = $match[1];
            $monthCode = $match[3];
            $available[$yearCode][$monthCode] = true;
        }
    }

    if (preg_match_all('#statByMooBan\.php\?year=(\d{2})&month=(\d{2})#i', $html, $matches, PREG_SET_ORDER)) {
        foreach ($matches as $match) {
            $yearCode = $match[1];
            $monthCode = $match[2];
            $available[$yearCode][$monthCode] = true;
        }
    }

    uksort($available, function ($left, $right) {
        return (int)$right <=> (int)$left;
    });

    $result = [];
    foreach ($available as $yearCode => $months) {
        $monthCodes = array_keys($months);
        sort($monthCodes, SORT_NUMERIC);

        $result[] = [
            'code' => $yearCode,
            'label' => 'ปี พ.ศ. ' . populationStatsBeYear($yearCode),
            'months' => array_map(function ($monthCode) {
                return [
                    'code' => $monthCode,
                    'label' => populationStatsMonthLabel($monthCode),
                ];
            }, $monthCodes),
        ];
    }

    return $result;
}

function populationStatsGetAgeMonthsForYear(array $availability, $yearCode) {
    foreach ($availability as $year) {
        if (($year['code'] ?? '') === (string)$yearCode) {
            return $year['months'] ?? [];
        }
    }

    return [];
}

function populationStatsGetLatestAgeYearMonth(array $availability) {
    $yearCode = $availability[0]['code'] ?? date('y');
    $months = $availability[0]['months'] ?? [];
    $monthCode = '01';

    if (!empty($months)) {
        $lastMonth = end($months);
        $monthCode = $lastMonth['code'] ?? '01';
        reset($months);
    }

    return [$yearCode, $monthCode];
}

function populationStatsGetAnnualSourceUrl($yearCode, $level) {
    $yearCode = str_pad((string)$yearCode, 2, '0', STR_PAD_LEFT);
    $map = [
        'province' => 'stat_c',
        'district' => 'stat_a',
        'subdistrict' => 'stat_t',
        'village' => 'stat_m',
    ];

    if (!isset($map[$level])) {
        throw new InvalidArgumentException('ไม่รู้จักระดับข้อมูลที่เลือก');
    }

    return populationStatsBaseUrl() . '/file/' . $yearCode . '/' . $map[$level] . $yearCode . '.txt';
}

function populationStatsGetAnnualDatasetPath($yearCode, $level) {
    $sourceUrl = populationStatsGetAnnualSourceUrl($yearCode, $level);

    return populationStatsFetchCachedFile(
        'population-annual-' . $level . '-' . $yearCode,
        'txt',
        function () use ($sourceUrl) {
            return populationStatsHttpRequest($sourceUrl);
        },
        2592000
    );
}

function populationStatsGetAgeDatasetPath($yearCode, $monthCode, $level, $provinceCode = '') {
    $yearCode = str_pad((string)$yearCode, 2, '0', STR_PAD_LEFT);
    $monthCode = str_pad((string)$monthCode, 2, '0', STR_PAD_LEFT);
    $yearMonth = $yearCode . $monthCode;

    if ($level === 'village') {
        if (populationStatsIsEmptyCode($provinceCode)) {
            throw new InvalidArgumentException('กรุณาเลือกจังหวัดก่อนดูข้อมูลรายอายุระดับหมู่บ้าน');
        }

        $provinceCode = str_pad((string)$provinceCode, 2, '0', STR_PAD_LEFT);
        return populationStatsFetchCachedFile(
            'population-age-village-' . $provinceCode . '-' . $yearMonth,
            'html',
            function () use ($provinceCode, $yearMonth) {
                return populationStatsHttpRequest(
                    populationStatsBaseUrl() . '/exportfile3.php',
                    ['filemoo_send' => '7_' . $provinceCode . '_' . $yearMonth]
                );
            },
            2592000
        );
    }

    $map = [
        'province' => 1,
        'district' => 2,
        'subdistrict' => 3,
    ];

    if (!isset($map[$level])) {
        throw new InvalidArgumentException('ไม่รู้จักระดับข้อมูลรายอายุที่เลือก');
    }

    return populationStatsFetchCachedFile(
        'population-age-' . $level . '-' . $yearMonth,
        'html',
        function () use ($map, $level, $yearMonth) {
            return populationStatsHttpRequest(
                populationStatsBaseUrl() . '/exportfile2.php',
                ['file_send' => $map[$level] . '_' . $yearMonth]
            );
        },
        2592000
    );
}

function populationStatsParseAnnualLine($line) {
    $line = trim((string)$line);
    if ($line === '') {
        return null;
    }

    $parts = explode('|', $line);
    if (count($parts) < 13) {
        return null;
    }

    return populationStatsNormalizeRow([
        'yymm' => populationStatsCleanText($parts[0] ?? ''),
        'province_code' => populationStatsCleanCode($parts[1] ?? ''),
        'province_name' => populationStatsCleanText($parts[2] ?? ''),
        'district_code' => populationStatsCleanCode($parts[3] ?? ''),
        'district_name' => populationStatsCleanText($parts[4] ?? ''),
        'subdistrict_code' => populationStatsCleanCode($parts[5] ?? ''),
        'subdistrict_name' => populationStatsCleanText($parts[6] ?? ''),
        'village_code' => populationStatsCleanCode($parts[7] ?? ''),
        'village_name' => populationStatsCleanText($parts[8] ?? ''),
        'male' => populationStatsToInt($parts[9] ?? 0),
        'female' => populationStatsToInt($parts[10] ?? 0),
        'total' => populationStatsToInt($parts[11] ?? 0),
        'house' => populationStatsToInt($parts[12] ?? 0),
    ]);
}

function populationStatsAgeBandDefinitions() {
    return [
        ['key' => '0_4', 'label' => '0-4', 'min' => 0, 'max' => 4],
        ['key' => '5_14', 'label' => '5-14', 'min' => 5, 'max' => 14],
        ['key' => '15_24', 'label' => '15-24', 'min' => 15, 'max' => 24],
        ['key' => '25_39', 'label' => '25-39', 'min' => 25, 'max' => 39],
        ['key' => '40_59', 'label' => '40-59', 'min' => 40, 'max' => 59],
        ['key' => '60_79', 'label' => '60-79', 'min' => 60, 'max' => 79],
        ['key' => '80_99', 'label' => '80-99', 'min' => 80, 'max' => 99],
        ['key' => '100_plus', 'label' => '100+', 'min' => 100, 'max' => 101],
    ];
}

function populationStatsBuildAgeBands() {
    $bands = [];
    foreach (populationStatsAgeBandDefinitions() as $definition) {
        $bands[$definition['key']] = [
            'label' => $definition['label'],
            'male' => 0,
            'female' => 0,
            'total' => 0,
        ];
    }

    return $bands;
}

function populationStatsExtractHtmlCells($htmlRow) {
    $cells = [];
    if (preg_match_all('#<t[dh][^>]*>(.*?)</t[dh]>#si', (string)$htmlRow, $matches)) {
        foreach ($matches[1] as $cellHtml) {
            $cells[] = populationStatsCleanText($cellHtml);
        }
    }

    return $cells;
}

function populationStatsBuildAgeRow(array $cells) {
    if (count($cells) < 228) {
        return null;
    }

    $yymm = populationStatsCleanText($cells[0] ?? '');
    if (!preg_match('/^\d{4}$/', $yymm)) {
        return null;
    }

    $ageBands = populationStatsBuildAgeBands();

    for ($age = 0; $age <= 101; $age++) {
        $male = populationStatsToInt($cells[9 + ($age * 2)] ?? 0);
        $female = populationStatsToInt($cells[10 + ($age * 2)] ?? 0);

        foreach (populationStatsAgeBandDefinitions() as $definition) {
            if ($age < $definition['min'] || $age > $definition['max']) {
                continue;
            }

            $ageBands[$definition['key']]['male'] += $male;
            $ageBands[$definition['key']]['female'] += $female;
            $ageBands[$definition['key']]['total'] += ($male + $female);
            break;
        }
    }

    $summaryGroups = [
        '0_14' => [
            'label' => '0-14',
            'male' => $ageBands['0_4']['male'] + $ageBands['5_14']['male'],
            'female' => $ageBands['0_4']['female'] + $ageBands['5_14']['female'],
        ],
        '15_24' => [
            'label' => '15-24',
            'male' => $ageBands['15_24']['male'],
            'female' => $ageBands['15_24']['female'],
        ],
        '25_59' => [
            'label' => '25-59',
            'male' => $ageBands['25_39']['male'] + $ageBands['40_59']['male'],
            'female' => $ageBands['25_39']['female'] + $ageBands['40_59']['female'],
        ],
        '60_plus' => [
            'label' => '60+',
            'male' => $ageBands['60_79']['male'] + $ageBands['80_99']['male'] + $ageBands['100_plus']['male'],
            'female' => $ageBands['60_79']['female'] + $ageBands['80_99']['female'] + $ageBands['100_plus']['female'],
        ],
    ];

    foreach ($summaryGroups as $key => $group) {
        $summaryGroups[$key]['total'] = $group['male'] + $group['female'];
    }

    $extraStart = 9 + (102 * 2);

    return populationStatsNormalizeRow([
        'yymm' => $yymm,
        'province_code' => populationStatsCleanCode($cells[1] ?? ''),
        'province_name' => populationStatsCleanText($cells[2] ?? ''),
        'district_code' => populationStatsCleanCode($cells[3] ?? ''),
        'district_name' => populationStatsCleanText($cells[4] ?? ''),
        'subdistrict_code' => populationStatsCleanCode($cells[5] ?? ''),
        'subdistrict_name' => populationStatsCleanText($cells[6] ?? ''),
        'village_code' => populationStatsCleanCode($cells[7] ?? ''),
        'village_name' => populationStatsCleanText($cells[8] ?? ''),
        'male' => populationStatsToInt($cells[$extraStart + 12] ?? 0),
        'female' => populationStatsToInt($cells[$extraStart + 13] ?? 0),
        'total' => populationStatsToInt($cells[$extraStart + 14] ?? 0),
        'age_summary' => $summaryGroups,
        'age_bands' => $ageBands,
    ]);
}

function populationStatsStringContains($haystack, $needle) {
    if ($needle === '') {
        return true;
    }

    return mb_stripos((string)$haystack, (string)$needle, 0, 'UTF-8') !== false;
}

function populationStatsRowMatchesFilters(array $row, array $filters = []) {
    $provinceCode = populationStatsCanonicalProvinceCode($filters['province_code'] ?? '');
    $districtCode = populationStatsCanonicalDistrictCode($filters['district_code'] ?? '');
    $subdistrictCode = populationStatsCanonicalSubdistrictCode($filters['subdistrict_code'] ?? '');
    $search = trim((string)($filters['search'] ?? ''));

    if ($provinceCode !== '' && populationStatsRowProvinceFilterCode($row) !== $provinceCode) {
        return false;
    }

    if ($districtCode !== '' && populationStatsRowDistrictFilterCode($row) !== $districtCode) {
        return false;
    }

    if ($subdistrictCode !== '' && populationStatsRowSubdistrictFilterCode($row) !== $subdistrictCode) {
        return false;
    }

    if ($search !== '') {
        $search = mb_strtolower($search, 'UTF-8');
        $haystack = mb_strtolower(implode(' ', [
            $row['province_code'] ?? '',
            $row['province_name'] ?? '',
            $row['district_code'] ?? '',
            $row['district_name'] ?? '',
            $row['subdistrict_code'] ?? '',
            $row['subdistrict_name'] ?? '',
            $row['village_code'] ?? '',
            $row['village_name'] ?? '',
        ]), 'UTF-8');

        if (!populationStatsStringContains($haystack, $search)) {
            return false;
        }
    }

    return true;
}

function populationStatsFinalizeOptions(array $options) {
    asort($options, SORT_NATURAL | SORT_FLAG_CASE);
    return $options;
}

function populationStatsGetProvinceOptions($yearCode = null) {
    static $cache = [];
    $yearCode = str_pad((string)($yearCode ?: populationStatsGetLatestAnnualYearCode(populationStatsGetAnnualAvailability())), 2, '0', STR_PAD_LEFT);

    if (isset($cache[$yearCode])) {
        return $cache[$yearCode];
    }

    $path = populationStatsGetAnnualDatasetPath($yearCode, 'province');
    $sourceMtime = (int)@filemtime($path);
    $jsonCachePath = populationStatsCachePath('population-province-options-' . $yearCode, 'json');
    if (is_file($jsonCachePath) && (int)@filemtime($jsonCachePath) >= $sourceMtime && filesize($jsonCachePath) > 2) {
        $decoded = json_decode((string)@file_get_contents($jsonCachePath), true);
        if (is_array($decoded) && !empty($decoded)) {
            $cache[$yearCode] = $decoded;
            return $cache[$yearCode];
        }
    }

    $handle = fopen($path, 'rb');
    $options = [];

    if ($handle) {
        while (($line = fgets($handle)) !== false) {
            $row = populationStatsParseAnnualLine($line);
            if (!$row || $row['level'] !== 'province') {
                continue;
            }

            $options[$row['province_code']] = $row['province_name'];
        }

        fclose($handle);
    }

    $cache[$yearCode] = populationStatsFinalizeOptions($options);
    if (!empty($cache[$yearCode])) {
        $encoded = json_encode($cache[$yearCode], JSON_UNESCAPED_UNICODE);
        if (is_string($encoded)) {
            $tmp = $jsonCachePath . '.tmp.' . getmypid();
            if (@file_put_contents($tmp, $encoded, LOCK_EX) !== false) {
                @rename($tmp, $jsonCachePath);
            }
        }
    }
    return $cache[$yearCode];
}

function populationStatsGetAreaHierarchy($yearCode = null) {
    static $cache = [];

    $yearCode = str_pad((string)($yearCode ?: populationStatsGetLatestAnnualYearCode(populationStatsGetAnnualAvailability())), 2, '0', STR_PAD_LEFT);
    if (isset($cache[$yearCode])) {
        return $cache[$yearCode];
    }

    $path = populationStatsGetAnnualDatasetPath($yearCode, 'village');
    $sourceMtime = (int)@filemtime($path);
    $jsonCachePath = populationStatsCachePath('population-area-hierarchy-' . $yearCode, 'json');
    if (is_file($jsonCachePath) && (int)@filemtime($jsonCachePath) >= $sourceMtime && filesize($jsonCachePath) > 20) {
        $decoded = json_decode((string)@file_get_contents($jsonCachePath), true);
        if (is_array($decoded) && isset($decoded['provinces'], $decoded['districts'], $decoded['subdistricts'])) {
            $cache[$yearCode] = $decoded;
            return $cache[$yearCode];
        }
    }

    $handle = fopen($path, 'rb');
    if (!$handle) {
        throw new RuntimeException('ไม่สามารถอ่านโครงสร้างพื้นที่สำหรับตัวกรองได้');
    }

    $hierarchy = [
        'provinces' => [],
        'districts' => [],
        'subdistricts' => [],
    ];

    while (($line = fgets($handle)) !== false) {
        $row = populationStatsParseAnnualLine($line);
        if (!$row || !in_array($row['level'], ['district', 'subdistrict', 'village'], true)) {
            continue;
        }

        $provinceCode = $row['province_code'] ?? '';
        $districtCode = $row['district_code'] ?? '';
        $subdistrictCode = $row['subdistrict_code'] ?? '';

        if ($provinceCode !== '' && !isset($hierarchy['provinces'][$provinceCode])) {
            $hierarchy['provinces'][$provinceCode] = $row['province_name'];
        }

        if ($districtCode !== '' && $provinceCode !== '') {
            if (!isset($hierarchy['districts'][$provinceCode])) {
                $hierarchy['districts'][$provinceCode] = [];
            }

            if (!isset($hierarchy['districts'][$provinceCode][$districtCode])) {
                $hierarchy['districts'][$provinceCode][$districtCode] = $row['district_name'];
            }
        }

        if ($subdistrictCode !== '' && $districtCode !== '') {
            if (!isset($hierarchy['subdistricts'][$districtCode])) {
                $hierarchy['subdistricts'][$districtCode] = [];
            }

            if (!isset($hierarchy['subdistricts'][$districtCode][$subdistrictCode])) {
                $hierarchy['subdistricts'][$districtCode][$subdistrictCode] = $row['subdistrict_name'];
            }
        }
    }

    fclose($handle);

    $hierarchy['provinces'] = populationStatsFinalizeOptions($hierarchy['provinces']);
    foreach ($hierarchy['districts'] as $provinceCode => $districts) {
        $hierarchy['districts'][$provinceCode] = populationStatsFinalizeOptions($districts);
    }
    foreach ($hierarchy['subdistricts'] as $districtCode => $subdistricts) {
        $hierarchy['subdistricts'][$districtCode] = populationStatsFinalizeOptions($subdistricts);
    }

    $cache[$yearCode] = $hierarchy;
    if (!empty($hierarchy['provinces'])) {
        $encoded = json_encode($hierarchy, JSON_UNESCAPED_UNICODE);
        if (is_string($encoded)) {
            $tmp = $jsonCachePath . '.tmp.' . getmypid();
            if (@file_put_contents($tmp, $encoded, LOCK_EX) !== false) {
                @rename($tmp, $jsonCachePath);
            }
        }
    }
    return $cache[$yearCode];
}

function populationStatsEmptyQueryResult($page, $perPage, array $provinceOptions = []) {
    return [
        'rows' => [],
        'summary' => ['male' => 0, 'female' => 0, 'total' => 0, 'rows' => 0],
        'age_summary' => [
            '0_14' => ['label' => '0-14', 'male' => 0, 'female' => 0, 'total' => 0],
            '15_24' => ['label' => '15-24', 'male' => 0, 'female' => 0, 'total' => 0],
            '25_59' => ['label' => '25-59', 'male' => 0, 'female' => 0, 'total' => 0],
            '60_plus' => ['label' => '60+', 'male' => 0, 'female' => 0, 'total' => 0],
        ],
        'options' => [
            'provinces' => populationStatsFinalizeOptions($provinceOptions),
            'districts' => [],
            'subdistricts' => [],
        ],
        'pagination' => [
            'page' => max(1, (int)$page),
            'per_page' => max(1, (int)$perPage),
            'total_rows' => 0,
            'total_pages' => 0,
        ],
    ];
}

function populationStatsQueryAnnual(array $params) {
    $yearCode = str_pad((string)($params['year_code'] ?? ''), 2, '0', STR_PAD_LEFT);
    $level = $params['level'] ?? 'province';
    $filters = $params['filters'] ?? [];
    $page = max(1, (int)($params['page'] ?? 1));
    $perPage = max(10, min(100, (int)($params['per_page'] ?? 50)));
    $startIndex = ($page - 1) * $perPage;
    $endIndex = $startIndex + $perPage;

    $path = populationStatsGetAnnualDatasetPath($yearCode, $level);
    $handle = fopen($path, 'rb');
    if (!$handle) {
        throw new RuntimeException('ไม่สามารถอ่านไฟล์ข้อมูลประชากรที่ดาวน์โหลดมาได้');
    }

    $rows = [];
    $rowIndex = 0;
    $summary = ['male' => 0, 'female' => 0, 'total' => 0, 'rows' => 0];
    $provinceOptions = populationStatsGetProvinceOptions($yearCode);
    $districtOptions = [];
    $subdistrictOptions = [];

    while (($line = fgets($handle)) !== false) {
        $row = populationStatsParseAnnualLine($line);
        if (!$row || $row['level'] !== $level) {
            continue;
        }

        $selectedProvinceCode = populationStatsCleanCode($filters['province_code'] ?? '');
        $selectedDistrictCode = populationStatsCleanCode($filters['district_code'] ?? '');

        if ($selectedProvinceCode === '' || $row['province_code'] === $selectedProvinceCode) {
            if (!populationStatsIsEmptyCode($row['district_code'])) {
                $districtOptions[$row['district_code']] = $row['district_name'];
            }

            if (($selectedDistrictCode === '' || $row['district_code'] === $selectedDistrictCode) && !populationStatsIsEmptyCode($row['subdistrict_code'])) {
                $subdistrictOptions[$row['subdistrict_code']] = $row['subdistrict_name'];
            }
        }

        if (!populationStatsRowMatchesFilters($row, $filters)) {
            continue;
        }

        $summary['male'] += $row['male'];
        $summary['female'] += $row['female'];
        $summary['total'] += $row['total'];
        $summary['rows']++;

        if ($rowIndex >= $startIndex && $rowIndex < $endIndex) {
            $rows[] = $row;
        }

        $rowIndex++;
    }

    fclose($handle);

    return [
        'rows' => $rows,
        'summary' => $summary,
        'age_summary' => populationStatsEmptyQueryResult($page, $perPage)['age_summary'],
        'options' => [
            'provinces' => $provinceOptions,
            'districts' => populationStatsFinalizeOptions($districtOptions),
            'subdistricts' => populationStatsFinalizeOptions($subdistrictOptions),
        ],
        'pagination' => [
            'page' => $page,
            'per_page' => $perPage,
            'total_rows' => $summary['rows'],
            'total_pages' => $summary['rows'] > 0 ? (int)ceil($summary['rows'] / $perPage) : 0,
        ],
    ];
}

function populationStatsQueryAge(array $params) {
    $yearCode = str_pad((string)($params['year_code'] ?? ''), 2, '0', STR_PAD_LEFT);
    $monthCode = str_pad((string)($params['month_code'] ?? ''), 2, '0', STR_PAD_LEFT);
    $level = $params['level'] ?? 'province';
    $filters = $params['filters'] ?? [];
    $page = max(1, (int)($params['page'] ?? 1));
    $perPage = max(10, min(100, (int)($params['per_page'] ?? 30)));
    $startIndex = ($page - 1) * $perPage;
    $endIndex = $startIndex + $perPage;
    $selectedProvinceCode = populationStatsCleanCode($filters['province_code'] ?? '');

    $provinceOptions = populationStatsGetProvinceOptions();

    if ($level === 'village' && $selectedProvinceCode === '') {
        return populationStatsEmptyQueryResult($page, $perPage, $provinceOptions);
    }

    $path = populationStatsGetAgeDatasetPath($yearCode, $monthCode, $level, $selectedProvinceCode);
    $html = file_get_contents($path) ?: '';

    $rows = [];
    $rowIndex = 0;
    $summary = ['male' => 0, 'female' => 0, 'total' => 0, 'rows' => 0];
    $ageSummary = populationStatsEmptyQueryResult($page, $perPage)['age_summary'];
    $districtOptions = [];
    $subdistrictOptions = [];
    $offset = 0;

    while (preg_match('#<tr[^>]*>(.*?)</tr>#si', $html, $match, PREG_OFFSET_CAPTURE, $offset)) {
        $rowHtml = $match[1][0];
        $offset = $match[0][1] + strlen($match[0][0]);
        $cells = populationStatsExtractHtmlCells($rowHtml);
        $row = populationStatsBuildAgeRow($cells);

        if (!$row || $row['level'] !== $level) {
            continue;
        }

        $selectedDistrictCode = populationStatsCleanCode($filters['district_code'] ?? '');

        if ($selectedProvinceCode === '' || $row['province_code'] === $selectedProvinceCode) {
            if (!populationStatsIsEmptyCode($row['district_code'])) {
                $districtOptions[$row['district_code']] = $row['district_name'];
            }

            if (($selectedDistrictCode === '' || $row['district_code'] === $selectedDistrictCode) && !populationStatsIsEmptyCode($row['subdistrict_code'])) {
                $subdistrictOptions[$row['subdistrict_code']] = $row['subdistrict_name'];
            }
        }

        if (!populationStatsRowMatchesFilters($row, $filters)) {
            continue;
        }

        $summary['male'] += $row['male'];
        $summary['female'] += $row['female'];
        $summary['total'] += $row['total'];
        $summary['rows']++;

        foreach ($ageSummary as $groupKey => $group) {
            $ageSummary[$groupKey]['male'] += $row['age_summary'][$groupKey]['male'] ?? 0;
            $ageSummary[$groupKey]['female'] += $row['age_summary'][$groupKey]['female'] ?? 0;
            $ageSummary[$groupKey]['total'] += $row['age_summary'][$groupKey]['total'] ?? 0;
        }

        if ($rowIndex >= $startIndex && $rowIndex < $endIndex) {
            $rows[] = $row;
        }

        $rowIndex++;
    }

    return [
        'rows' => $rows,
        'summary' => $summary,
        'age_summary' => $ageSummary,
        'options' => [
            'provinces' => populationStatsFinalizeOptions($provinceOptions),
            'districts' => populationStatsFinalizeOptions($districtOptions),
            'subdistricts' => populationStatsFinalizeOptions($subdistrictOptions),
        ],
        'pagination' => [
            'page' => $page,
            'per_page' => $perPage,
            'total_rows' => $summary['rows'],
            'total_pages' => $summary['rows'] > 0 ? (int)ceil($summary['rows'] / $perPage) : 0,
        ],
    ];
}
