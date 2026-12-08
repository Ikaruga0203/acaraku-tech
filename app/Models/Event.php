<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Collection;

/** Tabel event (DPPL 3.1.2). */
class Event extends Model
{
    protected $table = 'event';
    protected $primaryKey = 'id_event';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'datetime',
            'tanggal_selesai' => 'datetime',
            'buka_daftar' => 'datetime',
            'tutup_daftar' => 'datetime',
            'kapasitas' => 'integer',
        ];
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'id_admin', 'id_admin');
    }

    public function kategori(): HasMany
    {
        return $this->hasMany(KategoriTiket::class, 'id_event', 'id_event');
    }

    public function peserta(): HasMany
    {
        return $this->hasMany(Peserta::class, 'id_event', 'id_event');
    }

    public function tiket(): HasManyThrough
    {
        return $this->hasManyThrough(Tiket::class, Peserta::class, 'id_event', 'id_peserta', 'id_event', 'id_peserta');
    }

    /** Sisa kuota tidak disimpan, tetapi dihitung dari jumlah tiket yang tidak dibatalkan (DPPL 2.2). */
    public function scopeDenganTerdaftar(Builder $q): Builder
    {
        return $q->withCount(['tiket as jumlah_terdaftar' => fn ($t) => $t->where('tiket.status_tiket', '<>', 'dibatalkan')]);
    }

    public function getSisaKursiAttribute(): int
    {
        return max(0, (int) $this->kapasitas - (int) $this->jumlah_terdaftar);
    }

    /** Kategori beserta jumlah kursi terisi per kategori. */
    public function kategoriDenganTerisi(): Collection
    {
        return $this->kategori()
            ->withCount(['peserta as terisi' => fn ($p) => $p->whereHas('tiket', fn ($t) => $t->where('status_tiket', '<>', 'dibatalkan'))])
            ->orderBy('id_kategori')
            ->get();
    }

    /** P02-A1: null bila pendaftaran bisa dilakukan, selain itu pesan alasannya. */
    public function alasanTidakBisaDaftar(Collection $kategori): ?string
    {
        $sekarang = now();
        if ($this->status_event !== 'aktif' || $sekarang->gt($this->tutup_daftar)) {
            return 'Pendaftaran untuk event ini telah ditutup.';
        }
        if ($sekarang->lt($this->buka_daftar)) {
            return 'Pendaftaran akan dibuka pada ' . tgl($this->buka_daftar) . ' ' . $this->buka_daftar->format('H.i') . ' WIB.';
        }
        $adaKuota = $kategori->contains(fn ($k) => $k->terisi < $k->kuota);
        if ($this->sisa_kursi <= 0 || ! $adaKuota) {
            return 'Mohon maaf, kursi sudah penuh.';
        }

        return null;
    }

    /**
     * Baris pertama deskripsi berformat "<Topik>. Narasumber: <nama>" (belum ada kolomnya di DB,
     * DPPL 3.2.1.5 "perlu keputusan tim"). Mengembalikan [topik, narasumber] atau [null, null].
     */
    public function topikDanNarasumber(): array
    {
        $baris = trim(strtok((string) $this->deskripsi, "\r\n") ?: '');
        if (preg_match('/^(.+?)\.\s*Narasumber:\s*(.+?)\.?$/u', $baris, $m)) {
            return [trim($m[1]), trim($m[2])];
        }

        return [null, null];
    }

    /** Kelas warna sampul kartu event menurut topiknya (Cloud, UI/UX, Cyber, Career). */
    public function warnaTopik(): string
    {
        $topik = (string) ($this->topikDanNarasumber()[0] ?? '');

        return match (true) {
            stripos($topik, 'cloud') !== false => 'biru',
            stripos($topik, 'ui') !== false => 'indigo',
            stripos($topik, 'cyber') !== false => 'hijau',
            stripos($topik, 'career') !== false => 'jingga',
            default => ['biru', 'indigo', 'hijau', 'jingga'][$this->id_event % 4],
        };
    }

    /** Baris berawalan "- " pada deskripsi ditampilkan sebagai daftar fasilitas. */
    public function pecahDeskripsi(): array
    {
        $isi = [];
        $fasilitas = [];
        foreach (preg_split('/\R/', (string) $this->deskripsi) as $i => $baris) {
            if ($i === 0 && $this->topikDanNarasumber()[0] !== null) {
                continue;   // baris topik/narasumber ditampilkan terpisah
            }
            if (str_starts_with($baris, '- ')) {
                $fasilitas[] = substr($baris, 2);
            } else {
                $isi[] = $baris;
            }
        }

        return [trim(implode("\n", $isi)), $fasilitas];
    }
}
