<?php
require_once __DIR__ . '/../includes/auth.php';
require_login(['pasien']);
$pageTitle = 'Booking Janji Temu';
$patient = patient_of_user($pdo, current_user()['id']);

// Mode reschedule: ?reschedule=ID (hanya ubah tanggal & jam; status kembali "pending")
$resId = (int)($_GET['reschedule'] ?? $_POST['reschedule'] ?? 0);
$res = null;
if ($resId) {
    $s = $pdo->prepare("SELECT * FROM appointments WHERE id = ? AND patient_id = ? AND status IN ('pending','confirmed')");
    $s->execute([$resId, $patient['id']]);
    $res = $s->fetch();
    if (!$res) { set_flash('Janji temu ini tidak dapat diubah.', 'error'); redirect('pasien/janji-temu.php'); }
}

$services = $pdo->query('SELECT * FROM services WHERE is_active = 1 ORDER BY name')->fetchAll();
$doctors = $pdo->query('SELECT d.id, d.specialization, u.name FROM doctors d JOIN users u ON u.id = d.user_id WHERE d.is_active = 1 ORDER BY u.name')->fetchAll();
$err = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $serviceId = $res ? (int)$res['service_id'] : (int)($_POST['service_id'] ?? 0);
    $doctorId  = $res ? (int)$res['doctor_id']  : (int)($_POST['doctor_id'] ?? 0);
    $date = $_POST['date'] ?? '';
    $time = $_POST['time'] ?? '';
    $complaint = trim($_POST['complaint'] ?? '');

    $ok = $pdo->prepare('SELECT COUNT(*) FROM services WHERE id = ? AND is_active = 1'); $ok->execute([$serviceId]);
    if (!$ok->fetchColumn()) $err['service_id'] = 'Pilih layanan yang valid.';
    $ok = $pdo->prepare('SELECT COUNT(*) FROM doctors WHERE id = ? AND is_active = 1'); $ok->execute([$doctorId]);
    if (!$ok->fetchColumn()) $err['doctor_id'] = 'Pilih dokter yang valid.';
    if ($date < date('Y-m-d') || $date > date('Y-m-d', strtotime('+90 days'))) $err['date'] = 'Tanggal harus dalam 90 hari ke depan.';
    if (mb_strlen($complaint) > 500) $err['complaint'] = 'Keluhan maksimal 500 karakter.';
    if (!$err && !in_array($time, get_available_slots($pdo, $doctorId, $date, $resId), true)) {
        $err['time'] = 'Jam tidak tersedia. Silakan pilih jam lain.';
    }
    if (!$err) {
        try {
            if ($res) {
                $pdo->prepare("UPDATE appointments SET appointment_date = ?, appointment_time = ?, status = 'pending' WHERE id = ?")
                    ->execute([$date, $time . ':00', $resId]);
                set_flash('Jadwal berhasil diubah. Menunggu konfirmasi ulang dari klinik.');
            } else {
                $pdo->prepare('INSERT INTO appointments (patient_id, doctor_id, service_id, appointment_date, appointment_time, complaint) VALUES (?,?,?,?,?,?)')
                    ->execute([$patient['id'], $doctorId, $serviceId, $date, $time . ':00', $complaint ?: null]);
                set_flash('Booking berhasil. Menunggu konfirmasi dari klinik.');
            }
            redirect('pasien/janji-temu.php');
        } catch (PDOException $ex) {
            // 23000 = pelanggaran UNIQUE: slot diambil pasien lain di waktu yang sama
            if ($ex->getCode() === '23000') $err['time'] = 'Maaf, jam ini baru saja dipesan orang lain. Pilih jam lain.';
            elseif ($ex->getCode() === '45000') $err['time'] = $ex->errorInfo[2] ?? 'Booking ditolak.';   // pesan dari trigger
            else $err['time'] = 'Terjadi kesalahan, coba lagi.';
        }
    }
}

$sel = [
    'service_id' => $res['service_id'] ?? old('service_id'),
    'doctor_id'  => $res['doctor_id'] ?? old('doctor_id'),
    'date'       => old('date', $res['appointment_date'] ?? ''),
    'time'       => old('time', $res ? jam($res['appointment_time']) : ''),
    'complaint'  => old('complaint', $res['complaint'] ?? ''),
];
$extraScripts = ['assets/js/booking.js'];
require __DIR__ . '/../includes/header.php';
?>
<div class="card form-card form-wide">
  <h1><?= $res ? 'Ubah Jadwal Janji Temu' : 'Booking Janji Temu' ?></h1>
  <form method="post" id="booking-form" data-validate data-api="<?= url('api/cek-slot.php') ?>" data-exclude="<?= (int)$resId ?>">
    <?= csrf_field() ?>
    <?php if ($res): ?><input type="hidden" name="reschedule" value="<?= (int)$resId ?>"><?php endif; ?>

    <div class="form-group">
      <label for="service_id">Layanan</label>
      <select id="service_id" name="service_id" required <?= $res ? 'disabled' : '' ?>>
        <option value="">- Pilih layanan -</option>
        <?php foreach ($services as $s): ?>
          <option value="<?= (int)$s['id'] ?>" <?= (string)$sel['service_id'] === (string)$s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?> (<?= rupiah($s['price']) ?>)</option>
        <?php endforeach; ?>
      </select>
      <span class="field-error"><?= e($err['service_id'] ?? '') ?></span>
    </div>

    <div class="form-group">
      <label for="doctor_id">Dokter</label>
      <?php if ($res): ?>
        <input type="hidden" name="doctor_id" value="<?= (int)$res['doctor_id'] ?>">
        <select disabled><?php foreach ($doctors as $d) if ($d['id'] == $res['doctor_id']) echo '<option>' . e($d['name']) . '</option>'; ?></select>
      <?php else: ?>
        <select id="doctor_id" name="doctor_id" required>
          <option value="">- Pilih dokter -</option>
          <?php foreach ($doctors as $d): ?>
            <option value="<?= (int)$d['id'] ?>" <?= (string)$sel['doctor_id'] === (string)$d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?> - <?= e($d['specialization']) ?></option>
          <?php endforeach; ?>
        </select>
      <?php endif; ?>
      <span class="field-error"><?= e($err['doctor_id'] ?? '') ?></span>
    </div>

    <div class="form-group">
      <label for="date">Tanggal</label>
      <input type="date" id="date" name="date" required min="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d', strtotime('+90 days')) ?>" value="<?= e($sel['date']) ?>">
      <span class="field-error"><?= e($err['date'] ?? '') ?></span>
    </div>

    <div class="form-group">
      <label>Jam tersedia</label>
      <input type="hidden" name="time" value="<?= e($sel['time']) ?>">
      <div class="slots" id="slots">Pilih dokter dan tanggal terlebih dahulu.</div>
      <span class="field-error"><?= e($err['time'] ?? '') ?></span>
    </div>

    <?php if (!$res): ?>
    <div class="form-group">
      <label for="complaint">Keluhan (opsional)</label>
      <textarea id="complaint" name="complaint" rows="3" maxlength="500"><?= e($sel['complaint']) ?></textarea>
      <span class="field-error"><?= e($err['complaint'] ?? '') ?></span>
    </div>
    <?php endif; ?>

    <div class="actions">
      <button class="btn" type="submit"><?= $res ? 'Simpan Jadwal Baru' : 'Kirim Booking' ?></button>
      <a class="btn btn-outline" href="<?= url('pasien/janji-temu.php') ?>">Batal</a>
    </div>
  </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
