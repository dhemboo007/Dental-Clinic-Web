<?php
require_once __DIR__ . '/../../includes/auth.php';
require_login(['admin']);
$pageTitle = 'Data Dokter';
$rows = $pdo->query('SELECT d.*, u.name, u.email, u.phone, (SELECT COUNT(*) FROM schedules s WHERE s.doctor_id = d.id) AS jml_jadwal
    FROM doctors d JOIN users u ON u.id = d.user_id ORDER BY u.name')->fetchAll();
require __DIR__ . '/../../includes/header.php';
?>
<div class="actions" style="justify-content:space-between;align-items:center">
  <h1>Data Dokter</h1><a class="btn" href="<?= url('admin/dokter/form.php') ?>">+ Tambah dokter</a>
</div>
<div class="table-wrap mt">
  <table>
    <thead><tr><th>Nama</th><th>Spesialisasi</th><th>Email</th><th>Telepon</th><th>Jadwal</th><th>Status</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= e($r['name']) ?></td><td><?= e($r['specialization']) ?></td><td><?= e($r['email']) ?></td><td><?= e($r['phone'] ?: '-') ?></td>
        <td><?= (int)$r['jml_jadwal'] ?> sesi</td>
        <td><?= $r['is_active'] ? '<span class="badge badge-ok">Aktif</span>' : '<span class="badge badge-bad">Nonaktif</span>' ?></td>
        <td><div class="actions">
          <a class="btn btn-sm btn-outline" href="<?= url('admin/dokter/form.php?id=' . (int)$r['id']) ?>">Ubah</a>
          <form method="post" action="<?= url('admin/dokter/hapus.php') ?>" data-confirm="Hapus dokter ini?">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-danger" type="submit">Hapus</button></form>
        </div></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="7" class="empty">Belum ada dokter.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
