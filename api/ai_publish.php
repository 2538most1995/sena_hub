<?php
declare(strict_types=1);
@ini_set('display_errors', '0');

/**
 * SENA Digital Hub — AI Auto-Publisher REST API
 *
 * เปิดให้ AI Skill (เช่น sena-web-publisher) อัปโหลดเอกสาร ประกาศจัดซื้อจัดจ้าง
 * ข่าวประชาสัมพันธ์ จดหมายข่าว บทความ รายงานผลประจำเดือน และกิจกรรมปฏิทินขึ้นเว็บได้โดยตรง
 * ยืนยันตัวตนด้วย API Token (X-Sena-Api-Key / Authorization: Bearer) และรองรับ Google Drive File ID
 */

header('Content-Type: application/json; charset=UTF-8');
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store, no-cache, must-revalidate');

if (!defined('SENA_NO_SESSION')) {
    define('SENA_NO_SESSION', true);
}

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/sena_operations.php';
require_once __DIR__ . '/../includes/sena_official_docs_library.php';
require_once __DIR__ . '/../includes/gdrive_storage.php';
require_once __DIR__ . '/../includes/home_agency_blocks.php';
require_once __DIR__ . '/../includes/agency_calendar.php';
require_once __DIR__ . '/../includes/favicon_fetcher.php';

function aiPubJson(array $payload, int $status = 200): never {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    aiPubJson(['ok' => false, 'error' => 'Method not allowed (POST required)'], 405);
}

$contentType = strtolower((string)($_SERVER['CONTENT_TYPE'] ?? ''));
if (str_contains($contentType, 'multipart/form-data') && empty($_POST) && empty($_FILES) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    aiPubJson([
        'ok' => false,
        'error' => 'ไฟล์มีขนาดใหญ่เกินขีดจำกัดของเซิร์ฟเวอร์ (post_max_size=' . ini_get('post_max_size') . ')',
    ], 413);
}
if (str_contains($contentType, 'multipart/form-data') || !empty($_FILES) || !empty($_POST)) {
    $data = [];
    if (!empty($_POST['payload']) && is_string($_POST['payload'])) {
        $decodedPayload = json_decode($_POST['payload'], true);
        if (is_array($decodedPayload)) {
            $data = $decodedPayload;
        }
    }
    foreach ($_POST as $k => $v) {
        if ($k === 'payload') continue;
        if (!array_key_exists($k, $data)) {
            $data[$k] = $v;
        }
    }
} else {
    $rawBody = (string)file_get_contents('php://input');
    $data = json_decode($rawBody, true);
    if (!is_array($data)) {
        aiPubJson(['ok' => false, 'error' => 'Invalid JSON request body'], 400);
    }
}

$db = getDB();
$aiCfg = gdriveGetAiPublisherConfig($db, true);

if (!$aiCfg['enabled']) {
    aiPubJson(['ok' => false, 'error' => 'AI Publisher API ถูกปิดใช้งานอยู่ (เปิดได้ที่หน้า คลังเก็บไฟล์ Google Drive)'], 503);
}

// Extract API token from X-Sena-Api-Key, Authorization: Bearer, or JSON fallback
$providedToken = '';
if (!empty($_SERVER['HTTP_X_SENA_API_KEY'])) {
    $providedToken = trim((string)$_SERVER['HTTP_X_SENA_API_KEY']);
} elseif (!empty($_SERVER['HTTP_AUTHORIZATION']) && preg_match('/^Bearer\s+(.+)$/i', (string)$_SERVER['HTTP_AUTHORIZATION'], $m)) {
    $providedToken = trim($m[1]);
} elseif (!empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION']) && preg_match('/^Bearer\s+(.+)$/i', (string)$_SERVER['REDIRECT_HTTP_AUTHORIZATION'], $m)) {
    $providedToken = trim($m[1]);
} elseif (isset($data['api_key']) && is_string($data['api_key'])) {
    $providedToken = trim($data['api_key']);
}

if ($providedToken === '' || !hash_equals($aiCfg['token'], $providedToken)) {
    if (senaOperationsReady($db) && !senaRateAllowed($db, 'ai_publish_auth_fail', 15, 300)) {
        header('Retry-After: 300');
        aiPubJson(['ok' => false, 'error' => 'มีการส่งคำขอรับรองตัวตนผิดพลาดหลายครั้ง กรุณารอสักครู่แล้วลองใหม่'], 429);
    }
    aiPubJson(['ok' => false, 'error' => 'API Token ไม่ถูกต้องหรือไม่ได้ระบุ (X-Sena-Api-Key)'], 401);
}

$action = trim((string)($data['action'] ?? 'ping'));
if (!in_array($action, ['ping', 'list_categories', 'list_items'], true)) {
    senaSafeAudit($db, 'ai_' . $action, null, 'api/ai_publish.php');
}

// Helper: clean Google Drive ID validator & URL builder
$resolveDriveViewUrl = static function (array $input, string $idKey = 'drive_file_id', string $urlKey = 'file_url'): string {
    $id = trim((string)($input[$idKey] ?? ''));
    if ($id !== '' && preg_match('/^[A-Za-z0-9_-]{15,100}$/', $id)) {
        return 'https://drive.google.com/file/d/' . $id . '/view?usp=sharing';
    }
    $folderId = trim((string)($input['drive_folder_id'] ?? ''));
    if ($folderId !== '' && preg_match('/^[A-Za-z0-9_-]{15,100}$/', $folderId)) {
        return 'https://drive.google.com/drive/folders/' . $folderId . '?usp=sharing';
    }
    $rawUrl = trim((string)($input[$urlKey] ?? ''));
    if ($rawUrl !== '' && preg_match('#^https?://#i', $rawUrl)) {
        return monthlyReportSafeUrl($rawUrl);
    }
    return '';
};

$resolveDriveImageUrl = static function (array $input, string $idKey = 'drive_image_id', string $urlKey = 'image_url'): string {
    $id = trim((string)($input[$idKey] ?? ''));
    if ($id !== '' && preg_match('/^[A-Za-z0-9_-]{15,100}$/', $id)) {
        return gdriveImageUrl($id, 1600);
    }
    $rawUrl = trim((string)($input[$urlKey] ?? ''));
    if ($rawUrl !== '') {
        if (gdriveIsUrl($rawUrl)) {
            return gdriveImageUrl($rawUrl, 1600);
        }
        if (preg_match('#^https?://#i', $rawUrl)) {
            return monthlyReportSafeUrl($rawUrl);
        }
    }
    return '';
};

