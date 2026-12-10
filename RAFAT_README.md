# Rafat: Shopping Cart & Checkout
## Viva Guide for the Cart, Wishlist, Delivery, Checkout, Payment and Order Confirmation

Read `TEAM_PROJECT_GUIDE.md` first for the big picture. This guide covers only my part.

---

## 1. My Role in Simple Words

*You can say this directly to the instructor:*

> "I built the buying part of Helia: the shopping cart, wishlist, delivery, checkout, payment and order confirmation. The cart and wishlist live in the PHP session and always respect the live stock, and the cart has minus and plus buttons that can never go past the stock. Helia delivers to all 64 districts of Bangladesh: customers choose Inside Dhaka Metro (BDT 60) or Outside Dhaka (BDT 120), and a progress bar shows how close they are to Free Nationwide Delivery at BDT 2,000. Customers can apply coupons like HELIA10 or NATIONWIDE15, enter a checked delivery address, and pay with Cash on Delivery or through our demo bKash, Nagad or Visa page. When they confirm, one database transaction saves the order with its delivery area and fee, saves its items and lowers the stock together, then a clear receipt is shown."

---

## 2. Exact Files I Worked On

| File | What it does, in plain English |
|---|---|
| `cart.php` | The shopping cart: quantity stepper, remove items, apply or remove a coupon, choose the delivery area, and see Subtotal, Discount, Delivery and Grand Total with the free delivery progress bar. |
| `wishlist.php` | Saved products: add, remove, or move one into the cart. |
| `checkout.php` | Shipping details (full name, phone, address), delivery area cards, payment method choice, a coupon box and an order summary whose total changes as soon as the delivery area changes. |
| `payment.php` | Confirms a Cash on Delivery order, or checks the demo bKash / Nagad / Visa form. Then it saves the order, with its delivery area and fee, in a database transaction. |
| `order_confirmation.php` | "Order Placed Successfully!" with order info, the shipping address and delivery area, and a full receipt with the delivery fee. |
| `includes/cart_helpers.php` | My shared cart functions: `setFlash()`, `getSafeReturnLink()`, `addToCart()`, `findValidCoupon()`, `applyCoupon()`, `loadCart()`, `calculateTotals()`, `getCartQuantityStep()` and `renderCheckoutSteps()`. |
| `includes/delivery_helpers.php` | My delivery rules: the two delivery areas, their fees and times, the BDT 2,000 free delivery threshold, the fee calculation, the progress bar, the "FREE" label and the courier tracking codes that Aditya's Orders page and Rahela's Track Order page use. |

---

## 3. Features I Built

**Cart**
- Add products with a chosen colour and quantity from any product card or the product page, and land back on the same page afterwards.
- Never more than the stock: quantities above the stock are lowered automatically, with a warning.
- A **quantity stepper** for every item: minus, the number, plus. The plus button is disabled at the stock limit ("Maximum available"). At quantity 1 the minus button becomes a bin that removes the item. Typing a number and leaving the box also updates the cart.
- A low-stock line "Only 2 left in stock" under items with 5 or fewer left.
- A live check on every visit: deleted or sold-out products are removed and quantities are fixed, with yellow notices that explain what changed.
- Coupon box with clear messages, and a green "HELIA10 applied" strip with a Remove link.
- A **free delivery progress bar**: "Add BDT 210.00 more to unlock Free Nationwide Delivery", or "You have unlocked Free Nationwide Delivery!" with a full bar.
- A **delivery area switch**: Inside Dhaka or Outside Dhaka.
- Order Summary with Subtotal, Discount (%), Delivery (with the delivery time, the fee or a crossed-out fee and **FREE**), Grand Total and **Proceed to Checkout**, plus "We deliver to all 64 districts of Bangladesh, and Cash on Delivery works everywhere."
- A 4-step progress bar on every step: Cart, Checkout, Payment, Done.

**Wishlist**
- Add or remove with the heart button. It warns you if the product is already saved.
- **Move to Cart** in one click, which is disabled when the product is out of stock.
- Products deleted by the admin quietly disappear from the wishlist.

**Delivery**
- Nationwide delivery to all 64 districts:

| Stored value | Shown as | Fee | Time |
|---|---|---|---|
| `Inside Dhaka` | Inside Dhaka Metro | BDT 60 | 1 to 2 days |
| `Outside Dhaka` | Outside Dhaka (Nationwide) | BDT 120 | 2 to 5 days |

- Delivery is **free** when the items total (before the coupon) is BDT 2,000 or more.
- Cash on Delivery works in every district.

**Checkout and payment**
- Works for **guests** and **logged-in customers**. Logged-in customers get their name, phone and address filled in automatically.
- Typed details and the delivery area are kept if you apply a coupon or go back.
- **Delivery Area** cards with the time, fee and a short note. Choosing one updates the delivery fee and the grand total straight away.
- Two payment methods: **Cash on Delivery** and **Demo Online Payment**.
- A demo payment page for **bKash**, **Nagad** and **Visa Demo**, which checks number formats but never takes real money and never saves the numbers.
- One safe **transaction** that saves the order (with `delivery_zone` and `shipping_fee`), saves each item and lowers stock, or does nothing at all if something fails.

**Confirmation**
- A big green tick, the order number and its status.
- Order info, shipping address with the delivery area, and a receipt table with photos, colours, quantities, prices, the discount, the delivery fee (or FREE) and the grand total.
- Buttons for **Track Order**, **My Orders** (when logged in) and **Continue Shopping**.

---

## 4. How My Code Works (Step-by-Step)

### 4.1 What the cart looks like inside the session

A **session** is a small memory box on the server for each visitor. This is an example of what my code stores there:

