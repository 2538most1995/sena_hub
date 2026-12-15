<?php
declare(strict_types=1);

/**
 * Rich UX metadata for SENA Digital Hub One-Stop Portal.
 * Stored as JSON under settings.system_meta_<id> (zero schema changes required).
 */

function portal_roles(): array {
    return [
        'teacher' => ['label' => 'ครู ศกร.ระดับตำบล', 'short' => 'ครู ศกร.ตำบล', 'icon' => 'school'],
        'admin_finance' => ['label' => 'งานอำนวยการ/การเงิน', 'short' => 'อำนวยการ/การเงิน', 'icon' => 'clipboard'],
        'librarian' => ['label' => 'บรรณารักษ์', 'short' => 'บรรณารักษ์', 'icon' => 'book'],
        'executive' => ['label' => 'ผู้บริหาร', 'short' => 'ผู้บริหาร', 'icon' => 'building'],
    ];
}

function portal_system_types(): array {
    return [
        'internal' => ['label' => 'ระบบภายใน สกร.อ.เสนา', 'short' => 'ระบบภายใน สกร.อ.เสนา', 'tone' => 'internal'],
        'central' => ['label' => 'ระบบส่วนกลาง สกร.', 'short' => 'ระบบส่วนกลาง สกร.', 'tone' => 'central'],
        'google' => ['label' => 'Google Form / Drive', 'short' => 'Google Form / Drive', 'tone' => 'google'],
    ];
}

function portal_urgent_tones(): array {
    return [
        'urgent' => 'ด่วน (แดง)',
        'open' => 'เปิดระบบ (เขียว)',
        'info' => 'แนะนำ (ม่วง)',
    ];
}

function portal_login_hint_presets(): array {
    return [
        'ใช้เลขบัตรประชาชน 13 หลัก',
        'ไม่ต้องล็อกอิน',
        'ใช้อีเมล @dole.go.th',
        'ใช้บัญชีผู้ใช้งาน สกร.อ.เสนา',
        'ใช้รหัสครูประจำศูนย์ / รหัสผ่าน',
        'ล็อกอินด้วยบัญชี Google ของหน่วยงาน',
    ];
}

function portal_quick_search_chips(): array {
    return [
        ['label' => 'ใบลา', 'query' => 'ใบลา'],
        ['label' => 'กรอกเกรด', 'query' => 'กรอกเกรด'],
        ['label' => 'กผ-04', 'query' => 'กผ-04'],
        ['label' => 'E-Office', 'query' => 'E-Office'],
        ['label' => 'สลิปเงินเดือน', 'query' => 'E-Salary'],
        ['label' => 'SAR', 'query' => 'SAR'],
        ['label' => 'WFH', 'query' => 'Work from Home'],
        ['label' => 'ครุภัณฑ์', 'query' => 'ครุภัณฑ์'],
    ];
}

function portal_category_subtitle(string $key): string {
    $map = [
        'student' => 'คุณวุฒิตามระดับ · ทะเบียนนักศึกษา การสอบ ติดตามผู้เรียน และแผนการสอน',
        'learning' => 'โครงการฝึกอาชีพ แหล่งเรียนรู้และภูมิปัญญา 17 ตำบล และห้องสมุดประชาชน',
        'staff' => 'HR & Office · ลงเวลา ยื่นใบลา คลังคำสั่ง ไปราชการ จองห้องประชุมและรถ',
        'reports' => 'ประกันคุณภาพ SAR โครงการ กผ-04 รายงานผล 5 บท พัสดุ การเงิน และล้างเงินยืม',
        'management' => 'สกร. / ศธ. · DMIS ประเมินวิทยฐานะ DPA สกร.จังหวัดพระนครศรีอยุธยา และกรม สกร.',
        'forms' => 'Templates & Tools · ไฟล์ราชการพร้อมแก้ไข และเครื่องมือสร้างสื่อการสอน',
    ];
    return $map[$key] ?? 'รวบรวมระบบงานและบริการที่เกี่ยวข้องไว้ในที่เดียว';
}

function portal_clean_text(string $text): string {
    return strtr($text, [
        'เว็บไชต์' => 'เว็บไซต์',
        'สาระสนเทศ' => 'สารสนเทศ',
        'ให้กับประชาชนให้บ้านที่' => 'ให้กับประชาชนในพื้นที่',
        'วิดิโอ' => 'วิดีโอ',
    ]);
}

function portal_default_meta(array $system): array {
    $category = (string)($system['category'] ?? 'student');
    $haystack = mb_strtolower(
        trim((string)($system['name'] ?? '') . ' ' . (string)($system['description'] ?? '') . ' ' . (string)($system['url'] ?? '')),
        'UTF-8'
    );

    $type = match ($category) {
        'management' => 'central',
        'forms' => 'google',
        default => 'internal',
    };
    if (preg_match('/docs\.google\.|drive\.google\.|forms\.gle|forms\.google\./i', $haystack)) {
        $type = 'google';
    } elseif (preg_match('/dole\.go\.th|moe\.go\.th|nfe\.go\.th|dmis|otepc|dpa|itw51/i', $haystack)) {
        $type = 'central';
    }

    $roles = match ($category) {
        'student' => ['teacher', 'executive'],
        'learning' => ['teacher', 'librarian'],
        'reports' => ['admin_finance', 'executive', 'teacher'],
        'management' => ['executive', 'admin_finance'],
        'forms' => ['teacher', 'admin_finance', 'librarian'],
        default => ['teacher', 'admin_finance', 'librarian', 'executive'],
    };

    if (preg_match('/ห้องสมุด|ส่งเสริมการอ่าน|หนังสือ|บรรณารักษ์/u', $haystack)) {
        $roles = ['librarian', 'teacher'];
    } elseif (preg_match('/พัสดุ|ครุภัณฑ์|asset|งบประมาณ|e-budget|การเงิน|เบิกจ่าย|เงินยืม|8500|สลิปเงินเดือน|e-salary/u', $haystack)) {
        $roles = ['admin_finance', 'executive'];
    } elseif (preg_match('/ผู้บริหาร|dmis|วิสัยทัศน์|นโยบาย|ประกันคุณภาพ|sar/u', $haystack)) {
        $roles = ['executive', 'admin_finance', 'teacher'];
    } elseif (preg_match('/นักศึกษา|ผลการเรียน|เกรด|ข้อสอบ|เทียบโอน|แผนการสอน|itw/u', $haystack)) {
        $roles = ['teacher', 'executive'];
    }

    $loginHint = match ($type) {
        'google' => 'ไม่ต้องล็อกอิน หรือใช้บัญชี Google',
        'central' => 'ใช้บัญชีระบบส่วนกลาง สกร. / เลขบัตร 13 หลัก',
        default => 'ใช้บัญชีผู้ใช้งาน สกร.อ.เสนา',
    };

    return [
        'tags' => '',
        'roles' => $roles,
        'system_type' => $type,
        'login_hint' => $loginHint,
        'pinned' => !empty($system['featured']),
        'urgent_label' => !empty($system['featured']) ? 'เมนูยอดนิยม' : '',
        'urgent_tone' => 'info',
        'guide_steps' => [
            'กดที่การ์ดระบบเพื่อเปิดหน้าเว็บไซต์ในแท็บใหม่',
            'เข้าสู่ระบบตามคำแนะนำที่ระบุไว้บนการ์ด',
            'ดำเนินการกรอกหรือตรวจสอบข้อมูลตามขั้นตอนของระบบ',
        ],
        'guide_tip' => 'หากพบปัญหาการเข้าใช้งาน ติดต่องานเทคโนโลยีสารสนเทศ สกร.ระดับอำเภอเสนา',
        'guide_video_url' => '',
    ];
}

