<?php
// Papan monitoring antrian publik 3 kolom dan pencarian kode antrian (RG-001).
require_once __DIR__ . '/../includes/auth.php';

$hariIni = date('Y-m-d');
$kode    = strtoupper(get('kode'));
$hasil   = null;

if ($kode !== '') {
    $hasil = q(
        'SELECT t.*, p.nama, g.ukuran_liter
         FROM tabel_transaksi t
         JOIN tabel_pelanggan p ON p.id = t.pelanggan_id
         JOIN tabel_galon g ON g.id = t.galon_id
         WHERE t.kode_transaksi = ?
         ORDER BY (t.tanggal_masuk = ?) DESC, t.id DESC LIMIT 1',
        [$kode, $hariIni]
    )->fetch() ?: false;
}

$ambilKolom = fn (string $st) => q(
    'SELECT t.kode_transaksi, t.jumlah_galon, t.tipe_pengambilan, p.nama, g.ukuran_liter
     FROM tabel_transaksi t
     JOIN tabel_pelanggan p ON p.id = t.pelanggan_id
     JOIN tabel_galon g ON g.id = t.galon_id
     WHERE t.status = ? ORDER BY t.id ASC LIMIT 50',
    [$st]
)->fetchAll();

$kolom = [
    'Antrian'      => $ambilKolom('antrian'),
    'Diproses'     => $ambilKolom('diproses'),
    'Siap Diantar' => $ambilKolom('siap_diantar'),
];

$judul = 'Monitoring Antrian';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Monitoring Antrian</h1>
        <p class="muted mb-0">Status antrian pukul <?= e(date('H:i')) ?></p>
    </div>
    <a class="btn" href="<?= e(url('public/monitoring.php' . ($kode !== '' ? '?kode=' . urlencode($kode) : ''))) ?>">Refresh</a>
</div>

<section class="section">
    <form class="filter" method="get">
        <div class="field">
            <label for="kode">Cari Nomor Antrian</label>
            <input id="kode" name="kode" type="search" maxlength="20" value="<?= e($kode) ?>" placeholder="Contoh: RG-001">
        </div>
        <button class="btn btn-primary" type="submit">Cari</button>
        <?php if ($kode !== ''): ?>
            <a class="btn" href="<?= e(url('public/monitoring.php')) ?>">Reset</a>
        <?php endif; ?>
    </form>

    <?php if ($hasil === false): ?>
        <div class="alert alert-error">Nomor antrian "<?= e($kode) ?>" tidak ditemukan.</div>
    <?php elseif (is_array($hasil)): ?>
        <div class="alert">
            <span class="tiket"><?= e($hasil['kode_transaksi']) ?></span> &middot;
            <?= e(mb_substr($hasil['nama'], 0, 2) . '***') ?> &middot;
            <?= (int) $hasil['ukuran_liter'] ?>L x <?= (int) $hasil['jumlah_galon'] ?> galon &middot;
            <?= e(TIPE[$hasil['tipe_pengambilan']]) ?> &middot;
            Total <strong><?= e(rupiah($hasil['total_bayar'])) ?></strong> &middot;
            <?= badge($hasil['status']) ?>
        </div>
    <?php endif; ?>
</section>

<section class="section">
    <div class="board">
        <?php foreach ($kolom as $namaKolom => $daftar): ?>
            <div>
                <div class="section-head">
                    <h2><?= e($namaKolom) ?></h2>
                    <span class="muted"><?= count($daftar) ?></span>
                </div>
                <?php if (!$daftar): ?>
                    <p class="empty">Belum ada antrian.</p>
                <?php else: ?>
                    <ul class="list">
                        <?php foreach ($daftar as $d): ?>
                            <li class="<?= $d['kode_transaksi'] === $kode ? 'sorot' : '' ?>">
                                <span>
                                    <span class="tiket"><?= e($d['kode_transaksi']) ?></span>
                                    <small class="muted"> &middot; <?= e(mb_substr($d['nama'], 0, 2) . '***') ?></small>
                                </span>
                                <small><?= (int) $d['ukuran_liter'] ?>L x <?= (int) $d['jumlah_galon'] ?></small>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
