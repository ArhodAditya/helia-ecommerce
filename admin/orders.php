<?php
require_once 'auth_check.php';
require_once '../config/db.php';
require_once '../includes/delivery_helpers.php';

$statuses = ['Pending', 'Confirmed', 'Shipped', 'Delivered', 'Cancelled'];
$statusColors = [
    'Pending' => 'warning',
    'Confirmed' => 'info',
    'Shipped' => 'primary',
    'Delivered' => 'success',
    'Cancelled' => 'danger',
];

function readOrderFilters($source, $statuses)
{
    $status = is_string($source['status'] ?? null) ? $source['status'] : '';
    $search = is_string($source['q'] ?? null) ? trim($source['q']) : '';
    $customer = is_string($source['customer'] ?? null) ? $source['customer'] : '';

    return [
        'status' => in_array($status, $statuses, true) ? $status : '',
        'q' => mb_substr($search, 0, 100),
        'customer' => ctype_digit($customer) ? $customer : '',
    ];
}

function buildOrdersLink($filters)
{
    $query = array_filter($filters, function ($value) {
        return $value !== '';
    });

    return 'orders.php' . (empty($query) ? '' : '?' . http_build_query($query));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $orderId = readInputText($_POST, 'order_id');
    $status = readInputText($_POST, 'status');
    $returnFilters = readOrderFilters([
        'status' => readInputText($_POST, 'filter_status'),
        'q' => readInputText($_POST, 'filter_q'),
        'customer' => readInputText($_POST, 'filter_customer'),
    ], $statuses);

    if (ctype_digit($orderId) && in_array($status, $statuses, true)) {
        $stmt = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
        $stmt->execute([$status, $orderId]);

        $_SESSION['message'] = 'Order #' . $orderId . ' status updated to ' . $status . '.';
        $_SESSION['message_type'] = 'success';

        if (in_array($status, ['Shipped', 'Delivered'], true)) {
            $trackingCode = assignTrackingCode($pdo, $orderId);

            if ($trackingCode !== '') {
                $_SESSION['message'] .= ' Tracking code: ' . $trackingCode . '.';
            }
        }
    } else {
        $_SESSION['message'] = 'Invalid order status.';
        $_SESSION['message_type'] = 'danger';
    }

    header('Location: ' . buildOrdersLink($returnFilters));
    exit;
}

$filters = readOrderFilters($_GET, $statuses);
$conditions = [];
$params = [];

if ($filters['q'] !== '') {
    $orderNumber = ltrim($filters['q'], '#');
    $likeSearch = '%' . addcslashes($filters['q'], '%_\\') . '%';

    if ($orderNumber !== '' && ctype_digit($orderNumber)) {
        $conditions[] = '(orders.id = ? OR orders.phone LIKE ?)';
        $params[] = (int) $orderNumber;
        $params[] = $likeSearch;
    } else {
        $conditions[] = '(orders.customer_name LIKE ? OR orders.phone LIKE ? OR orders.tracking_code LIKE ?)';
        $params[] = $likeSearch;
        $params[] = $likeSearch;
        $params[] = $likeSearch;
    }
}

if ($filters['customer'] !== '') {
    $conditions[] = 'orders.user_id = ?';
    $params[] = (int) $filters['customer'];
}

$whereSql = empty($conditions) ? '' : ' WHERE ' . implode(' AND ', $conditions);

$stmt = $pdo->prepare('SELECT orders.status, COUNT(*) AS total FROM orders' . $whereSql . ' GROUP BY orders.status');
$stmt->execute($params);
$statusTotals = array_fill_keys($statuses, 0);

foreach ($stmt->fetchAll() as $row) {
    if (isset($statusTotals[$row['status']])) {
        $statusTotals[$row['status']] = (int) $row['total'];
    }
}

$listConditions = $conditions;
$listParams = $params;

if ($filters['status'] !== '') {
    $listConditions[] = 'orders.status = ?';
    $listParams[] = $filters['status'];
}

