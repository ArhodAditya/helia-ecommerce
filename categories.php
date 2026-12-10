<?php
$requestedCategory = $_GET['id'] ?? '';
$destination = 'products.php';

if (is_string($requestedCategory) && ctype_digit($requestedCategory)) {
    $destination .= '?category=' . (int) $requestedCategory;
}

header('Location: ' . $destination, true, 301);
exit;
