<?php
require_once 'auth_check.php';
require_once '../config/db.php';

function readCouponId($value)
{
    return ctype_digit($value) ? (int) $value : 0;
}

function getCouponState($coupon, $today)
{
    $daysLeft = (int) floor((strtotime($coupon['expiry_date']) - strtotime($today)) / 86400);

    if ($daysLeft < 0) {
        $note = 'Ended ' . abs($daysLeft) . ' day' . (abs($daysLeft) === 1 ? '' : 's') . ' ago';

        return ['label' => 'Expired', 'color' => 'danger', 'icon' => 'bi-x-octagon', 'note' => $note, 'key' => 'expired'];
    }

    if ($daysLeft === 0) {
        $note = 'Expires today';
    } else {
        $note = 'Expires in ' . $daysLeft . ' day' . ($daysLeft === 1 ? '' : 's');
    }

    if (!$coupon['is_active']) {
        return ['label' => 'Paused', 'color' => 'secondary', 'icon' => 'bi-pause-circle', 'note' => $note, 'key' => 'paused'];
    }

    if ($daysLeft <= 30) {
        return ['label' => 'Expiring soon', 'color' => 'warning', 'icon' => 'bi-hourglass-split', 'note' => $note, 'key' => 'expiring'];
    }

    return ['label' => 'Live', 'color' => 'success', 'icon' => 'bi-check-circle', 'note' => $note, 'key' => 'live'];
}

$errors = [];
$coupon = [
    'id' => '',
    'code' => '',
    'discount_percent' => '',
    'expiry_date' => '',
    'is_active' => 1,
];

$editId = readCouponId(readInputText($_GET, 'edit'));

if ($editId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM coupons WHERE id = ?');
    $stmt->execute([$editId]);
    $found = $stmt->fetch();

    if ($found) {
        $coupon = $found;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_id'])) {
        $deleteId = readCouponId(readInputText($_POST, 'delete_id'));
        $stmt = $pdo->prepare('DELETE FROM coupons WHERE id = ?');
        $stmt->execute([$deleteId]);

        $_SESSION['message'] = $stmt->rowCount() > 0 ? 'Coupon deleted successfully.' : 'That coupon no longer exists.';
        $_SESSION['message_type'] = $stmt->rowCount() > 0 ? 'success' : 'warning';
        header('Location: coupons.php');
        exit;
    }

    if (isset($_POST['toggle_id'])) {
        $toggleId = readCouponId(readInputText($_POST, 'toggle_id'));
        $makeActive = isset($_POST['is_active']) ? 1 : 0;

        $stmt = $pdo->prepare('SELECT code, expiry_date FROM coupons WHERE id = ?');
        $stmt->execute([$toggleId]);
        $target = $stmt->fetch();

        if ($target) {
            $stmt = $pdo->prepare('UPDATE coupons SET is_active = ? WHERE id = ?');
            $stmt->execute([$makeActive, $toggleId]);

            if (!$makeActive) {
                $_SESSION['message'] = 'Coupon ' . $target['code'] . ' is now paused. Shoppers cannot use it until you turn it back on.';
            } elseif ($target['expiry_date'] < date('Y-m-d')) {
                $_SESSION['message'] = 'Coupon ' . $target['code'] . ' is switched on, but it has expired. Edit the expiry date to make it usable again.';
            } else {
                $_SESSION['message'] = 'Coupon ' . $target['code'] . ' is now live.';
            }

            $_SESSION['message_type'] = 'success';
        } else {
            $_SESSION['message'] = 'That coupon no longer exists.';
            $_SESSION['message_type'] = 'warning';
        }

        header('Location: coupons.php');
        exit;
    }

    $postedId = readInputText($_POST, 'id');
    $coupon['id'] = ctype_digit($postedId) ? $postedId : '';
    $coupon['code'] = strtoupper(trim(readInputText($_POST, 'code')));
    $coupon['discount_percent'] = trim(readInputText($_POST, 'discount_percent'));
    $coupon['expiry_date'] = readInputText($_POST, 'expiry_date');
    $coupon['is_active'] = isset($_POST['is_active']) ? 1 : 0;

    if ($coupon['code'] === '') {
        $errors[] = 'Coupon code is required.';
    } elseif (!preg_match('/^[A-Z0-9_-]{3,50}$/', $coupon['code'])) {
        $errors[] = 'Coupon code can only use letters, numbers, dashes and underscores (3 to 50 characters).';
    }

    if (!ctype_digit($coupon['discount_percent']) || $coupon['discount_percent'] < 1 || $coupon['discount_percent'] > 100) {
        $errors[] = 'Discount must be a whole number between 1 and 100.';
    }

    $expiryDate = DateTime::createFromFormat('Y-m-d', $coupon['expiry_date']);

    if (!$expiryDate || $expiryDate->format('Y-m-d') !== $coupon['expiry_date']) {
        $errors[] = 'Please choose a valid expiry date.';
    }

    if ($coupon['code'] !== '') {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM coupons WHERE code = ? AND id != ?');
        $stmt->execute([$coupon['code'], $coupon['id'] === '' ? 0 : (int) $coupon['id']]);

        if ($stmt->fetchColumn() > 0) {
            $errors[] = 'This coupon code already exists.';
        }
    }

    if (empty($errors)) {
        if ($coupon['id'] === '') {
            $stmt = $pdo->prepare('INSERT INTO coupons (code, discount_percent, expiry_date, is_active) VALUES (?, ?, ?, ?)');
            $stmt->execute([$coupon['code'], $coupon['discount_percent'], $coupon['expiry_date'], $coupon['is_active']]);
            $_SESSION['message'] = 'Coupon ' . $coupon['code'] . ' added successfully.';
        } else {
            $stmt = $pdo->prepare('UPDATE coupons SET code = ?, discount_percent = ?, expiry_date = ?, is_active = ? WHERE id = ?');
            $stmt->execute([$coupon['code'], $coupon['discount_percent'], $coupon['expiry_date'], $coupon['is_active'], (int) $coupon['id']]);
            $_SESSION['message'] = 'Coupon ' . $coupon['code'] . ' updated successfully.';
        }

        $_SESSION['message_type'] = 'success';
        header('Location: coupons.php');
        exit;
    }
}

