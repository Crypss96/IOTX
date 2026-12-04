<?php
declare(strict_types=1);

/* Local XAMPP configuration. Change these values if your MySQL setup differs. */
const DB_HOST = '127.0.0.1';
const DB_NAME = 'iotx_db';
const DB_USER = 'root';
const DB_PASS = '';

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $exception) {
        http_response_code(500);
        $detail = $exception->getMessage();
        $hint = 'Pastikan MySQL aktif di XAMPP, database iotx_db sudah dibuat dengan mengimpor database.sql, dan nilai DB_HOST, DB_USER, serta DB_PASS di config/database.php sesuai.';

        if (stripos($detail, 'could not find driver') !== false) {
            $hint = 'Driver PDO MySQL belum aktif. Pada XAMPP, periksa php.ini dan aktifkan ekstensi pdo_mysql, lalu restart Apache.';
        } elseif (stripos($detail, 'Unknown database') !== false) {
            $hint = 'Database iotx_db belum ditemukan. Buka phpMyAdmin, pilih Import, lalu impor file database.sql dari folder proyek.';
        } elseif (stripos($detail, 'Access denied') !== false) {
            $hint = 'Username atau password MySQL tidak cocok. Periksa DB_USER dan DB_PASS di config/database.php. XAMPP biasanya menggunakan root dengan password kosong secara default.';
        } elseif (stripos($detail, 'Connection refused') !== false || stripos($detail, 'actively refused') !== false || stripos($detail, 'No such file or directory') !== false) {
            $hint = 'PHP tidak dapat menjangkau server MySQL. Jalankan MySQL dari XAMPP Control Panel dan pastikan port host sesuai.';
        }

        $safeDetail = htmlspecialchars($detail, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeHint = htmlspecialchars($hint, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        echo '<!doctype html><html lang="id"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Koneksi Database IOTX</title>';
        echo '<style>body{margin:0;padding:32px 16px;background:#f4f7fb;color:#172033;font:16px/1.6 system-ui,sans-serif}.card{max-width:760px;margin:auto;padding:28px;background:#fff;border:1px solid #e3e8f0;border-radius:16px;box-shadow:0 15px 40px #18294d12}h1{margin-top:0}code{white-space:pre-wrap;overflow-wrap:anywhere;background:#f2f4f8;padding:3px 6px;border-radius:5px}.detail{padding:12px;background:#fff0f0;border-radius:8px;color:#8d2020}.hint{padding:14px;background:#eef3ff;border-radius:8px}a{color:#3157d5}</style>';
        echo '<body><main class="card"><h1>Koneksi database IOTX gagal</h1><p>PHP belum berhasil terhubung ke MySQL. Cek petunjuk berikut.</p><h2>Petunjuk</h2><p class="hint">' . $safeHint . '</p><h2>Pesan error dari PHP</h2><p class="detail"><code>' . $safeDetail . '</code></p><p><a href="http://localhost/phpmyadmin/">Buka phpMyAdmin</a></p><p>Halaman ini menampilkan detail error untuk pengembangan lokal. Jangan tampilkan detail error seperti ini pada website publik.</p></main></body></html>';
        exit;
    }

    return $pdo;
}
