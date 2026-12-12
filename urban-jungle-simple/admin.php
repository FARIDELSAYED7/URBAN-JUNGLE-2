<?php
// Urban Jungle Simple - the complete administration panel.

require_once 'config.php';

$action = $_GET['action'] ?? '';
$csrf = csrfToken();

$loginError = '';
$loginEmail = '';

$pageMessage = '';
$orderStatusMessage = '';
$errors = [];
$isEditing = false;

$form = [
    'id' => 0,
    'name' => '',
    'description' => '',
    'price' => '',
    'light_level' => 'Medium',
    'difficulty' => 'Easy',
    'image_url' => '',
];

// Read product values from a POST form.
function readProductForm()
{
    return [
        'id' => (int) ($_POST['id'] ?? 0),
        'name' => trim($_POST['name'] ?? ''),
        'description' => trim($_POST['description'] ?? ''),
        'price' => trim($_POST['price'] ?? ''),
        'light_level' => $_POST['light_level'] ?? '',
        'difficulty' => $_POST['difficulty'] ?? '',
        'image_url' => trim($_POST['image_url'] ?? ''),
    ];
}

// Return a list of validation errors for one product.
function validateProductForm($product)
{
    $errors = [];

    if ($product['name'] === '') {
        $errors[] = 'Please enter the product name.';
    } elseif (strlen($product['name']) > 150) {
        $errors[] = 'The product name is too long.';
    }

    if ($product['description'] === '') {
        $errors[] = 'Please enter a description.';
    }

    if ($product['price'] === '') {
        $errors[] = 'Please enter a price.';
    } elseif (!is_numeric($product['price'])) {
        $errors[] = 'The price must be a number.';
    } elseif ((float) $product['price'] < 0) {
        $errors[] = 'The price cannot be negative.';
    } elseif ((float) $product['price'] > 99999999.99) {
        $errors[] = 'The price is too large.';
    }

    if (!in_array($product['light_level'], ['Low', 'Medium', 'High'], true)) {
        $errors[] = 'Please choose a valid light level.';
    }

    if (!in_array($product['difficulty'], ['Easy', 'Medium', 'Hard'], true)) {
        $errors[] = 'Please choose a valid difficulty level.';
    }

    if (strlen($product['image_url']) > 500) {
        $errors[] = 'The image URL is too long.';
    } elseif ($product['image_url'] !== '' && !filter_var($product['image_url'], FILTER_VALIDATE_URL)) {
        $errors[] = 'Please enter a valid image URL.';
    }

    return $errors;
}

// ----- Login -----
if (isAdmin() && $action === 'login') {
    header('Location: admin.php');
    exit;
}

if (!isAdmin() && $action === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $loginEmail = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $loginError = 'Your session expired. Please try again.';
    } elseif ($loginEmail === '' || $password === '') {
        $loginError = 'Please enter your email and password.';
    } else {
        $statement = $pdo->prepare('SELECT id, name, password_hash FROM users WHERE email = ?');
        $statement->execute([$loginEmail]);
        $user = $statement->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);

            $_SESSION['admin_id'] = (int) $user['id'];
            $_SESSION['admin_name'] = $user['name'];

            header('Location: admin.php');
            exit;
        }

        $loginError = 'Invalid email or password.';
    }
}

// ----- Logout -----
if ($action === 'logout') {
    requireAdmin();

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: admin.php');
        exit;
    }

    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Your session expired. Please try logging out again.';
    } else {
        unset($_SESSION['admin_id'], $_SESSION['admin_name']);
        session_regenerate_id(true);

        header('Location: admin.php');
        exit;
    }
}

// ----- Add product -----
if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireAdmin();

    $form = readProductForm();
    $form['id'] = 0;

    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Your session expired. Please try again.';
    }

    $productErrors = validateProductForm($form);
    $errors = array_merge($errors, $productErrors);

    if (count($errors) === 0) {
        $statement = $pdo->prepare(
            'INSERT INTO products (name, description, price, light_level, difficulty, image_url)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $statement->execute([
            $form['name'],
            $form['description'],
            number_format((float) $form['price'], 2, '.', ''),
            $form['light_level'],
            $form['difficulty'],
            $form['image_url'],
        ]);

        header('Location: admin.php?message=added');
        exit;
    }
}

