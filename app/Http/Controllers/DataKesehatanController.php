<?php

namespace App\Http\Controllers;

use App\Models\DataKesehatan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

// FR2 Input Data Kesehatan. Control object di sequence diagram FR2: "Membuka Form Data Kesehatan",
// "Validasi Data", "Simpan Data Kesehatan". Membuat, menyimpan, mengubah, dan menghapus data kesehatan mahasiswa.
class DataKesehatanController extends Controller
{
    public function create(Request $request)
    {
        $terbaru = DataKesehatan::where('user_id', Auth::id())
            ->latest()
            ->first();

        $activeTab = $request->query('tab') === 'harian' && $terbaru?->tinggi_badan
            ? 'harian'
            : 'profil';

        return view('Kesehatan.input', compact('terbaru', 'activeTab'));
    }

    public function store(Request $request)
    {
        $sebelumnya = DataKesehatan::where('user_id', Auth::id())->latest()->first();

        $validated = $request->validate([
            'mode_input'         => 'nullable|in:profil,harian',
            'tinggi_badan'       => ($sebelumnya?->tinggi_badan ? 'nullable' : 'required') . '|numeric|min:50|max:250',
            'berat_badan'        => 'required|numeric|min:20|max:300',
            'tanggal_lahir'      => 'nullable|date|before_or_equal:today',
            'jenis_kelamin'      => 'nullable|string|max:20',
            'alergi'             => 'nullable|string|max:255',
            'riwayat_penyakit'   => 'nullable|string|max:500',
            'aktivitas_harian'   => 'nullable|in:ringan,sedang,berat',
            'preferensi_makanan' => 'nullable|string|max:255',
            'anggaran_makan'     => 'nullable|integer|min:0',
            'kalori_harian'      => 'nullable|integer|min:0|max:10000',
            'energi_harian'      => 'nullable|integer|min:1|max:10',
            'sarapan_kkal'       => 'nullable|integer|min:0|max:5000',
            'siang_kkal'         => 'nullable|integer|min:0|max:5000',
            'malam_kkal'         => 'nullable|integer|min:0|max:5000',
            'catatan'            => 'nullable|string|max:500',
        ]);

        // Warisi data profil lama jika mahasiswa mengisi tab Log Harian
        $tinggiBadan  = (float) ($validated['tinggi_badan'] ?? $sebelumnya?->tinggi_badan ?? 165);
        $beratBadan   = (float) $validated['berat_badan'];
        $tanggalLahir = $validated['tanggal_lahir'] ?? $sebelumnya?->tanggal_lahir;
        $umurOtomatis = $tanggalLahir
            ? Carbon::parse($tanggalLahir)->age
            : ($sebelumnya?->umur ?? null);

        $tinggiMeter = $tinggiBadan / 100;
        $imt = round($beratBadan / ($tinggiMeter * $tinggiMeter), 2);

        $kategoriImt = match (true) {
            $imt < 18.5 => 'Kurus',
            $imt < 25.0 => 'Normal',
            $imt < 30.0 => 'Gemuk',
            default     => 'Obesitas',
        };

        $totalMeal = (int) ($validated['sarapan_kkal'] ?? 0)
            + (int) ($validated['siang_kkal'] ?? 0)
            + (int) ($validated['malam_kkal'] ?? 0);

        $kaloriHarian = $validated['kalori_harian']
            ?? ($totalMeal > 0 ? $totalMeal : (($validated['mode_input'] ?? 'profil') === 'profil' ? $sebelumnya?->kalori_harian : null));

        $hariIni = now('Asia/Jakarta')->toDateString();

        $payload = [
            'user_id'            => Auth::id(),
            'tanggal'            => $hariIni,
            'tanggal_input'      => $hariIni,
            'tanggal_lahir'      => $tanggalLahir,
            'gender'             => ($validated['jenis_kelamin'] ?? $sebelumnya?->jenis_kelamin ?? 'Laki-laki') === 'Perempuan' ? 'perempuan' : 'laki_laki',
            'umur'               => $umurOtomatis,
            'tinggi_badan'       => $tinggiBadan,
            'berat_badan'        => $beratBadan,
            'imt'                => $imt,
            'kategori_imt'       => $kategoriImt,
            'alergi'             => array_key_exists('alergi', $validated) ? $validated['alergi'] : $sebelumnya?->alergi,
            'riwayat_penyakit'   => array_key_exists('riwayat_penyakit', $validated) ? $validated['riwayat_penyakit'] : $sebelumnya?->riwayat_penyakit,
            'aktivitas_harian'   => $validated['aktivitas_harian'] ?? $sebelumnya?->aktivitas_harian ?? 'sedang',
            'preferensi_makanan' => array_key_exists('preferensi_makanan', $validated) ? $validated['preferensi_makanan'] : $sebelumnya?->preferensi_makanan,
            'anggaran_makan'     => array_key_exists('anggaran_makan', $validated) ? $validated['anggaran_makan'] : $sebelumnya?->anggaran_makan,
            'kalori_harian'      => $kaloriHarian,
            'energi_harian'      => $validated['energi_harian'] ?? (($validated['mode_input'] ?? 'profil') === 'profil' ? $sebelumnya?->energi_harian : null),
            'sarapan_kkal'       => $validated['sarapan_kkal'] ?? (($validated['mode_input'] ?? 'profil') === 'profil' ? $sebelumnya?->sarapan_kkal : null),
            'siang_kkal'         => $validated['siang_kkal'] ?? (($validated['mode_input'] ?? 'profil') === 'profil' ? $sebelumnya?->siang_kkal : null),
            'malam_kkal'         => $validated['malam_kkal'] ?? (($validated['mode_input'] ?? 'profil') === 'profil' ? $sebelumnya?->malam_kkal : null),
            'catatan'            => $validated['catatan'] ?? null,
        ];

        $kolomTabel = Schema::getColumnListing('data_kesehatans');
        $dataBersih = array_intersect_key($payload, array_flip($kolomTabel));

        DataKesehatan::unguarded(fn () => DataKesehatan::create($dataBersih));

        $pesan = ($validated['mode_input'] ?? 'profil') === 'harian'
            ? 'Log kalori dan energi harian berhasil dicatat.'
            : 'Profil fisik dan target nutrisi harian berhasil disimpan.';

        return redirect()->route('kesehatan.index')->with('success', $pesan);
    }