```php
$_SESSION['cart'] = [
    24 => ['quantity' => 1, 'color' => '#1D4ED8'],
    12 => ['quantity' => 2, 'color' => '#006A4E'],
];

$_SESSION['wishlist'] = [12, 22];

$_SESSION['applied_coupon'] = ['code' => 'SPORTS20', 'discount_percent' => 20];

$_SESSION['delivery_zone'] = 'Outside Dhaka';
```

- The cart key is the **product id** (24 is the Cricket Bat). Each product has one line with a quantity and a colour.
- **Prices and fees are not stored in the session.** Prices are always read fresh from the database and the delivery fee is always worked out again, so a visitor can never change them.
- Because it is in the session, **guests can shop without an account**.

### 4.2 `includes/cart_helpers.php`: my shared cart functions

**1. `setFlash($message, $type = 'success')`** saves a one-time message in `$_SESSION['message']` and `$_SESSION['message_type']`. Shoka's header shows it on the next page.

**2. `getSafeReturnLink($link, $default)`** checks the "where to go back" link sent with a form:

```php
if (preg_match('/^[a-z_]+\.php(\?[^\s]*)?$/i', (string) $link)) {
    return $link;
}

return $default;
```

It only allows a simple local page like `products.php?category=2`. A link such as `https://another-site.com` fails the pattern, so the default page is used instead. This stops an **open redirect**, a trick where someone uses our site's address to send people to a fake site.

**3. `addToCart($pdo, $productId, $quantity = 1, $color = '')`**

