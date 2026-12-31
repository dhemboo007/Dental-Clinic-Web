<?php
require_once __DIR__ . '/../../includes/auth.php';
require_login(['admin']);
$pageTitle = 'Kelola Konten';
$err = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';
    if ($act === 'add_testimonial') {
        $name = trim($_POST['name'] ?? ''); $content = trim($_POST['content'] ?? ''); $rating = (int)($_POST['rating'] ?? 5);
        if ($name === '' || mb_strlen($name) > 100) $err['name'] = 'Nama wajib diisi.';
        if ($content === '') $err['content'] = 'Isi testimoni wajib diisi.';
        if ($rating < 1 || $rating > 5) $err['rating'] = 'Rating 1-5.';
        if (!$err) {
            $pdo->prepare('INSERT INTO testimonials (name, content, rating, is_published) VALUES (?,?,?,1)')->execute([$name, $content, $rating]);
            set_flash('Testimoni ditambahkan.'); redirect('admin/konten/index.php');
        }
    } elseif ($act === 'toggle_testimonial') {
        $pdo->prepare('UPDATE testimonials SET is_published = 1 - is_published WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
        set_flash('Status tayang diperbarui.'); redirect('admin/konten/index.php');
    } elseif ($act === 'delete_testimonial') {
        $pdo->prepare('DELETE FROM testimonials WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
        set_flash('Testimoni dihapus.'); redirect('admin/konten/index.php');
    } elseif ($act === 'add_gallery') {
        $title = trim($_POST['title'] ?? '');
        if ($title === '' || mb_strlen($title) > 100) $err['title'] = 'Judul wajib diisi.';
        [$path, $upErr] = save_upload($_FILES['image'] ?? [], 'gallery');
        if ($upErr) $err['image'] = $upErr; elseif (!$path) $err['image'] = 'Pilih gambar terlebih dahulu.';
        if (!$err) {
            $pdo->prepare('INSERT INTO gallery (title, image) VALUES (?,?)')->execute([$title, $path]);
            set_flash('Foto ditambahkan ke galeri.'); redirect('admin/konten/index.php');
        }
    } elseif ($act === 'delete_gallery') {
        $s = $pdo->prepare('SELECT image FROM gallery WHERE id = ?'); $s->execute([(int)($_POST['id'] ?? 0)]);
        $img = $s->fetchColumn();
        $pdo->prepare('DELETE FROM gallery WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
        delete_upload($img ?: null);
        set_flash('Foto dihapus.'); redirect('admin/konten/index.php');
    }
}
$testi = $pdo->query('SELECT * FROM testimonials ORDER BY created_at DESC, id DESC')->fetchAll();
$gallery = $pdo->query('SELECT * FROM gallery ORDER BY created_at DESC, id DESC')->fetchAll();
require __DIR__ . '/../../includes/header.php';
?>
<h1>Kelola Konten Website</h1>

<h2 class="mt">Testimoni</h2>
<div class="card mb">
  <form method="post" data-validate>
    <?= csrf_field() ?><input type="hidden" name="action" value="add_testimonial">
    <div class="row">
      <div class="form-group"><label for="name">Nama</label><input type="text" id="name" name="name" required maxlength="100"><span class="field-error"><?= e($err['name'] ?? '') ?></span></div>
      <div class="form-group"><label for="rating">Rating</label>
        <select id="rating" name="rating"><?php for ($i = 5; $i >= 1; $i--) echo "<option value=\"$i\">$i bintang</option>"; ?></select></div>
    </div>
    <div class="form-group"><label for="content">Isi testimoni</label><textarea id="content" name="content" rows="2" required></textarea><span class="field-error"><?= e($err['content'] ?? '') ?></span></div>
    <button class="btn" type="submit">Tambah testimoni</button>
  </form>
</div>
<div class="table-wrap">
  <table>
    <thead><tr><th>Nama</th><th>Testimoni</th><th>Rating</th><th>Tayang</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($testi as $t): ?>
      <tr>
        <td><?= e($t['name']) ?></td><td><?= e($t['content']) ?></td><td><?= (int)$t['rating'] ?>/5</td>
        <td><?= $t['is_published'] ? '<span class="badge badge-ok">Ya</span>' : '<span class="badge badge-warn">Disembunyikan</span>' ?></td>
        <td><div class="actions">
          <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_testimonial"><input type="hidden" name="id" value="<?= (int)$t['id'] ?>"><button class="btn btn-sm btn-outline" type="submit"><?= $t['is_published'] ? 'Sembunyikan' : 'Tayangkan' ?></button></form>
          <form method="post" data-confirm="Hapus testimoni ini?"><?= csrf_field() ?><input type="hidden" name="action" value="delete_testimonial"><input type="hidden" name="id" value="<?= (int)$t['id'] ?>"><button class="btn btn-sm btn-danger" type="submit">Hapus</button></form>
        </div></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$testi): ?><tr><td colspan="5" class="empty">Belum ada testimoni.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

<h2 class="mt">Galeri</h2>
<div class="card mb">
  <form method="post" enctype="multipart/form-data" data-validate>
    <?= csrf_field() ?><input type="hidden" name="action" value="add_gallery">
    <div class="row">
      <div class="form-group"><label for="title">Judul foto</label><input type="text" id="title" name="title" required maxlength="100"><span class="field-error"><?= e($err['title'] ?? '') ?></span></div>
      <div class="form-group"><label for="image">Gambar (JPG/PNG/WEBP, maks. 2 MB)</label><input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp" required><span class="field-error"><?= e($err['image'] ?? '') ?></span></div>
    </div>
    <button class="btn" type="submit">Unggah foto</button>
  </form>
</div>
<div class="grid grid-3">
  <?php foreach ($gallery as $g): $img = img_url($g['image']); ?>
    <div class="card">
      <div class="gal"><?= $img ? '<img src="' . e($img) . '" alt="' . e($g['title']) . '">' : e($g['title']) . ' (file belum diunggah)' ?></div>
      <p><strong><?= e($g['title']) ?></strong></p>
      <form method="post" data-confirm="Hapus foto ini?"><?= csrf_field() ?><input type="hidden" name="action" value="delete_gallery"><input type="hidden" name="id" value="<?= (int)$g['id'] ?>"><button class="btn btn-sm btn-danger" type="submit">Hapus</button></form>
    </div>
  <?php endforeach; ?>
  <?php if (!$gallery): ?><div class="card empty">Galeri masih kosong.</div><?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
