# Urban Jungle Simple

A small university web-programming project for **Project 9: Urban Jungle Plant Shop**.

The storefront has a plant catalog with care-level filters, a JavaScript-powered cart, guest checkout, and a one-file administration panel. The project intentionally uses **procedural PHP** and a very small number of files so that every part can be explained by a beginner.

---

## 1. Requirements

- **PHP 8.1 or newer** with the standard `pdo_mysql` and `session` extensions.
- **MySQL 8 or newer**.
- A web browser.
- Internet access for the Bootstrap CDN, Tailwind Play CDN, Google Fonts, and demo plant photos.
- No Composer, npm, Node.js, framework, or build step is used.

---

## 2. Project Structure

```text
urban-jungle-simple/
│
├── index.php          Storefront, catalog, filters, product cards, cart offcanvas
├── cart.php           The only cart API endpoint (add/update/remove/summary)
├── checkout.php       Checkout form, order creation, success screen
├── admin.php          Login, logout, product management, customer orders
├── config.php         PDO connection, session, helpers, CSRF, admin guard
│
├── database.sql       Creates the urban_jungle database and four tables
├── seed.php           Inserts demo plants and the demo administrator
│
├── assets/
│   ├── app.js         Fetch API cart logic and interface rendering
│   └── style.css      Small custom theme, hero, cart, and admin styling
│
└── README.md          This file
```

---

## 3. Database Setup

### 3.1 Create the database and tables

From the `urban-jungle-simple` folder, run:

```bash
mysql -u root -p < database.sql
```

Or import `database.sql` with phpMyAdmin / MySQL Workbench.

The SQL file creates:

- Database: `urban_jungle`
- Tables: `products`, `users`, `orders`, `order_items`

> **Warning:** `database.sql` drops the four tables before recreating them. Re-running it resets all shop data.

### 3.2 Configure the connection

Open `config.php` and change these values if your MySQL setup is different:

```php
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'urban_jungle');
define('DB_USER', 'root');
define('DB_PASSWORD', '');
```

### 3.3 Insert demo data

Run the seed file from the command line:

```bash
php seed.php
```

Or open it in the browser after starting the server:

```text
http://localhost:8000/seed.php
```

`seed.php` is safe to run more than once:

- Plants are checked by name, so demo plants are not duplicated.
- The demo administrator is created if missing.
- If the demo administrator already exists, its password is reset to `admin123`.

---

## 4. Running the Project

From the project folder:

```bash
php -S localhost:8000
```

Then open:

- Storefront: `http://localhost:8000/index.php`
- Checkout: `http://localhost:8000/checkout.php`
- Admin: `http://localhost:8000/admin.php`

You can also place the folder inside MAMP/XAMPP and open it through the local web server.

### Demo administrator credentials

```text
Email:    admin@urban.local
Password: admin123
```

---

## 5. What Each File Does

### `config.php`

The only shared configuration file. It:

- Starts the PHP session.
- Connects to MySQL with PDO.
- Defines the `e()` output-escaping helper.
- Defines `formatPrice()`.
- Creates and checks CSRF tokens.
- Stores and checks the administrator session.
- Provides `requireAdmin()`.
- Reads the session cart and returns fresh product details from MySQL through `getCartDetails()`.

### `index.php`

The complete customer storefront:

- Navigation bar and hero section.
- Four catalog filters: light, difficulty, minimum price, maximum price.
- Product cards with image, name, description, price, light level, difficulty, and Add to Cart.
- CSS-only plant placeholder when an image is missing or fails to load.
- Bootstrap Offcanvas cart.
- Cart badge and dynamic cart interface.

### `cart.php`

The only cart endpoint. It responds with JSON and supports four actions:

```text
cart.php?action=summary
cart.php?action=add
cart.php?action=update
cart.php?action=remove
```

It validates the product, quantity, and CSRF token, then updates `$_SESSION['cart']`.

### `checkout.php`

- Shows the current cart summary.
- Displays the Bootstrap customer form.
- Validates customer data on the server.
- Re-reads prices from MySQL.
- Creates the order and order items inside a database transaction.
- Rolls back if anything fails.
- Clears the cart and redirects to the success screen using the same file.

### `admin.php`

The complete admin area in one file:

- Login form and logout.
- Product table.
- Add product form.
- Edit product form.
- Delete action with JavaScript confirmation.
- Customer orders table with customer details, ordered items, totals, status, and order date.
- Status update form for each order: Pending, Confirmed, or Cancelled.
- All management actions and order data require an admin session.

### `database.sql`

Creates the database and the four required tables with foreign keys.

### `seed.php`

Inserts ten demo plants and creates/refreshes the demo administrator using `password_hash()`.

### `assets/app.js`

Handles only the cart interface:

- Add to Cart requests.
- Quantity increase/decrease and manual quantity changes.
- Remove item requests.
- Fetch API calls to `cart.php`.
- Cart rendering, subtotal, item count, and messages.

### `assets/style.css`

Contains only custom styling that is genuinely needed:

- Color variables.
- Fonts and body background.
- Hero section decoration.
- Custom product-adjacent accents.
- Cart thumbnail styling.
- Admin table header styling.
- Small responsive adjustments.

Bootstrap and Tailwind still do the majority of layout and utility styling.

---

## 6. Architecture and Request Flow

```mermaid
flowchart TD
    Customer[Customer browser] -->|GET index.php| Index[index.php storefront]
    Index -->|PDO SELECT products| DB[(MySQL: urban_jungle)]

    Customer -->|Fetch: cart.php?action=...| Cart[cart.php JSON API]
    Cart <-->|read / write| Session[PHP Session cart]
    Cart -->|PDO SELECT current prices| DB

    Customer -->|POST checkout.php| Checkout[checkout.php]
    Checkout -->|transaction: INSERT order + order_items| DB

    Admin[Administrator browser] -->|POST login| AdminPage[admin.php]
    AdminPage -->|password_verify| Users[(users)]
    AdminPage -->|requireAdmin + CSRF + PDO CRUD| DB
```

The application has no custom router, no MVC layers, and no classes for application logic. Each page includes `config.php`, handles its request, and prints HTML or JSON.

---

## 7. Database Relationships

```text
products 1 ─────< order_items >───── 1 orders
```

- `orders` has many `order_items`.
  - `order_items.order_id` references `orders.id` with `ON DELETE CASCADE`.
- One product can appear in many `order_items`.
  - `order_items.product_id` references `products.id` with `ON DELETE SET NULL`.
- `order_items.product_name_snapshot`, `unit_price`, and `line_total` preserve the purchase-time details.
- Deleting a product therefore keeps old order history intact.
- `users` is used only for administrator login. Orders are guest orders and have no `user_id`.
- The cart is **not** stored in MySQL. It lives in the PHP session.

---

## 8. Step-by-Step Explanations

### 8.1 Loading the product catalog

1. `index.php` includes `config.php`.
2. The page reads the four filter values from `$_GET`.
3. It builds a small `WHERE` clause with `?` placeholders.
4. `$pdo->prepare()` and `$statement->execute()` retrieve the matching products.
5. A `foreach` loop prints one product card per row.
6. Each dynamic value is escaped with `e()`.

### 8.2 Filtering products

For every filter:

- The value is checked against the allowed values.
- If valid, a condition is added to `$conditions` and its value to `$parameters`.
- The final SQL is built once, then executed as a prepared statement.

Example URL:

```text
index.php?light=Low&difficulty=Easy&min_price=20&max_price=30
```

### 8.3 Adding a product to the cart

1. The customer clicks an **Add to cart** button.
2. `app.js` sends a `POST` request to `cart.php?action=add`.
3. The request contains the CSRF token, product ID, and quantity.
4. `cart.php` checks the token, the product ID, and the quantity.
5. It verifies that the product exists in MySQL.
6. It adds the quantity to `$_SESSION['cart']`, enforcing a maximum of 10 per product.
7. It returns the updated cart summary as JSON.
8. `app.js` re-renders the offcanvas, subtotal, and cart badge.

### 8.4 Updating the cart

1. The customer uses the `-` / `+` buttons or types a quantity.
2. `app.js` sends `cart.php?action=update`.
3. `cart.php` validates that the quantity is between 1 and 10.
4. The session quantity is replaced.
5. A fresh JSON summary is returned and the interface is redrawn.

Removing an item follows the same path with `action=remove`.

### 8.5 Creating an order

