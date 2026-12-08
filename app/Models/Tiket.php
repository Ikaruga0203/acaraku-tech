<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Tabel tiket (DPPL 3.1.5): e-tiket ber-QR Code milik satu peserta. */
class Tiket extends Model
{
    protected $table = 'tiket';
    protected $primaryKey = 'id_tiket';
    public $timestamps = false;

    protected $fillable = ['id_peserta', 'kode_tiket', 'qr_token', 'status_tiket', 'status_email', 'waktu_terbit'];

    protected function casts(): array
    {
        return ['waktu_terbit' => 'datetime', 'waktu_checkin' => 'datetime'];
    }

    public function peserta(): BelongsTo
    {
        return $this->belongsTo(Peserta::class, 'id_peserta', 'id_peserta');
    }

    /** q_tiket_peserta: tiket beserta peserta, event, dan kategorinya. */
    public function scopeLengkap($q)
    {
        return $q->with(['peserta.event', 'peserta.kategori']);
    }
}
