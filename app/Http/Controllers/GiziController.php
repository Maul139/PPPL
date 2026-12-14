<?php

namespace App\Http\Controllers;

use App\Models\DataKesehatan;
use App\Models\SesiKonsultasi;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

// Fitur pendukung ahli gizi di luar FR9: progres mahasiswa (FR5, ahli gizi melihat progres mahasiswa
// yang berkonsultasi dengannya). Dashboard FR9 ada di DashboardGiziController, verifikasi menu FR12 ada di
// VerifikasiMenuController. Verifikasi akun (termasuk kantin) dikelola Admin di AkunController.
class GiziController extends Controller
{
    public function progres(int $id)
    {
        // Hanya mahasiswa yang berkonsultasi dengan ahli gizi ini
        abort_unless(SesiKonsultasi::where('mahasiswa_id', $id)->where('status', '!=', 'Dibatalkan')
            ->whereHas('slot', fn ($q) => $q->where('ahli_gizi_id', Auth::id()))->exists(), 404);

        $mahasiswa = User::findOrFail($id);
        // Record biodata awal (berat_badan = 0) bukan pengukuran, jadi tidak ikut ditampilkan
        $data = DataKesehatan::where('user_id', $id)->where('berat_badan', '>', 0)
            ->orderBy('tanggal_input')->orderBy('id')->get();

        return view('Gizi.progres', compact('mahasiswa', 'data'));
    }
}
