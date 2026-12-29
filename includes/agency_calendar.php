<?php
declare(strict_types=1);

/**
 * Custom Self-Hosted Agency Calendar
 * - 4 Learning Categories
 * - Automatic Thai Government Public Holidays (ICS + 7-day cache + fallback)
 * - Continuous Multi-Day Spanning Event Bars
 * - Frontend Teacher Add/Edit/Delete unlocked by School Code (รหัสสถานศึกษา)
 * - Backend-only JSON Import/Export (admin/calendar.php)
 */

const AGENCY_CALENDAR_DEFAULT_SCHOOL_CODE = '1214120000';
const AGENCY_CALENDAR_THAI_HOLIDAY_ICS = 'https://calendar.google.com/calendar/ical/th.th%23holiday%40group.v.calendar.google.com/public/basic.ics';

function agencyCalendarCategories(): array {
    return [
        'qualification' => [
            'key'    => 'qualification',
            'label'  => 'การเรียนรู้เพื่อคุณวุฒิ',
            'short'  => 'เพื่อคุณวุฒิ',
            'color'  => '#2563eb',
            'bg'     => '#eff6ff',
            'border' => '#bfdbfe',
            'text'   => '#1d4ed8',
            'icon'   => 'graduation-cap',
        ],
        'self_development' => [
            'key'    => 'self_development',
            'label'  => 'การเรียนรู้เพื่อการพัฒนาตนเอง',
            'short'  => 'พัฒนาตนเอง',
            'color'  => '#059669',
            'bg'     => '#ecfdf5',
            'border' => '#a7f3d0',
            'text'   => '#047857',
            'icon'   => 'sparkles',
        ],
        'lifelong' => [
            'key'    => 'lifelong',
            'label'  => 'การเรียนรู้ตลอดชีวิต',
            'short'  => 'ตลอดชีวิต',
            'color'  => '#7c3aed',
            'bg'     => '#f5f3ff',
            'border' => '#ddd6fe',
            'text'   => '#6d28d9',
            'icon'   => 'book-open',
        ],
        'other' => [
            'key'    => 'other',
            'label'  => 'อื่นๆ',
            'short'  => 'อื่นๆ',
            'color'  => '#d97706',
            'bg'     => '#fffbeb',
            'border' => '#fde68a',
            'text'   => '#b45309',
            'icon'   => 'calendar-clock',
        ],
    ];
}

