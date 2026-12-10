# Helia: Smart Online Shopping Hub
## Team Project Guide (for all 6 members)

This guide explains the whole Helia project in simple words. Every member should read it first. After that, read your own guide:

| Member | Module | Your own guide |
|---|---|---|
| Aditya | Admin Dashboard & Management | `VIVA_GUIDE.md` |
| Rahela | Order Management & Reviews | `RAHELA_README.md` |
| Jasi | Authentication, User Profile & Customer Support | `JASI_README.md` |
| Eshita | Homepage & Product Pages | `ESHITA_README.md` |
| Shoka | UI Design, Shared Components & Integration | `SHOKA_README.md` |
| Rafat | Shopping Cart & Checkout | `RAFAT_README.md` |

Everything in these guides was checked against the real code in `C:\xampp\htdocs\helia\` and the real data in `database.sql`. Function names, SQL queries, column names and form fields are written exactly as they appear in the code.

**Latest update:** Helia now offers **nationwide delivery across all 64 districts of Bangladesh**, with a delivery fee for Inside Dhaka Metro or Outside Dhaka that becomes free from BDT 2,000. The old category page was merged into one shop page (`products.php`) with a filter sidebar, sorting and filter chips. Customers also get live search suggestions, a quantity stepper, low-stock warnings, You May Also Like and Recently Viewed. The admin gets new KPI cards, a Low-Stock Inventory Alert, a Customers page, a coupon On/Off switch and order filters. This came after the instructor's **8 earlier changes**: verified-purchase reviews, a Complaints & Support page, a clean copyright line, bullet-point product details, product serial numbers, Bestsellers, Exclusive products and a bigger footer. Both updates are part of every section below. Section 9 lists them with the member who explains each one, and `README.md` has a short summary plus the SQL for updating an old database without losing data.

---

## 1. What Helia Is

**Helia: Smart Online Shopping Hub** is an online shop website made for shoppers in Bangladesh.

In simple words:

- **Customers** can browse and filter products, search (even by serial number, with live suggestions), save favourites in a wishlist, add items to a cart, use a coupon, choose a delivery area anywhere in Bangladesh, place an order, pay, track the order, review the products they really bought and send a complaint to our support team.
- **The shop owner (the admin)** logs into a private **Admin Panel** to manage products, categories, orders, customers, coupons, reviews and customer complaints, see sales charts and stock alerts, and download a sales report as a PDF.

Helia is a **full-stack web application**. "Full-stack" means our team built both halves ourselves:

- the **front end**: the pages people see and click in their browser, and
- the **back end**: the PHP code that runs on the server and the MySQL database that stores everything.

**Where it runs:**

| Where | Address |
|---|---|
| Live on the internet | `http://heliashop.site.je` (free hosting by InfinityFree) |
| On our own computer (XAMPP) | `http://localhost/helia/` |
| Admin panel on our computer | `http://localhost/helia/admin/login.php` |

**What makes Helia Bangladeshi:**

- All prices are in **BDT (Taka)**, for example `BDT 8,500.00`.
- Payment choices are **Cash on Delivery**, plus a demo payment page for **bKash**, **Nagad** and **Visa**.
- Phone fields use the local `01XXXXXXXXX` format.
- Delivery covers **all 64 districts**: **Inside Dhaka Metro** costs BDT 60 (1 to 2 days) and **Outside Dhaka (Nationwide)** courier delivery costs BDT 120 (2 to 5 days). Orders of BDT 2,000 or more get **Free Nationwide Delivery**, and Cash on Delivery works in every district.
- The demo customers live in **Dhaka** (Dhanmondi, Uttara, Mirpur, Banani) and **Chattogram** (Agrabad, Nasirabad, GEC Circle, Halishahar), and a guest from **Sylhet** asks about nationwide courier delivery on the Support page.
- The products are things people really buy here: a Jamdani-inspired saree, an Eid panjabi, a cricket bat, the Bangladesh home jersey, a mini UPS for the WiFi router during load-shedding.
- The clock is set to Bangladesh time with `date_default_timezone_set('Asia/Dhaka');` in `config/db.php`.
- The two fonts, **Anek Bangla** and **Hind Siliguri**, are made for the Bangla script. The brand colours are called **Neel** (the Bangla word for blue) and **Marigold** (the gada phul used at weddings and festivals).

---

## 2. Technologies Used (4 Layers)

An easy way to remember the 4 layers is to think of Helia as a **restaurant**:

| Layer | Restaurant example | In Helia |
|---|---|---|
| 1. Frontend | The dining room the guest sees | HTML, CSS, Bootstrap, SVG, JavaScript |
| 2. Backend | The kitchen that prepares each order | PHP with PDO and sessions |
| 3. Database | The store room where all food is kept | MySQL database `helia_db` |
| 4. Server | The building that holds everything | Apache (XAMPP locally, InfinityFree online) |

### Layer 1: Frontend (runs in the visitor's browser)

| Technology | What it is, in simple words | Where we use it |
|---|---|---|
| **HTML5** | The skeleton of a page: headings, forms, buttons, tables | Every page (PHP prints the HTML) |
| **CSS3** | The look: colours, spacing, fonts, hover effects | `assets/css/theme.css`, `assets/css/style.css`, `admin/assets/style.css` |
| **Bootstrap 5.3.3** | A free library of ready-made CSS classes: grid, cards, buttons, menus, pop-up windows | Linked from the jsDelivr CDN on every page |
| **Bootstrap Icons 1.11.3** | A free set of icons used like text, for example `bi-cart3` or `bi-truck` | Buttons, menus, badges |
| **Google Fonts** | Free web fonts: **Anek Bangla** for headings and **Hind Siliguri** for normal text | Linked in `includes/header.php` and `admin/includes/header.php` |
| **Custom inline SVGs** | Pictures drawn with code (SVG = Scalable Vector Graphics, so they stay sharp at any size). "Inline" means the SVG code is written straight into the HTML instead of loading an image file. | The Helia logo and the 6 category icons, made in `includes/brand.php` |
| **JavaScript** | Small programs that run inside the browser | Light/Dark switch, loading spinners on buttons, colour picker, image preview, payment form labels, live search suggestions, quantity steppers, filters that apply as soon as they change, and the live delivery total at checkout |
| **Chart.js 4.4.1** | A library that draws charts | The 4 charts on the admin dashboard (`admin/index.php`) |
| **jsPDF 2.5.1 + jsPDF-AutoTable 3.8.2** | Libraries that build a PDF file inside the browser | "Export Report as PDF" on `admin/reports.php` |

A **CDN** (Content Delivery Network) is a fast public server that hosts popular libraries. We only link to it, so we do not keep copies of Bootstrap, Chart.js or jsPDF inside our project.

### Layer 2: Backend (runs on the server)

| Technology | What it is, in simple words | Where we use it |
|---|---|---|
| **PHP 8.2** | The server language. It runs *before* the page is sent, reads forms, talks to the database and builds the HTML. | Every `.php` file |
| **PDO** | "PHP Data Objects": PHP's built-in tool for talking to a database safely | `config/db.php` creates one `$pdo` connection that every page uses |
| **Prepared statements** | SQL written with `?` blanks. The real values are sent separately, so anything a user types can never change the SQL command. | Every query that uses user input |
| **`$_SESSION`** | A small memory box on the server for each visitor. The browser only keeps a cookie with the box's ID number. | Login, cart, wishlist, coupon, delivery area, recently viewed products, checkout, one-time messages |
| **`password_hash()` / `password_verify()`** | Turn a password into a one-way scramble (a "hash") and later check a typed password against it | Register, login, edit profile, forgot password, admin login |

**All the session keys in the project:**

| Session key | What it remembers | Where it is set |
|---|---|---|
| `user_id`, `user_name` | The logged-in customer | `login.php` |
| `admin_id`, `admin_name` | The logged-in admin | `admin/login.php` |
| `cart` | Products in the cart, like `[24 => ['quantity' => 1, 'color' => '#1D4ED8']]` | `includes/cart_helpers.php` |
| `wishlist` | A list of saved product ids, like `[12, 22]` | `wishlist.php` |
| `applied_coupon` | The coupon being used: its code and percent | `includes/cart_helpers.php` |
| `delivery_zone` | The delivery area: `Inside Dhaka` or `Outside Dhaka` (default `Inside Dhaka`) | `setSelectedDeliveryZone()` in `includes/delivery_helpers.php`, called by `cart.php` and `checkout.php` |
| `recently_viewed` | Up to 8 product ids the visitor opened, newest first, like `[12, 3, 16]` | `rememberRecentlyViewed()` in `includes/catalog_helpers.php`, called by `product_details.php` |
| `checkout_form`, `checkout_data` | The name, phone, address, delivery area and payment choice typed on checkout | `checkout.php` |
| `last_order_id` | The order that was just placed, so its confirmation page can open | `payment.php` |
| `message`, `message_type` | A one-time notice, like "Coupon HELIA10 applied" (called a "flash message") | Many pages; shown and then removed by the header |
| `reset_user_id`, `reset_email` | Which account is resetting its password | `forgot_password.php` |

