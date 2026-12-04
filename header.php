<?php
require_once 'config.php';
$flash = take_flash();
$page_key = basename($_SERVER['PHP_SELF'] ?? 'index.php', '.php');
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($page_title ?? SHOP_NAME) ?></title>
<meta name="theme-color" content="#24151f">
<link rel="manifest" href="manifest.json">
<link rel="icon" href="assets/img/PSL.png">
<link rel="stylesheet" href="assets/app.css?v=<?= (int)@filemtime(__DIR__ . '/assets/app.css') ?>">
<link rel="stylesheet" href="assets/modal.css?v=<?= (int)@filemtime(__DIR__ . '/assets/modal.css') ?>">
<script src="assets/modal.js?v=<?= (int)@filemtime(__DIR__ . '/assets/modal.js') ?>" defer></script>
</head>
<body class="customer-site page-<?= e($page_key) ?>">
<div class="petal-field" aria-hidden="true">
    <span class="petal p1">✿</span><span class="petal p2">✦</span><span class="petal p3">❀</span>
    <span class="petal p4">·</span><span class="petal p5">✿</span><span class="petal p6">❀</span>
    <span class="petal p7">✦</span><span class="petal p8">·</span><span class="petal p9">✿</span>
    <span class="petal p10">❀</span><span class="petal p11">·</span><span class="petal p12">✦</span>
</div>

<header class="site-header">
    <div class="header-row">
        <button class="icon-btn hamburger" aria-label="Open menu" onclick="toggleMenu()">☰</button>

        <div class="brand">
            <a href="index.php">
                <img src="assets/img/PSL.png" alt="Precious Satin Bouquet">
                <span>PRECIOUS SATIN<small>BOUQUET · FLEUR DE SATIN COLLECTION</small></span>
            </a>
        </div>

        <nav class="desktop-nav">
            <a href="index.php">Home</a>
            <a href="shop.php">Flowers</a>
            <a href="customize.php">Personalize</a>
            <a href="orders.php">My Orders</a>
            <?php if (user()): ?>
                <a href="messages.php">Messages</a>
            <?php endif; ?>
        </nav>

        <div class="header-actions">
            <a class="icon-btn cart-link" href="cart.php" aria-label="Cart">
                <img class="cart-icon" src="assets/img/pink-basket.png" alt="">
                <b class="cart-badge"><?= cart_count() ?></b>
            </a>

            <?php if (user()): ?>
                <a class="profile-btn" href="profile.php" aria-label="Account">
                    <img src="<?= e(!empty(user()['avatar']) ? user()['avatar'] : 'assets/img/PSL.png') ?>" alt="Profile">
                </a>
            <?php else: ?>
                <a class="profile-btn" href="login.php" aria-label="Login">
                    <img src="assets/img/PSL.png" alt="Login">
                </a>
            <?php endif; ?>
        </div>
    </div>
</header>

<aside id="sideMenu" class="side-menu">
    <button onclick="toggleMenu()" class="close-menu">×</button>
    <div class="side-brand">Precious Satin Bouquet</div>
    <div class="side-menu-label">EXPLORE THE COLLECTION</div>
    <a href="about.php">About the Shop</a>
    <a href="contact.php">Contact Us</a>
    <a href="<?= e(SHOP_FB) ?>" target="_blank" rel="noopener">Facebook Page ↗</a>
    <a href="shop.php">Browse Flowers</a>
    <a href="customize.php">Personalize a Bouquet</a>

    <?php if (user()): ?>
        <div class="side-menu-label">YOUR SPACE</div>
        <a href="profile.php">My Profile</a>
        <a href="messages.php">My Messages</a>
        <a href="notifications.php">Notifications</a>
        <a href="orders.php">My Orders</a>
        <a href="logout.php">Logout</a>
    <?php else: ?>
        <div class="side-menu-label">ACCOUNT</div>
        <a href="login.php">Login</a>
        <a href="register.php">Create Account</a>
    <?php endif; ?>

    <div class="install-box">
        <strong>TAKE US WITH YOU</strong>
        <p>Add Precious Satin Bouquet to your home screen for faster access.</p>
        <button class="btn" onclick="installApp()">Install app</button>
    </div>
</aside>

<main class="page-shell">
<?php if ($flash): ?>
    <div class="flash <?= e($flash[0]) ?>" data-modal-notice><?= e($flash[1]) ?></div>
<?php endif; ?>