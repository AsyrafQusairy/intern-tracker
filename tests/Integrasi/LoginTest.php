<?php
// Ujian integrasi: daftar, log masuk, log keluar dan sesi.
final class LoginTest extends IntegrasiTestCase
{
    /** @dataProvider halamanDilindungi */
    public function testTanpaLoginDihantarKeLogin(string $halaman): void
    {
        $j = $this->pelayar()->get($halaman);
        $this->assertSame(303, $j['kod']);
        $this->assertSame('login.php', $j['lokasi']);
    }

    public static function halamanDilindungi(): array
    {
        return [['index.php'], ['tambah.php'], ['edit.php?id=1']];
    }

    public function testDaftarMenyimpanHashBukanKataLaluan(): void
    {
        $this->penggunaBaharu('ali@contoh.com', 'rahsia123');

        $u = $this->satuBaris('SELECT email, password_hash FROM users');
        $this->assertSame('ali@contoh.com', $u['email']);
        $this->assertStringStartsWith('$2y$', $u['password_hash']);            // bcrypt
        $this->assertStringNotContainsString('rahsia123', $u['password_hash']);
        $this->assertTrue(password_verify('rahsia123', $u['password_hash']));
    }

    public function testDaftarTerusLogMasuk(): void
    {
        $p = $this->penggunaBaharu('ali@contoh.com');
        $j = $p->get('index.php');
        $this->assertSame(200, $j['kod']);
        $this->assertStringContainsString('ali@contoh.com', $j['badan']);
    }

    public function testEmailDisimpanHurufKecilDanTidakBolehBerulang(): void
    {
        $this->penggunaBaharu('Ali@Contoh.com');

        $p = $this->pelayar();
        $j = $p->post('daftar.php', [
            'csrf' => $p->token('daftar.php'),
            'email' => 'ALI@contoh.COM', 'kata_laluan' => 'lain12345', 'ulang' => 'lain12345',
        ]);
        $this->assertSame(200, $j['kod']);
        $this->assertStringContainsString('Email ini sudah didaftarkan.', $j['badan']);
        $this->assertSame(1, $this->bilangan('SELECT COUNT(*) FROM users'));
        $this->assertSame('ali@contoh.com', $this->satuBaris('SELECT email FROM users')['email']);
    }

    public function testKataLaluanPendekDitolak(): void
    {
        $p = $this->pelayar();
        $j = $p->post('daftar.php', [
            'csrf' => $p->token('daftar.php'), 'email' => 'ali@contoh.com', 'kata_laluan' => 'abc', 'ulang' => 'abc',
        ]);
        $this->assertStringContainsString('sekurang-kurangnya 8 aksara', $j['badan']);
        $this->assertSame(0, $this->bilangan('SELECT COUNT(*) FROM users'));
    }

    public function testMesejSamaUntukKataLaluanSalahDanEmailTiada(): void
    {
        // Mesej yang berbeza akan memberitahu penyerang email mana yang berdaftar.
        $this->penggunaBaharu('ali@contoh.com', 'rahsia123');

        $p = $this->pelayar();
        $salahKataLaluan = $p->post('login.php', ['csrf' => $p->token('login.php'), 'email' => 'ali@contoh.com', 'kata_laluan' => 'salah1234']);
        $emailTiada      = $p->post('login.php', ['csrf' => $p->token('login.php'), 'email' => 'tiada@contoh.com', 'kata_laluan' => 'salah1234']);

        foreach ([$salahKataLaluan, $emailTiada] as $j) {
            $this->assertSame(200, $j['kod']);
            $this->assertStringContainsString('Email atau kata laluan salah.', $j['badan']);
        }
        $this->assertSame('login.php', $p->get('index.php')['lokasi'], 'login gagal: papan tidak boleh dibuka');
    }

    public function testLoginBerjayaDanIdSesiBertukar(): void
    {
        $this->penggunaBaharu('ali@contoh.com', 'rahsia123');

        $p = $this->pelayar();
        $token = $p->token('login.php');
        $sebelum = $p->idSesi();
        $j = $p->post('login.php', ['csrf' => $token, 'email' => '  ALI@contoh.com ', 'kata_laluan' => 'rahsia123']);

        $this->assertSame(303, $j['kod']);
        $this->assertSame('index.php', $j['lokasi']);
        $this->assertNotNull($sebelum);
        $this->assertNotSame($sebelum, $p->idSesi(), 'id sesi mesti bertukar selepas login (session fixation)');
        $this->assertSame(200, $p->get('index.php')['kod']);
    }

    public function testIdSesiRekaanDitolak(): void
    {
        // session.use_strict_mode: id sesi yang tidak dicipta oleh pelayan diganti dengan id baharu.
        $p = $this->pelayar();
        $p->setCookie('intern_sesi', 'idrekaanpenyerang123');
        $p->get('login.php');
        $this->assertNotSame('idrekaanpenyerang123', $p->idSesi());
    }

    public function testCookieSesiHttpOnlyDanSameSite(): void
    {
        $j = $this->pelayar()->get('login.php');
        $cookie = implode("\n", $j['header']['set-cookie'] ?? []);
        $this->assertStringContainsString('intern_sesi=', $cookie);
        $this->assertStringContainsStringIgnoringCase('HttpOnly', $cookie);
        $this->assertStringContainsStringIgnoringCase('SameSite=Lax', $cookie);
    }

    public function testLogKeluar(): void
    {
        $p = $this->penggunaBaharu('ali@contoh.com');

        $this->assertSame(405, $p->get('logout.php')['kod'], 'log keluar melalui GET mesti ditolak');

        $j = $p->post('logout.php', ['csrf' => $p->token()]);
        $this->assertSame(303, $j['kod']);
        $this->assertSame('login.php?keluar=1', $j['lokasi']);
        $this->assertSame(303, $p->get('index.php')['kod'], 'selepas log keluar, papan tidak boleh dibuka');
    }
}
