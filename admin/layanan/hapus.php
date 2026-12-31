<?php
require_once __DIR__ . '/../../includes/auth.php';
require_login(['admin']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->prepare('DELETE FROM services WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
        set_flash('Layanan dihapus.');
    } catch (PDOException $ex) {
        set_flash('Layanan sudah dipakai di janji temu dan tidak dapat dihapus. Nonaktifkan saja lewat menu Ubah.', 'error');
    }
}
redirect('admin/layanan/index.php');
