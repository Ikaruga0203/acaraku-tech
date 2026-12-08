<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validasi formulir tambah/ubah event (DPPL 3.2.6.5, aturan CHECK pada tabel event/kategori_tiket). */
class EventRequest extends FormRequest
{
    private const WAKTU = 'date_format:Y-m-d\TH:i';

    public function rules(): array
    {
        return [
            'nama_event'      => ['required', 'string', 'max:150'],
            'deskripsi'       => ['nullable', 'string', 'max:65000'],
            'lokasi'          => ['required', 'string', 'max:200'],
            'kapasitas'       => ['required', 'integer', 'min:1', 'max:1000000'],
            'tanggal_mulai'   => ['required', self::WAKTU],
            'tanggal_selesai' => ['required', self::WAKTU, 'after_or_equal:tanggal_mulai'],
            'buka_daftar'     => ['required', self::WAKTU],
            'tutup_daftar'    => ['required', self::WAKTU, 'after:buka_daftar'],
            'status_event'    => ['required', Rule::in(['draft', 'aktif', 'ditutup', 'dibatalkan'])],
            'kategori'        => ['required', 'array', 'min:1'],
            'kategori.*.id'   => ['nullable', 'integer'],
            'kategori.*.nama' => ['required', 'string', 'max:80', 'distinct:ignore_case'],
            'kategori.*.harga' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'kategori.*.kuota' => ['required', 'integer', 'min:1', 'max:1000000'],
        ];
    }

    public function messages(): array
    {
        // DPPL 3.2.6.7: "[Label] tidak valid." untuk semua aturan pada field event.
        $pesan = [];
        $aturan = ['required', 'string', 'max', 'min', 'integer', 'numeric', 'date_format', 'after', 'after_or_equal', 'in'];
        foreach (['nama_event', 'deskripsi', 'lokasi', 'kapasitas', 'tanggal_mulai', 'tanggal_selesai', 'buka_daftar',
                  'tutup_daftar', 'status_event', 'kategori.*.harga', 'kategori.*.kuota', 'kategori.*.id'] as $f) {
            foreach ($aturan as $r) {
                $pesan["$f.$r"] = ':attribute tidak valid.';
            }
        }
        foreach (['required', 'min', 'array'] as $r) {
            $pesan["kategori.$r"] = 'Kategori tiket tidak valid. Minimal satu kategori.';
        }
        foreach (['required', 'string', 'max', 'distinct'] as $r) {
            $pesan["kategori.*.nama.$r"] = 'Nama Kategori tidak valid (wajib diisi dan unik).';
        }

        return $pesan;
    }

    public function attributes(): array
    {
        return [
            'nama_event' => 'Nama Event', 'deskripsi' => 'Deskripsi', 'lokasi' => 'Lokasi', 'kapasitas' => 'Kapasitas',
            'tanggal_mulai' => 'Waktu Mulai', 'tanggal_selesai' => 'Waktu Selesai',
            'buka_daftar' => 'Pendaftaran Dibuka', 'tutup_daftar' => 'Pendaftaran Ditutup',
            'status_event' => 'Status', 'kategori' => 'Kategori tiket',
            'kategori.*.nama' => 'Nama Kategori', 'kategori.*.harga' => 'Harga', 'kategori.*.kuota' => 'Kuota',
            'kategori.*.id' => 'Kategori',
        ];
    }
}
