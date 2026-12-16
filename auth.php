<?php
// Sesi login dan perlindungan CSRF.
// Setiap halaman: require __DIR__ . '/auth.php';  (fail ini sudah memuatkan db.php)
require_once __DIR__ . '/db.php';

// ---- 1. Mulakan sesi dengan cookie yang selamat ----
// use_strict_mode: PHP menolak id sesi yang tidak dicipta oleh pelayan sendiri.
// httponly: JavaScript tidak boleh membaca cookie sesi (kurangkan kesan XSS).
// samesite=Lax: pelayar tidak menghantar cookie ini dalam POST dari laman lain.
// secure: cookie hanya dihantar melalui HTTPS (jika laman dibuka dengan HTTPS).
ini_set('session.use_strict_mode', '1');
session_name('intern_sesi');
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();

// ---- 2. Login ----

// Pulangkan id pengguna yang sedang login. Jika belum login, hantar ke login.php.
function wajib_login(): int
{
    if (empty($_SESSION['user_id'])) {
        header('Location: login.php', true, 303);
        exit;
    }
    return (int) $_SESSION['user_id'];
}

// Simpan pengguna dalam sesi selepas login atau daftar berjaya.
function log_masuk(int $userId, string $email): void
{
    // Tukar id sesi: id lama (yang mungkin "ditanam" oleh penyerang) jadi tidak berguna.
    // Ini menghalang serangan session fixation.
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
    $_SESSION['email']   = $email;
    unset($_SESSION['csrf']); // token baharu untuk sesi baharu
}

// ---- 3. Token CSRF ----
// Laman lain boleh membuat pelayar awak menghantar borang ke sini, tetapi ia
// tidak tahu token rahsia dalam sesi awak. Jadi borang tanpa token yang betul ditolak.

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32)); // 64 aksara rawak
    }
    return $_SESSION['csrf'];
}

// HTML <input> tersembunyi untuk diletakkan dalam setiap borang POST.
function medan_csrf(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

// Panggil di awal setiap pemprosesan POST. Token salah atau tiada = 403.
function semak_csrf(): void
{
    $token = $_POST['csrf'] ?? '';
    // hash_equals membandingkan dalam masa yang sama walau di mana aksara berbeza,
    // jadi penyerang tidak boleh meneka token sedikit demi sedikit melalui masa jawapan.
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(403);
        exit('Sesi tamat atau permintaan tidak sah. Muat semula halaman dan cuba lagi.');
    }
}
