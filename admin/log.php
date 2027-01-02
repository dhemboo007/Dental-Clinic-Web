<?php
// Menampilkan audit_log yang diisi otomatis oleh TRIGGER.
require_once __DIR__ . '/../includes/auth.php';
require_login(['admin']);
$pageTitle = 'Log Aktivitas';
$table = $_GET['table'] ?? '';
$sql = 'SELECT * FROM audit_log';
$params = [];
if (in_array($table, ['appointments', 'payments'], true)) { $sql .= ' WHERE table_name = ?'; $params[] = $table; } else { $table = ''; }
$q = $pdo->prepare($sql . ' ORDER BY id DESC LIMIT 200');
$q->execute($params);
$rows = $q->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<h1>Log Aktivitas</h1>
<p class="muted">Setiap perubahan status janji temu dan pembayaran dicatat otomatis oleh trigger database.</p>
<form class="filters" method="get">
  <div class="form-group"><label for="table">Tabel</label>
    <select id="table" name="table"><option value="">Semua</option>
      <option value="appointments" <?= $table === 'appointments' ? 'selected' : '' ?>>Janji temu</option>
      <option value="payments" <?= $table === 'payments' ? 'selected' : '' ?>>Pembayaran</option></select></div>
  <button class="btn" type="submit">Filter</button>
</form>
<div class="table-wrap">
  <table>
    <thead><tr><th>Waktu</th><th>Tabel</th><th>ID data</th><th>Aksi</th><th>Sebelum</th><th>Sesudah</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= e($r['changed_at']) ?></td><td><?= e($r['table_name']) ?></td><td>#<?= (int)$r['record_id'] ?></td><td><?= e($r['action']) ?></td>
        <td><?= $r['old_value'] ? status_badge($r['old_value']) : '-' ?></td><td><?= $r['new_value'] ? status_badge($r['new_value']) : '-' ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="6" class="empty">Belum ada aktivitas tercatat.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
