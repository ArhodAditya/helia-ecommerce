# Shoka: UI Design, Shared Components & Integration
## Viva Guide for the Brand, Theme, Header, Footer, Shared Helpers and 404 Page

Read `TEAM_PROJECT_GUIDE.md` first for the big picture. This guide covers only my part.

---

## 1. My Role in Simple Words

*You can say this directly to the instructor:*

> "I designed how Helia looks and feels, and built the shared parts that every page uses. I created the Indigo and Marigold brand with the Anek Bangla and Hind Siliguri fonts, drew the Helia logo and six category icons as inline SVG code, and built the Light/Dark theme that remembers each visitor's choice. My header, footer and account sidebar appear across the shop, with a Categories menu, live product suggestions while you type in the search box, live cart and wishlist counts and one-time flash messages, and my footer tells every visitor that Helia delivers to all 64 districts of Bangladesh. I also made the empty-state helper, the loading spinners on buttons, the small scripts that make filters, switches and quantity steppers work, the custom 404 page and the `.htaccess` rule that shows it, and I tied my teammates' pages together into one consistent site."

---

## 2. Exact Files I Worked On

| File | What it does, in plain English |
|---|---|
| `includes/header.php` | The top of every customer page: page title, fonts and CSS links, the navigation bar (Home, Shop, a **Categories** dropdown, Track Order, Reviews, Support), the search box with live suggestions, wishlist and cart counts, account menu, theme button and flash messages. |
| `includes/footer.php` | The bottom of every customer page, in five columns: logo, description and payment chips; **Shop by Category**; **Quick Links**; **Customer Service**; and **Store & Contact** with the **Nationwide delivery** chips. Then the copyright and the JavaScript files. |
| `includes/account_sidebar.php` | The left menu on account pages: avatar letter, My Profile, Edit Profile, My Orders, Track Order and Logout. |
| `includes/ui_helpers.php` | `renderEmptyState()`, which draws a friendly "nothing here yet" card with an icon and an optional button. |
| `includes/brand.php` | The inline SVG Helia logo (`heliaMark()`, `heliaLogo()`) and the 6 category icons (`categoryIconKey()`, `categoryIconSvg()`, `categoryIcon()`). |
| `assets/css/theme.css` | The design system: brand colours, fonts, light and dark values, button and card styles, logo and icon styles, stock badges and the "No Photo" frame. Shared with the admin panel. |
| `assets/css/style.css` | Page styles for the shop: navbar, hero, category tiles, product cards, shop filters and the phone filter drawer, live search panel, quantity steppers, free delivery bar, delivery cards, low-stock notes, Recently Viewed strip, footer, avatars, tracker timeline, 404 number and phone layouts. |
| `assets/js/main.js` | The Light/Dark switch, loading spinners on form buttons, fields that send their form by themselves (`data-auto-submit`), clean shop links (`data-clean-query`), the product page quantity stepper (`data-qty-stepper`) and live search suggestions (`data-live-search`). |
| `404.php` | The custom "Page Not Found" page, with a search box and links back to the shop. |
| `.htaccess` | One Apache rule: `ErrorDocument 404 /404.php`. |

---

## 3. Features I Built

- **Brand identity:** Neel indigo (`#3038a6`) and Marigold (`#f6a019`), with matching dark-mode shades.
- **Bangla-friendly fonts:** Anek Bangla for headings and Hind Siliguri for body text, from Google Fonts.
- **Inline SVG logo:** a rounded indigo tile with a white "H" and a marigold sun rising from its crossbar, plus the "Helia" wordmark and an optional "Admin" tag.
- **6 custom category icons** (headphones, cricket bat and ball, panjabi, kettle, open book, care bottle) plus an "All" grid icon and a tag icon for any new category. Each icon has its own colour.
- **Light/Dark theme** using Bootstrap's `data-bs-theme`, saved in `localStorage`, with no white flash when pages load.
- **Cache-busting** with `?v=5` on our CSS and JavaScript links.
- **Sticky navigation bar** with a blurred background. It collapses into a menu button on phones and tablets.
- **Categories dropdown** in the navbar: every category with its icon, plus "All products". Each link opens the one shop page, `products.php?category=ID`.
- **Live search suggestions:** after 2 letters, the header search box shows up to 6 matching products with photo, category, serial number, price and stock, and works with the arrow keys, Enter and Escape.
- **Live counters:** wishlist and cart badges in the navbar.
- **Smart menu highlighting:** for example, "Shop" stays highlighted on a product page or the search page, and "Categories" lights up while a category is open.
- **Flash messages:** one-time green, yellow or red alerts with a close button.
- **Footer** in five columns, with links to every category, Bestsellers, New Arrivals and the Exclusive Collection, and **Nationwide delivery** chips: "All 64 districts of Bangladesh", both delivery areas and "Free over BDT 2,000". It always sits at the bottom of the screen, even on short pages.
- **Account sidebar** that highlights the current page.
- **Empty states** used on 8 pages.
- **Loading spinners** that stop double-clicks on forms.
- **Smart form helpers:** shop filters and admin switches that apply as soon as you click them, shop links without empty `?min_price=&max_price=` parts, and a quantity stepper on the product page that never goes past the stock.
- **Custom 404 page** that sends the real 404 code and works from any address depth.
- **Accessibility:** `aria-label`s, hidden labels for screen readers, keyboard focus outlines, and reduced motion for people who turn animations off.

