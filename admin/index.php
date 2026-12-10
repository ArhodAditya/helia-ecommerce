<?php
require_once 'auth_check.php';
require_once '../config/db.php';
require_once '../includes/brand.php';
require_once '../includes/product_helpers.php';

$revenue = $pdo->query("
    SELECT COALESCE(SUM(total_amount), 0) AS gross_sales,
           COALESCE(SUM(shipping_fee), 0) AS delivery_fees,
           COUNT(*) AS billable_orders
    FROM orders
    WHERE status <> 'Cancelled'
")->fetch();
$netRevenue = (float) $revenue['gross_sales'] - (float) $revenue['delivery_fees'];
$billableOrders = (int) $revenue['billable_orders'];
$averageOrder = $billableOrders > 0 ? $netRevenue / $billableOrders : 0;
$totalOrders = (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$lowStockCount = (int) $pdo->query('SELECT COUNT(*) FROM products WHERE stock <= 5')->fetchColumn();
$outOfStockCount = (int) $pdo->query('SELECT COUNT(*) FROM products WHERE stock <= 0')->fetchColumn();
$totalCustomers = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$newCustomers = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')")->fetchColumn();

$complaintCounts = ['Open' => 0, 'In Progress' => 0, 'Resolved' => 0];
foreach ($pdo->query('SELECT status, COUNT(*) AS total FROM complaints GROUP BY status')->fetchAll() as $row) {
    if (isset($complaintCounts[$row['status']])) {
        $complaintCounts[$row['status']] = (int) $row['total'];
    }
}

$lowStockProducts = $pdo->query('
    SELECT products.id, products.name, products.serial_number, products.stock, products.image, categories.name AS category_name
    FROM products
    LEFT JOIN categories ON categories.id = products.category_id
    WHERE products.stock <= 5
    ORDER BY products.stock ASC, products.name
    LIMIT 8
')->fetchAll();

$expiringCoupons = $pdo->query('
    SELECT code, DATEDIFF(expiry_date, CURDATE()) AS days_left
    FROM coupons
    WHERE is_active = 1 AND expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
    ORDER BY expiry_date, code
')->fetchAll();

$monthRows = $pdo->query("
    SELECT DATE_FORMAT(created_at, '%Y-%m') AS month_key, SUM(total_amount) AS revenue, COUNT(*) AS order_count
    FROM orders
    WHERE status <> 'Cancelled'
    GROUP BY month_key
    ORDER BY month_key
")->fetchAll();

$monthTotals = [];
foreach ($monthRows as $row) {
    $monthTotals[$row['month_key']] = [(float) $row['revenue'], (int) $row['order_count']];
}

$salesLabels = [];
$salesData = [];
$salesOrders = [];
$currentMonthKey = date('Y-m');

if (!empty($monthTotals)) {
    $firstMonth = new DateTime(array_key_first($monthTotals) . '-01');
    $lastMonth = new DateTime(max(array_key_last($monthTotals), $currentMonthKey) . '-01');
    $windowStart = (clone $lastMonth)->modify('-11 months');

    if ($firstMonth < $windowStart) {
        $firstMonth = $windowStart;
    }

    for ($month = $firstMonth; $month <= $lastMonth; $month->modify('+1 month')) {
        $key = $month->format('Y-m');
        $salesLabels[] = $month->format('M Y');
        $salesData[] = $monthTotals[$key][0] ?? 0;
        $salesOrders[] = $monthTotals[$key][1] ?? 0;
    }
}

$currentMonthLabel = date('M Y');

$statusCounts = ['Pending' => 0, 'Confirmed' => 0, 'Shipped' => 0, 'Delivered' => 0, 'Cancelled' => 0];
$statusRows = $pdo->query('SELECT status, COUNT(*) AS total FROM orders GROUP BY status')->fetchAll();
foreach ($statusRows as $row) {
    if (isset($statusCounts[$row['status']])) {
        $statusCounts[$row['status']] = (int) $row['total'];
    }
}

$statusLabels = [];
foreach ($statusCounts as $status => $count) {
    $statusLabels[] = $status . ' (' . $count . ')';
}

$categoryRows = $pdo->query("
    SELECT COALESCE(categories.name, 'Uncategorized') AS category_name, SUM(order_items.quantity * order_items.price) AS revenue
    FROM order_items
    JOIN orders ON orders.id = order_items.order_id
    LEFT JOIN products ON products.id = order_items.product_id
    LEFT JOIN categories ON categories.id = products.category_id
    WHERE orders.status <> 'Cancelled'
    GROUP BY category_name
    ORDER BY revenue DESC
")->fetchAll();

$categoryLabels = [];
$categoryData = [];
$categoryKeys = [];
foreach ($categoryRows as $row) {
    $categoryLabels[] = $row['category_name'];
    $categoryData[] = (float) $row['revenue'];
    $categoryKeys[] = categoryIconKey($row['category_name']);
}

$topRows = $pdo->query("
    SELECT products.name, SUM(order_items.quantity) AS total_sold
    FROM order_items
    JOIN orders ON orders.id = order_items.order_id
    JOIN products ON products.id = order_items.product_id
    WHERE orders.status <> 'Cancelled'
    GROUP BY products.id, products.name
    ORDER BY total_sold DESC
    LIMIT 5
")->fetchAll();

$topLabels = [];
$topData = [];
foreach ($topRows as $row) {
    $topLabels[] = $row['name'];
    $topData[] = (int) $row['total_sold'];
}

$actionAlerts = [];

if ($statusCounts['Pending'] > 0) {
    $actionAlerts[] = [
        'icon' => 'bi-hourglass-split',
        'tone' => 'warning',
        'title' => $statusCounts['Pending'] . ' pending order(s) to confirm',
        'text' => 'Confirm them so customers know their parcel is being packed.',
        'link' => 'orders.php?status=Pending',
        'action' => 'Review',
    ];
}

if ($statusCounts['Confirmed'] > 0) {
    $actionAlerts[] = [
        'icon' => 'bi-truck',
        'tone' => 'primary',
        'title' => $statusCounts['Confirmed'] . ' confirmed order(s) ready to ship',
        'text' => 'Hand them to a rider or courier and mark them as Shipped.',
        'link' => 'orders.php?status=Confirmed',
        'action' => 'Ship',
    ];
}

if ($complaintCounts['Open'] > 0) {
    $actionAlerts[] = [
        'icon' => 'bi-envelope-open',
        'tone' => 'danger',
        'title' => $complaintCounts['Open'] . ' open complaint(s) waiting for a reply',
        'text' => 'Customers expect an answer within 24 hours.',
        'link' => 'complaints.php?status=Open',
        'action' => 'Reply',
    ];
}

if ($outOfStockCount > 0) {
    $actionAlerts[] = [
        'icon' => 'bi-box-seam',
        'tone' => 'danger',
        'title' => $outOfStockCount . ' product(s) out of stock',
        'text' => 'Shoppers cannot add these to their cart until you restock.',
        'link' => 'products.php?stock=out',
        'action' => 'Restock',
    ];
}

foreach ($expiringCoupons as $coupon) {
    $daysLeft = (int) $coupon['days_left'];
    $actionAlerts[] = [
        'icon' => 'bi-ticket-perforated',
        'tone' => 'info',
        'title' => 'Coupon ' . $coupon['code'] . ($daysLeft === 0 ? ' expires today' : ' expires in ' . $daysLeft . ' day' . ($daysLeft === 1 ? '' : 's')),
        'text' => 'Extend the expiry date or let it end on schedule.',
        'link' => 'coupons.php',
        'action' => 'Manage',
    ];
}

$pageTitle = 'Dashboard';
require_once 'includes/header.php';
?>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100 stat-card stat-success">
            <div class="card-body">
                <div class="d-flex align-items-start justify-content-between gap-3">
                    <div class="min-w-0">
                        <div class="stat-label">Net Revenue</div>
                        <div class="stat-value"><span class="stat-unit">BDT</span><?= number_format($netRevenue, 2) ?></div>
                    </div>
                    <div class="stat-icon bg-success-subtle text-success-emphasis"><i class="bi bi-cash-stack"></i></div>
                </div>
                <div class="stat-meta">Average order BDT <?= number_format($averageOrder, 0) ?> &middot; excludes BDT <?= number_format((float) $revenue['delivery_fees'], 0) ?> delivery fees</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100 stat-card stat-warning">
            <div class="card-body">
                <div class="d-flex align-items-start justify-content-between gap-3">
                    <div class="min-w-0">
                        <div class="stat-label">Pending Orders</div>
                        <div class="stat-value"><?= $statusCounts['Pending'] ?></div>
                    </div>
                    <div class="stat-icon bg-warning-subtle text-warning-emphasis"><i class="bi bi-hourglass-split"></i></div>
                </div>
                <div class="stat-meta"><?= $totalOrders ?> orders in total &middot; <a href="orders.php?status=Pending">Review pending</a></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100 stat-card stat-danger">
            <div class="card-body">
                <div class="d-flex align-items-start justify-content-between gap-3">
                    <div class="min-w-0">
                        <div class="stat-label">Open Complaints</div>
                        <div class="stat-value"><?= $complaintCounts['Open'] ?></div>
                    </div>
                    <div class="stat-icon bg-danger-subtle text-danger-emphasis"><i class="bi bi-headset"></i></div>
                </div>
                <div class="stat-meta"><?= $complaintCounts['In Progress'] ?> in progress &middot; <a href="complaints.php?status=Open">Reply now</a></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100 stat-card stat-info">
            <div class="card-body">
                <div class="d-flex align-items-start justify-content-between gap-3">
                    <div class="min-w-0">
                        <div class="stat-label">Total Customers</div>
                        <div class="stat-value"><?= $totalCustomers ?></div>
                    </div>
                    <div class="stat-icon bg-info-subtle text-info-emphasis"><i class="bi bi-people"></i></div>
                </div>
                <div class="stat-meta"><?= $newCustomers ?> new this month &middot; <a href="customers.php">View customers</a></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="chart-head">
                    <h2 class="h6 fw-semibold mb-0"><i class="bi bi-exclamation-triangle text-danger me-1"></i> Low-Stock Inventory Alert</h2>
                    <span class="badge rounded-pill <?= $lowStockCount > 0 ? 'text-bg-danger' : 'text-bg-success' ?>"><?= $lowStockCount ?> item(s) at 5 or fewer</span>
                </div>
                <?php if (empty($lowStockProducts)): ?>
                    <div class="alert-empty">
                        <i class="bi bi-check2-circle"></i>
                        <span>Every product has more than 5 units in stock.</span>
                    </div>
                <?php else: ?>
                    <ul class="low-stock-list list-unstyled mb-0">
                        <?php foreach ($lowStockProducts as $product): ?>
                            <li>
                                <?= renderProductImage($product['image'], $product['name'], 'product-thumb', 'sm', '../') ?>
                                <div class="min-w-0 flex-grow-1">
                                    <div class="fw-semibold text-truncate"><?= e($product['name']) ?></div>
                                    <div class="small text-body-secondary text-truncate">
                                        <span class="serial-code"><?= e($product['serial_number'] ?? '') ?></span> &middot; <?= e($product['category_name'] ?? 'Uncategorized') ?>
                                    </div>
                                </div>
                                <?php if ((int) $product['stock'] <= 0): ?>
                                    <span class="stock-pill stock-pill-out">Out of stock</span>
                                <?php else: ?>
                                    <span class="stock-pill stock-pill-low"><?= (int) $product['stock'] ?> left</span>
                                <?php endif; ?>
                                <a href="product_form.php?id=<?= (int) $product['id'] ?>#stock" class="btn btn-sm btn-outline-primary text-nowrap">
                                    <i class="bi bi-plus-circle"></i> Restock
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php if ($lowStockCount > count($lowStockProducts)): ?>
                        <a href="products.php?stock=low" class="small fw-semibold text-decoration-none d-inline-block mt-2">See all <?= $lowStockCount ?> low-stock products <i class="bi bi-arrow-right"></i></a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="chart-head">
                    <h2 class="h6 fw-semibold mb-0"><i class="bi bi-bell text-warning me-1"></i> Action Alerts</h2>
                    <span class="badge rounded-pill <?= empty($actionAlerts) ? 'text-bg-success' : 'text-bg-warning' ?>"><?= count($actionAlerts) ?></span>
                </div>
                <?php if (empty($actionAlerts)): ?>
                    <div class="alert-empty">
                        <i class="bi bi-emoji-smile"></i>
                        <span>All caught up. Nothing needs your attention right now.</span>
                    </div>
                <?php else: ?>
                    <ul class="action-alerts list-unstyled mb-0">
                        <?php foreach ($actionAlerts as $alert): ?>
                            <li>
                                <span class="action-alert-icon bg-<?= e($alert['tone']) ?>-subtle text-<?= e($alert['tone']) ?>-emphasis"><i class="bi <?= e($alert['icon']) ?>"></i></span>
                                <div class="min-w-0 flex-grow-1">
                                    <div class="fw-semibold"><?= e($alert['title']) ?></div>
                                    <div class="small text-body-secondary"><?= e($alert['text']) ?></div>
                                </div>
                                <a href="<?= e($alert['link']) ?>" class="btn btn-sm btn-outline-secondary text-nowrap"><?= e($alert['action']) ?></a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="chart-head">
                    <h2 class="h6 fw-semibold mb-0">Monthly Revenue (BDT)</h2>
                    <?php if (!empty($salesData)): ?>
                        <span class="chart-legend"><span class="chart-key chart-key-current"></span><?= e($currentMonthLabel) ?> so far</span>
                    <?php endif; ?>
                </div>
                <?php if (empty($salesData)): ?>
                    <p class="text-body-secondary mb-0">No sales yet.</p>
                <?php else: ?>
                    <div class="chart-box"><canvas id="salesChart" aria-label="Monthly revenue chart" role="img"></canvas></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="chart-head">
                    <h2 class="h6 fw-semibold mb-0">Orders by Status</h2>
                </div>
                <?php if ($totalOrders == 0): ?>
                    <p class="text-body-secondary mb-0">No orders yet.</p>
                <?php else: ?>
                    <div class="chart-box"><canvas id="ordersChart" aria-label="Orders by status chart" role="img"></canvas></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="chart-head">
                    <h2 class="h6 fw-semibold mb-0">Sales by Category (BDT)</h2>
                </div>
                <?php if (empty($categoryData)): ?>
                    <p class="text-body-secondary mb-0">No products sold yet.</p>
                <?php else: ?>
                    <div class="chart-box"><canvas id="categoryChart" aria-label="Sales by category chart" role="img"></canvas></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="chart-head">
                    <h2 class="h6 fw-semibold mb-0">Top Selling Products (Units Sold)</h2>
                </div>
                <?php if (empty($topData)): ?>
                    <p class="text-body-secondary mb-0">No products sold yet.</p>
                <?php else: ?>
                    <div class="chart-box"><canvas id="topProductsChart" aria-label="Top selling products chart" role="img"></canvas></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    const salesLabels = <?= json_encode($salesLabels, JSON_HEX_TAG) ?>;
    const salesData = <?= json_encode($salesData) ?>;
    const salesOrders = <?= json_encode($salesOrders) ?>;
    const currentMonthLabel = <?= json_encode($currentMonthLabel, JSON_HEX_TAG) ?>;
    const statusLabels = <?= json_encode($statusLabels) ?>;
    const statusData = <?= json_encode(array_values($statusCounts)) ?>;
    const categoryLabels = <?= json_encode($categoryLabels, JSON_HEX_TAG) ?>;
    const categoryData = <?= json_encode($categoryData) ?>;
    const categoryKeys = <?= json_encode($categoryKeys) ?>;
    const topLabels = <?= json_encode($topLabels, JSON_HEX_TAG) ?>;
    const topData = <?= json_encode($topData) ?>;

    const fallbackColors = ['#3b5bdb', '#2b8a3e', '#c2255c', '#d9480f', '#0b7285', '#6741d9', '#5b6080'];

    let charts = [];

    function cssValue(styles, name, fallback) {
        const value = styles.getPropertyValue(name).trim();
        return value !== '' ? value : fallback;
    }

    function formatTaka(value) {
        return 'BDT ' + Number(value).toLocaleString('en-IN', { maximumFractionDigits: 2 });
    }

    function drawCharts() {
        charts.forEach(function (chart) {
            chart.destroy();
        });
        charts = [];

        const styles = getComputedStyle(document.documentElement);
        const main = cssValue(styles, '--helia-neel', '#3038a6');
        const sun = cssValue(styles, '--helia-marigold', '#f6a019');
        const surface = cssValue(styles, '--bs-body-bg', '#ffffff');
        const statusColors = [
            cssValue(styles, '--bs-warning', '#ffc107'),
            cssValue(styles, '--bs-info', '#0dcaf0'),
            main,
            cssValue(styles, '--bs-success', '#198754'),
            cssValue(styles, '--bs-danger', '#dc3545')
        ];

        Chart.defaults.color = cssValue(styles, '--bs-secondary-color', '#5b6080');
        Chart.defaults.borderColor = cssValue(styles, '--bs-border-color-translucent', 'rgba(0, 0, 0, 0.1)');
        Chart.defaults.font.family = cssValue(styles, '--bs-body-font-family', 'sans-serif');
        Chart.defaults.plugins.tooltip.padding = 10;
        Chart.defaults.plugins.tooltip.cornerRadius = 8;
        Chart.defaults.plugins.legend.labels.usePointStyle = true;
        Chart.defaults.plugins.legend.labels.boxWidth = 8;

        const salesCanvas = document.getElementById('salesChart');
        if (salesCanvas) {
            charts.push(new Chart(salesCanvas, {
                type: 'bar',
                data: {
                    labels: salesLabels,
                    datasets: [{
                        label: 'Revenue',
                        data: salesData,
                        backgroundColor: salesLabels.map(function (label) {
                            return label === currentMonthLabel ? sun : main;
                        }),
                        borderRadius: 6,
                        maxBarThickness: 44
                    }]
                },
                options: {
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function (context) {
                                    return formatTaka(context.parsed.y);
                                },
                                afterLabel: function (context) {
                                    const count = salesOrders[context.dataIndex] || 0;
                                    return count + ' order' + (count === 1 ? '' : 's');
                                }
                            }
                        }
                    },
                    scales: {
                        x: { grid: { display: false } },
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function (value) {
                                    return value >= 1000 ? (value / 1000) + 'k' : value;
                                }
                            }
                        }
                    }
                }
            }));
        }

        const ordersCanvas = document.getElementById('ordersChart');
        if (ordersCanvas) {
            charts.push(new Chart(ordersCanvas, {
                type: 'doughnut',
                data: {
                    labels: statusLabels,
                    datasets: [{
                        data: statusData,
                        backgroundColor: statusColors,
                        borderColor: surface,
                        borderWidth: 3
                    }]
                },
                options: {
                    maintainAspectRatio: false,
                    cutout: '64%',
                    plugins: {
                        legend: { position: 'bottom' }
                    }
                }
            }));
        }

        const categoryCanvas = document.getElementById('categoryChart');
        if (categoryCanvas) {
            const used = [];
            const categoryColors = categoryKeys.map(function (key, index) {
                let color = cssValue(styles, '--cat-' + key, '');

                if (color === '' || used.indexOf(color) !== -1) {
                    color = fallbackColors[index % fallbackColors.length];
                }

                used.push(color);
                return color;
            });

            charts.push(new Chart(categoryCanvas, {
                type: 'doughnut',
                data: {
                    labels: categoryLabels,
                    datasets: [{
                        data: categoryData,
                        backgroundColor: categoryColors,
                        borderColor: surface,
                        borderWidth: 3
                    }]
                },
                options: {
                    maintainAspectRatio: false,
                    cutout: '58%',
                    plugins: {
                        legend: { position: 'bottom' },
                        tooltip: {
                            callbacks: {
                                label: function (context) {
                                    return context.label + ': ' + formatTaka(context.parsed);
                                }
                            }
                        }
                    }
                }
            }));
        }

        const topCanvas = document.getElementById('topProductsChart');
        if (topCanvas) {
            charts.push(new Chart(topCanvas, {
                type: 'bar',
                data: {
                    labels: topLabels,
                    datasets: [{
                        label: 'Units sold',
                        data: topData,
                        backgroundColor: main,
                        borderRadius: 6,
                        maxBarThickness: 28
                    }]
                },
                options: {
                    indexAxis: 'y',
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        x: { beginAtZero: true, ticks: { precision: 0 } },
                        y: {
                            grid: { display: false },
                            ticks: {
                                callback: function (value) {
                                    const label = this.getLabelForValue(value);
                                    return label.length > 28 ? label.slice(0, 27) + '…' : label;
                                }
                            }
                        }
                    }
                }
            }));
        }
    }

    drawCharts();
    document.addEventListener('themechange', drawCharts);
</script>

<?php require_once 'includes/footer.php'; ?>
