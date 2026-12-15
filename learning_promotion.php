<?php
/**
 * หน้าจัดและส่งเสริมการเรียนรู้
 */
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'จัดและส่งเสริมการเรียนรู้';
$pageDescription = 'ข้อมูลด้านการจัดและส่งเสริมการเรียนรู้ กิจกรรม ข่าวสาร และบทความที่เกี่ยวข้อง';
$latestNews = getLatestNews(3);
$latestArticles = getLatestArticles(3);

include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div class="container">
        <h1>จัดและส่งเสริมการเรียนรู้</h1>
        <div class="breadcrumb">
            <a href="<?= BASE_URL ?>/">หน้าแรก</a> / จัดและส่งเสริมการเรียนรู้
        </div>
    </div>
</div>

<section class="about-section">
    <div class="container">
        <div class="about-content">
            <div class="about-text fade-in-left">
                <h2>แนวทางการส่งเสริมการเรียนรู้</h2>
                <p>หน้านี้รวบรวมข้อมูลด้านการจัดการเรียนรู้ การศึกษาต่อเนื่อง และการส่งเสริมการเรียนรู้ตลอดชีวิต เพื่อให้ประชาชนและผู้เกี่ยวข้องเข้าถึงข้อมูลได้สะดวกมากขึ้น</p>
                <p>สามารถใช้หน้านี้เป็นจุดเริ่มต้นสำหรับติดตามกิจกรรม ข่าวประกาศ และบทความที่เกี่ยวข้องกับการจัดและส่งเสริมการเรียนรู้ของหน่วยงาน</p>
                <ul style="padding-left:20px; margin-top:8px;">
                    <li style="list-style:disc; margin-bottom:6px; color:var(--text-secondary);">ติดตามข่าวและกิจกรรมด้านการเรียนรู้</li>
                    <li style="list-style:disc; margin-bottom:6px; color:var(--text-secondary);">เข้าถึงบทความและองค์ความรู้เพื่อพัฒนาศักยภาพผู้เรียน</li>
                    <li style="list-style:disc; margin-bottom:6px; color:var(--text-secondary);">เชื่อมต่อกับระบบสารสนเทศและเอกสารประกอบที่เกี่ยวข้อง</li>
                </ul>
            </div>
            <div class="about-image fade-in-right">
                <div class="placeholder-img" style="height:340px; border-radius:var(--radius-lg);">
                    <i data-lucide="graduation-cap" style="width:82px;height:82px"></i>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="news-section section-padding">
    <div class="container">
        <div class="section-title fade-in">
            <h2>ข่าวและกิจกรรมที่เกี่ยวข้อง</h2>
            <p>ข่าวประชาสัมพันธ์ล่าสุดที่ใช้ติดตามงานด้านการจัดและส่งเสริมการเรียนรู้</p>
        </div>

        <?php if (!empty($latestNews)): ?>
        <div class="news-grid">
            <?php foreach ($latestNews as $news): ?>
            <div class="news-card fade-in">
                <div class="card-image">
                    <?php if ($news['image']): ?>
                    <img src="<?= BASE_URL ?>/<?= e($news['image']) ?>" alt="<?= e($news['title']) ?>" loading="lazy">
                    <?php else: ?>
                    <div class="placeholder-img"><i data-lucide="newspaper" style="width:42px;height:42px"></i></div>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <div class="card-date">
                        <i data-lucide="calendar" style="width:14px;height:14px"></i>
                        <?= thaiDateShort($news['created_at']) ?>
                    </div>
                    <h3 class="card-title"><?= e($news['title']) ?></h3>
                    <p class="card-excerpt"><?= e($news['excerpt'] ?: truncateText($news['content'], 100)) ?></p>
                </div>
                <div class="card-footer">
                    <span class="card-date"><i data-lucide="eye" style="width:14px;height:14px"></i> <?= number_format((int)$news['views']) ?></span>
                    <a href="<?= BASE_URL ?>/news_detail.php?id=<?= $news['id'] ?>" class="read-more">อ่านต่อ <i data-lucide="arrow-right" style="width:14px;height:14px"></i></a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="population-empty fade-in">
            <i data-lucide="calendar-range" style="width:54px;height:54px"></i>
            <h4>ยังไม่มีข่าวกิจกรรม</h4>
            <p>เมื่อมีการเผยแพร่ข่าวสารด้านการเรียนรู้ รายการจะมาแสดงในส่วนนี้อัตโนมัติ</p>
        </div>
        <?php endif; ?>
    </div>
</section>

<section class="articles-section section-padding" style="background:#fff;">
    <div class="container">
        <div class="section-title fade-in">
            <h2>บทความและองค์ความรู้</h2>
            <p>บทความที่ช่วยสนับสนุนการจัดการเรียนรู้และการพัฒนาศักยภาพผู้เรียน</p>
        </div>

        <?php if (!empty($latestArticles)): ?>
        <div class="articles-grid">
            <?php foreach ($latestArticles as $article): ?>
            <a href="<?= BASE_URL ?>/news_detail.php?id=<?= $article['id'] ?>&type=article" class="article-card fade-in">
                <div class="card-image">
                    <?php if ($article['image']): ?>
                    <img src="<?= BASE_URL ?>/<?= e($article['image']) ?>" alt="<?= e($article['title']) ?>" loading="lazy">
                    <?php else: ?>
                    <div class="placeholder-img"><i data-lucide="book-open" style="width:38px;height:38px"></i></div>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <h3 class="card-title" style="font-size:1rem; font-weight:600; margin-bottom:8px;"><?= e($article['title']) ?></h3>
                    <p class="card-excerpt" style="font-size:0.9rem; color:var(--text-secondary);"><?= e($article['excerpt'] ?: truncateText($article['content'], 90)) ?></p>
                    <div class="card-date" style="margin-top:10px;">
                        <i data-lucide="calendar" style="width:13px;height:13px"></i>
                        <?= thaiDateShort($article['created_at']) ?>
                    </div>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="population-empty fade-in">
            <i data-lucide="book-open-check" style="width:54px;height:54px"></i>
            <h4>ยังไม่มีบทความที่เผยแพร่</h4>
            <p>เมื่อมีบทความใหม่ รายการจะมาแสดงที่หน้านี้ให้อัตโนมัติ</p>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
