<?php
// Form tambah / edit transaksi oleh Admin (Gratis Ongkir, total = harga x jumlah).
require_once __DIR__ . '/../includes/auth.php';
wajib_role('admin');

$id     = (int) (is_post() ? input('id') : get('id'));
$data   = $id > 0 ? q('SELECT * FROM tabel_transaksi WHERE id = ?', [$id])->fetch() : null;
$errors = [];

if ($id > 0 && !$data) {
    redirect('admin/transaksi.php');
}

$pelanggan = q('SELECT id, nama, no_hp FROM tabel_pelanggan ORDER BY nama ASC')->fetchAll();
$galon     = q('SELECT * FROM tabel_galon ORDER BY ukuran_liter ASC')->fetchAll();
$petaGalon = array_column($galon, null, 'id');
$karyawan  = q("SELECT id, nama_lengkap, status_ready FROM tabel_users WHERE role = 'karyawan' ORDER BY status_ready DESC, nama_lengkap")->fetchAll();

if (is_post()) {
    cek_csrf();
    $pid        = (int) input('pelanggan_id');
    $gid        = (int) input('galon_id');
    $jumlah     = (int) input('jumlah_galon');
    $tipe       = input('tipe_pengambilan');
    $tgl        = input('tanggal_masuk');
    $status     = input('status');
    $kid        = (int) input('karyawan_id') ?: null;
    $namaBaru   = input('nama_baru');
    $hpBaru     = preg_replace('/[\s\-]/', '', input('hp_baru')) ?? '';
    $alamatBaru = input('alamat_baru');

    if ($pid === 0 && !$id) {
        if (mb_strlen($namaBaru) < 3 || !preg_match('/^(\+62|62|0)8\d{7,12}$/', $hpBaru) || mb_strlen($alamatBaru) < 5) {
            $errors[] = 'Pilih pelanggan terdaftar, atau isi lengkap nama, HP, dan alamat pelanggan baru.';
        }
    } elseif (!q('SELECT 1 FROM tabel_pelanggan WHERE id = ?', [$pid])->fetchColumn()) {
        $errors[] = 'Pilih pelanggan terdaftar.';
    }

    if (!isset($petaGalon[$gid]))                 $errors[] = 'Pilih ukuran galon.';
    if ($jumlah < 1 || $jumlah > 100)             $errors[] = 'Jumlah galon 1-100.';
    if (!isset(TIPE[$tipe]))                      $errors[] = 'Tipe pengambilan tidak valid.';
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl)) $errors[] = 'Tanggal masuk tidak valid.';
    if (!isset(STATUS[$status]))                  $errors[] = 'Status pesanan tidak valid.';

    if (!$errors) {
        $total = (int) $petaGalon[$gid]['harga_per_galon'] * $jumlah;
        db()->beginTransaction();
        if ($pid === 0) {
            q('INSERT INTO tabel_pelanggan (nama, no_hp, alamat) VALUES (?, ?, ?)', [$namaBaru, $hpBaru, $alamatBaru]);
            $pid = (int) db()->lastInsertId();
        }
        if ($id > 0) {
            q('UPDATE tabel_transaksi SET pelanggan_id = ?, galon_id = ?, jumlah_galon = ?, tipe_pengambilan = ?,
               total_bayar = ?, status = ?, karyawan_id = ?, tanggal_masuk = ? WHERE id = ?',
              [$pid, $gid, $jumlah, $tipe, $total, $status, $kid, $tgl, $id]);
        } else {
            $kode = kode_baru($tgl);
            q('INSERT INTO tabel_transaksi (kode_transaksi, pelanggan_id, galon_id, jumlah_galon, tipe_pengambilan,
               total_bayar, status, karyawan_id, tanggal_masuk) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
              [$kode, $pid, $gid, $jumlah, $tipe, $total, $status, $kid, $tgl]);
        }
        db()->commit();
        flash('success', 'Transaksi berhasil disimpan.');
        redirect('admin/transaksi.php');
    }
    $data = ['pelanggan_id' => $pid, 'galon_id' => $gid, 'jumlah_galon' => $jumlah, 'tipe_pengambilan' => $tipe,
             'tanggal_masuk' => $tgl, 'status' => $status, 'karyawan_id' => $kid];
}

