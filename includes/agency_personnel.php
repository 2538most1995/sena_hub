<?php
/**
 * ระบบข้อมูลบุคลากรและผังโครงสร้างบุคลากร สกร.ระดับอำเภอเสนา
 * รองรับ 4 ระดับ (ผู้บริหาร / ข้าราชการ / พนักงานราชการ / จ้างเหมาบริการ)
 * พร้อมตำบลที่รับผิดชอบ กลุ่มเรียนที่รับผิดชอบ ข้อมูลติดต่อ และการจัดการหลังบ้านเต็มรูปแบบ
 */

function agencyPersonnelTiers(): array {
    return [
        'executive' => [
            'label' => 'ผู้บริหารสถานศึกษา',
            'short' => 'ผู้บริหาร',
            'banner' => 'ผู้บริหารสถานศึกษา',
            'order' => 1,
        ],
        'civil_servant' => [
            'label' => 'ข้าราชการครูและบุคลากรทางการศึกษา',
            'short' => 'ข้าราชการ',
            'banner' => 'ข้าราชการ',
            'order' => 2,
        ],
        'employee' => [
            'label' => 'พนักงานราชการ / ครูศูนย์การเรียนรู้และเจ้าหน้าที่',
            'short' => 'พนักงานราชการ',
            'banner' => 'พนักงานราชการ / ครูศูนย์การเรียนรู้',
            'order' => 3,
        ],
        'contractor' => [
            'label' => 'จ้างเหมาบริการ',
            'short' => 'จ้างเหมาบริการ',
            'banner' => 'จ้างเหมาบริการ',
            'order' => 4,
        ],
    ];
}

function agencyPersonnelThemes(): array {
    return [
        // โทนสะอาด / ราชพิธีพื้นสว่าง (4 โทน)
        'purple-ivory' => [
            'label' => 'ม่วง–งาช้างราชพิธี',
            'group' => 'light',
            'swatch' => 'linear-gradient(135deg,#581c87 0%,#fffdf7 55%,#f3ead8 100%)',
            'ring' => '#c99a3e',
        ],
        'clean_white' => [
            'label' => 'ขาวสะอาด–ม่วง สกร.',
            'group' => 'light',
            'swatch' => '#ffffff',
            'ring' => '#7c3aed',
        ],
        'clean_ivory' => [
            'label' => 'ครีมงาช้าง–ทอง',
            'group' => 'light',
            'swatch' => '#faf3e0',
            'ring' => '#c89b3c',
        ],
        'clean_lavender' => [
            'label' => 'ม่วงอ่อน–พาสเทล',
            'group' => 'light',
            'swatch' => '#ede4ff',
            'ring' => '#6d28d9',
        ],
        // โทนเข้ม — ลายไทยวิจิตร & มินิมอล (8 โทน)
        'royal-purple' => [
            'label' => 'ม่วงทองหลวง (Royal Amethyst)',
            'group' => 'dark',
            'swatch' => 'linear-gradient(135deg,#4a148c 0%,#1e0533 100%)',
            'ring' => '#fcf6ba',
        ],
        'orchid-purple' => [
            'label' => 'ม่วงกล้วยไม้ทอง',
            'group' => 'dark',
            'swatch' => 'linear-gradient(135deg,#9d4edd 0%,#5a189a 100%)',
            'ring' => '#fff6cc',
        ],
        'lotus-purple' => [
            'label' => 'ม่วงชมพูบัวหลวง',
            'group' => 'dark',
            'swatch' => 'linear-gradient(135deg,#9d2687 0%,#4a0e4e 100%)',
            'ring' => '#fcf6ba',
        ],
        'lai-rod-nam' => [
            'label' => 'ดำลายรดน้ำอยุธยา',
            'group' => 'dark',
            'swatch' => 'linear-gradient(135deg,#292214 0%,#050505 100%)',
            'ring' => '#ebd078',
        ],
        'crimson' => [
            'label' => 'แดงชาดราชสำนัก',
            'group' => 'dark',
            'swatch' => 'linear-gradient(135deg,#8c1111 0%,#3b0505 100%)',
            'ring' => '#fcf6ba',
        ],
        'sapphire' => [
            'label' => 'น้ำเงินไพลินทอง',
            'group' => 'dark',
            'swatch' => 'linear-gradient(135deg,#1d4ed8 0%,#0a1c40 100%)',
            'ring' => '#fcf6ba',
        ],
        'emerald' => [
            'label' => 'เขียวมรกตทอง',
            'group' => 'dark',
            'swatch' => 'linear-gradient(135deg,#15803d 0%,#06291c 100%)',
            'ring' => '#fcf6ba',
        ],
        'clean_slate' => [
            'label' => 'เทาดำมินิมอล',
            'group' => 'dark',
            'swatch' => '#1e293b',
            'ring' => '#94a3b8',
        ],
    ];
}

