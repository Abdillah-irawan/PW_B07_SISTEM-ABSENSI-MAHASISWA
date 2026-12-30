<?php
require __DIR__ . '/../../bootstrap.php';
use App\{Auth, Absensi};

header('Content-Type: application/json; charset=utf-8');
$u = Auth::user();

function balas(bool $ok, string $pesan, int $kode = 200): never {
    http_response_code($kode);
    echo json_encode(['ok' => $ok, 'pesan' => $pesan]);
    exit;
}

if (!$u || $u['role'] !== 'mahasiswa') balas(false, 'Masuk dulu sebagai mahasiswa ya.', 403);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') balas(false, 'Metode tidak didukung.', 405);
if (!hash_equals(Auth::csrf(), (string)($_POST['csrf'] ?? ''))) balas(false, 'Sesi kedaluwarsa, muat ulang halaman.', 419);

$koor = Absensi::koor($_POST['lat'] ?? null, $_POST['lng'] ?? null);
$gps = $koor ? [$koor[0], $koor[1], is_numeric($_POST['akurasi'] ?? null) ? (int)$_POST['akurasi'] : null] : null;

[$ok, $pesan] = Absensi::isiKode(
    $u,
    (int)($_POST['matkul'] ?? 0),
    preg_replace('/\D/', '', $_POST['kode'] ?? ''),
    ($_POST['via'] ?? '') === 'qr' ? 'qr' : 'manual',
    $gps
);
balas($ok, $pesan);
