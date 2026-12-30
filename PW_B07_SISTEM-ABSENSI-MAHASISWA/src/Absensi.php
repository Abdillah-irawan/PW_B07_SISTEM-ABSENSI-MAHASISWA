<?php
namespace App;

class Absensi
{
    public const STATUS = ['hadir', 'izin', 'sakit', 'alpa'];

    /** Potongan SQL: sesi dianggap "terbuka efektif" bila dibuka dan jadwal bukanya sudah lewat. */
    private static function aktif(string $a): string
    {
        return "({$a}.dibuka = 1 AND ({$a}.buka_pada IS NULL OR {$a}.buka_pada <= NOW()) AND ({$a}.tutup_pada IS NULL OR {$a}.tutup_pada > NOW()))";
    }

    /** Contoh: "Rabu, 13 Jan 2027 · 09:00" */
    public static function tglJam(string $dt): string
    {
        static $bln = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        static $hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $t = strtotime($dt);
        return $hari[(int)date('w', $t)] . ', ' . date('j', $t) . ' ' . $bln[(int)date('n', $t)] . ' ' . date('Y', $t) . ' · ' . date('H:i', $t);
    }

    /** Ubah isian tanggal-jam dosen (WIB) jadi 'Y-m-d H:i:s'. @return array{0:?string,1:?string} [waktu, pesanError] */
    public static function parseJadwal(string $v): array
    {
        $tz = new \DateTimeZone('Asia/Jakarta');
        $d = null;
        foreach (['Y-m-d\TH:i', 'Y-m-d\TH:i:s', 'Y-m-d H:i'] as $f) {
            $x = \DateTimeImmutable::createFromFormat('!' . $f, trim($v), $tz);
            $err = \DateTimeImmutable::getLastErrors();
            if ($x && (!$err || ($err['warning_count'] === 0 && $err['error_count'] === 0))) { $d = $x; break; }
        }
        if (!$d) return [null, 'Tanggal dan jam belum terbaca. Pilih ulang waktunya ya.'];
        $now = new \DateTimeImmutable('now', $tz);
        if ($d <= $now) return [null, 'Waktu buka harus di masa depan. Untuk membuka sekarang, pakai tombol Buka Sesi Absensi.'];
        if ($d > $now->modify('+1 year')) return [null, 'Jadwal maksimal 1 tahun ke depan.'];
        return [$d->format('Y-m-d H:i:s'), null];
    }

    /** Menit dari isian angka + satuan; null kalau kosong atau di luar batas. */
    public static function menit(mixed $n, string $satuan, int $maks): ?int
    {
        $kali = ['menit' => 1, 'jam' => 60, 'hari' => 1440][$satuan] ?? 0;
        $m = ctype_digit((string)$n) ? (int)$n * $kali : 0;
        return $m >= 1 && $m <= $maks ? $m : null;
    }

    /** Aturan waktu wajib dari form dosen. @return array{0:int,1:int,2:int}|null [durasi menit, hari pengajuan, jam ulang] */
    public static function aturanWaktu(array $in): ?array
    {
        $durasi = self::menit($in['durasi'] ?? '', (string)($in['satuan'] ?? ''), 43200);
        $hari = self::menit($in['ajukan_hari'] ?? '', 'hari', 43200);
        $ulang = self::menit($in['ulang'] ?? '', (string)($in['ulang_satuan'] ?? ''), 43200);
        return $durasi && $hari && $ulang && $ulang >= 60 ? [$durasi, intdiv($hari, 1440), intdiv($ulang, 60)] : null;
    }

    /** Batas waktu kirim pengajuan (null = tanpa batas, untuk data lama). */
    public static function batasKirim(array $sesi, ?array $p): ?string
    {
        if ($p && $p['status'] === 'ditolak') return $p['batas_ulang'];
        if ($p && $p['batas_ulang'] !== null) return $p['batas_ulang'];
        return $sesi['batas_ajukan'];
    }

    public static function lewat(?string $batas): bool { return $batas !== null && strtotime($batas) < time(); }

    public static function kelasAktif(?string $akhir): bool { return $akhir !== null && strtotime($akhir) > time(); }