$buildGalleryHtml = static function (array $galleryIds, string $altPrefix = 'ภาพกิจกรรม'): string {
    $cleanIds = [];
    foreach ($galleryIds as $val) {
        $s = trim((string)$val);
        $fid = preg_match('/^[A-Za-z0-9_-]{15,100}$/', $s) ? $s : gdriveExtractFileId($s);
        if ($fid !== '') {
            $cleanIds[] = $fid;
        }
    }
    $cleanIds = array_values(array_unique($cleanIds));
    if (empty($cleanIds)) return '';

    $count = count($cleanIds);
    $cols = $count <= 4 ? 2 : ($count <= 9 ? 3 : 4);
    $itemsHtml = '';
    foreach ($cleanIds as $i => $fid) {
        $src = e(gdriveImageUrl($fid, 1600));
        $alt = e($altPrefix . ' (' . ($i + 1) . ')');
        $itemsHtml .= '<figure class="album-grid-item"><img src="' . $src . '" alt="' . $alt . '" loading="lazy"></figure>';
    }
    return '<div class="image-album-grid cols-' . $cols . '">' . $itemsHtml . '</div>';
};

$defaultAuthorId = static function (PDO $db): int {
    try {
        $uid = (int)$db->query("SELECT id FROM users ORDER BY id ASC LIMIT 1")->fetchColumn();
        if ($uid > 0) return $uid;
    } catch (Throwable $e) {
    }
    return 1;
};

$siteBaseUrl = (function (): string {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = (string)($_SERVER['HTTP_HOST'] ?? 'krumost.com');
    return $scheme . '://' . $host . rtrim((string)(defined('BASE_URL') ? BASE_URL : ''), '/');
})();

$normalizeMultiFiles = static function (string $fieldName): array {
    if (empty($_FILES[$fieldName]) || !is_array($_FILES[$fieldName])) return [];
    $f = $_FILES[$fieldName];
    if (!is_array($f['name'] ?? null)) {
        return !empty($f['name']) ? [$f] : [];
    }
    $list = [];
    $count = count($f['name']);
    for ($i = 0; $i < $count; $i++) {
        if (empty($f['name'][$i])) continue;
        $list[] = [
            'name' => $f['name'][$i],
            'type' => $f['type'][$i] ?? '',
            'tmp_name' => $f['tmp_name'][$i] ?? '',
            'error' => $f['error'][$i] ?? UPLOAD_ERR_NO_FILE,
            'size' => $f['size'][$i] ?? 0,
        ];
    }
    return $list;
};

$uploadAttachedFile = static function (array $file, string $module, string $category, string $fallbackDir, bool $isImage, string $titlePrefix) use ($db): array {
    $up = gdriveHandleAdminUpload($db, $file, $module, $category, $fallbackDir, $isImage, $titlePrefix);
    if (empty($up['success'])) {
        aiPubJson(['ok' => false, 'error' => 'อัปโหลดไฟล์ไม่สำเร็จ: ' . ($up['message'] ?? '')], 422);
    }
    return $up;
};

