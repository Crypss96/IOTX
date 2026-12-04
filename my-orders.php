<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
require_login();
$user = current_user();
$stmt = db()->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC, id DESC');
$stmt->execute([(int) $user['id']]);
$orders = $stmt->fetchAll();
$itemStmt = db()->prepare('SELECT product_name, price, quantity, subtotal FROM order_items WHERE order_id = ? ORDER BY id');
$pageTitle = 'Riwayat Pesanan';
require __DIR__ . '/includes/header.php';
?>
<section class="page-intro"><div class="container"><p class="eyebrow">Your account</p><h1>Riwayat pesanan</h1><p>Lihat ringkasan dan status pesanan yang dibuat menggunakan akun ini.</p></div></section>
<main class="container content-section">
    <?php if (!$orders): ?><div class="empty-panel"><h2>Belum ada pesanan</h2><p>Setelah kamu checkout, riwayat pesanan akan muncul di halaman ini.</p><a class="button button-primary" href="<?= h(url('products.php')) ?>">Jelajahi Produk</a></div><?php else: ?>
        <?php foreach ($orders as $order): ?><article class="order-card"><div class="order-card-head"><div><div class="order-id">Pesanan #IOTX-<?= (int) $order['id'] ?></div><div class="order-date">Dibuat <?= h(date('d M Y, H:i', strtotime($order['created_at']))) ?></div></div><span class="status-pill <?= h(status_class($order['status'])) ?>"><?= h(status_label($order['status'])) ?></span></div><div class="summary-line"><span>Nama penerima</span><strong><?= h($order['customer_name']) ?></strong></div><div class="summary-line"><span>Alamat</span><span style="max-width:65%;text-align:right"><?= h($order['address']) ?></span></div><?php $itemStmt->execute([(int) $order['id']]); $orderItems = $itemStmt->fetchAll(); ?><div style="margin-top:10px;border-top:1px solid var(--line)"><?php foreach ($orderItems as $item): ?><div class="order-summary-item"><span><?= h($item['product_name']) ?><small><?= (int) $item['quantity'] ?> × <?= h(rupiah($item['price'])) ?></small></span><strong><?= h(rupiah($item['subtotal'])) ?></strong></div><?php endforeach; ?></div><div class="summary-line summary-total"><span>Total</span><strong><?= h(rupiah($order['total_price'])) ?></strong></div></article><?php endforeach; ?>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
