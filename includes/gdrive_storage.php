<?php
declare(strict_types=1);

/**
 * SENA Digital Hub — Google Drive Cloud Storage Engine & Dynamic Category Registry
 *
 * เชื่อมต่อคลังเก็บไฟล์ Google Drive (โฟลเดอร์ sena_hub แยกหมวดหมู่) ผ่าน Google Apps Script Web App
 * รองรับทั้ง MAMP และโฮสต์แชร์ (krumost.com) โดยไม่ใช้พื้นที่เซิร์ฟเวอร์และไม่ต้องใช้ Service Account / Composer
 */

const GDRIVE_DEFAULT_ROOT_FOLDER_ID = '115BcNvW9GsqN_T4_lW7ZNYReCrx1llvZ';

/**
 * โฟลเดอร์มาตรฐานทั้งหมดใน sena_hub ที่จัดเตรียมไว้ใน Google Drive
 */
function gdriveDefaultFolders(): array {
    return [
        'root' => [
            'id' => GDRIVE_DEFAULT_ROOT_FOLDER_ID,
            'name' => 'sena_hub (คลังเอกสารและสื่อ สกร.ระดับอำเภอเสนา)',
            'url' => 'https://drive.google.com/drive/folders/' . GDRIVE_DEFAULT_ROOT_FOLDER_ID . '?usp=sharing',
        ],
        'categories' => [
            'คู่มือ/แนวทาง สกร.' => [
                'id' => '1Y3rgqSFXBSLZPXJhcM5qMV7bJ5cz8w3E',
                'name' => '01_คู่มือและแนวทางการดำเนินงาน_สกร',
                'url' => 'https://drive.google.com/drive/folders/1Y3rgqSFXBSLZPXJhcM5qMV7bJ5cz8w3E?usp=sharing',
            ],
            'นโยบาย/แผนการศึกษา' => [
                'id' => '1WCTfhiaO6UPKzSV42y8Tei-hi8PossJc',
                'name' => '02_นโยบายและแผนการศึกษา',
                'url' => 'https://drive.google.com/drive/folders/1WCTfhiaO6UPKzSV42y8Tei-hi8PossJc?usp=sharing',
            ],
            'พ.ร.บ./กฎหมายการศึกษา' => [
                'id' => '1A22vK01gW_TQYENAba7KRKsnw__Pt8YG',
                'name' => '03_พรบ_และกฎหมายการศึกษา',
                'url' => 'https://drive.google.com/drive/folders/1A22vK01gW_TQYENAba7KRKsnw__Pt8YG?usp=sharing',
            ],
            'ข้าราชการครู/วPA' => [
                'id' => '1rqTi9rD5W6cjM5qxudxdiMn7T-WYDFGy',
                'name' => '04_ข้าราชการครูและบุคลากรทางการศึกษา_วPA',
                'url' => 'https://drive.google.com/drive/folders/1rqTi9rD5W6cjM5qxudxdiMn7T-WYDFGy?usp=sharing',
            ],
            'พนักงานราชการ/สิทธิประโยชน์' => [
                'id' => '1nJJeF1jtn-mwu--8FtufU-V0pizqDfpl',
                'name' => '05_พนักงานราชการและสิทธิประโยชน์',
                'url' => 'https://drive.google.com/drive/folders/1nJJeF1jtn-mwu--8FtufU-V0pizqDfpl?usp=sharing',
            ],
            'เรื่องน่ารู้พระราชประวัติ ร.9' => [
                'id' => '1FIHf4aJk8iGHbx2S3lu2nw-MdZwDiP6m',
                'name' => '06_เรื่องน่ารู้พระราชประวัติ_ร9',
                'url' => 'https://drive.google.com/drive/folders/1FIHf4aJk8iGHbx2S3lu2nw-MdZwDiP6m?usp=sharing',
            ],
            'คำสั่ง' => [
                'id' => '1Jr36OadB6qBTpuvIs6sLKkA9-oAh5dm8',
                'name' => '10_คำสั่ง_และหนังสือราชการ',
                'url' => 'https://drive.google.com/drive/folders/1Jr36OadB6qBTpuvIs6sLKkA9-oAh5dm8?usp=sharing',
            ],
            'หนังสือราชการ' => [
                'id' => '1Jr36OadB6qBTpuvIs6sLKkA9-oAh5dm8',
                'name' => '10_คำสั่ง_และหนังสือราชการ',
                'url' => 'https://drive.google.com/drive/folders/1Jr36OadB6qBTpuvIs6sLKkA9-oAh5dm8?usp=sharing',
            ],
            'ทั่วไป' => [
                'id' => '19UQg2mqzKhG5Qwi0sgGft6Z5YNrSdAOv',
                'name' => '11_เอกสารทั่วไป_และหมวดหมู่เพิ่มเติม',
                'url' => 'https://drive.google.com/drive/folders/19UQg2mqzKhG5Qwi0sgGft6Z5YNrSdAOv?usp=sharing',
            ],
        ],
        'modules' => [
            'procurement' => [
                'id' => '1wRUD-cDDXSp3kQJYVoYwRLU5VEYVFzjZ',
                'name' => '07_ประกาศจัดซื้อจัดจ้าง',
                'url' => 'https://drive.google.com/drive/folders/1wRUD-cDDXSp3kQJYVoYwRLU5VEYVFzjZ?usp=sharing',
            ],
            'monthly_reports' => [
                'id' => '1_Pe7XI_L_zysl0UGd9qhBmUHb448_m_k',
                'name' => '08_รายงานผลประจำเดือน',
                'url' => 'https://drive.google.com/drive/folders/1_Pe7XI_L_zysl0UGd9qhBmUHb448_m_k?usp=sharing',
            ],
            'news' => [
                'id' => '1fNfEwhlCcCcyGe4mQh6uWc1zLcWw6KM0',
                'name' => '09_ข่าวประชาสัมพันธ์_และสื่อ',
                'url' => 'https://drive.google.com/drive/folders/1fNfEwhlCcCcyGe4mQh6uWc1zLcWw6KM0?usp=sharing',
            ],
            'orders' => [
                'id' => '1Jr36OadB6qBTpuvIs6sLKkA9-oAh5dm8',
                'name' => '10_คำสั่ง_และหนังสือราชการ',
                'url' => 'https://drive.google.com/drive/folders/1Jr36OadB6qBTpuvIs6sLKkA9-oAh5dm8?usp=sharing',
            ],
            'general' => [
                'id' => '19UQg2mqzKhG5Qwi0sgGft6Z5YNrSdAOv',
                'name' => '11_เอกสารทั่วไป_และหมวดหมู่เพิ่มเติม',
                'url' => 'https://drive.google.com/drive/folders/19UQg2mqzKhG5Qwi0sgGft6Z5YNrSdAOv?usp=sharing',
            ],
        ],
    ];
}

function gdriveSettingRead(PDO $db, string $key, string $default = ''): string {
    try {
        $stmt = $db->prepare('SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1');
        $stmt->execute([$key]);
        $val = $stmt->fetchColumn();
        return $val === false ? $default : (string)$val;
    } catch (Throwable $e) {
        return $default;
    }
}

function gdriveSettingWrite(PDO $db, string $key, string $value): void {
    $stmt = $db->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
    $stmt->execute([$key, $value]);
}

/**
 * อ่านค่าตั้งค่า Google Drive Storage ทั้งหมด
 */
