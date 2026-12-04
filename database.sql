CREATE DATABASE IF NOT EXISTS iotx_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE iotx_db;

CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('customer', 'admin') NOT NULL DEFAULT 'customer',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_users_role (role)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS categories (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description VARCHAR(255) NOT NULL DEFAULT '',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS products (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id BIGINT UNSIGNED NULL,
    name VARCHAR(160) NOT NULL,
    slug VARCHAR(190) NOT NULL UNIQUE,
    description TEXT NOT NULL,
    price DECIMAL(12,2) UNSIGNED NOT NULL,
    stock INT UNSIGNED NOT NULL DEFAULT 0,
    image VARCHAR(100) NOT NULL DEFAULT 'placeholder.svg',
    is_featured TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_products_category FOREIGN KEY (category_id)
      REFERENCES categories(id) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_products_category (category_id),
    INDEX idx_products_price (price),
    INDEX idx_products_created (created_at),
    INDEX idx_products_featured (is_featured)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS orders (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    customer_name VARCHAR(120) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    address TEXT NOT NULL,
    total_price DECIMAL(12,2) UNSIGNED NOT NULL,
    payment_method ENUM('cod', 'bank_transfer', 'ewallet_demo') NOT NULL,
    status ENUM('pending', 'processing', 'shipped', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_orders_user FOREIGN KEY (user_id)
      REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_orders_user (user_id),
    INDEX idx_orders_status (status),
    INDEX idx_orders_created (created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS order_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id BIGINT UNSIGNED NOT NULL,
    product_id BIGINT UNSIGNED NULL,
    product_name VARCHAR(160) NOT NULL,
    price DECIMAL(12,2) UNSIGNED NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    subtotal DECIMAL(12,2) UNSIGNED NOT NULL,
    CONSTRAINT fk_order_items_order FOREIGN KEY (order_id)
      REFERENCES orders(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_order_items_product FOREIGN KEY (product_id)
      REFERENCES products(id) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_order_items_order (order_id),
    INDEX idx_order_items_product (product_id)
) ENGINE=InnoDB;

INSERT IGNORE INTO categories (name, description) VALUES
('Smartphone', 'Ponsel pintar untuk produktivitas dan hiburan.'),
('Laptop & Komputer', 'Perangkat komputasi untuk kerja dan belajar.'),
('Audio', 'Headphone, earbuds, dan speaker pilihan.'),
('Wearable', 'Teknologi pintar yang menemani aktivitas harian.'),
('Aksesoris', 'Perangkat pendukung untuk setup teknologi.'),
('Jaringan', 'Perangkat konektivitas untuk rumah dan kantor.');

INSERT IGNORE INTO products (category_id, name, slug, description, price, stock, image, is_featured)
SELECT c.id, seed.name, seed.slug, seed.description, seed.price, seed.stock, seed.image, seed.is_featured
FROM (
    SELECT 'Smartphone' AS category, 'Nova X Pro 5G' AS name, 'nova-x-pro-5g' AS slug, 'Smartphone 5G dengan layar AMOLED, kamera tajam, dan performa responsif untuk kebutuhan harian.' AS description, 6799000 AS price, 14 AS stock, 'smartphone.svg' AS image, 1 AS is_featured
    UNION ALL SELECT 'Laptop & Komputer' AS category, 'AeroBook 14' AS name, 'aerobook-14' AS slug, 'Laptop 14 inci ringan untuk kuliah, produktivitas, dan multitasking. Desain ringkas dengan baterai tahan lama.' AS description, 10499000 AS price, 8 AS stock, 'laptop.svg' AS image, 1 AS is_featured
    UNION ALL SELECT 'Audio' AS category, 'Pulse Buds ANC' AS name, 'pulse-buds-anc' AS slug, 'Earbuds nirkabel dengan active noise cancellation, casing pengisian ringkas, dan suara seimbang.' AS description, 899000 AS price, 32 AS stock, 'earbuds.svg' AS image, 1 AS is_featured
    UNION ALL SELECT 'Wearable' AS category, 'Chrono Fit S' AS name, 'chrono-fit-s' AS slug, 'Smartwatch dengan pemantauan aktivitas, notifikasi, dan tampilan yang nyaman dipakai sepanjang hari.' AS description, 1299000 AS price, 21 AS stock, 'smartwatch.svg' AS image, 1 AS is_featured
    UNION ALL SELECT 'Aksesoris' AS category, 'KeyForge Mechanical 87' AS name, 'keyforge-mechanical-87' AS slug, 'Keyboard mekanis 87 tombol dengan pencahayaan sederhana dan desain minimalis untuk setup desktop.' AS description, 749000 AS price, 17 AS stock, 'keyboard.svg' AS image, 0 AS is_featured
    UNION ALL SELECT 'Aksesoris' AS category, 'Arc Wireless Mouse' AS name, 'arc-wireless-mouse' AS slug, 'Mouse nirkabel ergonomis dengan bentuk ringkas dan sensitivitas yang bisa disesuaikan.' AS description, 279000 AS price, 45 AS stock, 'mouse.svg' AS image, 0 AS is_featured
    UNION ALL SELECT 'Audio' AS category, 'Boom Mini Speaker' AS name, 'boom-mini-speaker' AS slug, 'Speaker Bluetooth portabel dengan bodi kokoh dan suara yang cocok untuk mendengarkan musik santai.' AS description, 459000 AS price, 26 AS stock, 'speaker.svg' AS image, 0 AS is_featured
    UNION ALL SELECT 'Laptop & Komputer' AS category, 'Vision IPS 24' AS name, 'vision-ips-24' AS slug, 'Monitor IPS 24 inci untuk belajar, kerja, dan menikmati konten dengan ruang layar yang lebih lega.' AS description, 1899000 AS price, 11 AS stock, 'monitor.svg' AS image, 0 AS is_featured
    UNION ALL SELECT 'Aksesoris' AS category, 'Focus Digital Cam' AS name, 'focus-digital-cam' AS slug, 'Kamera digital ringkas untuk dokumentasi dan pembuatan konten. Mudah dibawa saat bepergian.' AS description, 2399000 AS price, 5 AS stock, 'camera.svg' AS image, 0 AS is_featured
    UNION ALL SELECT 'Jaringan' AS category, 'Connect AX Router' AS name, 'connect-ax-router' AS slug, 'Router dual-band dengan dukungan Wi-Fi generasi baru untuk koneksi perangkat di rumah.' AS description, 899000 AS price, 13 AS stock, 'router.svg' AS image, 0 AS is_featured
    UNION ALL SELECT 'Audio' AS category, 'Studio Headphones' AS name, 'studio-headphones' AS slug, 'Headphone over-ear dengan bantalan lembut dan karakter suara seimbang untuk fokus bekerja.' AS description, 659000 AS price, 18 AS stock, 'headphones.svg' AS image, 0 AS is_featured
    UNION ALL SELECT 'Aksesoris' AS category, 'Volt 20K Power Bank' AS name, 'volt-20k-power-bank' AS slug, 'Power bank berkapasitas besar untuk mengisi daya perangkat saat bepergian. Kabel pengisian dijual terpisah.' AS description, 389000 AS price, 38 AS stock, 'powerbank.svg' AS image, 0 AS is_featured
) AS seed
INNER JOIN categories AS c ON c.name = seed.category;
