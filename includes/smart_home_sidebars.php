<?php

require_once __DIR__.'/smart_templates.php';
require_once __DIR__.'/smart_sidebar_widgets.php';

function smartSidebarOptions(): array {
    $boolean = [''=>'ตามเทมเพลต','on'=>'เปิด','off'=>'ปิด'];
    return [
        'sidebarWidth'=>smartField('ความกว้างแถบข้าง (px)','sidebar_width'),
        'headingColor'=>smartField('สีหัวข้อ','color'),
        'textColor'=>smartField('สีข้อความแถบข้าง','color'),
        'iconColor'=>smartField('สีไอคอน','color'),
        'sidebarFont'=>smartTypographyFields('ตามเว็บไซต์')['font'],
        'sidebarFontSize'=>smartField('ขนาดตัวอักษรแถบข้าง (px)','sidebar_size'),
        'sidebarIconSize'=>smartField('ขนาดไอคอน (px)','sidebar_size'),
        'sidebarShadow'=>smartField('เงาการ์ด','select','',[''=>'ตามเทมเพลต','none'=>'ไม่มี','soft'=>'นุ่ม','raised'=>'ยกสูง']),
        'sidebarActive'=>smartField('เมนูที่เลือก','select','',[''=>'ตามเทมเพลต','bar'=>'แถบด้านข้าง','fill'=>'พื้นทึบ','underline'=>'ขีดเส้นใต้']),
        'sidebarHover'=>smartField('เมื่อชี้เมาส์','select','',[''=>'ตามเทมเพลต','none'=>'ไม่มี','tint'=>'เน้นพื้นหลัง','lift'=>'ยกปุ่ม']),
        'sidebarAnimation'=>smartField('การเคลื่อนไหว','select','',[''=>'ตามเทมเพลต','none'=>'ไม่มี','subtle'=>'ค่อย ๆ ปรากฏ']),
        'sidebarSticky'=>smartField('ตรึงขณะเลื่อน','select','',$boolean),
        'sidebarCollapse'=>smartField('ยุบแถบข้างได้','select','',$boolean),
        'sidebarCompact'=>smartField('โหมดกระชับ','select','',$boolean),
    ];
}

/** Sidebar layers belong to each page. Linked records still come from the website. */
function smartSidebarRegistry(): array {
    $title = ['title'=>smartField('หัวข้อ')];
    $icon = ['icon'=>smartField('ชื่อไอคอน')];
    $source = ['sourceKey'=>smartField('ข้อมูลต้นทาง','internal_key')];
    $link = ['url'=>smartField('ปลายทางลิงก์','sidebar_url'),
        'target'=>smartField('เปิดลิงก์','select','',[''=>'ตามข้อมูลต้นทาง','_self'=>'แท็บเดิม','_blank'=>'แท็บใหม่'])];
    $image = ['image'=>smartField('URL รูปภาพ','url')];
    $native = [
        'home_sidebar' => ['แถบข้าง',['section','container','row','grid','column','*'],[
            'template'=>smartField('เทมเพลตแถบข้าง','select','',[''=>'รูปแบบเดิม']
                + array_map(static fn(array $template): string => $template['label'], smartSidebarTemplates())),
        ] + smartSidebarOptions()],
        'home_nav' => ['เมนูนำทาง',['home_nav_group','home_nav_link','*'],$title+$icon],
        'home_nav_group' => ['กลุ่มเมนู',['home_nav_group','home_nav_link','*'],$title+$source],
        'home_nav_link' => ['รายการเมนู',[],$title+$link+$icon+$source],
        'home_executives' => ['ผู้บริหาร',['home_executive','*'],$title+$icon],
        'home_executive' => ['การ์ดผู้บริหาร',[],['title'=>smartField('ชื่อผู้บริหาร'),'text'=>smartField('ตำแหน่ง','textarea'),
            'message'=>smartField('สารจากผู้บริหาร','textarea')]+$image+$source],
        'home_categories' => ['หมวดหมู่ข่าว',['home_category','*'],$title+$icon],
        'home_category' => ['หมวดหมู่',[],$title+$link+$icon+$source],
        'home_quick_links' => ['ลิงก์รูปภาพ',['home_quick_link','*'],$title+$icon],
        'home_quick_link' => ['ปุ่มลิงก์',[],$title+$link+$icon+$image+['color'=>smartField('สีพื้นหลังปุ่ม','color'),
            'audience'=>smartField('กลุ่มผู้ใช้บริการ','select','general',['general'=>'ทั้งหมด','learner'=>'ผู้เรียน','staff'=>'บุคลากร','public'=>'ประชาชน'])]+$source],
    ];
    $definitions = [];
    foreach ($native as $type=>[$label,$children,$fields]) {
        $definitions[$type] = ['group'=>'แถบข้าง','label'=>$label,'renderer'=>'home-sidebar','children'=>$children,'fields'=>$fields];
    }
    return $definitions + smartSidebarWidgetRegistry();
}

