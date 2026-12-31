<?php
require_once __DIR__ . '/../../includes/auth.php';
require_login(['admin']);
$pageTitle = 'Data Layanan';
$rows = $pdo->query('SELECT * FROM services ORDER BY name')->fetchAll();
require __DIR__ . '/../../includes/header.php';
?>
<div class="actions" style="justify-content:space-between;align-items:center">
  <h1>Data Layanan</h1><a class="btn" href="<?= url('admin/layanan/form.php') ?>">+ Tambah layanan</a>
</div>
<div class="table-wrap mt">
  <table>
    <thead><tr><th>Nama</th><th>Harga</th><th>Durasi</th><th>Status</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= e($r['name']) ?></td><td><?= rupiah($r['price']) ?></td><td><?= (int)$r['duration_minutes'] ?> mnt</td>
        <td><?= $r['is_active'] ? '<span class="badge badge-ok">Aktif</span>' : '<span class="badge badge-bad">Nonaktif</span>' ?></td>
        <td><div class="actions">
          <a class="btn btn-sm btn-outline" href="<?= url('admin/layanan/form.php?id=' . (int)$r['id']) ?>">Ubah</a>
          <form method="post" action="<?= url('admin/layanan/hapus.php') ?>" data-confirm="Hapus layanan ini?">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-danger" type="submit">Hapus</button></form>
        </div></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="5" class="empty">Belum ada layanan.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
