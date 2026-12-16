<?php
// Ujian integrasi: had cubaan log masuk (had_login.php).
// Had: 5 gagal per email dan 20 gagal per IP dalam 15 minit. Semua permintaan ujian datang dari 127.0.0.1.
final class HadLoginTest extends IntegrasiTestCase
{
    private const DISEKAT = 'Terlalu banyak cubaan log masuk.';

    private function cuba(Pelayar $p, string $email, string $kataLaluan): array
    {
        return $p->post('login.php', ['csrf' => $p->token('login.php'), 'email' => $email, 'kata_laluan' => $kataLaluan]);
    }

    private function gagalBerkali(Pelayar $p, string $email, int $kali): void
    {
        for ($i = 1; $i <= $kali; $i++) {
            $j = $this->cuba($p, $email, 'salah1234');
            $this->assertSame(200, $j['kod'], "cubaan salah ke-$i belum patut disekat");
            $this->assertStringContainsString('Email atau kata laluan salah.', $j['badan']);
        }
    }

    public function testCubaanKeEnamDisekatWalaupunKataLaluanBetul(): void
    {
        $this->penggunaBaharu('ali@contoh.com', 'rahsia123');
        $p = $this->pelayar();
        $this->gagalBerkali($p, 'ali@contoh.com', 5);

        $j = $this->cuba($p, 'ali@contoh.com', 'rahsia123');
        $this->assertSame(429, $j['kod']);
        $this->assertStringContainsString(self::DISEKAT, $j['badan']);
        $this->assertStringContainsString('Cuba lagi dalam 15 minit.', $j['badan']);
        $this->assertSame('login.php', $p->get('index.php')['lokasi'], 'disekat: tidak boleh log masuk');

        $retry = (int) ($j['header']['retry-after'][0] ?? 0);
        $this->assertGreaterThan(0, $retry);
        $this->assertLessThanOrEqual(15 * 60, $retry);

        // Semasa disekat, cubaan tidak direkod (kata laluan tidak disemak langsung).
        $this->assertSame(5, $this->bilangan('SELECT COUNT(*) FROM cubaan_login'));
    }

    public function testHurufBesarKecilEmailDikiraSama(): void
    {
        $this->penggunaBaharu('ali@contoh.com', 'rahsia123');
        $p = $this->pelayar();
        foreach (['ALI@contoh.com', 'Ali@Contoh.com', ' ali@contoh.com ', 'ali@CONTOH.COM', 'aLi@contoh.com'] as $versi) {
            $this->cuba($p, $versi, 'salah1234');
        }
        $this->assertSame(429, $this->cuba($p, 'ali@contoh.com', 'rahsia123')['kod']);
    }

    public function testEmailLainTidakTerjejas(): void
    {
        $this->penggunaBaharu('ali@contoh.com');
        $this->penggunaBaharu('siti@contoh.com', 'sitirahsia1');
        $p = $this->pelayar();
        $this->gagalBerkali($p, 'ali@contoh.com', 5);

        $j = $this->cuba($p, 'siti@contoh.com', 'sitirahsia1');
        $this->assertSame(303, $j['kod'], 'sekatan email ali tidak boleh menjejaskan siti');
    }

    public function testEmailTidakWujudDisekatDenganCaraSama(): void
    {
        // Jika hanya email berdaftar disekat, penyerang boleh tahu email mana yang wujud.
        $this->penggunaBaharu('ali@contoh.com');
        $p = $this->pelayar();
        $this->gagalBerkali($p, 'ali@contoh.com', 5);
        $this->gagalBerkali($p, 'tiada@contoh.com', 5);

        $wujud = $this->cuba($p, 'ali@contoh.com', 'salah1234');
        $tiada = $this->cuba($p, 'tiada@contoh.com', 'salah1234');
        $this->assertSame(429, $wujud['kod']);
        $this->assertSame(429, $tiada['kod']);
        $this->assertSame($this->mesejRalat($wujud['badan']), $this->mesejRalat($tiada['badan']));
    }

