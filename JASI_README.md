# Jasi: Authentication, User Profile & Customer Support
## Viva Guide for Register, Login, Logout, Profile, Password Reset and Complaints & Support

Read `TEAM_PROJECT_GUIDE.md` first for the big picture. This guide covers only my part.

---

## 1. My Role in Simple Words

*You can say this directly to the instructor:*

> "I built the account system of Helia: how customers join, sign in, stay signed in and manage their details. Registration checks every field and saves the password as a secure hash using `password_hash()`. Login checks the password with `password_verify()` and remembers the customer in `$_SESSION`, and my `includes/user_auth.php` guard protects private pages like My Profile and My Orders. Customers can also edit their profile, address and password, reset a forgotten password, and log out safely. I also built the **Complaints & Support** page, where any visitor can send a complaint about a delivery, product, payment or refund, and logged-in customers can follow their tickets and read the support team's replies. The same page explains our nationwide delivery: Helia delivers to all 64 districts of Bangladesh, with Cash on Delivery everywhere."

**Authentication** simply means "checking who you are", the way a guard checks your ID card at the gate.

---

## 2. Exact Files I Worked On

| File | What it does, in plain English |
|---|---|
| `register.php` | The sign-up form. Checks every field, blocks duplicate emails, hashes the password and saves a new row in `users`. |
| `login.php` | The sign-in form. Finds the user by email, checks the password, saves `user_id` and `user_name` in the session, and sends the customer back to the page they came from (`?redirect=`) or to their profile. |
| `logout.php` | Signs the customer out: removes their session keys, gives a new session ID and returns to the login page. |
| `profile.php` | "My Profile": name, email, phone, address, member-since date and total number of orders. |
| `edit_profile.php` | Change name, email, phone and address, and optionally change the password (needs the current password). |
| `forgot_password.php` | A two-step reset: confirm the registered email, then choose a new password. |
| `includes/user_auth.php` | A small guard file. Any page that includes it can only be opened by a logged-in customer. |
| `complaints.php` | The **Complaints & Support** page: contact details, a **Nationwide delivery** card, a complaint form for everyone, **My Complaints** with the support team's replies for logged-in customers, an FAQ and the store policies. |
| `includes/complaint_helpers.php` | Shared complaint helpers: the 5 categories, the 3 statuses and their colours, ticket numbers like `HL-T0003`, the Bangladeshi phone check and the support contact details (including the delivery coverage, "All 64 districts of Bangladesh"). |

---

## 3. Features I Built

- **Registration** with 6 fields: Full Name, Email, Phone, Delivery Address, Password, Confirm Password.
- All errors shown together in one red list, and typed values stay in the form (except passwords).
- **Duplicate email check**, so one email means one account.
- **Secure passwords:** stored only as bcrypt hashes, never as plain text.
- **Login** with a safe, general error message: "Invalid email or password."
- **Session security:** a new session ID right after login (`session_regenerate_id(true)`).
- **Page protection** with `includes/user_auth.php`, used by My Profile, Edit Profile, My Orders and Order Details.
- **Already logged in?** Opening `login.php` or `register.php` sends you straight to `profile.php`.
- **My Profile:** a big avatar letter, "Member since" date, total orders count and account details.
- **Edit Profile:** update details, change the email (still unique), and change the password only after confirming the current one.
- **Forgot Password:** a 2-step flow with a progress bar ("1. Verify Email", "2. New Password") and a "Use a different email" link.
- **Logout** with a "You have been logged out." message on the login page.
- **Return after login:** `login.php?redirect=…` brings the customer back to the page they came from, for example the product they wanted to review. Only simple local page names are accepted.
- **Complaints & Support** (`complaints.php`, linked as **Support** in the navbar and footer): the helpline **+880 1334331155** (a tap-to-call link), email and opening hours (`10:00 AM – 10:00 PM BST`), plus a complaint form with 5 categories and an optional order number. The customer gets a ticket number like `HL-T0011` after sending.
- **Nationwide delivery card:** "All 64 districts of Bangladesh, with Cash on Delivery everywhere", the two delivery areas with their time and fee (Inside Dhaka Metro, 1 to 2 days, BDT 60; Outside Dhaka (Nationwide), 2 to 5 days, BDT 120), the free delivery line (orders of BDT 2,000 or more) and a link to the delivery policy.
- **FAQ:** 6 questions, including "How long does delivery take?", "Do you deliver outside Dhaka?" and "Which payment methods can I use?" (Cash on Delivery works in every district).
- **Delivery Policy:** delivery to all 64 districts, both areas with their time and fee, free delivery from BDT 2,000, and what to do when the rider calls.
- **My Complaints:** logged-in customers see every ticket they sent, its status (Open, In Progress or Resolved) and the support team's reply.

