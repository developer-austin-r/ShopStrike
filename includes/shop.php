<?php
function artwork(array $product): string
{
    $style = in_array($product['artwork'], ['audio','camera','desk','travel','light','watch'], true) ? $product['artwork'] : 'desk';
    return '<div class="product-art art-' . h($style) . '"><img src="assets/products/' . h($style) . '.png" alt="" width="480" height="320"></div>';
}
function productCard(array $product): string
{
    return '<article class="product-card"><a href="' . h(url('product', ['id' => $product['id']])) . '">' . artwork($product)
        . '<div class="card-body"><small>' . h($product['category']) . '</small><h3>' . h($product['name'])
        . '</h3><strong>' . money((int) $product['price_cents']) . '</strong></div></a></article>';
}
function cartId(array $user): int
{
    query('INSERT INTO carts (user_id) VALUES (?) ON DUPLICATE KEY UPDATE id = carts.id', [$user['id']]);
    return (int) query('SELECT id FROM carts WHERE user_id = ?', [$user['id']])->fetchColumn();
}
function cartLines(int $cart, bool $lock = false): array
{
    $sql = 'SELECT p.id,p.name,p.active,p.price_cents,i.quantity FROM cart_items i JOIN products p ON p.id=i.product_id WHERE i.cart_id=? ORDER BY p.id';
    return query($lock ? $sql . ' FOR UPDATE' : $sql, [$cart])->fetchAll();
}

