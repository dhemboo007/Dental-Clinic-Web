<?php
// Dipanggil di awal SETIAP halaman: memuat config, fungsi bantu, dan memulai session.
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';
$pdo->exec("SET time_zone = '+07:00'"); // CURDATE()/NOW() di view, procedure, dan trigger mengikuti WIB

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
csrf_check(); // semua request POST wajib membawa token CSRF
