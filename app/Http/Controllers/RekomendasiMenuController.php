<?php

namespace App\Http\Controllers;

use App\Models\DataKesehatan;
use App\Models\MenuKantin;
use App\Support\Rekomendasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// FR3 Rekomendasi Menu. Control object di sequence diagram FR3: "Cek Data Kesehatan", "Cari Menu Sesuai",
// "Tampilkan Rekomendasi". Rekomendasi menu personal dihitung 100% otomatis oleh sistem (App\Support\Rekomendasi)
// dari data kesehatan mahasiswa; ahli gizi tidak mengisi rekomendasi secara manual.
class RekomendasiMenuController extends Controller
{
    public function index(Request $request)
    {
        // Gabungkan log fisik valid terbaru (TB/BB) dengan biodata terbaru (alergi, anggaran, aktivitas, dst.)
        $fisik = DataKesehatan::where('user_id', Auth::id())->where('berat_badan', '>', 0)->latest()->latest('id')->first();
        $biodata = DataKesehatan::where('user_id', Auth::id())->latest()->latest('id')->first();
        $terbaru = DataKesehatan::gabungkan($biodata, $fisik);

        $waktuMakan   = $request->query('waktu', 'semua');
        $kataKunci    = trim((string) $request->query('q', ''));
        $tampilSemua  = $request->boolean('semua_harga');
        $anggaranUser = $request->filled('anggaran')
            ? (int) $request->query('anggaran')
            : ($terbaru->anggaran_makan ?? null);

        $query = MenuKantin::where('status_verifikasi', 'Terverifikasi');

        if ($kataKunci !== '') {
            $query->where(function ($q) use ($kataKunci) {
                // LOWER(kolom) LIKE ? : pencarian tidak peka huruf besar/kecil, standar PostgreSQL
                $pola = '%'.mb_strtolower($kataKunci).'%';
                $q->whereRaw('LOWER(nama_menu) LIKE ?', [$pola])
                  ->orWhereRaw('LOWER(nilai_gizi) LIKE ?', [$pola])
                  ->orWhereRaw('LOWER(deskripsi) LIKE ?', [$pola]);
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
