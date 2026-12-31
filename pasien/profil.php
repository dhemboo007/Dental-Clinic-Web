<?php
require_once __DIR__ . '/../includes/auth.php';
require_login(['pasien']);
$pageTitle = 'Profil Saya';
$uid = current_user()['id'];
$s = $pdo->prepare('SELECT u.*, p.id AS pid, p.medical_no, p.birth_date, p.gender, p.address FROM users u JOIN patients p ON p.user_id = u.id WHERE u.id = ?');
$s->execute([$uid]);
$me = $s->fetch();
$err = []; $errPw = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['action'] ?? '') === 'password') {
        if (!password_verify($_POST['current'] ?? '', $me['password'])) $errPw['current'] = 'Password saat ini salah.';
        if (strlen($_POST['new'] ?? '') < 8) $errPw['new'] = 'Password baru minimal 8 karakter.';
        elseif (($_POST['new'] ?? '') !== ($_POST['new2'] ?? '')) $errPw['new2'] = 'Konfirmasi tidak cocok.';
        if (!$errPw) {
            $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([password_hash($_POST['new'], PASSWORD_DEFAULT), $uid]);
            set_flash('Password berhasil diubah.'); redirect('pasien/profil.php');
        }
    } else {
        $in = $_POST + ['email' => $me['email']];  // email tidak dapat diubah dari sini
        $in['email'] = $me['email'];
        $err = validate_user_input($pdo, $in, false, $uid) + validate_patient_extra($in);
        if (!$err) {
            $pdo->beginTransaction();
            $pdo->prepare('UPDATE users SET name = ?, phone = ? WHERE id = ?')->execute([trim($in['name']), trim($in['phone'] ?? '') ?: null, $uid]);
            $pdo->prepare('UPDATE patients SET birth_date = ?, gender = ?, address = ? WHERE id = ?')
                ->execute([($in['birth_date'] ?? '') ?: null, ($in['gender'] ?? '') ?: null, trim($in['address'] ?? '') ?: null, $me['pid']]);
            $pdo->commit();
            $_SESSION['user']['name'] = trim($in['name']);
            set_flash('Profil berhasil diperbarui.'); redirect('pasien/profil.php');
        }
    }
}
$v = fn($k) => $_POST[$k] ?? $me[$k] ?? '';
require __DIR__ . '/../includes/header.php';
?>
<div class="grid grid-2">
  <div class="card">
    <h2>Data diri</h2>
    <p class="muted">No. rekam medis: <strong><?= e($me['medical_no']) ?></strong> &middot; Email: <?= e($me['email']) ?></p>
    <form method="post" data-validate>
      <?= csrf_field() ?>
      <div class="form-group"><label for="name">Nama lengkap</label>
        <input type="text" id="name" name="name" required minlength="2" maxlength="100" value="<?= e($v('name')) ?>">
        <span class="field-error"><?= e($err['name'] ?? '') ?></span></div>
      <div class="form-group"><label for="phone">No. telepon</label>
        <input type="tel" id="phone" name="phone" pattern="[0-9+\-\s]{8,20}" data-msg="Gunakan 8-20 digit angka." value="<?= e($v('phone')) ?>">
        <span class="field-error"><?= e($err['phone'] ?? '') ?></span></div>
      <div class="form-group"><label for="birth_date">Tanggal lahir</label>
        <input type="date" id="birth_date" name="birth_date" max="<?= date('Y-m-d') ?>" value="<?= e($v('birth_date')) ?>">
        <span class="field-error"><?= e($err['birth_date'] ?? '') ?></span></div>
      <div class="form-group"><label for="gender">Jenis kelamin</label>
        <select id="gender" name="gender"><option value="">- Pilih -</option>
          <option value="L" <?= $v('gender') === 'L' ? 'selected' : '' ?>>Laki-laki</option>
          <option value="P" <?= $v('gender') === 'P' ? 'selected' : '' ?>>Perempuan</option></select></div>
      <div class="form-group"><label for="address">Alamat</label>
        <input type="text" id="address" name="address" value="<?= e($v('address')) ?>"></div>
      <button class="btn" type="submit">Simpan profil</button>
    </form>
  </div>
  <div class="card">
    <h2>Ubah password</h2>
    <form method="post" data-validate>
      <?= csrf_field() ?><input type="hidden" name="action" value="password">
      <div class="form-group"><label for="current">Password saat ini</label>
        <input type="password" id="current" name="current" required>
        <span class="field-error"><?= e($errPw['current'] ?? '') ?></span></div>
      <div class="form-group"><label for="new">Password baru</label>
        <input type="password" id="new" name="new" required minlength="8">
        <span class="field-error"><?= e($errPw['new'] ?? '') ?></span></div>
      <div class="form-group"><label for="new2">Ulangi password baru</label>
        <input type="password" id="new2" name="new2" required data-match="new">
        <span class="field-error"><?= e($errPw['new2'] ?? '') ?></span></div>
      <button class="btn" type="submit">Ubah password</button>
    </form>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
