<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\DataKesehatan;
use App\Models\MenuKantin;
use App\Models\SesiKonsultasi;
use App\Models\User;
use App\Support\Rekomendasi;
use Illuminate\Support\Facades\Auth;

class GiziController extends Controller
{
    public function index()
    {
        $riwayatMahasiswa = DataKesehatan::with('user')->orderByDesc('tanggal_input')->orderByDesc('id')->get();

        // Hanya catatan berisi pengukuran (IMT valid) yang ikut dianalisis
        $terukur = $riwayatMahasiswa->filter(fn ($d) => $d->imt > 0);

        // Ringkasan kolektif memakai pengukuran terbaru tiap mahasiswa
        $terbaru = $terukur->unique('user_id');
        $statusGizi = $terbaru->countBy(fn ($d) => $d->status_gizi);
        $insight = $terbaru->isEmpty() ? null : [
            'jumlah' => $terbaru->count(),
            'rataImt' => round($terbaru->avg->imt, 1),
            'beralergi' => (int) round($terbaru->filter(fn ($d) => filled($d->alergi))->count() / $terbaru->count() * 100),
        ];

        // Kalimat insight untuk mendukung keputusan edukasi atau konsultasi (FR-29)
        $kalimat = $insight ? $statusGizi->except('Normal')->map(fn ($n, $status) => round($n / $insight['jumlah'] * 100).'% mahasiswa berstatus gizi '.$status)->values()->all() : [];
        if ($insight && $insight['beralergi'] > 0) {
            $kalimat[] = $insight['beralergi'].'% mahasiswa memiliki alergi makanan';
        }

        // Sebaran tingkat aktivitas dari catatan terbaru tiap mahasiswa; kosong dihitung 'sedang' seperti rumus kalori
        $aktivitas = collect(Rekomendasi::FAKTOR_AKTIVITAS)->map(fn () => 0)
            ->merge($riwayatMahasiswa->unique('user_id')->countBy(fn ($d) => Rekomendasi::tingkatAktivitas($d->aktivitas_harian)));
        $totalAktivitas = $aktivitas->sum();
        if ($totalAktivitas > 0 && $aktivitas['ringan'] > 0) {
            $kalimat[] = round($aktivitas['ringan'] / $totalAktivitas * 100).'% mahasiswa beraktivitas ringan';
        }

        // Rata-rata IMT seluruh mahasiswa per bulan (FR-28)
        $tren = $terukur->groupBy(fn ($d) => \Carbon\Carbon::parse($d->tanggal_input)->format('Y-m'))
            ->map(fn ($g) => round($g->avg->imt, 1))->sortKeys();

        return view('Gizi.dashboard', compact('riwayatMahasiswa', 'statusGizi', 'insight', 'kalimat', 'tren', 'aktivitas', 'totalAktivitas'));
    }

    public function progres(int $id)
    {
        // Hanya mahasiswa yang berkonsultasi dengan ahli gizi ini
        abort_unless(SesiKonsultasi::where('mahasiswa_id', $id)->where('status', '!=', 'Dibatalkan')
            ->whereHas('slot', fn ($q) => $q->where('ahli_gizi_id', Auth::id()))->exists(), 404);

        $mahasiswa = User::findOrFail($id);
        $data = DataKesehatan::where('user_id', $id)->orderBy('tanggal_input')->orderBy('id')->get();

        return view('Gizi.progres', compact('mahasiswa', 'data'));
    }

    public function menuKantin()
    {
        $menus = MenuKantin::orderByDesc('created_at')->get();

        return view('Gizi.menu_kantin', compact('menus'));
    }

    public function verifikasiMenu(Request $request, $id)
    {
        $validated = $request->validate([
            'status_verifikasi' => 'required|in:Terverifikasi,Ditolak',
            'ulasan_gizi'       => 'nullable|string|max:1000',
        ]);

        MenuKantin::findOrFail($id)->update($validated + ['tanggal_verifikasi' => now()->toDateString()]);

        return back()->with('success', 'Verifikasi menu berhasil disimpan!');
    }

    // Akun kantin yang daftar sendiri menunggu verifikasi ahli gizi sebelum bisa login
    public function akunKantin()
    {
        $akun = User::where('role', 'kantin')->orderByDesc('created_at')->get();
        [$terverifikasi, $menunggu] = $akun->partition(fn ($u) => $u->status_verifikasi === 'Terverifikasi');

        return view('Gizi.akun_kantin', compact('menunggu', 'terverifikasi'));
    }

    public function verifikasiKantin(Request $request, int $id)
    {
        $validated = $request->validate([
            'status_verifikasi' => 'required|in:Terverifikasi,Menunggu Verifikasi',
        ]);

        $akun = User::where('role', 'kantin')->findOrFail($id);
        $akun->forceFill($validated)->save();

        return back()->with('success', $validated['status_verifikasi'] === 'Terverifikasi'
            ? "Akun kantin {$akun->name} terverifikasi dan sudah bisa login."
            : "Verifikasi akun kantin {$akun->name} dicabut.");
    }
}
