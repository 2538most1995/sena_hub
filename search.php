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
$kindCounts = ['all' => 0, 'news' => 0, 'page' => 0, 'document' => 0];
$failed = false;

if ($query !== '') {
    try {
        $db = getDB();
        $kindCounts = publicCatalogKindCounts($db, $query);
        $results = publicCatalogResults($db, $type, $query, $requestedPage);
    } catch (PDOException $error) {
        error_log('Public catalog search unavailable.');
        http_response_code(503);
        $failed = true;
    }
}

$popularKeywords = ['สมัครเรียน', 'วPA', 'พ.ร.บ.สกร.', 'พนักงานราชการ', 'ศกร.ตำบล', 'หลักสูตร 2567', 'จัดซื้อจัดจ้าง', 'ปฏิทิน'];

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
    <search aria-label="ค้นหาทั้งเว็บไซต์">
        <form class="public-catalog-filters" method="get" action="<?= e($path) ?>">
            <div class="public-catalog-field is-query">
                <label for="public-search-query" id="public-search-label">คำค้น</label>
                <input id="public-search-query" type="search" name="q" value="<?= e($query) ?>" maxlength="100" placeholder="พิมพ์ชื่อข่าว เอกสาร คู่มือ หรือหน้าเว็บไซต์..." required>
            </div>
            <div class="public-catalog-field">
                <label for="public-search-type">ประเภท</label>
                <select id="public-search-type" name="type">
                    <?php foreach ($types as $key => $label): ?>
                        <option value="<?= e($key) ?>" <?= $key === $type ? 'selected' : '' ?>><?= e($label) ?><?= $query !== '' && !$failed ? ' (' . number_format($kindCounts[$key] ?? 0) . ')' : '' ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="public-catalog-filter-actions">
                <button type="submit" class="public-catalog-button"><i data-lucide="search" aria-hidden="true"></i> ค้นหา</button>
                <?php if ($query !== ''): ?>
                    <a class="public-catalog-button is-outline" href="<?= e($path) ?>">ล้างคำค้น</a>
                <?php endif; ?>
            </div>
        </form>
    </search>

    <?php if ($query !== '' && !$failed): ?>
    <nav class="sena-pill-bar" aria-label="กรองผลการค้นหาตามประเภท">
        <?php foreach ($types as $key => $label): ?>
            <?php
            $tabParams = ['q' => $query];
            if ($key !== 'all') $tabParams['type'] = $key;
            ?>
            <a class="sena-pill<?= $key === $type ? ' is-active' : '' ?>" href="<?= e($path . '?' . http_build_query($tabParams)) ?>">
                <span><?= e($label) ?></span>
                <span class="pill-count">(<?= number_format($kindCounts[$key] ?? 0) ?>)</span>
            </a>
        <?php endforeach; ?>
    </nav>
    <?php endif; ?>

    <?php if ($failed): ?>
        <div class="public-catalog-state" role="status">ระบบค้นหาขัดข้องชั่วคราว กรุณาลองอีกครั้ง</div>
    <?php elseif ($results === null): ?>
        <div class="public-catalog-state">
            <p style="margin:0 0 12px;">พิมพ์คำค้นเพื่อดูข่าวประชาสัมพันธ์ หน้าเว็บไซต์ หรือเอกสารดาวน์โหลดที่เกี่ยวข้อง หรือเลือกคำค้นยอดนิยมด้านล่าง</p>
            <div class="sena-pill-bar" style="justify-content:center;margin-bottom:0;" aria-label="คำค้นยอดนิยม">
                <?php foreach ($popularKeywords as $kw): ?>
                <a class="sena-pill" href="<?= e($path . '?' . http_build_query(['q' => $kw])) ?>">
                    <i data-lucide="search" style="width:13px;height:13px" aria-hidden="true"></i>
                    <span><?= e($kw) ?></span>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php elseif (!$results['rows']): ?>
        <div class="public-catalog-state">ไม่พบผลลัพธ์สำหรับ “<?= e($query) ?>” ลองใช้คำที่สั้นลงหรือค้นทุกประเภท</div>
    <?php else: ?>
        <h2 class="public-catalog-heading">ผลการค้นหา “<?= e($query) ?>” จำนวน <?= number_format($results['total']) ?> รายการ</h2>
        <ul class="public-catalog-list">
            <?php foreach ($results['rows'] as $row): ?>
                <?php
                $summary = truncateText(strip_tags((string)$row['summary']), 170);
                $rowUrl = publicCatalogUrl($row);
                $isDoc = ($row['kind'] ?? '') === 'document';
                ?>
                <li class="public-catalog-item">
                    <div>
                        <p class="public-catalog-meta">
                            <?= e(match ($row['source']) {
                                'newsletter' => 'จดหมายข่าว',
                                'article' => 'บทความ',
                                default => $types[$row['kind']],
                            }) ?>
                            <?php if ($row['source'] === 'facebook'): ?> · Facebook<?php endif; ?>
                            <?php if (!empty($row['stamp']) && (int)$row['stamp'] > 0): ?> · <?= e(thaiDateShort(date('Y-m-d', (int)$row['stamp']))) ?><?php endif; ?>
                        </p>
                        <h3><a href="<?= e($rowUrl) ?>"><?= e($row['title']) ?></a></h3>
                        <?php if ($summary !== ''): ?><p class="public-catalog-summary"><?= e($summary) ?></p><?php endif; ?>
                    </div>
                    <div class="public-catalog-actions">
                        <a class="public-catalog-button is-outline" href="<?= e($rowUrl) ?>">
                            <i data-lucide="<?= $isDoc ? 'download' : 'arrow-right' ?>" aria-hidden="true"></i>
                            <span><?= $isDoc ? 'เปิดเอกสาร' : 'เปิดดู' ?></span>
                        </a>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
        <?php renderPublicCatalogPagination($path, ['q' => $query, 'type' => $type === 'all' ? '' : $type], $results['page'], $results['pages']); ?>
    <?php endif; ?>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
