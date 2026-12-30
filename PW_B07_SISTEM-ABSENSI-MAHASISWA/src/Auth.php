<?php
namespace App;

class Auth
{
    public static function user(): ?array
    {
        static $cek = false;
        if (!$cek && !empty($_SESSION['user'])) {
            $cek = true;
            $s = Database::pdo()->prepare('SELECT * FROM users WHERE id = ?');
            $s->execute([$_SESSION['user']['id']]);
            if ($u = $s->fetch()) { unset($u['password']); $_SESSION['user'] = $u; }
            else unset($_SESSION['user']);
        }
        return $_SESSION['user'] ?? null;
    }

    public static function login(string $id, string $pw): bool
    {
        $s = Database::pdo()->prepare('SELECT * FROM users WHERE nim_nip = ?');
        $s->execute([$id]);
        $u = $s->fetch();
        if ($u && password_verify($pw, $u['password'])) {
            session_regenerate_id(true);
            unset($u['password']);
            $_SESSION['user'] = $u;
            return true;
        }
        return false;
    }

    /** Login lewat halaman khusus peran. Mengembalikan pesan error, atau null jika berhasil. */
    public static function masuk(string $id, string $pw, string $peran): ?string
    {
        $s = Database::pdo()->prepare('SELECT * FROM users WHERE nim_nip = ?');
        $s->execute([$id]);
        $u = $s->fetch();
        if (!$u || !password_verify($pw, $u['password'])) {
            return 'NIM/NIP atau kata sandi belum cocok. Coba cek lagi ya.';
        }
        if ($u['role'] !== $peran) {
            return $u['role'] === 'dosen'
                ? 'Akun ini terdaftar sebagai dosen. Masuk lewat halaman Dosen ya.'
                : 'Akun ini terdaftar sebagai mahasiswa. Masuk lewat halaman Mahasiswa ya.';
        }
        session_regenerate_id(true);
        unset($u['password']);
        $_SESSION['user'] = $u;
        return null;
    }

    /** Mengembalikan pesan error, atau null jika berhasil (sekaligus langsung masuk). */
    public static function register(array $d): ?string
    {
        $role  = $d['role'] ?? '';
        $nama  = trim($d['nama'] ?? '');
        $id    = trim($d['id'] ?? '');
        $pw    = $d['password'] ?? '';
        $kelas = $d['kelas'] ?? null;

        if (!in_array($role, ['mahasiswa', 'dosen'], true)) return 'Pilih dulu kamu mahasiswa atau dosen.';
        if ($nama === '' || mb_strlen($nama) > 100) return 'Nama wajib diisi (maks. 100 huruf).';
        if (!preg_match('/^[A-Za-z0-9]{4,20}$/', $id)) return 'NIM/NIP harus 4–20 huruf atau angka, tanpa spasi.';
        if (strlen($pw) < 6) return 'Kata sandi minimal 6 karakter.';
        if ($role === 'mahasiswa') {
            if (!in_array($kelas, ['A', 'B', 'C'], true)) return 'Pilih kelas A, B, atau C.';
        } else {
            $kelas = null;
            $cfg = require __DIR__ . '/../config.php';
            if (!hash_equals($cfg['kode_dosen'], (string)($d['kode_dosen'] ?? ''))) return 'Kode dosen salah.';
        }

        $db = Database::pdo();
        $cek = $db->prepare('SELECT id FROM users WHERE nim_nip = ?');
        $cek->execute([$id]);
        if ($cek->fetch()) return 'NIM/NIP itu sudah terdaftar. Coba masuk saja.';

        $db->prepare('INSERT INTO users (nama, nim_nip, password, role, kelas) VALUES (?,?,?,?,?)')
           ->execute([$nama, $id, password_hash($pw, PASSWORD_DEFAULT), $role, $kelas]);
        self::login($id, $pw);
        return null;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        session_destroy();
    }

    /** Wajib login (dan role tertentu bila diberikan). */
    public static function wajib(?string $role = null): array
    {
        $u = self::user();
        if (!$u) redirect('index.php');
        if ($role && $u['role'] !== $role) redirect('dashboard.php');
        return $u;
    }

    public static function csrf(): string
    {
        return $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
    }

    public static function checkCsrf(): void
    {
        if (!hash_equals(self::csrf(), (string)($_POST['csrf'] ?? ''))) {
            http_response_code(419);
            exit('Sesi kedaluwarsa. Muat ulang halaman lalu coba lagi.');
        }
    }
}
