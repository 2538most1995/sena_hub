<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/favicon_fetcher.php';
requireLogin();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
}

requireValidCsrfToken();

$rawUrl = trim((string)($_POST['url'] ?? ''));
jsonResponse(senaFetchAndCacheWebsiteFavicon($rawUrl));
