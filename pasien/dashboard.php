<?php
require_once __DIR__ . '/../includes/auth.php';
require_login(['pasien']);
$pageTitle = 'Dashboard Pasien';
$p = patient_of_user($pdo, current_user()['id']);
$today = date('Y-m-d');

$q = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE patient_id = ? AND status IN ('pending','confirmed') AND appointment_date >= ?");
$q->execute([$p['id'], $today]); $upcoming = (int)$q->fetchColumn();
$q = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE patient_id = ? AND status = 'completed'");
$q->execute([$p['id']]); $done = (int)$q->fetchColumn();
$q = $pdo->prepare("SELECT COUNT(*) FROM payments pay JOIN appointments a ON a.id = pay.appointment_id WHERE a.patient_id = ? AND pay.status = 'belum_bayar'");
$q->execute([$p['id']]); $unpaid = (int)$q->fetchColumn();

$q = $pdo->prepare("SELECT a.*, s.name AS service, u.name AS doctor FROM appointments a
    JOIN services s ON s.id = a.service_id JOIN doctors d ON d.id = a.doctor_id JOIN users u ON u.id = d.user_id
    WHERE a.patient_id = ? AND a.status IN ('pending','confirmed') AND a.appointment_date >= ?
    ORDER BY a.appointment_date, a.appointment_time LIMIT 1");
$q->execute([$p['id'], $today]); $next = $q->fetch();
require __DIR__ . '/../includes/header.php';
?>
<h1>Halo, <?= e(current_user()['name']) ?></h1>
<p class="muted">No. rekam medis: <strong><?= e($p['medical_no']) ?></strong></p>

<div class="grid grid-3 mt">
  <div class="card stat"><div class="num"><?= $upcoming ?></div><div class="lbl">Janji temu mendatang</div></div>
  <div class="card stat"><div class="num"><?= $done ?></div><div class="lbl">Perawatan selesai</div></div>
  <div class="card stat"><div class="num"><?= $unpaid ?></div><div class="lbl">Tagihan belum dibayar</div></div>
</div>

<div class="card mt">
  <h2>Janji temu berikutnya</h2>
  <?php if ($next): ?>
    <p><strong><?= e(hari_id($next['appointment_date'])) ?>, <?= tgl_id($next['appointment_date']) ?></strong> pukul <?= jam($next['appointment_time']) ?><br>
       <?= e($next['service']) ?> dengan <?= e($next['doctor']) ?> <?= status_badge($next['status']) ?></p>
    <a class="btn btn-outline btn-sm" href="<?= url('pasien/janji-temu.php') ?>">Kelola janji temu</a>
  <?php else: ?>
    <p class="muted">Belum ada janji temu mendatang.</p>
    <a class="btn" href="<?= url('pasien/booking.php') ?>">Booking sekarang</a>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
