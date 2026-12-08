<?php

namespace App\Support;

use InvalidArgumentException;
// Pembangkit QR Code (mode byte, koreksi galat level M, versi 1–10), tanpa pustaka luar.
// Hasil: matriks boolean [baris][kolom], true = modul gelap.

final class QrCode
{
    // versi => [total codeword, codeword ECC per blok, jumlah blok]
    private const TABEL = [
        1 => [26, 10, 1], 2 => [44, 16, 1], 3 => [70, 26, 1], 4 => [100, 18, 2], 5 => [134, 24, 2],
        6 => [172, 16, 4], 7 => [196, 18, 4], 8 => [242, 22, 4], 9 => [292, 22, 5], 10 => [346, 26, 5],
    ];
    private const ALIGN = [
        1 => [], 2 => [6, 18], 3 => [6, 22], 4 => [6, 26], 5 => [6, 30], 6 => [6, 34],
        7 => [6, 22, 38], 8 => [6, 24, 42], 9 => [6, 26, 46], 10 => [6, 28, 50],
    ];

    private int $n;
    private array $m = [];      // modul
    private array $tetap = [];  // modul pola fungsi

    public static function matriks(string $teks): array
    {
        return (new self())->bangun($teks);
    }

    private function bangun(string $teks): array
    {
        $pjg = strlen($teks);
        for ($v = 1; $v <= 10; $v++) {
            [$total, $ecc, $blok] = self::TABEL[$v];
            $kapData = $total - $ecc * $blok;
            $bitHitung = $v < 10 ? 8 : 16;
            if (4 + $bitHitung + 8 * $pjg <= 8 * $kapData) {
                break;
            }
        }
        if ($v > 10) {
            throw new InvalidArgumentException('Data terlalu panjang untuk QR Code.');
        }

        // 1. Deretan bit data
        $bit = '0100' . str_pad(decbin($pjg), $bitHitung, '0', STR_PAD_LEFT);
        for ($i = 0; $i < $pjg; $i++) {
            $bit .= str_pad(decbin(ord($teks[$i])), 8, '0', STR_PAD_LEFT);
        }
        $bit .= str_repeat('0', min(4, $kapData * 8 - strlen($bit)));
        $bit .= str_repeat('0', (8 - strlen($bit) % 8) % 8);
        $data = array_map('bindec', str_split($bit, 8));
        for ($i = 0; count($data) < $kapData; $i++) {
            $data[] = $i % 2 ? 0x11 : 0xEC;
        }

        // 2. Bagi per blok, hitung Reed-Solomon, lalu interleave
        $pendek = $blok - $total % $blok;
        $pjgPendek = intdiv($total, $blok) - $ecc;
        $blokData = $blokEcc = [];
        $pos = 0;
        $pembagi = $this->pembagiRs($ecc);
        for ($i = 0; $i < $blok; $i++) {
            $len = $pjgPendek + ($i < $pendek ? 0 : 1);
            $d = array_slice($data, $pos, $len);
            $pos += $len;
            $blokData[] = $d;
            $blokEcc[] = $this->sisaRs($d, $pembagi);
        }
        $hasil = [];
        for ($i = 0; $i <= $pjgPendek; $i++) {
            foreach ($blokData as $d) {
                if (isset($d[$i])) $hasil[] = $d[$i];
            }
        }
        for ($i = 0; $i < $ecc; $i++) {
            foreach ($blokEcc as $c) $hasil[] = $c[$i];
        }

        // 3. Pola fungsi dan data
        $this->n = 17 + 4 * $v;
        $this->m = $this->tetap = array_fill(0, $this->n, array_fill(0, $this->n, false));
        $this->polaFungsi($v);
        $this->isiData($hasil);

        // 4. Pilih mask dengan penalti terkecil
        $terbaik = 0;
        $minimum = PHP_INT_MAX;
        for ($mask = 0; $mask < 8; $mask++) {
            $this->pasangMask($mask);
            $this->format($mask);
            $p = $this->penalti();
            if ($p < $minimum) {
                $minimum = $p;
                $terbaik = $mask;
            }
            $this->pasangMask($mask); // XOR ulang = batalkan
        }
        $this->pasangMask($terbaik);
        $this->format($terbaik);
        return $this->m;
    }

