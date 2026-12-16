<?php
// Ujian integrasi: setiap borang POST mesti menolak permintaan tanpa token CSRF yang betul.
// Tanpa perlindungan ini, laman web lain boleh menghantar borang ke sini menggunakan sesi awak.
final class CsrfTest extends IntegrasiTestCase
{
    /** @dataProvider borangLogMasuk */
    public function testBorangPerluTokenYangBetul(string $halaman, array $medan): void
    {
        $p = $this->penggunaBaharu('ali@contoh.com');
        $id = $this->tambahPermohonan($p);
        $medan = array_map(fn($v) => $v === '{id}' ? (string) $id : $v, $medan);
        $sebelum = $this->gambaranData();

        $tanpaToken = $p->post(str_replace('{id}', (string) $id, $halaman), $medan);
        $tokenSalah = $p->post(str_replace('{id}', (string) $id, $halaman), $medan + ['csrf' => str_repeat('a', 64)]);

        $this->assertSame(403, $tanpaToken['kod'], 'tanpa token');
        $this->assertSame(403, $tokenSalah['kod'], 'token salah');
        $this->assertSame($sebelum, $this->gambaranData(), 'data tidak boleh berubah');
        $this->assertSame(200, $p->get('index.php')['kod'], 'masih log masuk (logout tidak berlaku)');
    }

    public static function borangLogMasuk(): array
    {
        return [
            'tambah'        => ['tambah.php', ['syarikat' => 'Dirampas', 'status' => 'Offer']],
            'tukar status'  => ['kemaskini_status.php', ['id' => '{id}', 'status' => 'Offer']],
            'edit'          => ['edit.php?id={id}', ['syarikat' => 'Dirampas', 'status' => 'Offer']],
            'padam'         => ['padam.php', ['id' => '{id}']],
            'log keluar'    => ['logout.php', []],
        ];
    }

    public function testTokenSesiLainDitolak(): void
    {
        // Token penyerang (dari sesinya sendiri) tidak sah untuk sesi mangsa.
        $mangsa = $this->penggunaBaharu('ali@contoh.com');
        $id = $this->tambahPermohonan($mangsa);
        $penyerang = $this->penggunaBaharu('bob@contoh.com');

        $j = $mangsa->post('padam.php', ['csrf' => $penyerang->token(), 'id' => $id]);
        $this->assertSame(403, $j['kod']);
        $this->assertSame(1, $this->bilangan('SELECT COUNT(*) FROM applications'));
    }

    public function testLoginDanDaftarJugaPerluToken(): void
    {
        $this->penggunaBaharu('ali@contoh.com', 'rahsia123');
        $p = $this->pelayar();

        $this->assertSame(403, $p->post('login.php', ['email' => 'ali@contoh.com', 'kata_laluan' => 'rahsia123'])['kod']);
        $this->assertSame(403, $p->post('daftar.php', ['email' => 'baru@contoh.com', 'kata_laluan' => 'rahsia123', 'ulang' => 'rahsia123'])['kod']);
        $this->assertSame(1, $this->bilangan('SELECT COUNT(*) FROM users'));
    }

    // Gambaran ringkas semua data, untuk membandingkan sebelum dan selepas.
    private function gambaranData(): array
    {
        return [
            self::$db->query('SELECT * FROM applications ORDER BY id')->fetchAll(),
            self::$db->query('SELECT COUNT(*) FROM status_history')->fetchColumn(),
        ];
    }
}
