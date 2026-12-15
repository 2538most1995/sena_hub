<?php
require_once __DIR__.'/smart_renderer.php';
require_once __DIR__.'/cms_visual_layout.php';

$reportType = normalizeReportType($reportType ?? 'lifelong');
$reportConfig = getReportPageDisplayConfig($reportType);
$db = getDB();
$smartReport = $smartPreviewForRoute ?? smartLegacyRelease($db,'report:'.$reportType);
$smartStyles = $smartReport !== null;
$canvas = !empty($smartCanvas);
$pageTitle = ($smartReport['document']['theme']['seoTitle'] ?? '') ?: $reportConfig['label'];
$pageDescription = truncateText(($smartReport['document']['theme']['description'] ?? '') ?: $reportConfig['intro_text'], 155);

include __DIR__ . '/header.php';
?>

<div class="report-page report-theme-<?= e($reportConfig['theme_class']) ?>" style="--report-accent:<?= e($reportConfig['accent_color']) ?>;--report-card-columns:<?= (int)$reportConfig['card_columns'] ?>;--report-card-image-height:<?= (int)$reportConfig['card_image_height'] ?>px;--report-card-radius:<?= (int)$reportConfig['card_radius'] ?>px;">
    <?php cmsVisualLayout($db,$smartReport,$canvas,static function () use ($db,$smartReport,$reportType,$reportConfig,$canvas) { ?>
        <?php if (empty($smartReport['document']['managedLayout'])): ?>
            <?php cmsRenderReportPart('report_cover',[
                'kicker'=>$reportConfig['english'],'title'=>$reportConfig['label'],'text'=>$reportConfig['intro_text'],
            ],$reportType); ?>
        <?php endif; ?>
        <main class="report-page-main">
            <?php if (empty($smartReport['document']['managedLayout'])): ?>
                <?php cmsRenderReportPart('report_intro',[
                    'title'=>$reportConfig['intro_title'],'items'=>implode("\n",$reportConfig['highlight_items']),
                    'image'=>$reportConfig['hero_image'],
                ],$reportType); ?>
            <?php endif; ?>
            <?php if ($smartReport): ?>
                <div class="<?= !empty($smartReport['document']['managedLayout']) ? 'cms-managed-content' : 'container cms-public-page' ?>" <?= $canvas ? 'data-smart-canvas-output' : '' ?>>
                    <?= smartRender($db,$smartReport['page'],$smartReport['document'],$smartReport['legacy'],editing:$canvas,frozen:$smartReport['frozen'] ?? false) ?>
                </div>
            <?php endif; ?>
            <?php if (empty($smartReport['document']['managedLayout'])): ?>
                <?php cmsRenderReportPart('report_listing',[
                    'title'=>'รายงานผลการดำเนินงาน','text'=>'ผลการดำเนินงานของหน่วยงานในหมวด'.$reportConfig['label'],
                ],$reportType); ?>
            <?php endif; ?>
        </main>
    <?php }); ?>
</div>

<?php include __DIR__ . '/footer.php'; ?>
