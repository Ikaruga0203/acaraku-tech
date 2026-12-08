<?php

use App\Models\Admin;

/*
 | Autentikasi acaraku.tech: hanya ada satu jenis akun, yaitu admin/penyelenggara event
 | (tabel `admin`, DPPL P05). Tidak ada tabel users bawaan Laravel.
 */
return [

    'defaults' => [
        'guard' => 'admin',
    ],

    'guards' => [
        'admin' => [
            'driver' => 'session',
            'provider' => 'admins',
        ],
    ],

    'providers' => [
        'admins' => [
            'driver' => 'eloquent',
            'model' => Admin::class,
        ],
    ],

    'passwords' => [],

    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),

];
