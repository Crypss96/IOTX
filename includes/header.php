<?php
require_once __DIR__ . '/functions.php';
$pageTitle = $pageTitle ?? 'Technology, Upgraded.';
$user = current_user();
$successMessage = flash('success');
$errorMessage = flash('error');
$infoMessage = flash('info');
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#10182b">
    <meta name="description" content="IOTX — toko elektronik dan aksesoris teknologi. Technology, Upgraded.">
    <title><?= h($pageTitle) ?> | IOTX</title>
    <link rel="stylesheet" href="<?= h(url('assets/css/style.css')) ?>">
    <script src="<?= h(url('assets/js/script.js')) ?>" defer></script>
</head>
<body>
<header class="site-header">
    <div class="container nav-wrap">
        <a class="brand" href="<?= h(url('index.php')) ?>" aria-label="IOTX beranda"><span class="brand-mark">I</span><span>IOTX<span class="brand-dot">.</span><small>TECHNOLOGY, UPGRADED.</small></span></a>
        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="main-nav" aria-label="Buka navigasi"><span></span><span></span><span></span></button>
        <nav class="main-nav" id="main-nav" aria-label="Navigasi utama">
            <a href="<?= h(url('index.php')) ?>">Home</a>
            <a href="<?= h(url('products.php')) ?>">Produk</a>
            <a href="<?= h(url('products.php#kategori')) ?>">Kategori</a>
            <a href="<?= h(url('index.php#about')) ?>">Tentang</a>
            <a class="nav-cart" href="<?= h(url('cart.php')) ?>">Keranjang <span class="cart-count"><?= cart_count() ?></span></a>
            <?php if ($user): ?>
                <div class="nav-user"><span>Hai, <?= h($user['name'] ?? 'User') ?></span><div class="nav-user-links">
                    <?php if (($user['role'] ?? '') === 'admin'): ?><a href="<?= h(url('admin/index.php')) ?>">Dashboard</a><?php else: ?><a href="<?= h(url('my-orders.php')) ?>">Pesanan Saya</a><?php endif; ?>
                    <form method="post" action="<?= h(url('logout.php')) ?>"><?= csrf_field() ?><button class="nav-logout" type="submit">Logout</button></form>
                </div></div>
            <?php else: ?>
                <a class="nav-login" href="<?= h(url('login.php')) ?>">Login</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<?php if ($successMessage || $errorMessage || $infoMessage): ?>
<div class="container flash-stack" aria-live="polite">
    <?php if ($successMessage): ?><div class="alert alert-success"><?= h($successMessage) ?></div><?php endif; ?>
    <?php if ($errorMessage): ?><div class="alert alert-error"><?= h($errorMessage) ?></div><?php endif; ?>
    <?php if ($infoMessage): ?><div class="alert alert-info"><?= h($infoMessage) ?></div><?php endif; ?>
</div>
<?php endif; ?>
