<?php

namespace App\Http\Controllers;

use App\Models\DataKesehatan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

// FR2 Input Data Kesehatan. Control object di sequence diagram FR2: "Membuka Form Data Kesehatan",
// "Validasi Data", "Simpan Data Kesehatan". Mengelola biodata mahasiswa (sekali isi, bisa diubah)
// serta log fisik harian (TB, BB, kalori 3 waktu makan, energi) yang mewarisi biodata terakhir.
class DataKesehatanController extends Controller
{
    // Kolom profil yang diisi di halaman biodata dan diwarisi oleh setiap log fisik baru
    private const KOLOM_BIODATA = [
        'tanggal_lahir', 'umur', 'gender', 'aktivitas_harian',
        'alergi', 'anggaran_makan', 'riwayat_penyakit', 'preferensi_makanan',
    ];

    /*
    |--------------------------------------------------------------------------
    | Biodata
    |--------------------------------------------------------------------------
    */

    public function biodata()
    {
        $terbaru = DataKesehatan::where('user_id', Auth::id())->latest()->latest('id')->first();
        $fisik   = DataKesehatan::where('user_id', Auth::id())->fisikValid()->latest()->latest('id')->first();

        return view('Kesehatan.biodata', compact('terbaru', 'fisik'));
    }

    public function storeBiodata(Request $request)
    {
        $validated = $request->validate([
            'tanggal_lahir'      => 'nullable|date|before_or_equal:today',
            'jenis_kelamin'      => 'nullable|in:Laki-laki,Perempuan',
            'gender'             => 'nullable|in:laki_laki,perempuan',
            'aktivitas_harian'   => 'nullable|in:ringan,sedang,berat',
            'alergi'             => 'nullable|string|max:255',
            'anggaran_makan'     => 'nullable|integer|min:0',
            'riwayat_penyakit'   => 'nullable|string|max:500',
            'preferensi_makanan' => 'nullable|string|max:255',
        ]);

        $terbaru = DataKesehatan::where('user_id', Auth::id())->latest()->latest('id')->first();

        $tanggalLahir = $validated['tanggal_lahir'] ?? $terbaru?->tanggal_lahir;

        $profil = [
            'tanggal_lahir'      => $tanggalLahir,
            'umur'               => $tanggalLahir ? Carbon::parse($tanggalLahir)->age : $terbaru?->umur,
            'gender'             => $this->kodeGender($validated, $terbaru?->gender),
            'aktivitas_harian'   => $validated['aktivitas_harian'] ?? $terbaru?->aktivitas_harian ?? 'sedang',
            'alergi'             => $validated['alergi'] ?? null,
            'anggaran_makan'     => $validated['anggaran_makan'] ?? null,
            'riwayat_penyakit'   => $validated['riwayat_penyakit'] ?? null,
            'preferensi_makanan' => array_key_exists('preferensi_makanan', $validated)
                ? $validated['preferensi_makanan']
                : $terbaru?->preferensi_makanan,
        ];

        if ($terbaru) {
            // Ubah profil pada record terbaru, tanpa menduplikasi log fisik harian
            DataKesehatan::unguarded(fn () => $terbaru->update($this->saringKolom($profil)));
        } else {
            // Belum ada record sama sekali: buat record biodata awal tanpa pengukuran fisik
            $hariIni = now('Asia/Jakarta')->toDateString();

            DataKesehatan::unguarded(fn () => DataKesehatan::create($this->saringKolom($profil + [
                'user_id'       => Auth::id(),
                'tinggi_badan'  => 0,
                'berat_badan'   => 0,
                'tanggal'       => $hariIni,
                'tanggal_input' => $hariIni,
                'jenis_catatan' => 'biodata',
            ])));
        }

        return redirect()->route('biodata.index')
            ->with('success', 'Biodata berhasil disimpan. Target kalori dan rekomendasi menu ikut diperbarui.');
    }

    /*
    |--------------------------------------------------------------------------
    | Log fisik harian
    |--------------------------------------------------------------------------
    */

    public function create()
    {
        $biodata = DataKesehatan::where('user_id', Auth::id())->latest()->latest('id')->first();
        $fisik   = DataKesehatan::where('user_id', Auth::id())->fisikValid()->latest()->latest('id')->first();

        return view('Kesehatan.input', compact('biodata', 'fisik'));
    }

    public function store(Request $request)
    {
        $biodata = DataKesehatan::where('user_id', Auth::id())->latest()->latest('id')->first();
        $fisik   = DataKesehatan::where('user_id', Auth::id())->fisikValid()->latest()->latest('id')->first();

        $validated = $request->validate($this->aturanLog($fisik?->tinggi_badan > 0) + [
            // Opsional: biodata boleh ikut dikirim; jika kosong, biodata terakhir yang diwarisi
            'tanggal_lahir'      => 'nullable|date|before_or_equal:today',
            'jenis_kelamin'      => 'nullable|in:Laki-laki,Perempuan',
            'gender'             => 'nullable|in:laki_laki,perempuan',
            'aktivitas_harian'   => 'nullable|in:ringan,sedang,berat',
            'alergi'             => 'nullable|string|max:255',
            'riwayat_penyakit'   => 'nullable|string|max:500',
            'preferensi_makanan' => 'nullable|string|max:255',
            'anggaran_makan'     => 'nullable|integer|min:0',
        ]);

        $tinggiBadan = (float) ($validated['tinggi_badan'] ?? $fisik->tinggi_badan);
        $beratBadan  = (float) $validated['berat_badan'];

        $tanggalLahir = $validated['tanggal_lahir'] ?? $biodata?->tanggal_lahir;
        $hariIni = now('Asia/Jakarta')->toDateString();

        $payload = [
            'user_id'            => Auth::id(),
            'tanggal'            => $hariIni,
            'tanggal_input'      => $hariIni,
            'jenis_catatan'      => 'harian',
            'tinggi_badan'       => $tinggiBadan,
            'berat_badan'        => $beratBadan,
            // Biodata diwarisi otomatis dari record terakhir
            'tanggal_lahir'      => $tanggalLahir,
            'umur'               => $tanggalLahir ? Carbon::parse($tanggalLahir)->age : $biodata?->umur,
            'gender'             => $this->kodeGender($validated, $biodata?->gender),
            'aktivitas_harian'   => $validated['aktivitas_harian'] ?? $biodata?->aktivitas_harian ?? 'sedang',
            'alergi'             => $validated['alergi'] ?? $biodata?->alergi,
            'anggaran_makan'     => $validated['anggaran_makan'] ?? $biodata?->anggaran_makan,
            'riwayat_penyakit'   => $validated['riwayat_penyakit'] ?? $biodata?->riwayat_penyakit,
            'preferensi_makanan' => $validated['preferensi_makanan'] ?? $biodata?->preferensi_makanan,
        ] + $this->dataLog($validated, $tinggiBadan, $beratBadan);

        DataKesehatan::unguarded(fn () => DataKesehatan::create($this->saringKolom($payload)));

        return redirect()->route('kesehatan.index')
            ->with('success', 'Log fisik, kalori, dan energi harian berhasil dicatat.');
    }

