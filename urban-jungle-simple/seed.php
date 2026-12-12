<?php
// Urban Jungle Simple - demo data.
// Open this file in the browser or run: php seed.php

require_once 'config.php';

$demoProducts = [
    [
        'name' => 'Monstera Deliciosa',
        'description' => 'A bold statement plant with large split leaves. It enjoys bright, indirect light and a weekly drink when the top soil feels dry.',
        'price' => 42.00,
        'light_level' => 'Medium',
        'difficulty' => 'Easy',
        'image_url' => 'https://images.pexels.com/photos/32293880/pexels-photo-32293880.jpeg?auto=compress&cs=tinysrgb&w=800',
    ],
    [
        'name' => 'Snake Plant',
        'description' => 'Tall, architectural leaves that tolerate low light and missed waterings. A calm, nearly unkillable plant for busy people.',
        'price' => 28.00,
        'light_level' => 'Low',
        'difficulty' => 'Easy',
        'image_url' => 'https://images.pexels.com/photos/20088270/pexels-photo-20088270.jpeg?auto=compress&cs=tinysrgb&w=800',
    ],
    [
        'name' => 'Peace Lily',
        'description' => 'Glossy green leaves and elegant white blooms. Keep the soil lightly moist and give it soft, indirect light.',
        'price' => 36.00,
        'light_level' => 'Medium',
        'difficulty' => 'Medium',
        'image_url' => 'https://images.pexels.com/photos/12253035/pexels-photo-12253035.jpeg?auto=compress&cs=tinysrgb&w=800',
    ],
    [
        'name' => 'Fiddle Leaf Fig',
        'description' => 'A dramatic indoor tree with broad, violin-shaped leaves. It needs plenty of bright light and a steady routine.',
        'price' => 68.00,
        'light_level' => 'High',
        'difficulty' => 'Hard',
        'image_url' => 'https://images.pexels.com/photos/8857324/pexels-photo-8857324.jpeg?auto=compress&cs=tinysrgb&w=800',
    ],
    [
        'name' => 'Golden Pothos',
        'description' => 'A cheerful trailing vine with heart-shaped leaves. It grows quickly in low to medium light and looks lovely on a shelf.',
        'price' => 24.00,
        'light_level' => 'Low',
        'difficulty' => 'Easy',
        'image_url' => 'https://images.pexels.com/photos/29139036/pexels-photo-29139036.jpeg?auto=compress&cs=tinysrgb&w=800',
    ],
    [
        'name' => 'ZZ Plant',
        'description' => 'Shiny, dark green leaves on upright stems. It stores water in its roots and is happiest when left alone.',
        'price' => 34.00,
        'light_level' => 'Low',
        'difficulty' => 'Easy',
        'image_url' => 'https://images.pexels.com/photos/4958388/pexels-photo-4958388.jpeg?auto=compress&cs=tinysrgb&w=800',
    ],
    [
        'name' => 'Aloe Vera',
        'description' => 'A useful succulent with fleshy, soothing leaves. Give it a sunny spot and let the soil dry completely between waterings.',
        'price' => 22.00,
        'light_level' => 'High',
        'difficulty' => 'Easy',
        'image_url' => 'https://images.pexels.com/photos/13588916/pexels-photo-13588916.jpeg?auto=compress&cs=tinysrgb&w=800',
    ],
    [
        'name' => 'Calathea Orbifolia',
        'description' => 'Wide, striped leaves that fold at night. This beauty loves gentle light, warm air, and consistently moist soil.',
        'price' => 48.00,
        'light_level' => 'Medium',
        'difficulty' => 'Hard',
        'image_url' => 'https://images.pexels.com/photos/13798092/pexels-photo-13798092.jpeg?auto=compress&cs=tinysrgb&w=800',
    ],
    [
        'name' => 'Rubber Plant',
        'description' => 'Thick, burgundy-green leaves on a sturdy trunk. It adapts well to a bright room and prefers to dry out slightly between drinks.',
        'price' => 38.00,
        'light_level' => 'High',
        'difficulty' => 'Medium',
        'image_url' => 'https://images.pexels.com/photos/7187567/pexels-photo-7187567.jpeg?auto=compress&cs=tinysrgb&w=800',
    ],
    [
        'name' => 'Bird of Paradise',
        'description' => 'Tropical, paddle-shaped leaves that bring instant holiday energy. It needs strong light and room to stretch.',
        'price' => 74.00,
        'light_level' => 'High',
        'difficulty' => 'Hard',
        'image_url' => 'https://images.pexels.com/photos/10975125/pexels-photo-10975125.jpeg?auto=compress&cs=tinysrgb&w=800',
    ],
];

$insertedProducts = 0;
$skippedProducts = 0;

// Check by name so running this file again does not create duplicates.
$findProduct = $pdo->prepare('SELECT id FROM products WHERE name = ?');
$insertProduct = $pdo->prepare(
    'INSERT INTO products (name, description, price, light_level, difficulty, image_url)
     VALUES (?, ?, ?, ?, ?, ?)'
);

foreach ($demoProducts as $product) {
    $findProduct->execute([$product['name']]);
    $existingProduct = $findProduct->fetch();

    if ($existingProduct) {
        $skippedProducts++;
        continue;
    }

    $insertProduct->execute([
        $product['name'],
        $product['description'],
        $product['price'],
        $product['light_level'],
        $product['difficulty'],
        $product['image_url'],
    ]);

    $insertedProducts++;
}

// Create or refresh the demo administrator account.
$demoEmail = 'admin@urban.local';
$demoPassword = 'admin123';
$demoName = 'Urban Jungle Admin';

$findUser = $pdo->prepare('SELECT id FROM users WHERE email = ?');
$findUser->execute([$demoEmail]);
$existingUser = $findUser->fetch();

if ($existingUser) {
    $updateUser = $pdo->prepare('UPDATE users SET name = ?, password_hash = ? WHERE id = ?');
    $updateUser->execute([$demoName, password_hash($demoPassword, PASSWORD_DEFAULT), $existingUser['id']]);
    $adminMessage = 'Demo administrator refreshed (password reset to admin123).';
} else {
    $insertUser = $pdo->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)');
    $insertUser->execute([$demoName, $demoEmail, password_hash($demoPassword, PASSWORD_DEFAULT)]);
    $adminMessage = 'Demo administrator created.';
}

$lines = [];
$lines[] = 'Urban Jungle Simple seed completed.';
$lines[] = 'Products inserted: ' . $insertedProducts;
$lines[] = 'Products skipped (already present): ' . $skippedProducts;
$lines[] = $adminMessage;
$lines[] = 'Admin email: ' . $demoEmail;
$lines[] = 'Admin password: ' . $demoPassword;

if (PHP_SAPI === 'cli') {
    echo implode(PHP_EOL, $lines) . PHP_EOL;
} else {
    echo '<pre>' . e(implode(PHP_EOL, $lines)) . '</pre>';
}
