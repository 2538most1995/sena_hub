<?php
require_once __DIR__ . '/smart_registry.php';
require_once __DIR__ . '/smart_visual_schema.php';

function smartAvailable(PDO $db): bool {
    return cmsTableExists($db, 'smart_documents');
}

function smartUrl(mixed $input): string {
    if (!is_string($input)) return '';
    $url = trim($input);
    if (preg_match('~[\x00-\x20\x7f\\\\]~', $url)) return '';
    if (str_starts_with($url, '#') && preg_match('~^#[\p{L}\p{N}_-]*$~u', $url)) return $url;
    if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
        return BASE_URL !== '' && str_starts_with($url, BASE_URL . '/') ? $url : BASE_URL . $url;
    }
    if (preg_match('~^uploads/[\p{L}\p{N}_.%/-]+$~u', $url) && !str_contains($url, '..')) return BASE_URL . '/' . $url;
    $parts = parse_url($url);
    return ($parts['scheme'] ?? '') === 'https' && !empty($parts['host']) && !isset($parts['user']) ? $url : '';
}

function smartValue(mixed $value, array $schema): mixed {
    $type = $schema['type'];
    if (in_array($type,['optional_number','sidebar_width','sidebar_size'],true)) {
        $bounds = match ($type) {
            'sidebar_width'=>['min_range'=>160,'max_range'=>480],
            'sidebar_size'=>['min_range'=>12,'max_range'=>36],
            default=>['min_range'=>1,'max_range'=>12],
        };
        $result = filter_var($value,FILTER_VALIDATE_INT,['options'=>$bounds]);
        return $result === false ? '' : (string)$result;
    }
    if ($type === 'number' || $type === 'internal') {
        if (!is_scalar($value) || filter_var($value, FILTER_VALIDATE_INT) === false) return $schema['default'];
        return max($type === 'internal' ? 0 : 1, min($type === 'internal' ? PHP_INT_MAX : 24, (int)$value));
    }
    if ($type === 'scale') {
        if (!is_scalar($value) || !preg_match('/^([0-9]{2,3})%?$/D',(string)$value,$match)) return '';
        return max(75,min(160,(int)$match[1])).'%';
    }
    if (!is_string($value)) return $schema['default'];
    if ($type === 'select') return array_key_exists($value, $schema['choices']) ? $value : $schema['default'];
    if ($type === 'internal_key') return preg_match('/^[a-z0-9-]{1,48}$/D',$value) ? $value : '';
    if ($type === 'sidebar_url') {
        if ($value !== '' && (strlen($value)>1200 || smartSidebarUrl($value)==='')) {
            throw new InvalidArgumentException('ตรวจสอบ URL ของลิงก์แถบข้าง');
        }
        return $value;
    }
    if ($type === 'color') return preg_match('/^#[a-f0-9]{6}$/iD', $value) ? $value : '';
    if ($type === 'url') {
        if ($value !== '' && smartUrl($value) === '') throw new InvalidArgumentException('ตรวจสอบ URL ขององค์ประกอบ');
        return mb_substr($value, 0, 1200);
    }
    return trim(mb_substr($value, 0, $type === 'textarea' ? ($schema['limit'] ?? 16000) : 350));
}

function smartManagedPageKind(array $page): string {
    [$prefix,$key] = array_pad(explode(':',(string)($page['legacy_source'] ?? ''),2),2,'');
    if ($key === '') return '';
    return match ($prefix) {
        'basic'=>'basic',
        'report'=>'report',
        'custom'=>'custom',
        default=>'',
    };
}

