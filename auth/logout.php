<?php
// Logout staf (wajib melalui POST + token CSRF).
require_once __DIR__ . '/../includes/auth.php';

if (is_post()) {
    cek_csrf();
    $_SESSION = [];
    session_destroy();
}
redirect('auth/login.php');
