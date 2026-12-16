<?php
require __DIR__ . '/auth.php';
$userId = wajib_login();

// ---- Tapisan dari URL (GET), contoh: index.php?q=data&status=Interview ----
// is_string(): jika seseorang hantar ?q[]=x (array), abaikan sahaja.
$q = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 100) : '';
$tapisStatus = $_GET['status'] ?? '';
if (!in_array($tapisStatus, STATUS, true)) {
    $tapisStatus = '';          // nilai tidak sah = tiada tapisan status
}
// Kategori: salah satu daripada KATEGORI, atau "tiada" (permohonan yang belum dikategorikan).
$tapisKategori = $_GET['kategori'] ?? '';
if ($tapisKategori !== 'tiada' && !in_array($tapisKategori, KATEGORI, true)) {
    $tapisKategori = '';
}
$tapisJenis = $_GET['jenis'] ?? '';
if (!in_array($tapisJenis, JENIS_SYARIKAT, true)) {
    $tapisJenis = '';
}
$adaTapisan = $q !== '' || $tapisStatus !== '' || $tapisKategori !== '' || $tapisJenis !== '';

// ---- Bina query mengikut tapisan ----
// Follow-up = 7 hari selepas apply, hanya jika masih menunggu jawapan.
// PENTING: hanya cebisan SQL TETAP (yang kita tulis sendiri) ditambah ke $sql.
// Input pengguna SENTIASA dihantar melalui tanda ? dalam $param.
$sql = "SELECT *, IF(status = 'Dah apply', DATE_ADD(tarikh_apply, INTERVAL 7 DAY), NULL) AS follow_up
        FROM applications
        WHERE user_id = ?";
$param = [$userId];

if ($q !== '') {
    // Dalam LIKE, % dan _ ialah wildcard. addcslashes meletakkan \ di depannya
    // supaya carian "50%" mencari teks "50%", bukan "50 diikuti apa-apa".
    $corak = '%' . addcslashes($q, '%_\\') . '%';
    $sql .= ' AND (syarikat LIKE ? OR trek LIKE ?)';
    array_push($param, $corak, $corak);
}
if ($tapisStatus !== '') {
    $sql .= ' AND status = ?';
    $param[] = $tapisStatus;
}
if ($tapisKategori === 'tiada') {
    $sql .= ' AND kategori IS NULL';        // NULL tidak boleh dibanding dengan "= ?"
} elseif ($tapisKategori !== '') {
    $sql .= ' AND kategori = ?';
    $param[] = $tapisKategori;
}
if ($tapisJenis !== '') {
    $sql .= ' AND jenis_syarikat = ?';
    $param[] = $tapisJenis;
}
$sql .= ' ORDER BY id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($param);
$senarai = $stmt->fetchAll();

// Susun ikut kategori, mengikut urutan senarai KATEGORI (bukan abjad).
// Tiada kategori = paling bawah. usort dalam PHP 8 adalah "stabil": kad dalam kategori
// yang sama kekal dalam urutan asal dari SQL (terbaru dahulu).
$urutanKategori = array_flip(KATEGORI);           // ['Software Engineering' => 0, ...]
usort($senarai, fn($a, $b) =>
    ($urutanKategori[$a['kategori']] ?? count(KATEGORI)) <=> ($urutanKategori[$b['kategori']] ?? count(KATEGORI))
);
$hariIni = date('Y-m-d');

// ---- Ringkasan: sentiasa KESELURUHAN, tidak terjejas oleh carian/tapisan ----
// Agregat bersyarat: dalam MySQL, syarat seperti (status <> 'Belum apply') bernilai 1 atau 0,
// jadi SUM(syarat) = bilangan baris yang memenuhi syarat. Satu query, empat kiraan.
// "Perlu tindakan" = sama seperti cip kuning pada kad:
//   follow-up sudah tiba, ATAU belum apply dan tutup dalam 0–7 hari.
// Tarikh dihantar dari PHP (bukan CURDATE() MySQL) supaya zon waktu sama dengan kad.
$seminggu = date('Y-m-d', strtotime('+7 days'));
$stmt = $pdo->prepare(
    "SELECT COUNT(*)                              AS jumlah,
            SUM(status <> 'Belum apply')          AS dihantar,
            SUM(status IN ('Interview', 'Offer')) AS interview,
            SUM((status = 'Dah apply' AND DATE_ADD(tarikh_apply, INTERVAL 7 DAY) <= ?)
             OR (status = 'Belum apply' AND tarikh_tutup BETWEEN ? AND ?)) AS tindakan
     FROM applications
     WHERE user_id = ?"
);
$stmt->execute([$hariIni, $hariIni, $seminggu, $userId]);
// SUM() pulangkan NULL jika tiada baris; intval menukar NULL kepada 0.
$ringkasan = array_map('intval', $stmt->fetch());

