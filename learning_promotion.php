<?php
/**
 * หน้าจัดและส่งเสริมการเรียนรู้
 */
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'จัดและส่งเสริมการเรียนรู้';
$pageDescription = 'ภารกิจ 3 รูปแบบการจัดการเรียนรู้ของ สกร.ระดับอำเภอเสนา ได้แก่ การเรียนรู้ตลอดชีวิต การเรียนรู้เพื่อการพัฒนาตนเอง และการเรียนรู้เพื่อคุณวุฒิตามระดับ';
$pageCanonical = absoluteUrl(BASE_URL . '/learning_promotion.php');
$db = getDB();
$latestNews = getPublishedNewsItems($db, 3, 0);
$latestArticles = getLatestArticles(3);
$lifelongCount = getOperationReportCount('lifelong', true);
$selfDevCount = getOperationReportCount('self_development', true);
$qualCount = getOperationReportCount('qualification', true);

include __DIR__ . '/includes/header.php';
?>

<header class="public-page-heading">
    <div class="container">
        <nav class="breadcrumb" aria-label="เส้นทางนำทาง">
            <a href="<?= BASE_URL ?>/">หน้าแรก</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">จัดและส่งเสริมการเรียนรู้</span>
        </nav>
        <h1>จัดและส่งเสริมการเรียนรู้</h1>
        <p><?= e($pageDescription) ?></p>
    </div>
</header>

<main>
<section class="container gov-page-body">
    <h2 class="sr-only">ภารกิจหลัก 3 ด้านของกรมส่งเสริมการเรียนรู้</h2>
    <div class="mission-hub-grid" aria-label="ภารกิจ 3 รูปแบบของกรมส่งเสริมการเรียนรู้">
        <a href="<?= BASE_URL ?>/lifelong_learning.php" class="mission-hub-card is-teal">
            <span class="mission-hub-icon"><i data-lucide="infinity" style="width:22px;height:22px" aria-hidden="true"></i></span>
            <h3>การเรียนรู้ตลอดชีวิต</h3>
            <p>ส่งเสริมการอ่าน ห้องสมุดประชาชนเฉลิมราชกุมารี ศูนย์การเรียนรู้ชุมชน และกิจกรรมเรียนรู้ทุกช่วงวัย</p>
            <div class="mission-hub-foot">
                <span>รายงานผล <?= number_format($lifelongCount) ?> รายการ</span>
                <i data-lucide="arrow-right" style="width:16px;height:16px" aria-hidden="true"></i>
            </div>
        </a>
        <a href="<?= BASE_URL ?>/self_development.php" class="mission-hub-card is-emerald">
            <span class="mission-hub-icon"><i data-lucide="sparkles" style="width:22px;height:22px" aria-hidden="true"></i></span>
            <h3>การเรียนรู้เพื่อการพัฒนาตนเอง</h3>
            <p>หลักสูตรฝึกอาชีพ การศึกษาต่อเนื่อง ทักษะชีวิต ทักษะดิจิทัล และเศรษฐกิจพอเพียงสำหรับประชาชน</p>
            <div class="mission-hub-foot">
                <span>รายงานผล <?= number_format($selfDevCount) ?> รายการ</span>
                <i data-lucide="arrow-right" style="width:16px;height:16px" aria-hidden="true"></i>
            </div>
        </a>
        <a href="<?= BASE_URL ?>/qualification_learning.php" class="mission-hub-card is-amber">
            <span class="mission-hub-icon"><i data-lucide="graduation-cap" style="width:22px;height:22px" aria-hidden="true"></i></span>
            <h3>การเรียนรู้เพื่อคุณวุฒิตามระดับ</h3>
            <p>การจัดการศึกษานอกระบบระดับการศึกษาขั้นพื้นฐาน ประถม ม.ต้น ม.ปลาย และการเทียบโอน/สอบเทียบ</p>
            <div class="mission-hub-foot">
                <span>รายงานผล <?= number_format($qualCount) ?> รายการ</span>
                <i data-lucide="arrow-right" style="width:16px;height:16px" aria-hidden="true"></i>
            </div>
        </a>
    </div>

    <div class="sena-pill-bar" style="margin-top:0;">
        <a href="<?= BASE_URL ?>/calendar.php" class="sena-pill">
            <i data-lucide="calendar-days" aria-hidden="true"></i>
            <span>ปฏิทินกิจกรรมการเรียนรู้</span>
        </a>
        <a href="<?= BASE_URL ?>/subdistricts.php" class="sena-pill">
            <i data-lucide="map-pinned" aria-hidden="true"></i>
            <span>สมัครเรียนที่ ศกร. 17 ตำบล</span>
        </a>
        <a href="<?= BASE_URL ?>/downloads.php" class="sena-pill">
            <i data-lucide="book-open" aria-hidden="true"></i>
            <span>คู่มือหลักสูตรและเอกสาร สกร.</span>
        </a>
    </div>
</section>