    private function kali(int $x, int $y): int
    {
        $z = 0;
        for ($i = 7; $i >= 0; $i--) {
            $z = (($z << 1) ^ (($z >> 7) * 0x11D)) & 0xFF;
            if (($y >> $i) & 1) $z ^= $x;
        }
        return $z;
    }

    private function pembagiRs(int $derajat): array
    {
        $r = array_fill(0, $derajat, 0);
        $r[$derajat - 1] = 1;
        $akar = 1;
        for ($i = 0; $i < $derajat; $i++) {
            for ($j = 0; $j < $derajat; $j++) {
                $r[$j] = $this->kali($r[$j], $akar);
                if ($j + 1 < $derajat) $r[$j] ^= $r[$j + 1];
            }
            $akar = $this->kali($akar, 2);
        }
        return $r;
    }

    private function sisaRs(array $data, array $pembagi): array
    {
        $r = array_fill(0, count($pembagi), 0);
        foreach ($data as $b) {
            $faktor = $b ^ array_shift($r);
            $r[] = 0;
            foreach ($pembagi as $i => $k) $r[$i] ^= $this->kali($k, $faktor);
        }
        return $r;
    }

    private function set(int $x, int $y, bool $gelap): void
    {
        $this->m[$y][$x] = $gelap;
        $this->tetap[$y][$x] = true;
    }

    private function polaFungsi(int $v): void
    {
        $n = $this->n;
        for ($i = 0; $i < $n; $i++) {            // timing
            $this->set(6, $i, $i % 2 === 0);
            $this->set($i, 6, $i % 2 === 0);
        }
        foreach ([[3, 3], [$n - 4, 3], [3, $n - 4]] as [$cx, $cy]) {   // finder
            for ($dy = -4; $dy <= 4; $dy++) {
                for ($dx = -4; $dx <= 4; $dx++) {
                    $x = $cx + $dx;
                    $y = $cy + $dy;
                    $j = max(abs($dx), abs($dy));
                    if ($x >= 0 && $x < $n && $y >= 0 && $y < $n) $this->set($x, $y, $j !== 2 && $j !== 4);
                }
            }
        }
        $a = self::ALIGN[$v];
        $akhir = count($a) - 1;
        foreach ($a as $i => $cx) {               // alignment
            foreach ($a as $j => $cy) {
                if (($i === 0 && $j === 0) || ($i === 0 && $j === $akhir) || ($i === $akhir && $j === 0)) continue;
                for ($dy = -2; $dy <= 2; $dy++) {
                    for ($dx = -2; $dx <= 2; $dx++) {
                        $this->set($cx + $dx, $cy + $dy, max(abs($dx), abs($dy)) !== 1);
                    }
                }
            }
        }
        $this->format(0);                         // pesan tempat
        if ($v >= 7) {                            // informasi versi
            $sisa = $v;
            for ($i = 0; $i < 12; $i++) $sisa = ($sisa << 1) ^ (($sisa >> 11) * 0x1F25);
            $bit = ($v << 12) | $sisa;
            for ($i = 0; $i < 18; $i++) {
                $g = (bool) (($bit >> $i) & 1);
                $p = $n - 11 + $i % 3;
                $q = intdiv($i, 3);
                $this->set($p, $q, $g);
                $this->set($q, $p, $g);
            }
        }
    }

    private function format(int $mask): void
    {
        $d = $mask;                               // bit level M = 00
        $sisa = $d;
        for ($i = 0; $i < 10; $i++) $sisa = ($sisa << 1) ^ (($sisa >> 9) * 0x537);
        $bit = (($d << 10) | $sisa) ^ 0x5412;
        $g = fn(int $i): bool => (bool) (($bit >> $i) & 1);
        $n = $this->n;
        for ($i = 0; $i <= 5; $i++) $this->set(8, $i, $g($i));
        $this->set(8, 7, $g(6));
        $this->set(8, 8, $g(7));
        $this->set(7, 8, $g(8));
        for ($i = 9; $i < 15; $i++) $this->set(14 - $i, 8, $g($i));
        for ($i = 0; $i < 8; $i++) $this->set($n - 1 - $i, 8, $g($i));
        for ($i = 8; $i < 15; $i++) $this->set(8, $n - 15 + $i, $g($i));
        $this->set(8, $n - 8, true);
    }