---

## 4. How My Code Works (Step-by-Step)

### 4.1 Brand colours as design tokens (`assets/css/theme.css`)

A **design token** is a named value saved once and reused everywhere, like `var(--helia-neel)`. If we change the colour in one place, every button, link and logo changes with it.

```css
:root,
[data-bs-theme=light] {
    --helia-neel: #3038a6;
    --helia-marigold: #f6a019;
    --helia-canvas: #f4f5fa;
    --bs-primary: #3038a6;
    --bs-body-font-family: 'Hind Siliguri', system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
}

[data-bs-theme=dark] {
    --helia-neel: #4f57e0;
    --helia-marigold: #ffb23e;
    --helia-canvas: #0d0f1f;
    --bs-body-bg: #14172b;
    --bs-primary: #6b73f5;
}
```

(These are a few lines from the real file, which sets many more values.)

| Token | Light | Dark | Used for |
|---|---|---|---|
| `--helia-neel` | `#3038a6` | `#4f57e0` | Main brand colour: primary buttons, logo tile, avatars, charts |
| `--helia-neel-hover` | `#262c8c` | `#6168ee` | Button hover |
| `--helia-neel-deep` | `#1b1f5c` | `#171a4a` | Hero banner and admin login background |
| `--helia-marigold` | `#f6a019` | `#ffb23e` | Logo sun, star ratings, Trending flag, hero Search button, active menu underline |
| `--helia-canvas` | `#f4f5fa` | `#0d0f1f` | Page background behind the white cards |

- **Neel** is the Bangla word for blue, and **Marigold** is the gada phul used at weddings and festivals, so the colours have a local story.
- We also **override Bootstrap's own variables** (`--bs-primary`, `--bs-link-color`, `--bs-border-radius` and so on), so every Bootstrap button, link, badge and form focus ring uses our brand without rewriting Bootstrap.
- **Category colours:** `--cat-electronics: #3b5bdb`, `--cat-sports: #2b8a3e`, `--cat-fashion: #c2255c`, `--cat-home: #d9480f`, `--cat-books: #0b7285`, `--cat-health: #6741d9`. Dark mode uses lighter versions so they stay readable.
- Aditya's dashboard charts read these same variables, so the charts match the brand.

### 4.2 Fonts

```html
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wdth,wght@75..125,400..800&family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
```

- `preconnect` starts the connection to Google's font servers early, so fonts arrive faster.
- **Anek Bangla** is a *variable font*: one file that can be any width from 75 to 125 and any weight from 400 to 800. We use it for headings, the "Helia" wordmark, prices and big numbers (`--helia-display`).
- **Hind Siliguri** (weights 400 to 700) is the body text font.
- `display=swap` shows the text straight away in a backup font, then swaps to the web font when it arrives, so text is never invisible.
- The wordmark is drawn a little wider (`font-stretch: 112%`), and the hero headline a little narrower and very bold (`font-stretch: 92%`, weight 800).

### 4.3 The inline SVG logo (`includes/brand.php`)

```php
function heliaMark($class = '', $size = 36)
{
    $classes = trim('helia-mark ' . $class);
    $size = (int) $size;

    return '<svg class="' . $classes . '" width="' . $size . '" height="' . $size . '" viewBox="0 0 48 48" aria-hidden="true" focusable="false">'
        . '<rect class="hm-tile" width="48" height="48" rx="13" fill="#3038a6"/>'
        . '<path class="hm-sun" d="M16.5 24a7.5 7.5 0 0 1 15 0z" fill="#f6a019"/>'
        . '<path class="hm-ray" d="M24 11.5v2.75M18.4 13.6l1.3 2.1M29.6 13.6l-1.3 2.1" fill="none" stroke="#f6a019" stroke-width="1.9" stroke-linecap="round"/>'
        . '<path class="hm-glyph" d="M11 11h5.5v13h15V11H37v26h-5.5v-8h-15v8H11z" fill="#ffffff"/>'
        . '</svg>';
}
```

| Part | Class | What it draws |
|---|---|---|
| Tile | `hm-tile` | A 48 x 48 indigo square with rounded corners (`rx="13"`) |
| Sun | `hm-sun` | A marigold half-circle sitting on the H's crossbar, like a rising sun |
| Rays | `hm-ray` | Three short marigold lines above the sun |
| Letter | `hm-glyph` | A white letter "H" drawn as one shape |

- `viewBox="0 0 48 48"` is the drawing's own grid. The `width` and `height` scale it to any size (36 pixels in the navbar, 22 in the hero, 56 on the admin login, 72 on the customer login), and it stays perfectly sharp.
- **Built-in sizes and colours:** every SVG has real `width`/`height` attributes and `fill` colours, so it looks right even before the CSS file loads. This is what stopped an earlier problem where an unstyled SVG stretched across the whole screen as a big black shape.
- **CSS can still recolour it** through variables. Dark mode brightens the tile (`--helia-mark-tile: #4f57e0`), the admin login turns the tile white with a deep indigo H, and the hero makes the tile see-through.
- `aria-hidden="true"` tells screen readers to skip the drawing, because the word "Helia" next to it already says the name. `focusable="false"` stops the keyboard Tab key landing on it.

