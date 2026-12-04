<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
require_login();
$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    redirect('my-orders.php');
}
$stmt = db()->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ? LIMIT 1');
$stmt->execute([$id, (int) current_user()['id']]);
$order = $stmt->fetch();
if (!$order) {
    http_response_code(404);
    $pageTitle = 'Pesanan tidak ditemukan';
    require __DIR__ . '/includes/header.php';
    echo '<main class="container content-section"><div class="empty-panel"><h2>Pesanan tidak ditemukan</h2><p>Pesanan ini tidak tersedia pada akun kamu.</p><a class="button button-primary" href="' . h(url('my-orders.php')) . '">Riwayat Pesanan</a></div></main>';
    require __DIR__ . '/includes/footer.php';
    exit;
}
$itemStmt = db()->prepare('SELECT product_name, price, quantity, subtotal FROM order_items WHERE order_id = ? ORDER BY id');
$itemStmt->execute([$id]);
$orderItems = $itemStmt->fetchAll();
$paymentLabels = ['cod' => 'Bayar di tempat (simulasi)', 'bank_transfer' => 'Transfer bank (simulasi)', 'ewallet_demo' => 'E-wallet demo (simulasi)'];
$pageTitle = 'Pesanan Dibuat';
require __DIR__ . '/includes/header.php';
?>
<main class="container content-section"><section class="success-panel"><div class="success-icon" aria-hidden="true">✓</div><p class="eyebrow">Order created</p><h1>Pesanan berhasil dibuat!</h1><p>Terima kasih. Pesanan <strong>#IOTX-<?= (int) $order['id'] ?></strong> tersimpan di database dengan status <strong><?= h(status_label($order['status'])) ?></strong>.</p><div class="content-card" style="margin-top:25px;text-align:left"><div class="summary-line"><span>Nomor pesanan</span><strong>#IOTX-<?= (int) $order['id'] ?></strong></div><div class="summary-line"><span>Metode pembayaran</span><strong><?= h($paymentLabels[$order['payment_method']] ?? $order['payment_method']) ?></strong></div><?php foreach ($orderItems as $item): ?><div class="order-summary-item"><span><?= h($item['product_name']) ?><small><?= (int) $item['quantity'] ?> × <?= h(rupiah($item['price'])) ?></small></span><strong><?= h(rupiah($item['subtotal'])) ?></strong></div><?php endforeach; ?><div class="summary-line summary-total"><span>Total pesanan</span><strong><?= h(rupiah($order['total_price'])) ?></strong></div></div><p>Ini adalah simulasi e-commerce. Tidak ada pembayaran yang diproses sungguhan.</p><div class="hero-actions" style="justify-content:center"><a class="button button-primary" href="<?= h(url('my-orders.php')) ?>">Lihat Riwayat Pesanan</a><a class="button button-soft" href="<?= h(url('products.php')) ?>">Lanjut Belanja</a></div></section></main>
<?php require __DIR__ . '/includes/footer.php'; ?>
