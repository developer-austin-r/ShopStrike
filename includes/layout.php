<?php $root = defined('SHOPVULN_LAB_ENTRY') ? '../' : ''; ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?> · ShopVuln</title>
<link rel="stylesheet" href="<?= $root ?>assets/bootstrap.min.css">
<link rel="stylesheet" href="<?= $root ?>assets/fontawesome.min.css">
<link rel="stylesheet" href="<?= $root ?>assets/solid.min.css">
<link rel="stylesheet" href="<?= $root ?>assets/shop.css">
<script defer src="<?= $root ?>assets/shop.js"></script>
</head>
<body>
<?php $offers = ['<i class="fa-solid fa-truck-fast"></i> Free express shipping on orders over $75', '<i class="fa-solid fa-bolt"></i> Weekend flash sale · up to 30% off audio', '<i class="fa-solid fa-gift"></i> Use code <b>HELLO10</b> for 10% off your first order', '<i class="fa-solid fa-rotate-left"></i> 30-day hassle-free returns', '<i class="fa-solid fa-star"></i> Rated 4.8/5 by 12,000+ happy shoppers']; ?>
<div class="announce" role="note" aria-label="Store offers"><div class="announce-track"><?php foreach ([...$offers, ...$offers] as $offer): ?><span><?= $offer ?></span><?php endforeach ?></div></div>
<header class="topbar">
<nav class="shell nav-wrap" aria-label="Main navigation">
    <a class="brand" href="<?= h(url('home')) ?>"><span class="mark" aria-hidden="true">S</span> ShopVuln</a>
    <?= linkTo('products', 'Shop') ?>
    <?= linkTo('lab', 'Security Lab') ?>
    <form class="search" method="get" action="<?= $root ?: './' ?>" role="search">
        <input type="hidden" name="page" value="search">
        <input type="search" name="q" aria-label="Search products" placeholder="Search products" maxlength="120" value="<?= h(field($_GET, 'q')) ?>">
        <button type="submit"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Search</button>
    </form>
    <?= linkTo($viewer ? 'account' : 'login', $viewer ? 'Account' : 'Sign in') ?>
    <?= linkTo('cart', 'Cart') ?>
    <?php if (($viewer['role'] ?? '') === 'admin'): ?><?= linkTo('admin', 'Admin') ?><?php endif ?>
    <?php if ($viewer): ?><?= form('logout', submit('Sign out'), [], 'signout') ?><?php endif ?>
</nav>
</header>
<main class="shell container-fluid px-0">
    <?php if ($notice): ?><p class="notice" role="status"><?= h($notice) ?></p><?php endif ?>
    <?php if (!$hero): ?><h1><?= h($title) ?></h1><?php endif ?>
    <?= $content ?>
</main>
<footer class="site-foot">
<div class="shell foot-grid">
    <div>
        <a class="brand" href="<?= h(url('home')) ?>"><span class="mark" aria-hidden="true">S</span> ShopVuln</a>
        <p>Thoughtfully chosen tech, carry and workspace essentials, picked by people who actually use them every day.</p>
        <div class="socials" aria-hidden="true"><span><i class="fa-solid fa-camera"></i></span><span><i class="fa-solid fa-video"></i></span><span><i class="fa-solid fa-envelope"></i></span><span><i class="fa-solid fa-heart"></i></span></div>
    </div>
    <div><h4>Shop</h4><ul><li><?= linkTo('products', 'All products') ?></li><li><?= linkTo('home', 'New arrivals') ?></li><li><?= linkTo('products', 'Best sellers') ?></li><li><?= linkTo('cart', 'Your cart') ?></li></ul></div>
    <div><h4>Help</h4><ul><li><?= linkTo($viewer ? 'orders' : 'login', 'Track an order') ?></li><li><span>Shipping &amp; delivery</span></li><li><span>30-day returns</span></li><li><span>2-year warranty</span></li></ul></div>
    <div><h4>Company</h4><ul><li><span>About us</span></li><li><span>Careers</span></li><li><?= linkTo('lab', 'Security Lab') ?></li><li><?= linkTo($viewer ? 'account' : 'register', $viewer ? 'Your account' : 'Create an account') ?></li></ul></div>
</div>
<div class="shell foot"><span>© <?= date('Y') ?> ShopVuln · Local demo store · Simulated checkout</span><span><i class="fa-solid fa-lock" aria-hidden="true"></i> Demo payments only · No real cards</span></div>
</footer>
</body>
</html>
