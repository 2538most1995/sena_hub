<?php
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/smart_documents.php';
$settings = getSettings();
$smartHeader = $smartFooter = '';
if (!empty($settings['smart_header_page']) || !empty($settings['smart_footer_page'])) {
    require_once __DIR__.'/smart_renderer.php';
    $smartHeader = smartSlot(getDB(),(int)($settings['smart_header_page'] ?? 0));
    $smartFooter = smartSlot(getDB(),(int)($settings['smart_footer_page'] ?? 0));
    $smartStyles = !empty($smartStyles) || $smartHeader !== '' || $smartFooter !== '';
}
$siteName = $settings['site_name'] ?? 'สกร.อำเภอเสนา';
$siteDesc = $settings['site_description'] ?? '';
$siteLogo = $settings['site_logo'] ?? '';
$faviconUrl = !empty($siteLogo)
    ? BASE_URL . '/' . ltrim($siteLogo, '/')
    : "data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='20' fill='%230d47a1'/><text y='.9em' x='50' text-anchor='middle' font-size='70' fill='white'>ส</text></svg>";
$phoneNumber = preg_replace('/[^0-9+]/', '', (string)($settings['phone'] ?? '035-201-234'));
$currentPage = !empty($smartPreviewHome) ? 'index' : ($smartPreviewRouteName ?? basename($_SERVER['PHP_SELF'], '.php'));
$currentUrl = !empty($smartPreviewHome) ? BASE_URL.'/' : ($smartPreviewRouteUrl ?? $_SERVER['REQUEST_URI'] ?? '');
$typography = smartSiteTypography($settings, $currentPage === 'index' || !empty($smartPreviewHome) ? 'home' : 'other');
$publicFont = smartFontStack($typography['font']);
$rootTypography = $typography['fontScale'] !== '' ? '--site-admin-scale:'.((int)$typography['fontScale']/100).';' : '';
$bodyTypography = ($publicFont !== '' ? '--site-admin-font:'.$publicFont.';' : '')
    . ($typography['textColor'] !== '' ? '--site-admin-text:'.$typography['textColor'].';' : '');
$headerMenus = getMenus('header');
$mobileMenus = getMenus('mobile');
$metaDescription = trim((string)($pageDescription ?? $siteDesc));
$resolvedCanonical = !empty($pageCanonical)
    ? (string)$pageCanonical
    : (empty($pageRobots) ? preg_replace('/\?.*$/', '', getCurrentAbsoluteUrl()) : '');
