<?php
/**
 * บริการด่วนสำหรับประชาชนและนักศึกษา (Homepage Citizen Quick Services Strip)
 * เก็บการตั้งค่าในตาราง settings (key: citizen_services_config) รูปแบบ JSON
 * เพื่อให้ผู้ดูแลระบบเพิ่ม/ลบ/แก้ไข/จัดลำดับ/เปิด-ปิดได้จากหลังบ้านทันที
 */

if (!defined('SENA_CITIZEN_SERVICES_SETTING_KEY')) {
    define('SENA_CITIZEN_SERVICES_SETTING_KEY', 'citizen_services_config');
}

function senaCitizenServicesToneOptions(): array {
    return [
        'blue'    => ['label' => 'น้ำเงิน (Blue)',    'accent' => '#1d4ed8', 'bg' => '#dbeafe'],
        'emerald' => ['label' => 'เขียวมรกต (Emerald)', 'accent' => '#047857', 'bg' => '#d1fae5'],
        'rose'    => ['label' => 'แดงกุหลาบ (Rose)',   'accent' => '#be123c', 'bg' => '#ffe4e6'],
        'indigo'  => ['label' => 'คราม (Indigo)',     'accent' => '#4f46e5', 'bg' => '#e0e7ff'],
        'amber'   => ['label' => 'เหลืองอำพัน (Amber)', 'accent' => '#b45309', 'bg' => '#fef3c7'],
        'slate'   => ['label' => 'เทาเข้ม (Slate)',    'accent' => '#334155', 'bg' => '#e2e8f0'],
        'purple'  => ['label' => 'ม่วง สกร. (Purple)', 'accent' => '#7c3aed', 'bg' => '#f3e8ff'],
        'teal'    => ['label' => 'เขียวน้ำทะเล (Teal)', 'accent' => '#0f766e', 'bg' => '#ccfbf1'],
    ];
}

function senaCitizenServicesIconOptions(): array {
    return [
        'graduation-cap'  => 'สมัครเรียน / คุณวุฒิ',
        'clipboard-check' => 'ศูนย์บริการ / ยื่นคำร้อง',
        'shield-alert'    => 'แจ้งเบาะแส / ร้องเรียน',
        'file-check-2'    => 'ITA / OIT / ตรวจสอบ',
        'map-pinned'      => 'ศกร.ระดับตำบล / แผนที่',
        'folder-down'     => 'คลังเอกสาร / ดาวน์โหลด',
        'landmark'        => 'หน่วยงานราชการ',
        'book-open'       => 'หนังสือ / การเรียนรู้',
        'calendar-days'   => 'ปฏิทินกิจกรรม',
        'phone-call'      => 'โทรศัพท์ / สายด่วน',
        'users'           => 'บุคลากร / ประชาชน',
        'newspaper'       => 'ข่าวประชาสัมพันธ์',
        'building-2'      => 'สถานศึกษา / อาคาร',
        'globe'           => 'เว็บไซต์ / ออนไลน์',
        'award'           => 'ผลงาน / เกียรติบัตร',
        'heart-handshake' => 'ช่วยเหลือ / บริการ',
        'message-square'  => 'ติดต่อสอบถาม',
        'search'          => 'ค้นหาข้อมูล',
        'download'        => 'ดาวน์โหลดไฟล์',
        'link'            => 'ลิงก์ภายนอก',
        'file-text'       => 'แบบฟอร์ม / คู่มือ',
        'compass'         => 'แนะนำเส้นทาง / แนวทาง',
        'mail'            => 'จดหมายข่าว / อีเมล',
        'briefcase'       => 'จัดซื้อจัดจ้าง / งาน',
        'library'         => 'ห้องสมุดประชาชน',
        'help-circle'     => 'คำถามที่พบบ่อย',
        'megaphone'       => 'ประกาศสำคัญ',
        'sparkles'        => 'บริการแนะนำ',
    ];
}

