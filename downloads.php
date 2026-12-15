<?php
require_once __DIR__ . '/includes/public_catalog.php';

$path = BASE_URL . '/downloads.php';
$query = publicCatalogQuery($_GET['q'] ?? '');
$category = publicCatalogQuery($_GET['category'] ?? '');
$requestedPage = (int)filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$pageTitle = 'ศูนย์ดาวน์โหลดเอกสาร';
$pageDescription = 'ค้นหาเอกสาร คู่มือ แบบฟอร์ม และดาวน์โหลดจากศูนย์ส่งเสริมการเรียนรู้ระดับอำเภอเสนา';
$publicCatalogStyles = true;
$failed = false;
$categories = [];

try {
    $db = getDB();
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
        <input id="document-search-query" type="search" name="q" value="<?= e($query) ?>" maxlength="100" placeholder="พิมพ์ชื่อหรือคำสำคัญ">
        <label for="document-search-category">หมวดหมู่</label>
        <select id="document-search-category" name="category">
            <option value="">ทุกหมวดหมู่</option>
            <?php foreach ($categories as $name): ?>
                <option value="<?= e($name) ?>" <?= $category === $name ? 'selected' : '' ?>><?= e($name) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="public-catalog-button">ค้นหา</button>
    </form>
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
                ?>
                <li class="public-catalog-item">
                    <div>
                        <p class="public-catalog-meta"><?= e(trim((string)$row['doc_category']) ?: 'ทั่วไป') ?>
                            <?php if ($row['file_type']): ?> · <?= e(strtoupper($row['file_type'])) ?><?php endif; ?>
                            <?php if ($row['file_size']): ?> · <?= e($row['file_size']) ?><?php endif; ?>
                        </p>
                        <h3><?= e($row['title']) ?></h3>
                        <?php if ($summary !== ''): ?><p class="public-catalog-summary"><?= e($summary) ?></p><?php endif; ?>
                    </div>
                    <?php if ($url !== '#'): ?>
                        <a class="public-catalog-button" href="<?= e($url) ?>"><i data-lucide="download" aria-hidden="true"></i> ดาวน์โหลด<span class="public-catalog-visually-hidden"> <?= e($row['title']) ?></span></a>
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
