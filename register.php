<?php
require_once __DIR__ . '/includes/auth.php';
if (current_user()) redirect(role_home(current_user()['role']));
$pageTitle = 'Daftar';
$err = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $err = validate_user_input($pdo, $_POST, true) + validate_patient_extra($_POST);
    if (!$err) {
        try {
            create_patient($pdo, $_POST);
            set_flash('Registrasi berhasil. Silakan masuk.');
            redirect('login.php');
        } catch (PDOException $ex) {
            $err['email'] = 'Registrasi gagal, coba lagi.';
        }
    }
}
require __DIR__ . '/includes/header.php';
?>
<div class="card form-card form-wide">
  <h1>Daftar Pasien Baru</h1>
  <form method="post" data-validate>
    <?= csrf_field() ?>
    <div class="row">
      <div class="form-group">
        <label for="name">Nama lengkap</label>
        <input type="text" id="name" name="name" required minlength="2" maxlength="100" value="<?= e(old('name')) ?>">
        <span class="field-error"><?= e($err['name'] ?? '') ?></span>
      </div>
      <div class="form-group">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" required value="<?= e(old('email')) ?>">
        <span class="field-error"><?= e($err['email'] ?? '') ?></span>
      </div>
      <div class="form-group">
        <label for="phone">No. telepon</label>
        <input type="tel" id="phone" name="phone" pattern="[0-9+\-\s]{8,20}" data-msg="Gunakan 8-20 digit angka." value="<?= e(old('phone')) ?>">
        <span class="field-error"><?= e($err['phone'] ?? '') ?></span>
      </div>
      <div class="form-group">
        <label for="birth_date">Tanggal lahir</label>
        <input type="date" id="birth_date" name="birth_date" max="<?= date('Y-m-d') ?>" value="<?= e(old('birth_date')) ?>">
        <span class="field-error"><?= e($err['birth_date'] ?? '') ?></span>
      </div>
      <div class="form-group">
        <label for="gender">Jenis kelamin</label>
        <select id="gender" name="gender">
          <option value="">- Pilih -</option>
          <option value="L" <?= old('gender') === 'L' ? 'selected' : '' ?>>Laki-laki</option>
          <option value="P" <?= old('gender') === 'P' ? 'selected' : '' ?>>Perempuan</option>
        </select>
        <span class="field-error"><?= e($err['gender'] ?? '') ?></span>
      </div>
      <div class="form-group">
        <label for="address">Alamat</label>
        <input type="text" id="address" name="address" value="<?= e(old('address')) ?>">
      </div>
      <div class="form-group">
        <label for="password">Password (min. 8 karakter)</label>
        <input type="password" id="password" name="password" required minlength="8">
        <span class="field-error"><?= e($err['password'] ?? '') ?></span>
      </div>
      <div class="form-group">
        <label for="password2">Ulangi password</label>
        <input type="password" id="password2" name="password2" required data-match="password">
        <span class="field-error"><?= e($err['password2'] ?? '') ?></span>
      </div>
    </div>
    <button class="btn" type="submit">Daftar</button>
  </form>
  <p class="muted mt">Sudah punya akun? <a href="<?= url('login.php') ?>">Masuk</a></p>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
