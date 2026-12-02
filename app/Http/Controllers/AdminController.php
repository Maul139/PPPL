<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\MenuKantin;
use App\Models\DataKesehatan;
use App\Models\LogAudit;
use App\Models\SesiKonsultasi;

class AdminController extends Controller
{
    public function index(Request $request)
    {
        $periode = $request->validate([
            'dari' => 'nullable|date',
            'sampai' => 'nullable|date|after_or_equal:dari',
        ]);
        $dari = $periode['dari'] ?? now()->subDays(30)->toDateString();
        $sampai = $periode['sampai'] ?? now()->toDateString();

        $statistik = [
            'Pengguna aktif' => LogAudit::whereDate('waktu', '>=', $dari)->whereDate('waktu', '<=', $sampai)->distinct()->count('user_id'),
            'Sesi konsultasi' => SesiKonsultasi::whereDate('tanggal', '>=', $dari)->whereDate('tanggal', '<=', $sampai)->count(),
            'Mahasiswa sudah isi data' => User::where('role', 'mahasiswa')->whereIn('id', DataKesehatan::select('user_id'))->count(),
            'Mahasiswa belum isi data' => User::where('role', 'mahasiswa')->whereNotIn('id', DataKesehatan::select('user_id'))->count(),
        ];

        // 1. Data Ringkasan Statistik
        $totalMahasiswa = User::where('role', 'mahasiswa')->count();$totalGizi      = User::where('role', 'ahli_gizi')->count();
        $totalMenu      = MenuKantin::count();$totalKesehatan = DataKesehatan::count();

        // 2. Data Pengguna / Log Audit Terbaru
        $recentUsers = User::orderBy('created_at', 'desc')->take(5)->get();

        return view('Admin.dashboard', compact(
            'totalMahasiswa',
            'totalGizi',
            'totalMenu',
            'totalKesehatan',
            'recentUsers',
            'statistik',
            'dari',
            'sampai'
        ));
    }

    public function log()
    {
        $logs = LogAudit::with('user')->orderByDesc('waktu')->orderByDesc('id')->paginate(30);

        return view('Admin.log', compact('logs'));
    }

    public function menu()
    {
        $menus = MenuKantin::orderBy('created_at', 'desc')->get();

        return view('Admin.menu', compact('menus'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_menu' => 'required|string|max:255',
            'kategori'  => 'required|in:makanan,minuman,camilan',
            'kalori'    => 'required|integer|min:0|max:2147483647',
            'harga'     => 'required|integer|min:0|max:2147483647',
            'deskripsi' => 'nullable|string',
            'nama_kantin'   => 'nullable|string|max:100',
            'lokasi_kantin' => 'nullable|string|max:150',
            'nilai_gizi'    => 'nullable|string|max:255',
        ]);

        $validated['nama_kantin'] ??= 'Kantin Kampus ITS';
        $validated['lokasi_kantin'] ??= 'Kampus ITS Sukolilo';
        $validated['nilai_gizi'] ??= $validated['kalori'] . ' kkal';

        MenuKantin::create($validated + ['status_verifikasi' => 'Menunggu Verifikasi']);

        return back()->with('success', 'Menu kantin berhasil ditambahkan!');
    }

    public function update(Request $request,$id)
    {
        $validated = $request->validate([
            'nama_menu' => 'required|string|max:255',
            'kategori'  => 'required|in:makanan,minuman,camilan',
            'kalori'    => 'required|integer|min:0|max:2147483647',
            'harga'     => 'required|integer|min:0|max:2147483647',
            'deskripsi' => 'nullable|string',
            'nama_kantin'   => 'nullable|string|max:100',
            'lokasi_kantin' => 'nullable|string|max:150',
            'nilai_gizi'    => 'nullable|string|max:255',
        ]);

        $menu = MenuKantin::findOrFail($id);
        $validated['nama_kantin'] ??= $menu->nama_kantin;
        $validated['lokasi_kantin'] ??= $menu->lokasi_kantin;
        $validated['nilai_gizi'] ??= $validated['kalori'] . ' kkal';

        // Menu yang diubah harus diverifikasi ulang oleh ahli gizi
        $menu->update($validated + ['status_verifikasi' => 'Menunggu Verifikasi', 'tanggal_verifikasi' => null]);

        return back()->with('success', 'Menu kantin berhasil diperbarui!');
    }

    public function destroy($id)
    {
        $menu = MenuKantin::findOrFail($id);$menu->delete();

        return back()->with('success', 'Menu kantin berhasil dihapus!');
    }
}