    public function edit($id)
    {
        $data = DataKesehatan::where('user_id', Auth::id())->findOrFail($id);

        return view('Kesehatan.edit', compact('data'));
    }

    public function update(Request $request, $id)
    {
        $data = DataKesehatan::where('user_id', Auth::id())->findOrFail($id);

        $validated = $request->validate([
            'tinggi_badan'       => 'required|numeric|min:50|max:250',
            'berat_badan'        => 'required|numeric|min:20|max:300',
            'alergi'             => 'nullable|string|max:255',
            'riwayat_penyakit'   => 'nullable|string|max:500',
            'aktivitas_harian'   => 'nullable|in:ringan,sedang,berat',
            'preferensi_makanan' => 'nullable|string|max:255',
            'anggaran_makan'     => 'nullable|integer|min:0',
            'kalori_harian'      => 'nullable|integer|min:0|max:10000',
            'energi_harian'      => 'nullable|integer|min:1|max:10',
            'catatan'            => 'nullable|string|max:500',
        ]);

        $tinggiMeter = $validated['tinggi_badan'] / 100;
        $imt = round($validated['berat_badan'] / ($tinggiMeter * $tinggiMeter), 2);
        $kategoriImt = match (true) {
            $imt < 18.5 => 'Kurus',
            $imt < 25.0 => 'Normal',
            $imt < 30.0 => 'Gemuk',
            default     => 'Obesitas',
        };

        $payload = array_merge($validated, [
            'imt'          => $imt,
            'kategori_imt' => $kategoriImt,
        ]);

        $kolomTabel = Schema::getColumnListing('data_kesehatans');
        $dataBersih = array_intersect_key($payload, array_flip($kolomTabel));

        DataKesehatan::unguarded(fn () => $data->update($dataBersih));

        return redirect()->route('kesehatan.index')
            ->with('success', 'Riwayat kesehatan berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $data = DataKesehatan::where('user_id', Auth::id())->findOrFail($id);
        $data->delete();

        return redirect()->route('kesehatan.index')
            ->with('success', 'Data kesehatan berhasil dihapus.');
    }
}
