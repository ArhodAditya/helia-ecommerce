# Helia: Smart Online Shopping Hub

Helia is a full-stack online shop made for Bangladesh. Customers browse gadgets, sportswear, fashion, home essentials, books and personal care, pay in BDT with Cash on Delivery or a demo bKash / Nagad / Visa page, and get **nationwide delivery across all 64 districts of Bangladesh**: standard delivery inside Dhaka Metro and nationwide courier delivery everywhere outside Dhaka. Customers track every parcel, review what they really bought and contact our support team. The shop owner runs everything from a private admin panel with live charts, inventory alerts and PDF reports.

| Where | Address |
|---|---|
| Live site (InfinityFree) | `http://heliashop.site.je` |
| Local shop (XAMPP) | `http://localhost/helia/` |
| Local admin panel | `http://localhost/helia/admin/login.php` |

---

## Team and Guides

Read [TEAM_PROJECT_GUIDE.md](TEAM_PROJECT_GUIDE.md) first. It explains the whole project, the seed data and the group viva questions. Then read your own guide.

| Member | Module | Guide |
|---|---|---|
| Aditya | Admin Dashboard & Management | [VIVA_GUIDE.md](VIVA_GUIDE.md) |
| Rahela | Order Management & Reviews | [RAHELA_README.md](RAHELA_README.md) |
| Jasi | Authentication, User Profile & Customer Support | [JASI_README.md](JASI_README.md) |
| Eshita | Homepage & Product Pages | [ESHITA_README.md](ESHITA_README.md) |
| Shoka | UI Design, Shared Components & Integration | [SHOKA_README.md](SHOKA_README.md) |
| Rafat | Shopping Cart & Checkout | [RAFAT_README.md](RAFAT_README.md) |

---

## Latest Update: Nationwide Delivery, One Shop Page and Smarter Shopping

| # | Change | What it does | Main files |
|---|---|---|---|
| 1 | Nationwide delivery | Every Dhaka-only and Chattogram-only claim is gone. Helia delivers to **all 64 districts**. The customer picks a delivery area: **Inside Dhaka Metro** (BDT 60, 1 to 2 days) or **Outside Dhaka (Nationwide)** (BDT 120, 2 to 5 days). Delivery is free when the cart subtotal is BDT 2,000 or more. The area and the fee are saved with each order. The footer, Support page FAQ and policies, checkout, homepage, coupons and seed data all say the same thing. | `includes/delivery_helpers.php`, `cart.php`, `checkout.php`, `payment.php`, `complaints.php`, `includes/footer.php`, `index.php`, `database.sql` |
| 2 | One shop page | `categories.php` is gone as a separate page. Old links like `categories.php?id=2` send a permanent (301) redirect to `products.php?category=2`, and every menu, tile and footer link now points to `products.php?category=...`. The shop has a category sidebar with live counts (pills and a slide-in filter drawer on phones), Price Range (`min_price` / `max_price` plus quick price chips), **In stock only**, **Exclusive only** and **Bestsellers** switches, 5 sort orders (Featured, Newest, Price: Low to High, Price: High to Low, Top Rated), active filter chips with **Clear all**, and a live result count. | `products.php`, `categories.php`, `includes/catalog_helpers.php`, `includes/header.php`, `includes/footer.php` |
| 3 | You May Also Like and Recently Viewed | Each product page shows up to 4 other products from the same category, and a strip of up to 6 products the visitor opened before (stored in `$_SESSION['recently_viewed']`, never the product on screen). | `product_details.php`, `includes/catalog_helpers.php` |
| 4 | Free delivery progress bar | The cart and checkout show how much more is needed for Free Nationwide Delivery. At BDT 2,000 the bar fills, the fee is crossed out and the shipping becomes BDT 0 by itself. | `includes/delivery_helpers.php`, `cart.php`, `checkout.php` |
| 5 | Live search suggestions | Typing 2 or more letters in the top search box shows up to 6 matching products (photo, price, category, serial number and stock) without reloading the page. Arrow keys, Enter and Escape work. | `search_suggest.php`, `assets/js/main.js`, `includes/header.php` |
| 6 | Quantity stepper | The cart has minus and plus buttons that can never go above the stock. At quantity 1 the minus button becomes a bin that removes the item. The product page has the same stepper. | `cart.php`, `includes/cart_helpers.php`, `product_details.php`, `assets/js/main.js` |
| 7 | Low-stock urgency | When 1 to 5 are left, the product page shows "Only 3 left in stock" with a small meter, and the cart and search suggestions show "Only N left". | `product_details.php`, `cart.php`, `includes/catalog_helpers.php` |
| 8 | Admin dashboard | New KPI cards: **Net Revenue** (sales without delivery fees, cancelled orders left out), **Pending Orders**, **Open Complaints** and **Total Customers**. A **Low-Stock Inventory Alert** lists products with 5 or fewer left, each with a **Restock** link to `product_form.php?id=...`. An **Action Alerts** card lists what needs attention today. | `admin/index.php`, `admin/assets/style.css` |
| 9 | Admin customers page | A new **Customers** page in the admin menu lists every registered customer with their number of orders (cancelled orders left out), total spent, last order and join date. It can be searched and sorted. | `admin/customers.php`, `admin/includes/header.php` |
| 10 | Coupon switch and expiry status | Each coupon shows **Live**, **Expiring soon** (30 days or less), **Paused** or **Expired**, how many days are left and how many orders used it. An On/Off switch pauses or restarts a coupon in one click. | `admin/coupons.php` |
| 11 | Order filters and search | The admin orders page has status tabs (All, Pending, Confirmed, Shipped, Delivered, Cancelled) with counts, and a search box for an order number (`#19` or `19`), a customer name or a phone number. Changing a status keeps the current filters. | `admin/orders.php` |
| 12 | Safer form reading | The pages read their form fields and link values with the new `readInputText()` helper, so a hand-made request that sends a field as an array (like `email[]=x`) gets the page's normal message instead of a PHP error. 59 such requests were tested on the shop and admin pages: 35 used to fail, now none do. | `config/db.php` and every page with a form or filter |
| 13 | New helpline and all-in-one demo account | The helpline is now **+880 1334331155** on the Support page and in the footer (a `tel:+8801334331155` link). A new seeded customer, Arif Mahmud (`showcase@helia.com`), has a Delivered, a Shipped and a Confirmed order, two verified reviews, one bought product left to review live, one product never bought, and a Resolved and an In Progress ticket, so one login shows every customer feature. | `includes/complaint_helpers.php`, `database.sql` |
| 14 | Courier tracking codes | An order gets a courier tracking code like **`HL-TRK-20261`** the first time the admin marks it **Shipped** (or **Delivered**). The admin sees it in the green message, in the orders list and in the order pop-up, and can search for it. Customers see it on My Orders, Order Details and Track Order, and Track Order finds an order by its number or by its tracking code. | `includes/delivery_helpers.php`, `admin/orders.php`, `order_tracking.php`, `my_orders.php`, `order_details.php`, `complaints.php`, `database.sql` |

