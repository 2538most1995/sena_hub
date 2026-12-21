<?php
/**
 * หน้ารายละเอียดข่าว / จดหมายข่าว / บทความ
 */
require_once __DIR__ . '/includes/functions.php';

$id = (int)filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$facebookId = $_GET['facebook'] ?? null;
$fromFacebook = $facebookId !== null;
$db = getDB();
$type = $_GET['type'] ?? 'news';
$publications = [
    'news' => ['news', 'ข่าวประชาสัมพันธ์'],
    'newsletter' => ['newsletters', 'จดหมายข่าว'],
    'article' => ['articles', 'บทความ'],
];
$validType = is_string($type) && isset($publications[$type]);
[$table, $typeName] = $validType && !$fromFacebook ? $publications[$type] : $publications['news'];
$legacyNewsDetail = !$fromFacebook && $type === 'news';
$item = null;

if ($fromFacebook) {
    if (is_string($facebookId) && preg_match('/\A[A-Za-z0-9_-]{1,190}\z/', $facebookId)) {
        $feed = getPublicFacebookNewsState($db);
        if (!empty($feed['enabled'])) {
            $stmt = $db->prepare("SELECT p.post_id AS facebook_id, p.title, p.excerpt, p.image, p.published_at,
                    p.permalink AS external_url, o.cover_image, c.name AS category_name
                FROM facebook_news_posts p
                LEFT JOIN facebook_news_overrides o ON o.page_id = p.page_id AND o.post_id = p.post_id
                LEFT JOIN categories c ON c.id = o.category_id
                WHERE p.page_id = ? AND p.post_id = ?");
            $stmt->execute([$feed['page_id'], $facebookId]);
            $item = $stmt->fetch() ?: null;
        }
    }
} elseif ($id > 0 && $validType) {
    $stmt = $db->prepare("SELECT n.*, UNIX_TIMESTAMP(n.created_at) AS published_at, c.name AS category_name
        FROM $table n LEFT JOIN categories c ON c.id = n.category_id WHERE n.id = ? AND n.is_active = 1");
    $stmt->execute([$id]);
    $item = $stmt->fetch() ?: null;
    if ($item) {
        $item['publication_type'] = $type;
        $db->prepare("UPDATE $table SET views = COALESCE(views, 0) + 1 WHERE id = ?")->execute([$id]);
    }
}

if (!$item) {
    http_response_code(404);
    $pageTitle = 'ไม่พบข่าว';
    $pageRobots = 'noindex, follow';
    include __DIR__ . '/includes/header.php';
    ?>
    <main class="public-page-heading">
        <div class="container">
            <h1>ไม่พบข่าวที่ต้องการ</h1>
            <p>ข่าวอาจถูกซ่อนหรือเปลี่ยนที่อยู่</p>
            <a href="<?= e(buildAppUrl('news.php')) ?>">กลับไปที่ข่าวประชาสัมพันธ์</a>
        </div>
    </main>
    <?php
    include __DIR__ . '/includes/footer.php';
    exit;
}

$pageTitle = $item['title'];
$pageDescription = $item['excerpt'] ?: truncateText(strip_tags((string)($item['content'] ?? '')), 160);
$imageUrl = publishedNewsImageUrl($item);
$pageImage = $imageUrl !== '' ? absoluteUrl($imageUrl) : '';
$originalUrl = $fromFacebook ? facebookNewsSafeUrl($item['external_url'], ['facebook.com', 'fb.com']) : '';
$pageCanonical = absoluteUrl(publishedNewsUrl($item));
$shareUrl = $pageCanonical;
$facebookShareUrl = 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode($shareUrl);
$lineShareUrl = 'https://line.me/R/msg/text/?' . rawurlencode($item['title'] . ' ' . $shareUrl);

if ($legacyNewsDetail) {
    $relatedStmt = $db->prepare('SELECT t.*, UNIX_TIMESTAMP(t.created_at) AS published_at, c.name AS category_name
        FROM news t LEFT JOIN categories c ON t.category_id=c.id
        WHERE t.id<>? AND t.is_active=1 ORDER BY t.created_at DESC LIMIT 3');
    $relatedStmt->execute([$id]);
    $related = $relatedStmt->fetchAll();
} else {
    $relatedItems = match ($item['publication_type'] ?? 'news') {
        'newsletter' => getLatestNewsletters(5),
        'article' => getLatestArticles(5),
        default => getPublishedNewsItems($db, 5),
    };
    if (in_array($item['publication_type'] ?? '', ['newsletter', 'article'], true)) {
        $relatedItems = array_map(static fn(array $row): array => $row + [
            'publication_type' => $item['publication_type'],
            'published_at' => strtotime($row['created_at']),
        ], $relatedItems);
    }
    $related = array_slice(array_values(array_filter(
        $relatedItems,
        static fn(array $row): bool => publishedNewsUrl($row) !== publishedNewsUrl($item)
    )), 0, 4);
}

include __DIR__ . '/includes/header.php';
?>

<!-- Page Header -->
<header class="public-page-heading public-news-detail-heading">
    <div class="container">
        <div class="breadcrumb">
            <a href="<?= BASE_URL ?>/">หน้าแรก</a><span aria-hidden="true">/</span>
            <?php if ($table === 'articles'): ?>
                <a href="<?= BASE_URL ?>/learning_promotion.php">จัดและส่งเสริมการเรียนรู้</a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/news.php">ข่าวประชาสัมพันธ์</a>
            <?php endif; ?>
            <span aria-hidden="true">/</span><span><?= e($legacyNewsDetail ? 'รายละเอียด' : $typeName) ?></span>
        </div>
    </div>
</header>

<!-- Content -->
<main class="page-content news-detail-modern">
    <div class="container">
        <article class="content-wrapper news-article-shell">
            <!-- Meta -->
            <div class="meta">
                <?php if (isset($item['category_name']) && $item['category_name']): ?>
                <span class="badge"><?= e($item['category_name']) ?></span>
                <?php endif; ?>
                <?php if (!empty($item['published_at'])): ?>
                    <time datetime="<?= e(gmdate(DATE_ATOM, (int)$item['published_at'])) ?>"><i data-lucide="calendar" style="width:14px;height:14px" aria-hidden="true"></i> <?= e($legacyNewsDetail ? thaiDate($item['created_at']) : publishedNewsDate($item)) ?></time>
                <?php endif; ?>
                <?php if ($fromFacebook): ?>
                    <span>ที่มา Facebook</span>
                <?php else: ?>
                    <span><i data-lucide="eye" style="width:14px;height:14px" aria-hidden="true"></i> <?= number_format((int)$item['views'] + 1) ?> ครั้ง</span>
                <?php endif; ?>
            </div>
            
            <!-- Title -->
            <h1 class="news-article-title"><?= e($item['title']) ?></h1>
            <?php if (!empty($item['excerpt'])): ?>
            <p class="news-article-excerpt"><?= e($item['excerpt']) ?></p>
            <?php endif; ?>
            
            <!-- Featured Image -->
            <?php if ($imageUrl !== ''): ?>
            <div class="featured-image">
                <img src="<?= e($imageUrl) ?>" alt="<?= e($item['title']) ?>"<?= publishedNewsUsesFacebookImage($item) ? ' data-facebook-image referrerpolicy="no-referrer"' : '' ?>>
            </div>
            <?php endif; ?>
            
            <!-- Content Body -->
            <?php if (!$fromFacebook): ?>
                <div class="content-body rich-content"><?= sanitizeRichContent($item['content']) ?></div>
            <?php elseif ($originalUrl !== ''): ?>
                <p class="content-body">
                    <a class="read-more" href="<?= e($originalUrl) ?>" target="_blank" rel="noopener noreferrer">
                        อ่านโพสต์ต้นฉบับบน Facebook <i data-lucide="arrow-up-right" aria-hidden="true"></i>
                    </a>
                </p>
            <?php endif; ?>
            
            <!-- Share -->
            <div class="share-actions" aria-label="เครื่องมือแชร์เนื้อหา">
                <span class="share-actions-label">แชร์:</span>
                <a href="<?= e($facebookShareUrl) ?>" target="_blank" rel="noopener noreferrer" aria-label="แชร์ไปยัง Facebook" class="share-chip share-chip-facebook" data-share-external="true">
                    <?= renderSocialIcon('facebook', 16) ?>
                    <span>Facebook</span>
                </a>
                <a href="<?= e($lineShareUrl) ?>" target="_blank" rel="noopener noreferrer" aria-label="แชร์ไปยัง LINE" class="share-chip share-chip-line" data-share-external="true">
                    <i data-lucide="message-circle" style="width:16px;height:16px"></i>
                    <span>LINE</span>
                </a>
                <button type="button" class="share-chip share-chip-native" data-native-share="true" data-share-url="<?= e($shareUrl) ?>" data-share-title="<?= e($item['title']) ?>" data-share-text="<?= e('อ่านต่อ: ' . $item['title']) ?>">
                    <i data-lucide="share-2" style="width:16px;height:16px"></i>
                    <span>แชร์ทั่วไป</span>
                </button>
                <button type="button" class="share-chip share-chip-copy" data-copy-url="<?= e($shareUrl) ?>">
                    <i data-lucide="copy" style="width:16px;height:16px" aria-hidden="true"></i>
                    <span>คัดลอกลิงก์</span>
                </button>
                <button type="button" class="share-chip" data-print-page>
                    <i data-lucide="printer" style="width:16px;height:16px" aria-hidden="true"></i>
                    <span>พิมพ์หน้านี้</span>
                </button>
            </div>
            <div style="margin-top:20px;">
                <a href="<?= BASE_URL ?>/<?= $table === 'articles' ? 'learning_promotion.php' : 'news.php' ?>" class="site-action site-action-secondary">
                    <i data-lucide="arrow-left" aria-hidden="true"></i>
                    <span><?= $table === 'articles' ? 'กลับหน้าจัดและส่งเสริมการเรียนรู้' : 'กลับหน้ารวมข่าวประชาสัมพันธ์' ?></span>
                </a>
            </div>
        </article>
        
        <!-- Related -->
        <?php if (!empty($related)): ?>
        <div style="margin-top:60px;">
            <div class="section-title">
                <h2>เนื้อหาที่เกี่ยวข้อง</h2>
            </div>
            <div class="news-grid">
                <?php foreach ($related as $rel): ?>
                <?php $relatedImage = publishedNewsImageUrl($rel); ?>
                <div class="news-card">
                    <div class="card-image">
                        <a <?= publishedNewsLinkAttributes($rel) ?> class="news-image-link" aria-label="อ่านข่าว <?= e($rel['title']) ?>">
                        <?php if ($relatedImage !== ''): ?>
                        <img src="<?= e($relatedImage) ?>" alt="<?= e($rel['title']) ?>" loading="lazy"<?= publishedNewsUsesFacebookImage($rel) ? ' data-facebook-image referrerpolicy="no-referrer"' : '' ?>>
                        <?php else: ?>
                        <div class="placeholder-img"><i data-lucide="image" style="width:48px;height:48px"></i></div>
                        <?php endif; ?>
                        <span><i data-lucide="book-open" style="width:16px;height:16px"></i> อ่านข่าว</span>
                        </a>
                        <?php if (!empty($rel['category_name'])): ?>
                        <span class="card-badge"><?= e($rel['category_name']) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="card-body">
                        <div class="card-date"><i data-lucide="calendar" style="width:14px;height:14px"></i> <?= e(publishedNewsDate($rel)) ?></div>
                        <h3 class="card-title"><?= e($rel['title']) ?></h3>
                    </div>
                    <div class="card-footer">
                        <span></span>
                        <a <?= publishedNewsLinkAttributes($rel) ?> class="read-more">อ่านต่อ <i data-lucide="arrow-right" style="width:14px;height:14px"></i></a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