function smartValidate(mixed $data, array $legacy, bool $allowRegions = false, array $page = []): array {
    if (!is_array($data) || ($data['schemaVersion'] ?? null) !== 1 || !is_array($data['nodes'] ?? null) || !array_is_list($data['nodes'])) {
        throw new InvalidArgumentException('รูปแบบเอกสารไม่ถูกต้อง');
    }
    $legacyIds = array_column($legacy,null,'id');
    $seen = [];
    $registry = smartRegistry();
    $managedKind = ($data['managedLayout'] ?? false) === true ? smartManagedPageKind($page) : '';
    $walk = function ($raw, array $allowed, int $depth) use (&$walk, &$seen, $registry, $legacyIds, $allowRegions, $managedKind): array {
        if (!is_array($raw)) throw new InvalidArgumentException('องค์ประกอบไม่ถูกต้อง');
        $id = $raw['id'] ?? null;
        $type = $raw['type'] ?? null;
        if ($depth > 10 || count($seen) >= ($allowRegions ? 600 : 300) || !is_string($id) || !preg_match('/^[a-z0-9_-]{1,48}$/iD', $id)
            || isset($seen[$id]) || !is_string($type) || !isset($registry[$type])
            || (!in_array($type, $allowed, true) && !(in_array('*', $allowed, true) && !in_array($type, ['row','grid','container','column','home_sidebar'], true)))) {
            throw new InvalidArgumentException('ตำแหน่ง ชนิด หรือลำดับชั้นขององค์ประกอบไม่ถูกต้อง');
        }
        $seen[$id] = true;
        $definition = $registry[$type];
        if ($definition['renderer'] === 'managed-page-part'
            && ($managedKind === '' || !str_starts_with($type,$managedKind.'_'))) {
            throw new InvalidArgumentException('องค์ประกอบนี้ใช้ได้เฉพาะในหน้าต้นทาง');
        }
        $props = [];
        foreach ($definition['fields'] as $key => $schema) {
            $props[$key] = smartValue($raw['props'][$key] ?? $schema['default'], $schema);
        }
        if ($type === 'custom_section' && $props['sourceId'] <= 0) throw new InvalidArgumentException('ไม่พบส่วนเนื้อหาเดิม');
        if ($type === 'legacy_section' && !isset($legacyIds[$props['sectionId']])) throw new InvalidArgumentException('Section ไม่อยู่ในหน้านี้');
        $responsive = [];
        foreach (['desktop','tablet','mobile'] as $device) {
            $style = $raw['responsive'][$device] ?? [];
            $responsive[$device] = [
                'hidden' => ($style['hidden'] ?? false) === true,
                'density' => in_array($style['density'] ?? '', ['compact','regular','wide'], true) ? $style['density'] : 'regular',
                'columns' => max(1, min(4, (int)($style['columns'] ?? match($device) {'desktop'=>3,'tablet'=>2,default=>1}))),
            ];
        }
        $appearance = [];
        foreach (['padding'=>96,'margin'=>96,'gap'=>64,'radius'=>48,'borderWidth'=>8,'mediaWidth'=>100,'mediaHeight'=>1600] as $key=>$max) {
            $value = filter_var($raw['appearance'][$key] ?? null, FILTER_VALIDATE_INT);
            if ($value !== false) $appearance[$key] = max(0,min($max,$value));
        }
        foreach (['background','borderColor'] as $key) {
            $value = smartValue($raw['appearance'][$key] ?? '', ['type'=>'color','default'=>'']);
            if ($value !== '') $appearance[$key] = $value;
        }
        if (in_array($raw['appearance']['shadow'] ?? '', ['none','soft','raised'], true)) $appearance['shadow'] = $raw['appearance']['shadow'];
        if (($raw['appearance']['locked'] ?? false) === true) $appearance['locked'] = true;
        if (($raw['appearance']['sidebarPinned'] ?? false) === true) $appearance['sidebarPinned'] = true;
        foreach ($responsive as $device=>&$style) {
            if ($definition['children']) {
                if (($raw['responsive'][$device]['grid'] ?? false) === true) $style['grid'] = true;
                $rows = filter_var($raw['responsive'][$device]['rows'] ?? null,FILTER_VALIDATE_INT);
                if ($rows !== false && $rows > 0) $style['rows'] = min(30,$rows);
            }
            $position = $raw['responsive'][$device]['position'] ?? null;
            if (!is_array($position)) continue;
            $x = max(0,min(11,(int)($position['x'] ?? 0)));
            $y = max(0,min(59,(int)($position['y'] ?? 0)));
            $w = max(1,min(12-$x,(int)($position['w'] ?? 12)));
            $h = max(1,min(60-$y,20,(int)($position['h'] ?? 1)));
            $style['position'] = compact('x','y','w','h');
        }
        unset($style);
        $visual = [];
        foreach (array_keys($responsive) as $device) {
            $styles = smartVisualStyles($raw['visual'][$device] ?? null);
            if ($styles) $visual[$device] = $styles;
        }
        $name = smartValue($raw['name'] ?? '',smartField('ชื่อเลเยอร์'));
        $overrides = $type === 'legacy_section' ? smartLegacyOverrides($raw['overrides'] ?? null,$legacyIds[$props['sectionId']]) : [];
        $children = $raw['children'] ?? [];
        if (!is_array($children) || !array_is_list($children)) throw new InvalidArgumentException('รายการลูกไม่ถูกต้อง');
        $children = array_map(fn($child) => $walk($child, $definition['children'], $depth + 1), $children);
        return compact('id', 'type', 'props', 'responsive', 'children') + ($appearance ? ['appearance'=>$appearance] : [])
            + ($name !== '' ? ['name'=>$name] : []) + ($visual ? ['visual'=>$visual] : [])
            + ($overrides ? ['overrides'=>$overrides] : []);
    };
    $theme = [];
    foreach (smartThemeFields() as $key => $schema) $theme[$key] = smartValue($data['theme'][$key] ?? $schema['default'], $schema);
    $document = ['schemaVersion'=>1, 'theme'=>$theme, 'nodes'=>array_map(fn($node) => $walk($node, ['section'], 0), $data['nodes'])];
    if ($managedKind !== '') $document['managedLayout'] = true;
    if (array_key_exists('regions',$data)) {
        $ids = smartSidebarRootIds();
        if (!$allowRegions || !is_array($data['regions']) || count($data['regions']) !== count($ids)) {
            throw new InvalidArgumentException('รูปแบบแถบข้างไม่ถูกต้อง');
        }
        foreach ($ids as $side=>$rootId) {
            $region = $data['regions'][$side] ?? null;
            if (!is_array($region) || ($region['id'] ?? null) !== $rootId) {
                throw new InvalidArgumentException('ไม่พบเลเยอร์หลักของแถบข้าง');
            }
            $document['regions'][$side] = $walk($region,['home_sidebar'],0);
            $template = $document['regions'][$side]['props']['template'];
            $templateSide = smartSidebarTemplates()[$template]['side'] ?? $side;
            if ($templateSide !== $side) {
                throw new InvalidArgumentException('เทมเพลตไม่ตรงกับด้านของแถบข้าง');
            }
        }
    }
    return $document;
}

