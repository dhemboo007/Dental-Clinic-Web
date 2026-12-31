<?php
require_once __DIR__ . '/../../includes/auth.php';
require_login(['admin']);
$pageTitle = 'Jadwal Praktik';
$rows = $pdo->query("SELECT s.*, u.name AS doctor FROM schedules s JOIN doctors d ON d.id = s.doctor_id JOIN users u ON u.id = d.user_id
    ORDER BY u.name, FIELD(s.day_of_week,'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'), s.start_time")->fetchAll();
require __DIR__ . '/../../includes/header.php';
?>
<div class="actions" style="justify-content:space-between;align-items:center">
  <h1>Jadwal Praktik Dokter</h1><a class="btn" href="<?= url('admin/jadwal/form.php') ?>">+ Tambah jadwal</a>
</div>
<div class="table-wrap mt">
  <table>
    <thead><tr><th>Dokter</th><th>Hari</th><th>Mulai</th><th>Selesai</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= e($r['doctor']) ?></td><td><?= e($r['day_of_week']) ?></td><td><?= jam($r['start_time']) ?></td><td><?= jam($r['end_time']) ?></td>
        <td><div class="actions">
          <a class="btn btn-sm btn-outline" href="<?= url('admin/jadwal/form.php?id=' . (int)$r['id']) ?>">Ubah</a>
          <form method="post" action="<?= url('admin/jadwal/hapus.php') ?>" data-confirm="Hapus jadwal ini?">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-danger" type="submit">Hapus</button></form>
        </div></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="5" class="empty">Belum ada jadwal.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
