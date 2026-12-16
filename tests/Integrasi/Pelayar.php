<?php
// "Pelayar" kecil untuk ujian: menghantar permintaan HTTP ke pelayan ujian dan
// menyimpan cookie (sesi) antara permintaan, sama seperti pelayar sebenar.
// Satu objek Pelayar = satu pengguna (satu sesi).
final class Pelayar
{
    private array $cookie = [];

    public function __construct(private string $asas)
    {
    }

    // Pulangkan ['kod' => 200, 'lokasi' => '...', 'badan' => '...', 'header' => [...]].
    // Redirect TIDAK diikut secara automatik, supaya ujian boleh memeriksa 302/303.
    public function get(string $laluan): array
    {
        return $this->hantar('GET', $laluan);
    }

    public function post(string $laluan, array $data): array
    {
        return $this->hantar('POST', $laluan, $data);
    }

    // Ambil token CSRF daripada borang pertama di halaman itu.
    public function token(string $laluan = 'index.php'): string
    {
        $j = $this->get($laluan);
        if (!preg_match('/name="csrf" value="([0-9a-f]{64})"/', $j['badan'], $m)) {
            throw new RuntimeException("Token CSRF tidak dijumpai di $laluan (HTTP {$j['kod']})");
        }
        return $m[1];
    }

    public function idSesi(): ?string
    {
        return $this->cookie['intern_sesi'] ?? null;
    }

    // Tetapkan cookie secara manual (contohnya untuk ujian session fixation).
    public function setCookie(string $nama, string $nilai): void
    {
        $this->cookie[$nama] = $nilai;
    }

    private function hantar(string $kaedah, string $laluan, ?array $data = null): array
    {
        $ch = curl_init($this->asas . '/' . ltrim($laluan, '/'));
        $header = [];
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_CUSTOMREQUEST  => $kaedah,
            CURLOPT_HEADERFUNCTION => function ($ch, string $baris) use (&$header) {
                if (str_contains($baris, ':')) {
                    [$nama, $nilai] = explode(':', $baris, 2);
                    $header[strtolower(trim($nama))][] = trim($nilai);
                }
                return strlen($baris);
            },
        ]);
        if ($this->cookie) {
            $pasangan = [];
            foreach ($this->cookie as $n => $v) {
                $pasangan[] = "$n=$v";
            }
            curl_setopt($ch, CURLOPT_COOKIE, implode('; ', $pasangan));
        }
        if ($data !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        }

        $badan = curl_exec($ch);
        if ($badan === false) {
            throw new RuntimeException('Permintaan gagal: ' . curl_error($ch));
        }
        $kod = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        // Simpan cookie baharu; cookie yang luput (Max-Age=0 / expires lama) dipadam.
        foreach ($header['set-cookie'] ?? [] as $sc) {
            [$nv] = explode(';', $sc, 2);
            [$n, $v] = array_map('trim', explode('=', $nv, 2) + [1 => '']);
            $luput = $v === '' || $v === 'deleted' || preg_match('/max-age=0|expires=.*19[0-9]{2}/i', $sc);
            if ($luput) {
                unset($this->cookie[$n]);
            } else {
                $this->cookie[$n] = $v;
            }
        }

        return [
            'kod'    => $kod,
            'lokasi' => $header['location'][0] ?? null,
            'badan'  => $badan,
            'header' => $header,
        ];
    }
}