function smartSidebarRootIds(): array {
    return ['left'=>'home-region-left','right'=>'home-region-right'];
}

/** Empty values inherit the current website records. */
function smartSidebarContext(?array $menus = null, ?array $executives = null, ?array $categories = null, ?array $links = null, ?array $settings = null): array {
    static $cached = null;
    if ($cached !== null) return $cached;
    $menus ??= getMenus('sidebar');
    $executives ??= getSidebarExecutives();
    $categories ??= getCategoriesByType('news');
    $links ??= getQuickLinks();
    $settings ??= getSettings();
    $sourceRows = [];
    $defaults = [];
    $create = static function (string $type, string $key, array $fields, array $value = [], array $children = []) use (&$sourceRows,&$defaults): array {
        $responsive = array_fill_keys(['desktop','tablet','mobile'],['hidden'=>false,'density'=>'regular','columns'=>1]);
        $id = 'hs-'.$type.'-'.substr(hash('sha256',$key),0,20);
        if (!in_array($type,['home_sidebar','home_nav','home_executives','home_categories','home_quick_links'],true)) {
            $sourceRows[$type][$key] = $value;
            $defaults[$type][$key] = $fields;
        } else {
            $defaults[$type][''] = $fields;
        }
        $props = array_fill_keys(array_keys($fields),'');
        if ($value) $props['sourceKey'] = $key;
        return ['id'=>$id,'type'=>$type,'props'=>$props,'children'=>$children,'responsive'=>$responsive];
    };
    $navNodes = static function (array $items, int $depth = 0) use (&$navNodes,$create): array {
        $nodes = [];
        foreach ($items as $item) {
            $key = (int)($item['id'] ?? 0) > 0 ? 'menu-'.$item['id'] : 'built-in-'.substr(hash('sha256',(string)($item['url'] ?? '')),0,20);
            $children = ($item['type'] ?? '') === 'dropdown' ? ($item['children'] ?? []) : [];
            $fields = ['title'=>(string)$item['title']];
            if ($children && $depth < 6) {
                $nodes[] = $create('home_nav_group',$key,$fields,$item,$navNodes($children,$depth+1));
                continue;
            }
            if ($children) continue;
            $fields += ['icon'=>(string)($item['icon'] ?: 'chevron-right'),'url'=>(string)$item['url'],'target'=>(string)$item['target']];
            $nodes[] = $create('home_nav_link',$key,$fields,$item);
        }
        return $nodes;
    };
    if (!$executives) {
        $executives = [[
            'id'=>'director','name'=>$settings['director_name'] ?? 'ผู้อำนวยการ สกร.อำเภอเสนา',
            'position'=>$settings['director_position'] ?? 'ผู้อำนวยการ','image'=>$settings['director_image'] ?? '',
            'name_font_size'=>$settings['director_name_font_size'] ?? 17,'position_font_size'=>$settings['director_position_font_size'] ?? 13,
            'portrait'=>normalizePortraitFraming($settings,'director_image_'),
        ]];
    }
    $people = [];
    foreach ($executives as $item) {
        $fields = ['title'=>(string)$item['name'],'text'=>(string)$item['position'],'image'=>(string)$item['image']];
        $people[] = $create('home_executive','exec-'.$item['id'],$fields,$item);
    }
    $topics = [];
    foreach ($categories as $item) {
        $fields = ['title'=>(string)$item['name'],'url'=>'/news.php?category='.(int)$item['id'],'icon'=>'folder','target'=>'_self'];
        $topics[] = $create('home_category','category-'.$item['id'],$fields,$item);
    }
    $buttons = [];
    $colors = ['#3b82f6','#f97316','#8b5cf6','#eab308','#ef4444','#10b981','#ec4899','#06b6d4'];
    foreach ($links as $index=>$item) {
        $fields = ['title'=>(string)$item['title'],'url'=>(string)$item['url'],'icon'=>(string)($item['icon'] ?: 'link'),
            'target'=>'_blank','image'=>quickLinkUsesImageIcon($item) ? getQuickLinkImageSrc($item['image_url']) : '',
            'color'=>$colors[$index%count($colors)]];
        $buttons[] = $create('home_quick_link','quick-'.$item['id'],$fields,$item);
    }
    $subdistrictsNode = $create('sidebar_subdistricts','subdistricts',['title'=>'ศกร.ระดับตำบล (17 ตำบล)','limit'=>17]);
    $subdistrictsNode['props'] = ['title'=>'ศกร.ระดับตำบล (17 ตำบล)','limit'=>17];
    $roots = [
        'left'=>$create('home_sidebar','left',[],[],[
            $create('home_nav','navigation',['title'=>'เมนูนำทาง','icon'=>'menu'],[],$navNodes($menus)),
            $subdistrictsNode,
        ]),
        'right'=>$create('home_sidebar','right',[],[],[
            $create('home_executives','executives',['title'=>(string)($settings['sidebar_executives_title'] ?? 'ผู้บริหาร'),'icon'=>'award'],[],$people),
            ...($topics ? [$create('home_categories','categories',['title'=>'หมวดหมู่ข่าว','icon'=>'tag'],[],$topics)] : []),
            ...($buttons ? [$create('home_quick_links','quick-links',['title'=>'ลิงก์รูปภาพ','icon'=>'link'],[],$buttons)] : []),
        ]),
    ];
    foreach (smartSidebarRootIds() as $side=>$id) {
        $roots[$side]['id'] = $id;
        $roots[$side]['name'] = $side === 'left' ? 'เมนูด้านซ้าย' : 'ข้อมูลด้านขวา';
    }
    $defaults['home_nav'][''] ??= ['title'=>'เมนูนำทาง','icon'=>'menu'];
    $defaults['home_categories'][''] ??= ['title'=>'หมวดหมู่ข่าว','icon'=>'tag'];
    $defaults['home_quick_links'][''] ??= ['title'=>'ลิงก์รูปภาพ','icon'=>'link'];
    $quickLinkNodes = $buttons;
    return $cached = compact('roots','defaults','sourceRows','quickLinkNodes');
}