$today = date('Y-m-d');
$coupons = $pdo->query('SELECT * FROM coupons ORDER BY expiry_date < CURDATE(), expiry_date ASC, code ASC')->fetchAll();
$usageCounts = [];

foreach ($pdo->query("SELECT coupon_code, COUNT(*) AS total FROM orders WHERE coupon_code IS NOT NULL AND status <> 'Cancelled' GROUP BY coupon_code")->fetchAll() as $row) {
    $usageCounts[strtoupper($row['coupon_code'])] = (int) $row['total'];
}

$stateTotals = ['live' => 0, 'expiring' => 0, 'paused' => 0, 'expired' => 0];

foreach ($coupons as $index => $item) {
    $coupons[$index]['state'] = getCouponState($item, $today);
    $coupons[$index]['used'] = $usageCounts[strtoupper($item['code'])] ?? 0;
    $stateTotals[$coupons[$index]['state']['key']]++;
}

$isEditing = $coupon['id'] !== '';

$pageTitle = 'Coupons';
require_once 'includes/header.php';
?>

<div class="row g-3 mb-3">
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100 stat-card stat-success">
            <div class="card-body">
                <div class="stat-label">Live</div>
                <div class="stat-value"><?= $stateTotals['live'] ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100 stat-card stat-warning">
            <div class="card-body">
                <div class="stat-label">Expiring in 30 days</div>
                <div class="stat-value"><?= $stateTotals['expiring'] ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100 stat-card stat-primary">
            <div class="card-body">
                <div class="stat-label">Paused</div>
                <div class="stat-value"><?= $stateTotals['paused'] ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100 stat-card stat-danger">
            <div class="card-body">
                <div class="stat-label">Expired</div>
                <div class="stat-value"><?= $stateTotals['expired'] ?></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h2 class="h6 fw-semibold mb-3"><?= $isEditing ? 'Edit Coupon' : 'Add Coupon' ?></h2>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger py-2">
                        <ul class="mb-0 ps-3">
                            <?php foreach ($errors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="post" action="coupons.php">
                    <input type="hidden" name="id" value="<?= e($coupon['id']) ?>">
                    <div class="mb-3">
                        <label for="code" class="form-label">Coupon Code</label>
                        <input type="text" class="form-control text-uppercase" id="code" name="code" maxlength="50" placeholder="HELIA10" value="<?= e($coupon['code']) ?>" required>
                        <div class="form-text">Letters, numbers, dashes and underscores only.</div>
                    </div>
                    <div class="mb-3">
                        <label for="discount_percent" class="form-label">Discount (%)</label>
                        <input type="number" class="form-control" id="discount_percent" name="discount_percent" min="1" max="100" value="<?= e($coupon['discount_percent']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="expiry_date" class="form-label">Expiry Date</label>
                        <input type="date" class="form-control" id="expiry_date" name="expiry_date" value="<?= e($coupon['expiry_date']) ?>" required>
                        <div class="form-text">The coupon works until the end of this day.</div>
                    </div>
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" <?= $coupon['is_active'] ? 'checked' : '' ?>>
                        <label class="form-check-label" for="is_active">Active (shoppers can use it)</label>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary flex-grow-1">
                            <i class="bi bi-check-lg"></i> <?= $isEditing ? 'Update Coupon' : 'Add Coupon' ?>
                        </button>
                        <?php if ($isEditing): ?>
                            <a href="coupons.php" class="btn btn-outline-secondary">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h2 class="h6 fw-semibold mb-3">All Coupons</h2>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Code</th>
                                <th>Discount</th>
                                <th class="text-nowrap">Expiry</th>
                                <th>Status</th>
                                <th class="text-center">Used</th>
                                <th class="text-nowrap">On / Off</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($coupons)): ?>
                                <tr>
                                    <td colspan="7" class="text-center text-body-secondary py-4">No coupons yet.</td>
                                </tr>
                            <?php endif; ?>

                            <?php foreach ($coupons as $item): ?>
                                <tr class="<?= $coupon['id'] == $item['id'] ? 'table-active' : '' ?>">
                                    <td class="fw-semibold font-monospace"><?= e($item['code']) ?></td>
                                    <td><?= (int) $item['discount_percent'] ?>%</td>
                                    <td class="text-nowrap">
                                        <div><?= date('d M Y', strtotime($item['expiry_date'])) ?></div>
                                        <div class="small text-body-secondary"><?= e($item['state']['note']) ?></div>
                                    </td>
                                    <td>
                                        <span class="badge text-bg-<?= e($item['state']['color']) ?>"><i class="bi <?= e($item['state']['icon']) ?>"></i> <?= e($item['state']['label']) ?></span>
                                    </td>
                                    <td class="text-center"><?= $item['used'] ?></td>
                                    <td>
                                        <form method="post" action="coupons.php" class="form-check form-switch position-relative mb-0">
                                            <input type="hidden" name="toggle_id" value="<?= (int) $item['id'] ?>">
                                            <input class="form-check-input" type="checkbox" role="switch" name="is_active" value="1" id="toggle<?= (int) $item['id'] ?>" data-auto-submit <?= $item['is_active'] ? 'checked' : '' ?>>
                                            <label class="form-check-label small" for="toggle<?= (int) $item['id'] ?>"><?= $item['is_active'] ? 'On' : 'Off' ?></label>
                                            <button type="submit" class="btn btn-link btn-sm p-0 visually-hidden-focusable">Save</button>
                                        </form>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <a href="coupons.php?edit=<?= (int) $item['id'] ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-pencil"></i> Edit
                                        </a>
                                        <form method="post" action="coupons.php" class="d-inline" onsubmit="return confirm('Delete this coupon?');">
                                            <input type="hidden" name="delete_id" value="<?= (int) $item['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                <i class="bi bi-trash"></i> Delete
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p class="small text-body-secondary mt-3 mb-0"><i class="bi bi-info-circle"></i> "Used" counts orders that are not cancelled. Expired coupons stop working at checkout even when switched on.</p>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
