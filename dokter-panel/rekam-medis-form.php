<?php
require_once __DIR__ . '/../includes/auth.php';
require_login(['dokter']);
$pageTitle = 'Rekam Medis';
$doc = doctor_of_user($pdo, current_user()['id']);
if (!$doc) exit('Profil dokter tidak ditemukan. Hubungi admin.');

$apptId = (int)($_GET['appointment_id'] ?? $_POST['appointment_id'] ?? 0);
$q = $pdo->prepare("SELECT a.*, s.name AS service, s.price, u.name AS patient, p.medical_no, p.birth_date, p.gender
    FROM appointments a JOIN patients p ON p.id = a.patient_id JOIN users u ON u.id = p.user_id JOIN services s ON s.id = a.service_id
    WHERE a.id = ? AND a.doctor_id = ? AND a.status IN ('confirmed','completed')");
$q->execute([$apptId, $doc['id']]);
$a = $q->fetch();
if (!$a) { set_flash('Janji temu tidak ditemukan atau belum dikonfirmasi.', 'error'); redirect('dokter-panel/dashboard.php'); }
if ($a['status'] === 'confirmed' && $a['appointment_date'] > date('Y-m-d')) {
    set_flash('Rekam medis baru bisa diisi pada hari janji temu.', 'error'); redirect('dokter-panel/pasien.php');
}
$q = $pdo->prepare('SELECT * FROM medical_records WHERE appointment_id = ?'); $q->execute([$apptId]);
$rec = $q->fetch();
$err = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $f = [];
    foreach (['complaint', 'diagnosis', 'treatment', 'tooth_number', 'prescription', 'notes'] as $k) $f[$k] = trim($_POST[$k] ?? '');
    if ($f['diagnosis'] === '') $err['diagnosis'] = 'Diagnosis wajib diisi.';
    if ($f['treatment'] === '') $err['treatment'] = 'Tindakan wajib diisi.';
    if (mb_strlen($f['tooth_number']) > 50) $err['tooth_number'] = 'Maksimal 50 karakter.';
    if (!$err) {
        $pdo->beginTransaction();
        try {
            if ($rec) {
                $pdo->prepare('UPDATE medical_records SET complaint=?, diagnosis=?, treatment=?, tooth_number=?, prescription=?, notes=? WHERE id=?')
                    ->execute([$f['complaint'] ?: null, $f['diagnosis'], $f['treatment'], $f['tooth_number'] ?: null, $f['prescription'] ?: null, $f['notes'] ?: null, $rec['id']]);
            } else {
                $pdo->prepare('INSERT INTO medical_records (appointment_id, patient_id, doctor_id, complaint, diagnosis, treatment, tooth_number, prescription, notes) VALUES (?,?,?,?,?,?,?,?,?)')
                    ->execute([$apptId, $a['patient_id'], $doc['id'], $f['complaint'] ?: null, $f['diagnosis'], $f['treatment'], $f['tooth_number'] ?: null, $f['prescription'] ?: null, $f['notes'] ?: null]);
                $pdo->prepare("UPDATE appointments SET status = 'completed' WHERE id = ?")->execute([$apptId]);
                // Invoice otomatis sesuai harga layanan (dilewati bila sudah ada)
                $pdo->prepare('INSERT IGNORE INTO payments (appointment_id, invoice_number, amount) VALUES (?,?,?)')
                    ->execute([$apptId, 'INV-' . date('Ymd') . '-' . str_pad((string)$apptId, 4, '0', STR_PAD_LEFT), $a['price']]);
            }
            $pdo->commit();
            set_flash('Rekam medis tersimpan.');
            redirect('dokter-panel/dashboard.php');
        } catch (PDOException $ex) {
            $pdo->rollBack();
            $err['diagnosis'] = 'Gagal menyimpan, coba lagi.';
        }
    }
}
$v = fn($k) => $_POST[$k] ?? ($rec[$k] ?? ($k === 'complaint' ? $a['complaint'] : ''));

$h = $pdo->prepare("SELECT mr.created_at, mr.diagnosis, mr.treatment, mr.tooth_number FROM medical_records mr WHERE mr.patient_id = ? AND mr.appointment_id <> ? ORDER BY mr.created_at DESC LIMIT 5");
$h->execute([$a['patient_id'], $apptId]);
$history = $h->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<h1>Rekam Medis</h1>
<div class="card mb">
  <p><strong><?= e($a['patient']) ?></strong> (<?= e($a['medical_no']) ?>)
     <?php if ($a['birth_date']): ?> &middot; lahir <?= tgl_id($a['birth_date']) ?><?php endif; ?>
     <?php if ($a['gender']): ?> &middot; <?= $a['gender'] === 'L' ? 'Laki-laki' : 'Perempuan' ?><?php endif; ?></p>
  <p class="muted"><?= tgl_id($a['appointment_date']) ?>, <?= jam($a['appointment_time']) ?> &middot; <?= e($a['service']) ?> <?= status_badge($a['status']) ?></p>
</div>

<div class="grid grid-2">
  <div class="card">
    <form method="post" data-validate>
      <?= csrf_field() ?><input type="hidden" name="appointment_id" value="<?= $apptId ?>">
      <div class="form-group"><label for="complaint">Keluhan</label>
        <textarea id="complaint" name="complaint" rows="2"><?= e($v('complaint')) ?></textarea></div>
      <div class="form-group"><label for="diagnosis">Diagnosis *</label>
        <textarea id="diagnosis" name="diagnosis" rows="2" required><?= e($v('diagnosis')) ?></textarea>
        <span class="field-error"><?= e($err['diagnosis'] ?? '') ?></span></div>
      <div class="form-group"><label for="treatment">Tindakan *</label>
        <textarea id="treatment" name="treatment" rows="2" required><?= e($v('treatment')) ?></textarea>
        <span class="field-error"><?= e($err['treatment'] ?? '') ?></span></div>
      <div class="form-group"><label for="tooth_number">Nomor gigi</label>
        <input type="text" id="tooth_number" name="tooth_number" maxlength="50" placeholder="contoh: 46, 47" value="<?= e($v('tooth_number')) ?>">
        <span class="field-error"><?= e($err['tooth_number'] ?? '') ?></span></div>
      <div class="form-group"><label for="prescription">Resep / obat</label>
        <textarea id="prescription" name="prescription" rows="2"><?= e($v('prescription')) ?></textarea></div>
      <div class="form-group"><label for="notes">Catatan</label>
        <textarea id="notes" name="notes" rows="2"><?= e($v('notes')) ?></textarea></div>
      <div class="actions">
        <button class="btn" type="submit"><?= $rec ? 'Perbarui' : 'Simpan &amp; selesaikan' ?></button>
        <a class="btn btn-outline" href="<?= url('dokter-panel/dashboard.php') ?>">Kembali</a>
      </div>
    </form>
  </div>
  <div class="card">
    <h3>Riwayat sebelumnya</h3>
    <?php foreach ($history as $h): ?>
      <p><strong><?= tgl_id($h['created_at']) ?></strong><br><?= e($h['diagnosis']) ?> &rarr; <?= e($h['treatment']) ?>
        <?= $h['tooth_number'] ? '(gigi ' . e($h['tooth_number']) . ')' : '' ?></p>
    <?php endforeach; ?>
    <?php if (!$history): ?><p class="muted">Belum ada riwayat sebelumnya.</p><?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
