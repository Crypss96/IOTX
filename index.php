<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

$categories = get_categories();
$featured = db()->query('SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE p.is_featured = 1 ORDER BY p.created_at DESC LIMIT 4')->fetchAll();
$newProducts = db()->query('SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id ORDER BY p.created_at DESC LIMIT 4')->fetchAll();
$pageTitle = 'Technology, Upgraded.';
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <div class="container hero-grid">
        <div>
            <p class="eyebrow">Your tech, reimagined</p>
            <h1>Better tech.<br><span>Better everyday.</span></h1>
            <p class="hero-copy">Temukan perangkat dan aksesoris teknologi pilihan untuk meningkatkan cara kamu bekerja, belajar, dan menikmati setiap momen.</p>
            <div class="hero-actions"><a class="button button-primary" href="<?= h(url('products.php')) ?>">Belanja Sekarang <span aria-hidden="true">↗</span></a><a class="button button-outline" href="#kategori">Jelajahi Kategori</a></div>
        </div>
        <div class="hero-art" aria-label="Produk teknologi pilihan">
            <div class="hero-product"><img src="<?= h(product_image_url('smartphone.svg')) ?>" alt="Ilustrasi smartphone Nova X Pro" data-fallback="<?= h(product_image_url('placeholder.svg')) ?>"></div>
            <div class="hero-chip chip-top"><strong>Tech made simple</strong>Teknologi untuk semua</div>
            <div class="hero-chip chip-bottom"><strong>12+ pilihan</strong>Perangkat pilihan demo</div>
        </div>
    </div>
</section>
<section class="section" id="kategori">
    <div class="container">
        <div class="section-head"><div><p class="eyebrow">Find your gear</p><h2>Belanja berdasarkan kategori</h2><p>Pilih kategori yang sesuai dengan kebutuhan setup-mu.</p></div><a class="text-link" href="<?= h(url('products.php')) ?>">Semua produk <span aria-hidden="true">→</span></a></div>
        <div class="category-grid">
            <?php $icons = ['Smartphone' => '▣', 'Laptop & Komputer' => '▤', 'Audio' => '♫', 'Wearable' => '◷', 'Aksesoris' => '⌘', 'Jaringan' => '⌁']; ?>
            <?php foreach ($categories as $category): ?>
                <a class="category-card" href="<?= h(url('products.php?category=' . (int) $category['id'])) ?>"><span class="category-icon" aria-hidden="true"><?= h($icons[$category['name']] ?? '◇') ?></span><strong><?= h($category['name']) ?></strong><small>Lihat koleksi <span aria-hidden="true">↗</span></small></a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<section class="section section-soft">
    <div class="container">
        <div class="section-head"><div><p class="eyebrow">Curated for you</p><h2>Produk pilihan</h2><p>Gear favorit untuk upgrade aktivitas sehari-hari.</p></div><a class="text-link" href="<?= h(url('products.php')) ?>">Lihat katalog <span aria-hidden="true">→</span></a></div>
        <div class="product-grid">
            <?php foreach ($featured as $product): ?>
                <article class="product-card">
                    <a class="product-image" href="<?= h(url('product-detail.php?id=' . (int) $product['id'])) ?>"><span class="product-tag">Pilihan</span><img src="<?= h(product_image_url($product['image'])) ?>" alt="<?= h($product['name']) ?>" loading="lazy" data-fallback="<?= h(product_image_url('placeholder.svg')) ?>"></a>
                    <div class="product-body"><p class="product-category"><?= h($product['category_name'] ?? 'Produk') ?></p><h3 class="product-name"><a href="<?= h(url('product-detail.php?id=' . (int) $product['id'])) ?>"><?= h($product['name']) ?></a></h3><p class="product-price"><?= h(rupiah($product['price'])) ?></p><p class="stock-note <?= (int) $product['stock'] < 1 ? 'out' : '' ?>"><?= (int) $product['stock'] > 0 ? 'Stok tersedia · ' . (int) $product['stock'] : 'Stok habis' ?></p>
                        <div class="product-actions"><a class="button button-soft" href="<?= h(url('product-detail.php?id=' . (int) $product['id'])) ?>">Lihat Detail</a><form method="post" action="<?= h(url('cart.php')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="add"><input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>"><input type="hidden" name="quantity" value="1"><button class="button button-primary button-icon" type="submit" aria-label="Tambah <?= h($product['name']) ?> ke keranjang" <?= (int) $product['stock'] < 1 ? 'disabled' : '' ?>>＋</button></form></div>
                    </div>
                </article>
            <?php endforeach; ?>
            <?php if (!$featured): ?><div class="product-empty">Belum ada produk unggulan. Import database demo atau tambahkan produk dari dashboard admin.</div><?php endif; ?>
        </div>
    </div>
