<?php
require __DIR__ . '/../bootstrap.php';
use App\{Absensi, Auth, Database, View};

$db = Database::pdo();
$db->exec('CREATE TABLE IF NOT EXISTS admin_akun (id TINYINT PRIMARY KEY, sandi VARCHAR(255) NOT NULL)');
$q = function (string $sql, array $p = []) use ($db) { $s = $db->prepare($sql); $s->execute($p); return $s; };
$hash = $q('SELECT sandi FROM admin_akun WHERE id = 1')->fetchColumn();
$masuk = $hash && !empty($_SESSION['admin']) && hash_equals($_SESSION['admin'], $hash);
$tab = in_array($_GET['tab'] ?? '', ['matkul', 'jadwal'], true) ? $_GET['tab'] : 'akun';
$csrf = '<input type="hidden" name="csrf" value="' . e(Auth::csrf()) . '">';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::checkCsrf();
    $a = $_POST['aksi'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $sandi = (string)($_POST['sandi'] ?? '');
    if (!$hash && $a === 'buat') {
        // Hanya pemilik hosting yang tahu sandi database, jadi itu bukti kepemilikan.
        $dbPass = (require __DIR__ . '/../config.php')['db']['pass'];
        if (!hash_equals((string)$dbPass, (string)($_POST['bukti'] ?? ''))) { sleep(2); flash('Sandi database salah.', 'err'); }
        elseif (strlen($sandi) < 10) flash('Sandi admin minimal 10 karakter.', 'err');
        else { $h = password_hash($sandi, PASSWORD_DEFAULT); $q('INSERT INTO admin_akun VALUES (1, ?)', [$h]); session_regenerate_id(true); $_SESSION['admin'] = $h; flash('Sandi admin dibuat.'); }
    } elseif ($hash && $a === 'masuk') {
        if (password_verify($sandi, $hash)) { session_regenerate_id(true); $_SESSION['admin'] = $hash; }
        else { sleep(2); flash('Sandi admin salah.', 'err'); }
    } elseif ($a === 'keluar') {
        unset($_SESSION['admin']);
    } elseif ($masuk) {
        $nama = trim((string)($_POST['nama'] ?? ''));
        $kelas = in_array($_POST['kelas'] ?? '', ['A', 'B', 'C'], true) ? $_POST['kelas'] : null;
        try {
            if ($a === 'akun_simpan' && $nama !== '' && trim($_POST['nim'] ?? '') !== '') {
                $q("UPDATE users SET nama = ?, nim_nip = ?, kelas = IF(role = 'mahasiswa', COALESCE(?, kelas), NULL) WHERE id = ?", [$nama, trim($_POST['nim']), $kelas, $id]);
                flash('Data akun disimpan.');
            } elseif ($a === 'akun_sandi') {
                if (strlen($sandi) < 6) flash('Sandi baru minimal 6 karakter.', 'err');
                else { $q('UPDATE users SET password = ? WHERE id = ?', [password_hash($sandi, PASSWORD_DEFAULT), $id]); flash('Sandi diganti. Beri tahu pemilik akun sandi barunya.'); }
            } elseif ($a === 'akun_hapus') {
                $q('DELETE FROM users WHERE id = ?', [$id]); flash('Akun dihapus.');
            } elseif ($a === 'matkul_simpan' && $nama !== '' && $kelas) {
                $q("UPDATE matkul SET nama = ?, kelas = ?, dosen_id = COALESCE((SELECT id FROM users WHERE id = ? AND role = 'dosen'), dosen_id) WHERE id = ?", [$nama, $kelas, (int)$_POST['dosen'], $id]);
                flash('Mata kuliah disimpan.');
            } elseif ($a === 'matkul_hapus') {
                $q('DELETE FROM matkul WHERE id = ?', [$id]); flash('Mata kuliah dihapus.');
            } elseif ($a === 'sesi_tutup') {
                Absensi::tutup($id); flash('Sesi ditutup.');
            } elseif ($a === 'sesi_hapus') {
                $q('DELETE FROM sesi WHERE id = ?', [$id]); flash('Pertemuan dihapus.');
            } else flash('Isian belum lengkap.', 'err');
        } catch (PDOException $ex) {
            flash('Gagal disimpan. Mungkin NIM/NIP sudah dipakai akun lain.', 'err');
        }
    }
    redirect('admin.php?tab=' . $tab);
}

