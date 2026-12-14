<?php

namespace App\Http\Controllers;

use App\Models\MenuKantin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// FR12 Menu Kantin (sisi kantin). Control object di sequence diagram FR12: "Input Menu".
// Akun kantin menambah, mengubah, dan menghapus menu miliknya untuk diverifikasi ahli gizi.
class KantinController extends Controller
{
    public function index()
    {
        $menus = MenuKantin::with('pemilik')->orderByDesc('created_at')->get();

        return view('Kantin.dashboard', compact('menus'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_menu'     => 'required|string|max:255',
            'kategori'      => 'required|in:makanan,minuman,camilan',
            'kalori'        => 'required|numeric|min:0',
            'harga'         => 'required|numeric|min:0',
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

        return back()->with('success', 'Menu kantin berhasil ditambahkan dan menunggu verifikasi Ahli Gizi.');
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'nama_menu'     => 'required|string|max:255',
            'kategori'      => 'required|in:makanan,minuman,camilan',
            'kalori'        => 'required|numeric|min:0',
            'harga'         => 'required|numeric|min:0',
            'nama_kantin'   => 'nullable|string|max:100',
            'lokasi_kantin' => 'nullable|string|max:150',
            'nilai_gizi'    => 'nullable|string|max:255',
            'deskripsi'     => 'nullable|string',
        ]);

        $menu = $this->menuMilikSendiri($id);

        $menu->update([
            'nama_menu'         => $validated['nama_menu'],
            'kategori'          => $validated['kategori'],
            'kalori'            => $validated['kalori'],
            'harga'             => $validated['harga'],
            'nama_kantin'       => $validated['nama_kantin'] ?: $menu->nama_kantin,
            'lokasi_kantin'     => $validated['lokasi_kantin'] ?: $menu->lokasi_kantin,
            'nilai_gizi'        => $validated['nilai_gizi'] ?: ($validated['kalori'] . ' kkal'),
            'deskripsi'         => $validated['deskripsi'] ?? $menu->deskripsi,
            'status_verifikasi' => 'Menunggu Verifikasi',
        ]);

        return back()->with('success', 'Menu kantin berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $menu = $this->menuMilikSendiri($id);
        $menu->delete();

        return back()->with('success', 'Menu kantin berhasil dihapus.');
    }

    // Kantin hanya boleh mengubah atau menghapus menu yang ia buat sendiri
    private function menuMilikSendiri($id): MenuKantin
    {
        $menu = MenuKantin::findOrFail($id);
        abort_unless($menu->milik(Auth::user()), 403, 'Menu ini milik kantin lain.');

        return $menu;
    }
}
