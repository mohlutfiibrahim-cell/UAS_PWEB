<?php
// Dashboard Admin: ringkasan harian, grafik garis SVG mingguan, dan data users.
require_once __DIR__ . '/../includes/auth.php';

$admin   = wajib_role('admin');
$hariIni = date('Y-m-d');

if (is_post()) {
    cek_csrf();
    $aksi = input('aksi');
    $id   = (int) input('id');

    if ($aksi === 'hapus_user' && $id > 0) {
        $jmlAdmin = (int) q("SELECT COUNT(*) FROM tabel_users WHERE role = 'admin'")->fetchColumn();
        $target   = q('SELECT role FROM tabel_users WHERE id = ?', [$id])->fetch();
        if ($id === (int) $admin['id']) {
            flash('error', 'Akun yang sedang dipakai login tidak dapat dihapus.');
        } elseif ($target && $target['role'] === 'admin' && $jmlAdmin <= 1) {
            flash('error', 'Minimal harus ada satu akun Admin.');
        } else {
            q('DELETE FROM tabel_users WHERE id = ?', [$id]);
            flash('success', 'Akun user berhasil dihapus.');
        }
        redirect('admin/dashboard.php#users');
    }
}

// 1. Ringkasan angka hari ini
$harian = q(
    'SELECT COALESCE(SUM(jumlah_galon), 0) AS galon, COALESCE(SUM(total_bayar), 0) AS omzet
     FROM tabel_transaksi WHERE tanggal_masuk = ?',
    [$hariIni]
)->fetch();

$antri = q(
    "SELECT COALESCE(SUM(status IN ('antrian','diproses')), 0) AS aktif,
            COALESCE(SUM(status = 'siap_diantar'), 0) AS siap
     FROM tabel_transaksi"
)->fetch();

$kurirSiap = q("SELECT nama_lengkap FROM tabel_users WHERE role = 'karyawan' AND status_ready = 1 ORDER BY nama_lengkap")->fetchAll(PDO::FETCH_COLUMN);

// 2. Data grafik garis penjualan 7 hari (Senin s/d Minggu)
$opsiPeriode = ['minggu_ini' => 'Minggu Ini', 'minggu_lalu' => 'Minggu Lalu', '2_minggu_lalu' => '2 Minggu Lalu'];
$periode     = isset($opsiPeriode[get('periode')]) ? get('periode') : 'minggu_ini';
$mundur      = ['minggu_ini' => 0, 'minggu_lalu' => 7, '2_minggu_lalu' => 14][$periode];

$tglAcuan = new DateTimeImmutable('today');
$senin    = $tglAcuan->modify('-' . ((int) $tglAcuan->format('N') - 1 + $mundur) . ' days');
$minggu   = $senin->modify('+6 days');

$penjualan = q(
    'SELECT tanggal_masuk, SUM(jumlah_galon) AS total
     FROM tabel_transaksi WHERE tanggal_masuk BETWEEN ? AND ? GROUP BY tanggal_masuk',
    [$senin->format('Y-m-d'), $minggu->format('Y-m-d')]
)->fetchAll(PDO::FETCH_KEY_PAIR);

$namaHari = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
$titik    = [];
for ($i = 0; $i < 7; $i++) {
    $d       = $senin->modify("+$i days");
    $titik[] = ['hari' => $namaHari[$i], 'tgl' => $d->format('d/m'), 'nilai' => (int) ($penjualan[$d->format('Y-m-d')] ?? 0)];
}
$maksData  = max(array_column($titik, 'nilai'));
$langkah   = $maksData > 0 ? max(1, (int) ceil($maksData / 3)) : 2;
$skalaAtas = $langkah * 3;

// 3. Data users
$users    = q('SELECT * FROM tabel_users ORDER BY role ASC, nama_lengkap ASC')->fetchAll();
$konfUser = (int) get('konf_user');

$judul = 'Dashboard Admin';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div>
        <h1>Dashboard</h1>
        <p class="muted mb-0"><?= e(tanggal($hariIni)) ?><?= $kurirSiap ? ' · Kurir siap: ' . e(implode(', ', $kurirSiap)) : '' ?></p>
    </div>
    <a class="btn btn-primary" href="<?= e(url('admin/transaksi_form.php')) ?>">+ Transaksi Baru</a>
</div>

<div class="stats">
    <div><b><?= (int) $harian['galon'] ?></b><span>Galon Hari Ini</span></div>
    <div><b><?= e(rupiah($harian['omzet'])) ?></b><span>Pendapatan Hari Ini</span></div>
    <div><b><?= (int) $antri['aktif'] ?></b><span>Antrian &amp; Diproses</span></div>
    <div><b><?= (int) $antri['siap'] ?></b><span>Siap Diantar</span></div>
    <div><b><?= count($kurirSiap) ?></b><span>Kurir Siap Antar</span></div>
</div>

