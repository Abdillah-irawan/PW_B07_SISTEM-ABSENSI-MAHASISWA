<?php
require __DIR__ . '/../bootstrap.php';
use App\{Auth, Absensi, View};

// Riwayat saja. Keputusan setuju/tolak dibuat langsung di halaman pertemuan (tabel daftar mahasiswa).
$u = Auth::wajib('dosen');
$daftar = Absensi::pengajuanDosen((int)$u['id'], true);

View::head('Riwayat Izin & Sakit');
View::judul('RUANG DOSEN', 'Riwayat Izin & Sakit', 'Semua pengajuan dari mahasiswa. Setujui atau tolak langsung dari halaman pertemuan.'); ?>
<?php if (!$daftar): ?><div class="empty">Belum ada pengajuan izin atau sakit.</div><?php endif; ?>
<?php if ($daftar): ?>
<div class="table-wrap">
<table>
  <thead><tr><th>Mahasiswa</th><th>Mata kuliah</th><th>Jenis</th><th>Alasan &amp; bukti</th><th>Status</th></tr></thead>
  <tbody>
  <?php foreach ($daftar as $p): ?>
    <tr>
      <td><b><?= e($p['mhs']) ?></b><br><span class="muted"><?= e($p['nim_nip']) ?></span></td>
      <td><?= e($p['matkul']) ?> · Kelas <?= e($p['kelas']) ?><br>
        <a href="sesi.php?id=<?= (int)$p['sesi_id'] ?>#pengajuan">Pertemuan <?= (int)$p['pertemuan'] ?> · <?= e(date('d M Y', strtotime($p['tanggal']))) ?></a></td>
      <td><span class="badge st-<?= e($p['jenis']) ?>"><?= e(ucfirst($p['jenis'])) ?></span></td>
      <td><?= nl2br(e($p['alasan'])) ?><br>
        <?php if ($p['berkas_path']): ?><a href="bukti.php?id=<?= (int)$p['id'] ?>" target="_blank" rel="noopener">📎 <?= e($p['berkas_nama']) ?></a>
        <?php else: ?><span class="muted">Tanpa berkas</span><?php endif; ?>
        <?php if ($p['catatan_dosen']): ?><br><span class="muted">Catatan: <?= e($p['catatan_dosen']) ?></span><?php endif; ?></td>
      <td><span class="badge p-<?= e($p['status']) ?>"><?= e($p['status']) ?></span>
        <?php if ($p['status'] === 'menunggu'): ?><br><a href="sesi.php?id=<?= (int)$p['sesi_id'] ?>#pengajuan">Tinjau →</a><?php endif; ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php endif; ?>
<?php View::foot();
