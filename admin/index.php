<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$pdo = db();
$productCount = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$orderCount = (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$customerCount = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();
$pendingCount = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();
$recentOrders = $pdo->query('SELECT o.id, o.customer_name, o.total_price, o.status, o.created_at, u.email FROM orders o JOIN users u ON u.id = o.user_id ORDER BY o.created_at DESC LIMIT 8')->fetchAll();
$pageTitle = 'Dashboard Admin';
require __DIR__ . '/../includes/header.php';
?>
<main class="admin-page"><div class="container"><div class="admin-top"><div><p class="eyebrow">IOTX control center</p><h1>Dashboard Admin</h1><p>Ringkasan data aktual dari database toko.</p></div><a class="button button-primary" href="<?= h(url('admin/product-add.php')) ?>">＋ Tambah Produk</a></div>
<nav class="admin-links" aria-label="Navigasi admin"><a class="active" href="<?= h(url('admin/index.php')) ?>">Ringkasan</a><a href="<?= h(url('admin/products.php')) ?>">Produk</a><a href="<?= h(url('admin/categories.php')) ?>">Kategori</a><a href="<?= h(url('admin/orders.php')) ?>">Pesanan</a><a href="<?= h(url('products.php')) ?>">Lihat Toko ↗</a></nav>
<div class="admin-stats"><div class="admin-stat"><span>Total Produk</span><strong><?= $productCount ?></strong></div><div class="admin-stat"><span>Total Pesanan</span><strong><?= $orderCount ?></strong></div><div class="admin-stat"><span>Pelanggan</span><strong><?= $customerCount ?></strong></div><div class="admin-stat"><span>Menunggu Pembayaran</span><strong><?= $pendingCount ?></strong></div></div>
<section class="admin-card"><div class="admin-card-head"><h2>Pesanan terbaru</h2><a class="text-link" href="<?= h(url('admin/orders.php')) ?>">Semua pesanan →</a></div><div class="table-wrap"><table class="admin-table"><thead><tr><th>Pesanan</th><th>Pelanggan</th><th>Tanggal</th><th>Total</th><th>Status</th></tr></thead><tbody><?php foreach ($recentOrders as $order): ?><tr><td><strong>#IOTX-<?= (int) $order['id'] ?></strong></td><td><?= h($order['customer_name']) ?><br><small class="muted"><?= h($order['email']) ?></small></td><td><?= h(date('d M Y H:i', strtotime($order['created_at']))) ?></td><td><?= h(rupiah($order['total_price'])) ?></td><td><span class="status-pill <?= h(status_class($order['status'])) ?>"><?= h(status_label($order['status'])) ?></span></td></tr><?php endforeach; ?><?php if (!$recentOrders): ?><tr><td colspan="5">Belum ada pesanan yang masuk.</td></tr><?php endif; ?></tbody></table></div></section>
</div></main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
