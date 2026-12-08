<?php

namespace App\Services;

use App\Models\Event;
use DateTime;
use DomainException;
use Illuminate\Support\Facades\DB;

/** P06-A1: simpan event baru / ubah event beserta kategori tiketnya. */
class EventService
{
    /** Mengubah nilai input datetime-local (Y-m-d\TH:i) menjadi format DATETIME. */
    public static function waktu(string $v): string
    {
        return DateTime::createFromFormat('!Y-m-d\TH:i', $v)->format('Y-m-d H:i:s');
    }

    /**
     * @param  array  $d         data event tervalidasi
     * @param  array  $kategori  [['id' => ..., 'nama' => ..., 'harga' => ..., 'kuota' => ...], ...]
     * @throws DomainException
     */
    public function simpan(?int $id, int $idAdmin, array $d, array $kategori): Event
    {
        return DB::transaction(function () use ($id, $idAdmin, $d, $kategori) {
            $nilai = [
                'nama_event'      => $d['nama_event'],
                'deskripsi'       => $d['deskripsi'] ?: null,
                'tanggal_mulai'   => self::waktu($d['tanggal_mulai']),
                'tanggal_selesai' => self::waktu($d['tanggal_selesai']),
                'lokasi'          => $d['lokasi'],
                'kapasitas'       => (int) $d['kapasitas'],
                'buka_daftar'     => self::waktu($d['buka_daftar']),
                'tutup_daftar'    => self::waktu($d['tutup_daftar']),
                'status_event'    => $d['status_event'],
            ];

            $lama = collect();
            if ($id === null) {
                $event = Event::create($nilai + ['id_admin' => $idAdmin]);
            } else {
                $event = Event::where('id_event', $id)->where('id_admin', $idAdmin)->lockForUpdate()->first()
                    ?? throw new DomainException('Event tidak ditemukan.');
                $lama = $event->kategoriDenganTerisi()->keyBy('id_kategori');
                if ((int) $d['kapasitas'] < $lama->sum('terisi')) {
                    throw new DomainException('Kapasitas tidak boleh lebih kecil dari jumlah peserta terdaftar.');
                }
                $event->update($nilai);
            }

            // Hapus kategori yang dibuang (hanya bila belum punya peserta).
            $dipakai = array_filter(array_map(fn ($k) => (int) ($k['id'] ?? 0), $kategori));
            foreach ($lama as $idKat => $k) {
                if (in_array($idKat, $dipakai, true)) {
                    continue;
                }
                if ($k->peserta()->exists()) {
                    throw new DomainException('Kategori "' . $k->nama_kategori . '" sudah memiliki peserta sehingga tidak dapat dihapus.');
                }
                $k->delete();
            }

            foreach ($kategori as $k) {
                $idKat = (int) ($k['id'] ?? 0);
                if ($idKat && $lama->has($idKat)) {
                    if ((int) $k['kuota'] < $lama[$idKat]->terisi) {
                        throw new DomainException('Kuota "' . $k['nama'] . '" lebih kecil dari jumlah peserta terdaftar.');
                    }
                    $lama[$idKat]->update(['nama_kategori' => $k['nama'], 'harga' => $k['harga'], 'kuota' => (int) $k['kuota']]);
                } else {
                    $event->kategori()->create(['nama_kategori' => $k['nama'], 'harga' => $k['harga'], 'kuota' => (int) $k['kuota']]);
                }
            }

            return $event;
        });
    }
}
