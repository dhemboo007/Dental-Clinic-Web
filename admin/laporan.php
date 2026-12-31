<?php
require_once __DIR__ . '/../includes/auth.php';
require_login(['admin']);
$pageTitle = 'Laporan';

$valid = fn($d) => ($x = DateTime::createFromFormat('Y-m-d', (string)$d)) && $x->format('Y-m-d') === $d;
$from = $valid($_GET['from'] ?? '') ? $_GET['from'] : date('Y-m-01');
$to   = $valid($_GET['to'] ?? '') ? $_GET['to'] : date('Y-m-d');
if ($from > $to) { [$from, $to] = [$to, $from]; }
$mode = ($_GET['mode'] ?? 'harian') === 'bulanan' ? 'bulanan' : 'harian';
$fmt = $mode === 'bulanan' ? '%Y-%m' : '%Y-%m-%d';   // konstanta aman, bukan input user

$q = $pdo->prepare("SELECT DATE_FORMAT(a.appointment_date, '$fmt') AS periode,
        COUNT(*) AS total, SUM(a.status = 'completed') AS selesai, SUM(a.status = 'cancelled') AS batal,
        COALESCE(SUM(CASE WHEN pay.status = 'lunas' THEN pay.amount END), 0) AS pendapatan
    FROM appointments a LEFT JOIN payments pay ON pay.appointment_id = a.id
    WHERE a.appointment_date BETWEEN ? AND ? GROUP BY periode ORDER BY periode");
$q->execute([$from, $to]);
$rows = $q->fetchAll();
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
<?php require __DIR__ . '/../includes/footer.php'; ?>
