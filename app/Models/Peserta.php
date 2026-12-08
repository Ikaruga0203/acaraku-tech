<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Tabel peserta (DPPL 3.1.4): satu baris = satu pendaftaran. */
class Peserta extends Model
{
    protected $table = 'peserta';
    protected $primaryKey = 'id_peserta';
    public $timestamps = false;

    protected $fillable = ['id_event', 'id_kategori', 'nama_lengkap', 'email', 'no_whatsapp', 'institusi', 'nim_nik', 'waktu_registrasi'];

    protected function casts(): array
    {
        return ['waktu_registrasi' => 'datetime'];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'id_event', 'id_event');
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriTiket::class, 'id_kategori', 'id_kategori');
    }

    public function tiket(): HasOne
    {
        return $this->hasOne(Tiket::class, 'id_peserta', 'id_peserta');
    }
}
