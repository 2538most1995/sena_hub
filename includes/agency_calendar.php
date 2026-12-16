<?php
declare(strict_types=1);

/**
 * Custom Self-Hosted Agency Calendar (4 Learning Categories + JSON Import/Export)
 * ศูนย์ส่งเสริมการเรียนรู้ระดับอำเภอเสนา (สกร.ระดับอำเภอเสนา)
 */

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

    try {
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

    // Exact / normalized alias matching (supports English keys, numeric indices 1-4, and Thai category names)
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

    // Strip ISO time suffix if present (e.g. 2026-12-21T08:30:00+07:00 or 2026-12-21 08:30:00)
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

    // Auto-convert Thai Buddhist Era years (e.g. 2569 -> 2026)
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
    // Accept HH:MM, H:MM, HH:MM:SS, or Thai HH.MM (and optional น.)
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
            $where[] = 'start_date <= ? AND end_date >= ?';
            $params[] = $lastDay;
            $params[] = $firstDay;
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
    $sql .= ' ORDER BY start_date ASC, start_time ASC, id ASC';

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    return array_map('agencyCalendarFormatEvent', $rows);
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
                'title'       => 'โครงการฝึกอบรมอาชีพระยะสั้นพัฒนาทักษะดิจิทัล',
                'category'    => 'self_development',
                'start_date'  => $ym . '-22',
                'end_date'    => $ym . '-23',
                'start_time'  => '09:00',
                'end_time'    => '16:00',
                'location'    => 'ศกร.ระดับตำบลบ้านแพน',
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

    // Strip UTF-8 BOM if present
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

    // Accept either root array [...] or object {"events": [...]} / {"items": [...]}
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

function renderAgencyCalendarWidget(PDO $db, bool $fullPage = false, ?string $initialMonth = null): string {
    ensureAgencyCalendarTable($db);

    $monthYm = ($initialMonth !== null && preg_match('/^\d{4}-\d{2}$/', $initialMonth))
        ? $initialMonth
        : date('Y-m');
    $todayIso = date('Y-m-d');
    $categories = agencyCalendarCategories();
    $events = agencyCalendarGetEvents($db, $monthYm, '', true);

    $canSave = function_exists('isLoggedIn') && isLoggedIn();
    $csrfToken = $canSave && function_exists('getCsrfToken') ? getCsrfToken() : '';

    $seedPayload = [
        'month'      => $monthYm,
        'today'      => $todayIso,
        'categories' => $categories,
        'events'     => $events,
    ];
    $seedJson = json_encode(
        $seedPayload,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    );

    $apiUrl    = BASE_URL . '/calendar_api.php';
    $exportUrl = BASE_URL . '/calendar_api.php?action=export';
    $sampleUrl = BASE_URL . '/calendar_api.php?action=sample';
    $fullUrl   = BASE_URL . '/calendar.php';
    $adminUrl  = BASE_URL . '/admin/calendar.php';
    $layoutClass = $fullPage ? ' is-fullpage' : ' is-embedded';

    ob_start();
    ?>
    <div
        class="sena-cal<?= $layoutClass ?>"
        data-sena-calendar
        data-api="<?= e($apiUrl) ?>"
        data-export-url="<?= e($exportUrl) ?>"
        data-sample-url="<?= e($sampleUrl) ?>"
        data-admin-url="<?= e($adminUrl) ?>"
        data-can-save="<?= $canSave ? '1' : '0' ?>"
        <?php if ($csrfToken !== ''): ?>data-csrf="<?= e($csrfToken) ?>"<?php endif; ?>
    >
        <!-- Top Navigation & Utility Bar -->
        <div class="sena-cal-toolbar">
            <div class="sena-cal-nav">
                <button type="button" class="sena-cal-icon-btn" data-cal-prev aria-label="เดือนก่อนหน้า" title="เดือนก่อนหน้า">
                    <i data-lucide="chevron-left" aria-hidden="true"></i>
                </button>
                <div class="sena-cal-month-wrap">
                    <h3 class="sena-cal-month-label" data-cal-month-label>กำลังโหลด...</h3>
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
                <button type="button" class="sena-cal-util-btn" data-cal-open-import title="นำเข้าปฏิทินจากไฟล์ JSON">
                    <i data-lucide="upload" aria-hidden="true"></i>
                    <span>นำเข้า JSON</span>
                </button>
                <a href="<?= e($exportUrl) ?>" class="sena-cal-util-btn" title="ดาวน์โหลดปฏิทินเป็นไฟล์ JSON">
                    <i data-lucide="download" aria-hidden="true"></i>
                    <span>JSON</span>
                </a>
                <?php if (!$fullPage): ?>
                <a href="<?= e($fullUrl) ?>" class="sena-cal-util-btn is-accent" title="เปิดปฏิทินเต็มหน้าจอ">
                    <i data-lucide="maximize-2" aria-hidden="true"></i>
                    <span class="sena-cal-hide-xs">เต็มหน้า</span>
                </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- 4 Learning Categories Filter Strip -->
        <div class="sena-cal-filters" role="group" aria-label="กรองตามหมวดหมู่การเรียนรู้">
            <button type="button" class="sena-cal-pill is-active" data-cal-cat="all">
                <span>ทั้งหมด</span>
                <span class="sena-cal-pill-count" data-cal-count="all"><?= count($events) ?></span>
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
        </div>

        <!-- Local JSON Preview Banner (shown only when previewing a local JSON file without saving to DB) -->
        <div class="sena-cal-preview-bar" data-cal-preview-bar hidden>
            <div class="sena-cal-preview-msg">
                <i data-lucide="file-json" aria-hidden="true"></i>
                <span data-cal-preview-text>กำลังแสดงตัวอย่างจากไฟล์ JSON ที่โหลด</span>
            </div>
            <button type="button" class="sena-cal-preview-reset" data-cal-preview-reset>กลับไปข้อมูลหน่วยงาน</button>
        </div>

        <!-- Main Body: Month Grid + Agenda Panel -->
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
                <div class="sena-cal-days" data-cal-days role="grid" aria-label="ตารางปฏิทินรายเดือน"></div>
            </div>

            <div class="sena-cal-agenda" data-cal-agenda>
                <div class="sena-cal-agenda-head">
                    <div>
                        <h4 class="sena-cal-agenda-title" data-cal-agenda-title>กิจกรรมประจำเดือน</h4>
                        <p class="sena-cal-agenda-sub" data-cal-agenda-sub></p>
                    </div>
                    <button type="button" class="sena-cal-agenda-clear" data-cal-clear-day hidden>ดูทั้งเดือน</button>
                </div>
                <div class="sena-cal-agenda-list" data-cal-agenda-list></div>
            </div>
        </div>

        <!-- Minimal Event Detail Modal -->
        <div class="sena-cal-modal" data-cal-detail-modal aria-hidden="true" hidden>
            <div class="sena-cal-modal-backdrop" data-cal-close-modal></div>
            <div class="sena-cal-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="senaCalDetailTitle">
                <div class="sena-cal-modal-head">
                    <span class="sena-cal-badge" data-cal-detail-badge></span>
                    <button type="button" class="sena-cal-modal-close" data-cal-close-modal aria-label="ปิดหน้าต่าง">
                        <i data-lucide="x" aria-hidden="true"></i>
                    </button>
                </div>
                <h4 class="sena-cal-detail-title" id="senaCalDetailTitle" data-cal-detail-title></h4>
                <div class="sena-cal-detail-meta" data-cal-detail-meta></div>
                <p class="sena-cal-detail-desc" data-cal-detail-desc hidden></p>
                <div class="sena-cal-detail-foot" data-cal-detail-foot hidden>
                    <a href="#" target="_blank" rel="noopener noreferrer" class="sena-cal-detail-link" data-cal-detail-link>
                        <span>เปิดลิงก์รายละเอียด</span>
                        <i data-lucide="external-link" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- JSON Import Modal -->
        <div class="sena-cal-modal" data-cal-import-modal aria-hidden="true" hidden>
            <div class="sena-cal-modal-backdrop" data-cal-close-modal></div>
            <div class="sena-cal-modal-dialog is-import" role="dialog" aria-modal="true" aria-labelledby="senaCalImportTitle">
                <div class="sena-cal-modal-head">
                    <div class="sena-cal-modal-title-group">
                        <i data-lucide="file-json" aria-hidden="true"></i>
                        <h4 id="senaCalImportTitle">นำเข้าปฏิทินจากไฟล์ JSON</h4>
                    </div>
                    <button type="button" class="sena-cal-modal-close" data-cal-close-modal aria-label="ปิดหน้าต่าง">
                        <i data-lucide="x" aria-hidden="true"></i>
                    </button>
                </div>

                <p class="sena-cal-import-hint">
                    เลือกไฟล์ <code>.json</code> หรือวางข้อมูล JSON ที่มีรายการกิจกรรมทั้ง 4 หมวดหมู่ (รองรับวันที่ทั้ง ค.ศ. และ พ.ศ.)
                </p>

                <label class="sena-cal-dropzone">
                    <input type="file" accept=".json,application/json" data-cal-file-input>
                    <i data-lucide="upload-cloud" aria-hidden="true"></i>
                    <strong data-cal-file-label>คลิกเลือกไฟล์ .json หรือลากไฟล์มาวางที่นี่</strong>
                    <small>ดาวน์โหลดโครงสร้างตัวอย่างได้จากปุ่มด้านล่าง</small>
                </label>

                <div class="sena-cal-import-field">
                    <div class="sena-cal-import-field-head">
                        <label>หรือวางข้อมูล JSON โดยตรง</label>
                        <a href="<?= e($sampleUrl) ?>" download="sena-calendar-template.json">ดาวน์โหลดไฟล์ตัวอย่าง JSON</a>
                    </div>
                    <textarea rows="5" data-cal-json-input placeholder='{"events":[{"title":"โครงการพัฒนาผู้เรียน","category":"การเรียนรู้เพื่อคุณวุฒิ","start_date":"2026-12-21","end_date":"2026-12-21"}]}'></textarea>
                </div>

                <?php if ($canSave): ?>
                <div class="sena-cal-import-modes" role="radiogroup" aria-label="รูปแบบการบันทึก">
                    <label>
                        <input type="radio" name="sena_cal_import_mode" value="merge" checked>
                        <span>เพิ่มต่อ / อัปเดตรายการที่ตรงกัน</span>
                    </label>
                    <label>
                        <input type="radio" name="sena_cal_import_mode" value="replace">
                        <span>แทนที่ข้อมูลปฏิทินทั้งหมด</span>
                    </label>
                </div>
                <?php endif; ?>

                <div class="sena-cal-import-status" data-cal-import-status hidden></div>

                <div class="sena-cal-import-actions">
                    <?php if ($canSave): ?>
                        <button type="button" class="sena-cal-btn is-primary" data-cal-import-save>
                            <i data-lucide="save" aria-hidden="true"></i>
                            <span>บันทึกเข้าปฏิทินเว็บไซต์</span>
                        </button>
                        <button type="button" class="sena-cal-btn is-ghost" data-cal-import-preview>
                            <span>ดูตัวอย่างก่อน</span>
                        </button>
                    <?php else: ?>
                        <button type="button" class="sena-cal-btn is-primary" data-cal-import-preview>
                            <i data-lucide="eye" aria-hidden="true"></i>
                            <span>โหลดแสดงผลบนปฏิทิน</span>
                        </button>
                        <a href="<?= e($adminUrl) ?>" class="sena-cal-btn is-ghost">
                            <i data-lucide="lock" aria-hidden="true"></i>
                            <span>เข้าสู่ระบบผู้ดูแลเพื่อบันทึกถาวร</span>
                        </a>
                    <?php endif; ?>
                </div>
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
