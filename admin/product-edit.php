<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$id = filter_var($_GET['id'] ?? $_POST['product_id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false || $id < 1) redirect('admin/products.php');
$load = db()->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
$load->execute([$id]);
$product = $load->fetch();
if (!$product) { flash('error', 'Produk tidak ditemukan.'); redirect('admin/products.php'); }
$categories = get_categories();
$allowedImages = array_diff_key(PRODUCT_IMAGES, ['placeholder.svg' => true]);
$old = ['name' => $product['name'], 'category_id' => (string) ($product['category_id'] ?? ''), 'description' => $product['description'], 'price' => (string) $product['price'], 'stock' => (string) $product['stock'], 'image' => $product['image'], 'is_featured' => (string) $product['is_featured']];
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach (['name', 'category_id', 'description', 'price', 'stock', 'image'] as $key) $old[$key] = trim(is_string($_POST[$key] ?? null) ? $_POST[$key] : '');
    $old['is_featured'] = isset($_POST['is_featured']) ? '1' : '0';
    $categoryId = $old['category_id'] === '' ? null : filter_var($old['category_id'], FILTER_VALIDATE_INT);
    $price = filter_var($old['price'], FILTER_VALIDATE_FLOAT);
    $stock = filter_var($old['stock'], FILTER_VALIDATE_INT);
    if ($old['name'] === '' || text_length($old['name']) > 160) $errors[] = 'Nama produk wajib diisi (maksimal 160 karakter).';
    if ($old['description'] === '' || text_length($old['description']) > 10000) $errors[] = 'Deskripsi wajib diisi (maksimal 10.000 karakter).';
    if ($categoryId === false || ($categoryId !== null && $categoryId < 1)) $errors[] = 'Kategori tidak valid.';
    if ($categoryId !== null && $categoryId !== false) { $check = db()->prepare('SELECT id FROM categories WHERE id = ?'); $check->execute([$categoryId]); if (!$check->fetch()) $errors[] = 'Kategori tidak ditemukan.'; }
    if ($price === false || $price <= 0 || $price > 9999999999.99) $errors[] = 'Harga harus lebih besar dari 0.';
    if ($stock === false || $stock < 0 || $stock > 1000000) $errors[] = 'Stok harus berupa bilangan bulat dari 0 sampai 1.000.000.';
    if (!isset($allowedImages[$old['image']])) $errors[] = 'Gambar produk tidak dikenali.';
    if (!$errors) {
        try {
            $stmt = db()->prepare('UPDATE products SET category_id = ?, name = ?, slug = ?, description = ?, price = ?, stock = ?, image = ?, is_featured = ? WHERE id = ?');
            $stmt->execute([$categoryId, $old['name'], unique_product_slug($old['name'], (int) $id), $old['description'], $price, $stock, $old['image'], (int) $old['is_featured'], (int) $id]);
            flash('success', 'Produk berhasil diperbarui.');
            redirect('admin/products.php');
        } catch (PDOException $e) {
            $errors[] = 'Produk belum berhasil diperbarui. Periksa data dan koneksi database.';
        }
    }
}
$pageTitle = 'Edit Produk';
require __DIR__ . '/../includes/header.php';
?>
<main class="admin-page"><div class="container"><div class="admin-top"><div><p class="eyebrow">Catalog management</p><h1>Edit Produk</h1><p>Perbarui harga, stok, dan detail katalog.</p></div><a class="button button-soft" href="<?= h(url('admin/products.php')) ?>">← Kembali</a></div><nav class="admin-links"><a href="<?= h(url('admin/index.php')) ?>">Ringkasan</a><a class="active" href="<?= h(url('admin/products.php')) ?>">Produk</a><a href="<?= h(url('admin/categories.php')) ?>">Kategori</a><a href="<?= h(url('admin/orders.php')) ?>">Pesanan</a></nav>
<section class="admin-card admin-form-layout"><h2 style="margin:0 0 20px">Edit <?= h($product['name']) ?></h2><?php if ($errors): ?><div class="alert alert-error"><ul style="margin:0;padding-left:20px"><?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?><form method="post" action="<?= h(url('admin/product-edit.php?id=' . (int) $id)) ?>"><?= csrf_field() ?><input type="hidden" name="product_id" value="<?= (int) $id ?>"><div class="field-grid"><div class="form-field field-span"><label for="name">Nama produk</label><input class="form-control" id="name" name="name" maxlength="160" required value="<?= h($old['name']) ?>"></div><div class="form-field"><label for="category_id">Kategori</label><select class="form-control" id="category_id" name="category_id"><option value="">Tanpa kategori</option><?php foreach ($categories as $category): ?><option value="<?= (int) $category['id'] ?>" <?= $old['category_id'] === (string) $category['id'] ? 'selected' : '' ?>><?= h($category['name']) ?></option><?php endforeach; ?></select></div><div class="form-field"><label for="image">Ilustrasi produk</label><select class="form-control" id="image" name="image"><?php foreach ($allowedImages as $key => $label): ?><option value="<?= h($key) ?>" <?= $old['image'] === $key ? 'selected' : '' ?>><?= h($label) ?></option><?php endforeach; ?></select></div><div class="form-field"><label for="price">Harga (Rupiah)</label><input class="form-control" id="price" name="price" type="number" min="1" step="0.01" required value="<?= h($old['price']) ?>"></div><div class="form-field"><label for="stock">Stok</label><input class="form-control" id="stock" name="stock" type="number" min="0" max="1000000" step="1" required value="<?= h($old['stock']) ?>"></div><div class="form-field field-span"><label for="description">Deskripsi</label><textarea class="form-control" id="description" name="description" maxlength="10000" rows="5" required><?= h($old['description']) ?></textarea></div><div class="form-field field-span"><label><input type="checkbox" name="is_featured" value="1" <?= $old['is_featured'] === '1' ? 'checked' : '' ?>> Tampilkan sebagai produk pilihan di homepage</label></div></div><div class="admin-form-actions"><button class="button button-primary" type="submit">Simpan Perubahan</button><a class="button button-soft" href="<?= h(url('admin/products.php')) ?>">Batal</a></div></form></section></div></main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
