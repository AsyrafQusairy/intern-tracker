<?php
// Had cubaan log masuk: memperlahankan orang yang meneka kata laluan.
//
// Hanya cubaan GAGAL direkodkan. Sekatan bersifat sementara (tetingkap bergerak), bukan kunci akaun:
// kunci kekal membolehkan penyerang sengaja mengunci akaun orang lain.
//
// IP diambil daripada REMOTE_ADDR sahaja. Header X-Forwarded-For TIDAK dipercayai kerana sesiapa
// boleh memalsukannya untuk mengelak had. Jika app ini diletakkan di belakang proksi, ubah bahagian IP.

const HAD_EMAIL    = 5;    // cubaan gagal per email ...
const HAD_IP       = 20;   // ... dan per alamat IP ...
const TEMPOH_MINIT = 15;   // ... dalam tempoh ini.

function ip_pelawat(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
}

// Pulangkan bilangan SAAT sekatan yang masih tinggal, atau 0 jika tidak disekat.
// Disekat bila sudah ada >= HAD cubaan gagal dalam TEMPOH_MINIT terakhir. Sekatan tamat bila
// cubaan ke-HAD terbaharu itu sudah lebih lama daripada TEMPOH_MINIT.
function baki_sekatan(PDO $pdo, string $email, string $ip): int
{
    $baki = 0;
    // Nama lajur dan nombor datang daripada kod ini sendiri (bukan input pengguna), jadi selamat disisip.
    foreach (['email' => [$email, HAD_EMAIL], 'ip' => [$ip, HAD_IP]] as $lajur => [$nilai, $had]) {
        $stmt = $pdo->prepare(
            "SELECT TIMESTAMPDIFF(SECOND, NOW(), tarikh + INTERVAL " . TEMPOH_MINIT . " MINUTE)
               FROM cubaan_login
              WHERE $lajur = ? AND tarikh > NOW() - INTERVAL " . TEMPOH_MINIT . " MINUTE
              ORDER BY tarikh DESC, id DESC
              LIMIT 1 OFFSET " . ($had - 1)
        );
        $stmt->execute([$nilai]);
        $saat = $stmt->fetchColumn();
        if ($saat !== false) {
            $baki = max($baki, (int) $saat, 1);
        }
    }
    return $baki;
}

function rekod_gagal(PDO $pdo, string $email, string $ip): void
{
    $stmt = $pdo->prepare('INSERT INTO cubaan_login (email, ip) VALUES (?, ?)');
    $stmt->execute([$email, $ip]);

    // Kemas: buang rekod lama supaya jadual tidak membesar tanpa had.
    $pdo->exec('DELETE FROM cubaan_login WHERE tarikh < NOW() - INTERVAL 1 DAY');
}

// Log masuk berjaya: pemilik sebenar sudah terbukti, jadi kiraan gagal untuk email itu dikosongkan.
function kosongkan_cubaan(PDO $pdo, string $email): void
{
    $stmt = $pdo->prepare('DELETE FROM cubaan_login WHERE email = ?');
    $stmt->execute([$email]);
}
