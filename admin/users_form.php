<?php
// Form tambah / edit akun Admin dan Karyawan.
require_once __DIR__ . '/../includes/auth.php';
$admin = wajib_role('admin');

$id     = (int) (is_post() ? input('id') : get('id'));
$data   = $id > 0 ? q('SELECT * FROM tabel_users WHERE id = ?', [$id])->fetch() : null;
$errors = [];

if ($id > 0 && !$data) {
    redirect('admin/dashboard.php#users');
}

if (is_post()) {
    cek_csrf();
    $nama  = input('nama_lengkap');
    $uname = input('username');
    $role  = input('role');
    $ready = ($role === 'karyawan' && input('status_ready') === '1') ? 1 : 0;
    $pass  = input('password', false);

    if (mb_strlen($nama) < 3)                          $errors[] = 'Nama lengkap minimal 3 karakter.';
    if (!preg_match('/^[A-Za-z0-9_]{3,50}$/', $uname)) $errors[] = 'Username 3-50 karakter (huruf, angka, underscore).';
    if (!isset(ROLE[$role]))                           $errors[] = 'Pilih role yang valid.';
    if ($id === (int) $admin['id'] && $role !== 'admin') $errors[] = 'Role akun sendiri tidak bisa diubah ke Karyawan.';
    if ((!$id || $pass !== '') && strlen($pass) < 6)   $errors[] = 'Password minimal 6 karakter.';
    if (q('SELECT id FROM tabel_users WHERE username = ? AND id <> ?', [$uname, $id])->fetch()) {
        $errors[] = 'Username sudah dipakai.';
    }

    if (!$errors) {
        if ($id > 0) {
            q('UPDATE tabel_users SET nama_lengkap = ?, username = ?, role = ?, status_ready = ? WHERE id = ?', [$nama, $uname, $role, $ready, $id]);
            if ($pass !== '') {
                q('UPDATE tabel_users SET password = ? WHERE id = ?', [password_hash($pass, PASSWORD_DEFAULT), $id]);
            }
        } else {
            q('INSERT INTO tabel_users (nama_lengkap, username, password, role, status_ready) VALUES (?, ?, ?, ?, ?)', [
                $nama, $uname, password_hash($pass, PASSWORD_DEFAULT), $role, $ready,
            ]);
        }
        flash('success', 'Akun user berhasil disimpan.');
        redirect('admin/dashboard.php#users');
    }
    $data = ['nama_lengkap' => $nama, 'username' => $uname, 'role' => $role, 'status_ready' => $ready];
}

$judul     = $id ? 'Edit User' : 'Tambah User';
$menuAktif = 'admin/dashboard.php';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <h1><?= e($judul) ?></h1>
    <a class="btn" href="<?= e(url('admin/dashboard.php#users')) ?>">Kembali</a>
</div>

<section class="section">
    <?php if ($errors): ?>
        <div class="alert alert-error"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <form class="form" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $id ?>">
        <div class="grid-2">
            <div class="field">
                <label for="nama_lengkap">Nama Lengkap</label>
                <input id="nama_lengkap" name="nama_lengkap" type="text" maxlength="100" required value="<?= e($data['nama_lengkap'] ?? '') ?>">
            </div>
            <div class="field">
                <label for="username">Username</label>
                <input id="username" name="username" type="text" maxlength="50" required value="<?= e($data['username'] ?? '') ?>">
            </div>
        </div>
        <div class="grid-2">
            <div class="field">
                <label for="role">Role</label>
                <select id="role" name="role">
                    <?php foreach (ROLE as $k => $lbl): ?>
                        <option value="<?= e($k) ?>"<?= ($data['role'] ?? 'karyawan') === $k ? ' selected' : '' ?>><?= e($lbl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="password"><?= $id ? 'Password Baru (kosongkan bila tetap)' : 'Password' ?></label>
                <input id="password" name="password" type="password" <?= $id ? '' : 'required' ?>>
            </div>
        </div>
        <div class="field">
            <div class="choice">
                <label>
                    <input type="checkbox" name="status_ready" value="1"<?= !empty($data['status_ready']) ? ' checked' : '' ?>>
                    Tandai karyawan sedang Siap Antar
                </label>
            </div>
        </div>
        <div class="actions">
            <button class="btn btn-primary" type="submit">Simpan</button>
            <a class="btn" href="<?= e(url('admin/dashboard.php#users')) ?>">Batal</a>
        </div>
    </form>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
