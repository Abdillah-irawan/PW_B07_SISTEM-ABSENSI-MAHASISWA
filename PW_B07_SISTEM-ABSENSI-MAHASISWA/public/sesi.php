<?php
require __DIR__ . '/../bootstrap.php';
use App\{Auth, Absensi, View};

$u = Auth::wajib('dosen');
$id = (int)($_GET['id'] ?? 0);
$s = Absensi::sesi($id, (int)$u['id']);
if (!$s) { flash('Pertemuan tidak ditemukan.', 'err'); redirect('dosen.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::checkCsrf();
    $aksi = $_POST['aksi'] ?? '';
    if ($aksi === 'buka') {
        if (!(int)($_POST['nilai'] ?? 0)) Absensi::tutup($id);
        elseif ($menit = Absensi::menit($_POST['durasi'] ?? '', (string)($_POST['satuan'] ?? ''), 43200)) Absensi::kelasAktif($s['berakhir_pada']) ? Absensi::buka($id, $menit) : flash('Kelas sudah ditutup. Perpanjang dulu di Ruang Dosen.', 'err');
        else flash('Isi dulu lama absen dibuka (maksimal 30 hari).', 'err');
    } elseif ($aksi === 'batal') {
        Absensi::batalkanJadwal($id);
        flash('Jadwal dibatalkan dan pertemuan dihapus.');
        redirect('dosen.php');
    } elseif ($aksi === 'status') {
        Absensi::aturStatus($id, (int)$_POST['mhs'], $_POST['status'] ?? '');
        flash('Status diperbarui ✅');
    } elseif ($aksi === 'putuskan') {
        $setuju = ($_POST['keputusan'] ?? '') === 'setuju';
        $err = Absensi::putuskan((int)($_POST['id'] ?? 0), (int)$u['id'], $setuju, (string)($_POST['catatan'] ?? ''), $id);
        $err ? flash($err, 'err') : flash($setuju ? 'Pengajuan disetujui, status mahasiswa dicatat ✅' : 'Pengajuan ditolak.');
        redirect('sesi.php?id=' . $id . '#pengajuan');
    } elseif ($aksi === 'lokasi') {
        if ($k = Absensi::koor($_POST['lat'] ?? null, $_POST['lng'] ?? null)) {
            Absensi::setLokasi($id, $k[0], $k[1]);
            flash('Lokasi kelas diperbarui 📍');
        } else {
            flash('Lokasi belum terbaca. Izinkan akses lokasi lalu coba lagi.', 'err');
        }
    }
    redirect('sesi.php?id=' . $id);
}

$data = Absensi::kehadiran($id);
$hadir = count(array_filter($data, fn($d) => $d['status'] === 'hadir'));
$radius = (int)$s['radius'];

$titik = [];
foreach ($data as $d) {
    if ($d['lat'] !== null) {
        $titik[] = ['nama' => $d['nama'], 'lat' => (float)$d['lat'], 'lng' => (float)$d['lng'],
                    'jarak' => $d['jarak'] !== null ? (int)$d['jarak'] : null, 'status' => $d['status']];
    }
}
$peta = ['kelas' => $s['lat'] !== null ? ['lat' => (float)$s['lat'], 'lng' => (float)$s['lng'], 'radius' => $radius] : null, 'titik' => $titik];
$via = ['qr' => 'Scan QR', 'manual' => 'Isi kode', 'dosen' => 'Dosen'];

View::head('Pertemuan ' . $s['pertemuan'], ['https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css']);
View::judul('SESI ABSENSI', $s['matkul'] . ' · Kelas ' . $s['kelas'], 'Pertemuan ' . $s['pertemuan'] . ' · ' . date('d M Y', strtotime($s['tanggal']))); ?>
<a class="back" href="dosen.php">← Kembali</a>

<section class="panel code-stage <?= $s['aktif'] ? '' : 'closed' ?>">
  <?php if ($s['aktif']): ?>
    <div class="stage-grid">
      <div id="qr" data-kode="<?= e($s['kode']) ?>" aria-label="QR code absen"></div>
      <div>
        <?php if ($s['tutup_pada']): ?><div class="notice">⏱️ Absen tutup otomatis <b><?= e(Absensi::tglJam($s['tutup_pada'])) ?> WIB</b></div><?php endif; ?>
        <p>Scan QR atau ketik kode ini:</p>
        <div class="code"><?= e($s['kode']) ?></div>
        <div class="row center">
          <button class="btn btn-ghost" data-copy="<?= e($s['kode']) ?>">Salin kode</button>
          <form method="post">
            <input type="hidden" name="csrf" value="<?= e(Auth::csrf()) ?>">
            <input type="hidden" name="aksi" value="buka"><input type="hidden" name="nilai" value="0">
            <button class="btn btn-coral">Tutup absensi</button>
          </form>
        </div>
      </div>
    </div>
  <?php elseif ($s['terjadwal']): ?>
    <p>⏰ Absensi dijadwalkan dibuka pada <b><?= e(Absensi::tglJam($s['buka_pada'])) ?> WIB</b><?php if ($s['tutup_pada']): ?> dan ditutup <b><?= e(Absensi::tglJam($s['tutup_pada'])) ?> WIB</b><?php endif; ?>.</p>
    <p class="muted">Kode dan QR muncul otomatis saat waktunya tiba, dan halaman ini menyegarkan diri sendiri. Atur lokasi kelas lewat tombol di peta bawah saat kamu sudah berada di kelas.</p>
    <div class="row center">
      <form method="post">
        <input type="hidden" name="csrf" value="<?= e(Auth::csrf()) ?>">
        <input type="hidden" name="aksi" value="buka"><input type="hidden" name="nilai" value="1">
        <label>Tutup otomatis setelah <input type="number" name="durasi" min="1" value="15" required> <select name="satuan"><option value="menit">menit</option><option value="jam">jam</option><option value="hari">hari</option></select></label>
        <button class="btn btn-sun">Buka sekarang</button>
      </form>
      <form method="post" onsubmit="return confirm('Batalkan jadwal ini? Pertemuan akan dihapus.');">
        <input type="hidden" name="csrf" value="<?= e(Auth::csrf()) ?>">
        <input type="hidden" name="aksi" value="batal">
        <button class="btn btn-coral">Batalkan jadwal</button>
      </form>
    </div>
  <?php else: ?>
    <p>Absensi pertemuan ini sudah ditutup.</p>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= e(Auth::csrf()) ?>">
      <input type="hidden" name="aksi" value="buka"><input type="hidden" name="nilai" value="1">
      <label>Tutup otomatis setelah <input type="number" name="durasi" min="1" value="15" required> <select name="satuan"><option value="menit">menit</option><option value="jam">jam</option><option value="hari">hari</option></select></label>
        <button class="btn btn-sun">Buka lagi</button>
    </form>
  <?php endif; ?>
</section>

<h2 class="section-title"><?= $hadir ?> dari <?= count($data) ?> mahasiswa sudah hadir</h2>

<section class="panel map-card">
  <div class="row between">
    <h3>📍 Posisi mahasiswa saat absen</h3>
    <form method="post" data-geo="wajib" class="inline">
      <input type="hidden" name="csrf" value="<?= e(Auth::csrf()) ?>">
      <input type="hidden" name="aksi" value="lokasi">
      <input type="hidden" name="lat"><input type="hidden" name="lng">
      <button class="btn btn-small btn-sun"><?= $s['lat'] === null ? 'Set lokasi kelas dari posisiku' : 'Perbarui lokasi kelas' ?></button>
    </form>
  </div>
  <p class="muted"><?= $s['lat'] === null
      ? 'Lokasi kelas belum diatur, jadi jarak belum bisa dihitung.'
      : "Lingkaran hijau = area kelas (radius {$radius} m). Titik merah = mahasiswa di luar area." ?></p>
  <div id="peta" data-peta="<?= e(json_encode($peta)) ?>"></div>
</section>

<?php if ($s['batas_ajukan']): ?><p class="muted">Izin/sakit diterima sampai <b><?= e(Absensi::tglJam($s['batas_ajukan'])) ?> WIB</b>. Jika ditolak, mahasiswa punya <?= (int)$s['ulang_jam'] ?> jam untuk mengajukan ulang.</p><?php endif; ?>
<div id="pengajuan"></div>
<?php $menungguIni = count(array_filter($data, fn($d) => ($d['p_status'] ?? '') === 'menunggu')); ?>
<?php if ($menungguIni): ?><div class="notice">📎 <b><?= $menungguIni ?></b> pengajuan izin/sakit menunggu keputusanmu. Lihat kolom <b>Izin / Sakit</b> di tabel, lalu setujui atau tolak.</div><?php endif; ?>
<div class="table-wrap">
<table>
  <thead><tr><th>Nama</th><th>NIM</th><th>Waktu</th><th>Cara</th><th>Lokasi</th><th>Izin / Sakit</th><th>Status</th></tr></thead>
  <tbody>
  <?php if (!$data): ?><tr><td colspan="7" class="muted">Belum ada mahasiswa terdaftar di kelas ini.</td></tr><?php endif; ?>
  <?php foreach ($data as $d): ?>
    <tr class="<?= ($d['p_status'] ?? '') === 'menunggu' ? 'row-pending' : '' ?>">
      <td><?= e($d['nama']) ?></td>
      <td><?= e($d['nim_nip']) ?></td>
      <td><?= $d['waktu'] ? e(date('H:i', strtotime($d['waktu']))) : '–' ?></td>
      <td><?= $d['via'] ? e($via[$d['via']] ?? '–') : '–' ?></td>
      <td>
        <?php if ($d['lat'] !== null): ?>
          <a href="https://www.google.com/maps?q=<?= e($d['lat']) ?>,<?= e($d['lng']) ?>" target="_blank" rel="noopener">Lihat peta</a>
          <?php if ($d['jarak'] !== null): ?>
            <span class="badge <?= (int)$d['jarak'] > $radius ? 'jauh' : 'dekat' ?>"><?= (int)$d['jarak'] ?> m<?= (int)$d['jarak'] > $radius ? ' · jauh' : '' ?></span>
          <?php endif; ?>
        <?php else: ?>–<?php endif; ?>
      </td>
      <td class="cell-pengajuan">
        <?php if ($d['p_id']): ?>
          <span class="badge st-<?= e($d['p_jenis']) ?>"><?= e(ucfirst($d['p_jenis'])) ?></span>
          <span class="badge p-<?= e($d['p_status']) ?>"><?= e($d['p_status']) ?></span>
          <div class="alasan"><?= nl2br(e($d['p_alasan'])) ?></div>
          <?php if ($d['p_path']): ?><a href="bukti.php?id=<?= (int)$d['p_id'] ?>" target="_blank" rel="noopener">📎 <?= e($d['p_berkas']) ?></a>
          <?php else: ?><span class="muted">Tanpa berkas bukti</span><?php endif; ?>
          <?php if ($d['p_status'] === 'menunggu'): ?>
            <form method="post" class="keputusan">
              <input type="hidden" name="csrf" value="<?= e(Auth::csrf()) ?>">
              <input type="hidden" name="aksi" value="putuskan">
              <input type="hidden" name="id" value="<?= (int)$d['p_id'] ?>">
              <input name="catatan" maxlength="255" placeholder="Catatan (opsional)" aria-label="Catatan untuk <?= e($d['nama']) ?>">
              <button class="btn btn-small btn-primary" name="keputusan" value="setuju">✓ Setujui</button>
              <button class="btn btn-small btn-coral" name="keputusan" value="tolak">✕ Tolak</button>
            </form>
          <?php elseif ($d['p_catatan']): ?><div class="muted">Catatan: <?= e($d['p_catatan']) ?></div><?php endif; ?>
        <?php else: ?>–<?php endif; ?>
      </td>
      <td>
        <form method="post" class="inline">
          <input type="hidden" name="csrf" value="<?= e(Auth::csrf()) ?>">
          <input type="hidden" name="aksi" value="status">
          <input type="hidden" name="mhs" value="<?= (int)$d['id'] ?>">
          <select name="status" class="st st-<?= e($d['status']) ?>" data-autosubmit aria-label="Status <?= e($d['nama']) ?>">
            <?php foreach (Absensi::STATUS as $st): ?>
              <option value="<?= $st ?>" <?= $st === $d['status'] ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
            <?php endforeach; ?>
          </select>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php if ($s['dibuka']): ?><div data-autorefresh="20000"></div><?php endif; ?>
<?php View::foot([
    'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js',
    'https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js',
]);
