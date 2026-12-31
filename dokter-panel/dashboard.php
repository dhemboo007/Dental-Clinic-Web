<?php
require_once __DIR__ . '/../includes/auth.php';
require_login(['dokter']);
$pageTitle = 'Jadwal Hari Ini';
$doc = doctor_of_user($pdo, current_user()['id']);
if (!$doc) exit('Profil dokter tidak ditemukan. Hubungi admin.');
$today = date('Y-m-d');

$q = $pdo->prepare("SELECT a.*, s.name AS service, u.name AS patient, p.medical_no FROM appointments a
    JOIN patients p ON p.id = a.patient_id JOIN users u ON u.id = p.user_id JOIN services s ON s.id = a.service_id
    WHERE a.doctor_id = ? AND a.appointment_date = ? AND a.status <> 'cancelled' ORDER BY a.appointment_time");
$q->execute([$doc['id'], $today]);
$rows = $q->fetchAll();

$q = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id = ? AND appointment_date > ? AND appointment_date <= ? AND status IN ('pending','confirmed')");
$q->execute([$doc['id'], $today, date('Y-m-d', strtotime('+7 days'))]); $week = (int)$q->fetchColumn();
$q = $pdo->prepare("SELECT COUNT(DISTINCT patient_id) FROM appointments WHERE doctor_id = ? AND status = 'completed'");
$q->execute([$doc['id']]); $handled = (int)$q->fetchColumn();
require __DIR__ . '/../includes/header.php';
?>
<h1>Jadwal Hari Ini</h1>
<p class="muted"><?= e(hari_id($today)) ?>, <?= tgl_id($today) ?> &middot; <?= e(current_user()['name']) ?> (<?= e($doc['specialization']) ?>)</p>
<div class="grid grid-3 mt">
  <div class="card stat"><div class="num"><?= count($rows) ?></div><div class="lbl">Pasien hari ini</div></div>
  <div class="card stat"><div class="num"><?= $week ?></div><div class="lbl">Janji 7 hari ke depan</div></div>
  <div class="card stat"><div class="num"><?= $handled ?></div><div class="lbl">Total pasien ditangani</div></div>
</div>
<div class="table-wrap mt">
  <table>
    <thead><tr><th>Jam</th><th>Pasien</th><th>No. RM</th><th>Layanan</th><th>Keluhan</th><th>Status</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= jam($r['appointment_time']) ?></td>
        <td><?= e($r['patient']) ?></td>
        <td><?= e($r['medical_no']) ?></td>
        <td><?= e($r['service']) ?></td>
        <td><?= e($r['complaint'] ?: '-') ?></td>
        <td><?= status_badge($r['status']) ?></td>
        <td>
          <?php if ($r['status'] === 'confirmed'): ?><a class="btn btn-sm" href="<?= url('dokter-panel/rekam-medis-form.php?appointment_id=' . (int)$r['id']) ?>">Isi rekam medis</a>
          <?php elseif ($r['status'] === 'completed'): ?><a class="btn btn-sm btn-outline" href="<?= url('dokter-panel/rekam-medis-form.php?appointment_id=' . (int)$r['id']) ?>">Lihat / ubah</a>
          <?php else: ?><span class="muted">Menunggu konfirmasi</span><?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="7" class="empty">Tidak ada jadwal pasien hari ini.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