function agencyPersonnelLayouts(): array {
    return [
        '4col' => 'การ์ดละเอียด (4 คอลัมน์ — อ่านตำบลและกลุ่มเรียนชัด)',
        '6x3' => 'มาตรฐานลายไทย (6 คอลัมน์)',
        '9x2' => 'พาโนรามา (9 คอลัมน์ — สำหรับบอร์ดขนาดใหญ่)',
        'wings' => 'แบ่งปีกซ้าย–ขวา + เสาดอกบัวทองกลาง',
        'horizontal' => 'การ์ดแนวนอนทันสมัย (3 คอลัมน์)',
    ];
}

function agencyPersonnelFrameStyles(): array {
    return [
        'arch' => 'ซุ้มยอดไทย (Thai Arch)',
        'medallion' => 'วงกลมลายทอง (Medallion)',
        'oval' => 'วงรีราชพิธี (Imperial Oval)',
        'square' => 'สี่เหลี่ยมมุขกนก (Kanok Square)',
    ];
}

function agencyPersonnelPatternLevels(): array {
    return [
        'rich' => 'ลายไทยจัดเต็ม',
        'medium' => 'ปานกลาง',
        'minimal' => 'เรียบหรูสำหรับพิมพ์',
    ];
}

function agencyPersonnelNormalizeTheme(string $theme): string {
    $aliases = [
        'purple' => 'royal-purple',
        'navy' => 'sapphire',
        'green' => 'emerald',
    ];
    if (isset($aliases[$theme])) $theme = $aliases[$theme];
    $themes = agencyPersonnelThemes();
    return isset($themes[$theme]) ? $theme : 'royal-purple';
}

function agencyPersonnelNormalizeLayout(string $layout): string {
    if ($layout === '6col') $layout = '6x3';
    $layouts = agencyPersonnelLayouts();
    return isset($layouts[$layout]) ? $layout : '4col';
}

function agencyPersonnelSubdistrictSuggestions(): array {
    return [
        'สกร.ระดับอำเภอเสนา',
        'ห้องสมุดประชาชน “เฉลิมราชกุมารี” อำเภอเสนา',
        'ศกร.ระดับตำบลเสนา',
        'ศกร.ระดับตำบลบ้านแพน',
        'ศกร.ระดับตำบลเจ้าเจ็ด',
        'ศกร.ระดับตำบลสามกอ',
        'ศกร.ระดับตำบลบางนมโค',
        'ศกร.ระดับตำบลหัวเวียง',
        'ศกร.ระดับตำบลมารวิชัย',
        'ศกร.ระดับตำบลบ้านโพธิ์',
        'ศกร.ระดับตำบลรางจรเข้',
        'ศกร.ระดับตำบลบ้านกระทุ่ม',
        'ศกร.ระดับตำบลบ้านแถว',
        'ศกร.ระดับตำบลชายนา',
        'ศกร.ระดับตำบลสามตุ่ม',
        'ศกร.ระดับตำบลลาดงา',
        'ศกร.ระดับตำบลดอนทอง',
        'ศกร.ระดับตำบลบ้านหลวง',
        'ศกร.ระดับตำบลเจ้าเสด็จ',
    ];
}

function agencyPersonnelNormalizeTier(string $tier): string {
    $tiers = agencyPersonnelTiers();
    return isset($tiers[$tier]) ? $tier : 'employee';
}

