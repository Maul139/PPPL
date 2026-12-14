<?php

namespace App\Http\Controllers;

use App\Models\LogAudit;
use App\Models\MenuKantin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

// Fitur pendukung admin: log audit aktivitas dan manajemen menu kantin (CRUD penuh). Menu yang ditambah
// atau diubah Admin kembali berstatus "Menunggu Verifikasi" agar ditinjau Ahli Gizi.
// Statistik FR11 ada di StatistikController, manajemen akun FR10 ada di AkunController.
class AdminController extends Controller
{
    public function log()
    {
        $logs = LogAudit::with('user')->orderByDesc('waktu')->orderByDesc('id')->paginate(30);

        return view('Admin.log', compact('logs'));
    }

    public function menu()
    {
        $menus = MenuKantin::orderBy('created_at', 'desc')->orderByDesc('id')->get();

        return view('Admin.menu', compact('menus'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->aturanMenu());

        MenuKantin::create([
            'nama_menu'         => $validated['nama_menu'],
            'nama_kantin'       => ($validated['nama_kantin'] ?? null) ?: 'Kantin Kampus ITS',
            'lokasi_kantin'     => ($validated['lokasi_kantin'] ?? null) ?: 'Kampus ITS Sukolilo',
            'kategori'          => $validated['kategori'],
            'kalori'            => $validated['kalori'],
            'nilai_gizi'        => ($validated['nilai_gizi'] ?? null) ?: ($validated['kalori'] . ' kkal'),
            'harga'             => $validated['harga'],
            'deskripsi'         => $validated['deskripsi'] ?? null,
            'foto'              => $request->file('foto')?->store('menu', 'public'),
            'status_verifikasi' => 'Menunggu Verifikasi',
        ]);

        return redirect()->route('admin.menu.index')
            ->with('success', 'Menu kantin berhasil ditambahkan dan menunggu verifikasi Ahli Gizi.');
    }

    public function update(Request $request, $id)
    {
        $menu = MenuKantin::findOrFail($id);
        $validated = $request->validate($this->aturanMenu() + [
            'hapus_foto' => 'nullable|boolean',
        ]);

        $foto = $menu->foto;
        if ($request->hasFile('foto') || $request->boolean('hapus_foto')) {
            // Foto lama dihapus saat diganti atau dihapus
            if ($foto) {
                Storage::disk('public')->delete($foto);
            }
            $foto = $request->file('foto')?->store('menu', 'public');
        }

        $menu->update([
            'nama_menu'          => $validated['nama_menu'],
            'nama_kantin'        => ($validated['nama_kantin'] ?? null) ?: $menu->nama_kantin,
            'lokasi_kantin'      => ($validated['lokasi_kantin'] ?? null) ?: $menu->lokasi_kantin,
            'kategori'           => $validated['kategori'],
            'kalori'             => $validated['kalori'],
            'nilai_gizi'         => ($validated['nilai_gizi'] ?? null) ?: ($validated['kalori'] . ' kkal'),
            'harga'              => $validated['harga'],
            'deskripsi'          => $validated['deskripsi'] ?? null,
            'foto'               => $foto,
            'status_verifikasi'  => 'Menunggu Verifikasi',
            'tanggal_verifikasi' => null,
        ]);

        return redirect()->route('admin.menu.index')
            ->with('success', 'Menu kantin berhasil diperbarui dan kembali menunggu verifikasi Ahli Gizi.');
    }

    public function destroy($id)
    {
        // File foto ikut terhapus lewat event deleted di model MenuKantin
        MenuKantin::findOrFail($id)->delete();

        return redirect()->route('admin.menu.index')
            ->with('success', 'Menu kantin berhasil dihapus.');
    }

    private function aturanMenu(): array
    {
        return [
            'nama_menu'     => 'required|string|max:255',
            'nama_kantin'   => 'nullable|string|max:100',
            'lokasi_kantin' => 'nullable|string|max:150',
            'kategori'      => 'required|in:makanan,minuman,camilan',
            'kalori'        => 'required|numeric|min:0',
            'nilai_gizi'    => 'nullable|string|max:255',
            'harga'         => 'required|numeric|min:0',
            'deskripsi'     => 'nullable|string',
            'foto'          => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ];
    }
}
