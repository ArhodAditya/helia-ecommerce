<?php
require_once __DIR__ . '/product_helpers.php';
require_once __DIR__ . '/showcase_helpers.php';

function getShopCategories($pdo)
{
    static $categories = null;

    if ($categories === null) {
        $categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
    }

    return $categories;
}

function getCatalogSortOptions()
{
    return [
        'featured' => 'Featured',
        'newest' => 'Newest',
        'price_asc' => 'Price: Low to High',
        'price_desc' => 'Price: High to Low',
        'top_rated' => 'Top Rated',
    ];
}

function getCatalogPriceRanges()
{
    return [
        ['label' => 'Under BDT 1,000', 'min' => '', 'max' => '1000'],
        ['label' => 'BDT 1,000 – 3,000', 'min' => '1000', 'max' => '3000'],
        ['label' => 'BDT 3,000 – 5,000', 'min' => '3000', 'max' => '5000'],
        ['label' => 'Over BDT 5,000', 'min' => '5000', 'max' => ''],
    ];
}

function readCatalogText($query, $key)
{
    $value = $query[$key] ?? '';

    return is_string($value) ? trim($value) : '';
}

function readCatalogPrice($query, $key)
{
    $value = readCatalogText($query, $key);

    if ($value === '' || !is_numeric($value) || (float) $value < 0) {
        return '';
    }

    return rtrim(rtrim(number_format(min((float) $value, 99999999), 2, '.', ''), '0'), '.');
}

function readCatalogFilters($query, $categories)
{
    $filters = [
        'search' => mb_substr(readCatalogText($query, 'search'), 0, 100),
        'category' => '',
        'min_price' => readCatalogPrice($query, 'min_price'),
        'max_price' => readCatalogPrice($query, 'max_price'),
        'in_stock' => readCatalogText($query, 'in_stock') === '1',
        'exclusive' => readCatalogText($query, 'exclusive') === '1',
        'bestseller' => readCatalogText($query, 'bestseller') === '1',
        'sort' => readCatalogText($query, 'sort'),
    ];

    $requestedCategory = readCatalogText($query, 'category');

    foreach ($categories as $category) {
        if ((string) $category['id'] === $requestedCategory) {
            $filters['category'] = (string) $category['id'];
        }
    }

    if ($filters['min_price'] !== '' && $filters['max_price'] !== '' && (float) $filters['min_price'] > (float) $filters['max_price']) {
        [$filters['min_price'], $filters['max_price']] = [$filters['max_price'], $filters['min_price']];
    }

    if (!isset(getCatalogSortOptions()[$filters['sort']])) {
        $filters['sort'] = 'featured';
    }

    return $filters;
}

function buildLikePattern($text)
{
    return '%' . addcslashes($text, '%_\\') . '%';
}

function buildPlaceholders($values)
{
    return implode(',', array_fill(0, count($values), '?'));
}

function getCatalogConditions($pdo, $filters, $ignoreCategory = false)
{
    $conditions = [];
    $params = [];

    if ($filters['search'] !== '') {
        $conditions[] = '(products.name LIKE ? OR products.serial_number LIKE ?)';
        $params[] = buildLikePattern($filters['search']);
        $params[] = buildLikePattern($filters['search']);
    }

    if ($filters['category'] !== '' && !$ignoreCategory) {
        $conditions[] = 'products.category_id = ?';
        $params[] = (int) $filters['category'];
    }

    if ($filters['min_price'] !== '') {
        $conditions[] = 'products.price >= ?';
        $params[] = $filters['min_price'];
    }

    if ($filters['max_price'] !== '') {
        $conditions[] = 'products.price <= ?';
        $params[] = $filters['max_price'];
    }

    if ($filters['in_stock']) {
        $conditions[] = 'products.stock > 0';
    }

    if ($filters['exclusive']) {
        $conditions[] = 'products.is_exclusive = 1';
    }

    if ($filters['bestseller']) {
        $bestsellerIds = getBestsellerIds($pdo);

        if (empty($bestsellerIds)) {
            $conditions[] = '1 = 0';
        } else {
            $conditions[] = 'products.id IN (' . buildPlaceholders($bestsellerIds) . ')';
            $params = array_merge($params, $bestsellerIds);
        }
    }

    return [$conditions, $params];
}

