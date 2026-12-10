<?php
function hasPurchasedProduct($pdo, $userId, $productId)
{
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM orders
        JOIN order_items ON order_items.order_id = orders.id
        WHERE orders.user_id = ? AND order_items.product_id = ? AND orders.status <> 'Cancelled'
    ");
    $stmt->execute([(int) $userId, (int) $productId]);

    return (int) $stmt->fetchColumn() > 0;
}

function hasReviewedProduct($pdo, $userId, $productId)
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM reviews WHERE user_id = ? AND product_id = ?');
    $stmt->execute([(int) $userId, (int) $productId]);

    return (int) $stmt->fetchColumn() > 0;
}

function getReviewEligibility($pdo, $productId)
{
    if (empty($_SESSION['user_id'])) {
        return 'guest';
    }

    if (!hasPurchasedProduct($pdo, $_SESSION['user_id'], $productId)) {
        return 'not_purchased';
    }

    if (hasReviewedProduct($pdo, $_SESSION['user_id'], $productId)) {
        return 'reviewed';
    }

    return 'eligible';
}

function getReviewableProducts($pdo, $userId)
{
    $stmt = $pdo->prepare("
        SELECT DISTINCT products.id, products.name
        FROM orders
        JOIN order_items ON order_items.order_id = orders.id
        JOIN products ON products.id = order_items.product_id
        WHERE orders.user_id = ?
          AND orders.status <> 'Cancelled'
          AND NOT EXISTS (
              SELECT 1 FROM reviews WHERE reviews.product_id = products.id AND reviews.user_id = ?
          )
        ORDER BY products.name
    ");
    $stmt->execute([(int) $userId, (int) $userId]);

    return $stmt->fetchAll();
}

function getReviewRatingLabels()
{
    return [
        5 => 'Excellent',
        4 => 'Very Good',
        3 => 'Good',
        2 => 'Fair',
        1 => 'Poor',
    ];
}

function getReviewGateMessage($state)
{
    $messages = [
        'guest' => 'Please sign in first. Only verified buyers of this item can post reviews.',
        'not_purchased' => 'You are not eligible to review this item. Only verified buyers of this item can post reviews.',
        'reviewed' => 'You have already reviewed this item.',
    ];

    return $messages[$state] ?? 'You are not eligible to review this item.';
}

function submitVerifiedReview($pdo, $productId, $rating, $comment)
{
    $state = getReviewEligibility($pdo, $productId);

    if ($state !== 'eligible') {
        return [getReviewGateMessage($state)];
    }

    $errors = [];

    if (!in_array((string) $rating, ['1', '2', '3', '4', '5'], true)) {
        $errors[] = 'Please choose a rating from 1 to 5 stars.';
    }

    if ($comment === '') {
        $errors[] = 'Please write a short comment.';
    } elseif (mb_strlen($comment) > 1000) {
        $errors[] = 'Comment must be 1000 characters or less.';
    }

    if (!empty($errors)) {
        return $errors;
    }

    $stmt = $pdo->prepare('SELECT name FROM users WHERE id = ?');
    $stmt->execute([(int) $_SESSION['user_id']]);
    $userName = $stmt->fetchColumn();

    if ($userName === false) {
        return [getReviewGateMessage('guest')];
    }

    try {
        $stmt = $pdo->prepare('INSERT INTO reviews (product_id, user_id, user_name, rating, comment) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([(int) $productId, (int) $_SESSION['user_id'], $userName, (int) $rating, $comment]);
    } catch (PDOException $exception) {
        if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
            return [getReviewGateMessage('reviewed')];
        }

        throw $exception;
    }

    return [];
}

function renderVerifiedBadge($review)
{
    if (empty($review['user_id'])) {
        return '';
    }

    return '<span class="verified-badge"><i class="bi bi-patch-check-fill" aria-hidden="true"></i> Verified Purchase</span>';
}

function renderReviewGate($state, $product = null, $returnTo = 'product_reviews.php')
{
    $productId = $product ? (int) $product['id'] : 0;
    $productName = $product ? (string) $product['name'] : '';
    $loginLink = 'login.php?redirect=' . rawurlencode($returnTo);
    $buyLink = $productId > 0 ? 'product_details.php?id=' . $productId . '#buy-box' : 'products.php';

    if ($state === 'reviewed') {
        $tone = 'review-gate-done';
        $icon = 'bi-patch-check';
        $title = 'Thanks, you have already reviewed this item';
        $text = 'Each verified buyer can post one review per product. Your review is shown in the list below.';
        $actions = '';
    } elseif ($state === 'guest') {
        $tone = '';
        $icon = 'bi-shield-lock';
        $title = 'Reviews are open to verified buyers only';
        $text = 'You are not eligible to post a review right now, because only verified buyers of '
            . ($productName !== '' ? 'this item' : 'an item')
            . ' can post reviews. Sign in with the account you ordered from to share your experience.';
        $actions = '<a href="' . e($loginLink) . '" class="btn btn-primary btn-sm"><i class="bi bi-box-arrow-in-right" aria-hidden="true"></i> Sign In to Review</a>'
            . '<a href="' . e($buyLink) . '" class="review-gate-link">' . ($productId > 0 ? 'Buy this item' : 'Browse products') . ' <i class="bi bi-arrow-right" aria-hidden="true"></i></a>';
    } elseif ($state === 'nothing_to_review') {
        $tone = '';
        $icon = 'bi-bag-check';
        $title = 'Nothing waiting for your review';
        $text = 'Only verified buyers can post reviews. Items you order will appear here, ready for your review, as soon as your order is placed.';
        $actions = '<a href="products.php" class="btn btn-primary btn-sm"><i class="bi bi-bag" aria-hidden="true"></i> Start Shopping</a>';
    } else {
        $tone = '';
        $icon = 'bi-bag-x';
        $title = 'You are not eligible to review this item';
        $text = 'Only verified buyers of this item can post reviews. Once you order '
            . ($productName !== '' ? $productName : 'it')
            . ', you can come back and share your experience.';
        $actions = '<a href="' . e($buyLink) . '" class="btn btn-primary btn-sm"><i class="bi bi-cart-plus" aria-hidden="true"></i> Buy this item</a>'
            . '<a href="my_orders.php" class="review-gate-link">View my orders <i class="bi bi-arrow-right" aria-hidden="true"></i></a>';
    }

    $html = '<div class="review-gate ' . e($tone) . '" role="status">';
    $html .= '<span class="review-gate-icon"><i class="bi ' . e($icon) . '" aria-hidden="true"></i></span>';
    $html .= '<div class="review-gate-body">';
    $html .= '<h3 class="review-gate-title">' . e($title) . '</h3>';
    $html .= '<p class="review-gate-text">' . e($text) . '</p>';

    if ($actions !== '') {
        $html .= '<div class="review-gate-actions">' . $actions . '</div>';
    }

    $html .= '</div>';
    $html .= '</div>';

    return $html;
}
