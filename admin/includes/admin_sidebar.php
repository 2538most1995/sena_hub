<?php
$renderAdminSidebar = static function (string $adminPage, string $adminUser): void {
$adminBase = BASE_URL . '/admin/';
$adminSite = getSettings(['site_name', 'site_logo']);
$adminSiteName = $adminSite['site_name'] ?? 'สกร.อำเภอเสนา';
$teacherWorkspace = isReportTeacher();
$isAdminRole = ($_SESSION['admin_role'] ?? '') === 'admin';
$workspaceLabel = $teacherWorkspace ? 'งานรายงานผล' : 'จัดการเว็บไซต์';
$workspaceStart = $teacherWorkspace ? 'reports.php' : 'index.php';
$navGroups = [
    '' => [
        ['index', 'ภาพรวม', 'layout-dashboard', 'แดชบอร์ด ศูนย์จัดการ dashboard'],
    ],
    'ข่าวและการสื่อสาร' => [
        ['news', 'ข่าวประชาสัมพันธ์', 'newspaper', 'ประกาศ เพิ่มข่าว'],
        ['news_layout', 'รูปแบบข่าวหน้าแรก', 'layout-grid', 'เทมเพลต ข่าวประชาสัมพันธ์ ดูตัวอย่าง'],
        ['facebook_posts', 'จัดการโพสต์ Facebook', 'list', 'เฟซบุ๊ก ข่าว หมวดหมู่ รูปปก'],
        ['facebook_news', 'เชื่อมต่อ Facebook', 'radio', 'เฟซบุ๊ก ฟีด ซิงก์ โทเคน'],
        ['newsletter', 'จดหมายข่าว', 'mail-open', 'newsletter'],
        ['articles', 'บทความ', 'book-open', 'article'],
        ['monthly_reports', 'รายงานผลประจำเดือน', 'bar-chart-3', 'รายงานประจำเดือน วิดีโอ ebook pdf ลิงก์'],
        ['procurement', 'ประกาศจัดซื้อจัดจ้าง', 'file-check-2', 'จัดซื้อจัดจ้าง พัสดุ ประกวดราคา ราคากลาง egp ita'],
        ['calendar', 'ปฏิทินงาน (JSON)', 'calendar-days', 'ปฏิทิน กิจกรรม แผนปฏิบัติงาน json คุณวุฒิ พัฒนาตนเอง ตลอดชีวิต'],
        ['contact_requests', 'ข้อความติดต่อ', 'inbox', 'แจ้งปัญหา สอบถาม contact telegram'],
    ],
    'หน้าเว็บและสื่อ' => [
        ['cms_pages', 'หน้าเว็บไซต์', 'panels-top-left', 'เพิ่มหน้า ข้อมูลพื้นฐาน cms', ['pages', 'basic_pages', 'homepage_sections']],
        ['cms_builder', 'แก้ไขหน้าแรก', 'layout-template', 'โครงสร้าง จัดวาง ตั้งค่า ฟอนต์ Smart CMS', ['smart_builder', 'smart_settings'], '?slug=home'],
        ['sidebar_builder', 'จัดการ Sidebar', 'panel-left', 'แถบข้าง เทมเพลต วิดเจ็ต', [], '?slug=home'],
        ['banners', 'แบนเนอร์', 'image', 'ภาพสไลด์ banner'],
        ['citizen_services', 'บริการด่วนประชาชน', 'landmark', 'บริการด่วน ประชาชน นักศึกษา สมัครเรียน ศูนย์บริการ แถบหน้าแรก citizen quick services'],
        ['cms_media', 'คลังสื่อ', 'gallery-horizontal-end', 'media library รูปภาพ อัปโหลด'],
        ['downloads', 'เอกสารและดาวน์โหลด', 'download', 'ไฟล์ download'],
        ['reports', 'รายงานผลดำเนินงาน', 'clipboard-list', 'รายงานการเรียนรู้ report', ['page_content', 'report_teachers']],
    ],
    'จัดการเว็บไซต์' => [
        ['menus', 'เมนูเว็บไซต์', 'list-tree', 'นำทาง navigation'],
        ['categories', 'หมวดหมู่', 'tags', 'category'],
        ['links', 'ลิงก์ด่วน', 'link', 'quick link ระบบสารสนเทศ'],
        ['personnel', 'บุคลากร (ผังโครงสร้าง)', 'users-round', 'บุคลากร ผังโครงสร้าง ครู ตำบล กลุ่มเรียน personnel'],
        ['sidebar_executives', 'ข้อมูลผู้บริหาร', 'users', 'ผู้บริหาร sidebar'],
    ],
];
if ($isAdminRole) {
    $navGroups['ดูแลระบบ'] = [
        ['settings', 'ตั้งค่าเว็บไซต์', 'settings', 'ข้อมูลหน่วยงาน โลโก้ แผนที่ ช่องทางติดต่อ settings'],
        ['gdrive_storage', 'คลังเก็บไฟล์ Google Drive', 'cloud-upload', 'google drive พื้นที่เซิร์ฟเวอร์ สำรองไฟล์ apps script sena_hub'],
        ['site_users', 'ผู้ใช้และสิทธิ์', 'shield', 'บัญชี ผู้ดูแล ครู บทบาท audit'],
    ];
}
if ($teacherWorkspace) {
    $navGroups = ['' => [['reports', 'รายงานผลการดำเนินงาน', 'clipboard-list', 'กิจกรรม โครงการ รายงานการเรียนรู้']]];
}
?>

<aside class="admin-sidebar" id="adminSidebar" aria-label="เมนู<?= e($workspaceLabel) ?>">
    <div class="sidebar-brand">
        <a class="workspace-brand" href="<?= e($adminBase . $workspaceStart) ?>">
            <span class="workspace-brand-mark" aria-hidden="true">
                <?php if (!empty($adminSite['site_logo'])): ?>
                    <img src="<?= e(BASE_URL . '/' . ltrim($adminSite['site_logo'], '/')) ?>" alt="" width="40" height="40">
                <?php else: ?>สกร<?php endif; ?>
            </span>
            <span><strong><?= e($workspaceLabel) ?></strong><small><?= e($adminSiteName) ?></small></span>
        </a>
        <button type="button" class="sidebar-close" id="sidebarClose" aria-label="ปิดเมนู"><i data-lucide="x" aria-hidden="true"></i></button>
    </div>
    <nav class="sidebar-menu" aria-label="<?= e($workspaceLabel) ?>">
        <div class="sidebar-search">
            <div class="sidebar-search-box">
                <i data-lucide="search" aria-hidden="true"></i>
                <input type="search" id="adminNavSearch" aria-label="ค้นหาเมนู" placeholder="ค้นหาเมนู" autocomplete="off">
            </div>
        </div>

        <?php foreach ($navGroups as $group => $items): ?>
            <div class="nav-group" data-nav-group>
                <?php if ($group !== ''): ?><h2><?= e($group) ?></h2><?php endif; ?>
                <div class="nav-group-links">
                    <?php foreach ($items as $item): ?>
                        <?php
                        [$page, $label, $icon, $terms] = $item;
                        $isActive = $adminPage === $page || in_array($adminPage, $item[4] ?? [], true);
                        ?>
                        <a href="<?= e($adminBase . $page . '.php' . ($item[5] ?? '')) ?>" class="sidebar-nav-link <?= $isActive ? 'active' : '' ?>" data-nav-search="<?= e($label . ' ' . $terms) ?>" <?= $isActive ? 'aria-current="page"' : '' ?>>
                            <i data-lucide="<?= e($icon) ?>" aria-hidden="true"></i><span><?= e($label) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
        <p class="workspace-nav-empty" id="adminNavEmpty" role="status" hidden>ไม่พบเมนูที่ค้นหา</p>
    </nav>
    <div class="workspace-account">
        <span class="workspace-account-icon" aria-hidden="true"><i data-lucide="user-round"></i></span>
        <span class="workspace-account-name"><?= e($adminUser) ?></span>
        <form method="post" action="<?= e($adminBase . 'login.php') ?>">
            <input type="hidden" name="form_action" value="logout">
            <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
            <button type="submit" aria-label="ออกจากระบบ" title="ออกจากระบบ"><i data-lucide="log-out" aria-hidden="true"></i></button>
        </form>
    </div>
</aside>
<?php
};
$renderAdminSidebar($adminPage, $adminUser);
?>
<button type="button" class="sidebar-overlay" id="sidebarOverlay" aria-label="ปิดเมนูด้านข้าง" tabindex="-1"></button>

<main class="admin-main">
    <header class="admin-header">
        <div class="header-title-group">
            <button type="button" class="mobile-toggle" id="mobileSidebarToggle" aria-label="เปิดเมนู" aria-controls="adminSidebar" aria-expanded="false"><i data-lucide="menu" aria-hidden="true"></i></button>
            <h1><?= e($adminTitle ?? 'จัดการเว็บไซต์') ?></h1>
        </div>
        <div class="header-actions">
            <a class="btn btn-outline btn-sm workspace-preview" href="<?= BASE_URL ?>/" target="_blank" rel="noopener noreferrer"><i data-lucide="external-link" aria-hidden="true"></i><span>ดูเว็บไซต์</span></a>
        </div>
    </header>
    <div class="admin-content">
