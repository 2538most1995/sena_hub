<?php
/**
 * Admin - CMS Page Library
 */
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
require_once __DIR__.'/../includes/smart_documents.php';

$adminTitle = 'จัดการหน้า CMS';
$db = getDB();
$smartBuilderReady = smartAvailable($db);
$status = $_GET['status'] ?? 'all';
$type = $_GET['type'] ?? 'all';
$q = trim((string)($_GET['q'] ?? ''));
$pages = cmsGetPageList($db, ['status' => $status, 'type' => $type, 'q' => $q]);
$stats = cmsGetDashboardStats($db);
$pageTypes = cmsGetPageTypeOptions();

include __DIR__ . '/includes/admin_header.php';
include __DIR__ . '/includes/admin_sidebar.php';
?>

<div class="cms-dashboard-hero">
    <div>
        <span class="admin-kicker">Government CMS</span>
        <h1>จัดการหน้าเว็บไซต์</h1>
        <p>สร้างหน้าใหม่ แยกข้อมูลพื้นฐาน รายงานผล และหน้าเฉพาะกิจ พร้อมแก้ไขผ่าน Builder กลางระบบเดียว</p>
    </div>
    <div class="cms-hero-actions">
        <a href="<?= BASE_URL ?>/admin/cms_media.php" class="btn btn-outline"><i data-lucide="images" style="width:18px;height:18px"></i> Media Library</a>
        <button type="button" class="btn btn-primary" data-cms-open-modal="create-page"><i data-lucide="plus" style="width:18px;height:18px"></i> เพิ่มหน้าใหม่</button>
    </div>
</div>

<section class="cms-stat-grid" aria-label="ภาพรวม CMS">
    <article><span>Pages</span><strong><?= number_format($stats['pages']) ?></strong></article>
    <article><span>Drafts / Review</span><strong><?= number_format($stats['drafts']) ?></strong></article>
    <article><span>Published</span><strong><?= number_format($stats['published']) ?></strong></article>
    <article><span>Sections</span><strong><?= number_format($stats['sections']) ?></strong></article>
    <article><span>Media</span><strong><?= number_format($stats['media']) ?></strong></article>
</section>

