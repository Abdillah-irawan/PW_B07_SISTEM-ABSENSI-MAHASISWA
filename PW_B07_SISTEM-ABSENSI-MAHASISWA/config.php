<?php
// Cara 1 (hosting biasa): ubah nilai default di bawah ini.
// Cara 2 (Docker/Railway/Render): isi lewat environment variable, nilai di sini otomatis tertimpa.
$env = fn(string $k, $d) => getenv($k) !== false && getenv($k) !== '' ? getenv($k) : $d;

return [
    'app_name'   => 'HadirYuk!',
    'kode_dosen' => $env('KODE_DOSEN', 'DOSENMHS2025'), // GANTI! kode rahasia untuk daftar sebagai dosen
    'radius_m'   => (int)$env('RADIUS_M', 100),      // jarak maksimal (meter) dari lokasi kelas
    'db' => [
        'host' => $env('DB_HOST', 'sql213.infinityfree.com'),
        'name' => $env('DB_NAME', 'if0_43740205_absensi'),
        'user' => $env('DB_USER', 'if0_43740205'),
        'pass' => $env('DB_PASS', 'B07WEB2025B'),
        'port' => (int)$env('DB_PORT', 3306),
        'charset' => 'utf8mb4',
    ],
];