    public function edit($id)
    {
        $data = DataKesehatan::where('user_id', Auth::id())->findOrFail($id);

        return view('Kesehatan.edit', compact('data'));
    }

    public function update(Request $request, $id)
    {
        $data = DataKesehatan::where('user_id', Auth::id())->findOrFail($id);

        $validated = $request->validate($this->aturanLog(false) + [
            'alergi'             => 'nullable|string|max:255',
            'riwayat_penyakit'   => 'nullable|string|max:500',
            'aktivitas_harian'   => 'nullable|in:ringan,sedang,berat',
            'preferensi_makanan' => 'nullable|string|max:255',
            'anggaran_makan'     => 'nullable|integer|min:0',
        ]);

        $tinggiBadan = (float) $validated['tinggi_badan'];
        $beratBadan  = (float) $validated['berat_badan'];

        $payload = array_merge(
            array_intersect_key($validated, array_flip(['alergi', 'riwayat_penyakit', 'aktivitas_harian', 'preferensi_makanan', 'anggaran_makan'])),
            ['tinggi_badan' => $tinggiBadan, 'berat_badan' => $beratBadan],
            $this->dataLog($validated, $tinggiBadan, $beratBadan, $data),
        );

        DataKesehatan::unguarded(fn () => $data->update($this->saringKolom($payload)));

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

    /*
    |--------------------------------------------------------------------------
    | Helper
    |--------------------------------------------------------------------------
    */

    // Aturan validasi log fisik harian; tinggi badan boleh kosong jika sudah pernah tercatat
    private function aturanLog(bool $tinggiOpsional): array
    {
        return [
            'tinggi_badan'  => ($tinggiOpsional ? 'nullable' : 'required') . '|numeric|min:50|max:250',
            'berat_badan'   => 'required|numeric|min:20|max:300',
            'sarapan_kkal'  => 'nullable|integer|min:0|max:5000',
            'siang_kkal'    => 'nullable|integer|min:0|max:5000',
            'malam_kkal'    => 'nullable|integer|min:0|max:5000',
            'kalori_harian' => 'nullable|integer|min:0|max:10000',
            'energi_harian' => 'nullable|integer|min:1|max:10',
            'catatan'       => 'nullable|string|max:500',
        ];
    }

    // IMT, kategori, kalori 3 waktu makan (total otomatis), energi, dan catatan
    private function dataLog(array $validated, float $tinggiBadan, float $beratBadan, ?DataKesehatan $lama = null): array
    {
        $tinggiMeter = $tinggiBadan / 100;
        $imt = round($beratBadan / ($tinggiMeter * $tinggiMeter), 2);

        $makan = [];
        foreach (['sarapan_kkal', 'siang_kkal', 'malam_kkal'] as $kolom) {
            $makan[$kolom] = array_key_exists($kolom, $validated) ? $validated[$kolom] : $lama?->{$kolom};
        }
        $totalMakan = array_sum(array_map('intval', $makan));

        $kaloriHarian = $validated['kalori_harian']
            ?? ($totalMakan > 0 ? $totalMakan : $lama?->kalori_harian);

        return $makan + [
            'imt'           => $imt,
            'kategori_imt'  => match (true) {
                $imt < 18.5 => 'Kurus',
                $imt < 25.0 => 'Normal',
                $imt < 30.0 => 'Gemuk',
                default     => 'Obesitas',
            },
            'kalori_harian' => $kaloriHarian,
            'energi_harian' => array_key_exists('energi_harian', $validated) ? $validated['energi_harian'] : $lama?->energi_harian,
            'catatan'       => array_key_exists('catatan', $validated) ? $validated['catatan'] : $lama?->catatan,
        ];
    }

    // Form memakai jenis_kelamin 'Laki-laki'/'Perempuan', database menyimpan kolom gender
    private function kodeGender(array $validated, ?string $bawaan): ?string
    {
        if (! empty($validated['jenis_kelamin'])) {
            return $validated['jenis_kelamin'] === 'Perempuan' ? 'perempuan' : 'laki_laki';
        }

        return $validated['gender'] ?? $bawaan ?? 'laki_laki';
    }

    // Simpan hanya kolom yang benar-benar ada di tabel
    private function saringKolom(array $payload): array
    {
        return array_intersect_key($payload, array_flip(Schema::getColumnListing('data_kesehatans')));
    }
}