function gdriveGetConfig(PDO $db, bool $refresh = false): array {
    static $cache = null;
    if ($cache !== null && !$refresh) {
        return $cache;
    }

    $keys = [
        'gdrive_root_folder_id',
        'gdrive_apps_script_url',
        'gdrive_api_secret',
        'gdrive_enable_downloads',
        'gdrive_enable_procurement',
        'gdrive_enable_news',
        'gdrive_enable_reports',
        'gdrive_fallback_local',
        'gdrive_folder_map',
        'custom_doc_categories',
        'custom_procurement_types',
    ];
    $raw = [];
    try {
        $placeholders = implode(',', array_fill(0, count($keys), '?'));
        $stmt = $db->prepare("SELECT setting_key, setting_value FROM settings WHERE setting_key IN ($placeholders)");
        $stmt->execute($keys);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $raw[$row['setting_key']] = (string)$row['setting_value'];
        }
    } catch (Throwable $e) {
    }

    $secret = trim((string)($raw['gdrive_api_secret'] ?? ''));
    if ($secret === '') {
        try {
            $secret = bin2hex(random_bytes(24));
            gdriveSettingWrite($db, 'gdrive_api_secret', $secret);
        } catch (Throwable $e) {
            $secret = sha1(__DIR__ . '|sena_gdrive_secret');
        }
    }

    $rootId = trim((string)($raw['gdrive_root_folder_id'] ?? ''));
    if ($rootId === '' || !preg_match('/^[A-Za-z0-9_-]{10,100}$/', $rootId)) {
        $rootId = GDRIVE_DEFAULT_ROOT_FOLDER_ID;
    }

    $scriptUrl = trim((string)($raw['gdrive_apps_script_url'] ?? ''));
    $folderMap = json_decode((string)($raw['gdrive_folder_map'] ?? '{}'), true);
    if (!is_array($folderMap)) $folderMap = [];

    $customDocCats = json_decode((string)($raw['custom_doc_categories'] ?? '[]'), true);
    if (!is_array($customDocCats)) $customDocCats = [];
    $customDocCats = array_values(array_unique(array_filter(array_map('trim', $customDocCats), static fn($v) => $v !== '')));

    $customProcTypes = json_decode((string)($raw['custom_procurement_types'] ?? '{}'), true);
    if (!is_array($customProcTypes)) $customProcTypes = [];

    $cache = [
        'root_folder_id' => $rootId,
        'root_folder_url' => 'https://drive.google.com/drive/folders/' . $rootId . '?usp=sharing',
        'apps_script_url' => $scriptUrl,
        'api_secret' => $secret,
        'is_connected' => $scriptUrl !== '' && preg_match('#^https://script\.google\.com/macros/s/[A-Za-z0-9_-]+/exec#i', $scriptUrl) === 1,
        'enable_downloads' => ($raw['gdrive_enable_downloads'] ?? '1') === '1',
        'enable_procurement' => ($raw['gdrive_enable_procurement'] ?? '1') === '1',
        'enable_news' => ($raw['gdrive_enable_news'] ?? '1') === '1',
        'enable_reports' => ($raw['gdrive_enable_reports'] ?? '1') === '1',
        'fallback_local' => ($raw['gdrive_fallback_local'] ?? '1') === '1',
        'folder_map' => $folderMap,
        'custom_doc_categories' => $customDocCats,
        'custom_procurement_types' => $customProcTypes,
    ];
    return $cache;
}

function gdriveIsModuleActive(PDO $db, string $module): bool {
    $cfg = gdriveGetConfig($db);
    if (!$cfg['is_connected']) {
        return false;
    }
    return match ($module) {
        'downloads' => $cfg['enable_downloads'],
        'procurement' => $cfg['enable_procurement'],
        'news', 'newsletters', 'articles', 'editor' => $cfg['enable_news'],
        'monthly_reports', 'reports' => $cfg['enable_reports'],
        default => true,
    };
}

function gdriveIsUrl(string $url): bool {
    $u = trim($url);
    return $u !== '' && preg_match('#^https?://(drive\.google\.com|lh3\.googleusercontent\.com|docs\.google\.com)/#i', $u) === 1;
}

function gdriveExtractFileId(string $url): string {
    $u = trim($url);
    if ($u === '') return '';
    if (preg_match('#drive\.google\.com/file/d/([A-Za-z0-9_-]{10,})#i', $u, $m)) return $m[1];
    if (preg_match('#lh3\.googleusercontent\.com/d/([A-Za-z0-9_-]{10,})#i', $u, $m)) return $m[1];
    if (preg_match('#drive\.google\.com/(?:thumbnail|uc|open)\?[^#]*\bid=([A-Za-z0-9_-]{10,})#i', $u, $m)) return $m[1];
    return '';
}

function gdriveImageUrl(string $urlOrId, int $width = 1600): string {
    $val = trim($urlOrId);
    if ($val === '') return '';
    if (preg_match('/^[A-Za-z0-9_-]{15,100}$/', $val)) {
        return 'https://lh3.googleusercontent.com/d/' . $val . '=w' . max(200, min(2400, $width));
    }
    $id = gdriveExtractFileId($val);
    if ($id !== '') {
        return 'https://lh3.googleusercontent.com/d/' . $id . '=w' . max(200, min(2400, $width));
    }
    return $val;
}

function gdrivePreviewUrl(string $url): string {
    $id = gdriveExtractFileId($url);
    return $id !== '' ? 'https://drive.google.com/file/d/' . $id . '/preview' : '';
}

/**
 * อ่าน/สร้างตั้งค่า AI Auto-Publisher API (สำหรับให้ AI Skill อัปโหลดขึ้นเว็บตรงโดยไม่ต้องเข้าหลังบ้าน)
 */
function gdriveGetAiPublisherConfig(PDO $db, bool $refresh = false): array {
    static $cache = null;
    if ($cache !== null && !$refresh) {
        return $cache;
    }
    $enabled = gdriveSettingRead($db, 'ai_publish_enabled', '1') === '1';
    $token = trim(gdriveSettingRead($db, 'ai_publish_api_token', ''));
    if ($token === '') {
        try {
            $token = bin2hex(random_bytes(32));
            gdriveSettingWrite($db, 'ai_publish_api_token', $token);
        } catch (Throwable $e) {
            $token = hash('sha256', __DIR__ . '|sena_ai_publish_token');
        }
    }
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = (string)($_SERVER['HTTP_HOST'] ?? 'krumost.com');
    $endpointUrl = $scheme . '://' . $host . rtrim((string)(defined('BASE_URL') ? BASE_URL : ''), '/') . '/api/ai_publish.php';
    $cache = [
        'enabled' => $enabled,
        'token' => $token,
        'endpoint_url' => $endpointUrl,
    ];
    return $cache;
}

/**
 * ดึง Google Drive File ID ทั้งหมดที่ฝังอยู่ในเนื้อหา HTML (เช่น รูปในข่าว / อัลบั้มกริด)
 */
function gdriveExtractAllFileIdsFromHtml(string $html): array {
    if ($html === '') return [];
    $ids = [];
    if (preg_match_all('#(?:lh3\.googleusercontent\.com/d/|drive\.google\.com/file/d/|drive\.google\.com/(?:thumbnail|uc|open)\?[^"\'\s>]*\bid=)([A-Za-z0-9_-]{15,100})#i', $html, $matches)) {
        foreach ($matches[1] as $fid) {
            $ids[$fid] = true;
        }
    }
    return array_keys($ids);
}

/**
 * ตรวจสอบว่าไฟล์ Google Drive ID นี้ยังถูกใช้งานอยู่ในหน้า/ข่าว/เอกสารอื่นหรือไม่
 * (ยกเว้น cms_media_assets เมื่อ $ignoreMediaLibrary = true เพื่อให้ลบภาพที่ไม่ถูกใช้ที่อื่นแล้วได้จริง)
 */
