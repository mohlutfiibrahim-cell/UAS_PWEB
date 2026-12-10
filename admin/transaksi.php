<?php
// Halaman Transaksi & Kelola Galon (digabung lewat tab GET tanpa JavaScript).
require_once __DIR__ . '/../includes/auth.php';
wajib_role('admin');

if (is_post()) {
    cek_csrf();
    $aksi = input('aksi');
    $id   = (int) input('id');

    if ($aksi === 'hapus_transaksi' && $id > 0) {
        q('DELETE FROM tabel_transaksi WHERE id = ?', [$id]);
        flash('success', 'Transaksi berhasil dihapus.');
        redirect('admin/transaksi.php');
    }

    if ($aksi === 'hapus_galon' && $id > 0) {
        $dipakai = (int) q('SELECT COUNT(*) FROM tabel_transaksi WHERE galon_id = ?', [$id])->fetchColumn();
        if ($dipakai > 0) {
            flash('error', 'Ukuran galon tidak bisa dihapus karena sudah dipakai transaksi.');
        } else {
            q('DELETE FROM tabel_galon WHERE id = ?', [$id]);
            flash('success', 'Ukuran galon berhasil dihapus.');
        }
        redirect('admin/transaksi.php?tab=galon');
    }
}

$tab = get('tab') === 'galon' ? 'galon' : 'transaksi';
[$daftarTrx, $f] = filter_transaksi();
$queryFilter     = array_filter($f, fn ($v) => $v !== '');
$daftarGalon     = q(
    'SELECT g.*, COALESCE(SUM(t.jumlah_galon), 0) AS terjual
     FROM tabel_galon g LEFT JOIN tabel_transaksi t ON t.galon_id = g.id
     GROUP BY g.id ORDER BY g.ukuran_liter ASC'
)->fetchAll();

$konfTrx   = (int) get('konf_trx');
$konfGalon = (int) get('konf_galon');

$judul = $tab === 'galon' ? 'Kelola Galon' : 'Transaksi';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Transaksi &amp; Galon</h1>
        <nav class="tabs" aria-label="Pilihan bagian">
            <a href="<?= e(url('admin/transaksi.php')) ?>"<?= $tab === 'transaksi' ? ' aria-current="page"' : '' ?>>Riwayat Transaksi</a>
            <a href="<?= e(url('admin/transaksi.php?tab=galon')) ?>"<?= $tab === 'galon' ? ' aria-current="page"' : '' ?>>Kelola Galon</a>
        </nav>
    </div>
    <div class="actions">
        <?php if ($tab === 'transaksi'): ?>
            <a class="btn" href="<?= e(url('admin/cetak_transaksi.php' . ($queryFilter ? '?' . http_build_query($queryFilter) : ''))) ?>" target="_blank" rel="noopener">Cetak PDF</a>
            <a class="btn btn-primary" href="<?= e(url('admin/transaksi_form.php')) ?>">+ Tambah Transaksi</a>
        <?php else: ?>
            <a class="btn btn-primary" href="<?= e(url('admin/galon_form.php')) ?>">+ Tambah Ukuran</a>
        <?php endif; ?>
    </div>
</div>

