<?php
// Log keluar. Hanya POST + token CSRF: jika log keluar boleh dibuat dengan pautan biasa,
// laman lain boleh memaksa awak log keluar dengan <img src=".../logout.php">.
require __DIR__ . '/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Kaedah tidak dibenarkan.');
}
semak_csrf();

// 1. Kosongkan data sesi.
$_SESSION = [];

// 2. Padam cookie sesi dalam pelayar (tarikh luput di masa lalu).
$p = session_get_cookie_params();
setcookie(session_name(), '', [
    'expires'  => time() - 3600,
    'path'     => $p['path'],
    'domain'   => $p['domain'],
    'secure'   => $p['secure'],
    'httponly' => $p['httponly'],
    'samesite' => $p['samesite'],
]);

// 3. Musnahkan fail sesi di pelayan.
session_destroy();

header('Location: login.php?keluar=1', true, 303);
exit;