function ensureAgencyCalendarTable(PDO $db): void {
    static $ready = false;
    if ($ready) {
        return;
    }

    if (!function_exists('cmsTableExists') || !cmsTableExists($db, 'agency_calendar_events')) {
        $db->exec("CREATE TABLE IF NOT EXISTS agency_calendar_events (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            category VARCHAR(40) NOT NULL DEFAULT 'other',
            start_date DATE NOT NULL,
            end_date DATE NOT NULL,
            start_time VARCHAR(10) NOT NULL DEFAULT '',
            end_time VARCHAR(10) NOT NULL DEFAULT '',
            location VARCHAR(255) NOT NULL DEFAULT '',
            description TEXT NULL,
            url VARCHAR(1000) NOT NULL DEFAULT '',
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            KEY idx_dates (start_date, end_date),
            KEY idx_category_active (category, is_active)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    try {
        // Initialize default school code once if missing
        $hasCode = $db->query("SELECT setting_value FROM settings WHERE setting_key = 'calendar_school_code'")->fetchColumn();
        if ($hasCode === false) {
            $insCode = $db->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('calendar_school_code', ?)");
            $insCode->execute([AGENCY_CALENDAR_DEFAULT_SCHOOL_CODE]);
        }

        $seeded = $db->query("SELECT setting_value FROM settings WHERE setting_key = 'agency_calendar_seeded'")->fetchColumn();
        if ($seeded !== '1') {
            $count = (int)$db->query('SELECT COUNT(*) FROM agency_calendar_events')->fetchColumn();
            if ($count === 0) {
                $stmt = $db->prepare(
                    'INSERT INTO agency_calendar_events (title, category, start_date, end_date, start_time, end_time, location, description, url, is_active)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)'
                );
                $seedEvents = [
                    [
                        'โครงการพัฒนาผู้เรียน',
                        'qualification',
                        '2026-12-21',
                        '2026-12-21',
                        '08:30',
                        '16:30',
                        'สกร.ระดับอำเภอเสนา',
                        'กิจกรรมพัฒนาคุณภาพผู้เรียนหลักสูตรการศึกษานอกระบบระดับการศึกษาขั้นพื้นฐาน',
                        '',
                    ],
                    [
                        'โครงการศึกษาดูงานราชบุรี',
                        'self_development',
                        '2026-12-22',
                        '2026-12-23',
                        '07:00',
                        '17:00',
                        'จังหวัดราชบุรี',
                        'ศึกษาดูงานแลกเปลี่ยนเรียนรู้และพัฒนาทักษะการจัดการเรียนรู้เพื่อการพัฒนาตนเองและอาชีพ',
                        '',
                    ],
                    [
                        'กิจกรรมห้องสมุดเคลื่อนที่และส่งเสริมการอ่านชุมชน',
                        'lifelong',
                        '2026-12-18',
                        '2026-12-18',
                        '09:00',
                        '15:00',
                        'ห้องสมุดประชาชนเฉลิมราชกุมารี อำเภอเสนา',
                        'บริการหนังสือ สื่อการเรียนรู้ และกิจกรรมส่งเสริมการอ่านเพื่อการเรียนรู้ตลอดชีวิตสำหรับประชาชนทุกช่วงวัย',
                        '',
                    ],
                    [
                        'ประชุมบุคลากรและวางแผนปฏิบัติงานประจำเดือน',
                        'other',
                        '2026-12-25',
                        '2026-12-25',
                        '09:30',
                        '12:00',
                        'ห้องประชุม สกร.ระดับอำเภอเสนา',
                        'ติดตามผลการดำเนินงานประจำเดือนและวางแผนกิจกรรมประจำเดือนถัดไป',
                        '',
                    ],
                ];
                foreach ($seedEvents as $ev) {
                    $stmt->execute($ev);
                }
            }
            $db->exec(
                "INSERT INTO settings (setting_key, setting_value) VALUES ('agency_calendar_seeded', '1')
                 ON DUPLICATE KEY UPDATE setting_value = '1'"
            );
        }
    } catch (Throwable $e) {
        error_log('Agency calendar seed skipped: ' . $e->getMessage());
    }

    $ready = true;
}

/* ==========================================================================
   School Code Authentication for Frontend Teacher Editing
   ========================================================================== */

function agencyCalendarGetSchoolCode(PDO $db): string {
    ensureAgencyCalendarTable($db);
    try {
        $val = $db->query("SELECT setting_value FROM settings WHERE setting_key = 'calendar_school_code'")->fetchColumn();
        if (is_string($val)) {
            return trim($val);
        }
    } catch (Throwable $e) {
        // Fallback below
    }
    return AGENCY_CALENDAR_DEFAULT_SCHOOL_CODE;
}

function agencyCalendarSaveSchoolCode(PDO $db, string $code): void {
    ensureAgencyCalendarTable($db);
    $clean = trim($code);
    $stmt = $db->prepare(
        "INSERT INTO settings (setting_key, setting_value) VALUES ('calendar_school_code', ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)"
    );
    $stmt->execute([$clean]);
}

function agencyCalendarTeacherUnlocked(): bool {
    if (function_exists('isLoggedIn') && isLoggedIn()) {
        return true;
    }
    return !empty($_SESSION['sena_cal_teacher_unlocked']);
}

function agencyCalendarVerifySchoolCode(PDO $db, string $input): array {
    $expected = agencyCalendarGetSchoolCode($db);
    if ($expected === '') {
        return ['ok' => false, 'message' => 'ผู้ดูแลระบบยังไม่ได้เปิดใช้งานการแก้ไขด้วยรหัสสถานศึกษา'];
    }

    require_once __DIR__ . '/sena_operations.php';
    $now = time();
    $lockUntil = (int)($_SESSION['sena_cal_code_lock_until'] ?? 0);
    if ($lockUntil > $now) {
        $waitMin = max(1, (int)ceil(($lockUntil - $now) / 60));
        return ['ok' => false, 'rate_limited' => true, 'message' => "กรอกรหัสสถานศึกษาผิดเกินกำหนด กรุณารออีกประมาณ {$waitMin} นาที"];
    }

    $entered = trim($input);
    if ($entered === '') {
        return ['ok' => false, 'message' => 'กรุณากรอกรหัสสถานศึกษา'];
    }

    // Persistent IP-based rate limit (survives cleared cookies / multi-worker)
    $useDbRate = senaOperationsReady($db);
    if ($useDbRate && !senaRateAllowed($db, 'cal_school_code_try', 12, 300)) {
        return ['ok' => false, 'rate_limited' => true, 'message' => 'กรอกรหัสสถานศึกษาหลายครั้งเกินกำหนด กรุณารอ 5 นาทีแล้วลองใหม่อีกครั้ง'];
    }

    if (hash_equals($expected, $entered)) {
        $_SESSION['sena_cal_teacher_unlocked'] = true;
        $_SESSION['sena_cal_code_fails'] = 0;
        $_SESSION['sena_cal_code_lock_until'] = 0;
        return ['ok' => true, 'unlocked' => true, 'message' => 'ยืนยันรหัสสถานศึกษาเรียบร้อย พร้อมเพิ่มและแก้ไขกิจกรรมได้ทันที'];
    }

    if ($useDbRate && !senaRateAllowed($db, 'cal_school_code_fail', 8, 300)) {
        $_SESSION['sena_cal_code_lock_until'] = $now + 300;
        return ['ok' => false, 'rate_limited' => true, 'message' => 'รหัสสถานศึกษาไม่ถูกต้องหลายครั้ง กรุณารอ 5 นาทีแล้วลองใหม่อีกครั้ง'];
    }

    $fails = (int)($_SESSION['sena_cal_code_fails'] ?? 0) + 1;
    $_SESSION['sena_cal_code_fails'] = $fails;
    if ($fails >= 5) {
        $_SESSION['sena_cal_code_lock_until'] = $now + 300;
        $_SESSION['sena_cal_code_fails'] = 0;
        return ['ok' => false, 'rate_limited' => true, 'message' => 'รหัสสถานศึกษาไม่ถูกต้องหลายครั้ง กรุณารอ 5 นาทีแล้วลองใหม่อีกครั้ง'];
    }

    return ['ok' => false, 'message' => 'รหัสสถานศึกษาไม่ถูกต้อง กรุณาตรวจสอบอีกครั้ง'];
}

function agencyCalendarLockTeacher(): void {
    unset($_SESSION['sena_cal_teacher_unlocked']);
}

/* ==========================================================================
   Automatic Thai Government Public Holidays (ICS + Local Cache + Fallback)
   ========================================================================== */

function agencyCalendarFallbackThaiHolidays(): array {
    // Built-in official Thai government holidays fallback (2025–2027) in case outbound network is blocked
    return [
        // 2025 (พ.ศ. 2568)
        '2025-01-01' => 'วันขึ้นปีใหม่',
        '2025-02-12' => 'วันมาฆบูชา',
        '2025-04-06' => 'วันพระบาทสมเด็จพระพุทธยอดฟ้าจุฬาโลกมหาราช และวันที่ระลึกมหาจักรีบรมราชวงศ์',
        '2025-04-07' => 'วันหยุดชดเชยวันจักรี',
        '2025-04-13' => 'วันสงกรานต์',
        '2025-04-14' => 'วันสงกรานต์',
        '2025-04-15' => 'วันสงกรานต์',
        '2025-04-16' => 'วันหยุดชดเชยวันสงกรานต์',
        '2025-05-04' => 'วันฉัตรมงคล',
        '2025-05-05' => 'วันหยุดชดเชยวันฉัตรมงคล',
        '2025-05-09' => 'วันพระราชพิธีพืชมงคลจรดพระนังคัลแรกนาขวัญ',
        '2025-05-11' => 'วันวิสาขบูชา',
        '2025-05-12' => 'วันหยุดชดเชยวันวิสาขบูชา',
        '2025-06-02' => 'วันหยุดราชการกรณีพิเศษ',
        '2025-06-03' => 'วันเฉลิมพระชนมพรรษาสมเด็จพระนางเจ้าฯ พระบรมราชินี',
        '2025-07-10' => 'วันอาสาฬหบูชา',
        '2025-07-11' => 'วันเข้าพรรษา',
        '2025-07-28' => 'วันเฉลิมพระชนมพรรษาพระบาทสมเด็จพระเจ้าอยู่หัว',
        '2025-08-11' => 'วันหยุดราชการกรณีพิเศษ',
        '2025-08-12' => 'วันเฉลิมพระชนมพรรษาสมเด็จพระบรมราชชนนีพันปีหลวง และวันแม่แห่งชาติ',
        '2025-10-13' => 'วันนวมินทรมหาราช',
        '2025-10-23' => 'วันปิยมหาราช',
        '2025-12-05' => 'วันคล้ายวันพระบรมราชสมภพ ร.9 วันชาติ และวันพ่อแห่งชาติ',
        '2025-12-10' => 'วันรัฐธรรมนูญ',
        '2025-12-31' => 'วันสิ้นปี',

        // 2026 (พ.ศ. 2569)
        '2026-01-01' => 'วันขึ้นปีใหม่',
        '2026-01-02' => 'วันหยุดราชการกรณีพิเศษ',
        '2026-03-03' => 'วันมาฆบูชา',
        '2026-04-06' => 'วันจักรี',
        '2026-04-13' => 'วันสงกรานต์',
        '2026-04-14' => 'วันสงกรานต์',
        '2026-04-15' => 'วันสงกรานต์',
        '2026-05-04' => 'วันฉัตรมงคล',
        '2026-05-13' => 'วันพืชมงคล',
        '2026-05-31' => 'วันวิสาขบูชา',
        '2026-06-01' => 'วันหยุดชดเชยวันวิสาขบูชา',
        '2026-06-03' => 'วันเฉลิมพระชนมพรรษาสมเด็จพระนางเจ้าฯ พระบรมราชินี',
        '2026-07-28' => 'วันเฉลิมพระชนมพรรษาพระบาทสมเด็จพระเจ้าอยู่หัว',
        '2026-07-29' => 'วันอาสาฬหบูชา',
        '2026-07-30' => 'วันเข้าพรรษา',
        '2026-08-12' => 'วันเฉลิมพระชนมพรรษาสมเด็จพระบรมราชชนนีพันปีหลวง และวันแม่แห่งชาติ',
        '2026-10-13' => 'วันนวมินทรมหาราช',
        '2026-10-23' => 'วันปิยมหาราช',
        '2026-12-05' => 'วันคล้ายวันพระบรมราชสมภพ ร.9 วันชาติ และวันพ่อแห่งชาติ',
        '2026-12-07' => 'วันหยุดชดเชยวันพ่อแห่งชาติ',
        '2026-12-10' => 'วันรัฐธรรมนูญ',
        '2026-12-31' => 'วันสิ้นปี',

        // 2027 (พ.ศ. 2570)
        '2027-01-01' => 'วันขึ้นปีใหม่',
        '2027-02-21' => 'วันมาฆบูชา',
        '2027-02-22' => 'วันหยุดชดเชยวันมาฆบูชา',
        '2027-04-06' => 'วันจักรี',
        '2027-04-13' => 'วันสงกรานต์',
        '2027-04-14' => 'วันสงกรานต์',
        '2027-04-15' => 'วันสงกรานต์',
        '2027-05-04' => 'วันฉัตรมงคล',
        '2027-05-20' => 'วันวิสาขบูชา',
        '2027-06-03' => 'วันเฉลิมพระชนมพรรษาสมเด็จพระนางเจ้าฯ พระบรมราชินี',
        '2027-07-18' => 'วันอาสาฬหบูชา',
        '2027-07-19' => 'วันเข้าพรรษา',
        '2027-07-20' => 'วันหยุดชดเชยวันอาสาฬหบูชา',
        '2027-07-28' => 'วันเฉลิมพระชนมพรรษาพระบาทสมเด็จพระเจ้าอยู่หัว',
        '2027-08-12' => 'วันเฉลิมพระชนมพรรษาสมเด็จพระบรมราชชนนีพันปีหลวง และวันแม่แห่งชาติ',
        '2027-10-13' => 'วันนวมินทรมหาราช',
        '2027-10-23' => 'วันปิยมหาราช',
        '2027-10-25' => 'วันหยุดชดเชยวันปิยมหาราช',
        '2027-12-05' => 'วันคล้ายวันพระบรมราชสมภพ ร.9 วันชาติ และวันพ่อแห่งชาติ',
        '2027-12-06' => 'วันหยุดชดเชยวันพ่อแห่งชาติ',
        '2027-12-10' => 'วันรัฐธรรมนูญ',
        '2027-12-31' => 'วันสิ้นปี',
    ];
}

function agencyCalendarCleanHolidayName(string $raw): string {
    $name = str_replace(['\\,', '\\;', '\\n', '\\N'], [',', ';', ' ', ' '], trim($raw));
    $name = preg_replace('/[\x{200B}-\x{200D}\x{FEFF}]/u', '', $name) ?? $name;
    $name = preg_replace('/\s+/u', ' ', trim($name)) ?? trim($name);

    $fixes = [
        'วันขื้นปีใหม่' => 'วันขึ้นปีใหม่',
        'พระบรมศพพระบรมศพ' => 'พระบรมศพ',
        'วันหยุดราชการธันวาคม' => 'วันหยุดราชการกรณีพิเศษ',
    ];
    $name = strtr($name, $fixes);
    if ($name === 'นักขัตฤกษ์') {
        $name = 'วันหยุดราชการกรณีพิเศษ';
    }
    return $name;
}

function agencyCalendarFetchThaiHolidayMap(bool $forceRefresh = false): array {
    static $memo = null;
    if ($memo !== null && !$forceRefresh) {
        return $memo;
    }

    $cacheDir = dirname(__DIR__) . '/cache';
    $cacheFile = $cacheDir . '/thai_holidays_ics.json';
    $ttl = 7 * 86400; // Refresh automatically every 7 days

    if (!$forceRefresh && is_file($cacheFile) && (time() - (int)filemtime($cacheFile)) < $ttl) {
        $cached = json_decode((string)@file_get_contents($cacheFile), true);
        if (is_array($cached) && !empty($cached['holidays']) && is_array($cached['holidays'])) {
            $memo = $cached['holidays'];
            return $memo;
        }
    }

    $ics = '';
    if (function_exists('curl_init')) {
        $ch = curl_init(AGENCY_CALENDAR_THAI_HOLIDAY_ICS);
        if ($ch !== false) {
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_CONNECTTIMEOUT => 3,
                CURLOPT_TIMEOUT        => 5,
                CURLOPT_USERAGENT      => 'SenaCalendar/1.0',
            ]);
            $body = curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if (is_string($body) && $code >= 200 && $code < 300) {
                $ics = $body;
            }
        }
    }
    if ($ics === '') {
        $ctx = stream_context_create(['http' => ['timeout' => 4, 'user_agent' => 'SenaCalendar/1.0']]);
        $body = @file_get_contents(AGENCY_CALENDAR_THAI_HOLIDAY_ICS, false, $ctx);
        if (is_string($body)) {
            $ics = $body;
        }
    }

    $holidays = [];
    if ($ics !== '' && str_contains($ics, 'BEGIN:VEVENT')) {
        $unfolded = preg_replace("/\r?\n[ \t]/", '', $ics) ?? $ics;
        preg_match_all('/BEGIN:VEVENT(.*?)END:VEVENT/s', $unfolded, $matches);
        $asanhaDates = [];

        foreach ($matches[1] as $block) {
            if (!preg_match('/DTSTART;VALUE=DATE:(\d{4})(\d{2})(\d{2})/', $block, $d)) {
                continue;
            }
            if (!preg_match('/SUMMARY(?:;[^:]*)?:(.+)/', $block, $s)) {
                continue;
            }
            $desc = preg_match('/DESCRIPTION(?:;[^:]*)?:(.+)/', $block, $ds) ? trim($ds[1]) : '';
            if (
                stripos($desc, 'Public holiday') === false
                && !str_contains($desc, 'วันหยุดนักขัตฤกษ์')
                && !str_contains($desc, 'วันหยุดราชการ')
            ) {
                continue;
            }

            $date = "{$d[1]}-{$d[2]}-{$d[3]}";
            $name = agencyCalendarCleanHolidayName($s[1]);
            if ($name === '') {
                continue;
            }
            // Exclude Labor Day (private sector / banks only; not a government civil service holiday)
            if (str_contains($name, 'วันแรงงาน')) {
                continue;
            }

            $holidays[$date] = $name;
            if (str_contains($name, 'อาสาฬหบูชา') && !str_contains($name, 'ชดเชย')) {
                $asanhaDates[] = $date;
            }
        }

        // Automatically derive วันเข้าพรรษา (Buddhist Lent = Asanha Bucha + 1 day, official Thai government holiday)
        foreach ($asanhaDates as $asanhaIso) {
            $ts = strtotime($asanhaIso . ' +1 day');
            if ($ts === false) {
                continue;
            }
            $khaoIso = date('Y-m-d', $ts);
            if (!isset($holidays[$khaoIso])) {
                $holidays[$khaoIso] = 'วันเข้าพรรษา';
            }
            // If วันเข้าพรรษา falls on Sat/Sun, ensure the next weekday has a substitution holiday
            $dow = (int)date('N', $ts); // 6=Sat, 7=Sun
            if ($dow >= 6) {
                $subTs = strtotime($khaoIso . ' +' . (8 - $dow) . ' days');
                while ($subTs !== false && isset($holidays[date('Y-m-d', $subTs)])) {
                    $subTs = strtotime('+1 day', $subTs);
                }
                if ($subTs !== false) {
                    $subIso = date('Y-m-d', $subTs);
                    if ((int)date('N', $subTs) <= 5 && !isset($holidays[$subIso])) {
                        $holidays[$subIso] = 'วันหยุดชดเชยวันเข้าพรรษา';
                    }
                }
            }
        }

        if (!empty($holidays)) {
            ksort($holidays);
            if (!is_dir($cacheDir)) {
                @mkdir($cacheDir, 0755, true);
            }
            @file_put_contents(
                $cacheFile,
                json_encode(['updated_at' => date('c'), 'holidays' => $holidays], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            );
        }
    }

    if (empty($holidays)) {
        // Fallback to stale cache first, then built-in fallback table
        if (is_file($cacheFile)) {
            $stale = json_decode((string)@file_get_contents($cacheFile), true);
            if (is_array($stale) && !empty($stale['holidays'])) {
                $holidays = $stale['holidays'];
            }
        }
        if (empty($holidays)) {
            $holidays = agencyCalendarFallbackThaiHolidays();
        }
    }

    $memo = $holidays;
    return $memo;
}

function agencyCalendarGetMonthHolidays(string $monthYm): array {
    if (!preg_match('/^(\d{4})-(\d{2})$/', $monthYm, $m)) {
        return [];
    }
    $year  = (int)$m[1];
    $month = (int)$m[2];
    if ($month < 1 || $month > 12) {
        return [];
    }

    $firstDay = sprintf('%04d-%02d-01', $year, $month);
    $lastDay  = date('Y-m-t', strtotime($firstDay));
    // Include padding days from prev/next week visible on the calendar grid (+/- 7 days)
    $rangeStart = date('Y-m-d', strtotime($firstDay . ' -7 days'));
    $rangeEnd   = date('Y-m-d', strtotime($lastDay . ' +7 days'));

    $map = agencyCalendarFetchThaiHolidayMap();
    $filtered = [];
    foreach ($map as $date => $title) {
        if ($date >= $rangeStart && $date <= $rangeEnd) {
            $filtered[$date] = $title;
        }
    }
    ksort($filtered);

    // Group consecutive days with identical holiday titles (e.g. วันสงกรานต์ 13–15 เม.ย.) into continuous spans
    $spans = [];
    $current = null;
    foreach ($filtered as $date => $title) {
        if (
            $current !== null
            && $current['title'] === $title
            && date('Y-m-d', strtotime($current['end_date'] . ' +1 day')) === $date
        ) {
            $current['end_date'] = $date;
            $current['dates'][] = $date;
            continue;
        }
        if ($current !== null) {
            $spans[] = $current;
        }
        $current = [
            'id'             => 'holiday-' . $date,
            'title'          => $title,
            'category'       => 'holiday',
            'category_label' => 'วันหยุดราชการ',
            'start_date'     => $date,
            'end_date'       => $date,
            'dates'          => [$date],
            'start_time'     => '',
            'end_time'       => '',
            'location'       => 'วันหยุดราชการประจำปี (อัปเดตอัตโนมัติ)',
            'description'    => $title,
            'url'            => '',
            'is_holiday'     => true,
        ];
    }
    if ($current !== null) {
        $spans[] = $current;
    }

    return $spans;
}

/* ==========================================================================
   Normalization, Querying, and JSON Import/Export Helpers
   ========================================================================== */

function agencyCalendarNormalizeCategory(string $raw): string {
    $clean = trim($raw);
    if ($clean === '') {
        return 'other';
    }
    $lower = mb_strtolower($clean, 'UTF-8');
    $categories = agencyCalendarCategories();
    if (isset($categories[$lower])) {
        return $lower;
    }

    $map = [
        '1' => 'qualification',
        'education' => 'qualification',
        'degree' => 'qualification',
        'basic' => 'qualification',
        'formal' => 'qualification',
        'การเรียนรู้เพื่อคุณวุฒิ' => 'qualification',
        'เพื่อคุณวุฒิ' => 'qualification',
        'คุณวุฒิ' => 'qualification',

        '2' => 'self_development',
        'self-development' => 'self_development',
        'self development' => 'self_development',
        'selfdev' => 'self_development',
        'development' => 'self_development',
        'career' => 'self_development',
        'การเรียนรู้เพื่อการพัฒนาตนเอง' => 'self_development',
        'เพื่อการพัฒนาตนเอง' => 'self_development',
        'พัฒนาตนเอง' => 'self_development',

        '3' => 'lifelong',
        'life-long' => 'lifelong',
        'life_long' => 'lifelong',
        'life long' => 'lifelong',
        'informal' => 'lifelong',
        'library' => 'lifelong',
        'การเรียนรู้ตลอดชีวิต' => 'lifelong',
        'ตลอดชีวิต' => 'lifelong',

        '4' => 'other',
        'others' => 'other',
        'general' => 'other',
        'misc' => 'other',
        'อื่นๆ' => 'other',
        'อื่น ๆ' => 'other',
        'อื่น' => 'other',
        'ทั่วไป' => 'other',
    ];
    if (isset($map[$lower])) {
        return $map[$lower];
    }

    if (str_contains($lower, 'คุณวุฒิ')) {
        return 'qualification';
    }
    if (str_contains($lower, 'พัฒนาตนเอง') || str_contains($lower, 'พัฒนาตน') || str_contains($lower, 'อาชีพ')) {
        return 'self_development';
    }
    if (str_contains($lower, 'ตลอดชีวิต') || str_contains($lower, 'อัธยาศัย') || str_contains($lower, 'ห้องสมุด')) {
        return 'lifelong';
    }

    return 'other';
}

function agencyCalendarNormalizeDate(string $raw): string {
    $value = trim($raw);
    if ($value === '') {
        return '';
    }

    if (preg_match('/^(\d{4})[-\/](\d{1,2})[-\/](\d{1,2})(?:[T\s].*)?$/', $value, $m)) {
        $year  = (int)$m[1];
        $month = (int)$m[2];
        $day   = (int)$m[3];
    } elseif (preg_match('/^(\d{1,2})[-\/](\d{1,2})[-\/](\d{4})$/', $value, $m)) {
        $day   = (int)$m[1];
        $month = (int)$m[2];
        $year  = (int)$m[3];
    } else {
        return '';
    }

    if ($year >= 2400 && $year <= 2700) {
        $year -= 543;
    }

    if ($year < 1970 || $year > 2150 || !checkdate($month, $day, $year)) {
        return '';
    }

    return sprintf('%04d-%02d-%02d', $year, $month, $day);
}

function agencyCalendarNormalizeTime(string $raw): string {
    $value = trim($raw);
    if ($value === '') {
        return '';
    }
    $value = preg_replace('/\s*น\.?$/u', '', $value) ?? $value;
    if (preg_match('/^(\d{1,2})[:.](\d{2})(?::\d{2})?$/', trim($value), $m)) {
        $h = (int)$m[1];
        $min = (int)$m[2];
        if ($h >= 0 && $h <= 23 && $min >= 0 && $min <= 59) {
            return sprintf('%02d:%02d', $h, $min);
        }
    }
    return '';
}

function agencyCalendarSafeUrl(string $raw): string {
    $url = trim($raw);
    if ($url === '') {
        return '';
    }
    if (preg_match('/^https?:\/\/[^\s<>"\']+$/i', $url)) {
        return $url;
    }
    if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
        return $url;
    }
    return '';
}

