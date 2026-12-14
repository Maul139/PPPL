@extends('layouts.app')
@section('judul', 'Biodata Mahasiswa')

@section('isi')
@php
    $tglLahirDefault  = old('tanggal_lahir', $terbaru?->tanggal_lahir ? \Carbon\Carbon::parse($terbaru->tanggal_lahir)->format('Y-m-d') : '');
    $genderDefault    = old('jenis_kelamin', $terbaru->jenis_kelamin ?? 'Laki-laki');
    $aktivitasDefault = \App\Support\Rekomendasi::tingkatAktivitas(old('aktivitas_harian', $terbaru->aktivitas_harian ?? 'sedang'));
    $alergiDefault    = old('alergi', $terbaru->alergi ?? '');
    $tinggi = $fisik?->tinggi_badan > 0 ? (float) $fisik->tinggi_badan : null;
    $berat  = $fisik?->berat_badan > 0 ? (float) $fisik->berat_badan : null;
@endphp

<div class="max-w-xl mx-auto space-y-4">
    <form id="formBiodata" action="{{ route('biodata.store') }}" method="POST" class="space-y-4">
        @csrf
        <input type="hidden" id="inputJenisKelamin" name="jenis_kelamin" value="{{ $genderDefault }}">
        <input type="hidden" id="inputAktivitas" name="aktivitas_harian" value="{{ $aktivitasDefault }}">
        <input type="hidden" id="inputAlergiHidden" name="alergi" value="{{ $alergiDefault }}">

        <p class="text-[11px] text-stone-500 px-1 leading-relaxed">
            Biodata cukup diisi sekali dan bisa diubah kapan saja. Data ini dipakai untuk menghitung
            <span class="font-bold text-stone-700">BMR (Mifflin-St Jeor)</span>, target kalori harian, serta filter otomatis alergen di menu kantin.
        </p>

        <!-- 1. KARTU IDENTITAS: TANGGAL LAHIR (UMUR OTOMATIS) & JENIS KELAMIN -->
        <section class="card space-y-4">
            <div class="flex items-center gap-3.5 pb-3 border-b border-stone-100">
                <div class="w-14 h-14 rounded-2xl flex items-center justify-center text-white text-lg font-extrabold shrink-0 shadow-sm"
                     style="background-color: #305048;">
                    {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                </div>
                <div class="min-w-0 flex-1">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider" style="color: #305048;">Identitas Mahasiswa</span>
                    <h2 class="text-sm font-extrabold text-stone-900 truncate">{{ Auth::user()->name }}</h2>
                    <p class="text-[11px] text-stone-400 truncate">{{ Auth::user()->email }}</p>
                </div>
            </div>

            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label for="inputTanggalLahir" class="text-[11px] font-bold text-stone-700">Tanggal Lahir</label>
                    <span id="badgeUmurOtomatis" class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold"
                          style="background-color: #EFD1A9; color: #305048;">
                        -- Tahun
                    </span>
                </div>
                <input type="date" id="inputTanggalLahir" name="tanggal_lahir"
                       max="{{ now('Asia/Jakarta')->toDateString() }}"
                       value="{{ $tglLahirDefault }}"
                       onchange="hitungSemuaMetrik()"
                       class="input font-semibold">
            </div>

            <div>
                <span class="block text-[11px] font-bold text-stone-700 mb-1.5">Jenis Kelamin</span>
                <div class="grid grid-cols-2 gap-2.5" role="radiogroup" aria-label="Jenis Kelamin">
                    <button type="button" onclick="pilihGender('Laki-laki')" id="btnGenderLaki" role="radio"
                            class="py-2.5 px-3 rounded-xl text-xs font-extrabold border transition flex items-center justify-center gap-1.5">
                        <span>♂</span> <span>Laki-laki</span>
                    </button>
                    <button type="button" onclick="pilihGender('Perempuan')" id="btnGenderPerempuan" role="radio"
                            class="py-2.5 px-3 rounded-xl text-xs font-extrabold border transition flex items-center justify-center gap-1.5">
                        <span>♀</span> <span>Perempuan</span>
                    </button>
                </div>
            </div>
        </section>

        <!-- 2. KARTU PARAMETER FISIK (VIEW-ONLY, DIISI LEWAT INPUT HARIAN) -->
        <section class="card space-y-3.5">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-extrabold text-stone-900">Parameter Fisik</span>
                <span id="badgeBmiLive" class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800">
                    BMI --
                </span>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div class="p-3 rounded-2xl bg-nutri-canvas/70 border border-stone-200/70">
                    <span class="block text-[10px] font-bold text-stone-500 mb-1">Tinggi Badan</span>
                    <span class="text-xl font-extrabold text-stone-900">{{ $tinggi ?? '--' }}</span>
                    <span class="text-xs font-bold text-stone-400">cm</span>
                </div>
                <div class="p-3 rounded-2xl bg-nutri-canvas/70 border border-stone-200/70">
                    <span class="block text-[10px] font-bold text-stone-500 mb-1">Berat Badan</span>
                    <span class="text-xl font-extrabold text-stone-900">{{ $berat ?? '--' }}</span>
                    <span class="text-xs font-bold text-stone-400">kg</span>
                </div>
            </div>

            <div class="space-y-1.5 pt-1">
                <div class="relative h-2.5 rounded-full overflow-hidden flex bg-stone-200">
                    <div class="w-1/4 bg-sky-300"></div>
                    <div class="w-2/4 bg-emerald-500"></div>
                    <div class="w-1/4 bg-amber-400"></div>
                </div>
                <div class="flex justify-between text-[10px] font-bold text-stone-400">
                    <span>Kurus (&lt;18.5)</span>
                    <span id="labelBeratIdeal" class="text-stone-600">Ideal: -- kg</span>
                    <span>Gemuk (&gt;25)</span>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 p-3 rounded-2xl border border-amber-900/15" style="background-color: #F6E4CA;">
                <p class="text-[11px] text-stone-700">
                    {{ $fisik ? 'TB & BB diambil dari log fisik terakhir.' : 'Belum ada data TB & BB.' }}
                    Perbarui lewat halaman Input Harian.
                </p>
                <a href="{{ route('kesehatan.create') }}" class="btn text-center whitespace-nowrap">
                    {{ $fisik ? 'Catat TB & BB Baru' : 'Isi TB & BB Sekarang' }} →
                </a>
            </div>
        </section>

        <!-- 3. KARTU AKTIVITAS HARIAN -->
        <section class="card space-y-2.5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-extrabold text-stone-900">Aktivitas Harian</span>
                <span id="badgeFaktorAktivitas" class="text-[11px] font-extrabold" style="color: #305048;">Faktor 1.55</span>
            </div>

            <div class="space-y-2" role="radiogroup" aria-label="Aktivitas Harian">
                @foreach([
                    'ringan' => ['judul' => 'Ringan', 'faktor' => '1.375', 'desc' => 'Kuliah duduk, minim jalan kaki, jarang olahraga'],
                    'sedang' => ['judul' => 'Sedang', 'faktor' => '1.55',  'desc' => 'Kuliah reguler, praktikum, aktif jalan kaki antar gedung'],
                    'berat'  => ['judul' => 'Berat',  'faktor' => '1.725', 'desc' => 'Olahraga rutin, UKM fisik, atau latihan intens'],
                ] as $kode => $info)
                    <button type="button" onclick="pilihAktivitas('{{ $kode }}')" id="cardAktivitas_{{ $kode }}" role="radio"
                            class="w-full text-left p-3 rounded-2xl border transition flex items-center justify-between gap-3">
                        <div>
                            <span class="block text-xs font-extrabold text-stone-900">{{ $info['judul'] }}</span>
                            <span class="block text-[11px] text-stone-500 mt-0.5">{{ $info['desc'] }}</span>
                        </div>
                        <span class="px-2 py-1 rounded-lg text-[10px] font-extrabold bg-white/80 shrink-0" style="color: #305048;">
                            {{ $info['faktor'] }}x
                        </span>
                    </button>
                @endforeach
            </div>
        </section>

        <!-- 4. ESTIMASI TARGET KALORI & MAKRO -->
        <section class="rounded-3xl p-4 sm:p-5 border border-amber-900/15 space-y-3.5" style="background-color: #F6E4CA;">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <span class="text-xs font-extrabold text-stone-900 block">Estimasi Target Kalori &amp; Makro</span>
                    <span class="text-[10px] text-stone-600">BMR Mifflin-St Jeor × faktor aktivitas</span>
                </div>
                <span class="px-2.5 py-0.5 rounded-full text-[9px] font-extrabold uppercase bg-white/85" style="color: #305048;">Personal</span>
            </div>

            <div>
                <span class="block text-[10px] font-bold text-stone-600">Kebutuhan Kalori</span>
                <span id="liveKaloriTarget" class="text-2xl font-extrabold text-stone-900">--</span>
                <span class="text-xs font-bold text-stone-600">kkal / hari</span>
                @unless($fisik)
                    <span class="block text-[10px] text-stone-500 mt-0.5">Sementara memakai TB 165 cm & BB 60 kg sampai log fisik diisi.</span>
                @endunless
            </div>

            <div class="h-2 rounded-full overflow-hidden flex">
                <div class="w-[55%] bg-amber-500"></div>
                <div class="w-[15%]" style="background-color: #305048;"></div>
                <div class="w-[30%] bg-stone-500"></div>
            </div>

            <div class="grid grid-cols-3 gap-2 text-center">
                <div class="bg-white/90 rounded-2xl p-2.5">
                    <span class="block text-[10px] font-bold text-amber-700">● Karbo 55%</span>
                    <span id="liveKarbo" class="text-xs font-extrabold text-stone-900 mt-0.5 block">-- g</span>
                </div>
                <div class="bg-white/90 rounded-2xl p-2.5">
                    <span class="block text-[10px] font-bold" style="color: #305048;">● Protein 15%</span>
                    <span id="liveProtein" class="text-xs font-extrabold text-stone-900 mt-0.5 block">-- g</span>
                </div>
                <div class="bg-white/90 rounded-2xl p-2.5">
                    <span class="block text-[10px] font-bold text-stone-600">● Lemak 30%</span>
                    <span id="liveLemak" class="text-xs font-extrabold text-stone-900 mt-0.5 block">-- g</span>
                </div>
            </div>
        </section>

        <!-- 5. ALERGI & PANTANGAN -->
        <section class="card space-y-3.5">
            <div>
                <span class="block text-xs font-extrabold text-stone-900">Alergi &amp; Pantangan Makanan</span>
                <span class="block text-[11px] text-stone-500">Menu kantin yang mengandung alergen terpilih otomatis disaring dari rekomendasi.</span>
            </div>

            <div id="chipAlergiContainer" class="flex flex-wrap gap-2">
                @foreach(['Kacang', 'Laktosa / Susu', 'Seafood', 'Gluten', 'Telur'] as $itemAlergi)
                    <button type="button" onclick="toggleAlergiChip(this.dataset.alergi)" data-alergi="{{ $itemAlergi }}"
                            class="alergi-chip px-3 py-1.5 rounded-full text-[11px] font-bold border transition">
                        {{ $itemAlergi }}
                    </button>
                @endforeach
            </div>

            <div class="flex gap-2">
                <label for="customAlergiText" class="sr-only">Alergi lain</label>
                <input type="text" id="customAlergiText" placeholder="Tambah alergi lain (misal: Udang)" class="input flex-1"
                       onkeydown="if (event.key === 'Enter') { event.preventDefault(); tambahAlergiKustom(); }">
                <button type="button" onclick="tambahAlergiKustom()"
                        class="px-3.5 py-2 rounded-xl bg-stone-200/80 hover:bg-stone-300/70 text-[11px] font-extrabold text-stone-800 whitespace-nowrap">
                    + Tambah
                </button>
            </div>
        </section>

        <!-- 6. ANGGARAN MAKAN HARIAN & RIWAYAT PENYAKIT -->
        <section class="card grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label for="inputAnggaran" class="block text-[11px] font-bold text-stone-700 mb-1">Anggaran Makan Harian (Rp)</label>
                <input type="number" id="inputAnggaran" name="anggaran_makan" min="0" step="1000"
                       value="{{ old('anggaran_makan', $terbaru->anggaran_makan ?? '') }}"
                       placeholder="Contoh: 35000" class="input">
            </div>
            <div>
                <label for="inputPenyakit" class="block text-[11px] font-bold text-stone-700 mb-1">Riwayat Penyakit (opsional)</label>
                <input type="text" id="inputPenyakit" name="riwayat_penyakit" maxlength="500"
                       value="{{ old('riwayat_penyakit', $terbaru->riwayat_penyakit ?? '') }}"
                       placeholder="Contoh: Maag / Tidak ada" class="input">
            </div>
        </section>

        <button type="submit" class="btn w-full py-3.5 text-xs shadow-md">Simpan Biodata →</button>
    </form>
</div>

<script>
    const TINGGI_FISIK = @json($tinggi);
    const BERAT_FISIK = @json($berat);
    let selectedGender = @json($genderDefault);
    let selectedAktivitas = @json($aktivitasDefault);
    let selectedAlergi = (@json($alergiDefault) || '')
        .split(',')
        .map(s => s.trim())
        .filter(s => s && s !== '-' && s.toLowerCase() !== 'tidak ada');

    function gayaPilihan(el, aktif) {
        el.style.backgroundColor = aktif ? '#305048' : '#F5F5F4';
        el.style.color = aktif ? '#FFFFFF' : '#44403C';
        el.style.borderColor = aktif ? '#305048' : '#E7E5E4';
        el.setAttribute('aria-checked', aktif ? 'true' : 'false');
    }

    function pilihGender(gender) {
        selectedGender = gender;
        document.getElementById('inputJenisKelamin').value = gender;
        gayaPilihan(document.getElementById('btnGenderLaki'), gender !== 'Perempuan');
        gayaPilihan(document.getElementById('btnGenderPerempuan'), gender === 'Perempuan');
        hitungSemuaMetrik();
    }

    function pilihAktivitas(kode) {
        selectedAktivitas = kode;
        document.getElementById('inputAktivitas').value = kode;
        ['ringan', 'sedang', 'berat'].forEach(k => {
            const card = document.getElementById('cardAktivitas_' + k);
            card.style.backgroundColor = k === kode ? '#ECFDF5' : '#FAFAF9';
            card.style.borderColor = k === kode ? '#305048' : '#E7E5E4';
            card.setAttribute('aria-checked', k === kode ? 'true' : 'false');
        });
        const faktorMap = { ringan: '1.375', sedang: '1.55', berat: '1.725' };
        document.getElementById('badgeFaktorAktivitas').textContent = 'Faktor ' + (faktorMap[kode] || '1.55');
        hitungSemuaMetrik();
    }

    function renderAlergiChips() {
        document.getElementById('inputAlergiHidden').value = selectedAlergi.join(', ');
        const container = document.getElementById('chipAlergiContainer');
        // Alergi tersimpan yang tidak ada di daftar bawaan ditampilkan sebagai chip kustom
        selectedAlergi.forEach(nama => {
            const ada = [...container.querySelectorAll('.alergi-chip')].some(b => b.dataset.alergi.toLowerCase() === nama.toLowerCase());
            if (!ada) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'alergi-chip px-3 py-1.5 rounded-full text-[11px] font-bold border transition';
                btn.dataset.alergi = nama;
                btn.textContent = nama;
                btn.onclick = () => toggleAlergiChip(nama);
                container.appendChild(btn);
            }
        });
        container.querySelectorAll('.alergi-chip').forEach(btn => {
            const aktif = selectedAlergi.some(a => a.toLowerCase() === btn.dataset.alergi.toLowerCase());
            btn.style.backgroundColor = aktif ? '#EFD1A9' : '#F5F5F4';
            btn.style.color = aktif ? '#305048' : '#57534E';
            btn.style.borderColor = aktif ? 'rgba(120,53,15,0.25)' : '#E7E5E4';
            btn.setAttribute('aria-pressed', aktif ? 'true' : 'false');
        });
    }

    function toggleAlergiChip(nama) {
        const idx = selectedAlergi.findIndex(a => a.toLowerCase() === nama.toLowerCase());
        if (idx >= 0) selectedAlergi.splice(idx, 1); else selectedAlergi.push(nama);
        renderAlergiChips();
    }

    function tambahAlergiKustom() {
        const input = document.getElementById('customAlergiText');
        const val = (input.value || '').trim();
        if (val && !selectedAlergi.some(a => a.toLowerCase() === val.toLowerCase())) {
            selectedAlergi.push(val);
        }
        input.value = '';
        renderAlergiChips();
    }

    function hitungUmur(tglStr) {
        const lahir = new Date(tglStr);
        if (!tglStr || isNaN(lahir.getTime())) return null;
        const hariIni = new Date();
        let umur = hariIni.getFullYear() - lahir.getFullYear();
        const m = hariIni.getMonth() - lahir.getMonth();
        if (m < 0 || (m === 0 && hariIni.getDate() < lahir.getDate())) umur--;
        return Math.max(umur, 0);
    }

    function hitungSemuaMetrik() {
        const umurAsli = hitungUmur(document.getElementById('inputTanggalLahir').value);
        document.getElementById('badgeUmurOtomatis').textContent = umurAsli === null ? 'Pilih Tanggal' : umurAsli + ' Tahun';
        const umur = umurAsli ?? 20;

        if (TINGGI_FISIK && BERAT_FISIK) {
            const tM = TINGGI_FISIK / 100;
            const bmi = BERAT_FISIK / (tM * tM);
            let status = 'Normal';
            if (bmi < 18.5) status = 'Kurus';
            else if (bmi >= 30) status = 'Obesitas';
            else if (bmi >= 25) status = 'Gemuk';
            document.getElementById('badgeBmiLive').textContent = 'BMI ' + bmi.toFixed(1) + ' • ' + status;
            document.getElementById('labelBeratIdeal').textContent =
                'Ideal: ' + Math.round(18.5 * tM * tM) + '–' + Math.round(24.9 * tM * tM) + ' kg';
        }

        // Sama dengan App\Support\Rekomendasi::kebutuhanKalori (bawaan TB 165 cm, BB 60 kg)
        const tinggi = TINGGI_FISIK || 165;
        const berat = BERAT_FISIK || 60;
        const faktor = { ringan: 1.375, sedang: 1.55, berat: 1.725 }[selectedAktivitas] || 1.55;
        const offset = selectedGender === 'Perempuan' ? -161 : 5;
        const kalori = Math.max(Math.round((10 * berat + 6.25 * tinggi - 5 * umur + offset) * faktor), 1200);

        document.getElementById('liveKaloriTarget').textContent = kalori.toLocaleString('id-ID');
        document.getElementById('liveKarbo').textContent = Math.round((kalori * 0.55) / 4) + ' g';
        document.getElementById('liveProtein').textContent = Math.round((kalori * 0.15) / 4) + ' g';
        document.getElementById('liveLemak').textContent = Math.round((kalori * 0.30) / 9) + ' g';
    }

    window.addEventListener('DOMContentLoaded', function () {
        pilihGender(selectedGender);
        pilihAktivitas(selectedAktivitas);
        renderAlergiChips();
        hitungSemuaMetrik();
    });
</script>
@endsection