`heliaLogo($tag, $class, $size)` puts the mark and the wordmark together:

```php
$html = '<span class="helia-logo ' . $class . '">';
$html .= heliaMark('', $size);
$html .= '<span class="helia-wordmark">Helia</span>';
```

If `$tag` is given (like `'Admin'`), it adds `<span class="helia-tag">Admin</span>`. The tag text goes through `htmlspecialchars()`, so it is always safe.

| Where | Call |
|---|---|
| Shop header and footer | `heliaLogo()` |
| Admin sidebar and phone menu | `heliaLogo('Admin')` |
| Admin login | `heliaLogo('Admin', 'helia-logo-lg', 56)` |
| Customer login | `heliaMark('helia-mark-xl mx-auto mb-3', 72)` |
| Homepage hero pill | `heliaMark('', 22)` |

**An easy story to tell:** "Helia" sounds like *Helios*, the Greek word for the sun, so the logo shows a marigold sun rising inside the H.

### 4.4 The 6 category icons

**Step 1: `categoryIconKey($name)` picks an icon from the category's name.**

```php
$keywords = [
    'electronics' => ['electronic', 'gadget', 'mobile', 'phone', 'computer', 'tech'],
    'sports' => ['sport', 'fitness', 'cricket', 'football', 'gym', 'outdoor'],
    'fashion' => ['fashion', 'apparel', 'cloth', 'lifestyle', 'wear', 'shoe'],
    'home' => ['home', 'kitchen', 'living', 'furniture', 'appliance'],
    'books' => ['book', 'stationery', 'office', 'school'],
    'health' => ['health', 'beauty', 'personal care', 'care', 'cosmetic', 'wellness'],
];
```

- The name is made lowercase with `strtolower()`, then `strpos()` looks for each word. The first match wins, and if nothing matches the key is `'default'`.
- "Sports & Fitness" gives `sports`. A new category called "Mobile Accessories" would get the `electronics` icon automatically, and "Toys" would get the `default` tag icon.

**Step 2: `categoryIconSvg($key, $size)` draws the icon.** All icons share one style:

```html
<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
```

| Key | Drawing |
|---|---|
| `electronics` | Headphones |
| `sports` | Cricket bat and ball |
| `fashion` | Panjabi-style shirt |
| `home` | Kettle |
| `books` | Open book |
| `health` | Care bottle with a plus sign |
| `all` | 4-square grid (for "All Products") |
| `default` | Price tag |

`stroke="currentColor"` means "draw the lines in the current text colour", so CSS decides the icon's colour.

**Step 3: `categoryIcon($name, $key = null, $size = 26)` wraps it in a coloured badge.**

```php
return '<span class="category-icon cat-' . $key . '">' . categoryIconSvg($key, $size) . '</span>';
```

```css
.category-icon {
    --cat: var(--cat-default);
    color: var(--cat);
    background-color: color-mix(in srgb, var(--cat) 12%, var(--bs-body-bg));
}

.cat-sports { --cat: var(--cat-sports); }
```

(Trimmed to the key lines. The real rule also sets the badge size, rounded corners, a plain fallback background for older browsers and a hover transition.)

- Each `cat-` class sets `--cat` to that category's colour.
- `color-mix(in srgb, var(--cat) 12%, var(--bs-body-bg))` mixes 12% of the category colour with the page background to make a soft tint. It works in both themes.
- When you hover over a category card (or it is the active one), the badge fills with the full colour and the icon turns white.

### 4.5 Light/Dark theme

**Step 1: A tiny script at the very top of the header** (inside `<head>`, before the CSS):

```html
<script>
    document.documentElement.setAttribute('data-bs-theme', localStorage.getItem('theme') || 'light');
</script>
```

It reads the saved choice and sets it on the `<html>` tag **before the page is drawn**, so a dark-mode visitor never sees a white flash. `localStorage` is a small storage box inside the browser that remembers values after the tab is closed.

**Step 2: The button in `assets/js/main.js`:**

```js
themeToggle.addEventListener('click', function () {
    const currentTheme = document.documentElement.getAttribute('data-bs-theme');
    const newTheme = currentTheme === 'dark' ? 'light' : 'dark';

    localStorage.setItem('theme', newTheme);
    applyTheme(newTheme);
});
```

`applyTheme()` sets the attribute and changes the button between "Dark" (moon icon) and "Light" (sun icon), updating its `aria-label` too.

**Step 3: CSS does the rest.** Bootstrap 5.3 switches all its colours when `data-bs-theme="dark"`, and my `[data-bs-theme=dark] { ... }` block in `theme.css` switches our brand tokens.

The admin panel uses the **same** `localStorage` key `'theme'` (in `admin/assets/script.js`), so a choice made in the shop carries over to the admin panel. The admin script also sends a `themechange` event so the charts redraw.

### 4.6 Cache-busting with `?v=5`

```html
<link href="assets/css/theme.css?v=5" rel="stylesheet">
<link href="assets/css/style.css?v=5" rel="stylesheet">
```

