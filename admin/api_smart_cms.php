<?php
require_once __DIR__.'/../includes/functions.php';
require_once __DIR__.'/../includes/smart_renderer.php';

if (!isLoggedIn()) jsonResponse(['error'=>'กรุณาเข้าสู่ระบบ'],401);
if (!in_array($_SESSION['admin_role'] ?? '', ['admin','editor'],true)) jsonResponse(['error'=>'ไม่มีสิทธิ์จัดการเพจ'],403);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    jsonResponse(['error'=>'ใช้คำขอ POST'],405);
}
requireValidCsrfToken();
if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 800000) jsonResponse(['error'=>'เอกสารมีขนาดเกินกำหนด'],413);
$input = json_decode(file_get_contents('php://input',false,null,0,800001),true,64);
if (!is_array($input)) jsonResponse(['error'=>'รูปแบบคำขอไม่ถูกต้อง'],400);
$db = getDB();
if (!smartVisualReady($db)) jsonResponse(['error'=>'Smart CMS ยังไม่ได้ติดตั้ง'],503);
$id = (int)($input['page'] ?? 0);
$page = cmsGetPageById($db,$id);
if (!$page || $page['status'] === 'archived') jsonResponse(['error'=>'ไม่พบเพจที่แก้ไขได้'],404);
$action = $input['action'] ?? '';
if (!is_string($action)) jsonResponse(['error'=>'รูปแบบการทำงานไม่ถูกต้อง'],400);
$canRelease = $_SESSION['admin_role'] === 'admin';
if (in_array($action,['approve','release','disable'],true) && !$canRelease) jsonResponse(['error'=>'ผู้ดูแลระบบเป็นผู้เผยแพร่'],403);