// Kadar interview = (Interview + Offer) ÷ sudah dihantar. Elak bahagi dengan sifar.
$kadarInterview = $ringkasan['dihantar'] > 0
    ? round($ringkasan['interview'] / $ringkasan['dihantar'] * 100) . '%'
    : '—';

// Kumpul permohonan ikut status: satu lajur papan bagi setiap status.
// array_fill_keys memastikan setiap lajur wujud walaupun kosong.
// Jika status ditapis, hanya lajur itu dipaparkan.
$papan = array_fill_keys($tapisStatus !== '' ? [$tapisStatus] : STATUS, []);
foreach ($senarai as $p) {
    $papan[$p['status']][] = $p;
}

// Bilangan hari dari hari ini ke $tarikh (format Y-m-d). Negatif = sudah lepas.
function bakiHari(string $tarikh): int
{
    $beza = (new DateTimeImmutable('today'))->diff(new DateTimeImmutable($tarikh));
    return $beza->invert ? -$beza->days : $beza->days;
}

// "2026-12-09" -> "9 Dis 2026"
function tarikhPendek(string $tarikh): string
{
    $bulan = ['Jan', 'Feb', 'Mac', 'Apr', 'Mei', 'Jun', 'Jul', 'Ogo', 'Sep', 'Okt', 'Nov', 'Dis'];
    [$t, $b, $h] = explode('-', $tarikh);
    return (int) $h . ' ' . $bulan[(int) $b - 1] . ' ' . $t;
}
?>
<!DOCTYPE html>
<html lang="ms">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Papan permohonan · Intern Tracker</title>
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
    <h1>Papan permohonan</h1>
    <p>Setiap lajur ialah satu peringkat, dari belum apply sampai offer.</p>
  </header>

  <?php if (isset($_GET['dipadam'])): ?>
    <!-- role="status": pembaca skrin mengumumkan mesej ini -->
    <p class="alert-ok" role="status">Permohonan telah dipadam.</p>
  <?php endif; ?>

  <?php if ($ringkasan['jumlah'] > 0): ?>
    <!-- <dl> = senarai "istilah: nilai"; pembaca skrin membaca "Jumlah permohonan, 8" -->
    <dl class="ringkasan" aria-label="Ringkasan permohonan">
      <div class="stat">
        <dt>Jumlah permohonan</dt>
        <dd><span class="stat-nilai num"><?= e((string) $ringkasan['jumlah']) ?></span></dd>
      </div>
      <div class="stat">
        <dt>Sudah dihantar</dt>
        <dd><span class="stat-nilai num"><?= e((string) $ringkasan['dihantar']) ?></span></dd>
      </div>
      <div class="stat<?= $ringkasan['tindakan'] > 0 ? ' mendesak' : '' ?>">
        <dt>Perlu tindakan</dt>
        <dd>
          <span class="stat-nilai num"><?= e((string) $ringkasan['tindakan']) ?></span>
          <span class="stat-nota"><?= $ringkasan['tindakan'] > 0 ? 'Follow-up, atau tutup dalam 7 hari' : 'Tiada yang mendesak' ?></span>
        </dd>
      </div>
      <div class="stat">
        <dt>Kadar interview</dt>
        <dd>
          <span class="stat-nilai num"><?= e($kadarInterview) ?></span>
          <span class="stat-nota"><?= e((string) $ringkasan['interview']) ?> daripada <?= e((string) $ringkasan['dihantar']) ?> dihantar</span>
        </dd>
      </div>
    </dl>
  <?php endif; ?>

  <?php if ($senarai || $adaTapisan): ?>
    <!-- Carian guna GET: tidak mengubah data, dan URL boleh di-bookmark / dikongsi -->
    <form method="get" action="index.php" class="bar-tapis" role="search">
      <div class="cari-kotak">
        <?= ikon('cari') ?>
        <label class="sr-only" for="q">Cari syarikat atau trek</label>
        <input class="input" type="search" id="q" name="q" maxlength="100"
               placeholder="Cari syarikat atau trek" value="<?= e($q) ?>">
      </div>
      <label class="sr-only" for="tapis-status">Tapis status</label>
      <select class="input" id="tapis-status" name="status" data-auto-hantar>
        <option value="">Semua status</option>
        <?php foreach (STATUS as $s): ?>
          <option <?= $s === $tapisStatus ? 'selected' : '' ?>><?= e($s) ?></option>
        <?php endforeach; ?>
      </select>
      <label class="sr-only" for="tapis-kategori">Tapis kategori</label>
      <select class="input" id="tapis-kategori" name="kategori" data-auto-hantar>
        <option value="">Semua kategori</option>
        <?php foreach (KATEGORI as $k): ?>
          <option <?= $k === $tapisKategori ? 'selected' : '' ?>><?= e($k) ?></option>
        <?php endforeach; ?>
        <option value="tiada" <?= $tapisKategori === 'tiada' ? 'selected' : '' ?>>Tiada kategori</option>
      </select>
      <label class="sr-only" for="tapis-jenis">Tapis jenis syarikat</label>
      <select class="input" id="tapis-jenis" name="jenis" data-auto-hantar>
        <option value="">Semua jenis</option>
        <?php foreach (JENIS_SYARIKAT as $j): ?>
          <option <?= $j === $tapisJenis ? 'selected' : '' ?>><?= e($j) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn">Cari</button>
    </form>
  <?php endif; ?>

  <?php if ($adaTapisan && $senarai): ?>
    <p class="info-tapis" role="status">
      Menunjukkan <?= count($senarai) ?> permohonan<?= $q !== '' ? ' untuk "' . e($q) . '"' : '' ?><?= $tapisStatus !== '' ? ' berstatus ' . e($tapisStatus) : '' ?><?= $tapisKategori === 'tiada' ? ' tanpa kategori' : ($tapisKategori !== '' ? ' dalam kategori ' . e($tapisKategori) : '') ?><?= $tapisJenis !== '' ? ' di ' . e($tapisJenis) : '' ?>.
      <a href="index.php">Kosongkan</a>
    </p>
  <?php endif; ?>

  <?php if (!$senarai && !$adaTapisan): ?>
    <div class="card empty">
      <h2>Papan masih kosong</h2>
      <p>Tambah syarikat pertama yang awak minat untuk intern.</p>
      <a class="btn" href="tambah.php"><?= ikon('tambah', 'icon icon-sm') ?>Tambah permohonan</a>
    </div>
  <?php elseif (!$senarai): ?>
    <div class="card empty" role="status">
      <h2>Tiada hasil</h2>
      <p>
        Tiada permohonan sepadan<?= $q !== '' ? ' dengan "' . e($q) . '"' : '' ?><?= $tapisStatus !== '' ? ' berstatus ' . e($tapisStatus) : '' ?><?= $tapisKategori === 'tiada' ? ' tanpa kategori' : ($tapisKategori !== '' ? ' dalam kategori ' . e($tapisKategori) : '') ?><?= $tapisJenis !== '' ? ' di ' . e($tapisJenis) : '' ?>.
      </p>
      <a class="btn" href="index.php">Kosongkan carian</a>
    </div>
  <?php else: ?>
  <div class="papan<?= $tapisStatus !== '' ? ' satu-lajur' : '' ?>">
    <?php foreach ($papan as $status => $kad): ?>
      <?php
        // "Dah apply" -> "s-dah-apply": kelas yang memilih warna lajur dalam CSS.
        $kelasStatus = 's-' . strtolower(str_replace(' ', '-', $status));
      ?>
      <section class="lajur <?= e($kelasStatus) ?>" aria-labelledby="<?= e($kelasStatus) ?>">
        <header class="lajur-kepala">
          <h2 id="<?= e($kelasStatus) ?>"><span class="titik" aria-hidden="true"></span><?= e($status) ?></h2>
          <span class="kiraan" aria-label="<?= count($kad) ?> permohonan"><?= count($kad) ?></span>
        </header>

        <div class="lajur-isi">
          <?php if (!$kad): ?>
            <p class="lajur-kosong">Tiada</p>
          <?php endif; ?>

          <?php foreach ($kad as $p): ?>
            <article class="kad" id="kad-<?= e((string) $p['id']) ?>">
              <!-- Kategori (kiri) dan jenis syarikat (kanan) di baris sendiri, di atas nama syarikat -->
              <div class="kad-label">
                <?php if ($p['kategori']): ?>
                  <p class="kad-kategori"><?= e($p['kategori']) ?></p>
                <?php else: ?>
                  <p class="kad-kategori kosong">Tiada kategori</p>
                <?php endif; ?>
                <?php if ($p['jenis_syarikat']): ?>
                  <span class="kad-jenis" title="Jenis syarikat"><?= e($p['jenis_syarikat']) ?></span>
                <?php endif; ?>
              </div>
              <div class="kad-atas">
                <h3 class="kad-syarikat">
                  <?php if ($p['link']): ?>
                    <?php
                      // Perkataan terakhir + ikon dibungkus bersama (white-space: nowrap),
                      // supaya ikon tidak tertinggal seorang diri di baris baharu.
                      $ruang = mb_strrpos($p['syarikat'], ' ');
                      $awal  = $ruang === false ? '' : mb_substr($p['syarikat'], 0, $ruang + 1);
                      $akhir = $ruang === false ? $p['syarikat'] : mb_substr($p['syarikat'], $ruang + 1);
                    ?>
                    <a href="<?= e($p['link']) ?>" target="_blank" rel="noopener"><?= e($awal) ?><span class="nowrap"><?= e($akhir) ?><?= ikon('luar') ?></span></a>
                  <?php else: ?>
                    <?= e($p['syarikat']) ?>
                  <?php endif; ?>
                </h3>

                <div class="kad-tindakan">
                  <a class="btn-ikon edit" href="edit.php?id=<?= e((string) $p['id']) ?>" title="Edit" aria-label="Edit permohonan <?= e($p['syarikat']) ?>"><?= ikon('edit') ?></a>

                  <!-- Padam: borang POST berasingan (borang tidak boleh diletak dalam borang lain).
                       data-sahkan = mesej pengesahan yang dipaparkan oleh app.js sebelum dihantar. -->
                  <form method="post" action="padam.php" class="kad-padam"
                        data-sahkan="Padam permohonan <?= e($p['syarikat']) ?>? Sejarah statusnya juga akan dipadam. Tindakan ini tidak boleh dibatalkan.">
                    <?= medan_csrf() ?>
                    <input type="hidden" name="id" value="<?= e((string) $p['id']) ?>">
                    <button class="btn-ikon" title="Padam" aria-label="Padam permohonan <?= e($p['syarikat']) ?>"><?= ikon('padam') ?></button>
                  </form>
                </div>
              </div>
              <?php if ($p['trek']): ?>
                <p class="kad-trek"><?= e($p['trek']) ?></p>
              <?php endif; ?>

              <?php
                // Tarikh tutup hanya penting sebelum apply.
                $tunjukTutup = $status === 'Belum apply' && $p['tarikh_tutup'];
                $tunjukFollowUp = (bool) $p['follow_up'];
              ?>
              <?php if ($tunjukTutup || $tunjukFollowUp): ?>
                <div class="kad-meta">
                  <?php if ($tunjukTutup): ?>
                    <?php
                      $baki = bakiHari($p['tarikh_tutup']);
                      if ($baki < 0)      { $kelasCip = 'lewat';   $teks = 'Sudah tutup'; }
                      elseif ($baki === 0){ $kelasCip = 'amaran';  $teks = 'Tutup hari ini'; }
                      elseif ($baki <= 7) { $kelasCip = 'amaran';  $teks = "Tutup dalam $baki hari"; }
                      else                { $kelasCip = '';        $teks = "Tutup dalam $baki hari"; }
                    ?>
                    <span class="cip num <?= e($kelasCip) ?>" title="Tarikh tutup: <?= e(tarikhPendek($p['tarikh_tutup'])) ?>"><?= e($teks) ?></span>
                  <?php endif; ?>

                  <?php if ($tunjukFollowUp): ?>
                    <?php $perlu = $p['follow_up'] <= $hariIni; ?>
                    <span class="cip num <?= $perlu ? 'amaran' : '' ?>">
                      <?= $perlu ? 'Follow-up sekarang' : 'Follow-up ' . e(tarikhPendek($p['follow_up'])) ?>
                    </span>
                  <?php endif; ?>
                </div>
              <?php endif; ?>

              <!-- Tukar status. Dengan JS (app.js): dihantar terus bila dipilih. Tanpa JS: tekan Simpan. -->
              <form method="post" action="kemaskini_status.php" class="kad-status">
                <?= medan_csrf() ?>
                <input type="hidden" name="id" value="<?= e((string) $p['id']) ?>">
                <label class="kad-status-label" for="status-<?= e((string) $p['id']) ?>">Status</label>
                <select class="kad-pilih" id="status-<?= e((string) $p['id']) ?>" name="status" data-auto-hantar>
                  <?php foreach (STATUS as $s): ?>
                    <option <?= $s === $p['status'] ? 'selected' : '' ?>><?= e($s) ?></option>
                  <?php endforeach; ?>
                </select>
                <button class="kad-simpan">Simpan</button>
              </form>
            </article>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</main>
</body>
</html>
