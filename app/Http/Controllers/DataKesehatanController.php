<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\DataKesehatan;
use App\Models\MenuKantin;
use App\Support\Pengingat;
use App\Support\Rekomendasi;
use Illuminate\Support\Facades\Auth;

class DataKesehatanController extends Controller
{
    // Method untuk melihat Katalog Kantin
    public function kantin(Request $request)
    {
        $query = \App\Models\MenuKantin::where('status_verifikasi', 'Terverifikasi');

        // Filter Kategori jika ada
        if ($request->has('kategori') && $request->kategori != '') {
            $query->where('kategori', $request->kategori);
        }

        $menus = $query->orderBy('nama_menu', 'asc')->get();

        $alergi = DataKesehatan::where('user_id', Auth::id())
            ->orderByDesc('tanggal_input')->orderByDesc('id')
            ->value('alergi');
        $userAlergi = Rekomendasi::alergi($alergi);

        return view('Kesehatan.kantin', compact('menus', 'userAlergi'));
    }

    public function rekomendasi()
    {
        $riwayat = DataKesehatan::where('user_id', Auth::id())->orderByDesc('tanggal_input')->orderByDesc('id')->get();
        $terbaru = $riwayat->first();

        // Isian yang kosong pada catatan terbaru diambil dari catatan sebelumnya
        if ($terbaru) {
            foreach (['umur', 'gender', 'preferensi_makanan', 'anggaran_makan', 'alergi'] as $kolom) {
                $terbaru->$kolom ??= $riwayat->whereNotNull($kolom)->first()?->$kolom;
            }
        }

        $kalori = $terbaru ? Rekomendasi::kebutuhanKalori($terbaru) : null;
        $menus = $kalori ? Rekomendasi::menuHarian(
            MenuKantin::where('status_verifikasi', 'Terverifikasi')->get(),
            $kalori,
            $terbaru->anggaran_makan,
            Rekomendasi::alergi($terbaru->alergi),
            $terbaru->preferensi_makanan,
        ) : collect();

        return view('Kesehatan.rekomendasi', compact('terbaru', 'kalori', 'menus'));
    }

    public function create()
    {
        return view('Kesehatan.input');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'tinggi_badan'       => 'required|numeric|gt:0',
            'berat_badan'        => 'required|numeric|gt:0',
            'alergi'             => 'nullable|string|max:255',
            'gaya_hidup'         => 'nullable|string|max:255',
            'umur'               => 'nullable|integer|min:0|max:2147483647',
            'gender'             => 'nullable|in:laki_laki,perempuan',
            'preferensi_makanan' => 'nullable|string|max:255',
            'anggaran_makan'    => 'nullable|numeric|min:0',
        ]);

        DataKesehatan::create([
            'user_id'            => Auth::id(),
            'jenis_catatan'      => 'rutin',
            'umur'               => $validated['umur'] ?? null,
            'gender'             => $validated['gender'] ?? null,
            'tinggi_badan'       => $validated['tinggi_badan'],
            'berat_badan'        => $validated['berat_badan'],
            'alergi'             => $validated['alergi'] ?? null,
            'gaya_hidup'         => $validated['gaya_hidup'] ?? null,
            'preferensi_makanan' => $validated['preferensi_makanan'] ?? null,
            'anggaran_makan'    => $validated['anggaran_makan'] ?? null,
            'tanggal_input'      => now()->toDateString(),
        ]);

        return redirect()->route('kesehatan.index')->with('success', 'Data kesehatan berhasil disimpan!');
    }

    public function edit(string $id)
    {
        $record = $this->ownedRecord($id);

        return view('Kesehatan.edit', compact('record'));
    }

    public function update(Request $request, string $id)
    {
        $record = $this->ownedRecord($id);
        $isBiodata = $record->isBiodata();
        $rules = [
            'tinggi_badan' => 'required|numeric|gt:0',
            'berat_badan' => 'required|numeric|gt:0',
            'alergi' => 'nullable|string|max:255',
            'gender' => 'nullable|in:laki_laki,perempuan',
            'umur' => 'nullable|integer|min:0|max:2147483647',
            'preferensi_makanan' => 'nullable|string|max:255',
            'anggaran_makan' => 'nullable|numeric|min:0',
        ];

        $rules += $isBiodata ? [
            'riwayat_penyakit' => 'nullable|string|max:255',
        ] : [
            'gaya_hidup' => 'nullable|string|max:255',
        ];

        $record->update($request->validate($rules) + [
            'jenis_catatan' => $isBiodata ? 'biodata' : 'rutin',
        ]);

        return redirect()->route('kesehatan.index')->with('success', 'Data kesehatan berhasil diperbarui.');
    }

    public function destroy(string $id)
    {
        $this->ownedRecord($id)->delete();

        return redirect()->route('kesehatan.index')->with('success', 'Data kesehatan berhasil dihapus.');
    }

    private function ownedRecord(string $id): DataKesehatan
    {
        return DataKesehatan::where('user_id', Auth::id())->findOrFail($id);
    }

    public function index(Request $request)
    {
        $rentang = $request->validate([
            'dari' => 'nullable|date',
            'sampai' => 'nullable|date|after_or_equal:dari',
        ]);
        $riwayatData = DataKesehatan::where('user_id', Auth::id())
            ->orderBy('tanggal_input', 'desc')
            ->get();

        $chartData = DataKesehatan::where('user_id', Auth::id())
        ->when($rentang['dari'] ?? null, fn ($q, $d) => $q->whereDate('tanggal_input', '>=', $d))
        ->when($rentang['sampai'] ?? null, fn ($q, $d) => $q->whereDate('tanggal_input', '<=', $d))
        ->orderBy('tanggal_input', 'asc')
        ->get();

        $chartDates = $chartData->pluck('tanggal_input')->map(function($date) {
        return \Carbon\Carbon::parse($date)->format('d M Y');
        });

        $chartWeights = $chartData->pluck('berat_badan');
        $chartImts    = $chartData->map(function($item) {
        return $item->imt;
        });


        $pengingat = Pengingat::untuk(Auth::user());

        return view('Kesehatan.riwayat', compact('pengingat', 'riwayatData', 'chartDates', 'chartWeights', 'chartImts'));
    }

    public function exportPdf()
    {
    $user = Auth::user();
    $riwayatData = DataKesehatan::where('user_id', $user->id)
        ->orderBy('tanggal_input', 'desc')
        ->get();

    return view('Kesehatan.pdf', compact('user', 'riwayatData'));
    }
}
