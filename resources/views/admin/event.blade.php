@extends('layouts.admin')
@section('judul', 'Manajemen Event')

@section('isi')
  <div class="kepala-admin"><h1>Daftar Agenda Kegiatan Ruang Presentasi UTDI</h1><span>{{ auth('admin')->user()->nama_lengkap }}</span></div>
  <section class="metrik">
    <div class="kartu m-biru"><span>Event Aktif</span><strong>{{ $aktif }} Agenda</strong><small>{{ $semuaGratis && $aktif === $totalEvent ? 'Semua Terbuka & Bebas Biaya' : 'Dari ' . $totalEvent . ' event' }}</small></div>
    <div class="kartu m-hijau"><span>Total Pendaftar Terkonfirmasi</span><strong>{{ $pendaftar }} Peserta</strong><small>Dari {{ $totalEvent }} Event Terjadwal</small></div>
    <div class="kartu m-kuning"><span>Lokasi Utama</span><strong>{{ $lokasi->lokasi ?? '-' }}</strong><small>{{ $lokasi ? 'Kapasitas ' . (int) $lokasi->kap . ' Kursi' : 'Belum ada event' }}</small></div>
  </section>

  <div class="alat">
    <form method="get"><input type="search" id="txtCari" name="kata_kunci" maxlength="100" value="{{ $kata }}" placeholder="Cari nama kegiatan..." aria-label="Cari nama kegiatan"></form>
    <div class="aksi">
      <a class="btn btn-lunak" id="btnEksporSemua" href="{{ route('admin.ekspor') }}">Ekspor Data Peserta (CSV)</a>
      <a class="btn btn-utama" id="btnBuatAgenda" href="{{ route('admin.event.create') }}">+ Buat Agenda Baru</a>
    </div>
  </div>

  <div class="kartu tabel-bungkus">
    <table class="tabel">
      <thead><tr><th>Nama Event</th><th>Lokasi &amp; Jadwal</th><th>Kapasitas</th><th>Terdaftar</th><th>Status</th><th>Aksi</th></tr></thead>
      <tbody>
      @foreach ($daftar as $ev)
        @php [$teks, $w] = $label[$ev->status_event]; @endphp
        <tr>
          <td data-l="Nama Event"><strong>{{ $ev->nama_event }}</strong></td>
          <td data-l="Lokasi &amp; Jadwal">{{ $ev->lokasi }}<br><small>{{ jadwal($ev->tanggal_mulai) }}</small></td>
          <td data-l="Kapasitas">{{ $ev->kapasitas }} kursi</td>
          <td data-l="Terdaftar">{{ $ev->jumlah_terdaftar }} Peserta</td>
          <td data-l="Status"><span class="badge {{ $w }}">{{ $teks }}</span></td>
          <td data-l="Aksi"><div class="aksi-baris">
            <a href="{{ route('admin.event.edit', $ev->id_event) }}">Kelola</a>
            <a href="{{ route('admin.ekspor', ['id_event' => $ev->id_event]) }}">Ekspor</a>
            @if ($ev->status_event === 'aktif')
              <form method="post" action="{{ route('admin.event.status') }}" onsubmit="return confirm('Yakin menutup/membatalkan event ini? Peserta tidak dapat mendaftar lagi.')">
                @csrf<input type="hidden" name="id_event" value="{{ $ev->id_event }}">
                <button class="tautan" name="status" value="ditutup">Tutup</button>
                <button class="tautan bahaya" name="status" value="dibatalkan">Batalkan</button>
              </form>
            @endif
          </div></td>
        </tr>
      @endforeach
      @if ($daftar->isEmpty())<tr><td colspan="6">Event tidak ditemukan.</td></tr>@endif
      </tbody>
    </table>
  </div>
@endsection