function agencyCalendarFormatEvent(array $row): array {
    $cats = agencyCalendarCategories();
    $catKey = isset($cats[$row['category'] ?? '']) ? (string)$row['category'] : 'other';
    $cat = $cats[$catKey];

    return [
        'id'             => (int)($row['id'] ?? 0),
        'title'          => (string)($row['title'] ?? ''),
        'category'       => $catKey,
        'category_label' => $cat['label'],
        'start_date'     => (string)($row['start_date'] ?? ''),
        'end_date'       => (string)($row['end_date'] ?? $row['start_date'] ?? ''),
        'start_time'     => (string)($row['start_time'] ?? ''),
        'end_time'       => (string)($row['end_time'] ?? ''),
        'location'       => (string)($row['location'] ?? ''),
        'description'    => (string)($row['description'] ?? ''),
        'url'            => agencyCalendarSafeUrl((string)($row['url'] ?? '')),
        'is_active'      => isset($row['is_active']) ? (int)$row['is_active'] : 1,
        'is_holiday'     => false,
    ];
}

function agencyCalendarGetEvents(PDO $db, ?string $monthYm = null, string $category = '', bool $onlyActive = true): array {
    ensureAgencyCalendarTable($db);

    $where = [];
    $params = [];

    if ($onlyActive) {
        $where[] = 'is_active = 1';
    }

    if ($monthYm !== null && preg_match('/^(\d{4})-(\d{2})$/', $monthYm, $m)) {
        $year  = (int)$m[1];
        $month = (int)$m[2];
        if ($month >= 1 && $month <= 12 && $year >= 1970 && $year <= 2150) {
            $firstDay = sprintf('%04d-%02d-01', $year, $month);
            $lastDay  = date('Y-m-t', strtotime($firstDay));
            // Include visible padding days from adjacent weeks so multi-day bars crossing month edges render seamlessly
            $rangeStart = date('Y-m-d', strtotime($firstDay . ' -7 days'));
            $rangeEnd   = date('Y-m-d', strtotime($lastDay . ' +7 days'));
            $where[] = 'start_date <= ? AND end_date >= ?';
            $params[] = $rangeEnd;
            $params[] = $rangeStart;
        }
    }

    $cats = agencyCalendarCategories();
    if ($category !== '' && isset($cats[$category])) {
        $where[] = 'category = ?';
        $params[] = $category;
    }

    $sql = 'SELECT id, title, category, start_date, end_date, start_time, end_time, location, description, url, is_active
            FROM agency_calendar_events';
    if (!empty($where)) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY start_date ASC, end_date DESC, start_time ASC, id ASC';

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    return array_map('agencyCalendarFormatEvent', $rows);
}