### Layer 3: Database

- One MySQL database named **`helia_db`** with **9 tables**.
- On XAMPP the database program is **MariaDB 10.4**. MariaDB is a free, MySQL-compatible version, so the SQL is exactly the same.
- Tables use the **InnoDB** engine (the table type that supports foreign keys and transactions) and the **utf8mb4** character set (it can store every character, including Bangla letters).
- The full structure and sample data are saved in **`database.sql`**, exported from phpMyAdmin.

### Layer 4: Server

- **Apache** is the web server. It receives the browser's request and passes `.php` files to PHP.
- On our computers we use **XAMPP**: one installer that gives Apache + PHP + MariaDB + phpMyAdmin.
- On the internet we use **InfinityFree** free hosting at `http://heliashop.site.je`.
- **`.htaccess`** is a small Apache settings file. Ours has one rule: `ErrorDocument 404 /404.php`, which shows our custom "Page Not Found" page.
- **`config/db.php`** automatically connects to the local database on XAMPP and to the InfinityFree database online (see Question 10 in section 8).

**How one page loads, step by step:**

```
1. Browser asks for  /helia/products.php
2. Apache hands the file to PHP
3. PHP starts the session, connects with PDO and runs SQL on helia_db
4. PHP builds the finished HTML page
5. Apache sends the HTML back to the browser
6. Browser downloads the CSS, JavaScript, fonts and photos, then shows the page
```

---

## 3. Database Structure (All 9 Tables)

**Simple words first:**

- A **table** is like one Excel sheet. A **row** is one record (one product). A **column** is one detail (the price).
- A **primary key (PK)** is a column whose value is different for every row, like a student roll number. In all 9 tables the primary key is `id`.
- **AUTO_INCREMENT** means MySQL gives the next number by itself (1, 2, 3 ...).
- A **foreign key (FK)** is a column that stores the `id` of a row in *another* table. It links two tables, like writing your roll number on an exam paper so everyone knows whose paper it is.
- **UNIQUE** means no two rows can have the same value. For example, two customers cannot share one email.

### 3.1 `admins`: the people who can open the admin panel

| Column | Meaning |
|---|---|
| `id` | Primary key |
| `name` | Admin's name |
| `email` | Login email (UNIQUE) |
| `password` | The hashed password (never the real password) |
| `created_at` | When the row was added (filled in automatically) |

If this table is ever empty, `config/db.php` creates the first admin by itself from the `ADMIN_EMAIL` and `ADMIN_PASS` values in `config/env.php`.

### 3.2 `users`: customer accounts

| Column | Meaning |
|---|---|
| `id` | Primary key |
| `name` | Full name |
| `email` | Login email (UNIQUE) |
| `password` | Hashed password |
| `created_at` | Sign-up date, shown as "Member since" on the profile |
| `phone` | Mobile number |
| `address` | Delivery address |

### 3.3 `categories`: product groups

| Column | Meaning |
|---|---|
| `id` | Primary key |
| `name` | For example "Sports & Fitness" |
| `created_at` | When it was added |

### 3.4 `products`: everything the shop sells

| Column | Meaning |
|---|---|
| `id` | Primary key |
| `category_id` | **Foreign key** to `categories.id` |
| `serial_number` | A unique product code such as `HL-SPRT-1024` (`NOT NULL`, `UNIQUE`). The admin can type one, or leave the box blank and Helia makes one. |
| `name` | Product name |
| `description` | The product details, **one point per line**, like `Capacity: 1.8 litres`. The product page shows each line as a bullet point. |
| `price` | `DECIMAL(10,2)`: an exact money number with 2 decimal places |
| `stock` | How many are left |
| `color_variants` | Hex colour codes separated by commas, like `#006A4E,#F42A41,#FFFFFF` |
| `image` | Path of the photo, like `uploads/product_1795076986_7611.jpg` |
| `is_trending` | `1` = show in "Trending Products" on the homepage, `0` = not trending |
| `is_exclusive` | `1` = an **Exclusive** product. It gets a badge and appears in the homepage Exclusive Collection and the "Exclusive only" filter. |
| `created_at` | When it was added |

### 3.5 `coupons`: discount codes

| Column | Meaning |
|---|---|
| `id` | Primary key |
| `code` | The code customers type, like `HELIA10` (UNIQUE) |
| `discount_percent` | How many percent off |
| `expiry_date` | Last day the code works |
| `is_active` | `1` = on, `0` = switched off by the admin |

### 3.6 `orders`: one row for each order placed

| Column | Meaning |
|---|---|
| `id` | Primary key; this is the order number customers see and can track by |
| `user_id` | **Foreign key** to `users.id`. It is `NULL` (empty) when a guest orders without logging in. |
| `customer_name`, `phone`, `shipping_address` | Delivery details typed at checkout |
| `total_amount` | The final amount the customer pays: items total **minus** the coupon discount **plus** the delivery fee |
| `coupon_code` | The coupon text used, or `NULL`. This is a plain copy of the code, not a foreign key. |
| `payment_method` | For example `Cash on Delivery`, `bKash`, `Nagad` or `Demo Online Payment (bKash)` |
| `delivery_zone` | `ENUM('Inside Dhaka','Outside Dhaka')`, default `Inside Dhaka`: the delivery area chosen at checkout |
| `shipping_fee` | `DECIMAL(10,2)`, default `0.00`: the delivery fee charged (BDT 60 or BDT 120, or 0 when the order is BDT 2,000 or more) |
| `tracking_code` | `VARCHAR(20)`, UNIQUE, `NULL` until the order ships: the courier tracking code, like `HL-TRK-20261`. `admin/orders.php` fills it the first time the order is marked Shipped or Delivered, and customers can track the order by it. |
| `status` | `ENUM('Pending','Confirmed','Shipped','Delivered','Cancelled')`, default `Pending`. A **Cancelled** order is not counted as a sale and does not let the customer review its products. |
| `created_at` | Date and time of the order |

An **ENUM** column only accepts values from a fixed list. MySQL will not save a status like "Lost".

### 3.7 `order_items`: the products inside each order

| Column | Meaning |
|---|---|
| `id` | Primary key |
| `order_id` | **Foreign key** to `orders.id` |
| `product_id` | **Foreign key** to `products.id` |
| `quantity` | How many were bought |
| `price` | The price for one piece **at the moment of buying** |
| `color` | The colour the customer picked, like `#1D4ED8` |

### 3.8 `reviews`: star ratings and comments

| Column | Meaning |
|---|---|
| `id` | Primary key |
| `product_id` | **Foreign key** to `products.id` |
| `user_id` | **Foreign key** to `users.id`: the customer who wrote the review |
| `user_name` | A copy of the customer's name, saved when the review is posted |
| `rating` | A number with the rule `CHECK (rating between 1 and 5)` |
| `comment` | The review text |
| `created_at` | When it was posted |

A **CHECK** rule is a condition the database tests before saving. A rating of 7 is refused.

`UNIQUE KEY product_user (product_id, user_id)` means one customer can review one product only once. Before saving, PHP also checks that the customer really bought the product (see section 6, step 5).

### 3.9 `complaints`: messages to our support team

| Column | Meaning |
|---|---|
| `id` | Primary key. Customers see it as a ticket number like `HL-T0005`. |
| `user_id` | **Foreign key** to `users.id`. It is `NULL` when a guest sends the complaint. |
| `name`, `email`, `phone` | How our team can reach the customer |
| `order_code` | The order number the complaint is about, or `NULL`. PHP checks that the order exists and, for a logged-in customer, that it is their own. |
| `category` | `ENUM('Delivery Delay','Product Issue','Payment Query','Return & Refund','General Feedback')` |
| `subject`, `message` | A short title and the full complaint |
| `status` | `ENUM('Open','In Progress','Resolved')`, default `Open` |
| `admin_reply` | The admin's answer, shown to the customer on the Support page |
| `created_at`, `updated_at` | When it was sent, and when the admin last changed it (`ON UPDATE current_timestamp()` fills this in by itself) |

### 3.10 How the tables link together

```
 categories            users ---------------+
     |                   |                  |
     | one has many      | one has many     | one has many
     v                   v                  v
 products <----+      orders            complaints
     |         |         |
     |         |         | one has many
     |         +---- order_items
     | one has many
     v
 reviews <------------ users (the buyer who wrote it)

 admins and coupons stand alone.
 orders.coupon_code keeps a text copy of the code.
 complaints.order_code keeps a text copy of the order number.
```

