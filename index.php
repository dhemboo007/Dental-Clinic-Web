<?php
require_once __DIR__ . '/includes/auth.php';
$pageTitle = 'Beranda';
$fullWidth = true;

$services = $pdo->query('SELECT * FROM services WHERE is_active = 1 ORDER BY id LIMIT 6')->fetchAll();
$doctors = $pdo->query('SELECT d.*, u.name FROM doctors d JOIN users u ON u.id = d.user_id WHERE d.is_active = 1 ORDER BY u.name')->fetchAll();
$testimonials = $pdo->query('SELECT * FROM testimonials WHERE is_published = 1 ORDER BY created_at DESC LIMIT 6')->fetchAll();
$gallery = $pdo->query('SELECT * FROM gallery ORDER BY created_at DESC LIMIT 6')->fetchAll();

require __DIR__ . '/includes/header.php';
?>
<section class="hero">
  <div class="container">
    <h1>Senyum sehat dimulai dari sini</h1>
    <p>Perawatan gigi modern dengan dokter berpengalaman. Booking janji temu online, tanpa antre lama.</p>
    <div class="actions">
      <a class="btn" href="<?= url('pasien/booking.php') ?>">Booking Janji Temu</a>
      <a class="btn btn-outline" href="<?= url('layanan.php') ?>">Lihat Layanan</a>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <h2 class="section-title">Layanan Kami</h2>
    <div class="grid grid-3">
      <?php foreach ($services as $s): ?>
        <div class="card">
          <h3><?= e($s['name']) ?></h3>
          <p class="muted"><?= e($s['description']) ?></p>
          <p class="price">Mulai <?= rupiah($s['price']) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
    <p class="center mt"><a href="<?= url('layanan.php') ?>">Semua layanan &rarr;</a></p>
  </div>
</section>

<section class="section alt">
  <div class="container">
    <h2 class="section-title">Dokter Kami</h2>
    <div class="grid grid-3">
      <?php foreach ($doctors as $d): $img = img_url($d['photo']); ?>
        <div class="card">
          <div class="avatar"><?= $img ? '<img src="' . e($img) . '" alt="' . e($d['name']) . '">' : e(initials($d['name'])) ?></div>
          <h3><?= e($d['name']) ?></h3>
          <p class="muted"><?= e($d['specialization']) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
    <p class="center mt"><a href="<?= url('dokter.php') ?>">Profil &amp; jadwal praktik &rarr;</a></p>
  </div>
</section>

<?php if ($testimonials): ?>
<section class="section">
  <div class="container">
    <h2 class="section-title">Kata Pasien</h2>
    <div class="grid grid-3">
      <?php foreach ($testimonials as $t): ?>
        <div class="card">
          <div class="stars"><?= str_repeat('&#9733;', (int)$t['rating']) . str_repeat('&#9734;', 5 - (int)$t['rating']) ?></div>
          <p>&ldquo;<?= e($t['content']) ?>&rdquo;</p>
          <p class="muted"><strong><?= e($t['name']) ?></strong></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($gallery): ?>
<section class="section alt">
  <div class="container">
    <h2 class="section-title">Galeri Klinik</h2>
    <div class="grid grid-3">
      <?php foreach ($gallery as $g): $img = img_url($g['image']); ?>
        <div class="gal"><?= $img ? '<img src="' . e($img) . '" alt="' . e($g['title']) . '">' : e($g['title']) ?></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="section">
  <div class="container">
    <h2 class="section-title">Lokasi &amp; Kontak</h2>
    <div class="grid grid-2">
      <div class="card">
        <p><strong>Alamat</strong><br>Jl. Contoh No. 123, Jakarta</p>
        <p><strong>Telepon</strong><br>(021) 5550-1234</p>
        <p><strong>Jam operasional</strong><br>Senin&ndash;Jumat 09.00&ndash;17.00<br>Sabtu 09.00&ndash;13.00</p>
      </div>
      <iframe class="map" title="Lokasi klinik" loading="lazy"
        src="https://maps.google.com/maps?q=Jakarta&amp;z=13&amp;output=embed"></iframe>
    </div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