function agencyCalendarSaveSingleEvent(PDO $db, array $input): array {
    ensureAgencyCalendarTable($db);

    $id = (int)($input['id'] ?? 0);
    $title = mb_substr(trim((string)($input['title'] ?? '')), 0, 255, 'UTF-8');
    $category = agencyCalendarNormalizeCategory((string)($input['category'] ?? 'other'));
    $startDate = agencyCalendarNormalizeDate((string)($input['start_date'] ?? ''));
    $endRaw = trim((string)($input['end_date'] ?? ''));
    $endDate = $endRaw !== '' ? agencyCalendarNormalizeDate($endRaw) : $startDate;
    if ($endDate === '' || ($startDate !== '' && $endDate < $startDate)) {
        $endDate = $startDate;
    }
    $startTime = agencyCalendarNormalizeTime((string)($input['start_time'] ?? ''));
    $endTime = agencyCalendarNormalizeTime((string)($input['end_time'] ?? ''));
    $location = mb_substr(trim((string)($input['location'] ?? '')), 0, 255, 'UTF-8');
    $description = trim((string)($input['description'] ?? ''));
    $url = agencyCalendarSafeUrl((string)($input['url'] ?? ''));

    if ($title === '') {
        return ['ok' => false, 'message' => 'กรุณากรอกชื่อกิจกรรม'];
    }
    if ($startDate === '') {
        return ['ok' => false, 'message' => 'กรุณาระบุวันที่เริ่มต้นให้ถูกต้อง'];
    }

    if ($id > 0) {
        $stmt = $db->prepare(
            'UPDATE agency_calendar_events
             SET title=?, category=?, start_date=?, end_date=?, start_time=?, end_time=?, location=?, description=?, url=?
             WHERE id=?'
        );
        $stmt->execute([$title, $category, $startDate, $endDate, $startTime, $endTime, $location, $description, $url, $id]);
        $savedId = $id;
        $msg = 'แก้ไขกิจกรรมเรียบร้อยแล้ว';
    } else {
        $stmt = $db->prepare(
            'INSERT INTO agency_calendar_events (title, category, start_date, end_date, start_time, end_time, location, description, url, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)'
        );
        $stmt->execute([$title, $category, $startDate, $endDate, $startTime, $endTime, $location, $description, $url]);
        $savedId = (int)$db->lastInsertId();
        $msg = 'เพิ่มกิจกรรมลงปฏิทินเรียบร้อยแล้ว';
    }

    $rowStmt = $db->prepare('SELECT * FROM agency_calendar_events WHERE id = ?');
    $rowStmt->execute([$savedId]);
    $row = $rowStmt->fetch(PDO::FETCH_ASSOC) ?: [];

    return [
        'ok'      => true,
        'message' => $msg,
        'event'   => agencyCalendarFormatEvent($row),
    ];
}

