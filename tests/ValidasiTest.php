<?php
use PHPUnit\Framework\TestCase;

// Ujian untuk validasi borang permohonan (permohonan.php).
// Fungsi ini digunakan oleh tambah.php dan edit.php, jadi ia barisan pertahanan
// utama terhadap input yang salah atau berniat jahat.
final class ValidasiTest extends TestCase
{
    // Data permohonan yang sah. Setiap ujian ubah SATU medan sahaja,
    // supaya jelas apa yang menyebabkan ralat.
    private function dataSah(): array
    {
        return array_merge(permohonan_kosong(), [
            'syarikat'       => 'Kopi Data Sdn Bhd',
            'jenis_syarikat' => 'PKS / SME',
            'trek'           => 'Data Analyst',
            'kategori'       => 'Data Analytics',
            'link'           => 'https://example.com/jawatan',
            'tarikh_tutup'   => '2026-12-20',
            'status'         => 'Belum apply',
        ]);
    }

    private function ralatUntuk(array $ubah): array
    {
        return validasi_permohonan(array_merge($this->dataSah(), $ubah));
    }

    public function testDataSahTiadaRalat(): void
    {
        $this->assertSame([], validasi_permohonan($this->dataSah()));
    }

    public function testBorangKosongHanyaSyarikatWajib(): void
    {
        // Borang tambah yang kosong: hanya nama syarikat yang wajib.
        $this->assertSame(['Nama syarikat wajib diisi.'], validasi_permohonan(permohonan_kosong()));
    }

    // ---- Syarikat dan trek ----

    public function testSyarikatKosongDitolak(): void
    {
        $this->assertContains('Nama syarikat wajib diisi.', $this->ralatUntuk(['syarikat' => '']));
    }

    public function testHadPanjangSyarikatIkutAksaraBukanBait(): void
    {
        // "é" ialah 2 bait dalam UTF-8 tetapi 1 aksara. Had 150 = had lajur VARCHAR(150).
        $this->assertSame([], $this->ralatUntuk(['syarikat' => str_repeat('é', 150)]));
        $this->assertContains(
            'Nama syarikat terlalu panjang (maksimum 150 aksara).',
            $this->ralatUntuk(['syarikat' => str_repeat('a', 151)])
        );
    }

    public function testTrekTerlaluPanjangDitolak(): void
    {
        $this->assertSame([], $this->ralatUntuk(['trek' => str_repeat('a', 100)]));
        $this->assertContains('Trek terlalu panjang (maksimum 100 aksara).', $this->ralatUntuk(['trek' => str_repeat('a', 101)]));
    }

    // ---- Link ----

    /** @dataProvider linkBerbahaya */
    public function testLinkBukanHttpDitolak(string $link): void
    {
        // Link dipaparkan sebagai <a href="...">. "javascript:" akan menjalankan kod bila diklik.
        $this->assertContains('Link mesti bermula dengan http:// atau https://', $this->ralatUntuk(['link' => $link]));
    }

    public static function linkBerbahaya(): array
    {
        return [
            'javascript'        => ['javascript:alert(1)'],
            'javascript besar'  => ['JavaScript:alert(1)'],
            'data URL'          => ['data:text/html,<script>alert(1)</script>'],
            'tanpa skema'       => ['example.com/jawatan'],
            'ftp'               => ['ftp://example.com'],
            'ruang di depan'    => [' javascript:alert(1)'],
        ];
    }

    public function testLinkHttpDanHttpsDiterima(): void
    {
        $this->assertSame([], $this->ralatUntuk(['link' => 'http://example.com']));
        $this->assertSame([], $this->ralatUntuk(['link' => 'HTTPS://EXAMPLE.COM']));
        $this->assertSame([], $this->ralatUntuk(['link' => '']));
    }

    public function testLinkTerlaluPanjangDitolak(): void
    {
        $link = 'https://example.com/' . str_repeat('a', 481); // 501 aksara
        $this->assertContains('Link terlalu panjang (maksimum 500 aksara).', $this->ralatUntuk(['link' => $link]));
    }

    // ---- Tarikh ----

    /** @dataProvider tarikh */
    public function testTarikhSah(string $tarikh, bool $jangka): void
    {
        $this->assertSame($jangka, tarikh_sah($tarikh));
    }

