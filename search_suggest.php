<?php
require_once 'config/db.php';
require_once 'includes/catalog_helpers.php';

$term = trim(readInputText($_GET, 'q'));
$suggestions = getSearchSuggestions($pdo, $term, 6);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

echo json_encode(
    [
        'results' => $suggestions,
        'search_url' => 'search.php?q=' . rawurlencode($term),
    ],
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE
);
