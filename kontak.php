<?php
require_once __DIR__ . '/includes/auth.php';
$pageTitle = 'Kontak';
require __DIR__ . '/includes/header.php';
?>
<h1>Hubungi Kami</h1>
<div class="grid grid-2 mt">
  <div class="card">
    <p><strong>Alamat</strong><br>Jl. Contoh No. 123, Jakarta</p>
    <p><strong>Telepon / WhatsApp</strong><br>(021) 5550-1234</p>
    <p><strong>Email</strong><br>halo@dentalclinic.test</p>
    <p><strong>Jam operasional</strong><br>Senin&ndash;Jumat 09.00&ndash;17.00<br>Sabtu 09.00&ndash;13.00<br>Minggu &amp; hari libur tutup</p>
    <a class="btn" href="<?= url('pasien/booking.php') ?>">Booking Janji Temu</a>
  </div>
  <iframe class="map" title="Lokasi klinik" loading="lazy"
    src="https://maps.google.com/maps?q=Jakarta&amp;z=13&amp;output=embed"></iframe>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
