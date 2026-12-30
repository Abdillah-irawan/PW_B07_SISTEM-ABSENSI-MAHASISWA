<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
      || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => $https]);
session_start();

// Pakai Composer kalau ada; kalau tidak (hosting tanpa Composer), pakai autoloader bawaan.
if (is_file(__DIR__ . '/vendor/autoload.php')) {
    require __DIR__ . '/vendor/autoload.php';
} else {
    spl_autoload_register(function (string $c): void {
        if (str_starts_with($c, 'App\\')) {
            $f = __DIR__ . '/src/' . str_replace('\\', '/', substr($c, 4)) . '.php';
            if (is_file($f)) require $f;
        }
    });
}

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function redirect(string $url): never { header('Location: ' . $url); exit; }
function flash(?string $msg = null, string $tipe = 'ok'): ?array {
    if ($msg !== null) { $_SESSION['flash'] = [$msg, $tipe]; return null; }
    $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f;
}
