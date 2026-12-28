<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/favicon_fetcher.php';
requireLogin();

$rawUrl = trim((string)($_GET['url'] ?? ''));
jsonResponse(senaFetchAndCacheWebsiteFavicon($rawUrl));