function smartSidebarSyncQuickLinksNode(array $node, array $quickLinkNodes): array {
    if (($node['type'] ?? '') === 'home_quick_links') {
        $children = is_array($node['children'] ?? null) ? $node['children'] : [];
        $existingByKey = [];
        $customChildren = [];
        $usedIds = [];

        foreach ($children as $child) {
            if (!is_array($child)) {
                continue;
            }
            $sk = (string)($child['props']['sourceKey'] ?? '');
            if ($sk !== '' && str_starts_with($sk, 'quick-') && !isset($existingByKey[$sk])) {
                $existingByKey[$sk] = $child;
            } else {
                $customChildren[] = $child;
            }
        }

        // Order all active DB-backed quick links strictly by backend sort_order ASC, id ASC,
        // while preserving any existing Smart CMS node styling/props overrides.
        $ordered = [];
        foreach ($quickLinkNodes as $freshNode) {
            $sk = (string)($freshNode['props']['sourceKey'] ?? '');
            if ($sk === '') {
                continue;
            }
            $picked = $existingByKey[$sk] ?? $freshNode;
            $pid = (string)($picked['id'] ?? '');
            if ($pid !== '' && isset($usedIds[$pid])) {
                continue;
            }
            if ($pid !== '') {
                $usedIds[$pid] = true;
            }
            $ordered[] = $picked;
            unset($existingByKey[$sk]);
        }

        // Keep manual/non-DB links and any deactivated DB nodes intact at the tail.
        foreach ($customChildren as $child) {
            $cid = (string)($child['id'] ?? '');
            if ($cid !== '' && isset($usedIds[$cid])) {
                continue;
            }
            if ($cid !== '') {
                $usedIds[$cid] = true;
            }
            $ordered[] = $child;
        }
        foreach ($existingByKey as $staleChild) {
            $cid = (string)($staleChild['id'] ?? '');
            if ($cid !== '' && isset($usedIds[$cid])) {
                continue;
            }
            if ($cid !== '') {
                $usedIds[$cid] = true;
            }
            $ordered[] = $staleChild;
        }

        $node['children'] = $ordered;
        return $node;
    }
    if (!empty($node['children']) && is_array($node['children'])) {
        foreach ($node['children'] as $idx => $child) {
            if (is_array($child)) {
                $node['children'][$idx] = smartSidebarSyncQuickLinksNode($child, $quickLinkNodes);
            }
        }
    }
    return $node;
}