- One **category** has many **products** (`products.category_id`).
- One **user** has many **orders** (`orders.user_id`).
- One **order** has many **order items** (`order_items.order_id`).
- One **product** can appear in many **order items** (`order_items.product_id`).
- One **product** has many **reviews** (`reviews.product_id`).
- One **user** writes many **reviews** (`reviews.user_id`), but only one per product.
- One **user** can send many **complaints** (`complaints.user_id`). Guests can send them too.

`order_items` is a **bridge table**. One order can hold many products, and one product can be in many orders. The bridge table connects them.

### 3.11 What happens when a linked row is deleted

| Foreign key | Points to | Rule | What it means in real life |
|---|---|---|---|
| `orders.user_id` | `users.id` | `ON DELETE SET NULL` | If a customer is deleted, their orders stay, but `user_id` becomes empty |
| `order_items.order_id` | `orders.id` | `ON DELETE CASCADE` | If an order is deleted, its items are deleted too |
| `order_items.product_id` | `products.id` | `ON DELETE SET NULL` | If a product is deleted, old orders stay and show "Product no longer available" |
| `products.category_id` | `categories.id` | `ON DELETE SET NULL` | If a category is deleted, its products become "Uncategorized" |
| `reviews.product_id` | `products.id` | `ON DELETE CASCADE` | If a product is deleted, its reviews are deleted too |
| `reviews.user_id` | `users.id` | `ON DELETE SET NULL` | If a customer is deleted, their reviews stay but lose the link and the Verified Purchase badge |
| `complaints.user_id` | `users.id` | `ON DELETE SET NULL` | If a customer is deleted, their complaints stay in the support history |

**SET NULL** = "keep the row, just empty the link". **CASCADE** = "delete the child rows as well".

### 3.12 Smart design choices you can explain

- **`order_items.price` saves the price again.** If the admin changes a product's price next month, old orders still show what the customer really paid.
- **`orders` keeps its own copy of name, phone and address.** Guests can order without an account, and an old order keeps the address it was really sent to.
- **`orders.total_amount` is the final amount.** Pages work out the discount as *items total plus `shipping_fee` minus `total_amount`*.
- **`orders.shipping_fee` and `orders.delivery_zone` save the delivery as it was charged.** If the delivery prices change later, old receipts still show the real fee, and the admin can report sales without delivery fees (Net Revenue).
- **Reviews are tied to real buyers.** `reviews.user_id` links each review to a customer, and the UNIQUE key on (`product_id`, `user_id`) stops a second review of the same product. `user_name` keeps a copy of the name, so the review still shows a name if the account is deleted later.
- **`products.serial_number` is UNIQUE.** Two products can never share a code, so a customer or the support team can find any product from its serial number.
- **`orders.tracking_code` is UNIQUE.** Two parcels can never share a tracking code. The column stays `NULL` until the order ships, and a UNIQUE column allows many `NULL` values.
- **`complaints.order_code` is text, not a foreign key.** A guest can mention an order number too, and the complaint stays readable even if that order is deleted later. PHP checks the number before saving.
- **Money uses `DECIMAL(10,2)`.** Decimal numbers are exact, so BDT amounts never get tiny rounding errors.

---

## 4. Seeded Bangladeshi Store Data

**Seed data** is ready-made sample data that fills the database so the website looks real from the first minute. It all comes from `database.sql`.

| Table | Rows |
|---|---|
| `admins` | 1 |
| `users` | 13 customers (customer 13 is the all-in-one presentation demo account) |
| `categories` | 6 |
| `products` | 24 (4 in each category, 6 of them exclusive) |
| `coupons` | 4 |
| `orders` | 25 (20 with a tracking code) |
| `order_items` | 48 |
| `reviews` | 26 (all from verified buyers) |
| `complaints` | 10 |

### 4.1 The 6 categories

| ID | Category | Products |
|---|---|---|
| 1 | Electronics & Gadgets | 4 |
| 2 | Sports & Fitness | 4 |
| 3 | Fashion & Lifestyle | 4 |
| 4 | Home & Kitchen | 4 |
| 5 | Books & Stationery | 4 |
| 6 | Health & Personal Care | 4 |

### 4.2 The 24 products

Every product has a real photo in the `uploads/` folder, a unique serial number and its details written as bullet points (one `Label: value` line each, like `Capacity: 1.8 litres`). Most have colour variants.

| ID | Serial number | Product | Category | Price (BDT) | Stock | Trending | Exclusive |
|---|---|---|---|---|---|---|---|
| 1 | `HL-BOOK-1001` | Premium Gel Pen Set | Books & Stationery | 320 | 85 | | |
| 2 | `HL-HLTH-1002` | Herbal Neem & Turmeric Face Wash (150ml) | Health & Personal Care | 380 | 70 | | |
| 3 | `HL-HOME-1003` | Rechargeable LED Emergency Light | Home & Kitchen | 990 | 55 | | |
| 4 | `HL-ELEC-1004` | Mini UPS for WiFi Router (12V) | Electronics & Gadgets | 2,150 | 18 | | |
| 5 | `HL-FASH-1005` | Genuine Leather Men's Wallet | Fashion & Lifestyle | 1,250 | 40 | | Yes |
| 6 | `HL-SPRT-1006` | Anti-Slip TPE Yoga Mat (6mm) | Sports & Fitness | 1,650 | 30 | | |
| 7 | `HL-BOOK-1007` | A5 Hardcover Dotted Journal (192 Pages) | Books & Stationery | 450 | 60 | | |
| 8 | `HL-HLTH-1008` | Non-Contact Infrared Thermometer | Health & Personal Care | 1,290 | 9 | | |
| 9 | `HL-HOME-1009` | Non-Stick Granite Frying Pan (26cm) | Home & Kitchen | 1,450 | 22 | | |
| 10 | `HL-ELEC-1010` | 20000mAh Fast-Charging Power Bank (22.5W) | Electronics & Gadgets | 2,350 | **0 (Out of Stock)** | | |
| 11 | `HL-FASH-1011` | Canvas Low-Top Sneakers | Fashion & Lifestyle | 2,890 | 83 | Yes | |
| 12 | `HL-SPRT-1012` | Official Bangladesh Home Jersey (Dry-Fit Edition) | Sports & Fitness | 1,850 | **2 (Low Stock)** | Yes | |
| 13 | `HL-BOOK-1013` | Scientific Calculator (417 Functions) | Books & Stationery | 1,350 | **0 (Out of Stock)** | | |
| 14 | `HL-HLTH-1014` | Rechargeable Beard & Hair Trimmer | Health & Personal Care | 2,190 | 19 | | |
| 15 | `HL-HOME-1015` | Stainless Steel Electric Kettle (1.8L) | Home & Kitchen | 1,790 | 34 | | |
| 16 | `HL-ELEC-1016` | AMOLED Smartwatch with Bluetooth Calling | Electronics & Gadgets | 4,990 | **3 (Low Stock)** | Yes | |
| 17 | `HL-FASH-1017` | Premium Cotton Panjabi (Eid Collection) | Fashion & Lifestyle | 2,450 | 16 | Yes | Yes |
| 18 | `HL-SPRT-1018` | FIFA-Quality Match Football (Size 5) | Sports & Fitness | 2,450 | 25 | Yes | |
| 19 | `HL-BOOK-1019` | Bangla Classic Literature Box Set | Books & Stationery | 1,850 | 12 | | Yes |
| 20 | `HL-HLTH-1020` | Digital Blood Pressure Monitor (Upper Arm) | Health & Personal Care | 3,250 | 14 | | |
| 21 | `HL-HOME-1021` | Digital Air Fryer (5.5L) | Home & Kitchen | 8,950 | 6 | | Yes |
| 22 | `HL-ELEC-1022` | ANC Wireless Earbuds Pro (Bluetooth 5.3) | Electronics & Gadgets | 3,450 | 42 | Yes | |
| 23 | `HL-FASH-1023` | Jamdani-Inspired Half-Silk Saree | Fashion & Lifestyle | 6,800 | **3 (Low Stock)** | Yes | Yes |
| 24 | `HL-SPRT-1024` | Grade-A English Willow Cricket Bat | Sports & Fitness | 8,500 | 7 | | Yes |

Quick facts: prices go from **BDT 320** (gel pens) to **BDT 8,950** (air fryer). **7 products are trending**, **6 are exclusive**, **3 are low in stock** (1 to 5 left) and **2 are out of stock**.

**Serial number format:** `HL-` + a category code + `-` + (1000 + the product id). The codes are `ELEC`, `SPRT`, `FASH`, `HOME`, `BOOK` and `HLTH`. A new category that matches none of these gets `GENL`.

**Bestsellers on the homepage** (units sold in orders that are not cancelled): Premium Gel Pen Set (5), Bangladesh Home Jersey (4), Face Wash (4) and Cricket Bat (3). When two products sold the same number, the one that earned more money comes first. That is why the Jersey (BDT 7,400) is ahead of the Face Wash (BDT 1,520), and the Cricket Bat (BDT 25,500) beats the five other products that also sold 3 each: the Smartwatch, the Earbuds, the Panjabi, the Box Set and the Journal.

