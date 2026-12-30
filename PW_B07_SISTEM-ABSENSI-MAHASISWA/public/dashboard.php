<?php
// Pintu masuk: arahkan ke halaman sesuai peran.
require __DIR__ . '/../bootstrap.php';
$u = App\Auth::wajib();
redirect($u['role'] === 'dosen' ? 'dosen.php' : 'mahasiswa.php');
