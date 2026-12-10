<?php
session_start();
require_once 'config/db.php';
require_once 'includes/product_helpers.php';
require_once 'includes/cart_helpers.php';
require_once 'includes/review_helpers.php';
require_once 'includes/showcase_helpers.php';
require_once 'includes/catalog_helpers.php';

$productId = readInputText($_GET, 'id');

if (!ctype_digit($productId)) {
    header('Location: products.php');
    exit;
}

$stmt = $pdo->prepare('
    SELECT products.*, categories.name AS category_name
    FROM products
    LEFT JOIN categories ON categories.id = products.category_id
    WHERE products.id = ?
');
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product) {
    header('Location: products.php');
    exit;
}

$productLink = 'product_details.php?id=' . $product['id'];
$reviewErrors = [];
$reviewForm = [
    'rating' => '',
    'comment' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && readInputText($_POST, 'action') === 'review') {
    $reviewForm['rating'] = readInputText($_POST, 'rating');
    $reviewForm['comment'] = trim(readInputText($_POST, 'comment'));
    $reviewErrors = submitVerifiedReview($pdo, $product['id'], $reviewForm['rating'], $reviewForm['comment']);

    if (empty($reviewErrors)) {
        setFlash('Thank you! Your verified review for ' . $product['name'] . ' has been posted.');
        header('Location: ' . $productLink . '#reviews');
        exit;
    }
}

$reviewState = getReviewEligibility($pdo, $product['id']);
$ratingLabels = getReviewRatingLabels();
$colors = getColorList($product['color_variants']);
$inStock = $product['stock'] > 0;
$isBestseller = isBestseller($pdo, $product['id']);

$stmt = $pdo->prepare('SELECT COUNT(*) AS total, COALESCE(AVG(rating), 0) AS average FROM reviews WHERE product_id = ?');
$stmt->execute([$product['id']]);
$reviewStats = $stmt->fetch();
$averageRating = round($reviewStats['average'], 1);