function smartSidebarReplaceLeftQuickLinks(array $node): array {
    if (($node['type'] ?? '') === 'home_quick_links') {
        $node['type'] = 'sidebar_subdistricts';
        $node['props'] = ['title' => 'ศกร.ระดับตำบล (17 ตำบล)', 'limit' => 17];
        $node['children'] = [];
        return $node;
    }
    if (!empty($node['children']) && is_array($node['children'])) {
        foreach ($node['children'] as $idx => $child) {
            if (is_array($child)) {
                $node['children'][$idx] = smartSidebarReplaceLeftQuickLinks($child);
            }
        }
    }
    return $node;
}

function smartSidebarHydrate(array $document): array {
    $ctx = smartSidebarContext();
    if (!isset($document['regions'])) {
        $document['regions'] = $ctx['roots'];
        return $document;
    }
    if (is_array($document['regions'])) {
        if (isset($document['regions']['left']) && is_array($document['regions']['left'])) {
            $document['regions']['left'] = smartSidebarReplaceLeftQuickLinks($document['regions']['left']);
        }
        if (!empty($ctx['quickLinkNodes'])) {
            foreach ($document['regions'] as $side => $regionNode) {
                if ($side !== 'left' && is_array($regionNode)) {
                    $document['regions'][$side] = smartSidebarSyncQuickLinksNode($regionNode, $ctx['quickLinkNodes']);
                }
            }
        }
    }
    return $document;
}

function smartSidebarUrl(string $value): string {
    if ($value === '' || preg_match('~[\x00-\x20\x7f\\\\]~',$value) || str_starts_with($value,'//')) return '';
    $parts = parse_url($value);
    if ($parts === false || isset($parts['user']) || isset($parts['pass'])) return '';
    $scheme = strtolower($parts['scheme'] ?? '');
    if ($scheme === '') return $value;
    if (in_array($scheme,['mailto','tel','sms'],true)) return empty($parts['path']) ? '' : $value;
    return in_array($scheme,['http','https'],true) && !empty($parts['host']) ? $value : '';
}

function smartSidebarHref(string $value): string {
    $url = smartSidebarUrl($value);
    if ($url === '') return '';
    if (BASE_URL !== '' && str_starts_with($url,BASE_URL.'/')) return $url;
    return resolveUrl($url);
}

function smartSidebarLinkIsCurrent(string $rawUrl, string $href, string $currentUrl): bool {
    if ($href === '' || isExternalUrl($rawUrl)) return false;
    $target = parse_url($href);
    $current = parse_url($currentUrl);
    if (!$target || !$current || isset($target['fragment'])) return false;
    $path = static fn(array $parts): string => preg_replace('~/index\.php$~', '', rtrim($parts['path'] ?? '', '/'));
    if ($path($target) !== $path($current)) return false;
    parse_str($target['query'] ?? '', $expected);
    parse_str($current['query'] ?? '', $actual);
    foreach ($expected as $key => $value) {
        if (($actual[$key] ?? null) !== $value) return false;
    }
    return $expected !== [] || $actual === [];
}

