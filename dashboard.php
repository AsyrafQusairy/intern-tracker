<?php
require __DIR__ . '/auth.php';
require __DIR__ . '/permohonan.php';
$userId = wajib_login();

// Dashboard: carta ringkas tentang permohonan pengguna ini sahaja (setiap query ada user_id = ?).
// Halaman ini hanya MEMBACA data. Carta dilukis dengan HTML + CSS (tiada library, tiada JavaScript).

$hariIni = date('Y-m-d');

// "Sampai ke peringkat" dikira daripada status_history, bukan status semasa sahaja.
// Contoh: permohonan yang pernah Interview kemudian Reject tetap dikira "sampai Interview".
$pernah = fn(string $senarai) =>
    "EXISTS (SELECT 1 FROM status_history h WHERE h.application_id = a.id AND h.status_baru IN ($senarai))";

$stmt = $pdo->prepare(
    "SELECT COUNT(*) AS jumlah,
            SUM(a.status <> 'Belum apply' OR {$pernah("'Dah apply','Interview','Offer'")}) AS dihantar,
            SUM(a.status IN ('Interview','Offer') OR {$pernah("'Interview','Offer'")})     AS interview,
            SUM(a.status = 'Offer' OR {$pernah("'Offer'")})                                 AS offer
     FROM applications a
     WHERE a.user_id = ?"
);
$stmt->execute([$userId]);
$angka = array_map('intval', $stmt->fetch());

// Kiraan ikut satu lajur (kategori atau jenis_syarikat): jumlah dan berapa sampai interview.
// $lajur datang daripada kod ini sendiri (senarai putih di bawah), bukan input pengguna.
function kiraIkut(PDO $pdo, int $userId, string $lajur, array $urutan, string $teksKosong, callable $pernah): array
{
    if (!in_array($lajur, ['kategori', 'jenis_syarikat'], true)) {
        throw new InvalidArgumentException('Lajur tidak dibenarkan');
    }
    $stmt = $pdo->prepare(
        "SELECT a.$lajur AS nama, COUNT(*) AS n,
                SUM(a.status IN ('Interview','Offer') OR {$pernah("'Interview','Offer'")}) AS interview
         FROM applications a
         WHERE a.user_id = ?
         GROUP BY a.$lajur"
    );
    $stmt->execute([$userId]);
    $baris = [];
    foreach ($stmt as $r) {
        $baris[] = ['nama' => $r['nama'] ?? $teksKosong, 'kosong' => $r['nama'] === null,
                    'n' => (int) $r['n'], 'interview' => (int) $r['interview']];
    }
    // Paling banyak di atas. Jika sama banyak: ikut urutan senarai; "tiada" paling bawah.
    $kedudukan = array_flip($urutan);
    usort($baris, fn($x, $y) =>
        [$y['n'], $x['kosong'], $kedudukan[$x['nama']] ?? 99] <=> [$x['n'], $y['kosong'], $kedudukan[$y['nama']] ?? 99]);
    return $baris;
}

$ikutKategori = kiraIkut($pdo, $userId, 'kategori', KATEGORI, 'Tiada kategori', $pernah);
$ikutJenis    = kiraIkut($pdo, $userId, 'jenis_syarikat', JENIS_SYARIKAT, 'Tiada maklumat', $pernah);

// Permohonan dihantar setiap minggu (12 minggu terakhir, minggu bermula hari Isnin).
const BIL_MINGGU = 12;
$isninIni = new DateTimeImmutable('monday this week');
$mulaJulat = $isninIni->modify('-' . (BIL_MINGGU - 1) . ' weeks');
$minggu = [];
for ($i = 0; $i < BIL_MINGGU; $i++) {
    $minggu[$mulaJulat->modify("+$i weeks")->format('Y-m-d')] = 0;
}
$stmt = $pdo->prepare('SELECT tarikh_apply FROM applications WHERE user_id = ? AND tarikh_apply >= ? AND tarikh_apply <= ?');
$stmt->execute([$userId, $mulaJulat->format('Y-m-d'), $hariIni]);
foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $t) {
    // Isnin bagi minggu tarikh itu ("N" = 1 untuk Isnin ... 7 untuk Ahad).
    $d = new DateTimeImmutable($t);
    $minggu[$d->modify('-' . ($d->format('N') - 1) . ' days')->format('Y-m-d')]++;
}
$maksMinggu = max($minggu);
$mingguTertinggi = array_search($maksMinggu, $minggu, true);   // label nilai hanya di sini
$jumlahMinggu = array_sum($minggu);

