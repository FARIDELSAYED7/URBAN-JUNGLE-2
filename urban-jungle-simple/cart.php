<?php
// Urban Jungle Simple - the only cart API endpoint.
// JavaScript calls: cart.php?action=add|update|remove|summary

require_once 'config.php';

header('Content-Type: application/json; charset=utf-8');

function sendJson($data, $statusCode = 200)
{
    http_response_code($statusCode);
    echo json_encode($data);
    exit;
}

function sendCartError($message, $statusCode = 400)
{
    sendJson([
        'success' => false,
        'message' => $message,
    ], $statusCode);
}

function cartJsonSummary($pdo)
{
    $details = getCartDetails($pdo);

    return [
        'items' => $details['items'],
        'subtotal' => $details['subtotal'],
        'item_count' => $details['item_count'],
    ];
}

$action = $_GET['action'] ?? '';

// ----- Summary is read-only and does not need a CSRF token -----
if ($action === 'summary') {
    sendJson([
        'success' => true,
        'summary' => cartJsonSummary($pdo),
    ]);
}

// ----- All other actions change the session cart -----
if ($action !== 'add' && $action !== 'update' && $action !== 'remove') {
    sendCartError('Unknown cart action.', 404);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendCartError('Use POST for this cart action.', 405);
}

if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
    sendCartError('Invalid security token. Please refresh the page.', 403);
}

$productIdInput = $_POST['product_id'] ?? '';
if (!ctype_digit((string) $productIdInput)) {
    sendCartError('Invalid product.');
}

$productId = (int) $productIdInput;

if ($action === 'remove') {
    unset($_SESSION['cart'][$productId]);

    sendJson([
        'success' => true,
        'message' => 'Plant removed from your cart.',
        'summary' => cartJsonSummary($pdo),
    ]);
}

$quantityInput = $_POST['quantity'] ?? '';
if (!ctype_digit((string) $quantityInput)) {
    sendCartError('Quantity must be a whole number.');
}

$quantity = (int) $quantityInput;
if ($quantity < 1 || $quantity > 10) {
    sendCartError('Quantity must be between 1 and 10.');
}

// Make sure the product really exists before changing the cart.
$statement = $pdo->prepare('SELECT id FROM products WHERE id = ?');
$statement->execute([$productId]);
$product = $statement->fetch();

if (!$product) {
    sendCartError('Product not found.', 404);
}

if ($action === 'add') {
    $currentQuantity = 0;

    if (isset($_SESSION['cart'][$productId])) {
        $currentQuantity = (int) $_SESSION['cart'][$productId];
    }

    $newQuantity = $currentQuantity + $quantity;

    if ($newQuantity > 10) {
        sendCartError('You can order at most 10 of each plant.');
    }

    $_SESSION['cart'][$productId] = $newQuantity;

    sendJson([
        'success' => true,
        'message' => 'Plant added to your cart.',
        'summary' => cartJsonSummary($pdo),
    ]);
}

if ($action === 'update') {
    if (!isset($_SESSION['cart'][$productId])) {
        sendCartError('This plant is not in your cart.');
    }

    $_SESSION['cart'][$productId] = $quantity;

    sendJson([
        'success' => true,
        'message' => 'Cart updated.',
        'summary' => cartJsonSummary($pdo),
    ]);
}