Browsers **cache** CSS and JavaScript files (keep a saved copy) so pages load faster. After we change a file, a visitor's browser might still use the old copy, and the page can look broken. Adding `?v=5` makes the address look new, so the browser downloads the fresh file. We raised it from `?v=4` to `?v=5` for the shop and delivery update, and the next change will use `?v=6`. The footer loads `assets/js/main.js?v=5`, and the same version is on the CSS links in `admin/includes/header.php` and `admin/login.php` and on `assets/script.js?v=5` in `admin/includes/footer.php`. The CDN links (like `bootstrap@5.3.3`) already have a version number in their address.

### 4.7 `includes/header.php`: the shared top of every page

**Step 1: Set up the variables.**

```php
$pageTitle = $pageTitle ?? 'Helia';
$currentPage = basename($_SERVER['PHP_SELF']);
$activePage = $activePage ?? $currentPage;
$isLoggedIn = isset($_SESSION['user_id']);
$searchValue = $currentPage === 'search.php' ? trim(readInputText($_GET, 'q')) : '';
$wishlistCount = count($_SESSION['wishlist'] ?? []);
$cartCount = count($_SESSION['cart'] ?? []);
```

- Each page sets `$pageTitle` before including the header, so the browser tab says, for example, "Shop | Helia".
- The cart badge counts **different products** in the cart, not the total number of pieces.
- On `search.php`, `$searchValue` keeps your search word inside the header search box. `readInputText()` (the shared helper in `config/db.php`, which every page loads before the header) makes a strange link like `search.php?q[]=x` show an empty box instead of an error.

**Step 2: Menus are arrays.**

```php
$navItems = [
    'index.php' => ['Home', 'bi-house'],
    'products.php' => ['Shop', 'bi-grid'],
    'order_tracking.php' => ['Track Order', 'bi-truck'],
    'product_reviews.php' => ['Reviews', 'bi-star'],
    'complaints.php' => ['Support', 'bi-headset'],
];
$navCategories = isset($pdo) ? getShopCategories($pdo) : [];
$activeCategoryId = $currentPage === 'products.php' ? readInputText($_GET, 'category') : '';
```

- Right after **Shop**, the loop adds a **Categories** dropdown. It lists every category from Eshita's `getShopCategories()` (in `includes/catalog_helpers.php`, which the header loads) with a small `categoryIcon(..., 16)` and a link to `products.php?category=ID`, then a divider and **All products**. The old `categories.php` page is gone: it now only redirects to the shop.
- While a category is open, `$activeCategoryId` highlights **Categories** and that category in the dropdown instead of **Shop**.
- **Logged in:** the account menu shows the customer's **first name** (`explode(' ', trim($_SESSION['user_name'] ?? 'Account'))[0]`), "Signed in as …", and Profile, My Orders and Logout.
- **Guest:** it shows Login and Register.

**Step 3: Keep the right menu item highlighted.**

```php
$parentPages = [
    'product_details.php' => 'products.php',
    'search.php' => 'products.php',
    'order_details.php' => 'my_orders.php',
    'edit_profile.php' => 'profile.php',
    'forgot_password.php' => 'login.php',
];
```

A page that has no menu item of its own lights up its "parent", so customers always know where they are. The active link also gets `aria-current="page"` for screen readers.

**Step 4: The navbar.**
- `navbar navbar-expand-lg sticky-top site-navbar`: it sticks to the top while scrolling and folds into a menu button below 992 pixels.
- My CSS makes it slightly see-through with a blur (`backdrop-filter: saturate(160%) blur(14px)`), and draws a marigold underline under the active link on laptops.
- It contains the search form (GET to `search.php`, field `q`, with `data-live-search` and `autocomplete="off"`), Wishlist and Cart with count badges, the account dropdown, an **Admin** link and the `#themeToggle` button.

**Step 5: Flash messages.**

```php
<?php if (isset($_SESSION['message'])): ?>
    <div class="alert alert-<?= e($_SESSION['message_type'] ?? 'success') ?> alert-dismissible fade show" role="alert">
        <?= e($_SESSION['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php unset($_SESSION['message'], $_SESSION['message_type']); ?>
<?php endif; ?>
```

A page saves a message in the session and redirects. The header shows it once, then `unset()` deletes it, so it does not appear again on refresh. `message_type` picks the colour: `success` (green), `warning` (yellow), `danger` (red) or `info` (blue).

**Step 6:** it opens `<main class="site-main container py-4">`, which the footer closes.

### 4.8 `includes/footer.php`

The footer has five columns:

| Column | What it shows |
|---|---|
| Brand | Logo (`heliaLogo()`), a short description that ends "get your parcel delivered to any of the 64 districts", and **payment chips**: Cash on Delivery, bKash, Nagad, Visa |
| Shop by Category | One link per category (`products.php?category=ID`) from `getShopCategories()`, plus **All Products** |
| Quick Links | Home, Bestsellers (`products.php?bestseller=1`), New Arrivals (`products.php?sort=newest`), Exclusive Collection (`products.php?exclusive=1`), My Orders, Track Order |
| Customer Service | Submit a Complaint, Delivery Policy, Return & Refund Policy, FAQ & Help (all on `complaints.php`), Customer Reviews |
| Store & Contact | Support email, the helpline **+880 1334331155** (a `tel:+8801334331155` link) and hours from Jasi's `getSupportContact()`, then the **Nationwide delivery** chips |

