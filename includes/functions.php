<?php
// Fungsi bantu yang dipakai semua halaman: query, output aman, format, dan aturan bisnis.
if (!defined('RG_APP')) { http_response_code(403); exit; }

const STATUS = [
    'antrian'       => 'Antrian',
    'diproses'      => 'Diproses',
    'selesai'       => 'Selesai',
    'siap_diantar'  => 'Siap Diantar',
    'sudah_diantar' => 'Sudah Diantar',
];
const TIPE = ['ambil_sendiri' => 'Ambil Sendiri', 'delivery' => 'Delivery (Gratis Ongkir)'];
const ROLE = ['admin' => 'Admin', 'karyawan' => 'Karyawan'];

/** Jalankan query dengan prepared statement (mencegah SQL Injection). */
function q(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

/** Amankan teks sebelum ditampilkan di HTML (mencegah XSS). */
function e($nilai): string
{
    return htmlspecialchars((string) $nilai, ENT_QUOTES, 'UTF-8');
}

/** Alamat halaman di dalam proyek, contoh: url('admin/dashboard.php'). */
function url(string $path = ''): string
{
    static $base = null;
    if ($base === null) {
        $root = str_replace('\\', '/', dirname(__DIR__));
        $file = str_replace('\\', '/', $_SERVER['SCRIPT_FILENAME'] ?? '');
        $name = $_SERVER['SCRIPT_NAME'] ?? '';
        $rel  = stripos($file, $root . '/') === 0 ? substr($file, strlen($root)) : '';
        $base = ($rel !== '' && strcasecmp(substr($name, -strlen($rel)), $rel) === 0)
            ? substr($name, 0, -strlen($rel))
            : '/' . basename($root);
    }
    return rtrim($base, '/') . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
}

/** Ambil isian form (POST). Password dibaca tanpa trim agar spasi tetap dihitung. */
function input(string $key, bool $trim = true): string
{
    $v = $_POST[$key] ?? '';
    return is_string($v) ? ($trim ? trim($v) : $v) : '';
}

/** Ambil parameter alamat (GET). */
function get(string $key): string
{
    $v = $_GET[$key] ?? '';
    return is_string($v) ? trim($v) : '';
}

/** Pesan singkat yang tampil sekali setelah redirect (pola Post-Redirect-Get). */
function flash(string $tipe, string $pesan): void
{
    $_SESSION['flash'][] = [$tipe, $pesan];
}

function ambil_flash(): array
{
    $pesan = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $pesan;
}

function rupiah($angka): string
{
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}

function tanggal(string $tgl): string
{
    $bulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $t = strtotime($tgl);
    return date('j', $t) . ' ' . $bulan[(int) date('n', $t)] . ' ' . date('Y', $t);
}

function badge(string $status): string
{
    return '<span class="badge badge-' . e($status) . '">' . e(STATUS[$status] ?? $status) . '</span>';
}

/** Langkah kerja karyawan berikutnya: [status_baru, label_tombol], atau null bila sudah selesai. */
function status_berikut(string $status, string $tipe): ?array
{
    return match ($status) {
        'antrian'      => ['diproses', 'Mulai Proses'],
        'diproses'     => $tipe === 'delivery' ? ['siap_diantar', 'Siap Diantar'] : ['selesai', 'Tandai Selesai'],
        'siap_diantar' => ['sudah_diantar', 'Selesai Antar'],
        default        => null,
    };
}

/** Kode antrian harian: hitung transaksi hari itu + 1, jadi RG-001, RG-002, dan mulai lagi besok. */
function kode_baru(string $tanggal): string
{
    $n    = (int) q('SELECT COUNT(*) FROM tabel_transaksi WHERE tanggal_masuk = ?', [$tanggal])->fetchColumn();
    $kode = '';
    do {
        $kode = 'RG-' . str_pad((string) ++$n, 3, '0', STR_PAD_LEFT);
    } while (q('SELECT 1 FROM tabel_transaksi WHERE tanggal_masuk = ? AND kode_transaksi = ?', [$tanggal, $kode])->fetchColumn());
    return $kode;
}

/** Riwayat transaksi sesuai filter GET (cari, status, tanggal). Dipakai halaman transaksi dan cetak. */
function filter_transaksi(): array
{
    $f = ['q' => get('q'), 'status' => get('status'), 'tanggal' => get('tanggal')];
    $where = [];
    $params = [];

    if ($f['q'] !== '') {
        $where[] = '(t.kode_transaksi LIKE ? OR p.nama LIKE ?)';
        array_push($params, '%' . $f['q'] . '%', '%' . $f['q'] . '%');
    }
    if (isset(STATUS[$f['status']])) {
        $where[] = 't.status = ?';
        $params[] = $f['status'];
    } else {
        $f['status'] = '';
    }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['tanggal'])) {
        $where[] = 't.tanggal_masuk = ?';
        $params[] = $f['tanggal'];
    } else {
        $f['tanggal'] = '';
    }

    $sql = 'SELECT t.*, p.nama, p.no_hp, g.ukuran_liter, u.nama_lengkap AS kurir
            FROM tabel_transaksi t
            JOIN tabel_pelanggan p ON p.id = t.pelanggan_id
            JOIN tabel_galon g ON g.id = t.galon_id
            LEFT JOIN tabel_users u ON u.id = t.karyawan_id'
        . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
        . ' ORDER BY t.tanggal_masuk DESC, t.id DESC';

    return [q($sql, $params)->fetchAll(), $f];
}
