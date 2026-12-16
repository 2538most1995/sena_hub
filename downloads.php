<?php
require_once __DIR__ . '/includes/public_catalog.php';
require_once __DIR__ . '/includes/sena_official_docs_library.php';

$path = BASE_URL . '/downloads.php';
$query = publicCatalogQuery($_GET['q'] ?? '');
$category = publicCatalogQuery($_GET['category'] ?? '');
$requestedPage = (int)filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$pageTitle = 'ศูนย์ดาวน์โหลดเอกสารและหนังสือราชการ';
$pageDescription = 'ค้นหาเอกสาร คู่มือ สกร. นโยบาย พ.ร.บ. กฎหมาย วPA พนักงานราชการ คำสั่ง และแบบฟอร์มของศูนย์ส่งเสริมการเรียนรู้ระดับอำเภอเสนา';
$publicCatalogStyles = true;
$failed = false;
$categories = [];

try {
    $db = getDB();
    ensureSenaOfficialDocsSeeded($db);
    $categories = publicDocumentCategories($db);
    if ($category !== '' && !in_array($category, $categories, true)) $category = '';
    $results = publicDocumentResults($db, $category, $query, $requestedPage);
} catch (PDOException $error) {
    error_log('Public downloads catalog unavailable.');
    http_response_code(503);
    $failed = true;
}

$canonicalFilters = [];
if ($category !== '') $canonicalFilters['category'] = $category;
if (!$failed && $results['page'] > 1) $canonicalFilters['page'] = $results['page'];
$pageCanonical = absoluteUrl($path . ($canonicalFilters ? '?' . http_build_query($canonicalFilters) : ''));
if ($query !== '') $pageRobots = 'noindex, follow';

include __DIR__ . '/includes/header.php';
?>
<header class="public-page-heading">
    <div class="container">
        <nav class="breadcrumb" aria-label="เส้นทางหน้า"><a href="<?= BASE_URL ?>/">หน้าแรก</a><span aria-hidden="true">/</span><span aria-current="page"><?= e($pageTitle) ?></span></nav>
        <h1><?= e($pageTitle) ?></h1>
        <p><?= e($pageDescription) ?></p>
    </div>
</header>

