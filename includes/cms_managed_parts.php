<?php
require_once __DIR__.'/cms_custom_section.php';

function cmsPartField(string $key, bool $editing): string {
    return $editing ? ' data-smart-edit="'.e($key).'"' : '';
}

function cmsPartText(string $key, string $value, bool $editing): string {
    return $editing ? '<span'.cmsPartField($key,true).'>'.e($value).'</span>' : e($value);
}

function cmsBasicPageMetadata(string $slug): ?array {
    static $pages = [];
    if (!array_key_exists($slug,$pages)) $pages[$slug] = getBasicInfoPageBySlug($slug,false) ?: null;
    return $pages[$slug];
}

function cmsReportPageMetadata(string $reportType): array {
    static $reports = [];
    if (isset($reports[$reportType])) return $reports[$reportType];
    $config = getReportPageDisplayConfig($reportType);
    $count = getOperationReportCount($reportType);
    $perPage = 24;
    $pages = max(1,(int)ceil($count / $perPage));
    $current = max(1,min($pages,(int)activityReportText($_GET,'page')));
    return $reports[$reportType] = compact('config','count','perPage','pages','current');
}

/** Resolve only parts registered for this source page. */
function cmsRenderManagedPart(string $type, array $props, array $page, string $id, bool $editing): string {
    $source = (string)($page['legacy_source'] ?? '');
    [$kind,$key] = array_pad(explode(':',$source,2),2,'');
    if ($key === '' || !in_array($kind,['basic','report','custom'],true) || !str_starts_with($type,$kind.'_')) return '';
    ob_start();
    try {
        if ($kind === 'basic' && ($basic = cmsBasicPageMetadata($key))) {
            cmsRenderBasicPart($type,$props,$basic,$id,$editing);
        } elseif ($kind === 'report') {
            cmsRenderReportPart($type,$props,$key,$editing,$id);
        } elseif ($type === 'custom_cover') {
            cmsRenderCustomCover($props,$editing);
        } elseif ($type === 'custom_section') {
            $section = getHomepageSectionById((int)($props['sourceId'] ?? 0));
            if ($section && (int)$section['page_id'] === (int)$key && !empty($section['is_active'])) {
                $section['title'] = $props['title'];
                $section['subtitle'] = $props['subtitle'];
                cmsRenderCustomSection($section,$editing);
            }
        }
        return (string)ob_get_clean();
    } catch (Throwable $error) {
        ob_end_clean();
        throw $error;
    }
}

function cmsRenderBasicPart(string $type, array $props, array $page, string $id, bool $editing = false): void {
    switch ($type) {
        case 'basic_cover':
            ?>
            <section class="basic-info-cover">
                <div class="container">
                    <div class="basic-info-breadcrumb">
                        <a href="<?= BASE_URL ?>/">หน้าแรก</a><span>/</span><span>ข้อมูลพื้นฐาน</span>
                        <span>/</span><span><?= e($page['menu_title']) ?></span>
                    </div>
                    <div class="basic-info-titlebar">
                        <div class="basic-info-title-icon">
                            <i data-lucide="<?= e($page['icon']) ?>" style="width:26px;height:26px"></i>
                        </div>
                        <div class="basic-info-title-copy">
                            <span<?= cmsPartField('kicker',$editing) ?>><?= e($props['kicker']) ?></span>
                            <h1<?= cmsPartField('title',$editing) ?>><?= e($props['title']) ?></h1>
                            <?php if ($props['text'] !== ''): ?>
                                <p<?= cmsPartField('text',$editing) ?>><?= e($props['text']) ?></p>
                            <?php endif; ?>
                            <div class="basic-info-title-meta">
                                <span><i data-lucide="calendar-clock" style="width:15px;height:15px"></i> อัปเดตล่าสุด <?= e(thaiDate($page['updated_at'])) ?></span>
                                <?php if (!empty($page['highlights'])): ?>
                                <span><i data-lucide="list-checks" style="width:15px;height:15px"></i> <?= count($page['highlights']) ?> ประเด็นสำคัญ</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
            <?php
            break;
        case 'basic_image':
            $image = smartUrl($props['image']);
            if ($image === '') break;
            ?>
            <figure class="basic-info-featured-media">
                <img <?= $editing ? 'data-smart-field="image"' : '' ?> src="<?= e($image) ?>" alt="<?= e($props['alt']) ?>">
            </figure>
            <?php
            break;
        case 'basic_summary':
            if ($props['title'] === '' && $props['text'] === '') break;
            ?>
            <section class="basic-info-summary-card">
                <span>สรุปหัวข้อ</span>
                <h2<?= cmsPartField('title',$editing) ?>><?= e($props['title']) ?></h2>
                <?php if ($props['text'] !== ''): ?>
                    <p<?= cmsPartField('text',$editing) ?>><?= nl2br(e($props['text'])) ?></p>
                <?php endif; ?>
            </section>
            <?php
            break;
        case 'basic_highlights':
            $items = parseLineItems($props['items']);
            if (!$items) break;
            $headingId = 'basic-info-keypoints-'.$id;
            ?>
            <section class="basic-info-keypoints" aria-labelledby="<?= e($headingId) ?>">
                <div class="basic-info-section-head">
                    <h2 id="<?= e($headingId) ?>">ประเด็นสำคัญ</h2>
                    <span><?= count($items) ?> รายการ</span>
                </div>
                <div class="basic-info-highlights">
                    <?php foreach ($items as $index=>$item): ?>
                        <div class="basic-info-highlight">
                            <span><?= str_pad((string)($index+1),2,'0',STR_PAD_LEFT) ?></span>
                            <p><?= e($item) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php
            break;
        case 'basic_article':
            $html = sanitizeRichContent($props['text']);
            if ($html === '') break;
            ?>
            <article class="basic-info-article">
                <div class="basic-info-rich rich-content"><?= $html ?></div>
            </article>
            <?php
            break;
    }
}

