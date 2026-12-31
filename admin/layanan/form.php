<?php
require_once __DIR__ . '/../../includes/auth.php';
require_login(['admin']);
$id = (int)($_GET['id'] ?? 0);
$me = null;
if ($id) {
    $s = $pdo->prepare('SELECT * FROM services WHERE id = ?'); $s->execute([$id]); $me = $s->fetch();
    if (!$me) { set_flash('Layanan tidak ditemukan.', 'error'); redirect('admin/layanan/index.php'); }
}
$pageTitle = $me ? 'Ubah Layanan' : 'Tambah Layanan';
$err = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? ''); $price = $_POST['price'] ?? ''; $dur = $_POST['duration_minutes'] ?? '';
    if ($name === '' || mb_strlen($name) > 100) $err['name'] = 'Nama wajib diisi (maks. 100 karakter).';
    if (!is_numeric($price) || $price < 0 || $price > 999999999) $err['price'] = 'Harga harus berupa angka 0 atau lebih.';
    if (!ctype_digit((string)$dur) || $dur < 5 || $dur > 480) $err['duration_minutes'] = 'Durasi 5-480 menit.';
    if (!$err) {
        $data = [$name, trim($_POST['description'] ?? '') ?: null, $price, (int)$dur, isset($_POST['is_active']) ? 1 : 0];
        if ($me) $pdo->prepare('UPDATE services SET name=?, description=?, price=?, duration_minutes=?, is_active=? WHERE id=?')->execute(array_merge($data, [$id]));
        else $pdo->prepare('INSERT INTO services (name, description, price, duration_minutes, is_active) VALUES (?,?,?,?,?)')->execute($data);
        set_flash('Layanan tersimpan.');
        redirect('admin/layanan/index.php');
    }
}
$v = fn($k, $d = '') => $_POST[$k] ?? ($me[$k] ?? $d);
$active = $_SERVER['REQUEST_METHOD'] === 'POST' ? isset($_POST['is_active']) : ($me ? (bool)$me['is_active'] : true);
require __DIR__ . '/../../includes/header.php';
?>
<div class="card form-card">
  <h1><?= e($pageTitle) ?></h1>
  <form method="post" data-validate>
    <?= csrf_field() ?>
    <div class="form-group"><label for="name">Nama layanan</label>
      <input type="text" id="name" name="name" required maxlength="100" value="<?= e($v('name')) ?>"><span class="field-error"><?= e($err['name'] ?? '') ?></span></div>
    <div class="form-group"><label for="description">Deskripsi</label><textarea id="description" name="description" rows="3"><?= e($v('description')) ?></textarea></div>
    <div class="row">
      <div class="form-group"><label for="price">Harga (Rp)</label>
        <input type="number" id="price" name="price" required min="0" step="1000" value="<?= e($v('price', 0)) ?>"><span class="field-error"><?= e($err['price'] ?? '') ?></span></div>
      <div class="form-group"><label for="duration_minutes">Durasi (menit)</label>
        <input type="number" id="duration_minutes" name="duration_minutes" required min="5" max="480" value="<?= e($v('duration_minutes', 30)) ?>"><span class="field-error"><?= e($err['duration_minutes'] ?? '') ?></span></div>
    </div>
    <div class="form-group"><label><input type="checkbox" name="is_active" value="1" <?= $active ? 'checked' : '' ?>> Aktif</label></div>
    <div class="actions"><button class="btn" type="submit">Simpan</button><a class="btn btn-outline" href="<?= url('admin/layanan/index.php') ?>">Batal</a></div>
  </form>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
