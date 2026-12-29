<?php
/**
 * หน้ารายละเอียดรายงานผลการดำเนินงาน
 */
require_once __DIR__ . '/includes/functions.php';

$id = intval($_GET['id'] ?? 0);

if (!$id) {
    header('Location: ' . BASE_URL . '/');
    exit;
}

$report = getOperationReportById($id);
if ($report && trim((string)($report['title'] ?? '')) === 'ทดสอบ' && str_contains((string)($report['content'] ?? '') . (string)($report['result_summary'] ?? ''), 'ดหดกหด')) {
    $report = null;
}

if (!$report) {
    header('HTTP/1.0 404 Not Found');
    $pageTitle = 'ไม่พบรายงาน';
    include __DIR__ . '/includes/header.php';
    ?>
    <div class="page-header">
        <div class="container">
            <h1>ไม่พบรายงานที่ต้องการ</h1>
            <div class="breadcrumb">
                <a href="<?= BASE_URL ?>/">หน้าแรก</a> / ไม่พบรายงาน
            </div>
        </div>
    </div>
    <section class="section-padding">
        <div class="container" style="text-align:center; padding:60px 0;">
            <i data-lucide="file-x" style="width:64px;height:64px;color:var(--text-muted);margin-bottom:16px;display:inline-block"></i>
            <h2 style="color:var(--text-secondary);margin-bottom:8px;">ไม่พบรายงานที่ต้องการ</h2>
            <p style="color:var(--text-muted);margin-bottom:24px;">รายงานนี้อาจถูกลบไปแล้วหรือไม่มีอยู่ในระบบ</p>
            <a href="<?= BASE_URL ?>/" class="hero-btn" style="display:inline-flex;gap:8px;">
                <i data-lucide="home" style="width:18px;height:18px"></i> กลับหน้าแรก
            </a>
        </div>
    </section>
    <?php
    include __DIR__ . '/includes/footer.php';
    exit;
}

// Increment views
incrementReportViews($id);

$pageTitle = $report['title'];
$pageDescription = $report['excerpt'] ?: truncateText((string)($report['result_summary'] ?: $report['content']), 160);
$pageCanonical = absoluteUrl(BASE_URL . '/report_detail.php?id=' . (int)$report['id']);
$pageImage = !empty($report['image']) ? absoluteUrl($report['image']) : '';
$shareUrl = getCurrentAbsoluteUrl();
$facebookShareUrl = 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode($shareUrl);
$lineShareUrl = 'https://line.me/R/msg/text/?' . rawurlencode($report['title'] . ' ' . $shareUrl);
$typeLabel = getReportTypeLabel($report['report_type']);
$typeUrl = getReportTypeUrl($report['report_type']);

// Theme class mapping
$themeMap = [
    'lifelong' => 'lifelong',
    'self_development' => 'selfdev',
    'qualification' => 'qualification',
];
$themeClass = $themeMap[$report['report_type']] ?? 'lifelong';

include __DIR__ . '/includes/header.php';
?>

<div class="report-page-header report-theme-<?= $themeClass ?>">
    <div class="container">
        <div class="report-page-header-inner">
            <div class="report-page-icon" style="width:40px;height:40px;">
                <i data-lucide="file-text" style="width:32px;height:32px"></i>
            </div>
            <div>
                <div class="report-page-heading-title" style="font-size:1.4rem;font-weight:700;line-height:1.3;"><?= e($typeLabel) ?></div>
                <p>รายงานผลการดำเนินงาน</p>
            </div>
        </div>
        <div class="breadcrumb">
            <a href="<?= BASE_URL ?>/">หน้าแรก</a> /
            <a href="<?= BASE_URL . $typeUrl ?>"><?= e($typeLabel) ?></a> /
            รายละเอียด
        </div>
    </div>
</div>