function smartPageSidebarDraft(array $document, array $page): array {
    if (!isset($document['regions'])) {
        $document['regions'] = ($page['page_type'] ?? '') === 'home' ? smartSidebarHydrate($document)['regions'] : [];
        if (!$document['regions']) {
            foreach (smartSidebarRootIds() as $side=>$id) {
                $document['regions'][$side] = [
                    'id'=>$id,'type'=>'home_sidebar','name'=>$side === 'left' ? 'แถบข้างซ้าย' : 'แถบข้างขวา',
                    'props'=>[],'children'=>[],
                    'responsive'=>array_fill_keys(['desktop','tablet','mobile'],['columns'=>1,'density'=>'regular','hidden'=>false]),
                ];
            }
        }
    } elseif (($page['page_type'] ?? '') === 'home' && isset($document['regions']['left']) && is_array($document['regions']['left'])) {
        $document['regions']['left'] = smartSidebarReplaceLeftQuickLinks($document['regions']['left']);
    }
    foreach ($document['regions'] as &$region) {
        $region['props']['template'] ??= '';
    }
    unset($region);
    return $document;
}

/** Convert legacy page parts into editable nodes while leaving their records intact. */
function smartPageDraft(array $document, array $page, ?array $legacy = null): array {
    $document = smartPageSidebarDraft($document,$page);
    $kind = smartManagedPageKind($page);
    if ($kind === '' || !empty($document['managedLayout'])) return $document;
    $sourceKey = explode(':',(string)$page['legacy_source'],2)[1];
    $source = match ($kind) {
        'basic'=>getBasicInfoPageBySlug($sourceKey,false),
        'report'=>getReportPageDisplayConfig($sourceKey),
        'custom'=>ctype_digit($sourceKey) ? getCustomPageById((int)$sourceKey) : null,
    };
    if (!$source) return $document;
    $responsive = array_fill_keys(['desktop','tablet','mobile'],['hidden'=>false,'density'=>'compact','columns'=>1]);
    $part = static function(string $type,array $props, int $sourceId = 0, string $name = '') use ($page,$responsive): array {
        $pageId = (int)$page['id'];
        $key = $type.($sourceId ? '-'.$sourceId : '');
        $name = $name !== '' ? $name : smartRegistry()[$type]['label'];
        $item = ['id'=>smartUuidForLegacy($key,$pageId),'type'=>$type,'props'=>$props,'name'=>$name,'children'=>[],'responsive'=>$responsive];
        foreach (['column','section'] as $wrapper) {
            $item = ['id'=>smartUuidForLegacy($key.'-'.$wrapper,$pageId),'type'=>$wrapper,'props'=>[],
                'name'=>$wrapper === 'section' ? $name : '', 'children'=>[$item],'responsive'=>$responsive];
        }
        return $item;
    };
    $plain = static fn(string $text): string => trim(strip_tags(html_entity_decode($text,ENT_QUOTES | ENT_HTML5,'UTF-8')));
    $image = static fn(string $path): string => $path === '' || str_starts_with($path,'/') || preg_match('~^https?://~i',$path)
        ? $path : '/'.$path;
    $untouched = $legacy !== null && $document['nodes'] === smartImportedDocument($legacy)['nodes'];
    $main = $untouched ? smartManagedImportNodes($legacy,$page,$kind,$source) : $document['nodes'];

    if ($kind === 'basic') {
        $cover = $part('basic_cover',['title'=>$source['page_title'],'text'=>$source['intro_text'],'kicker'=>$source['hero_kicker']]);
        if ($source['hero_image'] !== '') $main[] = $part('basic_image',['image'=>$image($source['hero_image']),'alt'=>$source['page_title']]);
        if ($source['summary_title'] !== '' || $source['summary_text'] !== '') {
            $main[] = $part('basic_summary',['title'=>$source['summary_title'],'text'=>$plain($source['summary_text'])]);
        }
        if ($source['highlights']) $main[] = $part('basic_highlights',['items'=>implode("\n",$source['highlights'])]);
        if (trim((string)($source['content'] ?? '')) !== '') $main[] = $part('basic_article',['text'=>(string)$source['content']]);
    } elseif ($kind === 'report') {
        $cover = $part('report_cover',['title'=>$source['label'],'text'=>$source['intro_text'],'kicker'=>$source['english']]);
        array_unshift($main,$part('report_intro',['title'=>$source['intro_title'],'image'=>$image($source['hero_image']),
            'alt'=>$source['label'],'items'=>implode("\n",$source['highlight_items'] ?? [])]));
        $main[] = $part('report_listing',['title'=>'รายงานผลการดำเนินงาน','text'=>'ผลการดำเนินงานของหน่วยงานในหมวด'.$source['label']]);
    } else {
        $cover = $part('custom_cover',['title'=>$source['title'],'text'=>$source['intro_text'] ?? '']);
        foreach (getHomepageSections(false,(int)$sourceKey) as $section) {
            if (normalizeHomepageSectionType($section['section_type'] ?? '') === 'preset') continue;
            $main[] = $part('custom_section',['sourceId'=>(int)$section['id'],'title'=>(string)($section['title'] ?? ''),
                'subtitle'=>(string)($section['subtitle'] ?? '')],(int)$section['id'],(string)($section['title'] ?? ''));
        }
    }
    $document['nodes'] = [$cover,...$main];
    $document['managedLayout'] = true;
    return $document;
}

