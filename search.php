<?php
require_once __DIR__ . '/includes/public_catalog.php';

$types = publicCatalogTypes();
$query = publicCatalogQuery($_GET['q'] ?? '');
$requestedType = $_GET['type'] ?? 'all';
$type = is_string($requestedType) && isset($types[$requestedType]) ? $requestedType : 'all';
$requestedPage = (int)filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$path = BASE_URL . '/search.php';
$pageTitle = 'ค้นหาในเว็บไซต์';
$pageDescription = 'ค้นหาข่าวประชาสัมพันธ์ หน้าเว็บไซต์ และเอกสารดาวน์โหลด';
$pageCanonical = absoluteUrl($path);
$pageRobots = 'noindex, follow';
$publicCatalogStyles = true;
$results = null;
$failed = false;

if ($query !== '') {
    try {
        $results = publicCatalogResults(getDB(), $type, $query, $requestedPage);
    } catch (PDOException $error) {
        error_log('Public catalog search unavailable.');
        http_response_code(503);
        $failed = true;
    }
}

include __DIR__ . '/includes/header.php';
?>
<header class="public-page-heading">
    <div class="container">
        <nav class="breadcrumb" aria-label="เส้นทางหน้า"><a href="<?= BASE_URL ?>/">หน้าแรก</a><span aria-hidden="true">/</span><span aria-current="page"><?= e($pageTitle) ?></span></nav>
        <h1><?= e($pageTitle) ?></h1>
        <p><?= e($pageDescription) ?></p>
    </div>
</header>

<main class="container public-catalog" aria-labelledby="public-search-label">
    <form class="public-catalog-filters" method="get" action="<?= e($path) ?>" role="search" aria-label="ค้นหาทั้งเว็บไซต์">
        <label for="public-search-query" id="public-search-label">คำค้น</label>
        <input id="public-search-query" type="search" name="q" value="<?= e($query) ?>" maxlength="100" placeholder="พิมพ์ชื่อหรือคำสำคัญ" required>
        <label for="public-search-type">ประเภท</label>
        <select id="public-search-type" name="type">
            <?php foreach ($types as $key => $label): ?>
                <option value="<?= e($key) ?>" <?= $key === $type ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="public-catalog-button">ค้นหา</button>
    </form>

    <?php if ($failed): ?>
        <div class="public-catalog-state" role="status">ระบบค้นหาขัดข้องชั่วคราว กรุณาลองอีกครั้ง</div>
    <?php elseif ($results === null): ?>
        <div class="public-catalog-state">พิมพ์คำค้นเพื่อดูข่าว หน้าเว็บไซต์ หรือเอกสารที่เกี่ยวข้อง</div>
    <?php elseif (!$results['rows']): ?>
        <div class="public-catalog-state">ไม่พบผลลัพธ์สำหรับ “<?= e($query) ?>” ลองใช้คำที่สั้นลงหรือค้นทุกประเภท</div>
    <?php else: ?>
        <h2 class="public-catalog-heading">ผลการค้นหา <?= number_format($results['total']) ?> รายการ</h2>
        <ul class="public-catalog-list">
            <?php foreach ($results['rows'] as $row): ?>
                <?php $summary = truncateText(strip_tags((string)$row['summary']), 170); ?>
                <li class="public-catalog-item">
                    <div>
                        <p class="public-catalog-meta">
                            <?= e(match ($row['source']) {
                                'newsletter' => 'จดหมายข่าว',
                                'article' => 'บทความ',
                                default => $types[$row['kind']],
                            }) ?>
                            <?php if ($row['source'] === 'facebook'): ?> · Facebook<?php endif; ?>
                        </p>
                        <h3><a href="<?= e(publicCatalogUrl($row)) ?>"><?= e($row['title']) ?></a></h3>
                        <?php if ($summary !== ''): ?><p class="public-catalog-summary"><?= e($summary) ?></p><?php endif; ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
        <?php renderPublicCatalogPagination($path, ['q' => $query, 'type' => $type === 'all' ? '' : $type], $results['page'], $results['pages']); ?>
    <?php endif; ?>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
