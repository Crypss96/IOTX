<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    http_response_code(404);
    $product = null;
} else {
    $stmt = db()->prepare('SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE p.id = ? LIMIT 1');
    $stmt->execute([$id]);
    $product = $stmt->fetch() ?: null;
}
if (!$product) {
    http_response_code(404);
    $pageTitle = 'Produk tidak ditemukan';
    require __DIR__ . '/includes/header.php';
    echo '<main class="container content-section"><div class="empty-panel"><h2>Produk tidak ditemukan</h2><p>Produk mungkin telah dihapus atau alamatnya tidak tepat.</p><a class="button button-primary" href="' . h(url('products.php')) . '">Kembali ke katalog</a></div></main>';
    require __DIR__ . '/includes/footer.php';
    exit;
}
$pageTitle = (string) $product['name'];
require __DIR__ . '/includes/header.php';
?>
<main class="container content-section">
    <nav class="breadcrumb" aria-label="Breadcrumb"><a href="<?= h(url('index.php')) ?>">Home</a><span>›</span><a href="<?= h(url('products.php')) ?>">Produk</a><span>›</span><span><?= h($product['name']) ?></span></nav>
    <div class="detail-layout">
        <div class="detail-image"><img src="<?= h(product_image_url($product['image'])) ?>" alt="<?= h($product['name']) ?>" data-fallback="<?= h(product_image_url('placeholder.svg')) ?>"></div>
        <div class="detail-info"><p class="eyebrow"><?= h($product['category_name'] ?? 'Produk IOTX') ?></p><h1><?= h($product['name']) ?></h1><p class="detail-price"><?= h(rupiah($product['price'])) ?></p><p class="detail-description"><?= h($product['description']) ?></p>
            <div class="detail-meta"><div class="meta-row"><span>Kategori</span><strong><?= h($product['category_name'] ?? 'Tanpa kategori') ?></strong></div><div class="meta-row"><span>Ketersediaan</span><strong class="<?= (int) $product['stock'] < 1 ? 'out' : '' ?>"><?= (int) $product['stock'] > 0 ? 'Tersedia' : 'Stok habis' ?></strong></div><div class="meta-row"><span>Stok</span><strong><?= (int) $product['stock'] ?> unit</strong></div></div>
            <?php if ((int) $product['stock'] > 0): ?><form class="inline-form" method="post" action="<?= h(url('cart.php')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="add"><input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>"><label for="quantity" class="muted">Jumlah</label><input class="quantity-input" id="quantity" name="quantity" type="number" min="1" max="<?= min(99, (int) $product['stock']) ?>" value="1" required><button class="button button-primary" type="submit">Tambah ke Keranjang <span aria-hidden="true">＋</span></button></form><?php else: ?><p class="alert alert-error" style="margin-top:20px">Produk sedang habis.</p><?php endif; ?>
            <div class="detail-actions"><a class="button button-soft" href="<?= h(url('products.php')) ?>">← Kembali ke katalog</a><a class="button button-soft" href="<?= h(url('cart.php')) ?>">Lihat keranjang</a></div>
        </div>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