### 4.3 The 13 customers (9 in Dhaka, 4 in Chattogram)

All 13 customers use the **same demo password as the admin account** (see section 7). Customer 13, Arif Mahmud, is the all-in-one presentation demo account described in section 7.1.

| ID | Name | Email | Area |
|---|---|---|---|
| 1 | Tanvir Ahmed | tanvir.ahmed@gmail.com | Dhanmondi, Dhaka |
| 2 | Nusrat Jahan | nusrat.jahan@gmail.com | Uttara, Dhaka |
| 3 | Nafis Sadik | nafis.sadik@gmail.com | Mirpur 10, Dhaka |
| 4 | Sadia Islam | sadia.islam@yahoo.com | Banani, Dhaka |
| 5 | Mahfuzur Rahman | mahfuzur.rahman@gmail.com | Agrabad, Chattogram |
| 6 | Farhana Akter | farhana.akter@gmail.com | Nasirabad, Chattogram |
| 7 | Tahmid Hasan | tahmid.hasan@outlook.com | GEC Circle, Chattogram |
| 8 | Sabrina Chowdhury | sabrina.chowdhury@gmail.com | Halishahar, Chattogram |
| 9 | Rakibul Islam | rakibul.islam@gmail.com | Dhanmondi, Dhaka |
| 10 | Ayesha Siddiqua | ayesha.siddiqua@gmail.com | Uttara, Dhaka |
| 11 | Imran Hossain | imran.hossain@yahoo.com | Mirpur, Dhaka |
| 12 | Tasnim Ferdous | tasnim.ferdous@gmail.com | Banani, Dhaka |
| 13 | Arif Mahmud | showcase@helia.com | Dhanmondi, Dhaka (presentation demo account) |

Every customer has an 11-digit phone number starting with `01` and a full street address.

### 4.4 The 4 coupons (all active)

| Code | Discount | Valid until |
|---|---|---|
| `HELIA10` | 10% | 30 June 2027 |
| `NATIONWIDE15` | 15% | 31 January 2027 |
| `SPORTS20` | 20% | 31 March 2027 |
| `BANGLADESH12` | 12% | 31 December 2026 |

`NATIONWIDE15` and `BANGLADESH12` were called `DHAKA15` and `CTG12` before the nationwide delivery update. They were renamed because Helia no longer serves only Dhaka and Chattogram. In the admin panel, `BANGLADESH12` shows **Expiring soon** during its last 30 days.

### 4.5 The 25 orders (4 June 2026 to 9 December 2026)

| Status | Orders | Order numbers |
|---|---|---|
| Delivered | 17 | #1 to #16, #23 |
| Shipped | 3 | #17, #18, #24 |
| Confirmed | 3 | #19, #20, #25 |
| Pending | 2 | #21, #22 |

