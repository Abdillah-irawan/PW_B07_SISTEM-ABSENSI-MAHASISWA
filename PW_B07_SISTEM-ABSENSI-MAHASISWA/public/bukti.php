<?php
require __DIR__ . '/../bootstrap.php';
use App\{Auth, Absensi};

// Menyajikan berkas bukti hanya untuk dosen pemilik mata kuliah dan mahasiswa pengaju.
$u = Auth::wajib();
$p = Absensi::berkasPengajuan((int)($_GET['id'] ?? 0), $u);
$file = $p && $p['berkas_path'] ? Absensi::dirBukti() . '/' . basename($p['berkas_path']) : '';
if (!$file || !is_file($file)) { http_response_code(404); exit('Berkas tidak ditemukan.'); }
session_write_close();

$ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
$inline = in_array($ext, ['jpg', 'png', 'webp', 'pdf'], true);
$nama = $p['berkas_nama'] ?: ('bukti.' . $ext);
header('Content-Type: ' . Absensi::mimeBerkas($ext));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
header('Content-Length: ' . filesize($file));
header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . "; filename*=UTF-8''" . rawurlencode($nama));
readfile($file);
