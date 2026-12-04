<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
if (is_logged_in()) {
    redirect((current_user()['role'] ?? '') === 'admin' ? 'admin/index.php' : 'my-orders.php');
}
$old = ['name' => '', 'email' => ''];
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $old['name'] = trim(is_string($_POST['name'] ?? null) ? $_POST['name'] : '');
    $old['email'] = strtolower(trim(is_string($_POST['email'] ?? null) ? $_POST['email'] : ''));
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $confirmation = is_string($_POST['password_confirmation'] ?? null) ? $_POST['password_confirmation'] : '';
    if ($old['name'] === '' || text_length($old['name']) > 120) $errors[] = 'Nama wajib diisi dan maksimal 120 karakter.';
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || text_length($old['email']) > 190) $errors[] = 'Email tidak valid.';
    if (strlen($password) < 8) $errors[] = 'Password minimal 8 karakter.';
    if ($password !== $confirmation) $errors[] = 'Konfirmasi password tidak sama.';
    if (!$errors) {
        try {
            $stmt = db()->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, \'customer\')');
            $stmt->execute([$old['name'], $old['email'], password_hash($password, PASSWORD_DEFAULT)]);
            flash('success', 'Registrasi berhasil. Silakan login.');
            redirect('login.php');
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') $errors[] = 'Email sudah terdaftar. Gunakan email lain.';
            else $errors[] = 'Registrasi belum berhasil. Periksa database dan coba lagi.';
        }
    }
}
$pageTitle = 'Registrasi';
require __DIR__ . '/includes/header.php';
?>
<main class="auth-wrap"><section class="auth-card"><p class="eyebrow">Join IOTX</p><h1>Buat akun baru</h1><p>Registrasi sebagai customer untuk menyimpan pesanan.</p><?php if ($errors): ?><div class="alert alert-error" role="alert"><ul style="margin:0;padding-left:20px"><?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?><form method="post" action="<?= h(url('register.php')) ?>"><?= csrf_field() ?><div class="form-field"><label for="name">Nama lengkap</label><input class="form-control" id="name" name="name" type="text" maxlength="120" autocomplete="name" required value="<?= h($old['name']) ?>"></div><div class="form-field"><label for="email">Email</label><input class="form-control" id="email" name="email" type="email" maxlength="190" autocomplete="email" required value="<?= h($old['email']) ?>"></div><div class="form-field"><label for="password">Password</label><input class="form-control" id="password" name="password" type="password" minlength="8" autocomplete="new-password" required><small class="muted">Gunakan minimal 8 karakter.</small></div><div class="form-field"><label for="password_confirmation">Konfirmasi password</label><input class="form-control" id="password_confirmation" name="password_confirmation" type="password" minlength="8" autocomplete="new-password" required></div><button class="button button-primary" type="submit">Buat Akun</button></form><p class="auth-switch">Sudah punya akun? <a href="<?= h(url('login.php')) ?>">Login</a></p></section></main>
<?php require __DIR__ . '/includes/footer.php'; ?>
