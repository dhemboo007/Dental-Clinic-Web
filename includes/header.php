<?php
$u = current_user();
$pageTitle = $pageTitle ?? 'Dental Clinic';
$nav = ['index.php' => 'Beranda'];
if (!$u) {
    $nav += ['layanan.php' => 'Layanan', 'dokter.php' => 'Dokter', 'kontak.php' => 'Kontak'];
} elseif ($u['role'] === 'pasien') {
    $nav += ['pasien/dashboard.php' => 'Dashboard', 'pasien/booking.php' => 'Booking', 'pasien/janji-temu.php' => 'Janji Temu', 'pasien/riwayat.php' => 'Riwayat', 'pasien/profil.php' => 'Profil'];
} elseif ($u['role'] === 'dokter') {
    $nav += ['dokter-panel/dashboard.php' => 'Jadwal Hari Ini', 'dokter-panel/pasien.php' => 'Pasien', 'dokter-panel/rekam-medis.php' => 'Rekam Medis'];
} else {
    $nav += ['admin/dashboard.php' => 'Dashboard', 'admin/janji-temu.php' => 'Janji Temu', 'admin/pembayaran.php' => 'Pembayaran',
             'admin/pasien/index.php' => 'Pasien', 'admin/dokter/index.php' => 'Dokter', 'admin/layanan/index.php' => 'Layanan',
             'admin/jadwal/index.php' => 'Jadwal', 'admin/konten/index.php' => 'Konten', 'admin/laporan.php' => 'Laporan', 'admin/log.php' => 'Log'];
}
$script = $_SERVER['SCRIPT_NAME'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> | Dental Clinic</title>
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body>
<header class="navbar">
  <div class="nav-inner">
    <a class="brand" href="<?= url('index.php') ?>">Dental<span>Clinic</span></a>
    <button class="nav-toggle" type="button" aria-label="Buka menu" aria-expanded="false">&#9776;</button>
    <nav class="nav-links" id="nav-links">
      <?php foreach ($nav as $path => $label): $active = substr($script, -strlen($path)) === $path; ?>
        <a href="<?= url($path) ?>"<?= $active ? ' class="active"' : '' ?>><?= e($label) ?></a>
      <?php endforeach; ?>
      <?php if ($u): ?>
        <form method="post" action="<?= url('logout.php') ?>" class="nav-logout">
          <?= csrf_field() ?>
          <span class="nav-user"><?= e($u['name']) ?></span>
          <button type="submit" class="btn btn-sm btn-outline">Keluar</button>
        </form>
      <?php else: ?>
        <a class="btn btn-sm btn-outline" href="<?= url('login.php') ?>">Masuk</a>
        <a class="btn btn-sm" href="<?= url('register.php') ?>">Daftar</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main class="<?= empty($fullWidth) ? 'container' : '' ?>">
<?php if (!empty($fullWidth)): ?><div class="container"><?= show_flash() ?></div><?php else: ?><?= show_flash() ?><?php endif; ?>
