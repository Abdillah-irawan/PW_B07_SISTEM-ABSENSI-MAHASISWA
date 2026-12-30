<?php
require __DIR__ . '/../bootstrap.php';
use App\{Auth, Absensi, View};

$u = Auth::wajib('mahasiswa');
// Halaman ini hanya untuk absen: tampilkan mata kuliah yang sesinya sedang dibuka atau sudah dijadwalkan.
$tampil = array_values(array_filter(Absensi::riwayat($u), fn($r) => $r['pert_buka'] !== null || $r['jadwal_buka'] !== null));
$adaBuka = (bool)array_filter($tampil, fn($r) => $r['pert_buka'] !== null);
$adaJadwal = (bool)array_filter($tampil, fn($r) => $r['jadwal_buka'] !== null);

View::head('Absen Kuliah');
View::judul('RUANG MAHASISWA', 'Absen Kuliah', 'Halo, ' . explode(' ', $u['nama'])[0] . '! Pilih mata kuliah yang sesinya sedang dibuka.'); ?>
<div class="notice">📍 Setiap absen membaca lokasi GPS-mu. Izinkan akses lokasi saat browser bertanya, dan pastikan kamu berada di kelas.</div>

<div class="grid" id="absen">
  <?php if (!$tampil): ?>
    <div class="empty">Belum ada sesi yang dibuka dosen. Muat ulang halaman ini saat dosen sudah membuka absen.<br>
      Riwayat kehadiran dan pengajuan izin/sakit ada di menu <a href="kehadiran.php">Kehadiranku</a>.</div>
  <?php endif; ?>
  <?php foreach ($tampil as $r):
      $buka = $r['pert_buka'] !== null;
      $sudah = $r['status_buka'] === 'hadir';
      $dicatat = in_array($r['status_buka'], ['izin', 'sakit'], true); ?>
    <article class="panel">
      <h3><?= e($r['nama']) ?></h3>
<?php if ($r['berakhir_pada']): ?><p class="muted"><?= Absensi::kelasAktif($r['berakhir_pada']) ? 'Kelas ditutup ' : '🔒 Kelas sudah ditutup ' ?><?= e(Absensi::tglJam($r['berakhir_pada'])) ?> WIB</p><?php endif; ?>
      <div class="absen-box <?= $buka && !$sudah && !$dicatat ? 'on' : '' ?>">
        <?php if (!$buka): ?>
          <p class="muted">⏰ Absensi pertemuan <?= (int)$r['jadwal_pert'] ?> dijadwalkan dibuka <b><?= e(Absensi::tglJam($r['jadwal_buka'])) ?> WIB</b>.</p>
        <?php elseif ($sudah): ?>
          <p class="ok-text">✅ Kamu sudah hadir di pertemuan <?= (int)$r['pert_buka'] ?></p>
        <?php elseif ($dicatat): ?>
          <p class="ok-text">Tercatat <b><?= e($r['status_buka']) ?></b> di pertemuan <?= (int)$r['pert_buka'] ?></p>
        <?php else: ?>
          <p><b>Sesi pertemuan <?= (int)$r['pert_buka'] ?> sedang dibuka!</b></p>
          <?php if ($r['tutup_buka']): ?><p class="warn">⏱️ Ditutup <?= e(Absensi::tglJam($r['tutup_buka'])) ?> WIB</p><?php endif; ?>
          <form class="form-absen" data-matkul="<?= (int)$r['id'] ?>" autocomplete="off">
            <input class="kode-input" inputmode="numeric" maxlength="6" placeholder="000000" aria-label="Kode absen <?= e($r['nama']) ?>" required>
            <button class="btn btn-primary">Hadir!</button>
          </form>
          <button type="button" class="btn btn-sun btn-scan" data-matkul="<?= (int)$r['id'] ?>">📷 Scan QR</button>
        <?php endif; ?>
      </div>
      <p class="muted"><a href="kehadiran.php">Lihat kehadiranku</a></p>
    </article>
  <?php endforeach; ?>
</div>
<?php if ($adaJadwal && !$adaBuka): ?><div data-autorefresh="30000"></div><?php endif; ?>

<dialog id="scanner" class="scanner">
  <h3>Arahkan kamera ke QR dosen</h3>
  <div id="reader"></div>
  <p class="muted">Kamera butuh koneksi HTTPS (atau localhost).</p>
  <button type="button" class="btn btn-coral" id="tutupScan">Batal</button>
</dialog>
<?php View::foot(['https://cdnjs.cloudflare.com/ajax/libs/html5-qrcode/2.3.8/html5-qrcode.min.js']);
