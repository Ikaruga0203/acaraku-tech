<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** P05-A1: validasi pendaftaran akun admin. */
class DaftarAdminRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['email' => mb_strtolower(trim((string) $this->input('email')))]);
    }

    public function rules(): array
    {
        return [
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'email'        => ['required', 'string', 'max:100', 'email:filter'],
            'password'     => ['required', 'string', 'min:8', 'max:72'],
        ];
    }

    public function messages(): array
    {
        return [
            'required'            => ':attribute wajib diisi.',
            'nama_lengkap.max'    => 'Nama Lengkap maksimal 100 karakter.',
            'email.max'           => 'Format email tidak valid.',
            'email.email'         => 'Format email tidak valid.',
            'password.min'        => 'Kata Sandi harus 8–72 karakter.',
            'password.max'        => 'Kata Sandi harus 8–72 karakter.',
        ];
    }

    public function attributes(): array
    {
        return ['nama_lengkap' => 'Nama Lengkap', 'email' => 'Email Aktif', 'password' => 'Kata Sandi'];
    }
}
