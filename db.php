<?php
require_once __DIR__ . '/asas.php';

// Biasanya config.php. Ujian integrasi menetapkan INTERN_TRACKER_CONFIG supaya app
// menggunakan database ujian (intern_tracker_test), bukan database sebenar.
$c = require (getenv('INTERN_TRACKER_CONFIG') ?: __DIR__ . '/config.php');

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
