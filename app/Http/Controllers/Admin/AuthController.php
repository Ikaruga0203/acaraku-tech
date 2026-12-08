<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\DaftarAdminRequest;
use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/** P05 - Autentikasi Admin (P05-A1 pendaftaran akun, P05-A2 verifikasi login). */
class AuthController extends Controller
{
    public function formLogin()
    {
        if (Auth::guard('admin')->check()) {
            return redirect()->route('admin.event.index');
        }

        return view('admin.login');
    }

    public function login(Request $request)
    {
        $identitas = trim((string) $request->input('identitas'));
        $sandi = is_string($request->input('password')) ? $request->input('password') : '';

        if ($identitas === '') {
            return back()->withInput()->with('pesan_galat', 'Username atau Email wajib diisi.');
        }
        if ($sandi === '') {
            return back()->withInput()->with('pesan_galat', 'Kata Sandi wajib diisi.');
        }

        // Membatasi percobaan tebak sandi (pengganti usleep pada versi PHP native).
        $kunci = 'login-admin|' . $request->ip();
        if (RateLimiter::tooManyAttempts($kunci, 10)) {
            $detik = RateLimiter::availableIn($kunci);
            return back()->withInput()->with('pesan_galat', "Terlalu banyak percobaan. Coba lagi dalam $detik detik.");
        }

        // Login memakai username ATAU email.
        $admin = Admin::where('username', $identitas)->orWhere('email', mb_strtolower($identitas))->first();
        if ($admin && Hash::check($sandi, $admin->password_hash)) {
            RateLimiter::clear($kunci);
            Auth::guard('admin')->login($admin);
            $request->session()->regenerate();

            return redirect()->route('admin.event.index');
        }

        RateLimiter::hit($kunci, 60);

        return back()->withInput()->with('pesan_galat', 'Akun atau kata sandi salah.');
    }

    public function formDaftar()
    {
        return view('admin.daftar');
    }

    public function daftar(DaftarAdminRequest $request)
    {
        $d = $request->validated();
        // Username diturunkan dari bagian depan email (DPPL 3.2.5.5).
        $username = mb_substr(strstr($d['email'], '@', true) ?: '', 0, 50);

        if (Admin::where('email', $d['email'])->orWhere('username', $username)->exists()) {
            return back()->withInput()->with('pesan_galat', 'Email atau username sudah terdaftar.');
        }

        Admin::create([
            'nama_lengkap'  => $d['nama_lengkap'],
            'username'      => $username,
            'email'         => $d['email'],
            'password_hash' => Hash::make($d['password']),
        ]);

        return redirect()->route('admin.login')
            ->with('flash', ['sukses', 'Akun berhasil dibuat, silakan masuk. Username Anda: ' . $username]);
    }

    public function logout(Request $request)
    {
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('flash', ['sukses', 'Anda telah keluar.']);
    }
}
