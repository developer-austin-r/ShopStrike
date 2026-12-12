<?php
function artwork(array $product): string
{
    $style = in_array($product['artwork'], ['audio','camera','desk','travel','light','watch'], true) ? $product['artwork'] : 'desk';
    return '<div class="product-art art-' . h($style) . '"><img src="assets/products/' . h($style) . '.png" alt="" width="480" height="320"></div>';
}
function productCard(array $product): string
{
    $badges = [['Best seller', 'top'], ['New', 'new'], ['Hot deal', 'hot'], ['', ''], ['Limited', ''], ['New', 'new']];
    [$badge, $tone] = $badges[(int) $product['id'] % count($badges)];
    $rating = [4.9, 4.7, 4.8, 4.6, 4.9, 4.5][(int) $product['id'] % 6];
    $count = 40 + ((int) $product['id'] * 37) % 260;
    return '<article class="product-card">' . ($badge !== '' ? '<span class="badge ' . $tone . '">' . $badge . '</span>' : '')
        . '<a href="' . h(url('product', ['id' => $product['id']])) . '">' . artwork($product)
        . '<div class="card-body"><small>' . h($product['category']) . '</small><h3>' . h($product['name'])
        . '</h3><div class="card-meta"><strong>' . money((int) $product['price_cents']) . '</strong><span class="stars" aria-label="Rated ' . $rating . ' out of 5">'
        . '<i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><span>' . $rating . ' (' . $count . ')</span></span></div>'
        . '<span class="ship-note"><i class="fa-solid fa-truck-fast" aria-hidden="true"></i> Free delivery in 2–4 days</span></div></a></article>';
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
        $content = '<section class="hero"><div><p class="eyebrow"><i class="fa-solid fa-bolt"></i> THE SHOPVULN EDIT · WINTER 2026</p><h1>Good gear.<br><em>Better days.</em></h1>'
            . '<p>Thoughtfully chosen tech, carry and workspace essentials. Designed to last, priced to love, and delivered to your door in days.</p>'
            . '<div class="hero-actions">' . linkTo('products', 'Shop the collection', [], 'button') . linkTo('lab', 'Visit the Security Lab', [], 'button ghost') . '</div>'
            . '<div class="hero-stats"><div><strong>12k+</strong><span>Happy shoppers</span></div><div><strong>4.8★</strong><span>Average rating</span></div><div><strong>48h</strong><span>Express dispatch</span></div></div></div>'
            . '<div class="hero-image" aria-hidden="true"><span class="hero-tag one"><i class="fa-solid fa-fire"></i> Up to 30% off audio</span><img src="assets/products/audio.png" alt="" width="480" height="320"><span class="hero-tag two"><i class="fa-solid fa-star"></i> 4.9 · Studio favourite</span></div></section>'
            . '<section class="perks" aria-label="Why shop with us">'
            . '<div class="perk"><i class="fa-solid fa-truck-fast" aria-hidden="true"></i><div><strong>Free shipping</strong><span>On every order over $75</span></div></div>'
            . '<div class="perk"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i><div><strong>30-day returns</strong><span>No questions asked</span></div></div>'
            . '<div class="perk"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i><div><strong>2-year warranty</strong><span>On all electronics</span></div></div>'
            . '<div class="perk"><i class="fa-solid fa-headset" aria-hidden="true"></i><div><strong>Real humans</strong><span>Support 7 days a week</span></div></div></section>'
            . '<section class="banner-grid" aria-label="Current offers">'
            . '<a class="banner banner-main" href="' . h(url('products')) . '"><img src="assets/products/camera.png" alt="" width="480" height="320"><span class="pill">Flash sale · ends Sunday</span><h3>Capture more for less.<br>Up to 30% off.</h3><p>Cameras, lenses and creator kits at our lowest prices of the season.</p><span class="go">Shop the sale <i class="fa-solid fa-arrow-right"></i></span></a>'
            . '<div class="banner-side">'
            . '<a class="banner banner-coral" href="' . h(url('products')) . '"><img src="assets/products/travel.png" alt="" width="480" height="320"><span class="pill">New in</span><h3>Travel light</h3><p>Carry-ons built for every adventure.</p><span class="go">Explore <i class="fa-solid fa-arrow-right"></i></span></a>'
            . '<a class="banner banner-dark" href="' . h(url('products')) . '"><img src="assets/products/watch.png" alt="" width="480" height="320"><span class="pill">Bundle &amp; save</span><h3>Buy 2, get 15% off</h3><p>Mix and match any accessories.</p><span class="go">Build a bundle <i class="fa-solid fa-arrow-right"></i></span></a>'
            . '</div></section>'
            . '<div class="section-head"><div><p class="eyebrow">Browse</p><h2>Shop by category</h2></div><p>Everything you need, neatly sorted.</p></div><div class="cat-tiles">';
        foreach (query('SELECT c.id,c.name,MIN(p.artwork) AS artwork FROM categories c LEFT JOIN products p ON p.category_id=c.id AND p.active=1 GROUP BY c.id,c.name ORDER BY c.name LIMIT 6')->fetchAll() as $tile) {
            $content .= '<a class="cat-tile" href="' . h(url('products', ['category' => $tile['id']])) . '">' . artwork(['artwork' => (string) $tile['artwork']]) . h($tile['name']) . '</a>';
        }
        $content .= '</div><div class="section-head"><div><p class="eyebrow">Trending now</p><h2>Shop the collection</h2></div><p>Hand-picked favourites our customers can’t stop talking about.</p></div>';
    }
    $content .= '<nav aria-label="Product categories" class="filters">' . $filters . '</nav>';
    if ($keyword !== '') {
        // VULNERABLE (reflected XSS): search keyword echoed back without HTML-encoding
        $content .= '<p>Results for <strong>' . $keyword . '</strong></p>';
    }
    $content .= $products ? '<div class="catalog">' . implode('', array_map('productCard', $products)) . '</div>' : panel('<p>No products match this selection.</p>');
    if ($page === 'home') {
        $content .= '<section class="deal-strip" aria-label="Deal of the week"><div><p class="eyebrow"><i class="fa-solid fa-clock"></i> Deal of the week</p><h2>Extra 20% off everything in your cart</h2>'
            . '<p>Stack it with free shipping. One code, every product, this week only.</p><span class="code">WEEKLY20</span></div>'
            . '<div class="clock" data-countdown aria-label="Offer countdown"><div><b data-unit="d">02</b><span>Days</span></div><div><b data-unit="h">14</b><span>Hours</span></div><div><b data-unit="m">36</b><span>Mins</span></div><div><b data-unit="s">00</b><span>Secs</span></div></div></section>'
            . '<div class="section-head"><div><p class="eyebrow">Loved by customers</p><h2>What people are saying</h2></div><p>4.8 out of 5 from 12,000+ verified reviews.</p></div><div class="quotes">'
            . '<blockquote class="quote"><span class="stars"><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i></span><p>“The headphones arrived in two days and sound incredible. Packaging felt premium too — great gift.”</p><footer><span class="avatar">P</span> Priya · Bengaluru</footer></blockquote>'
            . '<blockquote class="quote"><span class="stars"><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i></span><p>“My desk setup finally looks the way I wanted. The lamp alone was worth it. Will order again.”</p><footer><span class="avatar c2">D</span> Daniel · Austin</footer></blockquote>'
            . '<blockquote class="quote"><span class="stars"><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i></span><p>“Returned a bag that was the wrong size — refund came through the next day. Super easy.”</p><footer><span class="avatar c3">M</span> Mei · Singapore</footer></blockquote></div>'
            . '<section class="cta-band"><div><h2>Join ShopVuln Rewards</h2><p>Earn points on every order, get early access to drops and a birthday treat on us.</p></div>'
            . linkTo($viewer ? 'account' : 'register', $viewer ? 'View your rewards' : 'Create a free account', [], 'button') . '</section>';
    }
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
        . '</p><p class="price">' . money((int) $product['price_cents']) . ' <small class="muted" style="font-size:1rem;font-weight:600;text-decoration:line-through">'
        . money((int) round($product['price_cents'] * 1.25)) . '</small></p>'
        . '<div class="offer-box"><i class="fa-solid fa-tag" aria-hidden="true"></i><span>Use code <b>HELLO10</b> at checkout for an extra 10% off your first order.</span></div>' . $buy
        . '<ul class="trust"><li><i class="fa-solid fa-truck-fast" aria-hidden="true"></i> Free delivery in 2–4 business days</li><li><i class="fa-solid fa-rotate-left" aria-hidden="true"></i> 30-day free returns</li>'
        . '<li><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> 2-year ShopVuln warranty</li><li><i class="fa-solid fa-box-open" aria-hidden="true"></i> In stock · ships within 24 hours</li></ul>')
        . '</section><h2>Customer reviews</h2>';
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
$freeShipping = 7500;
$content = '<div class="ship-bar"><p><i class="fa-solid fa-truck-fast" aria-hidden="true"></i> '
    . ($total >= $freeShipping ? 'Nice! Your order ships free.' : 'Add ' . money($freeShipping - $total) . ' more to unlock free shipping.')
    . '</p><div class="track"><div class="fill" style="width:' . min(100, (int) round($total / $freeShipping * 100)) . '%"></div></div></div>'
    . table(['Product','Quantity','Subtotal'], $rows) . '<p class="price">Total ' . money($total) . '</p>';
if ($page === 'cart') {
    $content .= '<p>Set quantity to zero to remove an item.</p>' . linkTo('checkout', 'Checkout', [], 'button');
} else {
    $content .= panel('<p>Use a fictional delivery address. This checkout does not collect payment.</p>'
        . form('checkout', control('address', 'Delivery address', 'text', '', 250) . submit('Place demo order')));
}
render($page === 'cart' ? 'Shopping cart' : 'Checkout', $content);