$judul     = $id ? 'Edit Transaksi' : 'Tambah Transaksi';
$menuAktif = 'admin/transaksi.php';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <h1><?= e($judul) ?></h1>
    <a class="btn" href="<?= e(url('admin/transaksi.php')) ?>">Kembali</a>
</div>

<section class="section">
    <?php if ($errors): ?>
        <div class="alert alert-error"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <form class="form" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $id ?>">

        <div class="field">
            <label for="pelanggan_id">Pelanggan Terdaftar</label>
            <select id="pelanggan_id" name="pelanggan_id">
                <option value="0"><?= $id ? 'Pilih pelanggan' : '+ Input Pelanggan Baru di bawah' ?></option>
                <?php foreach ($pelanggan as $p): ?>
                    <option value="<?= (int) $p['id'] ?>"<?= (int) ($data['pelanggan_id'] ?? 0) === (int) $p['id'] ? ' selected' : '' ?>>
                        <?= e($p['nama'] . ' (' . $p['no_hp'] . ')') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <?php if (!$id): ?>
            <div class="grid-2">
                <div class="field"><label for="nama_baru">Nama Baru (bila pelanggan baru)</label><input id="nama_baru" name="nama_baru" type="text" value="<?= e(input('nama_baru')) ?>"></div>
                <div class="field"><label for="hp_baru">No. HP Baru</label><input id="hp_baru" name="hp_baru" type="tel" value="<?= e(input('hp_baru')) ?>"></div>
            </div>
            <div class="field"><label for="alamat_baru">Alamat Baru</label><input id="alamat_baru" name="alamat_baru" type="text" value="<?= e(input('alamat_baru')) ?>"></div>
        <?php endif; ?>

        <div class="grid-2">
            <div class="field">
                <label for="galon_id">Ukuran Galon</label>
                <select id="galon_id" name="galon_id" required>
                    <option value="">Pilih ukuran</option>
                    <?php foreach ($galon as $g): ?>
                        <option value="<?= (int) $g['id'] ?>"<?= (int) ($data['galon_id'] ?? 0) === (int) $g['id'] ? ' selected' : '' ?>>
                            <?= (int) $g['ukuran_liter'] ?> Liter (<?= e(rupiah($g['harga_per_galon'])) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="jumlah_galon">Jumlah Galon</label>
                <input id="jumlah_galon" name="jumlah_galon" type="number" min="1" max="100" required value="<?= (int) ($data['jumlah_galon'] ?? 1) ?>">
            </div>
        </div>

        <div class="grid-2">
            <div class="field">
                <label for="tipe_pengambilan">Pengambilan</label>
                <select id="tipe_pengambilan" name="tipe_pengambilan">
                    <?php foreach (TIPE as $k => $lbl): ?>
                        <option value="<?= e($k) ?>"<?= ($data['tipe_pengambilan'] ?? 'ambil_sendiri') === $k ? ' selected' : '' ?>><?= e($lbl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="tanggal_masuk">Tanggal Masuk</label>
                <input id="tanggal_masuk" name="tanggal_masuk" type="date" required value="<?= e($data['tanggal_masuk'] ?? date('Y-m-d')) ?>">
            </div>
        </div>

        <div class="grid-2">
            <div class="field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <?php foreach (STATUS as $k => $lbl): ?>
                        <option value="<?= e($k) ?>"<?= ($data['status'] ?? 'antrian') === $k ? ' selected' : '' ?>><?= e($lbl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="karyawan_id">Kurir Pengantar (opsional)</label>
                <select id="karyawan_id" name="karyawan_id">
                    <option value="">Belum ditugaskan</option>
                    <?php foreach ($karyawan as $kr): ?>
                        <option value="<?= (int) $kr['id'] ?>"<?= (int) ($data['karyawan_id'] ?? 0) === (int) $kr['id'] ? ' selected' : '' ?>>
                            <?= e($kr['nama_lengkap'] . ($kr['status_ready'] ? ' (Siap)' : '')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="actions">
            <button class="btn btn-primary" type="submit">Simpan Transaksi</button>
            <a class="btn" href="<?= e(url('admin/transaksi.php')) ?>">Batal</a>
        </div>
    </form>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