    public static function tarikh(): array
    {
        return [
            'kosong dibenarkan'           => ['', true],
            'tarikh biasa'                => ['2026-12-16', true],
            '29 Feb tahun lompat'         => ['2028-02-29', true],
            '29 Feb bukan tahun lompat'   => ['2026-02-29', false],
            '31 Feb'                      => ['2026-02-31', false],
            'bulan 13'                    => ['2026-13-01', false],
            'format Malaysia d/m/Y'       => ['16/12/2026', false],
            'tanpa sifar di depan'        => ['2026-1-5', false],
            'teks'                        => ['semalam', false],
            'tarikh + masa'               => ['2026-12-16 10:00', false],
        ];
    }

    public function testTarikhTidakSahDalamBorangDitolak(): void
    {
        $this->assertContains('Tarikh tidak sah.', $this->ralatUntuk(['tarikh_tutup' => '2026-02-31']));
        $this->assertContains('Tarikh tidak sah.', $this->ralatUntuk(['tarikh_apply' => '31/12/2026']));
    }

    // ---- Status ----

    public function testStatusPalsuDitolak(): void
    {
        $this->assertContains('Status tidak sah.', $this->ralatUntuk(['status' => 'Diterima']));
    }

    public function testStatusPerbandinganKetat(): void
    {
        // in_array(..., true): "interview" (huruf kecil) tidak sama dengan "Interview".
        $this->assertContains('Status tidak sah.', $this->ralatUntuk(['status' => 'interview']));
    }

    public function testDahApplyPerluTarikhApply(): void
    {
        $this->assertContains(
            'Isi tarikh apply jika status "Dah apply".',
            $this->ralatUntuk(['status' => 'Dah apply', 'tarikh_apply' => ''])
        );
        $this->assertSame([], $this->ralatUntuk(['status' => 'Dah apply', 'tarikh_apply' => '2026-12-01']));
    }

    // ---- Kategori dan jenis syarikat ----

    public function testSemuaKategoriSahDiterima(): void
    {
        foreach (KATEGORI as $k) {
            $this->assertSame([], $this->ralatUntuk(['kategori' => $k]), "Kategori: $k");
        }
        $this->assertSame([], $this->ralatUntuk(['kategori' => '']));
    }

    public function testKategoriPalsuDitolak(): void
    {
        $this->assertContains('Kategori tidak sah.', $this->ralatUntuk(['kategori' => 'Hacker']));
        $this->assertContains('Kategori tidak sah.', $this->ralatUntuk(['kategori' => '<script>x</script>']));
        $this->assertContains('Kategori tidak sah.', $this->ralatUntuk(['kategori' => 'data analytics']));
    }

    public function testSemuaJenisSyarikatSahDiterima(): void
    {
        foreach (JENIS_SYARIKAT as $j) {
            $this->assertSame([], $this->ralatUntuk(['jenis_syarikat' => $j]), "Jenis: $j");
        }
        $this->assertSame([], $this->ralatUntuk(['jenis_syarikat' => '']));
    }

    public function testJenisSyarikatPalsuDitolak(): void
    {
        $this->assertContains('Jenis syarikat tidak sah.', $this->ralatUntuk(['jenis_syarikat' => 'Mafia']));
    }

    public function testBanyakRalatDikumpulSekaligus(): void
    {
        // Pengguna nampak SEMUA kesilapan sekali, bukan satu demi satu.
        $ralat = $this->ralatUntuk(['syarikat' => '', 'link' => 'javascript:x', 'status' => 'X']);
        $this->assertCount(3, $ralat);
    }

    // ---- Membaca $_POST ----

    public function testBacaBorangTrimDanAbaikanArray(): void
    {
        $_POST = [
            'syarikat' => '  Grab  ',
            'trek'     => ['bukan', 'teks'],   // ?trek[]=... : mesti jadi kosong, bukan ralat PHP
            'status'   => 'Offer',
            'lain'     => 'medan tambahan diabaikan',
        ];
        $data = baca_borang_permohonan();
        $_POST = [];

        $this->assertSame('Grab', $data['syarikat']);
        $this->assertSame('', $data['trek']);
        $this->assertSame('Offer', $data['status']);
        $this->assertSame('', $data['link']);                     // tiada dalam $_POST = kosong
        $this->assertArrayNotHasKey('lain', $data);
        $this->assertSame(array_keys(permohonan_kosong()), array_keys($data));
    }
}