// Tarikh tutup terdekat: belum apply, belum tutup, 5 yang paling dekat.
$stmt = $pdo->prepare(
    "SELECT id, syarikat, trek, tarikh_tutup FROM applications
     WHERE user_id = ? AND status = 'Belum apply' AND tarikh_tutup >= ?
     ORDER BY tarikh_tutup, id LIMIT 5"
);
$stmt->execute([$userId, $hariIni]);
$tutupDekat = $stmt->fetchAll();

// Peratus untuk lebar bar. Bar bukan sifar sentiasa sekurang-kurangnya 2% supaya nampak.
function peratus(int $nilai, int $maks): string
{
    if ($nilai <= 0 || $maks <= 0) {
        return '0%';
    }
    return max(2, round($nilai / $maks * 100, 1)) . '%';
}

// "2026-11-30" -> "30 Nov" (label paksi yang pendek; tarikh penuh ada dalam tooltip dan jadual)
function hariBulan(string $tarikh): string
{
    [, $b, $h] = explode('-', $tarikh);
    return (int) $h . ' ' . BULAN_PENDEK[(int) $b - 1];
}

function hariLagi(string $tarikh): string
{
    $baki = bakiHari($tarikh);
    return $baki === 0 ? 'Tutup hari ini' : ($baki === 1 ? 'Esok' : "$baki hari lagi");
}

// Satu carta bar mendatar (kategori / jenis syarikat). Dipanggil dua kali.
function cartaBar(array $baris, string $tajukLajur): void
{
    $maks = max(array_column($baris, 'n'));
    ?>
    <ul class="bar-senarai">
      <?php foreach ($baris as $b): ?>
        <?php $tip = "{$b['nama']}: {$b['n']} permohonan, {$b['interview']} sampai interview"; ?>
        <li class="bar-baris" tabindex="0" aria-label="<?= e($tip) ?>" data-tip="<?= e($tip) ?>">
          <span class="bar-nama<?= $b['kosong'] ? ' kosong' : '' ?>"><?= e($b['nama']) ?></span>
          <span class="bar-trek"><span class="bar-isi" style="width: <?= e(peratus($b['n'], $maks)) ?>"></span><span class="bar-nilai num"><?= e((string) $b['n']) ?></span></span>
        </li>
      <?php endforeach; ?>
    </ul>
    <details class="jadual-data">
      <summary>Lihat sebagai jadual</summary>
      <table>
        <thead><tr><th scope="col"><?= e($tajukLajur) ?></th><th scope="col" class="num">Permohonan</th><th scope="col" class="num">Sampai interview</th></tr></thead>
        <tbody>
          <?php foreach ($baris as $b): ?>
            <tr><td><?= e($b['nama']) ?></td><td class="num"><?= e((string) $b['n']) ?></td><td class="num"><?= e((string) $b['interview']) ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </details>
    <?php
}

$peratusDari = fn(int $n) => $angka['dihantar'] > 0 ? round($n / $angka['dihantar'] * 100) . '%' : '—';
$corong = [
    ['Dihantar',  $angka['dihantar'],  's-dah-apply',  ''],
    ['Interview', $angka['interview'], 's-interview',  $peratusDari($angka['interview'])],
    ['Offer',     $angka['offer'],     's-offer',      $peratusDari($angka['offer'])],
];
?>
<!DOCTYPE html>
<html lang="ms">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard · Intern Tracker</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,700;12..96,800&display=swap">
  <link rel="stylesheet" href="style.css">
  <script src="app.js"></script>
