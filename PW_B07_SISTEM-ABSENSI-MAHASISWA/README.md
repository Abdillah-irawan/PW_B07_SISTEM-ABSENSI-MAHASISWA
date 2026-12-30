# HadirYuk! – Sistem Absensi Mahasiswa

Aplikasi absensi berbasis web (HTML, CSS, JavaScript, PHP native + MySQL). Tanpa framework PHP; class PHP di-autoload dengan **Composer** (PSR-4).

## Cara menjalankan
1. Pasang PHP 8+, MySQL/MariaDB, dan Composer (atau gunakan XAMPP/Laragon).
2. Impor `database.sql` lewat phpMyAdmin atau: `mysql -u root < database.sql`
   (Sudah pernah impor versi lama? Jalankan `migrasi_gps.sql` saja.)
3. Sesuaikan `config.php` (user & password MySQL, `kode_dosen`).
4. Di folder proyek jalankan: `composer install`
5. Jalankan: `php -S localhost:8000 -t public` lalu buka http://localhost:8000

## Cara pakai
- **Halaman Dosen** (`dosen.php`): tambah mata kuliah → *Mulai pertemuan* (lokasi dosen jadi titik kelas) → tampil **QR + kode 6 angka** → pantau siapa saja yang hadir, cara absennya, dan posisinya di peta. Status bisa diubah ke izin/sakit/alpa; rekap bisa diunduh CSV.
- **Halaman Mahasiswa** (`mahasiswa.php`): tiap mata kuliah punya kartu sendiri. Saat sesi dibuka, mahasiswa **scan QR** atau **isi kode manual**. GPS dibaca di setiap absen; jarak dari titik kelas dicatat (batas `radius_m` di `config.php`).

> Kamera (scan QR) dan GPS hanya jalan di **HTTPS** atau `localhost`. Saat di-hosting, aktifkan SSL.

## Tampilan
Tema hijau mengikuti desain kelompok (Ruang Dosen): bilah atas hijau tua, menu di kanan, panel kotak. Menu dosen: Ringkasan, Kelas & Sesi Absensi, Daftar Mahasiswa, Rekap Kehadiran.

## Struktur
- `public/` halaman web (`index`, `dashboard`, `sesi`, `rekap`, `api/absen.php`) + `assets/`
- `src/` class PHP: `Database`, `Auth`, `Absensi`, `View`
- `database.sql` skema database (ekspor .sql)

## Keamanan
Kata sandi di-hash (`password_hash`), query memakai PDO prepared statement, output di-escape, form dilindungi token CSRF.
