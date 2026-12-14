<?php

namespace App\Http\Controllers;

use App\Models\DataKesehatan;
use App\Models\MenuKantin;
use Carbon\Carbon;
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

        // Grafik: satu titik per tanggal catatan; tiap angka memakai isian terbaru hari itu
        $tanggal = fn ($r) => Carbon::parse($r->tanggal_input ?? $r->created_at)->toDateString();
        $riwayatGrafik = $semuaRiwayat->sortByDesc('id')->groupBy($tanggal)->sortKeys()
            ->map(fn ($hari, $tgl) => [
                'tanggal' => Carbon::parse($tgl)->format('d M'),
                'berat'   => $hari->first()->berat_badan,
                'imt'     => $hari->first()->imt,
                'kalori'  => $hari->pluck('kalori_harian')->filter()->first(),
            ]);
        if ($rentang === '7') {
            $riwayatGrafik = $riwayatGrafik->take(-7);
        } elseif ($rentang === '30') {
            $sejak = now('Asia/Jakarta')->subDays(29)->toDateString();
            $riwayatGrafik = $riwayatGrafik->filter(fn ($v, $tgl) => $tgl >= $sejak);
        }
        $riwayatGrafik = $riwayatGrafik->values();

        $targetKalori = Rekomendasi::targetKalori($terbaru);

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
            'riwayat'            => $semuaRiwayat->sortByDesc(fn ($r) => [$tanggal($r), $r->id])->values(),
            'terbaru'            => $terbaru,
            'profilBelumLengkap' => $profilBelumLengkap,
            'riwayatGrafik'      => $riwayatGrafik,
            'rentang'            => $rentang,
            'jenis'              => $jenis,
            'targetKalori'       => $targetKalori,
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

    public function biodata()
    {
        $terbaru = DataKesehatan::where('user_id', Auth::id())->latest()->first();

        // Tinggi & berat diisi lewat input harian; tanpa itu belum ada catatan untuk dilengkapi
        if (! $terbaru) {
            return redirect()->route('kesehatan.create')->with('success', 'Isi tinggi dan berat badan dulu.');
        }

        return view('Kesehatan.biodata', compact('terbaru'));
    }

    // Biodata melengkapi catatan terakhir, supaya grafik harian tidak bertambah titik
    public function storeBiodata(Request $request)
    {
        $data = $request->validate([
            'tanggal_lahir'      => 'nullable|date|before_or_equal:today',
            'jenis_kelamin'      => 'nullable|in:Laki-laki,Perempuan',
            'aktivitas_harian'   => 'nullable|in:ringan,sedang,berat',
            'alergi'             => 'nullable|string|max:255',
            'anggaran_makan'     => 'nullable|integer|min:0|max:100000000',
            'riwayat_penyakit'   => 'nullable|string|max:255',
            'preferensi_makanan' => 'nullable|string|max:255',
        ]);

        $catatan = DataKesehatan::where('user_id', Auth::id())->latest()->firstOrFail();

        if (! empty($data['jenis_kelamin'])) {
            $data['gender'] = $data['jenis_kelamin'] === 'Perempuan' ? 'perempuan' : 'laki_laki';
        }
        if (! empty($data['tanggal_lahir'])) {
            $data['umur'] = Carbon::parse($data['tanggal_lahir'])->age;
        }

        $kolom = array_flip(Schema::getColumnListing('data_kesehatans'));
        DataKesehatan::unguarded(fn () => $catatan->update(array_intersect_key($data, $kolom)));

        return back()->with('success', 'Biodata berhasil disimpan.');
    }

    public function create()
    {
        $terbaru = DataKesehatan::where('user_id', Auth::id())->latest()->first();

        return view('Kesehatan.input', compact('terbaru'));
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
            'riwayat_penyakit'   => 'nullable|string|max:255',
            'aktivitas_harian'   => 'nullable|string|max:20',
            'preferensi_makanan' => 'nullable|string|max:255',
            'anggaran_makan'     => 'nullable|integer|min:0|max:100000000',
            'kalori_harian'      => 'nullable|integer|min:0|max:10000',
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

        $kategoriImt = Rekomendasi::statusGizi($imt);

        $totalMeal = (int) ($validated['sarapan_kkal'] ?? 0)
            + (int) ($validated['siang_kkal'] ?? 0)
            + (int) ($validated['malam_kkal'] ?? 0);

        $hariIni = now('Asia/Jakarta')->toDateString();
        // Asupan kemarin tidak boleh terhitung sebagai asupan hari ini
        $warisan = ($validated['mode_input'] ?? 'profil') === 'profil'
            && $sebelumnya?->tanggal_input && Carbon::parse($sebelumnya->tanggal_input)->toDateString() === $hariIni
            ? $sebelumnya : null;

        $kaloriHarian = $validated['kalori_harian']
            ?? ($totalMeal > 0 ? $totalMeal : $warisan?->kalori_harian);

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
            'sarapan_kkal'       => $validated['sarapan_kkal'] ?? $warisan?->sarapan_kkal,
            'siang_kkal'       => $validated['siang_kkal'] ?? $warisan?->siang_kkal,
            'malam_kkal'       => $validated['malam_kkal'] ?? $warisan?->malam_kkal,
            'catatan'            => $validated['catatan'] ?? null,
        ];

        $kolomTabel = Schema::getColumnListing('data_kesehatans');
        $dataBersih = array_intersect_key($payload, array_flip($kolomTabel));

        DataKesehatan::unguarded(fn () => DataKesehatan::create($dataBersih));

        // Catatan pertama: lanjut lengkapi biodata
        if (! $sebelumnya) {
            return redirect()->route('kesehatan.biodata')->with('success', 'Data tersimpan. Lengkapi biodata supaya target kalori akurat.');
        }

        $pesan = ($validated['mode_input'] ?? 'profil') === 'harian'
            ? 'Log kalori harian berhasil dicatat.'
            : 'Profil fisik dan target nutrisi harian berhasil disimpan.';

        return redirect()->route('kesehatan.index')->with('success', $pesan);
    }

    public function edit($id)
    {
        $data = DataKesehatan::where('user_id', Auth::id())->findOrFail($id);

        return view('Kesehatan.input', compact('data'));
    }

    public function update(Request $request, $id)
    {
        $data = DataKesehatan::where('user_id', Auth::id())->findOrFail($id);

        $validated = $request->validate([
            'tinggi_badan'       => 'required|numeric|min:50|max:250',
            'berat_badan'        => 'required|numeric|min:20|max:300',
            'sarapan_kkal'       => 'nullable|integer|min:0|max:5000',
            'siang_kkal'         => 'nullable|integer|min:0|max:5000',
            'malam_kkal'         => 'nullable|integer|min:0|max:5000',
            'kalori_harian'      => 'nullable|integer|min:0|max:10000',
            'catatan'            => 'nullable|string|max:500',
        ]);

        $tinggiMeter = $validated['tinggi_badan'] / 100;
        $imt = round($validated['berat_badan'] / ($tinggiMeter * $tinggiMeter), 2);
        $kategoriImt = Rekomendasi::statusGizi($imt);

        $payload = array_merge($validated, [
            'imt'          => $imt,
            'kategori_imt' => $kategoriImt,
        ]);

        // Total ikut rincian makan; catatan lama yang hanya punya total dibiarkan
        $makan = ['sarapan_kkal', 'siang_kkal', 'malam_kkal'];
        $total = array_sum(array_map(fn ($k) => (int) ($validated[$k] ?? 0), $makan));
        if ($total > 0 || $data->only($makan) != array_fill_keys($makan, null)) {
            $payload['kalori_harian'] = $total ?: null;
        }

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
        $terbaru = DataKesehatan::where('user_id', Auth::id())->latest()->first();
        $kategori = in_array($request->query('kategori'), ['makanan', 'minuman', 'camilan'], true)
            ? $request->query('kategori') : 'semua';
        $menus = collect();
        $gizi = null;

        // Rekomendasi murni hasil hitungan; pencarian menu ada di katalog
        if ($terbaru) {
            $target = Rekomendasi::targetKalori($terbaru);
            $asupan = Rekomendasi::asupanHariIni(Auth::id());
            $sisa = max($target - $asupan['total'], 0);
            $status = Rekomendasi::statusGizi((float) $terbaru->imt);
            $gizi = compact('target', 'asupan', 'sisa', 'status') + [
                'imt' => $terbaru->imt,
                'peringatan' => Rekomendasi::peringatanBulanan($terbaru),
            ];

            $query = MenuKantin::where('status_verifikasi', 'Terverifikasi');
            if ($kategori !== 'semua') {
                $query->where('kategori', $kategori);
            }
            $menus = Rekomendasi::menuSesuai(
                $query->get(), $sisa, $terbaru->anggaran_makan, Rekomendasi::alergi($terbaru->alergi),
                $terbaru->preferensi_makanan, in_array($status, ['Gemuk', 'Obesitas'], true),
            );
        }

        return view('Kesehatan.rekomendasi', compact('terbaru', 'menus', 'kategori', 'gizi'));
    }

    public function kantin(Request $request)
    {
        $kategori = $request->query('kategori', 'semua');

        $query = MenuKantin::where('status_verifikasi', 'Terverifikasi');
        if ($kategori !== 'semua') {
            $query->where('kategori', $kategori);
        }
        $q = $request->query('q'); // ?q[]= tidak boleh bikin error
        $kataKunci = is_string($q) ? trim($q) : '';
        if ($kataKunci !== '') {
            $cari = '%'.mb_strtolower($kataKunci).'%';
            $query->where(fn ($q) => $q->whereRaw('lower(nama_menu) like ?', [$cari])
                ->orWhereRaw('lower(nilai_gizi) like ?', [$cari])
                ->orWhereRaw('lower(deskripsi) like ?', [$cari])
                ->orWhereRaw('lower(nama_kantin) like ?', [$cari]));
        }

        $menus = $query->orderByDesc('tanggal_verifikasi')->orderByDesc('created_at')->get();

        $alergi = Rekomendasi::alergi(DataKesehatan::where('user_id', Auth::id())->latest()->value('alergi'));
        $alergiMenu = $menus->mapWithKeys(fn ($m) => [$m->id => collect($alergi)->filter(
            fn ($a) => Rekomendasi::mengandung($m->nama_menu.' '.$m->deskripsi.' '.$m->nilai_gizi, [$a]))->map('ucfirst')->implode(', ')]);

        return view('Kesehatan.kantin', compact('menus', 'kategori', 'kataKunci', 'alergiMenu'));
    }
}
