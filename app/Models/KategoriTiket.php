<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Tabel kategori_tiket (DPPL 3.1.3). */
class KategoriTiket extends Model
{
    protected $table = 'kategori_tiket';
    protected $primaryKey = 'id_kategori';
    public $timestamps = false;

    protected $fillable = ['id_event', 'nama_kategori', 'harga', 'kuota'];

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'id_event', 'id_event');
    }

    public function peserta(): HasMany
    {
        return $this->hasMany(Peserta::class, 'id_kategori', 'id_kategori');
    }
}