// ----- Update product -----
if ($action === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireAdmin();

    $form = readProductForm();
    $isEditing = true;

    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Your session expired. Please try again.';
    }

    if ($form['id'] < 1) {
        $errors[] = 'Invalid product.';
    }

    $productErrors = validateProductForm($form);
    $errors = array_merge($errors, $productErrors);

    if (count($errors) === 0) {
        $statement = $pdo->prepare(
            'UPDATE products
             SET name = ?, description = ?, price = ?, light_level = ?, difficulty = ?, image_url = ?
             WHERE id = ?'
        );
        $statement->execute([
            $form['name'],
            $form['description'],
            number_format((float) $form['price'], 2, '.', ''),
            $form['light_level'],
            $form['difficulty'],
            $form['image_url'],
            $form['id'],
        ]);

        header('Location: admin.php?message=updated');
        exit;
    }
}

// ----- Delete product -----
if ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireAdmin();

    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Your session expired. Please try again.';
    } else {
        $deleteIdInput = $_POST['id'] ?? '';

        if (!ctype_digit((string) $deleteIdInput)) {
            $errors[] = 'Invalid product.';
        } else {
            $statement = $pdo->prepare('DELETE FROM products WHERE id = ?');
            $statement->execute([(int) $deleteIdInput]);

            header('Location: admin.php?message=deleted');
            exit;
        }
    }
}

// ----- Change order status -----
if ($action === 'status' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireAdmin();

    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Your session expired. Please try again.';
    } else {
        $orderIdInput = $_POST['order_id'] ?? '';
        $newStatus = $_POST['status'] ?? '';

        if (!ctype_digit((string) $orderIdInput)) {
            $errors[] = 'Invalid order.';
        } elseif (!in_array($newStatus, ['Pending', 'Confirmed', 'Cancelled'], true)) {
            $errors[] = 'Invalid order status.';
        } else {
            $orderId = (int) $orderIdInput;

            $findOrder = $pdo->prepare('SELECT id FROM orders WHERE id = ?');
            $findOrder->execute([$orderId]);
            $order = $findOrder->fetch();

            if (!$order) {
                $errors[] = 'Order not found.';
            } else {
                $updateOrder = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
                $updateOrder->execute([$newStatus, $orderId]);

                header('Location: admin.php?message=status#orders');
                exit;
            }
        }
    }
}

// ----- Open the edit form -----
if ($action === 'edit') {
    requireAdmin();

    $editIdInput = $_GET['id'] ?? '';

    if (!ctype_digit((string) $editIdInput)) {
        $errors[] = 'Invalid product.';
    } else {
        $statement = $pdo->prepare(
            'SELECT id, name, description, price, light_level, difficulty, image_url
             FROM products WHERE id = ?'
        );
        $statement->execute([(int) $editIdInput]);
        $product = $statement->fetch();

        if (!$product) {
            $errors[] = 'Product not found.';
        } else {
            $form = [
                'id' => (int) $product['id'],
                'name' => $product['name'],
                'description' => $product['description'],
                'price' => $product['price'],
                'light_level' => $product['light_level'],
                'difficulty' => $product['difficulty'],
                'image_url' => $product['image_url'],
            ];
            $isEditing = true;
        }
    }
}

if (isset($_GET['message'])) {
    if ($_GET['message'] === 'added') {
        $pageMessage = 'Product added successfully.';
    } elseif ($_GET['message'] === 'updated') {
        $pageMessage = 'Product updated successfully.';
    } elseif ($_GET['message'] === 'deleted') {
        $pageMessage = 'Product deleted. Existing order snapshots were preserved.';
    } elseif ($_GET['message'] === 'status') {
        $orderStatusMessage = 'Order status updated.';
    }
}

$products = [];
$orders = [];
$orderItemsStatement = null;

// Only load catalog and order data for a logged-in administrator.
if (isAdmin()) {
    $products = $pdo->query(
        'SELECT id, name, price, light_level, difficulty FROM products ORDER BY name ASC'
    )->fetchAll();

    // Show the orders that customers created at checkout.
    $orders = $pdo->query(
        'SELECT id, customer_name, email, phone, address, total, status, created_at
         FROM orders
         ORDER BY created_at DESC, id DESC'
    )->fetchAll();

    $orderItemsStatement = $pdo->prepare(
        'SELECT product_name_snapshot, unit_price, quantity, line_total
         FROM order_items
         WHERE order_id = ?
         ORDER BY id ASC'
    );
}

$formTitle = $isEditing ? 'Edit product' : 'Add product';
$formAction = $isEditing ? 'admin.php?action=update' : 'admin.php?action=add';
$submitLabel = $isEditing ? 'Save changes' : 'Add product';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin - Urban Jungle</title>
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

