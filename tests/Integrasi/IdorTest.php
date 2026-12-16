<?php
// Ujian integrasi: IDOR (Insecure Direct Object Reference).
// Pengguna B tahu (atau meneka) id permohonan pengguna A. Dia tidak boleh melihat,
// mengubah atau memadamnya, walaupun dengan token CSRF yang sah dari sesinya sendiri.
final class IdorTest extends IntegrasiTestCase
{
    private Pelayar $a;
    private Pelayar $b;
    private int $idA;
    private array $asal;

    protected function setUp(): void
    {
        parent::setUp();
        $this->a = $this->penggunaBaharu('ali@contoh.com');
        $this->idA = $this->tambahPermohonan($this->a, ['syarikat' => 'Rahsia Ali Sdn Bhd', 'status' => 'Interview']);
        $this->asal = $this->satuBaris('SELECT * FROM applications WHERE id = ?', [$this->idA]);
        $this->b = $this->penggunaBaharu('bob@contoh.com');
    }

    protected function tearDown(): void
    {
        // Selepas setiap percubaan B, data A mesti kekal sama sepenuhnya.
        if (isset($this->idA)) {
            $this->assertSame($this->asal, $this->satuBaris('SELECT * FROM applications WHERE id = ?', [$this->idA]));
        }
    }

    public function testBTidakNampakPermohonanADiPapan(): void
    {
        $j = $this->b->get('index.php');
        $this->assertSame(200, $j['kod']);
        $this->assertStringNotContainsString('Rahsia Ali', $j['badan']);
    }

    public function testBTidakBolehBukaHalamanEditA(): void
    {
        $j = $this->b->get('edit.php?id=' . $this->idA);
        $this->assertSame(404, $j['kod']);
        $this->assertStringNotContainsString('Rahsia Ali', $j['badan']);
    }

    public function testBTidakBolehEditA(): void
    {
        $j = $this->b->post('edit.php?id=' . $this->idA, [
            'csrf' => $this->b->token(), 'syarikat' => 'Dirampas', 'status' => 'Reject',
        ]);
        $this->assertSame(404, $j['kod']);
    }

    public function testBTidakBolehTukarStatusA(): void
    {
        $j = $this->b->post('kemaskini_status.php', ['csrf' => $this->b->token(), 'id' => $this->idA, 'status' => 'Reject']);
        $this->assertSame(404, $j['kod']);
        $this->assertSame(1, $this->bilangan('SELECT COUNT(*) FROM status_history WHERE application_id = ?', [$this->idA]));
    }

    public function testBTidakBolehPadamA(): void
    {
        $j = $this->b->post('padam.php', ['csrf' => $this->b->token(), 'id' => $this->idA]);
        $this->assertSame(404, $j['kod']);
    }

    public function testAMasihBolehUbahMiliknyaSendiri(): void
    {
        // Kawalan: pastikan 404 di atas memang kerana pemilikan, bukan kerana borang rosak.
        $j = $this->a->post('kemaskini_status.php', ['csrf' => $this->a->token(), 'id' => $this->idA, 'status' => 'Offer']);
        $this->assertSame(302, $j['kod']);
        $this->assertSame('Offer', $this->satuBaris('SELECT status FROM applications WHERE id = ?', [$this->idA])['status']);

        // Data A sengaja diubah dalam ujian ini, jadi kemas kini gambaran asal untuk tearDown.
        $this->asal = $this->satuBaris('SELECT * FROM applications WHERE id = ?', [$this->idA]);
    }
}
