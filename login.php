<?php
require_once __DIR__ . '/includes/auth.php';
if (current_user()) redirect(role_home(current_user()['role']));
$pageTitle = 'Masuk';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pw = $_POST['password'] ?? '';
    $s = $pdo->prepare('SELECT * FROM users WHERE email = ?');
    $s->execute([$email]);
    $user = $s->fetch();
    if ($user && password_verify($pw, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => (int)$user['id'], 'name' => $user['name'], 'role' => $user['role']];
        redirect(role_home($user['role']));
    }
    $error = 'Email atau password salah.';
}
require __DIR__ . '/includes/header.php';
?>
<div class="card form-card">
  <h1>Masuk</h1>
  <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
  <form method="post" data-validate>
    <?= csrf_field() ?>
    <div class="form-group">
      <label for="email">Email</label>
      <input type="email" id="email" name="email" required value="<?= e(old('email')) ?>">
      <span class="field-error"></span>
    </div>
    <div class="form-group">
      <label for="password">Password</label>
      <input type="password" id="password" name="password" required>
      <span class="field-error"></span>
    </div>
    <button class="btn" type="submit">Masuk</button>
  </form>
  <p class="muted mt">Belum punya akun? <a href="<?= url('register.php') ?>">Daftar sebagai pasien</a></p>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
