<?php
require_once __DIR__ . '/smart_documents.php';
require_once __DIR__ . '/cms_managed_parts.php';

function smartRows(PDO $db, array $props, int $limit, int $offset, bool $rawNews = false): array {
    $source = $props['source'];
    $direction = $props['sort'] === 'oldest' ? 'ASC' : 'DESC';
    $window = " LIMIT " . ($limit + 1) . " OFFSET " . $offset;
    if ($source === 'manual') {
        $rows = [];
        foreach (preg_split('/\R/u', $props['items'], -1, PREG_SPLIT_NO_EMPTY) as $line) {
            [$title, $url, $text] = array_pad(array_map('trim', explode('|', $line, 3)), 3, '');
            $rows[] = compact('title','url','text');
        }
        return array_slice($rows, $offset, $limit + 1);
    }
    if ($source === 'news') {
        $category = (int)$props['category'];
        if ($direction === 'ASC') {
            $count = getPublishedNewsCount($db, $category);
            $start = max(0, $count - $offset - $limit - 1);
            $rows = $count > $offset ? array_reverse(getPublishedNewsItems($db, min($limit + 1, $count - $offset), $start, $category)) : [];
        } else {
            $rows = getPublishedNewsItems($db, $limit + 1, $offset, $category);
        }
        if ($rawNews) return $rows;
        return array_map(fn($row) => ['title'=>$row['title'], 'text'=>$row['excerpt'], 'image'=>$row['cover_image'] ?: $row['image'],
            'url'=>publishedNewsUrl($row)], $rows);
    }
    if ($source === 'facebook') {
        $state = getPublicFacebookNewsState($db);
        if (empty($state['enabled']) || empty($state['page_id'])) return [];
        $params = [$state['page_id']];
        $filter = '';
        if ((int)$props['category'] > 0) {
            $filter = ' AND o.category_id=?';
            $params[] = (int)$props['category'];
        }
        $stmt = $db->prepare("SELECT p.title, p.excerpt AS text, p.post_id AS facebook_id, COALESCE(NULLIF(o.cover_image,''),p.image) AS image
                            FROM facebook_news_posts p LEFT JOIN facebook_news_overrides o ON o.page_id=p.page_id AND o.post_id=p.post_id
                            WHERE p.page_id=? $filter ORDER BY p.published_at $direction,p.post_id $direction $window");
        $stmt->execute($params);
        return array_map(static fn(array $row): array => $row + ['url' => publishedNewsUrl($row)], $stmt->fetchAll());
    }
    if ($source === 'custom') {
        $params = [$props['type']];
        $sql = 'SELECT title,fields FROM smart_content_entries WHERE type_slug=? AND is_published=1';
        foreach (['category'=>'category','year'=>'fiscal_year'] as $key => $column) {
            if ($props[$key] === '') continue;
            $sql .= ' AND '.$column.'=?';
            $params[] = $props[$key];
        }
        $stmt = $db->prepare($sql." ORDER BY id $direction $window");
        $stmt->execute($params);
        return array_map(static function ($row) {
            $fields = cmsJsonDecode($row['fields']);
            $text = $fields['summary'] ?? implode(' · ', array_filter($fields, 'is_scalar'));
            return ['title'=>$row['title'],'text'=>$text,'url'=>$fields['url'] ?? '', 'image'=>$fields['image'] ?? '', 'alt'=>$fields['alt'] ?? ''];
        }, $stmt->fetchAll());
    }
    if ($source === 'api') {
        $stmt = $db->prepare('SELECT items FROM smart_sources WHERE slug=?');
        $stmt->execute([$props['type']]);
        $rows = cmsJsonDecode($stmt->fetchColumn() ?: '[]');
        $rows = array_values(array_filter($rows,fn($row) => ($props['category'] === '' || ($row['category'] ?? '') === $props['category'])
            && ($props['year'] === '' || ($row['year'] ?? '') === $props['year'])));
        if ($direction === 'ASC') $rows = array_reverse($rows);
        return array_slice($rows,$offset,$limit+1);
    }
    $spec = [
        'downloads'=>['downloads','title','description','NULL','download.php?id='],
        'reports'=>['operation_reports','title','COALESCE(result_summary,excerpt)','image','report_detail.php?id='],
        'executives'=>['sidebar_executives','name','position','image',null],
        'newsletters'=>['newsletters','title','excerpt','image','news_detail.php?type=newsletter&id='],
        'articles'=>['articles','title','excerpt','image','news_detail.php?type=article&id='],
    ];
    if (!isset($spec[$source])) return [];
    [$table,$title,$text,$image,$prefix] = $spec[$source];
    $sql = "SELECT id,$title AS title,$text AS text,$image AS image FROM $table WHERE is_active=1";
    $params = [];
    if ($source === 'reports' && $props['year'] !== '') {
        $sql .= ' AND fiscal_year=?';
        $params[] = $props['year'];
    }
    if (in_array($source, ['newsletters','articles'], true) && (int)$props['category'] > 0) {
        $sql .= ' AND category_id=?';
        $params[] = (int)$props['category'];
    }
    $stmt = $db->prepare($sql." ORDER BY id $direction $window");
    $stmt->execute($params);
    return array_map(fn($row) => $row + ['url'=>$prefix === null ? '' : $prefix . (int)$row['id']], $stmt->fetchAll());
}

function smartLink(string $url): string {
    if (preg_match('~^(news_detail|report_detail|download)\.php\?~', $url)) $url = '/'.$url;
    return smartUrl($url);
}

function smartEmbed(string $kind, string $url): string {
    $parts = parse_url(smartUrl($url));
    $host = strtolower($parts['host'] ?? '');
    $path = $parts['path'] ?? '';
    if ($kind === 'calendar' && $host === 'calendar.google.com' && $path === '/calendar/embed') return $url;
    if ($kind === 'map' && in_array($host,['www.google.com','maps.google.com'],true) && str_starts_with($path, '/maps/embed')) return $url;
    if ($kind !== 'video') return '';
    parse_str($parts['query'] ?? '',$query);
    if ($host === 'drive.google.com' && preg_match('~^/file/d/([A-Za-z0-9_-]{8,100})(?:/(?:view|preview))?/?$~D',$path,$m)) {
        $key = is_string($query['resourcekey'] ?? null) && preg_match('/^[A-Za-z0-9_-]{1,150}$/D',$query['resourcekey']) ? '?resourcekey='.$query['resourcekey'] : '';
        return 'https://drive.google.com/file/d/'.$m[1].'/preview'.$key;
    }
    if (in_array($host,['vimeo.com','www.vimeo.com','player.vimeo.com'],true) && preg_match('~^/(?:video/)?([0-9]{1,16})/?$~D',$path,$m)) {
        $hash = is_string($query['h'] ?? null) && preg_match('/^[a-f0-9]{6,32}$/D',$query['h']) ? '?h='.$query['h'] : '';
        return 'https://player.vimeo.com/video/'.$m[1].$hash;
    }
    $id = $host === 'youtu.be' ? trim($path,'/') : (in_array($host,['youtube.com','www.youtube.com','www.youtube-nocookie.com'],true)
        ? ($query['v'] ?? (str_starts_with($path,'/embed/') ? substr($path,7) : '')) : '');
    return is_string($id) && preg_match('/^[\w-]{11}$/D',$id) ? 'https://www.youtube-nocookie.com/embed/'.$id : '';
}

function smartSlot(PDO $db, int $id): string {
    if ($id <= 0) return '';
    $page = cmsGetPageById($db,$id);
    if (!$page || $page['status'] === 'archived') return '';
    $release = smartRelease($db,$page);
    return $release ? smartRender($db,$page,$release['document'],$release['legacy'],frozen:$release['frozen']) : '';
}

function smartLegacyVisual(array $section, array $overrides, bool $editing): array {
    $section['_smart_edit'] = $editing;
    foreach (['title','subtitle','content'] as $key) {
        if (isset($overrides[$key])) $section[$key] = $overrides[$key];
    }
    if (!empty($overrides['newsTemplate'])) $section['settings']['_smart_news_template'] = $overrides['newsTemplate'];
    if (!empty($overrides['newsLimit'])) $section['settings']['_smart_news_limit'] = (int)$overrides['newsLimit'];
    if (isset($overrides['image'])) $section['settings']['image_url'] = smartUrl($overrides['image']);
    if (isset($overrides['videos'])) {
        $section['_smart_videos'] = [];
        foreach (array_slice(preg_split('/\R/u',$overrides['videos'],-1,PREG_SPLIT_NO_EMPTY),0,24) as $line) {
            [$title,$url] = array_pad(array_map('trim',explode('|',$line,2)),2,'');
            $url = smartEmbed('video',$url);
            if ($url !== '') $section['_smart_videos'][] = ['title'=>$title,'url'=>$url,'code'=>''];
        }
    }
    foreach ($section['blocks'] as &$block) {
        $prefix = 'block'.(int)$block['id'].'_';
        foreach (['title'=>'title','content'=>'content','image'=>'image_url','url'=>'link_url'] as $key=>$column) {
            if (isset($overrides[$prefix.$key])) {
                $value = $overrides[$prefix.$key];
                $block[$column] = $key === 'image' || $key === 'url' ? smartUrl($value) : $value;
            }
        }
    }
    unset($block);
    return $section;
}

function smartVisualCss(string $id, array $node): string {
    $rules = [];
    $media = ['desktop'=>'(min-width:1024px)','tablet'=>'(641px <= width < 1024px)','mobile'=>'(width < 641px)'];
    $selector = '.smc-document #smc-'.$id;
    $fields = smartVisualFields();
    $type = $node['type'] ?? '';
    $widget = in_array($type,['home_nav','home_nav_group','home_executives','home_categories','home_quick_links'],true);
    $innerSelector = $selector.' > [data-smart-grid-content]';
    $textSelector = match($type) {
        'home_nav_group' => $selector.' > .sidebar-nav-group-label',
        'home_executive' => $selector.' :is(.executive-name-center,.executive-position-center)',
        default => $widget ? $selector.' > .sidebar-card-header' : '',
    };
    $mediaSelector = match($type) {
        'home_executive' => $selector.' .executive-img-large > img',
        'basic_image' => $selector.' .basic-info-featured-media > img',
        'report_intro' => $selector.' .report-intro-media > img',
        'legacy_section' => $selector.'.smc-legacy_section :is(img,iframe)',
        default => $selector.':not(.smc-legacy_section) > :is(img,iframe)',
    };
    foreach ($media as $device=>$query) {
        $declarations = $mediaDeclarations = $innerDeclarations = '';
        $visual = smartVisualStyles($node['visual'][$device] ?? []);
        if (isset($visual['offsetX']) || isset($visual['offsetY'])) {
            $declarations .= 'translate:'.($visual['offsetX'] ?? '0px').' '.($visual['offsetY'] ?? '0px').'!important;';
            unset($visual['offsetX'],$visual['offsetY']);
        }
        $textDeclarations = '';
        foreach ($visual as $key=>$value) {
            $property = $fields[$key][2];
            if (in_array($key,['fit','ratio'],true)) {
                $mediaDeclarations .= "$property:$value;";
                continue;
            }
            $declaration = "$property:$value!important;";
            if ($key === 'display' && $value === 'grid') {
                $width = ($node['responsive'][$device]['grid'] ?? false) ? 12 : (int)$node['responsive'][$device]['columns'];
                $declaration .= "grid-template-columns:repeat($width,minmax(0,1fr));";
            }
            if ($widget && in_array($key,['display','direction','wrap','align','justify','gap'],true)) {
                $innerDeclarations .= $declaration;
            } elseif ($textSelector !== '' && in_array($key,['fontSize','fontWeight','lineHeight','textAlign','textColor'],true)) {
                $textDeclarations .= $declaration;
            } else {
                // Existing appearance values are inline. A breakpoint override takes priority.
                $declarations .= $declaration;
                if ($key === 'display' && ($node['responsive'][$device]['hidden'] ?? false)) $declarations .= 'display:none!important;';
            }
        }
        $styles = '';
        foreach ([$selector=>$declarations,$mediaSelector=>$mediaDeclarations,$innerSelector=>$innerDeclarations,$textSelector=>$textDeclarations] as $target=>$value) {
            if ($value !== '') $styles .= $target.'{'.$value.'}';
        }
        if ($styles !== '') $rules[] = '@media '.$query.'{'.$styles.'}';
    }
    return implode('',$rules);
}

function smartRender(PDO $db,array $page,array $document,array $legacy, ?string $templatePreview = null, ?array $newsOptions = null, bool $editing = false, bool $frozen = false, string $instance = '', ?string $region = null): string {
    $registry = smartRegistry();
    $sections = $frozen ? array_column($legacy,null,'id') : smartLinkedSections($db,$page,$legacy);
    $visualCss = '';
    $pageTheme = $region === null ? ($document['theme'] ?? []) : [];
    $siteTypography = smartSiteTypography(getSettings(),($page['page_type'] ?? '') === 'home' ? 'home' : 'other');
    $globalTheme = array_filter($siteTypography) + smartGlobalTheme();
    $theme = array_filter($pageTheme) + $globalTheme;
    $themeFields = smartThemeFields();
    $accent = smartValue($theme['accent'],$themeFields['accent']) ?: '#194880';
    $font = smartFontStack($theme['font']);
    $pageColor = smartValue($pageTheme['textColor'] ?? '',$themeFields['textColor']);
    $layout = smartValue($pageTheme['layout'] ?? '',$themeFields['layout']);
    $pageScale = smartValue($pageTheme['fontScale'] ?? '', $themeFields['fontScale']);
    $globalScale = $siteTypography['fontScale'] ?: '100%';
    $scale = $pageScale !== '' ? (int)$pageScale / (int)$globalScale * 100 : 100;
    $spacing = ['compact'=>'12px','regular'=>'20px','wide'=>'34px'][$theme['spacing']] ?? '20px';
    $radius = $theme['radius'] === 'square' ? '0px' : '12px';
    $homeNewsTemplate = $templatePreview ?? (($page['page_type'] ?? '') === 'home' ? publishedHomeNewsTemplate() : '');
    $sidebarCurrentUrl = smartPublicUrl($page);
    $sidebarTemplate = $region === null ? '' : ($document['regions'][$region]['props']['template'] ?? '');
    $render = function (array $node, int $menuDepth = 0) use (&$render,$registry,$sections,$page,$db,$homeNewsTemplate,$newsOptions,$templatePreview,$editing,$instance,$sidebarCurrentUrl,$sidebarTemplate,&$visualCss): string {
        ['id'=>$id,'type'=>$type,'props'=>$p,'children'=>$children,'responsive'=>$responsive] = $node;
        $def = $registry[$type];
        if ($instance !== '') $id = substr(hash('sha256',$instance.':'.$id),0,32);
        $idAttr = e($id);
        $visualCss .= smartVisualCss($id,$node);
        $classes = 'smc-node smc-'.$type;
        $vars = '';
        $nodeFont = smartFontStack($p['font'] ?? '');
        $nodeScale = smartValue($p['fontScale'] ?? '', smartTypographyFields()['fontScale']);
        $nodeColor = smartValue($p['textColor'] ?? '',smartTypographyFields()['textColor']);
        if ($nodeColor !== '') { $classes .= ' smc-node-colored'; $vars .= '--smc-node-ink:'.$nodeColor.';'; }
        if ($nodeFont !== '' || $nodeScale !== '') {
            $classes .= ' smc-node-typography';
            if ($nodeFont !== '') $vars .= '--smc-node-font:'.$nodeFont.';';
            if ($nodeScale !== '') $vars .= '--smc-node-size:'.$nodeScale.';';
        }
        foreach (['desktop'=>'d','tablet'=>'t','mobile'=>'m'] as $device=>$key) {
            $values = $responsive[$device];
            if (!empty($values['grid'])) $classes .= ' smc-grid-'.$key;
            if (!empty($values['rows'])) $vars .= '--smc-rows-'.$key.':'.(int)$values['rows'].';';
            if (isset($values['position'])) {
                ['x'=>$x,'y'=>$y,'w'=>$w,'h'=>$h] = $values['position'];
                $vars .= "--smc-position-col-$key:".($x+1)." / span $w;--smc-position-row-$key:".($y+1)." / span $h;";
            }
            if ($values['hidden']) $classes .= ' smc-hide-'.$key;
            $vars .= "--smc-$key:".$values['columns'].";--smc-gap-$key:".(['compact'=>'4px','regular'=>'var(--smc-space)','wide'=>'calc(var(--smc-space) * 1.6)'][$values['density']]).';';
        }
        $appearance = $node['appearance'] ?? [];
        foreach (['padding'=>'padding','margin'=>'margin','gap'=>'gap','radius'=>'border-radius','borderWidth'=>'border-width'] as $name=>$property) {
            if (isset($appearance[$name])) {
                $vars .= $property.':'.(int)$appearance[$name].'px;';
                if ($name === 'borderWidth') $vars .= 'border-style:solid;';
            }
        }
        foreach (['background'=>'background-color','borderColor'=>'border-color'] as $name=>$property) {
            if (!empty($appearance[$name])) $vars .= $property.':'.$appearance[$name].';';
        }
        $shadow = ['none'=>'none','soft'=>'0 2px 8px #14274414','raised'=>'0 5px 16px #14274429'][$appearance['shadow'] ?? ''] ?? '';
        if ($shadow !== '') $vars .= 'box-shadow:'.$shadow.';';
        if (!empty($appearance['mediaWidth'])) $vars .= '--smc-media-width:'.(int)$appearance['mediaWidth'].'%;';
        if (!empty($appearance['mediaHeight'])) $vars .= '--smc-media-height:'.(int)$appearance['mediaHeight'].'px;';
        $pinned = !empty($appearance['sidebarPinned']) ? ' data-sidebar-pinned' : '';
        $attributes = static fn(string $extra = '', string $defaults = ''): string =>
            ' id="smc-'.$idAttr.'" data-smart-node="'.$idAttr.'" class="'.e(trim($classes.' '.$extra)).'" style="'.e($defaults.$vars).'"'.$pinned;
        $attr = $attributes();
        $edit = static fn($key,$value) => '<span data-smart-edit="'.e($key).'">'.e($value).'</span>';
        $title = $p['title'] ?? '';
        $heading = $title !== '' ? '<h2>'.$edit('title',$title).'</h2>' : '';
        $text = isset($p['text']) ? '<p>'.$edit('text',$p['text']).'</p>' : '';
        $url = smartLink($p['url'] ?? '');
        $link = $url !== '' ? '<a class="smc-action" href="'.e($url).'">'.$edit('label',$p['label'] ?? $title).'</a>' : '';
        $imageUrl = smartUrl($p['image'] ?? '');
        $image = $imageUrl !== '' ? '<img data-smart-field="image" src="'.e($imageUrl).'" alt="'.e($p['alt'] ?? '').'" loading="lazy" decoding="async">' : '';
        switch ($def['renderer']) {
            case 'home-sidebar':
                $node['id'] = $id;
                return smartRenderSidebarNode($node,$render,$attributes,$editing,$menuDepth,$sidebarCurrentUrl,(int)($page['id'] ?? 0),$sidebarTemplate);
            case 'sidebar-widget':
                return smartRenderSidebarWidget($db,$type,$p,$attributes('sena-sidebar-widget smc-sidebar-widget'),$editing);
            case 'wrapper':
                $tag = $type === 'section' ? 'section' : 'div';
                return '<'.$tag.$attr.'>'.implode('',array_map($render,$children)).'</'.$tag.'>';
            case 'legacy':
                $section = $sections[$p['sectionId']] ?? null;
                $html = $section ? cmsRenderSectionsHtml($page,[smartLegacyVisual($section,$node['overrides'] ?? [],$editing)],false) : '';
                break;
            case 'managed-page-part':
                $html = cmsRenderManagedPart($type,$p,$page,$id,$editing);
                break;
            case 'global':
                $asset = smartLibraryItem($db,(int)$p['reference']);
                $html = $asset && $instance === '' ? smartRender($db,$page,$asset,[],instance:$id) : '';
                break;
            case 'heading':
                $tag = $p['level'];
                $html = '<'.$tag.'>'.$edit('title',$title).'</'.$tag.'>';
                break;
            case 'text': $html = $text; break;
            case 'rich': $html = '<div class="rich-content">'.(class_exists('DOMDocument') ? sanitizeRichContent($p['text']) : e($p['text'])).'</div>'; break;
            case 'quote': $html = '<blockquote>'.$edit('text',$p['text']).'</blockquote>'; break;
            case 'image': $html = $image; break;
            case 'button':
            case 'link': $html = $link; break;
            case 'divider': $html = '<hr>'; break;
            case 'spacer': $html = ''; break;
            case 'accordion': $html = '<details><summary>'.$edit('title',$title).'</summary>'.$text.'</details>'; break;
            case 'statistic': $html = '<strong>'.$edit('text',$p['text']).'</strong>'.$heading; break;
            case 'hero': $html = '<div>'.$heading.$text.$link.'</div>'.$image; break;
            case 'panel': $html = $heading.$text.$link; break;
            case 'video':
            case 'map':
                $src = smartEmbed($def['renderer'],$p['url']);
                $html = $heading.($src ? '<iframe data-smart-field="url" src="'.e($src).'" title="'.e($title ?: $def['label']).'" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" sandbox="allow-scripts allow-same-origin allow-presentation" allowfullscreen></iframe>' : '');
                break;
            case 'calendar':
                require_once __DIR__ . '/agency_calendar.php';
                $html = $heading . renderAgencyCalendarWidget($db, false);
                break;
            case 'table':
                $rows = preg_split('/\R/u',$p['items'],-1,PREG_SPLIT_NO_EMPTY);
                $html = $heading.'<div class="smc-table-scroll"><table>';
                foreach ($rows as $i=>$line) {
                    $html .= $i === 0 ? '<thead><tr>' : ($i === 1 ? '<tbody><tr>' : '<tr>');
                    foreach (explode('|',$line) as $cell) $html .= $i === 0 ? '<th scope="col">'.e(trim($cell)).'</th>' : '<td>'.e(trim($cell)).'</td>';
                    $html .= $i === 0 ? '</tr></thead>' : '</tr>';
                }
                $html .= (count($rows)>1 ? '</tbody>' : '').'</table></div>';
                break;
            case 'gallery':
                $html = $heading.'<div class="smc-card-grid">';
                foreach (preg_split('/\R/u',$p['items'],-1,PREG_SPLIT_NO_EMPTY) as $line) {
                    [$src,$alt] = array_pad(explode('|',$line,2),2,'');
                    if ($src = smartUrl($src)) $html .= '<figure><img src="'.e($src).'" alt="'.e(trim($alt)).'" loading="lazy"></figure>';
                }
                $html .= '</div>';
                break;
            default:
                $param = 'part_'.$id;
                $pageNo = filter_var($_GET[$param] ?? 1,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>250]]) ?: 1;
                $requestedTemplate = $p['template'] ?? '';
                $template = $templatePreview ?? ($requestedTemplate === 'builder-grid' ? '' : (normalizeHomeNewsTemplate($requestedTemplate) ?: $homeNewsTemplate));
                $useHomeNewsTemplate = $template !== '' && $type === 'news' && $p['source'] === 'news';
                $options = $useHomeNewsTemplate && homeNewsTemplateUsesOptions($template)
                    ? ($newsOptions ?? publishedHomeNewsOptions()) : null;
                if ($templatePreview === null && $requestedTemplate !== '' && $options !== null) {
                    $options = homeNewsDisplayOptions(array_replace($options,['limit'=>$p['limit']]));
                }
                $limit = $options['limit'] ?? $p['limit'];
                try {
                    $rows = smartRows($db,$p,$limit,($pageNo-1)*$limit,$useHomeNewsTemplate);
                    $fallback = $p['fallback'];
                } catch (PDOException $error) {
                    $rows = [];
                    $fallback = $p['fallback'] ?: 'ข้อมูลส่วนนี้ยังไม่พร้อมใช้งาน';
                    error_log('Smart CMS data source unavailable.');
                }
                $cards = $def['renderer'] === 'cards';
                $html = $heading;
                if ($useHomeNewsTemplate) $html .= renderHomeNewsTemplate($template,array_slice($rows,0,$limit),$options,(int)$p['category']);
                elseif (!$rows) $html .= '<p class="smc-empty">'.e($fallback).'</p>';
                else {
                    $html .= $cards ? '<div class="smc-card-grid">' : '<ul class="smc-list">';
                    foreach (array_slice($rows,0,$p['limit']) as $row) {
                        $href = smartLink($row['url'] ?? '');
                        $src = smartUrl($row['image'] ?? '');
                        $name = e($row['title']);
                        $entry = $href !== '' ? '<a href="'.e($href).'">'.$name.'</a>' : $name;
                        $html .= $cards ? '<article class="smc-card">' : '<li>';
                        if ($cards && $src !== '') $html .= '<img src="'.e($src).'" alt="'.e($row['alt'] ?? '').'" loading="lazy">';
                        $html .= '<strong>'.$entry.'</strong><p>'.e(truncateText((string)($row['text'] ?? ''),160)).'</p>';
                        $html .= $cards ? '</article>' : '</li>';
                    }
                    $html .= $cards ? '</div>' : '</ul>';
                }
                $query = $_GET;
                $nextLink = static function ($n, $label) use ($query,$param,$idAttr) {
                    $query[$param] = $n;
                    return '<a href="?'.e(http_build_query($query)).'#smc-'.$idAttr.'">'.e($label).'</a>';
                };
                if (!$useHomeNewsTemplate && ($pageNo > 1 || count($rows)>$p['limit'])) {
                    $html .= '<nav aria-label="หน้ารายการ" class="smc-paging">'.($pageNo>1 ? $nextLink($pageNo-1,'หน้าก่อน') : '')
                        .'<span>หน้า '.$pageNo.'</span>'.($pageNo<250 && count($rows)>$p['limit'] ? $nextLink($pageNo+1,'หน้าถัดไป') : '').'</nav>';
                }
        }
        return '<div'.$attr.'>'.$html.'</div>';
    };
    $class = 'smc-document'.($region !== null ? ' smc-sidebar-document' : '').($layout !== '' ? ' smc-layout-'.$layout : '')
        .($pageColor !== '' ? ' smc-page-colored' : '');
    $nodes = $region === null ? $document['nodes'] : (isset($document['regions'][$region]) ? [$document['regions'][$region]] : []);
    $body = implode('',array_map($render,$nodes));
    return '<div class="'.e($class).'" style="--smc-accent:'.e($accent).';--smc-font:'.e($region === null ? ($font ?: 'inherit') : 'inherit')
        .($pageColor !== '' ? ';--smc-page-ink:'.e($pageColor) : '')
        .';--smc-font-size:'.round($scale, 4).'%;--smc-space:'.$spacing.';--smc-radius:'.$radius.'">'
        .($visualCss !== '' ? '<style>'.$visualCss.'</style>' : '').$body.'</div>';
}
