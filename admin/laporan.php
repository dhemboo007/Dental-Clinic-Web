<?php
require_once __DIR__ . '/../includes/auth.php';
require_login(['admin']);
$pageTitle = 'Laporan';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'refresh_mv') {
    try { $pdo->exec('CALL sp_refresh_mv_ringkasan()'); set_flash('Ringkasan bulanan diperbarui.'); }
    catch (PDOException $ex) { set_flash('Gagal memperbarui ringkasan.', 'error'); }
    redirect('admin/laporan.php');
}

$valid = fn($d) => ($x = DateTime::createFromFormat('Y-m-d', (string)$d)) && $x->format('Y-m-d') === $d;
$from = $valid($_GET['from'] ?? '') ? $_GET['from'] : date('Y-m-01');
$to   = $valid($_GET['to'] ?? '') ? $_GET['to'] : date('Y-m-d');
if ($from > $to) { [$from, $to] = [$to, $from]; }
$mode = ($_GET['mode'] ?? 'harian') === 'bulanan' ? 'bulanan' : 'harian';
$q = $pdo->prepare('CALL sp_laporan_periode(?, ?, ?)');   // stored procedure
$q->execute([$from, $to, $mode]);
$rows = $q->fetchAll();
$q->closeCursor();
$mv = $pdo->query('SELECT * FROM mv_ringkasan_bulanan ORDER BY periode DESC')->fetchAll();   // materialized view
$mvTime = $mv ? max(array_column($mv, 'refreshed_at')) : null;
$sum = ['total' => 0, 'selesai' => 0, 'batal' => 0, 'pendapatan' => 0];
foreach ($rows as $r) foreach ($sum as $k => $_) $sum[$k] += $r[$k];
require __DIR__ . '/../includes/header.php';
?>
<h1>Laporan <?= $mode === 'bulanan' ? 'Bulanan' : 'Harian' ?></h1>
<form class="filters" method="get">
  <div class="form-group"><label for="from">Dari</label><input type="date" id="from" name="from" value="<?= e($from) ?>"></div>
  <div class="form-group"><label for="to">Sampai</label><input type="date" id="to" name="to" value="<?= e($to) ?>"></div>
  <div class="form-group"><label for="mode">Per</label>
    <select id="mode" name="mode"><option value="harian" <?= $mode === 'harian' ? 'selected' : '' ?>>Hari</option><option value="bulanan" <?= $mode === 'bulanan' ? 'selected' : '' ?>>Bulan</option></select></div>
  <button class="btn" type="submit">Tampilkan</button>
  <button class="btn btn-outline" type="button" data-print>Cetak</button>
</form>
<p class="muted">Periode <?= tgl_id($from) ?> s.d. <?= tgl_id($to) ?>. Pendapatan dihitung dari invoice berstatus lunas, dikelompokkan menurut tanggal janji temu.</p>
<div class="table-wrap">
  <table>
    <thead><tr><th><?= $mode === 'bulanan' ? 'Bulan' : 'Tanggal' ?></th><th class="right">Janji temu</th><th class="right">Selesai</th><th class="right">Dibatalkan</th><th class="right">Pendapatan</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr><td><?= $mode === 'bulanan' ? e($r['periode']) : tgl_id($r['periode']) ?></td>
          <td class="right"><?= (int)$r['total'] ?></td><td class="right"><?= (int)$r['selesai'] ?></td>
          <td class="right"><?= (int)$r['batal'] ?></td><td class="right"><?= rupiah($r['pendapatan']) ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="5" class="empty">Tidak ada data pada periode ini.</td></tr><?php endif; ?>
    </tbody>
    <?php if ($rows): ?>
    <tfoot><tr><th>Total</th><th class="right"><?= (int)$sum['total'] ?></th><th class="right"><?= (int)$sum['selesai'] ?></th>
      <th class="right"><?= (int)$sum['batal'] ?></th><th class="right"><?= rupiah($sum['pendapatan']) ?></th></tr></tfoot>
    <?php endif; ?>
  </table>
</div>

<h2 class="mt">Ringkasan Bulanan (Materialized View)</h2>
<p class="muted">Data tersimpan fisik di tabel <code>mv_ringkasan_bulanan</code> dan hanya berubah saat diperbarui. Terakhir diperbarui: <strong><?= $mvTime ? e($mvTime) : 'belum pernah' ?></strong></p>
<form method="post" class="no-print mb"><?= csrf_field() ?><input type="hidden" name="action" value="refresh_mv"><button class="btn btn-outline" type="submit">Perbarui ringkasan</button></form>
<div class="table-wrap">
  <table>
    <thead><tr><th>Bulan</th><th class="right">Janji temu</th><th class="right">Selesai</th><th class="right">Dibatalkan</th><th class="right">Pendapatan</th></tr></thead>
    <tbody>
    <?php foreach ($mv as $m): ?>
      <tr><td><?= e($m['periode']) ?></td><td class="right"><?= (int)$m['total_janji'] ?></td><td class="right"><?= (int)$m['selesai'] ?></td><td class="right"><?= (int)$m['batal'] ?></td><td class="right"><?= rupiah($m['pendapatan']) ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$mv): ?><tr><td colspan="5" class="empty">Ringkasan kosong. Klik "Perbarui ringkasan".</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