function smartSidebarQuickLinkInk(string $color): string {
    $channels = str_split(substr($color,1),2);
    $linear = array_map(static function (string $channel): float {
        $value = hexdec($channel) / 255;
        return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
    }, $channels);
    $brightness = $linear[0] * 0.2126 + $linear[1] * 0.7152 + $linear[2] * 0.0722;
    return $brightness > 0.179 ? '#000000' : '#ffffff';
}

function smartRenderSidebarNode(array $node, callable $render, callable $attributes, bool $editing, int $menuDepth, string $currentUrl, int $pageId = 0, string $activeTemplate = ''): string {
    ['id'=>$id,'type'=>$type,'props'=>$props,'children'=>$children] = $node;
    $output = fn(int $depth): string => implode('',array_map(fn(array $child): string => $render($child,$depth),$children));
    if ($type === 'home_sidebar') {
        $key = $props['template'] ?? '';
        $template = smartSidebarTemplates()[$key] ?? null;
        $class = $template ? 'smc-sidebar-template smc-sidebar-template--'.$key : '';
        $style = $template ? '--smc-side-accent:'.$template['accent'].';--smc-side-surface:'.$template['surface']
            .';--smc-side-ink:'.$template['ink'].';' : '';
        $side = $id === smartSidebarRootIds()['left'] ? 'left' : 'right';
        if ($side === 'left' && !empty($children)) {
            $children = array_map(static fn($child) => is_array($child) ? smartSidebarReplaceLeftQuickLinks($child) : $child, $children);
            $output = fn(int $depth): string => implode('',array_map(fn(array $child): string => $render($child,$depth),$children));
        }
        $before = $after = '';
        if (($template['side'] ?? '') === $side) {
            $class .= ' sena-sidebar-modern';
            if ($side === 'left') {
                $before = smartLeftSidebarExtras($key,$editing,$children);
                $after = function_exists('smartLeftSidebarAfter') ? smartLeftSidebarAfter($key,$editing,$children) : '';
            }
        }
        $options = smartSidebarOptions();
        $option = static fn(string $name): string => (string)smartValue($props[$name] ?? '',$options[$name]);
        $data = ' data-sidebar-side="'.$side.'" data-sidebar-page="'.$pageId.'" data-sidebar-template="'.e($key).'"';
        if (($template['side'] ?? '') === $side) $data .= ' data-sidebar-current-url="'.e($currentUrl).'"';
        foreach (['headingColor'=>'heading','textColor'=>'text','iconColor'=>'icon','sidebarFontSize'=>'font-size','sidebarIconSize'=>'icon-size'] as $name=>$property) {
            $value = $option($name);
            if ($value !== '') {
                $style .= '--sena-sidebar-'.$property.':'.$value.(str_ends_with($property,'size') ? 'px' : '').';';
                $data .= ' data-sidebar-custom-'.$property;
            }
        }
        $font = smartFontStack($option('sidebarFont'));
        if ($font !== '') $style .= '--sena-sidebar-font:'.$font.';';
        foreach (['sidebarWidth'=>'width','sidebarSticky'=>'sticky','sidebarCollapse'=>'collapse','sidebarCompact'=>'compact',
                  'sidebarActive'=>'active','sidebarHover'=>'hover','sidebarShadow'=>'shadow','sidebarAnimation'=>'animation'] as $name=>$suffix) {
            $value = $option($name);
            if ($value !== '') $data .= ' data-sidebar-'.$suffix.'="'.e($value).'"';
        }
        return '<div'.$attributes($class,$style).$data.'>'.$before.$output(0).$after.'</div>';
    }
    $context = smartSidebarContext();
    $sourceKey = (string)($props['sourceKey'] ?? '');
    $source = $context['sourceRows'][$type][$sourceKey] ?? null;
    $defaults = $context['defaults'][$type][$sourceKey] ?? [];
    if ($sourceKey !== '' && !$source) {
        return $editing ? '<div'.$attributes().'><span class="smc-empty">ไม่พบข้อมูลต้นทาง</span></div>' : '';
    }
    $defaultLabel = smartRegistry()[$type]['label'];
    $property = static fn(string $key,string $fallback = ''): string => (string)(($props[$key] ?? '') !== '' ? $props[$key] : ($defaults[$key] ?? $fallback));
    $title = str_replace('เมนูลัดนำแนะ', 'เมนูลัดแนะนำ', $property('title',$defaultLabel));
    $icon = static fn(string $fallback): string => normalizeLucideIconName($property('icon'),$fallback);
    $edit = static fn(string $key,string $value): string => $editing ? '<span data-smart-edit="'.e($key).'">'.e($value).'</span>' : e($value);
    if ($type === 'home_nav') {
        return '<div'.$attributes('sidebar-card smc-sidebar-widget').'><h2 class="sidebar-card-header" id="smc-heading-'.e($id)
            .'"><i data-lucide="'.e($icon('menu')).'" aria-hidden="true"></i>'.$edit('title',$title).'</h2>'
            .'<nav class="sidebar-nav" data-smart-grid-content aria-labelledby="smc-heading-'.e($id).'">'.$output(0).'</nav></div>';
    }
    if ($type === 'home_nav_group') {
        return '<div'.$attributes('sidebar-nav-group smc-sidebar-widget').'><div class="sidebar-nav-group-label">'
            .'<span class="smc-sidebar-group-mark" aria-hidden="true"><i data-lucide="'
            .e(normalizeLucideIconName($source['icon'] ?? '', 'layers')).'"></i></span>'
            .$edit('title',$title).'</div><div data-smart-grid-content>'.$output($menuDepth+1).'</div></div>';
    }
    if ($type === 'home_executives' || $type === 'home_categories' || $type === 'home_quick_links') {
        $qlFoldAttr = '';
        $qlFoldBtn = '';
        if ($type === 'home_quick_links' && !empty($context['quickLinkNodes'])) {
            $syncedNode = smartSidebarSyncQuickLinksNode($node, $context['quickLinkNodes']);
            $children = $syncedNode['children'];
            $output = fn(int $depth): string => implode('',array_map(fn(array $child): string => $render($child,$depth),$children));
            if (!$editing) {
                $activeQlCount = 0;
                foreach ($children as $ch) {
                    $csk = (string)($ch['props']['sourceKey'] ?? '');
                    if ($csk === '' || !empty($context['sourceRows']['home_quick_link'][$csk])) {
                        $activeQlCount++;
                    }
                }
                if ($activeQlCount > 12) {
                    $qlFoldAttr = ' data-ql-collapsible="12"';
                    $qlFoldBtn = '<button type="button" class="sena-ql-toggle-btn" data-ql-expand-btn aria-expanded="false" data-total-count="' . $activeQlCount . '"><span>ดูเมนูลัดทั้งหมด (' . $activeQlCount . ')</span><i data-lucide="chevron-down" style="width:14px;height:14px" aria-hidden="true"></i></button>';
                }
            }
        }
        [$wrap,$list,$fallback] = match($type) {
            'home_executives' => ['sidebar-executives-widget','sidebar-executives-list','award'],
            'home_categories' => ['sidebar-categories','sidebar-cat-list','tag'],
            default => ['smc-sidebar-quick-links','sidebar-links','link'],
        };
        return '<div'.$attributes($wrap.' smc-sidebar-widget').$qlFoldAttr.'><div class="sidebar-card-header"><i data-lucide="'.e($icon($fallback))
            .'" style="width:16px;height:16px" aria-hidden="true"></i>'.$edit('title',$title).'</div>'
            .'<div class="'.$list.'" data-smart-grid-content>'.$output(0).'</div>'.$qlFoldBtn.'</div>';
    }
    if ($type === 'home_executive') {
        $nameSize = normalizeFontSizeValue($source['name_font_size'] ?? 17,17,12,32);
        $positionSize = normalizeFontSizeValue($source['position_font_size'] ?? 13,13,10,28);
        $position = $property('text','');
        $photo = ($props['image'] ?? '') !== '' ? smartUrl($props['image']) : normalizeRichContentUrl($property('image'));
        $portrait = $source['portrait'] ?? normalizePortraitFraming($source ?? []);
        return '<div'.$attributes('executive-card-vertical',"--executive-name-font-size:{$nameSize}px;--executive-position-font-size:{$positionSize}px;").'>'
            .'<div class="executive-img-wrapper"><div class="executive-img-large portrait-frame" '.portraitFrameAttributes($portrait).'>'
            .($photo !== '' ? '<img src="'.e($photo).'" alt="'.e($title).'" loading="lazy"'.($editing ? ' data-smart-field="image"' : '').'>'
                : '<div class="placeholder-img"><i data-lucide="user" style="width:48px;height:48px;color:var(--text-muted)"></i></div>')
            .'</div></div><div class="executive-info-center"><div class="executive-name-center">'.nl2br($edit('title',$title))
            .'</div><div class="executive-position-center">'.nl2br($edit('text',$position)).'</div>'
            .($property('message') !== '' ? '<p class="smc-profile-message">'.nl2br($edit('message',$property('message'))).'</p>' : '').'</div></div>';
    }
    $rawUrl = $property('url');
    $href = smartSidebarHref($rawUrl);
    $target = $property('target',$type === 'home_quick_link' ? '_blank' : '_self') === '_blank' ? '_blank' : '_self';
    $targetAttr = ' target="'.$target.'"'.($target === '_blank' ? ' rel="noopener noreferrer"' : '');
    $style = '';
    $data = '';
    $active = false;
    if ($type === 'home_nav_link') {
        $active = smartSidebarLinkIsCurrent($rawUrl,$href,$currentUrl);
        $class = 'sidebar-nav-item'.($active ? ' active' : '');
        $style = '--menu-depth:'.$menuDepth.';';
        $content = '<span class="sidebar-nav-icon" aria-hidden="true"><i data-lucide="'.e($icon('chevron-right'))
            .'"></i></span><span class="sidebar-nav-text">'.$edit('title',$title).'</span>';
    } elseif ($type === 'home_category') {
        $class = 'smc-sidebar-category';
        $content = '<i data-lucide="'.e($icon('folder')).'" style="width:14px;height:14px" aria-hidden="true"></i>'.$edit('title',$title);
        if (in_array($activeTemplate,['r02','r03','r04','r06'],true) && function_exists('smartRightSidebarNewsCount')) {
            $count = smartRightSidebarNewsCount($source);
            if ($count !== null) $data .= ' data-sidebar-news-count="'.(int)$count.'"';
        }
    } else {
        $class = 'sidebar-link-btn';
        $color = $property('color','#3b82f6');
        $color = preg_match('/^#[0-9a-f]{6}$/iD',$color) ? $color : '#3b82f6';
        $style = '--smc-quick-link-source:'.$color.';background:var(--smc-quick-link-bg,var(--smc-side-link-bg,var(--smc-quick-link-source)));';
        if (!empty($props['color'])) {
            $style .= '--smc-quick-link-bg:'.$color.';--smc-quick-link-ink:'.smartSidebarQuickLinkInk($color).';';
        }
        $photo = ($props['image'] ?? '') !== '' ? smartUrl($props['image']) : $property('image');
        $content = ($photo !== '' ? '<img src="'.e($photo).'" alt="" referrerpolicy="no-referrer"'.($editing ? ' data-smart-field="image"' : '').'>'
            : '<i data-lucide="'.e($icon('link')).'" style="width:22px;height:22px" aria-hidden="true"></i>').$edit('title',$title);
    }
    $audience = $type === 'home_quick_link' ? ' data-service-audience="'.e($property('audience','general')).'"' : '';
    if ($href === '') return '<div'.$attributes($class,$style).$audience.$data.'>'.$content.'</div>';
    return '<a'.$attributes($class,$style).$audience.$data.' href="'.e($href).'"'.$targetAttr.($active ? ' aria-current="page"' : '').'>'.$content.'</a>';
}