function senaCitizenServicesPresetPages(): array {
    return [
        ['label' => 'สมัครเรียน / การศึกษาเพื่อคุณวุฒิ', 'url' => 'qualification_learning.php', 'title' => 'สมัครเรียน / คุณวุฒิ', 'subtitle' => 'ประถม · ม.ต้น · ม.ปลาย', 'icon' => 'graduation-cap', 'tone' => 'blue'],
        ['label' => 'ศูนย์บริการประชาชน (ยื่นคำร้อง)', 'url' => 'services.php', 'title' => 'ศูนย์บริการประชาชน', 'subtitle' => 'ยื่นคำร้อง · ติดตามสถานะ', 'icon' => 'clipboard-check', 'tone' => 'emerald'],
        ['label' => 'แจ้งเบาะแส / ร้องเรียนการทุจริต', 'url' => 'services.php?type=complaint#service-submit', 'title' => 'แจ้งเบาะแส / ร้องเรียน', 'subtitle' => 'ป้องกันการทุจริต (ITA)', 'icon' => 'shield-alert', 'tone' => 'rose'],
        ['label' => 'ศูนย์ข้อมูล ITA / OIT', 'url' => 'ita.php', 'title' => 'ศูนย์ข้อมูล ITA / OIT', 'subtitle' => 'เปิดเผยข้อมูลสาธารณะ', 'icon' => 'file-check-2', 'tone' => 'indigo'],
        ['label' => 'ทำเนียบ ศกร.ระดับตำบล (17 ตำบล)', 'url' => 'subdistricts.php', 'title' => 'ศกร.ระดับตำบล', 'subtitle' => 'ครบทั้ง 17 ตำบล อ.เสนา', 'icon' => 'map-pinned', 'tone' => 'amber'],
        ['label' => 'คลังเอกสาร / คู่มือ / ดาวน์โหลด', 'url' => 'downloads.php', 'title' => 'คลังเอกสาร / คู่มือ', 'subtitle' => 'แบบฟอร์มและประกาศ', 'icon' => 'folder-down', 'tone' => 'slate'],
        ['label' => 'ปฏิทินกิจกรรมหน่วยงาน', 'url' => 'calendar.php', 'title' => 'ปฏิทินกิจกรรม', 'subtitle' => 'กำหนดการตลอดเดือน', 'icon' => 'calendar-days', 'tone' => 'purple'],
        ['label' => 'ข่าวประชาสัมพันธ์ทั้งหมด', 'url' => 'news.php', 'title' => 'ข่าวประชาสัมพันธ์', 'subtitle' => 'อัปเดตกิจกรรมล่าสุด', 'icon' => 'newspaper', 'tone' => 'blue'],
        ['label' => 'ประกาศจัดซื้อจัดจ้าง', 'url' => 'procurement.php', 'title' => 'จัดซื้อจัดจ้าง', 'subtitle' => 'ประกาศพัสดุ · ราคากลาง', 'icon' => 'briefcase', 'tone' => 'teal'],
        ['label' => 'สถิติข้อมูลประชากรอำเภอเสนา', 'url' => 'population_stats.php', 'title' => 'สถิติประชากร', 'subtitle' => 'ข้อมูลรายตำบล · ช่วงอายุ', 'icon' => 'users', 'tone' => 'indigo'],
        ['label' => 'ติดต่อหน่วยงาน / แผนที่', 'url' => 'contact.php', 'title' => 'ติดต่อเรา', 'subtitle' => 'โทรศัพท์ · แผนที่ · อีเมล', 'icon' => 'phone-call', 'tone' => 'emerald'],
    ];
}