function gdriveIsFileIdReferenced(PDO $db, string $fileId, bool $ignoreMediaLibrary = false): bool {
    if ($fileId === '' || !preg_match('/^[A-Za-z0-9_-]{15,100}$/', $fileId)) {
        return true;
    }
    $like = '%' . strtr($fileId, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
    $checks = [
        ['downloads', 'file_url'],
        ['procurement_notices', 'external_url'],
        ['monthly_reports', 'media_url'],
        ['monthly_reports', 'cover_image'],
        ['news', 'image'],
        ['news', 'content'],
        ['newsletters', 'image'],
        ['newsletters', 'content'],
        ['articles', 'image'],
        ['articles', 'content'],
        ['banners', 'image'],
        ['cms_pages', 'content'],
    ];
    if (!$ignoreMediaLibrary) {
        $checks[] = ['cms_media_assets', 'path'];
    }
    foreach ($checks as [$table, $col]) {
        try {
            $stmt = $db->prepare("SELECT 1 FROM {$table} WHERE {$col} LIKE ? ESCAPE '!' LIMIT 1");
            $stmt->execute([$like]);
            if ($stmt->fetchColumn() !== false) {
                return true;
            }
        } catch (Throwable $e) {
            // Table/column may not exist on older installations; skip safely.
        }
    }
    return false;
}

/**
 * ย้ายไฟล์บน Google Drive ลงถังขยะอย่างปลอดภัยเมื่อลบหรือเปลี่ยนไฟล์ในเว็บ (ตรวจก่อนว่าไม่มีรายการอื่นใช้อยู่)
 */
function gdriveTrashFileIdIfUnused(PDO $db, string $fileId, bool $cleanupOrphanMediaRow = true): array {
    $fileId = trim($fileId);
    if ($fileId === '' || !preg_match('/^[A-Za-z0-9_-]{15,100}$/', $fileId)) {
        return ['trashed' => false, 'reason' => 'not_drive_id'];
    }
    $cfg = gdriveGetConfig($db);
    if (!$cfg['is_connected']) {
        return ['trashed' => false, 'reason' => 'not_connected'];
    }
    // Check if any content record still uses this file
    if (gdriveIsFileIdReferenced($db, $fileId, $cleanupOrphanMediaRow)) {
        return ['trashed' => false, 'reason' => 'still_referenced'];
    }
    $res = gdriveCallAppsScript($cfg, [
        'action' => 'trash',
        'fileId' => $fileId,
    ], 25);

    if (!empty($res['ok'])) {
        if ($cleanupOrphanMediaRow) {
            try {
                $like = '%' . strtr($fileId, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
                $db->prepare("DELETE FROM cms_media_assets WHERE path LIKE ? ESCAPE '!'")->execute([$like]);
            } catch (Throwable $e) {
            }
        }
        return ['trashed' => true, 'id' => $fileId];
    }
    return ['trashed' => false, 'reason' => 'api_error', 'error' => (string)($res['error'] ?? '')];
}

/**
 * ย้ายชุด URL หรือ File ID บน Google Drive ลงถังขยะ (ไม่ซ้ำ, ไม่ลบไฟล์ที่รายการอื่นยังใช้อยู่)
 */
function gdriveTrashUrlsIfUnused(PDO $db, array $urlsOrIds, bool $cleanupOrphanMediaRow = true): int {
    $ids = [];
    foreach ($urlsOrIds as $val) {
        $s = trim((string)$val);
        if ($s === '') continue;
        $fid = preg_match('/^[A-Za-z0-9_-]{15,100}$/', $s) ? $s : gdriveExtractFileId($s);
        if ($fid !== '') {
            $ids[$fid] = true;
        }
    }
    $trashedCount = 0;
    foreach (array_keys($ids) as $fid) {
        $res = gdriveTrashFileIdIfUnused($db, $fid, $cleanupOrphanMediaRow);
        if (!empty($res['trashed'])) {
            $trashedCount++;
        }
    }
    return $trashedCount;
}

/**
 * หาโฟลเดอร์ Google Drive ปลายทางตามโมดูลและหมวดหมู่
 */
function gdriveResolveTargetFolder(PDO $db, string $module, string $category = ''): array {
    $cfg = gdriveGetConfig($db);
    $defaults = gdriveDefaultFolders();
    $cat = trim($category);

    if ($module === 'procurement') {
        return $defaults['modules']['procurement'];
    }
    if ($module === 'monthly_reports' || $module === 'reports') {
        return $defaults['modules']['monthly_reports'];
    }
    if (in_array($module, ['news', 'newsletters', 'articles', 'editor'], true)) {
        return $defaults['modules']['news'];
    }

    // Document / downloads categories
    if ($cat !== '') {
        if (isset($cfg['folder_map'][$cat]) && !empty($cfg['folder_map'][$cat]['id'])) {
            return $cfg['folder_map'][$cat];
        }
        if (isset($defaults['categories'][$cat])) {
            return $defaults['categories'][$cat];
        }
        // Alias matches
        $alias = [
            'คู่มือ/แนวทาง' => 'คู่มือ/แนวทาง สกร.',
            'หลักสูตร' => 'คู่มือ/แนวทาง สกร.',
            'กฎหมาย' => 'พ.ร.บ./กฎหมายการศึกษา',
            'เอกสารวิชาการ' => 'คู่มือ/แนวทาง สกร.',
        ];
        if (isset($alias[$cat]) && isset($defaults['categories'][$alias[$cat]])) {
            return $defaults['categories'][$alias[$cat]];
        }
        // Custom category whose folder has not been created on Drive yet
        $cleanFolder = preg_replace('/[\\\\\/:*?"<>|]+/', '_', $cat);
        return [
            'id' => '',
            'name' => $cleanFolder,
            'parent_id' => $cfg['root_folder_id'],
            'url' => $cfg['root_folder_url'],
            'auto_create' => true,
        ];
    }

    return $defaults['modules']['general'];
}

/**
 * คืนรายการหมวดหมู่เอกสารทั้งหมด (มาตรฐาน + หมวดหมู่ที่ผู้ดูแลเพิ่มเอง)
 */
function gdriveAllDocCategories(PDO $db): array {
    $base = [
        'คู่มือ/แนวทาง สกร.',
        'นโยบาย/แผนการศึกษา',
        'พ.ร.บ./กฎหมายการศึกษา',
        'ข้าราชการครู/วPA',
        'พนักงานราชการ/สิทธิประโยชน์',
        'คำสั่ง',
        'หนังสือราชการ',
        'เรื่องน่ารู้พระราชประวัติ ร.9',
        'คู่มือ/แนวทาง',
        'กฎหมาย',
        'หลักสูตร',
        'เอกสารวิชาการ',
        'ทั่วไป',
    ];
    $cfg = gdriveGetConfig($db);
    $merged = $base;
    foreach ($cfg['custom_doc_categories'] as $c) {
        if (!in_array($c, $merged, true)) {
            $merged[] = $c;
        }
    }
    // Include any categories already present in downloads table
    try {
        foreach ($db->query("SELECT DISTINCT TRIM(doc_category) AS c FROM downloads WHERE COALESCE(TRIM(doc_category), '') <> ''") as $r) {
            $c = trim((string)$r['c']);
            if ($c !== '' && !in_array($c, $merged, true)) {
                $merged[] = $c;
            }
        }
    } catch (Throwable $e) {
    }
    return $merged;
}

/**
 * เพิ่มหมวดหมู่เอกสารใหม่ (+ สร้างโฟลเดอร์ย่อยใน Google Drive อัตโนมัติหากเชื่อมต่ออยู่)
 */
function gdriveAddCustomDocCategory(PDO $db, string $name): array {
    $name = trim(preg_replace('/\s+/u', ' ', $name) ?? '');
    if ($name === '' || mb_strlen($name) > 80) {
        return ['success' => false, 'message' => 'กรุณาระบุชื่อหมวดหมู่เอกสาร (1–80 ตัวอักษร)'];
    }

    $cfg = gdriveGetConfig($db, true);
    $cats = $cfg['custom_doc_categories'];
    $all = gdriveAllDocCategories($db);
    if (!in_array($name, $all, true)) {
        $cats[] = $name;
        gdriveSettingWrite($db, 'custom_doc_categories', json_encode(array_values(array_unique($cats)), JSON_UNESCAPED_UNICODE));
    }

    $folderInfo = null;
    if ($cfg['is_connected']) {
        $folderRes = gdriveEnsureCategoryFolder($db, $name);
        if (!empty($folderRes['success'])) {
            $folderInfo = $folderRes['folder'];
        }
    }

    gdriveGetConfig($db, true);
    return [
        'success' => true,
        'name' => $name,
        'folder' => $folderInfo,
        'message' => $folderInfo
            ? "เพิ่มหมวดหมู่ “{$name}” และสร้างโฟลเดอร์บน Google Drive เรียบร้อยแล้ว"
            : "เพิ่มหมวดหมู่ “{$name}” เรียบร้อยแล้ว (จะสร้างโฟลเดอร์ใน Google Drive อัตโนมัติเมื่ออัปโหลดไฟล์)",
    ];
}

function gdriveDeleteCustomDocCategory(PDO $db, string $name): bool {
    $name = trim($name);
    if ($name === '') return false;
    $cfg = gdriveGetConfig($db, true);
    $cats = array_values(array_filter($cfg['custom_doc_categories'], static fn($c) => $c !== $name));
    gdriveSettingWrite($db, 'custom_doc_categories', json_encode($cats, JSON_UNESCAPED_UNICODE));
    gdriveGetConfig($db, true);
    return true;
}

/**
 * จัดการหมวดหมู่ประกาศจัดซื้อจัดจ้างเพิ่มเติม
 */
function gdriveGetAllProcurementTypes(PDO $db): array {
    $base = [
        'invitation' => ['label' => 'ประกาศเชิญชวน', 'tone' => 'blue'],
        'winner'     => ['label' => 'ผู้ชนะการเสนอราคา', 'tone' => 'emerald'],
        'plan'       => ['label' => 'แผนจัดซื้อจัดจ้าง', 'tone' => 'purple'],
        'median'     => ['label' => 'ประกาศราคากลาง', 'tone' => 'amber'],
        'summary'    => ['label' => 'สรุปผล (สขร.1)', 'tone' => 'slate'],
    ];
    $cfg = gdriveGetConfig($db);
    foreach ($cfg['custom_procurement_types'] as $slug => $meta) {
        if (is_string($slug) && $slug !== '' && is_array($meta) && !empty($meta['label'])) {
            $base[$slug] = [
                'label' => (string)$meta['label'],
                'tone' => (string)($meta['tone'] ?? 'teal'),
                'custom' => true,
            ];
        }
    }
    return $base;
}

function gdriveAddCustomProcurementType(PDO $db, string $label, string $tone = 'teal'): array {
    $label = trim(preg_replace('/\s+/u', ' ', $label) ?? '');
    if ($label === '' || mb_strlen($label) > 60) {
        return ['success' => false, 'message' => 'กรุณาระบุชื่อหมวดหมู่จัดซื้อจัดจ้าง (1–60 ตัวอักษร)'];
    }
    $allowedTones = ['blue', 'emerald', 'purple', 'amber', 'teal', 'indigo', 'sky', 'rose', 'slate'];
    if (!in_array($tone, $allowedTones, true)) $tone = 'teal';

    $cfg = gdriveGetConfig($db, true);
    $types = $cfg['custom_procurement_types'];
    $slug = 'cat_' . substr(md5($label), 0, 8);
    // Avoid duplicating exact label
    foreach (gdriveGetAllProcurementTypes($db) as $k => $info) {
        if ($info['label'] === $label) {
            return ['success' => true, 'slug' => $k, 'label' => $label, 'message' => "มีหมวดหมู่ “{$label}” อยู่แล้ว"];
        }
    }
    $types[$slug] = ['label' => $label, 'tone' => $tone];
    gdriveSettingWrite($db, 'custom_procurement_types', json_encode($types, JSON_UNESCAPED_UNICODE));
    gdriveGetConfig($db, true);

    return ['success' => true, 'slug' => $slug, 'label' => $label, 'message' => "เพิ่มหมวดหมู่จัดซื้อจัดจ้าง “{$label}” เรียบร้อยแล้ว"];
}

function gdriveDeleteCustomProcurementType(PDO $db, string $slug): bool {
    $cfg = gdriveGetConfig($db, true);
    if (!isset($cfg['custom_procurement_types'][$slug])) return false;
    unset($cfg['custom_procurement_types'][$slug]);
    gdriveSettingWrite($db, 'custom_procurement_types', json_encode($cfg['custom_procurement_types'], JSON_UNESCAPED_UNICODE));
    gdriveGetConfig($db, true);
    return true;
}

/**
 * เรียก Google Apps Script Web App อย่างปลอดภัย (รองรับ 302 redirect ของ Google)
 */
function gdriveCallAppsScript(array $cfg, array $payload, int $timeout = 90): array {
    $url = trim((string)($cfg['apps_script_url'] ?? ''));
    if ($url === '' || !preg_match('#^https://script\.google\.com/macros/s/[A-Za-z0-9_-]+/exec#i', $url)) {
        return ['ok' => false, 'error' => 'ยังไม่ได้ตั้งค่า Google Apps Script Web App URL ที่ถูกต้อง'];
    }
    if (!function_exists('curl_init')) {
        return ['ok' => false, 'error' => 'เซิร์ฟเวอร์ไม่รองรับ PHP cURL'];
    }

    $payload['secret'] = (string)($cfg['api_secret'] ?? '');
    $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($body === false) {
        return ['ok' => false, 'error' => 'ไม่สามารถเข้ารหัสข้อมูล JSON ได้'];
    }

    // Step 1: POST JSON to Apps Script (manual redirect handling for Plesk open_basedir compatibility)
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: text/plain; charset=UTF-8',
            'Accept: application/json',
        ],
    ]);

    $rawResp = curl_exec($ch);
    $errno = curl_errno($ch);
    $err = curl_error($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);

    if ($errno !== 0 || $rawResp === false) {
        return ['ok' => false, 'error' => 'เชื่อมต่อ Google Apps Script ไม่สำเร็จ: ' . ($err ?: 'cURL #' . $errno)];
    }

    $respHeaders = substr((string)$rawResp, 0, $headerSize);
    $resp = substr((string)$rawResp, $headerSize);

    // Step 2: Follow Google Apps Script 302 redirect (POST -> GET on script.googleusercontent.com)
    $redirects = 0;
    while (in_array($httpCode, [301, 302, 303, 307, 308], true) && $redirects < 5) {
        if (!preg_match('/^location:\s*(\S+)/im', $respHeaders, $locMatch)) {
            break;
        }
        $nextUrl = trim($locMatch[1]);
        if (!preg_match('#^https://[a-z0-9.-]*google(?:usercontent)?\.com/#i', $nextUrl)) {
            return ['ok' => false, 'error' => 'ปลายทาง Redirect ไม่ใช่โดเมน Google ที่อนุญาต'];
        }
        $redirects++;
        $ch2 = curl_init($nextUrl);
        curl_setopt_array($ch2, [
            CURLOPT_HTTPGET => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
            ],
        ]);
        $rawResp2 = curl_exec($ch2);
        $errno2 = curl_errno($ch2);
        $err2 = curl_error($ch2);
        $httpCode = (int)curl_getinfo($ch2, CURLINFO_HTTP_CODE);
        $headerSize2 = (int)curl_getinfo($ch2, CURLINFO_HEADER_SIZE);
        curl_close($ch2);

        if ($errno2 !== 0 || $rawResp2 === false) {
            return ['ok' => false, 'error' => 'อ่านผลลัพธ์จาก Google Apps Script ไม่สำเร็จ: ' . ($err2 ?: 'cURL #' . $errno2)];
        }
        $respHeaders = substr((string)$rawResp2, 0, $headerSize2);
        $resp = substr((string)$rawResp2, $headerSize2);
    }

    $decoded = json_decode((string)$resp, true);
    if (!is_array($decoded)) {
        $snippet = mb_substr(trim(strip_tags((string)$resp)), 0, 160);
        if (stripos((string)$resp, 'accounts.google.com') !== false || stripos((string)$resp, 'Sign in') !== false) {
            return ['ok' => false, 'error' => 'สิทธิ์การเผยแพร่ Apps Script ยังไม่เป็นสาธารณะ กรุณาตั้งค่า “ผู้ที่มีสิทธิ์เข้าถึง = ทุกคน (Anyone)” แล้ว Deploy ใหม่'];
        }
        return ['ok' => false, 'error' => "ผลลัพธ์จาก Apps Script ไม่ถูกต้อง (HTTP {$httpCode}): {$snippet}"];
    }

    return $decoded;
}

