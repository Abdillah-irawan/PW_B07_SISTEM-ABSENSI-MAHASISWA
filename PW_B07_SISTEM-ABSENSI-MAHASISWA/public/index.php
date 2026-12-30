<?php
require __DIR__ . '/../bootstrap.php';
use App\{Auth, View};

if (Auth::user()) redirect('dashboard.php');

View::head('Selamat datang'); ?>
<section class="hero-pick">
  <h1>Sistem Absensi <span class="scribble">Mahasiswa</span></h1>
  <p>Dosen membuka sesi, mahasiswa scan QR atau mengetik kode, dan GPS memastikan semua benar-benar hadir di kelas.</p>

  <h2 class="pick-title">Kamu masuk sebagai siapa?</h2>
  <div class="pick">
    <a class="pick-card pick-dosen" href="masuk.php?peran=dosen">
      <span class="pick-emoji">🧑‍🏫</span>
      <b>Dosen</b>
      <span>Buka sesi, bagikan QR, pantau kehadiran di peta.</span>
    </a>
    <a class="pick-card pick-mhs" href="masuk.php?peran=mahasiswa">
      <span class="pick-emoji">🎒</span>
      <b>Mahasiswa</b>
      <span>Scan QR atau isi kode untuk absen kuliah.</span>
    </a>
  </div>
</section>
<?php View::foot();
