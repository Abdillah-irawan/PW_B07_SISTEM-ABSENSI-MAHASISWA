<?php
require __DIR__ . '/../bootstrap.php';
use App\{Auth, Absensi, View};

$u = Auth::wajib('dosen');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::checkCsrf();
    $aksi = $_POST['aksi'] ?? '';
    if ($aksi === 'matkul') {
        $err = Absensi::tambahMatkul((int)$u['id'], $_POST['nama'] ?? '', $_POST['kelas'] ?? '', Absensi::menit($_POST['lama'] ?? '', (string)($_POST['lama_satuan'] ?? ''), 525600));
        $err ? flash($err, 'err') : flash('Mata kuliah ditambahkan.');
    } elseif ($aksi === 'kelas' && ($m = Absensi::matkulMilik((int)($_POST['matkul'] ?? 0), (int)$u['id']))) {
        if ($menit = Absensi::menit($_POST['lama'] ?? '', (string)($_POST['lama_satuan'] ?? ''), 525600)) { Absensi::aturKelas((int)$m['id'], $menit); flash('Batas kelas disimpan.'); }
        else flash('Isi lama kelas dibuka (maksimal 365 hari).', 'err');
    } elseif (in_array($aksi, ['sesi', 'jadwal'], true) && ($m = Absensi::matkulMilik((int)($_POST['matkul'] ?? 0), (int)$u['id'])) && !Absensi::kelasAktif($m['berakhir_pada'])) {
        flash('Atur dulu batas tutup kelas ini.', 'err');
    } elseif (in_array($aksi, ['sesi', 'jadwal'], true) && !($atur = Absensi::aturanWaktu($_POST))) {
        flash('Isi dulu lama absen, batas pengajuan, dan batas ajukan ulang (absen maksimal 30 hari).', 'err');
    } elseif ($aksi === 'sesi' && ($m = Absensi::matkulMilik((int)($_POST['matkul'] ?? 0), (int)$u['id']))) {
        $k = Absensi::koor($_POST['lat'] ?? null, $_POST['lng'] ?? null);
        redirect('sesi.php?id=' . Absensi::buatSesi((int)$m['id'], $k[0] ?? null, $k[1] ?? null, null, $atur));
    } elseif ($aksi === 'jadwal' && ($m = Absensi::matkulMilik((int)($_POST['matkul'] ?? 0), (int)$u['id']))) {
        [$waktu, $err] = Absensi::parseJadwal((string)($_POST['jadwal'] ?? ''));
        if ($err) {
            flash($err, 'err');
        } else {
            $id = Absensi::buatSesi((int)$m['id'], null, null, $waktu, $atur);
            flash('Absensi dijadwalkan buka ' . Absensi::tglJam($waktu) . ' WIB ⏰');
            redirect('sesi.php?id=' . $id);
        }
    }
    redirect('dosen.php' . (empty($_POST['matkul']) ? '' : '#mk-' . (int)$_POST['matkul']));
}

$stat = Absensi::statistikDosen((int)$u['id']);
$menungguList = Absensi::pengajuanDosen((int)$u['id']);
$menunggu = count($menungguList);
$perSesi = [];
foreach ($menungguList as $p) { $perSesi[$p['sesi_id']] ??= ['n' => 0, 'label' => $p['matkul'] . ' · P' . $p['pertemuan']]; $perSesi[$p['sesi_id']]['n']++; }
$daftar = Absensi::matkulDosen((int)$u['id']);

View::head('Ruang Dosen');
View::judul('RUANG DOSEN', 'Ruang Kerja Akademik', 'Ringkasan kelas, kehadiran, dan aktivitas perkuliahan.'); ?>
<?php if ($menunggu): ?><div class="notice">📎 Ada <b><?= $menunggu ?></b> pengajuan izin/sakit yang menunggu keputusanmu. Tinjau di:
  <?php foreach ($perSesi as $sid => $x): ?><a class="pill" href="sesi.php?id=<?= (int)$sid ?>#pengajuan"><?= e($x['label']) ?> (<?= (int)$x['n'] ?>)</a> <?php endforeach; ?></div><?php endif; ?>
<section class="hero">
  <div>
    <span class="hero-kicker">SISTEM ABSENSI MAHASISWA</span>
    <h2>Selamat datang, <?= e($u['nama']) ?></h2>
    <p>Buka sesi absensi, bagikan QR atau kode, lalu pantau kehadiran dan posisi mahasiswa secara langsung.</p>
  </div>
  <div class="hero-mark">SIA</div>
</section>

<section class="stats">
  <article class="stat"><span>Kelas Diampu</span><strong><?= (int)$stat['matkul'] ?></strong></article>
  <article class="stat"><span>Mahasiswa</span><strong><?= (int)$stat['mahasiswa'] ?></strong></article>
  <article class="stat"><span>Pertemuan Dibuat</span><strong><?= (int)$stat['sesi'] ?></strong></article>
  <article class="stat"><span>Sesi Dibuka</span><strong><?= (int)$stat['terbuka'] ?></strong></article>
