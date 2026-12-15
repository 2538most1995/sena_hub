<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$adminTitle = 'รูปแบบข่าวประชาสัมพันธ์หน้าแรก';
$adminLoadRichEditor = $adminLoadMediaPicker = false;
$url = buildAppUrl('admin/news_layout.php');
$previewUrl = buildAppUrl('admin/news_layout_preview.php');
$templates = homeNewsTemplates();
$active = publishedHomeNewsTemplate();
$canPublish = ($_SESSION['admin_role'] ?? '') === 'admin';
$message = $_SESSION['home_news_template_message'] ?? '';
unset($_SESSION['home_news_template_message']);
$error = '';

$options = publishedHomeNewsOptions();
$candidate = normalizeHomeNewsTemplate($_GET['template'] ?? '');
$selection = isset($templates[$candidate]) ? $candidate : (isset($templates[$active]) ? $active : HOME_NEWS_DEFAULT);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrfToken();
    $action = $_POST['action'] ?? 'preview';
    $requested = normalizeHomeNewsTemplate($_POST['template'] ?? '');
    $selection = isset($templates[$requested]) ? $requested : $selection;
    $options = isset($_POST['options']) ? homeNewsDisplayOptions($_POST['options']) : $options;
    if ($action === 'restore' || $action === 'publish') {
        if (!$canPublish) { http_response_code(403); exit('ไม่มีสิทธิ์เผยแพร่รูปแบบข่าว'); }
        if ($action === 'restore' || isset($templates[$requested])) {
            $next = $action === 'restore' ? '' : $selection;
            $sql = "INSERT INTO settings (setting_key, setting_value) VALUES ('home_news_template', ?)";
            $values = [$next];
            if (homeNewsTemplateUsesOptions($next)) {
                $sql .= ", ('home_news_layout_options', ?)";
                $values[] = json_encode($options, JSON_THROW_ON_ERROR);
            }
            getDB()->prepare($sql . ' ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)')->execute($values);
            $_SESSION['home_news_template_message'] = $next === '' ? 'ใช้รูปแบบจาก Builder เดิมแล้ว' : 'เผยแพร่รูปแบบ “' . $templates[$next]['label'] . '” แล้ว';
            header('Location: ' . $url . ($next !== '' ? '?template=' . rawurlencode($next) : ''), true, 303);
            exit;
        }
        http_response_code(422);
        $error = 'กรุณาเลือกรูปแบบข่าวจากรายการ';
    }
}

