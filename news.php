<?php
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'ข่าวประชาสัมพันธ์';
$pageDescription = 'ติดตามข่าวประกาศและกิจกรรมจากศูนย์ส่งเสริมการเรียนรู้อำเภอเสนา';
$newsUrl = BASE_URL . '/news.php';
$db = getDB();
$category = (int)filter_input(INPUT_GET, 'category', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$rawQuery = filter_input(INPUT_GET, 'q', FILTER_UNSAFE_RAW, FILTER_REQUIRE_SCALAR);
$query = is_string($rawQuery) ? trim(mb_substr(trim($rawQuery), 0, 100)) : '';
$requestedPage = (int)filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$perPage = 9;
$categories = getCategoriesByType('news');
$queueFacebookNewsRefresh = facebookNewsRefreshDue(getPublicFacebookNewsState($db), false);

$total = getPublishedNewsCount($db, $category, $query);
$totalPages = max(1, (int)ceil($total / $perPage));
$page = max(1, min($requestedPage, $totalPages));
$offset = ($page - 1) * $perPage;

$items = getPublishedNewsItems($db, $perPage, $offset, $category, $query);
if ($query !== '') $pageRobots = 'noindex, follow';

$pageUrl = static function (int $number) use ($newsUrl, $category, $query): string {
    $params = $category > 0 ? ['category' => $category] : [];
    if ($query !== '') $params['q'] = $query;
    if ($number > 1) {
        $params['page'] = $number;
    }
    return $params ? $newsUrl . '?' . http_build_query($params) : $newsUrl;
};

$pageCanonical = absoluteUrl($pageUrl($page));
include __DIR__ . '/includes/header.php';
?>

<header class="public-page-heading">
    <div class="container">
        <div class="breadcrumb"><a href="<?= BASE_URL ?>/">หน้าแรก</a><span aria-hidden="true">/</span><span><?= e($pageTitle) ?></span></div>
        <h1><?= e($pageTitle) ?></h1>
        <p><?= e($pageDescription) ?></p>
    </div>
</header>

<main class="page-content public-news-page">
    <div class="container">
        <div class="news-archive-tools">
            <form class="news-category-controls" method="get" action="<?= e($newsUrl) ?>" role="search" aria-label="ค้นหาข่าวประชาสัมพันธ์">
                <div class="news-search-field">
                    <label for="news-search">ค้นหาข่าว</label>
                    <input type="search" id="news-search" name="q" placeholder="พิมพ์ชื่อกิจกรรมหรือคำค้น" maxlength="100" value="<?= e($query) ?>">
                </div>
                <?php if ($categories): ?>
                    <div class="news-filter-field">
                        <label for="news-category">หมวดหมู่</label>
                        <select id="news-category" name="category">
                        <option value="0">ทุกหมวดหมู่</option>
                        <?php foreach ($categories as $option): ?>
                            <option value="<?= (int)$option['id'] ?>" <?= $category === (int)$option['id'] ? 'selected' : '' ?>><?= e($option['name']) ?></option>
                        <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
                <button type="submit" class="site-action site-action-secondary"><i data-lucide="search" aria-hidden="true"></i> ค้นหา</button>
                <?php if ($category > 0 || $query !== ''): ?><a href="<?= e($newsUrl) ?>">ล้างการค้นหาและตัวกรอง</a><?php endif; ?>
            </form>
            <p class="news-archive-count"><?= number_format($total) ?> ข่าว<?= $query !== '' ? ' สำหรับ “' . e($query) . '”' : '' ?></p>
        </div>

        <?php if ($items): ?>
            <div class="news-grid public-news-grid">
                <?php foreach ($items as $item): ?>
                    <?php
                    $fromFacebook = !empty($item['external_url']);
                    $imageUrl = publishedNewsImageUrl($item);
                    ?>
                    <article class="news-card public-news-card">
                        <a class="public-news-card-link" <?= publishedNewsLinkAttributes($item) ?>>
                            <div class="card-image<?= $imageUrl === '' ? ' is-fallback' : '' ?>" aria-hidden="true">
                                <?php if ($imageUrl !== ''): ?>
                                    <img src="<?= e($imageUrl) ?>" alt="" loading="lazy" decoding="async" <?= publishedNewsUsesFacebookImage($item) ? 'data-facebook-image referrerpolicy="no-referrer"' : '' ?>>
                                <?php endif; ?>
                                <div class="placeholder-img news-cover-fallback">
                                    <i data-lucide="newspaper" aria-hidden="true"></i>
                                    <span>ข่าวประชาสัมพันธ์ สกร.อ.เสนา</span>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="public-news-meta">
                                    <?php if ($item['published_at']): ?>
                                        <time datetime="<?= e(gmdate(DATE_ATOM, (int)$item['published_at'])) ?>"><?= e(publishedNewsDate($item)) ?></time>
                                    <?php endif; ?>
                                    <?php if ($item['is_pinned']): ?><span class="news-important-label">ข่าวสำคัญ</span><?php endif; ?>
                                </div>
                                <h2 class="card-title"><?= e($item['title']) ?></h2>
                                <?php $excerpt = $item['excerpt'] ?: truncateText((string)$item['content'], 110); ?>
                                <?php if ($excerpt !== ''): ?><p class="card-excerpt"><?= e($excerpt) ?></p><?php endif; ?>
                                <?php if (!empty($item['category_name'])): ?>
                                    <div class="public-news-tags"><?= renderNewsCategoryTag((string)$item['category_name']) ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="card-footer">
                                <?php if ($fromFacebook): ?>
                                    <span class="read-more">อ่านบน Facebook <i data-lucide="arrow-up-right" aria-hidden="true"></i></span>
                                <?php else: ?>
                                    <span class="card-date" aria-label="ยอดเข้าชม <?= number_format((int)$item['views']) ?> ครั้ง"><i data-lucide="eye" aria-hidden="true"></i> <?= number_format((int)$item['views']) ?></span>
                                    <span class="read-more">อ่านข่าว <i data-lucide="arrow-right" aria-hidden="true"></i></span>
                                <?php endif; ?>
                            </div>
                        </a>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="public-empty-state">
                <i data-lucide="inbox" aria-hidden="true"></i>
                <p><?= $query !== '' ? 'ไม่พบข่าวที่ตรงกับ “' . e($query) . '”' : ($category > 0 ? 'ยังไม่มีข่าวในหมวดหมู่นี้' : 'ยังไม่มีข่าวประชาสัมพันธ์') ?></p>
            </div>
        <?php endif; ?>

        <?php if ($totalPages > 1): ?>
            <?php $visiblePages = array_unique(array_merge([1], range(max(1, $page - 1), min($totalPages, $page + 1)), [$totalPages])); ?>
            <nav class="pagination" aria-label="หน้ารายการข่าว">
                <?php if ($page > 1): ?>
                    <a href="<?= e($pageUrl($page - 1)) ?>" aria-label="หน้าก่อนหน้า"><i data-lucide="chevron-left" aria-hidden="true"></i></a>
                <?php endif; ?>
                <?php $previous = 0; ?>
                <?php foreach ($visiblePages as $number): ?>
                    <?php if ($number > $previous + 1): ?><span class="news-pagination-gap" aria-hidden="true">…</span><?php endif; ?>
                    <?php if ($number === $page): ?>
                        <span class="active" aria-current="page"><?= $number ?></span>
                    <?php else: ?>
                        <a href="<?= e($pageUrl($number)) ?>" aria-label="หน้า <?= $number ?>"><?= $number ?></a>
                    <?php endif; ?>
                    <?php $previous = $number; ?>
                <?php endforeach; ?>
                <?php if ($page < $totalPages): ?>
                    <a href="<?= e($pageUrl($page + 1)) ?>" aria-label="หน้าถัดไป"><i data-lucide="chevron-right" aria-hidden="true"></i></a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
