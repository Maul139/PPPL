<?php

namespace App\Http\Controllers;

use App\Models\DataKesehatan;
use App\Models\MenuKantin;
use App\Models\RekomendasiMenu;
use App\Support\Rekomendasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// FR12 Menu Kantin (sisi mahasiswa). Control object di sequence diagram FR12: "Tampilkan Menu Terverifikasi".
// Menampilkan menu kantin terverifikasi dan histori menu sehat yang pernah direkomendasikan.
class MenuSehatKantinController extends Controller
{
    public function index(Request $request)
    {
        $kategori = $request->query('kategori', 'semua');

        $query = MenuKantin::where('status_verifikasi', 'Terverifikasi');
        if ($kategori !== 'semua') {
            $query->where('kategori', $kategori);
        }

        $menus = $query->orderByDesc('tanggal_verifikasi')->orderByDesc('created_at')->get();

        // FR-41: menu sehat yang pernah direkomendasikan kepada mahasiswa ini, dan masih terverifikasi
        $historiMenu = RekomendasiMenu::with('menu')->where('mahasiswa_id', Auth::id())
            ->whereHas('menu', fn ($q) => $q->where('status_verifikasi', 'Terverifikasi'))
            ->orderByDesc('tanggal_pembuatan')->orderByDesc('id')
            ->take(9)->get();

        $alergi = Rekomendasi::alergi(DataKesehatan::where('user_id', Auth::id())->latest()->value('alergi'));
        $alergiMenu = $menus->mapWithKeys(fn ($m) => [$m->id => collect($alergi)->filter(
            fn ($a) => str_contains(strtolower($m->nama_menu.' '.$m->deskripsi.' '.$m->nilai_gizi), $a))->map('ucfirst')->implode(', ')]);

        return view('Kesehatan.kantin', compact('menus', 'historiMenu', 'kategori', 'alergiMenu'));
    }
}
