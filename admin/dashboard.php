<?php
require_once __DIR__ . '/../includes/auth.php';
require_login(['admin']);
$pageTitle = 'Dashboard Admin';
$today = date('Y-m-d'); $monthStart = date('Y-m-01'); $monthEnd = date('Y-m-t');

$one = function (string $sql, array $p = []) use ($pdo) { $s = $pdo->prepare($sql); $s->execute($p); return $s->fetchColumn(); };
$totalPatients = (int)$one('SELECT COUNT(*) FROM patients');
$todayAppts    = (int)$one("SELECT COUNT(*) FROM appointments WHERE appointment_date = ? AND status <> 'cancelled'", [$today]);
$pending       = (int)$one("SELECT COUNT(*) FROM appointments WHERE status = 'pending'");
$revenue       = (float)$one("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status = 'lunas' AND DATE(paid_at) BETWEEN ? AND ?", [$monthStart, $monthEnd]);
$unpaid        = (float)$one("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status = 'belum_bayar'");

$q = $pdo->prepare("SELECT a.*, s.name AS service, up.name AS patient, ud.name AS doctor FROM appointments a
    JOIN patients p ON p.id = a.patient_id JOIN users up ON up.id = p.user_id
    JOIN doctors d ON d.id = a.doctor_id JOIN users ud ON ud.id = d.user_id JOIN services s ON s.id = a.service_id
    WHERE a.appointment_date = ? AND a.status <> 'cancelled' ORDER BY a.appointment_time");
$q->execute([$today]);
$todayRows = $q->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<h1>Dashboard Admin</h1>
<div class="grid grid-4 mt">
  <div class="card stat"><div class="num"><?= $totalPatients ?></div><div class="lbl">Total pasien</div></div>
  <div class="card stat"><div class="num"><?= $todayAppts ?></div><div class="lbl">Janji temu hari ini</div></div>
  <div class="card stat"><div class="num"><?= $pending ?></div><div class="lbl">Menunggu konfirmasi</div></div>
  <div class="card stat"><div class="num" style="font-size:1.3rem"><?= rupiah($revenue) ?></div><div class="lbl">Pendapatan bulan ini</div></div>
</div>
<p class="muted mt">Tagihan belum dibayar: <strong><?= rupiah($unpaid) ?></strong> &middot;
  <a href="<?= url('admin/janji-temu.php?status=pending') ?>">Konfirmasi janji temu</a> &middot;
  <a href="<?= url('admin/pembayaran.php?status=belum_bayar') ?>">Lihat tagihan</a></p>

<h2 class="mt">Janji temu hari ini</h2>
<div class="table-wrap">
  <table>
    <thead><tr><th>Jam</th><th>Pasien</th><th>Dokter</th><th>Layanan</th><th>Status</th></tr></thead>
    <tbody>
    <?php foreach ($todayRows as $r): ?>
      <tr><td><?= jam($r['appointment_time']) ?></td><td><?= e($r['patient']) ?></td><td><?= e($r['doctor']) ?></td>
          <td><?= e($r['service']) ?></td><td><?= status_badge($r['status']) ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$todayRows): ?><tr><td colspan="5" class="empty">Tidak ada janji temu hari ini.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
