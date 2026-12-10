# Eshita: Homepage & Product Pages
## Viva Guide for the Homepage, Shop, Search, Live Suggestions and Product Details

Read `TEAM_PROJECT_GUIDE.md` first for the big picture. This guide covers only my part.

---

## 1. My Role in Simple Words

*You can say this directly to the instructor:*

> "I built the shopping pages customers see first. The homepage has a two-column Bootstrap hero with a search box, live store counts and our nationwide delivery promise, then the six category tiles, the top 4 Bestsellers, the Exclusive Collection and the trending products. I merged the old category page into one shop page with a filter sidebar, price ranges, In stock, Exclusive and Bestseller switches, five sort orders, filter chips and a mobile filter drawer. Customers can search by any keyword or serial number and get live suggestions while typing. The product page shows the photo, price, serial number, badges, a low-stock warning, bullet-point details, a quantity stepper, delivery information, reviews, You May Also Like and Recently Viewed. I also wrote the shared product helpers and the new `includes/catalog_helpers.php`."

---

## 2. Exact Files I Worked On

| File | What it does, in plain English |
|---|---|
| `index.php` | The homepage: hero with search, live counts and perks, Shop by Category tiles, Bestsellers, the Exclusive Collection and Trending Products. |
| `products.php` | The one shop page: filter sidebar (search, categories with counts, price range, In stock only, Exclusive only, Bestsellers), sort menu, result count, filter chips and the product grid. |
| `categories.php` | Now only a redirect. An old link like `categories.php?id=2` is sent to `products.php?category=2` with a `301` (moved permanently) status. |
| `search.php` | Keyword search through product **names, descriptions and serial numbers**. |
| `search_suggest.php` | A tiny JSON page used by the live search box. It returns up to 6 matching products. |
| `product_details.php` | One product in full: photo, badges, rating, serial number, price, stock and low-stock warning, bullet-point details, colours, quantity stepper, Add to Cart, wishlist, delivery information, reviews, You May Also Like and Recently Viewed. |
| `includes/catalog_helpers.php` | The shop's brain: reads and checks the filters, builds the SQL, counts products per category, makes filter chips and links, and finds related products, recently viewed products and search suggestions. |
| `includes/showcase_helpers.php` | Finds the Bestsellers and the Exclusive products. |
| `includes/product_helpers.php` | Shared helpers: stock badge, colour list, colour dots, photo check, photo or "No Photo" frame, bullet-point details, serial numbers and stars. |
| `includes/product_card.php` | The product card used on the homepage, shop, search and product pages. |

---

## 3. Features I Built

**Homepage (`index.php`)**
- A two-column hero built on the Bootstrap grid: text, search and buttons on the left (`col-lg-7`), a stats panel on the right (`col-lg-5`).
- **Live counts** straight from the database: Products, Categories and Reviews.
- Three perks: **Pay your way** (Cash on Delivery, bKash or Nagad), **Live stock**, and **Nationwide delivery** ("All 64 districts, free over BDT 2,000").
- The hero says the products are "delivered to all 64 districts of Bangladesh".
- **Shop by Category:** 6 tiles with custom SVG icons and product counts. Each tile opens `products.php?category=...`.
- **Bestsellers:** the top 4 products by units sold, with a **View bestsellers** link to `products.php?bestseller=1`.
- **Exclusive Collection:** up to 4 exclusive products and a button to `products.php?exclusive=1`.
- **Trending Products:** up to 8 products marked as trending by the admin.

**Shop page (`products.php`)**
- One page for every way of browsing: all products, one category, a price range, Exclusive only, Bestsellers or any mix of them.
- Category list with a **live count** next to each category. The counts follow the other filters, so with **In stock only** on, the numbers show only products that are in stock.
- Price Range: Min and Max boxes plus 4 quick chips (Under BDT 1,000, BDT 1,000 – 3,000, BDT 3,000 – 5,000, Over BDT 5,000). If Min is bigger than Max, they are swapped.
- Switches: **In stock only**, **Exclusive only** and **Bestsellers**.
- Sort menu: **Featured**, **Newest**, **Price: Low to High**, **Price: High to Low** and **Top Rated**.
- Changing a category, a switch or the sort applies at once, without pressing a button.
- Every active filter shows as a **chip** with an x to remove it, plus **Clear all**.
- A live result count such as "1 product matches your filters" or "24 products available".
- On phones and tablets the sidebar becomes a slide-in **Filters** drawer (the button shows how many filters are on) and the categories become a row of pills.
- Product cards show the average rating, like "5.0 (1)".
- Friendly empty messages with a **Clear all filters** button when nothing matches.

