<?php

/**
 * หน้าแรก - สกร.อำเภอเสนา
 */
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/smart_renderer.php';

// Track visitor
if (empty($smartPreviewHome)) trackVisitor();
$db = getDB();
$queueFacebookNewsRefresh = empty($smartPreviewHome) && facebookNewsRefreshDue(getPublicFacebookNewsState($db), false);

// Fetch data
$banners = getActiveBanners();
$quickLinks = getQuickLinks();
$newsCategories = getCategoriesByType('news');
$sidebarMenus = getMenus('sidebar');
$sidebarExecutives = getSidebarExecutives();
$cmsHomePage = $smartPreviewHome['page'] ?? cmsGetPageBySlug($db, 'home', true);
$smartHome = $smartPreviewHome ?? ($cmsHomePage ? smartRelease($db,$cmsHomePage) : null);
$smartStyles = $smartHome !== null;
if (!empty($smartHome['document']['theme']['seoTitle'])) $pageTitle = $smartHome['document']['theme']['seoTitle'];
if (!empty($smartHome['document']['theme']['description'])) $pageDescription = truncateText($smartHome['document']['theme']['description'],155);
$cmsHomeSections = $cmsHomePage && !$smartHome ? cmsGetSectionsByPageId($db, (int)$cmsHomePage['id'], false) : [];
$useCmsHomeSections = $cmsHomePage && ($smartHome || !empty($cmsHomeSections));
$homepageSections = $useCmsHomeSections ? [] : getHomepageSections();
$latestNews = $useCmsHomeSections ? [] : getLatestNews(homeNewsTemplateUsesOptions(publishedHomeNewsTemplate()) ? publishedHomeNewsOptions()['limit'] : 6);
$downloads = $useCmsHomeSections ? [] : getDownloads(8);
$docCategories = $useCmsHomeSections ? [] : getDocCategories();

include __DIR__ . '/includes/header.php';

if (!empty($smartHome['document']['regions']) || !empty($smartCanvas)) {
    smartSidebarContext($sidebarMenus,$sidebarExecutives,$newsCategories,$quickLinks,$settings);
    if (!empty($smartCanvas)) $smartHome['document'] = smartSidebarHydrate($smartHome['document']);
}
$managedSidebars = !empty($smartHome['document']['regions']);
?>

<?php if ($banners): ?>
<div class="home-banner-wrap container" id="hero">
    <section class="hero home-banner" aria-label="แบนเนอร์ประชาสัมพันธ์">
    <?php
    $sliderMode = strtolower(trim((string)($settings['banner_slider_mode'] ?? 'auto')));
    if (!in_array($sliderMode, ['auto', 'manual'], true)) {
        $sliderMode = 'auto';
    }
    $slideDuration = max(2, min(20, (int)($settings['banner_slide_duration'] ?? 5)));
    $bannerOpacity = max(0, min(100, (int)($settings['banner_opacity'] ?? 85))) / 100;
    ?>
    <div class="hero-slider hero-slider-<?= e($sliderMode) ?>" data-slider-mode="<?= e($sliderMode) ?>" data-slide-duration="<?= $slideDuration ?>" data-autoplay="<?= $sliderMode === 'auto' ? 'true' : 'false' ?>">
        <?php foreach ($banners as $i => $banner): ?>
            <?php
            $bannerTitle = trim((string)$banner['title']);
            $bannerSubtitle = trim((string)$banner['subtitle']);
            $bannerLink = trim((string)$banner['link']);
            $bannerScheme = strtolower((string)parse_url($bannerLink, PHP_URL_SCHEME));
            if (!in_array($bannerScheme, ['', 'http', 'https', 'mailto', 'tel', 'sms'], true)) {
                $bannerLink = '';
            }
            $bannerAlt = $bannerTitle === '' ? 'ภาพประชาสัมพันธ์จาก' . $siteName . ' ภาพที่ ' . ($i + 1) : '';
            ?>
            <div class="hero-slide <?= $i === 0 ? 'active' : '' ?>" aria-hidden="<?= $i === 0 ? 'false' : 'true' ?>" <?= $i === 0 ? '' : 'inert' ?>>
                <?php if ($banner['image']): ?>
                    <img src="<?= BASE_URL ?>/<?= e($banner['image']) ?>" alt="<?= e($bannerAlt) ?>" class="hero-slide-bg" decoding="async" <?= $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?>>
                <?php endif; ?>
                <?php if ($bannerOpacity > 0): ?>
                    <div class="hero-overlay" aria-hidden="true" style="opacity:<?= $bannerOpacity ?>"></div>
                <?php endif; ?>
                <?php if ($bannerTitle !== '' || $bannerSubtitle !== '' || $bannerLink !== ''): ?>
                    <div class="home-banner-caption">
                        <div>
                            <?php if ($bannerTitle !== ''): ?><h2><?= e($bannerTitle) ?></h2><?php endif; ?>
                            <?php if ($bannerSubtitle !== ''): ?><p><?= e($bannerSubtitle) ?></p><?php endif; ?>
                        </div>
                        <?php if ($bannerLink !== ''): ?>
                            <a href="<?= e($bannerLink) ?>">ดูรายละเอียด <i data-lucide="arrow-up-right" aria-hidden="true"></i></a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
    <?php if (count($banners) > 1): ?>
        <div class="home-banner-toolbar">
            <button type="button" class="hero-arrow-prev" aria-label="สไลด์ก่อนหน้า"><i data-lucide="chevron-left" aria-hidden="true"></i></button>
            <span class="home-banner-count" data-slide-count>1 / <?= count($banners) ?></span>
            <button type="button" class="hero-arrow-next" aria-label="สไลด์ถัดไป"><i data-lucide="chevron-right" aria-hidden="true"></i></button>
            <?php if ($sliderMode === 'auto'): ?>
                <button type="button" class="hero-playback" aria-label="เล่นสไลด์อัตโนมัติ" aria-pressed="false"><i data-lucide="play" aria-hidden="true"></i><i data-lucide="pause" aria-hidden="true"></i></button>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    </section>