if (in_array($page, ['home','products','search'], true)) {
    $keyword = trim(field($_GET, 'q'));
    if (strlen($keyword) > 120) {
        reject('Use a search term of at most 120 bytes.');
    }
    $category = id($_GET['category'] ?? null);
    $products = query('SELECT p.*, c.name AS category FROM products p JOIN categories c ON c.id=p.category_id
        WHERE p.active=1 AND (?=0 OR p.category_id=?) AND (?=\'\' OR LOCATE(?,p.name)>0 OR LOCATE(?,p.description)>0)
        ORDER BY p.id', [$category, $category, $keyword, $keyword, $keyword])->fetchAll();
    $filters = linkTo('products', 'All products', [], 'chip' . ($category ? '' : ' selected'));
    foreach (query('SELECT id,name FROM categories ORDER BY name')->fetchAll() as $item) {
        $filters .= linkTo('products', $item['name'], ['category' => $item['id']], 'chip' . ($category === (int) $item['id'] ? ' selected' : ''));
    }
    $content = '';
    if ($page === 'home') {
        $content = '<section class="hero"><div><p class="eyebrow">THE SHOPVULN EDIT</p><h1>Good gear.<br>Better days.</h1><p>Thoughtfully chosen tech, carry and workspace essentials.</p>'
            . linkTo('products', 'Shop the collection', [], 'button') . '</div><div class="hero-image" aria-hidden="true"><img src="assets/products/audio.png" alt="" width="480" height="320"></div></section><h2>Shop the collection</h2>';
    }
    $content .= '<nav aria-label="Product categories" class="filters">' . $filters . '</nav>';
    if ($keyword !== '') {
        // VULNERABLE (reflected XSS): search keyword echoed back without HTML-encoding
        $content .= '<p>Results for <strong>' . $keyword . '</strong></p>';
    }
    $content .= $products ? '<div class="catalog">' . implode('', array_map('productCard', $products)) . '</div>' : panel('<p>No products match this selection.</p>');
    render($page === 'search' ? 'Search products' : 'Shop', $content, $page === 'home');
    return;
}

if ($page === 'product') {
    $product = query('SELECT p.*,c.name AS category FROM products p JOIN categories c ON c.id=p.category_id WHERE p.id=? AND p.active=1', [$resource])->fetch();
    if (!$product) {
        stop(404, 'This product is unavailable.');
    }
    if ($write) {
        $user = requireUser();
        $rating = id(post('rating'));
        $review = trim(post('body'));
        if ($rating < 1 || $rating > 5 || $review === '' || strlen($review) > 1500) {
            reject('Choose a rating and write a review of up to 1,500 bytes.');
        }
        query('INSERT INTO product_reviews (product_id,user_id,rating,body) VALUES (?,?,?,?)
            ON DUPLICATE KEY UPDATE rating=?,body=?', [$resource, $user['id'], $rating, $review, $rating, $review]);
        flash('Your review was saved.');
        go('product', ['id' => $resource]);
    }
    $buy = $viewer ? form('cart', hidden('product', $resource) . hidden('operation', 'add') . submit('Add to cart')) : linkTo('login', 'Sign in to shop', [], 'button');
    $content = '<section class="detail">' . artwork($product) . panel('<p class="eyebrow">' . h($product['category']) . '</p><p>' . h($product['description'])
        . '</p><p class="price">' . money((int) $product['price_cents']) . '</p>' . $buy) . '</section><h2>Customer reviews</h2>';
    $reviews = query('SELECT r.rating,r.body,u.name FROM product_reviews r JOIN users u ON u.id=r.user_id WHERE r.product_id=? ORDER BY r.id DESC', [$resource])->fetchAll();
    foreach ($reviews as $review) {
        // VULNERABLE (stored XSS): review body rendered without HTML-encoding
        $content .= panel('<strong>' . h($review['name']) . ' · ' . h($review['rating']) . '/5</strong><p class="review">' . $review['body'] . '</p>');
    }
    if (!$reviews) {
        $content .= '<p>No reviews yet.</p>';
    }
    if ($viewer) {
        $ownReview = query('SELECT rating,body FROM product_reviews WHERE product_id=? AND user_id=?', [$resource, $viewer['id']])->fetch();
        $options = '';
        for ($rating = 5; $rating >= 1; $rating--) {
            $selected = (int) ($ownReview['rating'] ?? 5) === $rating ? ' selected' : '';
            $options .= '<option' . $selected . '>' . $rating . '</option>';
        }
        $content .= panel('<h3>Your review</h3>' . form('product', '<label>Rating<select name="rating">' . $options . '</select></label>'
            . '<label>Review<textarea required maxlength="1500" name="body">' . h($ownReview['body'] ?? '') . '</textarea></label>' . submit('Save review'), ['id' => $resource]));
    }
    render($product['name'], $content);
    return;
}

$user = requireUser();
$cart = cartId($user);
if ($page === 'cart' && $write) {
    $productId = id(post('product'));
    $operation = post('operation');
    $quantity = post('quantity') === '0' ? 0 : id(post('quantity'));
    if (!in_array($operation, ['add','update'], true) || $quantity > 20 || ($operation === 'update' && $quantity === 0 && post('quantity') !== '0')) {
        reject('Choose a quantity between zero and 20.');
    }
    $saved = atomic(function () use ($cart, $productId, $operation, $quantity): bool {
        query('SELECT id FROM carts WHERE id=? FOR UPDATE', [$cart]);
        if ($operation === 'add') {
            if (!query('SELECT id FROM products WHERE id=? AND active=1 FOR UPDATE', [$productId])->fetch()) {
                return false;
            }
            query('INSERT INTO cart_items VALUES (?,?,1) ON DUPLICATE KEY UPDATE quantity=LEAST(quantity+1,20)', [$cart, $productId]);
        } elseif (!$quantity) {
            query('DELETE FROM cart_items WHERE cart_id=? AND product_id=?', [$cart, $productId]);
        } else {
            query('UPDATE cart_items SET quantity=? WHERE cart_id=? AND product_id=?', [$quantity, $cart, $productId]);
        }
        return true;
    });
    if (!$saved) {
        reject('This product is unavailable.');
    }
    go('cart');
}

if ($page === 'checkout' && $write) {
    $address = trim(post('address'));
    if ($address === '' || strlen($address) > 250) {
        reject('Enter a fictional delivery address of up to 250 bytes.');
    }
    $order = atomic(function () use ($user, $cart, $address): int {
        query('SELECT id FROM carts WHERE id=? FOR UPDATE', [$cart]);
        $lines = cartLines($cart, true);
        if (!$lines || !min(array_column($lines, 'active'))) {
            return 0;
        }
        $total = array_sum(array_map(fn(array $line): int => $line['price_cents'] * $line['quantity'], $lines));
        query('INSERT INTO addresses (user_id,label) VALUES (?,?)', [$user['id'], $address]);
        query('INSERT INTO orders (user_id,address_id,total_cents) VALUES (?,?,?)', [$user['id'], db()->lastInsertId(), $total]);
        $order = (int) db()->lastInsertId();
        foreach ($lines as $line) {
            query('INSERT INTO order_items VALUES (?,?,?,?,?)', [$order, $line['id'], $line['name'], $line['price_cents'], $line['quantity']]);
        }
        query('DELETE FROM cart_items WHERE cart_id=?', [$cart]);
        return $order;
    });
    if (!$order) {
        reject('Your cart is empty or contains an unavailable product.');
    }
    flash('Your demo order was placed.');
    go('orders');
}

$lines = cartLines($cart);
if (!$lines) {
    render('Shopping cart', panel('<p>Your cart is empty.</p>' . linkTo('products', 'Browse products', [], 'button')));
    return;
}
$rows = [];
$total = 0;
foreach ($lines as $line) {
    $subtotal = $line['price_cents'] * $line['quantity'];
    $total += $subtotal;
    $quantity = $page === 'cart'
        ? form('cart', hidden('operation', 'update') . hidden('product', $line['id'])
            . '<label>Quantity<input type="number" min="0" max="20" required name="quantity" value="' . h($line['quantity']) . '"></label>' . submit('Update'), [], 'compact')
        : h($line['quantity']);
    $rows[] = [h($line['name']) . ($line['active'] ? '' : ' · Unavailable'), $quantity, money($subtotal)];
}
$content = table(['Product','Quantity','Subtotal'], $rows) . '<p class="price">Total ' . money($total) . '</p>';
if ($page === 'cart') {
    $content .= '<p>Set quantity to zero to remove an item.</p>' . linkTo('checkout', 'Checkout', [], 'button');
} else {
    $content .= panel('<p>Use a fictional delivery address. This checkout does not collect payment.</p>'
        . form('checkout', control('address', 'Delivery address', 'text', '', 250) . submit('Place demo order')));
}
render($page === 'cart' ? 'Shopping cart' : 'Checkout', $content);