Two coupon codes were renamed so they no longer suggest a city-only service: `DHAKA15` is now **`NATIONWIDE15`** and `CTG12` is now **`BANGLADESH12`**.

---

## Earlier Update: The 8 Instructor Changes

| # | Change | What it does | Main files |
|---|---|---|---|
| 1 | Verified-purchase reviews | Only a signed-in customer who has an order with that product (not cancelled) can review it, and only once. Everyone else sees an alert card with a **Sign In to Review** or **Buy this item** button. Every review form is checked again on the server. | `includes/review_helpers.php`, `product_details.php`, `product_reviews.php`, `admin/reviews.php` |
| 2 | Complaints & Support page | `complaints.php` has a complaint form, contact details, an FAQ and the delivery and return policies. Signed-in customers see their tickets and the admin's replies. The admin filters tickets, replies and changes their status. Linked from the menu (**Support**) and the footer. | `complaints.php`, `includes/complaint_helpers.php`, `admin/complaints.php` |
| 3 | Clean copyright | The footer's bottom bar shows only `© 2026 Helia. All rights reserved.` The year comes from `date('Y')`. | `includes/footer.php` |
| 4 | Bullet-point product details | The admin writes one detail per line. The product page shows them as a bullet list, and a line like `Capacity: 1.8 litres` gets a bold label. | `includes/product_helpers.php`, `admin/product_form.php`, `product_details.php` |
| 5 | Product serial numbers | `products.serial_number` is `NOT NULL` and `UNIQUE`. Left blank in the admin form, Helia creates one, like `HL-ELEC-1025`. It shows on product pages, product cards, order pages, receipts and the admin table, and you can search by it. | `includes/product_helpers.php`, `admin/product_form.php`, `admin/products.php`, `products.php`, `search.php` |
| 6 | Bestsellers | The homepage shows the top 4 products by units sold (cancelled orders are ignored), each with a **Bestseller** badge. If fewer than 4 products have sales, the best-rated in-stock products fill the gap. The shop has a **Bestsellers** filter too. | `includes/showcase_helpers.php`, `index.php`, `includes/product_card.php`, `products.php` |
| 7 | Exclusive products | `products.is_exclusive` with an admin switch and badge, an **Exclusive Collection** on the homepage, an **Exclusive** badge on cards and an **Exclusive only** filter in the shop. | `index.php`, `products.php`, `includes/product_card.php`, `admin/product_form.php`, `admin/products.php` |
| 8 | Bigger footer | Five columns: brand and payment badges, Shop by Category, Quick Links, Customer Service, and Store & Contact (email, the **+880 1334331155** helpline as a tap-to-call link, 10:00 AM – 10:00 PM BST and the nationwide delivery chips). It works in Light and Dark mode. | `includes/footer.php`, `assets/css/style.css` |

Two supporting changes make these rules work:

- **A `Cancelled` order status.** Cancelled orders are not counted in sales, reports, bestsellers or customer totals, they do not unlock reviews, and the customer sees a red notice instead of the tracking timeline.
- **Login can send you back.** `login.php?redirect=product_details.php?id=24` returns the customer to the page they came from after signing in. Only safe Helia page names are accepted.

---

## Main Features

**Customers**
- Homepage with live counts, category tiles, Bestsellers, the Exclusive Collection, Trending products and a nationwide delivery promise.
- One shop page (`products.php`) with category, price, stock, Exclusive and Bestseller filters, 5 sort orders, filter chips, live counts and a mobile filter drawer.
- Keyword search on `search.php` (name, details or serial number) and live suggestions in the top search box.
- Product pages with photo, price, serial number, stock badge, low-stock urgency, colour choices, quantity stepper, delivery information, bullet-point details, verified reviews, You May Also Like and Recently Viewed.
- Session cart and wishlist that respect live stock, a quantity stepper, coupons such as `HELIA10`, a delivery area switch and a free delivery progress bar.
- Checkout with delivery area cards and a live total, Cash on Delivery in every district, or a demo bKash / Nagad / Visa payment.
- My Orders, order details with the delivery fee, a 4-step tracking timeline that finds an order by its number or its courier tracking code (like `HL-TRK-20261`), verified reviews, and the Complaints & Support page.
- Register, login, profile, edit profile and a 2-step password reset.

