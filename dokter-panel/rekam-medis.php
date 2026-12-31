<?php
require_once __DIR__ . '/../includes/auth.php';
require_login(['dokter']);
$pageTitle = 'Riwayat Rekam Medis';
$doc = doctor_of_user($pdo, current_user()['id']);
if (!$doc) exit('Profil dokter tidak ditemukan. Hubungi admin.');

$search = trim($_GET['q'] ?? '');
$patientId = (int)($_GET['patient_id'] ?? 0);
$sql = "SELECT mr.*, a.appointment_date, u.name AS patient, p.medical_no, s.name AS service
    FROM medical_records mr JOIN appointments a ON a.id = mr.appointment_id
    JOIN patients p ON p.id = mr.patient_id JOIN users u ON u.id = p.user_id JOIN services s ON s.id = a.service_id
    WHERE mr.doctor_id = ?";
$params = [$doc['id']];
if ($patientId) { $sql .= ' AND mr.patient_id = ?'; $params[] = $patientId; }
if ($search !== '') {
    $sql .= ' AND (u.name LIKE ? OR p.medical_no LIKE ? OR mr.diagnosis LIKE ?)';
    $like = '%' . $search . '%'; array_push($params, $like, $like, $like);
}
$q = $pdo->prepare($sql . ' ORDER BY a.appointment_date DESC, mr.id DESC LIMIT 100');
$q->execute($params);
$rows = $q->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<h1>Riwayat Rekam Medis</h1>
<form class="filters" method="get">
  <?php if ($patientId): ?><input type="hidden" name="patient_id" value="<?= $patientId ?>"><?php endif; ?>
  <div class="form-group"><label for="q">Cari pasien / No. RM / diagnosis</label><input type="text" id="q" name="q" value="<?= e($search) ?>"></div>
  <button class="btn" type="submit">Cari</button>
  <?php if ($patientId || $search): ?><a class="btn btn-outline" href="<?= url('dokter-panel/rekam-medis.php') ?>">Reset</a><?php endif; ?>
</form>
<div class="table-wrap">
  <table>
    <thead><tr><th>Tanggal</th><th>Pasien</th><th>Layanan</th><th>Diagnosis</th><th>Tindakan</th><th>Gigi</th><th>Resep</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= tgl_id($r['appointment_date']) ?></td>
        <td><?= e($r['patient']) ?><br><span class="muted"><?= e($r['medical_no']) ?></span></td>
        <td><?= e($r['service']) ?></td><td><?= e($r['diagnosis']) ?></td><td><?= e($r['treatment']) ?></td>
        <td><?= e($r['tooth_number'] ?: '-') ?></td><td><?= e($r['prescription'] ?: '-') ?></td>
        <td><a href="<?= url('dokter-panel/rekam-medis-form.php?appointment_id=' . (int)$r['appointment_id']) ?>">Ubah</a></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="8" class="empty">Tidak ada rekam medis.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