**Search**
- `search.php` matches the product name, description **or** serial number and sorts results A to Z.
- **Live suggestions:** typing 2 or more letters in the top search box shows up to 6 products with photo, category, serial number, price and stock ("Only 2 left", "Out of stock"). Arrow keys move through them, Enter opens one, Escape closes the list, and **View all results** opens `search.php`.

**Product page (`product_details.php`)**
- Breadcrumb trail: Home / Shop / Category / Product. The category links to `products.php?category=...`.
- A large photo (or a large "No Photo" frame), and category, Trending, Exclusive and Bestseller badges.
- Average stars and review count, the serial number chip, the price in BDT and a stock badge.
- **Low-stock urgency:** when 1 to 5 are left, an amber box says "Only 3 left in stock" with a small meter.
- Bullet-point **Product Details** with bold labels.
- Round colour buttons. The chosen colour's code updates as you click.
- A **quantity stepper** with minus and plus buttons that never goes below 1 or above the stock.
- Add to / Remove from Wishlist button.
- Delivery information: nationwide delivery to all 64 districts, free from BDT 2,000, and Cash on Delivery everywhere.
- Reviews from verified buyers (Rahela's review rules).
- **You May Also Like:** up to 4 other products from the same category.
- **Recently Viewed:** up to 6 products this visitor opened before, never the one on screen.

**Product cards (all listing pages)**
- Square photo with a zoom on hover and **Bestseller**, **Exclusive** and **Trending** flags, then category, name (2 lines max), average rating (on the shop page), serial number, price, stock badge and colour dots.
- An **Add to Cart** button that returns you to the same page (with your filters), a heart button for the wishlist, and **View Details**.

---

## 4. How My Code Works (Step-by-Step)

### 4.1 `index.php`: the homepage

**Step 1: The queries prepare the data.**

```php
$categories = $pdo->query('
    SELECT categories.id, categories.name, COUNT(products.id) AS product_count
    FROM categories
    LEFT JOIN products ON products.category_id = categories.id
    GROUP BY categories.id, categories.name
    ORDER BY categories.name
')->fetchAll();

$trendingProducts = $pdo->query('
    SELECT products.*, categories.name AS category_name
    FROM products
    LEFT JOIN categories ON categories.id = products.category_id
    WHERE products.is_trending = 1
    ORDER BY products.id DESC
    LIMIT 8
')->fetchAll();

$bestsellers = getBestsellerProducts($pdo, 4);
$exclusiveProducts = getExclusiveProducts($pdo, 4);
$exclusiveCount = countExclusiveProducts($pdo);

$totalProducts = $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$totalReviews = $pdo->query('SELECT COUNT(*) FROM reviews')->fetchColumn();
```

- `LEFT JOIN` keeps **every** category, even one with no products (its count is 0).
- `COUNT(products.id)` with `GROUP BY` counts products per category, and `ORDER BY categories.name` sorts the tiles A to Z.
- Trending means `is_trending = 1`. With our seed data, 7 products are trending.
- These queries take no user input, so plain `$pdo->query()` is safe.

**Step 2: The hero.** `row` + `col-lg-7` + `col-lg-5` means that on large screens (992 pixels and wider) the left part takes 7 of 12 columns and the right part takes 5. On smaller screens they stack. The headline is **"From cricket bats to Jamdani, all in one cart."** The search box is a GET form to `search.php` with the field `q`. The counts give **24 Products, 6 Categories, 24 Reviews** with our data. The third perk reads the free delivery amount from Rafat's helper:

```php
<div class="hero-perk-title">Nationwide delivery</div>
<div class="hero-perk-text">All 64 districts, free over BDT <?= e(number_format(getFreeDeliveryThreshold())) ?></div>
```

**Step 3: Category tiles.** The grid is `row row-cols-2 row-cols-md-3 row-cols-xl-6 g-3`: 2 tiles per row on phones, 3 on tablets, all 6 in one row from 1200 pixels. Each tile links to `products.php?category=<?= (int) $category['id'] ?>`.

**Step 4: Product grids.** Bestsellers, Exclusive Collection and Trending all use the same loop:

```php
<div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 product-grid">
    <?php foreach ($trendingProducts as $product): ?>
        <?php include 'includes/product_card.php'; ?>
    <?php endforeach; ?>
</div>
```

Each loop sets `$product`, and `product_card.php` draws one card from it. An empty list shows `renderEmptyState(...)` instead.

### 4.2 `categories.php`: the permanent redirect

```php
<?php
$requestedCategory = $_GET['id'] ?? '';
$destination = 'products.php';

if (is_string($requestedCategory) && ctype_digit($requestedCategory)) {
    $destination .= '?category=' . (int) $requestedCategory;
}

header('Location: ' . $destination, true, 301);
exit;
```

- `301` tells browsers and search engines that the page moved for good, so old bookmarks keep working.
- Only a plain number is passed on. Anything else goes to the full shop.
- This tiny file does not load `config/db.php`, because it never needs the database, so it makes its own `is_string()` check instead of calling `readInputText()`.
- Nothing on the site links to `categories.php` any more: the header's **Categories** menu, the homepage tiles, the footer, the product breadcrumb and the category badge all point to `products.php?category=...`.

### 4.3 `products.php` and `includes/catalog_helpers.php`: the shop

The page itself is short. All the work happens in my helper file:

```php
$categories = getShopCategories($pdo);
$filters = readCatalogFilters($_GET, $categories);
$products = getCatalogProducts($pdo, $filters);
$categoryCounts = getCatalogCategoryCounts($pdo, $filters);
$activeChips = getActiveCatalogChips($filters, $categories);
$sortOptions = getCatalogSortOptions();
$priceRanges = getCatalogPriceRanges();
$resultCount = count($products);
$heading = getCatalogHeading($filters, $categories);
```

**Step 1: Read and check every filter (`readCatalogFilters()`).**

```php
$filters = [
    'search' => mb_substr(readCatalogText($query, 'search'), 0, 100),
    'category' => '',
    'min_price' => readCatalogPrice($query, 'min_price'),
    'max_price' => readCatalogPrice($query, 'max_price'),
    'in_stock' => readCatalogText($query, 'in_stock') === '1',
    'exclusive' => readCatalogText($query, 'exclusive') === '1',
    'bestseller' => readCatalogText($query, 'bestseller') === '1',
    'sort' => readCatalogText($query, 'sort'),
];
```

- `readCatalogText()` returns an empty string when a value is missing or is not a string, so `?search[]=x` cannot cause an error.
- The category is only kept if it matches the id of a real category.
- `readCatalogPrice()` keeps only numbers that are 0 or more. If Min is bigger than Max, the two are swapped.
- The sort must be a key of `getCatalogSortOptions()`, otherwise it becomes `featured`.

**Step 2: Build the WHERE part with `?` placeholders (`getCatalogConditions()`).**

```php
if ($filters['search'] !== '') {
    $conditions[] = '(products.name LIKE ? OR products.serial_number LIKE ?)';
    $params[] = buildLikePattern($filters['search']);
    $params[] = buildLikePattern($filters['search']);
}

if ($filters['category'] !== '' && !$ignoreCategory) {
    $conditions[] = 'products.category_id = ?';
    $params[] = (int) $filters['category'];
}

if ($filters['in_stock']) {
    $conditions[] = 'products.stock > 0';
}
```

The price, Exclusive and Bestseller filters follow the same pattern. Only `?` blanks are added to the SQL, and the values go into `$params`. `buildLikePattern()` uses `addcslashes($text, '%_\\')`, so a search for `%` looks for a real percent sign instead of matching everything.

**Step 3: Choose the order (`getCatalogOrderBy()`).**

| Sort | SQL order |
|---|---|
| Featured (default) | in stock first, then the 4 bestsellers, then exclusive, then trending, then newest |
| Newest | `products.created_at DESC` |
| Price: Low to High | `products.price ASC` |
| Price: High to Low | `products.price DESC` |
| Top Rated | `average_rating DESC, review_count DESC` |

**Step 4: Fetch the products with their ratings (`getCatalogProducts()`).** A small subquery adds the average rating and number of reviews to each product, so the cards can show "5.0 (1)" and Top Rated can sort by it:

```sql
LEFT JOIN (
    SELECT product_id, AVG(rating) AS average_rating, COUNT(*) AS review_count
    FROM reviews
    GROUP BY product_id
) AS ratings ON ratings.product_id = products.id
```

**Step 5: Count products per category (`getCatalogCategoryCounts()`).** It runs the same conditions **without** the category filter (`$ignoreCategory = true`) and groups by `category_id`. That is why the sidebar always shows how many products each category would give with the other filters.

**Step 6: Links and chips.** `buildCatalogLink($filters, $changes)` makes a clean link such as `products.php?category=1&min_price=1000&max_price=3000&in_stock=1`. Empty filters and the default `featured` sort are left out. `getActiveCatalogChips()` makes one chip per active filter, and each chip's link is the same page with that one filter removed.

**Step 7: The page layout.**
- The sidebar is `<aside class="offcanvas-lg offcanvas-start shop-sidebar" id="shopFilters">`. On large screens it is a normal column; below 992 pixels Bootstrap turns it into a slide-in drawer opened by the **Filters** button.
- The filter form is `<form method="get" action="products.php" id="catalogFilters" class="shop-filter-form w-100 needs-loading" data-clean-query>`.
- Category radios, the three switches and the sort menu have `data-auto-submit`, so Shoka's `main.js` submits the form as soon as they change.
- The sort `<select>` sits in the toolbar outside the form, but `form="catalogFilters"` joins it to the form.
- `data-clean-query` makes `main.js` skip empty fields when the form is sent, so the address bar shows `products.php?in_stock=1` instead of a long list of empty values.

**Examples with our data:**
- `products.php?category=2&max_price=2000` gives 2 products: the Bangladesh Jersey (1,850) and the Yoga Mat (1,650).
- `products.php?bestseller=1` gives the Cricket Bat, the Jersey, the Face Wash and the Gel Pen Set.
- `products.php?sort=price_asc` starts with the Gel Pen Set (BDT 320).
- `products.php?in_stock=1` gives 22 products, because 2 are out of stock.

### 4.4 `search.php`: keyword search

```php
$keyword = trim(readInputText($_GET, 'q'));
$products = [];

if ($keyword !== '') {
    $stmt = $pdo->prepare('
        SELECT products.*, categories.name AS category_name
        FROM products
        LEFT JOIN categories ON categories.id = products.category_id
        WHERE products.name LIKE ? OR products.description LIKE ? OR products.serial_number LIKE ?
        ORDER BY products.name
    ');
    $stmt->execute(['%' . $keyword . '%', '%' . $keyword . '%', '%' . $keyword . '%']);
    $products = $stmt->fetchAll();
}
```

- `readInputText()` (from `config/db.php`) returns the word only if it is plain text, so a strange link like `search.php?q[]=x` shows an empty search instead of a PHP error.
- It searches the **name, the description or the serial number**, so a word that only appears in the details still finds the product.
- Results are sorted A to Z by name. The page title becomes "Search: kettle".
- Four places send `q` here: the header search, the homepage hero, the 404 page and **View all results** in the live suggestions.

**Example:** searching **load-shedding** finds 2 products through their details: the 20000mAh Power Bank and the Rechargeable LED Emergency Light.

**Difference from the shop page:** the shop search box matches names and serial numbers and works together with the other filters. `search.php` also reads the descriptions, with no other filters.

### 4.5 `search_suggest.php`: live suggestions

```php
$term = trim(readInputText($_GET, 'q'));
$suggestions = getSearchSuggestions($pdo, $term, 6);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

echo json_encode(
    [
        'results' => $suggestions,
        'search_url' => 'search.php?q=' . rawurlencode($term),
    ],
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE
);
```

`getSearchSuggestions()` in `includes/catalog_helpers.php`:
- returns nothing for fewer than 2 letters;
- searches the name, the serial number **or the category name** with prepared `LIKE ?` blanks;
- puts names that **start with** the word first, then products in stock, then A to Z, and keeps 6;
- turns the stock into a short label: "Out of stock", "Only 3 left" (1 to 5) or "In stock";
- sends the photo path only if `productImageExists()` says the file is really there.

**Example:** `search_suggest.php?q=kettle` returns the Stainless Steel Electric Kettle (1.8L), BDT 1,790.00, "In stock". Typing `HL-SPRT` returns the 4 Sports & Fitness products, because it matches their serial numbers.

Shoka's `main.js` waits 220 ms after the last key press, cancels an older request with `AbortController`, calls this page with `fetch()` and builds the list with `textContent`, so a product name can never run as HTML.

### 4.6 `product_details.php`: one product

**Step 1: Check the id.**

```php
$productId = readInputText($_GET, 'id');

if (!ctype_digit($productId)) {
    header('Location: products.php');
    exit;
}
```

If the id is not a number (an array like `?id[]=1` becomes an empty string first), or no product has that id, the visitor is sent back to the shop.

**Step 2: Load everything the page needs.** First the product row comes from a prepared `SELECT products.*, categories.name AS category_name ... WHERE products.id = ?`. Then:

```php
$reviewState = getReviewEligibility($pdo, $product['id']);
$ratingLabels = getReviewRatingLabels();
$colors = getColorList($product['color_variants']);
$inStock = $product['stock'] > 0;
$isBestseller = isBestseller($pdo, $product['id']);
```

Two prepared queries load the rating summary (`COUNT(*)` and `AVG(rating)`) and the latest 5 reviews. The last lines prepare the new sections:

```php
$relatedProducts = getRelatedProducts($pdo, $product, 4);
$recentlyViewed = getRecentlyViewedProducts($pdo, $product['id'], 6);
rememberRecentlyViewed($product['id']);
$deliveryZones = getDeliveryZones();
$freeDeliveryFrom = number_format(getFreeDeliveryThreshold());
```

The order matters: the Recently Viewed list is read **before** the current product is remembered, and `getRecentlyViewedProducts()` also skips the current id, so the product on screen never appears in its own strip.

**Step 3: The stock line and the urgency box.**

| Stock | Badge | Line next to it | Extra |
|---|---|---|---|
| More than 5 | In Stock | "7 items available" | none |
| 1 to 5 | Low Stock | "Low stock, order soon" | amber box "Only 2 left in stock" with a meter |
| 0 | Out of Stock | "This product is currently unavailable." | Add to Cart is disabled |

```php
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
```

The meter is 20% wide for each piece left, so 2 left fills 40%.

**Step 4: Product Details.** `renderProductSpecs($product['description'])` prints the bullet list (see 4.8).

**Step 5: The Add to Cart form** (POST to Rafat's `cart.php`):

| Field | Value |
|---|---|
| `action` | `add` (hidden) |
| `product_id` | the product id (hidden) |
| `color` | radio buttons, one per colour, the first one already chosen |
| `quantity` | the stepper's number box, from 1 up to the stock |

```php
<div class="qty-stepper qty-stepper-lg" data-qty-stepper>
    <button type="button" class="qty-btn" data-qty-step="-1" aria-label="Decrease quantity" <?= $inStock ? '' : 'disabled' ?>><i class="bi bi-dash-lg" aria-hidden="true"></i></button>
    <input type="number" class="qty-input" id="quantity" name="quantity" value="1" min="1" max="<?= max(1, (int) $product['stock']) ?>" inputmode="numeric" <?= $inStock ? '' : 'disabled' ?>>
    <button type="button" class="qty-btn" data-qty-step="1" aria-label="Increase quantity" <?= $inStock ? '' : 'disabled' ?>><i class="bi bi-plus-lg" aria-hidden="true"></i></button>
</div>
```

The buttons are `type="button"`, so they never send the form. Shoka's `main.js` reads `min` and `max` from the box, keeps the number inside them and disables minus at 1 and plus at the stock. Rafat's `addToCart()` checks the stock again on the server.

**Step 6: The wishlist form** (POST to Rafat's `wishlist.php`) sends `action` (`add` or `remove`), `product_id` and `return_to = product_details.php?id=...`.

**Step 7: Delivery information.** Three lines read the values from Rafat's `includes/delivery_helpers.php`, so they always match the cart: "Nationwide delivery to all 64 districts" with both delivery times, "Free delivery on orders of BDT 2,000 or more" with both fees, and "Cash on Delivery everywhere".

**Step 8: Reviews.** The big average, stars, "Based on N verified review(s)", the latest 5 reviews, an **All reviews** link (and **See all N reviews** when there are more than 5) to Rahela's `product_reviews.php?product_id=...`, and the review form or alert card from her `includes/review_helpers.php`.

**Step 9: You May Also Like and Recently Viewed.** These are the important lines (the section heading markup is left out):

```php
<?php $viewedProduct = $product; ?>

<?php if (!empty($relatedProducts)): ?>
    <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 product-grid">
        <?php foreach ($relatedProducts as $product): ?>
            <?php include 'includes/product_card.php'; ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php $product = $viewedProduct; ?>
```

`product_card.php` needs a variable called `$product`, so the loop borrows that name. `$viewedProduct` keeps the page's own product safe and puts it back afterwards. `getRelatedProducts()` picks other products from the same category, in-stock and trending ones first:

```sql
WHERE products.category_id = ? AND products.id <> ?
ORDER BY products.stock > 0 DESC, products.is_trending DESC, products.created_at DESC, products.id DESC
```

The Recently Viewed strip shows a small photo, the name, the price and "Only N left" or "Out of stock" for each product.

**Try these products:**
- `product_details.php?id=24`, the Cricket Bat: Bestseller and Exclusive badges, In Stock, "7 items available", 3 grip colours, 5.0 rating.
- `product_details.php?id=12`, the Jersey: Low Stock, "Only 2 left in stock" with a 40% meter.
- `product_details.php?id=10`, the Power Bank: Out of Stock, with the stepper and the button switched off.

### 4.7 `includes/showcase_helpers.php`: Bestsellers and Exclusive products

**`getBestsellerProducts($pdo, $limit = 4)`** adds up the units sold per product, skipping cancelled orders:

```sql
SELECT order_items.product_id,
       SUM(order_items.quantity) AS total_sold,
       SUM(order_items.quantity * order_items.price) AS revenue
FROM order_items
JOIN orders ON orders.id = order_items.order_id
WHERE orders.status <> 'Cancelled' AND order_items.product_id IS NOT NULL
GROUP BY order_items.product_id
```

The outer query sorts by `total_sold DESC, revenue DESC` and keeps 4. If fewer than 4 products have sales, the best-rated in-stock products fill the gap. With our data the Bestsellers are the Gel Pen Set (5 sold), the Jersey (4), the Face Wash (4) and the Cricket Bat (3).

**`getBestsellerIds($pdo)`** keeps the 4 ids in a `static` variable, so the list is worked out once per page even though every card asks **`isBestseller($pdo, $productId)`**.

**`getExclusiveProducts($pdo, $limit = 4)`** returns products with `is_exclusive = 1`, in-stock ones first. **`countExclusiveProducts($pdo)`** gives the number for the homepage button (6 with our data).

### 4.8 `includes/product_helpers.php`: the shared helpers

**1. `renderStockBadge($stock)`**

```php
if ($stock > 5) {
    return '<span class="badge stock-badge stock-in"><span class="stock-dot"></span>In Stock</span>';
}

if ($stock >= 1) {
    return '<span class="badge stock-badge stock-low"><span class="stock-dot"></span>Low Stock</span>';
}

return '<span class="badge stock-badge stock-out"><span class="stock-dot"></span>Out of Stock</span>';
```

Green for in stock, amber for low stock (its dot gently pulses), red for out of stock. The same 5-item limit is used by the low-stock warning, the search suggestions and Aditya's Low-Stock Inventory Alert.

**2. `getColorList($colorVariants)`** splits the text at each comma and keeps only real hex codes that match `/^#[0-9a-fA-F]{6}$/`, in capital letters. **`renderColorSwatches()`** turns them into small round `color-dot` spans.

**3. `productImageExists($image)`**: the safe photo check.

```php
$image = trim((string) $image);

if ($image === '' || strpos($image, 'uploads/') !== 0 || strpos($image, '..') !== false) {
    return false;
}

return is_file(dirname(__DIR__) . '/' . $image);
```

The path must not be empty, must start with `uploads/`, must not contain `..` (a "path traversal" trick) and the file must really exist.

**4. `renderProductImage($image, $alt, $class, $size, $pathPrefix, $lazy)`** prints `<img ... loading="lazy">` when the photo exists, or a neutral "No Photo" frame with `role="img"` and `aria-label` when it is missing. `$size` is `sm`, `md`, `lg` or `xl`, `$pathPrefix` is `'../'` on admin pages, and the product page passes `$lazy = false` for its main photo. It is used on product cards, the product page (main photo and Recently Viewed), cart, wishlist, order confirmation, order details, product reviews, and the admin dashboard, product list and review list.

**5. `getProductSpecs($description)` and `renderProductSpecs($description)`** make the bullet-point details. Each line of the description becomes one point. A line like `Capacity: 1.8 litres` is split at the first `:` into a bold label and a value, and every part goes through `e()`.

**6. Serial numbers.** `getSerialPrefix()` gives `HL-ELEC`, `HL-SPRT`, `HL-FASH`, `HL-HOME`, `HL-BOOK`, `HL-HLTH` or `HL-GENL`. `generateSerialNumber()` adds 1000 + the product id and counts up until `serialNumberExists()` says the code is free. `renderSerialNumber()` prints the small chip with a barcode icon.

**7. `renderStars($rating)`** draws 5 stars: full (`bi-star-fill`), half (`bi-star-half`) or empty (`bi-star`).

### 4.9 `includes/product_card.php`: one product card

```php
$returnTo = basename($_SERVER['PHP_SELF']) . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '');
$inWishlist = in_array((int) $product['id'], $_SESSION['wishlist'] ?? []);
$showBestseller = !empty($product['is_bestseller']) || isBestseller($pdo, $product['id']);
```

- `$returnTo` remembers the current page **and its filters**, like `products.php?category=2&in_stock=1`, so after Add to Cart you land back on the same filtered list. Rafat's `getSafeReturnLink()` checks it first.
- The flags show **Bestseller**, **Exclusive** and **Trending** when they apply.
- When the product row has `review_count` (the shop page adds it), the card shows the average rating, like "5.0 (1)".
- The Add to Cart form sends `action=add`, `product_id`, `quantity=1` and `return_to`. Out of stock, the button says "Sold Out" on phones and "Out of Stock" on bigger screens, and is disabled.

We use `include` (not `require_once`) for this file because it runs **once for every product** in the loop.

---

## 5. Tools & Technologies I Used

**PHP**
- `include` inside `foreach` loops, `require_once` for helper files, `static` variables for values worked out once per page
- `$_GET`, `readInputText()` (the shared helper in `config/db.php`), `is_string()`, `ctype_digit()`, `is_numeric()`, `trim()`, `mb_substr()`, `mb_strlen()`, `min()`, `max()`, `count()`
- Arrays of conditions and parameters joined with `implode(' AND ', ...)`, `array_merge()`, `array_fill()`, `array_diff()`, `array_slice()`, `array_unshift()`
- `http_build_query()` for clean links, `addcslashes()` for safe `LIKE` searches, `rawurlencode()`
- `header('Location: ...', true, 301)`, `header('Content-Type: application/json; charset=utf-8')`, `json_encode()` with `JSON_HEX_*` flags
- `$_SESSION['recently_viewed']` for the Recently Viewed strip
- `e()`, `number_format()`, `round()`

**MySQL**
- `LEFT JOIN`, `COUNT()` and `SUM()` with `GROUP BY`, a subquery joined as a table (`AS ratings`, `AS sales`)
- `LIKE ?`, `IN (?, ?, ?)`, `ORDER BY products.stock > 0 DESC` to put in-stock products first, `LIMIT`
- `AVG()` with `COALESCE()` for ratings

**Bootstrap 5.3.3**
- Grid: `row`, `col-lg-3`, `col-lg-9`, `col-lg-7`, `col-lg-5`, `row-cols-2 row-cols-md-3 row-cols-lg-4`, `row-cols-xxl-4`, `row-cols-xl-6`
- `offcanvas-lg offcanvas-start` for the filter drawer, `form-switch` switches, `form-select`, `input-group`, `btn-check` radios, breadcrumb, badges, cards

**JavaScript (in Shoka's `main.js`):** `data-auto-submit`, `data-clean-query`, `data-qty-stepper` and `data-live-search` attributes connect my pages to her scripts. A small script on the product page updates the selected colour ring and text.

**HTML and accessibility:** `role="status"` on the result count and the urgency box, `aria-current` on the active category, `aria-label` on chips and stepper buttons, `role="img"` on the "No Photo" frame, `loading="lazy"`, `inputmode="numeric"`.

---

## 6. How My Part Connects with My Teammates' Work

| Teammate | How we connect |
|---|---|
| **Rafat** (Cart & Checkout) | My Add to Cart forms post `action=add`, `product_id`, `quantity`, `color` and `return_to` to his `cart.php`, and my heart buttons post to his `wishlist.php`. My homepage perk and product page read his `getFreeDeliveryThreshold()` and `getDeliveryZones()`. His pages reuse my `renderProductImage()`, `renderStockBadge()` and `renderColorSwatches()`. |
| **Rahela** (Orders & Reviews) | My product page uses her `getReviewEligibility()` and `submitVerifiedReview()`, and **All reviews** opens her `product_reviews.php?product_id=...`. Her `reviews` table feeds my Top Rated sort and the ratings on my shop cards. |
| **Aditya** (Admin) | Every product, category, photo, stock number, serial number and Trending or Exclusive switch on my pages is managed in his admin panel. His dashboard's Low-Stock Alert uses the same 5-item rule as my badges. |
| **Shoka** (UI & Shared Parts) | Her header has the **Shop** link, the **Categories** menu that opens my `products.php?category=...` and the search box with `data-live-search` that calls my `search_suggest.php`. Her `main.js` runs my auto-submit filters, clean links, quantity stepper and suggestion list, and her CSS styles my sidebar, chips, cards and strips. |
| **Jasi** (Login & Support) | Browsing my pages needs no login. The header shows her account menu on top of my pages. |

---

## 7. 14 Viva Questions & Simple Answers for My Module

**1. Why did you merge the category page into the shop page?**
Both pages showed products, just in different ways, so a customer could not mix a category with a price range or a sort order. Now `products.php` does everything. `categories.php` only sends a `301` redirect to `products.php?category=...`, so old links still work.

**2. How does `products.php` build its SQL safely when every filter is optional?**
`getCatalogConditions()` collects SQL pieces like `products.category_id = ?` in a `$conditions` array and the values in a `$params` array. The pieces are joined with `implode(' AND ', $conditions)`, and the values go to `execute()`. The SQL only ever contains `?` blanks, so user input can never change the command.

**3. How do you stop a bad filter value from breaking the page?**
`readCatalogFilters()` checks each value: the category must be a real category id, prices must be numbers of 0 or more, switches must be exactly `1`, and the sort must be one of the 5 known keys. Anything else is ignored. A value sent as an array becomes an empty string.

**4. Why are the category counts different when In stock only is on?**
`getCatalogCategoryCounts()` runs the same filters as the product list, but without the category filter. So each number tells the customer how many products they would see if they clicked that category with their other filters still on.

**5. What does "Featured" sort mean?**
It is our default order: products in stock first, then the 4 bestsellers, then exclusive products, then trending ones, then the newest. That puts the products we most want to show at the top while never hiding sold-out items completely.

**6. How do the filter chips work?**
`getActiveCatalogChips()` makes one chip for every active filter. Each chip's link is `buildCatalogLink()` with that one filter removed, so clicking the x reloads the page without it. **Clear all** removes every filter but keeps the sort.

**7. How does the live search work without slowing the server down?**
Shoka's script waits 220 ms after the last key press (a "debounce"), so fast typing sends one request, not one per letter. It also cancels an older request with `AbortController`. My `search_suggest.php` needs at least 2 letters, returns at most 6 products and sends only small JSON, not a whole page.

**8. Is the live search safe from XSS?**
Yes, in two ways. `search_suggest.php` sends JSON with `JSON_HEX_TAG`, `JSON_HEX_AMP`, `JSON_HEX_APOS` and `JSON_HEX_QUOT`, so characters like `<` are escaped. The browser script builds each suggestion with `textContent`, never `innerHTML`, so even a strange product name is shown only as text.

**9. How does Recently Viewed work?**
`rememberRecentlyViewed()` puts the product id at the front of `$_SESSION['recently_viewed']`, removes any older copy of it and keeps 8 ids. The page reads the list before remembering the current product, and `getRecentlyViewedProducts()` skips the current id, then loads up to 6 products in the same order with one `IN (?, ?, ...)` query.

**10. How are "You May Also Like" products chosen?**
`getRelatedProducts()` takes up to 4 other products from the same category (`products.category_id = ? AND products.id <> ?`), with in-stock and trending products first. If the product has no category, the section is hidden.

**11. How do you decide In Stock, Low Stock and Out of Stock, and when does the urgency box show?**
`renderStockBadge()` uses simple rules: more than 5 is In Stock, 1 to 5 is Low Stock and 0 is Out of Stock. The amber "Only N left in stock" box appears for 1 to 5, and Add to Cart is disabled at 0.

**12. How is the Bestsellers list worked out?**
`getBestsellerProducts()` adds up `order_items.quantity` per product, skipping cancelled orders, sorts by units sold and then by money earned, and keeps the top 4. If fewer than 4 products have sales, the best-rated in-stock products fill the gap.

**13. What happens if a product photo is missing?**
`renderProductImage()` first asks `productImageExists()`. If the path is empty, outside `uploads/`, contains `..` or the file is not there, it prints a neutral "No Photo" frame in the right size instead of a broken picture.

**14. Why do you `include` `product_card.php` and not use `require_once`?**
The card file must run once for every product in the loop, each time with a new `$product`. `require_once` only loads a file the first time, so we would get just one card. On the product page we save the main product in `$viewedProduct` first, because the related-products loop reuses the name `$product`.
