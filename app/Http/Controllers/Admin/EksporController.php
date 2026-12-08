<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** P07 - Ekspor Data Peserta ke CSV. */
class EksporController extends Controller
{
    public function index(Request $request)
    {
        $idAdmin = Auth::guard('admin')->id();
        $idEvent = $request->query('id_event');
        $idEvent = ($idEvent !== null && ctype_digit((string) $idEvent)) ? (int) $idEvent : null;

        // q_ekspor_peserta
        $data = DB::table('peserta as p')
            ->join('event as e', 'e.id_event', '=', 'p.id_event')
            ->join('kategori_tiket as k', fn ($j) => $j->on('k.id_kategori', '=', 'p.id_kategori')->on('k.id_event', '=', 'p.id_event'))
            ->join('tiket as t', 't.id_peserta', '=', 'p.id_peserta')
            ->where('e.id_admin', $idAdmin)
            ->when($idEvent !== null, fn ($q) => $q->where('e.id_event', $idEvent))
            ->orderBy('e.id_event')->orderBy('p.waktu_registrasi')
            ->get(['e.nama_event', 'k.nama_kategori', 'p.nama_lengkap', 'p.email', 'p.no_whatsapp', 'p.institusi',
                   't.kode_tiket', 't.status_tiket', 't.status_email', 'p.waktu_registrasi']);

        if ($data->isEmpty()) {
            return redirect()->route('admin.event.index')->with('flash', ['info', 'Belum ada peserta untuk diekspor.']);
        }

        // Cegah isi sel dijalankan sebagai rumus di Excel.
        $aman = fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'" . $v : (string) $v;
        $nama = 'peserta_' . ($idEvent === null ? 'semua_event' : 'event_' . $idEvent) . '_' . date('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($data, $aman) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");   // BOM UTF-8 agar terbaca Excel
            // Pemisah titik koma agar langsung terbagi per kolom di Excel berlokal Indonesia.
            $tulis = fn (array $b) => fputcsv($out, $b, ';', '"', '');
            $tulis(['No', 'Nama Event', 'Kategori Tiket', 'Nama Lengkap', 'Email', 'No WhatsApp', 'Institusi',
                    'Kode Tiket', 'Status Tiket', 'Status Email', 'Waktu Registrasi']);
            foreach ($data as $i => $r) {
                $r = (array) $r;
                $r['waktu_registrasi'] = date('d-m-Y H:i', strtotime($r['waktu_registrasi']));
                $tulis(array_merge([$i + 1], array_map($aman, array_values($r))));
            }
            fclose($out);
        }, $nama, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
