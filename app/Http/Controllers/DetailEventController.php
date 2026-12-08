<?php

namespace App\Http\Controllers;

use App\Models\Event;

/** P02 - Menampilkan Detail Event. */
class DetailEventController extends Controller
{
    public function show(int $idEvent)
    {
        // q_detail_event; event draft tidak ditampilkan ke publik.
        $ev = Event::denganTerdaftar()->where('status_event', '<>', 'draft')->find($idEvent)
            ?? abort(404, 'Event tidak ditemukan.');
        $kategori = $ev->kategoriDenganTerisi();
        $alasan = $ev->alasanTidakBisaDaftar($kategori);
        [$deskripsi, $fasilitas] = $ev->pecahDeskripsi();

        return view('peserta.detail', compact('ev', 'kategori', 'alasan', 'deskripsi', 'fasilitas'));
    }
}