<?php if ($tab === 'transaksi'): ?>
    <section class="section">
        <form class="filter" method="get">
            <div class="field">
                <label for="q">Kode / Nama Pelanggan</label>
                <input id="q" name="q" type="search" value="<?= e($f['q']) ?>" placeholder="RG-001 atau nama">
            </div>
            <div class="field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">Semua Status</option>
                    <?php foreach (STATUS as $k => $lbl): ?>
                        <option value="<?= e($k) ?>"<?= $f['status'] === $k ? ' selected' : '' ?>><?= e($lbl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="tanggal">Tanggal</label>
                <input id="tanggal" name="tanggal" type="date" value="<?= e($f['tanggal']) ?>">
            </div>
            <button class="btn" type="submit">Filter</button>
            <?php if ($queryFilter): ?><a class="btn" href="<?= e(url('admin/transaksi.php')) ?>">Reset</a><?php endif; ?>
        </form>

        <div class="table-wrap">
            <table>
                <thead><tr><th>Kode</th><th>Tanggal</th><th>Pelanggan</th><th>Pesanan</th><th>Pengambilan</th><th class="num">Total</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                <?php if (!$daftarTrx): ?>
                    <tr><td colspan="8" class="empty">Belum ada data transaksi.</td></tr>
                <?php endif; ?>
                <?php foreach ($daftarTrx as $t): ?>
                    <tr>
                        <td class="tiket"><?= e($t['kode_transaksi']) ?></td>
                        <td><?= e(tanggal($t['tanggal_masuk'])) ?></td>
                        <td><strong><?= e($t['nama']) ?></strong><br><small><?= e($t['no_hp']) ?></small></td>
                        <td><?= (int) $t['ukuran_liter'] ?>L x <?= (int) $t['jumlah_galon'] ?></td>
                        <td><?= e(TIPE[$t['tipe_pengambilan']]) ?></td>
                        <td class="num"><strong><?= e(rupiah($t['total_bayar'])) ?></strong></td>
                        <td><?= badge($t['status']) ?><?= $t['kurir'] ? '<br><small>' . e($t['kurir']) . '</small>' : '' ?></td>
                        <td>
                            <div class="actions">
                                <a class="btn btn-sm" href="<?= e(url('admin/transaksi_form.php?id=' . (int) $t['id'])) ?>">Edit</a>
                                <?php if ($konfTrx === (int) $t['id']): ?>
                                    <form class="inline" method="post"><?= csrf_field() ?>
                                        <input type="hidden" name="aksi" value="hapus_transaksi">
                                        <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                                        <button class="btn btn-sm btn-danger" type="submit">Ya, Hapus</button>
                                    </form>
                                    <a class="btn btn-sm" href="<?= e(url('admin/transaksi.php')) ?>">Batal</a>
                                <?php else: ?>
                                    <a class="btn btn-sm btn-danger" href="<?= e(url('admin/transaksi.php?' . http_build_query($queryFilter + ['konf_trx' => (int) $t['id']]))) ?>">Hapus</a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

<?php else: ?>
    <section class="section">
        <div class="table-wrap">
            <table>
                <thead><tr><th>Ukuran</th><th>Keterangan</th><th class="num">Harga / Galon</th><th class="num">Total Terjual</th><th>Aksi</th></tr></thead>
                <tbody>
                <?php if (!$daftarGalon): ?>
                    <tr><td colspan="5" class="empty">Belum ada data ukuran galon.</td></tr>
                <?php endif; ?>
                <?php foreach ($daftarGalon as $g): ?>
                    <tr>
                        <td><strong><?= (int) $g['ukuran_liter'] ?> Liter</strong></td>
                        <td><?= e($g['keterangan'] ?: '-') ?></td>
                        <td class="num"><?= e(rupiah($g['harga_per_galon'])) ?></td>
                        <td class="num"><?= (int) $g['terjual'] ?> galon</td>
                        <td>
                            <div class="actions">
                                <a class="btn btn-sm" href="<?= e(url('admin/galon_form.php?id=' . (int) $g['id'])) ?>">Edit</a>
                                <?php if ($konfGalon === (int) $g['id']): ?>
                                    <form class="inline" method="post"><?= csrf_field() ?>
                                        <input type="hidden" name="aksi" value="hapus_galon">
                                        <input type="hidden" name="id" value="<?= (int) $g['id'] ?>">
                                        <button class="btn btn-sm btn-danger" type="submit">Ya, Hapus</button>
                                    </form>
                                    <a class="btn btn-sm" href="<?= e(url('admin/transaksi.php?tab=galon')) ?>">Batal</a>
                                <?php else: ?>
                                    <a class="btn btn-sm btn-danger" href="<?= e(url('admin/transaksi.php?tab=galon&konf_galon=' . (int) $g['id'])) ?>">Hapus</a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
