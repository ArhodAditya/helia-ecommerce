<?php
require_once 'auth_check.php';
require_once '../config/db.php';

$sortOptions = [
    'newest' => ['Newest first', 'users.created_at DESC, users.id DESC'],
    'top_spenders' => ['Top spenders', 'total_spent DESC, order_count DESC, users.id DESC'],
    'most_orders' => ['Most orders', 'order_count DESC, total_spent DESC, users.id DESC'],
    'name' => ['Name (A to Z)', 'users.name ASC, users.id ASC'],
];

$search = mb_substr(trim(readInputText($_GET, 'q')), 0, 100);
$sort = readInputText($_GET, 'sort');
$sort = isset($sortOptions[$sort]) ? $sort : 'newest';

$sql = "
    SELECT users.id, users.name, users.email, users.phone, users.created_at,
           COUNT(orders.id) AS order_count,
           COALESCE(SUM(orders.total_amount), 0) AS total_spent,
           MAX(orders.created_at) AS last_order_at
    FROM users
    LEFT JOIN orders ON orders.user_id = users.id AND orders.status <> 'Cancelled'
";
$params = [];

if ($search !== '') {
    $likeSearch = '%' . addcslashes($search, '%_\\') . '%';
    $sql .= ' WHERE users.name LIKE ? OR users.email LIKE ? OR users.phone LIKE ?';
    $params = [$likeSearch, $likeSearch, $likeSearch];
}

$sql .= ' GROUP BY users.id, users.name, users.email, users.phone, users.created_at ORDER BY ' . $sortOptions[$sort][1];

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$customers = $stmt->fetchAll();

$summary = $pdo->query("
    SELECT
        (SELECT COUNT(*) FROM users) AS total_customers,
        (SELECT COUNT(DISTINCT user_id) FROM orders WHERE user_id IS NOT NULL AND status <> 'Cancelled') AS buying_customers,
        (SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE user_id IS NOT NULL AND status <> 'Cancelled') AS customer_spend,
        (SELECT COUNT(*) FROM users WHERE created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')) AS new_this_month
")->fetch();
$averageSpend = $summary['buying_customers'] > 0 ? $summary['customer_spend'] / $summary['buying_customers'] : 0;

$pageTitle = 'Customers';
require_once 'includes/header.php';
?>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100 stat-card stat-info">
            <div class="card-body">
                <div class="d-flex align-items-start justify-content-between gap-3">
                    <div class="min-w-0">
                        <div class="stat-label">Registered Customers</div>
                        <div class="stat-value"><?= (int) $summary['total_customers'] ?></div>
                    </div>
                    <div class="stat-icon bg-info-subtle text-info-emphasis"><i class="bi bi-people"></i></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100 stat-card stat-primary">
            <div class="card-body">
                <div class="d-flex align-items-start justify-content-between gap-3">
                    <div class="min-w-0">
                        <div class="stat-label">Customers With Orders</div>
                        <div class="stat-value"><?= (int) $summary['buying_customers'] ?></div>
                    </div>
                    <div class="stat-icon bg-primary-subtle text-primary-emphasis"><i class="bi bi-bag-check"></i></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100 stat-card stat-success">
            <div class="card-body">
                <div class="d-flex align-items-start justify-content-between gap-3">
                    <div class="min-w-0">
                        <div class="stat-label">Average Spend</div>
                        <div class="stat-value"><span class="stat-unit">BDT</span><?= number_format($averageSpend, 0) ?></div>
                    </div>
                    <div class="stat-icon bg-success-subtle text-success-emphasis"><i class="bi bi-wallet2"></i></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100 stat-card stat-warning">
            <div class="card-body">
                <div class="d-flex align-items-start justify-content-between gap-3">
                    <div class="min-w-0">
                        <div class="stat-label">New This Month</div>
                        <div class="stat-value"><?= (int) $summary['new_this_month'] ?></div>
                    </div>
                    <div class="stat-icon bg-warning-subtle text-warning-emphasis"><i class="bi bi-person-plus"></i></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="get" action="customers.php" class="row g-2 align-items-center mb-3">
            <div class="col-md">
                <label for="customerSearch" class="visually-hidden">Search customers</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="search" class="form-control" id="customerSearch" name="q" value="<?= e($search) ?>" placeholder="Search by name, email or phone" maxlength="100">
                </div>
            </div>
            <div class="col-sm-6 col-md-auto">
                <label for="customerSort" class="visually-hidden">Sort customers</label>
                <select class="form-select" id="customerSort" name="sort" data-auto-submit>
                    <?php foreach ($sortOptions as $sortKey => $sortOption): ?>
                        <option value="<?= e($sortKey) ?>" <?= $sort === $sortKey ? 'selected' : '' ?>><?= e($sortOption[0]) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-sm-6 col-md-auto d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1"><i class="bi bi-search"></i> Search</button>
                <?php if ($search !== '' || $sort !== 'newest'): ?>
                    <a href="customers.php" class="btn btn-outline-secondary">Reset</a>
                <?php endif; ?>
            </div>
        </form>

        <h2 class="h6 fw-semibold mb-3"><?= count($customers) ?> customer(s)<?= $search !== '' ? ' match "' . e($search) . '"' : '' ?></h2>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>Phone</th>
                        <th class="text-center">Orders</th>
                        <th class="text-end text-nowrap">Total Spent</th>
                        <th class="text-nowrap">Last Order</th>
                        <th>Joined</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($customers)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-body-secondary py-4"><?= $search !== '' ? 'No customers match your search.' : 'No customers have registered yet.' ?></td>
                        </tr>
                    <?php endif; ?>

                    <?php foreach ($customers as $customer): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="customer-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($customer['name'], 0, 1))) ?></span>
                                    <div class="min-w-0">
                                        <div class="fw-semibold text-nowrap"><?= e($customer['name']) ?></div>
                                        <div class="small text-body-secondary text-truncate"><?= e($customer['email']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td class="text-nowrap"><?= !empty($customer['phone']) ? e($customer['phone']) : '<span class="text-body-secondary">Not added</span>' ?></td>
                            <td class="text-center">
                                <span class="badge rounded-pill <?= $customer['order_count'] > 0 ? 'text-bg-primary' : 'text-bg-secondary' ?>"><?= (int) $customer['order_count'] ?></span>
                            </td>
                            <td class="text-end text-nowrap fw-semibold">BDT <?= number_format((float) $customer['total_spent'], 2) ?></td>
                            <td class="text-nowrap"><?= $customer['last_order_at'] ? e(date('d M Y', strtotime($customer['last_order_at']))) : '<span class="text-body-secondary">No orders yet</span>' ?></td>
                            <td class="text-nowrap"><?= e(date('d M Y', strtotime($customer['created_at']))) ?></td>
                            <td class="text-end">
                                <a href="orders.php?customer=<?= (int) $customer['id'] ?>" class="btn btn-sm btn-outline-primary text-nowrap">
                                    <i class="bi bi-receipt"></i> View orders
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="small text-body-secondary mt-3 mb-0"><i class="bi bi-info-circle"></i> Orders and total spent leave out cancelled orders.</p>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
