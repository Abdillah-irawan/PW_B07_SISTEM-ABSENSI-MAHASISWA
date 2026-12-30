<?php
require __DIR__ . '/../bootstrap.php';
use App\{Auth, Absensi, View};

$u = Auth::wajib('mahasiswa');
$id = (int)($_GET['sesi'] ?? 0);
$s = Absensi::sesiUntukMahasiswa($id, $u);
if (!$s) { flash('Pertemuan tidak ditemukan atau belum dimulai.', 'err'); redirect('kehadiran.php'); }
$lama = Absensi::pengajuanMhs($id, (int)$u['id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::checkCsrf();
    $err = Absensi::ajukan($u, $id, (string)($_POST['jenis'] ?? ''), (string)($_POST['alasan'] ?? ''), $_FILES['berkas'] ?? null);
    if (!$err) { flash('Pengajuan terkirim. Tunggu persetujuan dosen ya 📎'); redirect('kehadiran.php'); }
    flash($err, 'err');
}
$jenis = $_POST['jenis'] ?? $lama['jenis'] ?? 'sakit';
$alasan = $_POST['alasan'] ?? $lama['alasan'] ?? '';
$terkunci = $lama && $lama['status'] === 'disetujui';
$maks = Absensi::batasBuktiMb();
$batas = Absensi::batasKirim($s, $lama);

View::head('Ajukan Izin / Sakit');
View::judul('RUANG MAHASISWA', 'Ajukan Izin / Sakit', $s['matkul'] . ' · Pertemuan ' . $s['pertemuan'] . ' · ' . date('d M Y', strtotime($s['tanggal']))); ?>
<a class="back" href="kehadiran.php">← Kembali</a>
<section class="panel">
<?php if ($terkunci): ?>
  <p class="ok-text">✅ Pengajuan <?= e($lama['jenis']) ?> ini sudah disetujui dosen.</p>
<?php elseif (Absensi::lewat($batas)): ?>
  <p class="warn">Batas pengajuan sudah lewat (<?= e(Absensi::tglJam($batas)) ?> WIB). Hubungi dosenmu.</p>
<?php else: ?>
  <?php if ($batas): ?><div class="notice">⏱️ Kirim sebelum <b><?= e(Absensi::tglJam($batas)) ?> WIB</b></div><?php endif; ?>
  <?php if ($lama): ?><p class="muted">Status pengajuanmu: <span class="badge p-<?= e($lama['status']) ?>"><?= e($lama['status']) ?></span>
    <?php if ($lama['status'] === 'ditolak' && $lama['catatan_dosen']): ?> Catatan dosen: <?= e($lama['catatan_dosen']) ?><?php endif; ?></p><?php endif; ?>
  <form method="post" enctype="multipart/form-data" class="form">
    <input type="hidden" name="csrf" value="<?= e(Auth::csrf()) ?>">
    <label>Jenis
      <select name="jenis">
        <option value="sakit" <?= $jenis === 'sakit' ? 'selected' : '' ?>>Sakit</option>
        <option value="izin" <?= $jenis === 'izin' ? 'selected' : '' ?>>Izin</option>
      </select>
    </label>
    <label>Alasan
      <textarea name="alasan" required minlength="5" maxlength="500" placeholder="Contoh: demam dan dirawat di puskesmas"><?= e($alasan) ?></textarea>
    </label>
    <label>Bukti (foto, PDF, atau dokumen Word)
      <input type="file" name="berkas" accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx">
    </label>
    <p class="muted">Maksimal <?= $maks ?> MB. Bukti sangat disarankan, misalnya foto surat dokter atau surat izin.
      <?php if ($lama && $lama['berkas_path']): ?>Berkas saat ini: <a href="bukti.php?id=<?= (int)$lama['id'] ?>" target="_blank" rel="noopener"><?= e($lama['berkas_nama']) ?></a>. Kosongkan kolom berkas untuk tetap memakainya.<?php endif; ?></p>
    <button class="btn btn-primary"><?= $lama ? 'Kirim ulang' : 'Kirim pengajuan' ?></button>
  </form>
<?php endif; ?>
</section>
<?php View::foot();
