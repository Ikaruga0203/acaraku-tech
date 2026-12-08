@extends('layouts.app')
@section('judul', 'Login Admin')
@section('kelas', 'auth')

@section('badan')
<div class="auth-gambar"><h1>UTDI Events</h1><p>Panel pengelolaan event kampus</p></div>
<main class="auth-form">
  <a class="kembali" id="btnKembali" href="{{ route('katalog') }}">← Kembali</a>
  <form method="post" action="{{ route('admin.login.proses') }}" novalidate>
    <h2>ACARAKU.TECH</h2>
    <p class="meta">Masuk sebagai Admin</p>
    @include('partials.flash')
    @csrf
    <label for="txtIdentitas">Username atau Email</label>
    <input id="txtIdentitas" name="identitas" value="{{ old('identitas') }}" autocomplete="username" required autofocus>
    <label for="txtSandi">Kata Sandi</label>
    <input id="txtSandi" name="password" type="password" autocomplete="current-password" required>
    <button class="btn btn-utama penuh" id="btnMasuk">Masuk</button>
    <p class="meta">Belum punya akun? <a href="{{ route('admin.daftar') }}">Daftar akun admin</a></p>
  </form>
</main>
@endsection