1. Find the product: `SELECT id, name, stock, color_variants FROM products WHERE id = ?`. If it is missing: "Sorry, that product could not be found."
2. If `stock <= 0`: "... is out of stock right now."
3. **Colour:** made UPPERCASE and checked against `getColorList()` (Eshita's helper). If it is not one of the product's colours, the first colour is used.
4. **Quantity:** at least 1 (`max(1, (int) $quantity)`), added to what is already in the cart.
5. **Stock limit:**
   ```php
   if ($newQuantity > $product['stock']) {
       $newQuantity = (int) $product['stock'];
       setFlash('Only ' . $product['stock'] . ' of ' . $product['name'] . ' in stock, so your cart now has the maximum.', 'warning');
   } else {
       setFlash($product['name'] . ' was added to your cart.');
   }
   ```
6. Save: `$_SESSION['cart'][$id] = ['quantity' => $newQuantity, 'color' => $color];`

**4. `findValidCoupon($pdo, $code)`**

```php
$stmt = $pdo->prepare('
    SELECT code, discount_percent
    FROM coupons
    WHERE code = ? AND is_active = 1 AND expiry_date >= CURDATE()
');
$stmt->execute([strtoupper(trim((string) $code))]);
```

A coupon is valid only if **all three** are true: the code exists, the admin has it switched on (`is_active = 1`), and it has not expired (`expiry_date >= CURDATE()`). The code is made UPPERCASE first, so `helia10` also works.

**5. `applyCoupon($pdo, $code)`**
- Empty box: "Please enter a coupon code."
- Valid: saves `$_SESSION['applied_coupon']` and says "Coupon HELIA10 applied. You get 10% off!"
- Not valid: 'Coupon "ABC" is not valid or has expired.'

**6. `loadCart($pdo)`**: the live check that runs on the cart, checkout and payment pages.

1. Get all cart products in **one** query, with one `?` per product:
   ```php
   $ids = array_map('intval', array_keys($cart));
   $placeholders = implode(',', array_fill(0, count($ids), '?'));

   $stmt = $pdo->prepare('SELECT id, name, price, stock, image FROM products WHERE id IN (' . $placeholders . ')');
   $stmt->execute($ids);
   ```
2. Check every line: a deleted product is removed, a product with 0 stock is removed, and a quantity above the stock is lowered, each with a notice.
3. Build each item with `name`, `price` (fresh from the database), `stock`, `image`, `color`, `quantity` and `line_total = quantity x price`.
4. **Check the coupon again.** If the admin switched it off or it expired, it is removed with "Your coupon has expired or was turned off, so it was removed."
5. Return `['items' => ..., 'notices' => ..., 'coupon' => ...]`.

**7. `calculateTotals($items, $coupon, $zoneKey = null)`**

```php
$discountPercent = $coupon ? (int) $coupon['discount_percent'] : 0;
$discount = round($subtotal * $discountPercent / 100, 2);
$zoneKey = isValidDeliveryZone($zoneKey) ? $zoneKey : getSelectedDeliveryZone();
$zone = getDeliveryZones()[$zoneKey];
$shippingFee = calculateShippingFee($subtotal, $zoneKey);

return [
    'subtotal' => $subtotal,
    'discount_percent' => $discountPercent,
    'discount' => $discount,
    'delivery_zone' => $zoneKey,
    'delivery_label' => $zone['label'],
    'standard_fee' => (float) $zone['fee'],
    'shipping_fee' => $shippingFee,
    'free_delivery' => $subtotal > 0 && qualifiesForFreeDelivery($subtotal),
    'grand_total' => $subtotal - $discount + $shippingFee,
];
```

- `round(..., 2)` keeps the discount to 2 decimal places (paisa).
- If no valid area is passed, the area saved in the session is used.
- `standard_fee` is the normal fee of the area. When delivery is free, the page shows it crossed out next to **FREE**.
- **Grand total = subtotal − discount + delivery fee.**

**8. `getCartQuantityStep($value)`** turns the stepper button's value into a number:

```php
function getCartQuantityStep($value)
{
    $value = is_string($value) ? $value : '';

    return in_array($value, ['-1', '1'], true) ? (int) $value : 0;
}
```

Only `-1` and `1` are accepted. Anything else, including an edited form or an array, becomes 0, which means "use the typed quantity instead".

**9. `renderCheckoutSteps($currentStep)`** draws **Cart, Checkout, Payment, Done**. Finished steps get a green tick, the current step a blue number badge, and later steps a grey badge. The cart passes 1, checkout 2 and payment 3. The confirmation page passes 5, so all four show as finished.

### 4.3 `includes/delivery_helpers.php`: the delivery rules

All delivery numbers live in this one file, so the cart, checkout, payment, receipts, the product page, the homepage, the footer and the Support page always agree.

```php
function getFreeDeliveryThreshold()
{
    return 2000;
}

function getDeliveryZones()
{
    return [
        'Inside Dhaka' => [
            'label' => 'Inside Dhaka Metro',
            'short' => 'Inside Dhaka',
            'fee' => 60,
            'days' => '1 to 2 days',
            'icon' => 'bi-buildings',
            'note' => 'Standard doorstep delivery by our own riders across Dhaka Metro.',
        ],
        'Outside Dhaka' => [
            'label' => 'Outside Dhaka (Nationwide)',
            'short' => 'Outside Dhaka',
            'fee' => 120,
            'days' => '2 to 5 days',
            'icon' => 'bi-truck',
            'note' => 'Nationwide courier delivery to every upazila in all 64 districts.',
        ],
    ];
}
```

The keys `Inside Dhaka` and `Outside Dhaka` are exactly the two values allowed by the `orders.delivery_zone` ENUM column.

| Function | What it does |
|---|---|
| `isValidDeliveryZone($zoneKey)` | `true` only for a string that is one of the two keys |
| `getSelectedDeliveryZone()` | The area saved in `$_SESSION['delivery_zone']`, or `Inside Dhaka` if nothing valid is saved |
| `setSelectedDeliveryZone($zoneKey)` | Saves the area if it is valid and returns `true`, otherwise returns `false` and changes nothing |
| `getDeliveryZoneLabel($zoneKey)` | `Inside Dhaka Metro` or `Outside Dhaka (Nationwide)`, used on receipts and order pages |
| `qualifiesForFreeDelivery($subtotal)` | `true` when the subtotal is BDT 2,000 or more |
| `calculateShippingFee($subtotal, $zoneKey)` | 0 for an empty cart or a free order, otherwise the fee of the area |
| `getFreeDeliveryProgress($subtotal)` | The threshold, the amount still needed, the percent (0 to 100) and whether it is unlocked |
| `renderFreeDeliveryProgress($subtotal)` | The progress bar HTML for the cart and checkout |
| `renderShippingAmount($shippingFee, $standardFee)` | `BDT 60.00`, or the crossed-out fee and **FREE** |

```php
function calculateShippingFee($subtotal, $zoneKey)
{
    if ($subtotal <= 0 || qualifiesForFreeDelivery($subtotal)) {
        return 0.0;
    }

    $zones = getDeliveryZones();
    $zone = $zones[$zoneKey] ?? $zones['Outside Dhaka'];

    return (float) $zone['fee'];
}
```

If an unknown area ever reached this function, it would charge the higher nationwide fee rather than the cheaper one.

**The progress bar.** `getFreeDeliveryProgress()` works out:

```php
$remaining = max(0, round($threshold - $subtotal, 2));

return [
    'threshold' => $threshold,
    'remaining' => $remaining,
    'percent' => (int) min(100, floor($subtotal / $threshold * 100)),
    'unlocked' => $remaining <= 0,
];
```

For a BDT 1,790 cart: 2,000 − 1,790 = **210 still needed**, and 1,790 / 2,000 = **89%** of the bar. `renderFreeDeliveryProgress()` prints a Bootstrap `progress` bar with `role="progressbar"` and `aria-valuenow`, so screen readers can read the progress too. Every number goes through `e()`.

**Why the threshold uses the subtotal before the coupon:** the coupon is a reward for the customer, so it should not take free delivery away. A BDT 2,000 cart with `HELIA10` still gets free delivery even though the customer pays BDT 1,800.

**Courier tracking codes.** The same file also holds the three tracking-code helpers. A new order from my `payment.php` has no code (`tracking_code` stays `NULL`). Aditya's `admin/orders.php` calls `assignTrackingCode()` when he first marks the order Shipped or Delivered, and Rahela's `order_tracking.php` uses `isValidTrackingCode()` to tell a tracking code from an order number.

```php
function isValidTrackingCode($code)
{
    return is_string($code) && preg_match('/^HL-TRK-[0-9]{5,}$/', $code) === 1;
}

function createTrackingCode(PDO $pdo)
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM orders WHERE tracking_code = ?');

    for ($attempt = 0; $attempt < 10; $attempt++) {
        $code = 'HL-TRK-' . random_int(10000, 99999);
        $stmt->execute([$code]);

        if ((int) $stmt->fetchColumn() === 0) {
            return $code;
        }
    }

    throw new RuntimeException('Could not create a unique tracking code.');
}

function assignTrackingCode(PDO $pdo, $orderId)
{
    $stmt = $pdo->prepare('UPDATE orders SET tracking_code = ? WHERE id = ? AND tracking_code IS NULL');
    $stmt->execute([createTrackingCode($pdo), $orderId]);

    $stmt = $pdo->prepare('SELECT tracking_code FROM orders WHERE id = ?');
    $stmt->execute([$orderId]);

    return (string) $stmt->fetchColumn();
}
```

- `random_int(10000, 99999)` gives 5 random digits, so a code looks like `HL-TRK-20261`.
- The `SELECT COUNT(*)` makes sure no other order already has that code. If one does, the loop tries a new number, up to 10 times.
- `AND tracking_code IS NULL` means the code is saved only the first time, so it never changes. The second query reads back the code the order really has.
- `isValidTrackingCode()` accepts `HL-TRK-` followed by 5 or more digits, so a search like `HL-TRK-20261` is treated as a code and `24` as an order number.

### 4.4 `cart.php`: the cart page

Every change is a small POST form with a hidden `action` field:

| `action` | What happens | Message |
|---|---|---|
| `add` | `addToCart()`, then go back to the `return_to` page (checked by `getSafeReturnLink()`) | "Canvas Low-Top Sneakers was added to your cart." |
| `update` | The stepper sends `step` = `-1` or `1`, or the typed `quantity`. 0 or less removes the item. Above stock it is set to the stock. | "Quantity of ... is now 2." or a stock warning |
| `remove` | `unset($_SESSION['cart'][$productId])` | "The item was removed from your cart." |
| `apply_coupon` | `applyCoupon()` with the `code` field | Applied or not valid |
| `remove_coupon` | `unset($_SESSION['applied_coupon'])` | "The coupon was removed." |
| `set_zone` | `setSelectedDeliveryZone()` with the `delivery_zone` field | "Delivery area set to Outside Dhaka (Nationwide)." or "Please choose a valid delivery area." |

**The update action:**

```php
} elseif ($action === 'update' && isset($_SESSION['cart'][$productId])) {
    $step = getCartQuantityStep(readInputText($_POST, 'step'));
    $quantity = $step !== 0
        ? (int) $_SESSION['cart'][$productId]['quantity'] + $step
        : (int) readInputText($_POST, 'quantity');

    $stmt = $pdo->prepare('SELECT name, stock FROM products WHERE id = ?');
    $stmt->execute([$productId]);
    $product = $stmt->fetch();

    if ($quantity <= 0 || !$product) {
        unset($_SESSION['cart'][$productId]);
        setFlash(($product ? $product['name'] : 'The item') . ' was removed from your cart.');
    } else {
        if ($quantity > $product['stock']) {
            $quantity = (int) $product['stock'];
            setFlash('Only ' . $product['stock'] . ' of ' . $product['name'] . ' in stock, so the quantity was set to ' . $quantity . '.', 'warning');
        } else {
            setFlash('Quantity of ' . $product['name'] . ' is now ' . $quantity . '.');
        }

        $_SESSION['cart'][$productId]['quantity'] = $quantity;
    }
}
```

The new quantity is worked out on the server from the quantity already in the session, and the stock is read fresh from the database, so the stepper can never go past the stock even if someone edits the page.

Every field on the cart, wishlist, checkout and payment pages (`action`, `product_id`, `quantity`, `code`, `delivery_zone`, `customer_name` and the rest) is read with the shared `readInputText()` helper from `config/db.php`. It returns the value only when it is plain text, so a hand-made request such as `code[]=HELIA10` is treated as an empty field ("Please enter a coupon code.") instead of causing a PHP error. Checkout passes a default: `readInputText($_POST, 'payment_method', 'Cash on Delivery')`.

**The stepper form for each item** (the icons and screen reader labels inside the two buttons are shortened to `...` here):

```php
<form method="post" action="cart.php" class="qty-stepper" aria-label="Quantity of <?= e($item['name']) ?>">
    <input type="hidden" name="action" value="update">
    <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
    <button type="submit" name="step" value="0" class="visually-hidden" tabindex="-1" aria-hidden="true">Update quantity</button>
    <button type="submit" name="step" value="-1" class="qty-btn">...</button>
    <input type="number" class="qty-input" id="qty<?= $item['id'] ?>" name="quantity" value="<?= $item['quantity'] ?>" min="0" max="<?= $item['stock'] ?>" inputmode="numeric" data-auto-submit>
    <button type="submit" name="step" value="1" class="qty-btn" <?= $atMaximum ? 'disabled' : '' ?>>...</button>
</form>
```

- The minus and plus buttons are real submit buttons with `name="step"`, so they work even without JavaScript.
- The hidden first button (`step=0`) is the one a browser uses when someone presses **Enter** in the number box, so Enter saves the typed number instead of adding 1.
- `data-auto-submit` makes Shoka's `main.js` send the form when the typed number changes.
- `$atMaximum` is `$item['quantity'] >= $item['stock']`, which disables plus and shows "Maximum available".
- At quantity 1 the minus icon is a bin (`bi-trash3`) and its label says "Remove ... from cart".

After every action:

```php
header('Location: ' . $redirect);
exit;
```

This is the **Post/Redirect/Get** pattern: after a form is sent, PHP redirects to a normal page, so pressing refresh never repeats the action.

**The summary card** shows `renderFreeDeliveryProgress($totals['subtotal'])`, the subtotal, the coupon box, the discount, the delivery area switch (a `btn-group` of two submit buttons named `delivery_zone` with `aria-pressed`), the delivery line with `renderShippingAmount()`, the grand total and **Proceed to Checkout**. An empty cart shows `renderEmptyState('Your cart is empty', ...)` with **Start Shopping**.

### 4.5 `wishlist.php`

- If `$_SESSION['wishlist']` does not exist yet, it starts as an empty list `[]`.
- POST actions: `add`, `remove`, `move_to_cart`.
  - `add`: if already saved, "... is already in your wishlist." (blue info message).
  - `remove`: `array_values(array_diff($_SESSION['wishlist'], [$productId]))`. `array_diff` takes that id out, and `array_values` renumbers the list.
  - `move_to_cart`: `addToCart($pdo, $productId, 1)`. Only if that works is it removed from the wishlist, with "... was moved to your cart."
- **Self-cleaning:** after loading the saved products, it rewrites the list from what was really found:
  ```php
  $_SESSION['wishlist'] = array_map('intval', array_column($products, 'id'));
  ```
  A product the admin deleted simply drops out.

### 4.6 `checkout.php`

**Step 1: The two payment methods are one array.**

```php
$paymentMethods = [
    'Cash on Delivery' => ['bi-cash-coin', 'Pay with cash when your parcel arrives.'],
    'Demo Online Payment' => ['bi-credit-card', 'Pay now with bKash, Nagad or Visa (demo only, no real money).'],
];
```

**Step 2: An empty cart cannot check out.** `loadCart()` runs first, and if there are no items, the customer goes back to `cart.php`.

**Step 3: Fill in the form for the customer.**

```php
$form = [
    'customer_name' => '',
    'phone' => '',
    'shipping_address' => '',
    'delivery_zone' => getSelectedDeliveryZone(),
    'payment_method' => 'Cash on Delivery',
];
```

1. If they already typed something, `$_SESSION['checkout_form']` is used.
2. Otherwise, if logged in, `SELECT name, phone, address FROM users WHERE id = ?` fills in the details.
3. The delivery area always comes from `getSelectedDeliveryZone()`, so the area chosen in the cart is already selected.

**Step 4: One form, three buttons.** The form `id="checkoutForm"` sends a button value named `action`:

| Button | `action` value | What happens |
|---|---|---|
| Apply (coupon box) | `apply_coupon` | Runs `applyCoupon()` and reloads checkout. The typed details stay. |
| Remove (applied coupon) | `remove_coupon` | Removes the coupon and reloads checkout |
| Continue to Payment | `continue` | Checks the details, then goes to `payment.php` |

Every POST first saves the chosen area with `$zoneIsValid = setSelectedDeliveryZone($postedZone);` and keeps the typed details in `$_SESSION['checkout_form']`.

**Step 5: The checks for `continue`.**

| Field | Rule | Error message |
|---|---|---|
| `customer_name` | Required, at most 100 characters | "Please enter your full name." |
| `phone` | `preg_match('/^\+?[0-9\s-]{6,20}$/', ...)` | "Please enter a valid phone number." |
| `shipping_address` | Required. The placeholder asks for "House, road, area, thana or upazila, district". | "Please enter your shipping address." |
| `delivery_zone` | Must be `Inside Dhaka` or `Outside Dhaka` (`isValidDeliveryZone()`) | "Please choose a delivery area: Inside Dhaka Metro or Outside Dhaka." |
| `payment_method` | Must be one of the two methods | "Please choose a payment method." |

If everything is fine: `$_SESSION['checkout_data'] = $form;`, then go to `payment.php`.

**Step 6: Delivery Area cards and the live total.** Each card is a radio button that carries its numbers in `data-` attributes:

```php
<input class="form-check-input" type="radio" name="delivery_zone" id="<?= $zoneId ?>" value="<?= e($zoneKey) ?>" data-fee="<?= e($zoneFee) ?>" data-standard-fee="<?= e($zone['fee']) ?>" data-label="<?= e($zone['label']) ?>" <?= $form['delivery_zone'] === $zoneKey ? 'checked' : '' ?> required>
```

`$zoneFee` is `calculateShippingFee($totals['subtotal'], $zoneKey)`, so on a free order both cards already carry a fee of 0. The summary card has `data-base-total` (subtotal − discount). A small script adds the chosen fee to it:

```js
document.querySelectorAll('input[name="delivery_zone"]').forEach(function (zoneInput) {
    zoneInput.addEventListener('change', function () {
        const fee = Number(zoneInput.dataset.fee);

        deliveryZoneDisplay.textContent = '(' + zoneInput.dataset.label + ')';
        showDeliveryFee(fee, Number(zoneInput.dataset.standardFee));
        grandTotalDisplay.textContent = formatTaka(Number(checkoutSummary.dataset.baseTotal) + fee);
    });
});
```

`showDeliveryFee()` builds the "FREE" label with `document.createElement()` and `textContent`, never `innerHTML`. The script only changes what the customer sees: `payment.php` always works the real fee out again on the server.

### 4.7 `payment.php`

**Step 1: Safety check before paying.**

```php
if (empty($items) || empty($checkout) || !empty($cart['notices'])) {
```

If the cart is empty, checkout was skipped, or `loadCart()` just changed something (stock, product or coupon), the customer goes back to the cart with "... Please check your cart before paying." Nobody pays for a cart they have not seen.

**Step 2: The page shows the delivery.** `calculateTotals($items, $coupon, getSelectedDeliveryZone())` gives the totals, and the page shows "Outside Dhaka (Nationwide) · 2 to 5 days" under **Shipping To** and a "Delivery (Outside Dhaka)" line in the summary.

**Step 3a: Cash on Delivery.** The page lists four simple instructions ("Pay the delivery person in cash when your parcel arrives. Cash on Delivery works in all 64 districts.", keep the exact amount ready, we may call your phone to confirm, and track the parcel on the Track Order page) and shows a **Confirm COD Order** button.

**Step 3b: Demo Online Payment.** A yellow box says this is a **demo** payment page: no real money is taken and the numbers are **not saved**.

```php
$providers = ['bKash', 'Nagad', 'Visa Demo'];
```

```php
$selectedProvider = readInputText($_POST, 'provider');
$accountNumber = preg_replace('/[\s-]/', '', readInputText($_POST, 'account_number'));
$pin = trim(readInputText($_POST, 'pin'));

if (!in_array($selectedProvider, $providers, true)) {
    $errors[] = 'Please choose bKash, Nagad or Visa Demo.';
} elseif ($selectedProvider === 'Visa Demo' && !preg_match('/^[0-9]{16}$/', $accountNumber)) {
    $errors[] = 'Card number must be 16 digits.';
} elseif ($selectedProvider !== 'Visa Demo' && !preg_match('/^01[0-9]{9}$/', $accountNumber)) {
    $errors[] = 'Account number must be an 11 digit mobile number starting with 01.';
}

if (!preg_match('/^[0-9]{4,6}$/', $pin)) {
    $errors[] = 'PIN / OTP must be 4 to 6 digits.';
}

$paymentLabel = 'Demo Online Payment (' . $selectedProvider . ')';
```

- bKash and Nagad need an 11-digit number starting with `01`. Visa Demo needs 16 digits.
- The account number and PIN are **only checked**, never saved. The order only stores the label, like `Demo Online Payment (bKash)`.

**Step 4: Save the order in one transaction.** A **transaction** is a group of database changes that either **all** happen or **none** happen.

```php
$pdo->beginTransaction();

$lockedItems = [];
$subtotal = 0;
$stockStmt = $pdo->prepare('SELECT name, price, stock FROM products WHERE id = ? FOR UPDATE');

foreach ($items as $item) {
    $stockStmt->execute([$item['id']]);
    $product = $stockStmt->fetch();

    if (!$product || $product['stock'] < $item['quantity']) {
        $left = $product ? $product['stock'] : 0;
        throw new Exception('Sorry, only ' . $left . ' of ' . $item['name'] . ' is left. Please update your cart.');
    }

    $item['price'] = (float) $product['price'];
    $subtotal += $item['price'] * $item['quantity'];
    $lockedItems[] = $item;
}

$discountPercent = $coupon ? (int) $coupon['discount_percent'] : 0;
$shippingFee = calculateShippingFee($subtotal, $totals['delivery_zone']);
$grandTotal = $subtotal - round($subtotal * $discountPercent / 100, 2) + $shippingFee;
```

- `FOR UPDATE` **locks** each product row until we finish. If two shoppers try to buy the last Jersey at the same moment, the second one waits, then sees the new stock and gets the "only 0 ... left" message.
- The price is read **again** inside the lock, and the delivery fee is worked out **again** from that fresh subtotal. Nothing the browser sends can change the price or the fee.

```php
$stmt = $pdo->prepare('
    INSERT INTO orders (user_id, customer_name, phone, shipping_address, total_amount, coupon_code, payment_method, delivery_zone, shipping_fee, status)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
');
$stmt->execute([
    $_SESSION['user_id'] ?? null,
    $checkout['customer_name'],
    $checkout['phone'],
    $checkout['shipping_address'],
    $grandTotal,
    $coupon ? $coupon['code'] : null,
    $paymentLabel,
    $totals['delivery_zone'],
    $shippingFee,
    'Pending',
]);

$orderId = $pdo->lastInsertId();
```

- `$_SESSION['user_id'] ?? null` saves the customer's id, or `NULL` for a guest.
- `delivery_zone` and `shipping_fee` are saved with the order, so the receipt and the admin pages always show what was really charged.
- Every new order starts as **Pending**, and `lastInsertId()` gives the new order's id.

```php
$itemStmt = $pdo->prepare('INSERT INTO order_items (order_id, product_id, quantity, price, color) VALUES (?, ?, ?, ?, ?)');
$updateStmt = $pdo->prepare('UPDATE products SET stock = GREATEST(0, stock - ?) WHERE id = ?');

foreach ($lockedItems as $item) {
    $itemStmt->execute([$orderId, $item['id'], $item['quantity'], $item['price'], $item['color']]);
    $updateStmt->execute([$item['quantity'], $item['id']]);
}

$pdo->commit();

unset($_SESSION['cart'], $_SESSION['applied_coupon'], $_SESSION['checkout_data'], $_SESSION['checkout_form']);
$_SESSION['last_order_id'] = (int) $orderId;

header('Location: order_confirmation.php?id=' . $orderId);
exit;
```

- `GREATEST(0, stock - ?)` means the stock can never go below 0.
- `commit()` saves everything at once. The delivery area stays in the session, so the next order starts with the same area.

**Step 5: If something goes wrong.**
- A database error (`PDOException`): `rollBack()` cancels everything and shows "Something went wrong while saving your order. Nothing was charged. Please try again."
- Not enough stock (our own `Exception`): `rollBack()`, a red flash message, and back to the cart.

### 4.8 `order_confirmation.php`

**Who may see it:**

```php
$isOwner = isset($_SESSION['user_id']) && $order['user_id'] == $_SESSION['user_id'];
$justPlaced = isset($_SESSION['last_order_id']) && $_SESSION['last_order_id'] == $order['id'];

if (!$isOwner && !$justPlaced) {
    $order = false;
}
```

A logged-in customer can see their own orders, and a guest can see the order they just placed. The id is read with `readInputText($_GET, 'id')` and checked with `ctype_digit()`, so a strange link shows "Order not found" instead of an error.

**The money on the receipt:**

```php
$shippingFee = $order ? (float) ($order['shipping_fee'] ?? 0) : 0;
$discount = $order ? round($itemsTotal + $shippingFee - $order['total_amount'], 2) : 0;
$deliveryLabel = $order && !empty($order['delivery_zone']) ? getDeliveryZoneLabel($order['delivery_zone']) : '';
```

Because `total_amount` = items total − discount + delivery fee, the discount is items total + delivery fee − `total_amount`.

**What it shows:**
- The 4-step bar with every step ticked (`renderCheckoutSteps(5)`).
- A green tick, "Order Placed Successfully!" and the order number and status.
- **Order Info:** Order ID, Date, Payment Method, Coupon Used.
- **Shipping To:** name, phone, address and the delivery area, like "Outside Dhaka (Nationwide)".
- **Receipt:** each product with photo, colour and serial number, Qty, Unit Price and Subtotal, then Items Total, Discount (with the coupon code), Delivery (BDT 120.00 or FREE) and Grand Total.
- Buttons: **Track Order** (Rahela's `order_tracking.php?id=...`), **My Orders** (logged in only), **Continue Shopping**.

### 4.9 Real examples

**Order #11 from our seed data (Imran Hossain, Inside Dhaka):**

| Item | Qty | Unit price (BDT) | Line total (BDT) |
|---|---|---|---|
| Grade-A English Willow Cricket Bat | 1 | 8,500 | 8,500 |
| Official Bangladesh Home Jersey (Dry-Fit Edition) | 3 | 1,850 | 5,550 |
| FIFA-Quality Match Football (Size 5) | 1 | 2,450 | 2,450 |
| **Subtotal** | | | **16,500** |
| **SPORTS20 (20%)** | | | **− 3,300** |
| **Delivery** (16,500 is over 2,000) | | | **FREE** |
| **Grand Total** | | | **13,200.00** |

16,500 − 3,300 + 0 = **13,200.00**, exactly the `total_amount` saved in `orders`, with `shipping_fee = 0.00`. 24 of the 25 seeded orders are over BDT 2,000, so they had free delivery. The one exception is the demo account's order #25: one BDT 1,250 wallet sent Inside Dhaka, so 1,250 − 0 + 60 = **1,310.00** with `shipping_fee = 60.00`.

**Live demo: one Electric Kettle (BDT 1,790) with `HELIA10`.**

| Line | Inside Dhaka | Outside Dhaka |
|---|---|---|
| Subtotal | 1,790.00 | 1,790.00 |
| Discount 10% | − 179.00 | − 179.00 |
| Delivery | 60.00 | 120.00 |
| **Grand Total** | **1,671.00** | **1,731.00** |

The bar says "Add BDT 210.00 more to unlock Free Nationwide Delivery". Press plus to make it 2 kettles (BDT 3,580) and the delivery becomes FREE. After paying for one kettle, its stock goes from 34 to 33.

---

## 5. Tools & Technologies I Used

**PHP**
- Sessions: `$_SESSION['cart']`, `['wishlist']`, `['applied_coupon']`, `['delivery_zone']`, `['checkout_form']`, `['checkout_data']`, `['last_order_id']`, `['message']`
- PDO transactions: `beginTransaction()`, `commit()`, `rollBack()`, `inTransaction()`, `lastInsertId()`
- `try` / `catch` with `PDOException` and `Exception`, `throw new Exception(...)`
- Arrays: `array_keys()`, `array_map('intval', ...)`, `array_fill()`, `implode()`, `array_diff()`, `array_values()`, `array_column()`, `in_array()` with strict `true`, `array_merge()`
- Checking input: `readInputText()` (the shared helper in `config/db.php`), `is_string()`, `preg_match()`, `preg_replace()`, `mb_strlen()`, `trim()`, `strtoupper()`, `(int)` and `(float)` casts, `max()`, `min()`, `floor()`
- Money: `round(..., 2)`, `number_format(..., 2)`
- `header('Location: ...')` + `exit` (Post/Redirect/Get)

**MySQL**
- `SELECT ... WHERE id IN (?,?,?)`, `SELECT ... FOR UPDATE`
- `INSERT INTO orders` (with `delivery_zone` and `shipping_fee`), `INSERT INTO order_items`, `UPDATE products SET stock = GREATEST(0, stock - ?)`
- `WHERE code = ? AND is_active = 1 AND expiry_date >= CURDATE()`
- `LEFT JOIN` for the receipt, and InnoDB transactions and row locks

**Bootstrap 5.3.3:** grid (`col-lg-8` / `col-lg-4`, `col-lg-7` / `col-lg-5`), cards, list group, `input-group`, `btn-group` for the delivery switch and the payment providers, `progress` for the free delivery bar, alerts, tables, badges, `visually-hidden`

**HTML forms:** hidden `action` fields, several submit buttons with `name="step"`, `form="checkoutForm"`, `formnovalidate`, `type="number"` with `min`/`max`, `inputmode="numeric"`, `type="password"` for the PIN, `data-fee` / `data-standard-fee` / `data-label` attributes, `aria-pressed`, `role="progressbar"`

**JavaScript:** the Enter key in the coupon box clicks Apply, the delivery area cards update the fee and total, and the provider buttons switch the account field label. Shoka's `data-auto-submit` script sends the cart stepper form when the number changes.

---

## 6. How My Part Connects with My Teammates' Work

| Teammate | How we connect |
|---|---|
| **Eshita** (Products) | Her product cards and product page post `action=add`, `product_id`, `quantity`, `color` and `return_to` to my `cart.php`, and her heart buttons post to my `wishlist.php`. Her homepage perk and product page read my `getFreeDeliveryThreshold()` and `getDeliveryZones()`. I use her `getColorList()`, `renderProductImage()`, `renderStockBadge()` and `renderColorSwatches()`. |
| **Aditya** (Admin) | My `findValidCoupon()` reads the coupons he creates and switches on or off. My checkout lowers the stock he sets, which feeds his Low-Stock Inventory Alert. The `shipping_fee` I save lets his dashboard show **Net Revenue** without delivery fees, and his Orders page shows my delivery area and fee. His Orders page also calls my `assignTrackingCode()` when he ships an order. |
| **Rahela** (Orders & Reviews) | The rows I insert into `orders` and `order_items` are what her My Orders, Order Details and Track Order pages show, including the delivery area and fee. My confirmation page's **Track Order** button opens her tracking page, and her page uses my `isValidTrackingCode()` to tell a tracking code from an order number. |
| **Jasi** (Login, Profile & Support) | For logged-in customers, checkout fills in the name, phone and address from her `users` table, and `payment.php` saves `$_SESSION['user_id']` in the order. Her Support page reads my delivery areas, fees and threshold for its Nationwide delivery card, FAQ and policy. |
| **Shoka** (UI & Shared Parts) | Her navbar shows my cart and wishlist counts and displays my `setFlash()` messages. Her footer reads my delivery areas for the nationwide delivery chips. Her `main.js` sends my stepper form (`data-auto-submit`) and shows a spinner on my payment button, and her CSS styles the stepper, progress bar and delivery cards. |

---

## 7. 15 Viva Questions & Simple Answers for My Module

**1. Why keep the cart in the session and not in the database?**
It lets guests shop without an account, it is fast, and it needs no extra table. The session only keeps product ids, quantities and colours. Prices and stock are always read fresh from the `products` table, so they cannot be changed by the visitor.

**2. How do you stop someone from adding more than the stock?**
In four places. `addToCart()` caps the quantity at the stock. The cart's `update` action caps the stepper's new quantity at the stock read fresh from the database. `loadCart()` checks again every time the cart, checkout or payment page opens. Finally, `payment.php` locks each product with `FOR UPDATE` and checks once more before saving.

**3. How does the quantity stepper work?**
Each cart line is a small form. Minus and plus are submit buttons with `name="step"` and the values `-1` and `1`. `getCartQuantityStep()` accepts only those two values, the server adds the step to the quantity in the session, and then caps it at the stock. At 0 the item is removed. Plus is disabled at the stock limit, and minus turns into a bin at 1.

**4. How is the delivery fee worked out?**
`calculateShippingFee($subtotal, $zoneKey)` returns 0 when the subtotal is BDT 2,000 or more. Otherwise it returns BDT 60 for `Inside Dhaka` or BDT 120 for `Outside Dhaka`. The grand total is subtotal − discount + delivery fee.

**5. Does Helia deliver outside Dhaka and Chattogram?**
Yes. Helia delivers to all 64 districts of Bangladesh. Inside Dhaka Metro uses our own riders (1 to 2 days), and everywhere else uses nationwide courier delivery (2 to 5 days). Cash on Delivery works in every district.

**6. Why is free delivery checked on the subtotal before the coupon?**
So a coupon never takes free delivery away. If a customer's items cost BDT 2,000 and they use `HELIA10`, they pay BDT 1,800 and still get free delivery, which is fairer and easier to explain.

**7. Why save `delivery_zone` and `shipping_fee` in the `orders` table?**
Delivery prices may change later. Saving the fee that was really charged keeps old receipts correct, lets Rahela's pages work out the discount exactly, and lets the admin report Net Revenue without delivery fees. The `ENUM('Inside Dhaka','Outside Dhaka')` column refuses any other area.

**8. Can a customer change the delivery fee by editing the checkout page?**
No. The `data-fee` numbers in the page are only for showing the total. `payment.php` reads the area from the session (it must pass `isValidDeliveryZone()`), works out the subtotal again from locked database prices and calls `calculateShippingFee()` itself.

**9. How is the coupon discount calculated? Give an example.**
`discount = round(subtotal x percent / 100, 2)`. For order #11: 16,500 x 20 / 100 = 3,300, so 16,500 − 3,300 + 0 delivery = BDT 13,200.00.

**10. What makes a coupon valid?**
The SQL checks three things: the code exists, `is_active = 1`, and `expiry_date >= CURDATE()`. The code is made uppercase first. The coupon is also checked again in `loadCart()`, so if the admin switches it off during shopping, it is removed with a message.

**11. Why does the payment page check the cart again?**
Things can change between checkout and paying: the admin might change stock or switch off a coupon, or another customer might buy the last item. If `loadCart()` reports any change, the customer goes back to the cart, so they never pay for something they have not seen.

**12. What is a database transaction, and what does `SELECT ... FOR UPDATE` do?**
A transaction is a group of database changes that all succeed together or all cancel together: the order, its items and the stock changes. `FOR UPDATE` locks the product rows until the transaction finishes, so two people cannot both buy the last item.

**13. Is the bKash/Nagad payment real? What is saved?**
No, it is a clearly labelled demo. It checks the formats (an 11-digit number starting with `01` for bKash and Nagad, 16 digits for Visa Demo, and a 4 to 6 digit PIN), but the number and PIN are never stored. The order only saves a label like `Demo Online Payment (bKash)`.

**14. How do you stop people from seeing someone else's confirmation page?**
`order_confirmation.php` only shows an order if the logged-in customer owns it or if it is the order just placed in this session (`$_SESSION['last_order_id']`). Changing the id in the address shows "Order not found".

**15. Your `delivery_helpers.php` also makes tracking codes. How do you make sure each one is unique?**
`createTrackingCode()` builds `HL-TRK-` plus 5 random digits with `random_int(10000, 99999)`, then runs `SELECT COUNT(*) FROM orders WHERE tracking_code = ?`. If the count is 0, no order has that code and it is returned; otherwise the loop tries another number. The `orders.tracking_code` column also has a UNIQUE key, so MySQL would refuse a duplicate even if two admins shipped orders at the same moment.
