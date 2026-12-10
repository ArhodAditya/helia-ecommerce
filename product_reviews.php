<?php
session_start();
require_once 'config/db.php';
require_once 'includes/product_helpers.php';
require_once 'includes/ui_helpers.php';
require_once 'includes/cart_helpers.php';
require_once 'includes/review_helpers.php';

$ratingLabels = getReviewRatingLabels();

$products = $pdo->query('SELECT id, name, price, image FROM products ORDER BY name')->fetchAll();

$selectedId = readInputText($_GET, 'product_id');
$selectedProduct = null;

foreach ($products as $product) {
    if ((string) $product['id'] === $selectedId) {
        $selectedProduct = $product;
    }
}

if (!$selectedProduct) {
    $selectedId = '';
}

$isLoggedIn = !empty($_SESSION['user_id']);
$errors = [];
$form = [
    'product_id' => $selectedId,
    'rating' => '',
    'comment' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['product_id'] = readInputText($_POST, 'product_id');
    $form['rating'] = readInputText($_POST, 'rating');
    $form['comment'] = trim(readInputText($_POST, 'comment'));

    $productIds = array_map('strval', array_column($products, 'id'));

    if (!in_array($form['product_id'], $productIds, true)) {
        $errors[] = 'Please choose a product you have bought.';
    } else {
        $errors = submitVerifiedReview($pdo, $form['product_id'], $form['rating'], $form['comment']);
    }

    if (empty($errors)) {
        setFlash('Thank you! Your verified review has been posted.');
        header('Location: product_reviews.php?product_id=' . (int) $form['product_id']);
        exit;
    }
}

$reviewableProducts = $isLoggedIn ? getReviewableProducts($pdo, $_SESSION['user_id']) : [];
$selectedState = $selectedProduct ? getReviewEligibility($pdo, $selectedProduct['id']) : '';

if (!$isLoggedIn) {
    $gateState = 'guest';
} elseif ($selectedProduct && $selectedState !== 'eligible') {
    $gateState = $selectedState;
} elseif (empty($reviewableProducts)) {
    $gateState = 'nothing_to_review';
} else {
    $gateState = '';
}

$reviewsLink = 'product_reviews.php' . ($selectedId !== '' ? '?product_id=' . (int) $selectedId : '');

$where = '';
$params = [];

if ($selectedId !== '') {
    $where = ' WHERE reviews.product_id = ?';
    $params[] = (int) $selectedId;
}

$stmt = $pdo->prepare('SELECT COUNT(*) AS total, COALESCE(AVG(rating), 0) AS average FROM reviews' . $where);
$stmt->execute($params);
$stats = $stmt->fetch();

$stmt = $pdo->prepare('SELECT rating, COUNT(*) AS total FROM reviews' . $where . ' GROUP BY rating');
$stmt->execute($params);
$breakdown = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];

foreach ($stmt->fetchAll() as $row) {
    $breakdown[$row['rating']] = $row['total'];
}

