<?php
require __DIR__ . '/auth.php';
require __DIR__ . '/had_login.php';

// Sudah login? Terus ke papan.
if (!empty($_SESSION['user_id'])) {
    header('Location: index.php', true, 303);
    exit;
}

// Hash palsu (kata laluan rawak yang tiada siapa tahu). Digunakan bila email tidak wujud,
// supaya password_verify() tetap berjalan dan masa jawapan sama. Tanpa ini, penyerang boleh
// meneka email mana yang berdaftar kerana jawapan untuk email tidak wujud lebih pantas.
const HASH_PALSU = '$2y$10$HQI2WmqqAi62uSW/cd60g.HenMawxZpVGv3uqlOaTeHO9nXdypB82';

$email = '';
$ralat = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    semak_csrf();

    // Dipotong ke 255 aksara (saiz lajur), supaya email yang disemak sama dengan email yang direkod.
    $email = is_string($_POST['email'] ?? null) ? mb_substr(mb_strtolower(trim($_POST['email'])), 0, 255) : '';
    $kataLaluan = is_string($_POST['kata_laluan'] ?? null) ? $_POST['kata_laluan'] : '';
    $ip = ip_pelawat();

    // Semak sekatan DAHULU. Semasa disekat, kata laluan tidak disemak langsung (yang betul pun
    // ditolak), jadi penyerang tidak dapat terus meneka. Email tidak wujud disekat dengan cara sama.
    $baki = baki_sekatan($pdo, $email, $ip);
    if ($baki > 0) {
        http_response_code(429);                    // 429 Too Many Requests
        header('Retry-After: ' . $baki);            // bilangan saat sebelum boleh cuba lagi
        $ralat = 'Terlalu banyak cubaan log masuk. Cuba lagi dalam ' . (int) ceil($baki / 60) . ' minit.';
    } else {
        $stmt = $pdo->prepare('SELECT id, email, password_hash FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        $hash = $user ? $user['password_hash'] : HASH_PALSU;
        $betul = password_verify($kataLaluan, $hash);

        if ($user && $betul) {
            // Jika PHP kemudian menukar algoritma lalai (atau kosnya), kemas kini hash secara senyap.
            if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
                $stmt = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
                $stmt->execute([password_hash($kataLaluan, PASSWORD_DEFAULT), $user['id']]);
            }
            kosongkan_cubaan($pdo, $email);
            log_masuk((int) $user['id'], $user['email']);
            header('Location: index.php', true, 303);
            exit;
        }

        rekod_gagal($pdo, $email, $ip);
        // Mesej sama untuk email salah DAN kata laluan salah: tidak bocorkan email mana yang wujud.
        $ralat = 'Email atau kata laluan salah.';
    }
}
?>
<!DOCTYPE html>
<html lang="ms">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Log masuk · Intern Tracker</title>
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
      <h1>Log masuk</h1>
      <p>Buka papan permohonan intern awak.</p>
    </header>

    <?php if (isset($_GET['keluar'])): ?>
      <p class="alert-ok" role="status">Awak telah log keluar.</p>
    <?php endif; ?>

    <form method="post" class="card pad stack">
      <?= medan_csrf() ?>
      <?php if ($ralat): ?>
        <p class="alert-error" role="alert"><?= e($ralat) ?></p>
      <?php endif; ?>

      <label class="label">Email
        <input class="input" type="email" name="email" maxlength="255" required autocomplete="email" value="<?= e($email) ?>">
      </label>
      <label class="label">Kata laluan
        <input class="input" type="password" name="kata_laluan" required autocomplete="current-password">
      </label>
      <button class="btn">Log masuk</button>
    </form>

    <p class="auth-tukar">Belum ada akaun? <a href="daftar.php">Daftar</a></p>
  </div>
</main>
</body>
</html>
