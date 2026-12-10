<?php
// Kerangka atas Portal SIAKAD RO GALON: Topbar Biru Akademik + Sidebar Gelap + Breadcrumb.
if (!defined('RG_APP')) { http_response_code(403); exit; }

$u = user();
$menu = match ($u['role'] ?? '') {
    'admin' => [
        'MENU UTAMA'  => ['admin/dashboard.php' => 'Dashboard Admin'],
        'OPERASIONAL' => ['admin/transaksi.php' => 'Transaksi & Galon'],
    ],
    'karyawan' => [
        'TUGAS DEPOT' => ['karyawan/dashboard.php' => 'Dashboard Tugas'],
    ],
    default => [
        'LAYANAN PELANGGAN' => [
            'public/index.php'      => 'Beranda Depot',
            'public/pesan.php'      => 'Pesan Isi Ulang',
            'public/monitoring.php' => 'Monitoring Antrian',
        ],
        'PORTAL STAF' => ['auth/login.php' => 'Login Staf'],
    ],
};

$judul     = isset($judul) && is_string($judul) ? $judul : 'RO GALON';
$menuAktif = isset($menuAktif) && is_string($menuAktif) ? $menuAktif : substr($_SERVER['SCRIPT_NAME'] ?? '', strlen(url()));

$inisial = 'PL';
if ($u) {
    $inisial = '';
    foreach (array_slice(preg_split('/\s+/', trim($u['nama_lengkap'])) ?: [], 0, 2) as $kata) {
        $inisial .= mb_strtoupper(mb_substr($kata, 0, 1));
    }
}
$css = __DIR__ . '/../assets/css/style.css';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul) ?> | RO GALON</title>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>?v=<?= (int) @filemtime($css) ?>">
</head>
<body>
<header class="siakad-topbar">
    <a class="topbar-brand" href="<?= e(url($u ? $u['role'] . '/dashboard.php' : 'public/index.php')) ?>">
        <span class="brand-mark" aria-hidden="true">RG</span>
        <span><strong>RO GALON</strong><small>Portal Depot Air</small></span>
    </a>

    <div class="topbar-bar">
        <span class="topbar-title">Sistem Informasi Depot Air Minum Isi Ulang</span>
        <div class="topbar-right">
            <span class="topbar-period"><?= e(tanggal(date('Y-m-d'))) ?></span>
            <?php if ($u): ?>
                <span class="topbar-user"><?= e($u['nama_lengkap']) ?> (<?= e(ROLE[$u['role']]) ?>)</span>
                <form class="inline" method="post" action="<?= e(url('auth/logout.php')) ?>">
                    <?= csrf_field() ?>
                    <button class="btn-topbar" type="submit">Logout</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</header>

<aside class="sidebar" aria-label="Sidebar navigasi">
    <div class="sidebar-user">
        <span class="avatar" aria-hidden="true"><?= e($inisial) ?></span>
        <div>
            <strong><?= e($u ? $u['nama_lengkap'] : 'Pelanggan Umum') ?></strong>
            <small><span class="dot-online" aria-hidden="true"></span> <?= e($u ? 'Aktif · ' . ROLE[$u['role']] : 'Akses Publik') ?></small>
        </div>
    </div>

    <nav aria-label="Menu utama">
        <?php foreach ($menu as $grup => $link): ?>
            <p class="nav-label"><?= e($grup) ?></p>
            <?php foreach ($link as $path => $label): ?>
                <a href="<?= e(url($path)) ?>"<?= strcasecmp($path, $menuAktif) === 0 ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </nav>
</aside>

<div class="content">
    <div class="breadcrumb-bar">
        <span class="crumb-title"><?= e($judul) ?></span>
        <span class="crumb-path">RO GALON &rsaquo; <?= e($judul) ?></span>
    </div>
    <main>
        <?php foreach (ambil_flash() as [$tipe, $pesan]): ?>
            <div class="alert alert-<?= $tipe === 'error' ? 'error' : 'success' ?>" role="status"><?= e($pesan) ?></div>
        <?php endforeach; ?>
