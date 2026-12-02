<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\DataKesehatan;
use App\Models\MenuKantin;
use App\Models\SesiKonsultasi;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class GiziController extends Controller
{
    public function index()
    {
        $riwayatMahasiswa = DataKesehatan::with('user')->orderByDesc('tanggal_input')->orderByDesc('id')->get();
        $biodataMahasiswa = $riwayatMahasiswa->filter->isBiodata()->unique('user_id')->keyBy('user_id');

        // Ringkasan kolektif memakai catatan terbaru tiap mahasiswa
        $terbaru = $riwayatMahasiswa->unique('user_id');
        $statusGizi = $terbaru->countBy(fn ($d) => $d->status_gizi);
        $insight = $terbaru->isEmpty() ? null : [
            'jumlah' => $terbaru->count(),
            'rataImt' => round($terbaru->avg->imt, 1),
            'beralergi' => (int) round($terbaru->filter(fn ($d) => filled($d->alergi))->count() / $terbaru->count() * 100),
        ];

        return view('Gizi.dashboard', compact('riwayatMahasiswa', 'biodataMahasiswa', 'statusGizi', 'insight'));
    }

    public function storeRekomendasi(Request $request, $id)
    {
        $request->validate([
            'catatan_gizi'     => 'required|string',
            'rekomendasi_menu' => 'required|string',
        ]);

        $data = DataKesehatan::findOrFail($id);
        $data->update([
            'catatan_gizi'     => $request->catatan_gizi,
            'rekomendasi_menu' => $request->rekomendasi_menu,
        ]);

        return back()->with('success', 'Rekomendasi gizi berhasil dikirimkan ke mahasiswa!');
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
}
