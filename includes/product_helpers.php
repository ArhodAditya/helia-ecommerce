<?php
require_once __DIR__ . '/brand.php';

function renderStockBadge($stock)
{
    if ($stock > 5) {
        return '<span class="badge stock-badge stock-in"><span class="stock-dot"></span>In Stock</span>';
    }

    if ($stock >= 1) {
        return '<span class="badge stock-badge stock-low"><span class="stock-dot"></span>Low Stock</span>';
    }

    return '<span class="badge stock-badge stock-out"><span class="stock-dot"></span>Out of Stock</span>';
}

function getColorList($colorVariants)
{
    $colors = [];

    foreach (explode(',', (string) $colorVariants) as $color) {
        $color = trim($color);

        if (preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
            $colors[] = strtoupper($color);
        }
    }

    return $colors;
}

function renderColorSwatches($colorVariants)
{
    $html = '';

    foreach (getColorList($colorVariants) as $color) {
        $html .= '<span class="color-dot" style="background-color: ' . $color . ';" title="' . $color . '"></span>';
    }

    return $html;
}

function productImageExists($image)
{
    $image = trim((string) $image);

    if ($image === '' || strpos($image, 'uploads/') !== 0 || strpos($image, '..') !== false) {
        return false;
    }

    return is_file(dirname(__DIR__) . '/' . $image);
}

function getProductImage($image)
{
    if (productImageExists($image)) {
        return trim((string) $image);
    }

    return 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';
}

function renderProductImage($image, $alt = '', $class = '', $size = 'md', $pathPrefix = '', $lazy = true)
{
    $class = trim((string) $class);
    $alt = (string) $alt;

    if (productImageExists($image)) {
        return '<img src="' . e($pathPrefix . trim((string) $image)) . '" alt="' . e($alt) . '"'
            . ($class !== '' ? ' class="' . e($class) . '"' : '')
            . ($lazy ? ' loading="lazy"' : '') . '>';
    }

    $classes = 'photo-empty photo-empty-' . $size . ($class !== '' ? ' ' . $class : '');
    $label = $alt !== '' ? ' role="img" aria-label="' . e('No photo of ' . $alt) . '"' : ' aria-hidden="true"';

    return '<div class="' . e($classes) . '"' . $label . '>'
        . '<i class="bi bi-image" aria-hidden="true"></i>'
        . '<span>No Photo</span>'
        . '</div>';
}

function getProductSpecs($description)
{
    $points = [];

    foreach (preg_split('/\r\n|\r|\n/', mb_scrub((string) $description, 'UTF-8')) as $line) {
        $line = trim(preg_replace('/^\s*(?:[-*\x{2022}]\s+)?/u', '', $line) ?? $line);

        if ($line !== '') {
            $points[] = $line;
        }
    }

    return $points;
}

function renderProductSpecs($description)
{
    $points = getProductSpecs($description);

    if (empty($points)) {
        return '<p class="text-body-secondary mb-0">No product details added yet.</p>';
    }

    $html = '<ul class="product-specs">';

    foreach ($points as $point) {
        $parts = explode(':', $point, 2);
        $label = trim($parts[0]);
        $value = trim($parts[1] ?? '');

        if ($value !== '' && $label !== '' && mb_strlen($label) <= 40) {
            $html .= '<li><span class="product-spec-label">' . e($label) . '</span><span class="product-spec-value">' . e($value) . '</span></li>';
        } else {
            $html .= '<li><span class="product-spec-value">' . e($point) . '</span></li>';
        }
    }

    return $html . '</ul>';
}

function getSerialPrefix($categoryName)
{
    $codes = [
        'electronics' => 'ELEC',
        'sports' => 'SPRT',
        'fashion' => 'FASH',
        'home' => 'HOME',
        'books' => 'BOOK',
        'health' => 'HLTH',
    ];

    return 'HL-' . ($codes[categoryIconKey($categoryName)] ?? 'GENL');
}

function serialNumberExists($pdo, $serialNumber, $ignoreId = 0)
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM products WHERE serial_number = ? AND id <> ?');
    $stmt->execute([$serialNumber, (int) $ignoreId]);

    return (int) $stmt->fetchColumn() > 0;
}

function generateSerialNumber($pdo, $categoryName, $productId = 0)
{
    $prefix = getSerialPrefix($categoryName);
    $number = (int) $productId > 0
        ? 1000 + (int) $productId
        : (int) $pdo->query('SELECT COALESCE(MAX(id), 0) FROM products')->fetchColumn() + 1001;

    while (serialNumberExists($pdo, $prefix . '-' . $number, $productId)) {
        $number++;
    }

    return $prefix . '-' . $number;
}

function normalizeProductSpecs($description)
{
    return implode("\n", getProductSpecs($description));
}

function renderSerialNumber($serialNumber, $class = '')
{
    $serialNumber = trim((string) $serialNumber);

    if ($serialNumber === '') {
        return '';
    }

    return '<span class="serial-chip' . ($class !== '' ? ' ' . e($class) : '') . '" title="Product serial number"><i class="bi bi-upc-scan" aria-hidden="true"></i>' . e($serialNumber) . '</span>';
}

function renderStars($rating)
{
    $html = '';

    for ($i = 1; $i <= 5; $i++) {
        if ($rating >= $i) {
            $html .= '<i class="bi bi-star-fill"></i>';
        } elseif ($rating >= $i - 0.5) {
            $html .= '<i class="bi bi-star-half"></i>';
        } else {
            $html .= '<i class="bi bi-star"></i>';
        }
    }

    return $html;
}
