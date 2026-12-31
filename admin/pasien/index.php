<?php
require_once __DIR__ . '/../../includes/auth.php';
require_login(['admin']);
$pageTitle = 'Data Pasien';
$search = trim($_GET['q'] ?? '');
$sql = 'SELECT p.*, u.name, u.email, u.phone FROM patients p JOIN users u ON u.id = p.user_id';
$params = [];
if ($search !== '') { $sql .= ' WHERE u.name LIKE ? OR u.email LIKE ? OR p.medical_no LIKE ?'; $params = ["%$search%", "%$search%", "%$search%"]; }
$q = $pdo->prepare($sql . ' ORDER BY p.id DESC LIMIT 200');
$q->execute($params);
$rows = $q->fetchAll();
require __DIR__ . '/../../includes/header.php';
?>
<div class="actions" style="justify-content:space-between;align-items:center">
  <h1>Data Pasien</h1><a class="btn" href="<?= url('admin/pasien/form.php') ?>">+ Tambah pasien</a>
</div>
<form class="filters" method="get">
  <div class="form-group"><label for="q">Cari nama / email / No. RM</label><input type="text" id="q" name="q" value="<?= e($search) ?>"></div>
  <button class="btn" type="submit">Cari</button>
</form>
<div class="table-wrap">
  <table>
    <thead><tr><th>No. RM</th><th>Nama</th><th>Email</th><th>Telepon</th><th>Lahir</th><th>JK</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= e($r['medical_no']) ?></td><td><?= e($r['name']) ?></td><td><?= e($r['email']) ?></td>
        <td><?= e($r['phone'] ?: '-') ?></td><td><?= $r['birth_date'] ? tgl_id($r['birth_date']) : '-' ?></td><td><?= e($r['gender'] ?: '-') ?></td>
        <td><div class="actions">
          <a class="btn btn-sm btn-outline" href="<?= url('admin/pasien/form.php?id=' . (int)$r['id']) ?>">Ubah</a>
          <form method="post" action="<?= url('admin/pasien/hapus.php') ?>" data-confirm="Hapus pasien beserta seluruh janji temu dan rekam medisnya?">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-danger" type="submit">Hapus</button></form>
        </div></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="7" class="empty">Tidak ada data pasien.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