- **Payment:** 9 Cash on Delivery, 9 bKash, 7 Nagad.
- **Coupons used in 8 orders:** HELIA10 (#3, #7, #23), NATIONWIDE15 (#12, #19), SPORTS20 (#11, #16), BANGLADESH12 (#9).
- **Delivery area:** 17 orders are **Inside Dhaka** and 8 are **Outside Dhaka** (#2, #4, #7, #9, #14, #16, #18, #21, all going to Chattogram). 24 of the 25 orders are over BDT 2,000, so they had free delivery and `shipping_fee` is `0.00`. Order #25 (one BDT 1,250 wallet) is under BDT 2,000, so it paid the BDT 60 Inside Dhaka fee: `shipping_fee` is `60.00` and the total is BDT 1,310.00.
- **Tracking codes:** the 20 Shipped and Delivered orders each have one, from `HL-TRK-48213` (#1) to `HL-TRK-20261` (#24, the demo account's parcel). The 5 Pending and Confirmed orders (#19 to #22 and #25) have none yet: they get one when the admin marks them Shipped.
- **Total sales:** BDT 141,584.00, including the BDT 60 delivery fee of #25. The **Net Revenue** card on the admin dashboard leaves delivery fees out, so it shows **BDT 141,524.00**. **Average order:** about BDT 5,661.
- No seeded order is **Cancelled**. To show the new rules, the admin can cancel an order: it drops out of the sales numbers and no longer lets its customer review those products.

| Month | Orders | Revenue (BDT) |
|---|---|---|
| June 2026 | 2 | 14,190.00 |
| July 2026 | 3 | 15,130.00 |
| August 2026 | 3 | 18,425.00 |
| September 2026 | 3 | 24,802.00 |
| October 2026 | 5 | 25,552.50 |
| November 2026 | 7 | 35,334.50 |
| December 2026 | 2 | 8,150.00 |
| **Total** | **25** | **141,584.00** |

Every `total_amount` matches its items exactly. Example, order **#11** by Imran Hossain:
Cricket Bat 8,500 + 3 Jerseys (3 x 1,850 = 5,550) + Football 2,450 = **16,500**. Coupon SPORTS20 takes 20% off (3,300), so the total is **BDT 13,200.00**.

### 4.6 The 26 reviews

- 15 five-star, 9 four-star and 2 three-star reviews. **Average rating: 4.5 out of 5.**
- Each review is written by one of the 13 customers about something they bought, with local details (nets near Dhanmondi Lake, morning cha, a bus ride from GEC to Patenga).
- Every review is linked to its customer with `reviews.user_id`, so all 26 show a **Verified Purchase** badge.

### 4.7 The 10 complaints

| Ticket | From | Order | Category | Status |
|---|---|---|---|---|
| `HL-T0001` | Farhana Akter (Nasirabad, Chattogram) | #9 | Product Issue | Resolved |
| `HL-T0002` | Tasnim Ferdous (Banani) | #12 | Return & Refund | Resolved |
| `HL-T0003` | Nafis Sadik (Mirpur 10) | #17 | Delivery Delay | In Progress |
| `HL-T0004` | Sadia Islam (Banani) | #19 | Payment Query | Resolved |
| `HL-T0005` | Ayesha Siddiqua (Uttara) | #22 | Payment Query | Open |
| `HL-T0006` | Rakibul Islam (Dhanmondi) | #20 | Delivery Delay | Open |
| `HL-T0007` | Mehedi Hasan (guest, Chattogram) | none | General Feedback | Resolved |
| `HL-T0008` | Arif Chowdhury (guest, Sylhet) | none | General Feedback | Open |
| `HL-T0009` | Arif Mahmud (demo account, Dhanmondi) | #23 | Product Issue | Resolved |
| `HL-T0010` | Arif Mahmud (demo account, Dhanmondi) | #24 | Delivery Delay | In Progress |

That is **3 Open, 2 In Progress and 5 Resolved**, and 6 of them already have a reply from the admin. Ticket `HL-T0004` asks about the `NATIONWIDE15` coupon, and ticket `HL-T0008` asks how many days nationwide courier delivery takes to Sylhet and whether Cash on Delivery works outside Dhaka. The ticket number is made by `formatTicketNumber()`, which adds `HL-T` and pads the id to 4 digits, so complaint 5 becomes `HL-T0005`.

---

## 5. Complete Team Work Distribution Table

| Member | Module | Exact files |
|---|---|---|
| **Aditya** | Admin Dashboard & Management | `admin/login.php`, `admin/index.php`, `admin/products.php`, `admin/product_form.php`, `admin/categories.php`, `admin/orders.php`, `admin/customers.php`, `admin/coupons.php`, `admin/complaints.php`, `admin/reports.php`, `admin/includes/header.php`, `admin/includes/footer.php`, `admin/assets/style.css`, `admin/assets/script.js`, `admin/auth_check.php`, `admin/logout.php`, `config/db.php`, `uploads/`, `database.sql` |
| **Rahela** | Order Management & Reviews | `my_orders.php`, `order_details.php`, `order_tracking.php`, `product_reviews.php`, `admin/reviews.php`, `includes/review_helpers.php` |
| **Jasi** | Authentication, User Profile & Customer Support | `register.php`, `login.php`, `logout.php`, `profile.php`, `edit_profile.php`, `forgot_password.php`, `includes/user_auth.php`, `complaints.php`, `includes/complaint_helpers.php` |
| **Eshita** | Homepage & Product Pages | `index.php`, `products.php`, `product_details.php`, `categories.php`, `search.php`, `search_suggest.php`, `includes/product_helpers.php`, `includes/product_card.php`, `includes/showcase_helpers.php`, `includes/catalog_helpers.php` |
| **Shoka** | UI Design, Shared Components & Integration | `includes/header.php`, `includes/footer.php`, `includes/account_sidebar.php`, `includes/ui_helpers.php`, `includes/brand.php`, `assets/css/style.css`, `assets/css/theme.css`, `assets/js/main.js`, `404.php`, `.htaccess` |
| **Rafat** | Shopping Cart & Checkout | `cart.php`, `wishlist.php`, `checkout.php`, `payment.php`, `order_confirmation.php`, `includes/cart_helpers.php`, `includes/delivery_helpers.php` |

Helper files and their owners: `includes/cart_helpers.php` holds all the cart and coupon logic, so it is in Rafat's list. `includes/product_card.php` draws each product card, so it is in Eshita's list. The small admin support files (`auth_check.php`, `logout.php`, `includes/footer.php`, `assets/script.js`) are in Aditya's list. The newer helpers follow the same idea: `includes/review_helpers.php` holds the verified-purchase rule (Rahela), `includes/complaint_helpers.php` holds the complaint lists and support contacts (Jasi), `includes/showcase_helpers.php` finds the Bestsellers and Exclusive products (Eshita), `includes/catalog_helpers.php` runs the shop filters, related products, recently viewed and search suggestions (Eshita), and `includes/delivery_helpers.php` holds the delivery areas, fees and the free delivery rule (Rafat). Shoka connects the new pieces in the shared header, footer, `main.js` and `style.css`.

---

## 6. How the Full Website Works (User & Admin Flow)

These steps happen in this order for a real customer.

**Step 1: Browse products**
- `index.php` shows the hero banner with live counts (24 products, 6 categories, 26 reviews) and the **Nationwide delivery** promise, the 6 category tiles, the top 4 **Bestsellers**, the **Exclusive Collection** and up to 8 trending products.
- `products.php` is the one shop page. The category tiles, the **Categories** menu and the footer all open `products.php?category=2`, and an old `categories.php?id=2` link is redirected there. The sidebar has search, categories with live counts, a price range with quick price chips, and **In stock only**, **Exclusive only** and **Bestsellers** switches. The toolbar shows the result count and 5 sort orders, and each active filter becomes a chip that can be removed. On phones the sidebar becomes a slide-in **Filters** drawer and the categories become pills.
- Typing in the top search box shows up to 6 live suggestions from `search_suggest.php`. Pressing Enter opens `search.php?q=kettle`, which searches names, descriptions and serial numbers.
- `product_details.php?id=24` shows one product with its photo, price, serial number, Exclusive and Bestseller badges, stock badge (with an "Only 3 left in stock" warning when 1 to 5 are left), colour choices, a quantity stepper, delivery information, bullet-point details, average rating, latest reviews, **You May Also Like** (4 more from the same category) and **Recently Viewed**.

**Step 2: Register and log in**
- `register.php` checks the form, hashes the password with `password_hash()` and saves a row in `users`.
- `login.php` checks the password with `password_verify()` and saves `$_SESSION['user_id']` and `$_SESSION['user_name']`.
- `profile.php` and `edit_profile.php` show and update the account.
- When a guest clicks **Sign In to Review**, the link is `login.php?redirect=...`, so after logging in they land back on the same product. Only safe Helia page names are accepted as a redirect.

**Step 3: Wishlist and cart**
- The heart button posts to `wishlist.php`, which keeps product ids in `$_SESSION['wishlist']`.
- "Add to Cart" posts to `cart.php`, which calls `addToCart()` and keeps items in `$_SESSION['cart']`. It never allows more than the stock.
- In the cart, the minus and plus buttons change the quantity by one. The plus button is disabled at the stock limit, and at quantity 1 the minus button becomes a bin that removes the item.
- The cart summary shows a **free delivery progress bar** ("Add BDT 210.00 more to unlock Free Nationwide Delivery") and an **Inside Dhaka / Outside Dhaka** switch that is saved in `$_SESSION['delivery_zone']`.

**Step 4: Coupon, delivery, checkout and payment**
- A coupon can be applied in the cart or at checkout. `findValidCoupon()` only accepts codes that are active and not expired.
- `checkout.php` collects name, phone, shipping address, delivery area and payment method (Cash on Delivery or Demo Online Payment). Logged-in customers get these filled in from their profile. Picking a delivery area card updates the delivery fee and the grand total straight away.
- The delivery fee is BDT 60 inside Dhaka Metro and BDT 120 outside Dhaka, and it is BDT 0 when the items total is BDT 2,000 or more. `calculateTotals()` in `includes/cart_helpers.php` works out the subtotal, discount, delivery fee and grand total.
- `payment.php` confirms the order. It runs a **transaction** (a group of database changes that either all succeed or all cancel). The transaction saves the order in `orders` (with `delivery_zone` and `shipping_fee`), saves each product in `order_items` and lowers the product `stock`.
- `order_confirmation.php?id=26` shows the receipt with the delivery area and the delivery fee (or FREE).

**Step 5: Track and review**
- `my_orders.php` lists the customer's orders. `order_details.php?id=…` shows the products inside one order with their serial numbers and a **Rate & review** link for each product.
- `order_tracking.php` finds an order by its number (`24` or `#24`) or its tracking code (`HL-TRK-20261`) and shows a 4-step timeline: **Pending, Confirmed, Shipped, Delivered**. A **Cancelled** order shows a red notice instead.
- Reviews are for **verified buyers only**. The review form on `product_details.php` and `product_reviews.php` opens only when the logged-in customer has an order with that product that is not cancelled, and has not reviewed it yet. Guests and non-buyers see an alert card with a Sign In or Buy button. PHP runs the same check again when the form is sent, so a hand-made request is refused too.

**Step 6: Complaints & Support**
- The **Support** link in the menu and the footer opens `complaints.php`: contact details (the helpline **+880 1334331155**, `support@helia.com` and the 10:00 AM – 10:00 PM BST hours), a complaint form, an FAQ, and the delivery and return policies. The helpline is a `tel:+8801334331155` link, so tapping it on a phone starts a call. The footer shows the same number.
- The form needs a name, email, category, subject and message. Phone and order number are optional. Logged-in customers get their details filled in and can pick one of their own orders.
- Saving adds a row to `complaints` with status **Open** and shows a ticket number like `HL-T0011`.
- Logged-in customers see all their tickets under **My Complaints**, with the admin's reply once there is one.

**Step 7: The admin manages everything**
- `admin/login.php` lets the admin in. Every other admin page starts with `admin/auth_check.php`, which sends visitors without `$_SESSION['admin_id']` back to the login page.
- `admin/index.php`: 4 KPI cards (KPI = Key Performance Indicator, an important number): **Net Revenue**, **Pending Orders**, **Open Complaints** and **Total Customers**. Below them, the **Low-Stock Inventory Alert** lists products with 5 or fewer left, each with a **Restock** button, and **Action Alerts** lists what needs attention today. Then come 4 charts: Monthly Revenue, Orders by Status, Sales by Category and Top Selling Products.
- Products (add, edit, delete, photo upload, serial number, Trending and Exclusive switches), categories, orders (status tabs, search by order number, name or phone, change status including **Cancelled**), customers (orders, total spent, last order, join date), coupons (Live, Expiring soon, Paused or Expired, with an On/Off switch), reviews (delete), complaints (reply and change status) and reports (filter and export PDF).

**One order from start to finish:**

```
Customer: Product page -> Cart -> Checkout -> Payment -> Confirmation
                                                  |
               a new row in orders (status Pending), rows in order_items, stock reduced
                                                  |
Admin:    Orders page -> changes status to Confirmed -> Shipped (tracking code added) -> Delivered
                                                  |
Customer: Track Order page shows the green progress line moving forward
```

**A good live demo for the viva:**
1. Log in as `tanvir.ahmed@gmail.com`, open **Categories > Home & Kitchen** (it opens `products.php?category=4`), sort by **Price: Low to High** and open the Electric Kettle. The review area says only verified buyers can review, because Tanvir has never bought it.
2. Add the kettle (BDT 1,790) to the cart and apply `HELIA10`. The bar says "Add BDT 210.00 more to unlock Free Nationwide Delivery". With **Inside Dhaka** the total is 1,790 − 179 + 60 = **BDT 1,671.00**. Switch to **Outside Dhaka** and it becomes **BDT 1,731.00**.
3. Press plus on the kettle to make it 2 (BDT 3,580): the bar fills, the delivery fee is crossed out and shows **FREE**. Press minus to go back to 1 kettle.
4. Check out with Cash on Delivery and note the new order number (#26 on a fresh import). The receipt shows the kettle's serial number, `HL-HOME-1015`, the delivery area and the delivery fee.
5. Open the kettle again: the review form is now open. Post a review, and it appears with a **Verified Purchase** badge.
6. Log in to the admin panel. The dashboard's **Pending Orders** card has gone up by one. Open **Orders**, click the **Pending** tab, search for `#26` and change it to **Shipped**. The green message now ends with the order's new tracking code (`HL-TRK-` and 5 random digits). Type that code on Track Order to show the timeline moving forward.
7. Back in the shop, open **Support** and send a complaint about order #26. In **Admin > Complaints**, reply to it and mark it **Resolved**. Tanvir now sees the reply under My Complaints.

---

## 7. How to Run Locally on XAMPP

1. **Install XAMPP** (with PHP 8). Open the **XAMPP Control Panel** and click **Start** for **Apache** and **MySQL**.
2. **Put the project** in `C:\xampp\htdocs\helia\` so that `index.php` is at `C:\xampp\htdocs\helia\index.php`.
3. **Create the database:** open `http://localhost/phpmyadmin`, click **New**, type `helia_db`, choose `utf8mb4_general_ci` and click **Create**.
4. **Import the data:** click `helia_db`, open the **Import** tab, choose `database.sql` and click **Go**. The file starts with `DROP TABLE IF EXISTS` for all 9 tables, so you can import it again at any time, but **it replaces everything in those tables with the seed data**. To keep your own orders and only add the new columns, run the upgrade SQL from `README.md` instead.
5. **Nothing to change in `config/db.php`.** On localhost it uses host `localhost`, database `helia_db`, user `root` and an empty password, which is the XAMPP default. If your XAMPP is set up differently, put your values in `config/env.php` (see `README.md`). That file is in `.gitignore`, so it never goes to GitHub.
6. **Open the shop:** `http://localhost/helia/`
7. **Open the admin panel:** `http://localhost/helia/admin/login.php`
   - Email: `admin@helia.com`
   - Password: `admin123`
8. **Log in as a customer:** use any seeded email, for example `tanvir.ahmed@gmail.com`, with the same demo password as the admin. For the presentation, use the all-in-one demo account in section 7.1 below.

**If something goes wrong:**

| Problem | Fix |
|---|---|
| "Database connection failed" | MySQL is not started, or `helia_db` was not created and imported |
| Apache will not start | Another program is using port 80. Close it, or change Apache's port in XAMPP. |
| The page looks old after a CSS or JavaScript change | Press **Ctrl + F5** to reload. We also add `?v=5` to our CSS and JavaScript links for this reason. |
| "Unknown column 'delivery_zone'" after updating the files | The database is older than the code. Run Step 2 of "Updating an Existing Database" in `README.md`, or import `database.sql` again. |
| An old bookmark like `categories.php?id=2` | It still works: it redirects to `products.php?category=2`. |
| `showcase@helia.com` says "Invalid email or password" | The database was imported before the demo account existed. Import `database.sql` again, or run Step 3 of "Updating an Existing Database" in `README.md`. |
| A product shows a "No Photo" frame | Its image file is missing from `uploads/`. Upload a new photo from the admin product form. |
| A wrong address shows Apache's plain error page instead of ours | `.htaccess` points to `/404.php`, which is correct on the live site where Helia sits at the top of the domain. Locally Helia is inside `/helia/`, so open `http://localhost/helia/404.php` to see the page, or change the rule to `/helia/404.php`. |

### 7.1 All-in-One Presentation Demo Account

Log in once as this customer for the whole presentation. The seed data gives the account something for every customer feature, so nobody has to switch accounts or prepare orders on the day.

- **Email:** `showcase@helia.com`
- **Password:** `admin123` (the same demo password as the admin)
- **Customer:** Arif Mahmud, 01711223344, House 14, Road 7, Dhanmondi, Dhaka
- **Orders:** #23 **Delivered** (Trimmer, Sneakers and Frying Pan, `HELIA10`, BDT 5,877.00, tracking code `HL-TRK-39507`), #24 **Shipped** (Smartwatch and Box Set, BDT 6,840.00, tracking code `HL-TRK-20261`) and #25 **Confirmed** (Leather Wallet, BDT 1,250 + BDT 60 delivery = BDT 1,310.00, no tracking code until it ships)
- **Reviewed:** Rechargeable Beard & Hair Trimmer (5 stars) and Canvas Low-Top Sneakers (4 stars)
- **Bought, not reviewed:** Non-Stick Granite Frying Pan (26cm), for the live review
- **Never bought:** Stainless Steel Electric Kettle (1.8L), for the blocked review card
- **Tickets:** `HL-T0009` (Resolved, with an admin reply, about #23) and `HL-T0010` (In Progress, about the shipped order #24, no reply yet)
- **Helpline on the site:** +880 1334331155

| Step | What to show | Who explains it |
|---|---|---|
| 1 | Sign in. The header greets Arif, and the footer shows the +880 1334331155 helpline. | Jasi, Shoka |
| 2 | **My Orders**: #25 Confirmed, #24 Shipped, #23 Delivered, with the tracking codes of #24 and #23 under their numbers. | Rahela |
| 3 | **Track** #24: the progress line stops at Shipped, "Your order is on the way.", with tracking code `HL-TRK-20261`. Type that code in the Track Order box to find the same parcel. | Rahela |
| 4 | Order #23: three products, the `HELIA10` discount (BDT 653.00) and FREE delivery. Order #25: the BDT 60 Inside Dhaka delivery fee. | Rafat, Rahela |
| 5 | Trimmer (`product_details.php?id=14`): Arif's 5-star review with a **Verified Purchase** badge and "Thanks, you have already reviewed this item". | Eshita, Rahela |
| 6 | Frying Pan (`product_details.php?id=9`): the form is open. Post a review live and it appears straight away. | Rahela |
| 7 | Electric Kettle (`product_details.php?id=15`): "You are not eligible to review this item" with a **Buy this item** button. | Rahela |
| 8 | **Support**: `HL-T0009` shows the admin's reply, and `HL-T0010` shows "Waiting for a reply from our team." | Jasi |
| 9 | Admin panel, **Complaints**: reply to `HL-T0010` and mark it **Resolved**, then refresh Arif's Support page. | Aditya, Jasi |
| 10 | Admin dashboard and **Customers**: Net Revenue BDT 141,524.00, 13 customers, and Arif with 3 orders and BDT 14,027.00. Change #25 to **Shipped**: the green message shows its new tracking code. Track #25 by that code. | Aditya, Rahela |

The numbers come from a fresh import of `database.sql`. Import it again after a rehearsal to reset everything: the live review, the admin reply and any test orders disappear. To add the account to a database you want to keep, run Steps 3 and 4 of "Updating an Existing Database" in `README.md`.

---

## 8. 25 Common Group Viva Questions & Simple Answers

**1. Why did you choose PHP and MySQL?**
They are free, easy to learn and work together very well. XAMPP gives us both in one install, and almost every cheap or free hosting service (like InfinityFree) supports them, so we could put Helia online without extra cost.

**2. What is the difference between the frontend and the backend in Helia?**
The frontend is what runs in the browser: HTML, CSS, Bootstrap, SVG icons and JavaScript. The backend is what runs on the server: PHP code that reads forms, checks rules, talks to MySQL and builds the page. The user never sees our PHP code, only the HTML it produces.

**3. What happens when someone opens a Helia page?**
The browser asks Apache for the page, Apache runs the PHP file, PHP runs SQL queries on `helia_db` through PDO, then PHP builds an HTML page and sends it back. The browser then loads the CSS, JavaScript, fonts and photos.

**4. How do you protect the site from SQL injection?**
SQL injection is when someone types SQL code into a form to trick the database. We use **prepared statements**: the SQL has `?` blanks and the values are sent separately. For example, in `login.php`:
```php
$stmt = $pdo->prepare('SELECT id, name, password FROM users WHERE email = ?');
$stmt->execute([$email]);
```
Whatever the user types is treated only as data, never as SQL. We also check numbers with `ctype_digit()` or `(int)` before using them.

Before any of that, the pages read their form fields and link values with `readInputText()`, which sits next to `e()` in `config/db.php`:
```php
function readInputText($source, $key, $default = '')
{
    $value = $source[$key] ?? $default;

    return is_string($value) ? $value : $default;
}
```
For example, `login.php` reads the email with `strtolower(trim(readInputText($_POST, 'email')))`. A normal form always sends text, but a hand-made request can send an array such as `email[]=x`, and `trim()` on an array would stop the page with a PHP error. `readInputText()` returns an empty string instead (or the default we pass), so the page simply shows its normal "Please enter your email and password." message.

**5. How do you protect the site from XSS?**
XSS (cross-site scripting) is when someone types HTML or JavaScript into a form, hoping it runs on other people's screens. Every value we print goes through our `e()` helper in `config/db.php`:
```php
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
```
It turns `<` into `&lt;`, so a `<script>` tag shows up as plain text and never runs. In the admin charts we also use `json_encode(..., JSON_HEX_TAG)` when we pass data to JavaScript.

**6. How are passwords stored?**
Never as plain text. `password_hash($password, PASSWORD_DEFAULT)` turns the password into a one-way hash such as `$2y$10$...` (bcrypt). At login, `password_verify()` checks the typed password against the hash. Even we cannot read a customer's password from the database.

**7. How does the website remember who is logged in?**
With **sessions**. After a correct login we save `$_SESSION['user_id']` and `$_SESSION['user_name']` on the server. The browser keeps only a session cookie (the box number). On every page `session_start()` opens the same box. We call `session_regenerate_id(true)` right after login, which gives the visitor a new box number so an old stolen number becomes useless.

**8. How do you stop a normal visitor from opening admin pages?**
Every admin page starts with `require_once 'auth_check.php';`. That file checks `$_SESSION['admin_id']`. If it is missing, the visitor is sent to `login.php` and the page stops with `exit;`. Customer pages like My Orders use `includes/user_auth.php` the same way with `$_SESSION['user_id']`.

**9. How does Helia work on mobile phones?**
We use the **Bootstrap grid** (rows and columns that change size on different screens). For example, the homepage shows products 2 per row on phones (`row-cols-2`), 3 on tablets (`row-cols-md-3`) and 4 on laptops (`row-cols-lg-4`). The top menu folds into a menu button below 992 pixels, and the admin sidebar becomes a slide-in panel (`offcanvas-lg`). On the shop page the filter sidebar uses the same `offcanvas-lg` class, so on phones it becomes a slide-in **Filters** drawer and the categories become a row of pills. My Orders switches from a table to cards on small screens. Our own CSS media queries fine-tune the hero for phones as narrow as 375 pixels.

**10. How does the same code use one database on XAMPP and another online?**
`config/db.php` checks the server's name:
```php
$serverName = $_SERVER['SERVER_NAME'] ?? 'localhost';
$isLocal = in_array($serverName, ['localhost', '127.0.0.1', '::1']);
```
If it is `localhost`, it uses `helia_db` with user `root` and no password, unless `config/env.php` gives other `LOCAL_` values. Otherwise it uses the `LIVE_` values for the InfinityFree database from `config/env.php`. That file is in `.gitignore`, so passwords never reach GitHub, and we upload the same files without editing the config before deploying.

**11. What are primary keys and foreign keys? Give an example from Helia.**
A primary key is a unique id for each row, like `orders.id = 11`. A foreign key is a column that points to another table's id. `order_items.order_id = 11` tells us which order an item belongs to, and `order_items.product_id = 24` tells us the item is the Cricket Bat.

**12. What happens to stock when someone places an order?**
In `payment.php` we start a transaction with `$pdo->beginTransaction()`. We lock each product row with `SELECT ... FOR UPDATE` and check there is enough stock. Then we insert the order and its items and run `UPDATE products SET stock = GREATEST(0, stock - ?) WHERE id = ?`, and finally call `$pdo->commit()`. If anything fails, `rollBack()` cancels everything, so we never get half an order.

**13. How does dark mode work?**
Bootstrap 5.3 changes its colours when the `<html>` tag has `data-bs-theme="dark"`. Our button in `assets/js/main.js` switches this attribute and saves the choice in `localStorage` (a small storage space inside the browser). A tiny script at the top of the header reads the saved choice before the page draws, so the page never flashes white. `theme.css` sets our own dark colours under `[data-bs-theme=dark]`.

**14. Did you use AJAX?**
Only in one place. AJAX means JavaScript talking to the server in the background without reloading the page. The live search suggestions call `search_suggest.php?q=...` with `fetch()` and show the answer under the search box. Everything else is a normal form. After a POST form, PHP redirects with `header('Location: ...')`. This is called **Post/Redirect/Get**, and it means that pressing refresh never submits the same form twice.

**15. What would you improve next?**
We would be honest about these points:
- Add CSRF tokens. These are secret hidden form values that stop other websites from submitting forms on a logged-in user's behalf.
- Send a reset link by email in Forgot Password, instead of trusting the email alone.
- Add pages ("pagination") when the product list grows large.
- Connect a real payment gateway, and send our tracking codes to a real courier service so customers can follow the parcel live.
- Email the customer automatically when the admin replies to a complaint.
- Let the admin change the delivery fees and the free delivery amount from the panel instead of in `includes/delivery_helpers.php`.

**16. How do you make sure only real buyers can write a review?**
`hasPurchasedProduct()` in `includes/review_helpers.php` counts the customer's orders that contain the product and are not cancelled:
```sql
SELECT COUNT(*)
FROM orders
JOIN order_items ON order_items.order_id = orders.id
WHERE orders.user_id = ? AND order_items.product_id = ? AND orders.status <> 'Cancelled'
```
If the count is 0, the page shows an alert card instead of the form. When a review is sent, `submitVerifiedReview()` runs the same check again on the server, so a hidden or hand-made form is refused. The database adds a UNIQUE key on (`product_id`, `user_id`), so one customer can review a product only once.

**17. How does the Complaints & Support page work?**
`complaints.php` checks every field in PHP (valid email, a Bangladeshi mobile number if given, an order number that really exists, a category from a fixed list, a message of 10 to 2,000 characters) and saves the complaint with a prepared `INSERT`. The customer gets a ticket number like `HL-T0011`. In `admin/complaints.php` the admin filters by status or category, writes a reply and changes the status to In Progress or Resolved. A ticket cannot be marked Resolved without a reply. Logged-in customers see the reply on their Support page.

**18. How is the Bestsellers list worked out?**
`getBestsellerProducts()` in `includes/showcase_helpers.php` adds up `order_items.quantity` for each product, skipping cancelled orders, sorts by units sold (and then by money earned) and keeps the top 4. If fewer than 4 products have sales, the best-rated products that are in stock fill the empty places. Nothing is chosen by hand, so the list changes as people buy.

**19. What is a product serial number, and how is it made?**
It is a unique code for each product, like `HL-SPRT-1024`, saved in `products.serial_number` with a `UNIQUE` key. If the admin leaves the box empty, `generateSerialNumber()` builds `HL-` + the category code + `-` + (1000 + the product id) and adds 1 until the code is free. A typed serial is checked with a pattern (letters, numbers and single dashes) and with `serialNumberExists()`. Customers see it on product pages, cards, order pages and receipts, and can search by it.

**20. What changes when an order is Cancelled?**
`Cancelled` is a fifth value in the `orders.status` ENUM. The dashboard, reports, Bestsellers and the admin Customers page use `status <> 'Cancelled'`, so a cancelled order does not count as a sale. It also no longer gives the customer the right to review those products, and the Track Order page shows a red "Order cancelled" notice instead of the timeline.

**21. How does Helia deliver all over Bangladesh, and how is the delivery fee worked out?**
`includes/delivery_helpers.php` has two delivery areas: **Inside Dhaka** (shown as Inside Dhaka Metro, BDT 60, 1 to 2 days) and **Outside Dhaka** (shown as Outside Dhaka (Nationwide), BDT 120, 2 to 5 days). Together they cover all 64 districts. `calculateShippingFee()` returns 0 when the items total is BDT 2,000 or more, otherwise the fee of the chosen area:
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
`payment.php` works the fee out again on the server and saves it in `orders.shipping_fee` with the area in `orders.delivery_zone`, so a changed form cannot lower it.

**22. Why did you merge the category page into the shop page?**
`categories.php` and `products.php` showed the same products in two different ways. Now there is one shop page, so every filter works together: a customer can pick a category, a price range, In stock only and a sort order at the same time. `categories.php` still exists, but it only sends a `301` (moved permanently) redirect to `products.php?category=...`, so old links and bookmarks keep working.

**23. How do the shop filters stay safe?**
`readCatalogFilters()` in `includes/catalog_helpers.php` reads every value from `$_GET` and checks it: the category must be one of the real categories, prices must be numbers (and are swapped if min is bigger than max), the switches must be exactly `1`, and the sort must be one of 5 known keys. `getCatalogConditions()` then builds the `WHERE` part with `?` placeholders only, and `buildLikePattern()` escapes `%` and `_` so a search for `%` does not match everything.

**24. How does the Low-Stock Inventory Alert work?**
`admin/index.php` runs `SELECT ... FROM products WHERE products.stock <= 5 ORDER BY products.stock ASC, products.name LIMIT 8`, so the products that are out of stock come first. Each row shows "Out of stock" or "2 left" and a **Restock** button that opens `product_form.php?id=12#stock`, which jumps straight to the stock box of that product.

**25. What is a tracking code, and where does it come from?**
It is the courier code of a parcel, like `HL-TRK-20261`, saved in `orders.tracking_code` with a `UNIQUE` key. A new order has none. The first time the admin marks an order **Shipped** (or straight **Delivered**), `admin/orders.php` calls `assignTrackingCode()` from `includes/delivery_helpers.php`. It makes `HL-TRK-` plus 5 random digits with `random_int(10000, 99999)`, checks the table so no other order has that code, and saves it only if the order has no code yet, so the code never changes. Customers see it on My Orders, Order Details and Track Order, and can type it on Track Order instead of the order number. Unlike the order number, which simply counts up, the code is random.

---

## 9. Update History

### 9.1 Latest update: Nationwide delivery, one shop page and smarter shopping

| # | Change | What people see | Main files | Who explains it |
|---|---|---|---|---|
| 1 | Nationwide delivery | All 64 districts, an Inside Dhaka Metro (BDT 60) or Outside Dhaka (BDT 120) delivery area, free from BDT 2,000, the fee saved on every order, and no more Dhaka-only or Chattogram-only wording anywhere | `includes/delivery_helpers.php`, `cart.php`, `checkout.php`, `payment.php`, `order_confirmation.php` | Rafat |
| 2 | Nationwide wording on Support, footer and homepage | The Support page has a Nationwide delivery card, a "Do you deliver outside Dhaka?" FAQ and an updated delivery policy. The footer and homepage promise all 64 districts. | `complaints.php`, `includes/complaint_helpers.php`, `includes/footer.php`, `index.php` | Jasi (Support page), Shoka (footer), Eshita (homepage) |
| 3 | One shop page | `categories.php` redirects to `products.php?category=...`. Filters, sorting, chips, live counts and a mobile filter drawer. | `products.php`, `categories.php`, `includes/catalog_helpers.php` | Eshita |
| 4 | You May Also Like and Recently Viewed | 4 related products and a strip of recently opened products on each product page | `product_details.php`, `includes/catalog_helpers.php` | Eshita |
| 5 | Free delivery progress bar | "Add BDT X more to unlock Free Nationwide Delivery" in the cart and at checkout | `includes/delivery_helpers.php`, `cart.php`, `checkout.php` | Rafat |
| 6 | Live search suggestions | Up to 6 matching products under the top search box while typing | `search_suggest.php`, `includes/catalog_helpers.php`, `assets/js/main.js`, `includes/header.php` | Eshita (data), Shoka (script and look) |
| 7 | Quantity stepper | Minus and plus buttons in the cart and on the product page, limited by the stock | `cart.php`, `includes/cart_helpers.php`, `product_details.php`, `assets/js/main.js` | Rafat (cart), Eshita (product page) |
| 8 | Low-stock urgency | "Only 3 left in stock" on the product page, in the cart and in the search suggestions | `product_details.php`, `cart.php`, `includes/catalog_helpers.php` | Eshita |
| 9 | Admin dashboard | Net Revenue, Pending Orders, Open Complaints and Total Customers cards, a Low-Stock Inventory Alert with Restock links, and Action Alerts | `admin/index.php` | Aditya |
| 10 | Admin customers, coupons and orders | A Customers page, coupon status with an On/Off switch, and order status tabs with search | `admin/customers.php`, `admin/coupons.php`, `admin/orders.php` | Aditya |
| 11 | Database | `orders.delivery_zone`, `orders.shipping_fee`, renamed coupons and nationwide seed text | `database.sql` | Aditya |
| 12 | Safer form reading | Nothing changes for normal visitors. A hand-made request that sends a field as an array now gets the normal page message instead of a PHP error. | `config/db.php` (`readInputText()`) and every page with a form or filter | Each member for their own pages |
| 13 | New helpline and demo account | The helpline +880 1334331155 on the Support page and in the footer, and one customer account that shows every customer feature (section 7.1) | `includes/complaint_helpers.php`, `database.sql` | Jasi, Aditya |
| 14 | Courier tracking codes | Shipping an order gives it a tracking code like `HL-TRK-20261`. Customers see it on My Orders, Order Details and Track Order and can track by it, and the admin can search for it. | `includes/delivery_helpers.php`, `admin/orders.php`, `order_tracking.php`, `my_orders.php`, `order_details.php`, `database.sql` | Aditya (admin and database), Rahela (customer pages), Rafat (helpers) |

Rahela's order details page shows the delivery area and fee, and works out the discount with the delivery fee included.

### 9.2 Earlier update: The 8 instructor changes

| # | Change | What people see | Main files | Who explains it |
|---|---|---|---|---|
| 1 | Verified-purchase reviews | Only buyers of a product can review it, once. Others see an alert card with a Sign In or Buy button. | `includes/review_helpers.php`, `product_details.php`, `product_reviews.php`, `admin/reviews.php` | Rahela |
| 2 | Complaints & Support page | A Support page with a complaint form, contacts, FAQ and policies. Customers see replies, and the admin answers in Admin > Complaints. | `complaints.php`, `includes/complaint_helpers.php`, `admin/complaints.php` | Jasi (customer side), Aditya (admin side) |
| 3 | Clean copyright | The bottom bar shows only "© 2026 Helia. All rights reserved." | `includes/footer.php` | Shoka |
| 4 | Bullet-point product details | Details show as a bullet list with bold labels. The admin types one point per line. | `includes/product_helpers.php`, `product_details.php`, `admin/product_form.php` | Eshita (display), Aditya (form) |
| 5 | Product serial numbers | A unique code like `HL-ELEC-1004` on product pages, cards, orders, receipts and the admin table. It is searchable, and the admin form makes one when the box is left blank. | `database.sql`, `includes/product_helpers.php`, `admin/product_form.php`, `admin/products.php`, `search.php` | Aditya (database and admin), Eshita (shop pages) |
| 6 | Bestsellers | The top 4 products by units sold on the homepage, with a Bestseller badge | `includes/showcase_helpers.php`, `index.php`, `includes/product_card.php` | Eshita |
| 7 | Exclusive products | An Exclusive Collection on the homepage, an Exclusive badge, an "Exclusive only" filter and an admin switch | `products.is_exclusive`, `index.php`, `products.php`, `admin/product_form.php` | Eshita (shop), Aditya (admin) |
| 8 | Bigger footer | Five columns: brand and payments, Shop by Category, Quick Links, Customer Service, and Store & Contact with the nationwide delivery chips | `includes/footer.php`, `assets/css/style.css` | Shoka |

Two small changes support them: the new **Cancelled** order status (Rahela for the customer pages, Aditya for the admin pages) and the login **redirect** that brings a customer back to the product after signing in (Jasi). Rafat's receipt now shows each product's serial number.

---

## 10. Simple Word List

| Word | Simple meaning |
|---|---|
| Delivery zone | The delivery area of an order: `Inside Dhaka` or `Outside Dhaka` |
| Free delivery threshold | The order amount (BDT 2,000) from which delivery costs nothing |
| Nationwide | Covering the whole country: all 64 districts of Bangladesh |
| Redirect (301) | An answer that tells the browser a page has moved for good, like `categories.php` to `products.php` |
| Filter chip | A small removable label that shows one active filter on the shop page |
| Offcanvas drawer | A panel that slides in from the side of the screen, like the shop's Filters drawer on phones |
| Debounce | Waiting a short moment (220 ms) after the last key press before searching, so the server is not asked on every letter |
| JSON | A simple text format for data, used by `search_suggest.php` to send search suggestions |
| Low stock | 5 or fewer pieces left |
| Verified purchase | A review from a customer whose own order really contains that product |
| Serial number | A unique code for each product, like `HL-SPRT-1024` |
| Bestseller | One of the 4 products with the most units sold |
| Exclusive | A product marked with `is_exclusive = 1`, sold only at Helia |
| Support ticket | One complaint, shown with a number like `HL-T0005` |
| Full-stack | Building both the front (pages) and the back (server code + database) |
| PHP | The language that runs on the server and builds our pages |
| PDO | PHP's built-in, safe tool for talking to the database |
| Prepared statement | SQL with `?` blanks; values are sent separately, which blocks SQL injection |
| Session | Server-side memory for one visitor, linked by a cookie |
| Cookie | A small piece of text the browser stores and sends back with each request |
| Hash | A one-way scramble of a password that can be checked but not reversed |
| Primary key | A unique id for each row |
| Foreign key | A column that points to a row in another table |
| CRUD | Create, Read, Update, Delete: the four basic actions on data |
| Transaction | A group of database changes that all succeed together or all cancel |
| ENUM | A column that only allows values from a fixed list |
| XSS | A trick where someone hides a script in a form so it runs on other people's screens |
| SQL injection | A trick where someone types SQL into a form to break or steal data |
| CDN | A fast public server that hosts libraries like Bootstrap |
| Bootstrap | A free library of ready-made CSS styles and components |
| Responsive | The layout changes neatly to fit phones, tablets and laptops |
| localStorage | A small storage box inside the browser that remembers values |
| SVG | A picture made from shapes written as code; stays sharp at any size |
| KPI | Key Performance Indicator: an important number, like total sales |
| Flash message | A one-time notice shown at the top of the next page |
| AJAX | JavaScript talking to the server in the background (Helia uses it only for live search suggestions) |
