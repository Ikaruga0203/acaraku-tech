<?php

// Fungsi bantu tampilan (format WIB, bahasa Indonesia). Dimuat lewat "autoload.files" di composer.json.

use Carbon\Carbon;
use Illuminate\Support\Facades\URL;

if (! function_exists('tgl')) {
    function tgl($waktu): string
    {
        $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
                  'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $t = Carbon::parse($waktu);

        return $t->day . ' ' . $bulan[$t->month] . ' ' . $t->year;
    }
}

if (! function_exists('hari')) {
    function hari($waktu): string
    {
        return ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'][Carbon::parse($waktu)->dayOfWeek];
    }
}

if (! function_exists('jadwal')) {
    function jadwal($mulai, $selesai = null): string
    {
        $m = Carbon::parse($mulai);
        $s = hari($m) . ', ' . tgl($m) . ' • ' . $m->format('H.i');
        if ($selesai !== null) {
            $e = Carbon::parse($selesai);
            $s .= ' – ';
            if ($m->toDateString() !== $e->toDateString()) {
                $s .= tgl($e) . ' ';
            }
            $s .= $e->format('H.i');
        }

        return $s . ' WIB';
    }
}

if (! function_exists('rupiah')) {
    function rupiah($n): string
    {
        return (float) $n == 0.0 ? 'GRATIS' : 'Rp ' . number_format((float) $n, 0, ',', '.');
    }
}

if (! function_exists('pola_like')) {
    /** Karakter wildcard dari pengguna di-escape agar dicari apa adanya (pakai ESCAPE '!'). */
    function pola_like(string $kata): string
    {
        return '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $kata) . '%';
    }
}

if (! function_exists('url_tiket')) {
    /** Tautan tiket ditandatangani (signed URL) agar tiket orang lain tidak bisa dibuka dengan menebak id. */
    function url_tiket(int $idTiket, string $rute = 'tiket.show'): string
    {
        return URL::signedRoute($rute, ['tiket' => $idTiket]);
    }
}
