<?php
// Form pemesanan pelanggan (satu halaman penuh, Gratis Ongkir, kode antrian harian RG-001).
require_once __DIR__ . '/../includes/auth.php';

$daftarGalon = q('SELECT * FROM tabel_galon ORDER BY ukuran_liter ASC')->fetchAll();
$petaGalon   = array_column($daftarGalon, null, 'id');
$errors      = [];

if (is_post()) {
    cek_csrf();
    $nama   = input('nama');
    $hp     = preg_replace('/[\s\-]/', '', input('no_hp'));
    $alamat = input('alamat');
    $gid    = (int) input('galon_id');
    $jumlah = (int) input('jumlah_galon');
    $tipe   = input('tipe_pengambilan');

    if (mb_strlen($nama) < 3)                         $errors[] = 'Nama lengkap minimal 3 karakter.';
    if (!preg_match('/^(\+62|62|0)8\d{7,12}$/', $hp)) $errors[] = 'Nomor HP tidak valid (contoh: 081234567890).';
    if (mb_strlen($alamat) < 5)                       $errors[] = 'Alamat lengkap minimal 5 karakter.';
    if (!isset($petaGalon[$gid]))                     $errors[] = 'Pilih ukuran galon yang tersedia.';
    if ($jumlah < 1 || $jumlah > 100)                 $errors[] = 'Jumlah galon harus antara 1 sampai 100.';
    if (!isset(TIPE[$tipe]))                          $errors[] = 'Pilih tipe pengambilan.';

    if (!$errors) {
        $g       = $petaGalon[$gid];
        $hariIni = date('Y-m-d');
        $total   = (int) $g['harga_per_galon'] * $jumlah;

        db()->beginTransaction();
        q('INSERT INTO tabel_pelanggan (nama, no_hp, alamat) VALUES (?, ?, ?)', [$nama, $hp, $alamat]);
        $pelangganId = (int) db()->lastInsertId();
        $kode        = kode_baru($hariIni);

        q('INSERT INTO tabel_transaksi (kode_transaksi, pelanggan_id, galon_id, jumlah_galon, tipe_pengambilan, total_bayar, tanggal_masuk)
           VALUES (?, ?, ?, ?, ?, ?, ?)', [$kode, $pelangganId, $gid, $jumlah, $tipe, $total, $hariIni]);
        db()->commit();

        $_SESSION['struk'] = [
            'kode'   => $kode,
            'nama'   => $nama,
            'hp'     => $hp,
            'alamat' => $alamat,
            'ukuran' => $g['ukuran_liter'],
            'harga'  => $g['harga_per_galon'],
            'jumlah' => $jumlah,
            'tipe'   => $tipe,
            'total'  => $total,
        ];
        redirect('public/pesan.php?sukses=1');
    }
}

$struk = (get('sukses') === '1' && !empty($_SESSION['struk'])) ? $_SESSION['struk'] : null;
$judul = 'Pesan Isi Ulang';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div>
        <h1><?= $struk ? 'Pesanan Berhasil Dibuat' : 'Pesan Isi Ulang Galon' ?></h1>
        <p class="muted mb-0"><?= $struk ? 'Simpan nomor antrian Anda untuk memantau pesanan' : 'Isi data di bawah ini, pengantaran ke rumah Gratis Ongkir' ?></p>
    </div>
</div>

<section class="section">
    <?php if ($struk): ?>
        <p class="muted mb-0">Nomor Antrian Hari Ini</p>
        <div class="tiket-besar"><?= e($struk['kode']) ?></div>

        <div class="table-wrap form">
            <table>
                <tbody>
                <tr><th>Nama Pelanggan</th><td><?= e($struk['nama']) ?> (<?= e($struk['hp']) ?>)</td></tr>
                <tr><th>Alamat</th><td><?= e($struk['alamat']) ?></td></tr>
                <tr><th>Pesanan</th><td><?= (int) $struk['ukuran'] ?> Liter x <?= (int) $struk['jumlah'] ?> galon (<?= e(rupiah($struk['harga'])) ?>/galon)</td></tr>
                <tr><th>Pengambilan</th><td><?= e(TIPE[$struk['tipe']]) ?></td></tr>
                <?php if ($struk['tipe'] === 'delivery'): ?>
                    <tr><th>Ongkos Kirim</th><td><strong>Gratis Ongkir</strong></td></tr>
                <?php endif; ?>
                <tr><th>Total Bayar</th><td><strong><?= e(rupiah($struk['total'])) ?></strong></td></tr>
                </tbody>
            </table>
        </div>

        <div class="actions mt-2">
            <a class="btn btn-primary" href="<?= e(url('public/monitoring.php?kode=' . urlencode($struk['kode']))) ?>">Pantau Antrian</a>
            <a class="btn" href="<?= e(url('public/pesan.php')) ?>">Buat Pesanan Baru</a>
        </div>

    <?php else: ?>
        <?php if ($errors): ?>
            <div class="alert alert-error"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>

        <form class="form" method="post">
            <?= csrf_field() ?>
            <div class="field">
                <label for="nama">Nama Lengkap</label>
                <input id="nama" name="nama" type="text" maxlength="100" required value="<?= e(input('nama')) ?>" placeholder="Contoh: Budi Santoso">
            </div>
            <div class="field">
                <label for="no_hp">No. HP / WhatsApp</label>
                <input id="no_hp" name="no_hp" type="tel" maxlength="20" required value="<?= e(input('no_hp')) ?>" placeholder="Contoh: 081234567890">
            </div>
            <div class="field">
                <label for="alamat">Alamat Lengkap</label>
                <textarea id="alamat" name="alamat" maxlength="500" required placeholder="Jalan, nomor rumah, RT/RW, patokan"><?= e(input('alamat')) ?></textarea>
            </div>
            <div class="grid-2">
                <div class="field">
                    <label for="galon_id">Pilih Ukuran Galon</label>
                    <select id="galon_id" name="galon_id" required>
                        <option value="">Pilih ukuran</option>
                        <?php foreach ($daftarGalon as $g): ?>
                            <option value="<?= (int) $g['id'] ?>"<?= (int) input('galon_id') === (int) $g['id'] ? ' selected' : '' ?>>
                                <?= (int) $g['ukuran_liter'] ?> Liter (<?= e(rupiah($g['harga_per_galon'])) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="jumlah_galon">Jumlah Galon</label>
                    <input id="jumlah_galon" name="jumlah_galon" type="number" min="1" max="100" required value="<?= e(input('jumlah_galon') ?: '1') ?>">
                </div>
            </div>
            <div class="field">
                <span class="label">Tipe Pengambilan</span>
                <div class="choice">
                    <?php $pilihTipe = input('tipe_pengambilan') ?: 'ambil_sendiri'; ?>
                    <?php foreach (TIPE as $k => $lbl): ?>
                        <label><input type="radio" name="tipe_pengambilan" value="<?= e($k) ?>"<?= $pilihTipe === $k ? ' checked' : '' ?>> <?= e($lbl) ?></label>
                    <?php endforeach; ?>
                </div>
            </div>
            <button class="btn btn-primary" type="submit">Buat Pesanan</button>
        </form>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
