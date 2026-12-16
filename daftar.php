<?php
require __DIR__ . '/auth.php';

// Sudah login? Terus ke papan.
if (!empty($_SESSION['user_id'])) {
    header('Location: index.php', true, 303);
    exit;
}

$email = '';
$ralat = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    semak_csrf();

    // Email disimpan dalam huruf kecil supaya "Ali@Mail.com" dan "ali@mail.com" dianggap sama.
    $email = is_string($_POST['email'] ?? null) ? mb_strtolower(trim($_POST['email'])) : '';
    $kataLaluan = is_string($_POST['kata_laluan'] ?? null) ? $_POST['kata_laluan'] : '';
    $ulang = is_string($_POST['ulang'] ?? null) ? $_POST['ulang'] : '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
        $ralat[] = 'Masukkan alamat email yang sah.';
    }
    if (mb_strlen($kataLaluan) < 8) {
        $ralat[] = 'Kata laluan mesti sekurang-kurangnya 8 aksara.';
    } elseif (strlen($kataLaluan) > 72) {
        // bcrypt (algoritma lalai password_hash) hanya membaca 72 bait pertama.
        // Lebih baik tolak daripada diam-diam mengabaikan hujung kata laluan.
        $ralat[] = 'Kata laluan terlalu panjang (maksimum 72 aksara).';
    }
    if ($kataLaluan !== $ulang) {
        $ralat[] = 'Kedua-dua kata laluan tidak sama.';
    }

    if (!$ralat) {
        // password_hash: garam (salt) rawak dijana sendiri dan disimpan dalam hash itu.
        // Kata laluan asal TIDAK pernah disimpan.
        $hash = password_hash($kataLaluan, PASSWORD_DEFAULT);
        try {
            $stmt = $pdo->prepare('INSERT INTO users (email, password_hash) VALUES (?, ?)');
            $stmt->execute([$email, $hash]);
        } catch (PDOException $e) {
            // 1062 = kod MySQL untuk "nilai UNIQUE sudah wujud" (email UNIQUE dalam database.sql).
            // Semak dengan UNIQUE, bukan SELECT dahulu: dua pendaftaran serentak tetap selamat.
            if (($e->errorInfo[1] ?? null) !== 1062) {
                throw $e;
            }
            $ralat[] = 'Email ini sudah didaftarkan. Cuba log masuk.';
        }

        if (!$ralat) {
            log_masuk((int) $pdo->lastInsertId(), $email);
            header('Location: index.php', true, 303);
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ms">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Daftar · Intern Tracker</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,700;12..96,800&display=swap">
  <link rel="stylesheet" href="style.css">
  <script src="app.js"></script>
</head>
<body>
<?php require __DIR__ . '/nav.php'; ?>
<main class="main">
  <div class="auth">
    <header class="page-head">
      <h1>Daftar akaun</h1>
      <p>Setiap akaun hanya nampak permohonannya sendiri.</p>
    </header>

    <form method="post" class="card pad stack">
      <?= medan_csrf() ?>
      <?php foreach ($ralat as $r): ?>
        <p class="alert-error" role="alert"><?= e($r) ?></p>
      <?php endforeach; ?>

      <label class="label">Email
        <input class="input" type="email" name="email" maxlength="255" required autocomplete="email" value="<?= e($email) ?>">
      </label>
      <label class="label">Kata laluan
        <span class="petunjuk">Sekurang-kurangnya 8 aksara.</span>
        <input class="input" type="password" name="kata_laluan" minlength="8" maxlength="72" required autocomplete="new-password">
      </label>
      <label class="label">Ulang kata laluan
        <input class="input" type="password" name="ulang" minlength="8" maxlength="72" required autocomplete="new-password">
      </label>
      <button class="btn">Daftar dan log masuk</button>
    </form>

    <p class="auth-tukar">Sudah ada akaun? <a href="login.php">Log masuk</a></p>
  </div>
</main>
</body>
</html>