$stmt = $pdo->prepare('
    SELECT reviews.*, products.name AS product_name
    FROM reviews
    JOIN products ON products.id = reviews.product_id' . $where . '
    ORDER BY reviews.created_at DESC, reviews.id DESC
');
$stmt->execute($params);
$reviews = $stmt->fetchAll();

$average = round($stats['average'], 1);

$pageTitle = 'Product Reviews';
require_once 'includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <h1 class="h4 fw-bold mb-1">Ratings &amp; Reviews</h1>
        <p class="text-body-secondary mb-0">Every review on Helia comes from a verified buyer of that item.</p>
    </div>
    <form method="get" action="product_reviews.php" class="d-flex gap-2">
        <label for="product_filter" class="visually-hidden">Choose a product</label>
        <select class="form-select" id="product_filter" name="product_id" onchange="this.form.submit()">
            <option value="">All Products</option>
            <?php foreach ($products as $product): ?>
                <option value="<?= (int) $product['id'] ?>" <?= $selectedId === (string) $product['id'] ? 'selected' : '' ?>><?= e($product['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-outline-primary" aria-label="Filter reviews"><i class="bi bi-funnel"></i></button>
    </form>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <?php if ($selectedProduct): ?>
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <?= renderProductImage($selectedProduct['image'], $selectedProduct['name'], 'product-thumb product-thumb-lg', 'md') ?>
                        <div>
                            <h2 class="h6 fw-bold mb-1"><a href="product_details.php?id=<?= (int) $selectedProduct['id'] ?>" class="text-reset text-decoration-none"><?= e($selectedProduct['name']) ?></a></h2>
                            <div class="text-body-secondary">BDT <?= number_format($selectedProduct['price'], 2) ?></div>
                        </div>
                    </div>
                <?php else: ?>
                    <h2 class="h6 fw-bold mb-3">All Products</h2>
                <?php endif; ?>

                <div class="d-flex align-items-center gap-3 mb-3">
                    <span class="display-5 fw-bold"><?= number_format($average, 1) ?></span>
                    <div>
                        <div class="stars fs-5"><?= renderStars($average) ?></div>
                        <div class="small text-body-secondary">Based on <?= (int) $stats['total'] ?> review(s)</div>
                    </div>
                </div>

                <?php foreach ($breakdown as $star => $count): ?>
                    <?php $percent = $stats['total'] > 0 ? $count / $stats['total'] * 100 : 0; ?>
                    <div class="d-flex align-items-center gap-2 small mb-1">
                        <span class="text-nowrap" style="width: 3rem;"><?= $star ?> <i class="bi bi-star-fill stars"></i></span>
                        <div class="progress flex-grow-1" role="progressbar" aria-label="<?= $star ?> star reviews" aria-valuenow="<?= round($percent) ?>" aria-valuemin="0" aria-valuemax="100" style="height: 8px;">
                            <div class="progress-bar bg-warning" style="width: <?= $percent ?>%"></div>
                        </div>
                        <span class="text-body-secondary text-end" style="width: 2rem;"><?= (int) $count ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="card border-0 shadow-sm" id="write-review">
            <div class="card-body">
                <h2 class="h6 fw-semibold mb-3">Write a Review</h2>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger py-2">
                        <ul class="mb-0 ps-3">
                            <?php foreach ($errors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <?php if ($gateState !== ''): ?>
                    <?= renderReviewGate($gateState, $selectedProduct, $reviewsLink) ?>
                <?php else: ?>
                    <form method="post" action="<?= e($reviewsLink) ?>">
                        <div class="mb-3">
                            <label for="product_id" class="form-label">Product you bought</label>
                            <select class="form-select" id="product_id" name="product_id" required>
                                <option value="">Select a product</option>
                                <?php foreach ($reviewableProducts as $product): ?>
                                    <option value="<?= (int) $product['id'] ?>" <?= $form['product_id'] === (string) $product['id'] ? 'selected' : '' ?>><?= e($product['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text">Only items from your orders that you have not reviewed yet are listed.</div>
                        </div>
                        <div class="mb-3">
                            <label for="rating" class="form-label">Rating</label>
                            <select class="form-select" id="rating" name="rating" required>
                                <option value="">Select a rating</option>
                                <?php foreach ($ratingLabels as $value => $label): ?>
                                    <option value="<?= $value ?>" <?= $form['rating'] === (string) $value ? 'selected' : '' ?>><?= $value ?> Star<?= $value > 1 ? 's' : '' ?> - <?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="comment" class="form-label">Comment</label>
                            <textarea class="form-control" id="comment" name="comment" rows="4" maxlength="1000" placeholder="What did you like or dislike?" required><?= e($form['comment']) ?></textarea>
                        </div>
                        <div class="small text-body-secondary mb-3">Posting as <strong><?= e($_SESSION['user_name'] ?? '') ?></strong> <span class="verified-badge ms-1"><i class="bi bi-patch-check-fill" aria-hidden="true"></i> Verified Buyer</span></div>
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-send"></i> Submit Review
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <?php if (empty($reviews)): ?>
            <?= renderEmptyState('No reviews yet', $selectedProduct ? 'Nobody has reviewed ' . $selectedProduct['name'] . ' yet. Verified buyers of this item can be the first to write one.' : 'Verified buyers will be the first to share what they think about our products.', '', '', 'bi-chat-square-text') ?>
        <?php else: ?>
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h2 class="h6 fw-semibold mb-3">
                    <?= count($reviews) ?> review(s)<?= $selectedProduct ? ' for ' . e($selectedProduct['name']) : '' ?>
                </h2>

                <?php foreach ($reviews as $review): ?>
                    <div class="d-flex gap-3 py-3 border-top">
                        <div class="review-avatar"><?= e(mb_strtoupper(mb_substr($review['user_name'], 0, 1))) ?></div>
                        <div class="flex-grow-1">
                            <div class="d-flex flex-wrap justify-content-between gap-2">
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <span class="fw-semibold"><?= e($review['user_name']) ?></span>
                                    <span class="stars small"><?= renderStars($review['rating']) ?></span>
                                    <?= renderVerifiedBadge($review) ?>
                                </div>
                                <span class="small text-body-secondary"><?= e(date('d M Y', strtotime($review['created_at']))) ?></span>
                            </div>
                            <?php if (!$selectedProduct): ?>
                                <a href="product_reviews.php?product_id=<?= (int) $review['product_id'] ?>" class="badge bg-body-secondary text-body-emphasis border text-decoration-none mt-1"><?= e($review['product_name']) ?></a>
                            <?php endif; ?>
                            <p class="mb-0 mt-2"><?= nl2br(e($review['comment'])) ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