function system_portal_meta(array $system, array $settings): array {
    $defaults = portal_default_meta($system);
    $raw = $settings['system_meta_' . (int)($system['id'] ?? 0)] ?? '';
    if (!is_string($raw) || $raw === '') {
        return $defaults;
    }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        return $defaults;
    }
    $validRoles = array_keys(portal_roles());
    $roles = is_array($decoded['roles'] ?? null)
        ? array_values(array_intersect($validRoles, $decoded['roles']))
        : $defaults['roles'];
    if (!$roles) {
        $roles = $validRoles;
    }
    $types = portal_system_types();
    $systemType = is_string($decoded['system_type'] ?? null) && isset($types[$decoded['system_type']])
        ? $decoded['system_type']
        : $defaults['system_type'];
    $tones = portal_urgent_tones();
    $urgentTone = is_string($decoded['urgent_tone'] ?? null) && isset($tones[$decoded['urgent_tone']])
        ? $decoded['urgent_tone']
        : $defaults['urgent_tone'];
    $steps = [];
    if (is_array($decoded['guide_steps'] ?? null)) {
        foreach ($decoded['guide_steps'] as $step) {
            if (is_string($step) && trim($step) !== '') {
                $steps[] = trim($step);
            }
        }
    }
    if (!$steps) {
        $steps = $defaults['guide_steps'];
    }
    $videoUrl = is_string($decoded['guide_video_url'] ?? null) ? trim($decoded['guide_video_url']) : '';
    if ($videoUrl !== '' && !valid_url($videoUrl)) {
        $videoUrl = '';
    }
    return [
        'tags' => trim((string)($decoded['tags'] ?? '')),
        'roles' => $roles,
        'system_type' => $systemType,
        'login_hint' => trim((string)($decoded['login_hint'] ?? '')) ?: $defaults['login_hint'],
        'pinned' => !empty($decoded['pinned']),
        'urgent_label' => trim((string)($decoded['urgent_label'] ?? '')),
        'urgent_tone' => $urgentTone,
        'guide_steps' => array_slice($steps, 0, 6),
        'guide_tip' => trim((string)($decoded['guide_tip'] ?? '')),
        'guide_video_url' => $videoUrl,
    ];
}

function parse_portal_meta_input(array $input): array {
    $validRoles = array_keys(portal_roles());
    $submittedRoles = $input['roles'] ?? [];
    $roles = is_array($submittedRoles)
        ? array_values(array_intersect($validRoles, array_filter($submittedRoles, 'is_string')))
        : [];
    if (!$roles) {
        $roles = $validRoles;
    }
    $tags = trim((string)($input['tags'] ?? ''));
    if (mb_strlen($tags) > 400) {
        throw new InvalidArgumentException('คำค้นหาเพิ่มเติมต้องไม่เกิน 400 ตัวอักษร');
    }
    $systemType = (string)($input['system_type'] ?? 'internal');
    if (!isset(portal_system_types()[$systemType])) {
        $systemType = 'internal';
    }
    $loginHint = trim((string)($input['login_hint'] ?? ''));
    if (mb_strlen($loginHint) > 120) {
        throw new InvalidArgumentException('คำใบ้การเข้าสู่ระบบต้องไม่เกิน 120 ตัวอักษร');
    }
    $pinned = isset($input['pinned']);
    $urgentLabel = trim((string)($input['urgent_label'] ?? ''));
    if (mb_strlen($urgentLabel) > 60) {
        throw new InvalidArgumentException('ป้ายแจ้งเตือนด่วนต้องไม่เกิน 60 ตัวอักษร');
    }
    $urgentTone = (string)($input['urgent_tone'] ?? 'info');
    if (!isset(portal_urgent_tones()[$urgentTone])) {
        $urgentTone = 'info';
    }
    $rawSteps = str_replace("\r\n", "\n", (string)($input['guide_steps'] ?? ''));
    $steps = [];
    foreach (explode("\n", $rawSteps) as $line) {
        $line = trim($line);
        if ($line !== '') {
            if (mb_strlen($line) > 220) {
                throw new InvalidArgumentException('แต่ละขั้นตอนคู่มือย่อต้องไม่เกิน 220 ตัวอักษร');
            }
            $steps[] = $line;
        }
    }
    $steps = array_slice($steps, 0, 6);
    $guideTip = trim((string)($input['guide_tip'] ?? ''));
    if (mb_strlen($guideTip) > 240) {
        throw new InvalidArgumentException('ข้อแนะนำเพิ่มเติมต้องไม่เกิน 240 ตัวอักษร');
    }
    $guideVideoUrl = trim((string)($input['guide_video_url'] ?? ''));
    if ($guideVideoUrl !== '' && (!valid_url($guideVideoUrl) || strlen($guideVideoUrl) > 2048)) {
        throw new InvalidArgumentException('ลิงก์วิดีโอหรือคู่มือต้องขึ้นต้นด้วย http:// หรือ https://');
    }
    return [
        'tags' => $tags,
        'roles' => $roles,
        'system_type' => $systemType,
        'login_hint' => $loginHint,
        'pinned' => $pinned,
        'urgent_label' => $urgentLabel,
        'urgent_tone' => $urgentTone,
        'guide_steps' => $steps,
        'guide_tip' => $guideTip,
        'guide_video_url' => $guideVideoUrl,
    ];
}

function portal_role_labels(array $roleKeys): string {
    $all = portal_roles();
    if (count($roleKeys) >= count($all)) {
        return 'ทุกบทบาท';
    }
    $labels = [];
    foreach ($roleKeys as $k) {
        if (isset($all[$k])) {
            $labels[] = $all[$k]['short'];
        }
    }
    return $labels ? implode(' · ', $labels) : 'ทุกบทบาท';
}

/**
 * Curated 21-item Task-Oriented catalog for สกร.ระดับอำเภอเสนา
 * matching all 6 requested categories while preserving SENA Asset.
 */
