<?php
// Urban Jungle Simple - customer storefront.

require_once 'config.php';

// ----- Read and validate the four filters -----
$light = $_GET['light'] ?? '';
if (!in_array($light, ['Low', 'Medium', 'High'], true)) {
    $light = '';
}

$difficulty = $_GET['difficulty'] ?? '';
if (!in_array($difficulty, ['Easy', 'Medium', 'Hard'], true)) {
    $difficulty = '';
}

$minPriceInput = trim($_GET['min_price'] ?? '');
$minPrice = null;
if ($minPriceInput !== '' && is_numeric($minPriceInput) && (float) $minPriceInput >= 0) {
    $minPrice = (float) $minPriceInput;
}

$maxPriceInput = trim($_GET['max_price'] ?? '');
$maxPrice = null;
if ($maxPriceInput !== '' && is_numeric($maxPriceInput) && (float) $maxPriceInput >= 0) {
    $maxPrice = (float) $maxPriceInput;
}

// ----- Build the product query with prepared statement placeholders -----
$conditions = [];
$parameters = [];

if ($light !== '') {
    $conditions[] = 'light_level = ?';
    $parameters[] = $light;
}

if ($difficulty !== '') {
    $conditions[] = 'difficulty = ?';
    $parameters[] = $difficulty;
}

if ($minPrice !== null) {
    $conditions[] = 'price >= ?';
    $parameters[] = $minPrice;
}

if ($maxPrice !== null) {
    $conditions[] = 'price <= ?';
    $parameters[] = $maxPrice;
}

$sql = 'SELECT id, name, description, price, light_level, difficulty, image_url FROM products';

if (count($conditions) > 0) {
    $sql .= ' WHERE ' . implode(' AND ', $conditions);
}

$sql .= ' ORDER BY name ASC';

$statement = $pdo->prepare($sql);
$statement->execute($parameters);
$products = $statement->fetchAll();

$cartCount = cartItemCount();
$csrf = csrfToken();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?php echo e($csrf); ?>">
    <title>Urban Jungle - Plants for every space</title>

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
                        mist: '#F4F7F5',
                        leaf: '#6B9E7F'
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

<nav class="navbar navbar-expand-lg sticky-top bg-white border-bottom">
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

        <div class="d-flex align-items-center gap-2">
            <a href="#catalog" class="nav-link d-none d-md-inline me-2">Shop</a>
            <a href="admin.php" class="btn btn-outline-secondary btn-sm d-none d-sm-inline-flex">Admin</a>
            <button class="btn btn-success position-relative d-inline-flex align-items-center gap-2"
                    type="button"
                    data-bs-toggle="offcanvas"
                    data-bs-target="#cartOffcanvas"
                    aria-controls="cartOffcanvas">
                Cart
                <span id="cart-count" class="badge rounded-pill bg-white text-success"><?php echo (int) $cartCount; ?></span>
            </button>
        </div>
    </div>
</nav>

<header class="hero-section">
    <div class="container py-4 py-lg-5">
        <div class="row align-items-center g-4 g-lg-5">
            <div class="col-lg-7">
                <span class="hero-eyebrow">Plant shop &middot; Care made simple</span>
                <h1 class="hero-title mt-3 mb-3">
                    Bring a little <span class="text-jungle">wild</span><br class="d-none d-md-block">
                    into your home.
                </h1>
                <p class="hero-copy mb-4">
                    Hand-picked houseplants, clear care levels, and a checkout that takes a minute.
                    Find the green companion that fits your light and your routine.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="#catalog" class="btn btn-success btn-lg px-4">Browse plants</a>
                    <a href="#care-guide" class="btn btn-outline-dark btn-lg px-4">How care levels work</a>
                </div>

                <div class="hero-stats d-flex flex-wrap gap-4 mt-4">
                    <div>
                        <strong><?php echo count($products); ?></strong>
                        <span>plants in view</span>
                    </div>
                    <div>
                        <strong>3</strong>
                        <span>light levels</span>
                    </div>
                    <div>
                        <strong>3</strong>
                        <span>care levels</span>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="hero-art position-relative">
                    <img src="https://images.pexels.com/photos/4740591/pexels-photo-4740591.jpeg?auto=compress&cs=tinysrgb&w=1200"
                         alt="A collection of green houseplants"
                         class="hero-art-image">
                    <div class="hero-note">
                        <span class="hero-note-dot"></span>
                        <div>
                            <p class="mb-0 fw-semibold">Grown for real life</p>
                            <p class="mb-0 small text-secondary">Low, medium, and high light picks.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>

