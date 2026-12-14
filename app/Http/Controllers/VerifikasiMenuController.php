<?php

namespace App\Http\Controllers;

use App\Models\MenuKantin;
use Illuminate\Http\Request;

// FR12 Menu Kantin (sisi ahli gizi). Control object di sequence diagram FR12: "Verifikasi Menu".
// Menampilkan menu kiriman kantin dan menyimpan hasil verifikasi ahli gizi.
class VerifikasiMenuController extends Controller
{
    public function index()
    {
        $menus = MenuKantin::orderByDesc('created_at')->get();

        return view('Gizi.menu_kantin', compact('menus'));
    }

    public function verifikasi(Request $request, $id)
    {
        $validated = $request->validate([
            'status_verifikasi' => 'required|in:Terverifikasi,Ditolak',
            'ulasan_gizi'       => 'nullable|string|max:1000',
        ]);

        MenuKantin::findOrFail($id)->update($validated + ['tanggal_verifikasi' => now()->toDateString()]);

        return back()->with('success', 'Verifikasi menu berhasil disimpan!');
    }
}