if ($masuk && isset($_GET['csv']) && ($m = $q('SELECT * FROM matkul WHERE id = ?', [(int)$_GET['csv']])->fetch())) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan-' . (int)$m['id'] . '.csv"');
    $aman = fn($v) => preg_match('/^[=+\-@]/', (string)$v) ? "'" . $v : $v;
    $o = fopen('php://output', 'w');
    fputcsv($o, ['Nama', 'NIM', 'Pertemuan', 'Hadir', 'Izin', 'Sakit']);
    foreach (Absensi::rekap((int)$m['id']) as $r) fputcsv($o, array_map($aman, [$r['nama'], $r['nim_nip'], $r['total'], $r['hadir'], $r['izin'], $r['sakit']]));
    exit;
}

$hapus = function (string $aksi, int $id, string $tanya) use ($csrf) {
    echo '<form method="post" onsubmit="return confirm(\'' . $tanya . '\')">' . $csrf . '<input type="hidden" name="aksi" value="' . $aksi . '"><input type="hidden" name="id" value="' . $id . '"><button class="btn btn-small btn-coral">Hapus</button></form>';
};
$pilihKelas = function (?string $k) {
    echo '<select name="kelas">'; foreach (['A', 'B', 'C'] as $x) echo '<option' . ($x === $k ? ' selected' : '') . ">$x</option>"; echo '</select>';
};

View::head('Admin');
View::judul('KHUSUS ADMIN', 'Panel Admin', 'Kelola akun, mata kuliah, jadwal, dan laporan absensi.');

if (!$masuk): ?>
<section class="panel admin-masuk">
  <h2><?= $hash ? 'Masuk Admin' : 'Buat sandi admin (sekali saja)' ?></h2>
  <form method="post" class="form"><?= $csrf ?>
    <input type="hidden" name="aksi" value="<?= $hash ? 'masuk' : 'buat' ?>">
    <?php if (!$hash): ?><label>Sandi database hosting<input type="password" name="bukti" required></label><?php endif; ?>
    <label><?= $hash ? 'Sandi admin' : 'Sandi admin baru (minimal 10 karakter)' ?><input type="password" name="sandi" required></label>
    <button class="btn btn-primary"><?= $hash ? 'Masuk' : 'Simpan sandi' ?></button>
  </form>
</section>
<?php View::foot(); exit; endif; ?>

<div class="row between admin-tab">
  <div class="row">
    <?php foreach (['akun' => 'Akun', 'matkul' => 'Mata Kuliah & Laporan', 'jadwal' => 'Jadwal'] as $k => $label): ?>
      <a class="btn <?= $tab === $k ? 'btn-primary' : '' ?>" href="admin.php?tab=<?= $k ?>"><?= $label ?></a>
    <?php endforeach; ?>
  </div>
  <form method="post"><?= $csrf ?><button class="btn btn-coral" name="aksi" value="keluar">Keluar admin</button></form>
</div>

<?php if ($tab === 'akun'):
    $cari = trim((string)($_GET['cari'] ?? ''));
    $pasif = !empty($_GET['pasif']);
    $akun = $q("SELECT u.*, IF(u.role = 'dosen',
            (SELECT MAX(s.created_at) FROM sesi s JOIN matkul m ON m.id = s.matkul_id WHERE m.dosen_id = u.id),
            (SELECT MAX(a.waktu) FROM absensi a WHERE a.mahasiswa_id = u.id)) AS terakhir
        FROM users u WHERE (u.nama LIKE ? OR u.nim_nip LIKE ?) ORDER BY u.role, u.kelas, u.nama", ["%$cari%", "%$cari%"])->fetchAll();
    if ($pasif) $akun = array_filter($akun, fn($u) => strtotime($u['terakhir'] ?? $u['created_at']) < time() - 30 * 86400); ?>
  <form class="row cari"><input type="hidden" name="tab" value="akun">
    <input name="cari" value="<?= e($cari) ?>" placeholder="Cari nama atau NIM/NIP">
    <label><input type="checkbox" name="pasif" value="1" <?= $pasif ? 'checked' : '' ?>> Tidak aktif 30 hari</label>
    <button class="btn">Cari</button>
  </form>
  <div class="daftar">
  <?php if (!$akun): ?><div class="empty">Tidak ada akun yang cocok.</div><?php endif; ?>
  <?php foreach ($akun as $u): ?>
    <details class="panel"><summary><b><?= e($u['nama']) ?></b> · <?= e($u['nim_nip']) ?> · <?= e($u['role']) ?><?= $u['kelas'] ? ' ' . e($u['kelas']) : '' ?>
        <span class="muted">Terakhir aktif: <?= $u['terakhir'] ? e(Absensi::tglJam($u['terakhir'])) : 'belum pernah' ?></span></summary>
      <form method="post" class="form"><?= $csrf ?><input type="hidden" name="aksi" value="akun_simpan"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
        <label>Nama<input name="nama" value="<?= e($u['nama']) ?>" required></label>
        <label>NIM/NIP<input name="nim" value="<?= e($u['nim_nip']) ?>" required></label>
        <?php if ($u['role'] === 'mahasiswa'): ?><label>Kelas<?php $pilihKelas($u['kelas']); ?></label><?php endif; ?>
        <button class="btn">Simpan data</button></form>
      <form method="post" class="form"><?= $csrf ?><input type="hidden" name="aksi" value="akun_sandi"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
        <label>Sandi baru (lupa sandi)<input name="sandi" minlength="6" required autocomplete="off"></label>
        <button class="btn">Ganti sandi</button></form>
      <?php $hapus('akun_hapus', (int)$u['id'], $u['role'] === 'dosen' ? 'Hapus akun dosen? Semua mata kuliah dan absensinya ikut terhapus.' : 'Hapus akun ini beserta riwayat absennya?'); ?>
    </details>
  <?php endforeach; ?>
  </div>