/** Keep edited CMS sections; exact seed copies already have a native counterpart. */
function smartManagedImportNodes(array $legacy, array $page, string $kind, array $source): array {
    $constants = cmsGetSectionTypeOptions();
    $matches = static function(array $section,string $type,int $order,string $title,string $subtitle,string $content,array $settings,array $highlights = []) use ($constants): bool {
        if ($section['section_type'] !== $type || (int)$section['sort_order'] !== $order || (int)$section['is_active'] !== 1
            || $section['title'] !== cmsCleanText($title,255) || $section['subtitle'] !== cmsCleanText($subtitle,500)
            || $section['content'] !== $content || $section['icon'] !== ($constants[$type]['icon'] ?? 'layout-template')
            || $section['settings'] != cmsDefaultSectionSettings($type,$settings) || count($section['blocks']) !== count($highlights)) {
            return false;
        }
        foreach ($section['blocks'] as $index=>$block) {
            if ($block['block_type'] !== 'card' || $block['title'] !== 'ประเด็นที่ '.($index+1)
                || $block['content'] !== cmsCleanText($highlights[$index]) || $block['icon'] !== 'check-circle'
                || (int)$block['sort_order'] !== ($index+1)*10 || (int)$block['is_active'] !== 1
                || $block['image_id'] || $block['image_url'] || $block['button_text'] || $block['link_url'] || $block['settings']) {
                return false;
            }
        }
        return true;
    };
    $nodes = array_filter($legacy,static function(array $section) use ($page,$kind,$source,$matches): bool {
        $hero = ['background'=>'soft','spacing'=>'large','layout'=>'split'];
        if ($kind === 'basic') {
            $hero += ['kicker'=>(string)$source['hero_kicker'],'image_url'=>(string)$source['hero_image']];
            return !($matches($section,'hero',10,$source['page_title'] ?: $source['menu_title'],$source['intro_text'],$source['summary_text'],$hero)
                || $matches($section,'card_grid',20,'ประเด็นสำคัญ','','',['background'=>'white','spacing'=>'normal','layout'=>'grid','columns'=>3],$source['highlights'])
                || $matches($section,'rich_text',30,$source['summary_title'] ?: 'รายละเอียด','',(string)($source['content'] ?? ''),
                    ['background'=>'white','spacing'=>'normal','layout'=>'article']));
        }
        if ($matches($section,'hero',10,$page['title'],(string)($page['summary'] ?? ''),'',$hero)) return false;
        $article = ['background'=>'white','spacing'=>'normal','layout'=>'article','columns'=>3];
        return $kind === 'report'
            ? !$matches($section,'card_grid',20,'รายการรายงาน','','เพิ่มการ์ดหรือเชื่อมรายการรายงานผลดำเนินงานของหน้านี้',$article)
            : !$matches($section,'rich_text',20,'เนื้อหาหลัก','','<p>เริ่มเขียนเนื้อหาของหน้านี้ได้จากแผงตั้งค่าด้านขวา</p>',$article);
    });
    return smartImportedDocument(array_values($nodes))['nodes'];
}

