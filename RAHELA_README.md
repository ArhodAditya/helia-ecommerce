# Rahela: Order Management & Reviews
## Viva Guide for My Orders, Order Details, Order Tracking and Reviews

Read `TEAM_PROJECT_GUIDE.md` first for the big picture. This guide covers only my part.

---

## 1. My Role in Simple Words

*You can say this directly to the instructor:*

> "I built the after-purchase part of Helia, meaning everything a customer needs once an order is placed. **My Orders** lists all of a customer's orders. **Order Details** shows every product inside one order with its serial number, the discount, the delivery fee and the delivery area (Inside Dhaka Metro or Outside Dhaka, because Helia delivers to all 64 districts), plus a **Rate & review** link for each product. **Track Order** shows a four-step timeline from Pending to Confirmed, Shipped and Delivered, or a red notice if the order was cancelled. I also built **verified-purchase reviews**: only a logged-in customer who has an order with that product (not cancelled) can give 1 to 5 stars and write a comment, and only once per product. The same rule protects the review form on the product page and is checked again on the server. Finally, the admin **Reviews** page lets the shop owner search, filter and delete reviews and see which ones come from verified buyers."

---

## 2. Exact Files I Worked On

| File | What it does, in plain English |
|---|---|
| `my_orders.php` | Shows the logged-in customer's orders, newest first: a table on big screens, cards on phones. Shipped and delivered orders show their tracking code under the order number. |
| `order_details.php` | Shows one order in full: each product with its serial number, colour, quantity, price, the discount, the delivery fee (or FREE), the delivery address, delivery area, tracking code and payment method, a **Rate & review** link per product and a "Need help with this order?" link to the Support page. Only the owner can open it. |
| `order_tracking.php` | Anyone can type an order number or a courier tracking code (like `HL-TRK-20261`) and see where the order is on a 4-step timeline. A cancelled order shows a red notice instead. |
| `product_reviews.php` | Shows all reviews (or one product's reviews) with the average stars and a 5-to-1 star breakdown. Verified buyers get the form to write a new review, and everyone else gets an alert card that explains why. |
| `includes/review_helpers.php` | My shared review rules: has this customer bought the product, have they already reviewed it, which products can they still review, save a verified review, and draw the alert card and the **Verified Purchase** badge. Eshita's product page uses it too. |
| `admin/reviews.php` | The admin's review page: total and average, search, rating filter, delete, and a **Verified Buyer** or **Legacy Review** badge on each review. |

---

## 3. Features I Built

**For customers**
- A list of my own orders with order number, tracking code (once shipped), date, coupon, total and a coloured status badge (red for **Cancelled**).
- **View Details** and **Track Order** buttons on every order.
- A phone-friendly layout: the table becomes cards on small screens.
- An order details page with product photos (or a "No Photo" frame), serial numbers (`S/N HL-HOME-1015`), chosen colours, quantities, unit prices and subtotals.
- A **Rate & review** link under each product (hidden when the order is cancelled) that jumps to the review form on the product page.
- Items Total, Coupon Applied, Discount, Delivery (the fee, or a green **FREE**) and Grand Total in the summary.
- Delivery & Payment details: phone, shipping address, delivery area (like "Outside Dhaka (Nationwide)"), tracking code (or "Given when the order ships") and payment method.
- A "Need help with this order?" card that opens the Support page with the order number already filled in.
- Track any order by its number (with or without the `#`) or by its courier tracking code, like `HL-TRK-20261`, in capital or small letters.
- A 4-step timeline with icons, a green progress line and "Completed / Current stage / Upcoming" labels. A cancelled order shows a red "Order cancelled" notice with a link to support instead.
- The tracking code under the status sentence (or "Your tracking code appears here when the order ships."), and a tracking summary: customer, order date, number of items, coupon and total.

**Reviews (verified buyers only)**
- A product filter dropdown that reloads the page by itself when you pick a product.
- The average rating with full and half stars, plus "Based on N review(s)".
- A star breakdown with 5 progress bars (5 stars down to 1 star).
- A review form only for verified buyers. Its product list only shows products the customer bought and has not reviewed yet. The name is not typed: the page shows "Posting as Nusrat Jahan" and saves the name from the `users` table.
- For everyone else, a friendly alert card: guests get **Sign In to Review**, customers who have not bought the item get **Buy this item**, and customers who already reviewed it get a thank-you note.
- Newest reviews first, each with an avatar letter, stars, date, a product badge and a **Verified Purchase** badge.

**For the admin**
- Total Reviews and Average Rating cards.
- Search by product name, customer name or comment text, and filter by star rating.
- A **Verified Buyer** badge (green) or **Legacy Review** badge (grey, for an old review with no linked customer) on every review.
- Delete any review after a confirm box.

---

## 4. How My Code Works (Step-by-Step)

### 4.1 `my_orders.php`: the customer's order history

**Step 1: Only logged-in customers.** The first line is:

```php
require_once 'includes/user_auth.php';
```

That is Jasi's guard file. If `$_SESSION['user_id']` is missing, it sends the visitor to `login.php`.

**Step 2: Get only this customer's orders.**

```php
$stmt = $pdo->prepare('
    SELECT id, total_amount, coupon_code, status, tracking_code, created_at
    FROM orders
    WHERE user_id = ?
    ORDER BY created_at DESC, id DESC
');
$stmt->execute([$userId]);
$orders = $stmt->fetchAll();
```

- `WHERE user_id = ?` is the key part. The id comes from the session, not from the address bar, so nobody can ask for another customer's list.
- `ORDER BY created_at DESC` shows the newest orders first. `id DESC` decides between two orders with the same time.

**Step 3: Colour the status badge.** One small array maps each status to a Bootstrap colour:

```php
$statusColors = [
    'Pending' => 'warning',
    'Confirmed' => 'info',
    'Shipped' => 'primary',
    'Delivered' => 'success',
    'Cancelled' => 'danger',
];
```

The badge is printed as `text-bg-<?= $statusColors[$order['status']] ?? 'secondary' ?>`: yellow for Pending, light blue for Confirmed, indigo for Shipped, green for Delivered and red for Cancelled. Order Details and Track Order use the same colours. `?? 'secondary'` gives grey if an unknown status ever appears.

**Step 4: Two layouts for two screen sizes.**
- `<div class="... d-none d-md-block">` holds the **table**. It is hidden on phones and shown from 768 pixels wide.
- `<div class="d-md-none">` holds the **cards**. They are shown on phones and hidden from 768 pixels.
- In both layouts a shipped or delivered order shows its tracking code (like `HL-TRK-20261`) in small monospace letters, printed with `e()`. Pending and Confirmed orders have no code yet, so nothing extra is shown.

**Step 5: Empty state.** With no orders, it shows Shoka's `renderEmptyState('No orders yet', ...)` with a **Start Shopping** button.

**Try it:** log in as `farhana.akter@gmail.com`. You will see order **#21 (Pending)** and order **#9 (Delivered)**. The all-in-one demo account `showcase@helia.com` shows three badges at once: **#25 (Confirmed)**, **#24 (Shipped)** and **#23 (Delivered)**, with the codes `HL-TRK-20261` and `HL-TRK-39507` under #24 and #23.

### 4.2 `order_details.php`: one order in full

**Step 1: Check the order number and the owner.**

```php
$userId = $_SESSION['user_id'];
$orderId = readInputText($_GET, 'id');
```

```php
if (ctype_digit($orderId)) {
    $stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ?');
    $stmt->execute([$orderId, $userId]);
    $order = $stmt->fetch();
}
```

- `readInputText()` (the shared helper in `config/db.php`) makes sure the id is plain text. A strange link like `order_details.php?id[]=9` sends an array instead, which is treated as empty, so the page shows "Order not found" instead of a PHP warning.
- `ctype_digit()` makes sure the id contains only digits (like `9`, not `9abc`).
- `AND user_id = ?` means the order must belong to the logged-in customer. If Farhana changes the address to `order_details.php?id=1` (Tanvir's order), the query finds nothing and the page shows "Order not found".

**Step 2: Get the products inside the order.** Orders and products are linked through `order_items`:

```php
$stmt = $pdo->prepare('
    SELECT order_items.product_id, order_items.quantity, order_items.price, order_items.color,
           products.name, products.image, products.serial_number
    FROM order_items
    LEFT JOIN products ON products.id = order_items.product_id
    WHERE order_items.order_id = ?
    ORDER BY order_items.id
');
```

- A **JOIN** joins two tables wherever the ids match. Here `order_items.product_id` matches `products.id`, which gives each item its product name, photo and serial number.
- It is a **LEFT JOIN**, so the item still shows even if the admin deleted that product later. Then `products.name` is empty and the page prints "Product no longer available".
- The price comes from `order_items.price` (the price at the moment of buying), not today's product price.

**Step 3: Work out the totals.** The `orders` table stores the final `total_amount` and the `shipping_fee`, but not the discount, so the discount is calculated:

```php
foreach ($items as $item) {
    $itemsTotal += $item['quantity'] * $item['price'];
}
```

```php
$shippingFee = $order ? (float) ($order['shipping_fee'] ?? 0) : 0;
$discount = $order ? round($itemsTotal + $shippingFee - $order['total_amount'], 2) : 0;
$deliveryLabel = $order && !empty($order['delivery_zone']) ? getDeliveryZoneLabel($order['delivery_zone']) : '';
```

- Rafat's checkout saves `total_amount` = items total − discount + delivery fee. Turning that around gives **discount = items total + delivery fee − `total_amount`**.
- `round(..., 2)` keeps the answer to 2 decimal places (paisa).
- `getDeliveryZoneLabel()` comes from Rafat's `includes/delivery_helpers.php`. It turns the stored value `Outside Dhaka` into "Outside Dhaka (Nationwide)", and `Inside Dhaka` into "Inside Dhaka Metro".

**Real example, order #9 (Farhana Akter, Chattogram):**
2 x Premium Cotton Panjabi (2,450) = 4,900, plus 1 Genuine Leather Wallet = 1,250. Items Total = **6,150**.
Coupon **BANGLADESH12** (12%) gave 738 off, and delivery was free because 6,150 is over BDT 2,000, so `total_amount` = **5,412.00**. The page shows "Discount - BDT 738.00", "Delivery FREE" and the delivery area "Outside Dhaka (Nationwide)": 6,150 + 0 − 5,412 = 738.

**A new order with a delivery fee:** one Electric Kettle (1,790) with `HELIA10`, sent Outside Dhaka, is saved with `total_amount` = 1,731.00 and `shipping_fee` = 120.00. Order Details then works out 1,790 + 120 − 1,731 = **179**, which is exactly the 10% discount.

**Step 4: Show everything.**
- The products table has a small photo from Eshita's `renderProductImage($item['image'] ?? '', $item['name'] ?? '', 'product-thumb', 'sm')`, the name, the serial number (`S/N HL-FASH-1017`), the colour dot with its hex code, quantity, unit price and subtotal.
- Under each product there is a **Rate & review** link to `product_details.php?id=…#write-review`. It only appears when the product still exists and the order is not cancelled, because only then can the customer review it:

```php
<?php if (!empty($item['product_id']) && !empty($item['name']) && $order['status'] !== 'Cancelled'): ?>
```
- The **Order Summary** card shows Customer, Items Total, Coupon Applied, Discount (only if more than 0), Delivery (`BDT 120.00`, or a green **FREE** when the fee is 0) and Grand Total.
- The **Delivery & Payment** card shows phone, shipping address (`nl2br(e(...))` keeps line breaks safely), the **Delivery Area** with a truck icon, the **Tracking Code** (or "Given when the order ships", and "Not shipped" for a cancelled order) and payment method. If the payment method is empty, it shows "Cash on Delivery".
- A **Track Order** button links to `order_tracking.php?id=…`.
- A **Need help with this order?** card links to `complaints.php?order=…#complaint-form`, so Jasi's Support page opens with this order number already filled in.

### 4.3 `order_tracking.php`: the 4-step timeline

**Step 1: The steps are one array, in order.**

```php
$steps = [
    'Pending' => ['bi-hourglass-split', 'Order placed and waiting for confirmation.'],
    'Confirmed' => ['bi-check2-circle', 'Your order has been confirmed by Helia.'],
    'Shipped' => ['bi-truck', 'Your order is on the way.'],
    'Delivered' => ['bi-house-check', 'Your order has been delivered.'],
];
```

Each step has an icon and a sentence. The sentence for the current status appears under the order number.

**Step 2: Read the search and find the order.** The search box is a GET form with the field `id`. It accepts an order number or a courier tracking code.

```php
$search = trim(readInputText($_GET, 'id'));
```

```php
if ($search !== '') {
    $lookup = strtoupper(ltrim($search, '#'));

    if (isValidTrackingCode($lookup)) {
        $stmt = $pdo->prepare('SELECT * FROM orders WHERE tracking_code = ?');
        $stmt->execute([$lookup]);
        $order = $stmt->fetch();
        $missingMessage = 'No order found with tracking code ' . $lookup . '.';
    } elseif (ctype_digit($lookup)) {
        $stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
        $stmt->execute([$lookup]);
        $order = $stmt->fetch();
        $missingMessage = 'No order found with ID #' . $lookup . '.';
    } else {
        $missingMessage = 'Please enter a valid order number or tracking code.';
    }

    if ($order) {
        $stmt = $pdo->prepare('SELECT COALESCE(SUM(quantity), 0) FROM order_items WHERE order_id = ?');
        $stmt->execute([$order['id']]);
        $itemCount = $stmt->fetchColumn();
    } else {
        $error = $missingMessage;
    }
}
```

- `readInputText()` turns a strange link like `order_tracking.php?id[]=21` into an empty search instead of a PHP error, and `trim()` removes spaces typed around it.
- `ltrim($search, '#')` removes a `#` at the start, so both `21` and `#21` work, and `strtoupper()` makes `hl-trk-20261` the same as `HL-TRK-20261`.
- `isValidTrackingCode()` comes from Rafat's `includes/delivery_helpers.php`. It accepts `HL-TRK-` followed by 5 or more digits.
- A tracking code is looked up in `orders.tracking_code`, and a search with only digits is looked up as an order number. Both use a prepared statement.
- Anything else gets "Please enter a valid order number or tracking code.", an unknown code gets "No order found with tracking code HL-TRK-99999." and an unknown number gets "No order found with ID #99."
- When the order is found, `COALESCE(SUM(quantity), 0)` counts the pieces in it (0 instead of empty if it has no items).

**Step 3: Find the current step and the progress line.**

```php
$stepNames = array_keys($steps);
$currentStep = $order ? array_search($order['status'], $stepNames) : 0;

if ($currentStep === false) {
    $currentStep = 0;
}

$progress = $currentStep / (count($stepNames) - 1) * 100;
```

- `array_keys($steps)` gives `['Pending', 'Confirmed', 'Shipped', 'Delivered']`.
- `array_search()` finds the position of the status in that list (counting from 0).
- The progress line is position ÷ 3 × 100:

| Status | Position | Green line width |
|---|---|---|
| Pending | 0 | 0% |
| Confirmed | 1 | 33.3% |
| Shipped | 2 | 66.7% |
| Delivered | 3 | 100% |

**Step 4: Colour each circle.**

```php
if ($index < $currentStep || ($index === $currentStep && $stepName === 'Delivered')) {
    $stepClass = 'done';
    $icon = 'bi-check-lg';
} elseif ($index === $currentStep) {
    $stepClass = 'current';
}
```

- Steps **before** the current one are `done`: a green circle with a tick.
- The **current** step is `current`: an indigo circle with a soft ring.
- If the order is **Delivered**, the last step is also drawn as done, because the journey is finished.
- Later steps have no class: a grey outline.
- On screens from 576 pixels wide, a small label under each circle says **Completed**, **Current stage** or **Upcoming**.

The look comes from Shoka's CSS in `assets/css/style.css` (`.tracker`, `.tracker-line`, `.tracker-step.done`, `.tracker-step.current`). The line sits behind the circles from `left: 12.5%` to `right: 12.5%`, which is the centre of the first circle to the centre of the last one, because each of the 4 steps takes 25% of the width.

**Step 5: Cancelled orders.** A cancelled order has no place on the 4-step journey, so the page checks for it first:

```php
$isCancelled = $order && $order['status'] === 'Cancelled';
```

- The sentence under the order number becomes "This order has been cancelled and will not be delivered."
- A red Bootstrap alert (`alert alert-danger`) with the title **Order cancelled** replaces the timeline. It says that online payments go back to the customer's bKash or Nagad account within 5 to 7 working days, and links to `complaints.php?order=…#complaint-form` to contact support.
- The status badge turns red (`'Cancelled' => 'danger'`).

**Step 6: Tracking code, summary and privacy.** Under the status sentence the page prints "Tracking code HL-TRK-20261" (through `e()`) when the order has one. A Pending or Confirmed order shows "Your tracking code appears here when the order ships." instead, and a cancelled order without a code shows neither. A summary card shows Customer, Order Date, Items, Coupon and Total. The **View Full Details** button only appears when `$_SESSION['user_id'] == $order['user_id']`, meaning the logged-in owner is looking.

**Try it with the seed data:** #21 = Pending, #19 = Confirmed, #17 = Shipped, #1 = Delivered, and #24 (the demo account's 2-item parcel) = Shipped. Typing `HL-TRK-20261` finds #24, and `HL-TRK-48213` finds #1. No seeded order is cancelled, so to see the red notice, change an order to **Cancelled** in the admin Orders page first.

### 4.4 `product_reviews.php`: reading and writing reviews

**Step 1: Load the product list and the optional filter.**
- `SELECT id, name, price, image FROM products ORDER BY name` fills both dropdowns.
- `product_reviews.php?product_id=23` shows only that product's reviews. The id is read with `readInputText($_GET, 'product_id')`, so an array in the link is ignored, and it is only accepted if it is really in the product list; otherwise the page shows all products. The review form's `product_id`, `rating` and `comment` are read the same way with `readInputText($_POST, ...)`, and so is the review form on the product page.
- The filter dropdown has `onchange="this.form.submit()"`, so picking a product reloads the page straight away.

**Step 2: Decide what the visitor sees.**

```php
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
```

| `$gateState` | Who it is | What the page shows |
|---|---|---|
| `guest` | Not logged in | An alert card, "Reviews are open to verified buyers only", with **Sign In to Review**. The link is `login.php?redirect=…`, so Jasi's login page brings them straight back. |
| `not_purchased` | Logged in, but has not bought the chosen product (or only in a cancelled order) | "You are not eligible to review this item", with **Buy this item** and **View my orders** |
| `reviewed` | Already reviewed the chosen product | "Thanks, you have already reviewed this item" |
| `nothing_to_review` | Logged in, but there is nothing left to review (no orders yet, or every bought product already has their review) | "Nothing waiting for your review", with **Start Shopping** |
| empty `''` | A verified buyer with something to review | The review form |

The alert card is drawn by `renderReviewGate()` from my `includes/review_helpers.php` (section 4.5).

**Step 3: The review form (POST).** There is no name box any more. The page shows "Posting as **Nusrat Jahan**" with a **Verified Buyer** badge, and the name is read from the `users` table when saving. The product dropdown only lists `getReviewableProducts()`: products this customer bought and has not reviewed yet.

| Field | Rule | Error message |
|---|---|---|
| `product_id` | Must be a real product id | "Please choose a product you have bought." |
| `rating` | Must be exactly `'1'` to `'5'`: `in_array((string) $rating, ['1', '2', '3', '4', '5'], true)` | "Please choose a rating from 1 to 5 stars." |
| `comment` | Required, at most 1000 characters | "Please write a short comment." or "Comment must be 1000 characters or less." |

The rating dropdown uses friendly labels from `getReviewRatingLabels()`: 5 Excellent, 4 Very Good, 3 Good, 2 Fair, 1 Poor. The `true` in `in_array(..., true)` means strict checking, so only those exact text values are accepted.

**Step 4: Save through the shared rule, then redirect.**

```php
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
```

- `submitVerifiedReview()` checks the purchase **again on the server** before anything else. Hiding the dropdown is only for comfort: if someone edits the HTML and sends a product they never bought, the answer is still "You are not eligible to review this item. Only verified buyers of this item can post reviews." and nothing is saved.
- Redirecting after saving (the Post/Redirect/Get pattern) means that refreshing the page does not post the same review twice.
- The database still protects the rating with `CHECK (rating between 1 and 5)`, and the UNIQUE key on (`product_id`, `user_id`) blocks a second review by the same customer.

**Who can write a review?** Only a logged-in customer who has an order with that product that is **not cancelled**, and only once per product. A **Pending** order already counts, so a customer can review as soon as they have ordered. If the admin later cancels that order (and it was their only order with the product), the form closes again.

**Step 5: Average and star breakdown.**

```php
$stmt = $pdo->prepare('SELECT COUNT(*) AS total, COALESCE(AVG(rating), 0) AS average FROM reviews' . $where);
```

```php
$stmt = $pdo->prepare('SELECT rating, COUNT(*) AS total FROM reviews' . $where . ' GROUP BY rating');
$breakdown = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
```

- `$where` is either empty (all products) or the fixed text `' WHERE reviews.product_id = ?'`, with the id sent safely in `$params`.
- `AVG()` gives the average and `COALESCE(..., 0)` makes it 0 when there are no reviews.
- `GROUP BY rating` counts how many 5-star, 4-star ... reviews there are. The `$breakdown` array starts every star level at 0, so empty levels still show a bar.
- Each bar's width = count ÷ total × 100.
- The average is shown with `round($stats['average'], 1)`.

**Seed result for all products:** 26 reviews, average **4.5**, with 15 five-star, 9 four-star and 2 three-star.
**For one product:** the Jamdani-Inspired Half-Silk Saree has one 5-star and one 3-star review, so its average is **4.0**.

**Step 6: Show the reviews.**

```php
SELECT reviews.*, products.name AS product_name
FROM reviews
JOIN products ON products.id = reviews.product_id
```

Newest first (`ORDER BY reviews.created_at DESC, reviews.id DESC`). Each review shows an avatar with the first letter of the name, the stars, a **Verified Purchase** badge (from `renderVerifiedBadge()`, only when the review has a `user_id`), the date (`date('d M Y', ...)`) and the comment. When "All Products" is chosen, a small badge shows which product the review is about and links to that product's reviews.

**Step 7: Drawing full and half stars.** The page uses the shop's shared `renderStars()` from Eshita's `includes/product_helpers.php`. It replaced my old copy, `showStars()`, so there is one star function for the whole site:

```php
for ($i = 1; $i <= 5; $i++) {
    if ($rating >= $i) {
        $html .= '<i class="bi bi-star-fill"></i>';
    } elseif ($rating >= $i - 0.5) {
        $html .= '<i class="bi bi-star-half"></i>';
    } else {
        $html .= '<i class="bi bi-star"></i>';
    }
}
```

For an average of 4.5: stars 1 to 4 are full, star 5 is half (because 4.5 ≥ 5 − 0.5).

### 4.5 `includes/review_helpers.php`: the verified-purchase rule

All the review rules live in this one file, so the reviews page and the product page always follow exactly the same rule.

**Has this customer bought the product?**

```php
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
```

- `JOIN order_items` connects each order to the products inside it.
- `orders.user_id = ?` means it must be **this** customer's order, and `orders.status <> 'Cancelled'` means a cancelled order does not count.
- If the count is more than 0, the customer is a verified buyer of that product.

**The 4 possible answers.** `getReviewEligibility($pdo, $productId)` returns one word:

| Answer | Meaning |
|---|---|
| `guest` | Nobody is logged in (`$_SESSION['user_id']` is empty) |
| `not_purchased` | `hasPurchasedProduct()` found no order that is not cancelled |
| `reviewed` | `hasReviewedProduct()` found a review by this `user_id` for this product |
| `eligible` | Logged in, bought it, and has not reviewed it yet |

**Which products can I still review?** `getReviewableProducts()` lists the products in the customer's orders that are not cancelled, leaving out any product that already has their review (`NOT EXISTS (SELECT 1 FROM reviews WHERE reviews.product_id = products.id AND reviews.user_id = ?)`). This fills the product dropdown on my reviews page.

**Saving a review.** `submitVerifiedReview($pdo, $productId, $rating, $comment)` returns a list of error messages (empty means success):

1. It runs `getReviewEligibility()` again. Anything other than `eligible` stops it with the matching message.
2. It checks the rating (`'1'` to `'5'`) and the comment (1 to 1000 characters).
3. It reads the customer's real name: `SELECT name FROM users WHERE id = ?`.
4. It saves the review with the link to the customer:

```php
$stmt = $pdo->prepare('INSERT INTO reviews (product_id, user_id, user_name, rating, comment) VALUES (?, ?, ?, ?, ?)');
$stmt->execute([(int) $productId, (int) $_SESSION['user_id'], $userName, (int) $rating, $comment]);
```

5. If the same customer sends two reviews at the same moment, the database's UNIQUE key refuses the second one with error **1062**, and the function turns that into the friendly "You have already reviewed this item."

**Drawing.** `renderReviewGate($state, $product, $returnTo)` builds the alert card for each state, with every text passed through `e()`. The Sign In link is `login.php?redirect=` + `rawurlencode($returnTo)`, so the customer comes back to the same product after logging in. `renderVerifiedBadge($review)` returns the green **Verified Purchase** badge only when the review has a `user_id`.

**The product page uses it too.** Eshita's `product_details.php` has a review card (`#write-review`). It posts `action=review` to itself and calls the same `submitVerifiedReview()`, then shows the form, or the alert card from `renderReviewGate()`. So both review forms follow one rule.

**Try it with the seed data:**
- Log in as `nusrat.jahan@gmail.com` and open the Cricket Bat (`product_details.php?id=24`): she never bought it, so she sees "You are not eligible to review this item".
- Open the Electric Kettle (`id=15`): she bought it in order #15, so the form is open.
- Post a review, open the kettle again, and you get "Thanks, you have already reviewed this item".
- The all-in-one demo account `showcase@helia.com` has all three states in one login: the Trimmer (`id=14`) is already reviewed, the Frying Pan (`id=9`) has the form open for a live review, and the Electric Kettle (`id=15`) shows "You are not eligible to review this item".

### 4.6 `admin/reviews.php`: moderating reviews

**Step 1: Admin only.** It starts with `require_once 'auth_check.php';` (Aditya's admin guard).

**Step 2: Delete a review (POST field `delete_id`).**

```php
$stmt = $pdo->prepare('DELETE FROM reviews WHERE id = ?');
$stmt->execute([(int) readInputText($_POST, 'delete_id')]);

if ($stmt->rowCount() > 0) {
    $_SESSION['message'] = 'Review deleted successfully.';
```

- A JavaScript box `confirm('Delete this review?')` asks first.
- `(int) readInputText(...)` turns anything that is not a number, including an array sent by a hand-made request, into 0, which matches no review.
- `rowCount()` tells us how many rows were really deleted. If it is 0, the message is "Review not found."

**Step 3: Search and filter (GET fields `search` and `rating`).**

```php
$search = trim(readInputText($_GET, 'search'));
$ratingFilter = readInputText($_GET, 'rating');

if ($search !== '') {
    $sql .= ' AND (products.name LIKE ? OR reviews.user_name LIKE ? OR reviews.comment LIKE ?)';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}
```

- `LIKE '%word%'` finds the word anywhere in the text. The same search word is sent 3 times because there are 3 `?` blanks.
- The rating filter is only used if it is exactly `'1'` to `'5'`.

**Step 4: Show it.** There are two cards (**Total Reviews** and **Average Rating**, like "4.5 / 5"). The table has these columns: Product (small photo plus name), Customer, Rating (stars, plus hidden text such as "5 out of 5" for screen readers), Comment, Date and Action. Under each customer name there is a green **Verified Buyer** badge when `reviews.user_id` is set, or a grey **Legacy Review** badge for an old review that is not linked to a customer (for example, one kept after the customer's account was deleted, because of `ON DELETE SET NULL`). All 26 seeded reviews are verified. The photo uses `renderProductImage(..., 'product-thumb', 'sm', '../')`. The `'../'` is needed because admin pages are one folder deeper.

Moderation here means **deleting** reviews. There is no "approve" or "hide" step.

---

## 5. Tools & Technologies I Used

**PHP**
- Prepared statements: `prepare()`, `execute()`, `fetch()`, `fetchAll()`, `fetchColumn()`, `rowCount()`
- Checking input: `readInputText()` (the shared helper in `config/db.php`), `ctype_digit()`, `ltrim()`, `trim()`, `mb_strlen()`, `in_array(..., true)`, `array_column()`, `array_map('strval', ...)`
- Money: `round(..., 2)` for the discount, and Rafat's `getDeliveryZoneLabel()` for the delivery area
- Reusable rules: my own functions in `includes/review_helpers.php`, which return simple answers (`true`/`false`, a state word or a list of errors)
- Errors: `try` / `catch (PDOException $exception)` with `errorInfo[1] === 1062` for a duplicate review
- Links: `rawurlencode()` for the `login.php?redirect=` link
- Timeline logic: `array_keys()`, `array_search()`, simple maths for the progress percentage
- Output: `e()` for safe text, `nl2br()` for line breaks, `date('d M Y, h:i A', strtotime(...))`, `number_format()`, `round()`, `mb_strtoupper(mb_substr(...))` for avatar letters
- Sessions: `$_SESSION['user_id']` for ownership checks, `$_SESSION['message']` for flash messages, `header('Location: ...')` redirects

**MySQL**
- `WHERE id = ? AND user_id = ?` (ownership)
- `LEFT JOIN` (order items to products) and `JOIN` (reviews to products, orders to order items)
- `SUM`, `COUNT`, `AVG`, `COALESCE`, `GROUP BY rating`, `ORDER BY ... DESC`, `LIKE`, `DELETE`, `<>` (not equal), `SELECT DISTINCT`, `NOT EXISTS`
- The `CHECK (rating between 1 and 5)` rule, the UNIQUE key on `reviews` (`product_id`, `user_id`), the foreign key `reviews.user_id` and the `ENUM` for order status (now with `Cancelled`)

**Bootstrap 5.3.3**
- Tables (`table-hover`, `table-responsive`), cards, `text-bg-warning / info / primary / success` badges
- `progress` bars for the timeline and the star breakdown
- Show/hide helpers: `d-none d-md-block` and `d-md-none`
- `input-group` (the `#` in front of the order box), `form-select`, `visually-hidden` labels for screen readers

**Icons:** `bi-hourglass-split`, `bi-check2-circle`, `bi-truck`, `bi-house-check`, `bi-check-lg`, `bi-star-fill`, `bi-star-half`, `bi-star`, `bi-patch-check-fill` (verified), `bi-shield-lock`, `bi-bag-x`, `bi-x-octagon` (cancelled)

**CSS (in Shoka's `assets/css/style.css`):** `.review-gate` for the alert card, `.verified-badge` for the green badge and `.review-form-card` for the review form box. They use the theme colours, so they look right in Light and Dark mode.

**JavaScript:** `onchange="this.form.submit()"` for the product filter, and `confirm()` before deleting.

---

## 6. How My Part Connects with My Teammates' Work

| Teammate | How we connect |
|---|---|
| **Rafat** (Cart & Checkout) | His `payment.php` creates the rows in `orders` (including `delivery_zone` and `shipping_fee`) and `order_items` that all my pages read, and those same rows are what make a customer a **verified buyer**: the moment an order is placed, its products can be reviewed. Order Details uses his `getDeliveryZoneLabel()` from `includes/delivery_helpers.php`, and Track Order uses `isValidTrackingCode()` from the same file. His confirmation page has a **Track Order** button that opens my `order_tracking.php?id=…`. |
| **Aditya** (Admin) | When he changes a status in `admin/orders.php`, my badges and timeline change, and when he first marks an order Shipped, the tracking code he gives it appears on all three of my order pages. If he sets **Cancelled**, my tracking page shows the red notice and my `hasPurchasedProduct()` stops counting that order. My `admin/reviews.php` uses his `auth_check.php`, admin header and admin footer. |
| **Jasi** (Login, Profile & Support) | My Orders and Order Details start with her `includes/user_auth.php` and use `$_SESSION['user_id']` to show only the right orders. My **Sign In to Review** button uses her `login.php?redirect=…`, so customers come back to the product after logging in. My "Need help with this order?" and cancelled-order links open her `complaints.php` with the order number filled in. |
| **Eshita** (Products) | Her `product_details.php` shows the average rating and the latest 5 reviews from my `reviews` table, and its review card uses my `getReviewEligibility()`, `submitVerifiedReview()`, `renderReviewGate()` and `renderVerifiedBadge()`. My **Rate & review** links open her page at `#write-review`. I use her `renderProductImage()` for product photos and her `renderStars()` for stars. |
| **Shoka** (UI & Shared Parts) | Her `account_sidebar.php` appears on My Orders (and highlights "My Orders" while viewing Order Details). Her CSS styles my timeline, stars and avatars, her `renderEmptyState()` shows my empty messages, and her header shows my flash messages and the **Track Order** and **Reviews** menu links. |

---

## 7. 15 Viva Questions & Simple Answers for My Module

**1. How does My Orders show only my own orders?**
The page first runs Jasi's `user_auth.php`, so you must be logged in. Then the SQL uses `WHERE user_id = ?` with the id from `$_SESSION['user_id']`. The id comes from the server session, not from the URL, so nobody can ask for someone else's list.

**2. What if someone changes `order_details.php?id=9` to another customer's order number?**
The query is `SELECT * FROM orders WHERE id = ? AND user_id = ?`. Another customer's order does not match your `user_id`, so nothing is found and the page shows "Order not found". The id is also checked with `ctype_digit()` first.

**3. How does Order Details get product names and photos?**
With a `LEFT JOIN` from `order_items` to `products` on `products.id = order_items.product_id`. We use LEFT JOIN so the item still appears even if the product was deleted later. Then it says "Product no longer available".

**4. The `orders` table does not store the discount. How do you show it?**
I add up `quantity * price` for every item to get the Items Total, add the saved `shipping_fee`, then subtract the saved `total_amount`, because the total was saved as items − discount + delivery. For order #9, 6,150 + 0 − 5,412 = 738, which is the BANGLADESH12 discount. For a kettle order sent Outside Dhaka with HELIA10, 1,790 + 120 − 1,731 = 179.

**5. How does the tracking timeline know which steps to colour?**
The four statuses are kept in order in the `$steps` array. `array_search()` finds the position of the current status (0 to 3). Earlier steps get the `done` class (green tick), the current one gets `current` (indigo ring), and Delivered counts as done. The green line width is position ÷ 3 × 100.

**6. Can a guest use Track Order? What can they see?**
Yes. Anyone can type an order number or a tracking code and see the status, timeline, tracking code, customer name, date, item count, coupon and total. Only the logged-in owner sees the **View Full Details** button. To protect privacy better, a future version could accept only the tracking code, or also ask for the phone number used on the order.

**7. Who can write a review? Is it only for people who bought the product?**
Yes, only verified buyers. `hasPurchasedProduct()` looks in `orders` joined with `order_items` for an order by this `user_id` that contains the product and is not cancelled. Guests see **Sign In to Review**, customers who did not buy it see **Buy this item**, and each customer can review a product only once. The customer's name comes from the `users` table, so nobody can post under a made-up name.

**8. How do you calculate the average rating and the star bars?**
SQL does it: `COALESCE(AVG(rating), 0)` for the average and `COUNT(*) ... GROUP BY rating` for how many reviews each star level has. Each bar's width is that count divided by the total, times 100. For all products, that gives an average of 4.5 from 26 reviews.

**9. How do you show half stars?**
The shared `renderStars()` loops from 1 to 5. If the rating reaches that number it draws a full star. If it is at least half a star below, it draws `bi-star-half`. Otherwise it draws an empty star. So 4.5 shows four full stars and one half star.

**10. How do admins moderate reviews, and what happens to reviews when a product is deleted?**
On `admin/reviews.php` the admin can search, filter by rating and delete a review after a confirm box, using `DELETE FROM reviews WHERE id = ?`. If the admin deletes a whole product, its reviews disappear automatically because the foreign key on `reviews.product_id` uses `ON DELETE CASCADE`. Each review also shows a **Verified Buyer** or **Legacy Review** badge, so the admin can see where it came from.

**11. Hiding the form is easy to get around. How do you stop someone sending a fake review request?**
The real check is on the server. Both review forms call `submitVerifiedReview()`, and its first step is `getReviewEligibility()`: the same database check as the page. A request made by hand for a product the person never bought gets "You are not eligible to review this item" and nothing is saved. A second review by the same customer is stopped twice: by `hasReviewedProduct()` and by the UNIQUE key on (`product_id`, `user_id`), whose error 1062 is turned into a friendly message.

**12. What does a Cancelled order change in your pages?**
My Orders, Order Details and Track Order show a red **Cancelled** badge. Track Order replaces the timeline with an "Order cancelled" alert that explains the refund and links to support. Order Details hides the **Rate & review** links, and `hasPurchasedProduct()` ignores the order because of `orders.status <> 'Cancelled'`, so it no longer unlocks reviews.

**13. Why show serial numbers on Order Details?**
A serial number like `HL-SPRT-1024` names the exact product, even if two products have similar names. If a customer has a problem, they can give the serial number in a complaint, and the support team finds the product at once. The items query simply reads `products.serial_number` along with the name and photo.

**14. Why does Order Details show a delivery area and fee, and where do they come from?**
Helia delivers to all 64 districts: BDT 60 Inside Dhaka Metro, BDT 120 Outside Dhaka, and free from BDT 2,000. Rafat's checkout saves the chosen area in `orders.delivery_zone` and the fee really charged in `orders.shipping_fee`. My page reads both: `getDeliveryZoneLabel()` turns the area into a friendly name, and a fee of 0 shows as **FREE**. Because the fee is saved with the order, old orders stay correct even if delivery prices change later.

**15. How can a customer track a parcel by its tracking code?**
When the admin first marks an order Shipped, Aditya's page saves a code like `HL-TRK-20261` in `orders.tracking_code`. My Orders, Order Details and Track Order all show it. On Track Order the customer can type that code instead of the order number: I turn it into capital letters with `strtoupper()`, check its pattern with `isValidTrackingCode()` and look it up with `SELECT * FROM orders WHERE tracking_code = ?`. A search with only digits is still looked up as an order number, so links like `order_tracking.php?id=24` keep working.