<?php if (!isAdmin()): ?>
    <main class="admin-login-page d-flex align-items-center">
        <div class="container py-4">
            <div class="row justify-content-center">
                <div class="col-sm-9 col-md-6 col-lg-5">
                    <div class="text-center mb-4">
                        <a class="navbar-brand d-inline-flex align-items-center gap-2" href="index.php">
                            <span class="brand-mark d-inline-flex align-items-center justify-content-center">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <path d="M5 19c7 0 12-4 14-14-8 0-14 4-14 10 0 2 0 3-1 4Z" fill="currentColor"/>
                                    <path d="M5 19c2-5 5-8 10-10" stroke="#DCEBE0" stroke-width="1.5" stroke-linecap="round"/>
                                </svg>
                            </span>
                            <span class="fw-bold text-forest">Urban Jungle</span>
                        </a>
                    </div>

                    <div class="bg-white border rounded-4 p-4 p-lg-5 shadow-sm">
                        <p class="section-kicker mb-2">Staff only</p>
                        <h1 class="h3 mb-2">Admin login</h1>
                        <p class="text-secondary small mb-4">Sign in to manage the plant catalog.</p>

                        <?php if ($loginError !== ''): ?>
                            <div class="alert alert-danger" role="alert"><?php echo e($loginError); ?></div>
                        <?php endif; ?>

                        <form method="post" action="admin.php?action=login">
                            <input type="hidden" name="csrf_token" value="<?php echo e($csrf); ?>">

                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email"
                                       class="form-control"
                                       id="email"
                                       name="email"
                                       value="<?php echo e($loginEmail); ?>"
                                       autocomplete="username"
                                       required>
                            </div>

                            <div class="mb-4">
                                <label for="password" class="form-label">Password</label>
                                <input type="password"
                                       class="form-control"
                                       id="password"
                                       name="password"
                                       autocomplete="current-password"
                                       required>
                            </div>

                            <button type="submit" class="btn btn-success w-100">Log in</button>
                        </form>
                    </div>

                    <p class="text-center small text-secondary mt-4 mb-0">
                        <a href="index.php" class="link-secondary">Return to the shop</a>
                    </p>
                </div>
            </div>
        </div>
    </main>
