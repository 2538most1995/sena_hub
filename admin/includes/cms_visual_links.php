<?php

function cmsLegacyBuilderUrls(PDO $db): array {
    if (!cmsTableExists($db,'cms_pages')) return [];
    $pages = $db->query("SELECT id, legacy_source FROM cms_pages WHERE legacy_source IS NOT NULL AND status <> 'archived'");
    $urls = [];
    foreach ($pages as $page) {
        $urls[$page['legacy_source']] = cmsBuilderUrl($page);
    }
    return $urls;
}
