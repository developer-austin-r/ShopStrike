<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit;
}
require __DIR__ . '/includes/database.php';
$products = require __DIR__ . '/includes/demo.php';
$credentials = atomic(function () use ($products): array {
    foreach ($products as [$category, $name, $price, $artwork, $description]) {
        query('INSERT INTO categories (name) VALUES (?) ON DUPLICATE KEY UPDATE name = categories.name', [$category]);
        $categoryId = query('SELECT id FROM categories WHERE name = ?', [$category])->fetchColumn();
        query('INSERT INTO products (category_id,name,price_cents,artwork,description) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE name = products.name',
            [$categoryId, $name, $price, $artwork, $description]);
    }
    $credentials = [];
    foreach (['alex' => 'Alex Morgan', 'sam' => 'Sam Rivera', 'manager' => 'Store Manager'] as $username => $name) {
        if (query('SELECT id FROM users WHERE username = ?', [$username])->fetch()) {
            continue;
        }
        $password = bin2hex(random_bytes(12));
        $role = $username === 'manager' ? 'admin' : 'customer';
        query('INSERT INTO users (username,email,name,password_hash,role) VALUES (?,?,?,?,?)',
            [$username, "$username@shopvuln.test", $name, password_hash($password, PASSWORD_DEFAULT), $role]);
        $userId = db()->lastInsertId();
        $credentials[$username] = $password;
        if ($role === 'admin') {
            continue;
        }
        $product = query('SELECT id,name,price_cents FROM products WHERE name = ?', [$products[$username === 'alex' ? 0 : 1][1]])->fetch();
        query('INSERT INTO product_reviews (product_id,user_id,rating,body) VALUES (?,?,5,?)',
            [$product['id'], $userId, 'Well made and easy to use.']);
        query('INSERT INTO addresses (user_id,label) VALUES (?,?)', [$userId, "$name · Example Lane, Demo City"]);
        query('INSERT INTO orders (user_id,address_id,total_cents) VALUES (?,?,?)', [$userId, db()->lastInsertId(), $product['price_cents']]);
        query('INSERT INTO order_items VALUES (?,?,?,?,1)', [db()->lastInsertId(), $product['id'], $product['name'], $product['price_cents']]);
    }
    return $credentials;
});
foreach ($credentials as $username => $password) {
    echo "$username  $password\n";
}
echo "Demo data ready. Credentials are printed only for newly created accounts.\n";
