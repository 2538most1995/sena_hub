<?php
require_once __DIR__.'/../includes/functions.php';
require_once __DIR__.'/../includes/smart_documents.php';
require_once __DIR__.'/../includes/smart_sources.php';
require_once __DIR__.'/../includes/smart_links.php';
require_once __DIR__.'/../includes/sena_operations.php';
requireLogin();
$db = getDB();
if (!smartAvailable($db)) { http_response_code(503); exit('Smart CMS ยังไม่ได้ติดตั้ง'); }
$admin = ($_SESSION['admin_role'] ?? '') === 'admin';
$url = buildAppUrl('admin/cms_builder.php?slug=home&view=settings');
$key = static fn($value) => is_string($value) && preg_match('/^[a-z][a-z0-9-]{0,63}$/D',$value) ? $value : '';
$types = $db->query('SELECT slug,label,fields FROM smart_content_types ORDER BY label,slug')->fetchAll();
$typeMap = array_column($types,null,'slug');
$type = $key($_GET['type'] ?? '');
$entryId = (int)($_GET['entry'] ?? 0);
$entry = [];
$message = $_SESSION['smart_settings_message'] ?? '';
unset($_SESSION['smart_settings_message']);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrfToken();
    $action = $_POST['action'] ?? '';
    $type = $key($_POST['type'] ?? '');
    try {
        $db->beginTransaction();
        if ($action === 'theme' && $admin) {
            $stmt = $db->prepare('INSERT INTO settings (setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
            foreach (array_diff_key(smartThemeFields(), array_flip(['seoTitle','description','layout'])) as $name=>$schema) $stmt->execute(['smart_theme_'.$name, smartValue($_POST[$name] ?? '',$schema)]);
            foreach (['home','other'] as $scope) {
                foreach (smartTypographyFields() as $field=>$schema) {
                    $stmt->execute(['smart_theme_'.$scope.'_'.$field,smartValue($_POST['typography'][$scope][$field] ?? '',$schema)]);
                }
            }
            foreach (['header','footer'] as $zone) {
                $pageId = max(0,(int)($_POST[$zone.'_page'] ?? 0));
                if ($pageId && !cmsGetPageById($db,$pageId)) throw new InvalidArgumentException('ไม่พบเพจที่เลือก');
                $stmt->execute(['smart_'.$zone.'_page',$pageId]);
            }
            if (senaOperationsReady($db)) senaAudit($db,'theme');
        } elseif ($action === 'type' && $admin) {
            $label = cmsCleanText($_POST['label'] ?? '',160);
            $fields = [];
            foreach (preg_split('/\R/u',(string)($_POST['fields'] ?? ''),-1,PREG_SPLIT_NO_EMPTY) as $line) {
                [$slug,$name,$format] = array_pad(array_map('trim',explode('|',$line,3)),3,'');
                if (!$key($slug) || $name === '' || isset($fields[$slug]) || !in_array($format,['text','textarea','url','number'],true) || count($fields)>=30) {
                    throw new InvalidArgumentException('ตรวจสอบรหัส ชื่อ และชนิดของแต่ละฟิลด์');
                }
                $fields[$slug] = smartField(mb_substr($name,0,100),$format);
            }
            if (!$type || $label === '' || !$fields) throw new InvalidArgumentException('กรอกรหัส ชื่อ และอย่างน้อยหนึ่งฟิลด์');
            $stmt = $db->prepare('INSERT INTO smart_content_types (slug,label,fields) VALUES (?,?,?) ON DUPLICATE KEY UPDATE label=VALUES(label),fields=VALUES(fields)');
            $stmt->execute([$type,$label,cmsJsonEncode($fields)]);
        } elseif ($action === 'source' && $admin) {
            $source = $key($_POST['source'] ?? '');
            $address = activityReportText($_POST,'url');
            if (!$source) throw new InvalidArgumentException('ระบุรหัส API');
            smartSourceHost($address);
            $mapping = [];
            foreach (['items','title','text','url','image','alt','year','category'] as $field) {
                $mapping[$field] = cmsCleanText($_POST['mapping'][$field] ?? '',80);
            }
            if ($mapping['title'] === '') throw new InvalidArgumentException('ระบุฟิลด์ชื่อรายการ');
            $stmt = $db->prepare('INSERT INTO smart_sources (slug,url,mapping) VALUES (?,?,?) ON DUPLICATE KEY UPDATE url=VALUES(url),mapping=VALUES(mapping)');
            $stmt->execute([$source,$address,cmsJsonEncode($mapping)]);
        } elseif ($action === 'refresh' && $admin) {
            $db->commit();
            $source = $key($_POST['source'] ?? '');
            $stmt = $db->prepare('SELECT * FROM smart_sources WHERE slug=?');
            $stmt->execute([$source]);
            $row = $stmt->fetch();
            if (!$row) throw new InvalidArgumentException('ไม่พบ API ที่ระบุ');
            try {
                $items = smartFetchSource($row['url'],cmsJsonDecode($row['mapping']));
                $db->prepare('UPDATE smart_sources SET items=?,refreshed_at=UTC_TIMESTAMP(),problem=NULL WHERE slug=? AND url=? AND CAST(mapping AS CHAR)=?')
                    ->execute([cmsJsonEncode($items),$source,$row['url'],$row['mapping']]);
            } catch (Throwable $error) {
                $db->prepare('UPDATE smart_sources SET problem=? WHERE slug=?')->execute(['อัปเดต API ไม่สำเร็จ',$source]);
                throw new InvalidArgumentException('อัปเดต API ไม่สำเร็จ ข้อมูลครั้งล่าสุดยังแสดงได้');
            }
        } elseif (($action === 'entry' || ($action === 'remove' && $admin)) && isset($typeMap[$type])) {
            $entryId = (int)($_POST['entry'] ?? 0);
            if ($entryId > 0) {
                $stmt = $db->prepare('SELECT * FROM smart_content_entries WHERE id=? AND type_slug=? FOR UPDATE');
                $stmt->execute([$entryId,$type]);
                $entry = $stmt->fetch();
                if (!$entry) throw new InvalidArgumentException('ไม่พบรายการในประเภทนี้');
            }
            if ($action === 'remove') {
                // Unpublish and retain the record for recovery.
                $db->prepare('UPDATE smart_content_entries SET is_published=0 WHERE id=? AND type_slug=?')->execute([$entryId,$type]);
            } else {
                $fields = cmsJsonDecode($entry['fields'] ?? '{}');
                $values = [$type,cmsCleanText($_POST['title'] ?? '',250),cmsCleanText($_POST['category'] ?? '',120),cmsCleanText($_POST['year'] ?? '',20)];
                if ($values[1] === '') throw new InvalidArgumentException('กรอกชื่อรายการ');
                foreach (cmsJsonDecode($typeMap[$type]['fields']) as $name=>$schema) {
                    $input = $_POST['field'][$name] ?? '';
                    if ($schema['type'] === 'number') {
                        if ($input !== '' && filter_var($input,FILTER_VALIDATE_FLOAT) === false) throw new InvalidArgumentException('กรอกตัวเลขให้ถูกต้อง');
                        $fields[$name] = $input === '' ? '' : (float)$input;
                    } else $fields[$name] = smartValue($input,$schema);
                }
                $values[] = cmsJsonEncode($fields);
                $values[] = $admin ? (int)isset($_POST['publish']) : (int)($entry['is_published'] ?? 0);
                if ($entryId > 0) {
                    $stmt = $db->prepare('UPDATE smart_content_entries SET type_slug=?,title=?,category=?,fiscal_year=?,fields=?,is_published=? WHERE id=?');
                    $stmt->execute([...$values,$entryId]);
                } else {
                    $stmt = $db->prepare('INSERT INTO smart_content_entries (type_slug,title,category,fiscal_year,fields,is_published) VALUES (?,?,?,?,?,?)');
                    $stmt->execute($values);
                }
            }
        } else {
            http_response_code(403);
            throw new InvalidArgumentException('ไม่มีสิทธิ์ทำรายการนี้');
        }
        if ($db->inTransaction()) $db->commit();
        $_SESSION['smart_settings_message'] = 'บันทึกแล้ว';
        header('Location: '.$url.($type ? '&type='.rawurlencode($type) : ''),true,303);
        exit;
    } catch (InvalidArgumentException $exception) {
        if ($db->inTransaction()) $db->rollBack();
        $error = $exception->getMessage();
    }
}
$entries = [];
if (isset($typeMap[$type])) {
    $stmt = $db->prepare('SELECT * FROM smart_content_entries WHERE type_slug=? ORDER BY id DESC LIMIT 150');
    $stmt->execute([$type]);
    $entries = $stmt->fetchAll();
    foreach ($entries as $row) if ((int)$row['id'] === $entryId) $entry = $row;
}
$history = $db->query('SELECT v.event,v.created_at,v.starts_at,v.expires_at,p.title,u.fullname FROM smart_versions v
                        JOIN cms_pages p ON p.id=v.page_id LEFT JOIN users u ON u.id=v.actor_id ORDER BY v.id DESC LIMIT 40')->fetchAll();
$facebook = getFacebookNewsState($db,false);
$theme = smartGlobalTheme();
$slotSettings = getSettings(['smart_header_page','smart_footer_page']);
$slotPages = $admin ? $db->query("SELECT id,title FROM cms_pages WHERE status <> 'archived' ORDER BY title")->fetchAll() : [];
$linkScan = isset($_GET['check-links']) ? smartBrokenInternalLinks($db) : null;
$sources = $db->query('SELECT slug, refreshed_at, problem FROM smart_sources ORDER BY slug')->fetchAll();
$adminTitle = 'แก้ไขหน้าแรก';
$homeWorkspaceTab = 'settings';
$adminLoadMediaPicker = $adminLoadRichEditor = false;
include __DIR__.'/includes/admin_header.php';
include __DIR__.'/includes/admin_sidebar.php';
?>
<?php include __DIR__.'/includes/home_workspace_nav.php'; ?>
<h2 style="margin-bottom:12px">ตั้งค่าและข้อมูลเว็บไซต์</h2>
<?php if ($message): ?><p class="alert alert-success" role="status"><?= e($message) ?></p><?php endif; ?>
<?php if ($error): ?><p class="alert alert-danger" role="alert"><?= e($error) ?></p><?php endif; ?>
<?php $csrf = getCsrfToken(); ?>
<section class="card">
    <div class="card-header"><h2>สถานะระบบและแหล่งข้อมูล</h2></div>
    <div class="card-body">
        <p>MySQL เชื่อมต่อแล้ว · <?= count(smartRegistry())-1 ?> องค์ประกอบ</p>
        <p>Facebook <?= empty($facebook['enabled']) ? 'ปิดใช้งาน' : 'เปิดใช้งาน' ?> · <?= e(facebookNewsSyncTime((int)($facebook['last_synced_at'] ?? $facebook['synced_at'] ?? 0))) ?></p>
        <a class="btn btn-outline" href="<?= e(buildAppUrl('admin/facebook_news.php')) ?>">สถานะและการเชื่อมต่อ Facebook</a>
        <p style="margin-top:12px">ใน Builder เลือกแหล่งเดิม เช่น ข่าว เอกสาร ผู้บริหาร หรือใช้รหัสประเภทข้อมูลที่กำหนดเองด้านล่าง</p>
        <?php foreach ($sources as $source): ?>
            <form method="post" style="margin-top:8px">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"><input type="hidden" name="source" value="<?= e($source['slug']) ?>">
                <strong><?= e($source['slug']) ?></strong> · <?= e($source['problem'] ?: ($source['refreshed_at'] ? $source['refreshed_at'].' UTC' : 'ยังไม่ได้ดึงข้อมูล')) ?>
                <?php if ($admin): ?><button class="btn btn-sm btn-outline" name="action" value="refresh">อัปเดตข้อมูล</button><?php endif; ?>
            </form>
        <?php endforeach; ?>
        <?php if ($admin): ?>
        <details style="margin-top:12px">
            <summary>ตั้งค่าแหล่ง API</summary>
            <form method="post" style="margin-top:10px">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"><input type="hidden" name="action" value="source">
                <p>ใช้ JSON จากโดเมนที่กำหนดใน SMART_CMS_API_HOSTS แล้วเลือกอัปเดตข้อมูล</p>
                <label class="form-group">รหัส API <input class="form-control" name="source" required></label>
                <label class="form-group">URL <input class="form-control" name="url" type="url" required></label>
                <div class="form-row">
                <?php foreach (['items'=>'รายการ (ว่างสำหรับอาร์เรย์ระดับบน)','title'=>'ชื่อรายการ','text'=>'รายละเอียด','url'=>'ลิงก์','image'=>'รูปภาพ','alt'=>'คำอธิบายรูป','year'=>'ปีงบประมาณ','category'=>'หมวด'] as $key=>$label): ?>
                    <label class="form-group"><?= e($label) ?> <input class="form-control" name="mapping[<?= e($key) ?>]" <?= $key==='title'?'required':'' ?>></label>
                <?php endforeach; ?>
                </div>
                <button class="btn btn-primary">บันทึกแหล่ง API</button>
            </form>
        </details>
        <?php endif; ?>
    </div>
</section>
<?php if ($admin): ?>
<section class="card">
    <div class="card-header"><h2>รูปแบบเว็บไซต์</h2></div>
    <link rel="stylesheet" href="<?= e(assetUrl('css/smart-fonts/fonts.css')) ?>">
    <form class="card-body" method="post" id="smart-theme-form">
        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"><input type="hidden" name="action" value="theme">
        <h3>ค่าเริ่มต้นของ Smart Builder</h3>
        <div class="form-row">
        <?php foreach (array_diff_key(smartThemeFields(), array_flip(['seoTitle','description','layout'])) as $name=>$schema): ?>
            <label class="form-group"><?= e($schema['label']) ?>
                <?php if ($schema['type'] === 'select'): ?>
                <select class="form-control" name="<?= e($name) ?>">
                    <?php foreach ($schema['choices'] as $value=>$label): ?>
                    <option value="<?= e($value) ?>" <?= $theme[$name]===$value ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php elseif ($schema['type'] === 'scale'): ?>
                    <input class="form-control" name="<?= e($name) ?>" type="number" min="75" max="160" value="<?= e(rtrim($theme[$name],'%')) ?>" placeholder="100">
                <?php else: ?><input class="form-control" name="<?= e($name) ?>" value="<?= e($theme[$name]) ?>" pattern="#[0-9A-Fa-f]{6}" placeholder="#194880"><?php endif; ?>
            </label>
        <?php endforeach; ?>
        </div>
        <?php foreach (['home'=>'หน้าแรก','other'=>'หน้าอื่น ๆ'] as $scope=>$label): ?>
            <?php $typography = smartSiteTypography(getSettings(),$scope); ?>
            <fieldset class="form-group smart-scope-typography" data-typography-scope="<?= e($scope) ?>">
                <legend><?= e($label) ?></legend>
                <div class="form-row">
                    <label class="form-group">แบบอักษร
                        <select class="form-control" data-typography-field="font" name="typography[<?= e($scope) ?>][font]">
                            <?php foreach (smartTypographyFields()['font']['choices'] as $value=>$name): ?>
                                <option value="<?= e($value) ?>" <?= $typography['font'] === $value ? 'selected' : '' ?>><?= e($value === '' ? 'ฟอนต์เดิม' : $name) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="form-group">ขนาดตัวอักษร (%) <input class="form-control" data-typography-field="size" type="number" min="75" max="160" placeholder="100" name="typography[<?= e($scope) ?>][fontScale]" value="<?= e(rtrim($typography['fontScale'],'%')) ?>"></label>
                    <label class="form-group">สีตัวอักษร <input class="form-control" data-typography-field="color" pattern="#[0-9A-Fa-f]{6}" placeholder="#122b48" name="typography[<?= e($scope) ?>][textColor]" value="<?= e($typography['textColor']) ?>"></label>
                </div>
                <div data-typography-sample style="overflow-wrap:anywhere"><strong>ข่าวประชาสัมพันธ์</strong><p>ศูนย์ส่งเสริมการเรียนรู้ระดับอำเภอเสนา</p></div>
            </fieldset>
        <?php endforeach; ?>
        <fieldset class="form-group" style="border:1px solid var(--admin-border);padding:12px 16px;border-radius:8px">
            <legend>ตัวอย่างฟอนต์ก่อนบันทึก</legend>
            <div id="smart-theme-sample" style="overflow-wrap:anywhere">
                <strong style="font-size:1.6em">ข่าวประชาสัมพันธ์</strong>
                <p>ศูนย์ส่งเสริมการเรียนรู้ระดับอำเภอเสนา จังหวัดพระนครศรีอยุธยา</p>
            </div>
        </fieldset>
        <div class="form-row">
        <?php foreach (['header'=>'เพจสำหรับส่วนหัวเสริม','footer'=>'เพจสำหรับส่วนท้ายเสริม'] as $zone=>$label): ?>
            <label class="form-group"><?= e($label) ?>
                <select class="form-control" name="<?= e($zone) ?>_page">
                    <option value="0">ใช้โครงเดิม</option>
                    <?php foreach ($slotPages as $option): ?>
                        <option value="<?= (int)$option['id'] ?>" <?= (int)($slotSettings['smart_'.$zone.'_page'] ?? 0)===(int)$option['id']?'selected':'' ?>><?= e($option['title']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        <?php endforeach; ?>
        </div>
        <button class="btn btn-primary">บันทึกรูปแบบเว็บไซต์</button>
    </form>
    <script>
    (() => {
        const themeForm = document.getElementById('smart-theme-form');
        const sample = document.getElementById('smart-theme-sample');
        const fontFamilies = new Map(<?= json_encode(array_map(
            static fn (string $font) => [$font, smartFontStack($font ?: 'IBM Plex Sans Thai')],
            array_keys(smartTypographyFields()['font']['choices'])
        ), JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR) ?>);
        const updateSample = () => {
            sample.style.fontFamily = fontFamilies.get(themeForm.elements.namedItem('font').value) || '';
            sample.style.fontSize = (themeForm.elements.namedItem('fontScale').value || '100') + '%';
            sample.style.color = themeForm.elements.namedItem('textColor').value;
            themeForm.querySelectorAll('[data-typography-scope]').forEach(scope => {
                const get = name => scope.querySelector('[data-typography-field="' + name + '"]').value;
                const preview = scope.querySelector('[data-typography-sample]');
                preview.style.fontFamily = fontFamilies.get(get('font')) || '';
                preview.style.fontSize = (get('size') || '100') + '%';
                preview.style.color = get('color');
            });
        };
        themeForm.addEventListener('input', updateSample);
        updateSample();
    })();
    </script>
</section>
<section class="card">
    <div class="card-header"><h2>ตรวจลิงก์ภายในเว็บไซต์</h2><a class="btn btn-outline" href="<?= e($url.'&check-links=1#smart-links') ?>">ตรวจลิงก์ภายใน</a></div>
    <div class="card-body" id="smart-links">
        <?php if ($linkScan === null): ?><p>ตรวจเส้นทางจากเมนู ลิงก์ด่วน และองค์ประกอบที่เผยแพร่</p>
        <?php elseif (!$linkScan): ?><p role="status">ไม่พบเส้นทางที่หายไปในส่วนที่ตรวจ</p>
        <?php else: ?><ul><?php foreach ($linkScan as $broken): ?><li><?= e($broken['title']) ?> · <?= e($broken['url']) ?></li><?php endforeach; ?></ul><?php endif; ?>
    </div>
</section>
<section class="card">
    <div class="card-header"><h2>ประเภทเนื้อหาและฟิลด์กำหนดเอง</h2></div>
    <form class="card-body" method="post">
        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"><input type="hidden" name="action" value="type">
        <label class="form-group">รหัสประเภท <input class="form-control" name="type" value="<?= e($type) ?>" required placeholder="learning-centers"></label>
        <label class="form-group">ชื่อประเภท <input class="form-control" name="label" value="<?= e($typeMap[$type]['label'] ?? '') ?>" required></label>
        <?php $lines = []; foreach (cmsJsonDecode($typeMap[$type]['fields'] ?? '{}') as $slug=>$field) $lines[] = $slug.' | '.$field['label'].' | '.$field['type']; ?>
        <label class="form-group">ฟิลด์ รูปแบบ รหัส | ชื่อ | text, textarea, url หรือ number
            <textarea class="form-control" name="fields" rows="5" required placeholder="summary | รายละเอียด | textarea&#10;url | ลิงก์ | url"><?= e(implode("\n",$lines)) ?></textarea>
        </label>
        <button class="btn btn-primary">บันทึกประเภทเนื้อหา</button>
    </form>
</section>
<?php endif; ?>
<section class="card">
    <div class="card-header"><h2>รายการข้อมูล</h2></div>
    <div class="card-body">
        <form class="form-row" method="get">
            <label class="form-group">เลือกประเภท
                <select class="form-control" name="type"><option value="">เลือกประเภท</option>
                <?php foreach ($types as $t): ?>
                    <option value="<?= e($t['slug']) ?>" <?= $type===$t['slug']?'selected':'' ?>><?= e($t['label']) ?></option>
                <?php endforeach; ?>
                </select>
            </label>
            <div><button class="btn btn-outline">แสดงรายการ</button></div>
        </form>
        <?php if (isset($typeMap[$type])): ?>
        <ul style="margin:8px 0 16px">
            <?php foreach ($entries as $item): ?>
                <li><a href="<?= e($url.'&'.http_build_query(['type'=>$type,'entry'=>$item['id']])) ?>"><?= e($item['title']) ?></a> · <?= $item['is_published']?'เผยแพร่':'ฉบับร่าง' ?></li>
            <?php endforeach; ?>
        </ul>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"><input type="hidden" name="type" value="<?= e($type) ?>">
            <input type="hidden" name="entry" value="<?= (int)($entry['id'] ?? 0) ?>">
            <label class="form-group">ชื่อรายการ <input class="form-control" name="title" value="<?= e($entry['title'] ?? '') ?>" required></label>
            <div class="form-row">
                <label class="form-group">หมวดหมู่ <input class="form-control" name="category" value="<?= e($entry['category'] ?? '') ?>"></label>
                <label class="form-group">ปีงบประมาณ <input class="form-control" name="year" value="<?= e($entry['fiscal_year'] ?? '') ?>"></label>
            </div>
            <?php $data = cmsJsonDecode($entry['fields'] ?? '{}'); foreach (cmsJsonDecode($typeMap[$type]['fields']) as $slug=>$field): ?>
                <label class="form-group"><?= e($field['label']) ?>
                <?php if ($field['type']==='textarea'): ?><textarea class="form-control" name="field[<?= e($slug) ?>]"><?= e($data[$slug] ?? '') ?></textarea>
                <?php else: ?><input class="form-control" name="field[<?= e($slug) ?>]" value="<?= e($data[$slug] ?? '') ?>" <?= $field['type']==='number'?'inputmode="decimal"':'' ?>>
                <?php endif; ?></label>
            <?php endforeach; ?>
            <?php if ($admin): ?><label style="display:block;margin:10px 0"><input type="checkbox" name="publish" <?= !empty($entry['is_published'])?'checked':'' ?>> เผยแพร่</label><?php endif; ?>
            <button class="btn btn-primary" name="action" value="entry">บันทึกรายการ</button>
            <?php if ($entry && $admin): ?><button class="btn btn-outline" name="action" value="remove" formnovalidate>นำออกจากรายการสาธารณะ</button><?php endif; ?>
            <?php if ($entry): ?><a class="btn btn-outline" href="<?= e($url.'&type='.$type) ?>">เพิ่มรายการใหม่</a><?php endif; ?>
        </form>
        <?php endif; ?>
    </div>
</section>
<section class="card">
    <div class="card-header"><h2>ประวัติการเปลี่ยนเพจ</h2></div>
    <div class="card-body" style="overflow:auto">
        <?php if (!$history): ?><p>ยังไม่มีการเปลี่ยนเพจ</p><?php else: ?>
        <table class="data-table"><thead><tr><th>เพจ</th><th>รายการ</th><th>ผู้ดำเนินการ</th><th>เวลาบันทึก</th></tr></thead>
        <tbody><?php foreach ($history as $event): ?><tr><td><?= e($event['title']) ?></td><td><?= e($event['event']) ?></td><td><?= e($event['fullname'] ?? '—') ?></td><td><?= e($event['created_at']) ?></td></tr><?php endforeach; ?></tbody></table>
        <?php endif; ?>
    </div>
</section>
    </div>
</main>
<script src="<?= e(assetUrl('admin/js/admin.js')) ?>"></script><script>window.lucide?.createIcons()</script>
</body></html>