</div>
<?php endif; ?>

<!-- ════════ Citizen & Teacher Dual Gateway ════════ -->
<section class="citizen-services-wrap container" aria-label="บริการด่วนสำหรับประชาชนและนักศึกษา">
    <div class="citizen-services-strip">
        <div class="citizen-services-head">
            <span class="citizen-services-kicker"><i data-lucide="landmark" style="width:14px;height:14px" aria-hidden="true"></i> บริการด่วนสำหรับประชาชนและนักศึกษา</span>
            <a href="<?= BASE_URL ?>/search.php" class="citizen-search-pill"><i data-lucide="search" style="width:14px;height:14px" aria-hidden="true"></i> ค้นหาทั้งเว็บไซต์</a>
        </div>
        <div class="citizen-services-grid">
            <a href="<?= BASE_URL ?>/qualification_learning.php" class="citizen-tile tone-blue">
                <span class="citizen-tile-icon"><i data-lucide="graduation-cap" aria-hidden="true"></i></span>
                <span class="citizen-tile-copy"><strong>สมัครเรียน / คุณวุฒิ</strong><small>ประถม · ม.ต้น · ม.ปลาย</small></span>
            </a>
            <a href="<?= BASE_URL ?>/services.php" class="citizen-tile tone-emerald">
                <span class="citizen-tile-icon"><i data-lucide="clipboard-check" aria-hidden="true"></i></span>
                <span class="citizen-tile-copy"><strong>ศูนย์บริการประชาชน</strong><small>ยื่นคำร้อง · ติดตามสถานะ</small></span>
            </a>
            <a href="<?= BASE_URL ?>/services.php?type=complaint#service-submit" class="citizen-tile tone-rose">
                <span class="citizen-tile-icon"><i data-lucide="shield-alert" aria-hidden="true"></i></span>
                <span class="citizen-tile-copy"><strong>แจ้งเบาะแส / ร้องเรียน</strong><small>ป้องกันการทุจริต (ITA)</small></span>
            </a>
            <a href="<?= BASE_URL ?>/ita.php" class="citizen-tile tone-indigo">
                <span class="citizen-tile-icon"><i data-lucide="file-check-2" aria-hidden="true"></i></span>
                <span class="citizen-tile-copy"><strong>ศูนย์ข้อมูล ITA / OIT</strong><small>เปิดเผยข้อมูลสาธารณะ</small></span>
            </a>
            <a href="<?= BASE_URL ?>/subdistricts.php" class="citizen-tile tone-amber">
                <span class="citizen-tile-icon"><i data-lucide="map-pinned" aria-hidden="true"></i></span>
                <span class="citizen-tile-copy"><strong>ศกร.ระดับตำบล</strong><small>ครบทั้ง 17 ตำบล อ.เสนา</small></span>
            </a>
            <a href="<?= BASE_URL ?>/downloads.php" class="citizen-tile tone-slate">
                <span class="citizen-tile-icon"><i data-lucide="folder-down" aria-hidden="true"></i></span>
                <span class="citizen-tile-copy"><strong>คลังเอกสาร / คู่มือ</strong><small>แบบฟอร์มและประกาศ</small></span>
            </a>
        </div>
    </div>
</section>

<!-- ════════ SENA Digital Hub One-Stop Gateway ════════ -->
<section class="hub-gateway-wrap container" aria-label="ทางลัดเข้าสู่ศูนย์รวมบริการดิจิทัลสำหรับครูและบุคลากร">
    <div class="hub-gateway-bar">
        <div class="hub-gateway-main">
            <span class="hub-gateway-icon" aria-hidden="true"><i data-lucide="layout-grid"></i></span>
            <div class="hub-gateway-copy">
                <span class="hub-gateway-kicker">SENA DIGITAL HUB · ONE-STOP PORTAL</span>
                <h2>ศูนย์รวมบริการดิจิทัลสำหรับครูและบุคลากร</h2>
                <p>รวมทุกระบบงานทั้ง 6 หมวดภารกิจไว้หน้าเดียว ค้นหาด้วยคำคุ้นเคยเจอใน 5 วินาที พร้อมปักหมุดงานด่วน รายการโปรด และคู่มือย่อ 1 นาที</p>
            </div>
        </div>
        <div class="hub-gateway-actions">
            <div class="hub-gateway-chips">
                <a href="<?= BASE_URL ?>/hub/?category=student">การศึกษา / ITW51</a>
                <a href="<?= BASE_URL ?>/hub/?category=staff">ใบลา / E-Office / WFH</a>
                <a href="<?= BASE_URL ?>/hub/?category=reports">SAR / กผ-04 / งบฯ</a>
                <a href="<?= BASE_URL ?>/hub/?category=forms">แบบฟอร์ม / เครื่องมือ</a>
                <a href="<?= BASE_URL ?>/hub/?view=favorites">รายการโปรด</a>
            </div>
            <a href="<?= BASE_URL ?>/hub/" class="hub-gateway-btn">
                <span>เปิดศูนย์บริการครู</span>
                <i data-lucide="arrow-right" aria-hidden="true"></i>
            </a>
        </div>
    </div>
