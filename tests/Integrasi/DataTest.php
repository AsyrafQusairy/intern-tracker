<?php
// Ujian integrasi: data dalam database selepas tambah, tukar status, edit dan padam.
final class DataTest extends IntegrasiTestCase
{
    public function testTambahMenyimpanDataDanSejarahPertama(): void
    {
        $p = $this->penggunaBaharu('ali@contoh.com');
        $id = $this->tambahPermohonan($p, [
            'syarikat' => 'Kopi Data Sdn Bhd', 'jenis_syarikat' => 'PKS / SME', 'kategori' => 'Data Analytics',
            'link' => '', 'status' => 'Belum apply',
        ]);

        $a = $this->satuBaris('SELECT * FROM applications WHERE id = ?', [$id]);
        $this->assertSame('Kopi Data Sdn Bhd', $a['syarikat']);
        $this->assertSame('PKS / SME', $a['jenis_syarikat']);
        $this->assertSame('Data Analytics', $a['kategori']);
        $this->assertNull($a['link'], 'medan kosong disimpan sebagai NULL');

        $h = self::$db->query('SELECT status_lama, status_baru FROM status_history')->fetchAll();
        $this->assertSame([['status_lama' => null, 'status_baru' => 'Belum apply']], $h);
    }

    public function testTukarStatusMerekodSejarahDanTarikhApply(): void
    {
        $p = $this->penggunaBaharu('ali@contoh.com');
        $id = $this->tambahPermohonan($p);

        $j = $p->post('kemaskini_status.php', ['csrf' => $p->token(), 'id' => $id, 'status' => 'Dah apply']);
        $this->assertSame(302, $j['kod']);
        $this->assertSame('index.php#kad-' . $id, $j['lokasi']);

        $a = $this->satuBaris('SELECT status, tarikh_apply FROM applications WHERE id = ?', [$id]);
        $this->assertSame('Dah apply', $a['status']);
        $this->assertSame(date('Y-m-d'), $a['tarikh_apply'], 'tarikh apply diisi automatik');

        $terkini = $this->satuBaris('SELECT status_lama, status_baru FROM status_history ORDER BY id DESC LIMIT 1');
        $this->assertSame(['status_lama' => 'Belum apply', 'status_baru' => 'Dah apply'], $terkini);
    }

    public function testStatusSamaTidakMenambahSejarah(): void
    {
        $p = $this->penggunaBaharu('ali@contoh.com');
        $id = $this->tambahPermohonan($p);

        $p->post('kemaskini_status.php', ['csrf' => $p->token(), 'id' => $id, 'status' => 'Belum apply']);
        $this->assertSame(1, $this->bilangan('SELECT COUNT(*) FROM status_history'));
    }

    public function testEditMenukarDataDanMerekodSejarahJikaStatusBerubah(): void
    {
        $p = $this->penggunaBaharu('ali@contoh.com');
        $id = $this->tambahPermohonan($p);

        $j = $p->post('edit.php?id=' . $id, [
            'csrf' => $p->token(), 'syarikat' => 'Nama Baharu Bhd', 'kategori' => 'Cybersecurity',
            'status' => 'Interview',
        ]);
        $this->assertSame(303, $j['kod']);

        $a = $this->satuBaris('SELECT syarikat, kategori, status FROM applications WHERE id = ?', [$id]);
        $this->assertSame(['syarikat' => 'Nama Baharu Bhd', 'kategori' => 'Cybersecurity', 'status' => 'Interview'], $a);
        $this->assertSame(2, $this->bilangan('SELECT COUNT(*) FROM status_history'));

        // Halaman edit memaparkan sejarah itu.
        $this->assertStringContainsString('Ditambah sebagai', $p->get('edit.php?id=' . $id)['badan']);
    }

    public function testInputTidakSahTidakDisimpan(): void
    {
        $p = $this->penggunaBaharu('ali@contoh.com');
        $j = $p->post('tambah.php', [
            'csrf' => $p->token('tambah.php'), 'syarikat' => 'X', 'status' => 'Belum apply',
            'link' => 'javascript:alert(1)',
        ]);
        $this->assertSame(200, $j['kod']);
        $this->assertStringContainsString('Link mesti bermula dengan http://', $j['badan']);
        $this->assertSame(0, $this->bilangan('SELECT COUNT(*) FROM applications'));
    }

    public function testNamaSyarikatDipaparSebagaiTeks(): void
    {
        $p = $this->penggunaBaharu('ali@contoh.com');
        $this->tambahPermohonan($p, ['syarikat' => '<script>alert(1)</script>']);

        $badan = $p->get('index.php')['badan'];
        $this->assertStringNotContainsString('<script>alert(1)</script>', $badan);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $badan);
    }

    public function testPadamTurutMemadamSejarah(): void
    {
        $p = $this->penggunaBaharu('ali@contoh.com');
        $id = $this->tambahPermohonan($p);
        $p->post('kemaskini_status.php', ['csrf' => $p->token(), 'id' => $id, 'status' => 'Dah apply']);
        $this->assertSame(2, $this->bilangan('SELECT COUNT(*) FROM status_history'));

        $j = $p->post('padam.php', ['csrf' => $p->token(), 'id' => $id]);
        $this->assertSame(302, $j['kod']);
        $this->assertSame('index.php?dipadam=1', $j['lokasi']);
        $this->assertSame(0, $this->bilangan('SELECT COUNT(*) FROM applications'));
        $this->assertSame(0, $this->bilangan('SELECT COUNT(*) FROM status_history'), 'ON DELETE CASCADE');
    }

    /** @dataProvider halamanPostSahaja */
    public function testHalamanUbahDataMenolakGet(string $halaman): void
    {
        $p = $this->penggunaBaharu('ali@contoh.com');
        $j = $p->get($halaman);
        $this->assertSame(405, $j['kod']);
        $this->assertSame(['POST'], $j['header']['allow'] ?? null);
    }

    public static function halamanPostSahaja(): array
    {
        return [['padam.php?id=1'], ['kemaskini_status.php?id=1&status=Offer'], ['logout.php']];
    }
}
