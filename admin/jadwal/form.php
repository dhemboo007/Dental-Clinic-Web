<?php
require_once __DIR__ . '/../../includes/auth.php';
require_login(['admin']);
$id = (int)($_GET['id'] ?? 0);
$me = null;
if ($id) {
    $s = $pdo->prepare('SELECT * FROM schedules WHERE id = ?'); $s->execute([$id]); $me = $s->fetch();
    if (!$me) { set_flash('Jadwal tidak ditemukan.', 'error'); redirect('admin/jadwal/index.php'); }
}
$pageTitle = $me ? 'Ubah Jadwal' : 'Tambah Jadwal';
$doctors = $pdo->query('SELECT d.id, u.name FROM doctors d JOIN users u ON u.id = d.user_id ORDER BY u.name')->fetchAll();
$days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
$err = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $doctorId = (int)($_POST['doctor_id'] ?? 0); $day = $_POST['day_of_week'] ?? '';
    $start = $_POST['start_time'] ?? ''; $end = $_POST['end_time'] ?? '';
    $c = $pdo->prepare('SELECT COUNT(*) FROM doctors WHERE id = ?'); $c->execute([$doctorId]);
    if (!$c->fetchColumn()) $err['doctor_id'] = 'Pilih dokter.';
    if (!in_array($day, $days, true)) $err['day_of_week'] = 'Pilih hari.';
    $tOk = fn($t) => (bool)preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $t);
    if (!$tOk($start)) $err['start_time'] = 'Jam mulai tidak valid.';
    if (!$tOk($end)) $err['end_time'] = 'Jam selesai tidak valid.';
    elseif ($tOk($start) && $end <= $start) $err['end_time'] = 'Jam selesai harus setelah jam mulai.';
    if (!$err) {
        try {
            if ($me) $pdo->prepare('UPDATE schedules SET doctor_id=?, day_of_week=?, start_time=?, end_time=? WHERE id=?')->execute([$doctorId, $day, $start, $end, $id]);
            else $pdo->prepare('INSERT INTO schedules (doctor_id, day_of_week, start_time, end_time) VALUES (?,?,?,?)')->execute([$doctorId, $day, $start, $end]);
            set_flash('Jadwal tersimpan.');
            redirect('admin/jadwal/index.php');
        } catch (PDOException $ex) {
            $err['start_time'] = 'Jadwal dengan dokter, hari, dan jam mulai yang sama sudah ada.';
        }
    }
}
$v = fn($k) => $_POST[$k] ?? ($me[$k] ?? '');
$t = fn($k) => substr((string)$v($k), 0, 5);
require __DIR__ . '/../../includes/header.php';
?>
<div class="card form-card">
  <h1><?= e($pageTitle) ?></h1>
  <form method="post" data-validate>
    <?= csrf_field() ?>
    <div class="form-group"><label for="doctor_id">Dokter</label>
      <select id="doctor_id" name="doctor_id" required><option value="">- Pilih dokter -</option>
        <?php foreach ($doctors as $d): ?><option value="<?= (int)$d['id'] ?>" <?= (string)$v('doctor_id') === (string)$d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach; ?></select>
      <span class="field-error"><?= e($err['doctor_id'] ?? '') ?></span></div>
    <div class="form-group"><label for="day_of_week">Hari</label>
      <select id="day_of_week" name="day_of_week" required><option value="">- Pilih hari -</option>
        <?php foreach ($days as $d): ?><option <?= $v('day_of_week') === $d ? 'selected' : '' ?>><?= $d ?></option><?php endforeach; ?></select>
      <span class="field-error"><?= e($err['day_of_week'] ?? '') ?></span></div>
    <div class="row">
      <div class="form-group"><label for="start_time">Jam mulai</label><input type="time" id="start_time" name="start_time" required value="<?= e($t('start_time')) ?>">
        <span class="field-error"><?= e($err['start_time'] ?? '') ?></span></div>
      <div class="form-group"><label for="end_time">Jam selesai</label><input type="time" id="end_time" name="end_time" required value="<?= e($t('end_time')) ?>">
        <span class="field-error"><?= e($err['end_time'] ?? '') ?></span></div>
    </div>
    <div class="actions"><button class="btn" type="submit">Simpan</button><a class="btn btn-outline" href="<?= url('admin/jadwal/index.php') ?>">Batal</a></div>
  </form>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
