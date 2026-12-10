<?php
// Keamanan: header HTTP, session, login per role, dan token CSRF. Di-include paling awal oleh setiap halaman.
defined('RG_APP') || define('RG_APP', true);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

// script-src 'none': browser menolak semua JavaScript, sesuai aturan aplikasi tanpa JS
header("Content-Security-Policy: default-src 'self'; script-src 'none'; style-src 'self'; form-action 'self'; frame-ancestors 'none'");
header('X-Content-Type-Options: nosniff');

set_exception_handler(function (Throwable $e): void {
    error_log((string) $e);
    http_response_code(500);
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Terjadi Kesalahan | RO GALON</title></head>'
        . '<body><main><h1>Halaman belum bisa dibuka</h1><p>Pastikan MySQL di XAMPP aktif dan file database.sql sudah di-import, lalu muat ulang halaman.</p></main></body></html>';
});

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

/** Data user yang sedang login, atau null untuk tamu. */
function user(): ?array
{
    static $u = false;
    if ($u === false) {
        $u = empty($_SESSION['uid']) ? null
            : (q('SELECT id, username, nama_lengkap, role, status_ready FROM tabel_users WHERE id = ?', [$_SESSION['uid']])->fetch() ?: null);
    }
    return $u;
}

/** Batasi halaman untuk satu role, tamu diarahkan ke login, role lain ke dashboard miliknya. */
function wajib_role(string $role): array
{
    $u = user();
    if (!$u) {
        flash('error', 'Silakan login terlebih dahulu.');
        redirect('auth/login.php');
    }
    if ($u['role'] !== $role) {
        flash('error', 'Halaman tersebut bukan untuk akun Anda.');
        redirect($u['role'] . '/dashboard.php');
    }
    return $u;
}

/** Token CSRF tersembunyi, wajib ada di setiap form POST. */
function csrf_field(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return '<input type="hidden" name="csrf_token" value="' . e($_SESSION['csrf_token']) . '">';
}

function cek_csrf(): void
{
    $tokenSesi = (string) ($_SESSION['csrf_token'] ?? '');
    if ($tokenSesi === '' || !hash_equals($tokenSesi, input('csrf_token'))) {
        http_response_code(400);
        exit('Sesi formulir sudah kedaluwarsa. Kembali, muat ulang halaman, lalu kirim lagi.');
    }
}