</head>
<body>
<?php require __DIR__ . '/nav.php'; ?>
<main class="main">
  <header class="page-head">
    <a class="balik" href="index.php"><?= ikon('kembali', 'icon icon-sm') ?>Kembali ke papan</a>
    <h1>Dashboard</h1>
    <p>Gambaran keseluruhan permohonan intern awak.</p>
  </header>

  <?php if ($angka['jumlah'] === 0): ?>
    <div class="card pad dash-kosong">
      <p>Belum ada permohonan. Tambah permohonan pertama untuk melihat carta di sini.</p>
      <a class="btn" href="tambah.php"><?= ikon('tambah', 'icon icon-sm') ?>Tambah permohonan</a>
    </div>
  <?php else: ?>

    <dl class="ringkasan" aria-label="Ringkasan">
      <div class="stat"><dt>Jumlah permohonan</dt><dd><span class="stat-nilai"><?= e((string) $angka['jumlah']) ?></span></dd></div>
      <div class="stat"><dt>Sudah dihantar</dt><dd><span class="stat-nilai"><?= e((string) $angka['dihantar']) ?></span></dd></div>
      <div class="stat"><dt>Pernah interview</dt><dd><span class="stat-nilai"><?= e((string) $angka['interview']) ?></span></dd></div>
      <div class="stat"><dt>Dapat offer</dt><dd><span class="stat-nilai"><?= e((string) $angka['offer']) ?></span></dd></div>
    </dl>

    <div class="dash-grid">
      <!-- 1. Corong: berapa permohonan sampai ke setiap peringkat -->
      <section class="card pad carta lebar" aria-labelledby="t-corong">
        <h2 id="t-corong">Perjalanan permohonan</h2>
        <p class="carta-nota">Berapa permohonan yang pernah sampai ke setiap peringkat. Peratus dikira daripada yang dihantar.</p>
        <?php if ($angka['dihantar'] === 0): ?>
          <p class="carta-kosong">Belum ada permohonan yang dihantar.</p>
        <?php else: ?>
          <ul class="bar-senarai corong">
            <?php foreach ($corong as [$nama, $n, $kelas, $pct]): ?>
              <?php $tip = "$nama: $n" . ($pct !== '' ? " ($pct daripada yang dihantar)" : ''); ?>
              <li class="bar-baris <?= e($kelas) ?>" tabindex="0" aria-label="<?= e($tip) ?>" data-tip="<?= e($tip) ?>">
                <span class="bar-nama"><span class="titik" aria-hidden="true"></span><?= e($nama) ?><?php if ($pct !== ''): ?><span class="bar-pct"><?= e($pct) ?></span><?php endif; ?></span>
                <span class="bar-trek"><span class="bar-isi" style="width: <?= e(peratus($n, $angka['dihantar'])) ?>"></span><span class="bar-nilai num"><?= e((string) $n) ?></span></span>
              </li>
            <?php endforeach; ?>
          </ul>
          <details class="jadual-data">
            <summary>Lihat sebagai jadual</summary>
            <table>
              <thead><tr><th scope="col">Peringkat</th><th scope="col" class="num">Permohonan</th><th scope="col" class="num">Daripada dihantar</th></tr></thead>
              <tbody>
                <?php foreach ($corong as [$nama, $n, , $pct]): ?>
                  <tr><td><?= e($nama) ?></td><td class="num"><?= e((string) $n) ?></td><td class="num"><?= e($pct !== '' ? $pct : '100%') ?></td></tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </details>
        <?php endif; ?>
      </section>

      <!-- 2 & 3. Ikut kategori dan ikut jenis syarikat -->
      <section class="card pad carta" aria-labelledby="t-kategori">
        <h2 id="t-kategori">Ikut kategori</h2>
        <p class="carta-nota">Bidang yang paling banyak awak mohon.</p>
        <?php cartaBar($ikutKategori, 'Kategori'); ?>
      </section>

      <section class="card pad carta" aria-labelledby="t-jenis">
        <h2 id="t-jenis">Ikut jenis syarikat</h2>
        <p class="carta-nota">Jenis tempat yang paling banyak awak mohon.</p>
        <?php cartaBar($ikutJenis, 'Jenis syarikat'); ?>
      </section>

      <!-- 4. Aktiviti mingguan -->
      <section class="card pad carta lebar" aria-labelledby="t-minggu">
        <h2 id="t-minggu">Permohonan dihantar setiap minggu</h2>
        <p class="carta-nota"><?= BIL_MINGGU ?> minggu terakhir, ikut tarikh apply. Jumlah: <?= e((string) $jumlahMinggu) ?>.</p>
        <?php if ($jumlahMinggu === 0): ?>
          <p class="carta-kosong">Tiada permohonan dihantar dalam <?= BIL_MINGGU ?> minggu terakhir.</p>
        <?php else: ?>
          <div class="minggu-carta" role="list">
            <?php $ke = 0; foreach ($minggu as $isnin => $n): ?>
              <?php
                $tip = 'Minggu ' . tarikhPendek($isnin) . ": $n permohonan";
                // Label nilai hanya pada minggu tertinggi, supaya carta tidak penuh nombor.
                $labelNilai = $isnin === $mingguTertinggi;
              ?>
              <div class="minggu-item" role="listitem" tabindex="0" aria-label="<?= e($tip) ?>" data-tip="<?= e($tip) ?>">
                <div class="minggu-ruang">
                  <span class="minggu-isi" style="height: <?= e(peratus($n, $maksMinggu)) ?>"><?php if ($labelNilai): ?><span class="minggu-nilai num"><?= e((string) $n) ?></span><?php endif; ?></span>
                </div>
                <span class="minggu-label"><?= (BIL_MINGGU - 1 - $ke) % 3 === 0 ? e(hariBulan($isnin)) : '' ?></span>
              </div>
            <?php $ke++; endforeach; ?>
          </div>
          <details class="jadual-data">
            <summary>Lihat sebagai jadual</summary>
            <table>
              <thead><tr><th scope="col">Minggu bermula</th><th scope="col" class="num">Permohonan</th></tr></thead>
              <tbody>
                <?php foreach ($minggu as $isnin => $n): ?>
                  <tr><td><?= e(tarikhPendek($isnin)) ?></td><td class="num"><?= e((string) $n) ?></td></tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </details>
        <?php endif; ?>
      </section>

      <!-- 5. Tarikh tutup terdekat -->
      <section class="card pad carta lebar" aria-labelledby="t-tutup">
        <h2 id="t-tutup">Tarikh tutup terdekat</h2>
        <p class="carta-nota">Permohonan yang belum dihantar, ikut tarikh tutup paling dekat.</p>
        <?php if (!$tutupDekat): ?>
          <p class="carta-kosong">Tiada permohonan belum apply yang ada tarikh tutup akan datang.</p>
        <?php else: ?>
          <ul class="tutup-senarai">
            <?php foreach ($tutupDekat as $p): ?>
              <?php $baki = bakiHari($p['tarikh_tutup']); ?>
              <li>
                <a href="edit.php?id=<?= e((string) $p['id']) ?>" class="tutup-nama">
                  <strong><?= e($p['syarikat']) ?></strong>
                  <?php if ($p['trek']): ?><span><?= e($p['trek']) ?></span><?php endif; ?>
                </a>
                <span class="cip num<?= $baki <= 7 ? ' amaran' : '' ?>" title="<?= e(tarikhPendek($p['tarikh_tutup'])) ?>"><?= e(hariLagi($p['tarikh_tutup'])) ?></span>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </section>
    </div>
  <?php endif; ?>
</main>
</body>
</html>
