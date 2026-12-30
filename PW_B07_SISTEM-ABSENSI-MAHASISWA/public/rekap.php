<?php
require __DIR__ . '/../bootstrap.php';
use App\{Auth, Absensi, View};

$u = Auth::wajib('dosen');
if (!isset($_GET['id'])) {
    $daftar = Absensi::matkulDosen((int)$u['id']);
    View::head('Rekap Kehadiran');
    View::judul('REKAP KEHADIRAN', 'Pilih Kelas', 'Lihat persentase kehadiran per mahasiswa.'); ?>
    <section class="panel">
      <?php if (!$daftar): ?><div class="empty">Belum ada kelas. Tambahkan dulu di menu Kelas &amp; Sesi Absensi.</div><?php endif; ?>
      <?php foreach ($daftar as $m): ?>
        <a class="activity" href="rekap.php?id=<?= (int)$m['id'] ?>"><span class="dot"></span>
          <div><b><?= e($m['nama']) ?> · Kelas <?= e($m['kelas']) ?></b><p><?= (int)$m['jml_sesi'] ?> pertemuan · <?= (int)$m['jml_mhs'] ?> mahasiswa</p></div></a>
      <?php endforeach; ?>
    </section>
    <?php View::foot();
    exit;
}
$m = Absensi::matkulMilik((int)($_GET['id'] ?? 0), (int)$u['id']);
if (!$m) { flash('Mata kuliah tidak ditemukan.', 'err'); redirect('dashboard.php'); }
$rows = Absensi::rekap((int)$m['id']);

if (isset($_GET['csv'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="rekap-' . preg_replace('/\W+/', '-', $m['nama']) . '-kelas-' . $m['kelas'] . '.csv"');
    echo "\xEF\xBB\xBF";
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Nama', 'NIM', 'Hadir', 'Izin', 'Sakit', 'Total Pertemuan', 'Persen Hadir']);
    foreach ($rows as $r) {
        fputcsv($out, [$r['nama'], $r['nim_nip'], $r['hadir'], $r['izin'], $r['sakit'], $r['total'], Absensi::persen((int)$r['hadir'], (int)$r['total']) . '%']);
    }
    exit;
}

View::head('Rekap ' . $m['nama']);
View::judul('REKAP KEHADIRAN', $m['nama'] . ' · Kelas ' . $m['kelas']); ?>
<a class="back" href="rekap.php">← Kembali</a>
<div class="row end">
  <a class="btn btn-primary" href="rekap.php?id=<?= (int)$m['id'] ?>&csv=1">⬇ Unduh CSV</a>
</div>
<div class="table-wrap">
<table>
  <thead><tr><th>Nama</th><th>NIM</th><th>Hadir</th><th>Izin</th><th>Sakit</th><th>Kehadiran</th></tr></thead>
  <tbody>
  <?php if (!$rows): ?><tr><td colspan="6" class="muted">Belum ada mahasiswa di kelas ini.</td></tr><?php endif; ?>
  <?php foreach ($rows as $r):
      $p = Absensi::persen((int)$r['hadir'], (int)$r['total']);
      $tone = $p >= 75 ? 'good' : ($p >= 50 ? 'mid' : 'low'); ?>
    <tr>
      <td><?= e($r['nama']) ?></td><td><?= e($r['nim_nip']) ?></td>
      <td><?= (int)$r['hadir'] ?>/<?= (int)$r['total'] ?></td><td><?= (int)$r['izin'] ?></td><td><?= (int)$r['sakit'] ?></td>
      <td><div class="meter small"><span class="meter-<?= $tone ?>" style="width:<?= $p ?>%"></span></div><b><?= $p ?>%</b></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php View::foot();