$stmt = $pdo->prepare('
    SELECT id, user_id, customer_name, phone, shipping_address, total_amount, coupon_code, payment_method, delivery_zone, shipping_fee, tracking_code, status, created_at
    FROM orders' . (empty($listConditions) ? '' : ' WHERE ' . implode(' AND ', $listConditions)) . '
    ORDER BY created_at DESC, id DESC
');
$stmt->execute($listParams);
$orders = $stmt->fetchAll();

$itemsByOrder = [];
$orderIds = array_map('intval', array_column($orders, 'id'));

if (!empty($orderIds)) {
    $stmt = $pdo->prepare('
        SELECT order_items.order_id, order_items.quantity, order_items.price, order_items.color, products.name, products.serial_number
        FROM order_items
        LEFT JOIN products ON products.id = order_items.product_id
        WHERE order_items.order_id IN (' . implode(',', array_fill(0, count($orderIds), '?')) . ')
        ORDER BY order_items.order_id, order_items.id
    ');
    $stmt->execute($orderIds);

    foreach ($stmt->fetchAll() as $item) {
        $itemsByOrder[$item['order_id']][] = $item;
    }
}

foreach ($orders as $index => $order) {
    $items = $itemsByOrder[$order['id']] ?? [];
    $itemsTotal = 0;

    foreach ($items as $item) {
        $itemsTotal += $item['quantity'] * $item['price'];
    }

    $paymentMethod = $order['payment_method'] ?: 'Cash on Delivery';
    $shippingFee = (float) $order['shipping_fee'];

    $orders[$index]['items'] = $items;
    $orders[$index]['items_total'] = $itemsTotal;
    $orders[$index]['shipping_fee'] = $shippingFee;
    $orders[$index]['delivery_label'] = getDeliveryZoneLabel($order['delivery_zone']);
    $orders[$index]['discount'] = round($itemsTotal + $shippingFee - $order['total_amount'], 2);
    $orders[$index]['payment_method'] = $paymentMethod;
    $orders[$index]['payment_short'] = str_replace(['Cash on Delivery', 'Demo Online Payment'], ['COD', 'Online'], $paymentMethod);
    $orders[$index]['is_cod'] = $paymentMethod === 'Cash on Delivery';
}

$customerName = '';

if ($filters['customer'] !== '') {
    $stmt = $pdo->prepare('SELECT name FROM users WHERE id = ?');
    $stmt->execute([(int) $filters['customer']]);
    $customerName = (string) $stmt->fetchColumn();
}

$hasFilters = $filters['status'] !== '' || $filters['q'] !== '' || $filters['customer'] !== '';

$pageTitle = 'Orders';
require_once 'includes/header.php';
?>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <form method="get" action="orders.php" class="row g-2 align-items-center">
            <?php if ($filters['status'] !== ''): ?>
                <input type="hidden" name="status" value="<?= e($filters['status']) ?>">
            <?php endif; ?>
            <?php if ($filters['customer'] !== ''): ?>
                <input type="hidden" name="customer" value="<?= e($filters['customer']) ?>">
            <?php endif; ?>
            <div class="col-md">
                <label for="orderSearch" class="visually-hidden">Search orders</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="search" class="form-control" id="orderSearch" name="q" value="<?= e($filters['q']) ?>" placeholder="Order ID (e.g. #19), tracking code, customer name or phone" maxlength="100">
                </div>
            </div>
            <div class="col-md-auto d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> Search</button>
                <?php if ($hasFilters): ?>
                    <a href="orders.php" class="btn btn-outline-secondary">Reset</a>
                <?php endif; ?>
            </div>
        </form>

        <nav class="status-tabs mt-3" aria-label="Filter orders by status">
            <a href="<?= e(buildOrdersLink(array_merge($filters, ['status' => '']))) ?>" class="status-tab <?= $filters['status'] === '' ? 'active' : '' ?>" <?= $filters['status'] === '' ? 'aria-current="page"' : '' ?>>
                All <span class="status-tab-count"><?= array_sum($statusTotals) ?></span>
            </a>
            <?php foreach ($statuses as $status): ?>
                <a href="<?= e(buildOrdersLink(array_merge($filters, ['status' => $status]))) ?>" class="status-tab status-tab-<?= $statusColors[$status] ?> <?= $filters['status'] === $status ? 'active' : '' ?>" <?= $filters['status'] === $status ? 'aria-current="page"' : '' ?>>
                    <?= e($status) ?> <span class="status-tab-count"><?= $statusTotals[$status] ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <?php if ($filters['customer'] !== ''): ?>
            <div class="d-flex flex-wrap align-items-center gap-2 mt-3 small">
                <span class="badge rounded-pill text-bg-primary"><i class="bi bi-person"></i> <?= e($customerName !== '' ? $customerName : 'Customer #' . $filters['customer']) ?></span>
                <span class="text-body-secondary">Showing this customer's orders only.</span>
                <a href="<?= e(buildOrdersLink(array_merge($filters, ['customer' => '']))) ?>" class="fw-semibold text-decoration-none">Show all customers</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <h2 class="h6 fw-semibold mb-3"><?= count($orders) ?> order(s)<?= $hasFilters ? ' match your filters' : '' ?></h2>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="text-nowrap">Order ID</th>
                        <th>Customer</th>
                        <th>Total</th>
                        <th>Payment</th>
                        <th>Coupon</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th class="text-nowrap">Change Status</th>
                        <th class="text-end">Details</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($orders)): ?>
                        <tr>
                            <td colspan="9" class="text-center text-body-secondary py-4"><?= $hasFilters ? 'No orders match your filters.' : 'No orders yet.' ?></td>
                        </tr>
                    <?php endif; ?>

                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold">#<?= $order['id'] ?></div>
                                <?php if (!empty($order['tracking_code'])): ?>
                                    <div class="small text-body-secondary font-monospace text-nowrap"><?= e($order['tracking_code']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="text-nowrap"><?= e($order['customer_name']) ?></div>
                                <div class="small text-body-secondary text-nowrap">
                                    <i class="bi bi-telephone"></i> <?= !empty($order['phone']) ? e($order['phone']) : 'Not provided' ?>
                                </div>
                            </td>
                            <td class="text-nowrap">
                                <div>BDT <?= number_format($order['total_amount'], 2) ?></div>
                                <div class="small text-body-secondary"><i class="bi bi-truck"></i> <?= e($order['delivery_zone']) ?></div>
                            </td>
                            <td class="small text-nowrap" title="<?= e($order['payment_method']) ?>">
                                <i class="bi <?= $order['is_cod'] ? 'bi-cash-coin text-success' : 'bi-credit-card text-primary' ?>"></i>
                                <?= e($order['payment_short']) ?>
                            </td>
                            <td>
                                <?php if (!empty($order['coupon_code'])): ?>
                                    <span class="badge text-bg-secondary"><?= e($order['coupon_code']) ?></span>
                                <?php else: ?>
                                    <span class="text-body-secondary">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge text-bg-<?= $statusColors[$order['status']] ?? 'secondary' ?>"><?= e($order['status']) ?></span>
                            </td>
                            <td class="text-nowrap">
                                <div><?= date('d M Y', strtotime($order['created_at'])) ?></div>
                                <div class="small text-body-secondary"><?= date('h:i A', strtotime($order['created_at'])) ?></div>
                            </td>
                            <td>
                                <form method="post" action="orders.php" class="d-flex gap-2">
                                    <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                    <input type="hidden" name="filter_status" value="<?= e($filters['status']) ?>">
                                    <input type="hidden" name="filter_q" value="<?= e($filters['q']) ?>">
                                    <input type="hidden" name="filter_customer" value="<?= e($filters['customer']) ?>">
                                    <select name="status" class="form-select form-select-sm status-select" aria-label="Status for order <?= $order['id'] ?>">
                                        <?php foreach ($statuses as $status): ?>
                                            <option value="<?= $status ?>" <?= $order['status'] === $status ? 'selected' : '' ?>><?= $status ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-primary">Update</button>
                                </form>
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-outline-secondary text-nowrap" data-bs-toggle="modal" data-bs-target="#orderModal<?= $order['id'] ?>">
                                    <i class="bi bi-eye"></i> View
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php foreach ($orders as $order): ?>
    <div class="modal fade" id="orderModal<?= $order['id'] ?>" tabindex="-1" aria-labelledby="orderModalLabel<?= $order['id'] ?>" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 class="modal-title h5" id="orderModalLabel<?= $order['id'] ?>">
                        Order #<?= $order['id'] ?>
                        <span class="badge text-bg-<?= $statusColors[$order['status']] ?? 'secondary' ?> ms-1 fs-6 align-middle"><?= e($order['status']) ?></span>
                    </h3>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <div class="border rounded-3 p-3 h-100">
                                <h4 class="h6 fw-semibold mb-2"><i class="bi bi-geo-alt text-primary"></i> Ship To</h4>
                                <div class="fw-semibold"><?= e($order['customer_name']) ?></div>
                                <div class="small"><i class="bi bi-telephone"></i> <?= !empty($order['phone']) ? e($order['phone']) : 'Not provided' ?></div>
                                <div class="small text-body-secondary mt-1"><?= !empty($order['shipping_address']) ? nl2br(e($order['shipping_address'])) : 'Address not provided' ?></div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="border rounded-3 p-3 h-100">
                                <h4 class="h6 fw-semibold mb-2"><i class="bi bi-receipt text-primary"></i> Order Info</h4>
                                <div class="small d-flex justify-content-between gap-2"><span class="text-body-secondary">Placed</span><span><?= date('d M Y, h:i A', strtotime($order['created_at'])) ?></span></div>
                                <div class="small d-flex justify-content-between gap-2"><span class="text-body-secondary">Payment</span><span class="text-end"><?= e($order['payment_method']) ?></span></div>
                                <div class="small d-flex justify-content-between gap-2"><span class="text-body-secondary">Delivery</span><span class="text-end"><?= e($order['delivery_label']) ?></span></div>
                                <div class="small d-flex justify-content-between gap-2"><span class="text-body-secondary">Coupon</span><span><?= !empty($order['coupon_code']) ? e($order['coupon_code']) : 'None' ?></span></div>
                                <div class="small d-flex justify-content-between gap-2"><span class="text-body-secondary">Tracking</span><span class="<?= !empty($order['tracking_code']) ? 'font-monospace' : 'text-body-secondary' ?>"><?= !empty($order['tracking_code']) ? e($order['tracking_code']) : 'Not shipped' ?></span></div>
                            </div>
                        </div>
                    </div>

                    <h4 class="h6 fw-semibold mb-2"><i class="bi bi-box-seam text-primary"></i> Items (<?= count($order['items']) ?>)</h4>
                    <?php if (empty($order['items'])): ?>
                        <p class="small text-body-secondary mb-0">No items found for this order.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th class="text-center">Qty</th>
                                        <th class="text-end">Unit Price</th>
                                        <th class="text-end">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($order['items'] as $item): ?>
                                        <tr>
                                            <td>
                                                <div><?= e($item['name'] ?? 'Product no longer available') ?></div>
                                                <?php if (!empty($item['serial_number'])): ?>
                                                    <div class="small text-body-secondary font-monospace">S/N <?= e($item['serial_number']) ?></div>
                                                <?php endif; ?>
                                                <?php if (!empty($item['color'])): ?>
                                                    <div class="small text-body-secondary">
                                                        <span class="color-dot" style="width: 12px; height: 12px; background-color: <?= e($item['color']) ?>;"></span> <?= e($item['color']) ?>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center"><?= $item['quantity'] ?></td>
                                            <td class="text-end text-nowrap">BDT <?= number_format($item['price'], 2) ?></td>
                                            <td class="text-end text-nowrap">BDT <?= number_format($item['quantity'] * $item['price'], 2) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="3" class="text-end small text-body-secondary">Items Total</td>
                                        <td class="text-end small text-nowrap">BDT <?= number_format($order['items_total'], 2) ?></td>
                                    </tr>
                                    <?php if ($order['discount'] > 0): ?>
                                        <tr>
                                            <td colspan="3" class="text-end small text-success">Discount<?= !empty($order['coupon_code']) ? ' (' . e($order['coupon_code']) . ')' : '' ?></td>
                                            <td class="text-end small text-success text-nowrap">- BDT <?= number_format($order['discount'], 2) ?></td>
                                        </tr>
                                    <?php endif; ?>
                                    <tr>
                                        <td colspan="3" class="text-end small text-body-secondary">Delivery (<?= e($order['delivery_zone']) ?>)</td>
                                        <td class="text-end small text-nowrap"><?= $order['shipping_fee'] > 0 ? 'BDT ' . number_format($order['shipping_fee'], 2) : 'FREE' ?></td>
                                    </tr>
                                    <tr>
                                        <td colspan="3" class="text-end fw-semibold">Grand Total</td>
                                        <td class="text-end fw-semibold text-nowrap">BDT <?= number_format($order['total_amount'], 2) ?></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<?php require_once 'includes/footer.php'; ?>
