<?php
// Edit satu permohonan. GET = papar borang berisi data; POST = simpan perubahan.
require __DIR__ . '/auth.php';
require __DIR__ . '/permohonan.php';
$userId = wajib_login();

// 1. id dari URL (edit.php?id=5) mesti nombor bulat positif.
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) {
    http_response_code(400);
    exit('Permintaan tidak sah.');
}

// 2. Ambil permohonan. "AND user_id = ?" = hanya pemiliknya boleh membuka (IDOR).
$stmt = $pdo->prepare(
    'SELECT syarikat, jenis_syarikat, trek, kategori, link, tarikh_tutup, tarikh_apply, status
     FROM applications WHERE id = ? AND user_id = ?'
);
$stmt->execute([$id, $userId]);
$asal = $stmt->fetch();

if ($asal === false) {
    http_response_code(404);
    exit('Permohonan tidak dijumpai.');
}

// Medan NULL dalam database dipaparkan sebagai kosong dalam borang.
$data = array_map(fn($nilai) => $nilai ?? '', $asal);
$ralat = [];

// 3. Simpan.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    semak_csrf();

    $data = baca_borang_permohonan();
    $ralat = validasi_permohonan($data);

    if (!$ralat) {
        // Transaksi: kemas kini permohonan dan (jika status bertukar) sejarahnya, bersama.
        $pdo->beginTransaction();
        try {
            // Baca semula status DALAM transaksi dan kunci baris (FOR UPDATE), supaya
            // status_lama yang direkod ialah nilai sebenar pada saat ini, bukan nilai
            // semasa borang dibuka (mungkin sudah ditukar di tab lain).
            $stmt = $pdo->prepare('SELECT status FROM applications WHERE id = ? AND user_id = ? FOR UPDATE');
            $stmt->execute([$id, $userId]);
            $statusLama = $stmt->fetchColumn();

            if ($statusLama === false) {   // dipadam di tab lain semasa borang dibuka
                $pdo->rollBack();
                http_response_code(404);
                exit('Permohonan tidak dijumpai.');
            }

            $stmt = $pdo->prepare(
                'UPDATE applications
                 SET syarikat = ?, jenis_syarikat = ?, trek = ?, kategori = ?, link = ?, tarikh_tutup = ?, tarikh_apply = ?, status = ?
                 WHERE id = ? AND user_id = ?'
            );
            $stmt->execute([
                $data['syarikat'],
                $data['jenis_syarikat'] ?: null,
                $data['trek'] ?: null,
                $data['kategori'] ?: null,
                $data['link'] ?: null,
                $data['tarikh_tutup'] ?: null,
                $data['tarikh_apply'] ?: null,
                $data['status'],
                $id,
                $userId,
            ]);

            if ($statusLama !== $data['status']) {
                $stmt = $pdo->prepare(
                    'INSERT INTO status_history (application_id, status_lama, status_baru) VALUES (?, ?, ?)'
                );
                $stmt->execute([$id, $statusLama, $data['status']]);
            }

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        // Kembali ke papan, terus ke kad yang baru diedit.
        header('Location: index.php#kad-' . $id, true, 303);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="ms">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Edit <?= e($asal['syarikat']) ?> · Intern Tracker</title>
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
    <a class="balik" href="index.php#kad-<?= e((string) $id) ?>"><?= ikon('kembali', 'icon icon-sm') ?>Kembali ke papan</a>
    <h1>Edit permohonan</h1>
    <p><?= e($asal['syarikat']) ?></p>
  </header>

  <?php
    $butang = 'Simpan perubahan';
    require __DIR__ . '/borang_permohonan.php';
  ?>
</main>
</body>
</html>