**Admin**
- Dashboard with 4 KPI cards (Net Revenue, Pending Orders, Open Complaints, Total Customers), a Low-Stock Inventory Alert, Action Alerts and 4 Chart.js charts (cancelled orders are left out of sales).
- Products (serial numbers, bullet-point details, Trending and Exclusive switches, photo upload, stock filter), categories and reviews.
- Orders with status tabs, search by order number, tracking code, name or phone, delivery area and fee, and status changes including Cancelled. Marking an order Shipped gives it a tracking code.
- Customers with order counts, total spent, last order and join date.
- Coupons with Live / Expiring soon / Paused / Expired status, usage counts and an On/Off switch.
- Complaints: filter, search by ticket number like `HL-T0005`, reply and change status. A badge next to **Complaints** in the admin menu counts the open tickets.
- Sales reports with filters and PDF export.

---

## How Helia Is Built

Helia is plain PHP with no framework. Every page is one `.php` file that does its work in this order:

```
1. session_start() opens the visitor's session
2. require_once 'config/db.php' connects with PDO and defines e()
3. require_once the helper files the page needs
4. read and check $_GET or $_POST, run prepared SQL, redirect after a POST
5. require_once 'includes/header.php', print the HTML, require_once 'includes/footer.php'
```

Forms use **Post/Redirect/Get**: after a POST, PHP saves a one-time flash message with `setFlash()` and redirects with `header('Location: ...')`, so refreshing never submits a form twice. Admin pages work the same way but start with `require_once 'auth_check.php';` and use `admin/includes/header.php` and `admin/includes/footer.php`.

**Shared helper files**

| File | What it holds |
|---|---|
| `config/db.php` | The PDO connection (`ERRMODE_EXCEPTION`, `FETCH_ASSOC`, `EMULATE_PREPARES` false), local or live settings, the `Asia/Dhaka` time zone and `e()` |
| `includes/brand.php` | The inline SVG logo and the 6 category icons |
| `includes/header.php`, `includes/footer.php` | The top bar, menu, Categories dropdown, search box with live suggestions, flash messages and the five-column footer |
| `includes/ui_helpers.php` | `renderEmptyState()` for friendly empty pages |
| `includes/user_auth.php` | The guard for customer-only pages |
| `includes/product_helpers.php` | Stock badges, colour swatches, product photos, bullet-point details, serial numbers and stars |
| `includes/product_card.php` | One product card, used on the homepage, shop, search and product pages |
| `includes/showcase_helpers.php` | Bestsellers and Exclusive products |
| `includes/catalog_helpers.php` | Shop filters, sorting, category counts, filter chips, related products, recently viewed products and search suggestions |
| `includes/cart_helpers.php` | Flash messages, safe return links, the cart, coupons, totals and the checkout steps |
| `includes/delivery_helpers.php` | Delivery areas, fees, the free delivery threshold, the progress bar and the courier tracking codes |
| `includes/review_helpers.php` | The verified-purchase review rule |
| `includes/complaint_helpers.php` | Complaint categories and statuses, ticket numbers, the phone check and the support contacts |

**The one JSON endpoint.** `search_suggest.php?q=kettle` returns `{"results": [...], "search_url": "search.php?q=kettle"}`. `assets/js/main.js` calls it with `fetch()` 220 ms after the visitor stops typing and builds the list with `textContent`, so product names can never inject HTML.

**Session keys**

| Key | What it remembers |
|---|---|
| `user_id`, `user_name` | The signed-in customer |
| `admin_id`, `admin_name` | The signed-in admin |
| `cart` | Products in the cart, like `[24 => ['quantity' => 1, 'color' => '#1D4ED8']]` |
| `wishlist` | Saved product ids |
| `applied_coupon` | The coupon in use |
| `delivery_zone` | `Inside Dhaka` or `Outside Dhaka`, chosen in the cart or at checkout (default `Inside Dhaka`) |
| `recently_viewed` | Up to 8 product ids, newest first |
| `checkout_form`, `checkout_data` | The checkout details, including the delivery area |
| `last_order_id` | The order that was just placed |
| `message`, `message_type` | A one-time flash message |
| `reset_user_id`, `reset_email` | The account resetting its password |

**Delivery rules** (all in `includes/delivery_helpers.php`)

| Stored value | Shown as | Fee | Time |
|---|---|---|---|
| `Inside Dhaka` | Inside Dhaka Metro | BDT 60 | 1 to 2 days |
| `Outside Dhaka` | Outside Dhaka (Nationwide) | BDT 120 | 2 to 5 days |

- `getFreeDeliveryThreshold()` returns `2000`. When the cart subtotal, before any coupon, is BDT 2,000 or more, `calculateShippingFee()` returns 0.
- `orders.total_amount` = subtotal − coupon discount + `orders.shipping_fee`. So any page can work out the discount as items total + `shipping_fee` − `total_amount`.
- Cash on Delivery works in every district.
- A tracking code is `HL-TRK-` plus 5 random digits. `createTrackingCode()` checks the `orders` table so no two orders share one, and `assignTrackingCode()` gives an order its code the first time it is marked Shipped or Delivered. The code never changes after that.

**Shop links.** Every filter is a plain link, so a filtered view can be bookmarked or shared:

| Link | What it shows |
|---|---|
| `products.php?category=2` | Sports & Fitness |
| `products.php?min_price=1000&max_price=3000` | BDT 1,000 to 3,000 |
| `products.php?in_stock=1&exclusive=1` | Exclusive products that are in stock |
| `products.php?bestseller=1` | The 4 bestsellers |
| `products.php?search=pen&sort=price_asc` | Products named "pen", cheapest first |

The sort values are `newest`, `price_asc`, `price_desc` and `top_rated`. **Featured** is the default and is left out of the link.