$stmt = $pdo->prepare('
    SELECT user_id, user_name, rating, comment, created_at
    FROM reviews
    WHERE product_id = ?
    ORDER BY created_at DESC, id DESC
    LIMIT 5
');
$stmt->execute([$product['id']]);
$latestReviews = $stmt->fetchAll();

$relatedProducts = getRelatedProducts($pdo, $product, 4);
$recentlyViewed = getRecentlyViewedProducts($pdo, $product['id'], 6);
rememberRecentlyViewed($product['id']);
$deliveryZones = getDeliveryZones();
$freeDeliveryFrom = number_format(getFreeDeliveryThreshold());

$pageTitle = $product['name'];
require_once 'includes/header.php';
?>

<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="index.php">Home</a></li>
        <li class="breadcrumb-item"><a href="products.php">Shop</a></li>
        <?php if (!empty($product['category_id'])): ?>
            <li class="breadcrumb-item"><a href="products.php?category=<?= (int) $product['category_id'] ?>"><?= e($product['category_name']) ?></a></li>
        <?php endif; ?>
        <li class="breadcrumb-item active" aria-current="page"><?= e($product['name']) ?></li>
    </ol>
</nav>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-3 p-md-4">
        <div class="row g-4">
            <div class="col-md-6">
                <?= renderProductImage($product['image'], $product['name'], 'product-main-image', 'xl', '', false) ?>
            </div>

            <div class="col-md-6">
                <div class="d-flex flex-wrap gap-2 mb-2">
                    <?php if (!empty($product['category_id'])): ?>
                        <a href="products.php?category=<?= (int) $product['category_id'] ?>" class="badge text-bg-primary text-decoration-none"><?= e($product['category_name']) ?></a>
                    <?php else: ?>
                        <span class="badge text-bg-secondary">Uncategorized</span>
                    <?php endif; ?>
                    <?php if ($product['is_trending']): ?>
                        <span class="badge text-bg-danger"><i class="bi bi-fire"></i> Trending</span>
                    <?php endif; ?>
                    <?php if (!empty($product['is_exclusive'])): ?>
                        <span class="badge badge-exclusive"><i class="bi bi-gem"></i> Exclusive</span>
                    <?php endif; ?>
                    <?php if ($isBestseller): ?>
                        <span class="badge badge-bestseller"><i class="bi bi-award"></i> Bestseller</span>
                    <?php endif; ?>
                </div>

                <h1 class="h3 fw-bold mb-2"><?= e($product['name']) ?></h1>

                <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
                    <a href="#reviews" class="d-inline-flex align-items-center gap-2 text-decoration-none">
                        <span class="stars"><?= renderStars($averageRating) ?></span>
                        <span class="small text-body-secondary"><?= number_format($averageRating, 1) ?> (<?= (int) $reviewStats['total'] ?> review<?= $reviewStats['total'] == 1 ? '' : 's' ?>)</span>
                    </a>
                    <?= renderSerialNumber($product['serial_number']) ?>
                </div>

                <div class="display-6 fw-bold mb-3">BDT <?= number_format($product['price'], 2) ?></div>

                <div class="d-flex align-items-center gap-2 mb-3">
                    <?= renderStockBadge($product['stock']) ?>
                    <span class="small text-body-secondary">
                        <?php if ($product['stock'] > 5): ?>
                            <?= (int) $product['stock'] ?> items available
                        <?php elseif ($inStock): ?>
                            Low stock, order soon
                        <?php else: ?>
                            This product is currently unavailable.
                        <?php endif; ?>
                    </span>
                </div>

                <?php if ($inStock && $product['stock'] <= 5): ?>
                    <div class="stock-urgency mb-3" role="status">
                        <i class="bi bi-hourglass-split" aria-hidden="true"></i>
                        <div class="flex-grow-1">
                            <strong>Only <?= (int) $product['stock'] ?> left in stock</strong>
                            <span>Popular item. Order soon before it sells out.</span>
                            <div class="stock-urgency-meter" aria-hidden="true"><span style="width: <?= (int) $product['stock'] * 20 ?>%"></span></div>
                        </div>
                    </div>
                <?php endif; ?>

                <h2 class="h6 fw-semibold mb-2">Product Details</h2>
                <div class="mb-4">
                    <?= renderProductSpecs($product['description']) ?>
                </div>

                <form method="post" action="cart.php" id="buy-box">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">

                    <?php if (!empty($colors)): ?>
                        <div class="mb-3">
                            <div class="small fw-semibold mb-2">Color: <span id="selectedColor" class="text-body-secondary"><?= e($colors[0]) ?></span></div>
                            <div class="d-flex flex-wrap gap-2">
                                <?php foreach ($colors as $index => $color): ?>
                                    <input type="radio" class="btn-check" name="color" id="color<?= $index ?>" value="<?= e($color) ?>" autocomplete="off" <?= $index === 0 ? 'checked' : '' ?>>
                                    <label class="color-option <?= $index === 0 ? 'selected' : '' ?>" for="color<?= $index ?>" style="background-color: <?= e($color) ?>;" title="<?= e($color) ?>">
                                        <span class="visually-hidden"><?= e($color) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <label for="quantity" class="form-label small fw-semibold">Quantity</label>
                    <div class="d-flex flex-wrap gap-2">
                        <div class="qty-stepper qty-stepper-lg" data-qty-stepper>
                            <button type="button" class="qty-btn" data-qty-step="-1" aria-label="Decrease quantity" <?= $inStock ? '' : 'disabled' ?>><i class="bi bi-dash-lg" aria-hidden="true"></i></button>
                            <input type="number" class="qty-input" id="quantity" name="quantity" value="1" min="1" max="<?= max(1, (int) $product['stock']) ?>" inputmode="numeric" <?= $inStock ? '' : 'disabled' ?>>
                            <button type="button" class="qty-btn" data-qty-step="1" aria-label="Increase quantity" <?= $inStock ? '' : 'disabled' ?>><i class="bi bi-plus-lg" aria-hidden="true"></i></button>
                        </div>
                        <button type="submit" class="btn btn-primary flex-grow-1" <?= $inStock ? '' : 'disabled' ?>>
                            <i class="bi bi-cart-plus"></i> <?= $inStock ? 'Add to Cart' : 'Out of Stock' ?>
                        </button>
                    </div>
                </form>

                <?php $inWishlist = in_array((int) $product['id'], $_SESSION['wishlist'] ?? []); ?>
                <form method="post" action="wishlist.php" class="mt-2">
                    <input type="hidden" name="action" value="<?= $inWishlist ? 'remove' : 'add' ?>">
                    <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                    <input type="hidden" name="return_to" value="<?= e($productLink) ?>">
                    <button type="submit" class="btn btn-outline-danger w-100">
                        <i class="bi <?= $inWishlist ? 'bi-heart-fill' : 'bi-heart' ?>"></i> <?= $inWishlist ? 'Remove from Wishlist' : 'Add to Wishlist' ?>
                    </button>
                </form>

                <ul class="delivery-info list-unstyled mt-3 mb-0">
                    <li>
                        <i class="bi bi-truck" aria-hidden="true"></i>
                        <div>
                            <strong>Nationwide delivery to all 64 districts</strong>
                            <span><?= e($deliveryZones['Inside Dhaka']['label']) ?>: <?= e($deliveryZones['Inside Dhaka']['days']) ?> &middot; <?= e($deliveryZones['Outside Dhaka']['label']) ?>: <?= e($deliveryZones['Outside Dhaka']['days']) ?></span>
                        </div>
                    </li>
                    <li>
                        <i class="bi bi-gift" aria-hidden="true"></i>
                        <div>
                            <strong>Free delivery on orders of BDT <?= e($freeDeliveryFrom) ?> or more</strong>
                            <span>Otherwise BDT <?= e(number_format($deliveryZones['Inside Dhaka']['fee'])) ?> inside Dhaka and BDT <?= e(number_format($deliveryZones['Outside Dhaka']['fee'])) ?> anywhere else</span>
                        </div>
                    </li>
                    <li>
                        <i class="bi bi-cash-coin" aria-hidden="true"></i>
                        <div>
                            <strong>Cash on Delivery everywhere</strong>
                            <span>Or pay online with bKash, Nagad or a Visa card</span>
                        </div>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm" id="reviews">
    <div class="card-body p-3 p-md-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
            <div class="d-flex align-items-center gap-3">
                <span class="display-6 fw-bold"><?= number_format($averageRating, 1) ?></span>
                <div>
                    <div class="stars fs-5"><?= renderStars($averageRating) ?></div>
                    <div class="small text-body-secondary">Based on <?= (int) $reviewStats['total'] ?> verified review(s)</div>
                </div>
            </div>
            <?php if ($reviewState === 'eligible'): ?>
                <a href="#write-review" class="btn btn-primary">
                    <i class="bi bi-pencil-square"></i> Write a Review
                </a>
            <?php endif; ?>
        </div>

        <div id="write-review" class="mb-4">
            <?php if ($reviewState === 'eligible'): ?>
                <div class="review-form-card">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <h2 class="h6 fw-semibold mb-0">Share your experience</h2>
                        <span class="verified-badge"><i class="bi bi-patch-check-fill" aria-hidden="true"></i> You bought this item</span>
                    </div>

                    <?php if (!empty($reviewErrors)): ?>
                        <div class="alert alert-danger py-2">
                            <ul class="mb-0 ps-3">
                                <?php foreach ($reviewErrors as $error): ?>
                                    <li><?= e($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="<?= e($productLink) ?>#write-review">
                        <input type="hidden" name="action" value="review">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label for="rating" class="form-label">Rating</label>
                                <select class="form-select" id="rating" name="rating" required>
                                    <option value="">Select a rating</option>
                                    <?php foreach ($ratingLabels as $value => $label): ?>
                                        <option value="<?= $value ?>" <?= $reviewForm['rating'] === (string) $value ? 'selected' : '' ?>><?= $value ?> Star<?= $value > 1 ? 's' : '' ?> - <?= e($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-8">
                                <label for="comment" class="form-label">Your Review</label>
                                <textarea class="form-control" id="comment" name="comment" rows="3" maxlength="1000" placeholder="How was the quality, delivery and value for money?" required><?= e($reviewForm['comment']) ?></textarea>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
                            <span class="small text-body-secondary">Posting as <strong><?= e($_SESSION['user_name'] ?? '') ?></strong></span>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-send"></i> Submit Review
                            </button>
                        </div>
                    </form>
                </div>
            <?php else: ?>
                <?php if (!empty($reviewErrors)): ?>
                    <div class="alert alert-danger py-2"><?= e($reviewErrors[0]) ?></div>
                <?php endif; ?>
                <?= renderReviewGate($reviewState, $product, $productLink . '#reviews') ?>
            <?php endif; ?>
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h2 class="h6 fw-semibold mb-0">Latest Reviews</h2>
            <a href="product_reviews.php?product_id=<?= (int) $product['id'] ?>" class="small fw-semibold text-decoration-none">All reviews <i class="bi bi-arrow-right"></i></a>
        </div>

        <?php if (empty($latestReviews)): ?>
            <p class="text-body-secondary mt-3 mb-0">No reviews yet. Verified buyers of this item will be the first to share their experience.</p>
        <?php endif; ?>

        <?php foreach ($latestReviews as $review): ?>
            <div class="d-flex gap-3 py-3 border-bottom">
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
                    <p class="mb-0 mt-1"><?= nl2br(e($review['comment'])) ?></p>
                </div>
            </div>
        <?php endforeach; ?>

        <?php if ($reviewStats['total'] > count($latestReviews)): ?>
            <a href="product_reviews.php?product_id=<?= (int) $product['id'] ?>" class="btn btn-link px-0 mt-2">
                See all <?= (int) $reviewStats['total'] ?> reviews <i class="bi bi-arrow-right"></i>
            </a>
        <?php endif; ?>
    </div>
</div>

<?php $viewedProduct = $product; ?>

<?php if (!empty($relatedProducts)): ?>
    <section class="mt-5" aria-labelledby="relatedTitle">
        <div class="section-head">
            <div>
                <h2 class="section-title" id="relatedTitle">You May Also Like</h2>
                <p class="section-sub">More from <?= e($viewedProduct['category_name']) ?> that shoppers love.</p>
            </div>
            <a href="products.php?category=<?= (int) $viewedProduct['category_id'] ?>" class="section-link">View all <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 product-grid">
            <?php foreach ($relatedProducts as $product): ?>
                <?php include 'includes/product_card.php'; ?>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<?php if (!empty($recentlyViewed)): ?>
    <section class="mt-5" aria-labelledby="recentTitle">
        <div class="section-head">
            <div>
                <h2 class="section-title" id="recentTitle">Recently Viewed</h2>
                <p class="section-sub">Pick up where you left off.</p>
            </div>
        </div>
        <div class="recent-strip">
            <?php foreach ($recentlyViewed as $recentProduct): ?>
                <a href="product_details.php?id=<?= (int) $recentProduct['id'] ?>" class="recent-item">
                    <?= renderProductImage($recentProduct['image'], $recentProduct['name'], 'recent-item-image', 'sm') ?>
                    <span class="recent-item-body">
                        <span class="recent-item-name"><?= e($recentProduct['name']) ?></span>
                        <span class="recent-item-price">BDT <?= number_format((float) $recentProduct['price'], 2) ?></span>
                        <?php if ((int) $recentProduct['stock'] <= 0): ?>
                            <span class="recent-item-stock text-danger">Out of stock</span>
                        <?php elseif ((int) $recentProduct['stock'] <= 5): ?>
                            <span class="recent-item-stock text-warning-emphasis">Only <?= (int) $recentProduct['stock'] ?> left</span>
                        <?php endif; ?>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<?php $product = $viewedProduct; ?>

<script>
    const colorInputs = document.querySelectorAll('input[name="color"]');
    const selectedColorText = document.getElementById('selectedColor');

    colorInputs.forEach(function (input) {
        input.addEventListener('change', function () {
            document.querySelectorAll('.color-option').forEach(function (label) {
                label.classList.remove('selected');
            });

            document.querySelector('label[for="' + input.id + '"]').classList.add('selected');
            selectedColorText.textContent = input.value;
        });
    });
</script>

<?php require_once 'includes/footer.php'; ?>
