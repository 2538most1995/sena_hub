<?php
require __DIR__.'/app/bootstrap.php';
require __DIR__.'/app/uploads.php';

try {
    $categoryDefinitions = category_definitions();
    $categoryMap = categories();
    $category = (string)($_GET['category'] ?? 'all');
    if ($category !== 'all' && !isset($categoryMap[$category])) {
        $category = 'all';
    }
    $view = (string)($_GET['view'] ?? (isset($_GET['category']) || !empty($_GET['q']) ? 'all' : 'home'));
    if (!in_array($view, ['home', 'all', 'favorites', 'news', 'profile', 'contact'], true)) {
        $view = 'home';
    }

    $activeCount = (int)db()->query('SELECT COUNT(*) FROM systems WHERE active=1')->fetchColumn();
    $serverCatalog = $activeCount > 200;
    $catalogPage = 1;
    $catalogTotal = $activeCount;
    $query = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 100);

    if ($serverCatalog && in_array($view, ['home', 'all'], true)) {
        $where = ['active=1'];
        $params = [];
        if ($category !== 'all') {
            $where[] = management_ready(db())
                ? 'EXISTS (SELECT 1 FROM system_categories sc WHERE sc.system_id=systems.id AND sc.category_key=?)'
                : 'category=?';
            $params[] = $category;
        }
        if ($query !== '') {
            $where[] = '(name LIKE ? OR description LIKE ?)';
            $params[] = '%'.$query.'%';
            $params[] = '%'.$query.'%';
        }
        $clause = ' WHERE '.implode(' AND ', $where);
        $stmt = db()->prepare('SELECT COUNT(*) FROM systems'.$clause);
        $stmt->execute($params);
        $catalogTotal = (int)$stmt->fetchColumn();
        $catalogPage = max(1, min((int)($_GET['page'] ?? 1), max(1, (int)ceil($catalogTotal / 24))));
        $stmt = db()->prepare('SELECT * FROM systems'.$clause.' ORDER BY sort_order,id LIMIT 24 OFFSET '.(($catalogPage - 1) * 24));
        $stmt->execute($params);
        $systems = $stmt->fetchAll();
    } else {
        $systems = db()->query('SELECT * FROM systems WHERE active=1 ORDER BY sort_order,id')->fetchAll();
    }

    $settings = db()->query("SELECT setting_key,setting_value FROM settings WHERE setting_key IN ('public_url','notice','contact')")->fetchAll(PDO::FETCH_KEY_PAIR);
    $settings = array_merge($settings, settings_for_systems(db(), array_column($systems, 'id')));
} catch (Throwable $error) {
    unavailable($error);
}

if ($view === 'profile') {
    header('Location: admin/account.php');
    exit;
}

$categoryMeta = [
    'all' => ['ศูนย์รวมบริการดิจิทัล สกร.อ.เสนา', 'รวมทุกระบบงานครูไว้ในหน้าเดียว ค้นหาเจอภายใน 5 วินาที', 'apps', 'purple'],
];
foreach ($categoryDefinitions as $definition) {
    $categoryMeta[$definition['key']] = [
        $definition['label'],
        portal_category_subtitle($definition['key']),
        $definition['icon'],
        $definition['tone'],
    ];
}
$current = $categoryMeta[$category] ?? $categoryMeta['all'];
$roles = portal_roles();
$systemTypes = portal_system_types();
$quickChips = portal_quick_search_chips();
$agencyInstalled = sena_web_installed();
$agencyNews = in_array($view, ['home', 'news'], true) ? sena_web_latest_news($view === 'news' ? 12 : 3) : [];
$agencyDownloads = $view === 'home' ? sena_web_latest_downloads(5) : [];
$agencyContact = in_array($view, ['home', 'contact'], true) ? sena_web_contact_info() : [];
$agencyExecutives = $view === 'contact' ? sena_web_executives() : [];

// Precompute metadata, category counts, role counts, and pinned systems.
$systemRecords = [];
$categoryCounts = [];
foreach ($categoryDefinitions as $def) {
    $categoryCounts[$def['key']] = 0;
}
$roleCounts = ['all' => count($systems)];
foreach ($roles as $rKey => $rDef) {
    $roleCounts[$rKey] = 0;
}
$pinnedSystems = [];
$groupedSystems = [];
foreach ($categoryDefinitions as $def) {
    $groupedSystems[$def['key']] = [];
}
$ungroupedSystems = [];

$iconToneFallback = [
    'school' => 'blue',
    'file-text' => 'cyan',
    'building' => 'red',
    'compass' => 'cyan',
    'chart-bar' => 'orange',
    'certificate' => 'purple',
    'clipboard' => 'blue',
    'book' => 'green',
    'users' => 'purple',
    'apps' => 'purple',
];

