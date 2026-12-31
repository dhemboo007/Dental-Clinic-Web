<?php
require_once __DIR__ . '/../includes/auth.php';
require_login(['pasien']);
$pageTitle = 'Riwayat Perawatan';
$patient = patient_of_user($pdo, current_user()['id']);
$q = $pdo->prepare("SELECT a.appointment_date, s.name AS service, u.name AS doctor,
        mr.diagnosis, mr.treatment, mr.tooth_number, mr.prescription, mr.notes,
        pay.id AS pay_id, pay.invoice_number, pay.amount, pay.status AS pay_status
    FROM appointments a
    JOIN services s ON s.id = a.service_id JOIN doctors d ON d.id = a.doctor_id JOIN users u ON u.id = d.user_id
    LEFT JOIN medical_records mr ON mr.appointment_id = a.id
    LEFT JOIN payments pay ON pay.appointment_id = a.id
    WHERE a.patient_id = ? AND a.status = 'completed' ORDER BY a.appointment_date DESC");
$q->execute([$patient['id']]);
$rows = $q->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<h1>Riwayat Perawatan &amp; Tagihan</h1>
<?php foreach ($rows as $r): ?>
  <div class="card mt">
    <div class="actions" style="justify-content:space-between">
      <h3><?= tgl_id($r['appointment_date']) ?> &middot; <?= e($r['service']) ?></h3>
      <span><?= e($r['doctor']) ?></span>
    </div>
    <p><strong>Diagnosis:</strong> <?= e($r['diagnosis'] ?? '-') ?><br>
       <strong>Tindakan:</strong> <?= e($r['treatment'] ?? '-') ?><br>
       <strong>Nomor gigi:</strong> <?= e($r['tooth_number'] ?: '-') ?><br>
       <strong>Resep / obat:</strong> <?= e($r['prescription'] ?: '-') ?><br>
       <strong>Catatan dokter:</strong> <?= e($r['notes'] ?: '-') ?></p>
    <?php if ($r['pay_id']): ?>
      <p><strong>Tagihan <?= e($r['invoice_number']) ?>:</strong> <?= rupiah($r['amount']) ?> <?= status_badge($r['pay_status']) ?>
        <?php if ($r['pay_status'] === 'lunas'): ?> &middot; <a href="<?= url('admin/kwitansi.php?id=' . (int)$r['pay_id']) ?>" target="_blank" rel="noopener">Lihat kwitansi</a><?php endif; ?>
        <?php if ($r['pay_status'] === 'belum_bayar'): ?><br><span class="muted">Silakan lakukan pembayaran di kasir klinik.</span><?php endif; ?></p>
    <?php endif; ?>
  </div>
<?php endforeach; ?>
<?php if (!$rows): ?><div class="card mt empty">Belum ada riwayat perawatan.</div><?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