<main class="report-detail-section section-padding">
    <div class="container">
        <div class="report-detail-layout">
            <article class="report-detail-main">
                <?php if ($report['image']): ?>
                <div class="report-detail-image">
                    <img src="<?= BASE_URL ?>/<?= e($report['image']) ?>" alt="<?= e($report['title']) ?>">
                </div>
                <?php endif; ?>

                <div class="report-detail-header">
                    <span class="report-type-badge report-badge-<?= $themeClass ?>"><?= e($typeLabel) ?></span>
                    <?php if ($report['fiscal_year']): ?>
                    <span class="report-year-badge">ปีงบประมาณ <?= e($report['fiscal_year']) ?></span>
                    <?php endif; ?>
                </div>

                <h1 class="report-detail-title"><?= e($report['title']) ?></h1>

                <div class="report-detail-meta">
                    <span><i data-lucide="calendar" style="width:15px;height:15px"></i> <?= thaiDate($report['created_at']) ?></span>
                    <span><i data-lucide="eye" style="width:15px;height:15px"></i> <?= number_format($report['views']) ?> ครั้ง</span>
                </div>

                <?php if ($report['is_activity_report']): ?>
                    <section class="report-activity-summary" aria-labelledby="report-activity-summary-title">
                        <h2 id="report-activity-summary-title">ผลการดำเนินงาน</h2>
                        <p><?= nl2br(e($report['result_summary'] ?? '')) ?></p>
                        <dl class="report-activity-values">
                            <div>
                                <dt>กลุ่มเป้าหมาย</dt>
                                <dd>
                                    <?= e($report['target_group'] ?? '—') ?>
                                    <?php if ($report['target_count'] !== null): ?> · <?= number_format($report['target_count']) ?> คน<?php endif; ?>
                                </dd>
                            </div>
                            <?php if ($report['result_count'] !== null): ?>
                                <div><dt>ผู้เข้าร่วมหรือผู้ผ่าน</dt><dd><?= number_format($report['result_count']) ?> คน</dd></div>
                            <?php endif; ?>
                            <div><dt>งบประมาณที่ใช้</dt><dd><?= activityReportBudget($report['budget_used']) ?> บาท</dd></div>
                            <?php if (!empty($report['responsible_name'])): ?>
                                <div><dt>ครูผู้รับผิดชอบ</dt><dd><?= e($report['responsible_name']) ?></dd></div>
                            <?php endif; ?>
                        </dl>
                    </section>
                <?php endif; ?>

                <?php if (!empty($report['content'])): ?>
                <div class="report-detail-content rich-content">
                    <?= sanitizeRichContent($report['content']) ?>
                </div>
                <?php endif; ?>

                <div class="report-detail-actions">
                    <div class="share-actions report-share-actions" aria-label="เครื่องมือแชร์รายงาน">
                        <span class="share-actions-label">แชร์:</span>
                        <a href="<?= e($facebookShareUrl) ?>" target="_blank" rel="noopener noreferrer" aria-label="แชร์รายงานไปยัง Facebook" class="share-chip share-chip-facebook" data-share-external="true">
                            <?= renderSocialIcon('facebook', 16) ?>
                            <span>Facebook</span>
                        </a>
                        <a href="<?= e($lineShareUrl) ?>" target="_blank" rel="noopener noreferrer" aria-label="แชร์รายงานไปยัง LINE" class="share-chip share-chip-line" data-share-external="true">
                            <i data-lucide="message-circle" style="width:16px;height:16px"></i>
                            <span>LINE</span>
                        </a>
                        <button type="button" class="share-chip share-chip-native" data-native-share="true" data-share-url="<?= e($shareUrl) ?>" data-share-title="<?= e($report['title']) ?>" data-share-text="<?= e('อ่านต่อรายงาน: ' . $report['title']) ?>">
                            <i data-lucide="share-2" style="width:16px;height:16px"></i>
                            <span>แชร์ทั่วไป</span>
                        </button>
                        <button type="button" class="share-chip share-chip-copy" data-copy-url="<?= e($shareUrl) ?>">
                            <i data-lucide="copy" style="width:16px;height:16px"></i>
                            <span>คัดลอกลิงก์</span>
                        </button>
                    </div>
                    <a href="<?= BASE_URL . $typeUrl ?>" class="btn-back-report">
                        <i data-lucide="arrow-left" style="width:18px;height:18px"></i>
                        กลับไปรายการ<?= e($typeLabel) ?>
                    </a>
                </div>
            </article>

            <aside class="report-detail-sidebar fade-in">
                <div class="report-sidebar-card">
                    <h2 class="report-sidebar-heading"><i data-lucide="info" style="width:18px;height:18px" aria-hidden="true"></i> ข้อมูลรายงาน</h2>
                    <ul class="report-sidebar-info">
                        <li>
                            <span class="label">ประเภท</span>
                            <span class="value"><?= e($typeLabel) ?></span>
                        </li>
                        <?php if ($report['fiscal_year']): ?>
                        <li>
                            <span class="label">ปีงบประมาณ</span>
                            <span class="value"><?= e($report['fiscal_year']) ?></span>
                        </li>
                        <?php endif; ?>
                        <li>
                            <span class="label">วันที่เผยแพร่</span>
                            <span class="value"><?= thaiDateShort($report['created_at']) ?></span>
                        </li>
                        <li>
                            <span class="label">เข้าชม</span>
                            <span class="value"><?= number_format($report['views']) ?> ครั้ง</span>
                        </li>
                    </ul>
                </div>

                <?php
                    // Related reports
                    $related = getOperationReports($report['report_type'], 4);
                    $related = array_filter($related, function($r) use ($id) { return $r['id'] != $id; });
                    $related = array_slice($related, 0, 3);
                ?>
                <?php if (!empty($related)): ?>
                <div class="report-sidebar-card">
                    <h2 class="report-sidebar-heading"><i data-lucide="layers" style="width:18px;height:18px" aria-hidden="true"></i> รายงานที่เกี่ยวข้อง</h2>
                    <div class="report-sidebar-related">
                        <?php foreach ($related as $rel): ?>
                        <a href="<?= BASE_URL ?>/report_detail.php?id=<?= $rel['id'] ?>" class="related-report-item">
                            <?php if ($rel['image']): ?>
                            <img src="<?= BASE_URL ?>/<?= e($rel['image']) ?>" alt="">
                            <?php else: ?>
                            <div class="related-report-thumb"><i data-lucide="file-text" style="width:16px;height:16px"></i></div>
                            <?php endif; ?>
                            <div>
                                <div class="related-title"><?= e(truncateText($rel['title'], 50)) ?></div>
                                <div class="related-date"><?= thaiDateShort($rel['created_at']) ?></div>
                            </div>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </aside>
        </div>
    </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
