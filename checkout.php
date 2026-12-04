<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
require_login();

$items = get_cart_items();
if (!$items) {
    flash('error', 'Keranjang kamu kosong. Tambahkan produk sebelum checkout.');
    redirect('cart.php');
}
$user = current_user();
$old = ['customer_name' => (string) ($user['name'] ?? ''), 'phone' => '', 'address' => '', 'payment_method' => 'bank_transfer'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $old = [
        'customer_name' => trim(is_string($_POST['customer_name'] ?? null) ? $_POST['customer_name'] : ''),
        'phone' => trim(is_string($_POST['phone'] ?? null) ? $_POST['phone'] : ''),
        'address' => trim(is_string($_POST['address'] ?? null) ? $_POST['address'] : ''),
        'payment_method' => is_string($_POST['payment_method'] ?? null) ? $_POST['payment_method'] : '',
    ];
    if ($old['customer_name'] === '' || text_length($old['customer_name']) > 120) {
        $errors[] = 'Nama penerima wajib diisi (maksimal 120 karakter).';
    }
    if (!preg_match('/^[0-9+().\-\s]{8,30}$/', $old['phone'])) {
        $errors[] = 'Masukkan nomor telepon yang valid.';
    }
    if ($old['address'] === '' || text_length($old['address']) > 2000) {
        $errors[] = 'Alamat wajib diisi dan maksimal 2.000 karakter.';
    }
    $allowedPayments = ['cod', 'bank_transfer', 'ewallet_demo'];
    if (!in_array($old['payment_method'], $allowedPayments, true)) {
        $errors[] = 'Pilih metode pembayaran yang tersedia.';
    }

    if (!$errors) {
        $cart = $_SESSION['cart'] ?? [];
        $quantities = [];
        if (is_array($cart)) {
            foreach ($cart as $rawId => $rawQty) {
                $id = filter_var($rawId, FILTER_VALIDATE_INT);
                $qty = filter_var($rawQty, FILTER_VALIDATE_INT);
                if ($id !== false && $id > 0 && $qty !== false && $qty > 0) {
                    $quantities[(int) $id] = min(99, (int) $qty);
                }
            }
        }
        if (!$quantities) {
            $errors[] = 'Keranjang kosong atau isinya tidak valid.';
        } else {
            ksort($quantities);
            $pdo = db();
            try {
                $pdo->beginTransaction();
                $lockedProducts = [];
                $lockStmt = $pdo->prepare('SELECT id, name, price, stock FROM products WHERE id = ? FOR UPDATE');
                foreach ($quantities as $id => $qty) {
                    $lockStmt->execute([$id]);
                    $product = $lockStmt->fetch();
                    if (!$product) {
                        throw new RuntimeException('Salah satu produk di keranjang tidak lagi tersedia.');
                    }
                    if ((int) $product['stock'] < $qty) {
                        throw new RuntimeException('Stok ' . $product['name'] . ' tidak mencukupi. Silakan perbarui jumlah di keranjang.');
                    }
                    $product['quantity'] = $qty;
                    $product['subtotal'] = round((float) $product['price'] * $qty, 2);
                    $lockedProducts[] = $product;
                }
                $total = array_reduce($lockedProducts, static fn (float $sum, array $item): float => $sum + (float) $item['subtotal'], 0.0);
                $userId = (int) ($user['id'] ?? 0);
                $orderStmt = $pdo->prepare('INSERT INTO orders (user_id, customer_name, phone, address, total_price, payment_method, status) VALUES (?, ?, ?, ?, ?, ?, \'pending\')');
                $orderStmt->execute([$userId, $old['customer_name'], $old['phone'], $old['address'], $total, $old['payment_method']]);
                $orderId = (int) $pdo->lastInsertId();
                $itemStmt = $pdo->prepare('INSERT INTO order_items (order_id, product_id, product_name, price, quantity, subtotal) VALUES (?, ?, ?, ?, ?, ?)');
                $stockStmt = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?');
                foreach ($lockedProducts as $product) {
                    $itemStmt->execute([$orderId, (int) $product['id'], $product['name'], $product['price'], (int) $product['quantity'], $product['subtotal']]);
                    $stockStmt->execute([(int) $product['quantity'], (int) $product['id'], (int) $product['quantity']]);
                    if ($stockStmt->rowCount() !== 1) {
                        throw new RuntimeException('Stok berubah saat checkout. Silakan coba lagi.');
                    }
                }
                $pdo->commit();
                $_SESSION['cart'] = [];
                redirect('order-success.php?id=' . $orderId);
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $errors[] = $e instanceof RuntimeException ? $e->getMessage() : 'Pesanan belum dapat diproses. Periksa koneksi database dan coba lagi.';
            }
        }
    }
}

