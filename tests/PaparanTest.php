<?php
use PHPUnit\Framework\TestCase;

// Ujian untuk fungsi paparan (asas.php, permohonan.php) dan untuk memastikan
// senarai dalam PHP kekal selari dengan database.sql dan style.css.
final class PaparanTest extends TestCase
{
    // ---- e(): perlindungan XSS ----

    public function testETukarHtmlKepadaTeks(): void
    {
        $this->assertSame(
            '&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;',
            e('<script>alert("x")</script>')
        );
    }

    public function testETukarPetikTunggal(): void
    {
        // ENT_QUOTES: penting untuk atribut seperti value='...'
        $this->assertSame('Tom&#039;s &amp; Co', e("Tom's & Co"));
    }

    public function testENullJadiKosong(): void
    {
        $this->assertSame('', e(null));
    }

    // ---- Tarikh dan masa ----

    public function testTarikhPendek(): void
    {
        $this->assertSame('9 Dis 2026', tarikhPendek('2026-12-09'));
        $this->assertSame('1 Jan 2027', tarikhPendek('2027-01-01'));
        $this->assertSame('2 Dis 2026', tarikhPendek('2026-12-02 15:15:00')); // DATETIME juga diterima
    }

    /** @dataProvider masa */
    public function testMasaPendekPagiPetangMalam(string $masa, string $jangka): void
    {
        $this->assertSame($jangka, masaPendek($masa));
    }

    public static function masa(): array
    {
        return [
            'tengah malam'       => ['2026-12-02 00:05:00', '2 Dis 2026, 12:05 pg'],
            'pagi'               => ['2026-12-02 08:00:00', '2 Dis 2026, 8:00 pg'],
            'sebelum tengah hari'=> ['2026-12-02 11:59:00', '2 Dis 2026, 11:59 pg'],
            'tengah hari'        => ['2026-12-02 12:00:00', '2 Dis 2026, 12:00 ptg'],
            'petang'             => ['2026-12-02 15:15:00', '2 Dis 2026, 3:15 ptg'],
            'hujung petang'      => ['2026-12-02 18:59:00', '2 Dis 2026, 6:59 ptg'],
            'malam'              => ['2026-12-02 19:00:00', '2 Dis 2026, 7:00 mlm'],
            'lewat malam'        => ['2026-12-02 23:59:00', '2 Dis 2026, 11:59 mlm'],
        ];
    }

    // ---- Kelas warna status ----

    public function testKelasStatus(): void
    {
        $this->assertSame('s-belum-apply', kelasStatus('Belum apply'));
        $this->assertSame('s-interview', kelasStatus('Interview'));
    }

    public function testSetiapStatusAdaWarnaDalamCss(): void
    {
        // Jika status baharu ditambah tetapi warnanya dilupakan, lajur papan akan tiada warna.
        $css = file_get_contents(__DIR__ . '/../style.css');
        foreach (STATUS as $s) {
            // \s* : CSS boleh dijajarkan dengan beberapa ruang, contohnya ".s-offer       {"
            $corak = '/^\.' . preg_quote(kelasStatus($s), '/') . '\s*\{/m';
            $this->assertSame(1, preg_match($corak, $css), "Tiada warna dalam style.css untuk status: $s");
        }
    }

    // ---- Senarai PHP mesti selari dengan database ----

    public function testStatusSamaDenganEnumDalamDatabase(): void
    {
        // STATUS ditulis dua kali: dalam db (ENUM) dan dalam PHP. Ujian ini memastikan
        // kedua-duanya tidak tersasar. Jika gagal, kemas kini salah satu supaya sama.
        $sql = file_get_contents(__DIR__ . '/../database.sql');
        $this->assertSame(1, preg_match("/status\s+ENUM\(([^)]*)\)/i", $sql, $m), 'ENUM status tidak dijumpai');
        preg_match_all("/'([^']*)'/", $m[1], $nilai);
        $this->assertSame(STATUS, $nilai[1]);
    }

    public function testKategoriMuatDalamLajurDatabase(): void
    {
        foreach (KATEGORI as $k) {
            $this->assertLessThanOrEqual(40, mb_strlen($k), "Kategori terlalu panjang untuk VARCHAR(40): $k");
        }
        $this->assertSame(KATEGORI, array_values(array_unique(KATEGORI)), 'Kategori berulang');
    }

    public function testJenisSyarikatMuatDalamLajurDatabase(): void
    {
        foreach (JENIS_SYARIKAT as $j) {
            $this->assertLessThanOrEqual(30, mb_strlen($j), "Jenis terlalu panjang untuk VARCHAR(30): $j");
        }
        $this->assertSame(JENIS_SYARIKAT, array_values(array_unique(JENIS_SYARIKAT)), 'Jenis berulang');
    }
}
