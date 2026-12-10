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
<footer class="shell foot"><a class="brand" href="<?= h(url('home')) ?>">ShopVuln</a><span>Local demo store · Simulated checkout</span><?= linkTo('lab', 'Security Lab') ?></footer>
</body>
</html>
