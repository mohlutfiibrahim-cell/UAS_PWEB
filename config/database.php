<?php
// Koneksi database MySQL (XAMPP). Ubah DB_USER / DB_PASS bila MySQL Anda memakai password.
if (!defined('RG_APP')) { http_response_code(403); exit; }

date_default_timezone_set('Asia/Jakarta');

defined('DB_DSN') || define('DB_DSN', 'mysql:host=127.0.0.1;port=3306;dbname=db_ro_galon;charset=utf8mb4');
define('DB_USER', 'root');
define('DB_PASS', '');

function db(): PDO
{
    static $pdo = null;
    return $pdo ??= new PDO(DB_DSN, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
}
