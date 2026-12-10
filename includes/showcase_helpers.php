<?php
function getBestsellerProducts($pdo, $limit = 4)
{
    $limit = max(1, (int) $limit);

    $products = $pdo->query("
        SELECT products.*, categories.name AS category_name, sales.total_sold
        FROM products
        JOIN (
            SELECT order_items.product_id,
                   SUM(order_items.quantity) AS total_sold,
                   SUM(order_items.quantity * order_items.price) AS revenue
            FROM order_items
            JOIN orders ON orders.id = order_items.order_id
            WHERE orders.status <> 'Cancelled' AND order_items.product_id IS NOT NULL
            GROUP BY order_items.product_id
        ) AS sales ON sales.product_id = products.id
        LEFT JOIN categories ON categories.id = products.category_id
        ORDER BY sales.total_sold DESC, sales.revenue DESC, products.id DESC
        LIMIT " . $limit)->fetchAll();

    if (count($products) < $limit) {
        $pickedIds = array_map('intval', array_column($products, 'id'));
        $notIn = '';

        if (!empty($pickedIds)) {
            $notIn = ' AND products.id NOT IN (' . implode(',', array_fill(0, count($pickedIds), '?')) . ')';
        }

        $stmt = $pdo->prepare('
            SELECT products.*, categories.name AS category_name, 0 AS total_sold
            FROM products
            LEFT JOIN categories ON categories.id = products.category_id
            WHERE products.stock > 0' . $notIn . '
            ORDER BY (SELECT COALESCE(AVG(reviews.rating), 0) FROM reviews WHERE reviews.product_id = products.id) DESC,
                     products.created_at DESC,
                     products.id DESC
            LIMIT ' . ($limit - count($products)));
        $stmt->execute($pickedIds);
        $products = array_merge($products, $stmt->fetchAll());
    }

    foreach ($products as $index => $product) {
        $products[$index]['is_bestseller'] = 1;
    }

    return $products;
}

function getBestsellerIds($pdo)
{
    static $ids = null;

    if ($ids === null) {
        $ids = array_map('intval', array_column(getBestsellerProducts($pdo, 4), 'id'));
    }

    return $ids;
}

function isBestseller($pdo, $productId)
{
    return in_array((int) $productId, getBestsellerIds($pdo), true);
}

function getExclusiveProducts($pdo, $limit = 4)
{
    return $pdo->query('
        SELECT products.*, categories.name AS category_name
        FROM products
        LEFT JOIN categories ON categories.id = products.category_id
        WHERE products.is_exclusive = 1
        ORDER BY products.stock > 0 DESC, products.created_at DESC, products.id DESC
        LIMIT ' . max(1, (int) $limit))->fetchAll();
}

function countExclusiveProducts($pdo)
{
    return (int) $pdo->query('SELECT COUNT(*) FROM products WHERE is_exclusive = 1')->fetchColumn();
}
