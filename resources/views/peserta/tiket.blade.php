@extends('layouts.publik')
@section('judul', 'Konfirmasi E-Tiket')
@section('subjudul', 'Konfirmasi Tiket Resmi')
@section('aksi')<a class="btn btn-lunak" id="btnKatalog" href="{{ route('katalog') }}"><span class="d-only">Katalog Event</span><span class="m-only">Selesai</span></a>@endsection

@php
  $p = $t->peserta; $ev = $p->event; $kat = $p->kategori;
@endphp

@section('isi')
<main class="wadah sempit tengah">
  @include('partials.flash')
  <h1 class="sukses-judul">Pendaftaran Sukses Dikonfirmasi!</h1>
  @if ($t->status_email === 'terkirim')
    <p class="meta">File PDF telah dikirim ke {{ $p->email }}.</p>
    @if (config('mail.default') === 'eml')
      <p class="meta"><em>Mode simulasi: email disimpan di folder storage/app/mail, tidak benar-benar terkirim.</em></p>
    @endif
  @else
    <div class="pesan galat">E-tiket belum terkirim ke email. Silakan unduh tiket secara langsung.</div>
  @endif

  <article class="tiket">
    <header><span>UNIVERSITAS TEKNOLOGI DIGITAL INDONESIA • E-TIKET RESMI</span>
      <span>TERKONFIRMASI • {{ (float) $kat->harga == 0 ? 'BEBAS BIAYA' : rupiah($kat->harga) }}</span></header>
    <div class="tiket-isi">
      <div class="tiket-data">
        <h2>{{ $ev->nama_event }}</h2>
        <dl>
          <dt>Nama Peserta</dt><dd>{{ $p->nama_lengkap }}</dd>
          <dt>Institusi</dt><dd>{{ $p->institusi ?: '-' }}</dd>
          <dt>Lokasi</dt><dd>{{ $ev->lokasi }}</dd>
          <dt>Waktu</dt><dd>{{ jadwal($ev->tanggal_mulai, $ev->tanggal_selesai) }}</dd>
          <dt>Kategori</dt><dd>{{ $kat->nama_kategori }}</dd>
          <dt>Kode Tiket</dt><dd>{{ $t->kode_tiket }}</dd>
        </dl>
      </div>
      <div class="tiket-qr">
        <p>KODE VALIDASI CHECK-IN</p>
        {!! \App\Support\QrCode::svg($t->qr_token) !!}
        <strong>{{ $t->kode_tiket }}</strong>
        <small>Tunjukkan QR Code ini di meja registrasi</small>
      </div>
    </div>
  </article>

  <div class="aksi">
    <a class="btn btn-utama" id="btnUnduh" href="{{ url_tiket($t->id_tiket, 'tiket.unduh') }}">Unduh E-Tiket (PDF)</a>
    <form method="post" action="{{ url_tiket($t->id_tiket, 'tiket.kirim') }}">
      @csrf
      <button class="btn btn-lunak" id="btnKirimUlang">Kirim Ulang ke Email</button>
    </form>
  </div>
</main>
@endsection
