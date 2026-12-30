<?php
require __DIR__ . '/../bootstrap.php';
use App\{Auth, Absensi, View};

$u = Auth::wajib('dosen');
$rows = Absensi::mahasiswaDosen((int)$u['id']);

View::head('Daftar Mahasiswa');
View::judul('DAFTAR MAHASISWA', 'Mahasiswa di Kelas Diampu', 'Mahasiswa yang terdaftar pada kelas mata kuliahmu.'); ?>
<section class="panel">
  <div class="toolbar"><input id="cari" type="search" placeholder="Cari nama atau NIM…" aria-label="Cari mahasiswa"></div>
  <div class="table-wrap">
  <table id="tabel">
    <thead><tr><th>NIM</th><th>Nama</th><th>Kelas</th><th>Mata Kuliah</th></tr></thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="4" class="muted">Belum ada mahasiswa di kelas yang kamu ampu.</td></tr><?php endif; ?>
    <?php foreach ($rows as $r): ?>
      <tr><td><?= e($r['nim_nip']) ?></td><td><?= e($r['nama']) ?></td>
          <td><span class="badge">Kelas <?= e($r['kelas']) ?></span></td><td><?= e($r['matkul']) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</section>
<?php View::foot();
