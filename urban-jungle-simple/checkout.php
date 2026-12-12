<?php
// Urban Jungle Simple - checkout and order confirmation.

require_once 'config.php';

$csrf = csrfToken();

// ----- Show the confirmation screen after a successful order -----
if (isset($_GET['success']) && $_GET['success'] === '1') {
    $lastOrderId = $_SESSION['last_order_id'] ?? null;
    unset($_SESSION['last_order_id']);
    ?>
    <!doctype html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Order confirmed - Urban Jungle</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="assets/style.css">

        <script src="https://cdn.tailwindcss.com"></script>
        <script>
            tailwind.config = {
                corePlugins: {
                    preflight: false
                },
                theme: {
                    extend: {
                        colors: {
                            jungle: '#2F6B4F',
                            forest: '#17324D',
                            mist: '#F4F7F5'
                        }
                    }
                }
            };
        </script>
    </head>
    <body>
    <nav class="navbar bg-white border-bottom">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2" href="index.php">
                <span class="brand-mark d-inline-flex align-items-center justify-content-center">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M5 19c7 0 12-4 14-14-8 0-14 4-14 10 0 2 0 3-1 4Z" fill="currentColor"/>
                        <path d="M5 19c2-5 5-8 10-10" stroke="#DCEBE0" stroke-width="1.5" stroke-linecap="round"/>
                    </svg>
                </span>
                <span class="fw-bold text-forest">Urban Jungle</span>
            </a>
            <a href="index.php" class="btn btn-outline-secondary btn-sm">Back to shop</a>
        </div>
    </nav>

    <main class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-7">
                <div class="bg-white border rounded-4 p-4 p-lg-5 text-center">
                    <div class="success-icon mx-auto mb-3">✓</div>
                    <p class="section-kicker mb-2">Thank you</p>
                    <h1 class="section-title mb-3">Your order is confirmed</h1>

                    <?php if ($lastOrderId !== null): ?>
                        <p class="text-secondary mb-2">Order number: <strong>#<?php echo (int) $lastOrderId; ?></strong></p>
                    <?php endif; ?>

                    <p class="text-secondary mb-4">
                        We have saved your order. Your plants will be prepared with care.
                    </p>
                    <a href="index.php" class="btn btn-success px-4">Continue shopping</a>
                </div>
            </div>
        </div>
    </main>
    </body>
    </html>
    <?php
    exit;
}

// ----- Normal checkout page -----
$errors = [];
$customerName = '';
$email = '';
$phone = '';
$address = '';