function agencyCalendarExportPayload(PDO $db, ?string $monthYm = null, string $category = ''): array {
    $cats = [];
    foreach (agencyCalendarCategories() as $key => $meta) {
        $cats[$key] = $meta['label'];
    }
    $events = agencyCalendarGetEvents($db, $monthYm, $category, true);
    $cleanEvents = [];
    foreach ($events as $ev) {
        $cleanEvents[] = [
            'title'          => $ev['title'],
            'category'       => $ev['category'],
            'category_label' => $ev['category_label'],
            'start_date'     => $ev['start_date'],
            'end_date'       => $ev['end_date'],
            'start_time'     => $ev['start_time'],
            'end_time'       => $ev['end_time'],
            'location'       => $ev['location'],
            'description'    => $ev['description'],
            'url'            => $ev['url'],
        ];
    }

    return [
        'schema'      => 'sena-calendar/v1',
        'agency'      => 'ศูนย์ส่งเสริมการเรียนรู้ระดับอำเภอเสนา',
        'exported_at' => date('c'),
        'categories'  => $cats,
        'events'      => $cleanEvents,
    ];
}

function agencyCalendarSamplePayload(): array {
    $ym = date('Y-m');
    $cats = [];
    foreach (agencyCalendarCategories() as $key => $meta) {
        $cats[$key] = $meta['label'];
    }

    return [
        'schema'     => 'sena-calendar/v1',
        'agency'     => 'ศูนย์ส่งเสริมการเรียนรู้ระดับอำเภอเสนา',
        'note'       => 'สามารถระบุ category เป็นรหัสภาษาอังกฤษ (qualification, self_development, lifelong, other) หรือชื่อหมวดภาษาไทยก็ได้ และรองรับวันที่ทั้ง ค.ศ. (2026-12-21) และ พ.ศ. (2569-12-21)',
        'categories' => $cats,
        'events'     => [
            [
                'title'       => 'โครงการพัฒนาผู้เรียน',
                'category'    => 'qualification',
                'start_date'  => $ym . '-21',
                'end_date'    => $ym . '-21',
                'start_time'  => '08:30',
                'end_time'    => '16:30',
                'location'    => 'สกร.ระดับอำเภอเสนา',
                'description' => 'กิจกรรมพัฒนาคุณภาพผู้เรียนระดับการศึกษาขั้นพื้นฐาน',
                'url'         => '',
            ],
            [
                'title'       => 'โครงการศึกษาดูงานราชบุรี',
                'category'    => 'self_development',
                'start_date'  => $ym . '-22',
                'end_date'    => $ym . '-23',
                'start_time'  => '07:00',
                'end_time'    => '17:00',
                'location'    => 'จังหวัดราชบุรี',
                'description' => 'ส่งเสริมทักษะอาชีพและการพัฒนาตนเองของประชาชนในพื้นที่อำเภอเสนา',
                'url'         => '',
            ],
            [
                'title'       => 'กิจกรรมส่งเสริมการอ่านและห้องสมุดเคลื่อนที่',
                'category'    => 'lifelong',
                'start_date'  => $ym . '-18',
                'end_date'    => $ym . '-18',
                'start_time'  => '09:00',
                'end_time'    => '15:00',
                'location'    => 'ห้องสมุดประชาชนเฉลิมราชกุมารี อำเภอเสนา',
                'description' => 'นิทรรศการหนังสือและกิจกรรมเรียนรู้ตลอดชีวิตสำหรับทุกช่วงวัย',
                'url'         => '',
            ],
            [
                'title'       => 'ประชุมบุคลากรประจำเดือน สกร.ระดับอำเภอเสนา',
                'category'    => 'other',
                'start_date'  => $ym . '-25',
                'end_date'    => $ym . '-25',
                'start_time'  => '09:30',
                'end_time'    => '12:00',
                'location'    => 'ห้องประชุม สกร.ระดับอำเภอเสนา',
                'description' => 'วางแผนและติดตามผลการดำเนินงานประจำเดือน',
                'url'         => '',
            ],
        ],
    ];
}

function agencyCalendarPickField(array $item, array $keys): string {
    foreach ($keys as $key) {
        if (array_key_exists($key, $item) && (is_string($item[$key]) || is_numeric($item[$key]))) {
            $val = trim((string)$item[$key]);
            if ($val !== '') {
                return $val;
            }
        }
    }
    return '';
}

