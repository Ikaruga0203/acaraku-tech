Halo {{ $tiket->peserta->nama_lengkap }},

Pendaftaran Anda pada "{{ $tiket->peserta->event->nama_event }}" sudah dikonfirmasi.
Kode tiket : {{ $tiket->kode_tiket }}
Waktu      : {{ jadwal($tiket->peserta->event->tanggal_mulai, $tiket->peserta->event->tanggal_selesai) }}
Lokasi     : {{ $tiket->peserta->event->lokasi }}

E-tiket terlampir dalam format PDF.
