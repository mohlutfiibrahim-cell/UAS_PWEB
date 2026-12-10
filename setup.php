<?php
// Setup awal: membuat akun Admin pertama jika tabel_users masih kosong.
require_once __DIR__ . '/includes/auth.php';

$sudahAda = (int) q('SELECT COUNT(*) FROM tabel_users')->fetchColumn() > 0;
$errors   = [];
$nama     = '';
$user     = '';

if (is_post() && !$sudahAda) {
    cek_csrf();
    $nama = input('nama_lengkap');
    $user = input('username');
    $pass = input('password', false);
    $konf = input('konfirmasi', false);

    if (mb_strlen($nama) < 3)                         $errors[] = 'Nama lengkap minimal 3 karakter.';
    if (!preg_match('/^[A-Za-z0-9_]{3,50}$/', $user)) $errors[] = 'Username 3-50 karakter (huruf, angka, underscore).';
    if (strlen($pass) < 6)                            $errors[] = 'Password minimal 6 karakter.';
    if ($pass !== $konf)                              $errors[] = 'Konfirmasi password tidak sama.';

    if (!$errors) {
        q("INSERT INTO tabel_users (username, password, nama_lengkap, role) VALUES (?, ?, ?, 'admin')", [
            $user,
            password_hash($pass, PASSWORD_DEFAULT),
            $nama,
        ]);
        flash('success', 'Akun Admin berhasil dibuat. Silakan login.');
        redirect('auth/login.php');
    }
}

$judul = 'Setup Awal';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Setup Awal</h1>
        <p class="muted mb-0">Pendaftaran akun Admin pertama pemilik depot</p>
    </div>
</div>

<section class="section">
    <?php if ($sudahAda): ?>
        <div class="alert">Setup sudah selesai dan halaman ini otomatis dinonaktifkan.</div>
        <a class="btn btn-primary" href="<?= e(url('auth/login.php')) ?>">Ke Halaman Login</a>
    <?php else: ?>
        <?php if ($errors): ?>
            <div class="alert alert-error"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>

        <form class="form" method="post">
            <?= csrf_field() ?>
            <div class="grid-2">
                <div class="field">
                    <label for="nama_lengkap">Nama Lengkap</label>
                    <input id="nama_lengkap" name="nama_lengkap" type="text" maxlength="100" required value="<?= e($nama) ?>">
                </div>
                <div class="field">
                    <label for="username">Username</label>
                    <input id="username" name="username" type="text" maxlength="50" required value="<?= e($user) ?>">
                </div>
            </div>
            <div class="grid-2">
                <div class="field">
                    <label for="password">Password</label>
                    <input id="password" name="password" type="password" required>
                </div>
                <div class="field">
                    <label for="konfirmasi">Ulangi Password</label>
                    <input id="konfirmasi" name="konfirmasi" type="password" required>
                </div>
            </div>
            <button class="btn btn-primary" type="submit">Buat Akun Admin</button>
        </form>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
