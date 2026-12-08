<?php

namespace App\Support;

use App\Models\Tiket;

/** P04-A2: menyusun e-tiket PDF (tanpa pustaka luar) dari data tiket. */
final class PdfTiket
{
    public static function buat(Tiket $tiket): string
    {
        $tiket->loadMissing(['peserta.event', 'peserta.kategori']);
        $p = $tiket->peserta;
        $t = [
            'nama_event'      => $p->event->nama_event,
            'lokasi'          => $p->event->lokasi,
            'tanggal_mulai'   => $p->event->tanggal_mulai,
            'tanggal_selesai' => $p->event->tanggal_selesai,
            'nama_lengkap'    => $p->nama_lengkap,
            'institusi'       => $p->institusi,
            'nama_kategori'   => $p->kategori->nama_kategori,
            'harga'           => $p->kategori->harga,
            'kode_tiket'      => $tiket->kode_tiket,
            'qr_token'        => $tiket->qr_token,
        ];

        $W = 595; $H = 340;
        $isi = '';
        $warna = fn(string $hex) => implode(' ', array_map(fn($h) => sprintf('%.3f', hexdec($h) / 255), str_split($hex, 2)));
        $kotak = function ($x, $y, $w, $h, $hex) use (&$isi, $warna, $H) {
            $isi .= sprintf("%s rg %.2f %.2f %.2f %.2f re f\n", $warna($hex), $x, $H - $y - $h, $w, $h);
        };
        $teks = function ($x, $y, $s, $ukuran = 11, $tebal = false, $hex = '334155') use (&$isi, $warna, $H) {
            $s = mb_convert_encoding(str_replace(['•', '–'], ['-', '-'], $s), 'Windows-1252', 'UTF-8');
            $s = str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', ' ', ' '], $s);
            $isi .= sprintf("BT /%s %d Tf %s rg %.2f %.2f Td (%s) Tj ET\n",
                $tebal ? 'F2' : 'F1', $ukuran, $warna($hex), $x, $H - $y, $s);
        };
        // Pemenggalan baris sederhana berdasarkan jumlah karakter.
        $bungkus = fn(string $s, int $maks) => explode("\n", wordwrap($s, $maks, "\n", true));

        $kotak(0, 0, $W, $H, 'FFFFFF');
        $kotak(0, 0, $W, 46, '2563EB');
        $teks(24, 29, 'acaraku.tech  |  E-TIKET RESMI UTDI', 13, true, 'FFFFFF');
        $teks(438, 29, 'TERKONFIRMASI - ' . ((float) $t['harga'] == 0 ? 'GRATIS' : rupiah($t['harga'])), 9, true, 'FFFFFF');
        $kotak(390, 46, $W - 390, $H - 46, '0F172A');

        $y = 76;
        foreach (array_slice($bungkus($t['nama_event'], 38), 0, 4) as $b) {
            $teks(24, $y, $b, 15, true, '0F172A');
            $y += 19;
        }
        $y += 8;
        $data = [
            'Nama Peserta' => $t['nama_lengkap'],
            'Institusi'    => $t['institusi'] ?: '-',
            'Kategori'     => $t['nama_kategori'],
            'Waktu'        => jadwal($t['tanggal_mulai'], $t['tanggal_selesai']),
            'Lokasi'       => $t['lokasi'],
        ];
        foreach ($data as $label => $nilai) {
            $teks(24, $y, $label, 9, false, '64748B');
            foreach (array_slice($bungkus($nilai, 46), 0, 2) as $b) {
                $teks(108, $y, $b, 10, true);
                $y += 14;
            }
            $y += 6;
        }

        $teks(436, 76, 'KODE VALIDASI CHECK-IN', 9, true, 'FFFFFF');
        $m = QrCode::matriks($t['qr_token']);
        $n = count($m);
        $sisi = 150; $mod = $sisi / ($n + 8); $x0 = 417; $y0 = 92;
        $kotak($x0, $y0, $sisi, $sisi, 'FFFFFF');
        foreach ($m as $by => $baris) {
            foreach ($baris as $bx => $g) {
                if ($g) $kotak($x0 + ($bx + 4) * $mod, $y0 + ($by + 4) * $mod, $mod + 0.05, $mod + 0.05, '000000');
            }
        }
        $teks(449, 270, $t['kode_tiket'], 13, true, 'FFFFFF');
        $teks(420, 298, 'Tunjukkan QR Code ini di meja registrasi', 8, false, 'CBD5E1');

        $obj = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 $W $H] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
            '<< /Length ' . strlen($isi) . " >>\nstream\n" . $isi . "endstream",
        ];
        $pdf = "%PDF-1.4\n";
        $offset = [];
        foreach ($obj as $i => $o) {
            $offset[] = strlen($pdf);
            $pdf .= ($i + 1) . " 0 obj\n$o\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 " . (count($obj) + 1) . "\n0000000000 65535 f \n";
        foreach ($offset as $o) $pdf .= sprintf("%010d 00000 n \n", $o);
        return $pdf . "trailer\n<< /Size " . (count($obj) + 1) . " /Root 1 0 R >>\nstartxref\n$xref\n%%EOF\n";
    }
}
