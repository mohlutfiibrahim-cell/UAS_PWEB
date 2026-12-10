<?php
// Dashboard Karyawan: toggle kesiapan kurir dan satu tabel gabungan tugas isi ulang & pengantaran.
require_once __DIR__ . '/../includes/auth.php';

$karyawan = wajib_role('karyawan');
$uid      = (int) $karyawan['id'];
$hariIni  = date('Y-m-d');

if (is_post()) {
    cek_csrf();
    $aksi = input('aksi');

    if ($aksi === 'toggle_ready') {
        $baru = $karyawan['status_ready'] ? 0 : 1;
        q('UPDATE tabel_users SET status_ready = ? WHERE id = ?', [$baru, $uid]);
        flash('success', 'Status diubah menjadi ' . ($baru ? 'Siap Antar' : 'Tidak Siap Antar') . '.');
        redirect('karyawan/dashboard.php');
    }

    if ($aksi === 'lanjut_status') {
        $id  = (int) input('id');
        $trx = q('SELECT id, kode_transaksi, status, tipe_pengambilan FROM tabel_transaksi WHERE id = ?', [$id])->fetch();
        $lanjut = $trx ? status_berikut($trx['status'], $trx['tipe_pengambilan']) : null;

        if ($lanjut) {
            [$statusBaru] = $lanjut;
            if ($statusBaru === 'sudah_diantar') {
                q('UPDATE tabel_transaksi SET status = ?, karyawan_id = ? WHERE id = ? AND status = ?', [$statusBaru, $uid, $id, $trx['status']]);
            } else {
                q('UPDATE tabel_transaksi SET status = ? WHERE id = ? AND status = ?', [$statusBaru, $id, $trx['status']]);
            }
            flash('success', 'Pesanan ' . $trx['kode_transaksi'] . ' diperbarui ke ' . STATUS[$statusBaru] . '.');
        }
        redirect('karyawan/dashboard.php');
    }
}

$tugas = q(
    "SELECT t.*, p.nama, p.no_hp, p.alamat, g.ukuran_liter
     FROM tabel_transaksi t
     JOIN tabel_pelanggan p ON p.id = t.pelanggan_id
     JOIN tabel_galon g ON g.id = t.galon_id
     WHERE t.status IN ('antrian', 'diproses', 'siap_diantar')
        OR (t.status = 'selesai' AND t.tanggal_masuk = ?)
     ORDER BY FIELD(t.status, 'siap_diantar', 'diproses', 'antrian', 'selesai'), t.id ASC",
    [$hariIni]
)->fetchAll();

$hitungStatus = array_count_values(array_column($tugas, 'status'));
$siap         = (bool) $karyawan['status_ready'];

$judul = 'Dashboard Tugas';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Dashboard Tugas</h1>
        <p class="muted mb-0">
            Status kurir Anda:
            <span class="badge <?= $siap ? 'badge-ready' : 'badge-off' ?>"><?= $siap ? 'Siap Antar' : 'Tidak Siap Antar' ?></span>
        </p>
    </div>
    <form class="actions" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="toggle_ready">
        <button class="btn <?= $siap ? '' : 'btn-primary' ?>" type="submit">
            <?= $siap ? 'Ubah ke Tidak Siap' : 'Ubah ke Siap Antar' ?>
        </button>
        <a class="btn" href="<?= e(url('karyawan/dashboard.php')) ?>">Refresh</a>
    </form>
</div>

<div class="stats">
    <div><b><?= (int) ($hitungStatus['antrian'] ?? 0) ?></b><span>Antrian</span></div>
    <div><b><?= (int) ($hitungStatus['diproses'] ?? 0) ?></b><span>Sedang Diproses</span></div>
    <div><b><?= (int) ($hitungStatus['siap_diantar'] ?? 0) ?></b><span>Siap Diantar</span></div>
</div>

<section class="section">
    <div class="section-head"><h2>Daftar Tugas Galon &amp; Pengantaran</h2></div>
    <div class="table-wrap">
        <table>
            <thead>
            <tr><th>Kode</th><th>Tanggal</th><th>Pelanggan</th><th>Alamat / Pengambilan</th><th>Pesanan</th><th class="num">Tagihan</th><th>Status</th><th>Aksi</th></tr>
            </thead>
            <tbody>
            <?php if (!$tugas): ?>
                <tr><td colspan="8" class="empty">Belum ada tugas pesanan saat ini.</td></tr>
            <?php endif; ?>
            <?php foreach ($tugas as $t):
                $aksiBerikut = status_berikut($t['status'], $t['tipe_pengambilan']);
                $bisaCetak   = in_array($t['status'], ['antrian', 'diproses', 'siap_diantar'], true);
            ?>
                <tr>
                    <td class="tiket"><?= e($t['kode_transaksi']) ?></td>
                    <td><?= e(tanggal($t['tanggal_masuk'])) ?></td>
                    <td><strong><?= e($t['nama']) ?></strong><br><small><?= e($t['no_hp']) ?></small></td>
                    <td>
                        <?php if ($t['tipe_pengambilan'] === 'delivery'): ?>
                            <strong>Delivery (Gratis Ongkir)</strong><br><small><?= e($t['alamat']) ?></small>
                        <?php else: ?>
                            <span class="muted">Ambil Sendiri di Depot</span>
                        <?php endif; ?>
                    </td>
                    <td><?= (int) $t['ukuran_liter'] ?>L x <?= (int) $t['jumlah_galon'] ?></td>
                    <td class="num"><?= e(rupiah($t['total_bayar'])) ?></td>
                    <td><?= badge($t['status']) ?></td>
                    <td>
                        <?php if ($aksiBerikut || $bisaCetak): ?>
                            <div class="actions">
                                <?php if ($aksiBerikut): ?>
                                    <form class="inline" method="post">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="aksi" value="lanjut_status">
                                        <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                                        <button class="btn btn-sm <?= $t['status'] === 'siap_diantar' ? 'btn-primary' : '' ?>" type="submit">
                                            <?= e($aksiBerikut[1]) ?>
                                        </button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($bisaCetak): ?>
                                    <a class="btn btn-sm" href="<?= e(url('karyawan/cetak_struk.php?id=' . (int) $t['id'])) ?>" target="_blank" rel="noopener">Cetak Struk</a>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <span class="muted">Selesai</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
