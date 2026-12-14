<?php

namespace App\Http\Controllers;

use App\Models\DataKesehatan;
use App\Models\MenuKantin;
use App\Models\RekomendasiMenu;
use App\Support\Rekomendasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// FR3 Rekomendasi Menu. Control object di sequence diagram FR3: "Cek Data Kesehatan", "Cari Menu Sesuai",
// "Tampilkan Rekomendasi". Menyusun rekomendasi lewat App\Support\Rekomendasi dan menyimpan menu pilihan.
class RekomendasiMenuController extends Controller
{
    public function index(Request $request)
    {
        $terbaru = DataKesehatan::where('user_id', Auth::id())
            ->latest()
            ->first();

        $waktuMakan   = $request->query('waktu', 'semua');
        $kataKunci    = trim((string) $request->query('q', ''));
        $tampilSemua  = $request->boolean('semua_harga');
        $anggaranUser = $request->filled('anggaran')
            ? (int) $request->query('anggaran')
            : ($terbaru->anggaran_makan ?? null);

        $query = MenuKantin::where('status_verifikasi', 'Terverifikasi');

        if ($kataKunci !== '') {
            $query->where(function ($q) use ($kataKunci) {
                $q->where('nama_menu', 'like', "%{$kataKunci}%")
                  ->orWhere('nilai_gizi', 'like', "%{$kataKunci}%")
                  ->orWhere('deskripsi', 'like', "%{$kataKunci}%");
            });
        }

        $menus = $query->orderBy('harga')->get();

        // Kecualikan bahan alergi dari profil kesehatan mahasiswa
        $daftarAlergi = collect(explode(',', strtolower((string) ($terbaru->alergi ?? ''))))
            ->map(fn ($item) => trim($item))
            ->filter(fn ($item) => $item !== '' && $item !== '-' && $item !== 'tidak ada');

        if ($daftarAlergi->isNotEmpty()) {
            $menus = $menus->reject(function ($menu) use ($daftarAlergi) {
                $teksMenu = strtolower($menu->nama_menu . ' ' . ($menu->deskripsi ?? '') . ' ' . ($menu->nilai_gizi ?? ''));
                foreach ($daftarAlergi as $alergen) {
                    if (str_contains($teksMenu, $alergen)) {
                        return true;
                    }
                }
                return false;
            })->values();
        }

        if ($waktuMakan === 'sarapan') {
            $menus = $menus->filter(fn ($m) => $m->kalori <= 450 || in_array($m->kategori, ['camilan', 'minuman']))->values();
        } elseif ($waktuMakan === 'siang') {
            $menus = $menus->filter(fn ($m) => $m->kategori === 'makanan')->values();
        } elseif ($waktuMakan === 'malam') {
            $menus = $menus->filter(fn ($m) => $m->kalori <= 550)->values();
        }

        // Menu yang harganya melebihi anggaran harian tidak mungkin muat, kecuali filter budget dimatikan
        if ($anggaranUser && ! $tampilSemua) {
            $menus = $menus->filter(fn ($m) => $m->harga <= $anggaranUser)->values();
        }

        // FR-07/08: daftar diurutkan dari yang paling cocok; tiga teratas yang muat anggaran diberi tanda rekomendasi
        $rekomendasiIds = [];
        $kebutuhanKalori = $terbaru ? Rekomendasi::kebutuhanKalori($terbaru) : null;
        if ($terbaru) {
            $kalori = $kebutuhanKalori;
            $pilihan = Rekomendasi::menuHarian($menus, $kalori, $anggaranUser, Rekomendasi::alergi($terbaru->alergi), $terbaru->preferensi_makanan);
            $rekomendasiIds = $pilihan->pluck('id')->all();

            // FR-41: rekomendasi bawaan (tanpa filter) disimpan sebagai histori; sekali per menu per hari
            if ($kataKunci === '' && $waktuMakan === 'semua') {
                $alergiTercatat = Rekomendasi::alergi($terbaru->alergi);
                foreach ($pilihan as $menu) {
                    RekomendasiMenu::firstOrCreate(
                        ['mahasiswa_id' => Auth::id(), 'menu_id' => $menu->id, 'tanggal_pembuatan' => now('Asia/Jakarta')->toDateString()],
                        [
                            'kebutuhan_kalori' => $kalori,
                            'nilai_gizi' => $menu->nilai_gizi ?: $menu->kalori.' kkal',
                            'estimasi_biaya' => $menu->harga,
                            'kesesuaian_alergi' => $alergiTercatat ? 'Bebas dari: '.implode(', ', array_map('ucfirst', $alergiTercatat)) : 'Tidak ada alergi tercatat',
                            'kesesuaian_preferensi' => $terbaru->preferensi_makanan,
                        ],
                    );
                }
            }
            $menus = $menus->sortBy(fn ($m) => [in_array($m->id, $rekomendasiIds, true) ? 0 : 1, abs($m->kalori - $kalori / 3)])->values();
        }

        $savedIds = session('saved_menus', []);

        return view('Kesehatan.rekomendasi', compact(
            'terbaru',
            'menus',
            'waktuMakan',
            'kataKunci',
            'anggaranUser',
            'tampilSemua',
            'savedIds',
            'rekomendasiIds',
            'kebutuhanKalori'
        ));
    }

    public function simpan(Request $request, $id)
    {
        $menu = MenuKantin::findOrFail($id);
        $saved = session('saved_menus', []);

        if (in_array($menu->id, $saved, true)) {
            $saved = array_values(array_diff($saved, [$menu->id]));
            $pesan = "Menu \"{$menu->nama_menu}\" dihapus dari daftar simpanan.";
        } else {
            $saved[] = $menu->id;
            $pesan = "Menu \"{$menu->nama_menu}\" disimpan ke daftar menu pilihan Anda.";
        }

        session(['saved_menus' => $saved]);

        return back()->with('success', $pesan);
    }
}
