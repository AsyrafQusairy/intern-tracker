<?php
// Fungsi yang dikongsi oleh tambah.php dan edit.php, supaya peraturan
// borang permohonan ditulis di SATU tempat sahaja.

// Medan borang dan nilai asalnya (untuk borang tambah yang kosong).
function permohonan_kosong(): array
{
    return [
        'syarikat' => '', 'jenis_syarikat' => '', 'trek' => '', 'kategori' => '', 'link' => '',
        'tarikh_tutup' => '', 'tarikh_apply' => '', 'status' => 'Belum apply',
    ];
}

// Baca medan borang daripada $_POST. Bukan rentetan (contohnya array) = kosong.
function baca_borang_permohonan(): array
{
    $data = [];
    foreach (permohonan_kosong() as $medan => $_) {
        $nilai = $_POST[$medan] ?? '';
        $data[$medan] = is_string($nilai) ? trim($nilai) : '';
    }
    return $data;
}

// Tarikh kosong dibenarkan. Jika diisi, mesti tarikh sebenar dalam format YYYY-MM-DD.
// Perbandingan semula menolak tarikh seperti 2026-02-31 yang "dibetulkan" oleh PHP ke Mac.
function tarikh_sah(string $tarikh): bool
{
    if ($tarikh === '') {
        return true;
    }
    $d = DateTime::createFromFormat('Y-m-d', $tarikh);
    return $d !== false && $d->format('Y-m-d') === $tarikh;
}

// Pulangkan senarai mesej ralat. Senarai kosong = data sah.
function validasi_permohonan(array $data): array
{
    $ralat = [];
    if ($data['syarikat'] === '') {
        $ralat[] = 'Nama syarikat wajib diisi.';
    } elseif (mb_strlen($data['syarikat']) > 150) {
        $ralat[] = 'Nama syarikat terlalu panjang (maksimum 150 aksara).';
    }
    if (mb_strlen($data['trek']) > 100) {
        $ralat[] = 'Trek terlalu panjang (maksimum 100 aksara).';
    }
    if ($data['jenis_syarikat'] !== '' && !in_array($data['jenis_syarikat'], JENIS_SYARIKAT, true)) {
        $ralat[] = 'Jenis syarikat tidak sah.';
    }
    // Kategori boleh dibiarkan kosong; jika dipilih, mesti salah satu daripada KATEGORI.
    if ($data['kategori'] !== '' && !in_array($data['kategori'], KATEGORI, true)) {
        $ralat[] = 'Kategori tidak sah.';
    }
    if ($data['link'] !== '' && !preg_match('#^https?://#i', $data['link'])) {
        $ralat[] = 'Link mesti bermula dengan http:// atau https://';
    } elseif (mb_strlen($data['link']) > 500) {
        $ralat[] = 'Link terlalu panjang (maksimum 500 aksara).';
    }
    if (!tarikh_sah($data['tarikh_tutup']) || !tarikh_sah($data['tarikh_apply'])) {
        $ralat[] = 'Tarikh tidak sah.';
    }
    if (!in_array($data['status'], STATUS, true)) {
        $ralat[] = 'Status tidak sah.';
    }
    if ($data['status'] === 'Dah apply' && $data['tarikh_apply'] === '') {
        $ralat[] = 'Isi tarikh apply jika status "Dah apply".';
    }
    return $ralat;
}