function senaCitizenServicesDefaultConfig(): array {
    return [
        'enabled'      => true,
        'title'        => 'บริการด่วนสำหรับประชาชนและนักศึกษา',
        'icon'         => 'landmark',
        'show_search'  => true,
        'search_label' => 'ค้นหาทั้งเว็บไซต์',
        'search_url'   => 'search.php',
        'items'        => [
            [
                'id'        => 'cs-default-1',
                'title'     => 'สมัครเรียน / คุณวุฒิ',
                'subtitle'  => 'ประถม · ม.ต้น · ม.ปลาย',
                'url'       => 'qualification_learning.php',
                'icon'      => 'graduation-cap',
                'tone'      => 'blue',
                'target'    => '_self',
                'is_active' => true,
            ],
            [
                'id'        => 'cs-default-2',
                'title'     => 'ศูนย์บริการประชาชน',
                'subtitle'  => 'ยื่นคำร้อง · ติดตามสถานะ',
                'url'       => 'services.php',
                'icon'      => 'clipboard-check',
                'tone'      => 'emerald',
                'target'    => '_self',
                'is_active' => true,
            ],
            [
                'id'        => 'cs-default-3',
                'title'     => 'แจ้งเบาะแส / ร้องเรียน',
                'subtitle'  => 'ป้องกันการทุจริต (ITA)',
                'url'       => 'services.php?type=complaint#service-submit',
                'icon'      => 'shield-alert',
                'tone'      => 'rose',
                'target'    => '_self',
                'is_active' => true,
            ],
            [
                'id'        => 'cs-default-4',
                'title'     => 'ศูนย์ข้อมูล ITA / OIT',
                'subtitle'  => 'เปิดเผยข้อมูลสาธารณะ',
                'url'       => 'ita.php',
                'icon'      => 'file-check-2',
                'tone'      => 'indigo',
                'target'    => '_self',
                'is_active' => true,
            ],
            [
                'id'        => 'cs-default-5',
                'title'     => 'ศกร.ระดับตำบล',
                'subtitle'  => 'ครบทั้ง 17 ตำบล อ.เสนา',
                'url'       => 'subdistricts.php',
                'icon'      => 'map-pinned',
                'tone'      => 'amber',
                'target'    => '_self',
                'is_active' => true,
            ],
            [
                'id'        => 'cs-default-6',
                'title'     => 'คลังเอกสาร / คู่มือ',
                'subtitle'  => 'แบบฟอร์มและประกาศ',
                'url'       => 'downloads.php',
                'icon'      => 'folder-down',
                'tone'      => 'slate',
                'target'    => '_self',
                'is_active' => true,
            ],
        ],
    ];
}

function senaCitizenServicesSanitizeUrl(string $raw, string $fallback = ''): string {
    $url = trim($raw);
    if ($url === '' || preg_match('~[\x00-\x20\x7f\\\\]~', $url) || str_starts_with($url, '//')) {
        return $fallback;
    }
    if (preg_match('#^www\.#i', $url)) {
        $url = 'https://' . $url;
    }
    $parts = parse_url($url);
    if ($parts === false || isset($parts['user']) || isset($parts['pass'])) {
        return $fallback;
    }
    $scheme = strtolower((string)($parts['scheme'] ?? ''));
    if ($scheme === '') {
        return $url;
    }
    if (in_array($scheme, ['http', 'https'], true)) {
        return !empty($parts['host']) ? $url : $fallback;
    }
    if (in_array($scheme, ['tel', 'mailto'], true)) {
        return !empty($parts['path']) ? $url : $fallback;
    }
    return $fallback;
}

function senaCitizenServicesSanitizeIcon(string $raw, string $fallback = 'landmark'): string {
    if (function_exists('normalizeLucideIconName')) {
        return normalizeLucideIconName($raw, $fallback);
    }
    $clean = strtolower(trim($raw));
    return preg_match('/^[a-z0-9-]+$/', $clean) ? $clean : $fallback;
}

function senaCitizenServicesNormalizeItem(array $raw, int $index = 0): ?array {
    $title = mb_substr(trim((string)($raw['title'] ?? '')), 0, 80);
    if ($title === '') {
        return null;
    }
    $subtitle = mb_substr(trim((string)($raw['subtitle'] ?? '')), 0, 120);
    $url = senaCitizenServicesSanitizeUrl((string)($raw['url'] ?? ''), '#');
    $icon = senaCitizenServicesSanitizeIcon((string)($raw['icon'] ?? 'link'), 'link');

    $tones = senaCitizenServicesToneOptions();
    $tone = strtolower(trim((string)($raw['tone'] ?? 'blue')));
    if (!isset($tones[$tone])) {
        $tone = 'blue';
    }

    $target = (string)($raw['target'] ?? '_self');
    if ($target !== '_blank') {
        $target = '_self';
    }

    $rawId = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($raw['id'] ?? ''));
    if ($rawId === '') {
        $rawId = 'cs-' . substr(hash('sha256', $title . '|' . $url . '|' . $index), 0, 10);
    }

    return [
        'id'        => $rawId,
        'title'     => $title,
        'subtitle'  => $subtitle,
        'url'       => $url,
        'icon'      => $icon,
        'tone'      => $tone,
        'target'    => $target,
        'is_active' => !array_key_exists('is_active', $raw) || (bool)$raw['is_active'],
    ];
}

