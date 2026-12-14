<?php

namespace App\Http\Controllers;

use App\Models\PengaturanNotifikasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// FR7 Pengingat (pengaturan). Control object di sequence diagram FR7: "Atur Jadwal Pengingat", "Simpan Pengaturan".
// Mahasiswa menambah, mengaktifkan/menonaktifkan, dan menghapus pengaturan pengingat beserta frekuensinya.
// Route tetap bernama notifikasi.* (URL /pengingat) agar view lama tidak rusak.
class PengingatController extends Controller
{
    public function index()
    {
        $pengaturan = PengaturanNotifikasi::where('user_id', Auth::id())->orderBy('waktu')->get();

        return view('Pengingat.index', compact('pengaturan'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'jenis_pengingat' => 'required|string|max:100',
            'waktu' => 'required|date_format:H:i',
            'frekuensi' => 'nullable|in:'.implode(',', array_keys(PengaturanNotifikasi::FREKUENSI)),
        ]);
        $data['waktu'] .= ':00';
        $data['frekuensi'] ??= 'setiap_hari';

        PengaturanNotifikasi::create($data + ['user_id' => Auth::id(), 'metode' => 'Pop-up', 'status' => 'Aktif']);

        return back()->with('success', 'Pengingat ditambahkan.');
    }

    public function toggle(int $id)
    {
        $item = $this->milikku($id);
        $item->update(['status' => $item->status === 'Aktif' ? 'Nonaktif' : 'Aktif']);

        return back();
    }

    public function destroy(int $id)
    {
        $this->milikku($id)->delete();

        return back()->with('success', 'Pengingat dihapus.');
    }

    private function milikku(int $id): PengaturanNotifikasi
    {
        return PengaturanNotifikasi::where('user_id', Auth::id())->findOrFail($id);
    }
}
