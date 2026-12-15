<?php

function smartBrokenInternalLinks(PDO $db): array {
    $links = $db->query("SELECT title,url FROM menus WHERE is_active=1 AND url<>'' UNION ALL SELECT title,url FROM quick_links WHERE is_active=1 AND url<>''")->fetchAll();
    $pages = $db->query("SELECT p.id,p.title FROM cms_pages p JOIN smart_documents d ON d.page_id=p.id
                          WHERE p.status<>'archived' ORDER BY p.id LIMIT 150")->fetchAll();
    foreach ($pages as $row) {
        $release = smartRelease($db,$row);
        if (!$release) continue;
        $walk = function ($node) use (&$walk,&$links,$row) {
            foreach (['url','image'] as $key) {
                if (!empty($node['props'][$key])) $links[] = ['title'=>$row['title'],'url'=>$node['props'][$key]];
            }
            foreach ($node['children'] as $child) $walk($child);
        };
        foreach ($release['document']['nodes'] as $node) $walk($node);
    }
    $root = realpath(__DIR__.'/..');
    $result = [];
    foreach ($links as $link) {
        $url = $link['url'];
        if ($url[0] === '#' || str_starts_with($url,'//')) continue;
        $parts = parse_url($url);
        if ($parts === false || isset($parts['host']) || isset($parts['scheme'])) continue;
        $path = $parts['path'] ?? '/';
        if (BASE_URL !== '' && str_starts_with($path, BASE_URL.'/')) $path = substr($path,strlen(BASE_URL));
        $path = rawurldecode($path);
        if ($path === '/') continue;
        $file = realpath($root.'/'.ltrim($path,'/'));
        $exists = $file && str_starts_with($file,$root.DIRECTORY_SEPARATOR) && is_file($file);
        if ($exists && $path === '/cms_page.php') {
            parse_str($parts['query'] ?? '',$query);
            $page = is_string($query['slug'] ?? null) ? cmsGetPageBySlug($db,$query['slug']) : null;
            $exists = $page && ($page['status'] === 'published' || ($page['status'] !== 'archived' && smartRelease($db,$page)));
        }
        if (!$exists) $result[$url] = $link;
    }
    return array_values($result);
}