</section>

<!-- 3-Column Homepage Layout -->
<div class="homepage-layout">

    <!-- ════════ Left Sidebar ════════ -->
    <aside class="sidebar-left" id="sidebarLeft" <?= !empty($smartCanvas) ? 'data-smart-canvas-region="left"' : '' ?>>
        <?php if ($managedSidebars): ?>
            <?= smartRender($db,$cmsHomePage,$smartHome['document'],$smartHome['legacy'],editing:!empty($smartCanvas),frozen:$smartHome['frozen'] ?? false,region:'left') ?>
        <?php else: ?>
        <div class="sidebar-card">
            <h2 class="sidebar-card-header" id="home-navigation-heading">
                <i data-lucide="menu" aria-hidden="true"></i>
                เมนูนำทาง
            </h2>
            <nav class="sidebar-nav" aria-labelledby="home-navigation-heading">
                <?php
                $renderSidebarMenu = function ($menus, $depth = 0) use (&$renderSidebarMenu, $currentPage, $currentUrl) {
                    foreach ($menus as $menu) {
                        if ($menu['type'] === 'dropdown' && !empty($menu['children'])) {
                ?>
                            <div class="sidebar-nav-group">
                                <div class="sidebar-nav-group-label"><?= e($menu['title']) ?></div>
                <?php
                            $renderSidebarMenu($menu['children'], $depth + 1);
                ?>
                            </div>
                <?php
                        } else {
                            $menuUrl = resolveUrl($menu['url']);
                            $isActive = false;
                            if ($menu['url'] === '/') {
                                $isActive = ($currentPage === 'index' && empty($_GET['type']));
                            } elseif (!isExternalUrl($menu['url'])) {
                                $isActive = ($currentUrl === $menuUrl || (strlen($menu['url']) > 1 && strpos($currentUrl, $menu['url']) !== false));
                            }
                            $iconName = !empty($menu['icon']) ? $menu['icon'] : 'chevron-right';
                ?>
                            <a href="<?= e($menuUrl) ?>" target="<?= e($menu['target']) ?>"<?= $menu['target'] === '_blank' ? ' rel="noopener noreferrer"' : '' ?><?= $isActive ? ' aria-current="page"' : '' ?> class="sidebar-nav-item <?= $isActive ? 'active' : '' ?>" style="--menu-depth:<?= (int)$depth ?>;">
                                <span class="sidebar-nav-icon" aria-hidden="true">
                                    <i data-lucide="<?= e($iconName) ?>"></i>
                                </span>
                                <span class="sidebar-nav-text"><?= e($menu['title']) ?></span>
                            </a>
                <?php
                        }
                    }
                };
                $renderSidebarMenu($sidebarMenus);
                ?>
            </nav>
        </div>
        <?php endif; ?>
    </aside>

    <!-- ════════ Main Content ════════ -->
    <main class="homepage-main" id="homepageMain">
        <h1 class="sr-only"><?= e($siteName) ?></h1>

        <?php if ($useCmsHomeSections): ?>
            <div class="cms-home-main cms-public-page" <?= !empty($smartPreviewHome) ? 'data-smart-canvas-output' : '' ?> style="--cms-accent:<?= e($cmsHomePage['accent_color']) ?>;--cms-card-radius:<?= (int)$cmsHomePage['card_radius'] ?>px;">
                <?= $smartHome ? smartRender($db,$cmsHomePage,$smartHome['document'],$smartHome['legacy'],editing:!empty($smartCanvas),frozen:$smartHome['frozen'] ?? false) : cmsRenderSectionsHtml($cmsHomePage, $cmsHomeSections, false) ?>
            </div>
        <?php else: ?>
        <?php foreach ($homepageSections as $homepageSection): ?>
            <?php
            $sectionType = normalizeHomepageSectionType($homepageSection['section_type'] ?? '');
            $presetKey = (string)($homepageSection['preset_key'] ?? '');
            $sectionTitle = trim((string)($homepageSection['title'] ?? ''));
            $sectionSubtitle = trim((string)($homepageSection['subtitle'] ?? ''));
            $sectionIcon = normalizeLucideIconName($homepageSection['icon'] ?? 'layout-template', 'layout-template');
            $sectionAccent = normalizeHexColor($homepageSection['accent_color'] ?? '#0d47a1', '#0d47a1');
            $sectionBg = normalizeHomepageBackgroundStyle($homepageSection['background_style'] ?? 'plain');
            $sectionPadding = normalizeHomepagePaddingSize($homepageSection['padding_size'] ?? 'normal');
            $sectionLayout = normalizeHomepageLayout($homepageSection['layout'] ?? 'default');
            $showSectionHeader = !empty($homepageSection['show_header']);
            ?>

            <?php if ($sectionType === 'preset' && $presetKey === 'news_ticker' && !empty($latestNews)): ?>
                <section class="news-ticker-section homepage-managed-section homepage-padding-<?= e($sectionPadding) ?>" style="--section-accent:<?= e($sectionAccent) ?>;padding:1px 0 0;">
                    <div class="container">
                        <div class="news-ticker-container sena-ticker fade-in" data-sena-ticker>
                            <div class="ticker-badge">
                                <i data-lucide="<?= e($sectionIcon) ?>" style="width:16px;height:16px"></i> <?= e($sectionTitle ?: 'ข่าวด่วน') ?>
                            </div>
                            <div class="ticker-content sena-ticker-viewport">
                                <div class="sena-ticker-track">
                                    <div class="sena-ticker-group">
                                        <?php foreach ($latestNews as $i => $news): ?>
                                            <a <?= publishedNewsLinkAttributes($news) ?> class="ticker-link"><?= e($news['title']) ?></a>
                                            <?= $i < count($latestNews) - 1 ? '<span class="ticker-separator" aria-hidden="true">•</span>' : '' ?>
                                        <?php endforeach; ?>
                                    </div>
                                    <div class="sena-ticker-group" aria-hidden="true">
                                        <?php foreach ($latestNews as $i => $news): ?>
                                            <a <?= publishedNewsLinkAttributes($news) ?> class="ticker-link" tabindex="-1"><?= e($news['title']) ?></a>
                                            <?= $i < count($latestNews) - 1 ? '<span class="ticker-separator">•</span>' : '' ?>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                            <button type="button" class="sena-ticker-toggle" data-ticker-toggle aria-pressed="false" aria-label="หยุดการเลื่อนข่าว" title="หยุด / เล่นข่าวแถบเลื่อน">
                                <i data-lucide="pause" style="width:14px;height:14px" aria-hidden="true"></i>
                                <i data-lucide="play" style="width:14px;height:14px" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                </section>
            <?php elseif ($sectionType === 'preset' && $presetKey === 'latest_news'): ?>
                <section class="news-section section-padding homepage-managed-section homepage-padding-<?= e($sectionPadding) ?> homepage-bg-<?= e($sectionBg) ?>" id="news" style="--section-accent:<?= e($sectionAccent) ?>;">
                    <div class="container">
                        <?php if ($showSectionHeader): ?>
                            <div class="section-title fade-in">
                                <h2><i data-lucide="<?= e($sectionIcon) ?>" style="width:32px;height:32px"></i> <?= e($sectionTitle ?: 'ข่าวประชาสัมพันธ์') ?></h2>
                                <?php if ($sectionSubtitle !== ''): ?><p><?= e($sectionSubtitle) ?></p><?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($homeNewsTemplate = publishedHomeNewsTemplate()): ?>
                            <?= renderHomeNewsTemplate($homeNewsTemplate, $latestNews) ?>
                        <?php else: ?>
                        <div class="news-featured-grid">
                            <?php if (!empty($latestNews)):
                                $featuredNews = $latestNews[0];
                                $featuredImage = publishedNewsImageUrl($featuredNews);
                                $otherNews = array_slice($latestNews, 1, 4);
                            ?>
                                <div class="news-featured-card fade-in">
                                    <a <?= publishedNewsLinkAttributes($featuredNews) ?>>
                                        <div class="card-image">
                                            <?php if ($featuredImage !== ''): ?>
                                                <img src="<?= e($featuredImage) ?>" alt="" loading="lazy" decoding="async" <?= publishedNewsUsesFacebookImage($featuredNews) ? 'data-facebook-image referrerpolicy="no-referrer"' : '' ?>>
                                            <?php else: ?>
                                                <div class="placeholder-img"><i data-lucide="image" style="width:48px;height:48px"></i></div>
                                            <?php endif; ?>
                                            <span class="card-badge">เรื่องเด่น</span>
                                        </div>
                                        <div class="card-overlay">
                                            <div class="card-date">
                                                <i data-lucide="calendar" style="width:14px;height:14px"></i> <?= e(publishedNewsDate($featuredNews)) ?>
                                                <?php if ($featuredNews['external_url']): ?><span class="news-source-label">Facebook <i data-lucide="arrow-up-right" aria-hidden="true"></i></span><?php endif; ?>
                                                <?php if ($featuredNews['is_pinned']): ?><span class="news-important-label">ข่าวสำคัญ</span><?php endif; ?>
                                            </div>
                                            <h3 class="card-title"><?= e($featuredNews['title']) ?></h3>
                                            <p class="card-excerpt"><?= e($featuredNews['excerpt'] ?: truncateText((string)$featuredNews['content'], 100)) ?></p>
                                        </div>
                                    </a>
                                </div>

                                <div class="news-list-cards">
                                    <?php foreach ($otherNews as $news): ?>
                                        <?php $imageUrl = publishedNewsImageUrl($news); ?>
                                        <a <?= publishedNewsLinkAttributes($news) ?> class="news-list-item fade-in">
                                            <div class="list-item-image">
                                                <?php if ($imageUrl !== ''): ?>
                                                    <img src="<?= e($imageUrl) ?>" alt="" loading="lazy" decoding="async" <?= publishedNewsUsesFacebookImage($news) ? 'data-facebook-image referrerpolicy="no-referrer"' : '' ?>>
                                                <?php else: ?>
                                                    <div class="placeholder-img"><i data-lucide="image" style="width:24px;height:24px"></i></div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="list-item-content">
                                                <h4 class="list-item-title"><?= e($news['title']) ?></h4>
                                                <div class="list-item-meta">
                                                    <span class="card-date"><i data-lucide="calendar" style="width:12px;height:12px"></i> <?= e(publishedNewsDate($news)) ?></span>
                                                    <?php if ($news['is_pinned']): ?><span class="news-important-label">ข่าวสำคัญ</span><?php endif; ?>
                                                    <?php if ($news['external_url']): ?>
                                                        <span class="news-source-label">Facebook <i data-lucide="arrow-up-right" aria-hidden="true"></i></span>
                                                    <?php else: ?>
                                                        <span class="card-views"><i data-lucide="eye" style="width:12px;height:12px"></i> <?= number_format((int)$news['views']) ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <?php if (empty($latestNews)): ?>
                            <div style="text-align:center; padding:40px; color:var(--text-muted);">
                                <i data-lucide="inbox" style="width:48px;height:48px;margin-bottom:16px;display:inline-block"></i>
                                <p>ยังไม่มีข่าวประกาศ</p>
                            </div>
                        <?php endif; ?>
                        <?php endif; ?>

                        <div class="see-all-btn fade-in">
                            <a href="<?= BASE_URL ?>/news.php">ดูข่าวทั้งหมด <i data-lucide="arrow-right" style="width:16px;height:16px"></i></a>
                        </div>
                    </div>
                </section>
                <?php
                require_once __DIR__ . '/includes/home_agency_blocks.php';
                echo renderHomeMonthlyReportsSection($db, 6);
                echo renderHomeProcurementSection($db, 6);
                ?>
            <?php elseif ($sectionType === 'preset' && $presetKey === 'downloads' && !empty($downloads)): ?>
                <section class="downloads-section section-padding homepage-managed-section homepage-padding-<?= e($sectionPadding) ?> homepage-bg-<?= e($sectionBg) ?>" id="downloads" style="--section-accent:<?= e($sectionAccent) ?>;">
                    <div class="container">
                        <?php if ($showSectionHeader): ?>
                            <div class="section-title fade-in">
                                <h2><i data-lucide="<?= e($sectionIcon) ?>" style="width:24px;height:24px"></i> <?= e($sectionTitle ?: 'เอกสาร / ดาวน์โหลด') ?></h2>
                                <?php if ($sectionSubtitle !== ''): ?><p><?= e($sectionSubtitle) ?></p><?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <div class="downloads-list">
                            <?php foreach ($downloads as $dl):
                                $typeClass = strtolower($dl['file_type'] ?? 'pdf');
                                if (in_array($typeClass, ['doc', 'docx'])) $typeClass = 'doc';
                                elseif (in_array($typeClass, ['xls', 'xlsx'])) $typeClass = 'xls';
                                else $typeClass = 'pdf';

                                $iconName = $typeClass === 'doc' ? 'file-text' : ($typeClass === 'xls' ? 'file-spreadsheet' : 'file');
                            ?>
                                <div class="download-item fade-in">
                                    <div class="dl-icon <?= $typeClass ?>">
                                        <i data-lucide="<?= $iconName ?>" style="width:22px;height:22px"></i>
                                    </div>
                                    <div class="dl-info">
                                        <div class="dl-title"><?= e($dl['title']) ?></div>
                                        <div class="dl-meta"><?= strtoupper($dl['file_type'] ?? 'PDF') ?> <?= $dl['file_size'] ? '• ' . e($dl['file_size']) : '' ?></div>
                                    </div>
                                    <a href="<?= e(getDownloadUrl($dl)) ?>" class="dl-btn">
                                        <i data-lucide="download" style="width:14px;height:14px"></i> ดาวน์โหลด
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </section>
            <?php elseif ($sectionType === 'preset' && $presetKey === 'document_tabs' && !empty($docCategories)): ?>
                <?php
                $populatedDocCats = [];
                foreach ($docCategories as $cat) {
                    $catDownloads = getDownloadsByCategory($cat, 10);
                    if (!empty($catDownloads)) {
                        $populatedDocCats[] = ['name' => $cat, 'items' => $catDownloads];
                    }
                }
                if (!empty($populatedDocCats)):
                $docTabPrefix = 'main-tab-' . (int)$homepageSection['id'] . '-';
                ?>
                <section class="main-document-tabs section-padding homepage-managed-section homepage-padding-<?= e($sectionPadding) ?> homepage-bg-<?= e($sectionBg) ?>" style="--section-accent:<?= e($sectionAccent) ?>;">
                    <div class="container">
                        <?php if ($showSectionHeader): ?>
                            <div class="section-title fade-in" style="display:flex; justify-content:space-between; align-items:flex-end;">
                                <div>
                                    <h2 style="display:flex;align-items:center;gap:8px;color:var(--section-accent);"><i data-lucide="<?= e($sectionIcon) ?>" style="width:24px;height:24px;"></i> <?= e($sectionTitle ?: 'เอกสาร') ?></h2>
                                    <?php if ($sectionSubtitle !== ''): ?><p><?= e($sectionSubtitle) ?></p><?php endif; ?>
                                </div>
                                <a href="<?= BASE_URL ?>/downloads.php" style="color:var(--section-accent); font-weight:600; font-size:0.9rem; display:flex; align-items:center; gap:4px;">ดูทั้งหมด <i data-lucide="arrow-right" style="width:16px;height:16px;"></i></a>
                            </div>
                        <?php endif; ?>
                        <div class="main-doc-container fade-in">
                            <div class="doc-tabs-nav-main">
                                <?php foreach ($populatedDocCats as $i => $entry): $cat = $entry['name']; ?>
                                    <button class="doc-tab-btn-main <?= $i === 0 ? 'active' : '' ?>" data-tab="<?= e($docTabPrefix . $i) ?>">
                                        <?php
                                        $catIcon = 'file';
                                        if (strpos($cat, 'กฎหมาย') !== false) $catIcon = 'scale';
                                        elseif (strpos($cat, 'หลักสูตร') !== false) $catIcon = 'book-open';
                                        elseif (strpos($cat, 'คู่มือ') !== false) $catIcon = 'file-text';
                                        elseif (strpos($cat, 'วิชาการ') !== false) $catIcon = 'book';
                                        ?>
                                        <i data-lucide="<?= $catIcon ?>" style="width:16px;height:16px;"></i> <?= e($cat) ?>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                            <div class="doc-tabs-content-main">
                                <?php foreach ($populatedDocCats as $i => $entry): $cat = $entry['name']; $catDownloads = $entry['items']; ?>
                                    <div class="doc-tab-pane-main <?= $i === 0 ? 'active' : '' ?>" id="<?= e($docTabPrefix . $i) ?>">
                                        <div class="main-doc-grid">
                                            <?php foreach ($catDownloads as $dl): ?>
                                                <div class="main-doc-item">
                                                    <div class="doc-item-title"><?= e($dl['title']) ?></div>
                                                    <a href="<?= e(getDownloadUrl($dl)) ?>" class="doc-item-link">
                                                        <i data-lucide="folder" style="width:14px;height:14px;"></i> <?= e($cat) ?>
                                                    </a>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </section>
                <?php endif; ?>
            <?php elseif ($sectionType === 'preset' && $presetKey === 'calendar' && !empty($settings['google_calendar_embed_url'])): ?>
                <section class="main-calendar-section section-padding homepage-managed-section homepage-padding-<?= e($sectionPadding) ?> homepage-bg-<?= e($sectionBg) ?>" style="--section-accent:<?= e($sectionAccent) ?>;">
                    <div class="container">
                        <?php if ($showSectionHeader): ?>
                            <div class="section-title fade-in">
                                <h2 style="display:flex;align-items:center;gap:8px;color:var(--section-accent);"><i data-lucide="<?= e($sectionIcon) ?>" style="width:24px;height:24px;"></i> <?= e($sectionTitle ?: 'แผนปฏิบัติงาน') ?></h2>
                                <?php if ($sectionSubtitle !== ''): ?><p><?= e($sectionSubtitle) ?></p><?php endif; ?>
                            </div>
                        <?php endif; ?>
                        <div class="calendar-embed-container-main fade-in" style="position:relative; padding-bottom:70%; height:0; overflow:hidden; border-radius:var(--radius-lg); border:1px solid var(--border-color); background:#fff; box-shadow:var(--shadow-sm);">
                            <iframe src="<?= e($settings['google_calendar_embed_url']) ?>" style="position:absolute; top:0; left:0; width:100%; height:100%; border:0;" frameborder="0" scrolling="no"></iframe>
                        </div>
                    </div>
                </section>
            <?php elseif ($sectionType !== 'preset'): ?>
                <section class="homepage-custom-section section-padding homepage-managed-section homepage-padding-<?= e($sectionPadding) ?> homepage-bg-<?= e($sectionBg) ?> homepage-layout-<?= e($sectionLayout) ?>" style="--section-accent:<?= e($sectionAccent) ?>;">
                    <div class="container">
                        <?php if ($showSectionHeader): ?>
                            <div class="section-title fade-in">
                                <h2><i data-lucide="<?= e($sectionIcon) ?>" style="width:24px;height:24px"></i> <?= e($sectionTitle) ?></h2>
                                <?php if ($sectionSubtitle !== ''): ?><p><?= e($sectionSubtitle) ?></p><?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($sectionType === 'content'): ?>
                            <div class="homepage-rich-content fade-in">
                                <?= $homepageSection['content'] ?>
                            </div>
                        <?php elseif ($sectionType === 'embed'): ?>
                            <?php $homepageEmbeds = cmsPublicVideoItems(decodeHomepageEmbeds($homepageSection['embeds_json'] ?? '[]', $homepageSection['embed_url'] ?? '', $homepageSection['content'] ?? '')); ?>
                            <?php if (!empty($homepageEmbeds)): ?>
                                <?php
                                $embedHasFreeLayout = !empty(array_filter($homepageEmbeds, 'homepageItemHasFreeLayout'));
                                if ($embedHasFreeLayout) {
                                    $homepageEmbeds = applyHomepageFreeLayoutFallback($homepageEmbeds, $sectionLayout, 260);
                                }
                                $embedLayoutHeight = getHomepageFreeLayoutHeight($homepageEmbeds, 260);
                                ?>
                                <div class="homepage-embed-grid <?= $embedHasFreeLayout ? 'homepage-free-layout' : '' ?> fade-in" <?= $embedHasFreeLayout ? 'style="min-height:' . (int)$embedLayoutHeight . 'px;"' : '' ?>>
                                    <?php foreach ($homepageEmbeds as $embed): ?>
                                        <?php $embedWidth = normalizeHomepageItemWidth($embed['width'] ?? 0); ?>
                                        <?php $embedX = normalizeHomepageItemPosition($embed['x'] ?? 0); ?>
                                        <?php $embedY = normalizeHomepageItemOffset($embed['y'] ?? 0); ?>
                                        <?php $embedHeight = normalizeHomepageItemHeight($embed['height'] ?? 0); ?>
                                        <?php $embedTitleFontSize = normalizeFontSizeValue($embed['title_font_size'] ?? 16, 16, 12, 34); ?>
                                        <article class="homepage-embed-card" style="--embed-title-font-size:<?= (int)$embedTitleFontSize ?>px;<?= $embedWidth > 0 ? '--item-width:' . (int)$embedWidth . '%;' : '' ?><?= $embedHasFreeLayout ? '--item-x:' . $embedX . '%;--item-y:' . $embedY . 'px;' : '' ?><?= $embedHeight > 0 ? '--item-height:' . (int)$embedHeight . 'px;' : '' ?>">
                                            <?php if ($embed['title'] !== ''): ?><h3><?= nl2br(e($embed['title'])) ?></h3><?php endif; ?>
                                            <div class="homepage-embed-box">
                                                <?php if ($embed['url'] !== ''): ?>
                                                    <iframe src="<?= e($embed['url']) ?>" loading="lazy" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
                                                <?php else: ?>
                                                    <?= $embed['code'] ?>
                                                <?php endif; ?>
                                            </div>
                                        </article>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        <?php elseif ($sectionType === 'cards'): ?>
                            <?php $homepageCards = decodeHomepageCards($homepageSection['cards_json'] ?? '[]'); ?>
                            <?php if (!empty($homepageCards)): ?>
                                <?php
                                $cardHasFreeLayout = !empty(array_filter($homepageCards, 'homepageItemHasFreeLayout'));
                                if ($cardHasFreeLayout) {
                                    $homepageCards = applyHomepageFreeLayoutFallback($homepageCards, $sectionLayout, 220);
                                }
                                $cardLayoutHeight = getHomepageFreeLayoutHeight($homepageCards, 220);
                                ?>
                                <div class="homepage-info-cards <?= $cardHasFreeLayout ? 'homepage-free-layout' : '' ?> fade-in" <?= $cardHasFreeLayout ? 'style="min-height:' . (int)$cardLayoutHeight . 'px;"' : '' ?>>
                                    <?php foreach ($homepageCards as $card): ?>
                                        <?php $cardWidth = normalizeHomepageItemWidth($card['width'] ?? 0); ?>
                                        <?php $cardX = normalizeHomepageItemPosition($card['x'] ?? 0); ?>
                                        <?php $cardY = normalizeHomepageItemOffset($card['y'] ?? 0); ?>
                                        <?php $cardHeight = normalizeHomepageItemHeight($card['height'] ?? 0); ?>
                                        <?php $cardTitleFontSize = normalizeFontSizeValue($card['title_font_size'] ?? 17, 17, 12, 34); ?>
                                        <?php $cardTextFontSize = normalizeFontSizeValue($card['text_font_size'] ?? 15, 15, 12, 28); ?>
                                        <article class="homepage-info-card" style="--card-accent:<?= e($card['color']) ?>;--card-title-font-size:<?= (int)$cardTitleFontSize ?>px;--card-text-font-size:<?= (int)$cardTextFontSize ?>px;<?= $cardWidth > 0 ? '--item-width:' . (int)$cardWidth . '%;' : '' ?><?= $cardHasFreeLayout ? '--item-x:' . $cardX . '%;--item-y:' . $cardY . 'px;' : '' ?><?= $cardHeight > 0 ? '--item-height:' . (int)$cardHeight . 'px;' : '' ?>">
                                            <div class="homepage-info-card-icon"><i data-lucide="<?= e($card['icon']) ?>" style="width:22px;height:22px"></i></div>
                                            <h3><?= nl2br(e($card['title'])) ?></h3>
                                            <?php if ($card['text'] !== ''): ?><p><?= nl2br(e($card['text'])) ?></p><?php endif; ?>
                                            <?php if ($card['link'] !== ''): ?>
                                                <a href="<?= e($card['link']) ?>" class="homepage-info-card-link">
                                                    <?= e($card['button'] !== '' ? $card['button'] : 'ดูเพิ่มเติม') ?>
                                                    <i data-lucide="arrow-right" style="width:14px;height:14px"></i>
                                                </a>
                                            <?php endif; ?>
                                        </article>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </section>
            <?php endif; ?>
        <?php endforeach; ?>
        <?php endif; ?>

    </main>

    <!-- ════════ Right Sidebar ════════ -->
    <aside class="sidebar-right" id="sidebarRight" <?= !empty($smartCanvas) ? 'data-smart-canvas-region="right"' : '' ?>>
        <?php if ($managedSidebars): ?>
            <?= smartRender($db,$cmsHomePage,$smartHome['document'],$smartHome['legacy'],editing:!empty($smartCanvas),frozen:$smartHome['frozen'] ?? false,region:'right') ?>
        <?php else: ?>

        <!-- Directors Section -->
        <div class="sidebar-executives-widget">
            <div class="sidebar-card-header">
                <i data-lucide="award" style="width:16px;height:16px;color:var(--primary)"></i>
                <?= e($settings['sidebar_executives_title'] ?? 'ผู้บริหาร') ?>
            </div>
            <div class="sidebar-executives-list">
                <?php if (!empty($sidebarExecutives)): ?>
                    <?php foreach ($sidebarExecutives as $exec): ?>
                        <?php $execNameFontSize = normalizeFontSizeValue($exec['name_font_size'] ?? 17, 17, 12, 32); ?>
                        <?php $execPositionFontSize = normalizeFontSizeValue($exec['position_font_size'] ?? 13, 13, 10, 28); ?>
                        <div class="executive-card-vertical" style="--executive-name-font-size:<?= (int)$execNameFontSize ?>px;--executive-position-font-size:<?= (int)$execPositionFontSize ?>px;">
                            <div class="executive-img-wrapper">
                                <div class="executive-img-large portrait-frame" <?= portraitFrameAttributes(normalizePortraitFraming($exec)) ?>>
                                    <?php if ($exec['image']): ?>
                                        <img src="<?= e(normalizeRichContentUrl($exec['image'])) ?>" alt="<?= e($exec['name']) ?>" loading="lazy">
                                    <?php else: ?>
                                        <div class="placeholder-img"><i data-lucide="user" style="width:48px;height:48px;color:var(--text-muted)"></i></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="executive-info-center">
                                <div class="executive-name-center"><?= nl2br(e($exec['name'])) ?></div>
                                <div class="executive-position-center"><?= nl2br(e($exec['position'])) ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <?php $directorImage = trim((string)($settings['director_image'] ?? '')); ?>
                    <?php $directorNameFontSize = normalizeFontSizeValue($settings['director_name_font_size'] ?? 17, 17, 12, 32); ?>
                    <?php $directorPositionFontSize = normalizeFontSizeValue($settings['director_position_font_size'] ?? 13, 13, 10, 28); ?>
                    <div class="executive-card-vertical" style="--executive-name-font-size:<?= (int)$directorNameFontSize ?>px;--executive-position-font-size:<?= (int)$directorPositionFontSize ?>px;">
                        <div class="executive-img-wrapper">
                            <div class="executive-img-large portrait-frame" <?= portraitFrameAttributes(normalizePortraitFraming($settings, 'director_image_')) ?>>
                                <?php if ($directorImage !== ''): ?>
                                    <img src="<?= e(normalizeRichContentUrl($directorImage)) ?>" alt="<?= e($settings['director_name'] ?? 'ผู้บริหาร') ?>" loading="lazy">
                                <?php else: ?>
                                    <div class="placeholder-img"><i data-lucide="user" style="width:48px;height:48px;color:var(--text-muted)"></i></div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="executive-info-center">
                            <div class="executive-name-center"><?= nl2br(e($settings['director_name'] ?? 'ผู้อำนวยการ สกร.อำเภอเสนา')) ?></div>
                            <div class="executive-position-center"><?= nl2br(e($settings['director_position'] ?? 'ผู้อำนวยการ')) ?></div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>



        <!-- Categories Card -->
        <?php if (!empty($newsCategories)): ?>
            <div class="sidebar-categories">
                <div class="sidebar-card-header">
                    <i data-lucide="tag" style="width:16px;height:16px"></i>
                    หมวดหมู่ข่าว
                </div>
                <div class="sidebar-cat-list">
                    <?php foreach ($newsCategories as $cat): ?>
                        <a href="<?= BASE_URL ?>/news.php?category=<?= (int)$cat['id'] ?>">
                            <i data-lucide="folder" style="width:14px;height:14px"></i>
                            <?= e($cat['name']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>



        <!-- Quick Links -->
        <?php if (!empty($quickLinks)): ?>
            <div class="sidebar-card-header" style="background:#fff;border-radius:var(--radius-lg) var(--radius-lg) 0 0;border:1px solid var(--border-color);border-bottom:none;margin-bottom:-1px;position:relative;z-index:1;margin-top:1.5rem;">
                <i data-lucide="link" style="width:16px;height:16px;color:var(--primary)"></i>
                ลิงก์รูปภาพ
            </div>
            <div class="sidebar-links" style="margin-top:-12px;">
                <?php
                $linkColors = ['#3b82f6', '#f97316', '#8b5cf6', '#eab308', '#ef4444', '#10b981', '#ec4899', '#06b6d4'];
                foreach ($quickLinks as $qi => $link):
                    $bgColor = $linkColors[$qi % count($linkColors)];
                    $iconName = normalizeLucideIconName($link['icon'] ?? 'link', 'link');
                    $imageUrl = getQuickLinkImageSrc($link['image_url'] ?? '');
                    $useImageIcon = quickLinkUsesImageIcon($link);
                ?>
                    <a href="<?= e($link['url']) ?>" target="_blank" class="sidebar-link-btn" style="background: <?= e($bgColor) ?>;">
                        <?php if ($useImageIcon): ?>
                            <img src="<?= e($imageUrl) ?>" alt="<?= e($link['title']) ?>" referrerpolicy="no-referrer">
                        <?php else: ?>
                            <i data-lucide="<?= e($iconName) ?>" style="width:22px;height:22px"></i>
                        <?php endif; ?>
                        <?= e($link['title']) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php endif; ?>
    </aside>

</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Document Tabs Switching
        const docTabs = document.querySelectorAll('.doc-tab-btn-main');
        if (docTabs.length > 0) {
            docTabs.forEach(tab => {
                tab.addEventListener('click', function() {
                    const section = this.closest('.main-document-tabs') || document;
                    section.querySelectorAll('.doc-tab-btn-main').forEach(t => t.classList.remove('active'));
                    section.querySelectorAll('.doc-tab-pane-main').forEach(p => p.classList.remove('active'));

                    this.classList.add('active');

                    const tabId = this.getAttribute('data-tab');
                    const pane = document.getElementById(tabId);
                    if (pane) pane.classList.add('active');
                });
            });
        }
    });
</script>