function cmsRenderCustomCover(array $props, bool $editing = false): void {
    ?>
    <section class="managed-page-cover">
        <div class="container">
            <div class="basic-info-breadcrumb">
                <a href="<?= BASE_URL ?>/">หน้าแรก</a><span>/</span><span><?= e($props['title']) ?></span>
            </div>
            <div class="managed-page-title">
                <span>หน้าเว็บไซต์</span>
                <h1<?= cmsPartField('title',$editing) ?>><?= e($props['title']) ?></h1>
                <?php if ($props['text'] !== ''): ?>
                    <p<?= cmsPartField('text',$editing) ?>><?= e($props['text']) ?></p>
                <?php endif; ?>
            </div>
        </div>
    </section>
    <?php
}

function cmsRenderReportPart(string $type, array $props, string $reportType, bool $editing = false, string $id = ''): void {
    $data = cmsReportPageMetadata($reportType);
    $reportConfig = $data['config'];
    $reportCount = $data['count'];
    switch ($type) {
        case 'report_cover':
            ?>
            <section class="report-page-cover">
                <div class="container">
                    <div class="basic-info-breadcrumb fade-in">
                        <a href="<?= BASE_URL ?>/">หน้าแรก</a>
                        <span>/</span>
                        <span><?= e($reportConfig['label']) ?></span>
                    </div>
                    <div class="report-page-titlebar fade-in">
                        <div class="report-page-title-icon">
                            <i data-lucide="<?= e($reportConfig['icon']) ?>" style="width:28px;height:28px"></i>
                        </div>
                        <div class="report-page-title-copy">
                            <span<?= cmsPartField('kicker',$editing) ?>><?= e($props['kicker']) ?></span>
                            <h1<?= cmsPartField('title',$editing) ?>><?= e($props['title']) ?></h1>
                            <p<?= cmsPartField('text',$editing) ?>><?= e($props['text']) ?></p>
                        </div>
                    </div>
                </div>
            </section>
            <?php
            break;
        case 'report_intro':
            $image = smartUrl($props['image']);
            ?>
            <section class="report-intro section-padding">
                <div class="container">
                    <div class="report-intro-grid">
                        <div class="report-intro-text fade-in-left">
                            <h2<?= cmsPartField('title',$editing) ?>><?= e($props['title']) ?></h2>
                            <div class="report-highlights">
                                <?php foreach (parseLineItems($props['items']) as $i => $highlight): ?>
                                    <div class="report-highlight-item">
                                        <i data-lucide="<?= e($reportConfig['highlight_icons'][$i % count($reportConfig['highlight_icons'])]) ?>" style="width:20px;height:20px"></i>
                                        <span><?= e($highlight) ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <?php if (!empty($reportConfig['dropdown_links'])): ?>
                                <details class="dropdown-details report-links-dropdown">
                                    <summary class="btn btn-outline">
                                        <i data-lucide="link" style="width:18px;height:18px"></i>
                                        <?= e($reportConfig['dropdown_label']) ?>
                                        <i data-lucide="chevron-down" style="width:16px;height:16px"></i>
                                    </summary>
                                    <div class="dropdown-details-menu">
                                        <?php foreach ($reportConfig['dropdown_links'] as $link): ?>
                                            <a href="<?= e($link['url']) ?>" target="_blank" rel="noopener noreferrer">
                                                <i data-lucide="external-link" style="width:14px;height:14px"></i>
                                                <span><?= e($link['title']) ?></span>
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                </details>
                            <?php endif; ?>
                        </div>
                        <div class="report-intro-side fade-in-right">
                            <?php if ($image !== ''): ?>
                                <figure class="report-intro-media">
                                    <img <?= $editing ? 'data-smart-field="image"' : '' ?> src="<?= e($image) ?>" alt="<?= e($props['alt'] ?? $reportConfig['label']) ?>">
                                </figure>
                            <?php endif; ?>
                            <div class="report-stat-card">
                                <div class="report-stat-number"><?= number_format($reportCount) ?></div>
                                <div class="report-stat-label">ผลงาน/โครงการ</div>
                                <i data-lucide="bar-chart-3" style="width:40px;height:40px" class="report-stat-bg-icon"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
            <?php
            break;
        case 'report_listing':
            $reportPage = $data['current'];
            $reportPages = $data['pages'];
            $reportsPerPage = $data['perPage'];
            $reports = getOperationReports($reportType,$reportsPerPage,true,($reportPage - 1) * $reportsPerPage);
            $listingId = $id === '' ? 'published-reports' : 'published-reports-'.$id;
            $reportPageUrl = static fn(int $page): string => BASE_URL.getReportTypeUrl($reportType)
                .($page > 1 ? '?page='.$page : '').'#'.$listingId;
            ?>
            <section class="report-list-section section-padding" id="<?= e($listingId) ?>">
                <div class="container">
                    <div class="section-title">
                        <h2<?= cmsPartField('title',$editing) ?>><?= e($props['title']) ?></h2>
                        <p<?= cmsPartField('text',$editing) ?>><?= e($props['text']) ?></p>
                        <a class="report-teacher-entry is-subtle-staff-link" href="<?= e(buildAppUrl('admin/reports.php') . '?type=' . rawurlencode($reportType)) ?>">
                            <i data-lucide="lock" style="width:13px;height:13px" aria-hidden="true"></i> สำหรับครูผู้รับผิดชอบ: บันทึกรายงานผล
                        </a>
                    </div>

                    <?php if (!empty($reports)): ?>
                        <div class="report-cards-grid">
                            <?php foreach ($reports as $report): ?>
                                <a href="<?= BASE_URL ?>/report_detail.php?id=<?= (int)$report['id'] ?>" class="report-card fade-in">
                                    <div class="report-card-image">
                                        <?php if (!empty($report['image'])): ?>
                                            <img src="<?= BASE_URL ?>/<?= e($report['image']) ?>" alt="<?= e($report['title']) ?>" loading="lazy">
                                        <?php else: ?>
                                            <div class="report-card-placeholder">
                                                <i data-lucide="<?= e($reportConfig['icon']) ?>" style="width:48px;height:48px"></i>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (!empty($report['fiscal_year'])): ?>
                                            <span class="report-card-year">ปี <?= e($report['fiscal_year']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="report-card-body">
                                        <h3 class="report-card-title"><?= e($report['title']) ?></h3>
                                        <p class="report-card-excerpt"><?= e($report['excerpt'] ?: truncateText((string)($report['result_summary'] ?: $report['content']), 120)) ?></p>
                                        <?php if ($report['is_activity_report']): ?>
                                            <dl class="report-activity-values">
                                                <div>
                                                    <dt>กลุ่มเป้าหมาย</dt>
                                                    <dd>
                                                        <?= e($report['target_group'] ?? '—') ?>
                                                        <?php if ($report['target_count'] !== null): ?> · <?= number_format($report['target_count']) ?> คน<?php endif; ?>
                                                    </dd>
                                                </div>
                                                <div>
                                                    <dt>งบประมาณที่ใช้</dt>
                                                    <dd><?= activityReportBudget($report['budget_used']) ?> บาท</dd>
                                                </div>
                                                <?php if ($report['result_count'] !== null): ?>
                                                    <div><dt>ผู้เข้าร่วมหรือผู้ผ่าน</dt><dd><?= number_format($report['result_count']) ?> คน</dd></div>
                                                <?php endif; ?>
                                            </dl>
                                        <?php endif; ?>
                                        <div class="report-card-meta">
                                            <span><i data-lucide="calendar" style="width:14px;height:14px"></i> <?= thaiDateShort($report['created_at']) ?></span>
                                            <span><i data-lucide="eye" style="width:14px;height:14px"></i> <?= number_format($report['views']) ?></span>
                                        </div>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                        <?php if ($reportPages > 1): ?>
                            <nav class="pagination report-list-pagination" aria-label="หน้ารายงานผล">
                                <?php if ($reportPage > 1): ?>
                                    <a href="<?= e($reportPageUrl($reportPage - 1)) ?>" aria-label="รายการหน้าก่อน"><i data-lucide="chevron-left" aria-hidden="true"></i></a>
                                <?php endif; ?>
                                <span aria-current="page">หน้า <?= $reportPage ?> / <?= $reportPages ?></span>
                                <?php if ($reportPage < $reportPages): ?>
                                    <a href="<?= e($reportPageUrl($reportPage + 1)) ?>" aria-label="รายการหน้าถัดไป"><i data-lucide="chevron-right" aria-hidden="true"></i></a>
                                <?php endif; ?>
                            </nav>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="report-empty fade-in">
                            <i data-lucide="folder-open" style="width:64px;height:64px"></i>
                            <h4>ยังไม่มีรายงานผลการดำเนินงาน</h4>
                            <p>เมื่อมีการเพิ่มข้อมูลรายงานผลการดำเนินงาน จะแสดงในหน้านี้โดยอัตโนมัติ</p>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
            <?php
            break;
    }
}
