<?php
require __DIR__ . '/../bootstrap.php';
use App\{Auth, Absensi, View};

$u = Auth::wajib('mahasiswa');
$riwayat = Absensi::riwayat($u);
$label = ['hadir' => 'Hadir', 'izin' => 'Izin', 'sakit' => 'Sakit', 'alpa' => 'Alpa'];
$via = ['qr' => 'Scan QR', 'manual' => 'Isi kode', 'dosen' => 'Dicatat dosen'];

View::head('Kehadiranku');
View::judul('RUANG MAHASISWA', 'Kehadiranku', 'Riwayat absenmu per mata kuliah. Kalau sakit atau izin, kirim buktinya dari sini.'); ?>
<?php if (!$riwayat): ?><div class="empty">Belum ada mata kuliah untuk Kelas <?= e($u['kelas']) ?>. Tunggu dosen menambahkannya ya.</div><?php endif; ?>

<?php foreach ($riwayat as $r) foreach (Absensi::pertemuanMhs((int)$r['id'], (int)$u['id']) as $x):
    if ($x['p_status'] !== 'disetujui') continue;
    $d = Absensi::pengajuanMhs((int)$x['id'], (int)$u['id']);
    if (!$d['diputuskan_at'] || strtotime($d['diputuskan_at']) < time() - 3600) continue; ?>
  <div class="notice">✅ Pengajuan <?= e($x['jenis']) ?> <b><?= e($r['nama']) ?> · P<?= (int)$x['pertemuan'] ?></b> disetujui dosen.
    <?php if ($x['catatan_dosen']): ?><br>Catatan: <?= e($x['catatan_dosen']) ?><?php endif; ?></div>
<?php endforeach; ?>
<?php foreach ($riwayat as $r) foreach (Absensi::pertemuanMhs((int)$r['id'], (int)$u['id']) as $x):
    if ($x['p_status'] !== 'ditolak' || $x['status'] !== 'alpa') continue;
    $batas = $x['batas_ulang']; ?>
  <div class="notice notice-err">❌ Pengajuan <?= e($x['jenis']) ?> <b><?= e($r['nama']) ?> · P<?= (int)$x['pertemuan'] ?></b> ditolak dosen.
    <?php if ($x['catatan_dosen']): ?><br>Catatan: <?= e($x['catatan_dosen']) ?><?php endif; ?><br>
    <?php if (Absensi::lewat($batas)): ?>Batas ajukan ulang sudah lewat.
    <?php else: ?><?php if ($batas): ?>Ajukan ulang sebelum <b><?= e(Absensi::tglJam($batas)) ?> WIB</b>. <?php endif; ?><a href="ajukan.php?sesi=<?= (int)$x['id'] ?>"><b>Ajukan ulang →</b></a><?php endif; ?></div>
<?php endforeach; ?>

<?php foreach ($riwayat as $r):
    $p = Absensi::persen((int)$r['hadir'], (int)$r['total']);
    $tone = $p >= 75 ? 'good' : ($p >= 50 ? 'mid' : 'low');
    $rows = Absensi::pertemuanMhs((int)$r['id'], (int)$u['id']); ?>
  <section class="panel kehadiran-card">
    <div class="row between">
      <h3><?= e($r['nama']) ?></h3>
      <span class="big-num"><?= $p ?>%</span>
    </div>
<?php if ($r['berakhir_pada']): ?><p class="muted"><?= Absensi::kelasAktif($r['berakhir_pada']) ? 'Kelas ditutup ' : '🔒 Kelas sudah ditutup ' ?><?= e(Absensi::tglJam($r['berakhir_pada'])) ?> WIB</p><?php endif; ?>
    <div class="meter"><span class="meter-<?= $tone ?>" style="width:<?= $p ?>%"></span></div>
    <p class="muted">Hadir <?= (int)$r['hadir'] ?> dari <?= (int)$r['total'] ?> pertemuan · izin <?= (int)$r['izin'] ?> · sakit <?= (int)$r['sakit'] ?></p>
    <?php if ($r['total'] > 0 && $p < 75): ?><p class="warn">Di bawah 75%, yuk jangan sampai ketinggalan lagi.</p><?php endif; ?>

    <div class="table-wrap">
    <table>
      <thead><tr><th>Pertemuan</th><th>Tanggal</th><th>Status</th><th>Keterangan</th></tr></thead>
      <tbody>
      <?php if (!$rows): ?><tr><td colspan="4" class="muted">Belum ada pertemuan.</td></tr><?php endif; ?>
      <?php foreach ($rows as $x):
          $belumAbsen = $x['aktif'] && $x['status_db'] === null; ?>
        <tr>
          <td>P<?= (int)$x['pertemuan'] ?></td>
          <td><?= e(date('d M Y', strtotime($x['tanggal']))) ?></td>
          <td>
            <?php if ($belumAbsen): ?><span class="muted">Sesi masih terbuka</span>
            <?php else: ?><span class="badge st-<?= e($x['status']) ?>"><?= e($label[$x['status']]) ?></span><?php endif; ?>
          </td>
          <td>
            <?php if ($x['status_db'] !== null && $x['via']): ?><span class="muted"><?= e($via[$x['via']] ?? '') ?><?= $x['waktu'] ? ' · ' . e(date('H:i', strtotime($x['waktu']))) : '' ?></span><?php endif; ?>
            <?php if ($x['p_id']): ?>
              <div><span class="badge p-<?= e($x['p_status']) ?>">Pengajuan <?= e($x['jenis']) ?> · <?= e($x['p_status']) ?></span>
              <?php if ($x['p_status'] === 'ditolak' && $x['catatan_dosen']): ?><span class="muted">Catatan dosen: <?= e($x['catatan_dosen']) ?></span><?php endif; ?></div>
            <?php endif; ?>
            <?php $batas = Absensi::batasKirim($x, $x['p_id'] ? ['status' => $x['p_status'], 'batas_ulang' => $x['batas_ulang']] : null);
            if ($x['status'] === 'alpa' && $x['p_status'] !== 'disetujui' && Absensi::lewat($batas)): ?>
              <div class="muted">Batas pengajuan sudah lewat.</div>
            <?php elseif ($x['status'] === 'alpa' && $x['p_status'] !== 'disetujui'): ?>
              <?php if ($batas): ?><div class="warn">Sampai <?= e(Absensi::tglJam($batas)) ?> WIB</div><?php endif; ?>
              <a class="btn btn-small" href="ajukan.php?sesi=<?= (int)$x['id'] ?>"><?= !$x['p_id'] ? 'Ajukan izin / sakit' : ($x['p_status'] === 'ditolak' ? 'Ajukan ulang' : 'Lihat / ubah pengajuan') ?></a>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    </div>
  </section>
<?php endforeach; ?>
<?php $menunggu = false;
foreach ($riwayat as $r) foreach (Absensi::pertemuanMhs((int)$r['id'], (int)$u['id']) as $x) if ($x['p_status'] === 'menunggu') $menunggu = true;
if ($menunggu): ?><div data-autorefresh="15000"></div><?php endif; ?>
<?php View::foot();