$device = in_array($_GET['device'] ?? '', ['mobile','tablet'], true) ? $_GET['device'] : 'desktop';
$showOptions = homeNewsTemplateUsesOptions($selection);
$previewParams = ['template'=>$selection];
if ($showOptions) $previewParams['options'] = $options;
$previewQuery = http_build_query($previewParams);
$classicTemplates = array_filter($templates,static fn(array $info) => isset($info['classic']));
$templateGroups = [
    'เทมเพลตเดิม 10 แบบ' => $classicTemplates,
    'เทมเพลตใหม่ 15 แบบ' => array_diff_key($templates,$classicTemplates),
];
include __DIR__ . '/includes/admin_header.php';
include __DIR__ . '/includes/admin_sidebar.php';
?>
<div class="news-style-settings" data-news-style-settings data-preview-url="<?= e($previewUrl) ?>">
    <?php if ($message): ?><p role="status" class="alert alert-success"><?= e($message) ?></p><?php endif; ?>
    <?php if ($error): ?><p role="alert" class="alert alert-danger" data-persistent-alert><?= e($error) ?></p><?php endif; ?>
    <div class="news-style-heading">
        <div><p>หน้าแรก / ข่าวประชาสัมพันธ์</p><h2>เลือกรูปแบบการนำเสนอข่าว</h2></div>
        <a class="btn btn-outline" href="<?= e(BASE_URL . '/#news') ?>" target="_blank" rel="noopener">เปิดข่าวบนหน้าแรก</a>
    </div>
    <div class="news-style-workspace">
        <form action="<?= e($url) ?>" method="post" id="home-news-options" class="card news-style-options" data-news-style-options>
            <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
            <fieldset class="news-style-display" data-news-display-options <?= $showOptions ? '' : 'hidden disabled' ?>>
                <legend>ตั้งค่าการแสดงผล</legend>
                <label>จำนวนข่าวสูงสุด <input class="form-control" name="options[limit]" type="number" min="1" max="8" required value="<?= $options['limit'] ?>"></label>
                <label>จำนวนคอลัมน์ <input class="form-control" name="options[columns]" type="number" min="1" max="3" required value="<?= $options['columns'] ?>"></label>
                <label>สีหลัก <input name="options[accent]" type="color" value="<?= e($options['accent']) ?>"></label>
                <?php foreach (homeNewsMetadataLabels() as $key=>$label): ?>
                    <input type="hidden" name="options[<?= e($key) ?>]" value="0">
                    <label><input type="checkbox" name="options[<?= e($key) ?>]" value="1" <?= $options[$key] ? 'checked' : '' ?>> <?= e($label) ?></label>
                <?php endforeach; ?>
            </fieldset>
            <?php foreach ($templateGroups as $group => $groupTemplates): ?>
                <fieldset class="news-style-template-group">
                    <legend><?= e($group) ?></legend>
                    <div class="news-style-choices">
                        <?php foreach ($groupTemplates as $key => $info): ?>
                            <label class="news-style-choice">
                                <input type="radio" name="template" value="<?= e($key) ?>" data-label="<?= e($info['label']) ?>" data-display-options="<?= isset($info['classic']) ? 'false' : 'true' ?>" <?= $key === $selection ? 'checked' : '' ?>>
                                <span class="news-style-diagram news-style-diagram-<?= e($info['classic'] ?? $key) ?>" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
                                <span><strong><?= e($info['label']) ?></strong><small><?= e($info['description']) ?></small></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
            <?php endforeach; ?>
            <noscript><button class="btn btn-outline" type="submit">ดูตัวอย่างรูปแบบที่เลือก</button></noscript>
        </form>
        <section class="card news-style-preview" aria-labelledby="news-style-preview-title">
            <div class="news-style-preview-bar">
                <div>
                    <h3 id="news-style-preview-title">ตัวอย่างจากข่าวจริง</h3>
                    <p>เผยแพร่อยู่ <strong><?= e($templates[$active]['label'] ?? 'รูปแบบจาก Builder เดิม') ?></strong></p>
                </div>
                <label class="news-style-device">ขนาดหน้าจอ
                    <select id="news-style-device" class="form-control">
                        <option value="desktop">คอมพิวเตอร์</option>
                        <option value="tablet" <?= $device === 'tablet' ? 'selected' : '' ?>>แท็บเล็ต</option>
                        <option value="mobile" <?= $device === 'mobile' ? 'selected' : '' ?>>มือถือ</option>
                    </select>
                </label>
            </div>
            <div class="news-style-stage" data-news-style-stage data-device="<?= e($device) ?>">
                <iframe title="ตัวอย่างรูปแบบข่าวหน้าแรก" data-news-style-frame
                    src="<?= e($previewUrl . '?' . $previewQuery) ?>"></iframe>
            </div>
            <div class="news-style-publish-bar">
                <p role="status" data-news-style-status>กำลังดู <strong><?= e($templates[$selection]['label']) ?></strong></p>
                <?php if ($canPublish): ?>
                    <div class="news-style-publish">
                        <button form="home-news-options" type="submit" name="action" value="publish" class="btn btn-primary" data-news-publish-button>เผยแพร่รูปแบบนี้</button>
                        <?php if ($active !== ''): ?>
                            <button form="home-news-options" formnovalidate type="submit" class="btn btn-outline" name="action" value="restore" data-confirm="กลับไปใช้รูปแบบจาก Builder เดิมหรือไม่">ใช้รูปแบบจาก Builder</button>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </div>
</div>
    </div>
</main>
<script defer src="<?= e(assetUrl('admin/js/news-layout.js')) ?>"></script>
<script src="<?= e(assetUrl('admin/js/admin.js')) ?>"></script>
<script>window.lucide?.createIcons();</script>
</body>
</html>
