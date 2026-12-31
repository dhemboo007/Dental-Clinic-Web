<?php
require_once __DIR__ . '/../includes/auth.php';
require_login(['admin']);
$pageTitle = 'Kelola Janji Temu';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0); $act = $_POST['action'] ?? '';
    if ($act === 'confirm') {
        $st = $pdo->prepare("UPDATE appointments SET status = 'confirmed' WHERE id = ? AND status = 'pending'");
        $msg = 'Janji temu dikonfirmasi.';
    } elseif ($act === 'cancel') {
        $st = $pdo->prepare("UPDATE appointments SET status = 'cancelled' WHERE id = ? AND status IN ('pending','confirmed')");
        $msg = 'Janji temu dibatalkan.';
    }
    if (isset($st)) { $st->execute([$id]); set_flash($st->rowCount() ? $msg : 'Tidak ada perubahan.', $st->rowCount() ? 'success' : 'error'); }
    redirect('admin/janji-temu.php' . (!empty($_POST['back']) ? '?' . ltrim($_POST['back'], '?') : ''));
}

$status = $_GET['status'] ?? ''; $date = $_GET['date'] ?? ''; $search = trim($_GET['q'] ?? '');
$sql = "SELECT a.*, s.name AS service, up.name AS patient, p.medical_no, ud.name AS doctor FROM appointments a
    JOIN patients p ON p.id = a.patient_id JOIN users up ON up.id = p.user_id
    JOIN doctors d ON d.id = a.doctor_id JOIN users ud ON ud.id = d.user_id JOIN services s ON s.id = a.service_id WHERE 1=1";
$params = [];
if (in_array($status, ['pending', 'confirmed', 'completed', 'cancelled'], true)) { $sql .= ' AND a.status = ?'; $params[] = $status; } else { $status = ''; }
if ($date !== '' && DateTime::createFromFormat('Y-m-d', $date)) { $sql .= ' AND a.appointment_date = ?'; $params[] = $date; } else { $date = ''; }
if ($search !== '') { $sql .= ' AND (up.name LIKE ? OR p.medical_no LIKE ?)'; $params[] = "%$search%"; $params[] = "%$search%"; }
$q = $pdo->prepare($sql . ' ORDER BY a.appointment_date DESC, a.appointment_time DESC LIMIT 200');
$q->execute($params);
$rows = $q->fetchAll();
$back = http_build_query(array_filter(['status' => $status, 'date' => $date, 'q' => $search]));
require __DIR__ . '/../includes/header.php';
?>
<h1>Kelola Janji Temu</h1>
<form class="filters" method="get">
  <div class="form-group"><label for="status">Status</label>
    <select id="status" name="status"><option value="">Semua</option>
      <?php foreach (['pending' => 'Menunggu', 'confirmed' => 'Dikonfirmasi', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'] as $k => $l): ?>
        <option value="<?= $k ?>" <?= $status === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
  <div class="form-group"><label for="date">Tanggal</label><input type="date" id="date" name="date" value="<?= e($date) ?>"></div>
  <div class="form-group"><label for="q">Pasien / No. RM</label><input type="text" id="q" name="q" value="<?= e($search) ?>"></div>
  <button class="btn" type="submit">Filter</button>
  <a class="btn btn-outline" href="<?= url('admin/janji-temu.php') ?>">Reset</a>
</form>
<div class="table-wrap">
  <table>
    <thead><tr><th>Tanggal</th><th>Jam</th><th>Pasien</th><th>Dokter</th><th>Layanan</th><th>Keluhan</th><th>Status</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= tgl_id($r['appointment_date']) ?></td><td><?= jam($r['appointment_time']) ?></td>
        <td><?= e($r['patient']) ?><br><span class="muted"><?= e($r['medical_no']) ?></span></td>
        <td><?= e($r['doctor']) ?></td><td><?= e($r['service']) ?></td><td><?= e($r['complaint'] ?: '-') ?></td>
        <td><?= status_badge($r['status']) ?></td>
        <td><div class="actions">
          <?php if ($r['status'] === 'pending'): ?>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="confirm"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="back" value="<?= e($back) ?>">
              <button class="btn btn-sm" type="submit">Konfirmasi</button></form>
          <?php endif; ?>
          <?php if (in_array($r['status'], ['pending', 'confirmed'], true)): ?>
            <form method="post" data-confirm="Batalkan janji temu ini?"><?= csrf_field() ?><input type="hidden" name="action" value="cancel"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="back" value="<?= e($back) ?>">
              <button class="btn btn-sm btn-danger" type="submit">Batalkan</button></form>
          <?php endif; ?>
        </div></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="8" class="empty">Tidak ada data.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
