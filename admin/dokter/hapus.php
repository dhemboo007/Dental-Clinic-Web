<?php
require_once __DIR__ . '/../../includes/auth.php';
require_login(['admin']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $s = $pdo->prepare('SELECT user_id, photo FROM doctors WHERE id = ?');
    $s->execute([(int)($_POST['id'] ?? 0)]);
    $d = $s->fetch();
    if ($d) {
        try {
            $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$d['user_id']]);
            delete_upload($d['photo']);
            set_flash('Dokter dihapus.');
        } catch (PDOException $ex) {
            // FK RESTRICT: dokter masih punya janji temu / rekam medis
            set_flash('Dokter tidak dapat dihapus karena memiliki riwayat janji temu. Nonaktifkan saja lewat menu Ubah.', 'error');
        }
    }
}
redirect('admin/dokter/index.php');
