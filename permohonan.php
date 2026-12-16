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

// ---- Paparan tarikh (dikongsi oleh index.php dan edit.php) ----

const BULAN_PENDEK = ['Jan', 'Feb', 'Mac', 'Apr', 'Mei', 'Jun', 'Jul', 'Ogo', 'Sep', 'Okt', 'Nov', 'Dis'];

// "2026-12-09" -> "9 Dis 2026"
function tarikhPendek(string $tarikh): string
{
    [$t, $b, $h] = explode('-', substr($tarikh, 0, 10));
    return (int) $h . ' ' . BULAN_PENDEK[(int) $b - 1] . ' ' . $t;
}

// Bilangan hari dari hari ini ke $tarikh (format Y-m-d). Negatif = sudah lepas.
function bakiHari(string $tarikh): int
{
    $beza = (new DateTimeImmutable('today'))->diff(new DateTimeImmutable($tarikh));
    return $beza->invert ? -$beza->days : $beza->days;
}

// "2026-12-02 15:15:00" -> "2 Dis 2026, 3:15 ptg"
// pg = pagi (sebelum 12 tengah hari), ptg = petang (12 tengah hari hingga 7 malam), mlm = malam.
function masaPendek(string $masa): string
{
    $d = new DateTimeImmutable($masa);
    $jam = (int) $d->format('G');
    $bahagian = $jam < 12 ? 'pg' : ($jam < 19 ? 'ptg' : 'mlm');
    return tarikhPendek($d->format('Y-m-d')) . ', ' . $d->format('g:i') . ' ' . $bahagian;
}

// "Belum apply" -> "s-belum-apply": kelas CSS yang memberi warna status (lihat style.css).
function kelasStatus(string $status): string
{
    return 's-' . strtolower(str_replace(' ', '-', $status));
}