<main>
    <section id="catalog" class="container py-4 py-lg-5">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-end gap-3 mb-4">
            <div>
                <p class="section-kicker mb-2">The collection</p>
                <h2 class="section-title mb-1">Find your next plant</h2>
                <p class="text-secondary mb-0">Filter by the light and care your space can offer.</p>
            </div>
            <p class="results-count mb-0">
                <?php echo count($products); ?> <?php echo count($products) === 1 ? 'plant' : 'plants'; ?> found
            </p>
        </div>

        <div class="filter-panel bg-white border rounded-4 p-3 p-lg-4 mb-4">
            <form method="get" action="index.php#catalog">
                <div class="row g-3 align-items-end">
                    <div class="col-6 col-md-3">
                        <label for="light" class="form-label small fw-semibold">Light level</label>
                        <select name="light" id="light" class="form-select">
                            <option value="">Any light</option>
                            <option value="Low" <?php if ($light === 'Low') { echo 'selected'; } ?>>Low</option>
                            <option value="Medium" <?php if ($light === 'Medium') { echo 'selected'; } ?>>Medium</option>
                            <option value="High" <?php if ($light === 'High') { echo 'selected'; } ?>>High</option>
                        </select>
                    </div>

                    <div class="col-6 col-md-3">
                        <label for="difficulty" class="form-label small fw-semibold">Difficulty</label>
                        <select name="difficulty" id="difficulty" class="form-select">
                            <option value="">Any level</option>
                            <option value="Easy" <?php if ($difficulty === 'Easy') { echo 'selected'; } ?>>Easy</option>
                            <option value="Medium" <?php if ($difficulty === 'Medium') { echo 'selected'; } ?>>Medium</option>
                            <option value="Hard" <?php if ($difficulty === 'Hard') { echo 'selected'; } ?>>Hard</option>
                        </select>
                    </div>

                    <div class="col-6 col-md-2">
                        <label for="min_price" class="form-label small fw-semibold">Min price</label>
                        <input type="number"
                               name="min_price"
                               id="min_price"
                               class="form-control"
                               min="0"
                               step="0.01"
                               inputmode="decimal"
                               placeholder="$0"
                               value="<?php echo $minPrice !== null ? e($minPriceInput) : ''; ?>">
                    </div>

                    <div class="col-6 col-md-2">
                        <label for="max_price" class="form-label small fw-semibold">Max price</label>
                        <input type="number"
                               name="max_price"
                               id="max_price"
                               class="form-control"
                               min="0"
                               step="0.01"
                               inputmode="decimal"
                               placeholder="$100"
                               value="<?php echo $maxPrice !== null ? e($maxPriceInput) : ''; ?>">
                    </div>

                    <div class="col-12 col-md-2 d-flex gap-2">
                        <button type="submit" class="btn btn-success flex-grow-1">Apply</button>
                        <a href="index.php#catalog" class="btn btn-outline-secondary">Reset</a>
                    </div>
                </div>
            </form>
        </div>

        <?php if (count($products) === 0): ?>
            <div class="empty-catalog bg-white border rounded-4 text-center p-5">
                <div class="fs-1 mb-2">🌿</div>
                <h3 class="h5">No plants match those filters</h3>
                <p class="text-secondary mb-3">Try a wider price range or a different care level.</p>
                <a href="index.php#catalog" class="btn btn-success">Clear filters</a>
            </div>
        <?php else: ?>
            <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-4">
                <?php foreach ($products as $product): ?>
                    <div class="col">
                        <article class="h-full flex flex-col overflow-hidden rounded-3xl border border-[#E1EAE4] bg-white shadow-[0_12px_35px_rgba(23,50,77,0.07)]">
                            <div class="relative h-56 bg-gradient-to-br from-[#E9F2EC] via-[#DDECE2] to-[#C2D9CA]">
                                <div class="absolute inset-0 flex flex-col items-center justify-center gap-1">
                                    <span class="text-6xl opacity-60">🌿</span>
                                    <span class="text-[10px] uppercase tracking-[0.22em] text-jungle/70">Urban Jungle</span>
                                </div>

                                <?php if (!empty($product['image_url'])): ?>
                                    <img src="<?php echo e($product['image_url']); ?>"
                                         alt="<?php echo e($product['name']); ?>"
                                         class="absolute inset-0 h-full w-full object-cover"
                                         onerror="this.remove();">
                                <?php endif; ?>

                                <span class="absolute left-3 top-3 inline-flex items-center gap-1 rounded-full bg-white/90 px-3 py-1 text-[11px] font-semibold text-forest shadow-sm backdrop-blur">
                                    <?php echo e($product['light_level']); ?> light
                                </span>
                            </div>

                            <div class="flex flex-grow flex-col p-5">
                                <div class="mb-2 flex items-start justify-between gap-3">
                                    <h3 class="font-display text-xl font-semibold leading-tight text-forest">
                                        <?php echo e($product['name']); ?>
                                    </h3>
                                    <span class="whitespace-nowrap text-lg font-bold text-jungle">
                                        <?php echo formatPrice($product['price']); ?>
                                    </span>
                                </div>

                                <p class="mb-4 text-sm leading-relaxed text-slate-600 line-clamp-3">
                                    <?php echo e($product['description']); ?>
                                </p>

                                <div class="mt-auto flex items-center justify-between gap-3">
                                    <span class="inline-flex items-center gap-1 rounded-full bg-mist px-3 py-1 text-xs font-medium text-jungle">
                                        <?php echo e($product['difficulty']); ?> care
                                    </span>
                                    <button type="button"
                                            class="btn btn-success add-to-cart"
                                            data-product-id="<?php echo (int) $product['id']; ?>">
                                        Add to cart
                                    </button>
                                </div>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section id="care-guide" class="container pb-5">
        <div class="care-guide rounded-4 p-4 p-lg-5">
            <div class="row g-4 align-items-center">
                <div class="col-lg-4">
                    <p class="section-kicker mb-2">Care guide</p>
                    <h2 class="section-title mb-2">A plant for your light</h2>
                    <p class="text-secondary mb-0">Use the filters above to match a plant with your room and your routine.</p>
                </div>
                <div class="col-lg-8">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <div class="care-card">
                                <span class="care-icon">☀️</span>
                                <h3 class="h6 mb-1">High light</h3>
                                <p class="small text-secondary mb-0">Close to a bright window, with a few hours of gentle sun.</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="care-card">
                                <span class="care-icon">🌤️</span>
                                <h3 class="h6 mb-1">Medium light</h3>
                                <p class="small text-secondary mb-0">A bright room with soft, indirect light through the day.</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="care-card">
                                <span class="care-icon">🌙</span>
                                <h3 class="h6 mb-1">Low light</h3>
                                <p class="small text-secondary mb-0">A comfortable room that never gets direct sun.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<footer class="border-top bg-white">
    <div class="container py-4 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
        <p class="mb-0 small text-secondary">Urban Jungle &middot; A small plant shop for calmer rooms.</p>
        <a href="admin.php" class="small link-secondary">Shop administrator</a>
    </div>