/**
 * ทดสอบการเชื่อมต่อกับ Google Apps Script + ดึงข้อมูลพื้นที่ Google Drive
 */
function gdriveTestConnection(PDO $db): array {
    $cfg = gdriveGetConfig($db, true);
    $res = gdriveCallAppsScript($cfg, [
        'action' => 'ping',
        'rootFolderId' => $cfg['root_folder_id'],
    ], 30);

    if (empty($res['ok'])) {
        return ['success' => false, 'message' => (string)($res['error'] ?? 'เชื่อมต่อไม่สำเร็จ')];
    }
    return [
        'success' => true,
        'folder_name' => (string)($res['folderName'] ?? 'sena_hub'),
        'folder_url' => (string)($res['folderUrl'] ?? $cfg['root_folder_url']),
        'storage_used' => (int)($res['storageUsed'] ?? 0),
        'storage_limit' => (int)($res['storageLimit'] ?? 0),
        'subfolder_count' => (int)($res['subfolderCount'] ?? 0),
        'message' => 'เชื่อมต่อ Google Drive สำเร็จแล้ว!',
    ];
}

/**
 * สร้างหรือยืนยันโฟลเดอร์ย่อยตามชื่อหมวดหมู่ใน Google Drive
 */
function gdriveEnsureCategoryFolder(PDO $db, string $categoryName): array {
    $cfg = gdriveGetConfig($db, true);
    if (!$cfg['is_connected']) {
        return ['success' => false, 'message' => 'ยังไม่ได้เชื่อมต่อ Apps Script'];
    }
    $cleanName = preg_replace('/[\\\\\/:*?"<>|]+/', '_', trim($categoryName)) ?? trim($categoryName);
    if ($cleanName === '') {
        return ['success' => false, 'message' => 'ชื่อโฟลเดอร์ว่าง'];
    }

    $res = gdriveCallAppsScript($cfg, [
        'action' => 'ensure_folder',
        'parentId' => $cfg['root_folder_id'],
        'folderName' => $cleanName,
    ], 40);

    if (empty($res['ok']) || empty($res['id'])) {
        return ['success' => false, 'message' => (string)($res['error'] ?? 'สร้างโฟลเดอร์ไม่สำเร็จ')];
    }

    $folder = [
        'id' => (string)$res['id'],
        'name' => (string)($res['name'] ?? $cleanName),
        'url' => (string)($res['url'] ?? ('https://drive.google.com/drive/folders/' . $res['id'] . '?usp=sharing')),
    ];
    $map = $cfg['folder_map'];
    $map[$categoryName] = $folder;
    gdriveSettingWrite($db, 'gdrive_folder_map', json_encode($map, JSON_UNESCAPED_UNICODE));
    gdriveGetConfig($db, true);

    return ['success' => true, 'folder' => $folder];
}