    /** Dosen mengatur kapan kelas mata kuliah ditutup; sesi yang masih terbuka ikut dibatasi. */
    public static function aturKelas(int $matkul, int $menit): void
    {
        $akhir = date('Y-m-d H:i:s', time() + $menit * 60);
        self::run('UPDATE matkul SET berakhir_pada = ? WHERE id = ?', [$akhir, $matkul]);
        self::run('UPDATE sesi SET tutup_pada = ? WHERE matkul_id = ? AND dibuka = 1 AND (tutup_pada IS NULL OR tutup_pada > ?)', [$akhir, $matkul, $akhir]);
    }

    private static function q(string $sql, array $p = []): array
    {
        $s = Database::pdo()->prepare($sql);
        $s->execute($p);
        return $s->fetchAll();
    }
    private static function one(string $sql, array $p = []): ?array { return self::q($sql, $p)[0] ?? null; }
    private static function run(string $sql, array $p = []): void { Database::pdo()->prepare($sql)->execute($p); }

    // ---------- Pengajuan izin / sakit dengan bukti ----------

    public const JENIS = ['izin', 'sakit'];
    private const MIME = [
        'jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'pdf' => 'application/pdf',
        'doc' => 'application/msword', 'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    ];

    /** Folder bukti: di luar public/, jadi tidak bisa dibuka lewat URL; hanya lewat bukti.php. */
    public static function dirBukti(): string { return dirname(__DIR__) . '/storage/bukti'; }

    public static function mimeBerkas(string $ext): string { return self::MIME[strtolower($ext)] ?? 'application/octet-stream'; }

    public static function batasBuktiMb(): int
    {
        $c = require __DIR__ . '/../config.php';
        return max(1, (int)($c['bukti_maks_mb'] ?? 5));
    }

    /** Validasi + simpan satu berkas unggahan. @return array{0:?array,1:?string} [info berkas atau null, pesan error] */
    public static function simpanBerkas(?array $f): array
    {
        if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return [null, null];
        if (in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) return [null, 'Berkas terlalu besar untuk server ini. Kecilkan ukurannya.'];
        if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) return [null, 'Berkas gagal diunggah. Coba lagi.'];
        $maks = self::batasBuktiMb();
        if ($f['size'] > $maks * 1048576) return [null, "Ukuran berkas maksimal {$maks} MB."];

        $ext = strtolower(pathinfo((string)$f['name'], PATHINFO_EXTENSION));
        $head = (string)file_get_contents($f['tmp_name'], false, null, 0, 8);
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $info = @getimagesize($f['tmp_name']);
            $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$info['mime'] ?? ''] ?? '';
            if ($ext === '') return [null, 'Isi berkas tidak sesuai dengan formatnya.'];
        } elseif ($ext === 'pdf') {
            if (!str_starts_with($head, '%PDF')) return [null, 'Isi berkas tidak sesuai dengan formatnya.'];
        } elseif ($ext === 'docx') {
            if (!str_starts_with($head, 'PK')) return [null, 'Isi berkas tidak sesuai dengan formatnya.'];
        } elseif ($ext === 'doc') {
            if (!str_starts_with($head, "\xD0\xCF\x11\xE0")) return [null, 'Isi berkas tidak sesuai dengan formatnya.'];
        } else {
            return [null, 'Format berkas harus JPG, PNG, WEBP, PDF, DOC, atau DOCX.'];
        }

        $dir = self::dirBukti();
        if (!is_dir($dir) && !@mkdir($dir, 0755, true)) return [null, 'Folder penyimpanan bukti tidak bisa dibuat di server.'];
        $nama = bin2hex(random_bytes(16)) . '.' . $ext;
        if (!@move_uploaded_file($f['tmp_name'], $dir . '/' . $nama)) return [null, 'Berkas gagal disimpan di server.'];
        $asli = mb_substr((string)preg_replace('/[^\w\s.\-()\[\]]/u', '_', basename((string)$f['name'])), 0, 120);
        return [['nama' => $asli, 'path' => $nama, 'mime' => self::MIME[$ext]], null];
    }

    /** Pertemuan (sudah dimulai) pada mata kuliah di kelas mahasiswa, beserta status absennya. */
    public static function sesiUntukMahasiswa(int $sesi, array $mhs): ?array
    {
        return self::one("SELECT s.id, s.pertemuan, s.tanggal, s.batas_ajukan, m.id AS matkul_id, m.nama AS matkul, m.kelas,
                COALESCE(a.status, 'alpa') AS status
            FROM sesi s JOIN matkul m ON m.id = s.matkul_id
            LEFT JOIN absensi a ON a.sesi_id = s.id AND a.mahasiswa_id = ?
            WHERE s.id = ? AND m.kelas = ? AND (s.buka_pada IS NULL OR s.buka_pada <= NOW())",
            [$mhs['id'], $sesi, $mhs['kelas']]);
    }

    public static function pengajuanMhs(int $sesi, int $mhs): ?array
    {
        return self::one('SELECT * FROM pengajuan WHERE sesi_id = ? AND mahasiswa_id = ?', [$sesi, $mhs]);
    }

    /** Kirim atau perbarui pengajuan. @return ?string pesan error (null = berhasil) */
    public static function ajukan(array $mhs, int $sesi, string $jenis, string $alasan, ?array $berkas): ?string
    {
        $alasan = trim($alasan);
        if (!in_array($jenis, self::JENIS, true)) return 'Pilih izin atau sakit dulu ya.';
        $len = mb_strlen($alasan);
        if ($len < 5 || $len > 500) return 'Tulis alasannya singkat saja (5 sampai 500 karakter).';
        $s = self::sesiUntukMahasiswa($sesi, $mhs);
        if (!$s) return 'Pertemuan tidak ditemukan atau belum dimulai.';
        if ($s['status'] === 'hadir') return 'Kamu sudah tercatat hadir di pertemuan ini.';
        $lama = self::pengajuanMhs($sesi, (int)$mhs['id']);
        if ($lama && $lama['status'] === 'disetujui') return 'Pengajuan ini sudah disetujui dosen.';
        if (!$lama && $s['status'] !== 'alpa') return 'Statusmu di pertemuan ini sudah tercatat ' . $s['status'] . ' oleh dosen.';

        if (self::lewat(self::batasKirim($s, $lama))) return 'Batas waktu pengajuan sudah lewat.';

        [$b, $err] = self::simpanBerkas($berkas);
        if ($err) return $err;
        if ($lama) {
            if ($b && $lama['berkas_path']) @unlink(self::dirBukti() . '/' . basename($lama['berkas_path']));
            $nama = $b['nama'] ?? $lama['berkas_nama']; $path = $b['path'] ?? $lama['berkas_path']; $mime = $b['mime'] ?? $lama['berkas_mime'];
            self::run("UPDATE pengajuan SET jenis = ?, alasan = ?, berkas_nama = ?, berkas_path = ?, berkas_mime = ?,
                status = 'menunggu', catatan_dosen = NULL, diputuskan_at = NULL WHERE id = ?",
                [$jenis, $alasan, $nama, $path, $mime, $lama['id']]);
        } else {
            self::run('INSERT INTO pengajuan (sesi_id, mahasiswa_id, jenis, alasan, berkas_nama, berkas_path, berkas_mime) VALUES (?,?,?,?,?,?,?)',
                [$sesi, $mhs['id'], $jenis, $alasan, $b['nama'] ?? null, $b['path'] ?? null, $b['mime'] ?? null]);
        }
        return null;
    }

    /** Pengajuan untuk mata kuliah dosen. $semua=false: hanya yang menunggu. */
    public static function pengajuanDosen(int $dosen, bool $semua = false): array
    {
        return self::q("SELECT p.*, u.nama AS mhs, u.nim_nip, s.pertemuan, s.tanggal, m.nama AS matkul, m.kelas
            FROM pengajuan p JOIN sesi s ON s.id = p.sesi_id JOIN matkul m ON m.id = s.matkul_id
            JOIN users u ON u.id = p.mahasiswa_id
            WHERE m.dosen_id = ?" . ($semua ? '' : " AND p.status = 'menunggu'") . "
            ORDER BY (p.status = 'menunggu') DESC, p.created_at DESC", [$dosen]);
    }

    /** Dosen menyetujui/menolak. Disetujui = status absen mahasiswa jadi izin/sakit. @return ?string error */
    public static function putuskan(int $id, int $dosen, bool $setuju, string $catatan, ?int $sesi = null): ?string
    {
        $p = self::one("SELECT p.*, s.ulang_jam FROM pengajuan p JOIN sesi s ON s.id = p.sesi_id JOIN matkul m ON m.id = s.matkul_id
            WHERE p.id = ? AND m.dosen_id = ?" . ($sesi !== null ? ' AND p.sesi_id = ?' : ''),
            $sesi !== null ? [$id, $dosen, $sesi] : [$id, $dosen]);
        if (!$p) return 'Pengajuan tidak ditemukan.';
        if ($p['status'] !== 'menunggu') return 'Pengajuan ini sudah diputuskan.';
        $catatan = mb_substr(trim($catatan), 0, 255);
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            self::run('UPDATE pengajuan SET status = ?, catatan_dosen = ?, diputuskan_at = NOW(), batas_ulang = ? WHERE id = ?',
                [$setuju ? 'disetujui' : 'ditolak', $catatan !== '' ? $catatan : null, $setuju ? null : date('Y-m-d H:i:s', time() + (int)$p['ulang_jam'] * 3600), $id]);
            if ($setuju) {
                self::run("INSERT INTO absensi (sesi_id, mahasiswa_id, status, via) VALUES (?,?,?,'dosen')
                    ON DUPLICATE KEY UPDATE status = IF(status = 'hadir', status, VALUES(status))",
                    [$p['sesi_id'], $p['mahasiswa_id'], $p['jenis']]);
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            return 'Gagal menyimpan keputusan. Coba lagi.';
        }
        return null;
    }

    /** Pengajuan yang boleh dilihat berkasnya oleh user (dosen pemilik mata kuliah atau mahasiswa pengaju). */
    public static function berkasPengajuan(int $id, array $user): ?array
    {
        $p = self::one("SELECT p.*, m.dosen_id FROM pengajuan p JOIN sesi s ON s.id = p.sesi_id JOIN matkul m ON m.id = s.matkul_id WHERE p.id = ?", [$id]);
        if (!$p) return null;
        $boleh = ($user['role'] === 'dosen' && (int)$p['dosen_id'] === (int)$user['id'])
              || ($user['role'] === 'mahasiswa' && (int)$p['mahasiswa_id'] === (int)$user['id']);
        return $boleh ? $p : null;
    }

    /** Riwayat per pertemuan (yang sudah dimulai) untuk satu mata kuliah. */
    public static function pertemuanMhs(int $matkul, int $mhs): array
    {
        return self::q("SELECT s.id, s.pertemuan, s.tanggal, s.batas_ajukan, p.batas_ulang, " . self::aktif('s') . " AS aktif,
                a.status AS status_db, COALESCE(a.status, 'alpa') AS status, a.via, a.waktu,
                p.id AS p_id, p.jenis, p.status AS p_status, p.catatan_dosen
            FROM sesi s
            LEFT JOIN absensi a ON a.sesi_id = s.id AND a.mahasiswa_id = ?
            LEFT JOIN pengajuan p ON p.sesi_id = s.id AND p.mahasiswa_id = ?
            WHERE s.matkul_id = ? AND (s.buka_pada IS NULL OR s.buka_pada <= NOW())
            ORDER BY s.pertemuan DESC", [$mhs, $mhs, $matkul]);
    }

    public static function persen(int $hadir, int $total): int
    {
        return $total > 0 ? (int)round($hadir / $total * 100) : 0;
    }

    /** Validasi koordinat GPS. @return array{0:float,1:float}|null */
    public static function koor(mixed $lat, mixed $lng): ?array
    {
        if (!is_numeric($lat) || !is_numeric($lng)) return null;
        $lat = (float)$lat; $lng = (float)$lng;
        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) return null;
        return [$lat, $lng];
    }

    /** Jarak dua titik GPS dalam meter (haversine). */
    public static function jarak(float $la1, float $lo1, float $la2, float $lo2): int
    {
        $p1 = deg2rad($la1); $p2 = deg2rad($la2);
        $dp = deg2rad($la2 - $la1); $dl = deg2rad($lo2 - $lo1);
        $a = sin($dp / 2) ** 2 + cos($p1) * cos($p2) * sin($dl / 2) ** 2;
        return (int)round(2 * 6371000 * asin(min(1, sqrt($a))));
    }

    /* ---------- Dosen ---------- */
    public static function matkulDosen(int $dosen): array
    {
        return self::q("SELECT m.*,
            (SELECT COUNT(*) FROM sesi s WHERE s.matkul_id = m.id) AS jml_sesi,
            (SELECT COUNT(*) FROM users u WHERE u.role='mahasiswa' AND u.kelas = m.kelas) AS jml_mhs
            FROM matkul m WHERE m.dosen_id = ? ORDER BY m.id DESC", [$dosen]);
    }

    /** Daftar mahasiswa pada kelas-kelas yang diampu dosen (satu baris per mahasiswa per mata kuliah). */
    public static function mahasiswaDosen(int $dosen): array
    {
        return self::q("SELECT u.nim_nip, u.nama, u.kelas, m.nama AS matkul
            FROM matkul m
            JOIN users u ON u.role = 'mahasiswa' AND u.kelas = m.kelas
            WHERE m.dosen_id = ?
            ORDER BY m.nama, u.kelas, u.nama", [$dosen]);
    }

    public static function tambahMatkul(int $dosen, string $nama, string $kelas, ?int $menit = null): ?string
    {
        $nama = trim($nama);
        if ($nama === '' || mb_strlen($nama) > 100 || !in_array($kelas, ['A', 'B', 'C'], true) || !$menit) {
            return 'Isi nama mata kuliah, kelas, dan lama kelas dibuka (maksimal 365 hari).';
        }
        self::run('INSERT INTO matkul (nama, kelas, dosen_id) VALUES (?,?,?)', [$nama, $kelas, $dosen]);
        self::aturKelas((int)Database::pdo()->lastInsertId(), $menit);
        return null;
    }

    public static function matkulMilik(int $id, int $dosen): ?array
    {
        return self::one('SELECT * FROM matkul WHERE id = ? AND dosen_id = ?', [$id, $dosen]);
    }

    public static function sesiTerbaru(int $matkul, int $limit = 6): array
    {
        return self::q('SELECT s.*, ' . self::aktif('s') . ' AS aktif, (s.dibuka = 1 AND s.buka_pada > NOW()) AS terjadwal,
            (SELECT COUNT(*) FROM pengajuan p WHERE p.sesi_id = s.id AND p.status = \'menunggu\') AS menunggu
            FROM sesi s WHERE s.matkul_id = ? ORDER BY s.pertemuan DESC LIMIT ' . (int)$limit, [$matkul]);
    }

    public static function buatSesi(int $matkul, ?float $lat = null, ?float $lng = null, ?string $bukaPada = null, array $aturan = [15, 3, 24]): int
    {
        $n = (int)self::one('SELECT COALESCE(MAX(pertemuan), 0) AS c FROM sesi WHERE matkul_id = ?', [$matkul])['c'] + 1;
        do {
            $kode = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        } while (self::one('SELECT id FROM sesi WHERE kode = ? AND dibuka = 1', [$kode]));
        $radius = (int)((require __DIR__ . '/../config.php')['radius_m'] ?? 100);
        self::run('INSERT INTO sesi (matkul_id, pertemuan, tanggal, kode, lat, lng, radius, dibuka, buka_pada, tutup_pada, batas_ajukan, ulang_jam)
                   VALUES (?,?,COALESCE(DATE(?), CURDATE()),?,?,?,?,1,?,?,?,?)',
                   [$matkul, $n, $bukaPada, $kode, $lat, $lng, $radius, $bukaPada,
                    date('Y-m-d H:i:s', ($t = $bukaPada ? strtotime($bukaPada) : time()) + $aturan[0] * 60),
                    date('Y-m-d H:i:s', $t + $aturan[1] * 86400), $aturan[2]]);
        $id = (int)Database::pdo()->lastInsertId();
        self::batasiKelas($id);
        return $id;
    }

    private static function batasiKelas(int $sesi): void
    {
        self::run('UPDATE sesi s JOIN matkul m ON m.id = s.matkul_id SET s.tutup_pada = m.berakhir_pada WHERE s.id = ? AND s.tutup_pada > m.berakhir_pada', [$sesi]);
    }

    public static function sesi(int $id, int $dosen): ?array
    {
        return self::one('SELECT s.*, m.nama AS matkul, m.kelas, m.berakhir_pada, ' . self::aktif('s') . ' AS aktif,
            (s.dibuka = 1 AND s.buka_pada > NOW()) AS terjadwal FROM sesi s
            JOIN matkul m ON m.id = s.matkul_id WHERE s.id = ? AND m.dosen_id = ?', [$id, $dosen]);
    }

    public static function buka(int $sesi, int $menit): void
    {
        self::run('UPDATE sesi SET dibuka = 1, buka_pada = NULL, tutup_pada = ? WHERE id = ?', [date('Y-m-d H:i:s', time() + $menit * 60), $sesi]);
        self::batasiKelas($sesi);
    }

    public static function tutup(int $sesi): void
    {
        self::run('UPDATE sesi SET dibuka = 0, tutup_pada = NOW() WHERE id = ?', [$sesi]);
    }

    /** Menghapus pertemuan yang masih terjadwal (belum sempat dibuka). */
    public static function batalkanJadwal(int $sesi): void
    {
        self::run('DELETE FROM sesi WHERE id = ? AND dibuka = 1 AND buka_pada > NOW()', [$sesi]);
    }

    public static function setLokasi(int $sesi, float $lat, float $lng): void
    {
        self::run('UPDATE sesi SET lat = ?, lng = ? WHERE id = ?', [$lat, $lng, $sesi]);
    }

    public static function kehadiran(int $sesi): array
    {
        return self::q("SELECT u.id, u.nama, u.nim_nip, COALESCE(a.status,'alpa') AS status,
            a.waktu, a.via, a.lat, a.lng, a.akurasi, a.jarak,
            p.id AS p_id, p.jenis AS p_jenis, p.alasan AS p_alasan, p.berkas_nama AS p_berkas,
            p.berkas_path AS p_path, p.status AS p_status, p.catatan_dosen AS p_catatan
            FROM sesi s JOIN matkul m ON m.id = s.matkul_id
            JOIN users u ON u.role='mahasiswa' AND u.kelas = m.kelas
            LEFT JOIN absensi a ON a.sesi_id = s.id AND a.mahasiswa_id = u.id
            LEFT JOIN pengajuan p ON p.sesi_id = s.id AND p.mahasiswa_id = u.id
            WHERE s.id = ? ORDER BY u.nama", [$sesi]);
    }

    /** Dosen mengubah status manual (izin/sakit/alpa/hadir) tanpa data GPS. */
    public static function aturStatus(int $sesi, int $mhs, string $status): void
    {
        if (!in_array($status, self::STATUS, true)) return;
        self::run("INSERT INTO absensi (sesi_id, mahasiswa_id, status, via) VALUES (?,?,?,'dosen')
            ON DUPLICATE KEY UPDATE status = VALUES(status)", [$sesi, $mhs, $status]);
    }

    public static function rekap(int $matkul): array
    {
        return self::q("SELECT u.nama, u.nim_nip, COUNT(DISTINCT s.id) AS total,
            COALESCE(SUM(a.status='hadir'),0) AS hadir, COALESCE(SUM(a.status='izin'),0) AS izin,
            COALESCE(SUM(a.status='sakit'),0) AS sakit
            FROM matkul m JOIN users u ON u.role='mahasiswa' AND u.kelas = m.kelas
            LEFT JOIN sesi s ON s.matkul_id = m.id AND (s.buka_pada IS NULL OR s.buka_pada <= NOW())
            LEFT JOIN absensi a ON a.sesi_id = s.id AND a.mahasiswa_id = u.id
            WHERE m.id = ? GROUP BY u.id ORDER BY u.nama", [$matkul]);
    }

    public static function statistikDosen(int $dosen): array
    {
        return self::one("SELECT
            (SELECT COUNT(*) FROM matkul WHERE dosen_id = :d1) AS matkul,
            (SELECT COUNT(*) FROM sesi s JOIN matkul m ON m.id=s.matkul_id WHERE m.dosen_id = :d2) AS sesi,
            (SELECT COUNT(*) FROM sesi s JOIN matkul m ON m.id=s.matkul_id WHERE m.dosen_id = :d3 AND " . self::aktif('s') . ") AS terbuka,
            (SELECT COUNT(*) FROM users u WHERE u.role='mahasiswa' AND u.kelas IN (SELECT m2.kelas FROM matkul m2 WHERE m2.dosen_id = :d4)) AS mahasiswa",
            ['d1' => $dosen, 'd2' => $dosen, 'd3' => $dosen, 'd4' => $dosen]);
    }

    /* ---------- Mahasiswa ---------- */
    /** @return array{0:bool,1:string} */
    public static function isiKode(array $mhs, int $matkul, string $kode, string $via, ?array $gps): array
    {
        if (!preg_match('/^\d{6}$/', $kode)) return [false, 'Kodenya 6 angka ya 🔢'];
        if (!$gps) return [false, 'Lokasi GPS wajib dibaca dulu supaya bisa absen 📍'];
        [$lat, $lng, $akur] = $gps;

        $s = self::one('SELECT s.id, s.pertemuan, s.lat, s.lng, s.radius, m.nama
            FROM sesi s JOIN matkul m ON m.id = s.matkul_id
            WHERE s.kode = ? AND ' . self::aktif('s') . ' AND m.id = ? AND m.kelas = ?', [$kode, $matkul, $mhs['kelas']]);
        if (!$s) {
            $j = self::one('SELECT s.buka_pada FROM sesi s JOIN matkul m ON m.id = s.matkul_id
                WHERE s.kode = ? AND s.dibuka = 1 AND s.buka_pada > NOW() AND m.id = ? AND m.kelas = ?', [$kode, $matkul, $mhs['kelas']]);
            if ($j) return [false, 'Absensi belum dibuka. Dijadwalkan ' . self::tglJam($j['buka_pada']) . ' WIB ⏰'];
        }
        if (!$s) return [false, 'Kode tidak cocok dengan mata kuliah ini, atau sesi sudah ditutup 🤔'];

        $ada = self::one('SELECT status FROM absensi WHERE sesi_id = ? AND mahasiswa_id = ?', [$s['id'], $mhs['id']]);
        if ($ada && $ada['status'] === 'hadir') return [true, "Kamu sudah tercatat hadir di {$s['nama']} 👍"];

        $jarak = $s['lat'] !== null ? self::jarak($lat, $lng, (float)$s['lat'], (float)$s['lng']) : null;
        self::run("INSERT INTO absensi (sesi_id, mahasiswa_id, status, via, lat, lng, akurasi, jarak)
            VALUES (?,?,'hadir',?,?,?,?,?)
            ON DUPLICATE KEY UPDATE status='hadir', via=VALUES(via), lat=VALUES(lat), lng=VALUES(lng),
                akurasi=VALUES(akurasi), jarak=VALUES(jarak), waktu=NOW()",
            [$s['id'], $mhs['id'], $via === 'qr' ? 'qr' : 'manual', $lat, $lng, $akur, $jarak]);

        if ($jarak !== null && $jarak > (int)$s['radius']) {
            return [true, "Hadir tercatat ✅ tapi lokasimu ±{$jarak} m dari kelas. Dosen bisa melihat ini."];
        }
        return [true, "Hore! Hadir di {$s['nama']} (pertemuan {$s['pertemuan']}) 🎉"];
    }

    public static function riwayat(array $mhs): array
    {
        return self::q("SELECT m.id, m.nama, m.berakhir_pada,
            COUNT(DISTINCT s.id) AS total,
            COALESCE(SUM(a.status='hadir'),0) AS hadir, COALESCE(SUM(a.status='izin'),0) AS izin,
            COALESCE(SUM(a.status='sakit'),0) AS sakit,
            (SELECT s2.pertemuan FROM sesi s2 WHERE s2.matkul_id = m.id AND " . self::aktif('s2') . " ORDER BY s2.id DESC LIMIT 1) AS pert_buka,
            (SELECT a2.status FROM absensi a2 JOIN sesi s3 ON s3.id = a2.sesi_id
                WHERE s3.matkul_id = m.id AND " . self::aktif('s3') . " AND a2.mahasiswa_id = :u2 ORDER BY s3.id DESC LIMIT 1) AS status_buka,
            (SELECT s4.buka_pada FROM sesi s4 WHERE s4.matkul_id = m.id AND s4.dibuka = 1 AND s4.buka_pada > NOW()
                ORDER BY s4.buka_pada ASC LIMIT 1) AS jadwal_buka,
            (SELECT s6.tutup_pada FROM sesi s6 WHERE s6.matkul_id = m.id AND " . self::aktif('s6') . " ORDER BY s6.id DESC LIMIT 1) AS tutup_buka,
            (SELECT s5.pertemuan FROM sesi s5 WHERE s5.matkul_id = m.id AND s5.dibuka = 1 AND s5.buka_pada > NOW()
                ORDER BY s5.buka_pada ASC LIMIT 1) AS jadwal_pert
            FROM matkul m LEFT JOIN sesi s ON s.matkul_id = m.id AND (s.buka_pada IS NULL OR s.buka_pada <= NOW())
            LEFT JOIN absensi a ON a.sesi_id = s.id AND a.mahasiswa_id = :u1
            WHERE m.kelas = :k GROUP BY m.id ORDER BY m.nama",
            ['u1' => $mhs['id'], 'u2' => $mhs['id'], 'k' => $mhs['kelas']]);
    }
}
