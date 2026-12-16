<?php
// Tukar status satu permohonan dan rekod perubahan itu dalam status_history.
// Fail ini tidak memaparkan apa-apa: ia menerima borang dari kad di index.php,
// kemudian redirect semula ke papan (corak Post/Redirect/Get).
require __DIR__ . '/auth.php';

// 1. Hanya POST. Perubahan data tidak boleh dibuat melalui pautan biasa (GET).
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Kaedah tidak dibenarkan.');
}

// Mesti login, dan borang mesti datang dari laman kita sendiri (token CSRF).
$userId = wajib_login();
semak_csrf();

// 2. Semak input. id mesti nombor bulat positif; status mesti salah satu daripada STATUS.
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$statusBaru = $_POST['status'] ?? '';

if (!$id || !in_array($statusBaru, STATUS, true)) {
    http_response_code(400);
    exit('Permintaan tidak sah.');
}

// 3. Transaksi: UPDATE dan INSERT berjaya bersama, atau kedua-duanya dibatalkan.
$pdo->beginTransaction();
try {
    // "AND user_id = ?" menghalang pengguna menukar permohonan orang lain
    // hanya dengan mengubah nilai id dalam borang (IDOR).
    // FOR UPDATE mengunci baris ini sehingga commit, supaya dua permintaan serentak tidak bercanggah.
    $stmt = $pdo->prepare('SELECT status FROM applications WHERE id = ? AND user_id = ? FOR UPDATE');
    $stmt->execute([$id, $userId]);
    $statusLama = $stmt->fetchColumn();

    if ($statusLama === false) {
        $pdo->rollBack();
        http_response_code(404);
        exit('Permohonan tidak dijumpai.');
    }

    if ($statusLama !== $statusBaru) {
        // Follow-up dikira daripada tarikh apply. Jika jadi "Dah apply" dan tarikh apply
        // masih kosong, isi dengan hari ini. COALESCE mengekalkan tarikh yang sudah ada.
        $tarikhApply = $statusBaru === 'Dah apply' ? date('Y-m-d') : null;

        $stmt = $pdo->prepare(
            'UPDATE applications
             SET status = ?, tarikh_apply = COALESCE(tarikh_apply, ?)
             WHERE id = ? AND user_id = ?'
        );
        $stmt->execute([$statusBaru, $tarikhApply, $id, $userId]);

        $stmt = $pdo->prepare(
            'INSERT INTO status_history (application_id, status_lama, status_baru) VALUES (?, ?, ?)'
        );
        $stmt->execute([$id, $statusLama, $statusBaru]);
    }

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $e;
}

// 4. Kembali ke papan, terus ke kad yang baru diubah.
header('Location: index.php#kad-' . $id);
exit;