<section class="card cms-create-panel" data-cms-modal="create-page" hidden>
    <div class="card-header">
        <h2>เพิ่มหน้าใหม่</h2>
        <button type="button" class="btn btn-sm btn-outline" data-cms-close-modal="create-page"><i data-lucide="x" style="width:16px;height:16px"></i> ปิด</button>
    </div>
    <div class="card-body">
        <form data-cms-api-form action="api_cms.php" method="POST">
            <input type="hidden" name="action" value="save_page">
            <input type="hidden" name="status" value="draft">
            <div class="form-row">
                <div class="form-group">
                    <label>ชื่อหน้า *</label>
                    <input type="text" name="title" class="form-control" placeholder="เช่น โครงการประจำปี" required>
                </div>
                <div class="form-group">
                    <label>Slug URL</label>
                    <input type="text" name="slug" class="form-control" placeholder="annual-project">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>ประเภทหน้า</label>
                    <select name="page_type" class="form-control">
                        <?php foreach ($pageTypes as $key => $info): ?>
                            <option value="<?= e($key) ?>"><?= e($info['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>โทนสีหลัก</label>
                    <input type="color" name="accent_color" class="form-control" value="#0d47a1">
                </div>
            </div>
            <div class="form-group">
                <label>คำอธิบายหน้า</label>
                <textarea name="summary" class="form-control" rows="3" placeholder="ข้อความสั้นสำหรับอธิบายหน้าในระบบและบนหน้าเว็บ"></textarea>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><i data-lucide="wand-sparkles" style="width:18px;height:18px"></i> สร้างหน้าและเปิด Builder</button>
            </div>
        </form>
    </div>
</section>

<section class="card cms-page-library-card">
    <div class="card-header cms-page-library-head">
        <div>
            <h2>หน้าทั้งหมด</h2>
            <p>ค้นหา กรองสถานะ และเข้าแก้ไข Builder ของแต่ละหน้า</p>
        </div>
        <form method="GET" class="cms-page-filter">
            <input type="search" name="q" class="form-control" value="<?= e($q) ?>" placeholder="ค้นหาชื่อหน้า หรือ slug">
            <select name="type" class="form-control">
                <option value="all">ทุกประเภท</option>
                <?php foreach ($pageTypes as $key => $info): ?>
                    <option value="<?= e($key) ?>" <?= $type === $key ? 'selected' : '' ?>><?= e($info['label']) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="status" class="form-control">
                <option value="all">ทุกสถานะ</option>
                <?php foreach (['draft', 'review', 'published', 'archived'] as $statusKey): ?>
                    <option value="<?= e($statusKey) ?>" <?= $status === $statusKey ? 'selected' : '' ?>><?= e(cmsStatusLabel($statusKey)) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-outline"><i data-lucide="search" style="width:17px;height:17px"></i></button>
        </form>
    </div>
    <div class="card-body">
        <div class="cms-page-table">
            <div class="cms-page-row cms-page-row-head">
                <span>หน้าเว็บ</span>
                <span>ประเภท</span>
                <span>Status</span>
                <span>Updated</span>
                <span></span>
            </div>
            <?php foreach ($pages as $page): ?>
                <?php
                $pageType = $page['page_type'] ?? 'custom';
                $typeInfo = $pageTypes[$pageType] ?? $pageTypes['custom'];
                ?>
                <article class="cms-page-row">
                    <div class="cms-page-title">
                        <span class="cms-page-icon" style="--cms-accent:<?= e($page['accent_color'] ?: $typeInfo['accent']) ?>;"><i data-lucide="<?= e($typeInfo['icon']) ?>"></i></span>
                        <div>
                            <h3><?= e($page['title']) ?></h3>
                            <p><?= e($page['slug']) ?> · <?= (int)$page['section_count'] ?> sections · <?= (int)$page['revision_count'] ?> revisions</p>
                        </div>
                    </div>
                    <span><?= e($typeInfo['label']) ?></span>
                    <span><mark class="cms-status cms-status-<?= e($page['status']) ?>"><?= e(cmsStatusLabel($page['status'])) ?></mark></span>
                    <span><?= e(thaiDate($page['updated_at'])) ?></span>
                    <div class="cms-row-actions">
                        <?php if ($pageType !== 'home' && $smartBuilderReady && $page['status'] !== 'archived'): ?>
                            <a href="<?= e(cmsBuilderUrl($page) . '&view=sections') ?>" class="btn btn-sm btn-outline">ข้อมูลเดิม</a>
                        <?php endif; ?>
                        <a href="<?= e(cmsBuilderUrl($page)) ?>" class="btn btn-sm btn-outline">Visual Builder</a>
                        <?php if ($smartBuilderReady && $page['status'] !== 'archived'): ?>
                            <a href="<?= e(cmsBuilderUrl($page).'&mode=sidebar') ?>" class="btn btn-sm btn-outline">Sidebar Builder</a>
                        <?php endif; ?>
                        <a href="<?= e(smartPublicUrl($page)) ?>" class="btn btn-sm btn-outline" target="_blank"><i data-lucide="external-link" style="width:14px;height:14px"></i></a>
                        <?php if (empty($page['is_system'])): ?>
                            <form data-cms-api-form data-cms-confirm="ลบหน้านี้และ Section ทั้งหมด?" action="api_cms.php" method="POST">
                                <input type="hidden" name="action" value="delete_page">
                                <input type="hidden" name="page_id" value="<?= (int)$page['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger"><i data-lucide="trash-2" style="width:14px;height:14px"></i></button>
                            </form>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
            <?php if (empty($pages)): ?>
                <div class="empty-state cms-empty-state">
                    <i data-lucide="file-search" style="width:44px;height:44px"></i>
                    <p>ไม่พบหน้าตามเงื่อนไขที่ค้นหา</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

    </div></main>
<script src="<?= e(assetUrl('admin/js/admin.js')) ?>"></script>
<script>lucide.createIcons();</script>
</body></html>