---

## 4. How My Code Works (Step-by-Step)

### 4.1 Sessions in one minute

A **session** is a small memory box that PHP keeps on the server for each visitor.
- `session_start()` opens the visitor's box (or creates a new one).
- The browser only stores a **cookie** (a tiny text value) called `PHPSESSID` that holds the box number.
- On every page PHP reads the cookie, opens the same box, and can see `$_SESSION['user_id']`.

My pages save two keys in the box: `$_SESSION['user_id']` (for example `1`) and `$_SESSION['user_name']` (for example `Tanvir Ahmed`).

### 4.2 `register.php`: creating an account

**Step 1: Already logged in? Leave.**

```php
if (isset($_SESSION['user_id'])) {
    header('Location: profile.php');
    exit;
}
```

**Step 2: Clean and check every field (form method `post`).**

| Field (`name=`) | How it is cleaned | Rule | Error message |
|---|---|---|---|
| `name` | `trim()` | Not empty, at most 100 characters (`mb_strlen`) | "Full name is required." |
| `email` | `strtolower(trim(...))` | `filter_var($form['email'], FILTER_VALIDATE_EMAIL)`, at most 100 characters | "Please enter a valid email address." |
| `phone` | `trim()` | `preg_match('/^\+?[0-9\s-]{6,20}$/', ...)` | "Please enter a valid phone number." |
| `address` | `trim()` | Not empty | "Delivery address is required." |
| `password` | none | At least 6 characters | "Password must be at least 6 characters." |
| `confirm_password` | none | Must equal `password` | "Passwords do not match." |

- Every field is first read with the shared `readInputText()` helper from `config/db.php`, for example `$form['name'] = trim(readInputText($_POST, 'name'));`. If a hand-made request sends a field as an array (like `name[]=x`), it becomes an empty string, so the form shows its normal error messages instead of a PHP error. `edit_profile.php` and `forgot_password.php` read their fields the same way.
- `trim()` removes spaces at the start and end.
- `strtolower()` makes the email lowercase, so `Tanvir@Gmail.com` and `tanvir@gmail.com` count as the same account.
- `FILTER_VALIDATE_EMAIL` is PHP's built-in email checker.
- The phone pattern means: an optional `+` at the start, then 6 to 20 digits, spaces or dashes. So `01712458963` and `+880 1712-458963` both pass.

**Step 3: Block duplicate emails.**

```php
$stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = ?');
$stmt->execute([$form['email']]);

if ($stmt->fetchColumn() > 0) {
    $errors[] = 'An account with this email already exists.';
}
```

The database also has a **UNIQUE** key on `users.email`, so even if PHP missed it, MySQL would refuse a second copy.

**Step 4: Save with a hashed password.**

```php
$stmt = $pdo->prepare('INSERT INTO users (name, email, phone, address, password) VALUES (?, ?, ?, ?, ?)');
$stmt->execute([
    $form['name'],
    $form['email'],
    $form['phone'],
    $form['address'],
    password_hash($password, PASSWORD_DEFAULT),
]);
```

After saving, a green box says "Your account has been created successfully. Click here to login." The customer then logs in on `login.php`. Registration does not log them in automatically.

**Two layers of checking:** the HTML form already has `required`, `type="email"`, `type="tel"`, `maxlength="100"` and `minlength="6"`, so the browser warns first. PHP checks everything **again**, because anyone can switch off browser checks.

### 4.3 What a password hash looks like

`password_hash('...', PASSWORD_DEFAULT)` gives a 60-character string like:

```
$2y$10$nlqpK/q5k3Ska.2sx.cJPOCXa8mfeVmai.8KDenEuODLDlUbwShJO
```

| Part | Meaning |
|---|---|
| `$2y$` | The method: **bcrypt** |
| `10$` | The "cost". The scramble is repeated 2¹⁰ = 1,024 times, which makes guessing very slow. |
| next 22 characters | The **salt**: random text mixed in before scrambling |
| last 31 characters | The final scrambled result |

