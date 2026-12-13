@extends('layouts.app')
@section('judul', 'Profil Fisik & Log Kesehatan')

@section('isi')
@php
    $tabAwal = $activeTab ?? 'profil';
    $tglLahirDefault = old('tanggal_lahir', $terbaru?->tanggal_lahir ? \Carbon\Carbon::parse($terbaru->tanggal_lahir)->format('Y-m-d') : '');
    $genderDefault = old('jenis_kelamin', $terbaru->jenis_kelamin ?? 'Laki-laki');
    $aktivitasDefault = \App\Support\Rekomendasi::tingkatAktivitas(old('aktivitas_harian', $terbaru->aktivitas_harian ?? 'sedang'));
    $alergiDefault = old('alergi', $terbaru->alergi ?? '');
@endphp

<div class="max-w-xl mx-auto space-y-4">
    <!-- SWITCH TAB: PROFIL SEKALI ISI vs LOG HARIAN (FR2 & FR5) -->
    <div class="bg-white p-1.5 rounded-2xl border border-stone-200/80 grid grid-cols-2 gap-1.5 shadow-xs">
        <button type="button" id="btnTabProfil" onclick="switchModeInput('profil')"
                class="py-2.5 px-3 rounded-xl text-xs font-extrabold transition text-center">
            Profil Fisik &amp; Biodata
        </button>
        <button type="button" id="btnTabHarian" onclick="switchModeInput('harian')"
                class="py-2.5 px-3 rounded-xl text-xs font-extrabold transition text-center">
            Log Kalori &amp; Energi Harian
        </button>
    </div>

    <!-- =======================================================================
         TAB 1: PHYSICAL PROFILE SETUP (Sekali Isi & Bisa Diubah Sewaktu-waktu)
         ======================================================================= -->
    <form id="formProfilFisik" action="{{ route('kesehatan.store') }}" method="POST" class="space-y-4">
        @csrf
        <input type="hidden" name="mode_input" value="profil">
        <input type="hidden" id="inputJenisKelamin" name="jenis_kelamin" value="{{ $genderDefault }}">
        <input type="hidden" id="inputAktivitas" name="aktivitas_harian" value="{{ $aktivitasDefault }}">
        <input type="hidden" id="inputAlergiHidden" name="alergi" value="{{ $alergiDefault }}">

        <p class="text-[11px] text-stone-500 px-1 leading-relaxed">
            Data tubuhmu digunakan untuk menghitung <span class="font-bold text-stone-700">BMR (Mifflin-St Jeor)</span>, target kalori harian, serta filter otomatis alergen di menu kantin.
        </p>

        <!-- 1. KARTU IDENTITAS, TANGGAL LAHIR (UMUR OTOMATIS) & JENIS KELAMIN -->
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

            <!-- Tanggal Lahir -> Umur Otomatis di Badge Hijau -->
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

            <!-- Jenis Kelamin Pill Toggle -->
            <div>
                <span class="block text-[11px] font-bold text-stone-700 mb-1.5">Jenis Kelamin</span>
                <div class="grid grid-cols-2 gap-2.5">
                    <button type="button" onclick="pilihGender('Laki-laki')" id="btnGenderLaki"
                            class="py-2.5 px-3 rounded-xl text-xs font-extrabold border transition flex items-center justify-center gap-1.5">
                        <span>♂</span> <span>Laki-laki</span>
                    </button>
                    <button type="button" onclick="pilihGender('Perempuan')" id="btnGenderPerempuan"
                            class="py-2.5 px-3 rounded-xl text-xs font-extrabold border transition flex items-center justify-center gap-1.5">
                        <span>♀</span> <span>Perempuan</span>
                    </button>
                </div>
            </div>
        </section>

        <!-- 2. KARTU PARAMETER FISIK + LIVE BMI BAR -->
        <section class="card space-y-3.5">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-extrabold text-stone-900">Parameter Fisik</span>
                <span id="badgeBmiLive" class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800">
                    BMI -- • Normal
                </span>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div class="p-3 rounded-2xl bg-nutri-canvas/70 border border-stone-200/70">
                    <label for="inputTinggi" class="block text-[10px] font-bold text-stone-500 mb-1">Tinggi Badan *</label>
                    <div class="flex items-baseline gap-1">
                        <input type="number" step="0.1" id="inputTinggi" name="tinggi_badan" required
                               value="{{ old('tinggi_badan', $terbaru->tinggi_badan ?? '') }}"
                               oninput="hitungSemuaMetrik()"
                               placeholder="172"
                               class="w-full bg-transparent text-xl font-extrabold text-stone-900 focus:outline-none">
                        <span class="text-xs font-bold text-stone-400">cm</span>
                    </div>
                </div>

                <div class="p-3 rounded-2xl bg-nutri-canvas/70 border border-stone-200/70">
                    <label for="inputBerat" class="block text-[10px] font-bold text-stone-500 mb-1">Berat Badan *</label>
                    <div class="flex items-baseline gap-1">
                        <input type="number" step="0.1" id="inputBerat" name="berat_badan" required
                               value="{{ old('berat_badan', $terbaru->berat_badan ?? '') }}"
                               oninput="hitungSemuaMetrik()"
                               placeholder="64"
                               class="w-full bg-transparent text-xl font-extrabold text-stone-900 focus:outline-none">
                        <span class="text-xs font-bold text-stone-400">kg</span>
                    </div>
                </div>
            </div>

            <!-- Visual BMI Scale Bar -->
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
        </section>

        <!-- 3. KARTU AKTIVITAS HARIAN KAMPUS (PILIHAN KARTU INTERAKTIF) -->
        <section class="card space-y-2.5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-extrabold text-stone-900">Aktivitas Harian Kampus</span>
                <span id="badgeFaktorAktivitas" class="text-[11px] font-extrabold" style="color: #305048;">Faktor 1.55</span>
            </div>

            <div class="space-y-2">
                @foreach([
                    'ringan' => ['judul' => 'Aktivitas Ringan', 'faktor' => '1.375', 'desc' => 'Kuliah duduk, minim jalan kaki, jarang olahraga'],
                    'sedang' => ['judul' => 'Aktivitas Sedang', 'faktor' => '1.55',  'desc' => 'Kuliah reguler, praktikum, aktif jalan kaki antar gedung'],
                    'berat'  => ['judul' => 'Aktivitas Berat',  'faktor' => '1.725', 'desc' => 'Olahraga rutin, UKM fisik, atau latihan intens'],
                ] as $kode => $info)
                    <button type="button" onclick="pilihAktivitas('{{ $kode }}')" id="cardAktivitas_{{ $kode }}"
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

        <!-- 4. KARTU ESTIMASI TARGET NUTRISI HARIAN (LIVE BMR + MAKRO) -->
        <section class="rounded-3xl p-4 sm:p-5 border border-amber-900/15 space-y-3.5" style="background-color: #F6E4CA;">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <span class="text-xs font-extrabold text-stone-900 block">Estimasi Target Nutrisi Harian</span>
                    <span class="text-[10px] text-stone-600">Formula BMR Mifflin-St Jeor × Aktivitas</span>
                </div>
                <span class="px-2.5 py-0.5 rounded-full text-[9px] font-extrabold uppercase bg-white/85" style="color: #305048;">
                    Personal
                </span>
            </div>

            <div class="flex items-baseline justify-between">
                <div>
                    <span class="block text-[10px] font-bold text-stone-600">Kebutuhan Kalori</span>
                    <span id="liveKaloriTarget" class="text-2xl font-extrabold text-stone-900">2.000</span>
                    <span class="text-xs font-bold text-stone-600">kkal / hari</span>
                </div>
                <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800">
                    + Maintenance
                </span>
            </div>

            <!-- Bar Distribusi Makronutrien -->
            <div class="space-y-1.5">
                <div class="flex justify-between text-[10px] font-bold text-stone-600">
                    <span>Distribusi Makronutrien</span>
                    <span>100% Terdistribusi</span>
                </div>
                <div class="h-2 rounded-full overflow-hidden flex">
                    <div class="w-[55%] bg-amber-500"></div>
                    <div class="w-[15%]" style="background-color: #305048;"></div>
                    <div class="w-[30%] bg-stone-500"></div>
                </div>
            </div>

            <div class="grid grid-cols-3 gap-2 text-center">
                <div class="bg-white/90 rounded-2xl p-2.5">
                    <span class="block text-[10px] font-bold text-amber-700">● Karbo 55%</span>
                    <span id="liveKarbo" class="text-xs font-extrabold text-stone-900 mt-0.5 block">275 g</span>
                </div>
                <div class="bg-white/90 rounded-2xl p-2.5">
                    <span class="block text-[10px] font-bold" style="color: #305048;">● Protein 15%</span>
                    <span id="liveProtein" class="text-xs font-extrabold text-stone-900 mt-0.5 block">75 g</span>
                </div>
                <div class="bg-white/90 rounded-2xl p-2.5">
                    <span class="block text-[10px] font-bold text-stone-600">● Lemak 30%</span>
                    <span id="liveLemak" class="text-xs font-extrabold text-stone-900 mt-0.5 block">67 g</span>
                </div>
            </div>
        </section>

        <!-- 5. KARTU ALERGI (CHIP INTERAKTIF) & ANGGARAN MAKAN -->
        <section class="card space-y-3.5">
            <div>
                <span class="block text-xs font-extrabold text-stone-900">Alergi &amp; Pantangan Makanan</span>
                <span class="block text-[11px] text-stone-500">Pilih untuk proteksi filter menu otomatis di kantin.</span>
            </div>

            <!-- Chip Pilihan Alergi -->
            <div id="chipAlergiContainer" class="flex flex-wrap gap-2">
                @foreach(['Kacang', 'Laktosa / Susu', 'Seafood', 'Gluten', 'Telur'] as $itemAlergi)
                    <button type="button" onclick="toggleAlergiChip('{{ $itemAlergi }}')"
                            data-alergi="{{ $itemAlergi }}"
                            class="alergi-chip px-3 py-1.5 rounded-full text-[11px] font-bold border transition">
                        {{ $itemAlergi }}
                    </button>
                @endforeach
            </div>

            <!-- Tambah Alergi Kustom -->
            <div class="flex gap-2">
                <input type="text" id="customAlergiText" placeholder="Tambah alergi lain (misal: Udang)" class="input flex-1">
                <button type="button" onclick="tambahAlergiKustom()"
                        class="px-3.5 py-2 rounded-xl bg-stone-200/80 hover:bg-stone-300/70 text-[11px] font-extrabold text-stone-800 whitespace-nowrap">
                    + Tambah
                </button>
            </div>

            <div class="p-3 rounded-2xl bg-emerald-50/80 border border-emerald-200/70 text-[11px] text-emerald-900 leading-relaxed">
                <span class="font-extrabold">Proteksi Menu Aktif:</span> Menu kantin yang mengandung alergen terpilih otomatis disaring dari rekomendasi harianmu.
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-stone-100">
                <div>
                    <label class="block text-[11px] font-bold text-stone-600 mb-1">Anggaran Makan Harian (Rp)</label>
                    <input type="number" name="anggaran_makan" min="0" step="1000"
                           value="{{ old('anggaran_makan', $terbaru->anggaran_makan ?? '') }}"
                           placeholder="Contoh: 35000" class="input">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-stone-600 mb-1">Riwayat Penyakit (Opsional)</label>
                    <input type="text" name="riwayat_penyakit"
                           value="{{ old('riwayat_penyakit', $terbaru->riwayat_penyakit ?? '') }}"
                           placeholder="Contoh: Maag / Tidak ada" class="input">
                </div>
            </div>
        </section>

        <button type="submit" class="btn w-full py-3.5 text-xs shadow-md">
            Simpan Profil Fisik &amp; Biodata →
        </button>
    </form>

    <!-- =======================================================================
         TAB 2: LOG KALORI & ENERGI HARIAN (Isi Singkat Tiap Hari Tanpa Ketik TTL)
         ======================================================================= -->
    <form id="formLogHarian" action="{{ route('kesehatan.store') }}" method="POST" class="space-y-4 hidden">
        @csrf
        <input type="hidden" name="mode_input" value="harian">
        <input type="hidden" id="inputEnergiHidden" name="energi_harian" value="{{ old('energi_harian', 8) }}">

        <!-- Ringkasan Profil Tersimpan -->
        <div class="rounded-2xl p-3.5 border border-amber-900/15 flex items-center justify-between gap-2"
             style="background-color: #F6E4CA;">
            <div class="text-[11px] text-stone-800">
                <span class="font-extrabold block" style="color: #305048;">Biodata Profil Otomatis Terpakai:</span>
                <span>
                    TB {{ $terbaru->tinggi_badan ?? '-' }} cm •
                    Alergi: {{ $terbaru?->alergi ?: 'Tidak ada' }} •
                    Budget: {{ $terbaru?->anggaran_makan ? 'Rp ' . number_format($terbaru->anggaran_makan, 0, ',', '.') : '-' }}
                </span>
            </div>
            <button type="button" onclick="switchModeInput('profil')" class="text-[11px] font-extrabold underline shrink-0" style="color: #305048;">
                Ubah Profil
            </button>
        </div>

        <section class="card space-y-4">
            <div>
                <span class="text-[10px] font-extrabold uppercase tracking-wider" style="color: #305048;">Catatan Harian</span>
                <h2 class="text-sm font-extrabold text-stone-900">Catat Berat, Kalori &amp; Energi Hari Ini</h2>
            </div>

            <!-- Berat Badan Hari Ini -->
            <div>
                <label class="block text-[11px] font-bold text-stone-700 mb-1">Berat Badan Hari Ini (kg) *</label>
                <input type="number" step="0.1" name="berat_badan" required
                       value="{{ old('berat_badan', $terbaru->berat_badan ?? '') }}"
                       placeholder="64" class="input font-extrabold text-sm">
            </div>

            <!-- Asupan Kalori 3 Waktu Makan -> Otomatis Terjumlah -->
            <div class="space-y-2.5 pt-2 border-t border-stone-100">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold text-stone-700">Asupan Kalori Hari Ini (kkal)</span>
                    <span id="badgeTotalKaloriHarian" class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold"
                          style="background-color: #EFD1A9; color: #305048;">
                        Total: 0 kkal
                    </span>
                </div>

                <div class="grid grid-cols-3 gap-2.5">
                    <div>
                        <label class="block text-[10px] font-bold text-stone-500 mb-1">Sarapan</label>
                        <input type="number" id="mealSarapan" name="sarapan_kkal" min="0"
                               value="{{ old('sarapan_kkal') }}" oninput="hitungTotalMeal()"
                               placeholder="450" class="input">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-stone-500 mb-1">Makan Siang</label>
                        <input type="number" id="mealSiang" name="siang_kkal" min="0"
                               value="{{ old('siang_kkal') }}" oninput="hitungTotalMeal()"
                               placeholder="650" class="input">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-stone-500 mb-1">Makan Malam</label>
                        <input type="number" id="mealMalam" name="malam_kkal" min="0"
                               value="{{ old('malam_kkal') }}" oninput="hitungTotalMeal()"
                               placeholder="500" class="input">
                    </div>
                </div>
            </div>

            <!-- Skala Tingkat Energi Interaktif 1-10 -->
            <div class="space-y-2 pt-2 border-t border-stone-100">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold text-stone-700">Tingkat Energi &amp; Kebugaran Hari Ini</span>
                    <span id="labelSkalaEnergi" class="text-xs font-extrabold" style="color: #305048;">8 / 10</span>
                </div>

                <div class="grid grid-cols-10 gap-1">
                    @for($i = 1; $i <= 10; $i++)
                        <button type="button" onclick="pilihEnergi({{ $i }})" data-energi="{{ $i }}"
                                class="energi-btn py-2 rounded-xl text-xs font-extrabold border transition">
                            {{ $i }}
                        </button>
                    @endfor
                </div>
                <div class="flex justify-between text-[10px] text-stone-400 font-semibold">
                    <span>1 (Sangat Lelah)</span>
                    <span>10 (Sangat Bugar)</span>
                </div>
            </div>

            <div>
                <label class="block text-[11px] font-bold text-stone-700 mb-1">Catatan Singkat (Opsional)</label>
                <input type="text" name="catatan" value="{{ old('catatan') }}"
                       placeholder="Misal: Olahraga sore 30 menit, minum air 2L" class="input">
            </div>
        </section>

        <button type="submit" class="btn w-full py-3.5 text-xs shadow-md">
            Simpan Log Harian →
        </button>
    </form>