<main class="container public-catalog" aria-labelledby="document-search-label">
    <form class="public-catalog-filters" method="get" action="<?= e($path) ?>" role="search" aria-label="ค้นหาเอกสารดาวน์โหลด">
        <label for="document-search-query" id="document-search-label">ชื่อเอกสาร</label>
        <input id="document-search-query" type="search" name="q" value="<?= e($query) ?>" maxlength="100" placeholder="พิมพ์ชื่อเอกสาร คู่มือ กฎหมาย หรือ พ.ศ. เช่น วPA, พ.ร.บ., พนักงานราชการ">
        <label for="document-search-category">หมวดหมู่</label>
        <select id="document-search-category" name="category">
            <option value="">ทุกหมวดหมู่</option>
            <?php foreach ($categories as $name): ?>
                <option value="<?= e($name) ?>" <?= $category === $name ? 'selected' : '' ?>><?= e($name) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="public-catalog-button">ค้นหา</button>
    </form>
    <?php if (!$failed && !empty($categories)): ?>
    <?php
    $driveFolders = getSenaOfficialDriveFolders();
    $activeDriveFolder = ($category !== '' && isset($driveFolders['categories'][$category]))
        ? $driveFolders['categories'][$category]
        : $driveFolders['root'];
    ?>
    <nav class="public-catalog-pills" aria-label="เลือกหมวดหมู่เอกสารอย่างรวดเร็ว">
        <a class="public-catalog-pill<?= $category === '' ? ' is-active' : '' ?>" href="<?= e($path . ($query !== '' ? '?' . http_build_query(['q' => $query]) : '')) ?>">ทุกหมวดหมู่</a>
        <?php foreach ($categories as $name): ?>
            <?php
            $pillParams = ['category' => $name];
            if ($query !== '') $pillParams['q'] = $query;
            ?>
            <a class="public-catalog-pill<?= $category === $name ? ' is-active' : '' ?>" href="<?= e($path . '?' . http_build_query($pillParams)) ?>"><?= e($name) ?></a>
        <?php endforeach; ?>
        <?php if (!empty($activeDriveFolder['url'])): ?>
            <a class="public-catalog-pill is-drive" href="<?= e($activeDriveFolder['url']) ?>" target="_blank" rel="noopener noreferrer" title="เปิดโฟลเดอร์ Google Drive <?= e($activeDriveFolder['name']) ?>">
                <i data-lucide="folder-open" style="width:14px;height:14px" aria-hidden="true"></i>
                <span>เปิดโฟลเดอร์ Google Drive<?= $category !== '' ? ' หมวดนี้' : ' ทั้งหมด' ?> ↗</span>
            </a>
        <?php endif; ?>
    </nav>
    <?php endif; ?>
    <?php if ($failed): ?>
        <div class="public-catalog-state" role="status">ระบบเอกสารขัดข้องชั่วคราว กรุณาลองอีกครั้ง</div>
    <?php elseif (!$results['rows']): ?>
        <div class="public-catalog-state">ยังไม่มีเอกสารตรงตามเงื่อนไขที่เลือก</div>
    <?php else: ?>
        <h2 class="public-catalog-heading">เอกสาร <?= number_format($results['total']) ?> รายการ</h2>
        <ul class="public-catalog-list">
            <?php foreach ($results['rows'] as $row): ?>
                <?php
                $summary = truncateText(strip_tags((string)$row['description']), 170);
                $url = getDownloadUrl($row);
                $externalUrl = trim((string)($row['file_url'] ?? ''));
                $isExternal = $externalUrl !== '';
                $isLocalPdf = !empty($row['file_path']) && str_ends_with(strtolower((string)$row['file_path']), '.pdf')
                    && resolveStoredUploadPath((string)$row['file_path']) !== null;
                $previewUrl = $isLocalPdf
                    ? BASE_URL . '/' . ltrim((string)$row['file_path'], '/')
                    : ($isExternal ? senaDocumentEmbedPreviewUrl($externalUrl) : '');
                $catLabel = trim((string)$row['doc_category']) ?: 'ทั่วไป';
                ?>
                <li class="public-catalog-item">
                    <div>
                        <p class="public-catalog-meta"><?= e($catLabel) ?>
                            <?php if ($row['file_type']): ?> · <?= e(strtoupper($row['file_type'])) ?><?php endif; ?>
                            <?php if ($row['file_size']): ?> · <?= e($row['file_size']) ?><?php endif; ?>
                        </p>
                        <h3>
                            <?php if ($url !== '#'): ?>
                                <a href="<?= e($url) ?>"<?= $isExternal ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><?= e($row['title']) ?></a>
                            <?php else: ?>
                                <?= e($row['title']) ?>
                            <?php endif; ?>
                        </h3>
                        <?php if ($summary !== ''): ?><p class="public-catalog-summary"><?= e($summary) ?></p><?php endif; ?>
                    </div>
                    <?php if ($url !== '#'): ?>
                        <div class="public-catalog-actions">
                            <?php if ($previewUrl !== ''): ?>
                                <button
                                    type="button"
                                    class="public-catalog-button is-outline"
                                    data-media-preview
                                    data-media-title="<?= e($row['title']) ?>"
                                    data-media-embed="<?= e($previewUrl) ?>"
                                    data-media-open="<?= e($url) ?>"
                                    data-media-mode="doc"
                                    data-media-label="<?= e($catLabel) ?> (PDF)"
                                >
                                    <i data-lucide="eye" aria-hidden="true"></i> เปิดอ่าน
                                </button>
                            <?php endif; ?>
                            <a class="public-catalog-button" href="<?= e($url) ?>"<?= $isExternal ? ' target="_blank" rel="noopener noreferrer"' : '' ?>>
                                <i data-lucide="<?= $isExternal ? 'external-link' : 'download' ?>" aria-hidden="true"></i> <?= $isExternal ? 'เปิดเอกสาร' : 'ดาวน์โหลด' ?><span class="public-catalog-visually-hidden"> <?= e($row['title']) ?></span>
                            </a>
                        </div>
                    <?php else: ?>
                        <span class="public-catalog-meta">ไฟล์ยังเปิดไม่ได้</span>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
        <?php renderPublicCatalogPagination($path, ['q' => $query, 'category' => $category], $results['page'], $results['pages']); ?>
    <?php endif; ?>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
