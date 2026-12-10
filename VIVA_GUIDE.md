# Aditya: Admin Dashboard & Management
## Viva Guide for the Helia Admin Panel, Database and Configuration

Read `TEAM_PROJECT_GUIDE.md` first for the big picture. This guide covers only my part.

---

## 1. My Role in Simple Words

*You can say this directly to the instructor:*

> "I built the admin side of Helia, which is the private control room for the shop owner. After a secure login, the dashboard shows four KPI cards (Net Revenue, Pending Orders, Open Complaints and Total Customers), a Low-Stock Inventory Alert with Restock buttons, Action Alerts for work that is waiting, and four live Chart.js charts, including Monthly Revenue and Sales by Category. From the admin panel the owner can add, edit and delete products with real photo uploads, give every product a unique serial number (or let the form make one), mark products as Trending or Exclusive, manage categories, see every customer with their orders and spending, switch coupons on or off and see which ones are live, expiring or expired, search and filter orders and update their status (including Cancelled), answer customer complaints and export a sales report as a PDF. I also designed the 9-table MySQL database with its seed data, including each order's delivery area and delivery fee for our nationwide delivery, and wrote `config/db.php`, which connects to the right database automatically on XAMPP and on our live InfinityFree site."

---

## 2. Exact Files I Worked On

| File | What it does, in plain English |
|---|---|
| `admin/login.php` | The admin sign-in page. Checks email and password against the `admins` table. |
| `admin/auth_check.php` | A tiny guard file placed at the top of every admin page. No admin login means you are sent back to the login page. |
| `admin/logout.php` | Clears the whole session and returns to the login page. |
| `admin/index.php` | The **Dashboard**: 4 KPI cards (Net Revenue, Pending Orders, Open Complaints, Total Customers), a Low-Stock Inventory Alert, Action Alerts and 4 charts. Cancelled orders are left out of the money numbers, and Net Revenue also leaves out delivery fees. |
| `admin/products.php` | Lists all products with their serial numbers. Filters by name or serial number, category, stock level and highlight (Exclusive or Trending). Deletes a product and its photo file. |
| `admin/product_form.php` | One form for both **Add Product** and **Edit Product**: safe photo upload into `uploads/`, a serial number that is made automatically when the box is blank, product details written one point per line, and the Trending and Exclusive switches. |
| `admin/categories.php` | Add, rename and delete categories on one page. |
| `admin/orders.php` | Lists every order with status tabs (each with a count), a search box for the order ID, tracking code, customer name or phone, and a "this customer only" filter. Changes the status (including **Cancelled**), gives an order its courier tracking code when it is first marked Shipped or Delivered, and keeps your filters afterwards. Shows the delivery area and fee, and full details with each product's serial number in a pop-up window. |
| `admin/customers.php` | **New.** Every registered customer with their phone, number of orders, total spent, last order and join date. Search by name, email or phone, sort four ways, and open one customer's orders in one click. |
| `admin/coupons.php` | Add, edit and delete coupon codes. Each coupon shows a status (Live, Expiring soon, Paused or Expired), how many orders used it, and an On / Off switch that saves as soon as you click it. |
| `admin/complaints.php` | **Complaints Management**: status cards, filters and search, then a pop-up to reply to the customer and set the status (Open, In Progress or Resolved). |
| `admin/reports.php` | A sales report filtered by status and date, exported as a PDF. Cancelled orders are listed but not added to the revenue. |
| `admin/includes/header.php` | The admin layout: left sidebar menu (with **Customers**, and a badge counting open complaints), top bar, theme button, flash messages. |
| `admin/includes/footer.php` | Closes the layout and loads Bootstrap's JavaScript and `assets/script.js`. |
| `admin/assets/style.css` | Admin-only styles: sidebar, top bar, stat cards, chart boxes, the low-stock list, action alerts, order status tabs, customer avatars, login page. |
| `admin/assets/script.js` | The Light/Dark button for the admin panel (it tells the charts to redraw in the new colours), and a small helper that sends a form as soon as a `data-auto-submit` switch or menu changes. |
| `config/db.php` | Connects to the database (local or live), sets Bangladesh time, creates the default admin if needed, and defines the `e()` safety helper. |
| `uploads/` | The folder where product photos are saved. It now holds 24 photos. |
| `database.sql` | The full database: 9 tables, keys, links and all the seed data, including each order's delivery area and delivery fee and the all-in-one presentation demo account (section 8). It drops and recreates the tables, so it can be imported again at any time. |

`admin/reviews.php` also lives in the admin panel, but it is Rahela's page. It uses my header, footer and `auth_check.php`.

---

## 3. Features I Built

**Security and setup**
- Admin login with hashed passwords (`password_verify()`) and a new session ID after login (`session_regenerate_id(true)`).
- Every admin page is protected by `auth_check.php`.
- One config file that works on XAMPP and online without editing. The real passwords live in `config/env.php`, which `.gitignore` keeps off GitHub.
- If the `admins` table is ever empty, the first admin is created from `ADMIN_EMAIL` and `ADMIN_PASS` in `config/env.php`.

**Dashboard (`admin/index.php`)**
- 4 KPI cards: **Net Revenue** (money from orders that are not cancelled, minus delivery fees, with the average order), **Pending Orders**, **Open Complaints** and **Total Customers** (with new customers this month). Each card links to the page where you act on it.
- **Low-Stock Inventory Alert:** the products with 5 or fewer units left, emptiest first, each with a **Restock** button that opens the product form at the stock box.
- **Action Alerts:** a short to-do list of pending orders to confirm, confirmed orders to ship, open complaints, out-of-stock products and coupons that expire within 30 days, each with a button that opens the right page.
- **Monthly Revenue (BDT)**: a bar chart for up to the last 12 months. The current month's bar is marigold.
- **Orders by Status**: a doughnut chart of Pending, Confirmed, Shipped, Delivered and Cancelled (red).
- **Sales by Category (BDT)**: a doughnut chart coloured with each category's own brand colour.
- **Top Selling Products (Units Sold)**: a sideways bar chart of the top 5.
- The charts redraw in the right colours when you switch Light/Dark mode.

**Management pages (full CRUD)**
CRUD means **C**reate, **R**ead, **U**pdate, **D**elete: the four basic things you do with data.
- **Products:** create, list with filters, edit and delete. Real image upload with 4 safety checks. Colour picker for colour variants. A unique serial number for every product, made automatically when left blank. Product details typed one point per line, with a live bullet preview. "Mark as Trending" and "Mark as Exclusive" switches.
- **Categories:** create, list with product counts, rename and delete.
- **Coupons:** create, list, edit and delete. Status badges **Live**, **Expiring soon** (30 days or fewer), **Paused** and **Expired**, a note like "Expires in 21 days", a **Used** count, and an **On / Off** switch that saves straight away.
- **Orders:** status tabs with counts, search by order ID (`#19`), customer name or phone, a filter for one customer's orders, a status change (including **Cancelled**) that keeps your filters, the delivery area in the list, and the delivery fee in the details pop-up (a Bootstrap modal).
- **Customers:** a read-only list of registered customers with their order count, total spent, last order and join date, a search box, four sort orders and a **View orders** button.
- **Complaints:** status cards, filters by status and category, search by name, email, phone, subject, order number or ticket number (like `HL-T0005`), and a reply pop-up that also changes the status.
- **Reports:** filter by status and dates, see totals and export a **PDF**.

**Database**
- 9 tables with primary keys, foreign keys, UNIQUE rules (including product serial numbers and one review per customer per product), ENUMs for order status, delivery area and complaint status, and a CHECK for ratings.
- Seed data: 13 Bangladeshi customers (one is the all-in-one presentation demo account), 6 categories, 24 products with photos and serial numbers (6 of them exclusive), 4 coupons (`HELIA10`, `NATIONWIDE15`, `SPORTS20`, `BANGLADESH12`), 25 orders (17 Inside Dhaka and 8 Outside Dhaka), 48 order items, 26 verified reviews and 10 complaints.

---

## 4. How My Code Works (Step-by-Step)

### 4.1 `config/db.php`: local and live auto-detection

Every page in Helia loads this file first. It does 4 jobs.

**Job 1: Pick the right database.** PHP loads the private settings file `config/env.php` (if it exists) and reads the server name from `$_SERVER['SERVER_NAME']`.

```php
$envFile = __DIR__ . '/env.php';
$env = file_exists($envFile) ? require $envFile : [];

$serverName = $_SERVER['SERVER_NAME'] ?? 'localhost';
$isLocal = in_array($serverName, ['localhost', '127.0.0.1', '::1']);

if ($isLocal) {
    $host   = $env['LOCAL_HOST'] ?? 'localhost';
    $dbName = $env['LOCAL_NAME'] ?? 'helia_db';
    $dbUser = $env['LOCAL_USER'] ?? 'root';
    $dbPass = $env['LOCAL_PASS'] ?? '';
} else {
    $host   = $env['LIVE_HOST'] ?? '';
    $dbName = $env['LIVE_NAME'] ?? '';
    $dbUser = $env['LIVE_USER'] ?? '';
    $dbPass = $env['LIVE_PASS'] ?? '';
}
```

- On XAMPP the server name is `localhost`, so it uses `helia_db` with user `root` and an empty password (the XAMPP default), unless `env.php` gives other `LOCAL_` values.
- On `heliashop.site.je` the name is different, so it uses the `LIVE_` values for the InfinityFree database.
- `config/env.php` simply returns an array of these values. It is listed in `.gitignore`, so the real passwords are never uploaded to GitHub.
- `'127.0.0.1'` and `'::1'` are other ways of writing "this computer".
- `??` means "use the value on the left, but if it is missing, use the one on the right".