function smartLegacyOverrides(mixed $input, array $section): array {
    if (!is_array($input)) return [];
    $clean = [];
    $fields = smartLegacyFields($section);
    foreach ($fields as $key=>$schema) {
        if (!is_string($input[$key] ?? null)) continue;
        $value = smartValue($input[$key],$schema);
        if (in_array($key,['content'],true)) $value = sanitizeRichContent($value);
        $clean[$key] = $value;
    }
    return $clean;
}

function smartLegacyFields(array $section): array {
    $fields = [];
    foreach (['title'=>'หัวข้อ','subtitle'=>'คำโปรย'] as $key=>$label) {
        $fields[$key] = smartField($label,$key === 'subtitle' ? 'textarea' : 'text',(string)($section[$key] ?? ''));
    }
    if (in_array($section['section_type'],['hero','rich_text','announcement'],true)
        && empty($section['settings']['legacy_preset'])) {
        $fields['content'] = smartField('เนื้อหา HTML','textarea',(string)($section['content'] ?? ''));
    }
    if (($section['settings']['legacy_preset'] ?? '') === 'latest_news') {
        $fields['newsTemplate'] = smartField('เทมเพลตข่าว','select','',[''=>'ตามเว็บไซต์']
            + array_map(static fn(array $template): string => $template['label'],homeNewsTemplates()));
        $fields['newsLimit'] = smartField('จำนวนข่าว (ตามขีดจำกัดของเทมเพลต)','optional_number');
    }
    if ($section['section_type'] === 'hero') {
        $fields['image'] = smartField('URL รูปภาพ','url',(string)($section['settings']['image_url'] ?? ''));
    }
    foreach ($section['blocks'] ?? [] as $block) {
        if (!in_array($section['section_type'],['gallery','card_grid'],true)) break;
        $key = 'block'.(int)$block['id'].'_';
        $label = ($block['title'] ?: 'รายการ '.(int)$block['id']);
        $fields[$key.'title'] = smartField($label.' · หัวข้อ','text',(string)$block['title']);
        $fields[$key.'image'] = smartField($label.' · URL รูปภาพ','url',(string)cmsBlockImageUrl($block));
        if ($section['section_type'] === 'card_grid') {
            $fields[$key.'content'] = smartField($label.' · ข้อความ','textarea',(string)$block['content']);
            $fields[$key.'url'] = smartField($label.' · ลิงก์','url',(string)$block['link_url']);
        }
    }
    if ($section['section_type'] === 'video') {
        $lines = [];
        foreach (cmsPublicVideoItems(cmsSectionVideoItems($section,$section['settings'] ?? [])) as $video) {
            $url = $video['url'];
            if ($url === '' && preg_match("~<iframe\\b[^>]*\\bsrc=[\"']([^\"']+)[\"']~i",$video['code'],$match)) {
                $url = html_entity_decode($match[1],ENT_QUOTES | ENT_HTML5,'UTF-8');
            }
            if ($url !== '') $lines[] = str_replace(['|',"\n","\r"],' ',$video['title']).' | '.$url;
        }
        $fields['videos'] = smartField('วิดีโอ (ชื่อ | URL แยกบรรทัด)','textarea',implode("\n",$lines));
    }
    return $fields;
}