function getCatalogOrderBy($pdo, $sort)
{
    if ($sort === 'newest') {
        return ['products.created_at DESC, products.id DESC', []];
    }

    if ($sort === 'price_asc') {
        return ['products.price ASC, products.id DESC', []];
    }

    if ($sort === 'price_desc') {
        return ['products.price DESC, products.id DESC', []];
    }

    if ($sort === 'top_rated') {
        return ['average_rating DESC, review_count DESC, products.id DESC', []];
    }

    $bestsellerIds = getBestsellerIds($pdo);
    $bestsellerFirst = empty($bestsellerIds) ? '' : 'products.id IN (' . buildPlaceholders($bestsellerIds) . ') DESC, ';

    return [
        'products.stock > 0 DESC, ' . $bestsellerFirst . 'products.is_exclusive DESC, products.is_trending DESC, products.created_at DESC, products.id DESC',
        $bestsellerIds,
    ];
}

function getCatalogProducts($pdo, $filters)
{
    [$conditions, $params] = getCatalogConditions($pdo, $filters);
    [$orderBy, $orderParams] = getCatalogOrderBy($pdo, $filters['sort']);

    $sql = 'SELECT products.*, categories.name AS category_name,
                   COALESCE(ratings.average_rating, 0) AS average_rating,
                   COALESCE(ratings.review_count, 0) AS review_count
            FROM products
            LEFT JOIN categories ON categories.id = products.category_id
            LEFT JOIN (
                SELECT product_id, AVG(rating) AS average_rating, COUNT(*) AS review_count
                FROM reviews
                GROUP BY product_id
            ) AS ratings ON ratings.product_id = products.id';

    if (!empty($conditions)) {
        $sql .= ' WHERE ' . implode(' AND ', $conditions);
    }

    $stmt = $pdo->prepare($sql . ' ORDER BY ' . $orderBy);
    $stmt->execute(array_merge($params, $orderParams));

    return $stmt->fetchAll();
}

function getCatalogCategoryCounts($pdo, $filters)
{
    [$conditions, $params] = getCatalogConditions($pdo, $filters, true);
    $sql = 'SELECT products.category_id, COUNT(*) AS total FROM products';

    if (!empty($conditions)) {
        $sql .= ' WHERE ' . implode(' AND ', $conditions);
    }

    $stmt = $pdo->prepare($sql . ' GROUP BY products.category_id');
    $stmt->execute($params);

    $counts = ['all' => 0];

    foreach ($stmt->fetchAll() as $row) {
        $counts[(string) $row['category_id']] = (int) $row['total'];
        $counts['all'] += (int) $row['total'];
    }

    return $counts;
}

function buildCatalogLink($filters, $changes = [])
{
    $filters = array_merge($filters, $changes);
    $query = [];

    foreach (['search', 'category', 'min_price', 'max_price'] as $key) {
        if ($filters[$key] !== '') {
            $query[$key] = $filters[$key];
        }
    }

    foreach (['in_stock', 'exclusive', 'bestseller'] as $key) {
        if ($filters[$key]) {
            $query[$key] = '1';
        }
    }

    if ($filters['sort'] !== 'featured') {
        $query['sort'] = $filters['sort'];
    }

    return 'products.php' . (empty($query) ? '' : '?' . http_build_query($query));
}

function formatCatalogPrice($value)
{
    $amount = (float) $value;

    return 'BDT ' . number_format($amount, floor($amount) == $amount ? 0 : 2);
}

function formatCatalogPriceRange($minPrice, $maxPrice)
{
    if ($minPrice !== '' && $maxPrice !== '') {
        return formatCatalogPrice($minPrice) . ' – ' . formatCatalogPrice($maxPrice);
    }

    if ($minPrice !== '') {
        return 'From ' . formatCatalogPrice($minPrice);
    }

    return 'Up to ' . formatCatalogPrice($maxPrice);
}

function getCategoryName($categories, $categoryId)
{
    foreach ($categories as $category) {
        if ((string) $category['id'] === (string) $categoryId) {
            return $category['name'];
        }
    }

    return '';
}

function getActiveCatalogChips($filters, $categories)
{
    $chips = [];

    if ($filters['search'] !== '') {
        $chips[] = ['label' => 'Search: ' . $filters['search'], 'icon' => 'bi-search', 'link' => buildCatalogLink($filters, ['search' => ''])];
    }

    if ($filters['category'] !== '') {
        $chips[] = ['label' => getCategoryName($categories, $filters['category']), 'icon' => 'bi-tags', 'link' => buildCatalogLink($filters, ['category' => ''])];
    }

    if ($filters['min_price'] !== '' || $filters['max_price'] !== '') {
        $chips[] = ['label' => formatCatalogPriceRange($filters['min_price'], $filters['max_price']), 'icon' => 'bi-cash-coin', 'link' => buildCatalogLink($filters, ['min_price' => '', 'max_price' => ''])];
    }

    if ($filters['in_stock']) {
        $chips[] = ['label' => 'In stock only', 'icon' => 'bi-box-seam', 'link' => buildCatalogLink($filters, ['in_stock' => false])];
    }

    if ($filters['exclusive']) {
        $chips[] = ['label' => 'Exclusive only', 'icon' => 'bi-gem', 'link' => buildCatalogLink($filters, ['exclusive' => false])];
    }

    if ($filters['bestseller']) {
        $chips[] = ['label' => 'Bestsellers', 'icon' => 'bi-award', 'link' => buildCatalogLink($filters, ['bestseller' => false])];
    }

    return $chips;
}

