<?php
$homeWorkspaceUrl = buildAppUrl('admin/cms_builder.php?slug=home');
$homeWorkspaceTabs = [
    'layout' => ['Visual Builder', $homeWorkspaceUrl],
    'sections' => ['แก้ไขข้อมูลเดิม', $homeWorkspaceUrl . '&view=sections'],
    'settings' => ['ตั้งค่าและข้อมูล', $homeWorkspaceUrl . '&view=settings'],
];
?>
<nav class="home-workspace-nav" aria-label="เครื่องมือจัดการหน้าแรก">
    <?php foreach ($homeWorkspaceTabs as $tab => [$label,$tabUrl]): ?>
        <a href="<?= e($tabUrl) ?>"<?= $homeWorkspaceTab === $tab ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
</nav>