$metaUrl = $resolvedCanonical !== '' ? $resolvedCanonical : getCurrentAbsoluteUrl();
$defaultMetaImage = !empty($siteLogo) ? absoluteUrl($siteLogo) : '';
$metaImage = trim((string)($pageImage ?? $defaultMetaImage));
$metaTitle = trim((string)($pageTitle ?? $siteName));
$ogType = trim((string)($pageOgType ?? ($currentPage === 'news_detail' || $currentPage === 'report_detail' ? 'article' : 'website')));
$jsonLdBlocks = [];
if ($currentPage === 'index') {
    $sameAs = array_values(array_filter([
        trim((string)($settings['facebook'] ?? '')),
        trim((string)($settings['youtube'] ?? '')),
        trim((string)($settings['tiktok'] ?? '')),
    ]));
    $orgSchema = [
        '@context' => 'https://schema.org',
        '@type' => ['EducationalOrganization', 'GovernmentOrganization'],
        'name' => $siteName,
        'alternateName' => (string)($settings['site_name_en'] ?? 'Sena District Learning Center'),
        'url' => absoluteUrl(BASE_URL . '/'),
        'description' => $metaDescription,
        'telephone' => (string)($settings['phone'] ?? '035-900-091'),
        'email' => (string)($settings['email'] ?? 'sena.dole@gmail.com'),
        'address' => [
            '@type' => 'PostalAddress',
            'addressLocality' => 'อำเภอเสนา',
            'addressRegion' => 'พระนครศรีอยุธยา',
            'postalCode' => '13110',
            'addressCountry' => 'TH',
        ],
    ];
    if ($defaultMetaImage !== '') {
        $orgSchema['logo'] = $defaultMetaImage;
    }
    if (!empty($sameAs)) {
        $orgSchema['sameAs'] = $sameAs;
    }
    $jsonLdBlocks[] = $orgSchema;
} elseif (in_array($currentPage, ['news_detail', 'report_detail'], true) && http_response_code() !== 404) {
    $articleSchema = [
        '@context' => 'https://schema.org',
        '@type' => $currentPage === 'news_detail' ? 'NewsArticle' : 'Article',
        'headline' => $metaTitle,
        'description' => $metaDescription,
        'url' => $metaUrl,
        'publisher' => [
            '@type' => 'Organization',
            'name' => $siteName,
        ],
    ];
    if ($metaImage !== '') {
        $articleSchema['image'] = [$metaImage];
    }
    $jsonLdBlocks[] = $articleSchema;
}
?>
<!DOCTYPE html>
<html lang="th"<?= $rootTypography !== '' ? ' data-site-typography style="'.e($rootTypography).'"' : '' ?>>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="description" content="<?= e($metaDescription) ?>">
    <?php if (!empty($pageRobots)): ?><meta name="robots" content="<?= e($pageRobots) ?>"><?php endif; ?>
    <?php if ($resolvedCanonical !== ''): ?><link rel="canonical" href="<?= e($resolvedCanonical) ?>"><?php endif; ?>
    <link rel="sitemap" type="application/xml" href="<?= e(buildAppUrl('sitemap.php')) ?>">
    <title><?= e(isset($pageTitle) ? "$pageTitle | $siteName" : $siteName) ?></title>
    <?php foreach ($jsonLdBlocks as $schemaBlock): ?>
    <script type="application/ld+json"><?= json_encode($schemaBlock, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
    <?php endforeach; ?>
    <meta property="og:locale" content="th_TH">
    <meta property="og:type" content="<?= e($ogType) ?>">
    <meta property="og:title" content="<?= e($metaTitle) ?>">
    <meta property="og:description" content="<?= e($metaDescription) ?>">
    <meta property="og:url" content="<?= e($metaUrl) ?>">
    <meta property="og:site_name" content="<?= e($siteName) ?>">
    <?php if ($metaImage !== ''): ?>
    <meta property="og:image" content="<?= e($metaImage) ?>">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:image" content="<?= e($metaImage) ?>">
    <?php else: ?>
    <meta name="twitter:card" content="summary">
    <?php endif; ?>
    <meta name="twitter:title" content="<?= e($metaTitle) ?>">
    <meta name="twitter:description" content="<?= e($metaDescription) ?>">
    
    <!-- Favicons -->
    <link rel="icon" href="<?= e($faviconUrl) ?>">
    <link rel="shortcut icon" href="<?= e($faviconUrl) ?>">
    <link rel="apple-touch-icon" href="<?= e($faviconUrl) ?>">
    
    <!-- Google Fonts (Preconnect + swap, replacing render-blocking @import) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;500;600;700&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- CSS -->
    <link rel="stylesheet" href="<?= e(assetUrl('css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(assetUrl('css/site-ui.css')) ?>">
    <?php if (!empty($publicCatalogStyles)): ?>
        <link rel="stylesheet" href="<?= e(assetUrl('css/public-catalog.css')) ?>">
    <?php endif; ?>
    <?php if ($currentPage === 'index' || !empty($smartStyles)): ?>
        <link rel="stylesheet" href="<?= e(assetUrl('css/home-news-layout.css')) ?>">
        <script defer src="<?= e(assetUrl('js/home-news-layout.js')) ?>"></script>
    <?php endif; ?>
    <?php if (!empty($smartStyles) || $publicFont !== ''): ?>
        <link rel="stylesheet" href="<?= e(assetUrl('css/smart-fonts/fonts.css')) ?>">
    <?php endif; ?>
    <?php if (!empty($smartStyles)): ?>
        <link rel="stylesheet" href="<?= e(assetUrl('css/smart-document.css')) ?>">
        <?php foreach (['smart-sidebar-left','smart-sidebar-right','smart-sidebars'] as $sidebarAsset): ?>
            <link rel="stylesheet" href="<?= e(assetUrl('css/'.$sidebarAsset.'.css')) ?>">
            <script defer src="<?= e(assetUrl('js/'.$sidebarAsset.'.js')) ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
    <?php if (!empty($smartStyles) || !empty($loadPortraitsStyles) || in_array($currentPage, ['index', 'about'], true)): ?>
        <link rel="stylesheet" href="<?= e(assetUrl('css/portraits.css')) ?>">
        <script defer src="<?= e(assetUrl('js/portraits.js')) ?>"></script>
    <?php endif; ?>
    <?php if (!empty($loadThaiSerifFont)): ?>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Noto+Serif+Thai:wght@500;600;700;800&display=swap" rel="stylesheet">
    <?php endif; ?>
    
    <!-- Lucide Icons (Local pinned bundle) -->
    <script defer src="<?= e(assetUrl('js/lucide.min.js')) ?>"></script>
</head>
<body<?= $bodyTypography !== '' ? ' style="'.e($bodyTypography).'"' : '' ?><?= !empty($queueFacebookNewsRefresh) ? ' data-facebook-refresh="' . e(buildAppUrl('facebook_news_refresh.php')) . '"' : '' ?>>
    <a class="site-skip-link" href="#main-content">ข้ามไปยังเนื้อหา</a>
    <header class="site-header">
    <!-- Top Bar -->
    <div class="top-bar">
        <div class="container">
            <div class="top-bar-left">
                <span><i data-lucide="phone" style="width:14px;height:14px"></i> <a href="tel:<?= e($phoneNumber) ?>"><?= e($settings['phone'] ?? '035-201-234') ?></a></span>
                <span><i data-lucide="mail" style="width:14px;height:14px"></i> <a href="mailto:<?= e($settings['email'] ?? 'sena.dole@gmail.com') ?>"><?= e($settings['email'] ?? 'sena.dole@gmail.com') ?></a></span>
                <span><i data-lucide="clock" style="width:14px;height:14px"></i> <?= e($settings['working_hours'] ?? 'จันทร์-ศุกร์ 08:30-16:30') ?></span>
            </div>
            <div class="top-bar-right">
                <div class="topbar-a11y" role="group" aria-label="ปรับขนาดตัวอักษรและโหมดสีหน้าจอ">
                    <button type="button" class="topbar-a11y-btn" data-font-action="decrease" aria-label="ลดขนาดตัวอักษร" title="ลดขนาดตัวอักษร">ก-</button>
                    <button type="button" class="topbar-a11y-btn" data-font-action="reset" aria-label="ขนาดตัวอักษรปกติ" title="ขนาดตัวอักษรปกติ">ก</button>
                    <button type="button" class="topbar-a11y-btn" data-font-action="increase" aria-label="เพิ่มขนาดตัวอักษร" title="เพิ่มขนาดตัวอักษร">ก+</button>
                    <span class="topbar-a11y-sep" aria-hidden="true"></span>
                    <button type="button" class="topbar-a11y-swatch is-normal" data-theme-mode="normal" aria-label="โหมดสีปกติ" title="โหมดสีปกติ">C</button>
                    <button type="button" class="topbar-a11y-swatch is-bw" data-theme-mode="bw" aria-label="โหมดสีขาว-ดำ (ผู้บกพร่องทางสายตา)" title="โหมดขาว-ดำ">C</button>
                    <button type="button" class="topbar-a11y-swatch is-yellow" data-theme-mode="yellow" aria-label="โหมดสีพื้นดำตัวอักษรเหลือง" title="โหมดเหลือง">C</button>
                </div>
                <a href="<?= BASE_URL ?>/ita.php" class="topbar-gov-link" title="ศูนย์ข้อมูลคุณธรรมและความโปร่งใส ITA/OIT">ITA/OIT</a>
                <a href="<?= BASE_URL ?>/services.php" class="topbar-gov-link" title="ศูนย์บริการประชาชนและติดตามคำร้อง">บริการประชาชน</a>
                <a href="<?= BASE_URL ?>/hub/" class="hub-topbar-link"><i data-lucide="layout-grid" style="width:14px;height:14px"></i> ศูนย์รวมระบบครู (Digital Hub)</a>
                <?php if (!empty($settings['facebook'])): ?>
                <a href="<?= e($settings['facebook']) ?>" target="_blank" rel="noopener noreferrer" title="Facebook" aria-label="Facebook"><?= renderSocialIcon('facebook', 14) ?></a>
                <?php endif; ?>
                <?php if (!empty($settings['youtube'])): ?>
                <a href="<?= e($settings['youtube']) ?>" target="_blank" rel="noopener noreferrer" title="YouTube" aria-label="YouTube"><?= renderSocialIcon('youtube', 14) ?></a>
                <?php endif; ?>
                <?php if (!empty($settings['tiktok'])): ?>
                <a href="<?= e($settings['tiktok']) ?>" target="_blank" rel="noopener noreferrer" title="TikTok" aria-label="TikTok"><?= renderSocialIcon('tiktok', 14) ?></a>
                <?php endif; ?>
                <?php if (!empty($settings['line_url'])): ?>
                <a href="<?= e($settings['line_url']) ?>" target="_blank" rel="noopener noreferrer" title="Line" aria-label="Line"><i data-lucide="message-circle" style="width:14px;height:14px"></i></a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Navigation -->
    <nav class="navbar" id="navbar">
        <div class="container">
            <a href="<?= BASE_URL ?>/" class="navbar-brand">
                <?php if (!empty($siteLogo)): ?>
                <div class="logo logo-image">
                    <img src="<?= BASE_URL ?>/<?= e($siteLogo) ?>" alt="<?= e($siteName) ?>">
                </div>
                <?php else: ?>
                <div class="logo">สกร</div>
                <?php endif; ?>
                <div class="brand-text">
                    <div class="name"><?= e($siteName) ?></div>
                    <div class="sub"><?= e($settings['site_name_en'] ?? 'Sena District Learning Center') ?></div>
                </div>
            </a>
            
            <div class="nav-menu nav-menu-desktop" id="navDesktopMenu">
                <?php 
                $isAnyChildActive = function($children) use (&$isAnyChildActive, $currentUrl) {
                    foreach ($children as $child) {
                        $childUrl = resolveUrl($child['url']);
                        if (!isExternalUrl($child['url']) && ($currentUrl === $childUrl || (strlen($child['url']) > 1 && strpos($currentUrl, $child['url']) !== false))) {
                            return true;
                        }
                        if (!empty($child['children']) && $isAnyChildActive($child['children'])) {
                            return true;
                        }
                    }
                    return false;
                };

                $renderFrontendMenu = function($menus, $depth = 0) use (&$renderFrontendMenu, &$isAnyChildActive, $currentUrl, $currentPage) {
                    foreach ($menus as $menu) {
                        if ($menu['type'] === 'dropdown' && !empty($menu['children'])) {
                            $dropdownActive = $isAnyChildActive($menu['children']);
                            $isSub = $depth > 0;
                            ?>
                            <div class="nav-dropdown <?= $dropdownActive ? 'active' : '' ?> <?= $isSub ? 'nav-dropdown-sub' : '' ?>">
                                <button class="nav-dropdown-toggle <?= $dropdownActive ? 'active' : '' ?>" aria-expanded="false">
                                    <?= e($menu['title']) ?>
                                    <i data-lucide="<?= $isSub ? 'chevron-right' : 'chevron-down' ?>" style="width:14px;height:14px" class="dropdown-arrow <?= $isSub ? 'sub-arrow' : '' ?>"></i>
                                </button>
                                <div class="nav-dropdown-menu">
                                    <?php $renderFrontendMenu($menu['children'], $depth + 1); ?>
                                </div>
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
                            ?>
                            <a href="<?= e($menuUrl) ?>" 
                               target="<?= e($menu['target']) ?>"<?= $menu['target'] === '_blank' ? ' rel="noopener noreferrer"' : '' ?>
                               class="<?= $isActive ? 'active' : '' ?>">
                                <?php if ($depth > 0 && !empty($menu['icon'])): ?>
                                    <i data-lucide="<?= e($menu['icon']) ?>" style="width:15px;height:15px;margin-right:6px;display:inline-block;vertical-align:middle;"></i>
                                <?php endif; ?>
                                <?= e($menu['title']) ?>
                            </a>
                            <?php
                        }
                    }
                };
                
                $renderFrontendMenu($headerMenus);
                ?>
            </div>

            <div class="nav-menu nav-menu-mobile" id="navMobileMenu" aria-hidden="true" role="dialog" aria-label="เมนูนำทางเว็บไซต์">
                <div class="mobile-drawer-head">
                    <span class="mobile-drawer-title">เมนูเว็บไซต์</span>
                    <button type="button" class="mobile-drawer-close" id="navMobileClose" aria-label="ปิดเมนูเว็บไซต์">
                        <i data-lucide="x" style="width:20px;height:20px"></i>
                        <span>ปิด</span>
                    </button>
                </div>
                <form class="mobile-drawer-search" method="get" action="<?= BASE_URL ?>/search.php" role="search" aria-label="ค้นหาทั้งเว็บไซต์">
                    <i data-lucide="search" style="width:16px;height:16px" aria-hidden="true"></i>
                    <input type="search" name="q" placeholder="ค้นหาข่าว เอกสาร หรือหน้าเว็บ..." maxlength="100" required>
                    <button type="submit">ค้นหา</button>
                </form>
                <a href="<?= BASE_URL ?>/hub/" class="hub-mobile-cta">
                    <i data-lucide="layout-grid" style="width:18px;height:18px"></i>
                    <span>ศูนย์รวมบริการดิจิทัลครู (SENA Digital Hub)</span>
                </a>
                <div class="mobile-drawer-quick-links">
                    <a href="<?= BASE_URL ?>/services.php"><i data-lucide="clipboard-check" style="width:16px;height:16px"></i> ศูนย์บริการประชาชน</a>
                    <a href="<?= BASE_URL ?>/ita.php"><i data-lucide="shield-check" style="width:16px;height:16px"></i> ข้อมูลโปร่งใส ITA/OIT</a>
                    <a href="<?= BASE_URL ?>/subdistricts.php"><i data-lucide="map-pinned" style="width:16px;height:16px"></i> ศกร.ตำบล (17 ตำบล)</a>
                </div>
                <?php $renderFrontendMenu($mobileMenus); ?>
                <details class="mobile-drawer-settings">
                    <summary class="mobile-drawer-settings-toggle">
                        <span class="mobile-drawer-settings-title">
                            <i data-lucide="sliders-horizontal" style="width:17px;height:17px" aria-hidden="true"></i>
                            <span>ตั้งค่าการแสดงผล / เข้าสู่ระบบ</span>
                        </span>
                        <i data-lucide="chevron-down" class="mobile-drawer-settings-chevron" style="width:16px;height:16px" aria-hidden="true"></i>
                    </summary>
                    <div class="mobile-drawer-settings-body">
                        <div class="site-settings-section">
                            <h2>ขนาดตัวอักษร</h2>
                            <div class="site-font-controls" role="group" aria-label="ปรับขนาดตัวอักษร">
                                <button type="button" data-font-action="decrease" aria-label="ลดขนาดตัวอักษร">-</button>
                                <button type="button" data-font-action="reset" aria-label="ขนาดตัวอักษรปกติ">A</button>
                                <button type="button" data-font-action="increase" aria-label="เพิ่มขนาดตัวอักษร">+</button>
                            </div>
                        </div>

                        <div class="site-settings-section">
                            <h2>โหมดสี (ผู้บกพร่องทางสายตา)</h2>
                            <div class="site-theme-controls" role="group" aria-label="เลือกโหมดสี">
                                <button type="button" data-theme-mode="normal">ปกติ</button>
                                <button type="button" data-theme-mode="bw">ขาว-ดำ</button>
                                <button type="button" data-theme-mode="yellow">เหลือง</button>
                            </div>
                        </div>

                        <a href="<?= BASE_URL ?>/admin/login.php" class="site-login-button">
                            <i data-lucide="log-in" style="width:18px;height:18px" aria-hidden="true"></i>
                            เข้าสู่ระบบ
                        </a>
                    </div>
                </details>
            </div>

            <div class="nav-search-wrap">
                <button type="button" class="nav-search-toggle" id="navSearchToggle" aria-label="ค้นหาในเว็บไซต์" aria-controls="navSearchPanel" aria-expanded="false" title="ค้นหาในเว็บไซต์">
                    <i data-lucide="search" style="width:18px;height:18px"></i>
                </button>
                <form class="nav-search-panel" id="navSearchPanel" method="get" action="<?= BASE_URL ?>/search.php" role="search" aria-label="ค้นหาทั้งเว็บไซต์" aria-hidden="true">
                    <label for="navSearchInput" class="sr-only">ค้นหาข่าว หน้าเว็บไซต์ หรือเอกสาร</label>
                    <input type="search" id="navSearchInput" name="q" placeholder="ค้นหาข่าว เอกสาร คู่มือ หรือบริการ..." maxlength="100" required>
                    <button type="submit" class="nav-search-submit">ค้นหา</button>
                </form>
            </div>

            <a href="<?= BASE_URL ?>/hub/" class="hub-nav-cta" title="ศูนย์รวมบริการดิจิทัลสำหรับครูและบุคลากร">
                <i data-lucide="layout-grid" style="width:17px;height:17px"></i>
                <span>ศูนย์บริการครู</span>
            </a>

            <div class="site-settings-wrap">
                <button type="button" class="site-settings-toggle" id="siteSettingsToggle" aria-label="เปิดเมนูตั้งค่า" aria-controls="siteSettingsPanel" aria-expanded="false">
                    <i data-lucide="sliders-horizontal" style="width:20px;height:20px"></i>
                    <span>ตั้งค่า</span>
                </button>

                <div class="site-settings-panel" id="siteSettingsPanel" role="dialog" aria-modal="false" aria-label="ตั้งค่าเว็บไซต์" aria-hidden="true">
                    <div class="site-settings-section">
                        <h2>ขนาดตัวอักษร</h2>
                        <div class="site-font-controls" role="group" aria-label="ปรับขนาดตัวอักษร">
                            <button type="button" data-font-action="decrease" aria-label="ลดขนาดตัวอักษร">-</button>
                            <button type="button" data-font-action="reset" aria-label="ขนาดตัวอักษรปกติ">A</button>
                            <button type="button" data-font-action="increase" aria-label="เพิ่มขนาดตัวอักษร">+</button>
                        </div>
                    </div>

                    <div class="site-settings-section">
                        <h2>โหมดสี (ผู้บกพร่องทางสายตา)</h2>
                        <div class="site-theme-controls" role="group" aria-label="เลือกโหมดสี">
                            <button type="button" data-theme-mode="normal">ปกติ</button>
                            <button type="button" data-theme-mode="bw">ขาว-ดำ</button>
                            <button type="button" data-theme-mode="yellow">เหลือง</button>
                        </div>
                    </div>

                    <a href="<?= BASE_URL ?>/admin/login.php" class="site-login-button">
                        <i data-lucide="log-in" style="width:22px;height:22px"></i>
                        เข้าสู่ระบบ
                    </a>
                </div>
            </div>

            <button type="button" class="nav-toggle" id="navToggle" aria-label="เปิดเมนูเว็บไซต์" aria-controls="navMobileMenu" aria-expanded="false">
                <span></span>
                <span></span>
                <span></span>
            </button>
        </div>
    </nav>
    </header>
    <?php if ($smartHeader !== ''): ?><div class="container"><?= $smartHeader ?></div><?php endif; ?>
    <div id="main-content" tabindex="-1"></div>
