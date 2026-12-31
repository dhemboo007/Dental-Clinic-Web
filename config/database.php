<?php
// ====== SESUAIKAN DENGAN LINGKUNGAN LOKAL ======
// XAMPP/Laragon default: user "root", password kosong.
define('DB_HOST', 'localhost');
define('DB_NAME', 'dental_clinic');
define('DB_USER', 'root');
define('DB_PASS', '');

// Alamat folder project setelah domain, tanpa slash di akhir.
// Contoh: http://localhost/Dental-Clinic-Web  ->  '/Dental-Clinic-Web'
// Jika project berada di root domain, isi ''.
define('BASE_URL', '/Dental-Clinic-Web');

define('ROOT_PATH', dirname(__DIR__));
define('SLOT_MINUTES', 30);          // durasi 1 slot janji temu
date_default_timezone_set('Asia/Jakarta');

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    exit('Koneksi database gagal. Periksa pengaturan di config/database.php.');
}