function portal_v2_seed_catalog(): array {
    return [
        // หมวดที่ 1: งานจัดการศึกษาและผู้เรียน (คุณวุฒิตามระดับ) — key: student
        [
            'name' => 'ระบบทะเบียนนักศึกษา (ITW51)',
            'description' => 'ตรวจสอบรายชื่อ ลงทะเบียน และบันทึกผลการเรียนนักศึกษา',
            'url' => null,
            'icon' => 'school',
            'color' => '#2563eb',
            'category' => 'student',
            'categories' => ['student'],
            'sort_order' => 1,
            'featured' => 1,
            'meta' => [
                'tags' => 'ITW51, ทะเบียน, ทะเบียนนักศึกษา, กรอกเกรด, ผลการเรียน, ลงทะเบียน, รายชื่อนักศึกษา, คะแนน, วุฒิการศึกษา, รบ.1',
                'roles' => ['teacher', 'admin_finance', 'executive'],
                'system_type' => 'central',
                'login_hint' => 'ใช้รหัสสถานศึกษาและบัญชีงานทะเบียน',
                'pinned' => true,
                'urgent_label' => 'เปิดบันทึกผลการเรียน',
                'urgent_tone' => 'open',
                'guide_steps' => [
                    'เข้าสู่ระบบ ITW51 ด้วยบัญชีงานทะเบียนหรือรหัสครูประจำกลุ่ม',
                    'เลือกภาคเรียนและระดับชั้น (ประถม / ม.ต้น / ม.ปลาย)',
                    'เข้าเมนูลงทะเบียนหรือบันทึกผลการเรียน แล้วตรวจความถูกต้องก่อนยืนยัน',
                    'กดบันทึกและส่งออกรายงานตรวจสอบรายชื่อเพื่อเก็บหลักฐาน',
                ],
                'guide_tip' => 'หากลืมรหัสผ่านหรือชื่อนักศึกษาไม่ขึ้น ให้แจ้งนายทะเบียน สกร.อ.เสนา',
                'guide_video_url' => '',
            ],
        ],
        [
            'name' => 'DOLE LearnerData (ฐานข้อมูลผู้เรียน)',
            'description' => 'ตรวจสอบและจัดการข้อมูลผู้เรียนในระบบฐานข้อมูลกรมส่งเสริมการเรียนรู้',
            'url' => 'https://learnerdata.dole.go.th/',
            'icon' => 'users',
            'color' => '#1d4ed8',
            'category' => 'student',
            'categories' => ['student', 'management'],
            'sort_order' => 2,
            'featured' => 0,
            'meta' => [
                'tags' => 'LearnerData, DOLE, ฐานข้อมูลผู้เรียน, ข้อมูลนักศึกษา, รายชื่อผู้เรียน, สกร.',
                'roles' => ['teacher', 'admin_finance', 'executive'],
                'system_type' => 'central',
                'login_hint' => 'ใช้บัญชีผู้ใช้งาน DOLE LearnerData',
                'pinned' => false,
                'urgent_label' => '',
                'urgent_tone' => 'info',
                'guide_steps' => [
                    'เข้าสู่เว็บไซต์ DOLE LearnerData และเลือกเข้าสู่ระบบสำหรับครู/เจ้าหน้าที่',
                    'ตรวจสอบและปรับปรุงข้อมูลพื้นฐานของผู้เรียนให้เป็นปัจจุบัน',
                    'ตรวจเช็กความครบถ้วนก่อนปิดรอบการรายงานประจำภาคเรียน',
                ],
                'guide_tip' => 'เชื่อมโยงตรงจากฐานข้อมูลหลักของเว็บไซต์ สกร.อ.เสนา',
                'guide_video_url' => '',
            ],
        ],
        [
            'name' => 'สมัครเรียนออนไลน์ สกร.อ.เสนา',
            'description' => 'ระบบรับสมัครนักศึกษาใหม่ทุกระดับชั้น ประถม ม.ต้น และ ม.ปลาย',
            'url' => 'https://krumost.com/sena/',
            'icon' => 'school',
            'color' => '#2563eb',
            'category' => 'student',
            'categories' => ['student'],
            'sort_order' => 3,
            'featured' => 0,
            'meta' => [
                'tags' => 'สมัครเรียน, รับสมัคร, นักศึกษาใหม่, สมัครเรียนออนไลน์, ประถม, ม.ต้น, ม.ปลาย',
                'roles' => ['teacher', 'admin_finance', 'executive'],
                'system_type' => 'internal',
                'login_hint' => 'ไม่ต้องล็อกอิน (ครูแชร์ลิงก์ให้ผู้สมัครได้ทันที)',
                'pinned' => false,
                'urgent_label' => '',
                'urgent_tone' => 'info',
                'guide_steps' => [
                    'เปิดหน้าสมัครเรียนออนไลน์และส่งลิงก์หรือ QR Code ให้ผู้สนใจสมัครเรียน',
                    'ผู้สมัครกรอกข้อมูลส่วนตัวและเลือก ศกร.ระดับตำบลที่สะดวกเข้าพบกลุ่ม',
                    'ครูตรวจสอบรายชื่อผู้สมัครใหม่ในระบบและนัดหมายส่งหลักฐานวุฒิเดิม',
                ],
                'guide_tip' => 'แชร์ลิงก์นี้ลงกลุ่ม LINE ตำบลเพื่อให้ประชาชนสมัครเรียนได้ตลอด 24 ชั่วโมง',
                'guide_video_url' => '',
            ],
        ],
        [
            'name' => 'ระบบจัดสอบออนไลน์ (สกร.อ.เสนา)',
            'description' => 'ระบบสอบย่อย สอบวัดผลระดับอำเภอ คลังข้อสอบ และสถิติผลสอบ',
            'url' => null,
            'icon' => 'certificate',
            'color' => '#2563eb',
            'category' => 'student',
            'categories' => ['student'],
            'sort_order' => 2,
            'featured' => 1,
            'meta' => [
                'tags' => 'ข้อสอบ, สอบออนไลน์, สอบย่อย, สอบปลายภาค, N-NET, คลังข้อสอบ, สถิติผลสอบ, สอบวัดผล, ภาคเรียนที่ 2',
                'roles' => ['teacher', 'executive'],
                'system_type' => 'internal',
                'login_hint' => 'ใช้เลขบัตรประชาชน 13 หลัก',
                'pinned' => true,
                'urgent_label' => 'เปิดระบบสอบภาคเรียนที่ 2',
                'urgent_tone' => 'open',
                'guide_steps' => [
                    'ล็อกอินเข้าสู่ระบบสอบด้วยเลขบัตรประชาชน 13 หลักของครู',
                    'เลือกเมนูคลังข้อสอบหรือชุดข้อสอบประจำภาคเรียน',
                    'ตรวจสอบรายชื่อผู้มีสิทธิ์สอบและคัดลอกลิงก์ห้องสอบส่งให้นักศึกษา',
                    'ดูสรุปคะแนนและสถิติผลสอบแบบเรียลไทม์หลังปิดรอบสอบ',
                ],
                'guide_tip' => 'แนะนำทดสอบลิงก์ชุดข้อสอบก่อนเริ่มเวลาสอบจริงอย่างน้อย 15 นาที',
                'guide_video_url' => '',
            ],
        ],
        [
            'name' => 'ระบบติดตามผู้เรียนและการเทียบโอน',
            'description' => 'บันทึกการพบกลุ่ม ติดตามผู้ไม่เข้าสอบ และข้อมูลเทียบโอนผลการเรียน',
            'url' => null,
            'icon' => 'compass',
            'color' => '#1d4ed8',
            'category' => 'student',
            'categories' => ['student'],
            'sort_order' => 3,
            'featured' => 0,
            'meta' => [
                'tags' => 'พบกลุ่ม, ติดตามผู้เรียน, ไม่เข้าสอบ, เทียบโอน, แนะแนว, กพช., SENA Guidance, ขาดสอบ, เยี่ยมบ้าน',
                'roles' => ['teacher', 'executive'],
                'system_type' => 'internal',
                'login_hint' => 'ใช้บัญชีผู้ใช้งาน สกร.อ.เสนา',
                'pinned' => false,
                'urgent_label' => '',
                'urgent_tone' => 'info',
                'guide_steps' => [
                    'เข้าสู่ระบบแล้วเลือกตำบลและกลุ่มเรียนที่รับผิดชอบ',
                    'บันทึกเวลาพบกลุ่ม กิจกรรม กพช. และสถานะการเข้าสอบรายบุคคล',
                    'สำหรับผู้เรียนเทียบโอน ให้อัปโหลดเอกสารวุฒิเดิมประกอบการพิจารณา',
                ],
                'guide_tip' => 'อัปเดตข้อมูลหลังการพบกลุ่มทุกสัปดาห์เพื่อติดตามผู้เรียนกลุ่มเสี่ยงได้ทันเวลา',
                'guide_video_url' => '',
            ],
        ],
        [
            'name' => 'คลังแผนการสอนและใบงาน',
            'description' => 'แผนการจัดการเรียนรู้ บันทึกหลังสอน และสื่อประกอบการสอนรายวิชา',
            'url' => null,
            'icon' => 'clipboard',
            'color' => '#3b82f6',
            'category' => 'student',
            'categories' => ['student', 'forms'],
            'sort_order' => 4,
            'featured' => 0,
            'meta' => [
                'tags' => 'แผนการสอน, แผนการจัดการเรียนรู้, ใบงาน, บันทึกหลังสอน, สื่อการสอน, รายวิชา, หลักสูตร',
                'roles' => ['teacher', 'librarian'],
                'system_type' => 'google',
                'login_hint' => 'ใช้อีเมล @dole.go.th',
                'pinned' => false,
                'urgent_label' => '',
                'urgent_tone' => 'info',
                'guide_steps' => [
                    'เปิดโฟลเดอร์คลังแผนการสอนและเลือกตามระดับชั้นหรือสาระการเรียนรู้',
                    'ดาวน์โหลดไฟล์ต้นฉบับหรือคัดลอกไปยังไดรฟ์ส่วนตัวก่อนปรับแก้ไข',
                    'ส่งไฟล์บันทึกหลังสอนไว้ในโฟลเดอร์ประจำตำบลหลังจบสัปดาห์',
                ],
                'guide_tip' => 'โปรดกดสร้างสำเนาทุกครั้งเพื่อไม่ให้แก้ทับไฟล์ต้นฉบับของอำเภอ',
                'guide_video_url' => '',
            ],
        ],

        // หมวดที่ 2: งานการศึกษาต่อเนื่องและการศึกษาตามอัธยาศัย — key: learning
        [
            'name' => 'doledemy (คลังหลักสูตรออนไลน์ สกร.)',
            'description' => 'แพลตฟอร์มเรียนออนไลน์และคลังหลักสูตรพัฒนาทักษะของกรมส่งเสริมการเรียนรู้',
            'url' => 'https://doledemy.dole.go.th/',
            'icon' => 'book',
            'color' => '#059669',
            'category' => 'learning',
            'categories' => ['learning'],
            'sort_order' => 8,
            'featured' => 0,
            'meta' => [
                'tags' => 'doledemy, เรียนออนไลน์, คลังหลักสูตร, อัธยาศัย, หลักสูตรออนไลน์, เกียรติบัตร, อีเลิร์นนิง',
                'roles' => ['teacher', 'librarian', 'executive'],
                'system_type' => 'central',
                'login_hint' => 'สมัครสมาชิกด้วยอีเมลหรือบัญชีผู้เรียน',
                'pinned' => false,
                'urgent_label' => '',
                'urgent_tone' => 'info',
                'guide_steps' => [
                    'เข้าสู่เว็บไซต์ doledemy และเลือกหมวดวิชาหรือทักษะที่สนใจ',
                    'ลงทะเบียนเรียนออนไลน์ฟรีและทำแบบทดสอบหลังเรียนให้ผ่านเกณฑ์',
                    'ดาวน์โหลดเกียรติบัตรอิเล็กทรอนิกส์หลังจบหลักสูตร',
                ],
                'guide_tip' => 'เหมาะสำหรับแนะนำให้นักศึกษาและประชาชนเก็บชั่วโมงการเรียนรู้ด้วยตนเอง',
                'guide_video_url' => '',
            ],
        ],
        [
            'name' => 'Ayothaya T+ (ศูนย์เรียนรู้อยุธยา)',
            'description' => 'แหล่งรวมหลักสูตร สื่อการเรียนรู้ และบริการดิจิทัลจังหวัดพระนครศรีอยุธยา',
            'url' => 'https://www.ayutt.me/tplus/#categories',
            'icon' => 'compass',
            'color' => '#047857',
            'category' => 'learning',
            'categories' => ['learning'],
            'sort_order' => 9,
            'featured' => 0,
            'meta' => [
                'tags' => 'Ayothaya T+, อยุธยา, สื่อการเรียนรู้, หลักสูตร, ออนไลน์, แหล่งเรียนรู้จังหวัด',
                'roles' => ['teacher', 'librarian', 'executive'],
                'system_type' => 'central',
                'login_hint' => 'ไม่ต้องล็อกอิน (เลือกหมวดหมู่เรียนได้ทันที)',
                'pinned' => false,
                'urgent_label' => '',
                'urgent_tone' => 'info',
                'guide_steps' => [
                    'เปิดหน้า Ayothaya T+ แล้วเลือกหมวดหมู่แหล่งเรียนรู้ที่ต้องการ',
                    'เปิดสื่อการสอนหรือหลักสูตรสำหรับใช้จัดกิจกรรมใน ศกร.ระดับตำบล',
                    'แชร์ลิงก์รายวิชาให้นักศึกษาและประชาชนเข้าศึกษาเพิ่มเติมได้ทันที',
                ],
                'guide_tip' => 'เป็นแหล่งสื่อการเรียนรู้เครือข่ายระดับจังหวัดพระนครศรีอยุธยา',
                'guide_video_url' => '',
            ],
        ],
        [
            'name' => 'ข้อมูลสถิติประชากร อ.เสนา (17 ตำบล)',
            'description' => 'ตรวจสอบสถิติประชากรรายตำบลและช่วงวัยของอำเภอเสนา เพื่อวางแผนจัดกลุ่มเป้าหมาย',
            'url' => '/population_stats.php',
            'icon' => 'chart-bar',
            'color' => '#10b981',
            'category' => 'learning',
            'categories' => ['learning', 'reports'],
            'sort_order' => 10,
            'featured' => 0,
            'meta' => [
                'tags' => 'สถิติประชากร, ข้อมูลประชากร, 17 ตำบล, กลุ่มเป้าหมาย, วางแผน, เสนา, ข้อมูลพื้นที่',
                'roles' => ['teacher', 'admin_finance', 'librarian', 'executive'],
                'system_type' => 'internal',
                'login_hint' => 'ไม่ต้องล็อกอิน (เปิดดูข้อมูลสถิติได้ทันที)',
                'pinned' => false,
                'urgent_label' => '',
                'urgent_tone' => 'info',
                'guide_steps' => [
                    'เปิดหน้าข้อมูลสถิติประชากรบนเว็บไซต์หน่วยงาน สกร.อ.เสนา',
                    'เลือกดูข้อมูลจำแนกรายตำบล ช่วงวัย และจำนวนประชากรเป้าหมาย',
                    'นำตัวเลขไปใช้ประกอบการเขียนโครงการ (กผ-04) และแผนปฏิบัติการประจำปี',
                ],
                'guide_tip' => 'ข้อมูลเชื่อมตรงจากหน้าสถิติประชากรของเว็บไซต์หลัก สกร.อ.เสนา',
                'guide_video_url' => '',
            ],
        ],
        [
            'name' => 'ระบบรายงานผลโครงการฝึกอาชีพ/พัฒนาสังคม',
            'description' => 'แบบฟอร์มบันทึกข้อมูลผู้เรียนหลักสูตรระยะสั้นและโครงการพัฒนาทักษะ',
            'url' => null,
            'icon' => 'apps',
            'color' => '#059669',
            'category' => 'learning',
            'categories' => ['learning'],
            'sort_order' => 5,
            'featured' => 0,
            'meta' => [
                'tags' => 'ฝึกอาชีพ, การศึกษาต่อเนื่อง, หลักสูตรระยะสั้น, พัฒนาสังคม, รายงานผลอาชีพ, กลุ่มสนใจ, ช่าง, เกษตร',
                'roles' => ['teacher', 'admin_finance', 'executive'],
                'system_type' => 'google',
                'login_hint' => 'ใช้อีเมล @dole.go.th',
                'pinned' => false,
                'urgent_label' => '',
                'urgent_tone' => 'info',
                'guide_steps' => [
                    'เตรียมรายชื่อผู้เข้าอบรม รูปภาพกิจกรรม และจำนวนชั่วโมงหลักสูตร',
                    'กรอกข้อมูลโครงการและเลือกประเภทหลักสูตรระยะสั้นในแบบฟอร์ม',
                    'แนบภาพถ่ายกิจกรรม 4 ภาพและกดยืนยันส่งรายงาน',
                ],
                'guide_tip' => 'ควรส่งรายงานผลภายใน 7 วันหลังเสร็จสิ้นการจัดกิจกรรมฝึกอาชีพ',
                'guide_video_url' => '',
            ],
        ],
        [
            'name' => 'ฐานข้อมูลแหล่งเรียนรู้และภูมิปัญญา (17 ตำบล)',
            'description' => 'ค้นหารายชื่อวิทยากร ปราชญ์ชาวบ้าน และแหล่งเรียนรู้ในอำเภอเสนา',
            'url' => null,
            'icon' => 'compass',
            'color' => '#10b981',
            'category' => 'learning',
            'categories' => ['learning'],
            'sort_order' => 6,
            'featured' => 0,
            'meta' => [
                'tags' => 'แหล่งเรียนรู้, ภูมิปัญญา, วิทยากร, 17 ตำบล, ปราชญ์ชาวบ้าน, เสนา, ศกร.ตำบล, เครือข่าย',
                'roles' => ['teacher', 'librarian', 'executive'],
                'system_type' => 'internal',
                'login_hint' => 'ไม่ต้องล็อกอิน',
                'pinned' => false,
                'urgent_label' => '',
                'urgent_tone' => 'info',
                'guide_steps' => [
                    'เลือกกรองตามตำบลทั้ง 17 ตำบล หรือเลือกสาขาความเชี่ยวชาญของวิทยากร',
                    'กดดูรายละเอียดข้อมูลติดต่อ ประวัติความเชี่ยวชาญ และพิกัดแหล่งเรียนรู้',
                    'หากต้องการเพิ่มรายชื่อภูมิปัญญาใหม่ ให้ส่งข้อมูลผ่านแบบฟอร์มปรับปรุงฐานข้อมูล',
                ],
                'guide_tip' => 'เปิดดูได้ทันทีไม่ต้องล็อกอิน สะดวกสำหรับหาวิทยากรสอนอาชีพในพื้นที่',
                'guide_video_url' => '',
            ],
        ],
        [
            'name' => 'ระบบห้องสมุดประชาชน',
            'description' => 'สืบค้นหนังสือ E-Library กิจกรรมส่งเสริมการอ่าน และสถิติผู้เข้าใช้บริการ',
            'url' => null,
            'icon' => 'book',
            'color' => '#047857',
            'category' => 'learning',
            'categories' => ['learning'],
            'sort_order' => 7,
            'featured' => 0,
            'meta' => [
                'tags' => 'ห้องสมุด, ห้องสมุดประชาชน, E-Library, หนังสือ, ส่งเสริมการอ่าน, บรรณารักษ์, สถิติผู้อ่าน, อัธยาศัย',
                'roles' => ['librarian', 'teacher', 'executive'],
                'system_type' => 'internal',
                'login_hint' => 'ไม่ต้องล็อกอิน (บรรณารักษ์ใช้รหัสเจ้าหน้าที่)',
                'pinned' => false,
                'urgent_label' => '',
                'urgent_tone' => 'info',
                'guide_steps' => [
                    'สืบค้นชื่อหนังสือหรือสื่อการอ่านออนไลน์จากช่องค้นหาได้ทันที',
                    'สำหรับบรรณารักษ์ ให้ล็อกอินเพื่อบันทึกสถิติผู้เข้าใช้บริการและกิจกรรมรักการอ่าน',
                    'ส่งออกรายงานสถิติประจำเดือนเพื่อใช้ประกอบการรายงานผู้บริหาร',
                ],
                'guide_tip' => 'แชร์ลิงก์ห้องสมุดให้นักศึกษาและประชาชนใช้งานได้โดยไม่ต้องสมัครสมาชิก',
                'guide_video_url' => '',
            ],
        ],

        // หมวดที่ 3: งานบริหารงานบุคคลและสำนักงาน (HR & Office) — key: staff
        [
            'name' => 'เว็บบริหารงานบุคคล (สกร.อ.เสนา)',
            'description' => 'ลงเวลาปฏิบัติงาน ยื่นใบลาออนไลน์ ตรวจสอบวันลาคงเหลือ และข้อมูลบุคลากร',
            'url' => null,
            'icon' => 'users',
            'color' => '#7c3aed',
            'category' => 'staff',
            'categories' => ['staff'],
            'sort_order' => 8,
            'featured' => 1,
            'meta' => [
                'tags' => 'ใบลา, ยื่นใบลา, ลาป่วย, ลากิจ, ลาพักผ่อน, ลงเวลา, เช็คชื่อ, บุคลากร, วันลาคงเหลือ, HR, ข้าราชการ, พนักงานราชการ',
                'roles' => ['teacher', 'admin_finance', 'librarian', 'executive'],
                'system_type' => 'internal',
                'login_hint' => 'ใช้เลขบัตรประชาชน 13 หลัก',
                'pinned' => true,
                'urgent_label' => 'ใช้งานทุกวัน',
                'urgent_tone' => 'info',
                'guide_steps' => [
                    'เข้าสู่ระบบด้วยเลขบัตรประชาชน 13 หลักและรหัสผ่านส่วนตัว',
                    'กดลงเวลาปฏิบัติงานประจำวัน หรือเลือกเมนู “ยื่นใบลาออนไลน์”',
                    'ระบุประเภทการลา วันที่ลา และแนบใบรับรองแพทย์ (กรณีลาป่วยเกินกำหนด)',
                    'ติดตามสถานะการอนุมัติจากผู้บริหารและตรวจวันลาคงเหลือได้ในหน้าเดียว',
                ],
                'guide_tip' => 'แนะนำกดติดดาว (★) เว็บนี้ไว้ในรายการโปรดเพื่อเข้าลงเวลาได้ในคลิกเดียวทุกเช้า',
                'guide_video_url' => '',
            ],
        ],
        [
            'name' => 'ระบบ Work from Home (สกร.อ.เสนา)',
            'description' => 'ลงเวลาและบันทึกผลการปฏิบัติงานนอกสถานที่ (WFH) สำหรับครูและบุคลากร',
            'url' => 'https://krumost.com/sena_work_from_home/login.php',
            'icon' => 'clipboard',
            'color' => '#7c3aed',
            'category' => 'staff',
            'categories' => ['staff'],
            'sort_order' => 15,
            'featured' => 1,
            'meta' => [
                'tags' => 'WFH, Work from Home, ปฏิบัติงานที่บ้าน, ลงเวลา, เช็คชื่อ, รายงานผลปฏิบัติงาน, ออนไลน์',
                'roles' => ['teacher', 'admin_finance', 'librarian', 'executive'],
                'system_type' => 'internal',
                'login_hint' => 'ใช้บัญชีผู้ใช้งานระบบ WFH สกร.อ.เสนา',
                'pinned' => true,
                'urgent_label' => 'ระบบพร้อมใช้งาน',
                'urgent_tone' => 'open',
                'guide_steps' => [
                    'เข้าสู่ระบบ Work from Home ด้วยชื่อผู้ใช้และรหัสผ่านส่วนตัว',
                    'บันทึกเวลาเริ่มปฏิบัติงานและรายละเอียดภารกิจประจำวัน',
                    'แนบภาพหลักฐานการทำงานและกดส่งรายงานให้ผู้บริหารรับทราบ',
                ],
                'guide_tip' => 'ระบบจริงพร้อมใช้งานทันที ปักดาว (★) ไว้เพื่อเข้าลงเวลาได้สะดวก',
                'guide_video_url' => '',
            ],
        ],
        [
            'name' => 'E-Office (ระบบสารบรรณอิเล็กทรอนิกส์)',
            'description' => 'รับ-ส่งหนังสือราชการ ตรวจสอบหนังสือเวียน และเกษียณหนังสือออนไลน์',
            'url' => 'http://183.88.252.5/e-mis/index.php',
            'icon' => 'file-text',
            'color' => '#6d28d9',
            'category' => 'staff',
            'categories' => ['staff'],
            'sort_order' => 16,
            'featured' => 1,
            'meta' => [
                'tags' => 'E-Office, สารบรรณ, หนังสือราชการ, หนังสือเวียน, รับส่งหนังสือ, e-mis, ธุรการ',
                'roles' => ['teacher', 'admin_finance', 'librarian', 'executive'],
                'system_type' => 'central',
                'login_hint' => 'ใช้ชื่อผู้ใช้และรหัสผ่าน E-Office',
                'pinned' => true,
                'urgent_label' => 'ใช้งานทุกวัน',
                'urgent_tone' => 'info',
                'guide_steps' => [
                    'เข้าสู่ระบบ E-Office ด้วยบัญชีงานสารบรรณของตนเองหรือกลุ่มงาน',
                    'ตรวจสอบกล่องหนังสือเข้าประจำวันและเปิดอ่านไฟล์แนบ PDF',
                    'กดรับทราบหรือส่งต่อหนังสือตามสายงานพร้อมบันทึกรายละเอียด',
                ],
                'guide_tip' => 'ควรตรวจสอบหนังสือเข้าเป็นประจำทุกวันทำการเพื่อไม่พลาดหนังสือด่วน',
                'guide_video_url' => '',
            ],
        ],
        [
            'name' => 'E-Salary (สลิปเงินเดือนออนไลน์)',
            'description' => 'ตรวจสอบและพิมพ์ใบรับรองเงินเดือนและสลิปเงินเดือนประจำเดือนออนไลน์',
            'url' => 'http://183.88.252.5/e_salary/slip_for_you.php',
            'icon' => 'certificate',
            'color' => '#8b5cf6',
            'category' => 'staff',
            'categories' => ['staff'],
            'sort_order' => 17,
            'featured' => 0,
            'meta' => [
                'tags' => 'E-Salary, สลิปเงินเดือน, เงินเดือน, ใบรับรองเงินเดือน, การเงิน, ภาษี, บุคลากร',
                'roles' => ['teacher', 'admin_finance', 'librarian', 'executive'],
                'system_type' => 'central',
                'login_hint' => 'ใช้เลขบัตรประชาชน 13 หลัก / รหัสผ่าน E-Salary',
                'pinned' => false,
                'urgent_label' => '',
                'urgent_tone' => 'info',
                'guide_steps' => [
                    'เข้าสู่ระบบ E-Salary ด้วยเลขบัตรประชาชนและรหัสผ่านส่วนตัว',
                    'เลือกปี พ.ศ. และเดือนที่ต้องการตรวจสอบรายละเอียดรายได้และรายการหัก',
                    'กดดาวน์โหลดหรือพิมพ์สลิปเงินเดือนเป็นไฟล์ PDF เก็บไว้ใช้งาน',
                ],
                'guide_tip' => 'ตรวจสอบรายการโอนเงินเดือนและดาวน์โหลดสลิปย้อนหลังได้ตลอดเวลา',
                'guide_video_url' => '',
            ],
        ],
        [
            'name' => 'คลังคำสั่งอำเภอเสนา',
            'description' => 'ค้นหาและดาวน์โหลดคำสั่งแต่งตั้ง คำสั่งปฏิบัติหน้าที่ราชการทั้งหมด',
            'url' => '/downloads.php',
            'icon' => 'file-text',
            'color' => '#6d28d9',
            'category' => 'staff',
            'categories' => ['staff'],
            'sort_order' => 9,
            'featured' => 0,
            'meta' => [
                'tags' => 'คำสั่ง, คลังคำสั่ง, คำสั่งแต่งตั้ง, คำสั่งปฏิบัติหน้าที่, หนังสือเวียน, เลขคำสั่ง, ดาวน์โหลดคำสั่ง',
                'roles' => ['teacher', 'admin_finance', 'librarian', 'executive'],
                'system_type' => 'google',
                'login_hint' => 'ไม่ต้องล็อกอิน (เปิดดูด้วยลิงก์หน่วยงาน)',
                'pinned' => false,
                'urgent_label' => '',
                'urgent_tone' => 'info',
                'guide_steps' => [
                    'เลือกปีงบประมาณหรือปี พ.ศ. ที่ต้องการค้นหาคำสั่ง',
                    'ใช้ช่องค้นหาพิมพ์เลขที่คำสั่ง ชื่อโครงการ หรือชื่อผู้ได้รับแต่งตั้ง',
                    'กดเปิดดูหรือดาวน์โหลดไฟล์ PDF เพื่อนำไปแนบประกอบผลงานและ วPA',
                ],
                'guide_tip' => 'คำสั่งใหม่จะถูกอัปโหลดเข้าคลังทันทีหลังผู้บริหารลงนาม',
                'guide_video_url' => '',
            ],
        ],
        [
            'name' => 'ระบบขออนุญาตไปราชการและตารางเวร',
            'description' => 'แจ้งไปราชการนอกพื้นที่ และตรวจสอบตารางเวรยามรักษาการณ์',
            'url' => null,
            'icon' => 'clipboard',
            'color' => '#8b5cf6',
            'category' => 'staff',
            'categories' => ['staff'],
            'sort_order' => 10,
            'featured' => 0,
            'meta' => [
                'tags' => 'ไปราชการ, ขออนุญาตไปราชการ, ตารางเวร, เวรยาม, เวรรักษาการณ์, นอกพื้นที่, สลับเวร',
                'roles' => ['teacher', 'admin_finance', 'librarian', 'executive'],
                'system_type' => 'internal',
                'login_hint' => 'ใช้เลขบัตรประชาชน 13 หลัก',
                'pinned' => false,
                'urgent_label' => '',
                'urgent_tone' => 'info',
                'guide_steps' => [
                    'เข้าสู่ระบบแล้วเลือกเมนูขออนุญาตไปราชการ หรือดูปฏิทินตารางเวรประจำเดือน',
                    'กรอกสถานที่ วันเวลา วัตถุประสงค์ และแนบหนังสือเชิญ (ถ้ามี)',
                    'บันทึกส่งเพื่อขออนุมัติล่วงหน้าและพิมพ์ใบขออนุญาตเก็บไว้เป็นหลักฐาน',
                ],
                'guide_tip' => 'กรุณาส่งคำขอไปราชการล่วงหน้าอย่างน้อย 1 วันทำการ ยกเว้นกรณีเร่งด่วน',
                'guide_video_url' => '',
            ],
        ],
        [
            'name' => 'ระบบจองห้องประชุมและยานพาหนะ',
            'description' => 'เช็กคิวการใช้ห้องประชุมและจองรถราชการของ สกร.อ.เสนา',
            'url' => null,
            'icon' => 'apps',
            'color' => '#7c3aed',
            'category' => 'staff',
            'categories' => ['staff'],
            'sort_order' => 11,
            'featured' => 0,
            'meta' => [
                'tags' => 'จองห้องประชุม, ห้องประชุม, ยานพาหนะ, จองรถ, รถราชการ, คิวรถ, คิวห้องประชุม',
                'roles' => ['teacher', 'admin_finance', 'librarian', 'executive'],
                'system_type' => 'google',
                'login_hint' => 'ใช้อีเมล @dole.go.th',
                'pinned' => false,
                'urgent_label' => '',
                'urgent_tone' => 'info',
                'guide_steps' => [
                    'ตรวจสอบตารางคิวว่างของห้องประชุมหรือรถราชการในวันที่ต้องการ',
                    'กรอกแบบฟอร์มจองพร้อมระบุวัน เวลา จำนวนผู้เข้าร่วม และจุดหมาย',
                    'รอการยืนยันจากงานธุรการและตรวจสอบสถานะคิวบนปฏิทินกลาง',
                ],
                'guide_tip' => 'หากยกเลิกการใช้งาน กรุณาแจ้งงานอำนวยการทันทีเพื่อคืนคิวให้เพื่อนร่วมงาน',
                'guide_video_url' => '',
            ],
        ],

        // หมวดที่ 4: งานแผนงาน งบประมาณ และประกันคุณภาพ (SAR) — key: reports
        [
            'name' => 'ระบบจัดเก็บข้อมูล SAR',
            'description' => 'อัปโหลดหลักฐานร่องรอยตามมาตรฐานและประเด็นการประเมินประกันคุณภาพ',
            'url' => null,
            'icon' => 'chart-bar',
            'color' => '#d97706',
            'category' => 'reports',
            'categories' => ['reports'],
            'sort_order' => 12,
            'featured' => 1,
            'meta' => [
                'tags' => 'SAR, ประกันคุณภาพ, ประกันคุณภาพการศึกษา, ร่องรอย, หลักฐาน, มาตรฐาน, ประเมิน, ตัวชี้วัด, รายงานตนเอง',
                'roles' => ['teacher', 'admin_finance', 'librarian', 'executive'],
                'system_type' => 'google',
                'login_hint' => 'ใช้อีเมล @dole.go.th',
                'pinned' => true,
                'urgent_label' => 'ด่วน! ส่งภายใน 20 ธ.ค.',
                'urgent_tone' => 'urgent',
                'guide_steps' => [
                    'เลือกมาตรฐานและประเด็นการพิจารณาที่ได้รับมอบหมาย',
                    'ตั้งชื่อไฟล์ให้ชัดเจนตามรหัสตัวชี้วัด (เช่น 1.1_ชื่อกิจกรรม_ตำบล)',
                    'อัปโหลดไฟล์ PDF หรือภาพหลักฐานลงในโฟลเดอร์ให้ครบถ้วน',
                    'เช็กสถานะความครบถ้วนในตารางติดตาม SAR ประจำปี',
                ],
                'guide_tip' => 'แนะนำรวมภาพกิจกรรมและคำอธิบายเป็นไฟล์ PDF 1 ไฟล์ต่อ 1 โครงการเพื่อความเรียบร้อย',
                'guide_video_url' => '',
            ],
        ],
        [
            'name' => 'ระบบจัดทำโครงการและรายงานผล',
            'description' => 'แบบฟอร์มเสนอโครงการ (กผ-04) และแบบฟอร์มรายงานผล 5 บท พร้อมดูรายงานผลงาน',
            'url' => '/qualification_learning.php',
            'icon' => 'clipboard',
            'color' => '#ea580c',
            'category' => 'reports',
            'categories' => ['reports', 'forms'],
            'sort_order' => 13,
            'featured' => 1,
            'meta' => [
                'tags' => 'กผ-04, กผ04, โครงการ, เสนอโครงการ, รายงานผล, 5 บท, แผนงาน, งบประมาณ, แผนปฏิบัติการ',
                'roles' => ['teacher', 'admin_finance', 'librarian', 'executive'],
                'system_type' => 'google',
                'login_hint' => 'ใช้อีเมล @dole.go.th',
                'pinned' => true,
                'urgent_label' => 'เปิดส่งโครงการ กผ-04',
                'urgent_tone' => 'urgent',
                'guide_steps' => [
                    'ดาวน์โหลดแบบฟอร์มเสนอโครงการ (กผ-04) เวอร์ชันล่าสุดประจำปีงบประมาณ',
                    'กรอกรายละเอียดกิจกรรม งบประมาณ และกลุ่มเป้าหมายให้ครบถ้วน',
                    'ส่งไฟล์เพื่อให้งานแผนงานตรวจสอบก่อนเสนอผู้บริหารอนุมัติ',
                    'หลังจัดกิจกรรมเสร็จ ให้อัปโหลดรายงานผล 5 บทพร้อมภาพกิจกรรมในระบบเดียวกัน',
                ],
                'guide_tip' => 'ตรวจสอบรหัสงบประมาณและยอดเงินให้ตรงกับแผนปฏิบัติการก่อนส่งทุกครั้ง',
                'guide_video_url' => '',
            ],
        ],
        [
            'name' => 'E-Budget (ระบบบริหารงบประมาณ)',
            'description' => 'ตรวจสอบแผนการใช้จ่ายงบประมาณและติดตามสถานะการจัดสรรงบประมาณ',
            'url' => 'http://183.88.252.5/budget69/',
            'icon' => 'chart-bar',
            'color' => '#ea580c',
            'category' => 'reports',
            'categories' => ['reports'],
            'sort_order' => 23,
            'featured' => 0,
            'meta' => [
                'tags' => 'E-Budget, งบประมาณ, แผนงาน, การเงิน, เบิกจ่าย, budget69, แผนการใช้จ่าย',
                'roles' => ['admin_finance', 'executive', 'teacher'],
                'system_type' => 'central',
                'login_hint' => 'ใช้บัญชีผู้ใช้งาน E-Budget ของหน่วยงาน',
                'pinned' => false,
                'urgent_label' => '',
                'urgent_tone' => 'info',
                'guide_steps' => [
                    'ล็อกอินเข้าสู่ระบบ E-Budget ด้วยบัญชีงานแผนงานและการเงิน',
                    'ตรวจสอบวงเงินคงเหลือตามแผนงานและโครงการประจำปีงบประมาณ',
                    'ติดตามสถานะการเบิกจ่ายและส่งออกสรุปรายงานให้ผู้บริหาร',
                ],
                'guide_tip' => 'เชื่อมตรงกับระบบงบประมาณจริงที่ใช้ในเว็บไซต์ สกร.อ.เสนา',
                'guide_video_url' => '',
            ],
        ],
        [
            'name' => 'งานพัสดุ การเงิน และล้างเงินยืม',
            'description' => 'ขออนุมัติจัดซื้อจัดจ้าง เอกสารส่งใช้เงินยืม (แบบ 8500) และสถานะเบิกจ่าย',
            'url' => null,
            'icon' => 'file-text',
            'color' => '#b45309',
            'category' => 'reports',
            'categories' => ['reports', 'forms'],
            'sort_order' => 14,
            'featured' => 0,
            'meta' => [
                'tags' => 'พัสดุ, การเงิน, ล้างเงินยืม, แบบ 8500, 8500, เบิกจ่าย, จัดซื้อจัดจ้าง, สัญญายืมเงิน, ใบสำคัญรับเงิน, ใบเสร็จ',
                'roles' => ['teacher', 'admin_finance', 'librarian', 'executive'],
                'system_type' => 'google',
                'login_hint' => 'ใช้อีเมล @dole.go.th',
                'pinned' => false,
                'urgent_label' => '',
                'urgent_tone' => 'info',
                'guide_steps' => [
                    'เลือกชุดแบบฟอร์มตามประเภทงาน (จัดซื้อจัดจ้าง / ยืมเงิน / ส่งใช้เงินยืมแบบ 8500)',
                    'ตรวจสอบรายการเอกสารแนบ เช่น ใบเสร็จรับเงิน ใบสำคัญรับเงิน และสำเนาบัตร',
                    'ตรวจสอบสถานะการเบิกจ่ายและวันครบกำหนดส่งใช้เงินยืมในตารางติดตาม',
                ],
                'guide_tip' => 'ต้องส่งเอกสารล้างเงินยืมภายในกำหนด 15 วันหลังเสร็จสิ้นโครงการ',
                'guide_video_url' => '',
            ],
        ],
        [
            'name' => 'SENA Asset (ทะเบียนครุภัณฑ์)',
            'description' => 'ตรวจสอบทะเบียนครุภัณฑ์ การเบิกยืม และรายงานสถานะพัสดุ สกร.อ.เสนา',
            'url' => 'https://krumost.com/SENA_Asset/login.php',
            'icon' => 'building',
            'color' => '#d97706',
            'category' => 'reports',
            'categories' => ['reports', 'staff'],
            'sort_order' => 15,
            'featured' => 1,
            'meta' => [
                'tags' => 'SENA Asset, ครุภัณฑ์, พัสดุ, ทะเบียนครุภัณฑ์, ตรวจนับครุภัณฑ์, QR ครุภัณฑ์, ยืมคืนอุปกรณ์',
                'roles' => ['admin_finance', 'teacher', 'librarian', 'executive'],
                'system_type' => 'internal',
                'login_hint' => 'ใช้บัญชีผู้ใช้งาน SENA Asset',
                'pinned' => true,
                'urgent_label' => 'ระบบพร้อมใช้งาน',
                'urgent_tone' => 'open',
                'guide_steps' => [
                    'กดเข้าสู่ระบบ SENA Asset ด้วยชื่อผู้ใช้และรหัสผ่านที่ได้รับจากงานพัสดุ',
                    'ค้นหาครุภัณฑ์ตามรหัสครุภัณฑ์ ชื่อรายการ หรือสถานที่จัดเก็บ (ศกร.ตำบล)',
                    'บันทึกการตรวจสอบสภาพประจำปีหรือแจ้งซ่อมครุภัณฑ์ผ่านหน้าเว็บได้ทันที',
                ],
                'guide_tip' => 'สามารถสแกน QR Code ที่ติดอยู่บนตัวครุภัณฑ์เพื่อเปิดดูประวัติได้ทันที',
                'guide_video_url' => '',
            ],
        ],

        // หมวดที่ 5: ระบบส่วนกลางและหน่วยงานต้นสังกัด (สกร. / ศธ.) — key: management
        [
            'name' => 'ระบบ DMIS',
            'description' => 'ระบบฐานข้อมูลการบริหารจัดการ กรมส่งเสริมการเรียนรู้',
            'url' => null,
            'icon' => 'chart-bar',
            'color' => '#dc2626',
            'category' => 'management',
            'categories' => ['management'],
            'sort_order' => 16,
            'featured' => 0,
            'meta' => [
                'tags' => 'DMIS, ฐานข้อมูล, กรมส่งเสริมการเรียนรู้, รายงานส่วนกลาง, ข้อมูลพื้นฐาน, ศธ., รายงานผลการดำเนินงาน',
                'roles' => ['teacher', 'admin_finance', 'librarian', 'executive'],
                'system_type' => 'central',
                'login_hint' => 'ใช้รหัสสถานศึกษา / บัญชี DMIS',
                'pinned' => false,
                'urgent_label' => '',
                'urgent_tone' => 'info',
                'guide_steps' => [
                    'ล็อกอินเข้าสู่ระบบ DMIS ด้วยรหัสผู้ใช้งานของหน่วยงานหรือบัญชีที่ได้รับสิทธิ์',
                    'เลือกหมวดรายงานข้อมูลพื้นฐาน กิจกรรม หรือผลผลิตตามรอบไตรมาส',
                    'ตรวจสอบความถูกต้องของตัวเลขและกดยืนยันส่งข้อมูลให้ส่วนกลาง',
                ],
                'guide_tip' => 'ควรบันทึกข้อมูลก่อนวันปิดระบบอย่างน้อย 2 วันเพื่อเลี่ยงความหนาแน่นของเซิร์ฟเวอร์',
                'guide_video_url' => '',
            ],
        ],
        [
            'name' => 'ระบบประเมินวิทยฐานะ (DPA)',
            'description' => 'ส่งข้อตกลงในการพัฒนางาน (วPA) และคำขอมีหรือเลื่อนวิทยฐานะ',
            'url' => null,
            'icon' => 'certificate',
            'color' => '#e11d48',
            'category' => 'management',
            'categories' => ['management'],
            'sort_order' => 17,
            'featured' => 0,
            'meta' => [
                'tags' => 'DPA, วPA, วิทยฐานะ, ประเมินวิทยฐานะ, ชำนาญการ, ชำนาญการพิเศษ, ก.ค.ศ., ข้อตกลงในการพัฒนางาน',
                'roles' => ['teacher', 'executive'],
                'system_type' => 'central',
                'login_hint' => 'ใช้เลขบัตรประชาชน 13 หลัก (บัญชี DPA)',
                'pinned' => false,
                'urgent_label' => '',
                'urgent_tone' => 'info',
                'guide_steps' => [
                    'เข้าสู่ระบบ DPA ของสำนักงาน ก.ค.ศ. ด้วยเลขบัตรประชาชน 13 หลัก',
                    'ตรวจสอบรอบการประเมินข้อตกลงในการพัฒนางาน (วPA) และประวัติส่วนตัว',
                    'อัปโหลดไฟล์ PDF แผนการจัดการเรียนรู้ คลิปการสอน และผลลัพธ์ผู้เรียนตามเกณฑ์',
                ],
                'guide_tip' => 'ตรวจสอบขนาดไฟล์ PDF และความคมชัดของคลิปวิดีโอให้เป็นไปตามเกณฑ์ DPA ก่อนอัปโหลด',
                'guide_video_url' => '',
            ],
        ],
        [
            'name' => 'เว็บไซต์ สกร.ประจำจังหวัดพระนครศรีอยุธยา',
            'description' => 'ติดตามหนังสือราชการ คำสั่ง และข่าวประชาสัมพันธ์ระดับจังหวัด',
            'url' => null,
            'icon' => 'building',
            'color' => '#be123c',
            'category' => 'management',
            'categories' => ['management'],
            'sort_order' => 18,
            'featured' => 0,
            'meta' => [
                'tags' => 'สกร.จังหวัด, พระนครศรีอยุธยา, อยุธยา, หนังสือราชการ, หนังสือเวียนจังหวัด, ข่าวจังหวัด',
                'roles' => ['teacher', 'admin_finance', 'librarian', 'executive'],
                'system_type' => 'central',
                'login_hint' => 'ไม่ต้องล็อกอิน',
                'pinned' => false,
                'urgent_label' => '',
                'urgent_tone' => 'info',
                'guide_steps' => [
                    'เปิดหน้าเว็บไซต์ สกร.ประจำจังหวัดพระนครศรีอยุธยา',
                    'ไปที่เมนู “หนังสือราชการ” หรือ “ข่าวประชาสัมพันธ์” เพื่อเช็กประกาศล่าสุด',
                    'กดดาวน์โหลดเอกสารแนบเพื่อนำไปดำเนินการในระดับอำเภอและตำบล',
                ],
                'guide_tip' => 'สามารถเปิดดูหนังสือราชการได้ทันทีโดยไม่ต้องเข้าสู่ระบบ',
                'guide_video_url' => '',
            ],
        ],
        [
            'name' => 'เว็บไซต์กรมส่งเสริมการเรียนรู้ (สกร.)',
            'description' => 'ระเบียบ ประกาศ นโยบาย และแนวทางการดำเนินงานจากส่วนกลาง',
            'url' => null,
            'icon' => 'building',
            'color' => '#9f1239',
            'category' => 'management',
            'categories' => ['management'],
            'sort_order' => 19,
            'featured' => 0,
            'meta' => [
                'tags' => 'กรมส่งเสริมการเรียนรู้, สกร., กระทรวงศึกษาธิการ, ศธ., ระเบียบ, ประกาศ, นโยบาย, กฎหมาย, dole',
                'roles' => ['teacher', 'admin_finance', 'librarian', 'executive'],
                'system_type' => 'central',
                'login_hint' => 'ไม่ต้องล็อกอิน',
                'pinned' => false,
                'urgent_label' => '',
                'urgent_tone' => 'info',
                'guide_steps' => [
                    'เข้าสู่เว็บไซต์หลักของกรมส่งเสริมการเรียนรู้ (สกร.)',
                    'ค้นหาระเบียบ กฎกระทรวง แนวปฏิบัติ หรือข่าวประกาศจากส่วนกลาง',
                    'ดาวน์โหลดเอกสารนโยบายและคู่มือมาตรฐานล่าสุดเพื่ออ้างอิงการทำงาน',
                ],
                'guide_tip' => 'แหล่งอ้างอิงทางการสำหรับระเบียบและนโยบายล่าสุดของกรมส่งเสริมการเรียนรู้',
                'guide_video_url' => '',
            ],
        ],

        // หมวดที่ 6: คลังแบบฟอร์มและเครื่องมือช่วยงานครู (Templates & Tools) — key: forms
        [
            'name' => 'ศูนย์รวมแบบฟอร์มราชการ (พร้อมแก้ไข)',
            'description' => 'ไฟล์ Word/Excel ล่าสุด เช่น แบบใบลา บันทึกข้อความ เอกสารคำสั่ง และใบสำคัญรับเงิน',
            'url' => '/downloads.php',
            'icon' => 'file-text',
            'color' => '#0891b2',
            'category' => 'forms',
            'categories' => ['forms'],
            'sort_order' => 20,
            'featured' => 0,
            'meta' => [
                'tags' => 'แบบฟอร์ม, แบบฟอร์มราชการ, Word, Excel, บันทึกข้อความ, ใบสำคัญรับเงิน, ขออนุญาต, ตราครุฑ, เทมเพลต, ใบลา, หนังสือราชการ',
                'roles' => ['teacher', 'admin_finance', 'librarian', 'executive'],
                'system_type' => 'google',
                'login_hint' => 'ไม่ต้องล็อกอิน (ดาวน์โหลดไฟล์ได้ทันที)',
                'pinned' => false,
                'urgent_label' => '',
                'urgent_tone' => 'info',
                'guide_steps' => [
                    'เลือกหมวดหมู่แบบฟอร์ม (งานสารบรรณ / การเงิน / บุคลากร / โครงการ)',
                    'กดดาวน์โหลดไฟล์ .docx หรือ .xlsx เวอร์ชันล่าสุดลงเครื่อง',
                    'แก้ไขข้อความด้วยฟอนต์ TH Sarabun New ตามระเบียบงานสารบรรณก่อนสั่งพิมพ์',
                ],
                'guide_tip' => 'ทุกแบบฟอร์มจัดระยะขอบและหัวกระดาษครุฑตามระเบียบสารบรรณเรียบร้อยแล้ว',
                'guide_video_url' => '',
            ],
        ],
        [
            'name' => 'ศูนย์บริการประชาชน / แจ้งปัญหา',
            'description' => 'ส่งคำร้อง สอบถามข้อมูล แจ้งปัญหาการใช้งาน และติดตามสถานะด้วยรหัสติดตาม',
            'url' => '/services.php',
            'icon' => 'clipboard',
            'color' => '#0891b2',
            'category' => 'forms',
            'categories' => ['forms', 'staff'],
            'sort_order' => 30,
            'featured' => 0,
            'meta' => [
                'tags' => 'ศูนย์บริการประชาชน, แจ้งปัญหา, ส่งคำร้อง, ติดตามสถานะ, สอบถาม, ช่วยเหลือ, Support',
                'roles' => ['teacher', 'admin_finance', 'librarian', 'executive'],
                'system_type' => 'internal',
                'login_hint' => 'ไม่ต้องล็อกอิน (รับรหัสติดตามสถานะทันที)',
                'pinned' => false,
                'urgent_label' => '',
                'urgent_tone' => 'info',
                'guide_steps' => [
                    'เปิดหน้าศูนย์บริการประชาชนแล้วเลือกประเภทข้อความหรือปัญหาที่ต้องการแจ้ง',
                    'กรอกรายละเอียดพร้อมเบอร์โทรหรืออีเมลสำหรับติดต่อกลับแล้วกดส่งคำร้อง',
                    'จดรหัสติดตามสถานะที่ระบบแสดง เพื่อนำกลับมาตรวจสอบความคืบหน้าได้ตลอดเวลา',
                ],
                'guide_tip' => 'ข้อความจะแจ้งเตือนตรงไปยังผู้ดูแลระบบ สกร.อ.เสนา โดยอัตโนมัติ',
                'guide_video_url' => '',
            ],
        ],
        [
            'name' => 'เครื่องมือช่วยสร้างสื่อและใบงาน',
            'description' => 'รวมลิงก์ AI สร้างสื่อ แอปสร้าง QR Code ย่อลิงก์ และทำเกียรติบัตรออนไลน์',
            'url' => null,
            'icon' => 'apps',
            'color' => '#0e7490',
            'category' => 'forms',
            'categories' => ['forms', 'learning'],
            'sort_order' => 21,
            'featured' => 0,
            'meta' => [
                'tags' => 'เครื่องมือ, AI, QR Code, คิวอาร์โค้ด, ย่อลิงก์, เกียรติบัตร, เกียรติบัตรออนไลน์, สื่อการสอน, ใบงาน, Canva, แอปช่วยสอน',
                'roles' => ['teacher', 'librarian', 'admin_finance'],
                'system_type' => 'google',
                'login_hint' => 'ไม่ต้องล็อกอิน (บางเครื่องมือใช้บัญชี Google)',
                'pinned' => false,
                'urgent_label' => '',
                'urgent_tone' => 'info',
                'guide_steps' => [
                    'เลือกเครื่องมือที่ต้องการใช้งาน เช่น สร้าง QR Code ย่อลิงก์ หรือสร้างเกียรติบัตร',
                    'วางลิงก์หรืออัปโหลดรายชื่อผู้เข้าอบรมตามคำแนะนำของเครื่องมือนั้น',
                    'ดาวน์โหลดภาพหรือไฟล์ PDF ไปใช้ประกอบการสอนและส่งในกลุ่ม LINE ได้ทันที',
                ],
                'guide_tip' => 'ใช้เครื่องมือย่อลิงก์และ QR Code ร่วมกันเพื่อให้ผู้เรียนเข้าลิงก์ได้ง่ายขึ้น',
                'guide_video_url' => '',
            ],
        ],
    ];
}
