<?php

namespace App\Http\Controllers;

use App\Models\MenuKantin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class KantinController extends Controller
{
    public function index(Request $request)
    {
        $status = in_array($request->query('status'), ['Menunggu Verifikasi', 'Ditolak'], true)
            ? $request->query('status') : 'Terverifikasi';

        // Tiap kantin hanya melihat menunya sendiri
        $milikku = MenuKantin::where('user_id', Auth::id());
        $jumlah = (clone $milikku)->selectRaw('status_verifikasi, count(*) as total')
            ->groupBy('status_verifikasi')->pluck('total', 'status_verifikasi');
        $menus = $milikku->where('status_verifikasi', $status)->orderByDesc('created_at')->get();

        return view('Kantin.dashboard', compact('menus', 'status', 'jumlah'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_menu'     => 'required|string|max:255',
            'kategori'      => 'required|in:makanan,minuman,camilan',
            'kalori'        => 'required|integer|min:0|max:10000',
            'harga'         => 'required|integer|min:0|max:10000000',
            'nama_kantin'   => 'nullable|string|max:100',
            'lokasi_kantin' => 'nullable|string|max:150',
            'nilai_gizi'    => 'nullable|string|max:255',
            'deskripsi'     => 'nullable|string',
            'foto'          => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        MenuKantin::create([
            'user_id'           => Auth::id(),
            'nama_menu'         => $validated['nama_menu'],
            'kategori'          => $validated['kategori'],
            'kalori'            => $validated['kalori'],
            'harga'             => $validated['harga'],
            'nama_kantin'       => $validated['nama_kantin'] ?: (Auth::user()->name ?? 'Kantin Kampus ITS'),
            'lokasi_kantin'     => $validated['lokasi_kantin'] ?: 'Kampus ITS Sukolilo',
            'nilai_gizi'        => $validated['nilai_gizi'] ?: ($validated['kalori'] . ' kkal'),
            'deskripsi'         => $validated['deskripsi'] ?? null,
            'status_verifikasi' => 'Menunggu Verifikasi',
            'foto'              => $request->file('foto')?->store('menu', 'public'),
        ]);

        return redirect()->route('kantin.dashboard', ['status' => 'Menunggu Verifikasi'])
            ->with('success', 'Menu kantin berhasil ditambahkan dan menunggu verifikasi Ahli Gizi.');
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'nama_menu'     => 'required|string|max:255',
            'kategori'      => 'required|in:makanan,minuman,camilan',
            'kalori'        => 'required|integer|min:0|max:10000',
            'harga'         => 'required|integer|min:0|max:10000000',
            'nama_kantin'   => 'nullable|string|max:100',
            'lokasi_kantin' => 'nullable|string|max:150',
            'nilai_gizi'    => 'nullable|string|max:255',
            'deskripsi'     => 'nullable|string',
            'foto'          => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $menu = MenuKantin::where('user_id', Auth::id())->findOrFail($id);

        $menu->fill([
            'nama_menu'         => $validated['nama_menu'],
            'kategori'          => $validated['kategori'],
            'kalori'            => $validated['kalori'],
            'harga'             => $validated['harga'],
            'nama_kantin'       => $validated['nama_kantin'] ?: $menu->nama_kantin,
            'lokasi_kantin'     => $validated['lokasi_kantin'] ?: $menu->lokasi_kantin,
            'nilai_gizi'        => $validated['nilai_gizi'] ?: ($validated['kalori'] . ' kkal'),
            'deskripsi'         => array_key_exists('deskripsi', $validated) ? $validated['deskripsi'] : $menu->deskripsi,
        ]);

        // Harga, lokasi, dan foto boleh berubah langsung; isi menu harus dinilai ulang ahli gizi
        $ulang = $menu->status_verifikasi === 'Ditolak'
            || $menu->isDirty(['nama_menu', 'kategori', 'kalori', 'nilai_gizi', 'deskripsi']);
        if ($ulang) {
            $menu->status_verifikasi = 'Menunggu Verifikasi';
        }

        if ($request->hasFile('foto')) {
            $lama = $menu->foto;
            $menu->foto = $request->file('foto')->store('menu', 'public');
            if ($lama && ! str_starts_with($lama, 'menu/seed-')) {
                Storage::disk('public')->delete($lama);
            }
        }
        $menu->save();

        return redirect()->route('kantin.dashboard', ['status' => $menu->status_verifikasi])->with('success', $ulang
            ? 'Menu diperbarui dan menunggu verifikasi ulang Ahli Gizi.'
            : 'Menu kantin berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $menu = MenuKantin::where('user_id', Auth::id())->findOrFail($id);
        $menu->delete();

        return back()->with('success', 'Menu kantin berhasil dihapus.');
    }
}
