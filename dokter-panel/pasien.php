<?php
require_once __DIR__ . '/../includes/auth.php';
require_login(['dokter']);
$pageTitle = 'Pasien Terjadwal';
$doc = doctor_of_user($pdo, current_user()['id']);
if (!$doc) exit('Profil dokter tidak ditemukan. Hubungi admin.');

$date = $_GET['date'] ?? '';
$sql = "SELECT a.*, s.name AS service, u.name AS patient, p.medical_no, p.id AS pid FROM appointments a
    JOIN patients p ON p.id = a.patient_id JOIN users u ON u.id = p.user_id JOIN services s ON s.id = a.service_id
    WHERE a.doctor_id = ? AND a.status IN ('pending','confirmed')";
$params = [$doc['id']];
if ($date !== '' && DateTime::createFromFormat('Y-m-d', $date)) { $sql .= ' AND a.appointment_date = ?'; $params[] = $date; }
else { $sql .= ' AND a.appointment_date >= ?'; $params[] = date('Y-m-d'); $date = ''; }
$q = $pdo->prepare($sql . ' ORDER BY a.appointment_date, a.appointment_time');
$q->execute($params);
$rows = $q->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<h1>Pasien Terjadwal</h1>
<form class="filters" method="get">
  <div class="form-group"><label for="date">Tanggal</label><input type="date" id="date" name="date" value="<?= e($date) ?>"></div>
  <button class="btn" type="submit">Tampilkan</button>
  <a class="btn btn-outline" href="<?= url('dokter-panel/pasien.php') ?>">Semua mendatang</a>
</form>
<div class="table-wrap">
  <table>
    <thead><tr><th>Tanggal</th><th>Jam</th><th>Pasien</th><th>No. RM</th><th>Layanan</th><th>Keluhan</th><th>Status</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= tgl_id($r['appointment_date']) ?></td><td><?= jam($r['appointment_time']) ?></td>
        <td><?= e($r['patient']) ?></td><td><?= e($r['medical_no']) ?></td>
        <td><?= e($r['service']) ?></td><td><?= e($r['complaint'] ?: '-') ?></td>
        <td><?= status_badge($r['status']) ?></td>
        <td>
          <div class="actions">
            <a class="btn btn-sm btn-outline" href="<?= url('dokter-panel/rekam-medis.php?patient_id=' . (int)$r['pid']) ?>">Riwayat</a>
            <?php if ($r['status'] === 'confirmed' && $r['appointment_date'] <= date('Y-m-d')): ?>
              <a class="btn btn-sm" href="<?= url('dokter-panel/rekam-medis-form.php?appointment_id=' . (int)$r['id']) ?>">Periksa</a>
            <?php endif; ?>
          </div>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="8" class="empty">Tidak ada pasien terjadwal.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
