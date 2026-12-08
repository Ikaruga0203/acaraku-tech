@extends('layouts.app')
@section('judul', 'Daftar Admin')
@section('kelas', 'auth')

@section('badan')
<div class="auth-gambar"><h1>UTDI Events</h1><p>Panel pengelolaan event kampus</p></div>
<main class="auth-form">
  <a class="kembali" href="{{ route('admin.login') }}">← Kembali</a>
  <form method="post" action="{{ route('admin.daftar.proses') }}" novalidate>
    <h2>ACARAKU.TECH</h2>
    <p class="meta">Daftar akun Admin</p>
    @include('partials.flash')
    @if ($errors->any())<div class="pesan galat" role="alert">{{ $errors->first() }}</div>@endif
    @csrf
    <label for="txtNama">Nama Lengkap</label>
    <input id="txtNama" name="nama_lengkap" maxlength="100" value="{{ old('nama_lengkap') }}" required>
    <label for="txtEmail">Email Aktif</label>
    <input id="txtEmail" name="email" type="email" maxlength="100" value="{{ old('email') }}" required>
    <label for="txtSandi">Kata Sandi (min. 8 karakter)</label>
    <input id="txtSandi" name="password" type="password" minlength="8" autocomplete="new-password" required>
    <button class="btn btn-utama penuh" id="btnDaftar">Daftar</button>
  </form>
</main>
@endsection
