<?php

namespace App\Mail;

use App\Models\Tiket;
use App\Support\PdfTiket;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Email konfirmasi pendaftaran + lampiran e-tiket PDF (P04-A1). */
class TiketMail extends Mailable
{
    public function __construct(public Tiket $tiket)
    {
        $this->tiket->loadMissing(['peserta.event', 'peserta.kategori']);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'E-Tiket ' . $this->tiket->kode_tiket . ' - acaraku.tech');
    }

    public function content(): Content
    {
        return new Content(text: 'emails.tiket', with: ['tiket' => $this->tiket]);
    }

    public function attachments(): array
    {
        return [
            Attachment::fromData(fn () => PdfTiket::buat($this->tiket), $this->tiket->kode_tiket . '.pdf')
                ->withMime('application/pdf'),
        ];
    }
}
