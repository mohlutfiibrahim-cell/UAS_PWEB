<?php
// Form tambah / edit ukuran dan harga galon (CRUD Master 2).
require_once __DIR__ . '/../includes/auth.php';
wajib_role('admin');

$id     = (int) (is_post() ? input('id') : get('id'));
$data   = $id > 0 ? q('SELECT * FROM tabel_galon WHERE id = ?', [$id])->fetch() : null;
$errors = [];

if ($id > 0 && !$data) {
    redirect('admin/transaksi.php?tab=galon');
}

if (is_post()) {
    cek_csrf();
    $ukuran = (int) input('ukuran_liter');
    $harga  = (int) input('harga_per_galon');
    $ket    = input('keterangan');

    if ($ukuran < 1 || $ukuran > 100)       $errors[] = 'Ukuran liter harus antara 1 sampai 100.';
    if ($harga < 500 || $harga > 1000000)   $errors[] = 'Harga harus antara Rp 500 sampai Rp 1.000.000.';
    if (q('SELECT id FROM tabel_galon WHERE ukuran_liter = ? AND id <> ?', [$ukuran, $id])->fetch()) {
        $errors[] = 'Ukuran ' . $ukuran . ' Liter sudah terdaftar.';
    }

    if (!$errors) {
        if ($id > 0) {
            q('UPDATE tabel_galon SET ukuran_liter = ?, harga_per_galon = ?, keterangan = ? WHERE id = ?', [$ukuran, $harga, $ket, $id]);
        } else {
            q('INSERT INTO tabel_galon (ukuran_liter, harga_per_galon, keterangan) VALUES (?, ?, ?)', [$ukuran, $harga, $ket]);
        }
        flash('success', 'Ukuran galon berhasil disimpan.');
        redirect('admin/transaksi.php?tab=galon');
    }
    $data = ['ukuran_liter' => $ukuran, 'harga_per_galon' => $harga, 'keterangan' => $ket];
}

$judul     = $id ? 'Edit Ukuran Galon' : 'Tambah Ukuran Galon';
$menuAktif = 'admin/transaksi.php';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <h1><?= e($judul) ?></h1>
    <a class="btn" href="<?= e(url('admin/transaksi.php?tab=galon')) ?>">Kembali</a>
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
                <label for="ukuran_liter">Ukuran (Liter)</label>
                <input id="ukuran_liter" name="ukuran_liter" type="number" min="1" max="100" required value="<?= e($data['ukuran_liter'] ?? '') ?>">
            </div>
            <div class="field">
                <label for="harga_per_galon">Harga per Galon (Rp)</label>
                <input id="harga_per_galon" name="harga_per_galon" type="number" min="500" step="100" required value="<?= e($data['harga_per_galon'] ?? '') ?>">
            </div>
        </div>
        <div class="field">
            <label for="keterangan">Keterangan</label>
            <input id="keterangan" name="keterangan" type="text" maxlength="100" value="<?= e($data['keterangan'] ?? '') ?>">
        </div>
        <div class="actions">
            <button class="btn btn-primary" type="submit">Simpan</button>
            <a class="btn" href="<?= e(url('admin/transaksi.php?tab=galon')) ?>">Batal</a>
        </div>
    </form>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
