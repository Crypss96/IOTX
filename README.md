# IOTX — Local Electronics E-Commerce

**Technology, Upgraded.** Aplikasi e-commerce untuk tugas kuliah yang dijalankan secara lokal menggunakan PHP Native, MySQL, dan XAMPP. UI responsif, ilustrasi produk lokal (SVG), dan tidak membutuhkan framework, Composer, Node.js, atau payment gateway.

## Fitur

- Homepage dengan hero, kategori, produk pilihan, dan produk terbaru.
- Katalog dari MySQL: pencarian nama/deskripsi, filter kategori, serta pengurutan harga/nama/produk terbaru.
- Detail produk dan informasi stok.
- Keranjang belanja dengan tambah, ubah jumlah, hapus, dan total subtotal.
- Checkout customer dengan validasi, pengecekan stok server-side, transaksi database, dan status pesanan simulasi.
- Registrasi customer, login, logout, session PHP, dan password hashing.
- Riwayat pesanan yang dibatasi ke akun pemilik pesanan.
- Setup admin pertama satu kali melalui halaman setup; role admin dicek di sisi server.
- Dashboard admin dengan ringkasan data aktual, CRUD produk, CRUD kategori, dan pengelolaan status pesanan.
- Produk demo dan enam kategori sudah disertakan pada SQL seed.
- CSRF token untuk aksi form, prepared statements untuk query, escaping output HTML, dan validasi sisi server.

## Persyaratan

- XAMPP dengan Apache, MySQL/MariaDB, dan PHP **8.1 atau lebih baru**.
- Ekstensi PHP `pdo_mysql` aktif (umumnya sudah aktif di XAMPP).
- Browser modern.

## Instalasi dengan XAMPP

1. Ekstrak folder proyek dan ubah nama folder menjadi `iotx` bila diperlukan.
2. Salin folder `iotx` ke direktori `htdocs` XAMPP. Contoh Windows: `C:\\xampp\\htdocs\\iotx`.
3. Buka XAMPP Control Panel, lalu jalankan **Apache** dan **MySQL**.
4. Buka `http://localhost/phpmyadmin/`.
5. Pilih menu **Import**, lalu pilih file `database.sql` dari folder proyek dan jalankan import. File ini membuat database `iotx_db`, tabel, kategori, dan 12 produk demo.
6. Periksa `config/database.php`. Konfigurasi default untuk XAMPP biasanya `DB_HOST = 127.0.0.1`, `DB_NAME = iotx_db`, `DB_USER = root`, dan `DB_PASS = ''`. Sesuaikan bila MySQL lokalmu menggunakan password berbeda.
7. Buka `http://localhost/iotx/`.
8. Buat akun admin melalui `http://localhost/iotx/setup-admin.php`. Isi nama, email, dan password admin (minimal 10 karakter). Halaman ini terkunci otomatis jika akun admin sudah ada.
9. Login melalui `http://localhost/iotx/login.php`. Akun customer bisa dibuat melalui halaman registrasi; akun admin diarahkan ke dashboard admin.
10. Setelah akun admin pertama berhasil dibuat, **hapus `setup-admin.php` dari folder proyek** sebagai langkah pengamanan tambahan.

> **Penting untuk database:** `database.sql` ditujukan untuk instalasi baru. SQL membuat tabel tanpa menghapus tabel yang sudah ada. Jika database/tabel dengan nama tersebut telah dibuat sebelumnya, backup data dan gunakan database kosong sebelum import; jangan menimpa database yang berisi data penting.

## Menjalankan melalui PHP built-in server (opsional)

Bila PHP CLI dan MySQL aktif, buka terminal di folder `iotx`, lalu jalankan:

```bash
php -S localhost:8000
```

Buka `http://localhost:8000/`. Aplikasi mendeteksi base path saat dijalankan dari root folder. XAMPP/Apache tetap menjadi cara yang paling mudah untuk tugas ini.

## Akun dan keamanan

