<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$validStatuses = ['pending', 'processing', 'shipped', 'completed', 'cancelled'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = filter_var($_POST['order_id'] ?? '', FILTER_VALIDATE_INT);
    $newStatus = is_string($_POST['status'] ?? null) ? $_POST['status'] : '';
    if ($id === false || $id < 1 || !in_array($newStatus, $validStatuses, true)) {
        flash('error', 'Pesanan atau status tidak valid.');
        redirect('admin/orders.php');
    }
    $pdo = db();
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('SELECT id, status FROM orders WHERE id = ? FOR UPDATE');
        $stmt->execute([$id]);
        $order = $stmt->fetch();
        if (!$order) {
            throw new RuntimeException('Pesanan tidak ditemukan.');
        }
        if ($order['status'] === 'cancelled' && $newStatus !== 'cancelled') {
            throw new RuntimeException('Pesanan yang telah dibatalkan tidak dapat diaktifkan kembali.');
        }
        if ($newStatus === 'cancelled' && $order['status'] !== 'cancelled') {
            $itemsStmt = $pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = ?');
            $itemsStmt->execute([$id]);
            $restore = $pdo->prepare('UPDATE products SET stock = stock + ? WHERE id = ?');
            foreach ($itemsStmt->fetchAll() as $item) {
                if ($item['product_id'] !== null) {
                    $restore->execute([(int) $item['quantity'], (int) $item['product_id']]);
                }
            }
        }
        $update = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
        $update->execute([$newStatus, $id]);
        $pdo->commit();
        flash('success', 'Status pesanan diperbarui.');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash('error', $e instanceof RuntimeException ? $e->getMessage() : 'Status pesanan belum berhasil diperbarui.');
    }
    redirect('admin/orders.php');
}
$orders = db()->query('SELECT o.*, u.name AS account_name, u.email FROM orders o JOIN users u ON u.id = o.user_id ORDER BY o.created_at DESC, o.id DESC')->fetchAll();
$itemStmt = db()->prepare('SELECT product_name, quantity, price, subtotal FROM order_items WHERE order_id = ? ORDER BY id');
$paymentLabels = ['cod' => 'Bayar di tempat (simulasi)', 'bank_transfer' => 'Transfer bank (simulasi)', 'ewallet_demo' => 'E-wallet demo (simulasi)'];
$pageTitle = 'Kelola Pesanan';
require __DIR__ . '/../includes/header.php';
?>
<main class="admin-page"><div class="container"><div class="admin-top"><div><p class="eyebrow">Order management</p><h1>Kelola Pesanan</h1><p>Tinjau pesanan pelanggan dan perbarui status pemrosesan.</p></div></div><nav class="admin-links"><a href="<?= h(url('admin/index.php')) ?>">Ringkasan</a><a href="<?= h(url('admin/products.php')) ?>">Produk</a><a href="<?= h(url('admin/categories.php')) ?>">Kategori</a><a class="active" href="<?= h(url('admin/orders.php')) ?>">Pesanan</a></nav>
<section class="admin-card"><div class="admin-card-head"><h2>Semua pesanan (<?= count($orders) ?>)</h2></div><div class="table-wrap"><table class="admin-table"><thead><tr><th>Pesanan / detail</th><th>Pelanggan</th><th>Penerima & alamat</th><th>Pembayaran</th><th>Total</th><th>Status</th><th>Ubah status</th></tr></thead><tbody>
<?php foreach ($orders as $order): $itemStmt->execute([(int) $order['id']]); $items = $itemStmt->fetchAll(); ?><tr><td class="order-detail-cell"><strong>#IOTX-<?= (int) $order['id'] ?></strong><br><small class="muted"><?= h(date('d M Y H:i', strtotime($order['created_at']))) ?></small><details style="margin-top:8px"><summary>Lihat <?= count($items) ?> item</summary><ul><?php foreach ($items as $item): ?><li><?= h($item['product_name']) ?> × <?= (int) $item['quantity'] ?> — <?= h(rupiah($item['subtotal'])) ?></li><?php endforeach; ?></ul></details></td><td><?= h($order['account_name']) ?><br><small class="muted"><?= h($order['email']) ?></small></td><td class="order-detail-cell"><?= h($order['customer_name']) ?><br><?= h($order['phone']) ?><br><small class="muted"><?= h($order['address']) ?></small></td><td class="order-detail-cell"><?= h($paymentLabels[$order['payment_method']] ?? $order['payment_method']) ?></td><td><strong><?= h(rupiah($order['total_price'])) ?></strong></td><td><span class="status-pill <?= h(status_class($order['status'])) ?>"><?= h(status_label($order['status'])) ?></span></td><td><form method="post" action="<?= h(url('admin/orders.php')) ?>" <?= $order['status'] !== 'cancelled' ? 'data-confirm="Simpan perubahan status pesanan ini?"' : '' ?>><?= csrf_field() ?><input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>"><div class="form-field" style="min-width:160px"><select class="form-control" name="status" aria-label="Status untuk pesanan <?= (int) $order['id'] ?>" <?= $order['status'] === 'cancelled' ? 'disabled' : '' ?>><?php foreach ($validStatuses as $status): ?><option value="<?= h($status) ?>" <?= $order['status'] === $status ? 'selected' : '' ?>><?= h(status_label($status)) ?></option><?php endforeach; ?></select></div><button class="button button-primary button-small" type="submit" <?= $order['status'] === 'cancelled' ? 'disabled' : '' ?>>Simpan</button></form></td></tr><?php endforeach; ?>
<?php if (!$orders): ?><tr><td colspan="7">Belum ada pesanan.</td></tr><?php endif; ?></tbody></table></div><p class="muted" style="font-size:.82rem;margin-top:15px">Saat pesanan dibatalkan, stok produk yang terkait akan dikembalikan satu kali. Pesanan yang sudah dibatalkan tidak dapat diaktifkan kembali melalui dashboard ini.</p></section></div></main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
