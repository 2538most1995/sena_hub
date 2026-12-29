<?php
require_once __DIR__ . '/includes/public_catalog.php';
require_once __DIR__ . '/includes/sena_official_docs_library.php';

$path = BASE_URL . '/downloads.php';
$query = publicCatalogQuery($_GET['q'] ?? '');
$category = publicCatalogQuery($_GET['category'] ?? '');
$allowedTypes = ['PDF', 'DOC', 'XLS'];
$rawFileType = strtoupper(trim((string)($_GET['file_type'] ?? '')));
$fileType = in_array($rawFileType, $allowedTypes, true) ? $rawFileType : '';
$allowedSorts = ['default', 'newest', 'title', 'popular'];
$rawSort = trim((string)($_GET['sort'] ?? 'default'));
$sort = in_array($rawSort, $allowedSorts, true) ? $rawSort : 'default';
$requestedPage = (int)filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$pageTitle = 'ศูนย์ดาวน์โหลดเอกสารและหนังสือราชการ';
$pageDescription = 'ค้นหาเอกสาร คู่มือ สกร. นโยบาย พ.ร.บ. กฎหมาย วPA พนักงานราชการ คำสั่ง และแบบฟอร์มของศูนย์ส่งเสริมการเรียนรู้ระดับอำเภอเสนา';
$publicCatalogStyles = true;
$failed = false;
$categories = [];
$categoryCounts = [];
$allDocsCount = 0;

try {
    $db = getDB();
    ensureSenaOfficialDocsSeeded($db);
    $categories = publicDocumentCategories($db);
    if ($category !== '' && !in_array($category, $categories, true)) $category = '';
    $categoryCounts = publicDocumentCategoryCounts($db, $query, $fileType);
    $allDocsCount = array_sum($categoryCounts);
    $results = publicDocumentResults($db, $category, $query, $requestedPage, $sort, $fileType);
} catch (PDOException $error) {
    error_log('Public downloads catalog unavailable.');
    http_response_code(503);
    $failed = true;
}

$docCategoryIcon = static function (string $name): string {
    return match (true) {
        str_contains($name, 'คู่มือ') => 'book-open',
        str_contains($name, 'นโยบาย') || str_contains($name, 'แผน') => 'compass',
        str_contains($name, 'พ.ร.บ.') || str_contains($name, 'กฎหมาย') => 'scale',
        str_contains($name, 'วPA') || str_contains($name, 'ข้าราชการ') => 'award',
        str_contains($name, 'พนักงานราชการ') => 'briefcase',
        str_contains($name, 'พระราชประวัติ') || str_contains($name, 'ร.9') => 'crown',
        str_contains($name, 'คำสั่ง') || str_contains($name, 'หนังสือ') => 'mail',
        str_contains($name, 'จัดซื้อ') => 'file-spreadsheet',
        default => 'folder',
    };
};

$hasActiveFilter = $query !== '' || $category !== '' || $fileType !== '' || $sort !== 'default';
$canonicalFilters = [];
if ($category !== '') $canonicalFilters['category'] = $category;
if (!$failed && $results['page'] > 1) $canonicalFilters['page'] = $results['page'];
$pageCanonical = absoluteUrl($path . ($canonicalFilters ? '?' . http_build_query($canonicalFilters) : ''));
if ($query !== '' || $fileType !== '' || $sort !== 'default') $pageRobots = 'noindex, follow';

include __DIR__ . '/includes/header.php';
?>
<header class="public-page-heading">
    <div class="container">
        <nav class="breadcrumb" aria-label="เส้นทางหน้า"><a href="<?= BASE_URL ?>/">หน้าแรก</a><span aria-hidden="true">/</span><span aria-current="page"><?= e($pageTitle) ?></span></nav>
        <h1><?= e($pageTitle) ?></h1>
        <p><?= e($pageDescription) ?></p>
        <div class="sena-pill-bar" style="margin-top:14px;margin-bottom:0;">
            <a href="https://process3.gprocurement.go.th/" target="_blank" rel="noopener noreferrer" class="sena-pill is-emerald">
                <span>ระบบ e-GP</span>
                <i data-lucide="external-link" aria-hidden="true"></i>
            </a>
            <a href="<?= BASE_URL ?>/procurement.php" class="sena-pill">
                <i data-lucide="file-spreadsheet" aria-hidden="true"></i>
                <span>ประกาศจัดซื้อจัดจ้าง</span>
                <i data-lucide="arrow-right" aria-hidden="true"></i>
            </a>
            <a href="<?= BASE_URL ?>/ita.php" class="sena-pill">
                <i data-lucide="shield-check" aria-hidden="true"></i>
                <span>ศูนย์ข้อมูล ITA / OIT</span>
            </a>
        </div>
    </div>
