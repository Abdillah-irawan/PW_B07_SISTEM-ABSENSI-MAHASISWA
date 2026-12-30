<div align="center">

# SIA — Sistem Informasi Absensi Mahasiswa

**Tugas Ujian Akhir Semester (UAS) Pemrograman Web**
Kelompok 7 · Kelas D4 Manajemen Informatika 2025 B · Universitas Negeri Surabaya

![PHP](https://img.shields.io/badge/PHP-8.0%2B-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-MariaDB-4479A1?logo=mysql&logoColor=white)
![Composer](https://img.shields.io/badge/Composer-PSR--4-885630?logo=composer&logoColor=white)
![Framework](https://img.shields.io/badge/Framework-Tanpa%20Framework-success)

</div>

---

## Tentang Proyek

**SIA (Sistem Informasi Absensi)** adalah sistem informasi berbasis web untuk mencatat kehadiran mahasiswa pada setiap pertemuan kuliah. Dosen mengelola kelas dan membuka (atau menjadwalkan) sesi absensi yang menghasilkan **QR code dan kode 6 angka**. Mahasiswa melakukan absen dengan **scan QR atau mengisi kode secara manual**, sambil sistem membaca **lokasi GPS**-nya, sehingga dosen dapat memantau siapa yang hadir dan di mana posisinya melalui peta. Mahasiswa juga dapat **mengajukan izin atau sakit beserta berkas bukti**, dan tersedia **panel admin** untuk mengelola data.

Sistem ini dibangun dengan **HTML, CSS, JavaScript, dan PHP berbasis class** (autoload Composer PSR-4), dengan database **MySQL**, **tanpa framework PHP**.

| | |
|---|---|
| Video presentasi (YouTube) | https://youtu.be/ebMsK38mpRU |
| Laporan UAS | [`dokumen/PW_B07_Sistem-Absensi-Mahasiswa.pdf`](dokumen/PW_B07_Sistem-Absensi-Mahasiswa.pdf) |
| Repository | _(isi tautan repository GitHub)_ |

## Anggota Kelompok

| No | Nama | NIM |
|---|---|---|
| 1 | Naila Husna Sabilah | 25091397044 |
| 2 | Muh. Abdillah Irawan | 25091397064 |
| 3 | Vanhan Rheda Wardana | 25091397071 |

Pembagian pekerjaan masing-masing anggota dapat dilihat pada **laporan UAS** (tabel daftar anggota dan pekerjaan).

## Kesesuaian dengan Ketentuan UAS

| Ketentuan | Implementasi |
|---|---|
| HTML | Markup halaman pada file PHP di folder `public/`, dengan kerangka bersama di class `View` |
| CSS | CSS murni di `public/assets/style.css` (tanpa Bootstrap/Tailwind) |
| JavaScript | JavaScript murni di `public/assets/app.js` (tab login, pembacaan GPS, scan QR, peta, pencarian, validasi input) |
| PHP | PHP 8.0+ native |
| Class PHP dengan Composer | 4 class bernamespace `App\` di folder `src/`, dimuat oleh autoloader **Composer (PSR-4)** |
| Dilarang framework PHP | Tidak memakai Laravel, CodeIgniter, dan sejenisnya. Folder `vendor/` hanya berisi autoloader Composer |
| Hasil export database MySQL (.sql) | [`database.sql`](database.sql) |
| Bagan analisa dan desain | Folder [`dokumen/bagan/`](dokumen/bagan) |
| Laporan | Folder [`dokumen/`](dokumen) |

Pustaka JavaScript pihak ketiga (bukan framework PHP) dimuat lewat CDN: **Leaflet** (peta), **QRCode.js** (membuat QR), dan **html5-qrcode** (memindai QR).

## Pengguna dan Fitur

### Dosen
- Registrasi (dengan kode dosen) dan login lewat halaman khusus dosen
- Dashboard ringkasan: jumlah kelas diampu, mahasiswa, pertemuan, dan sesi yang sedang dibuka, serta pemberitahuan pengajuan yang menunggu
- Menambah kelas diampu (mata kuliah + kelas A/B/C) dan mengatur **batas waktu kelas ditutup** (bisa diubah)
- **Membuka sesi absensi** sekarang atau **menjadwalkannya** (maksimal 1 tahun ke depan), dengan kode 6 angka dan QR code
- Mengatur aturan tiap sesi: lama absen dibuka (maksimal 30 hari), batas pengajuan izin/sakit, dan batas ajukan ulang jika ditolak
- Menutup, membuka lagi, atau membatalkan jadwal sesi, serta mengatur titik lokasi kelas
- Memantau mahasiswa yang hadir (halaman menyegarkan diri otomatis): jam absen, cara absen, dan jarak dari titik kelas
- **Peta posisi mahasiswa** saat absen, dengan penanda di dalam dan di luar area kelas
- Mengubah status kehadiran secara manual (hadir, izin, sakit, alpa)
- **Menyetujui atau menolak pengajuan izin/sakit** beserta catatan, melihat berkas bukti, dan melihat riwayat pengajuan
- Melihat daftar mahasiswa dan **rekap kehadiran** per mata kuliah, dapat diunduh dalam CSV
- Hanya dapat mengakses kelas dan sesi miliknya sendiri

### Mahasiswa
- Registrasi (memilih kelas A/B/C) dan login lewat halaman khusus mahasiswa
- Halaman **Absen Kuliah** menampilkan mata kuliah yang sesinya sedang dibuka atau sudah dijadwalkan
- Absen dengan **scan QR** atau **isi kode manual**; lokasi GPS dibaca di setiap absen
- Halaman **Kehadiranku**: persentase kehadiran, riwayat per pertemuan, dan peringatan jika di bawah 75%
- **Mengajukan izin/sakit** dengan alasan dan berkas bukti (JPG, PNG, WEBP, PDF, DOC, DOCX; maksimal 5 MB), memantau statusnya, dan mengajukan ulang jika ditolak selama masih dalam batas waktu

### Admin
- Masuk lewat tombol **Admin** di halaman awal (`admin.php`)
- Saat pertama kali, sandi admin dibuat (minimal 10 karakter) dengan memasukkan sandi database sebagai bukti kepemilikan
- **Akun:** mencari, menyaring akun tidak aktif 30 hari, mengubah data, mengganti sandi, dan menghapus akun
- **Mata kuliah dan laporan:** mengubah nama, kelas, dan dosen pengampu, menghapus, serta mengunduh laporan CSV
- **Jadwal:** melihat 100 pertemuan terbaru, menutup, atau menghapusnya

**Aturan utama:** kode hanya diterima jika cocok dengan mata kuliah yang dipilih dan sesinya masih dibuka; satu mahasiswa hanya tercatat satu kali per sesi; mahasiswa yang belum absen dihitung *alpa*; absen tetap tercatat jika lokasi di luar radius (bawaan 100 m) tetapi ditandai **jauh**; absen ditolak jika izin lokasi tidak diberikan; status izin/sakit dari pengajuan baru tercatat setelah disetujui dosen.

## Teknologi

| Bagian | Teknologi |
|---|---|
| Frontend | HTML, CSS murni, JavaScript murni (Leaflet, QRCode.js, html5-qrcode via CDN) |
| Backend | PHP 8.0+ (OOP), akses database dengan PDO |
| Database | MySQL / MariaDB |
| Package manager | Composer (autoload PSR-4) |
| Server lokal | XAMPP (Apache + MySQL) |

## Struktur Folder

```text
├── .htaccess              # Paksa HTTPS dan arahkan permintaan ke public/ (hosting)
├── composer.json          # Autoload PSR-4: namespace App\ -> src/
├── bootstrap.php          # Session, autoload, zona waktu WIB, fungsi bantu (e, redirect, flash)
├── config.php             # Koneksi MySQL, kode dosen, radius lokasi
├── database.sql           # Hasil export database
├── src/
│   ├── Database.php       # Koneksi PDO
│   ├── Auth.php           # Login, registrasi, sesi, CSRF
│   ├── Absensi.php        # Kelas, sesi, absen, pengajuan, rekap, jarak GPS
│   ├── View.php           # Kerangka halaman (topbar, menu, footer)
│   ├── aturan.php         # Potongan form aturan waktu sesi
│   └── pengajuan.sql      # Skema awal tabel pengajuan
├── public/                # Folder yang dibuka di browser
│   ├── index.php          # Pilih peran (dosen / mahasiswa)
│   ├── masuk.php          # Login dan daftar per peran
│   ├── dashboard.php      # Mengarahkan sesuai peran
│   ├── dosen.php          # Ringkasan, kelas, buka/jadwalkan sesi
│   ├── sesi.php           # QR, kode, peta, kehadiran, keputusan izin/sakit
│   ├── daftar.php         # Daftar mahasiswa (dosen)
│   ├── rekap.php          # Rekap kehadiran dan unduh CSV (dosen)
│   ├── pengajuan.php      # Riwayat izin dan sakit (dosen)
│   ├── mahasiswa.php      # Absen kuliah (mahasiswa)
│   ├── kehadiran.php      # Riwayat kehadiran (mahasiswa)
│   ├── ajukan.php         # Form pengajuan izin/sakit (mahasiswa)
│   ├── bukti.php          # Menyajikan berkas bukti dengan pemeriksaan hak akses
│   ├── admin.php          # Panel admin
│   ├── logout.php
│   ├── api/absen.php      # Endpoint JSON untuk absen (dipanggil fetch)
│   └── assets/            # style.css, app.js
├── storage/bukti/         # Berkas bukti unggahan (tidak bisa dibuka langsung lewat URL)
└── dokumen/               # Laporan UAS dan bagan analisis/desain
```

**Alur kerja:** setiap halaman memuat `bootstrap.php`, memeriksa login dan peran lewat `Auth`, lalu memanggil `Absensi` untuk data dan `View` untuk tampilan (panel admin memiliki login dan query sendiri). Form POST dilindungi token CSRF. Absen mahasiswa dikirim oleh JavaScript ke `api/absen.php` bersama koordinat GPS, dan jawabannya berupa JSON.

## Cara Menjalankan (Lokal)

**Kebutuhan:** XAMPP dengan PHP 8.0 atau lebih baru (ekstensi `pdo_mysql` aktif) dan **Composer**.

1. **Ambil project.** Unduh ZIP dari repository lalu ekstrak, atau jalankan `git clone <tautan-repository>`.
2. **Pasang autoloader.** Di folder project, jalankan `composer install`.
3. **Aktifkan MySQL** di XAMPP Control Panel (jalankan juga Apache untuk membuka phpMyAdmin).
4. **Import database.** Di `http://localhost/phpmyadmin`, buat database (misalnya `absensi_mhs`), pilih database itu, lalu **Import** `database.sql`.
5. **Sesuaikan `config.php`.** Untuk XAMPP: host `localhost`, nama database sesuai langkah 4, user `root`, password kosong. Ganti juga `kode_dosen`.
6. **Jalankan server.** `php -S localhost:8000 -t public`, lalu buka `http://localhost:8000`.

> Gunakan perintah di langkah 6 untuk percobaan lokal. File `.htaccess` dibuat untuk hosting (memaksa HTTPS dan mengarahkan ke `public/`), sehingga kurang cocok jika project ditaruh di subfolder `htdocs`.
>
> Untuk membuat sandi admin, sandi database tidak boleh kosong. Jika ingin mencoba panel admin secara lokal, gunakan user MySQL yang memiliki password.

### Hosting

Unggah file project ke hosting yang mendukung PHP 8, MySQL, dan SSL, import `database.sql`, lalu isi data koneksi di `config.php` atau lewat environment variable (`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, `KODE_DOSEN`, `RADIUS_M`).

> **Kamera (scan QR) dan GPS hanya berfungsi di `localhost` atau HTTPS.**

## Akun dan Alur Demo

Tidak ada akun bawaan. Akun dosen dan mahasiswa dibuat lewat menu **Daftar**. Untuk mendaftar sebagai dosen, isi kode dosen sesuai `config.php`.

1. Daftar akun dosen, lalu login.
2. Tambah kelas diampu (misalnya *Pemrograman Web*, Kelas A) beserta lama kelas dibuka.
3. Atur aturan waktu, klik **Buka Sesi Absensi**, dan izinkan akses lokasi. Muncul QR dan kode 6 angka.
4. Di jendela lain (atau HP), daftar sebagai mahasiswa **Kelas A**, lalu login.
5. Ketik kode atau tekan **Scan QR**, lalu izinkan lokasi. Mahasiswa tercatat hadir.
6. Kembali ke halaman dosen: nama, jam, cara absen, jarak, dan titik di peta muncul otomatis.
7. Dengan mahasiswa lain yang belum absen, buka **Kehadiranku → Ajukan izin / sakit**, lalu setujui dari halaman pertemuan dosen.
8. Buka **Rekap Kehadiran** dan unduh CSV.

## Basis Data

Enam tabel: `users`, `matkul`, `sesi`, `absensi`, `pengajuan`, dan `admin_akun`.

- `users` menyimpan dosen dan mahasiswa (kolom `role`; mahasiswa memiliki `kelas`).
- Satu dosen memiliki banyak `matkul`, dan satu `matkul` memiliki banyak `sesi` (pertemuan). `matkul` menyimpan batas kelas ditutup.
- `sesi` menyimpan kode 6 angka, status, jadwal buka/tutup, aturan pengajuan, serta titik lokasi kelas (`lat`, `lng`, `radius`).
- `absensi` menghubungkan mahasiswa dengan sesi (unik per sesi dan mahasiswa) dan menyimpan status, cara absen, koordinat GPS, akurasi, serta jarak.
- `pengajuan` menyimpan izin/sakit: alasan, informasi berkas, status keputusan, dan catatan dosen.
- `admin_akun` menyimpan hash sandi admin (dibuat otomatis saat `admin.php` dibuka).

## Keamanan

- PDO *prepared statement* (mencegah SQL injection)
- Password disimpan sebagai hash (`password_hash` / `password_verify`)
- Token CSRF pada form dan endpoint absen, serta `session_regenerate_id()` saat login
- Output di-escape dengan `htmlspecialchars` (mencegah XSS)
- Pemeriksaan peran pada setiap halaman, dan dosen hanya dapat mengakses kelas serta sesi miliknya
- Kode absen hanya valid untuk sesi yang dibuka, pada mata kuliah dan kelas mahasiswa yang bersangkutan
- Berkas bukti diperiksa format dan ukurannya, diberi nama acak, dan hanya bisa dibuka dosen pengampu atau mahasiswa pengaju
- Pembuatan akun dosen dibatasi dengan kode dosen, dan panel admin memakai sandi terpisah

## Batasan Sistem

- Tiga peran: Admin, Dosen, dan Mahasiswa.
- Kelas dibatasi A, B, dan C.
- Waktu memakai zona WIB.
- Akurasi GPS bergantung perangkat dan kondisi ruangan, sehingga absen di luar radius tetap dicatat dengan penanda **jauh**, bukan ditolak.
- Font, peta, pembuat QR, dan pemindai QR memerlukan koneksi internet (CDN).

---

<div align="center">
Dibuat oleh Kelompok 7 · D4 Manajemen Informatika · Fakultas Vokasi · Universitas Negeri Surabaya · 2026
</div>
