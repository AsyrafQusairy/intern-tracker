<?php
// Dimuatkan sekali sebelum semua ujian.
// Hanya fail yang TIDAK menyambung ke database dimuatkan di sini (lihat asas.php).
require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../asas.php';
require __DIR__ . '/../permohonan.php';

// Ujian integrasi (pelayan + database ujian)
require __DIR__ . '/Integrasi/Pelayar.php';
require __DIR__ . '/Integrasi/IntegrasiTestCase.php';