foreach ($systems as $s) {
    $s['name'] = portal_clean_text((string)($s['name'] ?? ''));
    $s['description'] = portal_clean_text((string)($s['description'] ?? ''));
    $sysCats = system_categories($s, $settings);
    if (!$sysCats && isset($categoryMap[$s['category']])) {
        $sysCats = [$s['category']];
    }
    $primaryCat = isset($categoryMap[$s['category']]) ? $s['category'] : ($sysCats[0] ?? ($categoryDefinitions[0]['key'] ?? 'student'));
    $meta = system_portal_meta($s, $settings);
    $typeInfo = $systemTypes[$meta['system_type']] ?? $systemTypes['internal'];
    $catTone = $categoryMeta[$primaryCat][3] ?? ($iconToneFallback[$s['icon']] ?? 'purple');

    foreach ($sysCats as $ck) {
        if (isset($categoryCounts[$ck])) {
            $categoryCounts[$ck]++;
        }
    }
    foreach ($meta['roles'] as $rk) {
        if (isset($roleCounts[$rk])) {
            $roleCounts[$rk]++;
        }
    }

    $searchBlob = implode(' ', array_filter([
        $s['name'],
        $s['description'],
        $meta['tags'],
        system_category_labels($s, $settings),
        $typeInfo['label'],
        $meta['login_hint'],
        $meta['urgent_label'],
        portal_role_labels($meta['roles']),
    ]));

    $rawUrl = (string)($s['url'] ?? '');
    $resolvedHref = $rawUrl !== '' ? resolve_system_href($rawUrl) : '';
    $isExternalHref = $rawUrl !== '' && valid_url($rawUrl);

    $guidePayload = [
        'id' => (int)$s['id'],
        'name' => $s['name'],
        'description' => $s['description'],
        'url' => $resolvedHref,
        'external' => $isExternalHref,
        'typeLabel' => $typeInfo['label'],
        'typeTone' => $typeInfo['tone'],
        'loginHint' => $meta['login_hint'],
        'roleLabel' => portal_role_labels($meta['roles']),
        'categoryLabel' => system_category_labels($s, $settings),
        'steps' => $meta['guide_steps'],
        'tip' => $meta['guide_tip'],
        'videoUrl' => $meta['guide_video_url'],
    ];

    $record = [
        'row' => $s,
        'categories' => $sysCats,
        'primary' => $primaryCat,
        'meta' => $meta,
        'type' => $typeInfo,
        'tone' => $catTone,
        'search' => $searchBlob,
        'guideJson' => json_encode($guidePayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    ];
    $systemRecords[] = $record;

    if (isset($groupedSystems[$primaryCat])) {
        $groupedSystems[$primaryCat][] = $record;
    } else {
        $ungroupedSystems[] = $record;
    }

    if ($meta['pinned'] && count($pinnedSystems) < 6) {
        $pinnedSystems[] = $record;
    }
}

$renderServiceIcon = static function (array $s, array $settings): void {
    $iconMode = $settings['system_icon_'.$s['id']] ?? 'favicon';
    $uploadedIcon = uploaded_icon_filename($settings, (int)$s['id']);
    $uploadedExists = $uploadedIcon !== null && is_file(uploaded_icon_directory() . '/' . $uploadedIcon);
    $canFavicon = false;
    if ($iconMode === 'favicon' && !empty($s['url']) && valid_url((string)$s['url'])) {
        $host = trim((string)(parse_url((string)$s['url'], PHP_URL_HOST) ?? ''), '[]');
        $isLiteralIp = filter_var($host, FILTER_VALIDATE_IP) !== false;
        if (!$isLiteralIp) {
            $cacheFile = __DIR__ . '/config/favicon-cache/' . hash('sha256', 'v2|' . (string)$s['url']) . '.bin';
            $isCachedMiss = is_file($cacheFile) && filesize($cacheFile) === 0 && (time() - filemtime($cacheFile)) < 604800;
            $canFavicon = !$isCachedMiss;
        }
    }
    $style = ($s['color'] !== '#176b55' && preg_match('/^#[0-9a-fA-F]{6}$/', (string)$s['color']))
        ? '--tone:'.e($s['color']).';--tint:color-mix(in srgb,'.e($s['color']).' 11%,white)'
        : '';
    ?>
    <span class="service-icon"<?= $style !== '' ? ' style="'.$style.'"' : '' ?>>
        <?php if ($iconMode === 'upload' && $uploadedExists): ?>
            <img class="service-favicon" src="system-icon.php?id=<?= (int)$s['id'] ?>&amp;v=<?= e($uploadedIcon) ?>" alt="" width="40" height="40" loading="lazy" decoding="async" data-service-favicon>
        <?php elseif ($canFavicon): ?>
            <img class="service-favicon" src="favicon.php?id=<?= (int)$s['id'] ?>&amp;v=<?= e($settings['favicon_rev_'.$s['id']] ?? 'v2') ?>" alt="" width="40" height="40" loading="lazy" decoding="async" data-service-favicon>
        <?php endif; ?>
        <span class="service-glyph" style="--glyph:url('../icons/<?= e(in_array($s['icon'], icons(), true) ? $s['icon'] : 'apps') ?>.svg')" aria-hidden="true"></span>
    </span>
    <?php
};

$renderSystemCard = static function (array $record, bool $isHidden, array $settings) use ($renderServiceIcon): void {
    $s = $record['row'];
    $meta = $record['meta'];
    $type = $record['type'];
    $hasUrl = !empty($s['url']);
    ?>
    <article class="system-card portal-system-card tone-<?= e($record['tone']) ?><?= $hasUrl ? ' is-ready' : ' is-pending' ?>" data-system-id="<?= (int)$s['id'] ?>" data-category="<?= e(implode(' ', $record['categories'])) ?>" data-primary-category="<?= e($record['primary']) ?>" data-roles="<?= e(implode(' ', $meta['roles'])) ?>" data-search="<?= e($record['search']) ?>" data-guide="<?= e($record['guideJson']) ?>"<?= $isHidden ? ' hidden' : '' ?>>
        <div class="card-head">
            <?php $renderServiceIcon($s, $settings); ?>
            <div class="card-badges">
                <span class="type-badge type-<?= e($type['tone']) ?>"><i class="type-dot" aria-hidden="true"></i><?= e($type['short']) ?></span>
                <?php if ($meta['urgent_label'] !== ''): ?>
                    <span class="card-status-pill tone-status-<?= e($meta['urgent_tone']) ?>"><?= e($meta['urgent_label']) ?></span>
                <?php endif; ?>
            </div>
            <div class="card-tools">
                <button type="button" class="card-tool-btn fav-btn" data-fav-toggle="<?= (int)$s['id'] ?>" aria-pressed="false" aria-label="บันทึกรายการโปรด: <?= e($s['name']) ?>" title="บันทึกรายการโปรด">
                    <span class="star-outline" aria-hidden="true"><?= icon('star') ?></span>
                    <span class="star-solid" aria-hidden="true"><?= icon('star-filled') ?></span>
                </button>
                <button type="button" class="card-tool-btn guide-btn" data-guide-open="<?= (int)$s['id'] ?>" aria-label="คู่มือย่อ 1 นาที: <?= e($s['name']) ?>" title="คู่มือย่อ 1 นาที">?</button>
            </div>
        </div>
        <div class="card-body">
            <h3><?= e($s['name']) ?></h3>
            <p class="card-desc"><?= e($s['description']) ?></p>
        </div>
        <div class="card-foot">
            <span class="login-hint"><?= icon('shield-lock') ?><span><?= e($meta['login_hint']) ?></span></span>
            <?php if ($hasUrl):
                $href = resolve_system_href((string)$s['url']);
                $isExt = valid_url((string)$s['url']);
                ?>
                <a class="system-open" href="<?= e($href) ?>"<?= $isExt ? ' target="_blank" rel="noopener noreferrer"' : '' ?>>
                    <span class="open-label"><?= $isExt ? 'เปิดใช้งาน' : 'เปิดหน้าเว็บ' ?></span>
                    <?= icon($isExt ? 'arrow-up-right' : 'arrow-right') ?>
                    <span class="sr-only"> <?= e($s['name']) ?><?= $isExt ? ' (เปิดแท็บใหม่)' : '' ?></span>
                </a>
            <?php else: ?>
                <span class="pending">รอเพิ่มลิงก์ระบบ</span>
            <?php endif; ?>
        </div>
    </article>
    <?php
};

$pageTitle = ($view === 'all' && $category !== 'all')
    ? $current[0]
    : ($view === 'favorites' ? 'รายการโปรดของฉัน' : ($view === 'news' ? 'ข่าวสารและประชาสัมพันธ์' : ($view === 'contact' ? 'ติดต่อ สกร.เสนา' : 'ศูนย์รวมบริการดิจิทัล สกร.ระดับอำเภอเสนา')));

head($pageTitle, 'portal');
$topNav = public_navigation('top');
?>
<div class="portal-shell">
    <header class="portal-top">
        <div class="portal-top-inner">
            <a class="portal-brand" href="./">
                <img src="assets/images/sena-logo.png" alt="ตรา สกร.ระดับอำเภอเสนา" width="44" height="44">
                <span>
                    <strong>สกร.ระดับอำเภอเสนา</strong>
                    <small>SENA DIGITAL HUB</small>
                </span>
            </a>
            <nav class="portal-desktop-nav" aria-label="เมนูหลัก">
                <?php foreach ($topNav as $item): ?>
                    <?php
                    $target = $item['target'];
                    $isCurrent = $target === './' ? ($view === 'home' && $category === 'all') : ($target === '?view='.$view || ($category !== 'all' && $target === '?category='.$category));
                    ?>
                    <a href="<?= e($target) ?>" <?= $isCurrent ? 'aria-current="page"' : '' ?> <?= valid_url($target) ? 'target="_blank" rel="noopener noreferrer"' : '' ?>><?= e($item['label']) ?></a>
                <?php endforeach; ?>
                <?php if ($agencyInstalled): ?>
                    <a class="agency-switch-pill" href="../"><?= icon('arrow-left') ?><span>เว็บไซต์หน่วยงาน</span></a>
                <?php endif; ?>
            </nav>
            <div class="portal-mobile-actions">
                <?php if ($agencyInstalled): ?>
                    <a class="agency-switch-pill is-compact" href="../"><?= icon('arrow-left') ?><span>เว็บหลัก</span></a>
                <?php endif; ?>
                <details class="portal-menu">
                    <summary aria-label="เปิดเมนู"><?= icon('menu-2') ?></summary>
                    <nav aria-label="เมนูหลักมือถือ">
                        <?php if ($agencyInstalled): ?>
                            <a href="../" class="menu-agency-link">กลับหน้าเว็บไซต์หน่วยงาน (สกร.อ.เสนา)</a>
                            <a href="../news.php">ข่าวประชาสัมพันธ์ทั้งหมด</a>
                            <a href="../downloads.php">คลังเอกสารดาวน์โหลด</a>
                            <a href="../services.php">ศูนย์บริการประชาชน</a>
                        <?php endif; ?>
                        <?php foreach ($topNav as $item): ?>
                            <a href="<?= e($item['target']) ?>" <?= valid_url($item['target']) ? 'target="_blank" rel="noopener noreferrer"' : '' ?>><?= e($item['label']) ?></a>
                        <?php endforeach; ?>
                        <a href="admin/" class="menu-admin-link">เข้าสู่ระบบผู้ดูแล Hub</a>
                    </nav>
                </details>
            </div>
        </div>
    </header>

    <main class="portal-main" id="hub-main-content" tabindex="-1">
        <?php if (in_array($view, ['home', 'all'], true)): ?>
            <?php if ($category !== 'all'): ?>
                <section class="category-hero tone-<?= e($current[3]) ?>">
                    <div class="portal-container category-hero-inner">
                        <a href="./" class="back-home" aria-label="กลับหน้าแรก"><?= icon('arrow-left') ?></a>
                        <span class="category-hero-icon" aria-hidden="true"><?= icon($current[2]) ?></span>
                        <div>
                            <h1><?= e($current[0]) ?></h1>
                            <p><?= e($current[1]) ?></p>
                        </div>
                    </div>
                </section>
            <?php else: ?>
                <section class="command-hero" id="home">
                    <div class="portal-container">
                        <div class="command-hero-head">
                            <div>
                                <h1>ศูนย์รวมบริการดิจิทัล สกร.ระดับอำเภอเสนา</h1>
                                <p>รวมทุกระบบงานครูไว้ในหน้าเดียว ค้นหาด้วยคำที่คุ้นเคยเจอภายใน 5 วินาที</p>
                            </div>
                            <div class="hero-quick-meta" aria-label="สรุประบบงาน">
                                <span><strong><?= number_format($activeCount) ?></strong> ระบบพร้อมค้นหา</span>
                                <span><strong><?= count($categoryDefinitions) ?></strong> หมวดภารกิจ</span>
                            </div>
                        </div>
                    </div>
                </section>
            <?php endif; ?>

            <section class="search-dock" aria-label="ค้นหาระบบอัจฉริยะ">
                <div class="portal-container">
                    <form class="portal-search" method="get" role="search">
                        <?= icon('search') ?>
                        <label class="sr-only" for="systemSearch">ค้นหาระบบงานหรือคำที่คุ้นเคย</label>
                        <input id="systemSearch" name="q" type="search" value="<?= e($query) ?>" placeholder="พิมพ์สิ่งที่ต้องการทำ เช่น ใบลา, กรอกเกรด, กผ-04, ข้อสอบ, SAR..." autocomplete="off">
                        <input type="hidden" name="view" value="all">
                        <input type="hidden" name="category" value="<?= e($category) ?>">
                        <kbd class="search-kbd" aria-hidden="true">/</kbd>
                        <?php if ($serverCatalog): ?>
                            <button type="submit" class="search-reset search-submit">ค้นหา</button>
                        <?php else: ?>
                            <button type="reset" class="search-reset" id="searchResetBtn" aria-label="ล้างคำค้น">ล้าง</button>
                        <?php endif; ?>
                    </form>
                    <?php if (!$serverCatalog): ?>
                        <div class="quick-search-row" aria-label="คำค้นยอดนิยม">
                            <span class="quick-search-label">ค้นด่วน:</span>
                            <div class="quick-search-chips">
                                <?php foreach ($quickChips as $chip): ?>
                                    <button type="button" class="quick-chip" data-quick-search="<?= e($chip['query']) ?>"><?= e($chip['label']) ?></button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <?php if ($view === 'home' && $category === 'all' && !$serverCatalog && !empty($pinnedSystems)): ?>
                <section class="portal-section urgent-section" id="pinnedZone" aria-labelledby="pinnedTitle">
                    <div class="portal-container">
                        <div class="section-bar">
                            <div class="section-bar-title">
                                <span class="section-pill-icon tone-urgent-icon" aria-hidden="true"><?= icon('bell') ?></span>
                                <div>
                                    <h2 id="pinnedTitle">ปักหมุดและงานด่วนช่วงนี้</h2>
                                    <p>เมนูยอดฮิตและระบบที่กำลังเปิดให้กรอกข้อมูลในช่วงเวลานี้</p>
                                </div>
                            </div>
                            <span class="section-count"><?= count($pinnedSystems) ?> รายการ</span>
                        </div>
                        <div class="urgent-strip">
                            <?php foreach ($pinnedSystems as $record):
                                $s = $record['row'];
                                $meta = $record['meta'];
                                $type = $record['type'];
                                $hasUrl = !empty($s['url']);
                                $ribbon = $meta['urgent_label'] !== '' ? $meta['urgent_label'] : 'ปักหมุดใช้งานบ่อย';
                                ?>
                                <article class="urgent-card tone-<?= e($record['tone']) ?><?= $hasUrl ? ' is-ready' : ' is-pending' ?>" data-urgent-id="<?= (int)$s['id'] ?>" data-roles="<?= e(implode(' ', $meta['roles'])) ?>">
                                    <div class="urgent-card-top">
                                        <span class="urgent-ribbon tone-status-<?= e($meta['urgent_tone']) ?>"><?= e($ribbon) ?></span>
                                        <div class="card-tools">
                                            <button type="button" class="card-tool-btn fav-btn" data-fav-toggle="<?= (int)$s['id'] ?>" aria-pressed="false" aria-label="บันทึกรายการโปรด: <?= e($s['name']) ?>" title="บันทึกรายการโปรด">
                                                <span class="star-outline" aria-hidden="true"><?= icon('star') ?></span>
                                                <span class="star-solid" aria-hidden="true"><?= icon('star-filled') ?></span>
                                            </button>
                                            <button type="button" class="card-tool-btn guide-btn" data-guide-open="<?= (int)$s['id'] ?>" aria-label="คู่มือย่อ 1 นาที: <?= e($s['name']) ?>" title="คู่มือย่อ 1 นาที">?</button>
                                        </div>
                                    </div>
                                    <div class="urgent-card-body">
                                        <?php $renderServiceIcon($s, $settings); ?>
                                        <div class="urgent-card-text">
                                            <h3><?= e($s['name']) ?></h3>
                                            <p><?= e($s['description']) ?></p>
                                        </div>
                                    </div>
                                    <div class="urgent-card-foot">
                                        <span class="login-hint"><?= icon('shield-lock') ?><span><?= e($meta['login_hint']) ?></span></span>
                                        <?php if ($hasUrl):
                                            $uHref = resolve_system_href((string)$s['url']);
                                            $uExt = valid_url((string)$s['url']);
                                            ?>
                                            <a class="urgent-open" href="<?= e($uHref) ?>"<?= $uExt ? ' target="_blank" rel="noopener noreferrer"' : '' ?>>
                                                <span>เข้าใช้งาน</span><?= icon($uExt ? 'arrow-up-right' : 'arrow-right') ?>
                                            </a>
                                        <?php else: ?>
                                            <span class="pending">รอเพิ่มลิงก์</span>
                                        <?php endif; ?>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </section>
            <?php endif; ?>

            <?php if (!$serverCatalog): ?>
                <section class="filter-dock" id="filterDock" aria-label="ตัวกรองตามบทบาทหน้าที่และหมวดหมู่">
                    <div class="portal-container">
                        <div class="role-filter-row" role="group" aria-label="กรองตามบทบาทหน้าที่">
                            <span class="filter-row-label">บทบาทหน้าที่</span>
                            <div class="role-pills">
                                <button type="button" class="role-pill" data-role-filter="all" aria-pressed="true">
                                    <span>ทั้งหมด</span>
                                    <span class="pill-count"><?= $roleCounts['all'] ?></span>
                                </button>
                                <?php foreach ($roles as $rKey => $rDef): ?>
                                    <button type="button" class="role-pill" data-role-filter="<?= e($rKey) ?>" aria-pressed="false">
                                        <span><?= e($rDef['label']) ?></span>
                                        <span class="pill-count"><?= $roleCounts[$rKey] ?? 0 ?></span>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <?php if ($category === 'all'): ?>
                            <nav class="category-jump-row" aria-label="เลือกหมวดหมู่บริการ">
                                <a class="cat-pill is-active" href="?view=all" data-cat-filter="all" aria-current="true">
                                    <span>ทุกหมวดหมู่</span>
                                </a>
                                <?php foreach ($categoryDefinitions as $idx => $def): ?>
                                    <a class="cat-pill tone-<?= e($def['tone']) ?>" href="?category=<?= e($def['key']) ?>" data-cat-filter="<?= e($def['key']) ?>">
                                        <i class="cat-dot" aria-hidden="true"></i>
                                        <span><?= e($def['label']) ?></span>
                                        <span class="cat-pill-count"><?= (int)($categoryCounts[$def['key']] ?? 0) ?></span>
                                    </a>
                                <?php endforeach; ?>
                            </nav>
                        <?php endif; ?>
                    </div>
                </section>
            <?php endif; ?>

            <?php if ($view === 'home' && $category === 'all' && !$serverCatalog): ?>
                <section class="portal-section favorites-section" id="favoritesZone" aria-labelledby="favoritesTitle">
                    <div class="portal-container">
                        <div class="section-bar">
                            <div class="section-bar-title">
                                <span class="section-pill-icon tone-fav-icon" aria-hidden="true"><?= icon('star-filled') ?></span>
                                <div>
                                    <h2 id="favoritesTitle">รายการโปรดของฉัน</h2>
                                    <p>เว็บที่ใช้บ่อยที่สุดของคุณ บันทึกไว้ในเบราว์เซอร์เครื่องนี้อัตโนมัติ</p>
                                </div>
                            </div>
                            <span class="section-count" id="favoritesCount">0 รายการ</span>
                        </div>
                        <div class="favorites-empty" id="favoritesEmpty">
                            <span class="fav-empty-star" aria-hidden="true"><?= icon('star') ?></span>
                            <p>ยังไม่ได้ปักดาวรายการโปรด <strong>กดปุ่มรูปดาว (★)</strong> ที่มุมขวาบนของการ์ดระบบที่ใช้บ่อย เพื่อให้เด้งขึ้นมาอยู่แถวบนสุดทันที</p>
                        </div>
                        <div class="portal-system-grid favorites-grid" id="favoritesGrid" hidden></div>
                    </div>
                </section>
            <?php endif; ?>

            <section class="portal-catalog" id="systems" data-initial-category="<?= e($category) ?>" data-home="<?= $view === 'home' ? 'true' : 'false' ?>"<?= $serverCatalog ? ' data-server-search="true"' : '' ?>>
                <div class="portal-container">
                    <?php if ($serverCatalog && $category === 'all'): ?>
                        <nav class="catalog-filters" aria-label="หมวดหมู่ระบบ">
                            <a href="?view=all" aria-current="true">ทั้งหมด</a>
                            <?php foreach ($categoryMap as $key => $label): ?>
                                <a href="?category=<?= e($key) ?>"><?= e($label) ?></a>
                            <?php endforeach; ?>
                        </nav>
                    <?php endif; ?>

                    <div class="catalog-status-bar" id="catalogStatusBar">
                        <div class="results-heading">
                            <h2 id="resultsTitle"><?= $category === 'all' ? 'หมวดหมู่ระบบงานทั้งหมด' : e($current[0]) ?></h2>
                            <span id="resultCount" class="result-count-pill" aria-live="polite"><?= number_format($serverCatalog ? $catalogTotal : count($systems)) ?> ระบบ</span>
                        </div>
                        <button type="button" class="reset-filters-btn" id="resetAllFilters" hidden>ล้างตัวกรองทั้งหมด</button>
                    </div>

                    <?php if ($serverCatalog || $category !== 'all'): ?>
                        <div class="portal-system-grid" id="flatCatalogGrid">
                            <?php foreach ($systemRecords as $record):
                                $matches = $category === 'all' || in_array($category, $record['categories'], true);
                                $renderSystemCard($record, !$matches, $settings);
                            endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="category-groups" id="categoryGroups">
                            <?php $groupNum = 1; ?>
                            <?php foreach ($categoryDefinitions as $def):
                                $items = $groupedSystems[$def['key']] ?? [];
                                if (!$items) {
                                    continue;
                                }
                                ?>
                                <section class="category-group tone-<?= e($def['tone']) ?>" data-group-key="<?= e($def['key']) ?>" id="cat-<?= e($def['key']) ?>">
                                    <div class="category-group-head">
                                        <span class="group-icon" aria-hidden="true"><?= icon($def['icon']) ?></span>
                                        <div class="group-title-wrap">
                                            <h3><span class="group-num">หมวดที่ <?= $groupNum ?></span> <?= e($def['label']) ?></h3>
                                            <p><?= e(portal_category_subtitle($def['key'])) ?></p>
                                        </div>
                                        <span class="group-count" data-group-count="<?= e($def['key']) ?>"><?= count($items) ?> ระบบ</span>
                                    </div>
                                    <div class="portal-system-grid">
                                        <?php foreach ($items as $record):
                                            $renderSystemCard($record, false, $settings);
                                        endforeach; ?>
                                    </div>
                                </section>
                                <?php $groupNum++; ?>
                            <?php endforeach; ?>
                            <?php if ($ungroupedSystems): ?>
                                <section class="category-group tone-purple" data-group-key="other">
                                    <div class="category-group-head">
                                        <span class="group-icon" aria-hidden="true"><?= icon('apps') ?></span>
                                        <div class="group-title-wrap">
                                            <h3>ระบบงานอื่นๆ</h3>
                                            <p>บริการและเครื่องมือเพิ่มเติม</p>
                                        </div>
                                        <span class="group-count" data-group-count="other"><?= count($ungroupedSystems) ?> ระบบ</span>
                                    </div>
                                    <div class="portal-system-grid">
                                        <?php foreach ($ungroupedSystems as $record):
                                            $renderSystemCard($record, false, $settings);
                                        endforeach; ?>
                                    </div>
                                </section>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <div class="empty-state" id="emptyState"<?= !$serverCatalog || $catalogTotal !== 0 ? ' hidden' : '' ?>>
                        <?= icon('search') ?>
                        <h3>ไม่พบระบบที่ตรงกับเงื่อนไข</h3>
                        <p>ลองใช้คำค้นที่สั้นลง หรือสลับตัวกรองบทบาทหน้าที่เป็น “ทั้งหมด”</p>
                        <div class="empty-actions">
                            <button type="button" class="button" id="emptyResetBtn">แสดงระบบทั้งหมด</button>
                            <a class="button secondary" href="?view=all">รีโหลดหน้ารวม</a>
                        </div>
                    </div>

                    <?php if ($serverCatalog && $catalogTotal > 24): ?>
                        <nav class="portal-pagination" aria-label="แบ่งหน้าบริการ">
                            <span>หน้า <?= $catalogPage ?> / <?= (int)ceil($catalogTotal / 24) ?></span>
                            <?php foreach ([$catalogPage - 1 => 'ก่อนหน้า', $catalogPage + 1 => 'ถัดไป'] as $number => $label):
                                if ($number < 1 || $number > ceil($catalogTotal / 24)) continue;
                                ?>
                                <a class="button secondary" href="?<?= e(http_build_query(array_merge($_GET, ['view' => 'all', 'page' => $number]))) ?>"><?= $label ?></a>
                            <?php endforeach; ?>
                        </nav>
                    <?php endif; ?>

                    <noscript>
                        <p class="noscript-note">เปิดใช้งาน JavaScript เพื่อค้นหาด้วยคำค้นอัจฉริยะ กรองบทบาทหน้าที่ บันทึกรายการโปรด และเปิดคู่มือย่อ 1 นาที</p>
                    </noscript>
                </div>
            </section>

            <?php if ($view === 'home' && $category === 'all'): ?>
                <?php if ($agencyNews || $agencyDownloads): ?>
                <section class="portal-section agency-bridge-section" aria-label="เชื่อมโยงข่าวสารและเอกสารจากเว็บไซต์หน่วยงาน">
                    <div class="portal-container">
                        <div class="section-bar">
                            <div class="section-bar-title">
                                <span class="section-pill-icon tone-agency-icon" aria-hidden="true"><?= icon('speakerphone') ?></span>
                                <div>
                                    <h2>อัปเดตสดจากเว็บไซต์ สกร.ระดับอำเภอเสนา</h2>
                                    <p>ข่าวประชาสัมพันธ์และเอกสารดาวน์โหลดล่าสุดที่เชื่อมตรงกับเว็บไซต์หลัก</p>
                                </div>
                            </div>
                            <a class="section-link-pill" href="../">ไปหน้าเว็บไซต์หลัก <?= icon('arrow-right') ?></a>
                        </div>

                        <div class="agency-bridge-grid">
                            <?php if ($agencyNews): ?>
                            <div class="bridge-panel">
                                <div class="bridge-panel-head">
                                    <h3>ข่าวประชาสัมพันธ์ล่าสุด</h3>
                                    <a href="../news.php">ดูข่าวทั้งหมด <?= icon('arrow-right') ?></a>
                                </div>
                                <div class="bridge-news-list">
                                    <?php foreach ($agencyNews as $item): ?>
                                        <a class="bridge-news-item" href="<?= e($item['href']) ?>">
                                            <?php if ($item['image'] !== ''): ?>
                                                <img class="bridge-news-thumb" src="<?= e($item['image']) ?>" alt="" width="96" height="68" decoding="async">
                                            <?php else: ?>
                                                <span class="bridge-news-thumb is-fallback" aria-hidden="true"><?= icon('speakerphone') ?></span>
                                            <?php endif; ?>
                                            <div class="bridge-news-body">
                                                <div class="bridge-news-meta">
                                                    <?php if ($item['is_pinned']): ?><span class="bridge-pin-tag">ปักหมุด</span><?php endif; ?>
                                                    <span><?= e($item['date']) ?></span>
                                                </div>
                                                <strong><?= e($item['title']) ?></strong>
                                                <?php if ($item['excerpt'] !== ''): ?><p><?= e($item['excerpt']) ?></p><?php endif; ?>
                                            </div>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endif; ?>

                            <?php if ($agencyDownloads): ?>
                            <div class="bridge-panel">
                                <div class="bridge-panel-head">
                                    <h3>เอกสารและแบบฟอร์มล่าสุด</h3>
                                    <a href="../downloads.php">คลังดาวน์โหลดทั้งหมด <?= icon('arrow-right') ?></a>
                                </div>
                                <div class="bridge-downloads-list">
                                    <?php foreach ($agencyDownloads as $doc): ?>
                                        <a class="bridge-doc-item" href="<?= e($doc['href']) ?>"<?= $doc['external'] ? ' target="_blank" rel="noopener noreferrer"' : '' ?>>
                                            <span class="doc-ext-badge ext-<?= e(strtolower($doc['file_type'])) ?>"><?= e($doc['file_type']) ?></span>
                                            <div class="bridge-doc-text">
                                                <strong><?= e($doc['title']) ?></strong>
                                                <small><?= e($doc['category']) ?><?= $doc['file_size'] !== '' ? ' · '.e($doc['file_size']) : '' ?><?= $doc['downloads'] > 0 ? ' · ดาวน์โหลด '.number_format($doc['downloads']).' ครั้ง' : '' ?></small>
                                            </div>
                                            <span class="bridge-doc-arrow" aria-hidden="true"><?= icon($doc['external'] ? 'arrow-up-right' : 'arrow-right') ?></span>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </section>
                <?php endif; ?>

                <section class="portal-info-strip" id="contact">
                    <div class="portal-container info-strip-grid">
                        <div class="info-banner-card">
                            <div class="banner-slides">
                                <img data-slide="0" src="assets/images/sena-banner.jpg" alt="ศูนย์ส่งเสริมการเรียนรู้ระดับอำเภอเสนา แหล่งเรียนรู้และวัฒนธรรม" width="1920" height="756" loading="lazy">
                                <img data-slide="1" src="assets/images/sena-banner-2.jpg" alt="ส่งเสริมการเรียนรู้ พัฒนาทักษะ สร้างโอกาส และพัฒนาคุณภาพชีวิต" width="1920" height="758" loading="lazy" hidden>
                            </div>
                            <div class="slider-controls">
                                <button type="button" aria-label="ภาพประชาสัมพันธ์ 1" aria-pressed="true" data-slide-target="0"></button>
                                <button type="button" aria-label="ภาพประชาสัมพันธ์ 2" aria-pressed="false" data-slide-target="1"></button>
                            </div>
                        </div>
                        <div class="info-help-card">
                            <div class="help-card-top">
                                <span class="help-card-icon" aria-hidden="true"><?= icon('phone') ?></span>
                                <div>
                                    <h2>ติดปัญหาการเข้าใช้งานหรือลืมรหัสผ่าน?</h2>
                                    <p><?= nl2br(e($settings['contact'] ?? 'ติดต่อครูประจำกลุ่ม หรือเจ้าหน้าที่ สกร.ระดับอำเภอเสนา')) ?></p>
                                    <?php if (!empty($agencyContact['phone']) || !empty($agencyContact['email']) || !empty($agencyContact['line_id'])): ?>
                                        <div class="help-contact-chips">
                                            <?php if (!empty($agencyContact['phone'])): ?>
                                                <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', (string)$agencyContact['phone'])) ?>">โทร. <?= e($agencyContact['phone']) ?></a>
                                            <?php endif; ?>
                                            <?php if (!empty($agencyContact['line_id'])): ?>
                                                <span>LINE: <?= e($agencyContact['line_id']) ?></span>
                                            <?php endif; ?>
                                            <?php if (!empty($agencyContact['email'])): ?>
                                                <a href="mailto:<?= e($agencyContact['email']) ?>"><?= e($agencyContact['email']) ?></a>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="help-card-actions">
                                <?php if ($agencyInstalled): ?>
                                    <a class="button" href="../services.php">แจ้งปัญหา / ส่งคำร้อง</a>
                                    <a class="button secondary" href="../">หน้าเว็บไซต์หน่วยงาน</a>
                                <?php else: ?>
                                    <a class="button secondary" href="?view=news"><?= icon('speakerphone') ?> ข่าวสารและประกาศ</a>
                                    <a class="button secondary" href="?view=contact"><?= icon('phone') ?> ช่องทางติดต่อ</a>
                                <?php endif; ?>
                                <a class="help-admin-link" href="admin/">ผู้ดูแลระบบ Hub <?= icon('arrow-right') ?></a>
                            </div>
                        </div>
                    </div>
                </section>
            <?php endif; ?>

        <?php elseif ($view === 'favorites'): ?>
            <section class="category-hero tone-amber">
                <div class="portal-container category-hero-inner">
                    <a href="./" class="back-home" aria-label="กลับหน้าแรก"><?= icon('arrow-left') ?></a>
                    <span class="category-hero-icon" aria-hidden="true"><?= icon('star-filled') ?></span>
                    <div>
                        <h1>รายการโปรดของฉัน</h1>
                        <p>ระบบงานที่คุณติดดาวไว้บนอุปกรณ์นี้ เข้าถึงได้ไวในคลิกเดียว</p>
                    </div>
                </div>
            </section>
            <section class="portal-catalog favorites-page-catalog" id="favoritesPage">
                <div class="portal-container">
                    <div class="favorites-empty" id="favoritesPageEmpty">
                        <span class="fav-empty-star" aria-hidden="true"><?= icon('star') ?></span>
                        <div>
                            <h3>ยังไม่มีรายการโปรดในเครื่องนี้</h3>
                            <p>กลับไปที่หน้าแรกแล้วกดปุ่มรูปดาว (★) บนการ์ดเว็บที่คุณใช้เป็นประจำ รายการโปรดจะถูกเก็บไว้ในเบราว์เซอร์ของคุณทันที</p>
                        </div>
                        <a class="button" href="./">เลือกเพิ่มรายการโปรด</a>
                    </div>
                    <div class="portal-system-grid" id="favoritesPageGrid">
                        <?php foreach ($systemRecords as $record):
                            $renderSystemCard($record, true, $settings);
                        endforeach; ?>
                    </div>
                </div>
            </section>

        <?php else: ?>
            <section class="portal-page<?= ($view === 'news' && $agencyNews) || ($view === 'contact' && ($agencyContact || $agencyExecutives)) ? ' is-wide' : '' ?>">
                <div class="page-icon tone-<?= $view === 'news' ? 'blue' : 'green' ?>"><?= icon($view === 'news' ? 'speakerphone' : 'phone') ?></div>
                <h1><?= $view === 'news' ? 'ข่าวสารและประชาสัมพันธ์' : 'ติดต่อ สกร.ระดับอำเภอเสนา' ?></h1>
                <p><?= nl2br(e($settings[$view === 'news' ? 'notice' : 'contact'] ?? '')) ?></p>

                <?php if ($view === 'news' && $agencyNews): ?>
                    <div class="portal-news-grid">
                        <?php foreach ($agencyNews as $item): ?>
                            <a class="portal-news-card" href="<?= e($item['href']) ?>">
                                <?php if ($item['image'] !== ''): ?>
                                    <img src="<?= e($item['image']) ?>" alt="" width="400" height="240" loading="lazy">
                                <?php endif; ?>
                                <div class="portal-news-card-body">
                                    <div class="bridge-news-meta">
                                        <?php if ($item['is_pinned']): ?><span class="bridge-pin-tag">ปักหมุด</span><?php endif; ?>
                                        <span><?= e($item['date']) ?></span>
                                    </div>
                                    <h3><?= e($item['title']) ?></h3>
                                    <?php if ($item['excerpt'] !== ''): ?><p><?= e($item['excerpt']) ?></p><?php endif; ?>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php elseif ($view === 'news'): ?>
                    <div class="page-banner-preview">
                        <img src="assets/images/sena-banner.jpg" alt="ศูนย์ส่งเสริมการเรียนรู้ระดับอำเภอเสนา" width="1920" height="756">
                    </div>
                <?php endif; ?>

                <?php if ($view === 'contact' && ($agencyContact || $agencyExecutives)): ?>
                    <?php if ($agencyContact): ?>
                        <div class="portal-contact-grid">
                            <?php if (!empty($agencyContact['address'])): ?>
                                <div class="portal-contact-box"><strong>ที่อยู่หน่วยงาน</strong><span><?= e($agencyContact['address']) ?></span></div>
                            <?php endif; ?>
                            <?php if (!empty($agencyContact['phone'])): ?>
                                <div class="portal-contact-box"><strong>โทรศัพท์</strong><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', (string)$agencyContact['phone'])) ?>"><?= e($agencyContact['phone']) ?></a></div>
                            <?php endif; ?>
                            <?php if (!empty($agencyContact['email'])): ?>
                                <div class="portal-contact-box"><strong>อีเมล</strong><a href="mailto:<?= e($agencyContact['email']) ?>"><?= e($agencyContact['email']) ?></a></div>
                            <?php endif; ?>
                            <?php if (!empty($agencyContact['line_id'])): ?>
                                <div class="portal-contact-box"><strong>LINE Official</strong><span><?= e($agencyContact['line_id']) ?></span></div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($agencyExecutives): ?>
                        <div class="portal-exec-grid">
                            <?php foreach ($agencyExecutives as $exec): ?>
                                <div class="portal-exec-card">
                                    <?php if ($exec['image'] !== ''): ?>
                                        <img src="<?= e($exec['image']) ?>" alt="<?= e($exec['name']) ?>" style="object-position:<?= (int)$exec['pos_x'] ?>% <?= (int)$exec['pos_y'] ?>%" loading="lazy">
                                    <?php endif; ?>
                                    <strong><?= e($exec['name']) ?></strong>
                                    <span><?= nl2br(e($exec['position'])) ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <div class="portal-page-actions">
                    <a class="button" href="./">กลับหน้าศูนย์รวมระบบ (Hub)</a>
                    <?php if ($agencyInstalled): ?>
                        <a class="button secondary" href="<?= $view === 'news' ? '../news.php' : '../contact.php' ?>"><?= $view === 'news' ? 'เปิดหน้าข่าวบนเว็บหน่วยงาน' : 'เปิดหน้าติดต่อและแผนที่' ?></a>
                    <?php endif; ?>
                    <a class="button secondary" href="admin/">เข้าสู่ระบบผู้ดูแล Hub</a>
                </div>
            </section>
        <?php endif; ?>
    </main>

    <footer class="portal-footer">
        <div class="portal-container portal-footer-inner">
            <span>ศูนย์ส่งเสริมการเรียนรู้ระดับอำเภอเสนา · สำนักงานส่งเสริมการเรียนรู้ประจำจังหวัดพระนครศรีอยุธยา</span>
            <a href="admin/">ระบบผู้ดูแล</a>
        </div>
    </footer>

    <?php $bottom = public_navigation('bottom'); if ($bottom): ?>
        <nav class="bottom-nav" aria-label="แถบนำทางด้านล่าง" style="grid-template-columns:repeat(<?= count($bottom) ?>,minmax(0,1fr))">
            <?php foreach ($bottom as $item):
                $target = $item['target'];
                $active = $target === './' ? ($view === 'home' && $category === 'all') : ($target === '?view='.$view || ($category !== 'all' && $target === '?category='.$category));
                $isFavNav = $target === '?view=favorites';
                ?>
                <a href="<?= e($target) ?>" <?= $active ? 'aria-current="page"' : '' ?> <?= valid_url($target) ? 'target="_blank" rel="noopener noreferrer"' : '' ?>>
                    <span class="bottom-nav-icon-wrap">
                        <?= icon($item['icon']) ?>
                        <?php if ($isFavNav): ?><span class="nav-fav-badge" id="navFavBadge" hidden>0</span><?php endif; ?>
                    </span>
                    <span><?= e($item['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>
</div>

<div class="guide-modal-backdrop" id="guideModal" role="dialog" aria-modal="true" aria-labelledby="guideModalTitle" hidden>
    <div class="guide-modal-panel" tabindex="-1">
        <div class="guide-modal-head">
            <div>
                <span class="guide-kicker">คู่มือย่อ 1 นาที</span>
                <h2 id="guideModalTitle">ชื่อระบบ</h2>
                <div class="guide-modal-badges" id="guideModalBadges"></div>
            </div>
            <button type="button" class="guide-close-btn" id="guideModalClose" aria-label="ปิดหน้าต่างคู่มือ"><?= icon('x') ?></button>
        </div>
        <div class="guide-modal-body">
            <p class="guide-modal-desc" id="guideModalDesc"></p>
            <div class="guide-login-box">
                <?= icon('shield-lock') ?>
                <div>
                    <small>วิธีเข้าสู่ระบบ</small>
                    <strong id="guideModalLogin"></strong>
                </div>
            </div>
            <div class="guide-steps-wrap">
                <h3>ขั้นตอนการใช้งานสั้นๆ</h3>
                <ol class="guide-steps-list" id="guideModalSteps"></ol>
            </div>
            <div class="guide-tip-box" id="guideModalTipBox" hidden>
                <strong>ข้อแนะนำ:</strong> <span id="guideModalTip"></span>
            </div>
        </div>
        <div class="guide-modal-foot">
            <a class="button guide-open-btn" id="guideModalOpen" href="#" target="_blank" rel="noopener noreferrer">เข้าใช้งานระบบนี้ <?= icon('arrow-up-right') ?></a>
            <span class="guide-pending-note" id="guideModalPending" hidden>ระบบนี้อยู่ระหว่างรอผู้ดูแลเพิ่มลิงก์</span>
            <a class="button secondary" id="guideModalVideo" href="#" target="_blank" rel="noopener noreferrer" hidden>ดูคู่มือ / วิดีโอแนะนำ</a>
            <button type="button" class="button secondary" id="guideModalDone">ปิดหน้าต่าง</button>
        </div>
    </div>
</div>

<div class="portal-toast" id="portalToast" role="status" aria-live="polite" hidden></div>
</body></html>