- Tidak ada akun admin atau password default yang ditanam dalam database.
- Buat akun admin pertama menggunakan `setup-admin.php`, lalu hapus file tersebut.
- Password customer/admin disimpan melalui `password_hash()` dan diperiksa dengan `password_verify()`.
- Pengguna yang belum login tidak dapat checkout atau melihat riwayat pesanan. Customer tidak dapat mengakses halaman admin.
- Semua harga checkout dibaca ulang dari database. Proses simpan pesanan dan pengurangan stok memakai transaksi dan row lock.
- Saat admin membatalkan pesanan, stok yang terjual dikembalikan satu kali. Pesanan yang sudah dibatalkan tidak dapat diaktifkan kembali dari dashboard ini.
- Pembayaran, biaya kirim, dan pemrosesan pesanan adalah simulasi untuk pembelajaran. Tidak ada transaksi uang sungguhan.

## Struktur folder

```text
iotx/
├── index.php
├── products.php
├── product-detail.php
├── cart.php
├── checkout.php
├── order-success.php
├── login.php
├── register.php
├── my-orders.php
├── logout.php
├── setup-admin.php
├── config/
│   └── database.php
├── includes/
│   ├── header.php
│   ├── footer.php
│   ├── functions.php
│   └── auth.php
├── admin/
│   ├── index.php
│   ├── products.php
│   ├── product-add.php
│   ├── product-edit.php
│   ├── categories.php
│   └── orders.php
├── assets/
│   ├── css/style.css
│   ├── js/script.js
│   └── images/products/*.svg
├── database.sql
└── README.md
```

## Jika terjadi error database

- Pastikan MySQL berjalan di XAMPP Control Panel (status tombol harus menunjukkan Stop, artinya servis aktif).
- Buka `http://localhost/phpmyadmin/` dan periksa apakah database `iotx_db` sudah ada.
- Jika belum ada, import `database.sql` melalui menu **Import**. SQL ini dapat dijalankan ulang untuk melengkapi tabel yang belum ada dan mengabaikan seed yang sudah tercatat; tidak menghapus data lama.
- Periksa `config/database.php`: default XAMPP adalah host `127.0.0.1`, user `root`, password kosong, dan nama database `iotx_db`. Ganti nilai tersebut jika konfigurasi MySQL kamu berbeda.
- Jika koneksi gagal, halaman akan menampilkan pesan error PHP serta petunjuk yang sesuai. Jika pesan menyebut `could not find driver`, aktifkan `pdo_mysql` pada `php.ini` XAMPP lalu restart Apache.
- Bila phpMyAdmin menampilkan error import, baca pesan dan nomor barisnya. Hindari menghapus database sebelum backup jika terdapat data yang ingin dipertahankan.

## Pengujian yang disarankan

1. Buka homepage dan katalog; pastikan kategori/produk demo tampil.
2. Cari produk, ubah kategori, dan uji pengurutan harga.
3. Tambahkan produk ke keranjang, ubah kuantitas, dan hapus item.
4. Registrasi sebagai customer, login, lalu checkout dengan alamat dan metode pembayaran simulasi.
5. Pastikan pesanan muncul pada riwayat akun customer dan stok di katalog berkurang.
6. Login sebagai admin, uji tambah/edit/hapus produk, CRUD kategori, dan perubahan status pesanan.
7. Coba buka halaman admin saat login sebagai customer; akses seharusnya ditolak.
8. Coba input tidak valid dan pastikan aplikasi menampilkan pesan error tanpa menyimpan pesanan.

## Catatan

Harga disimpan dalam kolom `DECIMAL`; ilustrasi produk adalah file SVG lokal sehingga toko tetap memiliki gambar saat tidak ada koneksi internet. Proyek ini ditujukan untuk demo lokal, bukan deployment produksi publik. Untuk produksi perlu hardening keamanan, konfigurasi cookie dan web server yang sesuai, logging, backup, dan proses pemulihan akun.
