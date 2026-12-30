<?php
namespace App;

class View
{
    private const NAV = [
        'dosen' => [['dosen.php', 'Ringkasan'], ['dosen.php#kelas', 'Kelas & Sesi Absensi'], ['daftar.php', 'Daftar Mahasiswa'], ['rekap.php', 'Rekap Kehadiran'], ['pengajuan.php', 'Riwayat Izin & Sakit']],
        'mahasiswa' => [['mahasiswa.php', 'Absen Kuliah'], ['kehadiran.php', 'Kehadiranku']],
    ];

    public static function head(string $judul, array $css = []): void
    {
        $u = Auth::user();
        $file = basename($_SERVER['SCRIPT_NAME']);
        $role = $u ? ($u['role'] === 'dosen' ? 'RUANG DOSEN' : 'RUANG MAHASISWA') : 'SISTEM ABSENSI MAHASISWA';
        ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf" content="<?= e(Auth::csrf()) ?>">
<title><?= e($judul) ?> | Sistem Absensi</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css?v=<?= (int)@filemtime(__DIR__ . '/../public/assets/style.css') ?>">
<?php foreach ($css as $c): ?><link rel="stylesheet" href="<?= e($c) ?>">
<?php endforeach; ?>
</head>
<body>
<header class="topbar">
  <a class="brand" href="<?= $u ? 'dashboard.php' : 'index.php' ?>">
    <span class="brand-icon">A</span>
    <span>SIA<span class="brand-sub">Sistem Informasi Absensi</span></span>
  </a>
  <?php if ($u): ?><span class="role"><?= $role ?></span><?php else: ?><a class="btn btn-small btn-light ke-admin" href="admin.php">🔒 Admin</a><?php endif; ?>
  <?php if ($u): ?>
  <span class="profile">● <?= e($u['nama']) ?><?= $u['role'] === 'mahasiswa' ? ' · Kelas ' . e($u['kelas']) : '' ?>
    <a class="btn btn-small btn-light" href="logout.php">Keluar</a></span>
  <?php endif; ?>
</header>
<div class="layout <?= $u ? '' : 'solo' ?>">
<?php if ($u): ?>
  <nav class="navigation">
    <p class="nav-caption">MENU UTAMA</p>
    <?php foreach (self::NAV[$u['role']] as [$href, $label]): ?>
      <a class="nav-item <?= $href === $file ? 'active' : '' ?>" href="<?= e($href) ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
    <div class="nav-foot">Sistem Absensi<br><small>UAS · Pemrograman Web</small></div>
  </nav>
<?php endif; ?>
<main class="main">
<?php
        if ($f = flash()) {
            echo '<div class="notice flash notice-' . e($f[1]) . '">' . e($f[0]) . '</div>';
        }
    }

    /** Kepala halaman: label kecil, judul, keterangan. */
    public static function judul(string $eyebrow, string $h1, string $sub = ''): void
    {
        echo '<div class="page-head"><div><p class="eyebrow">' . e($eyebrow) . '</p><h1>' . e($h1) . '</h1>'
            . ($sub !== '' ? '<p>' . e($sub) . '</p>' : '') . '</div><span class="today">TAHUN AKADEMIK 2026/2027</span></div>';
    }

    public static function foot(array $js = []): void
    {
        ?>
<footer class="foot">© 2026 Sistem Absensi Mahasiswa · UAS Pemrograman Web · D4 Manajemen Informatika UNESA</footer>
</main>
</div>
<div id="toast" class="toast" role="status" aria-live="polite"></div>
<?php foreach ($js as $j): ?><script src="<?= e($j) ?>"></script>
<?php endforeach; ?>
<script src="assets/app.js"></script>
</body>
</html>
<?php
    }
}
