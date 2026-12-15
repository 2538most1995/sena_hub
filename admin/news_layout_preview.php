<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/smart_renderer.php';
requireLogin();
header('Cache-Control: private, no-store');
header('X-Robots-Tag: noindex, nofollow');
header("Content-Security-Policy: frame-ancestors 'self'");

$template = normalizeHomeNewsTemplate($_GET['template'] ?? '');
if ($template === '') {
    http_response_code(404);
    exit('ไม่พบรูปแบบข่าว');
}

$options = homeNewsTemplateUsesOptions($template)
    ? (isset($_GET['options']) ? homeNewsDisplayOptions($_GET['options']) : publishedHomeNewsOptions())
    : null;
$db = getDB();
$page = cmsGetPageBySlug($db, 'home', true);
$preview = '';
if ($page) {
    $release = smartRelease($db, $page);
    if ($release) {
        $legacy = smartLinkedSections($db,$page,$release['legacy']);
        $findNews = static function (array $nodes) use (&$findNews, $legacy): ?array {
            foreach ($nodes as $node) {
                if ($node['type'] === 'news' && ($node['props']['source'] ?? '') === 'news') {
                    return ['node'=>$node];
                }
                if ($node['type'] === 'legacy_section') {
                    $section = $legacy[$node['props']['sectionId']] ?? null;
                    if ($section && $section['is_active'] && ($section['settings']['legacy_preset'] ?? '') === 'latest_news') {
                        return ['section'=>$section];
                    }
                }
                if ($result = $findNews($node['children'])) return $result;
            }
            return null;
        };
        $target = $findNews($release['document']['nodes']);
        if (!empty($target['node'])) {
            $document = $release['document'];
            $document['nodes'] = [$target['node']];
            $preview = smartRender($db, $page, $document, [], $template, $options);
        } elseif (!empty($target['section'])) {
            $section = $target['section'];
            $preview = cmsRenderHomePresetSection($page, $section, $section['settings'], false, $template, $options);
        }
    } else {
        foreach (cmsGetSectionsByPageId($db, (int)$page['id'], false) as $section) {
            if (($section['settings']['legacy_preset'] ?? '') !== 'latest_news') continue;
            $preview = cmsRenderHomePresetSection($page, $section, $section['settings'], false, $template, $options);
            break;
        }
    }
}
?>
<!doctype html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ตัวอย่าง<?= e(homeNewsTemplates()[$template]['label']) ?></title>
    <link rel="stylesheet" href="<?= e(assetUrl('css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(assetUrl('css/site-ui.css')) ?>">
    <link rel="stylesheet" href="<?= e(assetUrl('css/home-news-layout.css')) ?>">
    <link rel="stylesheet" href="<?= e(assetUrl('css/smart-document.css')) ?>">
    <style>
        .news-template-preview { margin: 0; background: var(--site-surface, #fff); }
        .news-template-preview .fade-in { opacity: 1; transform: none; }
        .news-template-preview .homepage-managed-section { margin: 0; box-shadow: none; }
        .news-template-preview main > .smc-document, .news-template-preview .preview-fallback { padding: 14px; }
    </style>
    <script defer src="<?= e(assetUrl('js/home-news-layout.js')) ?>"></script>
    <script defer src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
    <script>document.addEventListener('DOMContentLoaded', () => window.lucide?.createIcons());</script>
</head>
<body class="news-template-preview" data-preview-template="<?= e($template) ?>" data-preview-options="<?= e(http_build_query($options ?? [])) ?>">
    <main class="homepage-main cms-home-main cms-public-page">
        <?php if ($preview !== ''): ?>
            <?= $preview ?>
        <?php else: ?>
            <section class="preview-fallback news-section" id="news">
                <div class="section-title"><h2>ข่าวประชาสัมพันธ์</h2></div>
                <?= renderHomeNewsTemplate($template, getLatestNews($options['limit'] ?? 6), $options) ?>
            </section>
        <?php endif; ?>
    </main>
</body>
</html>