<?php elseif ($tab === 'matkul'):
    $dosen = $q("SELECT id, nama FROM users WHERE role = 'dosen' ORDER BY nama")->fetchAll(); ?>
  <div class="daftar">
  <?php foreach ($q('SELECT m.*, u.nama AS dosen FROM matkul m JOIN users u ON u.id = m.dosen_id ORDER BY m.nama')->fetchAll() as $m): ?>
    <details class="panel"><summary><b><?= e($m['nama']) ?></b> · Kelas <?= e($m['kelas']) ?> <span class="muted"><?= e($m['dosen']) ?></span></summary>
      <form method="post" action="admin.php?tab=matkul" class="form"><?= $csrf ?><input type="hidden" name="aksi" value="matkul_simpan"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
        <label>Nama mata kuliah<input name="nama" value="<?= e($m['nama']) ?>" required></label>
        <label>Kelas<?php $pilihKelas($m['kelas']); ?></label>
        <label>Dosen pengampu<select name="dosen"><?php foreach ($dosen as $d): ?><option value="<?= (int)$d['id'] ?>" <?= $d['id'] == $m['dosen_id'] ? 'selected' : '' ?>><?= e($d['nama']) ?></option><?php endforeach; ?></select></label>
        <button class="btn">Simpan</button></form>
      <div class="row"><a class="btn btn-small" href="admin.php?csv=<?= (int)$m['id'] ?>">⬇ Unduh laporan (CSV)</a>
      <?php $hapus('matkul_hapus', (int)$m['id'], 'Hapus mata kuliah ini beserta semua absensinya?'); ?></div>
    </details>
  <?php endforeach; ?>
  </div>
<?php else: ?>
  <div class="daftar">
  <?php foreach ($q('SELECT s.*, m.nama, m.kelas FROM sesi s JOIN matkul m ON m.id = s.matkul_id ORDER BY s.id DESC LIMIT 100')->fetchAll() as $s):
      $buka = $s['dibuka'] && (!$s['tutup_pada'] || strtotime($s['tutup_pada']) > time()); ?>
    <article class="panel row between">
      <div><b><?= e($s['nama']) ?> · Kelas <?= e($s['kelas']) ?> · P<?= (int)$s['pertemuan'] ?></b><br>
        <span class="muted"><?= e(date('d M Y', strtotime($s['tanggal']))) ?> · <?= !$buka ? 'ditutup' : ($s['buka_pada'] && strtotime($s['buka_pada']) > time() ? 'terjadwal ' . e(Absensi::tglJam($s['buka_pada'])) : 'sedang dibuka') ?></span></div>
      <div class="row">
        <?php if ($buka): ?><form method="post" action="admin.php?tab=jadwal"><?= $csrf ?><input type="hidden" name="id" value="<?= (int)$s['id'] ?>"><button class="btn btn-small" name="aksi" value="sesi_tutup">Tutup</button></form><?php endif; ?>
        <form method="post" action="admin.php?tab=jadwal" onsubmit="return confirm('Hapus pertemuan ini beserta absensinya?')"><?= $csrf ?><input type="hidden" name="id" value="<?= (int)$s['id'] ?>"><input type="hidden" name="aksi" value="sesi_hapus"><button class="btn btn-small btn-coral">Hapus</button></form>
      </div>
    </article>
  <?php endforeach; ?>
  </div>
<?php endif;
View::foot();
