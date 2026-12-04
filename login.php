<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
if (is_logged_in()) {
    redirect((current_user()['role'] ?? '') === 'admin' ? 'admin/index.php' : 'my-orders.php');
}
$email = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim(is_string($_POST['email'] ?? null) ? $_POST['email'] : ''));
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Masukkan email dan password yang valid.';
    } else {
        $stmt = db()->prepare('SELECT id, name, email, password, role FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = ['id' => (int) $user['id'], 'name' => $user['name'], 'email' => $user['email'], 'role' => $user['role']];
            flash('success', 'Selamat datang kembali, ' . $user['name'] . '!');
            redirect($user['role'] === 'admin' ? 'admin/index.php' : 'my-orders.php');
        }
        $error = 'Email atau password tidak cocok.';
    }
}
$pageTitle = 'Login';
require __DIR__ . '/includes/header.php';
?>
<main class="auth-wrap"><section class="auth-card"><p class="eyebrow">Welcome back</p><h1>Login ke IOTX</h1><p>Masuk untuk melanjutkan pengalaman belanja kamu.</p><?php if ($error): ?><div class="alert alert-error" role="alert"><?= h($error) ?></div><?php endif; ?><form method="post" action="<?= h(url('login.php')) ?>"><?= csrf_field() ?><div class="form-field"><label for="email">Email</label><input class="form-control" id="email" name="email" type="email" autocomplete="email" maxlength="190" required value="<?= h($email) ?>"></div><div class="form-field"><label for="password">Password</label><input class="form-control" id="password" name="password" type="password" autocomplete="current-password" required></div><button class="button button-primary" type="submit">Login</button></form><p class="auth-switch">Belum punya akun? <a href="<?= h(url('register.php')) ?>">Daftar customer</a></p></section></main>
<?php require __DIR__ . '/includes/footer.php'; ?>