<?php else: ?>
    <nav class="navbar bg-white border-bottom">
        <div class="container flex-wrap gap-2">
            <a class="navbar-brand d-flex align-items-center gap-2" href="admin.php">
                <span class="brand-mark d-inline-flex align-items-center justify-content-center">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M5 19c7 0 12-4 14-14-8 0-14 4-14 10 0 2 0 3-1 4Z" fill="currentColor"/>
                        <path d="M5 19c2-5 5-8 10-10" stroke="#DCEBE0" stroke-width="1.5" stroke-linecap="round"/>
                    </svg>
                </span>
                <span class="fw-bold text-forest">Urban Jungle</span>
                <span class="badge bg-mist text-jungle fw-semibold">Admin</span>
            </a>

            <div class="d-flex align-items-center gap-2">
                <a href="index.php" class="btn btn-outline-secondary btn-sm d-none d-sm-inline-flex">View shop</a>
                <form method="post" action="admin.php?action=logout" class="d-inline">
                    <input type="hidden" name="csrf_token" value="<?php echo e($csrf); ?>">
                    <button type="submit" class="btn btn-outline-danger btn-sm">Log out</button>
                </form>
            </div>
        </div>
    </nav>

    <main class="container py-4 py-lg-5">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">
            <div>
                <p class="section-kicker mb-2">Catalog management</p>
                <h1 class="section-title mb-1">Admin panel</h1>
                <p class="text-secondary mb-0">Signed in as <?php echo e($_SESSION['admin_name'] ?? 'Administrator'); ?>.</p>
            </div>
            <?php if ($isEditing): ?>
                <a href="admin.php" class="btn btn-outline-secondary">Add a new product instead</a>
            <?php endif; ?>
        </div>

        <?php if ($pageMessage !== ''): ?>
            <div class="alert alert-success" role="alert"><?php echo e($pageMessage); ?></div>
        <?php endif; ?>

        <?php if (count($errors) > 0): ?>
            <div class="alert alert-danger" role="alert">
                <strong>Please fix the following:</strong>
                <ul class="mb-0 mt-1">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo e($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-7">
                <div class="bg-white border rounded-4 p-3 p-lg-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h5 mb-0">Products</h2>
                        <span class="badge bg-mist text-jungle"><?php echo count($products); ?> total</span>
                    </div>

                    <?php if (count($products) === 0): ?>
                        <div class="text-center py-5">
                            <div class="fs-1 mb-2">🌱</div>
                            <p class="text-secondary mb-0">No products yet. Add the first one using the form.</p>
                        </div>
                    <?php else: ?>
                        <p class="small text-secondary d-sm-none mb-2">Swipe the table sideways to reach Edit and Delete.</p>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th scope="col">ID</th>
                                        <th scope="col">Name</th>
                                        <th scope="col">Price</th>
                                        <th scope="col">Light</th>
                                        <th scope="col">Difficulty</th>
                                        <th scope="col" class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($products as $product): ?>
                                        <tr>
                                            <td class="text-secondary"><?php echo (int) $product['id']; ?></td>
                                            <td class="fw-semibold"><?php echo e($product['name']); ?></td>
                                            <td><?php echo formatPrice($product['price']); ?></td>
                                            <td><?php echo e($product['light_level']); ?></td>
                                            <td><?php echo e($product['difficulty']); ?></td>
                                            <td class="text-end">
                                                <div class="d-inline-flex gap-1">
                                                    <a href="admin.php?action=edit&amp;id=<?php echo (int) $product['id']; ?>"
                                                       class="btn btn-sm btn-outline-secondary">
                                                        Edit
                                                    </a>

                                                    <form method="post"
                                                          action="admin.php?action=delete"
                                                          class="d-inline"
                                                          onsubmit="return confirm('Delete this product? Existing order history will be preserved.');">
                                                        <input type="hidden" name="csrf_token" value="<?php echo e($csrf); ?>">
                                                        <input type="hidden" name="id" value="<?php echo (int) $product['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="bg-white border rounded-4 p-4">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                        <div>
                            <h2 class="h5 mb-1"><?php echo e($formTitle); ?></h2>
                            <p class="small text-secondary mb-0">
                                <?php if ($isEditing): ?>
                                    Update the details for this plant.
                                <?php else: ?>
                                    Add a new plant to the storefront.
                                <?php endif; ?>
                            </p>
                        </div>
                        <?php if ($isEditing): ?>
                            <a href="admin.php" class="btn btn-sm btn-outline-secondary">Cancel</a>
                        <?php endif; ?>
                    </div>

                    <form method="post" action="<?php echo e($formAction); ?>">
                        <input type="hidden" name="csrf_token" value="<?php echo e($csrf); ?>">

                        <?php if ($isEditing): ?>
                            <input type="hidden" name="id" value="<?php echo (int) $form['id']; ?>">
                        <?php endif; ?>

                        <div class="mb-3">
                            <label for="name" class="form-label">Name</label>
                            <input type="text"
                                   class="form-control"
                                   id="name"
                                   name="name"
                                   maxlength="150"
                                   value="<?php echo e($form['name']); ?>"
                                   required>
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control"
                                      id="description"
                                      name="description"
                                      rows="3"
                                      required><?php echo e($form['description']); ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label for="price" class="form-label">Price</label>
                            <div class="input-group">
                                <span class="input-group-text">$</span>
                                <input type="number"
                                       class="form-control"
                                       id="price"
                                       name="price"
                                       min="0"
                                       step="0.01"
                                       value="<?php echo e($form['price']); ?>"
                                       required>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-6">
                                <label for="light_level" class="form-label">Light level</label>
                                <select class="form-select" id="light_level" name="light_level" required>
                                    <option value="Low" <?php if ($form['light_level'] === 'Low') { echo 'selected'; } ?>>Low</option>
                                    <option value="Medium" <?php if ($form['light_level'] === 'Medium') { echo 'selected'; } ?>>Medium</option>
                                    <option value="High" <?php if ($form['light_level'] === 'High') { echo 'selected'; } ?>>High</option>
                                </select>
                            </div>

                            <div class="col-6">
                                <label for="difficulty" class="form-label">Difficulty</label>
                                <select class="form-select" id="difficulty" name="difficulty" required>
                                    <option value="Easy" <?php if ($form['difficulty'] === 'Easy') { echo 'selected'; } ?>>Easy</option>
                                    <option value="Medium" <?php if ($form['difficulty'] === 'Medium') { echo 'selected'; } ?>>Medium</option>
                                    <option value="Hard" <?php if ($form['difficulty'] === 'Hard') { echo 'selected'; } ?>>Hard</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="image_url" class="form-label">Image URL <span class="text-secondary fw-normal">(optional)</span></label>
                            <input type="url"
                                   class="form-control"
                                   id="image_url"
                                   name="image_url"
                                   maxlength="500"
                                   placeholder="https://example.com/plant.jpg"
                                   value="<?php echo e($form['image_url']); ?>">
                        </div>

                        <button type="submit" class="btn btn-success w-100"><?php echo e($submitLabel); ?></button>
                    </form>

                    <p class="small text-secondary mt-3 mb-0">
                        Deleting a product keeps its name and price in old order items.
                    </p>
                </div>
            </div>
        </div>

        <div id="orders" class="bg-white border rounded-4 p-3 p-lg-4 mt-4">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                <div>
                    <h2 class="h5 mb-1">Customer orders</h2>
                    <p class="small text-secondary mb-0">Orders placed through guest checkout.</p>
                </div>
                <span class="badge bg-mist text-jungle"><?php echo count($orders); ?> total</span>
            </div>

            <?php if ($orderStatusMessage !== ''): ?>
                <div class="alert alert-success py-2" role="alert"><?php echo e($orderStatusMessage); ?></div>
            <?php endif; ?>

            <?php if (count($orders) === 0): ?>
                <div class="text-center py-5">
                    <div class="fs-1 mb-2">📦</div>
                    <p class="text-secondary mb-0">No customer orders yet.</p>
                </div>
            <?php else: ?>
                <p class="small text-secondary d-sm-none mb-2">Swipe the table sideways to see all order details.</p>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Order</th>
                                <th scope="col">Customer</th>
                                <th scope="col">Contact</th>
                                <th scope="col">Items</th>
                                <th scope="col">Total</th>
                                <th scope="col">Status</th>
                                <th scope="col">Placed</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): ?>
                                <?php
                                $orderItemsStatement->execute([$order['id']]);
                                $orderItems = $orderItemsStatement->fetchAll();

                                $statusClass = 'bg-secondary';
                                if ($order['status'] === 'Pending') {
                                    $statusClass = 'bg-warning text-dark';
                                } elseif ($order['status'] === 'Confirmed') {
                                    $statusClass = 'bg-success';
                                } elseif ($order['status'] === 'Cancelled') {
                                    $statusClass = 'bg-danger';
                                }
                                ?>
                                <tr>
                                    <td class="fw-semibold text-nowrap">#<?php echo (int) $order['id']; ?></td>

                                    <td>
                                        <div class="fw-semibold"><?php echo e($order['customer_name']); ?></div>
                                        <div class="small text-secondary"><?php echo e($order['address']); ?></div>
                                    </td>

                                    <td class="small">
                                        <div><?php echo e($order['email']); ?></div>
                                        <div class="text-secondary"><?php echo e($order['phone']); ?></div>
                                    </td>

                                    <td>
                                        <ul class="list-unstyled small mb-0">
                                            <?php foreach ($orderItems as $item): ?>
                                                <li class="mb-1">
                                                    <?php echo e($item['product_name_snapshot']); ?>
                                                    <span class="text-secondary">&times; <?php echo (int) $item['quantity']; ?></span>
                                                    <span class="text-nowrap">&mdash; <?php echo formatPrice($item['line_total']); ?></span>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </td>

                                    <td class="fw-semibold text-nowrap"><?php echo formatPrice($order['total']); ?></td>

                                    <td>
                                        <div class="mb-2">
                                            <span class="badge <?php echo e($statusClass); ?>"><?php echo e($order['status']); ?></span>
                                        </div>

                                        <form method="post" action="admin.php?action=status" class="d-flex align-items-center gap-1">
                                            <input type="hidden" name="csrf_token" value="<?php echo e($csrf); ?>">
                                            <input type="hidden" name="order_id" value="<?php echo (int) $order['id']; ?>">

                                            <select name="status" class="form-select form-select-sm w-auto" aria-label="Order status">
                                                <option value="Pending" <?php if ($order['status'] === 'Pending') { echo 'selected'; } ?>>Pending</option>
                                                <option value="Confirmed" <?php if ($order['status'] === 'Confirmed') { echo 'selected'; } ?>>Confirmed</option>
                                                <option value="Cancelled" <?php if ($order['status'] === 'Cancelled') { echo 'selected'; } ?>>Cancelled</option>
                                            </select>

                                            <button type="submit" class="btn btn-sm btn-outline-secondary">Update</button>
                                        </form>
                                    </td>

                                    <td class="small text-nowrap"><?php echo e(date('M j, Y H:i', strtotime($order['created_at']))); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </main>
<?php endif; ?>

</body>
</html>
