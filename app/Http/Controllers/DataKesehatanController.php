<?php

namespace App\Http\Controllers;

use App\Models\DataKesehatan;
use App\Models\MenuKantin;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use App\Models\RekomendasiMenu;
use App\Support\Rekomendasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class DataKesehatanController extends Controller
{
    public function index(Request $request)
    {
        $userId  = Auth::id();
        $rentang = $request->query('rentang', '7');
        $jenis   = $request->query('jenis', 'semua');

        $semuaRiwayat = DataKesehatan::where('user_id', $userId)
            ->orderByDesc('created_at')
            ->get();

        $terbaru = $semuaRiwayat->first();
        $profilBelumLengkap = ! $terbaru || ! $terbaru->tinggi_badan || ! $terbaru->berat_badan;

        // Filter rentang waktu grafik (FR5)
        $queryGrafik = DataKesehatan::where('user_id', $userId);
        if ($rentang === '30') {
            $queryGrafik->where('created_at', '>=', now()->subDays(30));
        }

        $koleksiGrafik = $queryGrafik->orderByDesc('created_at')->get();
        if ($rentang === '7') {
            $koleksiGrafik = $koleksiGrafik->take(7);
        }
        $riwayatGrafik = $koleksiGrafik->reverse()->values();

        // Hitung BMR Mifflin-St Jeor & target kalori harian
        $berat  = (float) ($terbaru->berat_badan ?? 60);
        $tinggi = (float) ($terbaru->tinggi_badan ?? 165);
        $umur   = $terbaru?->tanggal_lahir
            ? Carbon::parse($terbaru->tanggal_lahir)->age
            : (int) ($terbaru->umur ?? 20);

        $faktorAktivitas = match ($terbaru->aktivitas_harian ?? 'sedang') {
            'ringan' => 1.375,
            'berat'  => 1.725,
            default  => 1.55,
        };
        $offsetGender = ($terbaru->jenis_kelamin ?? 'Laki-laki') === 'Perempuan' ? -161 : 5;
        $targetKalori = (int) round(((10 * $berat) + (6.25 * $tinggi) - (5 * $umur) + $offsetGender) * $faktorAktivitas);

        $sarapan = (int) ($terbaru->sarapan_kkal ?? 0);
        $siang   = (int) ($terbaru->siang_kkal ?? 0);
        $malam   = (int) ($terbaru->malam_kkal ?? 0);
        $kaloriTerkonsumsi = (int) ($terbaru->kalori_harian ?? ($sarapan + $siang + $malam));

        $karbo   = (int) ($terbaru->karbo_gram ?? round(($kaloriTerkonsumsi * 0.55) / 4));
        $protein = (int) ($terbaru->protein_gram ?? round(($kaloriTerkonsumsi * 0.15) / 4));
        $lemak   = (int) ($terbaru->lemak_gram ?? round(($kaloriTerkonsumsi * 0.30) / 9));

        $artikelTerbaru = class_exists(\App\Models\EdukasiGizi::class)
            ? \App\Models\EdukasiGizi::latest()->first()
            : null;

        $rekomendasiGizi = class_exists(\App\Models\RekomendasiGizi::class)
            ? \App\Models\RekomendasiGizi::where('mahasiswa_id', $userId)->latest()->get()
            : collect();

        return view('Kesehatan.riwayat', [
            'riwayat'            => $semuaRiwayat,
            'terbaru'            => $terbaru,
            'profilBelumLengkap' => $profilBelumLengkap,
            'riwayatGrafik'      => $riwayatGrafik,
            'rentang'            => $rentang,
            'jenis'              => $jenis,
            'targetKalori'       => max($targetKalori, 1200),
            'kaloriTerkonsumsi'  => $kaloriTerkonsumsi,
            'sarapan'            => $sarapan,
            'siang'              => $siang,
            'malam'              => $malam,
            'karbo'              => $karbo,
            'protein'            => $protein,
            'lemak'              => $lemak,
            'artikelTerbaru'     => $artikelTerbaru,
            'rekomendasiGizi'    => $rekomendasiGizi,
            'pengingat'          => \App\Support\Pengingat::untuk(Auth::user()),
        ]);
    }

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
            'aktivitas_harian'   => 'nullable|string|max:100',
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
            'aktivitas_harian'   => 'nullable|string|max:100',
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

    public function rekomendasi(Request $request)
    {
        $terbaru = DataKesehatan::where('user_id', Auth::id())
            ->latest()
            ->first();

        $waktuMakan   = $request->query('waktu', 'semua');
        $kataKunci    = trim((string) $request->query('q', ''));
        $tampilSemua  = $request->boolean('semua_harga');
        $anggaranUser = $request->filled('anggaran')
            ? (int) $request->query('anggaran')
            : ($terbaru->anggaran_makan ?? null);

        $query = MenuKantin::where('status_verifikasi', 'Terverifikasi');

        if ($kataKunci !== '') {
            $query->where(function ($q) use ($kataKunci) {
                $q->where('nama_menu', 'like', "%{$kataKunci}%")
                  ->orWhere('nilai_gizi', 'like', "%{$kataKunci}%")
                  ->orWhere('deskripsi', 'like', "%{$kataKunci}%");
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
        if ($terbaru) {
            $kalori = Rekomendasi::kebutuhanKalori($terbaru) ?? (int) ($terbaru->kalori_harian ?: 2000);
            $pilihan = Rekomendasi::menuHarian($menus, $kalori, $anggaranUser, Rekomendasi::alergi($terbaru->alergi), $terbaru->preferensi_makanan);
            $rekomendasiIds = $pilihan->pluck('id')->all();

            // FR-41: rekomendasi bawaan (tanpa filter) disimpan sebagai histori; sekali per menu per hari
            if ($kataKunci === '' && $waktuMakan === 'semua') {
                $alergiTercatat = Rekomendasi::alergi($terbaru->alergi);
                foreach ($pilihan as $menu) {
                    RekomendasiMenu::firstOrCreate(
                        ['mahasiswa_id' => Auth::id(), 'menu_id' => $menu->id, 'tanggal_pembuatan' => now('Asia/Jakarta')->toDateString()],
                        [
                            'kebutuhan_kalori' => $kalori,
                            'nilai_gizi' => $menu->nilai_gizi ?: $menu->kalori.' kkal',
                            'estimasi_biaya' => $menu->harga,
                            'kesesuaian_alergi' => $alergiTercatat ? 'Bebas dari: '.implode(', ', array_map('ucfirst', $alergiTercatat)) : 'Tidak ada alergi tercatat',
                            'kesesuaian_preferensi' => $terbaru->preferensi_makanan,
                        ],
                    );
                }
            }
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
            'rekomendasiIds'
        ));
    }

    public function simpanMenu(Request $request, $id)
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

    public function kantin(Request $request)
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

    public function exportPdf()
    {
        $riwayat = DataKesehatan::where('user_id', Auth::id())
            ->orderByDesc('created_at')
            ->get();

        $pdf = Pdf::loadView('Kesehatan.pdf', [
            'user'    => Auth::user(),
            'riwayat' => $riwayat,
        ]);

        return $pdf->download('laporan-kesehatan-' . Auth::id() . '.pdf');
    }
}