</div>

<script>
    let selectedGender = @json($genderDefault);
    let selectedAktivitas = @json($aktivitasDefault);
    let selectedAlergi = (@json($alergiDefault) || '')
        .split(',')
        .map(s => s.trim())
        .filter(s => s && s !== '-' && s.toLowerCase() !== 'tidak ada');

    function switchModeInput(mode) {
        const formProfil = document.getElementById('formProfilFisik');
        const formHarian = document.getElementById('formLogHarian');
        const btnProfil = document.getElementById('btnTabProfil');
        const btnHarian = document.getElementById('btnTabHarian');

        if (mode === 'harian') {
            formProfil.classList.add('hidden');
            formHarian.classList.remove('hidden');
            btnHarian.style.backgroundColor = '#305048';
            btnHarian.classList.add('text-white');
            btnHarian.classList.remove('text-stone-600');
            btnProfil.style.backgroundColor = 'transparent';
            btnProfil.classList.remove('text-white');
            btnProfil.classList.add('text-stone-600');
        } else {
            formHarian.classList.add('hidden');
            formProfil.classList.remove('hidden');
            btnProfil.style.backgroundColor = '#305048';
            btnProfil.classList.add('text-white');
            btnProfil.classList.remove('text-stone-600');
            btnHarian.style.backgroundColor = 'transparent';
            btnHarian.classList.remove('text-white');
            btnHarian.classList.add('text-stone-600');
        }
    }

    function pilihGender(gender) {
        selectedGender = gender;
        document.getElementById('inputJenisKelamin').value = gender;

        const btnL = document.getElementById('btnGenderLaki');
        const btnP = document.getElementById('btnGenderPerempuan');

        [btnL, btnP].forEach(b => {
            b.style.backgroundColor = '#F5F5F4';
            b.style.color = '#44403C';
            b.style.borderColor = '#E7E5E4';
        });

        const aktif = gender === 'Perempuan' ? btnP : btnL;
        aktif.style.backgroundColor = '#305048';
        aktif.style.color = '#FFFFFF';
        aktif.style.borderColor = '#305048';

        hitungSemuaMetrik();
    }

    function pilihAktivitas(kode) {
        selectedAktivitas = kode;
        document.getElementById('inputAktivitas').value = kode;

        ['ringan', 'sedang', 'berat'].forEach(k => {
            const card = document.getElementById('cardAktivitas_' + k);
            if (!card) return;
            if (k === kode) {
                card.style.backgroundColor = '#ECFDF5';
                card.style.borderColor = '#305048';
            } else {
                card.style.backgroundColor = '#FAFAF9';
                card.style.borderColor = '#E7E5E4';
            }
        });

        const faktorMap = { ringan: '1.375', sedang: '1.55', berat: '1.725' };
        document.getElementById('badgeFaktorAktivitas').textContent = 'Faktor ' + (faktorMap[kode] || '1.55');
        hitungSemuaMetrik();
    }

    function renderAlergiChips() {
        document.getElementById('inputAlergiHidden').value = selectedAlergi.join(', ');
        document.querySelectorAll('.alergi-chip').forEach(btn => {
            const nama = btn.getAttribute('data-alergi');
            const aktif = selectedAlergi.some(a => a.toLowerCase() === nama.toLowerCase());
            btn.style.backgroundColor = aktif ? '#EFD1A9' : '#F5F5F4';
            btn.style.color = aktif ? '#305048' : '#57534E';
            btn.style.borderColor = aktif ? 'rgba(120,53,15,0.25)' : '#E7E5E4';
        });
    }

    function toggleAlergiChip(nama) {
        const idx = selectedAlergi.findIndex(a => a.toLowerCase() === nama.toLowerCase());
        if (idx >= 0) {
            selectedAlergi.splice(idx, 1);
        } else {
            selectedAlergi.push(nama);
        }
        renderAlergiChips();
    }

    function tambahAlergiKustom() {
        const input = document.getElementById('customAlergiText');
        const val = (input.value || '').trim();
        if (!val) return;

        if (!selectedAlergi.some(a => a.toLowerCase() === val.toLowerCase())) {
            selectedAlergi.push(val);
            const container = document.getElementById('chipAlergiContainer');
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'alergi-chip px-3 py-1.5 rounded-full text-[11px] font-bold border transition';
            btn.setAttribute('data-alergi', val);
            btn.textContent = val;
            btn.onclick = () => toggleAlergiChip(val);
            container.appendChild(btn);
        }
        input.value = '';
        renderAlergiChips();
    }

    function hitungUmurDariTanggal(tglStr) {
        if (!tglStr) return 20;
        const lahir = new Date(tglStr);
        if (isNaN(lahir.getTime())) return 20;
        const hariIni = new Date();
        let umur = hariIni.getFullYear() - lahir.getFullYear();
        const m = hariIni.getMonth() - lahir.getMonth();
        if (m < 0 || (m === 0 && hariIni.getDate() < lahir.getDate())) umur--;
        return Math.max(umur, 10);
    }

    function hitungSemuaMetrik() {
        const tglVal = document.getElementById('inputTanggalLahir').value;
        const umur = hitungUmurDariTanggal(tglVal);
        document.getElementById('badgeUmurOtomatis').textContent = tglVal ? (umur + ' Tahun') : 'Pilih Tanggal';

        const tinggi = parseFloat(document.getElementById('inputTinggi').value) || 170;
        const berat = parseFloat(document.getElementById('inputBerat').value) || 62;
        const tinggiM = tinggi / 100;
        const bmi = berat / (tinggiM * tinggiM);

        let statusBmi = 'Normal (Ideal)';
        if (bmi < 18.5) statusBmi = 'Kurus';
        else if (bmi >= 30) statusBmi = 'Obesitas';
        else if (bmi >= 25) statusBmi = 'Gemuk';

        document.getElementById('badgeBmiLive').textContent = 'BMI ' + bmi.toFixed(1) + ' • ' + statusBmi;

        const minIdeal = Math.round(18.5 * tinggiM * tinggiM);
        const maxIdeal = Math.round(24.9 * tinggiM * tinggiM);
        document.getElementById('labelBeratIdeal').textContent = 'Ideal: ' + minIdeal + '–' + maxIdeal + ' kg';

        const faktorMap = { ringan: 1.375, sedang: 1.55, berat: 1.725 };
        const faktor = faktorMap[selectedAktivitas] || 1.55;
        const offsetGender = selectedGender === 'Perempuan' ? -161 : 5;
        const kalori = Math.max(Math.round(((10 * berat) + (6.25 * tinggi) - (5 * umur) + offsetGender) * faktor), 1200);

        document.getElementById('liveKaloriTarget').textContent = kalori.toLocaleString('id-ID');
        document.getElementById('liveKarbo').textContent = Math.round((kalori * 0.55) / 4) + ' g';
        document.getElementById('liveProtein').textContent = Math.round((kalori * 0.15) / 4) + ' g';
        document.getElementById('liveLemak').textContent = Math.round((kalori * 0.30) / 9) + ' g';
    }

    function hitungTotalMeal() {
        const s = parseInt(document.getElementById('mealSarapan').value) || 0;
        const si = parseInt(document.getElementById('mealSiang').value) || 0;
        const m = parseInt(document.getElementById('mealMalam').value) || 0;
        document.getElementById('badgeTotalKaloriHarian').textContent = 'Total: ' + (s + si + m).toLocaleString('id-ID') + ' kkal';
    }

    function pilihEnergi(nilai) {
        document.getElementById('inputEnergiHidden').value = nilai;
        document.getElementById('labelSkalaEnergi').textContent = nilai + ' / 10';
        document.querySelectorAll('.energi-btn').forEach(btn => {
            const v = parseInt(btn.getAttribute('data-energi'));
            if (v === nilai) {
                btn.style.backgroundColor = '#305048';
                btn.style.color = '#FFFFFF';
                btn.style.borderColor = '#305048';
            } else {
                btn.style.backgroundColor = '#F5F5F4';
                btn.style.color = '#44403C';
                btn.style.borderColor = '#E7E5E4';
            }
        });
    }

    window.addEventListener('DOMContentLoaded', function () {
        switchModeInput(@json($tabAwal));
        pilihGender(selectedGender);
        pilihAktivitas(selectedAktivitas);
        renderAlergiChips();
        pilihEnergi(parseInt(document.getElementById('inputEnergiHidden').value) || 8);
        hitungSemuaMetrik();
        hitungTotalMeal();
    });
</script>
@endsection
