<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\DataKesehatan;
use App\Models\SesiKonsultasi;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

// Fitur pendukung ahli gizi di luar FR9: progres mahasiswa (FR5, ahli gizi melihat progres mahasiswa
// yang berkonsultasi dengannya) dan verifikasi akun kantin (bagian FR12). Dashboard FR9 ada di DashboardGiziController,
// verifikasi menu FR12 ada di VerifikasiMenuController.
class GiziController extends Controller
{
    public function progres(int $id)
    {
        // Hanya mahasiswa yang berkonsultasi dengan ahli gizi ini
        abort_unless(SesiKonsultasi::where('mahasiswa_id', $id)->where('status', '!=', 'Dibatalkan')
            ->whereHas('slot', fn ($q) => $q->where('ahli_gizi_id', Auth::id()))->exists(), 404);

        $mahasiswa = User::findOrFail($id);
        $data = DataKesehatan::where('user_id', $id)->orderBy('tanggal_input')->orderBy('id')->get();

        return view('Gizi.progres', compact('mahasiswa', 'data'));
    }

    // Akun kantin yang daftar sendiri menunggu verifikasi ahli gizi sebelum bisa login
    public function akunKantin()
    {
        $akun = User::where('role', 'kantin')->orderByDesc('created_at')->get();
        [$terverifikasi, $menunggu] = $akun->partition(fn ($u) => $u->status_verifikasi === 'Terverifikasi');

        return view('Gizi.akun_kantin', compact('menunggu', 'terverifikasi'));
    }

    public function verifikasiKantin(Request $request, int $id)
    {
        $validated = $request->validate([
            'status_verifikasi' => 'required|in:Terverifikasi,Menunggu Verifikasi',
        ]);

        $akun = User::where('role', 'kantin')->findOrFail($id);
        $akun->forceFill($validated)->save();

        return back()->with('success', $validated['status_verifikasi'] === 'Terverifikasi'
            ? "Akun kantin {$akun->name} terverifikasi dan sudah bisa login."
            : "Verifikasi akun kantin {$akun->name} dicabut.");
    }
}