**Job 2: Set Bangladesh time and connect with PDO.**

```php
date_default_timezone_set('Asia/Dhaka');

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbName;charset=utf8mb4", $dbUser, $dbPass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $e) {
    die('Database connection failed.');
}
```

- `charset=utf8mb4` lets us store every character, including Bangla.
- `ERRMODE_EXCEPTION` means that if a query fails, PHP raises an error we can catch with `try`/`catch`, instead of failing silently.
- `FETCH_ASSOC` means each row comes back as an array with column names, so we can write `$row['price']`.
- `EMULATE_PREPARES` set to `false` makes MySQL itself handle the `?` blanks in prepared statements, which is the safest way.
- The error message is short on purpose, so a visitor never sees database details.

**Job 3: Make sure an admin exists.**

```php
$adminCount = $pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn();

if ($adminCount == 0 && !empty($env['ADMIN_EMAIL']) && !empty($env['ADMIN_PASS'])) {
    $stmt = $pdo->prepare('INSERT INTO admins (name, email, password) VALUES (?, ?, ?)');
    $stmt->execute(['Admin', $env['ADMIN_EMAIL'], password_hash($env['ADMIN_PASS'], PASSWORD_DEFAULT)]);
}
```

If someone empties the `admins` table, the next page load creates the first admin again from the private `ADMIN_EMAIL` and `ADMIN_PASS` values, so the shop owner is never locked out and no password is written in the code.

**Job 4: The `e()` safety helper** that every teammate uses when printing text:

```php
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
```

It turns special characters like `<` and `"` into safe codes, which stops XSS (hidden scripts typed into forms).

**Job 5: The `readInputText()` helper** that the pages use when they read a form field or a link value:

```php
function readInputText($source, $key, $default = '')
{
    $value = $source[$key] ?? $default;

    return is_string($value) ? $value : $default;
}
```

- `$source` is `$_GET` (values in the link) or `$_POST` (values sent by a form), and `$key` is the field name. For example, `readInputText($_GET, 'search')` reads `products.php?search=pen`.
- A normal form always sends text, but a hand-made request can send an array instead, like `?search[]=pen` or `email[]=x`. `trim()` on an array would stop the page with a PHP error. `is_string()` turns anything that is not text into `$default`, so the page carries on and shows its usual message.
- `$default` is an empty string unless we pass another value. Checkout uses `readInputText($_POST, 'payment_method', 'Cash on Delivery')`.
- The admin pages use it too, for example `$email = trim(readInputText($_POST, 'email'));` on the admin login and `$search = trim(readInputText($_GET, 'search'));` on the Products page.

### 4.2 Admin login, protection and logout

**`admin/login.php`**

1. If `$_SESSION['admin_id']` already exists, go straight to the dashboard.
2. When the form is sent (`POST` with fields `email` and `password`), check that both are filled.
3. Find the admin with a prepared statement and check the password:

```php
$stmt = $pdo->prepare('SELECT * FROM admins WHERE email = ?');
$stmt->execute([$email]);
$admin = $stmt->fetch();

if ($admin && password_verify($password, $admin['password'])) {
    session_regenerate_id(true);
    $_SESSION['admin_id'] = $admin['id'];
    $_SESSION['admin_name'] = $admin['name'];

    header('Location: index.php');
    exit;
}
```

4. If it fails, it shows one general message: "Invalid email or password." It never says which part was wrong.

`session_regenerate_id(true)` gives the browser a brand-new session ID at the moment of login. An old ID that someone may have stolen becomes useless.

**`admin/auth_check.php`** (the guard at the top of all 9 admin pages):

```php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}
```

`exit;` is important: it stops PHP right there, so none of the private page is sent.

**`admin/logout.php`** runs `session_unset();` and `session_destroy();`, then returns to `login.php`.

### 4.3 The admin layout: `admin/includes/header.php` and `footer.php`

- The menu is a PHP array, so adding a page only needs one new line:

```php
$menuItems = [
    'index.php' => ['Dashboard', 'bi-speedometer2'],
    'products.php' => ['Products', 'bi-box-seam'],
    'product_form.php' => ['Add Product', 'bi-plus-square'],
    'categories.php' => ['Categories', 'bi-tags'],
    'orders.php' => ['Orders', 'bi-receipt'],
    'customers.php' => ['Customers', 'bi-people'],
    'coupons.php' => ['Coupons', 'bi-ticket-perforated'],
    'reviews.php' => ['Reviews', 'bi-star-half'],
    'complaints.php' => ['Complaints', 'bi-headset'],
    'reports.php' => ['Reports', 'bi-file-earmark-bar-graph'],
];

$openComplaints = isset($pdo) ? (int) $pdo->query("SELECT COUNT(*) FROM complaints WHERE status = 'Open'")->fetchColumn() : 0;
```

- `$openComplaints` counts the tickets that are still **Open**. When it is more than 0, a small badge with the number appears next to **Complaints** in the menu (3 with the seed data).
- A `foreach` loop prints each link. The link whose file matches `$activePage` gets the `active` class, so it is highlighted. (When you edit a product, `product_form.php` sets `$activePage = 'products.php'`, so "Products" stays highlighted.)
- The sidebar uses Bootstrap's `offcanvas-lg`. On a laptop it stays fixed on the left. On a phone it hides and slides in when you tap the menu button.
- The top bar shows the page title, a **View Store** button, the **Light/Dark** button, and the admin's first letter in a round avatar with their name.
- One-time messages such as "Product added successfully." are saved in `$_SESSION['message']` by each page and shown here once, then removed with `unset()`.
- The logo comes from Shoka's `heliaLogo('Admin')` in `includes/brand.php`.

### 4.4 Dashboard KPI cards

These queries run at the top of `admin/index.php`:

```php
$revenue = $pdo->query("
    SELECT COALESCE(SUM(total_amount), 0) AS gross_sales,
           COALESCE(SUM(shipping_fee), 0) AS delivery_fees,
           COUNT(*) AS billable_orders
    FROM orders
    WHERE status <> 'Cancelled'
")->fetch();
$netRevenue = (float) $revenue['gross_sales'] - (float) $revenue['delivery_fees'];
$billableOrders = (int) $revenue['billable_orders'];
$averageOrder = $billableOrders > 0 ? $netRevenue / $billableOrders : 0;
$totalOrders = (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$lowStockCount = (int) $pdo->query('SELECT COUNT(*) FROM products WHERE stock <= 5')->fetchColumn();
$outOfStockCount = (int) $pdo->query('SELECT COUNT(*) FROM products WHERE stock <= 0')->fetchColumn();
$totalCustomers = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$newCustomers = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')")->fetchColumn();
```

- The first query returns three numbers at once: what customers paid, the delivery fees inside that, and the number of orders that are not cancelled.
- **Net Revenue = gross sales − delivery fees.** `total_amount` is what the customer paid, and it includes the delivery fee. The delivery fee pays the rider or courier, so it is not really product sales, and the card leaves it out.
- `status <> 'Cancelled'` means "every status except Cancelled". A cancelled order brings in no money, so it is left out of Net Revenue and the average order, but the total order count still includes it.
- `COUNT(*)` counts rows. `SUM()` adds numbers. `COALESCE(x, 0)` means "use x, but if it is empty (NULL), use 0", which stops errors when there are no orders yet.
- `DATE_FORMAT(CURDATE(), '%Y-%m-01')` builds the first day of the current month, like `2026-12-01`.
- **Pending Orders** and **Open Complaints** come from the `GROUP BY status` counts (`$statusCounts` and `$complaintCounts`) that the charts and alerts also use.
- These queries have no user input, so plain `$pdo->query()` is safe here.

**What the cards show with our seed data (opened in December 2026):**

| Card | Big number | Line underneath |
|---|---|---|
| Net Revenue | BDT 141,524.00 | Average order BDT 5,661 · excludes BDT 60 delivery fees |
| Pending Orders | 2 | 25 orders in total · Review pending (link) |
| Open Complaints | 3 | 2 in progress · Reply now (link) |
| Total Customers | 13 | 0 new this month · View customers (link) |

24 of the 25 seeded orders are over BDT 2,000, so their delivery was free. Order #25 (the demo account's BDT 1,250 wallet) paid the BDT 60 Inside Dhaka fee, so customers paid BDT 141,584.00 in total and Net Revenue leaves that 60 out. A new Electric Kettle order (BDT 1,790) with `HELIA10` sent Outside Dhaka is paid as BDT 1,731 (1,790 − 179 + 120): the card then adds BDT 1,611 to Net Revenue, and the line underneath changes to "excludes BDT 180 delivery fees" (60 from #25 plus 120).

### 4.5 Low-Stock Inventory Alert and Action Alerts

**Low-Stock Inventory Alert** (the left card under the KPI cards):

```php
$lowStockProducts = $pdo->query('
    SELECT products.id, products.name, products.serial_number, products.stock, products.image, categories.name AS category_name
    FROM products
    LEFT JOIN categories ON categories.id = products.category_id
    WHERE products.stock <= 5
    ORDER BY products.stock ASC, products.name
    LIMIT 8
')->fetchAll();
```

- `stock <= 5` catches low and out-of-stock products together, and `ORDER BY products.stock ASC` puts the emptiest first.
- Each row shows the photo, name, serial number, category, a red **Out of stock** or amber **2 left** pill, and a **Restock** button that links to `product_form.php?id=12#stock`. The `#stock` part jumps straight to the stock box (`id="stock"`) on the form.
- `LIMIT 8` keeps the card short. If more products are low, a "See all N low-stock products" link opens the product list filtered to low stock (`products.php?stock=low`).
- The badge in the corner says "5 item(s) at 5 or fewer". When nothing is low, the card says "Every product has more than 5 units in stock."

