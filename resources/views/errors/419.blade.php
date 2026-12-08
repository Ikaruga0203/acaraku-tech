@extends('layouts.publik')
@section('judul', 'Sesi berakhir')
@section('aksi')<a class="btn btn-lunak" href="{{ route('katalog') }}">Katalog Event</a>@endsection
@section('isi')
<main class="wadah"><div class="pesan galat">Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.</div></main>
@endsection
