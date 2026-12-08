@extends('layouts.admin')
@section('judul', $id ? 'Ubah Event' : 'Buat Agenda Baru')

@php
  $nilai = fn ($f) => old($f, $d[$f] ?? '');
  $baris = old('kategori', $kategori);
@endphp

@section('isi')
  <h1>{{ $id ? 'Ubah Event' : 'Buat Agenda Baru' }}</h1>
  @foreach (collect($errors->all())->unique() as $g)<div class="pesan galat" role="alert">{{ $g }}</div>@endforeach
  <form method="post" action="{{ $id ? route('admin.event.update', $id) : route('admin.event.store') }}" class="kartu isi form-event">
    @csrf
    @if ($id) @method('PUT') @endif
    <label>Nama Event<input name="nama_event" maxlength="150" value="{{ $nilai('nama_event') }}" required></label>
    <label>Deskripsi (awali baris dengan "- " untuk daftar fasilitas)<textarea name="deskripsi" rows="6">{{ $nilai('deskripsi') }}</textarea></label>
    <div class="kolom">
      <label>Lokasi<input name="lokasi" maxlength="200" value="{{ $nilai('lokasi') }}" required></label>
      <label>Kapasitas<input name="kapasitas" type="number" min="1" value="{{ $nilai('kapasitas') }}" required></label>
      @foreach (['tanggal_mulai' => 'Waktu Mulai (WIB)', 'tanggal_selesai' => 'Waktu Selesai (WIB)', 'buka_daftar' => 'Pendaftaran Dibuka', 'tutup_daftar' => 'Pendaftaran Ditutup'] as $f => $l)
        <label>{{ $l }}<input name="{{ $f }}" type="datetime-local" value="{{ $nilai($f) }}" required></label>
      @endforeach
      <label>Status<select name="status_event" id="selStatus">
        @foreach (['draft' => 'Draft', 'aktif' => 'Aktif (Dibuka)', 'ditutup' => 'Ditutup', 'dibatalkan' => 'Dibatalkan'] as $v => $l)
          <option value="{{ $v }}" @selected($nilai('status_event') === $v)>{{ $l }}</option>
        @endforeach
      </select></label>
    </div>
    <h3>Kategori Tiket</h3>
    <div id="daftarKategori">
      @foreach ($baris as $i => $k)
        <div class="baris-kategori">
          <input type="hidden" name="kategori[{{ $i }}][id]" value="{{ $k['id'] ?? '' }}">
          <label>Nama Kategori<input name="kategori[{{ $i }}][nama]" maxlength="80" value="{{ $k['nama'] ?? '' }}" required></label>
          <label>Harga (Rp)<input name="kategori[{{ $i }}][harga]" type="number" min="0" step="any" value="{{ $k['harga'] ?? '' }}" required></label>
          <label>Kuota<input name="kategori[{{ $i }}][kuota]" type="number" min="1" value="{{ $k['kuota'] ?? '' }}" required></label>
          <button type="button" class="tautan bahaya" onclick="this.parentElement.remove()">Hapus</button>
        </div>
      @endforeach
    </div>
    <template id="tplKategori">
      <div class="baris-kategori">
        <input type="hidden" name="kategori[__i__][id]" value="">
        <label>Nama Kategori<input name="kategori[__i__][nama]" maxlength="80" value="" required></label>
        <label>Harga (Rp)<input name="kategori[__i__][harga]" type="number" min="0" step="any" value="0" required></label>
        <label>Kuota<input name="kategori[__i__][kuota]" type="number" min="1" value="" required></label>
        <button type="button" class="tautan bahaya" onclick="this.parentElement.remove()">Hapus</button>
      </div>
    </template>
    <button type="button" class="btn btn-lunak" id="btnTambahKategori">+ Tambah Kategori</button>
    <div class="aksi kanan">
      <a class="btn btn-lunak" href="{{ route('admin.event.index') }}">Batal</a>
      <button class="btn btn-utama" id="btnSimpan">Simpan</button>
    </div>
  </form>
@endsection

@push('skrip')
<script>
let urut = {{ count($baris) + 100 }};
document.getElementById('btnTambahKategori').onclick = () =>
  document.getElementById('daftarKategori').insertAdjacentHTML('beforeend',
    document.getElementById('tplKategori').innerHTML.replaceAll('__i__', urut++));
const status = document.getElementById('selStatus'), awal = status.value;
status.form.addEventListener('submit', ev => {
  if (status.value !== awal && ['ditutup', 'dibatalkan'].includes(status.value) &&
      !confirm('Yakin menutup/membatalkan event ini? Peserta tidak dapat mendaftar lagi.')) ev.preventDefault();
});
</script>
@endpush