    private function isiData(array $cw): void
    {
        $i = 0;
        $total = count($cw) * 8;
        for ($kanan = $this->n - 1; $kanan >= 1; $kanan -= 2) {
            if ($kanan === 6) $kanan = 5;
            for ($v = 0; $v < $this->n; $v++) {
                for ($j = 0; $j < 2; $j++) {
                    $x = $kanan - $j;
                    $naik = (($kanan + 1) & 2) === 0;
                    $y = $naik ? $this->n - 1 - $v : $v;
                    if (!$this->tetap[$y][$x] && $i < $total) {
                        $this->m[$y][$x] = (bool) (($cw[$i >> 3] >> (7 - ($i & 7))) & 1);
                        $i++;
                    }
                }
            }
        }
    }

    private function pasangMask(int $mask): void
    {
        for ($y = 0; $y < $this->n; $y++) {
            for ($x = 0; $x < $this->n; $x++) {
                if ($this->tetap[$y][$x]) continue;
                $balik = match ($mask) {
                    0 => ($x + $y) % 2 === 0,
                    1 => $y % 2 === 0,
                    2 => $x % 3 === 0,
                    3 => ($x + $y) % 3 === 0,
                    4 => (intdiv($x, 3) + intdiv($y, 2)) % 2 === 0,
                    5 => $x * $y % 2 + $x * $y % 3 === 0,
                    6 => ($x * $y % 2 + $x * $y % 3) % 2 === 0,
                    7 => (($x + $y) % 2 + $x * $y % 3) % 2 === 0,
                };
                if ($balik) $this->m[$y][$x] = !$this->m[$y][$x];
            }
        }
    }

    private function penalti(): int
    {
        $n = $this->n;
        $baris = [];
        $kolom = array_fill(0, $n, '');
        $gelap = 0;
        foreach ($this->m as $r) {
            $s = '';
            foreach ($r as $x => $g) {
                $c = $g ? '1' : '0';
                $s .= $c;
                $kolom[$x] .= $c;
                $gelap += (int) $g;
            }
            $baris[] = $s;
        }
        $p = 0;
        foreach (array_merge($baris, $kolom) as $s) {
            preg_match_all('/0{5,}|1{5,}/', $s, $hit);
            foreach ($hit[0] as $h) $p += strlen($h) - 2;
            $p += 40 * preg_match_all('/(?=10111010000|00001011101)/', $s);
        }
        for ($y = 0; $y < $n - 1; $y++) {
            for ($x = 0; $x < $n - 1; $x++) {
                $c = $this->m[$y][$x];
                if ($c === $this->m[$y][$x + 1] && $c === $this->m[$y + 1][$x] && $c === $this->m[$y + 1][$x + 1]) $p += 3;
            }
        }
        return $p + 10 * intdiv(abs($gelap * 20 - $n * $n * 10), $n * $n);
    }

    /** Gambar SVG QR Code (zona tenang 4 modul) untuk ditampilkan di halaman e-tiket. */
    public static function svg(string $teks): string
    {
        $m = self::matriks($teks);
        $n = count($m) + 8;
        $d = '';
        foreach ($m as $y => $baris) {
            foreach ($baris as $x => $g) {
                if ($g) {
                    $d .= 'M' . ($x + 4) . ' ' . ($y + 4) . 'h1v1h-1z';
                }
            }
        }

        return '<svg id="imgQR" class="qr" viewBox="0 0 ' . $n . ' ' . $n . '" role="img" aria-label="QR Code tiket" shape-rendering="crispEdges">'
            . '<rect width="100%" height="100%" fill="#fff"/><path d="' . $d . '" fill="#000"/></svg>';
    }
}