try {
    // ─── 0. UPLOAD SINGLE FILE DIRECTLY TO SENA GOOGLE DRIVE (no gdrive CLI required) ───
    if ($action === 'upload_file') {
        $fileKey = !empty($_FILES['file']['name']) ? 'file' : (!empty($_FILES['image']['name']) ? 'image' : '');
        if ($fileKey === '') {
            aiPubJson(['ok' => false, 'error' => 'กรุณาแนบไฟล์ในฟิลด์ file (multipart/form-data)'], 422);
        }
        $module = trim((string)($data['module'] ?? 'downloads'));
        $docCategory = trim((string)($data['doc_category'] ?? ''));
        $isImage = !empty($data['is_image']) || in_array($module, ['news', 'newsletters', 'articles', 'editor'], true);
        $titlePrefix = trim((string)($data['title'] ?? ''));
        $fallbackDir = $isImage ? 'news' : 'documents';

        $up = $uploadAttachedFile($_FILES[$fileKey], $module, $docCategory, $fallbackDir, $isImage, $titlePrefix);
        $isDrive = ($up['storage'] ?? '') === 'gdrive';
        aiPubJson([
            'ok' => true,
            'storage' => (string)($up['storage'] ?? 'local'),
            'drive_file_id' => $isDrive ? (string)($up['id'] ?? '') : '',
            'view_url' => $isDrive ? (string)($up['view_url'] ?? '') : ($siteBaseUrl . '/' . ltrim((string)($up['path'] ?? ''), '/')),
            'preview_url' => $isDrive ? (string)($up['preview_url'] ?? '') : '',
            'image_url' => $isDrive ? (string)($up['image_url'] ?? '') : ($siteBaseUrl . '/' . ltrim((string)($up['path'] ?? ''), '/')),
            'local_path' => !$isDrive ? (string)($up['path'] ?? '') : '',
            'size_text' => (string)($up['size_text'] ?? ''),
            'ext' => (string)($up['ext'] ?? ''),
            'notice' => (string)($up['notice'] ?? ''),
        ]);
    }

    // ─── 1. PING / METADATA DISCOVERY ───
    if ($action === 'ping') {
        $gdCfg = gdriveGetConfig($db, true);
        $defaults = gdriveDefaultFolders();
        $newsCats = getCategoriesByType('news');
        $nlCats = getCategoriesByType('newsletter');
        $artCats = getCategoriesByType('article');
        aiPubJson([
            'ok' => true,
            'service' => 'SENA Digital Hub AI Auto-Publisher API',
            'api_version' => '2.2',
            'supports_multipart' => true,
            'supports_calendar_batch' => true,
            'supports_links' => true,
            'drive_connected' => !empty($gdCfg['is_connected']),
            'upload_max_filesize' => (string)ini_get('upload_max_filesize'),
            'post_max_size' => (string)ini_get('post_max_size'),
            'site_url' => $siteBaseUrl . '/',
            'drive_root_folder_id' => $gdCfg['root_folder_id'],
            'drive_folders' => [
                'categories' => array_merge($defaults['categories'], $gdCfg['folder_map']),
                'modules' => $defaults['modules'],
            ],
            'doc_categories' => getDocCategories(),
            'procurement_types' => procurementNoticeTypes(),
            'news_categories' => array_map(static fn($c) => ['id' => (int)$c['id'], 'name' => (string)$c['name']], $newsCats),
            'newsletter_categories' => array_map(static fn($c) => ['id' => (int)$c['id'], 'name' => (string)$c['name']], $nlCats),
            'article_categories' => array_map(static fn($c) => ['id' => (int)$c['id'], 'name' => (string)$c['name']], $artCats),
            'calendar_categories' => array_keys(agencyCalendarCategories()),
        ]);
    }

    // ─── 2. PUBLISH DOCUMENT (downloads) ───
    if ($action === 'publish_document') {
        ensureDownloadsCoverColumn($db);
        $title = trim((string)($data['title'] ?? ''));
        if ($title === '' || mb_strlen($title) > 500) {
            aiPubJson(['ok' => false, 'error' => 'กรุณาระบุชื่อเอกสาร (title)'], 422);
        }
        $description = trim((string)($data['description'] ?? ''));
        $docCategory = trim((string)($data['doc_category'] ?? 'คู่มือ/แนวทาง สกร.'));
        if ($docCategory === '') $docCategory = 'ทั่วไป';
        if (!in_array($docCategory, getDocCategories(), true)) {
            gdriveAddCustomDocCategory($db, $docCategory);
        }
        $fileUrl = $resolveDriveViewUrl($data, 'drive_file_id', 'file_url');
        $coverUrl = $resolveDriveImageUrl($data, 'drive_cover_id', 'cover_url');
        $filePath = '';
        $fileSize = trim((string)($data['file_size'] ?? ''));
        $fileType = strtoupper(trim((string)($data['file_type'] ?? 'PDF')));
        $storageUsed = 'gdrive';

        if (!empty($_FILES['file']['name'])) {
            $up = $uploadAttachedFile($_FILES['file'], 'downloads', $docCategory, 'documents', false, $title);
            $storageUsed = (string)($up['storage'] ?? 'local');
            if ($storageUsed === 'gdrive') {
                $fileUrl = (string)$up['view_url'];
                $filePath = '';
            } else {
                $filePath = (string)$up['path'];
                $fileUrl = '';
            }
            if ($fileSize === '' && !empty($up['size_text'])) $fileSize = (string)$up['size_text'];
            $extMap = ['PDF' => 'PDF', 'DOC' => 'DOC', 'DOCX' => 'DOC', 'XLS' => 'XLS', 'XLSX' => 'XLS', 'PPT' => 'PPT', 'PPTX' => 'PPT'];
            $upExt = strtoupper((string)($up['ext'] ?? ''));
            if (isset($extMap[$upExt])) $fileType = $extMap[$upExt];
        }
        if (!empty($_FILES['cover']['name'])) {
            $upCov = $uploadAttachedFile($_FILES['cover'], 'downloads', $docCategory, 'documents', true, 'cover_' . $title);
            $coverUrl = (($upCov['storage'] ?? '') === 'gdrive') ? (string)$upCov['image_url'] : (string)$upCov['path'];
        }

        if ($fileUrl === '' && $filePath === '') {
            aiPubJson(['ok' => false, 'error' => 'กรุณาแนบไฟล์ (file) หรือระบุ drive_file_id / file_url'], 422);
        }
        if (!in_array($fileType, ['PDF', 'DOC', 'XLS', 'PPT', 'WEB'], true)) {
            $fileType = 'PDF';
        }
        $sortOrder = (int)($data['sort_order'] ?? 0);
        $isActive = array_key_exists('is_active', $data) ? ((int)!empty($data['is_active'])) : 1;

        $stmt = $db->prepare(
            "INSERT INTO downloads (title, description, file_path, file_url, cover_url, file_type, file_size, doc_category, sort_order, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([$title, $description, $filePath, $fileUrl, $coverUrl !== '' ? $coverUrl : null, $fileType, $fileSize, $docCategory, $sortOrder, $isActive]);
        $newId = (int)$db->lastInsertId();

        aiPubJson([
            'ok' => true,
            'module' => 'downloads',
            'id' => $newId,
            'storage' => $storageUsed,
            'title' => $title,
            'doc_category' => $docCategory,
            'file_path' => $filePath,
            'drive_url' => $fileUrl,
            'cover_url' => $coverUrl,
            'preview_url' => gdrivePreviewUrl($fileUrl),
            'web_url' => $siteBaseUrl . '/downloads.php?' . http_build_query(['category' => $docCategory]),
            'home_url' => $siteBaseUrl . '/#procurement',
            'message' => 'เผยแพร่เอกสารเรียบร้อยแล้ว',
        ]);
    }

    // ─── 2B. UPDATE DOCUMENT / BATCH UPDATE COVERS (downloads) ───
    if ($action === 'update_document') {
        ensureDownloadsCoverColumn($db);
        $docId = (int)($data['id'] ?? 0);
        if ($docId <= 0) {
            aiPubJson(['ok' => false, 'error' => 'กรุณาระบุ id ของเอกสารที่ต้องการแก้ไข'], 422);
        }
        $sets = [];
        $params = [];
        if (array_key_exists('title', $data) && trim((string)$data['title']) !== '') {
            $sets[] = 'title = ?';
            $params[] = mb_substr(trim((string)$data['title']), 0, 500, 'UTF-8');
        }
        if (array_key_exists('description', $data)) {
            $sets[] = 'description = ?';
            $params[] = trim((string)$data['description']);
        }
        if (array_key_exists('doc_category', $data) && trim((string)$data['doc_category']) !== '') {
            $dc = trim((string)$data['doc_category']);
            if (!in_array($dc, getDocCategories(), true)) {
                gdriveAddCustomDocCategory($db, $dc);
            }
            $sets[] = 'doc_category = ?';
            $params[] = $dc;
        }
        if (array_key_exists('file_url', $data) || array_key_exists('drive_file_id', $data)) {
            $newFileUrl = $resolveDriveViewUrl($data, 'drive_file_id', 'file_url');
            if ($newFileUrl !== '') {
                $sets[] = 'file_url = ?';
                $params[] = $newFileUrl;
            }
        }
        if (array_key_exists('cover_url', $data) || array_key_exists('drive_cover_id', $data)) {
            $newCoverUrl = $resolveDriveImageUrl($data, 'drive_cover_id', 'cover_url');
            $sets[] = 'cover_url = ?';
            $params[] = $newCoverUrl !== '' ? $newCoverUrl : null;
        }
        if (array_key_exists('file_size', $data)) {
            $sets[] = 'file_size = ?';
            $params[] = trim((string)$data['file_size']);
        }
        if (array_key_exists('file_type', $data)) {
            $ft = strtoupper(trim((string)$data['file_type']));
            if (in_array($ft, ['PDF', 'DOC', 'XLS', 'PPT', 'WEB'], true)) {
                $sets[] = 'file_type = ?';
                $params[] = $ft;
            }
        }
        if (array_key_exists('is_active', $data)) {
            $sets[] = 'is_active = ?';
            $params[] = !empty($data['is_active']) ? 1 : 0;
        }
        if (empty($sets)) {
            aiPubJson(['ok' => false, 'error' => 'ไม่พบฟิลด์ที่ต้องการอัปเดต'], 422);
        }
        $params[] = $docId;
        $stmt = $db->prepare('UPDATE downloads SET ' . implode(', ', $sets) . ' WHERE id = ?');
        $stmt->execute($params);
        aiPubJson([
            'ok' => true,
            'module' => 'downloads',
            'id' => $docId,
            'updated_rows' => $stmt->rowCount(),
            'web_url' => $siteBaseUrl . '/downloads.php',
            'message' => 'อัปเดตข้อมูลเอกสารเรียบร้อยแล้ว',
        ]);
    }

    if ($action === 'batch_update_document_covers') {
        ensureDownloadsCoverColumn($db);
        $items = is_array($data['items'] ?? null) ? $data['items'] : [];
        if (empty($items)) {
            aiPubJson(['ok' => false, 'error' => 'กรุณาระบุ items (array ของ {id, cover_url})'], 422);
        }
        $stmt = $db->prepare('UPDATE downloads SET cover_url = ? WHERE id = ?');
        $updated = 0;
        $skipped = 0;
        $db->beginTransaction();
        try {
            foreach ($items as $entry) {
                $docId = (int)($entry['id'] ?? 0);
                $cov = $resolveDriveImageUrl((array)$entry, 'drive_cover_id', 'cover_url');
                if ($docId <= 0 || $cov === '') {
                    $skipped++;
                    continue;
                }
                $stmt->execute([$cov, $docId]);
                $updated++;
            }
            $db->commit();
        } catch (Throwable $txErr) {
            if ($db->inTransaction()) $db->rollBack();
            throw $txErr;
        }
        aiPubJson([
            'ok' => true,
            'module' => 'downloads',
            'updated' => $updated,
            'skipped' => $skipped,
            'web_url' => $siteBaseUrl . '/downloads.php',
            'message' => "อัปเดตภาพปกเอกสารสำเร็จ {$updated} รายการ",
        ]);
    }

    // ─── 3. PUBLISH PROCUREMENT NOTICE (procurement_notices) ───
    if ($action === 'publish_procurement') {
        ensureProcurementNoticesTable($db);
        $title = trim((string)($data['title'] ?? ''));
        if ($title === '' || mb_strlen($title) > 255) {
            aiPubJson(['ok' => false, 'error' => 'กรุณาระบุชื่อเรื่องประกาศจัดซื้อจัดจ้าง (title)'], 422);
        }
        $types = procurementNoticeTypes();
        $noticeType = trim((string)($data['notice_type'] ?? 'invitation'));
        $newTypeLabel = trim((string)($data['new_notice_type_label'] ?? ''));
        if ($newTypeLabel !== '') {
            $res = gdriveAddCustomProcurementType($db, $newTypeLabel, (string)($data['new_notice_type_tone'] ?? 'teal'));
            if (!empty($res['slug'])) {
                $types = procurementNoticeTypes();
                $noticeType = (string)$res['slug'];
            }
        } elseif (!isset($types[$noticeType])) {
            // Match by Thai label if caller passed label directly
            $matched = '';
            foreach ($types as $k => $info) {
                if ($info['label'] === $noticeType) {
                    $matched = $k;
                    break;
                }
            }
            $noticeType = $matched !== '' ? $matched : 'invitation';
        }
        $referenceNo = trim((string)($data['reference_no'] ?? ''));
        $fiscalYear = trim((string)($data['fiscal_year'] ?? ''));
        if ($fiscalYear === '' || !preg_match('/^\d{4}$/', $fiscalYear)) {
            $fiscalYear = (string)((int)date('Y') + 543 + ((int)date('n') >= 10 ? 1 : 0));
        }
        $budgetRaw = str_replace(',', '', trim((string)($data['budget_amount'] ?? '')));
        $budgetAmount = ($budgetRaw !== '' && is_numeric($budgetRaw) && (float)$budgetRaw >= 0) ? round((float)$budgetRaw, 2) : null;
        $publishedDate = trim((string)($data['published_date'] ?? date('Y-m-d')));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $publishedDate)) {
            $publishedDate = date('Y-m-d');
        }
        $externalUrl = $resolveDriveViewUrl($data, 'drive_file_id', 'external_url');
        $procFilePath = '';
        $storageUsed = 'gdrive';
        if (!empty($_FILES['file']['name'])) {
            $up = $uploadAttachedFile($_FILES['file'], 'procurement', '', 'documents', false, $title);
            $storageUsed = (string)($up['storage'] ?? 'local');
            if ($storageUsed === 'gdrive') {
                $externalUrl = (string)$up['view_url'];
                $procFilePath = '';
            } else {
                $procFilePath = (string)$up['path'];
            }
        }
        $isActive = array_key_exists('is_active', $data) ? ((int)!empty($data['is_active'])) : 1;

        $stmt = $db->prepare(
            "INSERT INTO procurement_notices (title, notice_type, reference_no, fiscal_year, budget_amount, published_date, file_path, external_url, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([$title, $noticeType, $referenceNo, $fiscalYear, $budgetAmount, $publishedDate, $procFilePath, $externalUrl, $isActive]);
        $newId = (int)$db->lastInsertId();

        aiPubJson([
            'ok' => true,
            'module' => 'procurement_notices',
            'id' => $newId,
            'storage' => $storageUsed,
            'title' => $title,
            'notice_type' => $noticeType,
            'drive_url' => $externalUrl,
            'web_url' => $siteBaseUrl . '/procurement.php',
            'home_url' => $siteBaseUrl . '/#procurement',
            'message' => 'เผยแพร่ประกาศจัดซื้อจัดจ้างเรียบร้อยแล้ว',
        ]);
    }

    // ─── 4. PUBLISH NEWS / NEWSLETTER / ARTICLE ───
    if (in_array($action, ['publish_news', 'publish_newsletter', 'publish_article'], true)) {
        $map = [
            'publish_news' => ['table' => 'news', 'cat_type' => 'news', 'has_pin' => true, 'detail' => '/news_detail.php?id='],
            'publish_newsletter' => ['table' => 'newsletters', 'cat_type' => 'newsletter', 'has_pin' => false, 'detail' => '/news_detail.php?type=newsletter&id='],
            'publish_article' => ['table' => 'articles', 'cat_type' => 'article', 'has_pin' => false, 'detail' => '/news_detail.php?type=article&id='],
        ];
        $meta = $map[$action];
        $title = trim((string)($data['title'] ?? ''));
        if ($title === '' || mb_strlen($title) > 500) {
            aiPubJson(['ok' => false, 'error' => 'กรุณาระบุหัวข้อ (title) ไม่เกิน 500 ตัวอักษร'], 422);
        }
        $excerpt = mb_substr(trim((string)($data['excerpt'] ?? '')), 0, 500);
        $rawContent = (string)($data['content'] ?? '');
        if ($rawContent !== '' && !str_contains($rawContent, '<')) {
            // Convert plain paragraphs into clean HTML paragraphs
            $paras = preg_split('/\R{2,}/u', trim($rawContent)) ?: [];
            $rawContent = implode("\n", array_map(static fn($p) => '<p>' . nl2br(e(trim($p))) . '</p>', $paras));
        }
        $galleryIds = is_array($data['gallery_drive_ids'] ?? null) ? $data['gallery_drive_ids'] : [];
        $image = $resolveDriveImageUrl($data, 'drive_image_id', 'image_url');
        $storageUsed = 'gdrive';

        // Support direct cover image upload via multipart `image`, `cover`, or `file`
        $coverField = !empty($_FILES['image']['name']) ? 'image'
            : (!empty($_FILES['cover']['name']) ? 'cover'
            : (!empty($_FILES['file']['name']) ? 'file' : ''));
        if ($coverField !== '') {
            $upCover = $uploadAttachedFile($_FILES[$coverField], $meta['table'], '', $meta['table'], true, $title);
            $storageUsed = (string)($upCover['storage'] ?? 'local');
            $image = $storageUsed === 'gdrive' ? (string)$upCover['image_url'] : (string)$upCover['path'];
        }
        // Support direct multi-photo gallery upload via multipart `gallery[]`
        $galleryFiles = $normalizeMultiFiles('gallery');
        $galleryHtmlExtra = '';
        $localGalleryHtml = [];
        if (!empty($galleryFiles)) {
            foreach ($galleryFiles as $gi => $gf) {
                $upG = $uploadAttachedFile($gf, $meta['table'], '', 'editor', true, $title . '_' . ($gi + 1));
                if (($upG['storage'] ?? '') === 'gdrive' && !empty($upG['id'])) {
                    $galleryIds[] = (string)$upG['id'];
                } elseif (!empty($upG['path'])) {
                    $storageUsed = (string)($upG['storage'] ?? 'local');
                    $src = e(BASE_URL . '/' . ltrim((string)$upG['path'], '/'));
                    $localGalleryHtml[] = '<figure class="album-grid-item"><img src="' . $src . '" alt="' . e($title) . '" loading="lazy"></figure>';
                }
            }
            if (!empty($localGalleryHtml)) {
                $cols = count($localGalleryHtml) <= 4 ? 2 : (count($localGalleryHtml) <= 9 ? 3 : 4);
                $galleryHtmlExtra = '<div class="image-album-grid cols-' . $cols . '">' . implode('', $localGalleryHtml) . '</div>';
            }
        }
        if (!empty($galleryIds)) {
            $rawContent .= "\n" . $buildGalleryHtml($galleryIds, $title);
        }
        if ($galleryHtmlExtra !== '') {
            $rawContent .= "\n" . $galleryHtmlExtra;
        }
        $content = sanitizeRichContent($rawContent);

        // Resolve category by ID or name (auto-creating if category_name is new)
        $categoryId = (int)($data['category_id'] ?? 0) ?: null;
        $categoryName = trim((string)($data['category_name'] ?? ''));
        if ($categoryId === null && $categoryName !== '') {
            $stCat = $db->prepare('SELECT id FROM categories WHERE name = ? AND type = ? LIMIT 1');
            $stCat->execute([$categoryName, $meta['cat_type']]);
            $foundId = (int)$stCat->fetchColumn();
            if ($foundId > 0) {
                $categoryId = $foundId;
            } else {
                $slug = $meta['cat_type'] . '-' . substr(md5($categoryName), 0, 8);
                $db->prepare('INSERT INTO categories (name, slug, type) VALUES (?, ?, ?)')->execute([$categoryName, $slug, $meta['cat_type']]);
                $categoryId = (int)$db->lastInsertId();
            }
        }
        $isActive = array_key_exists('is_active', $data) ? ((int)!empty($data['is_active'])) : 1;
        $isPinned = !empty($data['is_pinned']) ? 1 : 0;
        $authorId = $defaultAuthorId($db);

        if ($meta['has_pin']) {
            $stmt = $db->prepare("INSERT INTO {$meta['table']} (title, content, excerpt, image, category_id, is_pinned, is_active, author_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$title, $content, $excerpt, $image, $categoryId, $isPinned, $isActive, $authorId]);
        } else {
            $stmt = $db->prepare("INSERT INTO {$meta['table']} (title, content, excerpt, image, category_id, is_active, author_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$title, $content, $excerpt, $image, $categoryId, $isActive, $authorId]);
        }
        $newId = (int)$db->lastInsertId();

        aiPubJson([
            'ok' => true,
            'module' => $meta['table'],
            'id' => $newId,
            'storage' => $storageUsed,
            'title' => $title,
            'image_url' => $image,
            'gallery_count' => count($galleryIds) + count($localGalleryHtml),
            'web_url' => $siteBaseUrl . $meta['detail'] . $newId,
            'message' => 'เผยแพร่เรียบร้อยแล้ว',
        ]);
    }

    // ─── 5. PUBLISH MONTHLY REPORT (monthly_reports) ───
    if ($action === 'publish_monthly_report') {
        ensureMonthlyReportsTable($db);
        $title = trim((string)($data['title'] ?? ''));
        if ($title === '' || mb_strlen($title) > 255) {
            aiPubJson(['ok' => false, 'error' => 'กรุณาระบุชื่อรายงานผลประจำเดือน (title)'], 422);
        }
        $summary = mb_substr(trim((string)($data['summary'] ?? '')), 0, 500);
        $reportMonth = mb_substr(trim((string)($data['report_month'] ?? '')), 0, 60);
        $mediaType = trim((string)($data['media_type'] ?? 'pdf'));
        if (!isset(monthlyReportMediaTypes()[$mediaType])) {
            $mediaType = 'pdf';
        }
        $mediaUrl = $resolveDriveViewUrl($data, 'drive_file_id', 'media_url');
        $coverImage = $resolveDriveImageUrl($data, 'drive_cover_id', 'cover_image');
        $repFilePath = '';
        $storageUsed = 'gdrive';
        if (!empty($_FILES['file']['name'])) {
            $up = $uploadAttachedFile($_FILES['file'], 'monthly_reports', '', 'documents', false, $title);
            $storageUsed = (string)($up['storage'] ?? 'local');
            if ($storageUsed === 'gdrive') {
                $mediaUrl = (string)$up['view_url'];
            } else {
                $repFilePath = (string)$up['path'];
            }
        }
        $repCoverField = !empty($_FILES['cover']['name']) ? 'cover' : (!empty($_FILES['image']['name']) ? 'image' : '');
        if ($repCoverField !== '') {
            $upC = $uploadAttachedFile($_FILES[$repCoverField], 'monthly_reports', '', 'news', true, 'cover_' . $title);
            $coverImage = (($upC['storage'] ?? '') === 'gdrive') ? (string)$upC['image_url'] : (string)$upC['path'];
        }
        $sortOrder = (int)($data['sort_order'] ?? 0);
        $isActive = array_key_exists('is_active', $data) ? ((int)!empty($data['is_active'])) : 1;

        $stmt = $db->prepare(
            "INSERT INTO monthly_reports (title, summary, report_month, media_type, media_url, file_path, cover_image, sort_order, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([$title, $summary, $reportMonth, $mediaType, $mediaUrl, $repFilePath, $coverImage, $sortOrder, $isActive]);
        $newId = (int)$db->lastInsertId();

        aiPubJson([
            'ok' => true,
            'module' => 'monthly_reports',
            'id' => $newId,
            'storage' => $storageUsed,
            'title' => $title,
            'media_url' => $mediaUrl,
            'cover_image' => $coverImage,
            'web_url' => $siteBaseUrl . '/monthly_reports.php',
            'home_url' => $siteBaseUrl . '/#monthly-reports',
            'message' => 'เผยแพร่รายงานผลประจำเดือนเรียบร้อยแล้ว',
        ]);
    }

    // ─── 6. PUBLISH OR UPDATE CALENDAR EVENT (agency_calendar_events) ───
    if ($action === 'publish_calendar' || $action === 'update_calendar') {
        ensureAgencyCalendarTable($db);
        $eventId = (int)($data['id'] ?? 0);
        $title = mb_substr(trim((string)($data['title'] ?? '')), 0, 255, 'UTF-8');
        $startRaw = trim((string)($data['start_date'] ?? ($data['date'] ?? '')));
        $startDate = agencyCalendarNormalizeDate($startRaw);
        $endRaw = trim((string)($data['end_date'] ?? ''));
        $endDate = $endRaw !== '' ? agencyCalendarNormalizeDate($endRaw) : $startDate;
        if ($title === '' || $startDate === '') {
            aiPubJson(['ok' => false, 'error' => 'กรุณาระบุชื่อกิจกรรม (title) และวันที่เริ่มต้น (start_date เช่น 2026-12-25 หรือ 25/12/2569)'], 422);
        }
        if ($endDate === '' || $endDate < $startDate) {
            $endDate = $startDate;
        }
        $catRaw = trim((string)($data['category'] ?? 'other'));
        if ($catRaw === 'self_dev') $catRaw = 'self_development';
        $category = agencyCalendarNormalizeCategory($catRaw);
        $startTime = agencyCalendarNormalizeTime((string)($data['start_time'] ?? ''));
        $endTime = agencyCalendarNormalizeTime((string)($data['end_time'] ?? ''));
        $location = mb_substr(trim((string)($data['location'] ?? '')), 0, 255, 'UTF-8');
        $description = trim((string)($data['description'] ?? ''));
        $url = $resolveDriveViewUrl($data, 'drive_file_id', 'url');
        $storageUsed = $url !== '' ? 'gdrive' : 'none';

        if (!empty($_FILES['file']['name'])) {
            $up = $uploadAttachedFile($_FILES['file'], 'downloads', 'ทั่วไป', 'documents', false, $title);
            $storageUsed = (string)($up['storage'] ?? 'local');
            $url = $storageUsed === 'gdrive'
                ? (string)$up['view_url']
                : ($siteBaseUrl . '/' . ltrim((string)$up['path'], '/'));
        }

        // Optional idempotent upsert when adding without explicit id
        if ($eventId <= 0 && !empty($data['upsert'])) {
            $dupStmt = $db->prepare('SELECT id FROM agency_calendar_events WHERE title = ? AND start_date = ? AND end_date = ? LIMIT 1');
            $dupStmt->execute([$title, $startDate, $endDate]);
            $foundId = (int)$dupStmt->fetchColumn();
            if ($foundId > 0) {
                $eventId = $foundId;
            }
        }

        $saved = agencyCalendarSaveSingleEvent($db, [
            'id' => $eventId,
            'title' => $title,
            'category' => $category,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'location' => $location,
            'description' => $description,
            'url' => $url,
        ]);
        if (empty($saved['ok'])) {
            aiPubJson(['ok' => false, 'error' => (string)($saved['message'] ?? 'บันทึกกิจกรรมไม่สำเร็จ')], 422);
        }
        $ev = $saved['event'] ?? [];

        aiPubJson([
            'ok' => true,
            'module' => 'calendar',
            'id' => (int)($ev['id'] ?? $eventId),
            'updated' => $eventId > 0,
            'storage' => $storageUsed,
            'title' => (string)($ev['title'] ?? $title),
            'category' => (string)($ev['category'] ?? $category),
            'category_label' => (string)($ev['category_label'] ?? ''),
            'start_date' => (string)($ev['start_date'] ?? $startDate),
            'end_date' => (string)($ev['end_date'] ?? $endDate),
            'drive_url' => $url,
            'web_url' => $siteBaseUrl . '/calendar.php',
            'home_url' => $siteBaseUrl . '/#calendar',
            'message' => (string)($saved['message'] ?? 'เพิ่มกิจกรรมลงปฏิทินเรียบร้อยแล้ว'),
        ]);
    }

    // ─── 6B. BATCH IMPORT CALENDAR EVENTS (agency_calendar_events) ───
    if ($action === 'publish_calendar_batch') {
        ensureAgencyCalendarTable($db);
        $mode = trim((string)($data['mode'] ?? 'merge'));
        if (!in_array($mode, ['merge', 'replace'], true)) {
            $mode = 'merge';
        }

        $attachedUrl = $resolveDriveViewUrl($data, 'drive_file_id', 'url');
        $storageUsed = $attachedUrl !== '' ? 'gdrive' : 'none';
        if (!empty($_FILES['file']['name'])) {
            $batchTitle = trim((string)($data['title'] ?? 'กำหนดการปฏิทินกิจกรรม'));
            $up = $uploadAttachedFile($_FILES['file'], 'downloads', 'ทั่วไป', 'documents', false, $batchTitle);
            $storageUsed = (string)($up['storage'] ?? 'local');
            $attachedUrl = $storageUsed === 'gdrive'
                ? (string)$up['view_url']
                : ($siteBaseUrl . '/' . ltrim((string)$up['path'], '/'));
        }

        $rawEvents = null;
        if (!empty($_FILES['json_file']['tmp_name']) && is_uploaded_file($_FILES['json_file']['tmp_name'])) {
            $rawJson = (string)file_get_contents($_FILES['json_file']['tmp_name']);
            $decoded = json_decode($rawJson, true);
            if (is_array($decoded)) {
                $rawEvents = array_is_list($decoded) ? $decoded : ($decoded['events'] ?? ($decoded['items'] ?? null));
            }
        } elseif (isset($data['events']) && is_array($data['events'])) {
            $rawEvents = $data['events'];
        } elseif (!empty($data['events_json']) && is_string($data['events_json'])) {
            $decoded = json_decode($data['events_json'], true);
            if (is_array($decoded)) {
                $rawEvents = array_is_list($decoded) ? $decoded : ($decoded['events'] ?? null);
            }
        }

        if (!is_array($rawEvents) || empty($rawEvents)) {
            aiPubJson(['ok' => false, 'error' => 'กรุณาระบุรายการกิจกรรมใน events (array)'], 422);
        }

        if ($attachedUrl !== '') {
            foreach ($rawEvents as &$evItem) {
                if (is_array($evItem) && empty($evItem['url']) && empty($evItem['link'])) {
                    $evItem['url'] = $attachedUrl;
                }
            }
            unset($evItem);
        }

        $importRes = agencyCalendarImportJson(
            $db,
            json_encode(['events' => $rawEvents], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $mode
        );
        if (empty($importRes['ok'])) {
            aiPubJson(['ok' => false, 'error' => (string)($importRes['message'] ?? 'นำเข้าปฏิทินไม่สำเร็จ'), 'errors' => $importRes['errors'] ?? []], 422);
        }

        aiPubJson([
            'ok' => true,
            'module' => 'calendar',
            'mode' => $mode,
            'storage' => $storageUsed,
            'imported' => (int)($importRes['imported'] ?? 0),
            'updated' => (int)($importRes['updated'] ?? 0),
            'skipped' => (int)($importRes['skipped'] ?? 0),
            'total' => (int)($importRes['total'] ?? 0),
            'errors' => $importRes['errors'] ?? [],
            'drive_url' => $attachedUrl,
            'web_url' => $siteBaseUrl . '/calendar.php',
            'home_url' => $siteBaseUrl . '/#calendar',
            'message' => (string)($importRes['message'] ?? 'นำเข้ากิจกรรมปฏิทินเรียบร้อยแล้ว'),
        ]);
    }

    // ─── 6C. PUBLISH OR UPDATE QUICK LINK (quick_links) ───
    if ($action === 'publish_link' || $action === 'update_link') {
        $linkId = (int)($data['id'] ?? 0);
        $title = mb_substr(trim((string)($data['title'] ?? '')), 0, 255, 'UTF-8');
        $rawLinkUrl = trim((string)($data['url'] ?? ($data['link'] ?? '')));
        if ($rawLinkUrl !== '' && !str_starts_with($rawLinkUrl, '/') && !preg_match('#^[a-z][a-z0-9+.-]*://#i', $rawLinkUrl)) {
            $rawLinkUrl = 'https://' . ltrim($rawLinkUrl, '/');
        }
        $linkUrl = normalizeUrlValue($rawLinkUrl);
        if ($title === '' || $linkUrl === '' || $linkUrl === '#') {
            aiPubJson(['ok' => false, 'error' => 'กรุณาระบุชื่อลิงก์ (title) และ URL ให้ถูกต้อง'], 422);
        }

        $icon = normalizeLucideIconName((string)($data['icon'] ?? 'link'), 'link');
        $color = normalizeHexColor((string)($data['color'] ?? '#3b82f6'), '#3b82f6');
        $sortOrder = (int)($data['sort_order'] ?? 0);
        $isActive = array_key_exists('is_active', $data) ? ((int)!empty($data['is_active'])) : 1;
        $requestedIconType = strtolower(trim((string)($data['icon_type'] ?? '')));
        $autoFavicon = array_key_exists('auto_favicon', $data) ? !empty($data['auto_favicon']) : ($requestedIconType !== 'lucide');

        $imageUrl = '';
        $faviconAutoFetched = false;
        $iconFileKey = !empty($_FILES['icon_file']['name']) ? 'icon_file'
            : (!empty($_FILES['image']['name']) ? 'image'
            : (!empty($_FILES['file']['name']) ? 'file' : ''));

        if ($iconFileKey !== '') {
            $upIcon = senaSaveUploadedQuickLinkIcon($_FILES[$iconFileKey]);
            if (empty($upIcon['success'])) {
                aiPubJson(['ok' => false, 'error' => (string)($upIcon['message'] ?? 'อัปโหลดรูปไอคอนไม่สำเร็จ')], 422);
            }
            $imageUrl = (string)$upIcon['path'];
        } else {
            $explicitImg = $resolveDriveImageUrl($data, 'drive_image_id', 'image_url');
            if ($explicitImg !== '') {
                $imageUrl = $explicitImg;
            } elseif (!empty($data['image_url']) && is_string($data['image_url'])) {
                $imageUrl = sanitizeQuickLinkImageUrl($data['image_url']);
            }
        }

        // Auto-fetch website favicon when using image/default mode and no custom image supplied
        if ($imageUrl === '' && $autoFavicon && preg_match('#^https?://#i', $linkUrl)) {
            $favRes = senaFetchAndCacheWebsiteFavicon($linkUrl);
            if (!empty($favRes['success']) && !empty($favRes['favicon'])) {
                $imageUrl = (string)$favRes['favicon'];
                $faviconAutoFetched = true;
            }
        }

        $iconType = ($requestedIconType === 'lucide') ? 'lucide' : ($imageUrl !== '' ? 'image' : 'lucide');

        // Optional idempotent upsert by URL when adding without explicit id
        if ($linkId <= 0 && !empty($data['upsert'])) {
            $dupSt = $db->prepare('SELECT id FROM quick_links WHERE url = ? LIMIT 1');
            $dupSt->execute([$linkUrl]);
            $foundId = (int)$dupSt->fetchColumn();
            if ($foundId > 0) {
                $linkId = $foundId;
            }
        }

        if ($linkId > 0) {
            $stmt = $db->prepare(
                'UPDATE quick_links SET title = ?, url = ?, icon_type = ?, image_url = ?, icon = ?, color = ?, sort_order = ?, is_active = ? WHERE id = ?'
            );
            $stmt->execute([$title, $linkUrl, $iconType, $imageUrl !== '' ? $imageUrl : null, $icon, $color, $sortOrder, $isActive, $linkId]);
            $savedId = $linkId;
            $msg = 'อัปเดตลิงก์ด่วนเรียบร้อยแล้ว';
        } else {
            $stmt = $db->prepare(
                'INSERT INTO quick_links (title, url, icon_type, image_url, icon, color, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$title, $linkUrl, $iconType, $imageUrl !== '' ? $imageUrl : null, $icon, $color, $sortOrder, $isActive]);
            $savedId = (int)$db->lastInsertId();
            $msg = 'เพิ่มลิงก์ด่วนเรียบร้อยแล้ว';
        }

        aiPubJson([
            'ok' => true,
            'module' => 'quick_links',
            'id' => $savedId,
            'updated' => $linkId > 0,
            'title' => $title,
            'url' => $linkUrl,
            'icon_type' => $iconType,
            'image_url' => $imageUrl,
            'favicon_auto_fetched' => $faviconAutoFetched,
            'web_url' => $siteBaseUrl . '/information.php',
            'home_url' => $siteBaseUrl . '/',
            'message' => $msg,
        ]);
    }

    // ─── 7. LIST RECENT ITEMS ───
    if ($action === 'list_recent') {
        $module = trim((string)($data['module'] ?? 'downloads'));
        $limit = max(1, min(30, (int)($data['limit'] ?? 10)));
        ensureDownloadsCoverColumn($db);
        $sqlMap = [
            'downloads' => "SELECT id, title, doc_category, file_type, file_url, cover_url, is_active, created_at FROM downloads ORDER BY id DESC LIMIT {$limit}",
            'procurement' => "SELECT id, title, notice_type, reference_no, budget_amount, published_date, external_url, is_active FROM procurement_notices ORDER BY id DESC LIMIT {$limit}",
            'news' => "SELECT id, title, image, is_pinned, is_active, created_at FROM news ORDER BY id DESC LIMIT {$limit}",
            'newsletters' => "SELECT id, title, image, is_active, created_at FROM newsletters ORDER BY id DESC LIMIT {$limit}",
            'articles' => "SELECT id, title, image, is_active, created_at FROM articles ORDER BY id DESC LIMIT {$limit}",
            'monthly_reports' => "SELECT id, title, report_month, media_type, media_url, cover_image, is_active FROM monthly_reports ORDER BY id DESC LIMIT {$limit}",
            'calendar' => "SELECT id, title, category, start_date, end_date, location, is_active FROM agency_calendar_events ORDER BY id DESC LIMIT {$limit}",
            'links' => "SELECT id, title, url, icon_type, image_url, icon, color, sort_order, is_active FROM quick_links ORDER BY sort_order ASC, id DESC LIMIT {$limit}",
            'quick_links' => "SELECT id, title, url, icon_type, image_url, icon, color, sort_order, is_active FROM quick_links ORDER BY sort_order ASC, id DESC LIMIT {$limit}",
        ];
        if (!isset($sqlMap[$module])) {
            aiPubJson(['ok' => false, 'error' => 'ไม่รองรับ module: ' . $module], 422);
        }
        $rows = $db->query($sqlMap[$module])->fetchAll(PDO::FETCH_ASSOC);
        aiPubJson(['ok' => true, 'module' => $module, 'count' => count($rows), 'items' => $rows]);
    }

    // ─── 8. DELETE ITEM (+ SAFE DRIVE TRASH SYNC) ───
    if ($action === 'delete_item') {
        $module = trim((string)($data['module'] ?? ''));
        $id = (int)($data['id'] ?? 0);
        if ($id <= 0) {
            aiPubJson(['ok' => false, 'error' => 'กรุณาระบุ id ที่ต้องการลบ'], 422);
        }
        $trashed = 0;
        $deleted = false;
        if ($module === 'downloads') {
            $row = $db->prepare('SELECT file_path, file_url FROM downloads WHERE id = ?');
            $row->execute([$id]);
            $old = $row->fetch(PDO::FETCH_ASSOC);
            if ($old) {
                if (!empty($old['file_path'])) deleteStoredUploadFile((string)$old['file_path']);
                $db->prepare('DELETE FROM downloads WHERE id = ?')->execute([$id]);
                $deleted = true;
                if (!empty($old['file_url'])) $trashed = gdriveTrashUrlsIfUnused($db, [(string)$old['file_url']]);
            }
        } elseif ($module === 'procurement' || $module === 'procurement_notices') {
            $row = $db->prepare('SELECT file_path, external_url FROM procurement_notices WHERE id = ?');
            $row->execute([$id]);
            $old = $row->fetch(PDO::FETCH_ASSOC);
            if ($old) {
                if (!empty($old['file_path'])) deleteStoredUploadFile((string)$old['file_path']);
                $db->prepare('DELETE FROM procurement_notices WHERE id = ?')->execute([$id]);
                $deleted = true;
                if (!empty($old['external_url'])) $trashed = gdriveTrashUrlsIfUnused($db, [(string)$old['external_url']]);
            }
        } elseif (in_array($module, ['news', 'newsletters', 'articles'], true)) {
            $row = $db->prepare("SELECT image, content FROM {$module} WHERE id = ?");
            $row->execute([$id]);
            $old = $row->fetch(PDO::FETCH_ASSOC);
            if ($old) {
                if (!empty($old['image']) && !gdriveIsUrl((string)$old['image'])) deleteStoredUploadFile((string)$old['image']);
                if (!empty($old['content']) && preg_match_all('#uploads/(?:editor|news|newsletters|articles|documents)/[A-Za-z0-9._-]+#', (string)$old['content'], $lm)) {
                    foreach (array_unique($lm[0]) as $localRel) {
                        deleteStoredUploadFile((string)$localRel);
                    }
                }
                $db->prepare("DELETE FROM {$module} WHERE id = ?")->execute([$id]);
                $deleted = true;
                $trashed = gdriveTrashUrlsIfUnused($db, array_merge(
                    [(string)($old['image'] ?? '')],
                    gdriveExtractAllFileIdsFromHtml((string)($old['content'] ?? ''))
                ));
            }
        } elseif ($module === 'monthly_reports') {
            $row = $db->prepare('SELECT file_path, media_url, cover_image FROM monthly_reports WHERE id = ?');
            $row->execute([$id]);
            $old = $row->fetch(PDO::FETCH_ASSOC);
            if ($old) {
                if (!empty($old['file_path'])) deleteStoredUploadFile((string)$old['file_path']);
                if (!empty($old['cover_image']) && !gdriveIsUrl((string)$old['cover_image'])) deleteStoredUploadFile((string)$old['cover_image']);
                $db->prepare('DELETE FROM monthly_reports WHERE id = ?')->execute([$id]);
                $deleted = true;
                $trashed = gdriveTrashUrlsIfUnused($db, [(string)($old['media_url'] ?? ''), (string)($old['cover_image'] ?? '')]);
            }
        } elseif ($module === 'calendar') {
            $st = $db->prepare('DELETE FROM agency_calendar_events WHERE id = ?');
            $st->execute([$id]);
            $deleted = $st->rowCount() > 0;
        } elseif ($module === 'links' || $module === 'quick_links') {
            $st = $db->prepare('DELETE FROM quick_links WHERE id = ?');
            $st->execute([$id]);
            $deleted = $st->rowCount() > 0;
        } else {
            aiPubJson(['ok' => false, 'error' => 'ไม่รองรับ module: ' . $module], 422);
        }

        if (!$deleted) {
            aiPubJson(['ok' => false, 'error' => 'ไม่พบรายการที่ต้องการลบ'], 404);
        }
        aiPubJson([
            'ok' => true,
            'module' => $module,
            'id' => $id,
            'trashed_drive_files' => $trashed,
            'message' => 'ลบรายการเรียบร้อยแล้ว' . ($trashed > 0 ? " (ย้ายไฟล์ใน Drive ลงถังขยะ {$trashed} ไฟล์)" : ''),
        ]);
    }

    aiPubJson(['ok' => false, 'error' => 'ไม่รองรับ action: ' . $action], 400);
} catch (Throwable $e) {
    error_log('ai_publish.php error: ' . $e->getMessage());
    aiPubJson(['ok' => false, 'error' => 'เกิดข้อผิดพลาดในระบบ กรุณาลองใหม่อีกครั้งหรือตรวจสอบบันทึกเซิร์ฟเวอร์'], 500);
}
