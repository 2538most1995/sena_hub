<?php
require_once __DIR__ . '/includes/public_catalog.php';

if (getSiteOrigin() === '') {
    http_response_code(400);
    exit;
}

try {
    $db = getDB();
    // Keep the public map of published pages and articles within the sitemap limit.
    [$sources, $params] = publicCatalogSources($db, 'all');
    $statement = $db->prepare("SELECT kind, source, reference, title, summary, stamp
        FROM ($sources) AS catalog
        WHERE kind <> 'document' ORDER BY kind DESC, stamp DESC, source, reference LIMIT 50000");
    $statement->execute($params);
} catch (PDOException $error) {
    error_log('Public sitemap unavailable.');
    http_response_code(503);
    exit;
}

header('Content-Type: application/xml; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
echo "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
$seen = [];
while ($row = $statement->fetch()) {
    $ref = strtolower(trim((string)($row['reference'] ?? '')));
    $rowTitle = trim((string)($row['title'] ?? ''));
    $rowSummary = trim((string)($row['summary'] ?? ''));
    if ($ref === 'ad-1' || $rowTitle === 'ทดสอบ' || mb_strpos($rowTitle, 'ดหดกหด') !== false || mb_strpos($rowSummary, 'ดหดกหด') !== false) {
        continue;
    }
    $url = absoluteUrl(publicCatalogUrl($row));
    if (isset($seen[$url])) continue;
    $seen[$url] = true;
    echo '  <url><loc>' . htmlspecialchars($url, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</loc>';
    if ((int)$row['stamp'] > 0) echo '<lastmod>' . gmdate('Y-m-d', (int)$row['stamp']) . '</lastmod>';
    echo "</url>\n";
}
echo "</urlset>\n";