<!-- Grafik Garis SVG Murni (tanpa JavaScript) -->
<section class="section">
    <div class="section-head">
        <div>
            <h2>Grafik Penjualan Mingguan</h2>
            <small class="muted"><?= e(tanggal($senin->format('Y-m-d')) . ' - ' . tanggal($minggu->format('Y-m-d'))) ?> (Total: <?= array_sum(array_column($titik, 'nilai')) ?> galon)</small>
        </div>
        <form class="actions" method="get">
            <label for="periode" class="muted">Periode</label>
            <select id="periode" name="periode">
                <?php foreach ($opsiPeriode as $k => $lbl): ?>
                    <option value="<?= e($k) ?>"<?= $periode === $k ? ' selected' : '' ?>><?= e($lbl) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn" type="submit">Tampilkan</button>
        </form>
    </div>

    <?php
    $kiri = 48; $atas = 18; $lebarPlot = 724; $tinggiPlot = 186; $dasar = $atas + $tinggiPlot;
    $poin = [];
    foreach ($titik as $i => $t) {
        $x      = round($kiri + ($lebarPlot / 7) * ($i + 0.5), 1);
        $y      = round($dasar - ($t['nilai'] / $skalaAtas) * $tinggiPlot, 1);
        $poin[] = [$x, $y, $t];
    }
    ?>
    <svg class="grafik" viewBox="0 0 800 255" role="img" aria-label="Grafik garis penjualan galon 7 hari">
        <?php for ($s = 0; $s <= 3; $s++):
            $nilaiSumbu = $s * $langkah;
            $yGrid      = round($dasar - ($nilaiSumbu / $skalaAtas) * $tinggiPlot, 1);
        ?>
            <line class="<?= $s === 0 ? 'dasar' : 'grid' ?>" x1="<?= $kiri ?>" y1="<?= $yGrid ?>" x2="<?= $kiri + $lebarPlot ?>" y2="<?= $yGrid ?>"/>
            <text x="<?= $kiri - 10 ?>" y="<?= $yGrid + 4 ?>" text-anchor="end"><?= $nilaiSumbu ?></text>
        <?php endfor; ?>

        <polyline class="garis" points="<?= implode(' ', array_map(fn ($p) => "$p[0],$p[1]", $poin)) ?>"/>

        <?php foreach ($poin as [$x, $y, $t]): ?>
            <circle class="titik" cx="<?= $x ?>" cy="<?= $y ?>" r="3.5"><title><?= e($t['hari'] . ': ' . $t['nilai'] . ' galon') ?></title></circle>
            <text x="<?= $x ?>" y="<?= $dasar + 22 ?>" text-anchor="middle"><?= e($t['hari']) ?></text>
            <text x="<?= $x ?>" y="<?= $dasar + 38 ?>" text-anchor="middle" class="kosong"><?= e($t['tgl']) ?></text>
        <?php endforeach; ?>

        <?php if ($maksData === 0): ?>
            <text class="kosong" x="<?= $kiri + $lebarPlot / 2 ?>" y="<?= $atas + $tinggiPlot / 2 ?>" text-anchor="middle">Belum ada data penjualan pada periode ini</text>
        <?php endif; ?>
    </svg>
</section>

<!-- Tabel Manajemen Users -->
<section class="section" id="users">
    <div class="section-head">
        <h2>Users &amp; Karyawan</h2>
        <a class="btn btn-sm" href="<?= e(url('admin/users_form.php')) ?>">+ Tambah User</a>
    </div>

    <div class="table-wrap">
        <table>
            <thead><tr><th>Nama Lengkap</th><th>Username</th><th>Role</th><th>Status Kurir</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($users as $usr): ?>
                <tr>
                    <td><strong><?= e($usr['nama_lengkap']) ?></strong></td>
                    <td>@<?= e($usr['username']) ?></td>
                    <td><?= e(ROLE[$usr['role']]) ?></td>
                    <td>
                        <?php if ($usr['role'] === 'karyawan'): ?>
                            <span class="badge <?= $usr['status_ready'] ? 'badge-ready' : 'badge-off' ?>"><?= $usr['status_ready'] ? 'Siap Antar' : 'Tidak Siap' ?></span>
                        <?php else: ?>-<?php endif; ?>
                    </td>
                    <td>
                        <div class="actions">
                            <a class="btn btn-sm" href="<?= e(url('admin/users_form.php?id=' . (int) $usr['id'])) ?>">Edit</a>
                            <?php if ((int) $usr['id'] !== (int) $admin['id']): ?>
                                <?php if ($konfUser === (int) $usr['id']): ?>
                                    <form class="inline" method="post"><?= csrf_field() ?>
                                        <input type="hidden" name="aksi" value="hapus_user">
                                        <input type="hidden" name="id" value="<?= (int) $usr['id'] ?>">
                                        <button class="btn btn-sm btn-danger" type="submit">Ya, Hapus</button>
                                    </form>
                                    <a class="btn btn-sm" href="<?= e(url('admin/dashboard.php#users')) ?>">Batal</a>
                                <?php else: ?>
                                    <a class="btn btn-sm btn-danger" href="<?= e(url('admin/dashboard.php?konf_user=' . (int) $usr['id'] . '#users')) ?>">Hapus</a>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
