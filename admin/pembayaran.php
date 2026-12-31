<?php
require_once __DIR__ . '/../includes/auth.php';
require_login(['admin']);
$pageTitle = 'Pembayaran';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $method = $_POST['method'] ?? '';
    if (in_array($method, ['tunai', 'transfer', 'qris'], true)) {
        $st = $pdo->prepare("UPDATE payments SET status = 'lunas', method = ?, paid_at = ? WHERE id = ? AND status = 'belum_bayar'");
        $st->execute([$method, date('Y-m-d H:i:s'), (int)($_POST['id'] ?? 0)]);
        set_flash($st->rowCount() ? 'Pembayaran dicatat sebagai lunas.' : 'Tagihan sudah lunas atau tidak ditemukan.', $st->rowCount() ? 'success' : 'error');
    } else {
        set_flash('Pilih metode pembayaran.', 'error');
    }
    redirect('admin/pembayaran.php');
}

$status = $_GET['status'] ?? '';
$sql = "SELECT pay.*, a.appointment_date, s.name AS service, u.name AS patient FROM payments pay
    JOIN appointments a ON a.id = pay.appointment_id JOIN services s ON s.id = a.service_id
    JOIN patients p ON p.id = a.patient_id JOIN users u ON u.id = p.user_id";
$params = [];
if (in_array($status, ['belum_bayar', 'lunas'], true)) { $sql .= ' WHERE pay.status = ?'; $params[] = $status; } else { $status = ''; }
$q = $pdo->prepare($sql . ' ORDER BY pay.created_at DESC, pay.id DESC LIMIT 200');
$q->execute($params);
$rows = $q->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<h1>Pembayaran &amp; Invoice</h1>
<p class="muted">Invoice dibuat otomatis saat dokter menyelesaikan rekam medis.</p>
<form class="filters" method="get">
  <div class="form-group"><label for="status">Status</label>
    <select id="status" name="status"><option value="">Semua</option>
      <option value="belum_bayar" <?= $status === 'belum_bayar' ? 'selected' : '' ?>>Belum bayar</option>
      <option value="lunas" <?= $status === 'lunas' ? 'selected' : '' ?>>Lunas</option></select></div>
  <button class="btn" type="submit">Filter</button>
</form>
<div class="table-wrap">
  <table>
    <thead><tr><th>Invoice</th><th>Tanggal</th><th>Pasien</th><th>Layanan</th><th>Jumlah</th><th>Status</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= e($r['invoice_number']) ?></td><td><?= tgl_id($r['appointment_date']) ?></td>
        <td><?= e($r['patient']) ?></td><td><?= e($r['service']) ?></td>
        <td><?= rupiah($r['amount']) ?></td><td><?= status_badge($r['status']) ?><?= $r['method'] ? ' <span class="muted">(' . e($r['method']) . ')</span>' : '' ?></td>
        <td>
          <?php if ($r['status'] === 'belum_bayar'): ?>
            <form method="post" class="actions"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <select name="method" style="width:auto" required><option value="">Metode</option><option value="tunai">Tunai</option><option value="transfer">Transfer</option><option value="qris">QRIS</option></select>
              <button class="btn btn-sm" type="submit">Tandai lunas</button></form>
          <?php else: ?>
            <a class="btn btn-sm btn-outline" target="_blank" rel="noopener" href="<?= url('admin/kwitansi.php?id=' . (int)$r['id']) ?>">Kwitansi</a>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="7" class="empty">Belum ada invoice.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
