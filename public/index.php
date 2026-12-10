<?php
// Beranda publik pelanggan: ringkasan antrian, daftar harga 4 ukuran galon, dan cara pesan.
require_once __DIR__ . '/../includes/auth.php';

$galon   = q('SELECT * FROM tabel_galon ORDER BY ukuran_liter ASC')->fetchAll();
$ringkas = q("SELECT
    COALESCE(SUM(status = 'antrian'), 0)      AS antrian,
    COALESCE(SUM(status = 'diproses'), 0)     AS diproses,
    COALESCE(SUM(status = 'siap_diantar'), 0) AS siap
FROM tabel_transaksi")->fetch();

$judul = 'Beranda';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Depot Air Minum RO GALON</h1>
        <p class="muted mb-0">Isi ulang air minum bersih untuk rumah dan usaha, pengantaran Gratis Ongkir.</p>
    </div>
    <div class="actions">
        <a class="btn" href="<?= e(url('public/monitoring.php')) ?>">Cek Antrian</a>
        <a class="btn btn-primary" href="<?= e(url('public/pesan.php')) ?>">Pesan Isi Ulang</a>
    </div>
</div>

<div class="stats">
    <div><b><?= (int) $ringkas['antrian'] ?></b><span>Dalam Antrian</span></div>
    <div><b><?= (int) $ringkas['diproses'] ?></b><span>Sedang Diproses</span></div>
    <div><b><?= (int) $ringkas['siap'] ?></b><span>Siap Diantar</span></div>
    <div><b>Rp 0</b><span>Biaya Antar (Gratis Ongkir)</span></div>
</div>

<div class="split">
    <section class="section">
        <div class="section-head"><h2>Daftar Harga Isi Ulang</h2></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Ukuran</th><th>Keterangan</th><th class="num">Harga</th></tr></thead>
                <tbody>
                <?php if (!$galon): ?>
                    <tr><td colspan="3" class="empty">Daftar ukuran galon belum tersedia.</td></tr>
                <?php endif; ?>
                <?php foreach ($galon as $g): ?>
                    <tr>
                        <td><strong><?= (int) $g['ukuran_liter'] ?> Liter</strong></td>
                        <td><?= e($g['keterangan'] ?: '-') ?></td>
                        <td class="num"><?= e(rupiah($g['harga_per_galon'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="section">
        <div class="section-head"><h2>Cara Pemesanan</h2></div>
        <ol class="steps">
            <li>Buka halaman <a href="<?= e(url('public/pesan.php')) ?>">Pesan Isi Ulang</a> tanpa perlu login.</li>
            <li>Isi nama, nomor HP, alamat, ukuran galon, jumlah, dan tipe pengambilan.</li>
            <li>Simpan nomor antrian harian Anda (contoh: <span class="tiket">RG-001</span>).</li>
            <li>Pantau proses pengisian dan pengantaran di halaman <a href="<?= e(url('public/monitoring.php')) ?>">Monitoring Antrian</a>.</li>
        </ol>
    </section>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
