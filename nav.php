<?php
// Header yang dikongsi oleh semua halaman.
// Guna: require __DIR__ . '/nav.php'; terus selepas <body>.

// Ikon garis (SVG). Nama => data laluan "d" untuk <path>.
const IKON = [
    'beg'      => 'M3 8h18v12H3zM8 8V5.5A1.5 1.5 0 0 1 9.5 4h5A1.5 1.5 0 0 1 16 5.5V8M3 13h18',
    'tambah'   => 'M12 5v14M5 12h14',
    'kembali'  => 'M19 12H5M11 6l-6 6 6 6',
    'cari'     => 'M11 4a7 7 0 1 0 0 14 7 7 0 0 0 0-14zM20 20l-4-4',
    'padam'    =>'M4 7h16M10 11v6M14 11v6M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2l1-12M9 7V4h6v3',
    'luar'     =>'M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5',
    'bulan'    => 'M20.5 14.2A8.5 8.5 0 1 1 9.8 3.5a6.8 6.8 0 0 0 10.7 10.7z',
    'carta'    => 'M5 20v-8M12 20V5M19 20v-5M3 20h18',
    'edit'     => 'M4 20h4L18.5 9.5a2.8 2.8 0 0 0-4-4L4 16v4zM13 7l4 4',
    'keluar'   => 'M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3M10 8l-4 4 4 4M6 12h10',
    'matahari' => 'M12 7.8a4.2 4.2 0 1 0 0 8.4 4.2 4.2 0 0 0 0-8.4zM12 2v2.2M12 19.8V22M4.9 4.9l1.6 1.6M17.5 17.5l1.6 1.6M2 12h2.2M19.8 12H22M4.9 19.1l1.6-1.6M17.5 6.5l1.6-1.6',
];

// Pulangkan HTML <svg> untuk satu ikon. $kelas = kelas CSS.
function ikon(string $nama, string $kelas = 'icon'): string
{
    return '<svg viewBox="0 0 24 24" class="' . e($kelas) . '" fill="none" stroke="currentColor" stroke-width="1.9"'
         . ' stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . e(IKON[$nama]) . '"/></svg>';
}

// Nama fail halaman yang sedang dibuka, contohnya "index.php".
$halamanSemasa = basename($_SERVER['SCRIPT_NAME']);
$sudahLogin = !empty($_SESSION['user_id']);
?>
<header class="topbar">
  <div class="topbar-dalam">
    <a href="index.php" class="logo" aria-label="Intern Tracker: papan permohonan">
      <span class="logo-mark"><?= ikon('beg') ?></span>
      <span>Intern Tracker</span>
    </a>

    <div class="topbar-aksi">
      <?php if ($sudahLogin): ?>
        <!-- aria-current: pembaca skrin tahu ini halaman yang sedang dibuka -->
        <a class="nav-pautan" href="dashboard.php"<?= $halamanSemasa === 'dashboard.php' ? ' aria-current="page"' : '' ?>><?= ikon('carta', 'icon icon-sm') ?><span class="btn-label">Dashboard</span></a>
      <?php endif; ?>
      <?php if ($sudahLogin && $halamanSemasa !== 'tambah.php'): ?>
        <a class="btn" href="tambah.php"><?= ikon('tambah', 'icon icon-sm') ?><span class="btn-label">Tambah</span></a>
      <?php endif; ?>
      <?php if ($sudahLogin): ?>
        <span class="pengguna" title="Log masuk sebagai <?= e($_SESSION['email']) ?>"><?= e($_SESSION['email']) ?></span>
        <!-- Log keluar juga POST + token CSRF: pautan biasa boleh dicetuskan oleh laman lain. -->
        <form method="post" action="logout.php">
          <?= medan_csrf() ?>
          <button class="btn-kotak" title="Log keluar" aria-label="Log keluar"><?= ikon('keluar', 'icon') ?></button>
        </form>
      <?php endif; ?>
      <!-- Butang ini hanya muncul jika app.js berjalan (lihat bahagian 10 dalam style.css) -->
      <button type="button" class="theme-btn" data-tema title="Mod cerah / gelap" aria-label="Tukar tema">
        <?= ikon('bulan', 'icon moon') ?>
        <?= ikon('matahari', 'icon sun') ?>
      </button>
    </div>
  </div>
</header>