function getCatalogHeading($filters, $categories)
{
    if ($filters['category'] !== '') {
        return getCategoryName($categories, $filters['category']);
    }

    if ($filters['exclusive'] && !$filters['bestseller']) {
        return 'Exclusive Collection';
    }

    if ($filters['bestseller'] && !$filters['exclusive']) {
        return 'Bestsellers';
    }

    return 'Shop All Products';
}

function getRelatedProducts($pdo, $product, $limit = 4)
{
    if (empty($product['category_id'])) {
        return [];
    }

    $stmt = $pdo->prepare('
        SELECT products.*, categories.name AS category_name
        FROM products
        LEFT JOIN categories ON categories.id = products.category_id
        WHERE products.category_id = ? AND products.id <> ?
        ORDER BY products.stock > 0 DESC, products.is_trending DESC, products.created_at DESC, products.id DESC
        LIMIT ' . max(1, (int) $limit));
    $stmt->execute([(int) $product['category_id'], (int) $product['id']]);

    return $stmt->fetchAll();
}

function getRecentlyViewedIds()
{
    $ids = $_SESSION['recently_viewed'] ?? [];

    if (!is_array($ids)) {
        return [];
    }

    $ids = array_filter(array_map('intval', $ids), function ($id) {
        return $id > 0;
    });

    return array_values(array_unique($ids));
}

function rememberRecentlyViewed($productId, $limit = 8)
{
    $ids = array_values(array_diff(getRecentlyViewedIds(), [(int) $productId]));
    array_unshift($ids, (int) $productId);

    $_SESSION['recently_viewed'] = array_slice($ids, 0, $limit);
}

function getRecentlyViewedProducts($pdo, $currentProductId, $limit = 6)
{
    $ids = array_slice(array_values(array_diff(getRecentlyViewedIds(), [(int) $currentProductId])), 0, $limit);

    if (empty($ids)) {
        return [];
    }

    $stmt = $pdo->prepare('
        SELECT products.id, products.name, products.price, products.image, products.stock, categories.name AS category_name
        FROM products
        LEFT JOIN categories ON categories.id = products.category_id
        WHERE products.id IN (' . buildPlaceholders($ids) . ')
    ');
    $stmt->execute($ids);

    $foundProducts = [];

    foreach ($stmt->fetchAll() as $row) {
        $foundProducts[(int) $row['id']] = $row;
    }

    $products = [];

    foreach ($ids as $id) {
        if (isset($foundProducts[$id])) {
            $products[] = $foundProducts[$id];
        }
    }

    return $products;
}

function getSearchSuggestions($pdo, $term, $limit = 6)
{
    $term = mb_substr(trim((string) $term), 0, 60);

    if (mb_strlen($term) < 2) {
        return [];
    }

    $stmt = $pdo->prepare('
        SELECT products.id, products.name, products.serial_number, products.price, products.stock, products.image,
               categories.name AS category_name
        FROM products
        LEFT JOIN categories ON categories.id = products.category_id
        WHERE products.name LIKE ? OR products.serial_number LIKE ? OR categories.name LIKE ?
        ORDER BY products.name LIKE ? DESC, products.stock > 0 DESC, products.name
        LIMIT ' . max(1, (int) $limit));
    $stmt->execute([
        buildLikePattern($term),
        buildLikePattern($term),
        buildLikePattern($term),
        addcslashes($term, '%_\\') . '%',
    ]);

    $suggestions = [];

    foreach ($stmt->fetchAll() as $row) {
        $stock = (int) $row['stock'];

        if ($stock <= 0) {
            $stockLabel = 'Out of stock';
        } elseif ($stock <= 5) {
            $stockLabel = 'Only ' . $stock . ' left';
        } else {
            $stockLabel = 'In stock';
        }

        $suggestions[] = [
            'name' => $row['name'],
            'serial' => $row['serial_number'],
            'category' => $row['category_name'] ?? 'Uncategorized',
            'price' => 'BDT ' . number_format((float) $row['price'], 2),
            'stock' => $stockLabel,
            'image' => productImageExists($row['image']) ? trim((string) $row['image']) : '',
            'url' => 'product_details.php?id=' . (int) $row['id'],
        ];
    }

    return $suggestions;
}