/**
 * ปรับขนาด/หมุนรูปภาพชั่วคราวก่อนอัปโหลดขึ้น Drive เพื่อลดขนาดไฟล์และโหลดไว
 */
function gdrivePrepareBytesForUpload(string $tmpPath, string $ext, bool $isImage): array {
    $bytes = @file_get_contents($tmpPath);
    if ($bytes === false) {
        return ['ok' => false, 'error' => 'ไม่สามารถอ่านไฟล์ชั่วคราวได้'];
    }
    $mime = function_exists('mime_content_type') ? (string)(@mime_content_type($tmpPath) ?: '') : '';
    if ($mime === '') {
        $mimeMap = [
            'pdf' => 'application/pdf',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xls' => 'application/vnd.ms-excel',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'ppt' => 'application/vnd.ms-powerpoint',
            'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
        ];
        $mime = $mimeMap[$ext] ?? 'application/octet-stream';
    }

    // Optional GD resize if photo is huge (> 2000px or > 2.5MB) and not animated GIF
    if ($isImage && in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) && function_exists('imagecreatefromstring')) {
        $info = @getimagesize($tmpPath);
        if (is_array($info) && ($info[0] > 2000 || $info[1] > 2000 || strlen($bytes) > 2621440)) {
            $src = @imagecreatefromstring($bytes);
            if ($src) {
                $w = imagesx($src);
                $h = imagesy($src);
                $maxDim = 1800;
                $ratio = min($maxDim / max(1, $w), $maxDim / max(1, $h), 1.0);
                $nw = max(1, (int)round($w * $ratio));
                $nh = max(1, (int)round($h * $ratio));
                $dst = imagecreatetruecolor($nw, $nh);
                if ($ext === 'png' || $ext === 'webp') {
                    imagealphablending($dst, false);
                    imagesavealpha($dst, true);
                }
                imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
                ob_start();
                if ($ext === 'png') {
                    imagepng($dst, null, 7);
                    $mime = 'image/png';
                } elseif ($ext === 'webp' && function_exists('imagewebp')) {
                    imagewebp($dst, null, 84);
                    $mime = 'image/webp';
                } else {
                    imagejpeg($dst, null, 86);
                    $mime = 'image/jpeg';
                }
                $optimized = ob_get_clean();
                imagedestroy($src);
                imagedestroy($dst);
                if (is_string($optimized) && strlen($optimized) > 200 && strlen($optimized) < strlen($bytes)) {
                    $bytes = $optimized;
                }
            }
        }
    }

    return ['ok' => true, 'bytes' => $bytes, 'mime' => $mime, 'size' => strlen($bytes)];
}

/**
 * อัปโหลดไฟล์จากไฟล์บนเครื่อง/ชั่วคราว ขึ้น Google Drive ตรงเข้าโฟลเดอร์หมวดหมู่
 */
function gdriveUploadLocalPath(PDO $db, string $localPath, string $desiredFilename, string $module, string $category = '', bool $isImage = false): array {
    $cfg = gdriveGetConfig($db);
    if (!$cfg['is_connected']) {
        return ['success' => false, 'message' => 'ยังไม่ได้เชื่อมต่อ Google Drive Apps Script'];
    }
    if (!is_file($localPath) || !is_readable($localPath)) {
        return ['success' => false, 'message' => 'ไม่พบไฟล์ต้นทางสำหรับอัปโหลด'];
    }

    $ext = strtolower(pathinfo($desiredFilename, PATHINFO_EXTENSION));
    $maxBytes = $isImage ? 15 * 1024 * 1024 : 25 * 1024 * 1024;
    if (filesize($localPath) > $maxBytes) {
        $limitMb = (int)($maxBytes / (1024 * 1024));
        return ['success' => false, 'message' => "ไฟล์มีขนาดใหญ่เกิน {$limitMb} MB (แนะนำให้อัปโหลดเข้าโฟลเดอร์ Google Drive โดยตรงแล้ววางลิงก์)"];
    }

    $prep = gdrivePrepareBytesForUpload($localPath, $ext, $isImage);
    if (empty($prep['ok'])) {
        return ['success' => false, 'message' => (string)$prep['error']];
    }

    $target = gdriveResolveTargetFolder($db, $module, $category);
    $cleanFilename = preg_replace('/[\\\\\/:*?"<>|\r\n\t]+/', '_', trim($desiredFilename)) ?? 'file.' . ($ext ?: 'bin');
    if ($cleanFilename === '') {
        $cleanFilename = date('Ymd_His') . '.' . ($ext ?: 'bin');
    }

    $res = gdriveCallAppsScript($cfg, [
        'action' => 'upload',
        'folderId' => (string)($target['id'] ?? ''),
        'parentId' => $cfg['root_folder_id'],
        'folderName' => (string)($target['name'] ?? ''),
        'filename' => $cleanFilename,
        'mimeType' => $prep['mime'],
        'base64' => base64_encode($prep['bytes']),
        'isImage' => $isImage,
    ], 120);

    if (empty($res['ok']) || empty($res['id'])) {
        return ['success' => false, 'message' => (string)($res['error'] ?? 'อัปโหลดขึ้น Google Drive ไม่สำเร็จ')];
    }

    // Cache newly auto-created category subfolder ID
    if (!empty($target['auto_create']) && $category !== '' && !empty($res['folderId'])) {
        $map = $cfg['folder_map'];
        $map[$category] = [
            'id' => (string)$res['folderId'],
            'name' => (string)($res['folderName'] ?? $target['name']),
            'url' => (string)($res['folderUrl'] ?? ('https://drive.google.com/drive/folders/' . $res['folderId'] . '?usp=sharing')),
        ];
        gdriveSettingWrite($db, 'gdrive_folder_map', json_encode($map, JSON_UNESCAPED_UNICODE));
        gdriveGetConfig($db, true);
    }

    $fileId = (string)$res['id'];
    $sizeBytes = (int)($res['size'] ?? $prep['size']);
    return [
        'success' => true,
        'storage' => 'gdrive',
        'id' => $fileId,
        'filename' => (string)($res['name'] ?? $cleanFilename),
        'size' => $sizeBytes,
        'size_text' => function_exists('formatBytes') ? formatBytes($sizeBytes) : (round($sizeBytes / 1024) . ' KB'),
        'view_url' => 'https://drive.google.com/file/d/' . $fileId . '/view?usp=sharing',
        'preview_url' => 'https://drive.google.com/file/d/' . $fileId . '/preview',
        'image_url' => 'https://lh3.googleusercontent.com/d/' . $fileId . '=w1600',
        'folder_id' => (string)($res['folderId'] ?? ($target['id'] ?? $cfg['root_folder_id'])),
        'folder_url' => (string)($res['folderUrl'] ?? ($target['url'] ?? $cfg['root_folder_url'])),
    ];
}

