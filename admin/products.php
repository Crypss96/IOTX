<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    $id = filter_var($_POST['product_id'] ?? '', FILTER_VALIDATE_INT);
    if ($action === 'delete' && $id !== false && $id > 0) {
        $stmt = db()->prepare('DELETE FROM products WHERE id = ?');
        $stmt->execute([$id]);
        flash('success', $stmt->rowCount() ? 'Produk berhasil dihapus.' : 'Produk tidak ditemukan.');
    } else {
        flash('error', 'Aksi produk tidak valid.');
    }
    redirect('admin/products.php');
}
$products = db()->query('SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id ORDER BY p.created_at DESC')->fetchAll();
$pageTitle = 'Kelola Produk';
require __DIR__ . '/../includes/header.php';
?>
<main class="admin-page"><div class="container"><div class="admin-top"><div><p class="eyebrow">Catalog management</p><h1>Kelola Produk</h1><p>Tambah, edit, atur stok, dan hapus produk katalog.</p></div><a class="button button-primary" href="<?= h(url('admin/product-add.php')) ?>">＋ Tambah Produk</a></div><nav class="admin-links"><a href="<?= h(url('admin/index.php')) ?>">Ringkasan</a><a class="active" href="<?= h(url('admin/products.php')) ?>">Produk</a><a href="<?= h(url('admin/categories.php')) ?>">Kategori</a><a href="<?= h(url('admin/orders.php')) ?>">Pesanan</a></nav>
<section class="admin-card"><div class="admin-card-head"><h2>Semua produk <span class="muted">(<?= count($products) ?>)</span></h2></div><div class="table-wrap"><table class="admin-table"><thead><tr><th>Produk</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Unggulan</th><th>Aksi</th></tr></thead><tbody><?php foreach ($products as $product): ?><tr><td><div class="admin-product-cell"><img src="<?= h(product_image_url($product['image'])) ?>" alt="" data-fallback="<?= h(product_image_url('placeholder.svg')) ?>"><span><strong><?= h($product['name']) ?></strong><br><small class="muted">ID <?= (int) $product['id'] ?> · <?= h($product['slug']) ?></small></span></div></td><td><?= h($product['category_name'] ?? 'Tanpa kategori') ?></td><td><?= h(rupiah($product['price'])) ?></td><td><?= (int) $product['stock'] ?></td><td><?= (int) $product['is_featured'] === 1 ? 'Ya' : 'Tidak' ?></td><td><div class="table-actions"><a class="button button-soft button-small" href="<?= h(url('admin/product-edit.php?id=' . (int) $product['id'])) ?>">Edit</a><form class="inline-delete" method="post" action="<?= h(url('admin/products.php')) ?>" data-confirm="Hapus produk ini? Riwayat item pesanan akan tetap menyimpan nama produk."><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>"><button class="button button-danger button-small" type="submit">Hapus</button></form></div></td></tr><?php endforeach; ?><?php if (!$products): ?><tr><td colspan="6">Belum ada produk.</td></tr><?php endif; ?></tbody></table></div></section></div></main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