The delivery chips are built from shared helpers, so they always match checkout:

```php
<div class="footer-areas">
    <span class="footer-area"><i class="bi bi-geo-alt-fill"></i><?= e($footerSupport['coverage']) ?></span>
    <?php foreach ($footerZones as $footerZone): ?>
        <span class="footer-area" title="<?= e($footerZone['note']) ?>"><i class="bi <?= e($footerZone['icon']) ?>"></i><?= e($footerZone['short']) ?> &middot; <?= e($footerZone['days']) ?></span>
    <?php endforeach; ?>
    <span class="footer-area footer-area-free"><i class="bi bi-gift"></i>Free over BDT <?= e(number_format(getFreeDeliveryThreshold())) ?></span>
</div>
```

- `$footerSupport` is `getSupportContact()` and `$footerZones` is Rafat's `getDeliveryZones()`. The chips read "All 64 districts of Bangladesh", "Inside Dhaka · 1 to 2 days", "Outside Dhaka · 2 to 5 days" and "Free over BDT 2,000".
- `&copy; <?= date('Y') ?> Helia. All rights reserved.` keeps the year current automatically.
- It loads `bootstrap.bundle.min.js` (needed for the dropdowns, the phone menu, the filter drawer and closing alerts) and then `assets/js/main.js?v=5`.
- **Footer always at the bottom:** `body` is a flex column with `min-height: 100vh`, and `.site-main { flex: 1; }` stretches the middle, so short pages do not leave the footer floating halfway up.

### 4.9 `includes/account_sidebar.php`

```php
$sidebarItems = [
    'profile.php' => ['My Profile', 'bi-person-circle'],
    'edit_profile.php' => ['Edit Profile', 'bi-pencil-square'],
    'my_orders.php' => ['My Orders', 'bi-bag-check'],
    'order_tracking.php' => ['Track Order', 'bi-truck'],
];
```

- It shows "Hello," with the customer's name and a round avatar letter.
- It highlights the current page, and treats `order_details.php` as "My Orders".
- A red **Logout** link sits at the bottom.
- It is used on `profile.php`, `edit_profile.php` and `my_orders.php`.

### 4.10 `includes/ui_helpers.php`: empty states

```php
function renderEmptyState($title, $message, $buttonText = '', $buttonLink = '', $icon = 'bi-inbox')
```

It returns a centred card with an icon in a soft square, a title, a message and an optional button. Every value goes through `e()`. Example from the cart:

```php
renderEmptyState('Your cart is empty', 'Looks like you have not added anything yet. Find something you like and add it here.', 'Start Shopping', 'products.php', 'bi-cart-x')
```

It is used on 8 pages: home, shop (`products.php`), search, cart, wishlist, my orders, product reviews and order confirmation.

**Where flash messages and pagination live:** `ui_helpers.php` only holds `renderEmptyState()`. Flash messages are saved by `setFlash()` in `includes/cart_helpers.php` (or by setting `$_SESSION['message']` directly) and shown by my header. The project has no pagination helper; every list shows all its rows, which is fine for 24 products.

### 4.11 `assets/js/main.js`: loading spinners and smart forms

```js
document.querySelectorAll('form').forEach(function (form) {
    const isPostForm = form.getAttribute('method') && form.getAttribute('method').toLowerCase() === 'post';

    if (!form.classList.contains('needs-loading') && !isPostForm) {
        return;
    }

    form.addEventListener('submit', function (event) {
        if (event.defaultPrevented) {
            return;
        }

        const buttons = form.querySelectorAll('button[type="submit"], button:not([type])');

        setTimeout(function () {
            buttons.forEach(showButtonLoading);
        }, 0);

        setTimeout(function () {
            buttons.forEach(resetButton);
        }, 8000);
    });
});
```

- It works on **every POST form**, and on GET forms marked `needs-loading` (the products filter and the search page).
- On submit, the buttons show a spinner with "Please wait..." and become disabled, so a customer cannot place the same order twice by double-clicking.
- `setTimeout(..., 0)` waits a tiny moment, so the form is sent first, including the clicked button's own `name` and `value` (checkout needs `action=continue`).
- After 8 seconds the buttons reset, just in case something went wrong.
- `pageshow` with `event.persisted` resets the buttons when the browser shows a saved copy of the page after you press Back.

**Fields that send their form by themselves (`data-auto-submit`).**

```js
function submitOwnerForm(field) {
    const form = field.form;

    if (!form) {
        return;
    }

    if (typeof form.requestSubmit === 'function') {
        form.requestSubmit();
    } else {
        form.submit();
    }
}

document.querySelectorAll('[data-auto-submit]').forEach(function (field) {
    field.addEventListener('change', function () {
        submitOwnerForm(field);
    });
});
```

- Any field with `data-auto-submit` sends its form as soon as it changes: on the shop, the category list, the In-Stock, Exclusive and Bestsellers switches and the sort menu; in the cart, the quantity box. (The admin panel has the same helper in `admin/assets/script.js` for the coupon switches and the customer sort menu.)
- `requestSubmit()` acts like clicking a real submit button, so the browser's own checks and our `submit` listeners (spinners, clean links) still run. `form.submit()` is only the fallback for very old browsers.
- The sort menu sits outside the filter form, but `form="catalogFilters"` connects it, and `field.form` finds that form.
- Without JavaScript nothing breaks: the shop still has its **Apply filters** button, and the cart still has its minus and plus buttons.

