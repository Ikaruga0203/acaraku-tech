@extends('layouts.publik')
@section('judul', 'Formulir Registrasi')
@section('subjudul', 'Formulir Pendaftaran')
@section('aksi')<a class="btn btn-lunak" id="btnBatal" href="{{ route('event.detail', $ev->id_event) }}">Batal &amp; Kembali</a>@endsection

@php
function isian_registrasi($errors, string $f, string $id, string $label, string $attr = '') {
    echo '<label for="' . $id . '">' . e($label) . '</label>';
    echo '<input id="' . $id . '" name="' . $f . '" value="' . e(old($f)) . '" ' . $attr . ' ' . ($errors->has($f) ? 'aria-invalid="true"' : '') . '>';
    if ($errors->has($f)) echo '<p class="galat-isian">' . e($errors->first($f)) . '</p>';
}
@endphp

@section('isi')
<main class="wadah">
<form method="post" action="{{ route('registrasi.simpan', $ev->id_event) }}" class="dua-kolom" novalidate>
  @csrf
  <section class="kartu isi">
    <h2>Identitas Diri Peserta</h2>
    <div class="pesan info">E-Tiket digital (PDF) akan dikirim ke alamat email yang Anda masukkan.</div>
    @if (session('pesan_galat'))<div class="pesan galat" role="alert">{{ session('pesan_galat') }}</div>@endif
    @php
      isian_registrasi($errors, 'nama_lengkap', 'txtNama', 'Nama Lengkap (untuk E-Sertifikat)', 'maxlength="100" required autocomplete="name"');
      isian_registrasi($errors, 'email', 'txtEmail', 'Alamat Email Aktif (Tujuan Tiket PDF)', 'type="email" maxlength="100" required autocomplete="email"');
      isian_registrasi($errors, 'no_whatsapp', 'txtWa', 'Nomor WhatsApp / Kontak', 'type="tel" maxlength="20" required autocomplete="tel"');
      isian_registrasi($errors, 'institusi', 'txtInstitusi', 'Asal Institusi / Program Studi', 'maxlength="100"');
      isian_registrasi($errors, 'nim_nik', 'txtNimNik', 'NIM / NIK (Opsional)', 'maxlength="30"');
      $pilihan = old('id_kategori', $kategori->count() === 1 ? $kategori[0]->id_kategori : '');
    @endphp
    <label for="selKategori">Kategori Tiket</label>
    <select id="selKategori" name="id_kategori" required>
      @if ($kategori->count() > 1)<option value="">Pilih kategori</option>@endif
      @foreach ($kategori as $k)
        @php $habis = $k->terisi >= $k->kuota; @endphp
        <option value="{{ $k->id_kategori }}" @selected((string) $pilihan === (string) $k->id_kategori) @disabled($habis)>
          {{ $k->nama_kategori . ' — ' . rupiah($k->harga) . ($habis ? ' (habis)' : '') }}</option>
      @endforeach
    </select>
    @error('id_kategori')<p class="galat-isian">{{ $message }}</p>@enderror
    <label class="centang">
      <input type="checkbox" id="chkKomitmen" name="komitmen" value="1" @checked(old('komitmen'))>
      Saya berkomitmen hadir tepat waktu di {{ $ev->lokasi }} pada tanggal {{ tgl($ev->tanggal_mulai) }}.
    </label>
    @error('komitmen')<p class="galat-isian">{{ $message }}</p>@enderror
  </section>
  <aside class="kartu isi samping">
    <h3>Ringkasan Registrasi</h3>
    <dl>
      <dt>Kegiatan</dt><dd>{{ $ev->nama_event }}</dd>
      <dt>Lokasi</dt><dd>{{ $ev->lokasi }}</dd>
      <dt>Waktu</dt><dd>{{ jadwal($ev->tanggal_mulai, $ev->tanggal_selesai) }}</dd>
      <dt>Tiket</dt><dd>@foreach ($kategori as $k){{ $k->nama_kategori . ' — ' . rupiah($k->harga) }}<br>@endforeach</dd>
    </dl>
    @if ($kategori->count() === 1)
      <dl class="total"><dt>Total Biaya</dt><dd>{{ (float) $kategori->first()->harga == 0 ? 'GRATIS (Rp 0)' : rupiah($kategori->first()->harga) }}</dd></dl>
    @endif
    <p class="meta">Setelah menekan tombol di bawah, tiket digital ber-QR Code akan diterbitkan.</p>
    <button class="btn btn-utama penuh" id="btnKonfirmasi" type="submit">Konfirmasi Pendaftaran Tiket</button>
  </aside>
</form>
</main>
@endsection

@push('skrip')
<script>
const chk = document.getElementById('chkKomitmen'), btn = document.getElementById('btnKonfirmasi');
const atur = () => btn.disabled = !chk.checked;
chk.addEventListener('change', atur); atur();
chk.form.addEventListener('submit', () => btn.disabled = true); // cegah kirim ganda
window.addEventListener('pageshow', atur);
</script>
@endpush
