<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegistrasiRequest;
use App\Models\Event;
use App\Services\RegistrasiService;
use App\Services\TiketMailer;
use DomainException;
use Illuminate\Support\Facades\Log;
use Throwable;

/** P03 - Registrasi Peserta dan Penerbitan Tiket. */
class RegistrasiController extends Controller
{
    public function create(int $idEvent)
    {
        $ev = Event::denganTerdaftar()->where('status_event', '<>', 'draft')->find($idEvent)
            ?? abort(404, 'Event tidak ditemukan.');
        $kategori = $ev->kategoriDenganTerisi();

        if ($alasan = $ev->alasanTidakBisaDaftar($kategori)) {
            return redirect()->route('event.detail', $idEvent)->with('flash', ['galat', $alasan]);
        }

        return view('peserta.registrasi', compact('ev', 'kategori'));
    }

    public function store(RegistrasiRequest $request, int $idEvent, RegistrasiService $registrasi, TiketMailer $mailer)
    {
        Event::where('status_event', '<>', 'draft')->find($idEvent) ?? abort(404, 'Event tidak ditemukan.');

        try {
            $tiket = $registrasi->daftar($idEvent, $request->validated());   // P03-A1
        } catch (DomainException $e) {
            return back()->withInput()->with('pesan_galat', $e->getMessage());
        } catch (Throwable $e) {
            Log::error($e);
            return back()->withInput()->with('pesan_galat', 'Pendaftaran gagal diproses, silakan coba lagi.');
        }

        $mailer->kirim($tiket);   // P04-A1

        return redirect()->to(url_tiket($tiket->id_tiket));
    }
}
