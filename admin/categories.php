<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    if ($action === 'add' || $action === 'update') {
        $id = filter_var($_POST['category_id'] ?? '', FILTER_VALIDATE_INT);
        $name = trim(is_string($_POST['name'] ?? null) ? $_POST['name'] : '');
        $description = trim(is_string($_POST['description'] ?? null) ? $_POST['description'] : '');
        if ($name === '' || text_length($name) > 100) {
            flash('error', 'Nama kategori wajib diisi (maksimal 100 karakter).');
        } elseif (text_length($description) > 255) {
            flash('error', 'Deskripsi kategori maksimal 255 karakter.');
        } else {
            try {
                if ($action === 'add') {
                    $stmt = db()->prepare('INSERT INTO categories (name, description) VALUES (?, ?)');
                    $stmt->execute([$name, $description]);
                    flash('success', 'Kategori berhasil ditambahkan.');
                } elseif ($id !== false && $id > 0) {
                    $stmt = db()->prepare('UPDATE categories SET name = ?, description = ? WHERE id = ?');
                    $stmt->execute([$name, $description, $id]);
                    flash('success', 'Kategori berhasil diperbarui.');
                } else {
                    flash('error', 'ID kategori tidak valid.');
                }
            } catch (PDOException $e) {
                flash('error', $e->getCode() === '23000' ? 'Nama kategori sudah digunakan.' : 'Kategori belum berhasil disimpan.');
            }
        }
    } elseif ($action === 'delete') {
        $id = filter_var($_POST['category_id'] ?? '', FILTER_VALIDATE_INT);
        if ($id !== false && $id > 0) {
            $stmt = db()->prepare('DELETE FROM categories WHERE id = ?');
            $stmt->execute([$id]);
            flash('success', 'Kategori dihapus. Produk pada kategori ini tetap ada tanpa kategori.');
        } else {
            flash('error', 'ID kategori tidak valid.');
        }
    } else {
        flash('error', 'Aksi kategori tidak dikenali.');
    }
    redirect('admin/categories.php');
}
$categories = db()->query('SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS product_count FROM categories c ORDER BY c.name')->fetchAll();
$pageTitle = 'Kelola Kategori';
require __DIR__ . '/../includes/header.php';
?>
<main class="admin-page"><div class="container"><div class="admin-top"><div><p class="eyebrow">Catalog organization</p><h1>Kelola Kategori</h1><p>Kategori aktual yang digunakan untuk filter produk toko.</p></div><a class="button button-soft" href="<?= h(url('admin/products.php')) ?>">Lihat Produk</a></div><nav class="admin-links"><a href="<?= h(url('admin/index.php')) ?>">Ringkasan</a><a href="<?= h(url('admin/products.php')) ?>">Produk</a><a class="active" href="<?= h(url('admin/categories.php')) ?>">Kategori</a><a href="<?= h(url('admin/orders.php')) ?>">Pesanan</a></nav>
<section class="admin-card admin-form-layout"><h2 style="margin:0 0 18px">Tambah kategori</h2><form method="post" action="<?= h(url('admin/categories.php')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="add"><div class="field-grid"><div class="form-field"><label for="name">Nama kategori</label><input class="form-control" id="name" name="name" maxlength="100" required></div><div class="form-field"><label for="description">Deskripsi</label><input class="form-control" id="description" name="description" maxlength="255"></div></div><button class="button button-primary" type="submit">Tambah Kategori</button></form></section>
<section class="admin-card"><div class="admin-card-head"><h2>Daftar kategori (<?= count($categories) ?>)</h2></div><?php foreach ($categories as $category): ?><div style="padding:17px 0;border-top:1px solid var(--line)"><form method="post" action="<?= h(url('admin/categories.php')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="update"><input type="hidden" name="category_id" value="<?= (int) $category['id'] ?>"><div class="category-edit-grid"><div class="form-field"><label for="name-<?= (int) $category['id'] ?>">Nama kategori</label><input class="form-control" id="name-<?= (int) $category['id'] ?>" name="name" maxlength="100" required value="<?= h($category['name']) ?>"></div><div class="form-field"><label for="desc-<?= (int) $category['id'] ?>">Deskripsi</label><input class="form-control" id="desc-<?= (int) $category['id'] ?>" name="description" maxlength="255" value="<?= h($category['description']) ?>"><small class="muted"><?= (int) $category['product_count'] ?> produk</small></div><div style="display:flex;gap:8px;align-items:end;flex-wrap:wrap"><button class="button button-soft button-small" type="submit">Simpan</button></div></div></form><form method="post" action="<?= h(url('admin/categories.php')) ?>" data-confirm="Hapus kategori ini? Produk akan tetap ada, tetapi tidak memiliki kategori." style="margin-top:4px"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="category_id" value="<?= (int) $category['id'] ?>"><button class="button button-danger button-small" type="submit">Hapus Kategori</button></form></div><?php endforeach; ?><?php if (!$categories): ?><p class="muted">Belum ada kategori.</p><?php endif; ?></section></div></main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
