<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\EventRequest;
use App\Models\Event;
use App\Services\EventService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/** P06 - Mengelola Event (daftar, tambah, ubah, tutup/batalkan). Admin hanya mengelola event miliknya. */
class EventController extends Controller
{
    private function idAdmin(): int
    {
        return (int) Auth::guard('admin')->id();
    }

    public function index(Request $request)
    {
        $idAdmin = $this->idAdmin();
        $kata = $request->query('kata_kunci', '');
        $kata = is_string($kata) ? mb_substr(trim($kata), 0, 100) : '';

        // q_admin_event
        $daftar = Event::where('id_admin', $idAdmin)->denganTerdaftar()
            ->whereRaw("nama_event LIKE ? ESCAPE '!'", [pola_like($kata)])
            ->orderBy('tanggal_mulai')->get();

        $aktif = Event::where('id_admin', $idAdmin)->where('status_event', 'aktif')->count();
        $totalEvent = Event::where('id_admin', $idAdmin)->count();
        $pendaftar = DB::table('tiket')
            ->join('peserta', 'peserta.id_peserta', '=', 'tiket.id_peserta')
            ->join('event', 'event.id_event', '=', 'peserta.id_event')
            ->where('event.id_admin', $idAdmin)->where('tiket.status_tiket', '<>', 'dibatalkan')->count();
        $lokasi = Event::where('id_admin', $idAdmin)->selectRaw('lokasi, MAX(kapasitas) AS kap')
            ->groupBy('lokasi')->orderByRaw('COUNT(*) DESC')->first();

        $semuaGratis = ! \App\Models\KategoriTiket::where('harga', '>', 0)
            ->whereHas('event', fn ($q) => $q->where('id_admin', $idAdmin)->where('status_event', 'aktif'))->exists();

        $label = ['draft' => ['Draft', 'abu'], 'aktif' => ['Dibuka', 'hijau'],
                  'ditutup' => ['Ditutup', 'kuning'], 'dibatalkan' => ['Dibatalkan', 'merah']];

        return view('admin.event', compact('daftar', 'kata', 'aktif', 'totalEvent', 'pendaftar', 'lokasi', 'label', 'semuaGratis'));
    }

    public function create()
    {
        $d = array_fill_keys(['nama_event', 'deskripsi', 'lokasi', 'kapasitas', 'tanggal_mulai', 'tanggal_selesai',
                              'buka_daftar', 'tutup_daftar'], '');
        $d['status_event'] = 'draft';
        $kategori = [['id' => '', 'nama' => 'Umum', 'harga' => '0', 'kuota' => '']];

        return view('admin.event_form', ['id' => null, 'd' => $d, 'kategori' => $kategori]);
    }

    public function edit(int $idEvent)
    {
        $ev = Event::where('id_event', $idEvent)->where('id_admin', $this->idAdmin())->first();
        if (! $ev) {
            return redirect()->route('admin.event.index')->with('flash', ['galat', 'Event tidak ditemukan.']);
        }

        $d = $ev->only(['nama_event', 'deskripsi', 'lokasi', 'kapasitas', 'status_event']);
        foreach (['tanggal_mulai', 'tanggal_selesai', 'buka_daftar', 'tutup_daftar'] as $f) {
            $d[$f] = $ev->$f->format('Y-m-d\TH:i');
        }
        $kategori = $ev->kategoriDenganTerisi()->map(fn ($k) => [
            'id' => $k->id_kategori, 'nama' => $k->nama_kategori,
            'harga' => (string) (float) $k->harga, 'kuota' => $k->kuota,
        ])->all();

        return view('admin.event_form', ['id' => $idEvent, 'd' => $d, 'kategori' => $kategori]);
    }

    public function store(EventRequest $request, EventService $service)
    {
        return $this->simpan($request, $service, null);
    }

    public function update(EventRequest $request, EventService $service, int $idEvent)
    {
        return $this->simpan($request, $service, $idEvent);
    }

    // P06-A1
    private function simpan(EventRequest $request, EventService $service, ?int $id)
    {
        $d = $request->validated();
        $kategori = array_values($d['kategori']);
        unset($d['kategori']);

        try {
            $service->simpan($id, $this->idAdmin(), $d, $kategori);
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['umum' => $e->getMessage()]);
        } catch (Throwable $e) {
            Log::error($e);
            return back()->withInput()->withErrors(['umum' => 'Event gagal disimpan, silakan coba lagi.']);
        }

        return redirect()->route('admin.event.index')->with('flash', ['sukses', 'Event berhasil disimpan.']);
    }

    // P06-A2: ubah status event menjadi ditutup / dibatalkan
    public function ubahStatus(Request $request)
    {
        $status = (string) $request->input('status');
        if (in_array($status, ['ditutup', 'dibatalkan'], true)) {
            $n = Event::where('id_event', (int) $request->input('id_event'))
                ->where('id_admin', $this->idAdmin())->where('status_event', 'aktif')
                ->update(['status_event' => $status, 'updated_at' => now()]);

            $flash = $n ? ['sukses', 'Event berhasil disimpan. Status: ' . $status . '.'] : ['galat', 'Status tidak valid.'];
            return redirect()->route('admin.event.index')->with('flash', $flash);
        }

        return redirect()->route('admin.event.index');
    }
}
