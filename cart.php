<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    if ($action === 'add') {
        $id = filter_var($_POST['product_id'] ?? '', FILTER_VALIDATE_INT);
        $quantity = filter_var($_POST['quantity'] ?? 1, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1 || $quantity === false || $quantity < 1 || $quantity > 99) {
            flash('error', 'Produk atau jumlah tidak valid.');
            redirect('products.php');
        }
        $stmt = db()->prepare('SELECT id, name, stock FROM products WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $product = $stmt->fetch();
        if (!$product) {
            flash('error', 'Produk tidak ditemukan.');
            redirect('products.php');
        }
        $current = (int) ($_SESSION['cart'][$id] ?? 0);
        if ((int) $product['stock'] < 1) {
            flash('error', 'Stok produk sedang habis.');
            redirect('product-detail.php?id=' . $id);
        }
        $newQuantity = min($current + $quantity, 99, (int) $product['stock']);
        $_SESSION['cart'][$id] = $newQuantity;
        flash('success', 'Produk ditambahkan ke keranjang.');
        redirect('cart.php');
    }

    if ($action === 'update') {
        $quantities = $_POST['quantity'] ?? [];
        if (is_array($quantities)) {
            foreach ($quantities as $rawId => $rawQty) {
                $id = filter_var($rawId, FILTER_VALIDATE_INT);
                $qty = filter_var($rawQty, FILTER_VALIDATE_INT);
                if ($id === false || $id < 1) {
                    continue;
                }
                if ($qty === false || $qty < 1) {
                    unset($_SESSION['cart'][$id]);
                    continue;
                }
                $stmt = db()->prepare('SELECT stock FROM products WHERE id = ?');
                $stmt->execute([$id]);
                $stock = $stmt->fetchColumn();
                if ($stock === false || (int) $stock < 1) {
                    unset($_SESSION['cart'][$id]);
                } else {
                    $_SESSION['cart'][$id] = min(99, $qty, (int) $stock);
                }
            }
        }
        flash('success', 'Jumlah barang pada keranjang diperbarui.');
        redirect('cart.php');
    }

    if ($action === 'remove') {
        $id = filter_var($_POST['product_id'] ?? '', FILTER_VALIDATE_INT);
        if ($id !== false && $id > 0) {
            unset($_SESSION['cart'][$id]);
        }
        flash('success', 'Produk dihapus dari keranjang.');
        redirect('cart.php');
    }

    if ($action === 'clear') {
        $_SESSION['cart'] = [];
        flash('success', 'Keranjang dikosongkan.');
        redirect('cart.php');
    }
}

$items = get_cart_items();
$total = cart_total($items);
$pageTitle = 'Keranjang Belanja';
require __DIR__ . '/includes/header.php';
?>
<section class="page-intro"><div class="container"><p class="eyebrow">Your selections</p><h1>Keranjang belanja</h1><p>Periksa kembali pilihan produk sebelum melanjutkan checkout.</p></div></section>
<main class="container content-section">
    <?php if (!$items): ?><div class="empty-panel"><h2>Keranjang masih kosong</h2><p>Produk yang kamu tambahkan akan muncul di sini.</p><a class="button button-primary" href="<?= h(url('products.php')) ?>">Mulai Belanja</a></div><?php else: ?>
        <div class="content-card"><form method="post" action="<?= h(url('cart.php')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="update"><div class="cart-table-scroll"><table class="cart-table"><thead><tr><th>Produk</th><th>Harga</th><th>Jumlah</th><th>Subtotal</th><th>Aksi</th></tr></thead><tbody>
            <?php foreach ($items as $item): ?><tr><td><div class="cart-product"><img src="<?= h(product_image_url($item['image'])) ?>" alt="<?= h($item['name']) ?>" data-fallback="<?= h(product_image_url('placeholder.svg')) ?>"><div><strong><?= h($item['name']) ?></strong><small><?= h($item['category_name'] ?? 'Produk') ?></small></div></div></td><td><?= h(rupiah($item['price'])) ?></td><td><input class="cart-qty" type="number" name="quantity[<?= (int) $item['id'] ?>]" value="<?= (int) $item['quantity'] ?>" min="1" max="<?= max(1, min(99, (int) $item['stock'])) ?>" aria-label="Jumlah <?= h($item['name']) ?>"></td><td><strong><?= h(rupiah($item['subtotal'])) ?></strong></td><td><button class="button button-danger button-small" type="submit" form="remove-<?= (int) $item['id'] ?>">Hapus</button></td></tr><?php endforeach; ?>
        </tbody></table></div><div class="form-actions"><button class="button button-soft" type="submit">Perbarui Jumlah</button></div></form>
        <?php foreach ($items as $item): ?><form id="remove-<?= (int) $item['id'] ?>" method="post" action="<?= h(url('cart.php')) ?>" hidden><?= csrf_field() ?><input type="hidden" name="action" value="remove"><input type="hidden" name="product_id" value="<?= (int) $item['id'] ?>"></form><?php endforeach; ?>
        <div class="cart-bottom"><div><form method="post" action="<?= h(url('cart.php')) ?>" data-confirm="Kosongkan seluruh keranjang?"><?= csrf_field() ?><input type="hidden" name="action" value="clear"><button class="button button-soft" type="submit">Kosongkan Keranjang</button></form><p class="muted" style="font-size:.83rem;margin-top:12px">Stok akan diperiksa ulang pada saat checkout. Total belum termasuk biaya pengiriman.</p></div><aside class="cart-summary"><h2>Ringkasan belanja</h2><div class="summary-line"><span>Jumlah barang</span><strong><?= cart_count() ?> item</strong></div><div class="summary-line"><span>Subtotal</span><strong><?= h(rupiah($total)) ?></strong></div><div class="summary-line"><span>Pengiriman</span><strong>Disimulasikan</strong></div><div class="summary-line summary-total"><span>Total</span><strong><?= h(rupiah($total)) ?></strong></div><a class="button button-primary" href="<?= h(url('checkout.php')) ?>">Lanjut Checkout →</a></aside></div></div>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