---

## Technology

| Layer | Tools |
|---|---|
| Frontend | HTML5, CSS3 with Light/Dark design tokens, Bootstrap 5.3.3, Bootstrap Icons 1.11.3, inline SVG, JavaScript (`fetch`, `AbortController`), Chart.js 4.4.1, jsPDF 2.5.1 + AutoTable 3.8.2 |
| Backend | PHP 8.2, PDO with prepared statements, sessions, one small JSON endpoint |
| Database | MySQL / MariaDB 10.4, InnoDB, utf8mb4 |
| Server | Apache (XAMPP locally, InfinityFree online) |

Our own CSS and JavaScript files are linked with `?v=5` so browsers load the newest copy after an update.

---

## Database (9 Tables)

| Table | What it stores | Important columns and rules |
|---|---|---|
| `admins` | Admin accounts | `email` is UNIQUE. `password` is a hash. |
| `users` | Customer accounts | `email` is UNIQUE. `phone`, `address`, `created_at` (shown as the join date) |
| `categories` | Product groups | `name`. 6 are seeded. |
| `products` | Everything the shop sells | `category_id` (FK), `serial_number` (NOT NULL, UNIQUE), `description` (one detail per line), `price` DECIMAL(10,2), `stock`, `color_variants`, `image`, `is_trending`, `is_exclusive` |
| `coupons` | Discount codes | `code` (UNIQUE), `discount_percent`, `expiry_date`, `is_active` |
| `orders` | One row per order | `user_id` (FK, empty for guests), `customer_name`, `phone`, `shipping_address`, `payment_method`, `coupon_code`, `status` ENUM('Pending','Confirmed','Shipped','Delivered','Cancelled'), **`delivery_zone` ENUM('Inside Dhaka','Outside Dhaka')**, **`shipping_fee` DECIMAL(10,2)**, **`tracking_code`** (UNIQUE, empty until the order ships), `total_amount`, `created_at` |
| `order_items` | Products inside each order | `order_id` (FK, CASCADE), `product_id` (FK, SET NULL), `quantity`, `price` at the time of buying, `color` |
| `reviews` | Star ratings and comments | `product_id` (FK, CASCADE), `user_id` (FK, SET NULL), `rating` with `CHECK (rating between 1 and 5)`, UNIQUE (`product_id`, `user_id`) |
| `complaints` | Support tickets | `user_id` (FK, empty for guests), `order_code`, `category` ENUM, `subject`, `message`, `status` ENUM('Open','In Progress','Resolved'), `admin_reply`, `updated_at` |