</section>
<section class="section">
    <div class="container">
        <div class="section-head"><div><p class="eyebrow">Fresh in store</p><h2>Produk terbaru</h2><p>Temukan perangkat yang mungkin pas untuk kebutuhanmu.</p></div><a class="text-link" href="<?= h(url('products.php?sort=newest')) ?>">Jelajahi semua <span aria-hidden="true">→</span></a></div>
        <div class="product-grid">
            <?php foreach ($newProducts as $product): ?>
                <article class="product-card"><a class="product-image" href="<?= h(url('product-detail.php?id=' . (int) $product['id'])) ?>"><img src="<?= h(product_image_url($product['image'])) ?>" alt="<?= h($product['name']) ?>" loading="lazy" data-fallback="<?= h(product_image_url('placeholder.svg')) ?>"></a><div class="product-body"><p class="product-category"><?= h($product['category_name'] ?? 'Produk') ?></p><h3 class="product-name"><a href="<?= h(url('product-detail.php?id=' . (int) $product['id'])) ?>"><?= h($product['name']) ?></a></h3><p class="product-price"><?= h(rupiah($product['price'])) ?></p><p class="stock-note <?= (int) $product['stock'] < 1 ? 'out' : '' ?>"><?= (int) $product['stock'] > 0 ? 'Stok tersedia · ' . (int) $product['stock'] : 'Stok habis' ?></p><div class="product-actions"><a class="button button-soft" href="<?= h(url('product-detail.php?id=' . (int) $product['id'])) ?>">Lihat Detail</a></div></div></article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<section class="section section-soft" id="about">
    <div class="container">
        <div class="section-head"><div><p class="eyebrow">Why IOTX</p><h2>Belanja teknologi tanpa ribet</h2><p>Pengalaman belanja yang dirancang agar tetap jelas, nyaman, dan mudah digunakan.</p></div></div>
        <div class="benefit-grid"><article class="benefit-card"><span class="benefit-icon" aria-hidden="true">✓</span><h3>Kurasi produk</h3><p>Katalog terorganisir agar kamu lebih mudah menemukan perangkat sesuai kebutuhan.</p></article><article class="benefit-card"><span class="benefit-icon" aria-hidden="true">⌁</span><h3>Info yang jelas</h3><p>Harga, kategori, dan stok ditampilkan agar keputusan belanja lebih praktis.</p></article><article class="benefit-card"><span class="benefit-icon" aria-hidden="true">↗</span><h3>Simple checkout</h3><p>Alur keranjang dan checkout ringkas untuk demo pengalaman belanja online.</p></article></div>
        <div class="about-band" style="margin-top:24px"><div><p class="eyebrow">IOTX standard</p><h2>Technology, Upgraded.</h2><p>IOTX adalah proyek e-commerce lokal untuk pembelajaran. Semua pesanan dan pembayaran merupakan simulasi tugas kuliah, tidak terhubung ke penyedia pembayaran sungguhan.</p><a class="button button-dark" href="<?= h(url('products.php')) ?>">Mulai eksplorasi <span aria-hidden="true">→</span></a></div><div class="about-stats"><div class="stat-box"><strong>12+</strong><span>Produk demo</span></div><div class="stat-box"><strong>6</strong><span>Kategori</span></div><div class="stat-box"><strong>PHP</strong><span>Native backend</span></div><div class="stat-box"><strong>MySQL</strong><span>Database lokal</span></div></div></div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
