<?php
session_start();
require_once 'config/db.php';
require_once 'includes/cart_helpers.php';
require_once 'includes/complaint_helpers.php';

$categories = getComplaintCategories();
$support = getSupportContact();
$deliveryZones = getDeliveryZones();
$freeDeliveryFrom = number_format(getFreeDeliveryThreshold());
$account = null;
$userOrders = [];

if (!empty($_SESSION['user_id'])) {
    $stmt = $pdo->prepare('SELECT name, email, phone FROM users WHERE id = ?');
    $stmt->execute([(int) $_SESSION['user_id']]);
    $account = $stmt->fetch() ?: null;
}

$memberId = $account ? (int) $_SESSION['user_id'] : null;

if ($memberId) {
    $stmt = $pdo->prepare('SELECT id, status, created_at FROM orders WHERE user_id = ? ORDER BY created_at DESC, id DESC');
    $stmt->execute([$memberId]);
    $userOrders = $stmt->fetchAll();
}

$requestedOrder = ltrim(trim(readInputText($_GET, 'order')), '#');

$form = [
    'name' => $account['name'] ?? '',
    'email' => $account['email'] ?? '',
    'phone' => $account['phone'] ?? '',
    'order_code' => ctype_digit($requestedOrder) ? $requestedOrder : '',
    'category' => '',
    'subject' => '',
    'message' => '',
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (array_keys($form) as $field) {
        $form[$field] = trim(readInputText($_POST, $field));
    }

    $form['email'] = strtolower($form['email']);
    $form['order_code'] = ltrim($form['order_code'], '#');

    if ($form['name'] === '') {
        $errors[] = 'Please enter your name.';
    } elseif (mb_strlen($form['name']) > 100) {
        $errors[] = 'Name must be 100 characters or less.';
    }

    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($form['email']) > 100) {
        $errors[] = 'Please enter a valid email address so we can reply to you.';
    }

    if ($form['phone'] !== '' && !isValidBangladeshPhone($form['phone'])) {
        $errors[] = 'Please enter a valid Bangladeshi mobile number, for example 01712345678.';
    }

    if ($form['order_code'] !== '') {
        if (!ctype_digit($form['order_code']) || strlen($form['order_code']) > 10) {
            $errors[] = 'The order number should contain digits only, for example 12.';
        } else {
            $sql = 'SELECT id FROM orders WHERE id = ?';
            $params = [(int) $form['order_code']];

            if ($memberId) {
                $sql .= ' AND user_id = ?';
                $params[] = $memberId;
            }

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);

            if (!$stmt->fetch()) {
                $errors[] = $memberId
                    ? 'We could not find order #' . $form['order_code'] . ' in your account.'
                    : 'We could not find an order with the number #' . $form['order_code'] . '.';
            }
        }
    }

    if (!isset($categories[$form['category']])) {
        $errors[] = 'Please choose what your complaint is about.';
    }

    if ($form['subject'] === '') {
        $errors[] = 'Please add a short subject.';
    } elseif (mb_strlen($form['subject']) > 150) {
        $errors[] = 'Subject must be 150 characters or less.';
    }

    if (mb_strlen($form['message']) < 10) {
        $errors[] = 'Please describe the problem in at least 10 characters.';
    } elseif (mb_strlen($form['message']) > 2000) {
        $errors[] = 'Message must be 2000 characters or less.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare('
            INSERT INTO complaints (user_id, name, email, phone, order_code, category, subject, message)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([
            $memberId,
            $form['name'],
            $form['email'],
            $form['phone'],
            $form['order_code'] !== '' ? $form['order_code'] : null,
            $form['category'],
            $form['subject'],
            $form['message'],
        ]);

        $ticket = formatTicketNumber($pdo->lastInsertId());
        setFlash('Thank you! Complaint ' . $ticket . ' has been submitted. Our support team usually replies within 24 hours'
            . ($memberId ? ', and you can follow it under My Complaints below.' : ' by email or phone.'));
        header('Location: complaints.php');
        exit;
    }
}

$myComplaints = [];

if ($memberId) {
    $stmt = $pdo->prepare('SELECT * FROM complaints WHERE user_id = ? ORDER BY created_at DESC, id DESC');
    $stmt->execute([$memberId]);
    $myComplaints = $stmt->fetchAll();
}

$pageTitle = 'Complaints & Support';
require_once 'includes/header.php';
?>