**Seed data in `database.sql`:** 1 admin, 13 customers (one of them the all-in-one presentation demo account), 6 categories, 24 products (6 exclusive, 7 trending, 3 low in stock, 2 out of stock, all with serial numbers), 4 coupons (`HELIA10`, `NATIONWIDE15`, `SPORTS20`, `BANGLADESH12`), 25 orders (17 Inside Dhaka and 8 Outside Dhaka; 24 are over BDT 2,000 so their `shipping_fee` is 0.00, and #25 paid the BDT 60 Inside Dhaka fee; the 20 Shipped and Delivered orders have a tracking code such as `HL-TRK-20261`), 48 order items, 26 reviews (all from verified buyers) and 10 complaints.

Serial numbers follow `HL-` + category code + `-` + (1000 + product id). The category codes are `ELEC`, `SPRT`, `FASH`, `HOME`, `BOOK` and `HLTH`, and `GENL` is used for any other category.

---

## Run Locally on XAMPP

1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Put the project in `C:\xampp\htdocs\helia\`.
3. Open `http://localhost/phpmyadmin`, create a database named `helia_db` with `utf8mb4_general_ci`, open its **Import** tab, choose `database.sql` and click **Go**.
4. Open `http://localhost/helia/`. The demo logins are listed in section 7 of [TEAM_PROJECT_GUIDE.md](TEAM_PROJECT_GUIDE.md). For the presentation, use the all-in-one demo account below.

On localhost, `config/db.php` uses host `localhost`, database `helia_db`, user `root` and an empty password, which is the XAMPP default. To change these, or to set the live InfinityFree details, create `config/env.php`. It is listed in `.gitignore`, so real passwords never reach GitHub:

```php
<?php
return [
    'LOCAL_HOST' => 'localhost',
    'LOCAL_NAME' => 'helia_db',
    'LOCAL_USER' => 'root',
    'LOCAL_PASS' => '',
    'LIVE_HOST' => '',
    'LIVE_NAME' => '',
    'LIVE_USER' => '',
    'LIVE_PASS' => '',
    'ADMIN_EMAIL' => '',
    'ADMIN_PASS' => '',
];
```

`ADMIN_EMAIL` and `ADMIN_PASS` are only used when the `admins` table is empty, to create the first admin.

---

## All-in-One Presentation Demo Account

One seeded customer shows every customer feature in a single login, so nobody has to switch accounts or prepare orders on presentation day.

| Item | Value |
|---|---|
| Email | `showcase@helia.com` |
| Password | `admin123` (the same demo password as every seeded account, saved as a bcrypt hash) |
| Customer | Arif Mahmud, 01711223344, House 14, Road 7, Dhanmondi, Dhaka |
| Order #23 | **Delivered**: Trimmer, Sneakers and Frying Pan, `HELIA10` coupon, bKash, BDT 5,877.00, tracking code `HL-TRK-39507` |
| Order #24 | **Shipped** (in transit): Smartwatch and Box Set, 2 items, Cash on Delivery, BDT 6,840.00, tracking code **`HL-TRK-20261`** |
| Order #25 | **Confirmed**: Leather Wallet, Nagad, BDT 1,250 + BDT 60 delivery = BDT 1,310.00, no tracking code until it ships |
| Reviewed products | Rechargeable Beard & Hair Trimmer (5 stars) and Canvas Low-Top Sneakers (4 stars) |
| Bought but not reviewed | Non-Stick Granite Frying Pan (26cm), kept free for a live review |
| Never bought | Stainless Steel Electric Kettle (1.8L), which shows the verified-buyer-only card |
| Support tickets | `HL-T0009` Resolved with an admin reply (order #23) and `HL-T0010` In Progress, still waiting for a reply (order #24) |
| Helpline on the site | **+880 1334331155**, a `tel:+8801334331155` link on the Support page and in the footer |

These order and ticket numbers come from a fresh import of `database.sql`.

**Showcase flow:**

1. Sign in at `login.php`. The header greets **Arif**, and the profile shows the phone number and the Dhanmondi address.
2. Open **My Orders**: three orders with three different badges, #25 Confirmed, #24 Shipped and #23 Delivered. The tracking codes of #24 and #23 show under their order numbers.
3. Click **Track** on #24. The progress line stops two-thirds along at **Shipped**: "Your order is on the way.", with "Tracking code HL-TRK-20261" under it. Then type `HL-TRK-20261` (or `hl-trk-20261`) in the Track Order box: it finds the same parcel without the order number.
4. Open order #23: three products with serial numbers, the `HELIA10` discount (BDT 653.00 off BDT 6,530.00) and **FREE** delivery. Then open #25 to show a paid delivery fee: BDT 1,250 + BDT 60 Inside Dhaka = BDT 1,310.00.
5. Open the Trimmer (`product_details.php?id=14`). Arif's 5-star review has a **Verified Purchase** badge, and the review card says "Thanks, you have already reviewed this item".
6. Open the Frying Pan (`product_details.php?id=9`). The review form is open because Arif bought it. Post a review live: it appears straight away with the badge.
7. Open the Electric Kettle (`product_details.php?id=15`). Arif never bought it, so the card says "You are not eligible to review this item" and offers **Buy this item**.
8. Open **Support** and point out the **+880 1334331155** helpline. Under **My Complaints**, `HL-T0009` shows the admin's reply and `HL-T0010` shows "Waiting for a reply from our team."
9. In the admin panel, open **Complaints**, reply to `HL-T0010` and mark it **Resolved**. Refresh Arif's Support page to show the reply.
10. Optional: in **Admin > Orders**, change #25 to **Shipped**. The green message gives its new tracking code (`HL-TRK-` and 5 random digits). Track #25 again by that code. **Admin > Customers** lists Arif with 3 orders and BDT 14,027.00 spent.

To reset the account after a rehearsal, import `database.sql` again (Option A below). This removes the live review, the admin reply, the tracking code #25 got and any test orders. To add the account without re-importing, run Steps 3 and 4 below.

---

## Updating an Existing Database

**Option A: fresh import (recommended for the demo).** Import `database.sql` again. It starts with `DROP TABLE IF EXISTS` for all 9 tables, so it **replaces everything in those tables** with the seed data.

**Option B: keep your current data.** Select `helia_db` in phpMyAdmin, open the **SQL** tab and run the steps your database still needs. All four steps were tested on copies of the older `database.sql` files, and the result has exactly the same structure as a fresh import.

**Step 1: only if your database is older than the 8 instructor changes** (it has no `complaints` table and no `products.serial_number`):

```sql
SET NAMES utf8mb4;

ALTER TABLE `orders`
  MODIFY `status` enum('Pending','Confirmed','Shipped','Delivered','Cancelled') DEFAULT 'Pending';

ALTER TABLE `products`
  ADD `serial_number` varchar(50) DEFAULT NULL AFTER `category_id`,
  ADD `is_exclusive` tinyint(1) NOT NULL DEFAULT 0 AFTER `is_trending`;

UPDATE `products`
SET `serial_number` = CONCAT('HL-', CASE `category_id` WHEN 1 THEN 'ELEC' WHEN 2 THEN 'SPRT' WHEN 3 THEN 'FASH' WHEN 4 THEN 'HOME' WHEN 5 THEN 'BOOK' WHEN 6 THEN 'HLTH' ELSE 'GENL' END, '-', 1000 + `id`);

UPDATE `products` SET `is_exclusive` = 1 WHERE `id` IN (5, 17, 19, 21, 23, 24);

ALTER TABLE `products`
  MODIFY `serial_number` varchar(50) NOT NULL,
  ADD UNIQUE KEY `serial_number` (`serial_number`);

ALTER TABLE `reviews`
  ADD `user_id` int(11) DEFAULT NULL AFTER `product_id`,
  ADD UNIQUE KEY `product_user` (`product_id`,`user_id`),
  ADD KEY `user_id` (`user_id`),
  DROP KEY `product_id`,
  ADD CONSTRAINT `reviews_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

UPDATE `reviews`
JOIN (
  SELECT MIN(`r`.`id`) AS `review_id`, `u`.`id` AS `buyer_id`
  FROM `reviews` `r`
  JOIN `users` `u` ON `u`.`name` = `r`.`user_name`
  JOIN `order_items` `oi` ON `oi`.`product_id` = `r`.`product_id`
  JOIN `orders` `o` ON `o`.`id` = `oi`.`order_id` AND `o`.`user_id` = `u`.`id` AND `o`.`status` <> 'Cancelled'
  GROUP BY `r`.`product_id`, `u`.`id`
) `verified` ON `verified`.`review_id` = `reviews`.`id`
SET `reviews`.`user_id` = `verified`.`buyer_id`;

CREATE TABLE `complaints` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(30) DEFAULT '',
  `order_code` varchar(20) DEFAULT NULL,
  `category` enum('Delivery Delay','Product Issue','Payment Query','Return & Refund','General Feedback') NOT NULL DEFAULT 'General Feedback',
  `subject` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `status` enum('Open','In Progress','Resolved') NOT NULL DEFAULT 'Open',
  `admin_reply` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `status` (`status`),
  CONSTRAINT `complaints_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
```

What Step 1 does to existing rows:

- Every product gets a serial number like `HL-SPRT-1024`, and the 6 seeded exclusive products are flagged.
- A review is linked to a customer only when a customer with the same name bought that product. Other old reviews stay unlinked and show as **Legacy Review** in the admin panel.
- Old product descriptions keep their text. Edit them in the admin form, one point per line, to get the bullet list.
- It does not add the 8 sample complaints. Import `database.sql` if you want them.

**Step 2: the nationwide delivery update** (every database that has no `orders.delivery_zone` column yet):

```sql
ALTER TABLE `orders`
  ADD COLUMN `delivery_zone` enum('Inside Dhaka','Outside Dhaka') NOT NULL DEFAULT 'Inside Dhaka' AFTER `payment_method`,
  ADD COLUMN `shipping_fee` decimal(10,2) NOT NULL DEFAULT 0.00 AFTER `delivery_zone`;

UPDATE `orders` SET `delivery_zone` = 'Outside Dhaka' WHERE `shipping_address` NOT LIKE '%Dhaka%';

UPDATE `coupons` SET `code` = 'NATIONWIDE15' WHERE `code` = 'DHAKA15';
UPDATE `coupons` SET `code` = 'BANGLADESH12' WHERE `code` = 'CTG12';
UPDATE `orders` SET `coupon_code` = 'NATIONWIDE15' WHERE `coupon_code` = 'DHAKA15';
UPDATE `orders` SET `coupon_code` = 'BANGLADESH12' WHERE `coupon_code` = 'CTG12';

UPDATE `complaints`
SET `message` = REPLACE(`message`, 'DHAKA15', 'NATIONWIDE15'),
    `admin_reply` = REPLACE(`admin_reply`, 'DHAKA15', 'NATIONWIDE15'),
    `updated_at` = `updated_at`
WHERE `message` LIKE '%DHAKA15%' OR `admin_reply` LIKE '%DHAKA15%';

UPDATE `complaints`
SET `subject` = 'Delivery time and COD for Sylhet',
    `message` = 'I live in Zindabazar, Sylhet and would love to order the Bangla Classic Literature Box Set as a gift for my sister. How many days does nationwide courier delivery take to Sylhet, and can I still pay with Cash on Delivery outside Dhaka?',
    `updated_at` = `updated_at`
WHERE `subject` = 'Please add Sylhet to your delivery areas';
```

What Step 2 does to existing rows:

- Adds `orders.delivery_zone` and `orders.shipping_fee`. Old orders whose address does not mention Dhaka are marked `Outside Dhaka`. Old orders keep `shipping_fee` 0.00, so their totals do not change.
- Renames the coupons `DHAKA15` and `CTG12` to `NATIONWIDE15` and `BANGLADESH12`, in the coupons table and in old orders.
- Updates the coupon name inside old complaint messages and replaces the old "add Sylhet to your delivery areas" sample complaint with a nationwide delivery question. `updated_at` = `updated_at` keeps the complaint dates as they were.

**Step 3: add the all-in-one presentation demo account** (after Step 2, on a database that has no `showcase@helia.com` account yet):

```sql
SET NAMES utf8mb4;
SET time_zone = '+00:00';
START TRANSACTION;

INSERT INTO `users` (`name`, `email`, `password`, `created_at`, `phone`, `address`) VALUES
('Arif Mahmud', 'showcase@helia.com', '$2y$10$3fSSAE1ABkZmHEUnW04SRuRaA1TZvhNLLecJXdmpLXz8TgV3lyqQe', '2026-11-02 10:20:00', '01711223344', 'House 14, Road 7, Dhanmondi, Dhaka');
SET @showcase_user = LAST_INSERT_ID();

INSERT INTO `orders` (`user_id`, `customer_name`, `total_amount`, `coupon_code`, `status`, `created_at`, `phone`, `shipping_address`, `payment_method`, `delivery_zone`, `shipping_fee`) VALUES
(@showcase_user, 'Arif Mahmud', 5877.00, 'HELIA10', 'Delivered', '2026-11-24 05:35:00', '01711223344', 'House 14, Road 7, Dhanmondi, Dhaka', 'bKash', 'Inside Dhaka', 0.00);
SET @showcase_delivered_order = LAST_INSERT_ID();

INSERT INTO `orders` (`user_id`, `customer_name`, `total_amount`, `coupon_code`, `status`, `created_at`, `phone`, `shipping_address`, `payment_method`, `delivery_zone`, `shipping_fee`) VALUES
(@showcase_user, 'Arif Mahmud', 6840.00, NULL, 'Shipped', '2026-12-06 08:20:00', '01711223344', 'House 14, Road 7, Dhanmondi, Dhaka', 'Cash on Delivery', 'Inside Dhaka', 0.00);
SET @showcase_shipped_order = LAST_INSERT_ID();

INSERT INTO `orders` (`user_id`, `customer_name`, `total_amount`, `coupon_code`, `status`, `created_at`, `phone`, `shipping_address`, `payment_method`, `delivery_zone`, `shipping_fee`) VALUES
(@showcase_user, 'Arif Mahmud', 1310.00, NULL, 'Confirmed', '2026-12-09 13:45:00', '01711223344', 'House 14, Road 7, Dhanmondi, Dhaka', 'Nagad', 'Inside Dhaka', 60.00);
SET @showcase_confirmed_order = LAST_INSERT_ID();

INSERT INTO `order_items` (`order_id`, `product_id`, `quantity`, `price`, `color`) VALUES
(@showcase_delivered_order, (SELECT `id` FROM `products` WHERE `serial_number` = 'HL-HLTH-1014'), 1, 2190.00, '#1F2937'),
(@showcase_delivered_order, (SELECT `id` FROM `products` WHERE `serial_number` = 'HL-FASH-1011'), 1, 2890.00, '#F8F9FA'),
(@showcase_delivered_order, (SELECT `id` FROM `products` WHERE `serial_number` = 'HL-HOME-1009'), 1, 1450.00, '#7C2D12'),
(@showcase_shipped_order, (SELECT `id` FROM `products` WHERE `serial_number` = 'HL-ELEC-1016'), 1, 4990.00, '#212529'),
(@showcase_shipped_order, (SELECT `id` FROM `products` WHERE `serial_number` = 'HL-BOOK-1019'), 1, 1850.00, ''),
(@showcase_confirmed_order, (SELECT `id` FROM `products` WHERE `serial_number` = 'HL-FASH-1005'), 1, 1250.00, '#1F1F1F');

INSERT INTO `reviews` (`product_id`, `user_id`, `user_name`, `rating`, `comment`, `created_at`) VALUES
((SELECT `id` FROM `products` WHERE `serial_number` = 'HL-HLTH-1014'), @showcase_user, 'Arif Mahmud', 5, 'Sharp blades and the 20 length settings make neat beard lines really easy. The charging cable was missing from my box at first, but Helia support sent one the next day. One charge lasts me more than a week of quick trims.', '2026-11-28 15:10:00'),
((SELECT `id` FROM `products` WHERE `serial_number` = 'HL-FASH-1011'), @showcase_user, 'Arif Mahmud', 4, 'Comfortable straight out of the box, and the rubber sole grips well on wet Dhanmondi roads. The canvas breathes nicely in the heat. They run slightly small, so check the size chart before you order.', '2026-12-01 12:40:00');

INSERT INTO `complaints` (`user_id`, `name`, `email`, `phone`, `order_code`, `category`, `subject`, `message`, `status`, `admin_reply`, `created_at`, `updated_at`) VALUES
(@showcase_user, 'Arif Mahmud', 'showcase@helia.com', '01711223344', CAST(@showcase_delivered_order AS CHAR), 'Product Issue', 'USB charging cable missing from the trimmer box', 'My Rechargeable Beard & Hair Trimmer arrived today with both guide combs and the cleaning brush, but the USB charging cable is missing from the box. The sneakers and the frying pan in the same order are fine. Could you please send the cable?', 'Resolved', 'Hi Arif, we are sorry about the missing cable. A new USB charging cable has been handed to our Dhanmondi rider and will reach you by 6 PM today, free of charge. If anything else comes up, please call our helpline on +880 1334331155.', '2026-11-26 14:05:00', '2026-11-27 05:30:00'),
(@showcase_user, 'Arif Mahmud', 'showcase@helia.com', '01711223344', CAST(@showcase_shipped_order AS CHAR), 'Delivery Delay', 'Can my shipped order arrive before I travel?', 'My smartwatch and the Bangla classics box set were shipped on 7 December, but nobody has called me about delivery yet. I am travelling to Sylhet next week, so could the rider bring the parcel to House 14, Road 7, Dhanmondi before then? I will keep the cash ready.', 'In Progress', NULL, '2026-12-09 04:30:00', '2026-12-09 06:10:00');

COMMIT;

SELECT CONCAT('Order #', `id`) AS `showcase_record`, `status` FROM `orders` WHERE `user_id` = @showcase_user
UNION ALL
SELECT CONCAT('Ticket HL-T', LPAD(`id`, 4, '0')), `status` FROM `complaints` WHERE `user_id` = @showcase_user;
```

What Step 3 does:

- Adds the customer Arif Mahmud (`showcase@helia.com`) with 3 orders, 6 order items, 2 reviews and 2 support tickets. No existing row changes.
- Each new row is linked with `LAST_INSERT_ID()`, and products are found by serial number, so it also works when your database already has extra customers or orders.
- On a database that matches the seed, the new rows get the same numbers as a fresh import (orders #23 to #25, tickets `HL-T0009` and `HL-T0010`). If your database has extra orders or tickets, the numbers are higher. The last `SELECT` lists the numbers your database gave them.

**Step 4: add courier tracking codes** (after Step 3, on a database whose `orders` table has no `tracking_code` column yet):

```sql
SET time_zone = '+00:00';

ALTER TABLE `orders`
  ADD `tracking_code` VARCHAR(20) DEFAULT NULL AFTER `shipping_fee`,
  ADD UNIQUE KEY `tracking_code` (`tracking_code`);

UPDATE `orders`
SET `tracking_code` = CASE `created_at`
  WHEN '2026-06-04 04:24:00' THEN 'HL-TRK-48213'
  WHEN '2026-06-21 13:05:00' THEN 'HL-TRK-73590'
  WHEN '2026-07-03 15:40:00' THEN 'HL-TRK-31846'
  WHEN '2026-07-15 08:12:00' THEN 'HL-TRK-65102'
  WHEN '2026-07-28 05:30:00' THEN 'HL-TRK-27459'
  WHEN '2026-08-06 14:18:00' THEN 'HL-TRK-84376'
  WHEN '2026-08-14 10:45:00' THEN 'HL-TRK-19634'
  WHEN '2026-08-29 03:50:00' THEN 'HL-TRK-56918'
  WHEN '2026-09-08 12:22:00' THEN 'HL-TRK-42087'
  WHEN '2026-09-19 07:05:00' THEN 'HL-TRK-68741'
  WHEN '2026-09-27 16:10:00' THEN 'HL-TRK-35270'
  WHEN '2026-10-05 06:40:00' THEN 'HL-TRK-79315'
  WHEN '2026-10-13 11:25:00' THEN 'HL-TRK-23968'
  WHEN '2026-10-22 04:15:00' THEN 'HL-TRK-61407'
  WHEN '2026-10-30 14:55:00' THEN 'HL-TRK-47852'
  WHEN '2026-10-26 09:35:00' THEN 'HL-TRK-15693'
  WHEN '2026-11-16 05:20:00' THEN 'HL-TRK-58024'
  WHEN '2026-11-17 13:48:00' THEN 'HL-TRK-86139'
  WHEN '2026-11-24 05:35:00' THEN 'HL-TRK-39507'
  WHEN '2026-12-06 08:20:00' THEN 'HL-TRK-20261'
END
WHERE `status` IN ('Shipped', 'Delivered');

UPDATE `orders`
SET `tracking_code` = CONCAT('HL-TRK-', 90000 + `id`)
WHERE `status` IN ('Shipped', 'Delivered') AND `tracking_code` IS NULL;

SELECT CONCAT('Order #', `id`) AS `order_number`, `status`, `tracking_code`
FROM `orders`
WHERE `tracking_code` IS NOT NULL
ORDER BY `id`;
```

What Step 4 does:

- Adds `orders.tracking_code` (`VARCHAR(20)`, empty by default) with a UNIQUE key, so no two orders can ever share a code.
- Gives every seeded Shipped or Delivered order the same code as a fresh import, for example `HL-TRK-20261` for the demo account's shipped order. The orders are found by the exact time they were placed, so the codes land on the right orders even when your order numbers are different. `SET time_zone = '+00:00'` makes those times match the way `database.sql` saved them.
- Any other order that is already Shipped or Delivered gets `HL-TRK-` followed by 90000 plus its order number (`HL-TRK-90026` for order #26), so every parcel on its way has a code. The seeded codes are all below 90000, so they never clash, and the admin page checks the table before it uses a new code. Pending and Confirmed orders get their code when the admin ships them.
- The last `SELECT` lists every order that now has a code.

Run each step only once. A second run stops at the first change that already exists, with an error like `Duplicate column name 'delivery_zone'`, and nothing else changes. For Step 3 the error is `Duplicate entry 'showcase@helia.com' for key 'email'`, and for Step 4 it is `Duplicate column name 'tracking_code'`.

---

## Project Structure

```
helia/
├── index.php, products.php, search.php, search_suggest.php, product_details.php
├── categories.php (redirects to products.php?category=...)
├── cart.php, wishlist.php, checkout.php, payment.php, order_confirmation.php
├── my_orders.php, order_details.php, order_tracking.php, product_reviews.php
├── complaints.php
├── register.php, login.php, logout.php, profile.php, edit_profile.php, forgot_password.php
├── 404.php, .htaccess, database.sql
├── admin/
│   ├── index.php, products.php, product_form.php, categories.php, orders.php
│   ├── customers.php, coupons.php, reviews.php, complaints.php, reports.php
│   ├── login.php, logout.php, auth_check.php
│   ├── includes/ (header.php, footer.php)
│   └── assets/ (style.css, script.js)
├── includes/
│   ├── header.php, footer.php, brand.php, account_sidebar.php, ui_helpers.php, user_auth.php
│   ├── product_helpers.php, product_card.php, catalog_helpers.php, showcase_helpers.php
│   ├── cart_helpers.php, delivery_helpers.php
│   └── review_helpers.php, complaint_helpers.php
├── assets/ (css/theme.css, css/style.css, js/main.js)
├── config/ (db.php, env.php is git-ignored)
└── uploads/ (product photos)
```

---

## Security

- Every query that uses input runs through PDO prepared statements, with `PDO::ATTR_EMULATE_PREPARES` set to `false`. Search words are escaped for `LIKE` with `addcslashes()`, so `%` and `_` are searched as plain characters.
- Every value printed into HTML goes through `e()`, which wraps `htmlspecialchars()`. The live search builds its list with `textContent`, and `search_suggest.php` sends JSON with `JSON_HEX_TAG`, `JSON_HEX_AMP`, `JSON_HEX_APOS` and `JSON_HEX_QUOT` plus the `X-Content-Type-Options: nosniff` header.
- Shop filters are checked before use: the category must exist, prices must be numbers and the sort must be one of the 5 known values. Order statuses come from a fixed list and ids must be digits.
- Form fields and link values are only used when they are plain text. The shop and admin pages read them with `readInputText()` from `config/db.php`, and the helpers that receive a whole array (the shop filters, the order filters and the old `categories.php` link) make the same `is_string()` check. A value sent as an array (like `?id[]=1` or `email[]=x`) is treated as empty, so the page shows its normal message instead of a PHP error. The product photo upload also checks that exactly one file was sent.
- The delivery area is checked with `isValidDeliveryZone()`, and the fee is always worked out again on the server in `payment.php`, so a changed form cannot lower it.
- Passwords are stored with `password_hash()` and checked with `password_verify()`. The session ID is renewed after login.
- The review rule is enforced on the server in `submitVerifiedReview()`, and the database adds a UNIQUE key on (`product_id`, `user_id`), so hidden or edited forms cannot get around it.
- Order statuses, delivery areas, complaint categories and complaint statuses are checked against fixed lists in PHP and stored in `ENUM` columns.
- Admin pages require `admin/auth_check.php`. Database passwords live in the git-ignored `config/env.php`.