</footer>

<!-- Bootstrap Offcanvas cart -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="cartOffcanvas" aria-labelledby="cartOffcanvasLabel">
    <div class="offcanvas-header border-bottom">
        <div>
            <h2 class="offcanvas-title h5 mb-0" id="cartOffcanvasLabel">Your cart</h2>
            <p class="small text-secondary mb-0">Plants waiting for a home.</p>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>

    <div class="offcanvas-body d-flex flex-column">
        <div id="cart-inline-message" class="mb-2" aria-live="polite"></div>

        <div id="cart-empty" class="text-center py-5">
            <div class="fs-1 mb-2">🌱</div>
            <p class="text-secondary mb-0">Your cart is empty.</p>
        </div>

        <div id="cart-items" class="flex-grow-1"></div>

        <div id="cart-footer" class="border-top pt-3 mt-3 d-none">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="text-secondary">Subtotal</span>
                <strong id="cart-subtotal" class="fs-5">$0.00</strong>
            </div>
            <p class="small text-secondary mb-3">Guest checkout. No account needed.</p>
            <a href="checkout.php" id="cart-checkout-link" class="btn btn-success w-100">Continue to checkout</a>
        </div>
    </div>
</div>

<div id="cart-message" class="position-fixed start-50 translate-middle-x p-0" style="z-index: 1095; top: 80px; width: calc(100% - 2rem); max-width: 420px; pointer-events: none;" aria-live="polite"></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/app.js"></script>
</body>
</html>