function agencyPersonnelFormatPhone(?string $raw): string {
    $digits = preg_replace('/\D+/', '', (string)$raw);
    if (strlen($digits) === 10) {
        return substr($digits, 0, 3) . '-' . substr($digits, 3, 3) . '-' . substr($digits, 6);
    }
    if (strlen($digits) === 9 && str_starts_with($digits, '0')) {
        return substr($digits, 0, 3) . '-' . substr($digits, 3, 3) . '-' . substr($digits, 6);
    }
    return trim((string)$raw);
}

function agencyPersonnelDefaultSeed(): array {
    return [
        // ระดับที่ 1: ผู้บริหาร
        [
            'tier' => 'executive',
            'full_name' => 'นางมุจรินทร์ ชมวิชา',
            'position' => 'ครู รักษาการในตำแหน่ง ผู้อำนวยการ สกร.ระดับอำเภอเสนา',
            'subdistrict' => 'สกร.ระดับอำเภอเสนา',
            'study_group' => 'บริหารสถานศึกษาและกำกับดูแลทุกกลุ่มเรียน (17 ตำบล)',
            'phone' => '0616564962',
            'email' => 'd.muchalin@gmail.com',
            'image' => 'uploads/personnel/psn_317_mucharin.jpg',
            'image_position_x' => 50,
            'image_position_y' => 12,
            'sort_order' => 1,
        ],

        // ระดับที่ 2: ข้าราชการ
        [
            'tier' => 'civil_servant',
            'full_name' => 'นายวุฒิพล กำมา',
            'position' => 'ครูผู้ช่วย',
            'subdistrict' => 'สกร.ระดับอำเภอเสนา',
            'study_group' => 'งานการศึกษาขั้นพื้นฐาน / กลุ่มเรียน สกร.ระดับอำเภอเสนา',
            'phone' => '0882809721',
            'email' => 'wuttiphonkumma@gmail.com',
            'image' => 'uploads/personnel/psn_302_wuttiphon.jpg',
            'image_position_x' => 50,
            'image_position_y' => 15,
            'sort_order' => 1,
        ],

        // ระดับที่ 3: พนักงานราชการ / ครูศูนย์การเรียนรู้ / บรรณารักษ์ / นักจัดการงานทั่วไป (20 ท่าน)
        [
            'tier' => 'employee',
            'full_name' => 'นางสาวสาวิตตรี เฉลียว',
            'position' => 'ครูศูนย์การเรียนรู้',
            'subdistrict' => 'สกร.ระดับอำเภอเสนา',
            'study_group' => 'กลุ่มเรียนตำบลเสนา / สกร.ระดับอำเภอเสนา',
            'phone' => '0899853989',
            'email' => 'brother8200@gmail.com',
            'image' => '',
            'sort_order' => 1,
        ],
        [
            'tier' => 'employee',
            'full_name' => 'นางสาวอารีรัตน์ อุ่นทอง',
            'position' => 'ครูศูนย์การเรียนรู้',
            'subdistrict' => 'ศกร.ระดับตำบลบ้านแพน',
            'study_group' => 'กลุ่มเรียนตำบลบ้านแพน (ประถม–ม.ปลาย)',
            'phone' => '0881446637',
            'email' => 'areerat6637@gmail.com',
            'image' => '',
            'sort_order' => 2,
        ],
        [
            'tier' => 'employee',
            'full_name' => 'นางมะลิ สิงห์ชัย',
            'position' => 'ครูศูนย์การเรียนรู้',
            'subdistrict' => 'ศกร.ระดับตำบลเจ้าเจ็ด',
            'study_group' => 'กลุ่มเรียนตำบลเจ้าเจ็ด (ประถม–ม.ปลาย)',
            'phone' => '0984469735',
            'email' => 'mmali251116@gmail.com',
            'image' => '',
            'sort_order' => 3,
        ],
        [
            'tier' => 'employee',
            'full_name' => 'นายพิษณุ จันที',
            'position' => 'ครูศูนย์การเรียนรู้',
            'subdistrict' => 'ศกร.ระดับตำบลสามกอ',
            'study_group' => 'กลุ่มเรียนตำบลสามกอ (ประถม–ม.ปลาย)',
            'phone' => '0928055293',
            'email' => 'nu.love405544@gmail.com',
            'image' => '',
            'sort_order' => 4,
        ],
        [
            'tier' => 'employee',
            'full_name' => 'นางแววดาว จตุรพรภัทรพงศ์',
            'position' => 'ครูศูนย์การเรียนรู้',
            'subdistrict' => 'ศกร.ระดับตำบลบางนมโค',
            'study_group' => 'กลุ่มเรียนตำบลบางนมโค (ประถม–ม.ปลาย)',
            'phone' => '0891741499',
            'email' => 'waevdao@gmail.com',
            'image' => '',
            'sort_order' => 5,
        ],
        [
            'tier' => 'employee',
            'full_name' => 'นางสาวปริยากร ทองจรัส',
            'position' => 'ครูศูนย์การเรียนรู้',
            'subdistrict' => 'ศกร.ระดับตำบลหัวเวียง',
            'study_group' => 'กลุ่มเรียนตำบลหัวเวียง (ประถม–ม.ปลาย)',
            'phone' => '0813654977',
            'email' => 'jijy17@gmail.com',
            'image' => '',
            'sort_order' => 6,
        ],
        [
            'tier' => 'employee',
            'full_name' => 'นายสมชาย ปุ่นอุดม',
            'position' => 'ครูศูนย์การเรียนรู้',
            'subdistrict' => 'ศกร.ระดับตำบลมารวิชัย',
            'study_group' => 'กลุ่มเรียนตำบลมารวิชัย (ประถม–ม.ปลาย)',
            'phone' => '0851311718',
            'email' => 'phonemint5040@gmail.com',
            'image' => '',
            'sort_order' => 7,
        ],
        [
            'tier' => 'employee',
            'full_name' => 'นางสาวขนิษฐา ศรีลูกหว้า',
            'position' => 'ครูศูนย์การเรียนรู้',
            'subdistrict' => 'ศกร.ระดับตำบลบ้านโพธิ์',
            'study_group' => 'กลุ่มเรียนตำบลบ้านโพธิ์ (ประถม–ม.ปลาย)',
            'phone' => '0823642948',
            'email' => '1214120008@ayutt.nfe.go.th',
            'image' => 'uploads/personnel/psn_299_kanittha.jpg',
            'image_position_x' => 50,
            'image_position_y' => 15,
            'sort_order' => 8,
        ],
        [
            'tier' => 'employee',
            'full_name' => 'นางสาวระวีวรรณ ปริญญาศาสตร์',
            'position' => 'ครูศูนย์การเรียนรู้',
            'subdistrict' => 'ศกร.ระดับตำบลรางจรเข้',
            'study_group' => 'กลุ่มเรียนตำบลรางจรเข้ (ประถม–ม.ปลาย)',
            'phone' => '0882348545',
            'email' => 'Prinyasart@gmail.com',
            'image' => '',
            'sort_order' => 9,
        ],
        [
            'tier' => 'employee',
            'full_name' => 'นายทศพล พบสระใหญ่',
            'position' => 'ครูศูนย์การเรียนรู้',
            'subdistrict' => 'ศกร.ระดับตำบลบ้านกระทุ่ม',
            'study_group' => 'กลุ่มเรียนตำบลบ้านกระทุ่ม (ประถม–ม.ปลาย)',
            'phone' => '0835573537',
            'email' => 'soutwind24@gmail.com',
            'image' => '',
            'sort_order' => 10,
        ],
        [
            'tier' => 'employee',
            'full_name' => 'นางอัจฉรา รุ่งอรุณ',
            'position' => 'ครูศูนย์การเรียนรู้',
            'subdistrict' => 'ศกร.ระดับตำบลบ้านแถว',
            'study_group' => 'กลุ่มเรียนตำบลบ้านแถว (ประถม–ม.ปลาย)',
            'phone' => '0876784592',
            'email' => 'aschara.rung@gmail.com',
            'image' => '',
            'sort_order' => 11,
        ],
        [
            'tier' => 'employee',
            'full_name' => 'นางสาวฐิติรัตน์ เกิดปราชญ์',
            'position' => 'ครูศูนย์การเรียนรู้',
            'subdistrict' => 'ศกร.ระดับตำบลชายนา',
            'study_group' => 'กลุ่มเรียนตำบลชายนา (ประถม–ม.ปลาย)',
            'phone' => '0908983093',
            'email' => 'aof.inthe.rain@gmail.com',
            'image' => '',
            'sort_order' => 12,
        ],
        [
            'tier' => 'employee',
            'full_name' => 'นายธนพล สมภักดี',
            'position' => 'ครูศูนย์การเรียนรู้',
            'subdistrict' => 'ศกร.ระดับตำบลสามตุ่ม',
            'study_group' => 'กลุ่มเรียนตำบลสามตุ่ม (ประถม–ม.ปลาย)',
            'phone' => '0894142678',
            'email' => 'bsknsr@gmail.com',
            'image' => '',
            'sort_order' => 13,
        ],
        [
            'tier' => 'employee',
            'full_name' => 'นางสาวทัศนีย์ จุลมัลลิก',
            'position' => 'ครูศูนย์การเรียนรู้',
            'subdistrict' => 'ศกร.ระดับตำบลลาดงา',
            'study_group' => 'กลุ่มเรียนตำบลลาดงา (ประถม–ม.ปลาย)',
            'phone' => '0865091336',
            'email' => 'thudsanee06@gmail.com',
            'image' => '',
            'sort_order' => 14,
        ],
        [
            'tier' => 'employee',
            'full_name' => 'นายพิเนตร สุภคุต',
            'position' => 'ครูศูนย์การเรียนรู้',
            'subdistrict' => 'ศกร.ระดับตำบลดอนทอง',
            'study_group' => 'กลุ่มเรียนตำบลดอนทอง (ประถม–ม.ปลาย)',
            'phone' => '0871157485',
            'email' => 'phinetre@gmail.com',
            'image' => 'uploads/personnel/psn_298_pinet.jpg',
            'image_position_x' => 50,
            'image_position_y' => 15,
            'sort_order' => 15,
        ],
        [
            'tier' => 'employee',
            'full_name' => 'นางสาวกนกกร ตังเทพประสิทธิ์',
            'position' => 'ครูศูนย์การเรียนรู้',
            'subdistrict' => 'ศกร.ระดับตำบลบ้านหลวง',
            'study_group' => 'กลุ่มเรียนตำบลบ้านหลวง (ประถม–ม.ปลาย)',
            'phone' => '0856358628',
            'email' => 'takkanokkorn61@gmail.com',
            'image' => '',
            'sort_order' => 16,
        ],
        [
            'tier' => 'employee',
            'full_name' => 'นางสาวมยุรา อรรถพจนี',
            'position' => 'ครูศูนย์การเรียนรู้',
            'subdistrict' => 'ศกร.ระดับตำบลเจ้าเสด็จ',
            'study_group' => 'กลุ่มเรียนตำบลเจ้าเสด็จ (ประถม–ม.ปลาย)',
            'phone' => '0810266322',
            'email' => 'Benz.wagon0810266322@gmail.com',
            'image' => '',
            'sort_order' => 17,
        ],
        [
            'tier' => 'employee',
            'full_name' => 'นางสาวกาญจนา ทรงหมู่',
            'position' => 'บรรณารักษ์',
            'subdistrict' => 'ห้องสมุดประชาชน “เฉลิมราชกุมารี” อำเภอเสนา',
            'study_group' => 'งานห้องสมุดประชาชนและส่งเสริมการอ่าน',
            'phone' => '0922739455',
            'email' => 'nokeyai2516@gmail.com',
            'image' => '',
            'sort_order' => 18,
        ],
        [
            'tier' => 'employee',
            'full_name' => 'นางสาวฉันทนา ทรงหมู่',
            'position' => 'บรรณารักษ์',
            'subdistrict' => 'ห้องสมุดประชาชน “เฉลิมราชกุมารี” อำเภอเสนา',
            'study_group' => 'งานห้องสมุดประชาชนและส่งเสริมการอ่าน',
            'phone' => '0819915087',
            'email' => 'leksena@gmail.com',
            'image' => '',
            'sort_order' => 19,
        ],
        [
            'tier' => 'employee',
            'full_name' => 'นางสาวนฤมล ประสันทวงษ์',
            'position' => 'นักจัดการงานทั่วไป',
            'subdistrict' => 'สกร.ระดับอำเภอเสนา',
            'study_group' => 'งานอำนวยการ ธุรการ และการเงิน',
            'phone' => '0806661876',
            'email' => 'np_goy@hotmail.com',
            'image' => '',
            'sort_order' => 20,
        ],

        // ระดับที่ 4: จ้างเหมาบริการ
        [
            'tier' => 'contractor',
            'full_name' => 'นางสาวรุ่งนภา กุฎีพันธ์',
            'position' => 'จ้างเหมาบริการ',
            'subdistrict' => 'สกร.ระดับอำเภอเสนา',
            'study_group' => 'งานสนับสนุนการดำเนินงานสำนักงาน',
            'phone' => '0660570210',
            'email' => 'rungnapaphan1984@gmail.com',
            'image' => '',
            'sort_order' => 1,
        ],
    ];
}