/**
 * อัปโหลดจาก $_FILES[...]: ส่งตรงเข้า Google Drive ก่อน (ไม่กินพื้นที่เซิร์ฟเวอร์)
 * และตกกลับไปที่เซิร์ฟเวอร์อัตโนมัติเฉพาะเมื่อยังไม่ได้ตั้งค่า Apps Script และเปิด fallback ไว้
 */
function gdriveHandleAdminUpload(PDO $db, array $file, string $module, string $category = '', string $localFallbackDir = 'documents', bool $isImage = false, string $titlePrefix = ''): array {
    if (empty($file['name']) || (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'ไม่พบไฟล์ที่อัปโหลด หรือไฟล์อัปโหลดไม่สมบูรณ์'];
    }

    $origName = basename((string)$file['name']);
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    $allowedImage = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    $allowedDoc = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'zip', 'jpg', 'jpeg', 'png', 'webp'];
    $allowed = $isImage ? $allowedImage : $allowedDoc;
    if (!in_array($ext, $allowed, true)) {
        return ['success' => false, 'message' => 'ชนิดไฟล์ .' . $ext . ' ไม่รองรับสำหรับการอัปโหลดในส่วนนี้'];
    }

    $cfg = gdriveGetConfig($db);
    $useDrive = gdriveIsModuleActive($db, $module);

    if ($useDrive) {
        $stamp = date('Ymd_His');
        $safeBase = $titlePrefix !== ''
            ? mb_substr(preg_replace('/[\\\\\/:*?"<>|\r\n\t]+/', ' ', trim($titlePrefix)) ?? '', 0, 90)
            : pathinfo($origName, PATHINFO_FILENAME);
        $safeBase = trim($safeBase) !== '' ? trim($safeBase) : $stamp;
        $desiredName = $safeBase . '_' . $stamp . '.' . $ext;

        $up = gdriveUploadLocalPath($db, (string)$file['tmp_name'], $desiredName, $module, $category, $isImage);
        if (!empty($up['success'])) {
            $up['ext'] = strtoupper($ext);
            return $up;
        }
        if (!$cfg['fallback_local']) {
            return $up;
        }
        // Fallback to local server with notice
        $local = uploadFile($file, $localFallbackDir, $isImage ? ['orient_jpeg' => true] : []);
        if (!empty($local['success'])) {
            return [
                'success' => true,
                'storage' => 'local',
                'path' => (string)$local['path'],
                'size' => (int)($local['size'] ?? 0),
                'size_text' => !empty($local['size']) && function_exists('formatBytes') ? formatBytes((int)$local['size']) : '',
                'ext' => strtoupper($ext),
                'notice' => 'อัปโหลดเข้า Google Drive ไม่สำเร็จชั่วคราว (' . ($up['message'] ?? '') . ') จึงบันทึกไว้ในเซิร์ฟเวอร์แทน',
            ];
        }
        return ['success' => false, 'message' => (string)($local['message'] ?? 'อัปโหลดไม่สำเร็จ')];
    }

    // Google Drive Apps Script not yet connected -> local storage fallback
    $local = uploadFile($file, $localFallbackDir, $isImage ? ['orient_jpeg' => true] : []);
    if (!empty($local['success'])) {
        return [
            'success' => true,
            'storage' => 'local',
            'path' => (string)$local['path'],
            'size' => (int)($local['size'] ?? 0),
            'size_text' => !empty($local['size']) && function_exists('formatBytes') ? formatBytes((int)$local['size']) : '',
            'ext' => strtoupper($ext),
            'notice' => !$cfg['is_connected'] ? 'บันทึกในเซิร์ฟเวอร์ชั่วคราว (ตั้งค่าเชื่อมต่อ Google Drive ที่เมนู “คลังเก็บไฟล์ Google Drive” เพื่อเก็บไฟล์บน Drive อัตโนมัติ)' : '',
        ];
    }
    return ['success' => false, 'message' => (string)($local['message'] ?? 'อัปโหลดไม่สำเร็จ')];
}

/**
 * สร้างโค้ด Google Apps Script (Code.gs) สำเร็จรูปพร้อม Root Folder ID และ API Secret
 */
function gdriveGenerateAppsScriptCode(array $cfg): string {
    $rootId = addslashes((string)($cfg['root_folder_id'] ?? GDRIVE_DEFAULT_ROOT_FOLDER_ID));
    $secret = addslashes((string)($cfg['api_secret'] ?? ''));
    return <<<JS
/**
 * SENA Digital Hub — Google Drive Cloud Storage Bridge (Apps Script Web App)
 * คัดลอกโค้ดนี้ไปวางใน https://script.google.com แล้วกด Deploy -> New deployment -> Web app
 * ตั้งค่า: Execute as = Me (บัญชีเจ้าของโฟลเดอร์ sena_hub) | Who has access = Anyone (ทุกคน)
 */
const ROOT_FOLDER_ID = '{$rootId}';
const API_SECRET = '{$secret}';

function doPost(e) {
  try {
    const raw = (e && e.postData && e.postData.contents) ? e.postData.contents : '{}';
    const data = JSON.parse(raw);

    if (!data.secret || data.secret !== API_SECRET) {
      return jsonOut({ ok: false, error: 'รหัสความปลอดภัย (API Secret) ไม่ตรงกัน' });
    }

    const action = String(data.action || 'ping');

    if (action === 'ping') {
      const root = DriveApp.getFolderById(data.rootFolderId || ROOT_FOLDER_ID);
      let subCount = 0;
      const it = root.getFolders();
      while (it.hasNext()) { it.next(); subCount++; }
      return jsonOut({
        ok: true,
        folderId: root.getId(),
        folderName: root.getName(),
        folderUrl: root.getUrl(),
        subfolderCount: subCount,
        storageUsed: DriveApp.getStorageUsed(),
        storageLimit: DriveApp.getStorageLimit()
      });
    }

    if (action === 'ensure_folder') {
      const parent = DriveApp.getFolderById(data.parentId || ROOT_FOLDER_ID);
      const folder = getOrCreateSubfolder_(parent, String(data.folderName || 'เอกสารเพิ่มเติม'));
      safeSharePublicView_(folder);
      return jsonOut({
        ok: true,
        id: folder.getId(),
        name: folder.getName(),
        url: 'https://drive.google.com/drive/folders/' + folder.getId() + '?usp=sharing'
      });
    }

    if (action === 'upload') {
      let folder = null;
      if (data.folderId) {
        try { folder = DriveApp.getFolderById(String(data.folderId)); } catch (err) { folder = null; }
      }
      if (!folder) {
        const parent = DriveApp.getFolderById(data.parentId || ROOT_FOLDER_ID);
        folder = data.folderName ? getOrCreateSubfolder_(parent, String(data.folderName)) : parent;
      }

      const bytes = Utilities.base64Decode(String(data.base64 || ''));
      const mimeType = String(data.mimeType || 'application/octet-stream');
      const filename = String(data.filename || ('upload_' + Date.now()));
      const blob = Utilities.newBlob(bytes, mimeType, filename);
      const file = folder.createFile(blob);
      safeSharePublicView_(file);

      const id = file.getId();
      return jsonOut({
        ok: true,
        id: id,
        name: file.getName(),
        size: file.getSize(),
        folderId: folder.getId(),
        folderName: folder.getName(),
        folderUrl: 'https://drive.google.com/drive/folders/' + folder.getId() + '?usp=sharing',
        viewUrl: 'https://drive.google.com/file/d/' + id + '/view?usp=sharing',
        previewUrl: 'https://drive.google.com/file/d/' + id + '/preview',
        imageUrl: 'https://lh3.googleusercontent.com/d/' + id + '=w1600'
      });
    }

    if (action === 'trash' && data.fileId) {
      const f = DriveApp.getFileById(String(data.fileId));
      f.setTrashed(true);
      return jsonOut({ ok: true, id: f.getId(), trashed: true });
    }

    return jsonOut({ ok: false, error: 'ไม่รองรับคำสั่ง: ' + action });
  } catch (err) {
    return jsonOut({ ok: false, error: String(err && err.message ? err.message : err) });
  }
}

function doGet() {
  return jsonOut({ ok: true, service: 'SENA Digital Hub Google Drive Bridge', status: 'ready' });
}

function getOrCreateSubfolder_(parent, name) {
  const clean = name.trim() || 'เอกสารเพิ่มเติม';
  const it = parent.getFoldersByName(clean);
  if (it.hasNext()) return it.next();
  return parent.createFolder(clean);
}

function safeSharePublicView_(item) {
  try {
    item.setSharing(DriveApp.Access.ANYONE_WITH_LINK, DriveApp.Permission.VIEW);
  } catch (e) {
    // Inherited from sena_hub parent folder
  }
}

function jsonOut(obj) {
  return ContentService
    .createTextOutput(JSON.stringify(obj))
    .setMimeType(ContentService.MimeType.JSON);
}
JS;
}

