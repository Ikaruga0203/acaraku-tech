@extends('layouts.app')

@section('badan')
<header class="nav"><div class="wadah">
  <a class="merek" href="{{ route('katalog') }}"><span class="logo">A</span> acaraku.tech <small>@yield('subjudul', 'UTDI')</small></a>
  @yield('menu')
  @yield('aksi')
</div></header>
@yield('isi')
@endsection