A hash is **one-way**: you can check a password against it, but you cannot turn it back into the password.

**Proof that the salt works:** all 13 demo customers and the admin use the same demo password, yet their 14 hashes in `database.sql` are all different, because each one has its own random salt.

### 4.4 `login.php`: signing in

```php
$email = strtolower(trim(readInputText($_POST, 'email')));
$password = readInputText($_POST, 'password');

if ($email === '' || $password === '') {
    $error = 'Please enter your email and password.';
} else {
    $stmt = $pdo->prepare('SELECT id, name, password FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];

        header('Location: ' . ($redirect !== '' ? $redirect : 'profile.php'));
        exit;
    }

    $error = 'Invalid email or password.';
}
```

Step by step:
1. Read both fields with `readInputText()` from `config/db.php`, which returns an empty string if a hand-made request sends a field as an array (like `email[]=x`), so the page shows "Please enter your email and password." instead of a PHP error. Then make the email lowercase and remove extra spaces, just like registration.
2. Find the user with a **prepared statement** (the email goes in separately through the `?` blank, so it can never change the SQL).
3. `password_verify()` hashes the typed password with the salt stored inside the saved hash and compares the two.
4. If it matches:
   - `session_regenerate_id(true)` gives the visitor a **new** session ID and deletes the old one. This stops "session fixation", a trick where an attacker plants a known session ID before you log in.
   - Save `user_id` and `user_name`, then go to `profile.php`.
5. If it does not match, show **one general message**. We never say "this email does not exist", so attackers cannot use the form to find out which emails are registered.

**Going back to the right page.** At the top, the page reads where to go after login:

```php
$redirect = readInputText($_POST, 'redirect', readInputText($_GET, 'redirect'));
$redirect = getSafeReturnLink($redirect, '');
```

- The form's hidden `redirect` field wins. If it is missing, the value from the link (`login.php?redirect=...`) is used as the default.

