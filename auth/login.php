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

    // 1. CEK KUNCI SESI (Berlaku meskipun username tidak terdaftar)
    $maksPercobaan = 3;   // Maksimal 3 kali salah
    $durasiKunci   = 120; // 2 menit (120 detik)

    if (isset($_SESSION['login_lock_until']) && time() < $_SESSION['login_lock_until']) {
        $sisaDetik = $_SESSION['login_lock_until'] - time();
        $menit = floor($sisaDetik / 60);
        $detik = $sisaDetik % 60;
        flash('error', "Terlalu banyak percobaan gagal. Coba lagi dalam {$menit} menit {$detik} detik.");
        redirect('auth/login.php');
    }

    $username = input('username');
    $password = input('password', false);

    $akun = q('SELECT * FROM tabel_users WHERE username = ?', [$username])->fetch();

    // 2. CEK KUNCI DATABASE (Jika akun terdaftar)
    if ($akun && !empty($akun['locked_until']) && strtotime($akun['locked_until']) > time()) {
        $sisaDetik = strtotime($akun['locked_until']) - time();
        $menit = floor($sisaDetik / 60);
        $detik = $sisaDetik % 60;
        flash('error', "Akun dikunci. Coba lagi dalam {$menit} menit {$detik} detik.");
        redirect('auth/login.php');
    }

    // 3. JIKA LOGIN BERHASIL
    if ($akun && password_verify($password, $akun['password'])) {
        unset($_SESSION['login_attempts'], $_SESSION['login_lock_until']);
        q('UPDATE tabel_users SET login_attempts = 0, locked_until = NULL WHERE id = ?', [(int) $akun['id']]);
        session_regenerate_id(true);
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['uid']        = (int) $akun['id'];
        flash('success', 'Selamat datang, ' . $akun['nama_lengkap'] . '.');
        redirect($akun['role'] . '/dashboard.php');
    }

    // 4. JIKA LOGIN GAGAL (Catat di Session untuk semua input, dan di DB jika akun ada)
    $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;

    if ($akun) {
        $masaKunciSudahHabis = !empty($akun['locked_until']) && strtotime($akun['locked_until']) <= time();
        $percobaanDb = ($masaKunciSudahHabis ? 0 : (int) $akun['login_attempts']) + 1;
        if ($percobaanDb >= $maksPercobaan) {
            q('UPDATE tabel_users SET login_attempts = ?, locked_until = ? WHERE id = ?', [
                $percobaanDb,
                date('Y-m-d H:i:s', time() + $durasiKunci),
                (int) $akun['id'],
            ]);
        } else {
            q('UPDATE tabel_users SET login_attempts = ?, locked_until = NULL WHERE id = ?', [
                $percobaanDb,
                (int) $akun['id'],
            ]);
        }
    }

    if ($_SESSION['login_attempts'] >= $maksPercobaan) {
        $_SESSION['login_lock_until'] = time() + $durasiKunci;
        unset($_SESSION['login_attempts']);
        flash('error', 'Terlalu banyak percobaan gagal. Akses login dikunci selama 2 menit.');
    } else {
        flash('error', 'Username atau password salah.');
    }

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