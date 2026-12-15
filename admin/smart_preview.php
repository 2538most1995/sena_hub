<?php
require_once __DIR__.'/../includes/functions.php';
require_once __DIR__.'/../includes/smart_renderer.php';
requireLogin();
header('Cache-Control: private, no-store');
header('X-Robots-Tag: noindex, nofollow');
header("Content-Security-Policy: frame-ancestors 'self'");
$db = getDB();
$smartCanvas = ($_GET['canvas'] ?? '') === '1';
$page = cmsGetPageById($db,(int)($_GET['id'] ?? 0));
if (!$page || !smartAvailable($db) || !($row = smartLoad($db,(int)$page['id']))) {
    http_response_code(404);
    exit('ยังไม่มีฉบับร่าง');
}
$pageTitle = $page['title'];
$smartStyles = true;
$smartEditingPreview = $smartCanvas;
$draft = cmsJsonDecode($row['draft']);
$legacy = smartDraftSections($db,$page,$row);
if ($smartCanvas || $page['page_type'] !== 'home') $draft = smartPageDraft($draft,$page,$legacy);
if ($page['page_type'] === 'home') {
    $smartPreviewHome = ['page'=>$page,'document'=>$draft,'legacy'=>$legacy,'frozen'=>true];
    include __DIR__.'/../index.php';
    exit;
}
$source = (string)($page['legacy_source'] ?? '');
$smartPreviewRouteUrl = smartPublicUrl($page);
$smartPreviewRouteName = basename((string)parse_url($smartPreviewRouteUrl,PHP_URL_PATH),'.php');
$smartPreviewForRoute = ['page'=>$page,'document'=>$draft,'legacy'=>$legacy,'frozen'=>true];
if (str_starts_with($source,'basic:')) {
    $smartBasicSlug = substr($source,6);
    include __DIR__.'/../basic_page.php';
    exit;
}
if (str_starts_with($source,'report:')) {
    $reportType = substr($source,7);
    include __DIR__.'/../includes/report_landing_page.php';
    exit;
}
if (str_starts_with($source,'custom:') && ctype_digit(substr($source,7))) {
    $smartCustomId = (int)substr($source,7);
    include __DIR__.'/../page.php';
    exit;
}
include __DIR__.'/../cms_page.php';