<section class="support-hero mb-4">
    <div class="row g-4 align-items-center">
        <div class="col-lg-6">
            <span class="support-eyebrow"><i class="bi bi-headset"></i> Helia Care</span>
            <h1 class="support-title">Complaints &amp; Support</h1>
            <p class="support-lead mb-0">Late parcel, damaged item or a payment question? Tell us what happened and our support team will get back to you within 24 hours, wherever you are in Bangladesh.</p>
        </div>
        <div class="col-lg-6">
            <div class="support-contacts">
                <a href="tel:<?= e($support['helpline_link']) ?>" class="support-contact">
                    <span class="support-contact-icon"><i class="bi bi-telephone"></i></span>
                    <span>
                        <span class="support-contact-label">Helpline</span>
                        <span class="support-contact-value"><?= e($support['helpline']) ?></span>
                    </span>
                </a>
                <a href="mailto:<?= e($support['email']) ?>" class="support-contact">
                    <span class="support-contact-icon"><i class="bi bi-envelope"></i></span>
                    <span>
                        <span class="support-contact-label">Email</span>
                        <span class="support-contact-value"><?= e($support['email']) ?></span>
                    </span>
                </a>
                <div class="support-contact">
                    <span class="support-contact-icon"><i class="bi bi-clock"></i></span>
                    <span>
                        <span class="support-contact-label"><?= e($support['days']) ?></span>
                        <span class="support-contact-value"><?= e($support['hours']) ?></span>
                    </span>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm" id="complaint-form">
            <div class="card-body p-3 p-md-4">
                <h2 class="h5 fw-bold mb-1">Submit a Complaint</h2>
                <p class="text-body-secondary small mb-4">Fields marked <span class="text-danger">*</span> are required. Adding your order number helps us solve it faster.</p>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger py-2">
                        <ul class="mb-0 ps-3">
                            <?php foreach ($errors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="post" action="complaints.php#complaint-form">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="name" class="form-label">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="name" name="name" maxlength="100" value="<?= e($form['name']) ?>" placeholder="e.g. Nusrat Jahan" required>
                        </div>
                        <div class="col-md-6">
                            <label for="category" class="form-label">Category <span class="text-danger">*</span></label>
                            <select class="form-select" id="category" name="category" required>
                                <option value="">Choose a category</option>
                                <?php foreach ($categories as $category => $icon): ?>
                                    <option value="<?= e($category) ?>" <?= $form['category'] === $category ? 'selected' : '' ?>><?= e($category) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="email" name="email" maxlength="100" value="<?= e($form['email']) ?>" placeholder="you@example.com" required>
                        </div>
                        <div class="col-md-6">
                            <label for="phone" class="form-label">Phone <span class="text-body-secondary small">(optional)</span></label>
                            <input type="tel" class="form-control" id="phone" name="phone" maxlength="20" value="<?= e($form['phone']) ?>" placeholder="01XXXXXXXXX">
                        </div>
                        <div class="col-md-6">
                            <label for="order_code" class="form-label">Order Number <span class="text-body-secondary small">(optional)</span></label>
                            <div class="input-group">
                                <span class="input-group-text">#</span>
                                <input type="text" class="form-control" id="order_code" name="order_code" inputmode="numeric" maxlength="10" value="<?= e($form['order_code']) ?>" placeholder="e.g. 12" list="myOrderList">
                            </div>
                            <?php if (!empty($userOrders)): ?>
                                <datalist id="myOrderList">
                                    <?php foreach ($userOrders as $order): ?>
                                        <option value="<?= (int) $order['id'] ?>"><?= e('Order #' . $order['id'] . ' - ' . $order['status'] . ' - ' . date('d M Y', strtotime($order['created_at']))) ?></option>
                                    <?php endforeach; ?>
                                </datalist>
                                <div class="form-text">Start typing to pick one of your orders.</div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <label for="subject" class="form-label">Subject <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="subject" name="subject" maxlength="150" value="<?= e($form['subject']) ?>" placeholder="e.g. Parcel not delivered yet" required>
                        </div>
                        <div class="col-12">
                            <label for="message" class="form-label">Message <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="message" name="message" rows="5" maxlength="2000" placeholder="Tell us what happened, when it happened and how we can help." required><?= e($form['message']) ?></textarea>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-4">
                        <span class="small text-body-secondary">
                            <?php if ($memberId): ?>
                                <i class="bi bi-person-check"></i> Linked to your account, so you can track replies below.
                            <?php else: ?>
                                <i class="bi bi-info-circle"></i> <a href="login.php?redirect=complaints.php">Sign in</a> to track replies in your account.
                            <?php endif; ?>
                        </span>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-send"></i> Submit Complaint
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <h2 class="h6 fw-semibold mb-3">What we can help with</h2>
                <ul class="list-unstyled support-topics mb-0">
                    <?php foreach ($categories as $category => $icon): ?>
                        <li><span class="support-topic-icon"><i class="bi <?= e($icon) ?>"></i></span><?= e($category) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h2 class="h6 fw-semibold mb-1">Nationwide delivery</h2>
                <p class="small text-body-secondary mb-3"><?= e($support['coverage']) ?>, with Cash on Delivery everywhere.</p>
                <?php foreach ($deliveryZones as $zone): ?>
                    <div class="d-flex gap-2 mb-2">
                        <i class="bi <?= e($zone['icon']) ?> text-primary"></i>
                        <div>
                            <div class="fw-semibold"><?= e($zone['label']) ?></div>
                            <div class="small text-body-secondary"><?= e($zone['days']) ?> &middot; BDT <?= e(number_format($zone['fee'])) ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
                <div class="d-flex gap-2 mb-3">
                    <i class="bi bi-gift text-success"></i>
                    <div class="small fw-semibold">Free nationwide delivery on orders of BDT <?= e($freeDeliveryFrom) ?> or more</div>
                </div>
                <a href="#delivery-policy" class="small fw-semibold text-decoration-none">Read the delivery policy <i class="bi bi-arrow-right"></i></a>
            </div>
        </div>
    </div>
</div>

<section id="my-complaints" class="mb-4">
    <div class="section-head">
        <div>
            <h2 class="section-title">My Complaints</h2>
            <p class="section-sub">Follow the status of your tickets and read replies from our team.</p>
        </div>
    </div>

    <?php if (!$memberId): ?>
        <div class="card border-0 shadow-sm">
            <div class="card-body d-flex flex-wrap align-items-center gap-3">
                <span class="review-gate-icon"><i class="bi bi-person-lock"></i></span>
                <div class="flex-grow-1">
                    <div class="fw-semibold">Sign in to see your complaint history</div>
                    <div class="small text-body-secondary">Complaints sent while signed in are saved to your account together with our replies.</div>
                </div>
                <a href="login.php?redirect=complaints.php" class="btn btn-outline-primary btn-sm">Sign In</a>
            </div>
        </div>
    <?php elseif (empty($myComplaints)): ?>
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-4">
                <span class="empty-state-icon mb-3"><i class="bi bi-emoji-smile"></i></span>
                <p class="text-body-secondary mb-0">You have not submitted any complaints yet. We hope it stays that way!</p>
            </div>
        </div>
    <?php else: ?>
        <div class="row row-cols-1 row-cols-lg-2 g-3">
            <?php foreach ($myComplaints as $complaint): ?>
                <div class="col">
                    <article class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                                <div>
                                    <div class="small text-body-secondary font-monospace"><?= e(formatTicketNumber($complaint['id'])) ?></div>
                                    <h3 class="h6 fw-bold mb-0"><?= e($complaint['subject']) ?></h3>
                                </div>
                                <span class="badge text-bg-<?= e(getComplaintStatusColor($complaint['status'])) ?>"><?= e($complaint['status']) ?></span>
                            </div>
                            <div class="d-flex flex-wrap gap-3 small text-body-secondary mb-2">
                                <span><i class="bi <?= e(getComplaintCategoryIcon($complaint['category'])) ?>"></i> <?= e($complaint['category']) ?></span>
                                <?php if (!empty($complaint['order_code'])): ?>
                                    <a href="order_details.php?id=<?= (int) $complaint['order_code'] ?>" class="text-decoration-none"><i class="bi bi-receipt"></i> Order #<?= e($complaint['order_code']) ?></a>
                                <?php endif; ?>
                                <span><i class="bi bi-calendar3"></i> <?= e(date('d M Y, h:i A', strtotime($complaint['created_at']))) ?></span>
                            </div>
                            <p class="small mb-3"><?= nl2br(e($complaint['message'])) ?></p>
                            <?php if (!empty($complaint['admin_reply'])): ?>
                                <div class="complaint-reply">
                                    <div class="complaint-reply-head"><i class="bi bi-reply-fill"></i> Reply from Helia Support</div>
                                    <p class="small mb-0"><?= nl2br(e($complaint['admin_reply'])) ?></p>
                                </div>
                            <?php else: ?>
                                <div class="complaint-waiting"><i class="bi bi-hourglass-split"></i> Waiting for a reply from our team.</div>
                            <?php endif; ?>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<div class="row g-4">
    <div class="col-lg-7">
        <section id="faq">
            <h2 class="section-title mb-3">Frequently Asked Questions</h2>
            <div class="accordion support-faq" id="faqAccordion">
                <div class="accordion-item">
                    <h3 class="accordion-header">
                        <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faqDelivery" aria-expanded="true" aria-controls="faqDelivery">How long does delivery take?</button>
                    </h3>
                    <div id="faqDelivery" class="accordion-collapse collapse show" data-bs-parent="#faqAccordion">
                        <div class="accordion-body">Inside Dhaka Metro, our riders usually deliver in 1 to 2 days for BDT <?= e(number_format($deliveryZones['Inside Dhaka']['fee'])) ?>. Everywhere else in Bangladesh, our courier partners deliver in 2 to 5 days for BDT <?= e(number_format($deliveryZones['Outside Dhaka']['fee'])) ?>. Delivery is free on orders of BDT <?= e($freeDeliveryFrom) ?> or more.</div>
                    </div>
                </div>
                <div class="accordion-item">
                    <h3 class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faqNationwide" aria-expanded="false" aria-controls="faqNationwide">Do you deliver outside Dhaka?</button>
                    </h3>
                    <div id="faqNationwide" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                        <div class="accordion-body">Yes. Helia delivers to all 64 districts of Bangladesh, from Panchagarh to Cox's Bazar. Choose "Outside Dhaka (Nationwide)" at checkout, and you can still pay with Cash on Delivery.</div>
                    </div>
                </div>
                <div class="accordion-item">
                    <h3 class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faqPayment" aria-expanded="false" aria-controls="faqPayment">Which payment methods can I use?</button>
                    </h3>
                    <div id="faqPayment" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                        <div class="accordion-body">You can pay with Cash on Delivery in every district, or pay online with bKash, Nagad or a Visa card (demo). For Cash on Delivery, please keep the exact amount ready for the rider.</div>
                    </div>
                </div>
                <div class="accordion-item">
                    <h3 class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faqTrack" aria-expanded="false" aria-controls="faqTrack">How can I track my order?</button>
                    </h3>
                    <div id="faqTrack" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                        <div class="accordion-body">Open <a href="order_tracking.php">Track Order</a> and enter your order number or tracking code. Signed-in customers can also see every order under <a href="my_orders.php">My Orders</a>.</div>
                    </div>
                </div>
                <div class="accordion-item">
                    <h3 class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faqReview" aria-expanded="false" aria-controls="faqReview">Why can't I write a review?</button>
                    </h3>
                    <div id="faqReview" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                        <div class="accordion-body">To keep reviews honest, only verified buyers can review an item. Sign in with the account you ordered from, and every item in your orders that has not been cancelled can be reviewed once.</div>
                    </div>
                </div>
                <div class="accordion-item">
                    <h3 class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faqSerial" aria-expanded="false" aria-controls="faqSerial">Where do I find the product serial number?</button>
                    </h3>
                    <div id="faqSerial" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                        <div class="accordion-body">Every product has a unique serial number such as HL-ELEC-1004. You can find it on the product page, in your order details and on your order receipt. Mention it in your complaint for faster help.</div>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <div class="col-lg-5">
        <section id="delivery-policy" class="card border-0 shadow-sm mb-4 policy-card">
            <div class="card-body">
                <h2 class="h6 fw-bold mb-3"><i class="bi bi-truck text-primary me-1"></i> Delivery Policy</h2>
                <ul class="small text-body-secondary mb-0 ps-3">
                    <li>We deliver to all 64 districts of Bangladesh.</li>
                    <li>Inside Dhaka Metro: standard delivery in 1 to 2 days for BDT <?= e(number_format($deliveryZones['Inside Dhaka']['fee'])) ?>.</li>
                    <li>Outside Dhaka: nationwide courier delivery in 2 to 5 days for BDT <?= e(number_format($deliveryZones['Outside Dhaka']['fee'])) ?>.</li>
                    <li>Delivery is free everywhere on orders of BDT <?= e($freeDeliveryFrom) ?> or more.</li>
                    <li>Our rider or courier calls you before arriving, so please keep your phone reachable.</li>
                    <li>Check the parcel in front of the rider and report any damage on the same day.</li>
                    <li>Orders placed after 8:00 PM are processed on the next day.</li>
                </ul>
            </div>
        </section>

        <section id="return-policy" class="card border-0 shadow-sm policy-card">
            <div class="card-body">
                <h2 class="h6 fw-bold mb-3"><i class="bi bi-arrow-counterclockwise text-primary me-1"></i> Return &amp; Refund Policy</h2>
                <ul class="small text-body-secondary mb-0 ps-3">
                    <li>Return unused items in their original packaging within 7 days of delivery.</li>
                    <li>Damaged, faulty or wrong items are replaced free of charge.</li>
                    <li>Refunds go back to your bKash or Nagad account within 5 to 7 working days.</li>
                    <li>To start a return, submit a complaint with the category Return &amp; Refund and your order number.</li>
                </ul>
            </div>
        </section>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
