<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\KategoriTiket;
use Illuminate\Http\Request;

/** P01 - Menampilkan Katalog Event. */
class KatalogController extends Controller
{
    public function index(Request $request)
    {
        $kata = $request->query('kata_kunci', '');
        $kata = is_string($kata) ? mb_substr(trim($kata), 0, 100) : '';

        // q_katalog_event
        $daftar = Event::query()
            ->where('status_event', 'aktif')
            ->denganTerdaftar()
            ->withMax('kategori as harga_max', 'harga')
            ->withMin('kategori as harga_min', 'harga')
            ->when($kata !== '', fn ($q) => $q->where(function ($w) use ($kata) {
                $w->whereRaw("nama_event LIKE ? ESCAPE '!'", [pola_like($kata)])
                  ->orWhereRaw("deskripsi LIKE ? ESCAPE '!'", [pola_like($kata)]);
            }))
            ->orderBy('tanggal_mulai')
            ->get();

        $chip = ['' => 'Semua Agenda', 'Cloud' => 'Cloud & AI', 'UI/UX' => 'UI/UX Design',
                 'Cyber' => 'Cyber Security', 'Career' => 'Career Talk'];

        // Badge "100% BEBAS BIAYA": tampil bila tidak ada kategori berbayar pada event aktif.
        $semuaGratis = ! KategoriTiket::where('harga', '>', 0)
            ->whereHas('event', fn ($q) => $q->where('status_event', 'aktif'))->exists();

        return view('peserta.katalog', compact('daftar', 'kata', 'chip', 'semuaGratis'));
    }
}