function agencyCalendarImportJson(PDO $db, string $jsonRaw, string $mode = 'merge'): array {
    ensureAgencyCalendarTable($db);

    $mode = ($mode === 'replace') ? 'replace' : 'merge';
    $cleanRaw = preg_replace('/^\xEF\xBB\xBF/', '', $jsonRaw) ?? $jsonRaw;
    $cleanRaw = trim($cleanRaw);
    if ($cleanRaw === '') {
        return ['ok' => false, 'message' => 'ไม่พบข้อมูล JSON สำหรับนำเข้า', 'imported' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => []];
    }
    if (strlen($cleanRaw) > 2 * 1024 * 1024) {
        return ['ok' => false, 'message' => 'ไฟล์ JSON มีขนาดใหญ่เกิน 2 MB', 'imported' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => []];
    }

    $decoded = json_decode($cleanRaw, true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
        return ['ok' => false, 'message' => 'รูปแบบ JSON ไม่ถูกต้อง: ' . json_last_error_msg(), 'imported' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => []];
    }

    $items = null;
    if (array_is_list($decoded)) {
        $items = $decoded;
    } elseif (isset($decoded['events']) && is_array($decoded['events'])) {
        $items = $decoded['events'];
    } elseif (isset($decoded['items']) && is_array($decoded['items'])) {
        $items = $decoded['items'];
    } elseif (isset($decoded['data']) && is_array($decoded['data'])) {
        $items = $decoded['data'];
    }

    if (!is_array($items)) {
        return ['ok' => false, 'message' => 'ไม่พบรายการกิจกรรม (events) ในไฟล์ JSON', 'imported' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => []];
    }
    if (count($items) > 2000) {
        return ['ok' => false, 'message' => 'รองรับการนำเข้าสูงสุด 2,000 รายการต่อครั้ง', 'imported' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => []];
    }

    $normalized = [];
    $errors = [];
    $skipped = 0;

    foreach ($items as $idx => $item) {
        $rowNo = $idx + 1;
        if (!is_array($item)) {
            $skipped++;
            $errors[] = "รายการที่ {$rowNo}: รูปแบบข้อมูลไม่ใช่อ็อบเจกต์";
            continue;
        }

        $title = agencyCalendarPickField($item, ['title', 'name', 'summary', 'subject', 'ชื่อกิจกรรม', 'กิจกรรม', 'เรื่อง']);
        if ($title === '') {
            $skipped++;
            $errors[] = "รายการที่ {$rowNo}: ไม่พบชื่อกิจกรรม (title)";
            continue;
        }
        $title = mb_substr($title, 0, 255, 'UTF-8');

        $startRaw = agencyCalendarPickField($item, ['start_date', 'date', 'start', 'startDate', 'วันที่', 'วันเริ่มต้น']);
        $startDate = agencyCalendarNormalizeDate($startRaw);
        if ($startDate === '') {
            $skipped++;
            $errors[] = "รายการที่ {$rowNo} ({$title}): วันที่เริ่มต้นไม่ถูกต้อง";
            continue;
        }

        $endRaw = agencyCalendarPickField($item, ['end_date', 'end', 'endDate', 'วันสิ้นสุด']);
        $endDate = $endRaw !== '' ? agencyCalendarNormalizeDate($endRaw) : $startDate;
        if ($endDate === '' || $endDate < $startDate) {
            $endDate = $startDate;
        }

        $catRaw = agencyCalendarPickField($item, ['category', 'category_label', 'type', 'group', 'หมวดหมู่', 'หมวด']);
        $category = agencyCalendarNormalizeCategory($catRaw);

        $startTime = agencyCalendarNormalizeTime(agencyCalendarPickField($item, ['start_time', 'time', 'startTime', 'เวลาเริ่ม', 'เวลา']));
        $endTime   = agencyCalendarNormalizeTime(agencyCalendarPickField($item, ['end_time', 'endTime', 'เวลาสิ้นสุด']));
        $location  = mb_substr(agencyCalendarPickField($item, ['location', 'place', 'venue', 'สถานที่']), 0, 255, 'UTF-8');
        $desc      = agencyCalendarPickField($item, ['description', 'detail', 'details', 'note', 'notes', 'รายละเอียด']);
        $url       = agencyCalendarSafeUrl(agencyCalendarPickField($item, ['url', 'link', 'ลิงก์']));

        $isActive = 1;
        if (array_key_exists('is_active', $item)) {
            $isActive = !empty($item['is_active']) ? 1 : 0;
        }

        $normalized[] = [
            'title'       => $title,
            'category'    => $category,
            'start_date'  => $startDate,
            'end_date'    => $endDate,
            'start_time'  => $startTime,
            'end_time'    => $endTime,
            'location'    => $location,
            'description' => $desc,
            'url'         => $url,
            'is_active'   => $isActive,
        ];
    }

    if (empty($normalized)) {
        return [
            'ok'       => false,
            'message'  => 'ไม่พบรายการกิจกรรมที่ถูกต้องสำหรับนำเข้า' . (!empty($errors) ? ' (' . $errors[0] . ')' : ''),
            'imported' => 0,
            'updated'  => 0,
            'skipped'  => $skipped,
            'errors'   => array_slice($errors, 0, 10),
        ];
    }

    $inserted = 0;
    $updated = 0;

    try {
        $db->beginTransaction();

        if ($mode === 'replace') {
            $db->exec('DELETE FROM agency_calendar_events');
        }

        $findStmt = $db->prepare(
            'SELECT id FROM agency_calendar_events WHERE title = ? AND start_date = ? AND end_date = ? LIMIT 1'
        );
        $insertStmt = $db->prepare(
            'INSERT INTO agency_calendar_events (title, category, start_date, end_date, start_time, end_time, location, description, url, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $updateStmt = $db->prepare(
            'UPDATE agency_calendar_events
             SET category = ?, start_time = ?, end_time = ?, location = ?, description = ?, url = ?, is_active = ?
             WHERE id = ?'
        );

        foreach ($normalized as $ev) {
            if ($mode === 'merge') {
                $findStmt->execute([$ev['title'], $ev['start_date'], $ev['end_date']]);
                $existingId = $findStmt->fetchColumn();
                if ($existingId) {
                    $updateStmt->execute([
                        $ev['category'],
                        $ev['start_time'],
                        $ev['end_time'],
                        $ev['location'],
                        $ev['description'],
                        $ev['url'],
                        $ev['is_active'],
                        (int)$existingId,
                    ]);
                    $updated++;
                    continue;
                }
            }

            $insertStmt->execute([
                $ev['title'],
                $ev['category'],
                $ev['start_date'],
                $ev['end_date'],
                $ev['start_time'],
                $ev['end_time'],
                $ev['location'],
                $ev['description'],
                $ev['url'],
                $ev['is_active'],
            ]);
            $inserted++;
        }

        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        return [
            'ok'       => false,
            'message'  => 'เกิดข้อผิดพลาดระหว่างบันทึกข้อมูลลงฐานข้อมูล',
            'imported' => 0,
            'updated'  => 0,
            'skipped'  => $skipped,
            'errors'   => [$e->getMessage()],
        ];
    }

    return [
        'ok'       => true,
        'message'  => "นำเข้าสำเร็จ เพิ่มใหม่ {$inserted} รายการ" . ($updated > 0 ? " อัปเดต {$updated} รายการ" : '') . ($skipped > 0 ? " (ข้าม {$skipped} รายการ)" : ''),
        'imported' => $inserted,
        'updated'  => $updated,
        'skipped'  => $skipped,
        'total'    => $inserted + $updated,
        'errors'   => array_slice($errors, 0, 10),
    ];
}

/* ==========================================================================
   Public Frontend Calendar Widget (No JSON Import Button; School-Code Teacher Edit)
   ========================================================================== */