1. `checkout.php` reads the session cart and shows fresh MySQL product information.
2. The customer submits the form with `POST`.
3. The CSRF token and every customer field are validated.
4. The cart is read again, so prices cannot be changed in the browser.
5. A transaction begins.
6. One row is inserted into `orders`.
7. One row per product is inserted into `order_items`, including name and price snapshots.
8. The transaction commits.
9. The session cart is cleared.
10. The page redirects to `checkout.php?success=1`.
11. On any database error, the transaction is rolled back and the cart is kept.

### 8.6 Admin login

1. The form posts to `admin.php?action=login`.
2. `admin.php` validates the CSRF token.
3. It selects the user by email with a prepared statement.
4. `password_verify()` compares the submitted password with the stored hash.
5. On success, `session_regenerate_id(true)` is called.
6. The admin ID and name are stored in the session.
7. The administrator is redirected to the product panel.

### 8.7 Adding and editing products

1. Every management action calls `requireAdmin()`.
2. A valid CSRF token is required.
3. Server-side validation checks the name, description, price, light level, difficulty, and image URL.
4. Add uses a prepared `INSERT`.
5. Edit uses a prepared `UPDATE` with the product ID.
6. Both use the Post/Redirect/Get pattern to avoid duplicate form submissions.
7. Delete uses a prepared `DELETE`; existing order snapshots remain because the foreign key is `SET NULL`.

### 8.8 Viewing customer orders

1. After login, `admin.php` reads all orders from MySQL, newest first.
2. A second prepared query loads each order's items from `order_items`.
3. The admin table shows the customer, delivery address, contact details, items, total, status, and order date.
4. The order data is only loaded and displayed when an administrator is logged in.
5. Each order has a small status form with a select box and an **Update** button.
6. The form posts to `admin.php?action=status` with a CSRF token and the order ID.
7. PHP checks the admin session, the CSRF token, the order ID, and the new status.
8. A prepared `UPDATE orders SET status = ? WHERE id = ?` changes the status.
9. The page redirects back to `admin.php?message=status#orders` so the updated order is visible.

---

## 9. Security Notes

The project implements the required basics without a custom security framework:

- PDO prepared statements for every query that uses user input.
- `htmlspecialchars()` through `e()` for dynamic HTML.
- `password_hash()` and `password_verify()` for the administrator.
- `session_regenerate_id(true)` after login.
- CSRF tokens for every state-changing POST request.
- Server-side validation for customer details, product details, product IDs, and cart quantities.
- Cart prices and order totals always come from MySQL, never from JavaScript.
- POST is required for database changes and cart changes.
- `requireAdmin()` protects all management actions.

---

## 10. Tested Checklist

The following was checked against a local MySQL database and the PHP built-in server:

- Catalog loads ten products from MySQL.
- Light, difficulty, minimum price, and maximum price filters work.
- Multiple filters work together.
- Add, update, remove, and summary cart actions work.
- Cart persists between requests through the PHP session.
- Cart subtotal is calculated from MySQL prices.
- JavaScript updates the badge, list, quantities, subtotal, and empty state without reloading.
- Empty cart cannot be checked out.
- Valid checkout creates one order and multiple order items.
- Submitted fake totals are ignored.
- Invalid customer data is rejected.
- Cart clears after a successful order.
- A deliberately broken `order_items` insert caused a rollback and created no incomplete order.
- Valid and invalid admin passwords are handled correctly.
- Unauthenticated users cannot add, edit, or delete products.
- Unauthenticated users cannot view customer orders.
- Product add, edit, and delete work.
- Customer orders and their items appear in the admin dashboard.
- Order status can be changed to Pending, Confirmed, or Cancelled.
- Invalid status values and bad CSRF tokens are rejected.
- Deleting a product sets old `order_items.product_id` to `NULL` while preserving snapshots.
- CSRF validation rejects bad tokens.
- Layouts were checked at 360px, 768px, and 1280px widths.

---

## 11. Intentionally Not Included

To keep the project focused and beginner-friendly:

- No customer registration or customer login.
- No payment gateway.
- No shipping API.
- No email confirmation.
- No order analytics or inventory management.
- The orders table only supports simple status updates. There is no order deletion or customer management.
- No user management.
- No pagination, search, sorting, or related products.
- No cart table in MySQL.
- No extra admin pages.

The only required features are implemented, and the whole application remains readable from the first line of `index.php` to the final SQL query.