- Rahela's **Sign In to Review** button opens `login.php?redirect=` followed by the product page's address. A hidden `redirect` field in the login form keeps that value when the form is sent.
- `getSafeReturnLink()` (from Rafat's `includes/cart_helpers.php`) only accepts a simple local page such as `product_details.php?id=15`, using the pattern `/^[a-z_]+\.php(\?[^\s]*)?$/i`. A link to another website, like `https://fake-shop.example`, is thrown away, so nobody can use our login page to send customers to a fake site (an "open redirect").
- With no safe redirect, the customer goes to `profile.php` as before. A customer who is already logged in goes straight to the redirect page.

Other details:
- `login.php?logged_out=1` shows "You have been logged out."
- The big logo at the top comes from Shoka's `heliaMark('helia-mark-xl mx-auto mb-3', 72)`.
- Links: **Forgot password?** opens `forgot_password.php`, and **Create an account** opens `register.php`.

**Try it:** `tanvir.ahmed@gmail.com` with the same demo password as the admin account.

### 4.5 `includes/user_auth.php`: the page guard

```php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
```

- `session_status() === PHP_SESSION_NONE` means "no session is open yet", so it only starts one when needed. That avoids a PHP warning about starting a session twice.
- If there is no `user_id`, the visitor is sent to `login.php`, and `exit;` stops the rest of the page.
- It is included in 4 private pages: `profile.php`, `edit_profile.php`, `my_orders.php` and `order_details.php`. Each one just writes `require_once 'includes/user_auth.php';` on its first line.

### 4.6 `profile.php`: My Profile

1. The guard runs first.
2. Load the user's details:
   ```php
   $stmt = $pdo->prepare('SELECT name, email, phone, address, created_at FROM users WHERE id = ?');
   $stmt->execute([$_SESSION['user_id']]);
   ```
3. **Safety check:** if the account no longer exists (for example, it was deleted), it removes `user_id` and `user_name` from the session and sends the visitor to login.
4. Count their orders: `SELECT COUNT(*) FROM orders WHERE user_id = ?`.
5. Show:
   - a round avatar with the first letter of the name, using `mb_strtoupper(mb_substr($user['name'], 0, 1))`. The `mb_` functions are "multi-byte" safe, so letters from any language, including Bangla, are cut correctly;
   - "Member since" using `date('d M Y', strtotime($user['created_at']))`;
   - Total Order(s), Full Name, Email, Phone and Delivery Address ("Not added yet" if empty);
   - buttons for **Edit Profile**, **My Orders** and **Logout**.
6. Shoka's `includes/account_sidebar.php` shows the account menu on the left.

**Example:** Tanvir Ahmed sees "Member since 14 Jan 2026" and **2** total orders (#1 and #13).

### 4.7 `edit_profile.php`: updating details and password

**Step 1: Fill the form with current data**, using `SELECT name, email, phone, address, password FROM users WHERE id = ?`.

**Step 2: Check the details** with the same rules as registration. The email is only checked for duplicates if it was changed:

```php
} elseif ($form['email'] !== strtolower($user['email'])) {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = ? AND id != ?');
    $stmt->execute([$form['email'], $userId]);
```

`id != ?` means "any account except mine". The error is "This email is already used by another account."

**Step 3: The password change is optional.**

```php
$changePassword = $newPassword !== '' || $confirmPassword !== '';

if ($changePassword) {
    if (!password_verify($currentPassword, $user['password'])) {
        $errors[] = 'Your current password is not correct.';
    } elseif (strlen($newPassword) < 6) {
        $errors[] = 'New password must be at least 6 characters.';
    } elseif ($newPassword !== $confirmPassword) {
        $errors[] = 'New passwords do not match.';
    }
}
```

- If the 3 password boxes (`current_password`, `new_password`, `confirm_password`) are left empty, the password is not touched.
- To change it, you must type the **current** password correctly. If someone finds your laptop already logged in, they still cannot change your password.

**Step 4: Save.**
- `UPDATE users SET name = ?, email = ?, phone = ?, address = ? WHERE id = ?`
- If the password is changing: `UPDATE users SET password = ? WHERE id = ?` with a fresh `password_hash()`.
- `$_SESSION['user_name'] = $form['name'];` keeps the header's account menu in sync with the new name straight away.
- A flash message ("Profile updated successfully." or "Profile and password updated successfully."), then a redirect to `profile.php`.

The password boxes use `autocomplete="current-password"` and `autocomplete="new-password"`, which helps the browser's password manager.

### 4.8 `forgot_password.php`: the 2-step reset

A hidden form field named `action` tells PHP which step is being sent.

**Step 1: `action = verify_email`**

```php
$stmt = $pdo->prepare('SELECT id, email FROM users WHERE email = ?');
$stmt->execute([$email]);
$user = $stmt->fetch();

if ($user) {
    $_SESSION['reset_user_id'] = $user['id'];
    $_SESSION['reset_email'] = $user['email'];
}
```

If the email is not found: "We could not find an account with this email address."

**Step 2: `action = reset_password`.** This only works while `$_SESSION['reset_user_id']` exists.
- The new password must be at least 6 characters, and both boxes must match.
- `UPDATE users SET password = ? WHERE id = ?` with `password_hash()`.
- The reset keys are removed from the session, and a "Password Updated" screen with a **Go to Login** button appears.

**Which step to show** is decided by one line:

```php
$step = isset($_SESSION['reset_user_id']) ? 2 : 1;
```

Two Bootstrap progress bars show "1. Verify Email" and "2. New Password". **Use a different email** (`forgot_password.php?restart=1`) clears the reset keys and starts again.

**An honest note for the viva:** this is a simplified demo. Anyone who knows a customer's email can reset that password. A real shop would email a secret, one-time link (a "token") that stops working after a short time, and only the true owner of the inbox could use it.

### 4.9 `logout.php`: signing out

```php
session_start();

unset($_SESSION['user_id'], $_SESSION['user_name']);
session_regenerate_id(true);

header('Location: login.php?logged_out=1');
exit;
```

- It removes only the **customer's** keys. The cart and wishlist stay in the session, and an admin logged in on the same browser stays logged in.
- `session_regenerate_id(true)` gives a fresh session ID, so the old one cannot be reused.
- It then shows the login page with "You have been logged out."

### 4.10 `complaints.php`: Complaints & Support

**Step 1: Who is visiting?** If `$_SESSION['user_id']` is set, the page loads the customer's details (`SELECT name, email, phone FROM users WHERE id = ?`) to fill the form, and their orders for the order number field. Guests can send a complaint too: they type their details themselves.

**Step 2: Open with an order already chosen.** `complaints.php?order=9` (used by Rahela's "Need help with this order?" link) fills the order number box:

```php
$requestedOrder = ltrim(trim(readInputText($_GET, 'order')), '#');
```

`readInputText()` treats a strange link like `complaints.php?order[]=9` as empty instead of showing a PHP warning, `ltrim(..., '#')` removes a leading `#`, and `ctype_digit()` then makes sure the box only gets digits.

**Step 3: Check every field (POST).** All 7 fields are read in one loop over the keys of `$form`:

```php
foreach (array_keys($form) as $field) {
    $form[$field] = trim(readInputText($_POST, $field));
}
```

| Field | Rule | Error message |
|---|---|---|
| `name` | Required, at most 100 characters | "Please enter your name." |
| `email` | `FILTER_VALIDATE_EMAIL`, at most 100 characters | "Please enter a valid email address so we can reply to you." |
| `phone` | Optional. If filled, it must pass `isValidBangladeshPhone()` | "Please enter a valid Bangladeshi mobile number, for example 01712345678." |
| `order_code` | Optional. Digits only (a leading `#` is removed), and the order must exist. For a logged-in customer it must be **their** order (`AND user_id = ?`). | "We could not find order #N in your account." |
| `category` | One of the 5 keys in `getComplaintCategories()` | "Please choose what your complaint is about." |
| `subject` | Required, at most 150 characters | "Please add a short subject." |
| `message` | 10 to 2000 characters | "Please describe the problem in at least 10 characters." |

The phone check removes spaces and dashes, then uses `/^(?:\+?88)?01[3-9][0-9]{8}$/`: an optional `+88` or `88`, then `01`, then an operator digit from 3 to 9, then 8 more digits. So `01712345678` and `+8801712345678` both pass.

**Step 4: Save and give a ticket number.**

```php
$stmt = $pdo->prepare('
    INSERT INTO complaints (user_id, name, email, phone, order_code, category, subject, message)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
');
```

- `user_id` is the customer's id, or `NULL` for a guest. The status starts as **Open**, the column's default.
- `formatTicketNumber($pdo->lastInsertId())` turns id 11 into `HL-T0011`, because `str_pad()` adds the zeros.
- A flash message gives the ticket number, then the page redirects to itself (Post/Redirect/Get).

**Step 5: My Complaints.** For logged-in customers the page runs `SELECT * FROM complaints WHERE user_id = ? ORDER BY created_at DESC, id DESC`. Each ticket shows its number, category icon, a coloured status badge from `getComplaintStatusColor()` (yellow Open, light blue In Progress, green Resolved), the message, and the support team's reply once Aditya's `admin/complaints.php` has saved one. Every value is printed with `e()`.

**Step 6: The nationwide delivery information.** The page never types delivery numbers by hand. It reads them from Rafat's `includes/delivery_helpers.php`, which `cart_helpers.php` loads:

```php
$support = getSupportContact();
$deliveryZones = getDeliveryZones();
$freeDeliveryFrom = number_format(getFreeDeliveryThreshold());
```

- The **Nationwide delivery** card prints `$support['coverage']` ("All 64 districts of Bangladesh") with "Cash on Delivery everywhere", loops over `$deliveryZones` to show each area's icon, label, time and fee, and ends with "Free nationwide delivery on orders of BDT 2,000 or more".
- The FAQ answers ("How long does delivery take?", "Do you deliver outside Dhaka?") and the **Delivery Policy** list use the same values, for example `$deliveryZones['Outside Dhaka']['fee']` for the BDT 120 fee.
- Because the numbers come from one file, changing a fee in `delivery_helpers.php` updates the cart, checkout, receipts and this page together.
- Every value is printed with `e()`.

The coverage text lives in my `getSupportContact()`:

```php
function getSupportContact()
{
    return [
        'email' => 'support@helia.com',
        'helpline' => '+880 1334331155',
        'helpline_link' => '+8801334331155',
        'hours' => '10:00 AM – 10:00 PM BST',
        'days' => 'Open 7 days a week',
        'coverage' => 'All 64 districts of Bangladesh',
    ];
}
```

- `helpline` is the number people read, **+880 1334331155**. `helpline_link` is the same number without spaces, because a phone link cannot contain spaces.
- The Support page and Shoka's footer both print `<a href="tel:<?= e($support['helpline_link']) ?>">`, which becomes `href="tel:+8801334331155"`. Tapping it on a phone opens the dialler with the number ready.
- The number is typed only here, so changing it in this one function updates the Support page and the footer together.

**Try it:** log in as `farhana.akter@gmail.com`. Her ticket `HL-T0001` about order #9 is **Resolved** and has a reply. Ticket `HL-T0008` comes from a guest in Zindabazar, Sylhet, who asks how long nationwide courier delivery takes and whether Cash on Delivery works outside Dhaka. It is still **Open**, so it is a good ticket to answer live in the admin demo. The all-in-one demo account `showcase@helia.com` shows both kinds of ticket on one page: `HL-T0009` (Resolved, with the admin's reply) and `HL-T0010` (In Progress, "Waiting for a reply from our team.").

---

## 5. Tools & Technologies I Used

**PHP**
- Sessions: `session_start()`, `session_status()`, `session_regenerate_id(true)`, `$_SESSION`, `unset()`
- Passwords: `password_hash($password, PASSWORD_DEFAULT)` (bcrypt) and `password_verify()`
- Checking input: `readInputText()` (the shared helper in `config/db.php`), `filter_var(..., FILTER_VALIDATE_EMAIL)`, `ctype_digit()`, `preg_match()`, `mb_strlen()`, `strlen()`, `trim()`, `ltrim()`, `strtolower()`
- Output: `e()` (safe text), `nl2br()`, `number_format()`, `date()` with `strtotime()`, `mb_strtoupper()` and `mb_substr()`
- Shared helpers: my `getSupportContact()`, plus Rafat's `getDeliveryZones()` and `getFreeDeliveryThreshold()` for the delivery card, FAQ and policy
- Redirects: `header('Location: ...')` followed by `exit;`

**MySQL**
- `SELECT ... WHERE email = ?`, `SELECT COUNT(*)`, `INSERT INTO users`, `UPDATE users`, `id != ?`
- The **UNIQUE** key on `users.email`
- PDO prepared statements for every query

**HTML5 form checks:** `required`, `type="email"`, `type="tel"`, `minlength`, `maxlength`, `autocomplete`, `autofocus`, `placeholder="01XXXXXXXXX"`

**Bootstrap 5.3.3:** cards, grid (`col-md-6`, `col-lg-3` / `col-lg-9`), `form-control`, red `alert-danger` error lists, green `alert-success`, `progress` bars, `list-group` for profile details, button styles

**Bootstrap Icons:** `bi-person-plus-fill`, `bi-box-arrow-in-right`, `bi-key-fill`, `bi-pencil-square`, `bi-person`, `bi-envelope`, `bi-telephone`, `bi-geo-alt`

---

## 6. How My Part Connects with My Teammates' Work

| Teammate | How we connect |
|---|---|
| **Shoka** (UI & Shared Parts) | Her `includes/header.php` reads my `$_SESSION['user_name']` to show the customer's first name and the Profile / My Orders / Logout menu (or Login / Register for guests). Her `account_sidebar.php` sits on my Profile and Edit Profile pages. My login page uses her `heliaMark()` logo, and her header shows my "Profile updated successfully." flash message. |
| **Rahela** (Orders & Reviews) | Her My Orders and Order Details pages start with my `user_auth.php` and use my `$_SESSION['user_id']` to show only that customer's orders. Her review rules use my `$_SESSION['user_id']` to check purchases, her **Sign In to Review** button uses my `login.php?redirect=…`, and her "Need help with this order?" and cancelled-order links open my `complaints.php?order=…`. |
| **Rafat** (Cart & Checkout) | His `checkout.php` fills in name, phone and address from the `users` table for logged-in customers, and `payment.php` saves my `user_id` in each order. Guests see "You are checking out as a guest" with a link to my login page. My Support page reads his `getDeliveryZones()` and `getFreeDeliveryThreshold()`, so its delivery card, FAQ and policy always match the fees his checkout charges. |
| **Aditya** (Admin & Database) | He designed the `users` and `complaints` tables I write to and the `config/db.php` that gives me `$pdo` and `e()`. His `admin/complaints.php` reads the tickets from my form, uses my `getComplaintStatuses()`, `getComplaintCategories()` and `formatTicketNumber()`, and saves the reply and status that my **My Complaints** list shows. Admin login is separate: admins use `$_SESSION['admin_id']`, while my customers use `$_SESSION['user_id']`. |
| **Eshita** (Products) | Her product pages work for everyone. Browsing and adding to the cart do not need a login. My login is only needed for profile and order history. |

---

## 7. 14 Viva Questions & Simple Answers for My Module

**1. Walk me through registration. What gets saved?**
The form sends `name`, `email`, `phone`, `address`, `password` and `confirm_password`. PHP trims and checks every field, makes the email lowercase, checks that the email is not already used, then runs `INSERT INTO users (name, email, phone, address, password)` with the password turned into a hash by `password_hash()`.

**2. Why hash passwords? What do `password_hash()` and `password_verify()` do?**
If the database is ever leaked, attackers should not see real passwords. `password_hash()` makes a one-way bcrypt hash with a random salt. `password_verify()` takes the typed password, repeats the same process using the salt inside the saved hash, and says true or false. We never store or compare plain passwords.

**3. All 13 demo customers have the same password. Why are their hashes different?**
Because of the **salt**. `password_hash()` adds new random text every time it runs, so the same password gives a different hash every time. `password_verify()` still works because the salt is stored inside the hash.

**4. Why do you call `session_regenerate_id(true)` after login?**
It throws away the old session ID and gives a new one at the moment you log in. If an attacker had planted or stolen the old ID, it becomes useless. We do the same on logout.

**5. How do other pages know I am logged in?**
After login, PHP saves `$_SESSION['user_id']` on the server, and the browser keeps the session cookie. Each page runs `session_start()` and checks that key. Private pages include `includes/user_auth.php`, which redirects to `login.php` if the key is missing.

**6. How do you stop two accounts with the same email?**
Two ways. PHP runs `SELECT COUNT(*) FROM users WHERE email = ?` before inserting and shows "An account with this email already exists." The database also has a UNIQUE key on `users.email`, so a duplicate can never be saved. We lowercase emails first so different capital letters still count as the same email.

**7. The HTML form already has `required` and `type="email"`. Why check again in PHP?**
Browser checks are only a helpful first warning. Anyone can turn them off or send a request without the form. PHP runs on our server where users cannot change it, so the real rules must be checked there.

**8. How does changing the password in Edit Profile stay safe?**
The password only changes if you fill the new password boxes, and then you must type your **current** password correctly (`password_verify()`). The new one must be at least 6 characters and typed twice the same. It is saved with a fresh `password_hash()`.

**9. How does Forgot Password work? Is it secure enough for a real shop?**
Step 1 finds the account by email and remembers it in `$_SESSION['reset_user_id']`. Step 2 saves a new hashed password. It is fine for a class demo, but not for a real shop, because knowing an email is enough. A real shop would email a secret one-time link that expires, so only the owner of that inbox can reset the password.

**10. What does logout do, and why not destroy the whole session?**
It removes `user_id` and `user_name`, gives a new session ID and returns to the login page. We do not destroy everything, because the same session also holds the cart and wishlist and, on a shared demo computer, the admin login. Only the customer's login is removed.

**11. How does login send me back to the page I came from, and why is that safe?**
The link carries `?redirect=` with the page name, and a hidden form field keeps it. `getSafeReturnLink()` only accepts a local page name like `product_details.php?id=15`. Anything else, such as the address of another website, is ignored and the customer goes to `profile.php`. That stops an "open redirect", where an attacker uses our login page to send people to a fake site.

**12. Can a guest send a complaint? Can someone attach another customer's order?**
Yes, guests can send one with their name, email and an optional phone, and it is saved with `user_id` set to `NULL`. For a logged-in customer the order check adds `AND user_id = ?`, so they can only attach their own orders. Every value goes through a prepared statement, and the category must be one of the 5 fixed choices.

**13. How does the customer see the admin's reply?**
The admin writes it in `admin/complaints.php`, which saves `admin_reply` and `status` in the same `complaints` row. My **My Complaints** list reads `SELECT * FROM complaints WHERE user_id = ?`, so the next time the customer opens the page they see the new status badge and the reply. Guests are answered by email or phone instead.

**14. Where does the Support page get its delivery information, and does Helia deliver outside Dhaka?**
Yes, Helia delivers to all 64 districts of Bangladesh, and Cash on Delivery works everywhere. The page reads the coverage text from my `getSupportContact()` and the areas, times, fees and the BDT 2,000 free delivery threshold from Rafat's `getDeliveryZones()` and `getFreeDeliveryThreshold()`. Nothing is typed twice, so the Support page always matches what checkout really charges.
