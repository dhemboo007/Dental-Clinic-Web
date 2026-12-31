<?php
require_once __DIR__ . '/../includes/auth.php';
require_login(['pasien']);
$pageTitle = 'Janji Temu Saya';
$patient = patient_of_user($pdo, current_user()['id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    $st = $pdo->prepare("UPDATE appointments SET status = 'cancelled' WHERE id = ? AND patient_id = ? AND status IN ('pending','confirmed')");
    $st->execute([(int)($_POST['id'] ?? 0), $patient['id']]);
    set_flash($st->rowCount() ? 'Janji temu dibatalkan.' : 'Janji temu tidak dapat dibatalkan.', $st->rowCount() ? 'success' : 'error');
    redirect('pasien/janji-temu.php');
}

$q = $pdo->prepare("SELECT a.*, s.name AS service, u.name AS doctor, pay.status AS pay_status FROM appointments a
    JOIN services s ON s.id = a.service_id JOIN doctors d ON d.id = a.doctor_id JOIN users u ON u.id = d.user_id
    LEFT JOIN payments pay ON pay.appointment_id = a.id
    WHERE a.patient_id = ? ORDER BY a.appointment_date DESC, a.appointment_time DESC");
$q->execute([$patient['id']]);
$rows = $q->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<div class="actions" style="justify-content:space-between;align-items:center">
  <h1>Janji Temu Saya</h1>
  <a class="btn" href="<?= url('pasien/booking.php') ?>">+ Booking baru</a>
</div>
<div class="table-wrap mt">
  <table>
    <thead><tr><th>Tanggal</th><th>Jam</th><th>Layanan</th><th>Dokter</th><th>Status</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): $open = in_array($r['status'], ['pending', 'confirmed'], true); ?>
      <tr>
        <td><?= tgl_id($r['appointment_date']) ?></td>
        <td><?= jam($r['appointment_time']) ?></td>
        <td><?= e($r['service']) ?></td>
        <td><?= e($r['doctor']) ?></td>
        <td><?= status_badge($r['status']) ?></td>
        <td>
          <?php if ($open): ?>
            <div class="actions">
              <a class="btn btn-sm btn-outline" href="<?= url('pasien/booking.php?reschedule=' . (int)$r['id']) ?>">Ubah jadwal</a>
              <form method="post" data-confirm="Batalkan janji temu ini?">
                <?= csrf_field() ?><input type="hidden" name="action" value="cancel"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                <button class="btn btn-sm btn-danger" type="submit">Batalkan</button>
              </form>
            </div>
          <?php elseif ($r['status'] === 'completed'): ?>
            <a href="<?= url('pasien/riwayat.php') ?>">Lihat hasil</a>
          <?php else: ?>-<?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="6" class="empty">Belum ada janji temu.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