function smartUuidForLegacy(string $type, int $id): string {
    $hex = hash('sha256','sena-smart-cms:'.$type.':'.$id);
    return substr($hex,0,8).'-'.substr($hex,8,4).'-8'.substr($hex,13,3).'-a'.substr($hex,17,3).'-'.substr($hex,20,12);
}

function smartImportedDocument(array $sections): array {
    $nodes = [];
    foreach ($sections as $section) {
        $leaf = ['id'=>smartUuidForLegacy('legacy',(int)$section['id']), 'type'=>'legacy_section','props'=>['sectionId'=>(int)$section['id']], 'children'=>[]];
        foreach (['column', 'row', 'container', 'section'] as $type) {
            $leaf = ['id'=>smartUuidForLegacy($type,(int)$section['id']), 'type'=>$type, 'children'=>[$leaf],
                'responsive'=>array_fill_keys(['desktop','tablet','mobile'], ['columns'=>1,'density'=>'compact'])];
        }
        $nodes[] = $leaf;
    }
    return smartValidate(['schemaVersion'=>1,'nodes'=>$nodes], $sections);
}

function smartLinkedSections(PDO $db, array $page, array $legacy): array {
    $sections = array_column($legacy,null,'id');
    if (!$sections || ($page['page_type'] ?? '') !== 'home') return $sections;

    // Layout versions keep the section IDs. The homepage editor owns their content.
    $current = array_column(cmsGetSectionsByPageId($db,(int)$page['id'],false),null,'id');
    return array_intersect_key($current,$sections);
}

