<?php
require __DIR__ . '/auth.php';
require __DIR__ . '/permohonan.php';
$userId = wajib_login();

$ralat = [];
$data = permohonan_kosong();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    semak_csrf();

    $data = baca_borang_permohonan();
    $ralat = validasi_permohonan($data);

    if (!$ralat) {
        // Transaksi: permohonan dan rekod sejarah pertamanya disimpan bersama.
        $pdo->beginTransaction();
        try {
            // Tanda ? diisi secara berasingan oleh PDO, jadi input tidak boleh mengubah SQL.
            $stmt = $pdo->prepare(
                'INSERT INTO applications
                    (user_id, syarikat, jenis_syarikat, trek, kategori, link, tarikh_tutup, tarikh_apply, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $userId,
                $data['syarikat'],
                $data['jenis_syarikat'] ?: null,
                $data['trek'] ?: null,
                $data['kategori'] ?: null,
                $data['link'] ?: null,
                $data['tarikh_tutup'] ?: null,
                $data['tarikh_apply'] ?: null,
                $data['status'],
            ]);

            // Status awal: status_lama = NULL bermaksud "baru ditambah".
            $stmt = $pdo->prepare(
                'INSERT INTO status_history (application_id, status_lama, status_baru) VALUES (?, NULL, ?)'
            );
            $stmt->execute([$pdo->lastInsertId(), $data['status']]);

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        header('Location: index.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="ms">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Tambah permohonan · Intern Tracker</title>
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
    <h1>Tambah permohonan</h1>
    <p>Hanya nama syarikat yang wajib. Yang lain boleh diisi kemudian.</p>
  </header>

  <?php
    $butang = 'Simpan permohonan';
    require __DIR__ . '/borang_permohonan.php';
  ?>
</main>
</body>
</html>
