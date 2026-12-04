<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

$adminExists = (int) db()->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn() > 0;
$errors = [];
$old = ['name' => '', 'email' => ''];
$created = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$adminExists) {
    verify_csrf();
    $old['name'] = trim(is_string($_POST['name'] ?? null) ? $_POST['name'] : '');
    $old['email'] = strtolower(trim(is_string($_POST['email'] ?? null) ? $_POST['email'] : ''));
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $confirmation = is_string($_POST['password_confirmation'] ?? null) ? $_POST['password_confirmation'] : '';
    if ($old['name'] === '' || text_length($old['name']) > 120) $errors[] = 'Nama wajib diisi dan maksimal 120 karakter.';
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || text_length($old['email']) > 190) $errors[] = 'Email tidak valid.';
    if (strlen($password) < 10) $errors[] = 'Password admin minimal 10 karakter.';
    if ($password !== $confirmation) $errors[] = 'Konfirmasi password tidak sama.';
    if (!$errors) {
        $pdo = db();
        try {
            $lockOk = (int) $pdo->query("SELECT GET_LOCK('iotx_setup_admin', 10)")->fetchColumn() === 1;
            if (!$lockOk) {
                $errors[] = 'Setup sedang digunakan. Coba lagi beberapa saat.';
            } else {
                $adminExists = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn() > 0;
                if ($adminExists) {
                    $errors[] = 'Akun admin sudah ada. Setup tidak bisa digunakan lagi.';
                } else {
                    $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'admin')");
                    $stmt->execute([$old['name'], $old['email'], password_hash($password, PASSWORD_DEFAULT)]);
                    $created = true;
                    $adminExists = true;
                }
                $pdo->query("SELECT RELEASE_LOCK('iotx_setup_admin')");
            }
        } catch (PDOException $e) {
            try { $pdo->query("SELECT RELEASE_LOCK('iotx_setup_admin')"); } catch (Throwable) {}
            $errors[] = $e->getCode() === '23000' ? 'Email tersebut sudah digunakan.' : 'Akun admin belum berhasil dibuat. Periksa koneksi database.';
        }
    }
}
$pageTitle = 'Setup Admin';
require __DIR__ . '/includes/header.php';
?>
<main class="auth-wrap"><section class="auth-card"><p class="eyebrow">One-time setup</p><h1>Buat akun admin</h1>
<?php if ($created): ?><div class="alert alert-success">Akun admin berhasil dibuat. Untuk keamanan, hapus file <code>setup-admin.php</code> dari folder proyek setelah login.</div><a class="button button-primary" href="<?= h(url('login.php')) ?>">Login sebagai Admin</a>
<?php elseif ($adminExists): ?><div class="alert alert-info">Setup admin telah dikunci karena akun admin sudah ada. Gunakan halaman login untuk masuk. Setelah setup pertama berhasil, disarankan menghapus file <code>setup-admin.php</code>.</div><a class="button button-primary" href="<?= h(url('login.php')) ?>">Ke halaman Login</a>
<?php else: ?><p>Halaman ini hanya bisa membuat admin pertama kali. Password disimpan menggunakan <code>password_hash()</code>.</p><?php if ($errors): ?><div class="alert alert-error"><ul style="margin:0;padding-left:20px"><?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?><form method="post" action="<?= h(url('setup-admin.php')) ?>"><?= csrf_field() ?><div class="form-field"><label for="name">Nama admin</label><input class="form-control" id="name" name="name" maxlength="120" required value="<?= h($old['name']) ?>"></div><div class="form-field"><label for="email">Email admin</label><input class="form-control" id="email" name="email" type="email" maxlength="190" required value="<?= h($old['email']) ?>"></div><div class="form-field"><label for="password">Password admin</label><input class="form-control" id="password" name="password" type="password" minlength="10" autocomplete="new-password" required><small class="muted">Minimal 10 karakter.</small></div><div class="form-field"><label for="password_confirmation">Konfirmasi password</label><input class="form-control" id="password_confirmation" name="password_confirmation" type="password" minlength="10" autocomplete="new-password" required></div><button class="button button-primary" type="submit">Buat Admin</button></form><?php endif; ?></section></main>
<?php require __DIR__ . '/includes/footer.php'; ?>
