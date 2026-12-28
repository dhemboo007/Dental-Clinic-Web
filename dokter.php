<?php
require_once __DIR__ . '/includes/auth.php';
$pageTitle = 'Dokter';
$doctors = $pdo->query('SELECT d.*, u.name FROM doctors d JOIN users u ON u.id = d.user_id WHERE d.is_active = 1 ORDER BY u.name')->fetchAll();
$sch = [];
$rows = $pdo->query("SELECT * FROM schedules ORDER BY doctor_id, FIELD(day_of_week,'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'), start_time")->fetchAll();
foreach ($rows as $r) $sch[$r['doctor_id']][] = $r;
require __DIR__ . '/includes/header.php';
?>
<h1>Dokter &amp; Jadwal Praktik</h1>
<div class="grid grid-2 mt">
<?php foreach ($doctors as $d): $img = img_url($d['photo']); ?>
  <div class="card">
    <div class="avatar"><?= $img ? '<img src="' . e($img) . '" alt="' . e($d['name']) . '">' : e(initials($d['name'])) ?></div>
    <h3><?= e($d['name']) ?></h3>
    <p><span class="badge badge-info"><?= e($d['specialization']) ?></span></p>
    <p class="muted"><?= e($d['bio']) ?></p>
    <p><strong>Jadwal praktik</strong></p>
    <ul>
      <?php foreach ($sch[$d['id']] ?? [] as $r): ?>
        <li><?= e($r['day_of_week']) ?>, <?= jam($r['start_time']) ?>&ndash;<?= jam($r['end_time']) ?></li>
      <?php endforeach; ?>
      <?php if (empty($sch[$d['id']])): ?><li class="muted">Belum ada jadwal.</li><?php endif; ?>
    </ul>
  </div>
<?php endforeach; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
