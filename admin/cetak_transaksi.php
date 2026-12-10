<?php
// Halaman cetak laporan hasil penjualan (tanpa sidebar, siap Ctrl + P -> Save as PDF).
require_once __DIR__ . '/../includes/auth.php';
$admin = wajib_role('admin');

[$daftar, $f] = filter_transaksi();
$totalGalon   = array_sum(array_column($daftar, 'jumlah_galon'));
$totalOmzet   = array_sum(array_column($daftar, 'total_bayar'));
$css          = __DIR__ . '/../assets/css/style.css';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Hasil Penjualan | RO GALON</title>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>?v=<?= (int) @filemtime($css) ?>">
</head>
<body>
<div class="print-page">
    <header class="page-head no-print">
        <p class="mb-0">Tekan <strong>Ctrl + P</strong> lalu pilih <strong>Save as PDF</strong> untuk menyimpan laporan hasil penjualan.</p>
        <a class="btn" href="<?= e(url('admin/transaksi.php')) ?>">Kembali</a>
    </header>

    <main>
        <section class="section">
            <h1>Laporan Hasil Penjualan RO GALON</h1>
            <p class="muted mb-0">Dicetak: <?= e(tanggal(date('Y-m-d')) . ' ' . date('H:i')) ?> oleh <?= e($admin['nama_lengkap']) ?></p>
        </section>

        <section class="section">
            <div class="table-wrap">
                <table>
                    <thead>
                    <tr><th>Tanggal</th><th>Pesanan</th><th>Pengambilan</th><th class="num">Total</th></tr>
                    </thead>
                    <tbody>
                    <?php if (!$daftar): ?>
                        <tr><td colspan="4" class="empty">Tidak ada data penjualan pada filter ini.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($daftar as $t): ?>
                        <tr>
                            <td><?= e(tanggal($t['tanggal_masuk'])) ?></td>
                            <td><?= (int) $t['ukuran_liter'] ?>L x <?= (int) $t['jumlah_galon'] ?></td>
                            <td><?= e(TIPE[$t['tipe_pengambilan']]) ?></td>
                            <td class="num"><?= e(rupiah($t['total_bayar'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                    <?php if ($daftar): ?>
                        <tfoot>
                        <tr>
                            <td>Total Penjualan</td>
                            <td><?= (int) $totalGalon ?> galon</td>
                            <td></td>
                            <td class="num"><?= e(rupiah($totalOmzet)) ?></td>
                        </tr>
                        </tfoot>
                    <?php endif; ?>
                </table>
            </div>
        </section>
    </main>

    <footer class="footer">&copy; 2026 RO GALON.</footer>
</div>
</body>
</html>
