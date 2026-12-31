<?php
// Endpoint AJAX: GET ?doctor_id=1&date=2026-12-14[&exclude=ID] -> JSON {slots:[...]}
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json; charset=utf-8');

$u = current_user();
if (!$u || $u['role'] !== 'pasien') {
    http_response_code(401);
    echo json_encode(['slots' => [], 'message' => 'Silakan login sebagai pasien.']);
    exit;
}
$doctorId = (int)($_GET['doctor_id'] ?? 0);
$date = $_GET['date'] ?? '';
$exclude = (int)($_GET['exclude'] ?? 0);

$s = $pdo->prepare('SELECT id FROM doctors WHERE id = ? AND is_active = 1');
$s->execute([$doctorId]);
if (!$s->fetch()) { echo json_encode(['slots' => [], 'message' => 'Dokter tidak ditemukan.']); exit; }

$slots = get_available_slots($pdo, $doctorId, $date, $exclude);
echo json_encode([
    'slots' => $slots,
    'message' => $slots ? '' : 'Dokter tidak praktik atau semua jam penuh pada tanggal ini.',
]);