$items = get_cart_items();
$total = cart_total($items);
$pageTitle = 'Checkout';
require __DIR__ . '/includes/header.php';
?>
<section class="page-intro"><div class="container"><p class="eyebrow">Almost there</p><h1>Checkout</h1><p>Isi detail penerima dan pilih metode pembayaran simulasi.</p></div></section>
<main class="container content-section"><div class="checkout-layout">
    <section class="content-card"><h2>Informasi penerima</h2>
        <?php if ($errors): ?><div class="alert alert-error" role="alert"><ul style="margin:0;padding-left:20px"><?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
        <form method="post" action="<?= h(url('checkout.php')) ?>"><?= csrf_field() ?>
            <div class="field-grid">
                <div class="form-field field-span"><label for="customer_name">Nama penerima</label><input class="form-control" id="customer_name" name="customer_name" type="text" maxlength="120" autocomplete="name" required value="<?= h($old['customer_name']) ?>"></div>
                <div class="form-field field-span"><label for="phone">Nomor telepon</label><input class="form-control" id="phone" name="phone" type="tel" maxlength="30" autocomplete="tel" required value="<?= h($old['phone']) ?>" placeholder="08xxxxxxxxxx"></div>
                <div class="form-field field-span"><label for="address">Alamat lengkap</label><textarea class="form-control" id="address" name="address" rows="4" maxlength="2000" autocomplete="street-address" required><?= h($old['address']) ?></textarea></div>
                <div class="form-field field-span"><label for="payment_method">Metode pembayaran</label><select class="form-control" id="payment_method" name="payment_method" required><option value="bank_transfer" <?= $old['payment_method'] === 'bank_transfer' ? 'selected' : '' ?>>Transfer bank (simulasi)</option><option value="cod" <?= $old['payment_method'] === 'cod' ? 'selected' : '' ?>>Bayar di tempat (simulasi)</option><option value="ewallet_demo" <?= $old['payment_method'] === 'ewallet_demo' ? 'selected' : '' ?>>E-wallet demo (simulasi)</option></select><small class="muted">Tidak ada pembayaran sungguhan atau payment gateway.</small></div>
            </div>
            <button class="button button-primary" type="submit">Buat Pesanan</button>
        </form>
    </section>
    <aside class="content-card"><h2>Ringkasan pesanan</h2><?php foreach ($items as $item): ?><div class="order-summary-item"><span><?= h($item['name']) ?><small><?= (int) $item['quantity'] ?> × <?= h(rupiah($item['price'])) ?></small></span><strong><?= h(rupiah($item['subtotal'])) ?></strong></div><?php endforeach; ?><div class="summary-line"><span>Subtotal</span><strong><?= h(rupiah($total)) ?></strong></div><div class="summary-line"><span>Pengiriman</span><strong>Rp 0 (demo)</strong></div><div class="summary-line summary-total"><span>Total</span><strong><?= h(rupiah($total)) ?></strong></div><p class="muted" style="font-size:.8rem">Harga dan ketersediaan diambil ulang dari database server saat pesanan dibuat.</p></aside>
</div></main>
<?php require __DIR__ . '/includes/footer.php'; ?>
