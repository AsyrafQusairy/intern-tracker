<?php
// Ujian integrasi: halaman dashboard (dashboard.php).
final class DashboardTest extends IntegrasiTestCase
{
    private function tukarStatus(Pelayar $p, int $id, string $status): void
    {
        $j = $p->post('kemaskini_status.php', ['csrf' => $p->token(), 'id' => $id, 'status' => $status]);
        $this->assertSame(302, $j['kod'], "Tukar status ke $status gagal");
    }

    // Nilai kad ringkasan, contohnya stat($badan, 'Pernah interview') -> 1
    private function stat(string $badan, string $label): int
    {
        $ada = preg_match('#<dt>' . preg_quote($label, '#') . '</dt><dd><span class="stat-nilai">(\d+)</span>#', $badan, $m);
        $this->assertSame(1, $ada, "Kad '$label' tiada");
        return (int) $m[1];
    }

    public function testTanpaLoginDihantarKeLogin(): void
    {
        $j = $this->pelayar()->get('dashboard.php');
        $this->assertSame(303, $j['kod']);
        $this->assertSame('login.php', $j['lokasi']);
    }

    public function testTiadaPermohonanTunjukMesejKosong(): void
    {
        $j = $this->penggunaBaharu('ali@contoh.com')->get('dashboard.php');
        $this->assertSame(200, $j['kod']);
        $this->assertStringContainsString('Belum ada permohonan.', $j['badan']);
        $this->assertStringNotContainsString('Perjalanan permohonan', $j['badan']);
    }

    public function testKiraanIkutPeringkatGunaSejarahStatus(): void
    {
        $p = $this->penggunaBaharu('ali@contoh.com');
        $hariIni = date('Y-m-d');
        $this->tambahPermohonan($p, ['syarikat' => 'Satu', 'status' => 'Dah apply', 'tarikh_apply' => $hariIni, 'kategori' => 'Data Analytics', 'jenis_syarikat' => 'GLC']);
        $dua = $this->tambahPermohonan($p, ['syarikat' => 'Dua', 'status' => 'Dah apply', 'tarikh_apply' => $hariIni, 'kategori' => 'Data Analytics', 'jenis_syarikat' => 'MNC']);
        $this->tambahPermohonan($p, ['syarikat' => 'Tiga', 'kategori' => 'Cybersecurity']);

        // Dua: Interview kemudian Reject. Status semasa Reject, tetapi pernah sampai Interview.
        $this->tukarStatus($p, $dua, 'Interview');
        $this->tukarStatus($p, $dua, 'Reject');

        $b = $p->get('dashboard.php')['badan'];
        $this->assertSame(3, $this->stat($b, 'Jumlah permohonan'));
        $this->assertSame(2, $this->stat($b, 'Sudah dihantar'));
        $this->assertSame(1, $this->stat($b, 'Pernah interview'), 'Reject selepas Interview tetap dikira');
        $this->assertSame(0, $this->stat($b, 'Dapat offer'));

        $this->assertStringContainsString('Interview: 1 (50% daripada yang dihantar)', $b);
        $this->assertStringContainsString('Data Analytics: 2 permohonan, 1 sampai interview', $b);
        $this->assertStringContainsString('Cybersecurity: 1 permohonan, 0 sampai interview', $b);
        $this->assertStringContainsString('Tiada maklumat: 1 permohonan', $b);    // Tiga tiada jenis syarikat
        $this->assertStringContainsString('Jumlah: 2.', $b);                      // 2 dihantar minggu ini
    }

    public function testTarikhTutupTerdekatHanyaBelumApplyDanBelumTutup(): void
    {
        $p = $this->penggunaBaharu('ali@contoh.com');
        $tarikh = fn(int $hari) => date('Y-m-d', strtotime("$hari days"));
        $this->tambahPermohonan($p, ['syarikat' => 'Jauh', 'tarikh_tutup' => $tarikh(20)]);
        $this->tambahPermohonan($p, ['syarikat' => 'Dekat', 'tarikh_tutup' => $tarikh(3)]);
        $this->tambahPermohonan($p, ['syarikat' => 'Sudah Tutup', 'tarikh_tutup' => $tarikh(-2)]);
        $this->tambahPermohonan($p, ['syarikat' => 'Sudah Hantar', 'status' => 'Dah apply', 'tarikh_apply' => $tarikh(0), 'tarikh_tutup' => $tarikh(1)]);

        $b = $p->get('dashboard.php')['badan'];
        $this->assertSame(1, preg_match('#<ul class="tutup-senarai">(.*?)</ul>#s', $b, $m));
        $this->assertStringContainsString('3 hari lagi', $m[1]);
        $this->assertLessThan(strpos($m[1], 'Jauh'), strpos($m[1], 'Dekat'), 'paling dekat di atas');
        $this->assertStringNotContainsString('Sudah Tutup', $m[1]);
        $this->assertStringNotContainsString('Sudah Hantar', $m[1]);
    }

    public function testHanyaDataSendiri(): void
    {
        $a = $this->penggunaBaharu('ali@contoh.com');
        $this->tambahPermohonan($a, ['syarikat' => 'Rahsia Ali Sdn Bhd', 'tarikh_tutup' => date('Y-m-d', strtotime('+2 days'))]);
        $this->tambahPermohonan($a, ['syarikat' => 'Kedua Ali', 'status' => 'Dah apply', 'tarikh_apply' => date('Y-m-d')]);

        $b = $this->penggunaBaharu('siti@contoh.com');
        $this->assertStringContainsString('Belum ada permohonan.', $b->get('dashboard.php')['badan'], 'B tiada data: mesti kosong');

        $this->tambahPermohonan($b, ['syarikat' => 'Milik Siti']);
        $badan = $b->get('dashboard.php')['badan'];
        $this->assertSame(1, $this->stat($badan, 'Jumlah permohonan'));
        $this->assertStringNotContainsString('Rahsia Ali', $badan);
        // Setiap carta mesti dikira daripada data B sahaja.
        $this->assertStringContainsString('Tiada kategori: 1 permohonan', $badan);
        $this->assertStringContainsString('Tiada maklumat: 1 permohonan', $badan);
        $this->assertStringContainsString('Jumlah: 0.', $badan);
    }

    public function testNamaSyarikatDiEscape(): void
    {
        $p = $this->penggunaBaharu('ali@contoh.com');
        $this->tambahPermohonan($p, ['syarikat' => '<script>alert(1)</script>', 'tarikh_tutup' => date('Y-m-d', strtotime('+2 days'))]);
        $b = $p->get('dashboard.php')['badan'];
        $this->assertStringNotContainsString('<script>alert(1)', $b);
        $this->assertStringContainsString('&lt;script&gt;alert(1)', $b);
    }
}
