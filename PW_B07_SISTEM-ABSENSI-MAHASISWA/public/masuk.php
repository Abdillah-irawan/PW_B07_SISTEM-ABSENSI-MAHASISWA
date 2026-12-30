<?php
require __DIR__ . '/../bootstrap.php';
use App\{Auth, View};

if (Auth::user()) redirect('dashboard.php');

$peran = ($_GET['peran'] ?? '') === 'dosen' ? 'dosen' : 'mahasiswa';
$nama = $peran === 'dosen' ? 'Dosen' : 'Mahasiswa';
$idLabel = $peran === 'dosen' ? 'NIP' : 'NIM';
$mode = ($_GET['mode'] ?? '') === 'daftar' ? 'daftar' : 'masuk';
$err = '';
$old = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::checkCsrf();
    if (($_POST['aksi'] ?? '') === 'masuk') {
        $err = Auth::masuk(trim($_POST['id'] ?? ''), $_POST['password'] ?? '', $peran) ?? '';
    } else {
        $mode = 'daftar';
        $old = $_POST;
        $_POST['role'] = $peran;
        $err = Auth::register($_POST) ?? '';
    }
    if ($err === '') redirect('dashboard.php');
}

View::head('Masuk ' . $nama); ?>
<a class="back" href="index.php">← Ganti peran</a>
<section class="card auth auth-solo auth-<?= $peran ?>">
  <h1 class="auth-title"><?= $peran === 'dosen' ? '🧑‍🏫' : '🎒' ?> Halaman <?= $nama ?></h1>
  <div class="tabs" role="tablist">
    <button class="tab <?= $mode === 'masuk' ? 'on' : '' ?>" data-tab="masuk" role="tab">Masuk</button>
    <button class="tab <?= $mode === 'daftar' ? 'on' : '' ?>" data-tab="daftar" role="tab">Daftar</button>
  </div>
  <?php if ($err): ?><div class="notice notice-err"><?= e($err) ?></div><?php endif; ?>

  <form method="post" class="form pane <?= $mode === 'masuk' ? 'show' : '' ?>" data-pane="masuk">
    <input type="hidden" name="csrf" value="<?= e(Auth::csrf()) ?>">
    <input type="hidden" name="aksi" value="masuk">
    <label><?= $idLabel ?><input name="id" required autocomplete="username" placeholder="<?= $peran === 'dosen' ? 'contoh: 198001012005' : 'contoh: 25051204001' ?>"></label>
    <label>Kata sandi
      <div class="pw"><input type="password" name="password" required autocomplete="current-password">
      <button type="button" class="eye" aria-label="Tampilkan kata sandi">👁</button></div>
    </label>
    <button class="btn btn-primary">Masuk</button>
  </form>

  <form method="post" class="form pane <?= $mode === 'daftar' ? 'show' : '' ?>" data-pane="daftar">
    <input type="hidden" name="csrf" value="<?= e(Auth::csrf()) ?>">
    <input type="hidden" name="aksi" value="daftar">
    <label>Nama lengkap<input name="nama" required maxlength="100" value="<?= e($old['nama'] ?? '') ?>"></label>
    <label><?= $idLabel ?><input name="id" required maxlength="20" value="<?= e($old['id'] ?? '') ?>"></label>
    <?php if ($peran === 'mahasiswa'): ?>
      <label>Kelas
        <select name="kelas">
          <?php foreach (['A', 'B', 'C'] as $k): ?><option <?= ($old['kelas'] ?? '') === $k ? 'selected' : '' ?>><?= $k ?></option><?php endforeach; ?>
        </select>
      </label>
    <?php else: ?>
      <label>Kode dosen<input name="kode_dosen" required placeholder="diberikan oleh admin prodi"></label>
    <?php endif; ?>
    <label>Kata sandi (min. 6 karakter)
      <div class="pw"><input type="password" name="password" required minlength="6" autocomplete="new-password">
      <button type="button" class="eye" aria-label="Tampilkan kata sandi">👁</button></div>
    </label>
    <button class="btn btn-primary">Buat akun <?= strtolower($nama) ?></button>
  </form>
</section>
<?php View::foot();
