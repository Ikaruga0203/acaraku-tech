@extends('layouts.app')

@section('kelas', 'admin')

@section('badan')
<aside class="sisi">
  <div class="sisi-merek"><span class="d-only">acaraku.tech</span><span class="m-only">Admin UTDI Events</span><small class="d-only">Panel Pengelola Event UTDI</small></div>
  <nav>
    <a class="aktif" href="{{ route('admin.event.index') }}">Manajemen Event</a>
    <span class="nonaktif" title="Di luar lingkup tahap ini (FR-10/FR-11)">Data Peserta &amp; Presensi</span>
    <span class="nonaktif" title="Di luar lingkup tahap ini (FR-10/FR-11)">Rekapitulasi Tiket</span>
    <span class="nonaktif" title="Di luar lingkup tahap ini">Pengaturan Ruangan</span>
    <a class="bawah" id="lnkKatalog" href="{{ route('katalog') }}"><span class="d-only">+ Ke Katalog Publik</span><span class="m-only">Katalog</span></a>
  </nav>
  <form method="post" action="{{ route('admin.logout') }}">
    @csrf<button class="btn btn-gelap penuh" id="btnKeluar">Keluar</button>
  </form>
</aside>
<main class="konten">
  @include('partials.flash')
  @yield('isi')
</main>
@endsection
