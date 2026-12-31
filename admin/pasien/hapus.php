<?php
require_once __DIR__ . '/../../includes/auth.php';
require_login(['admin']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $s = $pdo->prepare('SELECT user_id FROM patients WHERE id = ?');
    $s->execute([(int)($_POST['id'] ?? 0)]);
    $uid = $s->fetchColumn();
    if ($uid) {
        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$uid]);   // patients & janji temu ikut terhapus (CASCADE)
        set_flash('Pasien dihapus.');
    } else {
        set_flash('Pasien tidak ditemukan.', 'error');
    }
}
redirect('admin/pasien/index.php');
