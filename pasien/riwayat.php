<?php
require_once __DIR__ . '/../includes/auth.php';
require_login(['pasien']);
$pageTitle = 'Riwayat Perawatan';
$patient = patient_of_user($pdo, current_user()['id']);
$q = $pdo->prepare("SELECT appointment_date, service_name AS service, doctor_name AS doctor, diagnosis, treatment, tooth_number, prescription, notes,
        payment_id AS pay_id, invoice_number, amount, payment_status AS pay_status
    FROM v_riwayat_medis WHERE patient_id = ? ORDER BY appointment_date DESC, id DESC");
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
