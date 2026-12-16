<?php
use PHPUnit\Framework\TestCase;

// Kelas asas untuk ujian integrasi.
// 1. Sediakan database ujian (intern_tracker_test) daripada database.sql.
// 2. Hidupkan pelayan PHP sementara yang menggunakan database ujian.
// 3. Kosongkan semua jadual sebelum SETIAP ujian, supaya ujian tidak bergantung antara satu sama lain.
abstract class IntegrasiTestCase extends TestCase
{
    private const PORT = 8099;
    private const CONFIG_UJIAN = __DIR__ . '/../config.test.php';

    protected static ?PDO $db = null;
    private static $pelayan = null;          // proses "php -S"
    private static ?string $sebabLangkau = null;

    public static function setUpBeforeClass(): void
    {
        if (self::$db !== null || self::$sebabLangkau !== null) {
            return;                           // sudah disediakan oleh kelas ujian lain
        }
        try {
            self::sediakanDatabase();
            self::hidupkanPelayan();
        } catch (Throwable $e) {
            self::$sebabLangkau = $e->getMessage();
        }
    }

    protected function setUp(): void
    {
        if (self::$sebabLangkau !== null) {
            $this->markTestSkipped('Ujian integrasi dilangkau: ' . self::$sebabLangkau);
        }
        // Kosongkan data. TRUNCATE juga set semula AUTO_INCREMENT kepada 1.
        self::$db->exec('SET FOREIGN_KEY_CHECKS = 0');
        foreach (['cubaan_login', 'status_history', 'applications', 'users'] as $jadual) {
            self::$db->exec("TRUNCATE TABLE $jadual");
        }
        self::$db->exec('SET FOREIGN_KEY_CHECKS = 1');
    }

    private static function sediakanDatabase(): void
    {
        if (!is_file(__DIR__ . '/../../config.php')) {
            throw new RuntimeException('config.php tiada (salin config.example.php dahulu)');
        }
        $c = require self::CONFIG_UJIAN;

        // PENGAWAL: jangan sesekali kosongkan database yang bukan database ujian.
        if (!str_ends_with($c['db'], '_test')) {
            throw new LogicException("Nama database ujian mesti berakhir dengan _test (dapat: {$c['db']})");
        }

        $pdo = new PDO(
            "mysql:host={$c['host']};port={$c['port']};charset=utf8mb4",
            $c['user'],
            $c['pass'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$c['db']}` CHARACTER SET utf8mb4");
        $pdo->exec("USE `{$c['db']}`");

        // Bina semula jadual daripada database.sql, supaya ujian sentiasa guna skema terkini.
        // Baris CREATE DATABASE / USE dalam fail itu dibuang: ia menunjuk ke database sebenar.
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        $pdo->exec('DROP TABLE IF EXISTS cubaan_login, status_history, applications, users');
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        $sql = file_get_contents(__DIR__ . '/../../database.sql');
        $sql = preg_replace('/^\s*(CREATE DATABASE|USE)\b[^;]*;/mi', '', $sql);
        foreach (array_filter(array_map('trim', explode(';', $sql))) as $arahan) {
            $pdo->exec($arahan);
        }
        self::$db = $pdo;
    }

    private static function hidupkanPelayan(): void
    {
        $akar = realpath(__DIR__ . '/../..');
        $persekitaran = array_merge(getenv(), ['INTERN_TRACKER_CONFIG' => realpath(self::CONFIG_UJIAN)]);
        $arahan = [PHP_BINARY, '-S', '127.0.0.1:' . self::PORT, '-t', $akar];

        self::$pelayan = proc_open(
            $arahan,
            [0 => ['pipe', 'r'], 1 => ['file', sys_get_temp_dir() . '/intern-ujian-pelayan.log', 'a'], 2 => ['file', sys_get_temp_dir() . '/intern-ujian-pelayan.log', 'a']],
            $paip,
            $akar,
            $persekitaran,
            ['bypass_shell' => true]
        );
        if (!is_resource(self::$pelayan)) {
            throw new RuntimeException('Gagal menghidupkan pelayan ujian');
        }
        register_shutdown_function(static function () {
            if (is_resource(self::$pelayan)) {
                proc_terminate(self::$pelayan);
                proc_close(self::$pelayan);
            }
        });

        // Tunggu sehingga pelayan menjawab (maksimum ~5 saat).
        for ($i = 0; $i < 50; $i++) {
            $s = @fsockopen('127.0.0.1', self::PORT, $no, $msg, 0.1);
            if ($s) {
                fclose($s);
                return;
            }
            usleep(100_000);
        }
        throw new RuntimeException('Pelayan ujian tidak menjawab di port ' . self::PORT);
    }

    // ---- Pembantu untuk ujian ----

    protected function pelayar(): Pelayar
    {
        return new Pelayar('http://127.0.0.1:' . self::PORT);
    }

    // Daftar akaun baharu dan pulangkan pelayar yang sudah log masuk.
    protected function penggunaBaharu(string $email, string $kataLaluan = 'rahsia123'): Pelayar
    {
        $p = $this->pelayar();
        $j = $p->post('daftar.php', [
            'csrf' => $p->token('daftar.php'),
            'email' => $email, 'kata_laluan' => $kataLaluan, 'ulang' => $kataLaluan,
        ]);
        $this->assertSame(303, $j['kod'], "Daftar $email gagal");
        return $p;
    }

    // Tambah permohonan melalui borang sebenar dan pulangkan id-nya.
    protected function tambahPermohonan(Pelayar $p, array $medan = []): int
    {
        $j = $p->post('tambah.php', array_merge(
            ['csrf' => $p->token('tambah.php'), 'syarikat' => 'Kopi Data Sdn Bhd', 'status' => 'Belum apply'],
            $medan
        ));
        $this->assertSame(302, $j['kod'], 'Tambah permohonan gagal');
        return (int) self::$db->query('SELECT MAX(id) FROM applications')->fetchColumn();
    }

    protected function satuBaris(string $sql, array $param = []): array|false
    {
        $s = self::$db->prepare($sql);
        $s->execute($param);
        return $s->fetch();
    }

    protected function bilangan(string $sql, array $param = []): int
    {
        $s = self::$db->prepare($sql);
        $s->execute($param);
        return (int) $s->fetchColumn();
    }
}