**Clean shop links (`data-clean-query`).** When the shop filter form is sent, empty fields such as an empty minimum price are switched off for a moment, so they are left out of the link:

```js
document.querySelectorAll('form[data-clean-query]').forEach(function (form) {
    form.addEventListener('submit', function () {
        Array.from(form.elements).forEach(function (field) {
            const isToggle = field.type === 'radio' || field.type === 'checkbox';

            if (!field.name || field.disabled || (isToggle && !field.checked)) {
                return;
            }

            if (field.value.trim() === '') {
                field.disabled = true;
                field.dataset.cleanDisabled = 'true';
            }
        });
    });
});
```

A browser never sends disabled fields, so the link becomes `products.php?category=2&max_price=2000` instead of `products.php?search=&category=2&min_price=&max_price=2000`. A `pageshow` listener switches the fields back on when the customer presses Back.

**The product page quantity stepper (`data-qty-stepper`).** On Eshita's product page the minus and plus buttons (`data-qty-step="-1"` and `data-qty-step="1"`) change the number box without sending anything. `clampQuantity()` keeps the number between the box's `min` and `max` (the stock), and `refreshButtons()` disables minus at the minimum and plus at the stock limit. The cart's stepper is different: its buttons are real submit buttons that Rafat's PHP handles.

### 4.12 Live search suggestions (`data-live-search`)

The header search form has `data-live-search`. For each such form, `main.js`:

1. **Builds a hidden panel** under the box (`div.search-suggest` with `role="listbox"`) and gives the input `role="combobox"`, `aria-autocomplete="list"`, `aria-expanded` and `aria-controls`, so screen readers announce a suggestion list.
2. **Waits for a pause in typing**, which is called a **debounce**:
   ```js
   input.addEventListener('input', function () {
       clearTimeout(typingTimer);
       typingTimer = setTimeout(loadSuggestions, 220);
   });
   ```
   Each key press cancels the old timer, so the server is asked only when the customer stops typing for 220 milliseconds. Fewer than 2 letters closes the panel.
3. **Asks Eshita's `search_suggest.php` for JSON:**
   ```js
   fetch('search_suggest.php?q=' + encodeURIComponent(term), {
       signal: pendingRequest.signal,
       headers: { Accept: 'application/json' }
   })
   ```
   `encodeURIComponent()` makes the typed word safe inside a link. An `AbortController` cancels an older request that is still running, so a slow answer for "ket" can never replace the answer for "kettle".
4. **Draws each result with `textContent`**, never `innerHTML` (`buildSuggestionItem()`): photo (or an image icon), name, category and serial number, price and a coloured stock label (`is-in`, `is-low` or `is-out`). The last row is **View all results for "kettle"**, which opens `search.php`.
5. **Supports the keyboard:** ArrowDown and ArrowUp move through the options (with `aria-activedescendant` and `aria-selected`), Enter opens the highlighted product, and Escape closes the panel. Clicking outside the form or tabbing away also closes it.

**Example:** typing `kettle` shows "Stainless Steel Electric Kettle (1.8L)", "Home & Kitchen · HL-HOME-1015", "BDT 1,790.00" and "In stock". Typing `sports` or the serial prefix `HL-SPRT` shows the 4 sports products.

### 4.13 `404.php` and `.htaccess`

**`.htaccess`:**

```
ErrorDocument 404 /404.php
```

This tells Apache: "when an address does not exist, show `/404.php`".

**`404.php`:**

```php
http_response_code(404);

$baseHref = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/') . '/';
$requestedPage = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
```

- `http_response_code(404)` sends the real "404 Not Found" code, so browsers and search engines know the page does not exist (instead of "200 OK").
- `$baseHref` becomes a `<base href="...">` tag in my header (`/` online, `/helia/` on XAMPP). It makes every link and CSS path start from the project folder, even when the bad address was deep, like `/shop/old/item`.
- The page shows a big **404** coloured half indigo and half marigold (`.error-code` uses a gradient clipped to the text), "We couldn't find" plus the address (safely printed with `e()`), a search box, and **Back to Home** and **Browse Products** buttons.

**Local note:** online, Helia sits at the top of the domain, so `/404.php` is correct. On XAMPP the project is inside `/helia/`, so open `http://localhost/helia/404.php` to show the page, or change the rule to `/helia/404.php` for local testing.

### 4.14 Highlights from `assets/css/style.css`