/**
 * วิเคราะห์พื้นที่เก็บไฟล์บนเซิร์ฟเวอร์ (uploads/) เพื่อช่วยให้ผู้ดูแลเห็นพื้นที่ที่ประหยัดได้
 */
function gdriveScanServerUploads(): array {
    $uploadsRoot = dirname(__DIR__) . '/uploads';
    $groups = [];
    $totalBytes = 0;
    $totalFiles = 0;

    if (!is_dir($uploadsRoot)) {
        return ['total_bytes' => 0, 'total_files' => 0, 'groups' => []];
    }

    $entries = @scandir($uploadsRoot) ?: [];
    foreach ($entries as $entry) {
        if ($entry === '.' || $entry === '..' || str_starts_with($entry, '.')) continue;
        $full = $uploadsRoot . '/' . $entry;
        if (is_dir($full)) {
            $b = 0;
            $c = 0;
            $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($full, FilesystemIterator::SKIP_DOTS));
            foreach ($it as $f) {
                if ($f->isFile()) {
                    $b += (int)$f->getSize();
                    $c++;
                }
            }
            $groups[$entry] = ['name' => $entry, 'bytes' => $b, 'files' => $c];
            $totalBytes += $b;
            $totalFiles += $c;
        } elseif (is_file($full)) {
            $b = (int)filesize($full);
            $groups['_root'] = [
                'name' => 'uploads (ราก)',
                'bytes' => ($groups['_root']['bytes'] ?? 0) + $b,
                'files' => ($groups['_root']['files'] ?? 0) + 1,
            ];
            $totalBytes += $b;
            $totalFiles++;
        }
    }

    uasort($groups, static fn($a, $b) => $b['bytes'] <=> $a['bytes']);
    return [
        'total_bytes' => $totalBytes,
        'total_files' => $totalFiles,
        'groups' => array_values($groups),
    ];
}

/**
 * นับรายการที่ยังเก็บไฟล์ไว้บนเซิร์ฟเวอร์ (พร้อมย้ายขึ้น Google Drive ได้ทันที)
 */
function gdriveCountMigratableLocalRecords(PDO $db): array {
    $counts = [
        'downloads' => 0,
        'procurement_notices' => 0,
        'monthly_reports' => 0,
        'news' => 0,
        'newsletters' => 0,
        'articles' => 0,
    ];
    $queries = [
        'downloads' => "SELECT COUNT(*) FROM downloads WHERE COALESCE(file_path, '') <> '' AND file_path NOT LIKE 'http%'",
        'procurement_notices' => "SELECT COUNT(*) FROM procurement_notices WHERE COALESCE(file_path, '') <> '' AND file_path NOT LIKE 'http%'",
        'monthly_reports' => "SELECT COUNT(*) FROM monthly_reports WHERE (COALESCE(file_path, '') <> '' AND file_path NOT LIKE 'http%') OR (COALESCE(cover_image, '') <> '' AND cover_image NOT LIKE 'http%')",
        'news' => "SELECT COUNT(*) FROM news WHERE COALESCE(image, '') <> '' AND image NOT LIKE 'http%'",
        'newsletters' => "SELECT COUNT(*) FROM newsletters WHERE COALESCE(image, '') <> '' AND image NOT LIKE 'http%'",
        'articles' => "SELECT COUNT(*) FROM articles WHERE COALESCE(image, '') <> '' AND image NOT LIKE 'http%'",
    ];
    foreach ($queries as $k => $sql) {
        try {
            $counts[$k] = (int)$db->query($sql)->fetchColumn();
        } catch (Throwable $e) {
        }
    }
    return $counts;
}

/**
 * ย้ายไฟล์บนเซิร์ฟเวอร์ของโมดูลที่เลือกขึ้น Google Drive และลบไฟล์เดิมบนเซิร์ฟเวอร์ (คืนพื้นที่ทันที)
 */
function gdriveMigrateModuleLocalFiles(PDO $db, string $table, int $batchLimit = 10): array {
    $cfg = gdriveGetConfig($db, true);
    if (!$cfg['is_connected']) {
        return ['success' => false, 'migrated' => 0, 'failed' => 0, 'freed_bytes' => 0, 'message' => 'กรุณาเชื่อมต่อ Google Drive Apps Script ก่อนย้ายไฟล์'];
    }

    $migrated = 0;
    $failed = 0;
    $freed = 0;
    $errors = [];
    $limit = max(1, min(30, $batchLimit));

    if ($table === 'downloads') {
        $rows = $db->query("SELECT id, title, file_path, doc_category FROM downloads WHERE COALESCE(file_path, '') <> '' AND file_path NOT LIKE 'http%' LIMIT {$limit}")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) {
            $abs = resolveStoredUploadPath((string)$r['file_path']);
            if (!$abs || !is_file($abs)) { $failed++; continue; }
            $ext = strtolower(pathinfo($abs, PATHINFO_EXTENSION)) ?: 'pdf';
            $fname = mb_substr(preg_replace('/[\\\\\/:*?"<>|\r\n\t]+/', ' ', (string)$r['title']) ?? 'doc', 0, 90) . '.' . $ext;
            $up = gdriveUploadLocalPath($db, $abs, $fname, 'downloads', (string)$r['doc_category'], false);
            if (!empty($up['success'])) {
                $bytes = (int)@filesize($abs);
                $db->prepare("UPDATE downloads SET file_url = ?, file_path = '', file_size = ? WHERE id = ?")
                    ->execute([$up['view_url'], $up['size_text'], (int)$r['id']]);
                deleteStoredUploadFile((string)$r['file_path']);
                $migrated++;
                $freed += $bytes;
            } else {
                $failed++;
                $errors[] = $r['title'] . ': ' . ($up['message'] ?? '');
            }
        }
    } elseif ($table === 'procurement_notices') {
        $rows = $db->query("SELECT id, title, file_path FROM procurement_notices WHERE COALESCE(file_path, '') <> '' AND file_path NOT LIKE 'http%' LIMIT {$limit}")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) {
            $abs = resolveStoredUploadPath((string)$r['file_path']);
            if (!$abs || !is_file($abs)) { $failed++; continue; }
            $ext = strtolower(pathinfo($abs, PATHINFO_EXTENSION)) ?: 'pdf';
            $fname = mb_substr(preg_replace('/[\\\\\/:*?"<>|\r\n\t]+/', ' ', (string)$r['title']) ?? 'proc', 0, 90) . '.' . $ext;
            $up = gdriveUploadLocalPath($db, $abs, $fname, 'procurement', '', false);
            if (!empty($up['success'])) {
                $bytes = (int)@filesize($abs);
                $db->prepare("UPDATE procurement_notices SET external_url = ?, file_path = '' WHERE id = ?")
                    ->execute([$up['view_url'], (int)$r['id']]);
                deleteStoredUploadFile((string)$r['file_path']);
                $migrated++;
                $freed += $bytes;
            } else {
                $failed++;
                $errors[] = $r['title'] . ': ' . ($up['message'] ?? '');
            }
        }
    } elseif ($table === 'monthly_reports') {
        $rows = $db->query("SELECT id, title, file_path, cover_image, media_url FROM monthly_reports WHERE (COALESCE(file_path, '') <> '' AND file_path NOT LIKE 'http%') OR (COALESCE(cover_image, '') <> '' AND cover_image NOT LIKE 'http%') LIMIT {$limit}")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) {
            $changed = false;
            $newMediaUrl = (string)$r['media_url'];
            $newFilePath = (string)$r['file_path'];
            $newCover = (string)$r['cover_image'];
            if ($newFilePath !== '' && !str_starts_with($newFilePath, 'http')) {
                $abs = resolveStoredUploadPath($newFilePath);
                if ($abs && is_file($abs)) {
                    $ext = strtolower(pathinfo($abs, PATHINFO_EXTENSION)) ?: 'pdf';
                    $up = gdriveUploadLocalPath($db, $abs, mb_substr((string)$r['title'], 0, 80) . '.' . $ext, 'monthly_reports', '', false);
                    if (!empty($up['success'])) {
                        $freed += (int)@filesize($abs);
                        $newMediaUrl = $up['view_url'];
                        deleteStoredUploadFile($newFilePath);
                        $newFilePath = '';
                        $changed = true;
                    }
                }
            }
            if ($newCover !== '' && !str_starts_with($newCover, 'http')) {
                $abs = resolveStoredUploadPath($newCover);
                if ($abs && is_file($abs)) {
                    $ext = strtolower(pathinfo($abs, PATHINFO_EXTENSION)) ?: 'jpg';
                    $up = gdriveUploadLocalPath($db, $abs, 'cover_' . (int)$r['id'] . '.' . $ext, 'monthly_reports', '', true);
                    if (!empty($up['success'])) {
                        $freed += (int)@filesize($abs);
                        deleteStoredUploadFile($newCover);
                        $newCover = $up['image_url'];
                        $changed = true;
                    }
                }
            }
            if ($changed) {
                $db->prepare("UPDATE monthly_reports SET media_url = ?, file_path = ?, cover_image = ? WHERE id = ?")
                    ->execute([$newMediaUrl, $newFilePath, $newCover, (int)$r['id']]);
                $migrated++;
            } else {
                $failed++;
            }
        }
    } elseif (in_array($table, ['news', 'newsletters', 'articles'], true)) {
        $rows = $db->query("SELECT id, title, image FROM {$table} WHERE COALESCE(image, '') <> '' AND image NOT LIKE 'http%' LIMIT {$limit}")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) {
            $abs = resolveStoredUploadPath((string)$r['image']);
            if (!$abs || !is_file($abs)) { $failed++; continue; }
            $ext = strtolower(pathinfo($abs, PATHINFO_EXTENSION)) ?: 'jpg';
            $fname = $table . '_' . (int)$r['id'] . '_' . date('Ymd') . '.' . $ext;
            $up = gdriveUploadLocalPath($db, $abs, $fname, 'news', '', true);
            if (!empty($up['success'])) {
                $bytes = (int)@filesize($abs);
                $db->prepare("UPDATE {$table} SET image = ? WHERE id = ?")->execute([$up['image_url'], (int)$r['id']]);
                deleteStoredUploadFile((string)$r['image']);
                $migrated++;
                $freed += $bytes;
            } else {
                $failed++;
                $errors[] = $r['title'] . ': ' . ($up['message'] ?? '');
            }
        }
    }

    $freedText = function_exists('formatBytes') ? formatBytes($freed) : ($freed . ' B');
    return [
        'success' => $migrated > 0 || $failed === 0,
        'migrated' => $migrated,
        'failed' => $failed,
        'freed_bytes' => $freed,
        'message' => "ย้ายขึ้น Google Drive สำเร็จ {$migrated} รายการ" . ($freed > 0 ? " (คืนพื้นที่เซิร์ฟเวอร์ {$freedText})" : '') . ($failed > 0 ? " · ไม่สำเร็จ {$failed} รายการ" : ''),
        'errors' => $errors,
    ];
}