    public function testHadIpMenyekatBanyakEmailDariSatuKomputer(): void
    {
        // "Password spraying": satu kata laluan dicuba pada banyak email, setiap satu sekali sahaja.
        $this->penggunaBaharu('ali@contoh.com', 'rahsia123');
        $p = $this->pelayar();
        for ($i = 1; $i <= 20; $i++) {
            $this->assertSame(200, $this->cuba($p, "orang$i@contoh.com", 'password123')['kod']);
        }

        $j = $this->cuba($p, 'ali@contoh.com', 'rahsia123');
        $this->assertSame(429, $j['kod'], 'IP sudah 20 kali gagal: mesti disekat walaupun email ali bersih');
        $this->assertSame(0, $this->bilangan("SELECT COUNT(*) FROM cubaan_login WHERE email = 'ali@contoh.com'"));
    }

    public function testLoginBerjayaMengosongkanKiraan(): void
    {
        $this->penggunaBaharu('ali@contoh.com', 'rahsia123');
        $p = $this->pelayar();
        $this->gagalBerkali($p, 'ali@contoh.com', 4);
        $this->assertSame(303, $this->cuba($p, 'ali@contoh.com', 'rahsia123')['kod']);
        $this->assertSame(0, $this->bilangan('SELECT COUNT(*) FROM cubaan_login'));

        // Tanpa pengosongan, 4 + 4 = 8 gagal dan cubaan seterusnya akan disekat.
        $q = $this->pelayar();
        $this->gagalBerkali($q, 'ali@contoh.com', 4);
        $this->assertSame(303, $this->cuba($q, 'ali@contoh.com', 'rahsia123')['kod']);
    }

    public function testSekatanTamatSelepas15Minit(): void
    {
        $this->penggunaBaharu('ali@contoh.com', 'rahsia123');
        $p = $this->pelayar();
        $this->gagalBerkali($p, 'ali@contoh.com', 5);
        $this->assertSame(429, $this->cuba($p, 'ali@contoh.com', 'rahsia123')['kod']);

        // "Mundurkan masa" 10 minit: masih disekat, tinggal 5 minit.
        self::$db->exec('UPDATE cubaan_login SET tarikh = tarikh - INTERVAL 10 MINUTE');
        $j = $this->cuba($p, 'ali@contoh.com', 'rahsia123');
        $this->assertSame(429, $j['kod']);
        $this->assertStringContainsString('Cuba lagi dalam 5 minit.', $j['badan']);

        // 6 minit lagi (jumlah 16): sekatan tamat.
        self::$db->exec('UPDATE cubaan_login SET tarikh = tarikh - INTERVAL 6 MINUTE');
        $this->assertSame(303, $this->cuba($p, 'ali@contoh.com', 'rahsia123')['kod']);
    }

    public function testRekodLebihSehariDibuang(): void
    {
        self::$db->exec("INSERT INTO cubaan_login (email, ip, tarikh) VALUES ('lama@contoh.com', '10.0.0.1', NOW() - INTERVAL 2 DAY)");
        self::$db->exec("INSERT INTO cubaan_login (email, ip, tarikh) VALUES ('semalam@contoh.com', '10.0.0.1', NOW() - INTERVAL 20 HOUR)");

        $this->cuba($this->pelayar(), 'baru@contoh.com', 'salah1234');

        $emel = self::$db->query('SELECT email FROM cubaan_login ORDER BY email')->fetchAll(PDO::FETCH_COLUMN);
        $this->assertSame(['baru@contoh.com', 'semalam@contoh.com'], $emel);
    }

    private function mesejRalat(string $badan): string
    {
        $this->assertSame(1, preg_match('#<p class="alert-error"[^>]*>(.*?)</p>#s', $badan, $m));
        return $m[1];
    }
}
