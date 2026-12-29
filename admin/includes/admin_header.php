<?php
require_once __DIR__ . '/../../includes/functions.php';
$adminPage = basename($_SERVER['PHP_SELF'], '.php');
$adminUser = $_SESSION['admin_fullname'] ?? 'Admin';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($adminTitle ?? 'Admin Panel') ?> | จัดการเว็บไซต์</title>
    <?php if ($adminPage === 'cms_builder' && ($homeWorkspaceTab ?? 'sections') === 'sections'): ?>
        <link rel="stylesheet" href="<?= e(assetUrl('css/style.css')) ?>">
        <?php if (publishedHomeNewsTemplate() !== ''): ?>
            <link rel="stylesheet" href="<?= e(assetUrl('css/home-news-layout.css')) ?>">
            <script defer src="<?= e(assetUrl('js/home-news-layout.js')) ?>"></script>
        <?php endif; ?>
    <?php endif; ?>
    <?php if ($adminPage === 'news_layout'): ?>
        <link rel="stylesheet" href="<?= e(assetUrl('admin/css/news-layout.css')) ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="<?= e(assetUrl('admin/css/admin.css')) ?>">
    <link rel="stylesheet" href="<?= e(assetUrl('admin/css/workspace.css')) ?>">
    <?php if (in_array($adminPage, ['reports', 'report_teachers'], true)): ?>
        <link rel="stylesheet" href="<?= e(assetUrl('admin/css/reports.css')) ?>">
    <?php endif; ?>
    <?php if (in_array($adminPage, ['sidebar_executives', 'settings', 'personnel'], true)): ?>
        <link rel="stylesheet" href="<?= e(assetUrl('css/portraits.css')) ?>">
        <script defer src="<?= e(assetUrl('js/portraits.js')) ?>"></script>
    <?php endif; ?>
    <script>
        window.ADMIN_BASE_URL = <?= json_encode(BASE_URL, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
        window.ADMIN_CSRF_TOKEN = <?= json_encode(getCsrfToken(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    </script>
    <script type="module">
        import { QueryClient, MutationObserver } from 'https://esm.sh/@tanstack/query-core@5';

        window.AdminQueryClient = new QueryClient({
            defaultOptions: {
                queries: {
                    staleTime: 30000,
                    gcTime: 300000,
                    retry: 1,
                    refetchOnWindowFocus: false
                },
                mutations: {
                    retry: 0
                }
            }
        });
        window.AdminMutationObserver = MutationObserver;
        window.dispatchEvent(new CustomEvent('admin-query-ready'));
    </script>
    <script src="<?= e(assetUrl('js/lucide.min.js')) ?>"></script>
    <?php if ($adminLoadRichEditor ?? true): ?>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/tinymce/6.8.3/tinymce.min.js" integrity="sha384-1Miaw0hyo/w0cd9ZHUnc7Z8ACgtO+lphAEziGNW4z2C1h3nJfMVVEWA5MI031P+X" crossorigin="anonymous" referrerpolicy="origin"></script>
    <?php endif; ?>
</head>
<body class="admin-shell">
<?php if (($adminPage ?? '') !== 'cms_builder' && ($adminLoadMediaPicker ?? true)): ?>
    <?php renderAdminMediaPickerModal(); ?>
<?php endif; ?>
