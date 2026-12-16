<?php
// Padam satu permohonan.
// Rekod dalam status_history turut dipadam secara automatik oleh pangkalan data
// (FOREIGN KEY ... ON DELETE CASCADE dalam database.sql), jadi satu DELETE sudah cukup.
// Fail ini tidak memaparkan apa-apa: selepas padam, redirect ke papan (Post/Redirect/Get).
require __DIR__ . '/auth.php';

// 1. Hanya POST. Jika padam boleh dibuat dengan pautan biasa (GET), pelayar yang
//    "prefetch" pautan, atau <img src="padam.php?id=5"> di laman lain, boleh memadam data.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Kaedah tidak dibenarkan.');
}

// Mesti login, dan borang mesti datang dari laman kita sendiri (token CSRF).
$userId = wajib_login();
semak_csrf();

// 2. id mesti nombor bulat positif.
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) {
    http_response_code(400);
    exit('Permintaan tidak sah.');
}

// 3. "AND user_id = ?" menghalang pengguna memadam permohonan orang lain (IDOR).
$stmt = $pdo->prepare('DELETE FROM applications WHERE id = ? AND user_id = ?');
$stmt->execute([$id, $userId]);

// rowCount() = bilangan baris yang dipadam. 0 = tiada permohonan dengan id itu untuk pengguna ini.
if ($stmt->rowCount() === 0) {
    http_response_code(404);
    exit('Permohonan tidak dijumpai.');
}

// 4. Kembali ke papan dengan mesej "telah dipadam".
header('Location: index.php?dipadam=1');
exit;