- **Hero:** a deep indigo gradient with a soft marigold glow (`radial-gradient`), a marigold `btn-sun` Search button and a see-through `btn-ghost-light` button.
- **Cards that respond:** category cards lift 3 pixels on hover. Product cards lift 5 pixels and their photo zooms to 105%.
- **Neat product cards:** square photos (`aspect-ratio: 1 / 1` with `object-fit: cover`) and names limited to 2 lines (`-webkit-line-clamp: 2`), so every card in a row lines up.
- **Tracker timeline** for Rahela's Track Order page: `.tracker-line`, `.tracker-step.done` (green) and `.tracker-step.current` (indigo with a ring).
- **Shop page:** `.category-pills` (a row of category pills with counts that scrolls sideways on phones), the `offcanvas-lg` filter sidebar that becomes a slide-in **Filters** drawer below 992 pixels, `.shop-toolbar`, and `.active-filters` chips with a small remove button (`.filter-chip-x`).
- **Live search panel:** `.search-suggest` floats under the search box, and `.search-suggest-item.is-active` highlights the option chosen with the keyboard.
- **Buying:** `.qty-stepper` and `.qty-btn` (round minus and plus buttons), `.delivery-progress` (the free delivery bar, which turns green with `.is-unlocked`), `.delivery-option` (delivery cards that get a coloured border when chosen, using `:has(input:checked)`) and `.shipping-free` (the green FREE label).
- **Urgency and history:** `.stock-urgency` (the "Only 3 left" box with a small meter on the product page), `.stock-urgency-inline` in the cart, and the sideways-scrolling `.recent-strip` for Recently Viewed.
- **Footer delivery chips:** `.footer-areas` and `.footer-area`, with `.footer-area-free` in green.
- **Navbar Categories menu:** `.nav-category-menu` lines up each category icon with its name.
- **Avatars** (account, profile, review) with a marigold inner line.
- **Phone layouts:** media queries at `max-width: 575.98px` (phones), `min-width: 768px` (tablets), and `max-width: 991.98px` / `min-width: 992px` (laptops) resize the hero, tiles, cards and timeline down to a 375-pixel phone.
- **Comfort and accessibility** (in `style.css` and `theme.css`): smooth colour changes when the theme switches, a marigold text-selection colour, clear focus outlines for keyboard users, and `@media (prefers-reduced-motion: reduce)`, which almost switches off animations for people who set their device to reduce motion.

---

## 5. Tools & Technologies I Used

**HTML5 and SVG:** inline `<svg>` with `viewBox`, `rect`, `path`, `circle`, `stroke="currentColor"`, `aria-hidden`, `focusable`, `role`, `aria-label`, `aria-current`, `<base href>`

**CSS3**
- Custom properties (variables) such as `--helia-neel`, plus overriding Bootstrap's `--bs-*` variables
- `[data-bs-theme=dark]` selectors, `color-mix()`, `linear-gradient` and `radial-gradient`, `background-clip: text`
- `backdrop-filter`, `aspect-ratio`, `object-fit`, `-webkit-line-clamp`, flexbox, grid, `position: sticky`, `::after`, `::selection`, `:focus-visible`, `:has()`, `scroll-snap-type`
- Transitions, `@keyframes` (the pulsing low-stock dot in `theme.css`), media queries, `prefers-reduced-motion`