**Seed result:** the Power Bank and the Scientific Calculator (out of stock), the Bangladesh Jersey (2 left), then the Smartwatch and the Jamdani Saree (3 left each).

**Action Alerts** (the right card): PHP builds a list with one small array per job that is waiting:

```php
if ($statusCounts['Pending'] > 0) {
    $actionAlerts[] = [
        'icon' => 'bi-hourglass-split',
        'tone' => 'warning',
        'title' => $statusCounts['Pending'] . ' pending order(s) to confirm',
        'text' => 'Confirm them so customers know their parcel is being packed.',
        'link' => 'orders.php?status=Pending',
        'action' => 'Review',
    ];
}
```

The same pattern adds the other alerts:

| Alert | When it appears | Its button opens |
|---|---|---|
| Pending orders to confirm | at least 1 `Pending` order | `orders.php?status=Pending` |
| Confirmed orders ready to ship | at least 1 `Confirmed` order | `orders.php?status=Confirmed` |
| Open complaints waiting for a reply | at least 1 `Open` complaint | `complaints.php?status=Open` |
| Products out of stock | at least 1 product with stock 0 | `products.php?stock=out` |
| A coupon expires soon | an active coupon ends within 30 days | `coupons.php` |

The coupon alert uses this query:

```sql
SELECT code, DATEDIFF(expiry_date, CURDATE()) AS days_left
FROM coupons
WHERE is_active = 1 AND expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
ORDER BY expiry_date, code
```

`DATEDIFF()` counts the days between two dates, and `DATE_ADD(CURDATE(), INTERVAL 30 DAY)` is the date 30 days from today.

**Seed result on 10 December 2026:** 5 alerts: 2 pending orders, 3 confirmed orders, 3 open complaints, 2 products out of stock, and "Coupon BANGLADESH12 expires in 21 days". When there is nothing to do, the card says "All caught up. Nothing needs your attention right now." Every title, text and link is printed with `e()`.

### 4.6 Chart 1: Monthly Revenue (bar chart)

**SQL:** one row per month.

```sql
SELECT DATE_FORMAT(created_at, '%Y-%m') AS month_key, SUM(total_amount) AS revenue, COUNT(*) AS order_count
FROM orders
WHERE status <> 'Cancelled'
GROUP BY month_key
ORDER BY month_key
```

`GROUP BY` puts all orders of the same month in one bucket, then `SUM` and `COUNT` work per bucket. Cancelled orders are skipped, so the bars only show money that was really earned. The bars add `total_amount`, which is what customers paid, delivery fees included. With the seed data this equals Net Revenue, because every seeded order had free delivery.

**PHP then builds a clean timeline:**
1. It starts at the first month with sales and runs to the current month.
2. It keeps at most the last 12 months: `(clone $lastMonth)->modify('-11 months')`.
3. A month with no sales gets `0` (`$monthTotals[$key][0] ?? 0`), so the chart never skips a month. If you open the dashboard in December 2026, you will see a "Dec 2026" bar at 0.
4. The labels look like `Jun 2026` (`$month->format('M Y')`).

**Seed result:** Jun 14,190 · Jul 15,130 · Aug 18,425 · Sep 24,802 · Oct 25,552.50 · Nov 35,334.50 · Dec 8,150.

**In JavaScript:** the bar for the current month is coloured marigold and the rest are indigo:

```js
backgroundColor: salesLabels.map(function (label) {
    return label === currentMonthLabel ? sun : main;
}),
```

Hovering over a bar shows the BDT amount and the number of orders that month. The y-axis shows `10k` instead of `10000`.

### 4.7 Chart 2: Orders by Status (doughnut chart)

```sql
SELECT status, COUNT(*) AS total FROM orders GROUP BY status
```

PHP starts with all five statuses at 0 (`['Pending' => 0, 'Confirmed' => 0, 'Shipped' => 0, 'Delivered' => 0, 'Cancelled' => 0]`), so a status with no orders still appears. Labels show the count, like `Delivered (17)`. The Cancelled slice uses Bootstrap's red (`--bs-danger`). Seed result: Pending 2, Confirmed 3, Shipped 3, Delivered 17, Cancelled 0.

### 4.8 Chart 3: Sales by Category (doughnut chart)

```sql
SELECT COALESCE(categories.name, 'Uncategorized') AS category_name, SUM(order_items.quantity * order_items.price) AS revenue
FROM order_items
JOIN orders ON orders.id = order_items.order_id
LEFT JOIN products ON products.id = order_items.product_id
LEFT JOIN categories ON categories.id = products.category_id
WHERE orders.status <> 'Cancelled'
GROUP BY category_name
ORDER BY revenue DESC
```

- A **JOIN** joins rows from two tables that match, here an order item to its order (to check it is not cancelled), to its product, then the product to its category.
- A **LEFT JOIN** keeps the order item even if its product or category was deleted. That sale is then counted as "Uncategorized" instead of disappearing.
- Each slice is coloured with the category's own colour (`--cat-sports`, `--cat-electronics` ...) using `categoryIconKey()` from Shoka's `brand.php`.

**Seed result:** Sports & Fitness 41,100 · Electronics & Gadgets 31,970 · Fashion & Lifestyle 29,230 · Home & Kitchen 25,370 · Health & Personal Care 14,980 · Books & Stationery 9,850.

### 4.9 Chart 4: Top Selling Products (sideways bar chart)

```sql
SELECT products.name, SUM(order_items.quantity) AS total_sold
FROM order_items
JOIN orders ON orders.id = order_items.order_id
JOIN products ON products.id = order_items.product_id
WHERE orders.status <> 'Cancelled'
GROUP BY products.id, products.name
ORDER BY total_sold DESC
LIMIT 5
```

`LIMIT 5` keeps only the top five. Eshita's homepage **Bestsellers** row uses the same idea (units sold, cancelled orders skipped) to pick its top 4. In Chart.js, `indexAxis: 'y'` turns the bars sideways so long product names fit. Names longer than 28 letters are shortened with "…". Seed result: Premium Gel Pen Set (5 units) is first, then the Face Wash and the Bangladesh Jersey (4 each). Several products sold 3 units, so which two of them fill the last places can change.

### 4.10 How PHP data reaches Chart.js

1. PHP turns its arrays into JavaScript arrays with `json_encode()`:
   ```php
   const salesLabels = <?= json_encode($salesLabels, JSON_HEX_TAG) ?>;
   ```
   `JSON_HEX_TAG` turns `<` and `>` into safe codes, so a product name can never break out of the `<script>` tag.
2. The function `drawCharts()` reads our brand colours from the CSS with `getComputedStyle(document.documentElement)` (for example `--helia-neel` and `--helia-marigold`) and draws the 4 charts.
3. When the admin clicks Light/Dark, `admin/assets/script.js` sends a custom event:
   ```js
   document.dispatchEvent(new Event('themechange'));
   ```
   The dashboard listens with `document.addEventListener('themechange', drawCharts);`, destroys the old charts and redraws them in the new theme's colours.

### 4.11 Products list and delete (`admin/products.php`)

**Filters (GET form):** `search` (name or serial number), `category`, `stock` and `flag` (Exclusive or Trending). Each one is read with `readInputText()` from 4.1:

```php
$search = trim(readInputText($_GET, 'search'));
$categoryFilter = readInputText($_GET, 'category');
$stockFilter = readInputText($_GET, 'stock');
$flagFilter = readInputText($_GET, 'flag');

if ($search !== '') {
    $sql .= ' AND (products.name LIKE ? OR products.serial_number LIKE ?)';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}

if ($flagFilter === 'exclusive') {
    $sql .= ' AND products.is_exclusive = 1';
} elseif ($flagFilter === 'trending') {
    $sql .= ' AND products.is_trending = 1';
} else {
    $flagFilter = '';
}
```

Typing `HL-BOOK` finds all 4 books, and `HL-ELEC-1004` finds the Mini UPS.

```php
if ($stockFilter === 'in') {
    $sql .= ' AND products.stock > 5';
} elseif ($stockFilter === 'low') {
    $sql .= ' AND products.stock BETWEEN 1 AND 5';
} elseif ($stockFilter === 'out') {
    $sql .= ' AND products.stock <= 0';
}
```

The query starts with `WHERE 1 = 1` (always true), so each filter can simply add `AND ...`. User values go into the `$params` array and are sent with `execute($params)`, never pasted into the SQL.

**The table** shows: Image, Name, Serial No. (in a monospace font), Category, Price, Stock (with an In Stock / Low Stock / Out of Stock badge), Colors (little dots), Highlights (a Trending badge and a dark **Exclusive** badge with a gem icon) and Actions (Edit / Delete).

**Delete (POST field `delete_id`):**
1. A JavaScript `confirm('Delete this product?')` box asks first.
2. PHP reads the id with `(int) readInputText($_POST, 'delete_id')`, so anything that is not a number becomes 0 and matches no product. Then it looks up the product's `image` and deletes the photo file with `unlink()`.
3. It runs `DELETE FROM products WHERE id = ?`.
4. Because of the foreign key rules, old orders keep their rows (`product_id` becomes NULL and the order shows "Product no longer available"), and the product's reviews are deleted (`ON DELETE CASCADE`).

### 4.12 Product form and real image upload (`admin/product_form.php`)

- **Add mode:** `product_form.php`. **Edit mode:** `product_form.php?id=24` loads the product first.
- The form has `enctype="multipart/form-data"`, which is required for sending files.
- **Fields:** `name`, `category_id`, `serial_number`, `description`, `price`, `stock`, `image`, `color_variants`, `is_trending`, `is_exclusive`.
- The **Product Details** box takes **one point per line**. Its placeholder shows examples like `Material: full-grain cowhide leather` and `Warranty: 6 months service warranty`.