function smartDraftSections(PDO $db, array $page, array $row): array {
    if ($row['stage'] === 'approved' && cmsTableExists($db,'smart_release_sections')) {
        $stmt = $db->prepare("SELECT s.sections FROM smart_versions v JOIN smart_release_sections s ON s.version_id=v.id
                              WHERE v.page_id=? AND v.event='approve' ORDER BY v.id DESC LIMIT 1");
        $stmt->execute([(int)$page['id']]);
        $snapshot = $stmt->fetchColumn();
        if ($snapshot !== false) return cmsJsonDecode($snapshot);
    }
    $legacy = cmsJsonDecode($row['legacy_sections']);
    // Keep removed sections available for draft history. Current source content is the baseline for linked sections.
    $current = array_column(cmsGetSectionsByPageId($db,(int)$page['id'],true),null,'id');
    $old = array_column($legacy,null,'id');
    $sections = array_values(array_intersect_key($current,$old) + $old);
    foreach ($sections as &$section) {
        $settings = $section['settings'] ?? [];
        $source = cmsGetLegacyHomeRowFromSettings($settings);
        if ($source) {
            $section['_smart_home_preset'] = array_intersect_key($source,array_flip(['title','subtitle','icon','accent_color','show_header','section_type','embeds_json','embed_url','content','embed_titles_json']));
        }
    }
    unset($section);
    return $sections;
}

function smartLoad(PDO $db, int $pageId, bool $lock = false): ?array {
    $stmt = $db->prepare('SELECT * FROM smart_documents WHERE page_id = ?' . ($lock ? ' FOR UPDATE' : ''));
    $stmt->execute([$pageId]);
    return $stmt->fetch() ?: null;
}

function smartVersion(PDO $db, int $id, array $document, string $event, ?string $start = null, ?string $end = null): int {
    $stmt = $db->prepare('INSERT INTO smart_versions (page_id,document,event,actor_id,starts_at,expires_at) VALUES (?,?,?,?,?,?)');
    $stmt->execute([$id, cmsJsonEncode($document), $event, (int)$_SESSION['admin_id'], $start, $end]);
    return (int)$db->lastInsertId();
}

function smartRelease(PDO $db, array $page): ?array {
    if (getenv('SMART_CMS_DISABLED') === '1' || !smartAvailable($db)) return null;
    $hasSnapshots = cmsTableExists($db,'smart_release_sections');
    $snapshot = $hasSnapshots ? 's.sections' : 'NULL';
    $join = $hasSnapshots ? 'LEFT JOIN smart_release_sections s ON s.version_id=v.id' : '';
    $stmt = $db->prepare("SELECT v.document, v.event, $snapshot AS frozen_sections, (v.expires_at IS NOT NULL AND v.expires_at <= UTC_TIMESTAMP()) AS expired,
                                d.legacy_sections
                         FROM smart_versions v JOIN smart_documents d ON d.page_id=v.page_id $join
                         WHERE v.page_id=? AND v.starts_at <= UTC_TIMESTAMP() AND v.event='release'
                         AND v.id > COALESCE((SELECT MAX(id) FROM smart_versions WHERE page_id=? AND event='disable'),0)
                         ORDER BY v.starts_at DESC,v.id DESC LIMIT 1");
    $stmt->execute([(int)$page['id'],(int)$page['id']]);
    $row = $stmt->fetch();
    if (!$row || $row['event'] !== 'release' || $row['expired']) return null;
    return ['document'=>cmsJsonDecode($row['document']), 'legacy'=>cmsJsonDecode($row['frozen_sections'] ?? $row['legacy_sections']), 'frozen'=>$row['frozen_sections'] !== null];
}

function smartGlobalTheme(): array {
    $theme = [];
    $keys = array_map(fn($key) => 'smart_theme_'.$key, array_keys(smartThemeFields()));
    $settings = getSettings($keys);
    foreach (smartThemeFields() as $key => $field) {
        $theme[$key] = smartValue($settings['smart_theme_'.$key] ?? '', $field);
    }
    return $theme;
}

function smartLegacyRelease(PDO $db, string $source): ?array {
    if (getenv('SMART_CMS_DISABLED') === '1' || !smartAvailable($db)) return null;
    $stmt = $db->prepare("SELECT * FROM cms_pages WHERE legacy_source=? AND status<>'archived'");
    $stmt->execute([$source]);
    $page = $stmt->fetch();
    if (!$page) return null;
    $release = smartRelease($db,$page);
    return $release ? $release + ['page'=>$page] : null;
}

function smartPublicUrl(array $page): string {
    $source = (string)($page['legacy_source'] ?? '');
    if (str_starts_with($source,'basic:')) return BASE_URL.'/basic_page.php?slug='.rawurlencode(substr($source,6));
    if (str_starts_with($source,'report:')) return BASE_URL.getReportTypeUrl(substr($source,7));
    if (str_starts_with($source,'custom:') && ctype_digit(substr($source,7))) {
        $custom = getCustomPageById((int)substr($source,7));
        if ($custom) return BASE_URL.'/page.php?slug='.rawurlencode((string)$custom['slug']);
    }
    return cmsPublicPageUrl($page);
}

function smartSiteTypography(array $settings, string $scope): array {
    $values = [];
    foreach (smartTypographyFields() as $name=>$schema) {
        $key = 'smart_theme_'.$scope.'_'.$name;
        $values[$name] = smartValue($settings[$key] ?? '', $schema);
    }
    return $values;
}
