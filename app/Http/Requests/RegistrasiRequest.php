<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validasi form registrasi peserta (DPPL 3.2.3.5 dan pesan layar 3.2.3.7). */
class RegistrasiRequest extends FormRequest
{
    public function rules(): array
    {
        $idEvent = (int) $this->route('id_event');

        return [
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'email'        => ['required', 'string', 'max:100', 'email:filter'],
            'no_whatsapp'  => ['required', 'string', 'regex:/^\+?[0-9 \-]+$/D', function ($attr, $value, $fail) {
                $digit = preg_replace('/\D/', '', (string) $value);
                if (strlen($digit) < 9 || strlen($digit) > 15 || strlen(str_replace(' ', '', (string) $value)) > 20) {
                    $fail('Nomor WhatsApp tidak valid.');
                }
            }],
            'institusi'    => ['nullable', 'string', 'max:100'],
            'nim_nik'      => ['nullable', 'string', 'regex:#^[A-Za-z0-9/]{1,30}$#D'],
            'id_kategori'  => ['required', Rule::exists('kategori_tiket', 'id_kategori')->where('id_event', $idEvent)],
            'komitmen'     => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'required'              => ':attribute wajib diisi.',
            'nama_lengkap.max'      => 'Nama Lengkap maksimal 100 karakter.',
            'email.max'             => 'Format email tidak valid.',
            'email.email'           => 'Format email tidak valid.',
            'no_whatsapp.regex'     => 'Nomor WhatsApp tidak valid.',
            'institusi.max'         => 'Asal Institusi maksimal 100 karakter.',
            'nim_nik.regex'         => 'NIM / NIK hanya boleh huruf, angka, dan tanda / (maks. 30).',
            'id_kategori.required'  => 'Kategori tiket wajib diisi.',
            'id_kategori.exists'    => 'Kategori tiket wajib diisi.',
            'komitmen.accepted'     => 'Komitmen hadir wajib dicentang.',
        ];
    }

    public function attributes(): array
    {
        return [
            'nama_lengkap' => 'Nama Lengkap',
            'email'        => 'Alamat Email Aktif',
            'no_whatsapp'  => 'Nomor WhatsApp',
        ];
    }
}
