<?php
// Borang permohonan yang dikongsi oleh tambah.php dan edit.php.
// Pemboleh ubah yang mesti ada sebelum fail ini di-require:
//   $data   : nilai medan (lihat permohonan_kosong())
//   $ralat  : senarai mesej ralat
//   $butang : teks butang simpan

// Fail ini bukan halaman. Jika dibuka terus melalui URL, jawab 404 dan berhenti.
if (!isset($data, $ralat, $butang)) {
    http_response_code(404);
    exit;
}
?>
<form method="post" class="card pad narrow stack">
  <?= medan_csrf() ?>
  <?php foreach ($ralat as $r): ?>
    <p class="alert-error" role="alert"><?= e($r) ?></p>
  <?php endforeach; ?>

  <label class="label">Syarikat
    <input class="input" name="syarikat" maxlength="150" required value="<?= e($data['syarikat']) ?>">
  </label>
  <label class="label">Jenis syarikat
    <select class="input" name="jenis_syarikat">
      <option value="">Tiada maklumat</option>
      <?php foreach (JENIS_SYARIKAT as $j): ?>
        <option <?= $j === $data['jenis_syarikat'] ? 'selected' : '' ?>><?= e($j) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label class="label">Trek
    <input class="input" name="trek" maxlength="100" value="<?= e($data['trek']) ?>">
  </label>
  <label class="label">Kategori
    <select class="input" name="kategori">
      <option value="">Tiada kategori</option>
      <?php foreach (KATEGORI as $k): ?>
        <option <?= $k === $data['kategori'] ? 'selected' : '' ?>><?= e($k) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label class="label">Link iklan
    <input class="input" type="url" name="link" maxlength="500" value="<?= e($data['link']) ?>">
  </label>
  <label class="label">Tarikh tutup
    <input class="input" type="date" name="tarikh_tutup" value="<?= e($data['tarikh_tutup']) ?>">
  </label>
  <label class="label">Tarikh apply
    <input class="input" type="date" name="tarikh_apply" value="<?= e($data['tarikh_apply']) ?>">
  </label>
  <label class="label">Status
    <select class="input" name="status">
      <?php foreach (STATUS as $s): ?>
        <option <?= $s === $data['status'] ? 'selected' : '' ?>><?= e($s) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <div class="row">
    <button class="btn"><?= e($butang) ?></button>
    <a class="btn-plain" href="index.php">Batal</a>
  </div>
</form>