function senaCitizenServicesNormalizeConfig(array $raw): array {
    $defaults = senaCitizenServicesDefaultConfig();

    $title = mb_substr(trim((string)($raw['title'] ?? $defaults['title'])), 0, 120);
    if ($title === '') {
        $title = $defaults['title'];
    }

    $searchLabel = mb_substr(trim((string)($raw['search_label'] ?? $defaults['search_label'])), 0, 60);
    if ($searchLabel === '') {
        $searchLabel = $defaults['search_label'];
    }

    $searchUrl = senaCitizenServicesSanitizeUrl((string)($raw['search_url'] ?? $defaults['search_url']), $defaults['search_url']);

    $items = [];
    $seenIds = [];
    if (array_key_exists('items', $raw) && is_array($raw['items'])) {
        foreach (array_values($raw['items']) as $idx => $itemRow) {
            if (!is_array($itemRow)) {
                continue;
            }
            $normalized = senaCitizenServicesNormalizeItem($itemRow, $idx);
            if ($normalized === null) {
                continue;
            }
            $baseId = $normalized['id'];
            $suffix = 1;
            while (isset($seenIds[$normalized['id']])) {
                $normalized['id'] = $baseId . '-' . (++$suffix);
            }
            $seenIds[$normalized['id']] = true;
            $items[] = $normalized;
            if (count($items) >= 18) {
                break;
            }
        }
    } else {
        $items = $defaults['items'];
    }

    return [
        'enabled'      => array_key_exists('enabled', $raw) ? (bool)$raw['enabled'] : $defaults['enabled'],
        'title'        => $title,
        'icon'         => senaCitizenServicesSanitizeIcon((string)($raw['icon'] ?? $defaults['icon']), $defaults['icon']),
        'show_search'  => array_key_exists('show_search', $raw) ? (bool)$raw['show_search'] : $defaults['show_search'],
        'search_label' => $searchLabel,
        'search_url'   => $searchUrl,
        'items'        => $items,
    ];
}

function getCitizenServicesConfig(?array $settings = null): array {
    $rawJson = '';
    if (is_array($settings) && array_key_exists(SENA_CITIZEN_SERVICES_SETTING_KEY, $settings)) {
        $rawJson = (string)$settings[SENA_CITIZEN_SERVICES_SETTING_KEY];
    } elseif (function_exists('getSetting')) {
        $rawJson = (string)getSetting(SENA_CITIZEN_SERVICES_SETTING_KEY, '');
    }

    if (trim($rawJson) === '') {
        return senaCitizenServicesDefaultConfig();
    }

    $decoded = json_decode($rawJson, true);
    if (!is_array($decoded)) {
        return senaCitizenServicesDefaultConfig();
    }

    return senaCitizenServicesNormalizeConfig($decoded);
}

function saveCitizenServicesConfig(PDO $db, array $config): array {
    $normalized = senaCitizenServicesNormalizeConfig($config);
    $json = json_encode($normalized, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        throw new RuntimeException('ไม่สามารถแปลงข้อมูลบริการด่วนเป็น JSON ได้');
    }

    $stmt = $db->prepare(
        "INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = ?"
    );
    $stmt->execute([SENA_CITIZEN_SERVICES_SETTING_KEY, $json, $json]);
    return $normalized;
}

function senaCitizenServicesColumnCount(int $activeCount): int {
    if ($activeCount <= 0) {
        return 1;
    }
    if ($activeCount <= 6) {
        return $activeCount;
    }
    if ($activeCount <= 8) {
        return 4;
    }
    if ($activeCount <= 10) {
        return 5;
    }
    return 6;
}
