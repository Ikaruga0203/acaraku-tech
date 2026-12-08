<?php

namespace App\Services;

use App\Mail\TiketMail;
use App\Models\Tiket;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** P04-A1: kirim e-tiket melalui email dan catat hasilnya pada tiket.status_email. */
class TiketMailer
{
    public function kirim(Tiket $tiket): bool
    {
        $tiket->loadMissing('peserta');
        try {
            Mail::to($tiket->peserta->email)->send(new TiketMail($tiket));
            $ok = true;
        } catch (Throwable $e) {
            Log::error('Email e-tiket gagal: ' . $e->getMessage());
            $ok = false;
        }
        $tiket->update(['status_email' => $ok ? 'terkirim' : 'gagal']);

        return $ok;
    }
}
