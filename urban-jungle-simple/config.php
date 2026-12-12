<?php
// Urban Jungle Simple - shared configuration file.

// ----- Database settings -----
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'urban_jungle');
define('DB_USER', 'root');
define('DB_PASSWORD', '');

// ----- Start the PHP session -----
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// The cart is a simple array: product_id => quantity.
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// ----- Connect to MySQL with PDO -----
try {
    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $pdo = new PDO($dsn, DB_USER, DB_PASSWORD);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $error) {
    exit('Database connection failed. Check the database settings in config.php.');
}

// ----- Small helper functions -----

// Escape text before printing it inside HTML.
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Format a number as a price.
function formatPrice($amount)
{
    return '$' . number_format((float) $amount, 2);
}

// Create one CSRF token per session.
function csrfToken()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

// Check a CSRF token sent with a form or a JavaScript request.
function verifyCsrf($token)
{
    if (!is_string($token)) {
        return false;
    }

    if (!isset($_SESSION['csrf_token'])) {
        return false;
    }

    return hash_equals($_SESSION['csrf_token'], $token);
}

// Is an administrator logged in?
function isAdmin()
{
    return isset($_SESSION['admin_id']);
}

// Stop the current request when the administrator is not logged in.
function requireAdmin()
{
    if (!isAdmin()) {
        header('Location: admin.php');
        exit;
    }
}

// Count the total quantity in the session cart.
function cartItemCount()
{
    $count = 0;

    foreach ($_SESSION['cart'] as $quantity) {
        $count += (int) $quantity;
    }

    return $count;
}

// Read fresh product information for every product in the cart.
// Prices always come from MySQL, never from the browser.
function getCartDetails($pdo)
{
    $items = [];
    $subtotal = 0.0;
    $itemCount = 0;

    foreach ($_SESSION['cart'] as $productId => $quantity) {
        $quantity = (int) $quantity;

        if ($quantity < 1 || $quantity > 10) {
            unset($_SESSION['cart'][$productId]);
            continue;
        }

        $statement = $pdo->prepare('SELECT id, name, price, image_url FROM products WHERE id = ?');
        $statement->execute([$productId]);
        $product = $statement->fetch();

        if (!$product) {
            // The product was deleted, so remove it from the cart.
            unset($_SESSION['cart'][$productId]);
            continue;
        }

        $lineTotal = (float) $product['price'] * $quantity;

        $items[] = [
            'id' => (int) $product['id'],
            'name' => $product['name'],
            'price' => (float) $product['price'],
            'quantity' => $quantity,
            'line_total' => $lineTotal,
            'image_url' => $product['image_url'],
        ];

        $subtotal += $lineTotal;
        $itemCount += $quantity;
    }

    return [
        'items' => $items,
        'subtotal' => round($subtotal, 2),
        'item_count' => $itemCount,
    ];
}
