<?php
require_once __DIR__ . '/complaint_helpers.php';
require_once __DIR__ . '/catalog_helpers.php';

$footerSupport = getSupportContact();
$footerZones = getDeliveryZones();
$footerCategories = isset($pdo) ? getShopCategories($pdo) : [];
?>
</main>

<footer class="site-footer mt-auto">
    <div class="container py-5">
        <div class="row g-4 g-xl-5">
            <div class="col-md-6 col-lg-3">
                <a href="index.php" class="footer-brand d-inline-flex mb-3" aria-label="Helia home">
                    <?= heliaLogo() ?>
                </a>
                <p class="footer-about">Helia is a smart online shopping hub for Bangladesh. Shop gadgets, sportswear, fashion, home essentials, books and personal care, pay the way you like and get your parcel delivered to any of the 64 districts.</p>
                <div class="footer-label">We accept</div>
                <div class="footer-pay" aria-label="Payment options">
                    <span><i class="bi bi-cash-coin"></i>Cash on Delivery</span>
                    <span><span class="pay-dot pay-bkash" aria-hidden="true"></span>bKash</span>
                    <span><span class="pay-dot pay-nagad" aria-hidden="true"></span>Nagad</span>
                    <span><i class="bi bi-credit-card"></i>Visa</span>
                </div>
            </div>

            <div class="col-6 col-md-3 col-lg-2">
                <h2 class="footer-heading">Shop by Category</h2>
                <ul class="list-unstyled footer-links mb-0">
                    <?php foreach ($footerCategories as $footerCategory): ?>
                        <li><a href="products.php?category=<?= (int) $footerCategory['id'] ?>"><?= e($footerCategory['name']) ?></a></li>
                    <?php endforeach; ?>
                    <li><a href="products.php">All Products</a></li>
                </ul>
            </div>

            <div class="col-6 col-md-3 col-lg-2">
                <h2 class="footer-heading">Quick Links</h2>
                <ul class="list-unstyled footer-links mb-0">
                    <li><a href="index.php">Home</a></li>
                    <li><a href="products.php?bestseller=1">Bestsellers</a></li>
                    <li><a href="products.php?sort=newest">New Arrivals</a></li>
                    <li><a href="products.php?exclusive=1">Exclusive Collection</a></li>
                    <li><a href="my_orders.php">My Orders</a></li>
                    <li><a href="order_tracking.php">Track Order</a></li>
                </ul>
            </div>

            <div class="col-sm-6 col-lg-2">
                <h2 class="footer-heading">Customer Service</h2>
                <ul class="list-unstyled footer-links mb-0">
                    <li><a href="complaints.php#complaint-form">Submit a Complaint</a></li>
                    <li><a href="complaints.php#delivery-policy">Delivery Policy</a></li>
                    <li><a href="complaints.php#return-policy">Return &amp; Refund Policy</a></li>
                    <li><a href="complaints.php#faq">FAQ &amp; Help</a></li>
                    <li><a href="product_reviews.php">Customer Reviews</a></li>
                </ul>
            </div>

            <div class="col-sm-6 col-lg-3">
                <h2 class="footer-heading">Store &amp; Contact</h2>
                <ul class="list-unstyled footer-contact mb-3">
                    <li>
                        <span class="footer-contact-icon"><i class="bi bi-envelope"></i></span>
                        <div>
                            <span class="footer-contact-label">Support Email</span>
                            <a href="mailto:<?= e($footerSupport['email']) ?>" class="footer-contact-value"><?= e($footerSupport['email']) ?></a>
                        </div>
                    </li>
                    <li>
                        <span class="footer-contact-icon"><i class="bi bi-telephone"></i></span>
                        <div>
                            <span class="footer-contact-label">Helpline</span>
                            <a href="tel:<?= e($footerSupport['helpline_link']) ?>" class="footer-contact-value"><?= e($footerSupport['helpline']) ?></a>
                        </div>
                    </li>
                    <li>
                        <span class="footer-contact-icon"><i class="bi bi-clock"></i></span>
                        <div>
                            <span class="footer-contact-label">Support Hours</span>
                            <span class="footer-contact-value"><?= e($footerSupport['hours']) ?></span>
                        </div>
                    </li>
                </ul>
                <div class="footer-label">Nationwide delivery</div>
                <div class="footer-areas">
                    <span class="footer-area"><i class="bi bi-geo-alt-fill"></i><?= e($footerSupport['coverage']) ?></span>
                    <?php foreach ($footerZones as $footerZone): ?>
                        <span class="footer-area" title="<?= e($footerZone['note']) ?>"><i class="bi <?= e($footerZone['icon']) ?>"></i><?= e($footerZone['short']) ?> &middot; <?= e($footerZone['days']) ?></span>
                    <?php endforeach; ?>
                    <span class="footer-area footer-area-free"><i class="bi bi-gift"></i>Free over BDT <?= e(number_format(getFreeDeliveryThreshold())) ?></span>
                </div>
            </div>
        </div>
    </div>
    <div class="footer-bottom">
        <div class="container py-3 text-center">
            &copy; <?= date('Y') ?> Helia. All rights reserved.
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/main.js?v=5"></script>
</body>
</html>