$readState = static function (array $row) use ($db,$id,$page): array {
    $list = $db->prepare('SELECT v.id,v.event,v.created_at,v.starts_at,v.expires_at,u.fullname
                         FROM smart_versions v LEFT JOIN users u ON v.actor_id=u.id WHERE v.page_id=? ORDER BY v.id DESC LIMIT 50');
    $list->execute([$id]);
    $library = $db->query('SELECT id,label FROM smart_component_library ORDER BY id DESC LIMIT 200')->fetchAll();
    $document = cmsJsonDecode($row['draft']);
    $legacy = smartManagedPageKind($page) !== '' && empty($document['managedLayout']) ? smartDraftSections($db,$page,$row) : null;
    $document = smartPageDraft($document,$page,$legacy);
    $sidebar = smartSidebarContext();
    return ['revision'=>(int)$row['revision'],'document'=>$document,'stage'=>$row['stage'],'history'=>$list->fetchAll(),'library'=>$library,
        'sidebarDefaults'=>$sidebar['defaults'],'sidebarStarter'=>array_map(static fn(array $root): array => $root['children'],$sidebar['roots'])];
};

$validate = static function ($document, array $legacy, bool $library = false) use ($db,$page): array {
    $valid = smartValidate($document,$legacy,!$library,$library ? [] : $page);
    $check = static function (array $nodes) use (&$check,$db,$library): void {
        foreach ($nodes as $node) {
            if ($node['type'] === 'global_component' && ($library || !smartLibraryItem($db,$node['props']['reference']))) {
                throw new InvalidArgumentException('องค์ประกอบส่วนกลางนี้ไม่สามารถใช้งานได้');
            }
            $check($node['children']);
        }
    };
    $check($valid['nodes']);
    if (isset($valid['regions'])) $check(array_values($valid['regions']));
    return $valid;
};

try {
    $actor = (int)$_SESSION['admin_id'];
    $window = intdiv(time(),60);
    $rate = $db->prepare('INSERT INTO smart_change_limits VALUES (?,?,1)
                           ON DUPLICATE KEY UPDATE requests=IF(window_start=VALUES(window_start),requests+1,1),window_start=VALUES(window_start)');
    $rate->execute([$actor,$window]);
    $rate = $db->prepare('SELECT requests FROM smart_change_limits WHERE actor_id=?');
    $rate->execute([$actor]);
    if ((int)$rate->fetchColumn() > 180) jsonResponse(['error'=>'กรุณารอสักครู่แล้วลองใหม่'],429);

    if (in_array($action,['state','render','library_get'],true)) {
        $row = smartLoad($db,$id);
        if (!$row) jsonResponse(['error'=>'กรุณานำเข้าหน้าเดิมก่อน'],404);
        if ($action === 'state') jsonResponse($readState($row));
        if ($action === 'library_get') {
            $asset = smartLibraryItem($db,(int)($input['reference'] ?? 0));
            if (!$asset) jsonResponse(['error'=>'ไม่พบองค์ประกอบในคลัง'],404);
            jsonResponse(['document'=>$asset]);
        }
        $legacy = smartDraftSections($db,$page,$row);
        $document = $validate($input['document'] ?? null,$legacy);
        $result = ['html'=>smartRender($db,$page,$document,$legacy,editing:true,frozen:true)];
        if (isset($document['regions'])) {
            foreach (smartSidebarRootIds() as $side=>$_) {
                $result['regions'][$side] = smartRender($db,$page,$document,$legacy,editing:true,frozen:true,region:$side);
            }
        }
        jsonResponse($result);
    }

    $db->beginTransaction();
    $guard = $db->prepare("SELECT id FROM cms_pages WHERE id=? AND status<>'archived' FOR UPDATE");
    $guard->execute([$id]);
    if (!$guard->fetchColumn()) throw new InvalidArgumentException('ไม่พบเพจ');
    $row = smartLoad($db,$id,true);
    if ($action === 'import') {
        if (!$row) {
            $legacy = cmsGetSectionsByPageId($db,$id,true);
            $document = smartImportedDocument($legacy);
            if (smartManagedPageKind($page) !== '') {
                $document = smartPageDraft($document,$page,$legacy);
                unset($document['regions']);
                $document = $validate($document,$legacy);
            }
            $stmt = $db->prepare('INSERT INTO smart_documents (page_id,draft,legacy_sections) VALUES (?,?,?)');
            $stmt->execute([$id,cmsJsonEncode($document),cmsJsonEncode($legacy)]);
            smartVersion($db,$id,$document,'import');
            $db->prepare("INSERT INTO smart_builder_audit (page_id,actor_id,event,revision) VALUES (?,?,'import',1)")->execute([$id,$actor]);
        }
        $db->commit();
        jsonResponse($readState(smartLoad($db,$id)));
    }
    if (!$row || (int)$row['revision'] !== ($input['revision'] ?? null)) {
        $db->rollBack();
        jsonResponse(['error'=>'หน้านี้ถูกแก้จากอีกแท็บ กรุณาเปิดใหม่ก่อนบันทึก'],409);
    }
    $legacy = smartDraftSections($db,$page,$row);
    $document = cmsJsonDecode($row['draft']);
    $stage = $row['stage'];
    if ($action === 'library_save') {
        $label = $input['label'] ?? '';
        if (!is_string($label) || trim($label) === '') throw new InvalidArgumentException('กรุณาตั้งชื่อองค์ประกอบ');
        $asset = $validate($input['asset'] ?? null,[],true);
        if (!$asset['nodes']) throw new InvalidArgumentException('กรุณาเลือกองค์ประกอบที่จะบันทึก');
        $db->prepare('INSERT INTO smart_component_library (label,document,actor_id) VALUES (?,?,?)')
            ->execute([mb_substr(trim($label),0,160),cmsJsonEncode($asset),$actor]);
    } elseif (in_array($action,['save','checkpoint','review'],true)) {
        $next = $validate($input['document'] ?? null,$legacy);
        if (($document['managedLayout'] ?? false) === true && empty($next['managedLayout'])) {
            throw new InvalidArgumentException('รูปแบบหน้าเดิมไม่ตรงกัน กรุณาเปิดตัวแก้ไขใหม่');
        }
        if (!isset($document['regions']) && isset($next['regions'])) {
            $defaults = smartValidate(smartPageSidebarDraft($document,$page),$legacy,true,$page);
            if ($next['regions'] === $defaults['regions']) unset($next['regions']);
        }
        $modified = cmsJsonEncode($next) !== cmsJsonEncode(smartValidate($document,$legacy,true,$page));
        $document = $next;
        if ($action === 'review') $stage = 'review';
        elseif ($modified) $stage = 'draft';
        if ($action !== 'save') smartVersion($db,$id,$document,$action);
    } elseif ($action === 'sync_sections' && $page['page_type'] === 'home') {
        $known = array_fill_keys(array_column($legacy,'id'),true);
        $new = array_values(array_filter(cmsGetSectionsByPageId($db,$id,true),
            static fn(array $section): bool => !isset($known[$section['id']])));
        if (!$new) {
            $db->commit();
            jsonResponse($readState($row) + ['added'=>0]);
        }
        $legacy = array_merge($legacy,$new);
        $document['nodes'] = array_merge($document['nodes'],smartImportedDocument($new)['nodes']);
        $document = smartValidate($document,$legacy,true,$page);
        $stage = 'draft';
        $db->prepare('UPDATE smart_documents SET legacy_sections=? WHERE page_id=?')->execute([cmsJsonEncode($legacy),$id]);
        smartVersion($db,$id,$document,'checkpoint');
    } elseif ($action === 'restore') {
        $stmt = $db->prepare('SELECT document FROM smart_versions WHERE page_id=? AND id=?');
        $stmt->execute([$id,(int)($input['version'] ?? 0)]);
        $snapshot = $stmt->fetchColumn();
        if ($snapshot === false) throw new InvalidArgumentException('ไม่พบรุ่นของเพจนี้');
        $document = $validate(cmsJsonDecode($snapshot),$legacy);
        $stage = 'draft';
        smartVersion($db,$id,$document,'restore');
    } elseif ($action === 'approve') {
        if ($stage !== 'review') throw new InvalidArgumentException('กรุณาส่งฉบับร่างเข้าตรวจสอบก่อนอนุมัติ');
        $stage = 'approved';
        $version = smartVersion($db,$id,$document,'approve');
        $db->prepare('INSERT INTO smart_release_sections (version_id,sections) VALUES (?,?)')->execute([$version,cmsJsonEncode($legacy)]);
    } elseif ($action === 'release' || $action === 'disable') {
        if ($action === 'release' && $stage !== 'approved') throw new InvalidArgumentException('กรุณาอนุมัติฉบับร่างก่อนเผยแพร่');
        $readTime = static function ($value): ?string {
            if ($value === '' || $value === null) return null;
            if (!is_string($value)) throw new InvalidArgumentException('วันเวลาไม่ถูกต้อง');
            $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$value,new DateTimeZone('Asia/Bangkok'));
            if (!$date || $date->format('Y-m-d\TH:i') !== $value) throw new InvalidArgumentException('วันเวลาไม่ถูกต้อง');
            return $date->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        };
        $start = $action === 'release' ? ($readTime($input['start'] ?? '') ?? gmdate('Y-m-d H:i:s')) : gmdate('Y-m-d H:i:s');
        $end = $action === 'release' ? $readTime($input['end'] ?? '') : null;
        if ($end !== null && $end <= $start) throw new InvalidArgumentException('เวลาสิ้นสุดต้องอยู่หลังเวลาเริ่มเผยแพร่');
        $version = smartVersion($db,$id,$document,$action,$start,$end);
        if ($action === 'release') {
            $db->prepare('INSERT INTO smart_release_sections (version_id,sections) VALUES (?,?)')->execute([$version,cmsJsonEncode($legacy)]);
            $stage = 'draft';
        }
    } else {
        throw new InvalidArgumentException('ไม่พบการทำงานที่เลือก');
    }
    $stmt = $db->prepare('UPDATE smart_documents SET draft=?,stage=?,revision=revision+1 WHERE page_id=?');
    $stmt->execute([cmsJsonEncode($document),$stage,$id]);
    $db->prepare('INSERT INTO smart_builder_audit (page_id,actor_id,event,revision) VALUES (?,?,?,?)')
        ->execute([$id,$actor,$action,(int)$row['revision']+1]);
    $result = $readState(smartLoad($db,$id));
    $db->commit();
    if ($action === 'sync_sections') {
        $result['added'] = count($new);
        $_SESSION['home_workspace_sync_count'] = $result['added'];
    }
    jsonResponse($result);
} catch (InvalidArgumentException $error) {
    if ($db->inTransaction()) $db->rollBack();
    jsonResponse(['error'=>$error->getMessage()],422);
} catch (Throwable $error) {
    if ($db->inTransaction()) $db->rollBack();
    error_log('Smart CMS request failed: '.$error->getMessage());
    jsonResponse(['error'=>'ระบบบันทึกข้อมูลไม่ได้ กรุณาลองใหม่'],500);
}
