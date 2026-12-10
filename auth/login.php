<?php
// Halaman Login Staf (Admin dan Karyawan) dengan proteksi CSRF token langsung.
require_once __DIR__ . '/../includes/auth.php';

if ($u = user()) {
    redirect($u['role'] . '/dashboard.php');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$kosong = (int) q('SELECT COUNT(*) FROM tabel_users')->fetchColumn() === 0;

if (is_post()) {
    $tokenSesi = (string) ($_SESSION['csrf_token'] ?? '');
    if ($tokenSesi === '' || !hash_equals($tokenSesi, input('csrf_token'))) {
        flash('error', 'Token keamanan (CSRF) tidak valid. Silakan ulangi login.');
        redirect('auth/login.php');
    }

    $username = input('username');
    $password = input('password', false);

    $akun = q('SELECT * FROM tabel_users WHERE username = ?', [$username])->fetch();
    if ($akun && password_verify($password, $akun['password'])) {
        session_regenerate_id(true);
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['uid']        = (int) $akun['id'];
        flash('success', 'Selamat datang, ' . $akun['nama_lengkap'] . '.');
        redirect($akun['role'] . '/dashboard.php');
    }
    flash('error', 'Username atau password salah.');
    redirect('auth/login.php');
}

$judul = 'Login Staf';
require __DIR__ . '/../includes/header.php';
?>

<section class="section staff-login">
    <h1>Masuk ke RO GALON</h1>
    <p class="muted">Gunakan akun Admin atau Karyawan yang telah terdaftar.</p>
    <?php if ($kosong): ?>
        <div class="alert">Belum ada akun terdaftar. Buat akun Admin pertama terlebih dahulu.</div>
    <?php endif; ?>
    <form class="form" method="post">
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
        <div class="field">
            <label for="username">Username</label>
            <input id="username" name="username" type="text" maxlength="50" required autocomplete="username">
        </div>
        <div class="field">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" required autocomplete="current-password">
        </div>
        <button class="btn btn-primary btn-block" type="submit">Masuk</button>
    </form>
    <a class="btn btn-block staff-login-secondary" href="<?= e(url('setup.php')) ?>">Daftar sebagai Admin</a>
    <a class="btn btn-block staff-login-secondary" href="<?= e(url('public/pesan.php')) ?>">Pesan sebagai Pelanggan</a>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
