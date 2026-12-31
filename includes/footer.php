</main>
<footer class="footer">
  <div class="container">
    <p>&copy; <?= date('Y') ?> Dental Clinic. Jl. Contoh No. 123, Jakarta &middot; (021) 5550-1234</p>
  </div>
</footer>
<script src="<?= url('assets/js/main.js') ?>"></script>
<script src="<?= url('assets/js/validasi.js') ?>"></script>
<?php foreach (($extraScripts ?? []) as $s): ?><script src="<?= url($s) ?>"></script><?php endforeach; ?>
</body>
</html>