$cartDetails = getCartDetails($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customerName = trim($_POST['customer_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');

    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Your session expired. Please refresh the page and try again.';
    }

    if ($customerName === '') {
        $errors[] = 'Please enter your name.';
    } elseif (strlen($customerName) > 150) {
        $errors[] = 'Your name is too long.';
    }

    if ($email === '') {
        $errors[] = 'Please enter your email address.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    } elseif (strlen($email) > 150) {
        $errors[] = 'Your email address is too long.';
    }

    if ($phone === '') {
        $errors[] = 'Please enter your phone number.';
    } elseif (!preg_match('/^[0-9 +().-]{7,30}$/', $phone)) {
        $errors[] = 'Please enter a valid phone number.';
    } elseif (strlen(preg_replace('/[^0-9]/', '', $phone)) < 7) {
        $errors[] = 'Please enter a valid phone number.';
    }

    if ($address === '') {
        $errors[] = 'Please enter your delivery address.';
    } elseif (strlen($address) > 1000) {
        $errors[] = 'Your address is too long.';
    }

    // Read the cart again so prices and products are current.
    $cartDetails = getCartDetails($pdo);

    if (count($cartDetails['items']) === 0) {
        $errors[] = 'Your cart is empty, so there is nothing to order.';
    }

    if (count($errors) === 0) {
        $orderTotal = $cartDetails['subtotal'];

        try {
            $pdo->beginTransaction();

            $insertOrder = $pdo->prepare(
                'INSERT INTO orders (customer_name, email, phone, address, total)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $insertOrder->execute([
                $customerName,
                $email,
                $phone,
                $address,
                number_format($orderTotal, 2, '.', ''),
            ]);

            $orderId = (int) $pdo->lastInsertId();

            $insertItem = $pdo->prepare(
                'INSERT INTO order_items
                 (order_id, product_id, product_name_snapshot, unit_price, quantity, line_total)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );

            foreach ($cartDetails['items'] as $item) {
                $insertItem->execute([
                    $orderId,
                    $item['id'],
                    $item['name'],
                    number_format($item['price'], 2, '.', ''),
                    $item['quantity'],
                    number_format($item['line_total'], 2, '.', ''),
                ]);
            }

            $pdo->commit();

            // The order is safely stored, so the cart can be emptied.
            $_SESSION['cart'] = [];
            $_SESSION['last_order_id'] = $orderId;

            header('Location: checkout.php?success=1');
            exit;
        } catch (PDOException $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errors[] = 'We could not place your order. Please try again.';
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Checkout - Urban Jungle</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            corePlugins: {
                preflight: false
            },
            theme: {
                extend: {
                    colors: {
                        jungle: '#2F6B4F',
                        forest: '#17324D',
                        mist: '#F4F7F5'
                    },
                    fontFamily: {
                        display: ['Fraunces', 'Georgia', 'serif'],
                        sans: ['DM Sans', 'system-ui', 'sans-serif']
                    }
                }
            }
        };
    </script>
</head>
<body>

<nav class="navbar bg-white border-bottom">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="index.php">
            <span class="brand-mark d-inline-flex align-items-center justify-content-center">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M5 19c7 0 12-4 14-14-8 0-14 4-14 10 0 2 0 3-1 4Z" fill="currentColor"/>
                    <path d="M5 19c2-5 5-8 10-10" stroke="#DCEBE0" stroke-width="1.5" stroke-linecap="round"/>
                </svg>
            </span>
            <span class="fw-bold text-forest">Urban Jungle</span>
        </a>
        <a href="index.php" class="btn btn-outline-secondary btn-sm">Back to shop</a>
    </div>
</nav>

<main class="container py-4 py-lg-5">
    <div class="mb-4">
        <p class="section-kicker mb-2">Almost yours</p>
        <h1 class="section-title mb-2">Checkout</h1>
        <p class="text-secondary mb-0">Add your delivery details and we will prepare the order.</p>
    </div>

    <?php if (count($errors) > 0): ?>
        <div class="alert alert-danger" role="alert">
            <strong>Please check the form:</strong>
            <ul class="mb-0 mt-1">
                <?php foreach ($errors as $error): ?>
                    <li><?php echo e($error); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if (count($cartDetails['items']) === 0): ?>
        <div class="bg-white border rounded-4 text-center p-5">
            <div class="fs-1 mb-2">🌱</div>
            <h2 class="h4">Your cart is empty</h2>
            <p class="text-secondary mb-3">Add a plant to your cart before checking out.</p>
            <a href="index.php#catalog" class="btn btn-success">Browse plants</a>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <div class="col-lg-7 order-2 order-lg-1">
                <div class="bg-white border rounded-4 p-4 p-lg-5">
                    <h2 class="h5 mb-1">Customer information</h2>
                    <p class="small text-secondary mb-4">All fields are required.</p>

                    <form method="post" action="checkout.php">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrf); ?>">

                        <div class="mb-3">
                            <label for="customer_name" class="form-label">Customer name</label>
                            <input type="text"
                                   class="form-control"
                                   id="customer_name"
                                   name="customer_name"
                                   maxlength="150"
                                   value="<?php echo e($customerName); ?>"
                                   required>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="email" class="form-label">Email</label>
                                <input type="email"
                                       class="form-control"
                                       id="email"
                                       name="email"
                                       maxlength="150"
                                       value="<?php echo e($email); ?>"
                                       required>
                            </div>
                            <div class="col-md-6">
                                <label for="phone" class="form-label">Phone</label>
                                <input type="tel"
                                       class="form-control"
                                       id="phone"
                                       name="phone"
                                       maxlength="30"
                                       value="<?php echo e($phone); ?>"
                                       required>
                            </div>
                        </div>

                        <div class="mt-3 mb-4">
                            <label for="address" class="form-label">Delivery address</label>
                            <textarea class="form-control"
                                      id="address"
                                      name="address"
                                      rows="3"
                                      maxlength="1000"
                                      required><?php echo e($address); ?></textarea>
                        </div>

                        <div class="d-flex flex-column flex-sm-row align-items-sm-center gap-3">
                            <button type="submit" class="btn btn-success btn-lg px-4">
                                Place order &middot; <?php echo formatPrice($cartDetails['subtotal']); ?>
                            </button>
                            <a href="index.php#catalog" class="btn btn-link text-secondary">Keep shopping</a>
                        </div>
                    </form>
                </div>
            </div>

            <div class="col-lg-5 order-1 order-lg-2">
                <div class="bg-white border rounded-4 p-4 sticky-lg-top" style="top: 90px;">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h5 mb-0">Order summary</h2>
                        <span class="badge rounded-pill bg-mist text-jungle"><?php echo (int) $cartDetails['item_count']; ?> items</span>
                    </div>

                    <div class="border-top">
                        <?php foreach ($cartDetails['items'] as $item): ?>
                            <div class="d-flex justify-content-between gap-3 py-3 border-bottom">
                                <div>
                                    <p class="fw-semibold mb-1"><?php echo e($item['name']); ?></p>
                                    <p class="small text-secondary mb-0">
                                        <?php echo (int) $item['quantity']; ?> &times; <?php echo formatPrice($item['price']); ?>
                                    </p>
                                </div>
                                <strong class="text-nowrap"><?php echo formatPrice($item['line_total']); ?></strong>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="d-flex justify-content-between align-items-center pt-3">
                        <span class="text-secondary">Order total</span>
                        <strong class="fs-4 text-jungle"><?php echo formatPrice($cartDetails['subtotal']); ?></strong>
                    </div>

                    <p class="small text-secondary mt-3 mb-0">
                        This is a university demo. No payment is collected online.
                    </p>
                </div>
            </div>
        </div>
    <?php endif; ?>
</main>

<footer class="border-top bg-white mt-4">
    <div class="container py-4">
        <p class="mb-0 small text-secondary">Urban Jungle &middot; Guest checkout with server-side order storage.</p>
    </div>
</footer>

</body>
</html>
