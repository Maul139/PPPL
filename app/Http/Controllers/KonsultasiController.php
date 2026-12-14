<?php

namespace App\Http\Controllers;

use App\Models\JadwalKonsultasi;
use App\Models\SesiKonsultasi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class KonsultasiController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $gizi = $user->role === 'ahli_gizi';
        $hariIni = now('Asia/Jakarta')->toDateString();
        SesiKonsultasi::tutupYangLewat();

        $sesi = SesiKonsultasi::with('slot.ahliGizi', 'mahasiswa')
            ->when($gizi,
                fn ($q) => $q->whereHas('slot', fn ($j) => $j->where('ahli_gizi_id', $user->id)),
                fn ($q) => $q->where('mahasiswa_id', $user->id))
            ->orderByDesc('tanggal')->orderByDesc('jadwal')->get();

        $jadwal = JadwalKonsultasi::with('ahliGizi')
            ->whereDate('tanggal', '>=', $hariIni)
            ->when($gizi,
                fn ($q) => $q->where('ahli_gizi_id', $user->id),
                fn ($q) => $q->where('availability', 'Tersedia'))
            ->orderBy('tanggal')->orderBy('jam_mulai')->get()
            // Hari ini: mahasiswa hanya melihat slot yang belum mulai, ahli gizi yang belum selesai
            ->filter(fn ($j) => Carbon::parse(Carbon::parse($j->tanggal)->toDateString().' '.($gizi ? $j->jam_selesai : $j->jam_mulai), 'Asia/Jakarta')
                ->gt(now('Asia/Jakarta')))
            ->values();

        return view('Konsultasi.index', compact('sesi', 'jadwal', 'gizi'));
    }

    public function storeJadwal(Request $request)
    {
        $data = $request->validate([
            'tanggal' => 'required|date|after_or_equal:'.now('Asia/Jakarta')->toDateString(),
            'jam_mulai' => 'required|date_format:H:i',
            'jam_selesai' => 'required|date_format:H:i|after:jam_mulai',
            'tautan' => 'nullable|url:http,https|max:255',
            'durasi' => 'nullable|in:15,30,45,60',
        ]);

        // Rentang panjang dipecah jadi slot satu mahasiswa; sisa yang kurang dari durasi diabaikan
        $mulai = Carbon::createFromFormat('H:i', $data['jam_mulai']);
        $selesai = Carbon::createFromFormat('H:i', $data['jam_selesai']);
        $durasi = (int) ($data['durasi'] ?? $mulai->diffInMinutes($selesai));
        unset($data['durasi']);

        $slot = [];
        for ($jam = $mulai->copy(); $jam->copy()->addMinutes($durasi)->lte($selesai); $jam->addMinutes($durasi)) {
            $slot[] = ['jam_mulai' => $jam->format('H:i:s'), 'jam_selesai' => $jam->copy()->addMinutes($durasi)->format('H:i:s')];
        }
        if (! $slot) {
            return back()->withErrors(['jam_selesai' => 'Rentang waktunya lebih pendek dari durasi per sesi.']);
        }

        $bentrok = JadwalKonsultasi::where('ahli_gizi_id', Auth::id())
            ->whereDate('tanggal', $data['tanggal'])
            ->where('jam_mulai', '<', $data['jam_selesai'].':00')
            ->where('jam_selesai', '>', $data['jam_mulai'].':00')->exists();

        if ($bentrok) {
            return back()->withErrors(['jam_mulai' => 'Jadwal bertabrakan dengan jadwalmu yang lain.']);
        }

        DB::transaction(function () use ($slot, $data) {
            foreach ($slot as $jam) {
                JadwalKonsultasi::create($jam + $data + ['ahli_gizi_id' => Auth::id(), 'availability' => 'Tersedia']);
            }
        });

        return back()->with('success', count($slot).' slot jadwal berhasil ditambahkan.');
    }

    public function destroyJadwal(int $id)
    {
        $jadwal = JadwalKonsultasi::where('ahli_gizi_id', Auth::id())->findOrFail($id);

        // Jadwal yang pernah dipesan menyimpan riwayat sesi
        if (SesiKonsultasi::where('jadwal_id', $id)->exists()) {
            return back()->withErrors(['jadwal' => 'Jadwal yang sudah pernah dipesan tidak bisa dihapus.']);
        }

        $jadwal->delete();

        return back()->with('success', 'Jadwal dihapus.');
    }

    public function booking(int $id)
    {
        $hasil = DB::transaction(function () use ($id) {
            $jadwal = JadwalKonsultasi::lockForUpdate()->findOrFail($id);

            // Slot yang jam mulainya sudah lewat tidak bisa dipesan lagi
            $mulai = Carbon::parse(Carbon::parse($jadwal->tanggal)->toDateString().' '.$jadwal->jam_mulai, 'Asia/Jakarta');
            if ($jadwal->availability !== 'Tersedia' || $mulai->lte(now('Asia/Jakarta'))) {
                return 'penuh';
            }

            // Beberapa ahli gizi bisa membuka jam yang sama; satu mahasiswa tidak boleh punya dua sesi bersamaan
            $bentrok = SesiKonsultasi::where('mahasiswa_id', Auth::id())->where('status', 'Terjadwal')
                ->whereHas('slot', fn ($q) => $q->whereDate('tanggal', $jadwal->tanggal)
                    ->where('jam_mulai', '<', $jadwal->jam_selesai)->where('jam_selesai', '>', $jadwal->jam_mulai))
                ->exists();

            if ($bentrok) {
                return 'bentrok';
            }

            $jadwal->update(['availability' => 'Dipesan']);
            SesiKonsultasi::create([
                'jadwal_id' => $jadwal->id,
                'mahasiswa_id' => Auth::id(),
                'tanggal' => $jadwal->tanggal,
                'jadwal' => $jadwal->jam_mulai,
                'status' => 'Terjadwal',
            ]);

            return 'ok';
        });

        return match ($hasil) {
            'ok' => back()->with('success', 'Konsultasi berhasil dijadwalkan.'),
            'bentrok' => back()->withErrors(['jadwal' => 'Kamu sudah punya sesi konsultasi di waktu yang sama.']),
            default => back()->withErrors(['jadwal' => 'Jadwal sudah tidak tersedia. Coba waktu lain.']),
        };
    }

    public function show(int $id)
    {
        SesiKonsultasi::tutupYangLewat();
        $sesi = $this->sesiMilikku($id)->load('slot.ahliGizi', 'mahasiswa', 'catatan', 'pesan.pengirim');

        return view('Konsultasi.show', compact('sesi'));
    }

    public function kirimPesan(Request $request, int $id)
    {
        $sesi = $this->sesiMilikku($id);
        abort_unless($sesi->status === 'Terjadwal', 403);

        $fase = $sesi->fase();
        if ($fase !== 'berlangsung') {
            return back()->withErrors(['isi' => $fase === 'belum'
                ? 'Chat dibuka '.SesiKonsultasi::BUKA_SEBELUM_MENIT.' menit sebelum sesi, pukul '.$sesi->waktuMulai()->subMinutes(SesiKonsultasi::BUKA_SEBELUM_MENIT)->format('H:i').' WIB.'
                : 'Waktu sesi sudah berakhir, chat ditutup.']);
        }

        $data = $request->validate(['isi' => 'required|string|max:2000']);
        $sesi->pesan()->create($data + ['pengirim_id' => Auth::id()]);

        return back();
    }

    public function batal(int $id)
    {
        $sesi = $this->sesiMilikku($id);
        abort_unless($sesi->status === 'Terjadwal', 403);

        DB::transaction(function () use ($sesi) {
            $sesi->update(['status' => 'Dibatalkan']);
            $sesi->slot->update(['availability' => 'Tersedia']);
        });

        return back()->with('success', 'Sesi dibatalkan.');
    }

    public function catatan(Request $request, int $id)
    {
        $sesi = $this->sesiMilikku($id);
        abort_if($sesi->status === 'Dibatalkan', 403);

        if ($sesi->status === 'Terjadwal' && $sesi->fase() === 'belum') {
            return back()->withErrors(['isi_catatan' => 'Catatan baru bisa diisi setelah sesi dibuka.']);
        }

        $data = $request->validate([
            'isi_catatan' => 'required|string|max:5000',
            'rekomendasi' => 'required|string|max:5000',
        ]);

        $sesi->catatan()->create($data + ['tanggal' => now('Asia/Jakarta')->toDateString()]);
        $sesi->update(['status' => 'Selesai']);

        return back()->with('success', 'Catatan konsultasi disimpan.');
    }

    // Hanya mahasiswa pemesan dan ahli gizi pemilik jadwal yang boleh membuka sesi
    private function sesiMilikku(int $id): SesiKonsultasi
    {
        $sesi = SesiKonsultasi::with('slot')->findOrFail($id);
        abort_unless(in_array(Auth::id(), [(int) $sesi->mahasiswa_id, (int) $sesi->slot->ahli_gizi_id], true), 404);

        return $sesi;
    }
}