/**
 * UI Component: แถบสถานะการจัดเก็บไฟล์ Google Drive บนหน้าฟอร์มหลังบ้าน
 */
function renderAdminDriveStatusBanner(PDO $db, string $module, string $folderLabel = ''): void {
    $cfg = gdriveGetConfig($db);
    $active = gdriveIsModuleActive($db, $module);
    $target = gdriveResolveTargetFolder($db, $module);
    $displayFolder = $folderLabel !== '' ? $folderLabel : ($target['name'] ?? 'sena_hub');
    $folderUrl = (string)($target['url'] ?? $cfg['root_folder_url']);
    ?>
    <div class="gdrive-status-banner <?= $active ? 'is-connected' : 'is-pending' ?>" data-gdrive-banner>
        <div class="gdrive-status-icon" aria-hidden="true">
            <i data-lucide="<?= $active ? 'cloud-upload' : 'hard-drive' ?>"></i>
        </div>
        <div class="gdrive-status-body">
            <?php if ($active): ?>
                <strong>อัปโหลดตรงเข้า Google Drive อัตโนมัติ (ประหยัดพื้นที่เซิร์ฟเวอร์ 100%)</strong>
                <span>ปลายทาง: <a href="<?= e($folderUrl) ?>" target="_blank" rel="noopener noreferrer" data-gdrive-target-link><?= e($displayFolder) ?> ↗</a></span>
            <?php else: ?>
                <strong>พร้อมรองรับการอัปโหลดเข้า Google Drive (โฟลเดอร์ sena_hub)</strong>
                <span>ขณะนี้ยังไม่ได้วางลิงก์ Apps Script (ไฟล์ที่อัปโหลดจะพักไว้ในเซิร์ฟเวอร์ชั่วคราว) · <a href="<?= BASE_URL ?>/admin/gdrive_storage.php">ตั้งค่าเชื่อมต่อใน 1 นาที →</a></span>
            <?php endif; ?>
        </div>
        <a href="<?= BASE_URL ?>/admin/gdrive_storage.php" class="btn btn-sm btn-outline gdrive-status-btn">
            <i data-lucide="settings-2" style="width:14px;height:14px"></i> จัดการ Drive
        </a>
    </div>
    <?php
}

/**
 * UI Component: กล่อง Dropzone อัปโหลดไฟล์/รูปภาพแบบทันสมัยพร้อมแสดงโฟลเดอร์ปลายทางบน Drive
 */
function renderAdminDriveDropzone(array $opts): void {
    $inputName = (string)($opts['name'] ?? 'file');
    $accept = (string)($opts['accept'] ?? '.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx');
    $title = (string)($opts['title'] ?? 'ลากไฟล์มาวางที่นี่ หรือคลิกเพื่อเลือกไฟล์');
    $hint = (string)($opts['hint'] ?? 'รองรับ PDF, Word, Excel, PowerPoint (สูงสุด 25 MB)');
    $isImage = !empty($opts['is_image']);
    $currentUrl = trim((string)($opts['current_url'] ?? ''));
    $currentIsDrive = gdriveIsUrl($currentUrl);
    $id = 'dz_' . preg_replace('/[^a-zA-Z0-9_]/', '_', $inputName);
    ?>
    <div class="gdrive-dropzone" data-gdrive-dropzone data-is-image="<?= $isImage ? '1' : '0' ?>">
        <input type="file" id="<?= e($id) ?>" name="<?= e($inputName) ?>" accept="<?= e($accept) ?>" class="gdrive-dropzone-input" data-gdrive-file-input>
        <label for="<?= e($id) ?>" class="gdrive-dropzone-label">
            <span class="gdrive-dropzone-icon" aria-hidden="true">
                <i data-lucide="<?= $isImage ? 'image-plus' : 'file-up' ?>"></i>
            </span>
            <span class="gdrive-dropzone-copy">
                <strong data-gdrive-file-title><?= e($title) ?></strong>
                <small data-gdrive-file-hint><?= e($hint) ?></small>
            </span>
            <span class="gdrive-dropzone-cta">เลือกไฟล์</span>
        </label>
        <div class="gdrive-dropzone-preview" data-gdrive-file-preview hidden>
            <img src="" alt="" data-gdrive-preview-img hidden>
            <div class="gdrive-dropzone-filemeta">
                <strong data-gdrive-selected-name></strong>
                <small data-gdrive-selected-size></small>
            </div>
            <button type="button" class="btn btn-sm btn-outline" data-gdrive-clear-file>ล้างไฟล์</button>
        </div>
        <?php if ($currentUrl !== ''): ?>
            <div class="gdrive-current-pill <?= $currentIsDrive ? 'is-drive' : 'is-local' ?>">
                <i data-lucide="<?= $currentIsDrive ? 'cloud' : 'hard-drive' ?>" style="width:14px;height:14px"></i>
                <span>ไฟล์ปัจจุบันเก็บอยู่ที่: <strong><?= $currentIsDrive ? 'Google Drive (sena_hub)' : 'เซิร์ฟเวอร์เว็บไซต์' ?></strong></span>
                <a href="<?= e($currentIsDrive ? $currentUrl : normalizeRichContentUrl($currentUrl)) ?>" target="_blank" rel="noopener noreferrer">เปิดดู ↗</a>
            </div>
        <?php endif; ?>
    </div>
    <?php
}