**Step 1: Check the text fields**

Every field is read with `readInputText()`, for example `$product['name'] = trim(readInputText($_POST, 'name'));` and `$product['price'] = trim(readInputText($_POST, 'price'));`. The rules below then decide whether the value is good enough to save.

| Field | Rule | Error message |
|---|---|---|
| `name` | Must not be empty | "Product name is required." |
| `category_id` | Must be one of the real category ids | "Please select a category." |
| `serial_number` | Optional. Made UPPERCASE, 3 to 50 characters, only letters, numbers and single dashes (`/^[A-Z0-9]+(?:-[A-Z0-9]+)*$/`), and not used by another product (`serialNumberExists()`) | "Serial number can only use letters, numbers and single dashes (3 to 50 characters), like HL-ELEC-1025." or "Serial number HL-ELEC-1004 is already used by another product. ..." |
| `description` | Cleaned by Eshita's `normalizeProductSpecs()`: one point per line, with empty lines and leading `-`, `*` or `•` removed. At most 20 points. | "Please keep product details to 20 points or fewer." |
| `price` | `is_numeric()` and 0 or more | "Price must be a valid number (0 or more)." |
| `stock` | `ctype_digit()` (whole number) | "Stock quantity must be a whole number (0 or more)." |
| `color_variants` | Each code must match `/^#[0-9a-fA-F]{6}$/` | "Color variants must be hex codes separated by commas, like #000000,#0d6efd." |

**Step 2: Check the uploaded photo (4 checks, in this order)**

A photo is only checked when the admin really chose one file:

```php
$hasNewImage = isset($_FILES['image']) && is_int($_FILES['image']['error']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE;
```

- `UPLOAD_ERR_NO_FILE` means the photo box was left empty, so an edited product keeps its old photo.
- For one file, `error` is a number. A hand-made request that sends a list of files (`image[]`) gets a list of error codes instead, so `is_int()` skips it rather than letting `pathinfo()` crash on an array.

```php
$allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
$allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
```

1. `$_FILES['image']['error'] !== UPLOAD_ERR_OK`: the upload itself failed.
2. The file **extension** (the end of the name) must be jpg, jpeg, png or webp.
3. `mime_content_type($_FILES['image']['tmp_name'])` looks **inside** the file to find its real type. A text file renamed to `photo.jpg` is caught here: "The selected file is not a real image."
4. Size must be 2 MB or less: `$_FILES['image']['size'] > 2 * 1024 * 1024`.

**Step 3: Save the photo with a new, safe name**

```php
$fileName = 'product_' . time() . '_' . rand(1000, 9999) . '.' . $extension;

if (move_uploaded_file($_FILES['image']['tmp_name'], '../uploads/' . $fileName)) {
    $product['image'] = 'uploads/' . $fileName;
}
```

- `time()` is the number of seconds since 1970, and `rand(1000, 9999)` adds a random 4-digit number. That gives names like `product_1795076986_7611.jpg`, so two uploads never overwrite each other and we never trust the user's own file name.
- If the `uploads` folder is missing, `mkdir('../uploads', 0777, true)` creates it.
- `move_uploaded_file()` moves the file from PHP's temporary folder into `uploads/`.
- Editing with a new photo deletes the **old** photo file with `unlink()`, so no junk files are left behind.

**Step 4: Make a serial number if the box was left blank**

```php
if (empty($errors) && $product['serial_number'] === '') {
    $product['serial_number'] = generateSerialNumber($pdo, $categoryNames[$product['category_id']] ?? '', $isEdit ? $id : 0);
}
```

`generateSerialNumber()` lives in `includes/product_helpers.php`:

```php
function generateSerialNumber($pdo, $categoryName, $productId = 0)
{
    $prefix = getSerialPrefix($categoryName);
    $number = (int) $productId > 0
        ? 1000 + (int) $productId
        : (int) $pdo->query('SELECT COALESCE(MAX(id), 0) FROM products')->fetchColumn() + 1001;

    while (serialNumberExists($pdo, $prefix . '-' . $number, $productId)) {
        $number++;
    }

    return $prefix . '-' . $number;
}
```

- `getSerialPrefix()` turns the category into a code with Shoka's `categoryIconKey()`: Electronics becomes `HL-ELEC`, Sports `HL-SPRT`, Fashion `HL-FASH`, Home `HL-HOME`, Books `HL-BOOK` and Health `HL-HLTH`. Any other category gets `HL-GENL`.
- A new product gets the number after the highest id plus 1000, so the 25th product in Electronics becomes `HL-ELEC-1025`. An edited product uses 1000 + its own id.
- The `while` loop adds 1 until no other product has that code.
- The database has the last word: `serial_number` has a `UNIQUE` key. If two admins save at the same moment, MySQL refuses the second copy with error **1062**, and the form catches it and asks the admin to save again:

```php
} catch (PDOException $exception) {
    if ((int) ($exception->errorInfo[1] ?? 0) !== 1062) {
        throw $exception;
    }

    $errors[] = 'Serial number ' . $product['serial_number'] . ' was just taken by another product. Please save again to get a new one.';
    $product['serial_number'] = '';
}
```

**Step 5: Save to the database**
- Add mode: `INSERT INTO products (category_id, serial_number, name, description, price, stock, color_variants, image, is_trending, is_exclusive) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)`
- Edit mode: `UPDATE products SET category_id = ?, serial_number = ?, name = ?, ..., is_trending = ?, is_exclusive = ? WHERE id = ?`
- Then a flash message ("Product added successfully with serial number HL-ELEC-1025." or "Product updated successfully. Serial number: HL-SPRT-1024.") and a redirect back to `products.php`.

**Helpful JavaScript on this page:**
- **Serial hint:** every category option carries a `data-serial-prefix` value, so choosing Electronics changes the serial box's placeholder to "Leave blank for HL-ELEC-XXXX".
- **Details preview:** while the admin types, a live bullet list under the box shows how the product page will look. It is built with `textContent`, so typed HTML is shown as text and never runs.
- **Image preview:** `URL.createObjectURL(this.files[0])` shows the chosen photo before saving.
- **Colour picker:** pick a colour, click **Add color**, and it is added to the comma list. Live dots show each colour.
- The current photo only shows if `productImageExists($product['image'])` (Eshita's helper) finds the real file.

### 4.13 Categories (`admin/categories.php`)

- The left side has the form. The right side has a table with ID, Name, Products (count) and Created date.
- `categories.php?edit=3` loads category 3 into the form, and the button changes to "Update Category". The id is read with `(int) readInputText($_GET, 'edit')`.
- **No duplicate names:**
  ```php
  $stmt = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE name = ? AND id != ?');
  ```
  `id != ?` ignores the category being edited, so you can save it without changing its name.
- **Save:** `INSERT INTO categories (name) VALUES (?)` or `UPDATE categories SET name = ? WHERE id = ?`.
- **Delete:** after the warning "Delete this category? Its products will become Uncategorized.", it runs `DELETE FROM categories WHERE id = ?` with `(int) readInputText($_POST, 'delete_id')`. The foreign key rule `ON DELETE SET NULL` keeps the products and empties their `category_id`. `rowCount()` tells whether a row was really deleted, so the message is either "Category deleted successfully." or "That category no longer exists." (for example after a double click).
- Product counts come from `LEFT JOIN products ... COUNT(products.id) ... GROUP BY`, so a category with 0 products still shows.

### 4.14 Orders (`admin/orders.php`)

**Step 1: Read the filters safely.** The page understands three link values: `status`, `q` (the search) and `customer`. One function checks all of them:

```php
function readOrderFilters($source, $statuses)
{
    $status = is_string($source['status'] ?? null) ? $source['status'] : '';
    $search = is_string($source['q'] ?? null) ? trim($source['q']) : '';
    $customer = is_string($source['customer'] ?? null) ? $source['customer'] : '';

    return [
        'status' => in_array($status, $statuses, true) ? $status : '',
        'q' => mb_substr($search, 0, 100),
        'customer' => ctype_digit($customer) ? $customer : '',
    ];
}
```

- `is_string()` means a strange link like `orders.php?status[]=x` is treated as empty instead of causing an error. This function receives a whole array (`$_GET` for the page, or the hidden filter fields after a status change), so it does the same check as `readInputText()` itself.
- The status must be one of the five real statuses, the search is cut to 100 characters, and the customer must be digits.

**Step 2: Search.**

```php
if ($filters['q'] !== '') {
    $orderNumber = ltrim($filters['q'], '#');
    $likeSearch = '%' . addcslashes($filters['q'], '%_\\') . '%';

    if ($orderNumber !== '' && ctype_digit($orderNumber)) {
        $conditions[] = '(orders.id = ? OR orders.phone LIKE ?)';
        $params[] = (int) $orderNumber;
        $params[] = $likeSearch;
    } else {
        $conditions[] = '(orders.customer_name LIKE ? OR orders.phone LIKE ? OR orders.tracking_code LIKE ?)';
        $params[] = $likeSearch;
        $params[] = $likeSearch;
        $params[] = $likeSearch;
    }
}
```

- Typing `#19` or `19` finds order 19, plus any order whose phone number contains 19. Typing `Sadia` finds every order by Sadia Islam, and typing `HL-TRK-20261` (or just `TRK-2026`) finds order #24 by its tracking code.
- `addcslashes(..., '%_\\')` puts a backslash in front of `%`, `_` and `\`, so they are searched as normal characters instead of LIKE wildcards.
- The conditions are joined with `AND`, and every value goes into `$params` and is sent with `execute()`.

**Step 3: Status tabs with counts.** The tabs are All, Pending, Confirmed, Shipped, Delivered and Cancelled. Their counts come from one `GROUP BY orders.status` query that uses the search and customer filters but not the status, so each tab shows how many orders it holds for the current search. Each tab's link is built by `buildOrdersLink(array_merge($filters, ['status' => $status]))`:

```php
function buildOrdersLink($filters)
{
    $query = array_filter($filters, function ($value) {
        return $value !== '';
    });

    return 'orders.php' . (empty($query) ? '' : '?' . http_build_query($query));
}
```

`array_filter()` drops the empty filters, and `http_build_query()` builds a safe link such as `orders.php?status=Pending&q=Sadia`.

**Step 4: One customer's orders.** The **View orders** button on the Customers page opens `orders.php?customer=4`. A blue badge then shows the customer's name with "Showing this customer's orders only." and a **Show all customers** link.

**Step 5: Change the status (POST fields `order_id` and `status`).**

```php
$orderId = readInputText($_POST, 'order_id');
$status = readInputText($_POST, 'status');
$returnFilters = readOrderFilters([
    'status' => readInputText($_POST, 'filter_status'),
    'q' => readInputText($_POST, 'filter_q'),
    'customer' => readInputText($_POST, 'filter_customer'),
], $statuses);

if (ctype_digit($orderId) && in_array($status, $statuses, true)) {
    $stmt = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
    $stmt->execute([$status, $orderId]);

    $_SESSION['message'] = 'Order #' . $orderId . ' status updated to ' . $status . '.';
    $_SESSION['message_type'] = 'success';

    if (in_array($status, ['Shipped', 'Delivered'], true)) {
        $trackingCode = assignTrackingCode($pdo, $orderId);

        if ($trackingCode !== '') {
            $_SESSION['message'] .= ' Tracking code: ' . $trackingCode . '.';
        }
    }
} else {
    $_SESSION['message'] = 'Invalid order status.';
    $_SESSION['message_type'] = 'danger';
}

header('Location: ' . buildOrdersLink($returnFilters));
exit;
```

- `ctype_digit()` makes sure the order id is a whole number, and `in_array(..., true)` (the strict version) makes sure only the five real statuses can be saved.
- Each status form also sends hidden `filter_status`, `filter_q` and `filter_customer` fields. They go through `readOrderFilters()` again, and the redirect returns to the same filtered list. If you update order #19 while looking at Sadia's pending orders, you stay on that view.

**Step 6: The courier tracking code.** When the new status is **Shipped** or **Delivered**, the order gets a tracking code from two helpers in Rafat's `includes/delivery_helpers.php`:

```php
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

- `random_int(10000, 99999)` picks 5 random digits, so a code looks like `HL-TRK-20261`. The `SELECT COUNT(*)` checks that no other order already has it, and the loop tries a new number if one does (up to 10 times).
- `WHERE id = ? AND tracking_code IS NULL` saves the code only when the order has none yet, so a code never changes. Moving an order from Shipped to Delivered, or back to Confirmed, keeps the same code.
- The second query reads back the code the order really has, and it is added to the green message, like "Order #25 status updated to Shipped. Tracking code: HL-TRK-53817."
- `orders.tracking_code` also has a UNIQUE key in `database.sql`, so the database itself refuses a duplicate.

**Cancelled** is drawn with a red badge. Choosing it has effects on other pages: the order leaves the sales numbers and Bestsellers, the customer's Track Order page shows a red "Order cancelled" notice, and the customer can no longer review the products through that order (Rahela's verified-purchase rule). Choosing another status again undoes all of this.