function renderAgencyCalendarWidget(PDO $db, bool $fullPage = false, ?string $initialMonth = null): string {
    $GLOBALS['senaHasCalendarWidget'] = true;
    ensureAgencyCalendarTable($db);

    $monthYm = ($initialMonth !== null && preg_match('/^\d{4}-\d{2}$/', $initialMonth))
        ? $initialMonth
        : date('Y-m');
    $todayIso = date('Y-m-d');
    $categories = agencyCalendarCategories();
    $events = agencyCalendarGetEvents($db, $monthYm, '', true);
    $holidays = agencyCalendarGetMonthHolidays($monthYm);

    $isAdmin = function_exists('isLoggedIn') && isLoggedIn();
    $teacherUnlocked = agencyCalendarTeacherUnlocked();
    $hasSchoolCode = agencyCalendarGetSchoolCode($db) !== '';
    $csrfToken = function_exists('getCsrfToken') ? getCsrfToken() : '';

    $seedPayload = [
        'month'            => $monthYm,
        'today'            => $todayIso,
        'categories'       => $categories,
        'events'           => $events,
        'holidays'         => $holidays,
        'teacher_unlocked' => $teacherUnlocked,
        'is_admin'         => $isAdmin,
    ];
    $seedJson = json_encode(
        $seedPayload,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    );

    $apiUrl  = BASE_URL . '/calendar_api.php';
    $fullUrl = BASE_URL . '/calendar.php';
    $layoutClass = $fullPage ? ' is-fullpage' : ' is-embedded';

    ob_start();
    ?>
    <div
        class="sena-cal<?= $layoutClass ?>"
        data-sena-calendar
        data-api="<?= e($apiUrl) ?>"
        data-csrf="<?= e($csrfToken) ?>"
        data-teacher-unlocked="<?= $teacherUnlocked ? '1' : '0' ?>"
        data-is-admin="<?= $isAdmin ? '1' : '0' ?>"
        data-has-school-code="<?= $hasSchoolCode ? '1' : '0' ?>"
    >
        <!-- Top Navigation & Action Bar -->
        <div class="sena-cal-toolbar">
            <div class="sena-cal-nav">
                <button type="button" class="sena-cal-icon-btn" data-cal-prev aria-label="เดือนก่อนหน้า" title="เดือนก่อนหน้า">
                    <i data-lucide="chevron-left" aria-hidden="true"></i>
                </button>
                <div class="sena-cal-month-wrap">
                    <?php $calMonthHeadingTag = $fullPage ? 'h2' : 'h3'; ?>
                    <<?= $calMonthHeadingTag ?> class="sena-cal-month-label" data-cal-month-label>กำลังโหลด...</<?= $calMonthHeadingTag ?>>
                </div>
                <button type="button" class="sena-cal-icon-btn" data-cal-next aria-label="เดือนถัดไป" title="เดือนถัดไป">
                    <i data-lucide="chevron-right" aria-hidden="true"></i>
                </button>
                <button type="button" class="sena-cal-today-btn" data-cal-today>วันนี้</button>
            </div>

            <div class="sena-cal-actions">
                <div class="sena-cal-view-switch" role="tablist" aria-label="มุมมองปฏิทิน">
                    <button type="button" class="sena-cal-view-btn is-active" role="tab" aria-selected="true" data-cal-view="month">เดือน</button>
                    <button type="button" class="sena-cal-view-btn" role="tab" aria-selected="false" data-cal-view="list">รายการ</button>
                </div>

                <?php if ($hasSchoolCode || $isAdmin): ?>
                <button type="button" class="sena-cal-util-btn is-teacher" data-cal-teacher-action title="เพิ่มหรือแก้ไขกิจกรรม (สำหรับครู / บุคลากร)">
                    <i data-lucide="<?= $teacherUnlocked ? 'plus' : 'key-round' ?>" aria-hidden="true"></i>
                    <span data-cal-teacher-label><?= $teacherUnlocked ? 'เพิ่มกิจกรรม' : 'เพิ่ม/แก้ไข (ครู)' ?></span>
                </button>
                <button type="button" class="sena-cal-util-btn is-lock" data-cal-lock-teacher title="ออกจากโหมดแก้ไขของครู" <?= ($teacherUnlocked && !$isAdmin) ? '' : 'hidden' ?>>
                    <i data-lucide="lock" aria-hidden="true"></i>
                    <span class="sena-cal-hide-xs">ล็อกออก</span>
                </button>
                <?php endif; ?>

                <?php if (!$fullPage): ?>
                <a href="<?= e($fullUrl) ?>" class="sena-cal-util-btn is-accent" title="เปิดปฏิทินเต็มหน้าจอ">
                    <i data-lucide="maximize-2" aria-hidden="true"></i>
                    <span class="sena-cal-hide-xs">เต็มหน้า</span>
                </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- 4 Learning Categories + Official Holidays Filter Strip -->
        <div class="sena-cal-filters" role="group" aria-label="กรองตามหมวดหมู่การเรียนรู้">
            <button type="button" class="sena-cal-pill is-active" data-cal-cat="all">
                <span>ทั้งหมด</span>
                <span class="sena-cal-pill-count" data-cal-count="all">0</span>
            </button>
            <?php foreach ($categories as $catKey => $cat): ?>
                <button
                    type="button"
                    class="sena-cal-pill"
                    data-cal-cat="<?= e($catKey) ?>"
                    style="--cat-color:<?= e($cat['color']) ?>;--cat-bg:<?= e($cat['bg']) ?>;--cat-border:<?= e($cat['border']) ?>;--cat-text:<?= e($cat['text']) ?>;"
                >
                    <span class="sena-cal-dot" aria-hidden="true"></span>
                    <span><?= e($cat['label']) ?></span>
                    <span class="sena-cal-pill-count" data-cal-count="<?= e($catKey) ?>">0</span>
                </button>
            <?php endforeach; ?>
            <button
                type="button"
                class="sena-cal-pill is-holiday-pill"
                data-cal-cat="holiday"
                style="--cat-color:#dc2626;--cat-bg:#fef2f2;--cat-border:#fecaca;--cat-text:#b91c1c;"
            >
                <span class="sena-cal-dot" aria-hidden="true"></span>
                <span>วันหยุดราชการ</span>
                <span class="sena-cal-pill-count" data-cal-count="holiday">0</span>
            </button>
        </div>

        <!-- Teacher Unlocked Notice Bar -->
        <div class="sena-cal-teacher-bar" data-cal-teacher-bar <?= $teacherUnlocked ? '' : 'hidden' ?>>
            <div class="sena-cal-teacher-bar-msg">
                <i data-lucide="shield-check" aria-hidden="true"></i>
                <span>โหมดครูเปิดใช้งานแล้ว — สามารถกด <strong>เพิ่มกิจกรรม</strong> หรือคลิกกิจกรรมเพื่อ <strong>แก้ไข / ลบ</strong> ได้ทันที</span>
            </div>
        </div>

        <!-- Main Body: Week-Row Spanning Grid + Agenda Panel -->
        <div class="sena-cal-body">
            <div class="sena-cal-grid-wrap" data-cal-grid-wrap>
                <div class="sena-cal-weekdays" aria-hidden="true">
                    <span class="is-sun">อา.</span>
                    <span>จ.</span>
                    <span>อ.</span>
                    <span>พ.</span>
                    <span>พฤ.</span>
                    <span>ศ.</span>
                    <span class="is-sat">ส.</span>
                </div>
                <div class="sena-cal-weeks" data-cal-weeks role="grid" aria-label="ตารางปฏิทินรายเดือน"></div>
            </div>

            <div class="sena-cal-agenda" data-cal-agenda>
                <div class="sena-cal-agenda-head">
                    <div>
                        <?php $calSubHeadingTag = $fullPage ? 'h3' : 'h4'; ?>
                        <<?= $calSubHeadingTag ?> class="sena-cal-agenda-title" data-cal-agenda-title>กิจกรรมประจำเดือน</<?= $calSubHeadingTag ?>>
                        <p class="sena-cal-agenda-sub" data-cal-agenda-sub></p>
                    </div>
                    <button type="button" class="sena-cal-agenda-clear" data-cal-clear-day hidden>ดูทั้งเดือน</button>
                </div>
                <div class="sena-cal-agenda-list" data-cal-agenda-list></div>
            </div>
        </div>

        <!-- Event / Holiday Detail Popover (Anchored Near Click Trigger, Top Layer) -->
        <div class="sena-cal-popover" data-cal-detail-popover popover="auto" role="dialog" aria-label="รายละเอียดกิจกรรม">
            <span class="sena-cal-popover-arrow" aria-hidden="true"></span>
            <div class="sena-cal-popover-inner">
                <div class="sena-cal-modal-head">
                    <span class="sena-cal-badge" data-cal-detail-badge></span>
                    <button type="button" class="sena-cal-modal-close" data-cal-close-popover aria-label="ปิดรายละเอียด">
                        <i data-lucide="x" aria-hidden="true"></i>
                    </button>
                </div>
                <h4 class="sena-cal-detail-title" data-cal-detail-title></h4>
                <div class="sena-cal-detail-meta" data-cal-detail-meta></div>
                <p class="sena-cal-detail-desc" data-cal-detail-desc hidden></p>
                <div class="sena-cal-detail-foot" data-cal-detail-foot hidden>
                    <a href="#" target="_blank" rel="noopener noreferrer" class="sena-cal-detail-link" data-cal-detail-link hidden>
                        <span>เปิดลิงก์</span>
                        <i data-lucide="external-link" aria-hidden="true"></i>
                    </a>
                    <div class="sena-cal-detail-manage" data-cal-detail-manage hidden>
                        <button type="button" class="sena-cal-btn is-ghost is-sm" data-cal-detail-edit>
                            <i data-lucide="edit-3" aria-hidden="true"></i>
                            <span>แก้ไข</span>
                        </button>
                        <button type="button" class="sena-cal-btn is-danger is-sm" data-cal-detail-delete>
                            <i data-lucide="trash-2" aria-hidden="true"></i>
                            <span>ลบ</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- School Code Verification Modal (Teacher Gate) -->
        <div class="sena-cal-modal" data-cal-auth-modal aria-hidden="true" hidden>
            <div class="sena-cal-modal-backdrop" data-cal-close-modal></div>
            <div class="sena-cal-modal-dialog is-compact" role="dialog" aria-modal="true" aria-labelledby="senaCalAuthTitle">
                <div class="sena-cal-modal-head">
                    <div class="sena-cal-modal-title-group">
                        <i data-lucide="key-round" aria-hidden="true"></i>
                        <h4 id="senaCalAuthTitle">ยืนยันรหัสสถานศึกษา</h4>
                    </div>
                    <button type="button" class="sena-cal-modal-close" data-cal-close-modal aria-label="ปิดหน้าต่าง">
                        <i data-lucide="x" aria-hidden="true"></i>
                    </button>
                </div>
                <p class="sena-cal-import-hint">
                    สำหรับครูและบุคลากร สกร.ระดับอำเภอเสนา กรุณากรอก <strong>รหัสสถานศึกษา</strong> เพื่อเปิดสิทธิ์เพิ่ม แก้ไข หรือลบกิจกรรมในปฏิทิน
                </p>
                <form data-cal-auth-form novalidate>
                    <div class="sena-cal-form-group">
                        <label for="senaCalSchoolCodeInput">รหัสสถานศึกษา</label>
                        <input
                            id="senaCalSchoolCodeInput"
                            type="password"
                            inputmode="numeric"
                            autocomplete="off"
                            data-cal-code-input
                            placeholder="กรอกรหัสสถานศึกษา 10 หลัก"
                            required
                        >
                    </div>
                    <div class="sena-cal-import-status" data-cal-auth-status hidden></div>
                    <div class="sena-cal-import-actions">
                        <button type="submit" class="sena-cal-btn is-primary">
                            <i data-lucide="unlock" aria-hidden="true"></i>
                            <span>ยืนยันเพื่อแก้ไขปฏิทิน</span>
                        </button>
                        <button type="button" class="sena-cal-btn is-ghost" data-cal-close-modal>ยกเลิก</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Teacher Add / Edit Event Modal -->
        <div class="sena-cal-modal" data-cal-editor-modal aria-hidden="true" hidden>
            <div class="sena-cal-modal-backdrop" data-cal-close-modal></div>
            <div class="sena-cal-modal-dialog is-import" role="dialog" aria-modal="true" aria-labelledby="senaCalEditorTitle">
                <div class="sena-cal-modal-head">
                    <div class="sena-cal-modal-title-group">
                        <i data-lucide="calendar-plus" aria-hidden="true"></i>
                        <h4 id="senaCalEditorTitle" data-cal-editor-heading>เพิ่มกิจกรรมในปฏิทิน</h4>
                    </div>
                    <button type="button" class="sena-cal-modal-close" data-cal-close-modal aria-label="ปิดหน้าต่าง">
                        <i data-lucide="x" aria-hidden="true"></i>
                    </button>
                </div>
                <form data-cal-editor-form novalidate>
                    <input type="hidden" name="id" value="0" data-cal-field="id">
                    <div class="sena-cal-form-group">
                        <label>ชื่อกิจกรรม / โครงการ *</label>
                        <input type="text" name="title" data-cal-field="title" placeholder="เช่น โครงการพัฒนาผู้เรียน" required maxlength="255">
                    </div>
                    <div class="sena-cal-form-row">
                        <div class="sena-cal-form-group">
                            <label>หมวดหมู่ (4 หมวดหลัก) *</label>
                            <select name="category" data-cal-field="category">
                                <?php foreach ($categories as $k => $cat): ?>
                                    <option value="<?= e($k) ?>"><?= e($cat['label']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="sena-cal-form-group">
                            <label>สถานที่จัดกิจกรรม</label>
                            <input type="text" name="location" data-cal-field="location" placeholder="เช่น สกร.ระดับอำเภอเสนา" maxlength="255">
                        </div>
                    </div>
                    <div class="sena-cal-form-row">
                        <div class="sena-cal-form-group">
                            <label>วันที่เริ่มต้น *</label>
                            <input type="date" name="start_date" data-cal-field="start_date" required>
                        </div>
                        <div class="sena-cal-form-group">
                            <label>วันที่สิ้นสุด (กรณีจัดหลายวัน)</label>
                            <input type="date" name="end_date" data-cal-field="end_date">
                        </div>
                    </div>
                    <div class="sena-cal-form-row">
                        <div class="sena-cal-form-group">
                            <label>เวลาเริ่มต้น</label>
                            <input type="time" name="start_time" data-cal-field="start_time">
                        </div>
                        <div class="sena-cal-form-group">
                            <label>เวลาสิ้นสุด</label>
                            <input type="time" name="end_time" data-cal-field="end_time">
                        </div>
                    </div>
                    <div class="sena-cal-form-group">
                        <label>รายละเอียดเพิ่มเติม</label>
                        <textarea name="description" rows="3" data-cal-field="description" placeholder="รายละเอียดกิจกรรมหรือหมายเหตุ"></textarea>
                    </div>
                    <div class="sena-cal-form-group">
                        <label>ลิงก์เอกสาร / ข้อมูลเพิ่มเติม (ถ้ามี)</label>
                        <input type="url" name="url" data-cal-field="url" placeholder="https://...">
                    </div>
                    <div class="sena-cal-import-status" data-cal-editor-status hidden></div>
                    <div class="sena-cal-import-actions">
                        <button type="submit" class="sena-cal-btn is-primary" data-cal-editor-submit>
                            <i data-lucide="save" aria-hidden="true"></i>
                            <span>บันทึกกิจกรรม</span>
                        </button>
                        <button type="button" class="sena-cal-btn is-ghost" data-cal-close-modal>ยกเลิก</button>
                    </div>
                </form>
            </div>
        </div>

        <script type="application/json" data-sena-cal-seed><?= $seedJson ?></script>
        <noscript>
            <div style="padding:16px;font-size:.9rem;">
                <strong>รายการกิจกรรมประจำเดือน <?= e($monthYm) ?></strong>
                <?php if (empty($events)): ?>
                    <p>ยังไม่มีกิจกรรมในเดือนนี้</p>
                <?php else: ?>
                    <ul>
                        <?php foreach ($events as $ev): ?>
                            <li><?= e($ev['start_date']) ?> — <?= e($ev['title']) ?> (<?= e($ev['category_label']) ?>)</li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </noscript>
    </div>
    <?php
    return (string)ob_get_clean();
}
