@extends('layouts.publik')
@section('judul', 'Katalog Event')
@section('menu')
<nav class="menu d-only" aria-label="Menu utama"><a href="{{ route('katalog') }}">Katalog Event</a><span>Ruang Presentasi UTDI</span><span>Panduan Tiket</span></nav>
@endsection
@section('aksi')
<a class="btn btn-lunak" id="lnkMasukAdmin" href="{{ route('admin.login') }}"><span class="d-only">Masuk Admin</span><span class="m-only">Admin</span></a>
@endsection

@section('isi')
<main class="wadah">
  <section class="hero dengan-badge">
    <div>
      <h1>Agenda Seminar &amp; Workshop Kampus UTDI</h1>
      <p>Seluruh kegiatan diselenggarakan gratis di Ruang Presentasi UTDI. E-Tiket ber-QR Code dikirim otomatis setelah pendaftaran.</p>
    </div>
    @if ($semuaGratis)<span class="badge-lencana">100% BEBAS BIAYA</span>@endif
  </section>
  <section class="judul-mobile m-only">
    <h1>Agenda Kampus UTDI</h1>
    <p>Seminar akademik gratis di Ruang Presentasi UTDI</p>
  </section>

  <div class="alat">
    <form method="get" id="frmCari">
      <input type="search" id="txtCari" name="kata_kunci" maxlength="100" value="{{ $kata }}"
             placeholder="Cari topik seminar atau pembicara..." aria-label="Cari topik seminar atau pembicara">
    </form>
    <nav class="chips" aria-label="Filter topik">
      @php $kelasChip = ['' => 'aktif', 'Cloud' => 'c-cloud', 'UI/UX' => 'c-ui', 'Cyber' => 'c-cyber', 'Career' => 'c-career']; @endphp
      @foreach ($chip as $nilai => $label)
        <a class="chip {{ $kata === (string) $nilai ? 'aktif' : ($nilai === '' ? '' : $kelasChip[$nilai]) }}" href="?kata_kunci={{ urlencode($nilai) }}">{{ $label }}</a>
      @endforeach
    </nav>
  </div>

  <div id="hasil">
  @if ($daftar->isEmpty())
    <div class="pesan info">Event tidak ditemukan. Coba kata kunci lain.</div>
  @else
    <div class="grid">
    @foreach ($daftar as $ev)
      @php [$topik, $narasumber] = $ev->topikDanNarasumber(); $gratis = (float) $ev->harga_max == 0; @endphp
      <article class="kartu event">
        <div class="sampul {{ $ev->warnaTopik() }}">
          <small>{{ mb_strtoupper($topik ?? 'Seminar') }}</small>
          <strong><span class="d-only">{{ $ev->lokasi }}</span><span class="m-only">{{ preg_replace('/^Ruang Presentasi/', 'Ruang', $ev->lokasi) }}</span></strong>
        </div>
        <div class="badan">
          <div class="baris-lencana">
            @if ($gratis)
              <span class="gratis"><span class="d-only">SEMINAR GRATIS</span><span class="m-only">SEMINAR GRATIS (RP 0)</span></span>
            @else
              <span class="gratis">MULAI {{ mb_strtoupper(rupiah($ev->harga_min)) }}</span>
            @endif
            <span class="luring d-only">UTDI LURING</span>
          </div>
          <h2>{{ $ev->nama_event }}</h2>
          @if ($narasumber)<p class="meta narasumber d-only">Narasumber: {{ $narasumber }}</p>@endif
          <p class="meta">{{ jadwal($ev->tanggal_mulai) }}</p>
          @if ($ev->sisa_kursi === 0)
            <p><span class="badge kuning">Kursi Penuh</span></p>
            <button class="btn btn-utama penuh" disabled>Lihat Detail &amp; Daftar</button>
          @else
            <p class="sisa">Sisa {{ $ev->sisa_kursi }} kursi dari {{ $ev->kapasitas }} kapasitas</p>
            <a class="btn btn-utama penuh" href="{{ route('event.detail', $ev->id_event) }}">Lihat Detail &amp; Daftar</a>
          @endif
        </div>
      </article>
    @endforeach
    </div>
  @endif
  </div>
</main>
@endsection

@push('skrip')
<script>
// P01-A1: pencarian saat mengetik
const cari = document.getElementById('txtCari');
let jeda;
cari.addEventListener('input', () => {
  clearTimeout(jeda);
  jeda = setTimeout(async () => {
    const q = cari.value;
    const r = await fetch('{{ route('katalog') }}?kata_kunci=' + encodeURIComponent(q.trim()));
    if (!r.ok || q !== cari.value) return;
    const dok = new DOMParser().parseFromString(await r.text(), 'text/html');
    document.getElementById('hasil').replaceWith(dok.getElementById('hasil'));
  }, 300);
});
</script>
@endpush