**Showing items without slowing down:** instead of one query per order, it runs **one** query for the items of all listed orders (`WHERE order_items.order_id IN (?,?,...)`) and groups them in PHP:

```php
foreach ($stmt->fetchAll() as $item) {
    $itemsByOrder[$item['order_id']][] = $item;
}
```

For each order, PHP also works out the items total, the delivery area label (`getDeliveryZoneLabel()` from Rafat's `delivery_helpers.php`), the discount and a short payment label (`Cash on Delivery` becomes `COD`, `Demo Online Payment` becomes `Online`):

```php
$orders[$index]['discount'] = round($itemsTotal + $shippingFee - $order['total_amount'], 2);
```

Because `total_amount` = items total − discount + delivery fee, the discount is items total + delivery fee − `total_amount`.

**The list and the details pop-up:** the Order ID column shows the tracking code under the order number, and the Total column shows the delivery area under the amount (like "Outside Dhaka"). Every row has a **View** button that opens a Bootstrap **modal** (a pop-up window on the same page) with Ship To, Order Info (Placed, Payment, Delivery, Coupon and Tracking, which says "Not shipped" when there is no code yet) and an items table with Items Total, Discount, Delivery (the fee, or FREE) and Grand Total. Each item shows its serial number under the name (like `S/N HL-SPRT-1024`), because the items query also reads `products.serial_number`.

### 4.15 Customers (`admin/customers.php`)

A read-only page that lists everyone in the `users` table with what they bought. The admin cannot edit or delete customers here.

```php
$sortOptions = [
    'newest' => ['Newest first', 'users.created_at DESC, users.id DESC'],
    'top_spenders' => ['Top spenders', 'total_spent DESC, order_count DESC, users.id DESC'],
    'most_orders' => ['Most orders', 'order_count DESC, total_spent DESC, users.id DESC'],
    'name' => ['Name (A to Z)', 'users.name ASC, users.id ASC'],
];

$search = mb_substr(trim(readInputText($_GET, 'q')), 0, 100);
$sort = readInputText($_GET, 'sort');
$sort = isset($sortOptions[$sort]) ? $sort : 'newest';
```

- `ORDER BY` cannot use a `?` placeholder, so the sort is chosen from this fixed list. The visitor only sends a key like `top_spenders`, and the SQL text always comes from our own array. An unknown key falls back to `newest`.
- The sort menu has `data-auto-submit`, so the list re-sorts as soon as you pick an option.

**The main query:**

```sql
SELECT users.id, users.name, users.email, users.phone, users.created_at,
       COUNT(orders.id) AS order_count,
       COALESCE(SUM(orders.total_amount), 0) AS total_spent,
       MAX(orders.created_at) AS last_order_at
FROM users
LEFT JOIN orders ON orders.user_id = users.id AND orders.status <> 'Cancelled'
```

- The `LEFT JOIN` keeps customers who never ordered: they show 0 orders, BDT 0.00 and "No orders yet".
- The `status <> 'Cancelled'` rule sits in the `ON` part, not in a `WHERE`, so a customer whose only order was cancelled still appears, with 0 orders.
- With a search, PHP adds `WHERE users.name LIKE ? OR users.email LIKE ? OR users.phone LIKE ?` (the search goes through `addcslashes()` first), then `GROUP BY` the user and the chosen `ORDER BY`.

**Summary cards:** Registered Customers, Customers With Orders, Average Spend (what customers paid, divided by the customers who ordered) and New This Month.

**Seed result:** 13 registered customers, all 13 with orders, an average spend of BDT 10,891, and Tanvir Ahmed first under "Top spenders" (2 orders, BDT 14,400.00). The demo account, Arif Mahmud, is third with 3 orders and BDT 14,027.00.

Each row has a round avatar with the customer's first letter, their email, phone (or "Not added"), an order count badge, total spent, last order date, join date and a **View orders** button that opens `orders.php?customer=ID`.

### 4.16 Coupons (`admin/coupons.php`)

**The form.** Fields: `code` (made UPPERCASE), `discount_percent`, `expiry_date` (date picker) and `is_active` (switch).

| Field | Rule | Error message |
|---|---|---|
| `code` | Required, 3 to 50 letters, numbers, dashes or underscores (`/^[A-Z0-9_-]{3,50}$/`), and not used by another coupon (`code = ? AND id != ?`) | "Coupon code is required.", "Coupon code can only use letters, numbers, dashes and underscores (3 to 50 characters)." or "This coupon code already exists." |
| `discount_percent` | `ctype_digit()` and from 1 to 100 | "Discount must be a whole number between 1 and 100." |
| `expiry_date` | A real date written as `Y-m-d` | "Please choose a valid expiry date." |

```php
$expiryDate = DateTime::createFromFormat('Y-m-d', $coupon['expiry_date']);

if (!$expiryDate || $expiryDate->format('Y-m-d') !== $coupon['expiry_date']) {
    $errors[] = 'Please choose a valid expiry date.';
}
```

`createFromFormat()` reads the date, and writing it back must give exactly the same text. A date like `2026-02-30` would become `2026-03-02`, so it is refused. Coupon ids from links and forms are read with `readInputText()` and then passed to `readCouponId()`, which turns a string of digits into a number and anything else into 0, so `coupons.php?edit=abc` simply opens an empty form.

**The status of each coupon.** `getCouponState($coupon, $today)` works out the days left and returns a label, colour, icon and a short note ("Expires today", "Expires in 21 days" or "Ended 3 days ago"):

| Status | When | Badge |
|---|---|---|
| **Expired** | the expiry date has passed | red |
| **Paused** | switched off and not expired | grey |
| **Expiring soon** | switched on and ends within 30 days | amber |
| **Live** | switched on with more than 30 days left | green |

Expired is checked first, so an expired coupon shows Expired even when it is switched on. Four cards at the top count each status: Live, Expiring in 30 days, Paused and Expired. **Seed result on 10 December 2026:** 3 Live, 1 Expiring in 30 days (`BANGLADESH12`, 21 days left), 0 Paused and 0 Expired.

**The On / Off switch.** Every row has its own small form:

```php
<form method="post" action="coupons.php" class="form-check form-switch position-relative mb-0">
    <input type="hidden" name="toggle_id" value="<?= (int) $item['id'] ?>">
    <input class="form-check-input" type="checkbox" role="switch" name="is_active" value="1" id="toggle<?= (int) $item['id'] ?>" data-auto-submit <?= $item['is_active'] ? 'checked' : '' ?>>
    <label class="form-check-label small" for="toggle<?= (int) $item['id'] ?>"><?= $item['is_active'] ? 'On' : 'Off' ?></label>
    <button type="submit" class="btn btn-link btn-sm p-0 visually-hidden-focusable">Save</button>
</form>
```

- Clicking the switch triggers `data-auto-submit` in `admin/assets/script.js`, which sends the form at once.
- A browser only sends a checkbox when it is ticked, so `isset($_POST['is_active'])` tells PHP whether to save 1 or 0:
  ```php
  $stmt = $pdo->prepare('UPDATE coupons SET is_active = ? WHERE id = ?');
  $stmt->execute([$makeActive, $toggleId]);
  ```
- The **Save** button is hidden until a keyboard user tabs to it, so the switch can still be saved without JavaScript.
- The flash message names the coupon, like "Coupon HELIA10 is now live." or "Coupon BANGLADESH12 is now paused. Shoppers cannot use it until you turn it back on." Switching on an expired coupon warns that its expiry date must be changed first.

**Used count and order.** The **Used** column counts the orders that are not cancelled:

```sql
SELECT coupon_code, COUNT(*) AS total FROM orders WHERE coupon_code IS NOT NULL AND status <> 'Cancelled' GROUP BY coupon_code
```

With the seed data: `HELIA10` 3, `NATIONWIDE15` 2, `SPORTS20` 2 and `BANGLADESH12` 1. The list is sorted with `ORDER BY expiry_date < CURDATE(), expiry_date ASC, code ASC`. `expiry_date < CURDATE()` is 0 for running coupons and 1 for expired ones, so expired coupons go to the bottom and the coupon that ends soonest is on top.

Rafat's `findValidCoupon()` only accepts coupons that are switched on and not expired, so this page really controls the shop.

### 4.17 Reports and PDF export (`admin/reports.php`)

**Filters (GET):** `status`, `from`, `to`.

```php
$sql = 'SELECT id, customer_name, total_amount, coupon_code, status, created_at FROM orders WHERE 1 = 1';
```

- `AND status = ?` is only added if the status is one of the five real ones (`in_array($status, $statuses, true)`).
- `AND DATE(created_at) >= ?` and `AND DATE(created_at) <= ?` handle the date range. `DATE()` drops the time so the whole day is included.
- PHP adds up `$totalRevenue` and shows two summary cards: **Total Orders** and **Total Revenue**. Cancelled orders stay in the list, but their money is not added:

```php
$totalRevenue = 0;
$cancelledCount = 0;
foreach ($orders as $order) {
    if ($order['status'] === 'Cancelled') {
        $cancelledCount++;
        continue;
    }

    $totalRevenue += $order['total_amount'];
}
```

`continue` jumps straight to the next order. When something was skipped, the table footer says so, for example "Total (25 orders, 1 cancelled not counted)".

Example with seed data: choose **Delivered**, and you get 17 orders worth **BDT 103,976.50**.

**Total Revenue** on this page is what customers paid (`total_amount`), so it includes any delivery fees. The dashboard's **Net Revenue** card is the number without them.

**PDF export:** the **Export Report as PDF** button runs jsPDF in the browser:

```js
const doc = new window.jspdf.jsPDF();

doc.setFontSize(18);
doc.text('Helia Sales Report', 14, 20);

doc.setFontSize(10);
doc.text(reportInfo.filters, 14, 28);
doc.text('Generated: ' + reportInfo.generated, 14, 34);
doc.text('Total Orders: ' + reportInfo.totalOrders + '     Total Revenue: ' + reportInfo.totalRevenue, 14, 40);

doc.autoTable({
    html: '#reportTable',
    startY: 46,
    headStyles: { fillColor: [13, 110, 253] },
    footStyles: { fillColor: [233, 236, 239], textColor: 20 },
    columnStyles: { 5: { halign: 'right' } }
});

doc.save('helia_sales_report.pdf');
```

`doc.text(words, x, y)` writes text at a position on the page (x and y are measured in millimetres from the top-left corner).

- The PDF has a title, the filters used, the time it was generated, and the totals (passed from PHP with `json_encode(..., JSON_HEX_TAG)`).
- `autoTable` copies the on-screen table (`#reportTable`) straight into the PDF.
- The file downloads as **`helia_sales_report.pdf`**.
- The report exports **PDF only**. There is no CSV button in the code.

### 4.18 `database.sql` and seeding

- The file follows the layout of a **phpMyAdmin export** of `helia_db`.
- It starts with `SET FOREIGN_KEY_CHECKS = 0`, `START TRANSACTION` and a `DROP TABLE IF EXISTS` line for each of the 9 tables, so it can be imported again at any time. It ends with `COMMIT` and switches the key checks back on.
- It has 9 `CREATE TABLE` blocks, the `INSERT` seed rows, then `ALTER TABLE` lines that add:
  - **Primary keys** (`ADD PRIMARY KEY (id)`) on all 9 tables.
  - **UNIQUE keys:** `admins.email`, `users.email`, `coupons.code`, `products.serial_number`, `orders.tracking_code`, and `reviews` (`product_id`, `user_id`), which allows one review per customer per product. A UNIQUE column may hold many `NULL` values, so all the orders without a tracking code are allowed.
  - **Indexes** (`ADD KEY`), which work like a book's index and make searching by that column faster: `orders.user_id`, `order_items.order_id`, `order_items.product_id`, `products.category_id`, `reviews.user_id`, `complaints.user_id` and `complaints.status`. The `reviews` UNIQUE key starts with `product_id`, so it also speeds up searches by product.
  - **Foreign keys** with `ON DELETE SET NULL` or `ON DELETE CASCADE`. There are 7: the 5 from before plus `reviews.user_id` and `complaints.user_id`, both `SET NULL` (full table in the team guide, section 3.11).
- **Schema changes from the 8 instructor changes:** `products.serial_number` (`varchar(50) NOT NULL`, UNIQUE), `products.is_exclusive` (`tinyint(1) NOT NULL DEFAULT 0`), `reviews.user_id`, `'Cancelled'` added to the `orders.status` ENUM, and the new `complaints` table.
- **Schema changes for nationwide delivery:** two new columns at the end of `orders`:
  ```sql
  `delivery_zone` enum('Inside Dhaka','Outside Dhaka') NOT NULL DEFAULT 'Inside Dhaka',
  `shipping_fee` decimal(10,2) NOT NULL DEFAULT 0.00
  ```
  The ENUM allows only the two delivery areas, and `shipping_fee` keeps the fee that was really charged (0.00 when delivery was free).
- **Schema change for courier tracking codes:** one more column at the end of `orders`, with a UNIQUE key:
  ```sql
  `tracking_code` varchar(20) DEFAULT NULL
  ```
  It stays `NULL` until the order is first marked Shipped or Delivered.
- **Seed data:** 1 admin, 13 customers (9 in Dhaka, 4 in Chattogram; customer 13 is the all-in-one demo account from section 8), 6 categories, 24 products (all with serial numbers like `HL-SPRT-1024` and bullet-point details, 6 marked exclusive), 4 coupons (`HELIA10`, `NATIONWIDE15`, `SPORTS20`, `BANGLADESH12`), 25 orders over June to December 2026 (17 Inside Dhaka and 8 Outside Dhaka; 24 had free delivery because each is over BDT 2,000, and #25 paid the BDT 60 Inside Dhaka fee; the 20 Shipped and Delivered orders have tracking codes like `HL-TRK-48213`), 48 order items, 26 reviews (each linked to the customer who bought the product) and 10 complaints (3 Open, 2 In Progress, 5 Resolved).
- The older seed coupons `DHAKA15` and `CTG12` are now `NATIONWIDE15` and `BANGLADESH12`, because Helia delivers to all 64 districts.
- Every order total matches its items exactly. Example, order #12: Saree 6,800 + Box Set 1,850 = 8,650, and with `NATIONWIDE15` (15% = 1,297.50) and free delivery the total is **7,352.50**.
- **To import:** select `helia_db` in phpMyAdmin, then Import > `database.sql` > Go. This replaces all 9 tables with the seed data. To keep existing orders and only add what is new, run the tested upgrade SQL in `README.md` instead (Option B: Step 1 only if the database is older than the 8 instructor changes, then Step 2 for nationwide delivery, Step 3 for the demo account and Step 4 for the tracking codes).

### 4.19 Complaints Management (`admin/complaints.php`)

Customers send complaints from Jasi's `complaints.php`. This page is where the admin answers them.

**The top of the page** has 4 cards: Total Complaints, Open, In Progress and Resolved (10, 3, 2 and 5 with the seed data). The list is sorted so the tickets that need work come first:

```sql
ORDER BY FIELD(complaints.status, 'Open', 'In Progress', 'Resolved'), complaints.created_at DESC, complaints.id DESC
```

`FIELD()` gives Open the number 1, In Progress 2 and Resolved 3, so sorting by it puts Open tickets at the top.

**Filters (GET):** `search`, `status` and `category`. The search box looks in the name, email, phone and subject, and also accepts an order number or a ticket number such as `HL-T0003`. PHP removes the `HL-T` and the zeros with `preg_replace('/^HL-T0*/i', '', $search)` and then compares the number with `complaints.id`. Status and category are only used if they are in the fixed lists from `getComplaintStatuses()` and `getComplaintCategories()`.

**Replying (POST fields `complaint_id`, `status`, `admin_reply`):** each row has a **Respond** button (**View** for resolved tickets) that opens a modal with the customer's full message, a status dropdown and a reply box. The checks, shortened a little:

```php
if (!ctype_digit($complaintId) || !isset($statuses[$newStatus])) {
    $_SESSION['message'] = 'Invalid complaint or status.';
    $_SESSION['message_type'] = 'danger';
} elseif (mb_strlen($reply) > 2000) {
    $_SESSION['message'] = 'The reply must be 2000 characters or less.';
    $_SESSION['message_type'] = 'danger';
} elseif ($newStatus === 'Resolved' && $reply === '') {
    $_SESSION['message'] = 'Please write a reply to the customer before marking ' . formatTicketNumber($complaintId) . ' as Resolved.';
    $_SESSION['message_type'] = 'warning';
} else {
    $stmt = $pdo->prepare('UPDATE complaints SET status = ?, admin_reply = ? WHERE id = ?');
    $stmt->execute([$newStatus, $reply !== '' ? $reply : null, (int) $complaintId]);
}
```

- A ticket cannot be **Resolved** without a reply, so a customer is never left with a closed ticket and no answer.
- `updated_at` changes by itself because the column has `ON UPDATE current_timestamp()`.
- After saving, PHP redirects back to the same filtered list. The link is rebuilt with `http_build_query(array_filter([...], 'strlen'))`, which keeps only the filters that are not empty.
- The customer sees the reply on the Support page the next time they open it.

---

## 5. Tools & Technologies I Used

**PHP**
- PDO: `new PDO(...)`, `prepare()`, `execute()`, `query()`, `fetch()`, `fetchAll()`, `fetchColumn()`, `rowCount()`
- Login: `password_hash()`, `password_verify()`, `session_start()`, `session_regenerate_id(true)`, `session_unset()`, `session_destroy()`
- Uploads: `$_FILES`, `move_uploaded_file()`, `mime_content_type()`, `pathinfo()`, `mkdir()`, `unlink()`, `file_exists()`
- Checking input: `readInputText()` (our own helper), `is_string()`, `is_int()`, `is_numeric()`, `ctype_digit()`, `preg_match()`, `preg_replace()`, `in_array()` (strict), `isset()` on a fixed list, `mb_strlen()`, `mb_substr()`, `addcslashes()`, `DateTime::createFromFormat()`, `strtotime()`, `trim()`, `strtoupper()`
- Errors: `try` / `catch (PDOException $exception)` and `errorInfo[1] === 1062` (duplicate value)
- Dates and data: `DateTime` with `modify()`, `date()`, `number_format()`, `json_encode()` with `JSON_HEX_TAG`, `array_column()`, `array_fill_keys()`, `array_sum()`
- Redirects and messages: `header('Location: ...')`, `exit`, `$_SESSION['message']`, `http_build_query()` with `array_filter()` and `array_merge()`

**MySQL**
- `COUNT`, `SUM`, `COALESCE`, `MAX`, `DATE_FORMAT`, `CURDATE`, `DATE()`, `DATEDIFF`, `DATE_ADD(... INTERVAL 30 DAY)`, `GROUP BY`, `ORDER BY`, `ORDER BY FIELD()`, `LIMIT`, `BETWEEN`, `LIKE`, `<>` (not equal)
- `JOIN` and `LEFT JOIN` (with an extra rule inside `ON` for the Customers page), `IN (?,?,...)`
- Primary keys, foreign keys (`SET NULL`, `CASCADE`), UNIQUE keys (one column and two columns), indexes, `ENUM`, `CHECK`, `DECIMAL(10,2)`, `ON UPDATE current_timestamp()`, `DROP TABLE IF EXISTS`
- phpMyAdmin for export and import

**Bootstrap 5.3.3**
- Grid (`row`, `col-lg-8`, `col-sm-6 col-xl-3`), cards, tables (`table-responsive`, `table-hover`)
- `offcanvas-lg` sidebar, `modal` pop-ups, `nav-pills`, `form-switch`, badges, alerts, `input-group`

**CSS (`admin/assets/style.css` + `assets/css/theme.css`)**
- A sticky sidebar on large screens and a blurred sticky top bar (`backdrop-filter: blur(14px)`)
- Stat cards with a coloured top line drawn by `::before`
- `.chart-box` fixed height (300px, 260px on phones) so charts keep their shape
- Brand colour variables like `--helia-neel`, `--helia-marigold` and `--cat-sports`

**JavaScript**
- Chart.js 4.4.1 (bar, doughnut, `indexAxis: 'y'`)
- jsPDF 2.5.1 + jsPDF-AutoTable 3.8.2
- `confirm()` boxes, `URL.createObjectURL()`, `getComputedStyle()`, custom `themechange` event, `localStorage`
- `data-auto-submit` fields that send their form with `requestSubmit()` (the coupon switches and the customer sort menu)

---

## 6. How My Part Connects with My Teammates' Work

| Teammate | How we connect |
|---|---|
| **Rafat** (Cart & Checkout) | His `payment.php` inserts rows into `orders` (with `delivery_zone` and `shipping_fee`) and `order_items`. Those rows feed my Orders page, KPI cards, 4 charts and reports, and his `shipping_fee` is what my Net Revenue card takes out. My Orders page uses his `getDeliveryZoneLabel()`. The coupons I create and switch on or off are checked by his `findValidCoupon()`. The stock numbers I set are checked by his `addToCart()` and `loadCart()`, and his checkout lowers them, which feeds my Low-Stock Inventory Alert. His receipt shows the serial numbers I store in `products.serial_number`. |
| **Rahela** (Orders & Reviews) | When I change a status in `admin/orders.php`, her `order_tracking.php` timeline moves forward, and when I first mark an order Shipped, the tracking code I give it appears on her My Orders, Order Details and Track Order pages. If I set **Cancelled**, her tracking page shows the cancelled notice and her verified-purchase rule stops that order from unlocking reviews. Her `admin/reviews.php` sits in my admin menu and uses my `auth_check.php`, header and footer. |
| **Eshita** (Homepage & Products) | Every product, category, photo, serial number and "Trending" or "Exclusive" switch I manage appears on her pages: the homepage Exclusive Collection, the Exclusive filter, the badges on cards and the bullet-point details. I use her helpers too: `renderProductImage()` for the thumbnails in my product list, `productImageExists()` for the preview in my product form, and `generateSerialNumber()` and `normalizeProductSpecs()` when I save a product. |
| **Jasi** (Login, Profile & Support) | Her `register.php` saves customers into the `users` table I designed, and `orders.user_id` links each order to her user. My Customers page lists those users with their orders and spending, and my Total Customers card counts them. Her `complaints.php` saves rows into my `complaints` table, and I answer them in `admin/complaints.php` using her `getComplaintStatuses()`, `getComplaintCategories()` and `formatTicketNumber()`. Admin login is separate: customers use `user_id`, and admins use `admin_id`. |
| **Shoka** (UI & Shared Parts) | My admin pages load her `assets/css/theme.css` and her `heliaLogo('Admin')`. My chart colours come from her CSS variables, and my Sales by Category chart uses her `categoryIconKey()` to pick each category's colour. |

---

## 7. 20 Viva Questions & Simple Answers for My Module

**1. How does `config/db.php` know whether it is on XAMPP or online?**
It reads `$_SERVER['SERVER_NAME']`. If the name is `localhost`, `127.0.0.1` or `::1`, it uses the local `helia_db` with user `root` and no password (or the `LOCAL_` values from `config/env.php`). Otherwise it uses the `LIVE_` InfinityFree values from `config/env.php`. That file is git-ignored, so the same files work in both places without editing and no password is ever uploaded to GitHub.

**2. How is the admin area protected? What happens if I type `admin/index.php` without logging in?**
Every admin page starts with `require_once 'auth_check.php';`. It checks `$_SESSION['admin_id']`. If it is missing, `header('Location: login.php')` sends you to the login page and `exit;` stops the rest of the page from loading.

**3. Where do the four KPI numbers come from?**
Straight from SQL every time the page loads. Net Revenue is `SUM(total_amount)` minus `SUM(shipping_fee)` over the orders that are not cancelled. Pending Orders and Open Complaints come from `COUNT(*) ... GROUP BY status` on `orders` and `complaints`, and Total Customers is `COUNT(*)` on `users`. Nothing is typed in by hand, so the numbers are always up to date.

**4. How does the Monthly Revenue chart get its data, and why do you fill empty months with 0?**
SQL groups orders by `DATE_FORMAT(created_at, '%Y-%m')` and sums `total_amount`. PHP then walks month by month up to the current month (at most 12 months) and puts 0 where a month had no sales. That way the chart is a true timeline and a quiet month is visible, not hidden.

**5. Why is the Sales by Category total (BDT 152,500) bigger than Net Revenue (BDT 141,524)?**
Sales by Category adds `quantity * price` from `order_items`, which is the price **before** coupon discounts. Net Revenue uses `orders.total_amount`, which is **after** discounts, and then takes out delivery fees (BDT 60 in the seed data, from order #25). The difference, BDT 10,976, is the total value of coupon discounts given.

**6. How do you make sure an uploaded file is really an image?**
Four checks: the upload has no error, the extension is jpg/jpeg/png/webp, `mime_content_type()` reads the real file type from inside the file, and the size is 2 MB or less. A renamed text file fails the third check.

**7. Why do you rename uploaded photos?**
The new name `product_<time>_<random number>.<ext>` is always unique, so two photos never overwrite each other. It also means we never use the uploader's own file name, which could contain strange characters.

**8. What happens when you delete a product? And a category?**
Deleting a product removes its photo with `unlink()` and then the row. Thanks to the foreign keys, old orders keep their items (they show "Product no longer available") and the product's reviews are deleted by `CASCADE`. Deleting a category keeps its products, but they become "Uncategorized" because of `ON DELETE SET NULL`.

**9. How does an order status change reach the customer?**
In `admin/orders.php` the admin picks a new status and clicks Update. That runs `UPDATE orders SET status = ? WHERE id = ?`. The customer's My Orders badge and Track Order timeline read the same `status` column, so they change on the next page load. When the new status is Shipped or Delivered, `assignTrackingCode()` also gives the order its tracking code if it has none, and the customer sees that code on the same pages.

**10. How does "Export Report as PDF" work? Can it export CSV?**
It is done in the browser with jsPDF. The button creates a new PDF, writes the title, filters and totals, copies the on-screen table with `autoTable({ html: '#reportTable' })` and saves `helia_sales_report.pdf`. The page only exports PDF. A CSV export is not built.

**11. How does a product get its serial number, and how do you stop two products sharing one?**
The admin can type one, or leave the box blank. Then `generateSerialNumber()` builds `HL-` + the category code + `-` + a number (1000 + the id), and its `while` loop adds 1 until `serialNumberExists()` finds no other product with that code. A typed serial is checked the same way. The final guard is the `UNIQUE` key on `products.serial_number`: if two saves happen at the same moment, MySQL refuses the duplicate with error 1062, and the form asks the admin to save again.

**12. What happens when you mark an order as Cancelled?**
`Cancelled` is a fifth value in the `orders.status` ENUM, shown with a red badge. All money totals use `status <> 'Cancelled'`, so the dashboard, charts, reports and Bestsellers ignore it, while the total order count still includes it. The customer's Track Order page shows a red notice, and the order no longer lets them review those products. Setting any other status undoes it.

**13. How do you manage customer complaints?**
`admin/complaints.php` lists every ticket, with Open ones first (`ORDER BY FIELD(status, 'Open', 'In Progress', 'Resolved')`). I can filter by status or category, and search by name, email, phone, subject, order number or ticket number like `HL-T0003`. The Respond pop-up saves a reply and a new status with one prepared `UPDATE`. PHP refuses an unknown status, a reply longer than 2,000 characters, and a **Resolved** status without a reply. The sidebar badge shows how many tickets are still Open.

**14. What is the "Mark as Exclusive" switch for?**
It saves `products.is_exclusive` as 1 or 0. Exclusive products get a dark **Exclusive** badge in my product table and on Eshita's product cards, appear in the homepage Exclusive Collection, and can be listed with the "Exclusive only" filter (`products.php?exclusive=1`). In my product list the Highlight filter (`flag=exclusive`) shows only them. The seed data has 6 exclusive products.

**15. What is Net Revenue, and why does it leave out delivery fees?**
It is what customers paid for the orders that are not cancelled, minus the delivery fees inside those orders. The delivery fee pays the rider or courier, so counting it as sales would make the shop look bigger than it is. That is why Rafat's checkout saves `shipping_fee` in every order.

**16. How does the Low-Stock Inventory Alert work?**
One query selects the products with `stock <= 5`, lowest stock first, with `LIMIT 8`. Each row shows an "Out of stock" or "N left" pill and a **Restock** button to `product_form.php?id=ID#stock`, which opens the product form at the stock box. When customers buy the last few units, the product appears here on the next page load.

**17. How do you decide whether a coupon is Live, Expiring soon, Paused or Expired?**
`getCouponState()` works out the days left until `expiry_date`. Below 0 is **Expired**, even when it is switched on. Otherwise a coupon that is switched off is **Paused**, one with 30 days or fewer left is **Expiring soon**, and the rest are **Live**. The On / Off switch saves `is_active` straight away with a prepared `UPDATE`, and Rafat's `findValidCoupon()` accepts only coupons that are switched on and not expired.

**18. How do the order search and filters work, and why do they stay after a status change?**
`readOrderFilters()` accepts only a known status, a search of at most 100 characters and a customer id made of digits. A number like `#19` searches the order id, and words search the customer name and phone with `LIKE ?`. Every status form sends the current filters in hidden fields, and after the `UPDATE` PHP redirects to the link built by `buildOrdersLink()`, so the admin stays on the same filtered list.

**19. What happens if someone sends a form field as an array, like `email[]=x`?**
A normal browser form always sends text, but a hand-made request can turn any field into an array. Functions such as `trim()`, `strlen()` and `password_verify()` only accept text, so the page used to stop with a PHP error. Now the pages read their fields with `readInputText($_POST, 'email')` or `readInputText($_GET, 'search')` from `config/db.php`, and the helpers that receive a whole array, like `readOrderFilters()`, make the same `is_string()` check. A value is used only when it is a string; otherwise it becomes an empty string (or the default we give), so the page shows its normal message, like "Please enter your email and password." We tested this with 59 hand-made requests across the shop and the admin panel: before the change, 18 of them crashed with a fatal error and 17 more printed warnings. After the change, none of them showed a PHP error.

**20. How does an order get its tracking code, and can two orders get the same one?**
A new order has no code (`tracking_code` is `NULL`). The first time I mark it **Shipped** or **Delivered**, `assignTrackingCode()` runs. `createTrackingCode()` makes `HL-TRK-` plus 5 random digits and checks with `SELECT COUNT(*) FROM orders WHERE tracking_code = ?` that no order has it yet, then `UPDATE orders SET tracking_code = ? WHERE id = ? AND tracking_code IS NULL` saves it only if the order still has none. Two orders cannot share a code: the check in PHP stops it first, and the UNIQUE key on `orders.tracking_code` would refuse it anyway.

---

## 8. All-in-One Presentation Demo Account

`database.sql` includes one customer made for the presentation. A single login shows every customer feature, and my admin pages have live data to work on.

| Item | Value |
|---|---|
| Email | `showcase@helia.com` |
| Password | `admin123` (the same demo password as every seeded account) |
| Customer | Arif Mahmud (user 13), 01711223344, House 14, Road 7, Dhanmondi, Dhaka |
| Orders | #23 Delivered (tracking code `HL-TRK-39507`), #24 Shipped (`HL-TRK-20261`), #25 Confirmed (no tracking code yet) |
| Reviewed | Rechargeable Beard & Hair Trimmer (5 stars) and Canvas Low-Top Sneakers (4 stars), both from #23 |
| Ready for a live review | Non-Stick Granite Frying Pan (26cm), also from #23 |
| Never bought | Stainless Steel Electric Kettle (1.8L), which shows the verified-buyer-only card |
| Tickets | `HL-T0009` Resolved with a reply, `HL-T0010` In Progress with no reply yet |
| Helpline on the site | +880 1334331155 |

**What I added to `database.sql`:** user 13, orders 23 to 25, order items 43 to 48, reviews 25 and 26, complaints 9 and 10, and the matching `AUTO_INCREMENT` values (14, 26, 49, 27 and 11). Every total matches its items:

| Order | Items | Items total | Discount | Delivery | Total |
|---|---|---|---|---|---|
| #23 Delivered (bKash) | Trimmer 2,190 + Sneakers 2,890 + Frying Pan 1,450 | 6,530.00 | `HELIA10` 653.00 | FREE | **5,877.00** |
| #24 Shipped (Cash on Delivery) | Smartwatch 4,990 + Box Set 1,850 | 6,840.00 | none | FREE | **6,840.00** |
| #25 Confirmed (Nagad) | Leather Wallet 1,250 | 1,250.00 | none | 60.00 (Inside Dhaka, under BDT 2,000) | **1,310.00** |

The products were picked so the homepage Bestsellers stay the same (no product reaches 4 units sold), and the two ratings (5 and 4) keep the overall average at exactly 4.5.

**The admin part of the presentation:**

1. **Dashboard:** Net Revenue **BDT 141,524.00** (the BDT 60 fee of #25 is left out), 2 pending orders, 3 open complaints plus 2 in progress, and 13 customers. Action Alerts lists 3 confirmed orders to ship, including #25.
2. **Orders:** the tabs show All 25, Pending 2, Confirmed 3, Shipped 3, Delivered 17. Search `HL-TRK-20261` to find #24 by its tracking code. Then search `#25` and change it to **Shipped**: the green message ends with its new tracking code, and the customer's Track Order page moves forward and shows that code.
3. **Customers:** Arif Mahmud with 3 orders, BDT 14,027.00 spent and a last order on 09 Dec 2026.
4. **Complaints:** open `HL-T0010` ("Can my shipped order arrive before I travel?"), write a reply, set **Resolved** and save. On Arif's Support page the reply appears under My Complaints.
5. **Reviews:** 26 reviews with an average of 4.5 / 5. After the live Frying Pan review it shows 27.

**Adding the account to an existing database:** Step 3 in `README.md` adds the same rows without fixed ids. Each `INSERT` is followed by `SET @variable = LAST_INSERT_ID();`, so the order items, reviews and tickets point to the new customer and orders, whatever numbers they get. Products are found by serial number, for example `(SELECT id FROM products WHERE serial_number = 'HL-HOME-1009')` for the Frying Pan. A second run stops at the UNIQUE `users.email` key with "Duplicate entry 'showcase@helia.com'", so the account can never be added twice. Step 4 then adds the `tracking_code` column and gives the demo account's Delivered and Shipped orders `HL-TRK-39507` and `HL-TRK-20261`, finding them by the time they were placed.
