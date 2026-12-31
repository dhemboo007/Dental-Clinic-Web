<?php
require_once __DIR__ . '/../../includes/auth.php';
require_login(['admin']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo->prepare('DELETE FROM schedules WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
    set_flash('Jadwal dihapus.');
}
redirect('admin/jadwal/index.php');