**Bootstrap 5.3.3 and Bootstrap Icons 1.11.3:** navbar (`navbar-expand-lg`, `sticky-top`, collapse), dropdowns, `offcanvas-lg` (the shop's filter drawer), `progress` (the free delivery bar), alerts (`alert-dismissible`), list group, cards, badges, input group, grid, the `data-bs-theme` colour modes

**Google Fonts:** Anek Bangla (a variable font) and Hind Siliguri, with `preconnect` and `display=swap`

**JavaScript:** `localStorage`, `setAttribute()`, `addEventListener('click' / 'submit' / 'change' / 'input' / 'keydown' / 'pageshow')`, `querySelectorAll()`, `setTimeout()` and `clearTimeout()` (the debounce), `dataset`, `requestSubmit()`, `fetch()` with `AbortController`, `encodeURIComponent()`, `createElement()` with `textContent`, and ARIA attributes such as `role="combobox"` and `aria-activedescendant`

**PHP:** `include`/`require_once` for shared parts, `basename($_SERVER['PHP_SELF'])`, `readInputText()` (the shared helper in `config/db.php`), `count()`, `explode()`, `strtolower()`, `strpos()`, `htmlspecialchars()`, `e()`, `number_format()`, `date('Y')`, `http_response_code()`, `parse_url()`, `dirname()`, `$_SESSION` for messages

**Apache:** the `.htaccess` file with `ErrorDocument`

---

## 6. How My Part Connects with My Teammates' Work

| Teammate | How we connect |
|---|---|
| **Eshita** (Homepage & Products) | Her pages use my `categoryIcon()` and `heliaMark()`, my CSS for the hero, category tiles, product cards, shop filters and Recently Viewed strip, and my `renderEmptyState()`. My header search box sends `q` to her `search.php`, and my live suggestions read her `search_suggest.php`. My Categories dropdown and footer use her `getShopCategories()`. My `main.js` runs her shop filters (`needs-loading`, `data-clean-query`, `data-auto-submit`) and her product page stepper (`data-qty-stepper`). |
| **Rafat** (Cart & Checkout) | My navbar shows live counts from his `$_SESSION['cart']` and `$_SESSION['wishlist']`. My header displays the messages his `setFlash()` saves, like "Coupon HELIA10 applied. You get 10% off!". My footer chips read his `getDeliveryZones()` and `getFreeDeliveryThreshold()`, my `data-auto-submit` sends his cart quantity box, and my CSS styles his stepper, free delivery bar and delivery cards. My spinners stop double orders on his payment form. |
| **Rahela** (Orders & Reviews) | My CSS draws her order tracking timeline and star colours. My account sidebar appears on her My Orders page (and highlights it during Order Details), and my menu has her **Track Order** and **Reviews** links. |
| **Jasi** (Login, Profile & Support) | My header reads her `$_SESSION['user_name']` to show the first name and the right account menu, and links to her Support page. My footer shows her `getSupportContact()` email, helpline (+880 1334331155), hours and "All 64 districts of Bangladesh" coverage. My account sidebar sits on her Profile and Edit Profile pages, and her login page shows my large logo. |
| **Aditya** (Admin) | His admin pages load my `theme.css` and use my `heliaLogo('Admin')`. His charts read my colour tokens, his Sales by Category chart uses my `categoryIconKey()` and `--cat-*` colours, and his theme button uses the same `localStorage` key. |

Because every page includes my `header.php` and `footer.php`, a change in one place (a new menu link, a colour, a font) updates the whole website at once. That is the main idea of shared components.

---

## 7. 13 Viva Questions & Simple Answers for My Module

**1. Why did you use CSS variables (design tokens) for colours?**
So each colour is written once and used everywhere. `--helia-neel` controls buttons, links, the logo tile and the charts. Dark mode only has to change the variables, not every rule. We also override Bootstrap's `--bs-primary`, so all Bootstrap parts follow our brand.

**2. How does dark mode work, and why doesn't the page flash white?**
Bootstrap 5.3 changes its colours when the `<html>` tag has `data-bs-theme="dark"`. My button saves the choice in `localStorage`. A tiny script in the `<head>` sets the attribute before anything is drawn, so the page appears in the right theme straight away.

**3. Why is the logo inline SVG instead of a PNG image?**
SVG is drawn from shapes, so it stays sharp at every size, from 22 to 72 pixels, and on high-resolution screens. Because it is inline code, CSS variables can recolour it for dark mode and the admin login, and there is no extra image file to download. It also has its own width, height and fill, so it looks right even before the CSS loads.

**4. How does PHP choose the right icon for each category?**
`categoryIconKey()` makes the category name lowercase and looks for keywords. "Sports & Fitness" contains "sport", so it gets the cricket bat icon. If no keyword matches, it uses a tag icon. A new category the admin adds still gets a sensible icon automatically.

**5. What does `?v=5` on the CSS and JavaScript links do?**
It is cache-busting. Browsers keep saved copies of CSS and JavaScript files. Changing the number makes the address look new, so every visitor downloads the latest file instead of an old saved copy. We raised it from `?v=4` to `?v=5` when the new shop page, live search and delivery styles arrived, and we raise it again whenever these files change.

**6. Why put the header and footer in separate include files?**
So the menu, logo, fonts, CSS links and scripts are written once and reused on every page with `require_once 'includes/header.php';`. A change in one file updates the whole site, and every page looks the same.

**7. How do flash messages work?**
A page stores a message in `$_SESSION['message']` (and a colour in `message_type`), usually with `setFlash()`, and then redirects. On the next page my header shows it as a Bootstrap alert and immediately runs `unset()`, so it appears exactly once.

**8. How does the custom 404 page work?**
`.htaccess` has `ErrorDocument 404 /404.php`, so Apache shows our page for addresses that do not exist. `404.php` sends the real 404 code with `http_response_code(404)`, prints a `<base href>` so links and CSS work from any address, shows what was not found (escaped with `e()`), and offers search and buttons back to the shop.

**9. How did you make the design work on phones?**
I used the Bootstrap grid and its show/hide classes, a navbar that collapses below 992 pixels, and my own media queries at 576, 768 and 992 pixels. On phones the hero gets less padding and smaller text, the extra perks are hidden, and cards show 2 per row. We tested down to a 375-pixel-wide screen in light and dark mode.

**10. What does `main.js` do when a form is submitted?**
For POST forms (and GET forms marked `needs-loading`), it waits a tiny moment so the form is sent, then turns the buttons into a spinner with "Please wait..." and disables them. This stops double clicks, such as placing an order twice. After 8 seconds, or when you come back with the Back button, the buttons return to normal.

**11. How do the live search suggestions work without slowing the site down?**
`main.js` waits until the customer stops typing for 220 milliseconds (a debounce) and needs at least 2 letters. Then `fetch()` asks `search_suggest.php` for up to 6 products as JSON, and an `AbortController` cancels any older request still running. Results are built with `createElement()` and `textContent`, so a product name can never run as HTML. The panel works with the arrow keys, Enter and Escape, and the ARIA combobox attributes let screen readers follow it.

**12. What do `data-auto-submit` and `data-clean-query` do on the shop page?**
`data-auto-submit` sends the filter form as soon as a category, switch or sort option changes, using `requestSubmit()`, so the **Apply filters** button is only needed without JavaScript. `data-clean-query` switches off empty fields just before sending, so the link only contains the filters that are really used, like `products.php?category=2&max_price=2000`, which is shorter and easier to share.

**13. How does the footer show nationwide delivery, and why not just type it in?**
The **Nationwide delivery** chips loop over Rafat's `getDeliveryZones()`, print Jasi's coverage text "All 64 districts of Bangladesh", and show "Free over BDT" with `getFreeDeliveryThreshold()`. Because the footer reads the same helpers as checkout, the footer can never promise a delivery time, area or free delivery amount that the cart does not really use.
