<?php

namespace App\Services;

use App\Models\Event;
use App\Models\KategoriTiket;
use App\Models\Peserta;
use App\Models\Tiket;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/** P03-A1: simpan pendaftaran dan terbitkan tiket (satu transaksi, kuota dikunci). */
class RegistrasiService
{
    /**
     * @param  array  $d  nama_lengkap, email, no_whatsapp, institusi, nim_nik, id_kategori (sudah tervalidasi)
     * @throws DomainException berisi pesan layar bila pendaftaran ditolak
     */
    public function daftar(int $idEvent, array $d): Tiket
    {
        try {
            return DB::transaction(function () use ($idEvent, $d) {
                // Kunci baris event/kategori (SELECT ... FOR UPDATE) agar penghitungan kuota tidak balapan.
                $event = Event::whereKey($idEvent)->lockForUpdate()->first();
                $kategori = KategoriTiket::where('id_kategori', $d['id_kategori'])
                    ->where('id_event', $idEvent)->lockForUpdate()->first();
                $sekarang = now();

                if (! $event || ! $kategori || $event->status_event !== 'aktif'
                    || $sekarang->lt($event->buka_daftar) || $sekarang->gt($event->tutup_daftar)) {
                    throw new DomainException('Pendaftaran untuk event ini tidak sedang dibuka.');
                }

                $hitung = Tiket::query()
                    ->join('peserta', 'peserta.id_peserta', '=', 'tiket.id_peserta')
                    ->where('tiket.status_tiket', '<>', 'dibatalkan')
                    ->where('peserta.id_event', $idEvent);
                $terisi = (clone $hitung)->count();
                $terisiKategori = (clone $hitung)->where('peserta.id_kategori', $d['id_kategori'])->count();
                if ($terisi >= $event->kapasitas || $terisiKategori >= $kategori->kuota) {
                    throw new DomainException('Maaf, kuota event sudah penuh.');
                }

                $email = mb_strtolower($d['email']);
                if (Peserta::where('id_event', $idEvent)->where('email', $email)->exists()) {
                    throw new DomainException('Email ini sudah terdaftar pada event ini.');
                }

                $peserta = Peserta::create([
                    'id_event'         => $idEvent,
                    'id_kategori'      => $d['id_kategori'],
                    'nama_lengkap'     => $d['nama_lengkap'],
                    'email'            => $email,
                    'no_whatsapp'      => str_replace(' ', '', $d['no_whatsapp']),
                    'institusi'        => ($d['institusi'] ?? null) ?: null,
                    'nim_nik'          => ($d['nim_nik'] ?? null) ?: null,
                    'waktu_registrasi' => $sekarang,
                ]);

                // kode_tiket = EVT + id_event (2 digit) + '-' + nomor urut 6 digit per event
                $terakhir = Tiket::query()
                    ->join('peserta', 'peserta.id_peserta', '=', 'tiket.id_peserta')
                    ->where('peserta.id_event', $idEvent)
                    ->orderByRaw('LENGTH(tiket.kode_tiket) DESC')
                    ->orderByDesc('tiket.kode_tiket')
                    ->value('tiket.kode_tiket');
                $urut = $terakhir ? (int) substr($terakhir, strrpos($terakhir, '-') + 1) + 1 : 1;

                return Tiket::create([
                    'id_peserta'   => $peserta->id_peserta,
                    'kode_tiket'   => sprintf('EVT%02d-%06d', $idEvent, $urut),
                    'qr_token'     => bin2hex(random_bytes(32)),   // 64 heksadesimal (32 byte) acak aman
                    'status_tiket' => 'aktif',
                    'status_email' => 'pending',
                    'waktu_terbit' => $sekarang,
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            // Pengaman terakhir bila dua permintaan dengan email yang sama lolos bersamaan.
            throw new DomainException('Email ini sudah terdaftar pada event ini.');
        }
    }
}