<section class="news-section section-padding">
    <div class="container">
        <div class="section-title">
            <h2>ข่าวและกิจกรรมที่เกี่ยวข้อง</h2>
            <p>ข่าวประชาสัมพันธ์ล่าสุดที่ใช้ติดตามงานด้านการจัดและส่งเสริมการเรียนรู้</p>
        </div>

        <?php if (!empty($latestNews)): ?>
        <div class="news-grid public-news-grid">
            <?php foreach ($latestNews as $news):
                $newsImage = publishedNewsImageUrl($news);
                $fromFb = !empty($news['external_url']);
                $newsDate = !empty($news['published_at']) ? publishedNewsDate($news) : thaiDateShort((string)($news['created_at'] ?? ''));
            ?>
            <article class="news-card public-news-card">
                <a class="public-news-card-link" <?= publishedNewsLinkAttributes($news) ?>>
                    <div class="card-image<?= $newsImage === '' ? ' is-fallback' : ($fromFb ? ' is-poster' : '') ?>">
                        <?php if ($newsImage !== ''): ?>
                        <img src="<?= e($newsImage) ?>" alt="" loading="lazy" decoding="async"<?= publishedNewsUsesFacebookImage($news) ? ' data-facebook-image referrerpolicy="no-referrer"' : '' ?>>
                        <?php else: ?>
                        <div class="placeholder-img"><i data-lucide="newspaper" style="width:42px;height:42px" aria-hidden="true"></i></div>
                        <?php endif; ?>
                    </div>
                    <div class="card-body">
                        <div class="card-date">
                            <i data-lucide="calendar" style="width:14px;height:14px" aria-hidden="true"></i>
                            <?= e($newsDate) ?>
                        </div>
                        <h3 class="card-title"><?= e($news['title']) ?></h3>
                        <?php $newsExcerpt = (string)($news['excerpt'] ?: truncateText((string)($news['content'] ?? ''), 100)); ?>
                        <?php if ($newsExcerpt !== ''): ?>
                        <p class="card-excerpt"><?= e($newsExcerpt) ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="card-footer">
                        <?php if ($fromFb): ?>
                        <span class="read-more">อ่านบน Facebook <i data-lucide="arrow-up-right" style="width:14px;height:14px" aria-hidden="true"></i></span>
                        <?php else: ?>
                        <span class="card-date"><i data-lucide="eye" style="width:14px;height:14px" aria-hidden="true"></i> <?= number_format((int)($news['views'] ?? 0)) ?></span>
                        <span class="read-more">อ่านต่อ <i data-lucide="arrow-right" style="width:14px;height:14px" aria-hidden="true"></i></span>
                        <?php endif; ?>
                    </div>
                </a>
            </article>
            <?php endforeach; ?>
        </div>
        <div style="margin-top:24px;text-align:center;">
            <a href="<?= BASE_URL ?>/news.php" class="site-action site-action-secondary">
                <span>ดูข่าวประชาสัมพันธ์ทั้งหมด</span>
                <i data-lucide="arrow-right" aria-hidden="true"></i>
            </a>
        </div>
        <?php else: ?>
        <div class="population-empty">
            <i data-lucide="calendar-range" style="width:54px;height:54px" aria-hidden="true"></i>
            <h3>ยังไม่มีข่าวกิจกรรม</h3>
            <p>เมื่อมีการเผยแพร่ข่าวสารด้านการเรียนรู้ รายการจะมาแสดงในส่วนนี้อัตโนมัติ</p>
        </div>
        <?php endif; ?>
    </div>
</section>

<section class="articles-section section-padding" style="background:#fff;">
    <div class="container">
        <div class="section-title">
            <h2>บทความและองค์ความรู้</h2>
            <p>บทความที่ช่วยสนับสนุนการจัดการเรียนรู้และการพัฒนาศักยภาพผู้เรียน</p>
        </div>

        <?php if (!empty($latestArticles)): ?>
        <div class="articles-grid">
            <?php foreach ($latestArticles as $article):
                $artImg = !empty($article['image']) ? normalizeRichContentUrl((string)$article['image']) : '';
            ?>
            <a href="<?= BASE_URL ?>/news_detail.php?id=<?= (int)$article['id'] ?>&type=article" class="article-card">
                <div class="card-image">
                    <?php if ($artImg !== ''): ?>
                    <img src="<?= e($artImg) ?>" alt="<?= e($article['title']) ?>" loading="lazy" decoding="async">
                    <?php else: ?>
                    <div class="placeholder-img"><i data-lucide="book-open" style="width:38px;height:38px" aria-hidden="true"></i></div>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <h3 class="card-title" style="font-size:1rem; font-weight:600; margin-bottom:8px;"><?= e($article['title']) ?></h3>
                    <p class="card-excerpt" style="font-size:0.9rem; color:var(--text-secondary);"><?= e($article['excerpt'] ?: truncateText((string)$article['content'], 90)) ?></p>
                    <div class="card-date" style="margin-top:10px;">
                        <i data-lucide="calendar" style="width:13px;height:13px" aria-hidden="true"></i>
                        <?= e(thaiDateShort((string)$article['created_at'])) ?>
                    </div>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="population-empty">
            <i data-lucide="book-open-check" style="width:54px;height:54px" aria-hidden="true"></i>
            <h3>ยังไม่มีบทความที่เผยแพร่</h3>
            <p>เมื่อมีบทความใหม่ รายการจะมาแสดงที่หน้านี้ให้อัตโนมัติ</p>
        </div>
        <?php endif; ?>
    </div>
</section>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
