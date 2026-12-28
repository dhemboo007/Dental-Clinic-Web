<?php
require_once __DIR__ . '/includes/auth.php';
$pageTitle = 'Layanan';
$services = $pdo->query('SELECT * FROM services WHERE is_active = 1 ORDER BY name')->fetchAll();
require __DIR__ . '/includes/header.php';
?>
<h1>Layanan &amp; Estimasi Harga</h1>
<p class="muted">Harga bersifat estimasi, biaya akhir mengikuti hasil pemeriksaan dokter.</p>
<div class="table-wrap mt">
  <table>
    <thead><tr><th>Layanan</th><th>Keterangan</th><th>Durasi</th><th>Estimasi harga</th></tr></thead>
    <tbody>
    <?php foreach ($services as $s): ?>
      <tr>
        <td><strong><?= e($s['name']) ?></strong></td>
        <td><?= e($s['description']) ?></td>
        <td><?= (int)$s['duration_minutes'] ?> menit</td>
        <td class="price"><?= rupiah($s['price']) ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$services): ?><tr><td colspan="4" class="empty">Belum ada layanan.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<p class="mt"><a class="btn" href="<?= url('pasien/booking.php') ?>">Booking Sekarang</a></p>
<?php require __DIR__ . '/includes/footer.php'; ?>