function ensureAgencyPersonnelTable(PDO $db): void {
    static $ready = false;
    if ($ready) return;

    if (!function_exists('cmsTableExists') || !cmsTableExists($db, 'agency_personnel')) {
        $db->exec("CREATE TABLE IF NOT EXISTS agency_personnel (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tier VARCHAR(32) NOT NULL DEFAULT 'employee',
            full_name VARCHAR(255) NOT NULL,
            position VARCHAR(255) NOT NULL DEFAULT '',
            subdistrict VARCHAR(255) NOT NULL DEFAULT '',
            study_group VARCHAR(255) NOT NULL DEFAULT '',
            phone VARCHAR(60) NOT NULL DEFAULT '',
            email VARCHAR(180) NOT NULL DEFAULT '',
            image VARCHAR(255) NOT NULL DEFAULT '',
            image_position_x INT NOT NULL DEFAULT 50,
            image_position_y INT NOT NULL DEFAULT 15,
            image_zoom INT NOT NULL DEFAULT 100,
            image_fit VARCHAR(16) NOT NULL DEFAULT 'cover',
            sort_order INT NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_tier_sort (tier, sort_order, id),
            INDEX idx_active (is_active)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    $count = (int)$db->query("SELECT COUNT(*) FROM agency_personnel")->fetchColumn();
    if ($count === 0) {
        agencyPersonnelSeedDefaults($db);
    }

    $ready = true;
}

function agencyPersonnelSeedDefaults(PDO $db): int {
    $stmt = $db->prepare(
        "INSERT INTO agency_personnel
            (tier, full_name, position, subdistrict, study_group, phone, email, image, image_position_x, image_position_y, image_zoom, image_fit, sort_order, is_active)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)"
    );
    $inserted = 0;
    foreach (agencyPersonnelDefaultSeed() as $row) {
        $stmt->execute([
            $row['tier'],
            $row['full_name'],
            $row['position'],
            $row['subdistrict'],
            $row['study_group'],
            $row['phone'],
            $row['email'],
            $row['image'] ?? '',
            (int)($row['image_position_x'] ?? 50),
            (int)($row['image_position_y'] ?? 15),
            (int)($row['image_zoom'] ?? 100),
            $row['image_fit'] ?? 'cover',
            (int)($row['sort_order'] ?? 0),
        ]);
        $inserted++;
    }
    return $inserted;
}

function agencyPersonnelGetBoardConfig(PDO $db): array {
    $settings = getSettings([
        'site_name',
        'site_logo',
        'personnel_board_theme',
        'personnel_board_title',
        'personnel_board_subtitle',
        'personnel_tier3_layout',
        'personnel_frame_style',
        'personnel_pattern_level',
        'personnel_tier3_title',
        'personnel_tier4_title',
    ]);
    $theme = agencyPersonnelNormalizeTheme((string)($settings['personnel_board_theme'] ?? 'royal-purple'));
    $layout = agencyPersonnelNormalizeLayout((string)($settings['personnel_tier3_layout'] ?? '4col'));

    $frames = agencyPersonnelFrameStyles();
    $frameStyle = (string)($settings['personnel_frame_style'] ?? 'arch');
    if (!isset($frames[$frameStyle])) $frameStyle = 'arch';

    $patterns = agencyPersonnelPatternLevels();
    $patternLevel = (string)($settings['personnel_pattern_level'] ?? 'rich');
    if (!isset($patterns[$patternLevel])) $patternLevel = 'rich';

    return [
        'theme' => $theme,
        'title' => trim((string)($settings['personnel_board_title'] ?? '')) ?: 'ทำเนียบบุคลากร',
        'subtitle' => trim((string)($settings['personnel_board_subtitle'] ?? '')) ?: 'ศูนย์ส่งเสริมการเรียนรู้ระดับอำเภอเสนา จังหวัดพระนครศรีอยุธยา',
        'layout' => $layout,
        'frame_style' => $frameStyle,
        'pattern_level' => $patternLevel,
        'tier3_title' => trim((string)($settings['personnel_tier3_title'] ?? '')) ?: 'พนักงานราชการ / ครูศูนย์การเรียนรู้',
        'tier4_title' => trim((string)($settings['personnel_tier4_title'] ?? '')) ?: 'จ้างเหมาบริการ',
        'site_logo' => trim((string)($settings['site_logo'] ?? '')),
    ];
}

function agencyPersonnelSaveBoardConfig(PDO $db, array $input): void {
    $theme = agencyPersonnelNormalizeTheme((string)($input['theme'] ?? 'royal-purple'));
    $layout = agencyPersonnelNormalizeLayout((string)($input['layout'] ?? '4col'));

    $frames = agencyPersonnelFrameStyles();
    $frameStyle = (string)($input['frame_style'] ?? 'arch');
    if (!isset($frames[$frameStyle])) $frameStyle = 'arch';

    $patterns = agencyPersonnelPatternLevels();
    $patternLevel = (string)($input['pattern_level'] ?? 'rich');
    if (!isset($patterns[$patternLevel])) $patternLevel = 'rich';

    $title = mb_substr(trim((string)($input['title'] ?? 'ทำเนียบบุคลากร')), 0, 160, 'UTF-8');
    $subtitle = mb_substr(trim((string)($input['subtitle'] ?? 'ศูนย์ส่งเสริมการเรียนรู้ระดับอำเภอเสนา จังหวัดพระนครศรีอยุธยา')), 0, 220, 'UTF-8');
    $tier3Title = mb_substr(trim((string)($input['tier3_title'] ?? 'พนักงานราชการ / ครูศูนย์การเรียนรู้')), 0, 160, 'UTF-8');
    $tier4Title = mb_substr(trim((string)($input['tier4_title'] ?? 'จ้างเหมาบริการ')), 0, 160, 'UTF-8');

    $pairs = [
        'personnel_board_theme' => $theme,
        'personnel_board_title' => $title !== '' ? $title : 'ทำเนียบบุคลากร',
        'personnel_board_subtitle' => $subtitle,
        'personnel_tier3_layout' => $layout,
        'personnel_frame_style' => $frameStyle,
        'personnel_pattern_level' => $patternLevel,
        'personnel_tier3_title' => $tier3Title !== '' ? $tier3Title : 'พนักงานราชการ / ครูศูนย์การเรียนรู้',
        'personnel_tier4_title' => $tier4Title !== '' ? $tier4Title : 'จ้างเหมาบริการ',
    ];
    $stmt = $db->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
    foreach ($pairs as $k => $v) {
        $stmt->execute([$k, $v]);
    }
}

function agencyPersonnelGetAll(PDO $db, bool $onlyActive = true, string $tier = ''): array {
    ensureAgencyPersonnelTable($db);
    $where = [];
    $params = [];
    if ($onlyActive) {
        $where[] = 'is_active = 1';
    }
    if ($tier !== '' && isset(agencyPersonnelTiers()[$tier])) {
        $where[] = 'tier = ?';
        $params[] = $tier;
    }
    $sql = 'SELECT * FROM agency_personnel' . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
         . " ORDER BY FIELD(tier, 'executive', 'civil_servant', 'employee', 'contractor'), sort_order ASC, id ASC";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function agencyPersonnelGroupByTier(array $rows): array {
    $grouped = [
        'executive' => [],
        'civil_servant' => [],
        'employee' => [],
        'contractor' => [],
    ];
    foreach ($rows as $row) {
        $t = agencyPersonnelNormalizeTier((string)($row['tier'] ?? 'employee'));
        $grouped[$t][] = $row;
    }
    return $grouped;
}
