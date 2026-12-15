<?php

function publicMenuUrlKey(mixed $input): string {
    $url = trim((string)$input);
    if ($url === '' || $url === '#' || preg_match('~[\x00-\x20\x7f\\\\]~', $url)) return '';

    if (str_starts_with($url, '#')) return $url;

    $parts = parse_url($url);
    if ($parts === false || str_starts_with($url, '//')) return '';
    $scheme = strtolower($parts['scheme'] ?? '');
    if (in_array($scheme, ['mailto', 'tel', 'sms'], true)) return strtolower($url);
    if ($scheme !== '' && (!in_array($scheme, ['http', 'https'], true) || empty($parts['host']) || isset($parts['user']))) return '';

    $site = parse_url(getSiteOrigin());
    if (strtolower($parts['host'] ?? '') === strtolower($site['host'] ?? '') && ($parts['port'] ?? null) === ($site['port'] ?? null)) {
        $scheme = '';
    }

    $path = '/' . ltrim($parts['path'] ?? '', '/');
    if ($scheme === '' && BASE_URL !== '' && str_starts_with($path, BASE_URL . '/')) {
        $path = substr($path, strlen(BASE_URL));
    }
    if ($path === '/index.php' && empty($parts['query'])) $path = '/';
    $prefix = $scheme === '' ? '' : strtolower($parts['host']) . (isset($parts['port']) ? ':' . $parts['port'] : '');
    return $prefix . $path . (isset($parts['query']) ? '?' . $parts['query'] : '') . (isset($parts['fragment']) ? '#' . $parts['fragment'] : '');
}

function publicDistinctMenus(array $menus, array &$seen, bool $flatten = false): array {
    $visible = [];
    foreach ($menus as $menu) {
        $children = $menu['children'] ?? [];
        if (!$flatten && ($menu['type'] ?? '') === 'dropdown' && $children) {
            $menu['children'] = publicDistinctMenus($children, $seen);
            if ($menu['children']) {
                $visible[] = $menu;
                continue;
            }
        }
        $key = publicMenuUrlKey($menu['url'] ?? '');
        if ($key !== '' && !isset($seen[$key])) {
            $seen[$key] = true;
            $menu['children'] = [];
            $visible[] = $menu;
        }
        if ($flatten && $children) {
            array_push($visible, ...publicDistinctMenus($children, $seen, true));
        }
    }
    return $visible;
}
