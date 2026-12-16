<?php
// Konfigurasi untuk ujian integrasi: sama seperti config.php, kecuali nama database.
// Fail ini TIDAK mengandungi kata laluan; ia membaca config.php (yang tidak di-commit).
$c = require __DIR__ . '/../config.php';
$c['db'] = 'intern_tracker_test';
return $c;
