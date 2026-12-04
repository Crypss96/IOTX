<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

$q = trim((string) ($_GET['q'] ?? ''));
$categoryId = filter_var($_GET['category'] ?? '', FILTER_VALIDATE_INT);
$categoryId = ($categoryId !== false && $categoryId > 0) ? $categoryId : null;
$sort = (string) ($_GET['sort'] ?? 'newest');
$orderBy = match ($sort) {
    'price_asc' => 'p.price ASC, p.name ASC',
    'price_desc' => 'p.price DESC, p.name ASC',
    'name' => 'p.name ASC',
    default => 'p.created_at DESC, p.id DESC',
};
$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(p.name LIKE ? OR p.description LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
if ($categoryId !== null) {
    $where[] = 'p.category_id = ?';
    $params[] = $categoryId;
}
$sql = 'SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY ' . $orderBy;
$stmt = db()->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();
$categories = get_categories();
$pageTitle = 'Katalog Produk';
require __DIR__ . '/includes/header.php';
?>
<section class="page-intro"><div class="container"><p class="eyebrow">Discover your next upgrade</p><h1>Katalog produk</h1><p>Temukan perangkat teknologi untuk belajar, kerja, hiburan, dan setup harianmu.</p></div></section>
<div class="container catalog-layout">
    <aside class="filter-panel" id="kategori"><h2>Filter produk</h2>
        <form method="get" action="<?= h(url('products.php')) ?>">
            <div class="form-field"><label for="q">Cari produk</label><input class="form-control" id="q" name="q" type="search" maxlength="100" placeholder="Nama produk..." value="<?= h($q) ?>"></div>
            <div class="form-field"><label for="category">Kategori</label><select class="form-control" id="category" name="category"><option value="">Semua kategori</option><?php foreach ($categories as $category): ?><option value="<?= (int) $category['id'] ?>" <?= $categoryId === (int) $category['id'] ? 'selected' : '' ?>><?= h($category['name']) ?></option><?php endforeach; ?></select></div>
            <div class="form-field"><label for="sort">Urutkan</label><select class="form-control" id="sort" name="sort"><option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Terbaru</option><option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Harga terendah</option><option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Harga tertinggi</option><option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Nama A–Z</option></select></div>
            <button class="button button-primary" type="submit">Terapkan filter</button><a class="button button-soft" style="width:100%;margin-top:8px" href="<?= h(url('products.php')) ?>">Reset</a>
        </form>
    </aside>
    <section aria-label="Hasil produk">
        <div class="catalog-toolbar"><p>Menampilkan <strong><?= count($products) ?></strong> produk<?= $q !== '' ? ' untuk “' . h($q) . '”' : '' ?>.</p><span class="muted" style="font-size:.82rem">Harga dalam Rupiah</span></div>
        <div class="product-grid">
            <?php foreach ($products as $product): ?>
                <article class="product-card"><a class="product-image" href="<?= h(url('product-detail.php?id=' . (int) $product['id'])) ?>"><img src="<?= h(product_image_url($product['image'])) ?>" alt="<?= h($product['name']) ?>" loading="lazy" data-fallback="<?= h(product_image_url('placeholder.svg')) ?>"></a><div class="product-body"><p class="product-category"><?= h($product['category_name'] ?? 'Tanpa kategori') ?></p><h2 class="product-name"><a href="<?= h(url('product-detail.php?id=' . (int) $product['id'])) ?>"><?= h($product['name']) ?></a></h2><p class="product-price"><?= h(rupiah($product['price'])) ?></p><p class="stock-note <?= (int) $product['stock'] < 1 ? 'out' : '' ?>"><?= (int) $product['stock'] > 0 ? 'Stok tersedia · ' . (int) $product['stock'] : 'Stok habis' ?></p><div class="product-actions"><a class="button button-soft" href="<?= h(url('product-detail.php?id=' . (int) $product['id'])) ?>">Lihat Detail</a><form method="post" action="<?= h(url('cart.php')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="add"><input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>"><input type="hidden" name="quantity" value="1"><button class="button button-primary button-icon" type="submit" aria-label="Tambah <?= h($product['name']) ?> ke keranjang" <?= (int) $product['stock'] < 1 ? 'disabled' : '' ?>>＋</button></form></div></div></article>
            <?php endforeach; ?>
            <?php if (!$products): ?><div class="product-empty"><strong>Produk tidak ditemukan.</strong><p>Coba ubah kata kunci atau filter kategori yang dipilih.</p><a class="button button-soft" href="<?= h(url('products.php')) ?>">Tampilkan semua produk</a></div><?php endif; ?>
        </div>
    </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
