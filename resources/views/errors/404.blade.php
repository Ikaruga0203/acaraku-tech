@extends('layouts.publik')
@section('judul', 'Tidak ditemukan')
@section('aksi')<a class="btn btn-lunak" href="{{ route('katalog') }}">Katalog Event</a>@endsection
@section('isi')
<main class="wadah"><div class="pesan galat">{{ $exception->getMessage() ?: 'Halaman tidak ditemukan.' }}</div></main>
@endsection
