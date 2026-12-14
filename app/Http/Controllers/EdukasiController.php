<?php

namespace App\Http\Controllers;

use App\Models\KontenEdukasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class EdukasiController extends Controller
{
    public function index(Request $request)
    {
        $gizi = Auth::user()->role === 'ahli_gizi';
        $tersimpan = DB::table('konten_tersimpans')->where('user_id', Auth::id())->pluck('konten_id')->all();

        $konten = $gizi
            ? KontenEdukasi::where('ahli_gizi_id', Auth::id())->latest()->get()
            : KontenEdukasi::terbit()
                ->when($request->boolean('tersimpan'), fn ($q) => $q->whereIn('id', $tersimpan))
                ->orderByDesc('tanggal_publikasi')->orderByDesc('id')->get();

        $edit = $gizi && $request->query('edit')
            ? $konten->firstWhere('id', (int) $request->query('edit'))
            : null;

        // Membuka halaman ini menandai semua konten baru sebagai sudah dilihat
        $baru = $gizi ? [] : KontenEdukasi::belumDilihat(Auth::user())->pluck('id')->all();
        DB::table('konten_dilihats')->insertOrIgnore(array_map(fn ($id) => ['user_id' => Auth::id(), 'konten_id' => $id], $baru));

        return view('Edukasi.index', compact('konten', 'gizi', 'tersimpan', 'edit', 'baru'));
    }

    public function store(Request $request)
    {
        KontenEdukasi::create($this->data($request) + ['ahli_gizi_id' => Auth::id()]);

        return redirect()->route('edukasi.index')->with('success', 'Konten disimpan.');
    }

    public function update(Request $request, int $id)
    {
        $this->milikku($id)->update($this->data($request));

        return redirect()->route('edukasi.index')->with('success', 'Konten diperbarui.');
    }

    public function destroy(int $id)
    {
        $this->milikku($id)->delete();

        return redirect()->route('edukasi.index')->with('success', 'Konten dihapus.');
    }

    public function simpan(int $id)
    {
        KontenEdukasi::terbit()->findOrFail($id);
        $query = DB::table('konten_tersimpans')->where(['user_id' => Auth::id(), 'konten_id' => $id]);

        $query->exists()
            ? $query->delete()
            : DB::table('konten_tersimpans')->insert(['user_id' => Auth::id(), 'konten_id' => $id]);

        return back();
    }

    private function data(Request $request): array
    {
        $data = $request->validate([
            'judul' => 'required|string|max:255',
            'isi' => 'required|string|max:20000',
            'jenis' => 'required|in:Artikel,Video,Infografis',
            'status' => 'required|in:Draft,Terbit',
            'tanggal_publikasi' => 'nullable|date',
        ]);

        // Terbit tanpa tanggal = tayang hari ini; tanggal mendatang = terjadwal
        if ($data['status'] === 'Terbit') {
            $data['tanggal_publikasi'] ??= now('Asia/Jakarta')->toDateString();
        }

        return $data;
    }

    private function milikku(int $id): KontenEdukasi
    {
        return KontenEdukasi::where('ahli_gizi_id', Auth::id())->findOrFail($id);
    }
}
