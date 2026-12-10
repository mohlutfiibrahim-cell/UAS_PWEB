<?php
// Halaman cetak struk pesanan khusus Karyawan (hanya dapat dicetak sebelum pengantaran).
require_once __DIR__ . '/../includes/auth.php';
$karyawan = wajib_role('karyawan');

$id  = (int) get('id');
$trx = $id > 0 ? q(
    'SELECT t.*, p.nama, p.no_hp, p.alamat, g.ukuran_liter, g.harga_per_galon
     FROM tabel_transaksi t
     JOIN tabel_pelanggan p ON p.id = t.pelanggan_id
     JOIN tabel_galon g ON g.id = t.galon_id
     WHERE t.id = ?',
    [$id]
)->fetch() : null;

if (!$trx) {
    flash('error', 'Data pesanan tidak ditemukan.');
    redirect('karyawan/dashboard.php');
}

if (!in_array($trx['status'], ['antrian', 'diproses', 'siap_diantar'], true)) {
    flash('error', 'Struk hanya dapat dicetak sebelum pengantaran.');
    redirect('karyawan/dashboard.php');
}

$css = __DIR__ . '/../assets/css/style.css';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Struk <?= e($trx['kode_transaksi']) ?> | RO GALON</title>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>?v=<?= (int) @filemtime($css) ?>">
</head>
<body>
<div class="struk-page">
    <header class="page-head no-print">
        <p class="mb-0">Tekan <strong>Ctrl + P</strong> untuk mencetak struk sebelum pengantaran.</p>
        <a class="btn" href="<?= e(url('karyawan/dashboard.php')) ?>">Kembali</a>
    </header>

    <main>
        <section class="struk-box">
            <div class="struk-head">
                <h1>RO GALON</h1>
                <p class="muted mb-0">Struk Antrian &amp; Pengantaran &middot; <?= e(tanggal($trx['tanggal_masuk'])) ?></p>
                <div class="tiket-besar"><?= e($trx['kode_transaksi']) ?></div>
            </div>

            <div class="table-wrap">
                <table>
                    <tbody>
                    <tr><th>No. Antrian</th><td><strong><?= e($trx['kode_transaksi']) ?></strong></td></tr>
                    <tr><th>Nama Pelanggan</th><td><strong><?= e($trx['nama']) ?></strong></td></tr>
                    <tr><th>Nomor Telepon</th><td><?= e($trx['no_hp']) ?></td></tr>
                    <tr><th>Alamat Pelanggan</th><td><?= e($trx['alamat']) ?></td></tr>
                    <tr><th>Pesanan</th><td><?= (int) $trx['ukuran_liter'] ?> Liter x <?= (int) $trx['jumlah_galon'] ?> galon (<?= e(rupiah($trx['harga_per_galon'])) ?>/galon)</td></tr>
                    <tr><th>Pengambilan</th><td><?= e(TIPE[$trx['tipe_pengambilan']]) ?></td></tr>
                    <tr><th>Total Tagihan</th><td class="struk-total"><strong><?= e(rupiah($trx['total_bayar'])) ?></strong></td></tr>
                    </tbody>
                </table>
            </div>

            <p class="muted mt-2 mb-0"><small>Petugas: <?= e($karyawan['nama_lengkap']) ?> &middot; Dicetak: <?= e(tanggal(date('Y-m-d')) . ' ' . date('H:i')) ?></small></p>
        </section>
    </main>

    <footer class="footer">&copy; 2026 RO GALON.</footer>
</div>
</body>
</html>
