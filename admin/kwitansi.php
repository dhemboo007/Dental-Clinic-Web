<?php
// Kwitansi / invoice yang dapat dicetak. Admin: semua. Pasien: hanya milik sendiri.
require_once __DIR__ . '/../includes/auth.php';
require_login(['admin', 'pasien']);
$pageTitle = 'Kwitansi';
$id = (int)($_GET['id'] ?? 0);

$sql = "SELECT pay.*, a.appointment_date, a.appointment_time, s.name AS service, up.name AS patient, p.medical_no, p.user_id AS patient_user, ud.name AS doctor
    FROM payments pay JOIN appointments a ON a.id = pay.appointment_id JOIN services s ON s.id = a.service_id
    JOIN patients p ON p.id = a.patient_id JOIN users up ON up.id = p.user_id
    JOIN doctors d ON d.id = a.doctor_id JOIN users ud ON ud.id = d.user_id WHERE pay.id = ?";
$q = $pdo->prepare($sql); $q->execute([$id]);
$r = $q->fetch();
if (!$r || (current_user()['role'] === 'pasien' && ((int)$r['patient_user'] !== current_user()['id'] || $r['status'] !== 'lunas'))) {
    http_response_code(404);
    exit('Kwitansi tidak ditemukan.');
}
$paid = $r['status'] === 'lunas';
require __DIR__ . '/../includes/header.php';
?>
<div class="receipt">
  <div class="head">
    <div><h2 style="margin:0">Dental<span style="color:var(--primary)">Clinic</span></h2>
      <span class="muted">Jl. Contoh No. 123, Jakarta &middot; (021) 5550-1234</span></div>
    <div class="right"><strong><?= $paid ? 'KWITANSI' : 'INVOICE' ?></strong><br><?= e($r['invoice_number']) ?></div>
  </div>
  <dl>
    <dt>Pasien</dt><dd><?= e($r['patient']) ?> (<?= e($r['medical_no']) ?>)</dd>
    <dt>Layanan</dt><dd><?= e($r['service']) ?></dd>
    <dt>Dokter</dt><dd><?= e($r['doctor']) ?></dd>
    <dt>Tanggal perawatan</dt><dd><?= tgl_id($r['appointment_date']) ?>, <?= jam($r['appointment_time']) ?></dd>
    <dt>Status</dt><dd><?= status_badge($r['status']) ?></dd>
    <?php if ($paid): ?>
      <dt>Metode bayar</dt><dd><?= e(ucfirst((string)$r['method'])) ?></dd>
      <dt>Dibayar pada</dt><dd><?= tgl_id($r['paid_at']) ?>, <?= jam(substr((string)$r['paid_at'], 11)) ?></dd>
    <?php endif; ?>
  </dl>
  <div class="total">Total: <?= rupiah($r['amount']) ?></div>
  <p class="center no-print mt"><button class="btn" type="button" data-print>Cetak</button></p>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
