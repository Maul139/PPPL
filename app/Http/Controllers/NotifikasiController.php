<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use App\Support\Pengingat;
use Illuminate\Support\Facades\Auth;

// FR7 Pengingat (pusat notifikasi in-app mahasiswa). Control object di sequence diagram FR7:
// "Deteksi & Kirim Pengingat", bersama App\Support\Pengingat. Menampilkan notifikasi tersimpan, menandai dibaca, dan membuka halaman terkait.
// Pengingat otomatis dibuat oleh App\Support\Pengingat saat mahasiswa membuka aplikasi (lihat AppServiceProvider).
class NotifikasiController extends Controller
{
    public function index()
    {
        // Composer layout baru jalan setelah daftar diambil, jadi pengingat hari ini dibuat di sini dulu
        Pengingat::simpanSebagaiNotifikasi(Auth::user());

        $notifikasi = Notifikasi::where('user_id', Auth::id())->latest()->latest('id')->paginate(20);

        return view('Notifikasi.index', compact('notifikasi'));
    }

    // Klik notifikasi: tandai dibaca lalu buka halaman terkait
    public function buka(int $id)
    {
        $notif = $this->milikku($id);
        $notif->tandaiDibaca();

        return $notif->url ? redirect($notif->url) : redirect()->route('notifikasi.pusat');
    }

    public function baca(int $id)
    {
        $this->milikku($id)->tandaiDibaca();

        return back();
    }

    public function bacaSemua()
    {
        Notifikasi::where('user_id', Auth::id())->belumDibaca()->update(['dibaca_pada' => now()]);

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }

    private function milikku(int $id): Notifikasi
    {
        return Notifikasi::where('user_id', Auth::id())->findOrFail($id);
    }
}
