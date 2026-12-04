<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    $isHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'httponly' => true,
        'secure' => $isHttps,
        'samesite' => 'Lax',
        'path' => '/',
    ]);
    session_start();
}

const SITE_NAME = 'IOTX';
const SITE_TAGLINE = 'Technology, Upgraded.';
const PRODUCT_IMAGES = [
    'smartphone.svg' => 'Smartphone',
    'laptop.svg' => 'Laptop',
    'earbuds.svg' => 'Wireless Earbuds',
    'smartwatch.svg' => 'Smartwatch',
    'keyboard.svg' => 'Mechanical Keyboard',
    'mouse.svg' => 'Wireless Mouse',
    'speaker.svg' => 'Bluetooth Speaker',
    'monitor.svg' => 'Monitor',
    'camera.svg' => 'Digital Camera',
    'router.svg' => 'Wi-Fi Router',
    'headphones.svg' => 'Headphones',
    'powerbank.svg' => 'Power Bank',
    'placeholder.svg' => 'Product Image',
];

function h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function text_length(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

function base_url(): string
{
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    $root = rtrim(dirname($script), '/');
    if ($root === '.' || $root === '/') {
        return '';
    }
    if (basename($root) === 'admin') {
        $root = rtrim(dirname($root), '/');
    }
    return $root === '.' || $root === '/' ? '' : $root;
}

function url(string $path = ''): string
{
    $base = base_url();
    $path = ltrim($path, '/');
    return $base . '/' . $path;
}

function redirect(string $path): never
{
    header('Location: ' . url($path), true, 303);
    exit;
}

function csrf_token(): string
{
    if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(419);
        exit('Sesi formulir tidak valid atau sudah kedaluwarsa. Silakan kembali dan muat ulang halaman.');
    }
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . h(csrf_token()) . '">';
}

function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['_flash'][$key] = $message;
        return null;
    }
    $value = $_SESSION['_flash'][$key] ?? null;
    unset($_SESSION['_flash'][$key]);
    return is_string($value) ? $value : null;
}

function current_user(): ?array
{
    $user = $_SESSION['user'] ?? null;
    return is_array($user) ? $user : null;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function require_login(): void
{
    if (!is_logged_in()) {
        flash('error', 'Silakan login terlebih dahulu.');
        redirect('login.php');
    }
}

function require_admin(): void
{
    $user = current_user();
    if ($user === null) {
        flash('error', 'Silakan login sebagai admin terlebih dahulu.');
        redirect('login.php');
    }
    if (($user['role'] ?? '') !== 'admin') {
        http_response_code(403);
        exit('Akses ditolak. Halaman ini hanya untuk admin.');
    }
}

function rupiah(int|float|string $amount): string
{
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
}

function product_image_url(?string $image): string
{
    $safeImage = is_string($image) && isset(PRODUCT_IMAGES[basename($image)]) ? basename($image) : 'placeholder.svg';
    return url('assets/images/products/' . $safeImage);
}

function get_categories(): array
{
    return db()->query('SELECT id, name, description FROM categories ORDER BY name')->fetchAll();
}

function cart_count(): int
{
    $cart = $_SESSION['cart'] ?? [];
    if (!is_array($cart)) {
        return 0;
    }
    return array_sum(array_map(static fn ($qty): int => max(0, (int) $qty), $cart));
}

function get_cart_items(): array
{
    $cart = $_SESSION['cart'] ?? [];
    if (!is_array($cart) || $cart === []) {
        return [];
    }
    $quantities = [];
    foreach ($cart as $id => $qty) {
        $id = filter_var($id, FILTER_VALIDATE_INT);
        $qty = filter_var($qty, FILTER_VALIDATE_INT);
        if ($id !== false && $id > 0 && $qty !== false && $qty > 0) {
            $quantities[(int) $id] = min(99, (int) $qty);
        }
    }
    if ($quantities === []) {
        $_SESSION['cart'] = [];
        return [];
    }

    $placeholders = implode(',', array_fill(0, count($quantities), '?'));
    $stmt = db()->prepare("SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE p.id IN ($placeholders)");
    $stmt->execute(array_keys($quantities));
    $found = [];
    foreach ($stmt->fetchAll() as $product) {
        $product['quantity'] = $quantities[(int) $product['id']] ?? 1;
        $product['subtotal'] = (float) $product['price'] * (int) $product['quantity'];
        $found[(int) $product['id']] = $product;
    }

    foreach ($quantities as $id => $_qty) {
        if (!isset($found[$id])) {
            unset($_SESSION['cart'][$id]);
        }
    }

    $items = [];
    foreach (array_keys($quantities) as $id) {
        if (isset($found[$id])) {
            $items[] = $found[$id];
        }
    }
    return $items;
}

function cart_total(array $items): float
{
    return array_reduce($items, static fn (float $sum, array $item): float => $sum + (float) $item['subtotal'], 0.0);
}

function slugify(string $text): string
{
    $text = trim($text);
    if (function_exists('iconv')) {
        $converted = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
        if (is_string($converted)) {
            $text = $converted;
        }
    }
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    return trim($text, '-') ?: 'product';
}

function unique_product_slug(string $name, ?int $excludeId = null): string
{
    $base = slugify($name);
    $candidate = $base;
    $counter = 2;
    while (true) {
        $sql = 'SELECT id FROM products WHERE slug = ?';
        $params = [$candidate];
        if ($excludeId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $excludeId;
        }
        $stmt = db()->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);
        if (!$stmt->fetch()) {
            return $candidate;
        }
        $candidate = $base . '-' . $counter;
        $counter++;
    }
}

function status_label(string $status): string
{
    return [
        'pending' => 'Menunggu Pembayaran',
        'processing' => 'Diproses',
        'shipped' => 'Dikirim',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
    ][$status] ?? ucfirst($status);
}

function status_class(string $status): string
{
    return 'status-' . (preg_match('/^(pending|processing|shipped|completed|cancelled)$/', $status) ? $status : 'pending');
}
