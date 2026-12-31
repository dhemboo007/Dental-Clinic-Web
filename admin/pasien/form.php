<?php
// Tambah (tanpa ?id) dan ubah (?id=) pasien dalam satu file.
require_once __DIR__ . '/../../includes/auth.php';
require_login(['admin']);
$id = (int)($_GET['id'] ?? 0);
$me = null;
if ($id) {
    $s = $pdo->prepare('SELECT p.*, u.name, u.email, u.phone FROM patients p JOIN users u ON u.id = p.user_id WHERE p.id = ?');
    $s->execute([$id]); $me = $s->fetch();
    if (!$me) { set_flash('Pasien tidak ditemukan.', 'error'); redirect('admin/pasien/index.php'); }
}
$pageTitle = $me ? 'Ubah Pasien' : 'Tambah Pasien';
$err = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $err = validate_user_input($pdo, $_POST, !$me, $me ? (int)$me['user_id'] : 0) + validate_patient_extra($_POST);
    if (!$err) {
        try {
            if ($me) {
                $pdo->beginTransaction();
                $pdo->prepare('UPDATE users SET name = ?, email = ?, phone = ? WHERE id = ?')
                    ->execute([trim($_POST['name']), trim($_POST['email']), trim($_POST['phone'] ?? '') ?: null, $me['user_id']]);
                if (($_POST['password'] ?? '') !== '') {
                    $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([password_hash($_POST['password'], PASSWORD_DEFAULT), $me['user_id']]);
                }
                $pdo->prepare('UPDATE patients SET birth_date = ?, gender = ?, address = ? WHERE id = ?')
                    ->execute([($_POST['birth_date'] ?? '') ?: null, ($_POST['gender'] ?? '') ?: null, trim($_POST['address'] ?? '') ?: null, $id]);
                $pdo->commit();
            } else {
                create_patient($pdo, $_POST);
            }
            set_flash('Data pasien tersimpan.');
            redirect('admin/pasien/index.php');
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $err['email'] = 'Gagal menyimpan data.';
        }
    }
}
$v = fn($k) => $_POST[$k] ?? ($me[$k] ?? '');
require __DIR__ . '/../../includes/header.php';
?>
<div class="card form-card form-wide">
  <h1><?= e($pageTitle) ?></h1>
  <form method="post" data-validate>
    <?= csrf_field() ?>
    <div class="row">
      <div class="form-group"><label for="name">Nama lengkap</label>
        <input type="text" id="name" name="name" required minlength="2" maxlength="100" value="<?= e($v('name')) ?>">
        <span class="field-error"><?= e($err['name'] ?? '') ?></span></div>
      <div class="form-group"><label for="email">Email</label>
        <input type="email" id="email" name="email" required value="<?= e($v('email')) ?>">
        <span class="field-error"><?= e($err['email'] ?? '') ?></span></div>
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
      <div class="form-group"><label for="password">Password <?= $me ? '(kosongkan jika tidak diubah)' : '' ?></label>
        <input type="password" id="password" name="password" minlength="8" <?= $me ? '' : 'required' ?>>
        <span class="field-error"><?= e($err['password'] ?? '') ?></span></div>
    </div>
    <div class="actions"><button class="btn" type="submit">Simpan</button><a class="btn btn-outline" href="<?= url('admin/pasien/index.php') ?>">Batal</a></div>
  </form>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
