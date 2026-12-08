<?php

namespace App\Mail;

use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;

/**
 * Transport "simulasi": email tidak dikirim, tetapi disimpan sebagai berkas .eml
 * (dengan lampiran PDF) sehingga bisa dibuka di Outlook/Thunderbird untuk pemeriksaan.
 */
class EmlTransport extends AbstractTransport
{
    public function __construct(private string $path)
    {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        if (! is_dir($this->path)) {
            mkdir($this->path, 0775, true);
        }
        $subjek = $message->getOriginalMessage()->getHeaders()->get('Subject')?->getBodyAsString() ?? 'email';
        $nama = preg_match('/EVT\d+-\d+/', $subjek, $m) ? $m[0] : 'email';
        file_put_contents($this->path . '/' . $nama . '_' . date('Ymd_His') . '.eml', $message->toString());
    }

    public function __toString(): string
    {
        return 'eml://' . $this->path;
    }
}
