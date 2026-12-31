<?php
require_once __DIR__ . '/../../includes/auth.php';
require_login(['admin']);
$id = (int)($_GET['id'] ?? 0);
$me = null;
if ($id) {
    $s = $pdo->prepare('SELECT d.*, u.name, u.email, u.phone FROM doctors d JOIN users u ON u.id = d.user_id WHERE d.id = ?');
    $s->execute([$id]); $me = $s->fetch();
    if (!$me) { set_flash('Dokter tidak ditemukan.', 'error'); redirect('admin/dokter/index.php'); }
}
$pageTitle = $me ? 'Ubah Dokter' : 'Tambah Dokter';
$err = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $err = validate_user_input($pdo, $_POST, !$me, $me ? (int)$me['user_id'] : 0);
    $spec = trim($_POST['specialization'] ?? '');
    if ($spec === '' || mb_strlen($spec) > 100) $err['specialization'] = 'Spesialisasi wajib diisi (maks. 100 karakter).';
    [$photo, $photoErr] = save_upload($_FILES['photo'] ?? [], 'doctors');
    if ($photoErr) $err['photo'] = $photoErr;

    if (!$err) {
        $active = isset($_POST['is_active']) ? 1 : 0;
        $bio = trim($_POST['bio'] ?? '') ?: null;
        try {
            $pdo->beginTransaction();
            if ($me) {
                $pdo->prepare('UPDATE users SET name = ?, email = ?, phone = ? WHERE id = ?')
                    ->execute([trim($_POST['name']), trim($_POST['email']), trim($_POST['phone'] ?? '') ?: null, $me['user_id']]);
                if (($_POST['password'] ?? '') !== '') $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([password_hash($_POST['password'], PASSWORD_DEFAULT), $me['user_id']]);
                $pdo->prepare('UPDATE doctors SET specialization = ?, bio = ?, is_active = ?, photo = COALESCE(?, photo) WHERE id = ?')
                    ->execute([$spec, $bio, $active, $photo, $id]);
            } else {
                $pdo->prepare("INSERT INTO users (name, email, password, phone, role) VALUES (?,?,?,?, 'dokter')")
                    ->execute([trim($_POST['name']), trim($_POST['email']), password_hash($_POST['password'], PASSWORD_DEFAULT), trim($_POST['phone'] ?? '') ?: null]);
                $pdo->prepare('INSERT INTO doctors (user_id, specialization, bio, photo, is_active) VALUES (?,?,?,?,?)')
                    ->execute([$pdo->lastInsertId(), $spec, $bio, $photo, $active]);
            }
            $pdo->commit();
            if ($me && $photo) delete_upload($me['photo']);
            set_flash('Data dokter tersimpan.');
            redirect('admin/dokter/index.php');
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            delete_upload($photo);
            $err['email'] = 'Gagal menyimpan data.';
        }
    }
}
$v = fn($k) => $_POST[$k] ?? ($me[$k] ?? '');
$active = $_SERVER['REQUEST_METHOD'] === 'POST' ? isset($_POST['is_active']) : ($me ? (bool)$me['is_active'] : true);
require __DIR__ . '/../../includes/header.php';
?>
<div class="card form-card form-wide">
  <h1><?= e($pageTitle) ?></h1>
  <form method="post" enctype="multipart/form-data" data-validate>
    <?= csrf_field() ?>
    <div class="row">
      <div class="form-group"><label for="name">Nama (beserta gelar)</label>
        <input type="text" id="name" name="name" required maxlength="100" value="<?= e($v('name')) ?>">
        <span class="field-error"><?= e($err['name'] ?? '') ?></span></div>
      <div class="form-group"><label for="email">Email (untuk login)</label>
        <input type="email" id="email" name="email" required value="<?= e($v('email')) ?>">
        <span class="field-error"><?= e($err['email'] ?? '') ?></span></div>
      <div class="form-group"><label for="phone">No. telepon</label>
        <input type="tel" id="phone" name="phone" pattern="[0-9+\-\s]{8,20}" data-msg="Gunakan 8-20 digit angka." value="<?= e($v('phone')) ?>">
        <span class="field-error"><?= e($err['phone'] ?? '') ?></span></div>
      <div class="form-group"><label for="password">Password <?= $me ? '(kosongkan jika tidak diubah)' : '' ?></label>
        <input type="password" id="password" name="password" minlength="8" <?= $me ? '' : 'required' ?>>
        <span class="field-error"><?= e($err['password'] ?? '') ?></span></div>
      <div class="form-group"><label for="specialization">Spesialisasi</label>
        <input type="text" id="specialization" name="specialization" required maxlength="100" value="<?= e($v('specialization')) ?>">
        <span class="field-error"><?= e($err['specialization'] ?? '') ?></span></div>
      <div class="form-group"><label for="photo">Foto (JPG/PNG/WEBP, maks. 2 MB)</label>
        <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp">
        <span class="field-error"><?= e($err['photo'] ?? '') ?></span></div>
    </div>
    <div class="form-group"><label for="bio">Profil singkat</label><textarea id="bio" name="bio" rows="3"><?= e($v('bio')) ?></textarea></div>
    <div class="form-group"><label><input type="checkbox" name="is_active" value="1" <?= $active ? 'checked' : '' ?>> Aktif (tampil di website dan bisa dipilih pasien)</label></div>
    <div class="actions"><button class="btn" type="submit">Simpan</button><a class="btn btn-outline" href="<?= url('admin/dokter/index.php') ?>">Batal</a></div>
  </form>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
