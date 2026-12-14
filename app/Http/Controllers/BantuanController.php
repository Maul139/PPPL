<?php

namespace App\Http\Controllers;

use App\Models\LaporanBantuan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class BantuanController extends Controller
{
    public const FITUR = ['Chat Admin', 'Login & Akun', 'Data Kesehatan', 'Rekomendasi Menu', 'Menu Kantin', 'Konsultasi', 'Edukasi', 'Pengingat', 'Lainnya'];

    public function index()
    {
        $admin = Auth::user()->role === 'admin';
        $laporan = LaporanBantuan::with('user')
            ->when(! $admin, fn ($q) => $q->where('user_id', Auth::id()))
            ->orderByDesc('updated_at')->paginate(20);

        return view('Bantuan.index', ['laporan' => $laporan, 'admin' => $admin, 'fitur' => self::FITUR]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'fitur' => 'required|in:'.implode(',', self::FITUR),
            'isi' => 'required|string|max:2000',
        ]);

        $laporan = DB::transaction(function () use ($data) {
            $laporan = LaporanBantuan::create(['user_id' => Auth::id(), 'fitur' => $data['fitur']]);
            $laporan->pesan()->create(['pengirim_id' => Auth::id(), 'isi' => $data['isi']]);

            return $laporan;
        });

        return redirect()->route('bantuan.show', $laporan->id)->with('success', 'Terkirim. Admin akan membalas di halaman ini.');
    }

    public function show(int $id)
    {
        $laporan = $this->bolehDibuka($id)->load('user', 'pesan.pengirim');

        return view('Bantuan.show', compact('laporan'));
    }

    public function kirimPesan(Request $request, int $id)
    {
        $laporan = $this->bolehDibuka($id);
        $data = $request->validate(['isi' => 'required|string|max:2000']);

        $laporan->pesan()->create($data + ['pengirim_id' => Auth::id()]);
        // Balasan baru membuka lagi laporan yang sudah selesai
        $laporan->fill(['status' => 'Terbuka'])->touch();

        return back();
    }

    public function selesai(int $id)
    {
        $this->bolehDibuka($id)->update(['status' => 'Selesai']);

        return back()->with('success', 'Laporan ditandai selesai.');
    }

    // Hanya pelapor dan admin
    private function bolehDibuka(int $id): LaporanBantuan
    {
        $laporan = LaporanBantuan::findOrFail($id);
        abort_unless(Auth::user()->role === 'admin' || (int) $laporan->user_id === Auth::id(), 404);

        return $laporan;
    }
}