</section>

<div class="cols" id="kelas">
  <section class="panel">
    <h2>Tambah Kelas Diampu</h2>
    <form method="post" class="form">
      <input type="hidden" name="csrf" value="<?= e(Auth::csrf()) ?>">
      <input type="hidden" name="aksi" value="matkul">
      <label>Nama mata kuliah<input name="nama" required maxlength="100" placeholder="Pemrograman Web"></label>
      <label>Kelas
        <select name="kelas"><option>A</option><option>B</option><option>C</option></select>
      </label>
      <label>Kelas ditutup setelah <input type="number" name="lama" min="1" required> <select name="lama_satuan"><option value="hari">hari</option><option value="jam">jam</option></select></label>
      <button class="btn btn-primary">Simpan</button>
    </form>
  </section>

  <section class="list">
    <?php if (!$daftar): ?><div class="empty">Belum ada kelas. Tambahkan mata kuliah pertama di panel sebelah.</div><?php endif; ?>
    <?php foreach ($daftar as $m): ?>
      <article class="panel kartu" id="mk-<?= (int)$m['id'] ?>">
        <div class="matkul-head">
          <div>
            <h3><?= e($m['nama']) ?></h3>
            <span class="chip">Kelas <?= e($m['kelas']) ?></span>
            <span class="muted"><?= (int)$m['jml_mhs'] ?> mahasiswa · <?= (int)$m['jml_sesi'] ?> pertemuan</span>
          </div>
          <a class="btn" href="rekap.php?id=<?= (int)$m['id'] ?>">Rekap</a>
        </div>
        <?php $aktifKelas = Absensi::kelasAktif($m['berakhir_pada']); ?>
        <p class="status-kelas <?= $aktifKelas ? '' : 'mati' ?>"><?= $m['berakhir_pada'] === null ? '⚠️ Atur batas kelas dulu sebelum membuka absen.' : ($aktifKelas ? '⏱️ Kelas ditutup ' : '🔒 Kelas sudah ditutup ') . e(Absensi::tglJam($m['berakhir_pada'])) . ' WIB' ?></p>
        <?php if ($aktifKelas): ?>
        <form method="post" data-geo="opsional">
          <input type="hidden" name="csrf" value="<?= e(Auth::csrf()) ?>">
          <input type="hidden" name="matkul" value="<?= (int)$m['id'] ?>">
          <input type="hidden" name="aksi" value="sesi">
          <input type="hidden" name="lat"><input type="hidden" name="lng">
          <?php include __DIR__ . '/../src/aturan.php'; ?>
          <button class="btn btn-primary lebar" onclick="this.form.elements.aksi.value='sesi'">Buka Sesi Absensi</button>
          <details class="lipat"><summary>⏰ Jadwalkan untuk nanti</summary>
            <label>Tanggal dan jam (WIB)<input type="datetime-local" name="jadwal"></label>
            <button class="btn" onclick="this.form.elements.aksi.value='jadwal'">Jadwalkan</button>
          </details>
        </form>
        <?php endif; ?>
        <details class="lipat" <?= $aktifKelas ? '' : 'open' ?>><summary>⚙️ Ubah batas kelas</summary>
          <form method="post" action="dosen.php#mk-<?= (int)$m['id'] ?>">
            <input type="hidden" name="csrf" value="<?= e(Auth::csrf()) ?>">
            <input type="hidden" name="aksi" value="kelas">
            <input type="hidden" name="matkul" value="<?= (int)$m['id'] ?>">
            <label>Kelas ditutup setelah (dari sekarang)<span class="duo"><input type="number" name="lama" min="1" required><select name="lama_satuan"><option value="hari">hari</option><option value="jam">jam</option></select></span></label>
            <button class="btn">Simpan batas</button>
          </form>
        </details>
        <div class="chips">
          <?php foreach (Absensi::sesiTerbaru((int)$m['id']) as $s): ?>
            <a class="pill <?= $s['aktif'] ? 'pill-open' : '' ?>" href="sesi.php?id=<?= (int)$s['id'] ?>">
              P<?= (int)$s['pertemuan'] ?> · <?= e(date('d M', strtotime($s['tanggal']))) ?><?= $s['aktif'] ? ' · dibuka' : ($s['terjadwal'] ? ' · terjadwal ' . e(date('H:i', strtotime($s['buka_pada']))) : '') ?><?= $s['menunggu'] ? ' · 📎' . (int)$s['menunggu'] : '' ?>
            </a>
          <?php endforeach; ?>
        </div>
      </article>
    <?php endforeach; ?>
  </section>
</div>
<p class="panel-note">Saat membuka sesi, browser meminta izin lokasi. Lokasimu dipakai sebagai titik kelas untuk menghitung jarak mahasiswa. Untuk sesi terjadwal, atur lokasi kelas dari halaman pertemuan saat kamu sudah berada di kelas.</p>
<?php View::foot();
