<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\MenuKantin;
use App\Models\DataKesehatan;

class AdminController extends Controller
{
    public function index()
    {
        // 1. Data Ringkasan Statistik
        $totalMahasiswa = User::where('role', 'mahasiswa')->count();$totalGizi      = User::where('role', 'ahli_gizi')->count();
        $totalMenu      = MenuKantin::count();$totalKesehatan = DataKesehatan::count();

        // 2. Data Pengguna / Log Audit Terbaru
        $recentUsers = User::orderBy('created_at', 'desc')->take(5)->get();

        // 3. Data Menu Kantin
        $menus = MenuKantin::orderBy('created_at', 'desc')->get();

        return view('admin.dashboard', compact(
            'totalMahasiswa',
            'totalGizi',
            'totalMenu',
            'totalKesehatan',
            'recentUsers',
            'menus'
        ));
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
    ]);

        MenuKantin::create([
        'nama_menu'         => $validated['nama_menu'],
        'kategori'          => $validated['kategori'],
        'kalori'            => $validated['kalori'],
        'harga'             => $validated['harga'],
        'nama_kantin'       => $validated['nama_kantin'] ?? 'Kantin Kampus ITS',
        'lokasi_kantin'     => $validated['lokasi_kantin'] ?? 'Kampus ITS Sukolilo',
        'nilai_gizi'        => $validated['nilai_gizi'] ?? ($validated['kalori'] . ' kkal'),
        'deskripsi'         => $validated['deskripsi'] ?? null,
        'status_verifikasi' => 'Menunggu Verifikasi',
    ]);

        return back()->with('success', 'Menu kantin berhasil ditambahkan!');
    }

    public function update(Request $request,$id)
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
        $menu = MenuKantin::findOrFail($id);
        
        $menu->update([
        'nama_menu'         => $validated['nama_menu'],
        'kategori'          => $validated['kategori'],
        'kalori'            => $validated['kalori'],
        'harga'             => $validated['harga'],
        'nama_kantin'       => $validated['nama_kantin'] ?? $menu->nama_kantin,
        'lokasi_kantin'     => $validated['lokasi_kantin'] ?? $menu->lokasi_kantin,
        'nilai_gizi'        => $validated['nilai_gizi'] ?? ($validated['kalori'] . ' kkal'),
        'deskripsi'         => $validated['deskripsi'] ?? $menu->deskripsi,
        'status_verifikasi' => 'Menunggu Verifikasi',
    ]);

        return back()->with('success', 'Menu kantin berhasil diperbarui!');
    }

    public function destroy($id)
    {
        $menu = MenuKantin::findOrFail($id);$menu->delete();

        return back()->with('success', 'Menu kantin berhasil dihapus!');
    }
}