</header>

<main class="container public-catalog" aria-labelledby="document-search-label">
    <search aria-label="ค้นหาและกรองเอกสารดาวน์โหลด">
        <form class="public-catalog-filters" method="get" action="<?= e($path) ?>">
            <div class="public-catalog-field is-query">
                <label for="document-search-query" id="document-search-label">ชื่อเอกสาร</label>
                <input id="document-search-query" type="search" name="q" value="<?= e($query) ?>" maxlength="100" placeholder="พิมพ์ชื่อเอกสาร คู่มือ กฎหมาย หรือ พ.ศ. เช่น วPA, พ.ร.บ., พนักงานราชการ">
            </div>
            <div class="public-catalog-field">
                <label for="document-search-category">หมวดหมู่</label>
                <select id="document-search-category" name="category">
                    <option value="">ทุกหมวดหมู่</option>
                    <?php foreach ($categories as $name): ?>
                        <option value="<?= e($name) ?>" <?= $category === $name ? 'selected' : '' ?>><?= e($name) ?> (<?= number_format($categoryCounts[$name] ?? 0) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="public-catalog-field is-compact">
                <label for="document-search-type">ชนิดไฟล์</label>
                <select id="document-search-type" name="file_type">
                    <option value="">ทุกชนิดไฟล์</option>
                    <option value="PDF" <?= $fileType === 'PDF' ? 'selected' : '' ?>>PDF</option>
                    <option value="DOC" <?= $fileType === 'DOC' ? 'selected' : '' ?>>DOC / DOCX</option>
                    <option value="XLS" <?= $fileType === 'XLS' ? 'selected' : '' ?>>XLS / XLSX</option>
                </select>
            </div>
            <div class="public-catalog-field is-compact">
                <label for="document-search-sort">เรียงลำดับ</label>
                <select id="document-search-sort" name="sort">
                    <option value="default" <?= $sort === 'default' ? 'selected' : '' ?>>ลำดับแนะนำ</option>
                    <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>ล่าสุดก่อน</option>
                    <option value="title" <?= $sort === 'title' ? 'selected' : '' ?>>ชื่อเอกสาร (ก–ฮ)</option>
                    <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>ดาวน์โหลดสูงสุด</option>
                </select>
            </div>
            <div class="public-catalog-filter-actions">
                <button type="submit" class="public-catalog-button"><i data-lucide="search" aria-hidden="true"></i> ค้นหา</button>
                <?php if ($hasActiveFilter): ?>
                    <a class="public-catalog-button is-outline" href="<?= e($path) ?>">ล้างตัวกรอง</a>
                <?php endif; ?>
            </div>
        </form>
    </search>
    <?php if (!$failed && !empty($categories)): ?>
    <nav class="public-catalog-pills" aria-label="เลือกหมวดหมู่เอกสารอย่างรวดเร็ว">
        <?php
        $basePillParams = array_filter([
            'q' => $query,
            'file_type' => $fileType,
            'sort' => $sort !== 'default' ? $sort : '',
        ], static fn($v) => $v !== '');
        ?>
        <a class="public-catalog-pill<?= $category === '' ? ' is-active' : '' ?>" href="<?= e($path . ($basePillParams ? '?' . http_build_query($basePillParams) : '')) ?>">
            <i data-lucide="layers" style="width:14px;height:14px" aria-hidden="true"></i>
            <span>ทั้งหมด</span>
            <span class="pill-count">(<?= number_format($allDocsCount) ?>)</span>
        </a>
        <?php foreach ($categories as $name): ?>
            <?php
            $pillParams = $basePillParams;
            $pillParams['category'] = $name;
            $catCount = $categoryCounts[$name] ?? 0;
            ?>
            <a class="public-catalog-pill<?= $category === $name ? ' is-active' : '' ?>" href="<?= e($path . '?' . http_build_query($pillParams)) ?>">
                <i data-lucide="<?= e($docCategoryIcon($name)) ?>" style="width:14px;height:14px" aria-hidden="true"></i>
                <span><?= e($name) ?></span>
                <span class="pill-count">(<?= number_format($catCount) ?>)</span>
            </a>
        <?php endforeach; ?>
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
                $resolvedCover = senaResolveDocumentCoverUrls($row, 240, 1200);
                $coverThumb = $resolvedCover['thumb'];
                $coverLarge = $resolvedCover['large'];
                $fileTypeBadge = strtoupper(trim((string)($row['file_type'] ?? 'PDF'))) ?: 'PDF';
                $catLabel = trim((string)$row['doc_category']) ?: 'ทั่วไป';
                $displayTitle = trim((string)preg_replace('/\s*\(COURSE_\d+_\d+\)\s*/u', ' ', (string)$row['title'])) ?: (string)$row['title'];
                ?>
                <li class="public-catalog-item">
                    <div class="public-catalog-body">
                        <?php if ($coverThumb !== ''): ?>
                            <button
                                type="button"
                                class="doc-cover-thumb is-catalog"
                                data-media-preview
                                data-media-mode="image"
                                data-media-title="<?= e($displayTitle) ?>"
                                data-media-embed="<?= e($coverLarge) ?>"
                                data-media-doc-embed="<?= e($previewUrl) ?>"
                                data-media-open="<?= e($url) ?>"
                                data-media-label="ภาพปกเอกสาร · <?= e($catLabel) ?>"
                                title="คลิกดูภาพปกขนาดใหญ่"
                                aria-label="ดูภาพปก: <?= e($displayTitle) ?>"
                            >
                                <img src="<?= e($coverThumb) ?>" width="56" height="74" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer" data-doc-cover-img>
                                <span class="doc-cover-fallback" aria-hidden="true"><?= e($fileTypeBadge) ?></span>
                                <span class="doc-cover-badge" aria-hidden="true"><?= e($fileTypeBadge) ?></span>
                                <span class="doc-cover-zoom" aria-hidden="true"><i data-lucide="zoom-in" style="width:13px;height:13px"></i></span>
                            </button>
                        <?php elseif ($previewUrl !== ''): ?>
                            <button
                                type="button"
                                class="doc-cover-thumb is-catalog is-fallback"
                                data-media-preview
                                data-media-mode="doc"
                                data-media-title="<?= e($displayTitle) ?>"
                                data-media-embed="<?= e($previewUrl) ?>"
                                data-media-open="<?= e($url) ?>"
                                data-media-label="<?= e($catLabel) ?> (<?= e($fileTypeBadge) ?>)"
                                title="คลิกเปิดดูตัวอย่างเอกสาร"
                                aria-label="เปิดดูตัวอย่าง: <?= e($displayTitle) ?>"
                            >
                                <span class="doc-cover-fallback" aria-hidden="true"><?= e($fileTypeBadge) ?></span>
                            </button>
                        <?php else: ?>
                            <span class="doc-cover-thumb is-catalog is-fallback is-static" aria-hidden="true">
                                <span class="doc-cover-fallback"><?= e($fileTypeBadge) ?></span>
                            </span>
                        <?php endif; ?>
                        <div class="public-catalog-copy">
                            <p class="public-catalog-meta"><?= e($catLabel) ?>
                                <?php if (!empty($row['created_at'])): ?> · <?= e(thaiDateShort((string)$row['created_at'])) ?><?php endif; ?>
                                <?php if ($row['file_type']): ?> · <?= e(strtoupper($row['file_type'])) ?><?php endif; ?>
                                <?php if ($row['file_size']): ?> · <?= e($row['file_size']) ?><?php endif; ?>
                                <?php if ((int)($row['download_count'] ?? 0) > 0): ?> · ดาวน์โหลด <?= number_format((int)$row['download_count']) ?> ครั้ง<?php endif; ?>
                            </p>
                            <h3>
                                <?php if ($url !== '#'): ?>
                                    <a href="<?= e($url) ?>"<?= $isExternal ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><?= e($displayTitle) ?></a>
                                <?php else: ?>
                                    <?= e($displayTitle) ?>
                                <?php endif; ?>
                            </h3>
                            <?php if ($summary !== ''): ?><p class="public-catalog-summary"><?= e($summary) ?></p><?php endif; ?>
                        </div>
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
        <?php renderPublicCatalogPagination($path, ['q' => $query, 'category' => $category, 'file_type' => $fileType, 'sort' => $sort !== 'default' ? $sort : ''], $results['page'], $results['pages']); ?>
    <?php endif; ?>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
