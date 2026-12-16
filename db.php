<?php
date_default_timezone_set('Asia/Kuala_Lumpur');

$c = require __DIR__ . '/config.php';

$pdo = new PDO(
    "mysql:host={$c['host']};port={$c['port']};dbname={$c['db']};charset=utf8mb4",
    $c['user'],
    $c['pass'],
    [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]
);

const STATUS = ['Belum apply', 'Dah apply', 'Interview', 'Offer', 'Reject'];

// Kategori internship. Susunan di sini = susunan kad dalam setiap lajur papan.
// Senarai ini hanya ditulis di SINI (tiada ENUM dalam database), jadi untuk menambah
// kategori, ubah senarai ini sahaja. Setiap nilai mesti tidak melebihi 40 aksara.
const KATEGORI = [
    'Software Engineering',
    'Data Analytics',
    'Data Science / AI',
    'Cybersecurity',
    'Network & Cloud',
    'UI/UX Design',
    'IT Support',
    'Lain-lain',
];

// Jenis syarikat (tempat intern). Sama seperti KATEGORI: senarai hanya di sini,
// lajur database ialah VARCHAR biasa. Setiap nilai mesti tidak melebihi 30 aksara.
const JENIS_SYARIKAT = ['GLC', 'MNC', 'SME', 'Startup', 'Kerajaan / Agensi', 'Lain-lain'];

// Tukar aksara khas supaya teks pengguna tidak dibaca sebagai HTML (elak XSS).
function e(?string $teks): string
{
    return htmlspecialchars($teks ?? '', ENT_QUOTES, 'UTF-8');
}
