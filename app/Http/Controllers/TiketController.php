<?php

namespace App\Http\Controllers;

use App\Models\Tiket;
use App\Services\TiketMailer;
use App\Support\PdfTiket;
use Illuminate\Http\Request;

/** P04 - Konfirmasi, Unduh, dan Kirim E-Tiket. Seluruh rute dilindungi signed URL. */
class TiketController extends Controller
{
    private function muat(int $id): Tiket
    {
        return Tiket::lengkap()->find($id) ?? abort(404, 'Tiket tidak ditemukan.');
    }

    public function show(int $tiket)
    {
        return view('peserta.tiket', ['t' => $this->muat($tiket)]);
    }

    public function unduh(int $tiket)   // P04-A2
    {
        $t = $this->muat($tiket);
        $pdf = PdfTiket::buat($t);

        return response($pdf, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $t->kode_tiket . '.pdf"',
            'Content-Length'      => strlen($pdf),
        ]);
    }

    public function kirimUlang(Request $request, int $tiket, TiketMailer $mailer)   // P04-A1
    {
        $t = $this->muat($tiket);
        $kunci = 'kirim_' . $t->id_tiket;

        // Jeda 60 detik agar tombol kirim ulang tidak disalahgunakan.
        if (time() - (int) $request->session()->get($kunci, 0) < 60) {
            $flash = ['info', 'Tunggu 1 menit sebelum mengirim ulang.'];
        } elseif ($mailer->kirim($t)) {
            $request->session()->put($kunci, time());
            $flash = ['sukses', 'E-tiket berhasil dikirim ulang.'];
        } else {
            $flash = ['galat', 'E-tiket belum terkirim ke email. Silakan unduh tiket secara langsung.'];
        }

        return redirect()->to(url_tiket($t->id_tiket))->with('flash', $flash);
    }
}
