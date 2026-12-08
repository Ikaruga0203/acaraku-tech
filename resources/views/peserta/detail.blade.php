@extends('layouts.publik')
@section('judul', $ev->nama_event)
@section('subjudul', '• UTDI Events')
@section('kelas', 'ada-bar')
@section('aksi')
<a class="btn btn-lunak" id="btnKembali" href="{{ route('katalog') }}"><span class="d-only">← Kembali ke Katalog Event</span><span class="m-only">← Kembali</span></a>
@endsection

@php
  $gratis = (float) $kategori->max('harga') == 0;
  $satuKategori = $kategori->count() === 1;
  $m = $ev->tanggal_mulai;
  $waktu = str_replace('• ', '• Pukul ', jadwal($ev->tanggal_mulai, $ev->tanggal_selesai));
@endphp

@section('isi')
<main class="wadah dua-kolom">
  <div>
    @include('partials.flash')
    <section class="hero blok d-only">
      <div class="lencana">@if ($gratis)<span class="hijau">100% BEBAS BIAYA</span>@endif<span>{{ $ev->lokasi }}</span></div>
      <h1>{{ $ev->nama_event }}</h1>
      <p>{{ $waktu }} • {{ $ev->lokasi }}</p>
    </section>
    <section class="kartu isi d-only">
      <h3>Deskripsi &amp; Topik Utama</h3>
      <p>{!! nl2br(e($deskripsi ?: 'Belum ada deskripsi.')) !!}</p>
    </section>
    @if ($fasilitas)
    <section class="kartu isi d-only">
      <h3>Fasilitas &amp; Hak Peserta{{ $gratis ? ' (Bebas Biaya)' : '' }}</h3>
      <ul class="cek">@foreach ($fasilitas as $f)<li>{{ $f }}</li>@endforeach</ul>
    </section>
    @endif

    {{-- Tampilan mobile (High Fidelity DPPL Gambar 3.4) --}}
    <section class="m-only">
      <h1>{{ $ev->nama_event }}</h1>
      <p><strong style="color:var(--p600)">Lokasi: {{ $ev->lokasi }}</strong></p>
      <p class="meta">{{ jadwal($ev->tanggal_mulai, $ev->tanggal_selesai) }}</p>
      @if ($fasilitas)
      <div class="kartu isi">
        <h3>Fasilitas Peserta{{ $gratis ? ' (Bebas Biaya)' : '' }}</h3>
        <ul class="cek">@foreach ($fasilitas as $f)<li>{{ $f }}</li>@endforeach</ul>
      </div>
      @endif
      <div class="kotak-biaya">
        @if ($satuKategori)<strong>Biaya: {{ $gratis ? 'GRATIS (Rp 0)' : rupiah($kategori->first()->harga) }}</strong>
        @else @foreach ($kategori as $k)<strong>{{ $k->nama_kategori }}: {{ rupiah($k->harga) }}</strong>@endforeach @endif
        <span class="sisa">Sisa {{ $ev->sisa_kursi }} kursi dari total {{ $ev->kapasitas }} kapasitas</span>
        @if ($alasan)<p class="meta" style="margin-bottom:0">{{ $alasan }}</p>@endif
      </div>
    </section>
  </div>

  <aside class="kartu isi samping d-only">
    <h3>Status Pendaftaran Peserta</h3>
    @if ($gratis && $satuKategori)
      <p class="status-besar">GRATIS / BEBAS BIAYA</p>
      <h4>Akses Masuk: 1 Tiket {{ $kategori->first()->nama_kategori }}</h4>
      <p class="kecil">Satu tiket berlaku untuk satu orang peserta. Semua peserta mendapatkan akses setara ke seluruh sesi.</p>
    @else
      @foreach ($kategori as $k)
        <div class="tarif">
          <span>{{ $k->nama_kategori }}<small>Satu tiket berlaku untuk satu peserta</small></span>
          <strong class="{{ (float) $k->harga == 0 ? 'gratis' : '' }}">{{ rupiah($k->harga) }}</strong>
        </div>
      @endforeach
    @endif
    <h4>Ketersediaan Kursi:</h4>
    <p class="sisa">Sisa {{ $ev->sisa_kursi }} kursi dari total {{ $ev->kapasitas }} kapasitas {{ preg_replace('/^Ruang Presentasi/', 'Ruang', $ev->lokasi) }}</p>
    <progress max="{{ $ev->kapasitas }}" value="{{ $ev->jumlah_terdaftar }}"></progress>
    <p class="meta">{{ $ev->jumlah_terdaftar }} peserta telah terdaftar</p>
    @if ($alasan)
      <div class="pesan info">{{ $alasan }}</div>
      <button class="btn btn-utama penuh" id="btnDaftar" disabled>Daftar Seminar Sekarang</button>
    @else
      <a class="btn btn-utama penuh" id="btnDaftar" href="{{ route('registrasi', $ev->id_event) }}">Daftar Seminar Sekarang{{ $gratis ? ' (Gratis)' : '' }}</a>
    @endif
  </aside>
</main>

<div class="bar-bawah m-only">
  @if ($alasan)
    <button class="btn btn-utama penuh" id="btnDaftarMobile" disabled>Daftar Sekarang</button>
  @else
    <a class="btn btn-utama penuh" id="btnDaftarMobile" href="{{ route('registrasi', $ev->id_event) }}">Daftar Sekarang{{ $gratis ? ' (Gratis)' : '' }}</a>
  @endif
</div>
@endsection
