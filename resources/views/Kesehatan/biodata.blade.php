@extends('layouts.app')
@section('judul', 'Profil Fisik & Biodata')

@section('isi')
@php
    $profil = $terbaru;
    $tglLahirDefault = old('tanggal_lahir', $profil?->tanggal_lahir ? \Carbon\Carbon::parse($profil->tanggal_lahir)->format('Y-m-d') : '');
    $genderDefault = old('jenis_kelamin', $profil?->jenis_kelamin ?? 'Laki-laki');
    $aktivitasDefault = old('aktivitas_harian', $profil?->aktivitas_harian ?? 'sedang');
    $alergiDefault = old('alergi', $profil?->alergi ?? '');
    $anggaranDefault = old('anggaran_makan', $profil?->anggaran_makan ?? '');
    $riwayatPenyakitDefault = old('riwayat_penyakit', $profil?->riwayat_penyakit ?? '');
    $preferensiDefault = old('preferensi_makanan', $profil?->preferensi_makanan ?? '');

    $tinggiVal = ($profil?->tinggi_badan && $profil->tinggi_badan > 0) ? $profil->tinggi_badan : null;
    $beratVal  = ($profil?->berat_badan && $profil->berat_badan > 0) ? $profil->berat_badan : null;
    
    $opsiAktivitas = [
        'ringan' => ['judul' => 'Aktivitas Ringan', 'faktor' => '1.375', 'desc' => 'Kuliah duduk, minim jalan kaki, jarang olahraga'],
        'sedang' => ['judul' => 'Aktivitas Sedang', 'faktor' => '1.55',  'desc' => 'Kuliah reguler, praktikum, aktif jalan kaki antar gedung'],
        'berat'  => ['judul' => 'Aktivitas Berat',  'faktor' => '1.725', 'desc' => 'Olahraga rutin, UKM fisik, atau latihan intens'],
    ];
    $aktifInfo = $opsiAktivitas[$aktivitasDefault] ?? $opsiAktivitas['sedang'];
@endphp

<div class="max-w-xl mx-auto space-y-4">
    <form id="formProfilBiodata" action="{{ route('kesehatan.biodata.store') }}" method="POST" class="space-y-4">
        @csrf
        <input type="hidden" id="inputJenisKelamin" name="jenis_kelamin" value="{{ $genderDefault }}">
        <input type="hidden" id="inputAktivitas" name="aktivitas_harian" value="{{ $aktivitasDefault }}">
        <input type="hidden" id="inputAlergiHidden" name="alergi" value="{{ $alergiDefault }}">
        <input type="hidden" id="inputTinggiHidden" value="{{ $tinggiVal }}">
        <input type="hidden" id="inputBeratHidden" value="{{ $beratVal }}">

        <div class="flex items-center justify-between gap-2 px-1">
            <p class="text-[11px] text-stone-500">
                Ringkasan profil &amp; laporan parameter tubuhmu saat ini.
            </p>
            <a href="{{ route('kesehatan.create') }}" class="text-[11px] font-extrabold whitespace-nowrap hover:underline" style="color: #305048;">
                Isi Log Harian →
            </a>
        </div>

        <!-- 1. IDENTITAS, TANGGAL LAHIR & JENIS KELAMIN -->
        <section class="card space-y-4">
            <div class="flex items-center gap-3.5 pb-3 border-b border-stone-100">
                <div class="w-14 h-14 rounded-2xl flex items-center justify-center text-white text-lg font-extrabold shrink-0 shadow-sm"
                     style="background-color: #305048;">
                    {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                </div>
                <div class="min-w-0 flex-1">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider" style="color: #305048;">Akun Mahasiswa</span>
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
                       onchange="onIdentitasBerubah()"
                       class="input font-semibold">
            </div>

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

            <!-- Verifikasi Kontekstual Identitas (Muncul hanya jika Tanggal Lahir / Gender diubah) -->
            <div id="verifikasiIdentitas" class="hidden pt-3 border-t border-stone-100">
                <div class="p-3 rounded-2xl border border-amber-900/15 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5"
                     style="background-color: #F6E4CA;">
                    <p class="text-[11px] font-semibold text-stone-800">
                        Simpan perubahan tanggal lahir atau jenis kelamin?
                    </p>
                    <div class="flex items-center gap-2 shrink-0">
                        <button type="button" onclick="batalIdentitas()"
                                class="px-3 py-1.5 rounded-xl text-[11px] font-bold bg-white/80 text-stone-600 hover:bg-white">
                            Batal
                        </button>
                        <button type="submit"
                                class="px-3.5 py-1.5 rounded-xl text-[11px] font-extrabold text-white shadow-sm"
                                style="background-color: #305048;">
                            Simpan
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <!-- 2. PARAMETER FISIK (VIEW-ONLY + 1 CTA VERIFIKASI KE HOME) -->
        <section class="card space-y-3.5">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-extrabold text-stone-900">Parameter Fisik</span>
                <span id="badgeBmiLive" class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800">
                    BMI -- • Normal
                </span>
            </div>

            <!-- Tampilan Laporan View-Only -->
            <div class="grid grid-cols-2 gap-3">
                <div class="p-3.5 rounded-2xl bg-stone-50 border border-stone-200/70">
                    <span class="block text-[10px] font-bold text-stone-500 mb-1">Tinggi Badan</span>
                    <div class="flex items-baseline justify-between">
                        <span class="text-xl font-extrabold text-stone-900">{{ $tinggiVal ?? '-' }}</span>
                        <span class="text-xs font-bold text-stone-400">cm</span>
                    </div>
                </div>

                <div class="p-3.5 rounded-2xl bg-stone-50 border border-stone-200/70">
                    <span class="block text-[10px] font-bold text-stone-500 mb-1">Berat Badan</span>
                    <div class="flex items-baseline justify-between">
                        <span class="text-xl font-extrabold text-stone-900">{{ $beratVal ?? '-' }}</span>
                        <span class="text-xs font-bold text-stone-400">kg</span>
                    </div>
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

            <!-- 1 Tombol CTA untuk Memicu Verifikasi Update -->
            <div class="pt-2 border-t border-stone-100 flex items-center justify-between gap-2">
                <span class="text-[10px] text-stone-400">Data fisik diperbarui via pencatatan harian</span>
                <button type="button" onclick="toggleVerifikasiFisik(true)" id="btnCtaFisik"
                        class="px-3 py-1.5 rounded-xl text-[11px] font-extrabold border transition hover:bg-stone-50"
                        style="color: #305048; border-color: #305048;">
                    Perbarui Data Fisik
                </button>
            </div>

            <!-- Verifikasi Kontekstual (Hanya muncul di dalam card ini saat CTA diklik) -->
            <div id="verifikasiFisik" class="hidden p-3.5 rounded-2xl border border-amber-900/15 space-y-2.5"
                 style="background-color: #F6E4CA;">
                <div class="space-y-1">
                    <span class="block text-[11px] font-extrabold" style="color: #305048;">
                        Verifikasi Pembaruan Parameter Fisik
                    </span>
                    <p class="text-[11px] text-stone-700 leading-relaxed">
                        Pembaruan tinggi dan berat badan dilakukan melalui halaman <strong>Input Data Harian (Home)</strong> agar riwayat progres dan grafik kesehatanmu tetap tercatat. Lanjutkan ke halaman Input Harian?
                    </p>
                </div>
                <div class="flex items-center justify-end gap-2">
                    <button type="button" onclick="toggleVerifikasiFisik(false)"
                            class="px-3 py-1.5 rounded-xl text-[11px] font-bold bg-white/85 text-stone-600 hover:bg-white">
                        Batal
                    </button>
                    <a href="{{ route('kesehatan.create') }}"
                       class="px-3.5 py-1.5 rounded-xl text-[11px] font-extrabold text-white shadow-sm"
                       style="background-color: #305048;">
                        Ya, Ke Input Harian →
                    </a>
                </div>
            </div>
        </section>

        <!-- 3. AKTIVITAS HARIAN (TANPA "KAMPUS", 1 CONTAINER TERPILIH + COLLAPSE/DROPDOWN) -->
        <section class="card space-y-3">
            <div class="flex items-center justify-between">
                <span class="text-xs font-extrabold text-stone-900">Aktivitas Harian</span>
                <span id="badgeFaktorAktivitas" class="text-[11px] font-extrabold" style="color: #305048;">
                    Faktor {{ $aktifInfo['faktor'] }}
                </span>
            </div>

            <!-- 1 Container Utama: Hanya Menampilkan Aktivitas yang Dipilih -->
            <div id="containerAktivitasTerpilih"
                 class="p-3.5 rounded-2xl border flex items-center justify-between gap-3"
                 style="background-color: #ECFDF5; border-color: #305048;">
                <div class="min-w-0">
                    <span id="judulAktivitasTerpilih" class="block text-xs font-extrabold text-stone-900">
                        {{ $aktifInfo['judul'] }}
                    </span>
                    <span id="descAktivitasTerpilih" class="block text-[11px] text-stone-600 mt-0.5">
                        {{ $aktifInfo['desc'] }}
                    </span>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <span id="faktorAktivitasTerpilih" class="px-2 py-1 rounded-lg text-[10px] font-extrabold bg-white/90" style="color: #305048;">
                        {{ $aktifInfo['faktor'] }}x
                    </span>
                    <button type="button" onclick="toggleDropdownAktivitas()"
                            class="px-2.5 py-1.5 rounded-xl text-[11px] font-extrabold bg-white border border-stone-200 text-stone-800 hover:bg-stone-50 flex items-center gap-1">
                        <span>Ganti</span>
                        <span id="chevronAktivitas" class="text-[10px] transition-transform">▾</span>
                    </button>
                </div>
            </div>

            <!-- Collapse / Dropdown Pilihan Aktivitas Lain -->
            <div id="dropdownAktivitas" class="hidden space-y-2 pt-1">
                <span class="block text-[10px] font-bold text-stone-400 px-1">Pilih tingkat aktivitas harianmu:</span>
                @foreach($opsiAktivitas as $kode => $info)
                    <button type="button" onclick="pilihAktivitas('{{ $kode }}')" id="optAktivitas_{{ $kode }}"
                            class="w-full text-left p-3 rounded-2xl border transition flex items-center justify-between gap-3 bg-stone-50 hover:bg-stone-100/80 border-stone-200">
                        <div>
                            <span class="block text-xs font-extrabold text-stone-900">{{ $info['judul'] }}</span>
                            <span class="block text-[11px] text-stone-500 mt-0.5">{{ $info['desc'] }}</span>
                        </div>
                        <span class="px-2 py-1 rounded-lg text-[10px] font-extrabold bg-white shrink-0" style="color: #305048;">
                            {{ $info['faktor'] }}x
                        </span>
                    </button>
                @endforeach
            </div>

            <!-- Verifikasi Kontekstual Aktivitas (Muncul hanya setelah memilih opsi baru) -->
            <div id="verifikasiAktivitas" class="hidden p-3 rounded-2xl border border-amber-900/15 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5"
                 style="background-color: #F6E4CA;">
                <p class="text-[11px] font-semibold text-stone-800">
                    Terapkan perubahan tingkat aktivitas &amp; hitung ulang target kalori?
                </p>
                <div class="flex items-center gap-2 shrink-0">
                    <button type="button" onclick="batalAktivitas()"
                            class="px-3 py-1.5 rounded-xl text-[11px] font-bold bg-white/85 text-stone-600 hover:bg-white">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-3.5 py-1.5 rounded-xl text-[11px] font-extrabold text-white shadow-sm"
                            style="background-color: #305048;">
                        Verifikasi &amp; Simpan
                    </button>
                </div>
            </div>
        </section>

        <!-- 4. ESTIMASI TARGET NUTRISI HARIAN -->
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
                <span id="labelTujuan" class="px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800">
                    Pertahankan
                </span>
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

        <!-- 5. CARD MANDIRI: ALERGI & PANTANGAN MAKANAN (VIEW-ONLY + 1 CTA + VERIFIKASI KONTEKSTUAL) -->
        <section class="card space-y-3">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <span class="block text-xs font-extrabold text-stone-900">Alergi &amp; Pantangan Makanan</span>
                    <span class="block text-[11px] text-stone-500">Menyaring otomatis menu kantin yang mengandung alergenmu.</span>
                </div>
                <button type="button" onclick="mulaiVerifikasiAlergi()" id="btnCtaAlergi"
                        class="px-3 py-1.5 rounded-xl text-[11px] font-extrabold border shrink-0 transition hover:bg-stone-50"
                        style="color: #305048; border-color: #305048;">
                    Ubah Alergi
                </button>
            </div>

            <!-- Tampilan View-Only Daftar Alergi -->
            <div id="alergiViewOnlyBox" class="p-3 rounded-2xl bg-stone-50 border border-stone-200/70">
                <div id="alergiViewBadges" class="flex flex-wrap gap-1.5"></div>
            </div>

            <!-- Langkah 1 Verifikasi Kontekstual (Di dalam card, muncul saat CTA diklik) -->
            <div id="verifikasiAlergiKonfirmasi" class="hidden p-3.5 rounded-2xl border border-amber-900/15 space-y-2.5"
                 style="background-color: #F6E4CA;">
                <div class="space-y-1">
                    <span class="block text-[11px] font-extrabold" style="color: #305048;">
                        Verifikasi Perubahan Alergi
                    </span>
                    <p class="text-[11px] text-stone-700">
                        Perubahan daftar alergi akan langsung memperbarui filter rekomendasi menu kantin. Lanjutkan mengedit daftar alergi?
                    </p>
                </div>
                <div class="flex items-center justify-end gap-2">
                    <button type="button" onclick="batalEditAlergi()"
                            class="px-3 py-1.5 rounded-xl text-[11px] font-bold bg-white/85 text-stone-600 hover:bg-white">
                        Batal
                    </button>
                    <button type="button" onclick="bukaEditorAlergi()"
                            class="px-3.5 py-1.5 rounded-xl text-[11px] font-extrabold text-white shadow-sm"
                            style="background-color: #305048;">
                        Ya, Edit Alergi
                    </button>
                </div>
            </div>

            <!-- Langkah 2 Editor Kontekstual (Di dalam card, muncul setelah verifikasi disetujui) -->
            <div id="editorAlergiPanel" class="hidden pt-3 border-t border-stone-100 space-y-3">
                <div id="chipAlergiContainer" class="flex flex-wrap gap-2">
                    @foreach(['Kacang', 'Laktosa / Susu', 'Seafood', 'Gluten', 'Telur'] as $itemAlergi)
                        <button type="button" onclick="toggleAlergiChip('{{ $itemAlergi }}')"
                                data-alergi="{{ $itemAlergi }}"
                                class="alergi-chip px-3 py-1.5 rounded-full text-[11px] font-bold border transition">
                            {{ $itemAlergi }}
                        </button>
                    @endforeach
                </div>

                <div class="flex gap-2">
                    <input type="text" id="customAlergiText" placeholder="Tambah alergi lain (misal: Udang)" class="input flex-1">
                    <button type="button" onclick="tambahAlergiKustom()"
                            class="px-3.5 py-2 rounded-xl bg-stone-200/80 hover:bg-stone-300/70 text-[11px] font-extrabold text-stone-800 whitespace-nowrap">
                        + Tambah
                    </button>
                </div>

                <div class="flex items-center justify-end gap-2 pt-1">
                    <button type="button" onclick="batalEditAlergi()"
                            class="px-3.5 py-2 rounded-xl text-[11px] font-bold bg-stone-100 text-stone-600 hover:bg-stone-200/70">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-4 py-2 rounded-xl text-[11px] font-extrabold text-white shadow-sm"
                            style="background-color: #305048;">
                        Simpan Perubahan Alergi
                    </button>
                </div>
            </div>
        </section>

        <!-- 6. CARD MANDIRI: ANGGARAN MAKAN & RIWAYAT PENYAKIT (TERPISAH DARI ALERGI) -->
        <section class="card space-y-3">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <span class="block text-xs font-extrabold text-stone-900">Anggaran Makan &amp; Kondisi Khusus</span>
                    <span class="block text-[11px] text-stone-500">Acuan batas harga menu harian &amp; catatan medis.</span>
                </div>
                <button type="button" onclick="toggleEditorAnggaran(true)" id="btnCtaAnggaran"
                        class="px-3 py-1.5 rounded-xl text-[11px] font-extrabold border shrink-0 transition hover:bg-stone-50"
                        style="color: #305048; border-color: #305048;">
                    Ubah Anggaran
                </button>
            </div>

            <!-- Tampilan View-Only Anggaran & Riwayat Penyakit -->
            <div id="anggaranViewOnlyBox" class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <div class="p-3 rounded-2xl bg-stone-50 border border-stone-200/70">
                    <span class="block text-[10px] font-bold text-stone-500 mb-0.5">Anggaran Makan Harian</span>
                    <span class="text-sm font-extrabold text-stone-900">
                        {{ $anggaranDefault !== '' && $anggaranDefault !== null ? 'Rp ' . number_format((int) $anggaranDefault, 0, ',', '.') . ' / hari' : 'Belum diatur' }}
                    </span>
                </div>
                <div class="p-3 rounded-2xl bg-stone-50 border border-stone-200/70">
                    <span class="block text-[10px] font-bold text-stone-500 mb-0.5">Riwayat Penyakit</span>
                    <span class="text-sm font-extrabold text-stone-900">
                        {{ $riwayatPenyakitDefault ?: 'Tidak ada' }}
                    </span>
                </div>
                <div class="p-3 rounded-2xl bg-stone-50 border border-stone-200/70 sm:col-span-2">
                    <span class="block text-[10px] font-bold text-stone-500 mb-0.5">Preferensi Makanan</span>
                    <span class="text-sm font-extrabold text-stone-900">{{ $preferensiDefault ?: 'Belum diatur' }}</span>
                </div>
            </div>

            <!-- Verifikasi & Editor Kontekstual Anggaran (Hanya muncul di dalam card ini saat CTA diklik) -->
            <div id="editorAnggaranPanel" class="hidden p-3.5 rounded-2xl border border-amber-900/15 space-y-3"
                 style="background-color: #F6E4CA;">
                <div class="space-y-0.5">
                    <span class="block text-[11px] font-extrabold" style="color: #305048;">
                        Verifikasi &amp; Ubah Anggaran Makan
                    </span>
                    <p class="text-[11px] text-stone-700">
                        Perubahan anggaran akan langsung menyesuaikan filter harga pada halaman Rekomendasi Menu.
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-[11px] font-bold text-stone-700 mb-1">Anggaran Makan Harian (Rp)</label>
                        <input type="number" id="inputAnggaranMakan" name="anggaran_makan" min="0" step="1000"
                               value="{{ $anggaranDefault }}"
                               placeholder="Contoh: 35000" class="input bg-white">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-stone-700 mb-1">Riwayat Penyakit (Opsional)</label>
                        <input type="text" id="inputRiwayatPenyakit" name="riwayat_penyakit" maxlength="255"
                               value="{{ $riwayatPenyakitDefault }}"
                               placeholder="Contoh: Maag / Tidak ada" class="input bg-white">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-bold text-stone-700 mb-1">Preferensi Makanan (Opsional)</label>
                        <input type="text" id="inputPreferensi" name="preferensi_makanan" maxlength="255"
                               value="{{ $preferensiDefault }}" placeholder="Contoh: ayam, sayur" class="input bg-white">
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-1">
                    <button type="button" onclick="toggleEditorAnggaran(false)"
                            class="px-3.5 py-1.5 rounded-xl text-[11px] font-bold bg-white/85 text-stone-600 hover:bg-white">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-4 py-1.5 rounded-xl text-[11px] font-extrabold text-white shadow-sm"
                            style="background-color: #305048;">
                        Verifikasi &amp; Simpan
                    </button>
                </div>
            </div>
        </section>
    </form>
</div>

<script>
    const initialTanggalLahir = @json($tglLahirDefault);
    const initialGender = @json($genderDefault);
    const initialAktivitas = @json($aktivitasDefault);
    const initialAlergiList = (@json($alergiDefault) || '')
        .split(',')
        .map(s => s.trim())
        .filter(s => s && s !== '-' && s.toLowerCase() !== 'tidak ada');
    const initialAnggaran = @json((string) $anggaranDefault);
    const initialRiwayatPenyakit = @json((string) $riwayatPenyakitDefault);
    const initialPreferensi = @json((string) $preferensiDefault);

    const dataAktivitasMap = @json($opsiAktivitas);

    let selectedGender = initialGender;
    let selectedAktivitas = initialAktivitas;
    let selectedAlergi = [...initialAlergiList];

    // --- 1. IDENTITAS ---
    function onIdentitasBerubah() {
        hitungSemuaMetrik();
        const tglSekarang = document.getElementById('inputTanggalLahir').value;
        const berubah = (tglSekarang !== initialTanggalLahir) || (selectedGender !== initialGender);
        document.getElementById('verifikasiIdentitas').classList.toggle('hidden', !berubah);
    }

    function batalIdentitas() {
        document.getElementById('inputTanggalLahir').value = initialTanggalLahir;
        pilihGender(initialGender, false);
        document.getElementById('verifikasiIdentitas').classList.add('hidden');
    }

    function pilihGender(gender, cekPerubahan = true) {
        selectedGender = gender;
        document.getElementById('inputJenisKelamin').value = gender;

        [document.getElementById('btnGenderLaki'), document.getElementById('btnGenderPerempuan')].forEach(b => {
            b.style.backgroundColor = '#F5F5F4';
            b.style.color = '#44403C';
            b.style.borderColor = '#E7E5E4';
        });

        const aktif = gender === 'Perempuan'
            ? document.getElementById('btnGenderPerempuan')
            : document.getElementById('btnGenderLaki');
        aktif.style.backgroundColor = '#305048';
        aktif.style.color = '#FFFFFF';
        aktif.style.borderColor = '#305048';

        hitungSemuaMetrik();
        if (cekPerubahan) onIdentitasBerubah();
    }

    // --- 2. PARAMETER FISIK (VERIFIKASI KONTEKSTUAL KE HOME) ---
    function toggleVerifikasiFisik(tampilkan) {
        document.getElementById('verifikasiFisik').classList.toggle('hidden', !tampilkan);
        document.getElementById('btnCtaFisik').classList.toggle('hidden', tampilkan);
    }

    // --- 3. AKTIVITAS HARIAN (1 CONTAINER + COLLAPSE/DROPDOWN) ---
    function toggleDropdownAktivitas() {
        const dd = document.getElementById('dropdownAktivitas');
        const chev = document.getElementById('chevronAktivitas');
        const terbuka = !dd.classList.contains('hidden');
        dd.classList.toggle('hidden', terbuka);
        chev.style.transform = terbuka ? 'rotate(0deg)' : 'rotate(180deg)';
    }

    function pilihAktivitas(kode, tutupDropdown = true) {
        selectedAktivitas = kode;
        document.getElementById('inputAktivitas').value = kode;

        const info = dataAktivitasMap[kode] || dataAktivitasMap['sedang'];
        document.getElementById('judulAktivitasTerpilih').textContent = info.judul;
        document.getElementById('descAktivitasTerpilih').textContent = info.desc;
        document.getElementById('faktorAktivitasTerpilih').textContent = info.faktor + 'x';
        document.getElementById('badgeFaktorAktivitas').textContent = 'Faktor ' + info.faktor;

        ['ringan', 'sedang', 'berat'].forEach(k => {
            const btn = document.getElementById('optAktivitas_' + k);
            if (!btn) return;
            btn.style.backgroundColor = k === kode ? '#ECFDF5' : '#FAFAF9';
            btn.style.borderColor = k === kode ? '#305048' : '#E7E5E4';
        });

        if (tutupDropdown) {
            document.getElementById('dropdownAktivitas').classList.add('hidden');
            document.getElementById('chevronAktivitas').style.transform = 'rotate(0deg)';
        }

        document.getElementById('verifikasiAktivitas').classList.toggle('hidden', kode === initialAktivitas);
        hitungSemuaMetrik();
    }

    function batalAktivitas() {
        pilihAktivitas(initialAktivitas, true);
        document.getElementById('verifikasiAktivitas').classList.add('hidden');
    }

    // --- 5. ALERGI & PANTANGAN (VIEW-ONLY + VERIFIKASI & EDITOR DI DALAM CARD) ---
    function renderAlergiViewOnly() {
        const container = document.getElementById('alergiViewBadges');
        container.innerHTML = '';

        if (selectedAlergi.length === 0) {
            const empty = document.createElement('span');
            empty.className = 'text-[11px] font-semibold text-stone-500';
            empty.textContent = 'Tidak ada alergi atau pantangan makanan tercatat.';
            container.appendChild(empty);
            return;
        }

        selectedAlergi.forEach(item => {
            const pill = document.createElement('span');
            pill.className = 'px-3 py-1 rounded-full text-[11px] font-extrabold';
            pill.style.backgroundColor = '#EFD1A9';
            pill.style.color = '#305048';
            pill.textContent = item;
            container.appendChild(pill);
        });
    }

    function mulaiVerifikasiAlergi() {
        document.getElementById('btnCtaAlergi').classList.add('hidden');
        document.getElementById('verifikasiAlergiKonfirmasi').classList.remove('hidden');
    }

    function bukaEditorAlergi() {
        document.getElementById('verifikasiAlergiKonfirmasi').classList.add('hidden');
        document.getElementById('editorAlergiPanel').classList.remove('hidden');
        renderAlergiChips();
    }

    function batalEditAlergi() {
        selectedAlergi = [...initialAlergiList];
        document.getElementById('inputAlergiHidden').value = selectedAlergi.join(', ');
        renderAlergiViewOnly();
        renderAlergiChips();
        document.getElementById('verifikasiAlergiKonfirmasi').classList.add('hidden');
        document.getElementById('editorAlergiPanel').classList.add('hidden');
        document.getElementById('btnCtaAlergi').classList.remove('hidden');
    }

    function renderAlergiChips() {
        document.getElementById('inputAlergiHidden').value = selectedAlergi.join(', ');

        // Pastikan alergi kustom yang sudah tersimpan ikut muncul sebagai chip
        const container = document.getElementById('chipAlergiContainer');
        selectedAlergi.forEach(item => {
            const ada = Array.from(container.querySelectorAll('.alergi-chip'))
                .some(b => b.getAttribute('data-alergi').toLowerCase() === item.toLowerCase());
            if (!ada) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'alergi-chip px-3 py-1.5 rounded-full text-[11px] font-bold border transition';
                btn.setAttribute('data-alergi', item);
                btn.textContent = item;
                btn.onclick = () => toggleAlergiChip(item);
                container.appendChild(btn);
            }
        });

        document.querySelectorAll('.alergi-chip').forEach(btn => {
            const nama = btn.getAttribute('data-alergi');
            const aktif = selectedAlergi.some(a => a.toLowerCase() === nama.toLowerCase());
            btn.style.backgroundColor = aktif ? '#EFD1A9' : '#F5F5F4';
            btn.style.color = aktif ? '#305048' : '#57534E';
            btn.style.borderColor = aktif ? 'rgba(120,53,15,0.25)' : '#E7E5E4';
        });

        renderAlergiViewOnly();
    }

    function toggleAlergiChip(nama) {
        const idx = selectedAlergi.findIndex(a => a.toLowerCase() === nama.toLowerCase());
        if (idx >= 0) selectedAlergi.splice(idx, 1);
        else selectedAlergi.push(nama);
        renderAlergiChips();
    }

    function tambahAlergiKustom() {
        const input = document.getElementById('customAlergiText');
        const val = (input.value || '').trim();
        if (!val) return;

        if (!selectedAlergi.some(a => a.toLowerCase() === val.toLowerCase())) {
            selectedAlergi.push(val);
        }
        input.value = '';
        renderAlergiChips();
    }

    // --- 6. ANGGARAN MAKAN (CARD MANDIRI + VERIFIKASI KONTEKSTUAL) ---
    function toggleEditorAnggaran(tampilkan) {
        document.getElementById('editorAnggaranPanel').classList.toggle('hidden', !tampilkan);
        document.getElementById('btnCtaAnggaran').classList.toggle('hidden', tampilkan);
        if (!tampilkan) {
            document.getElementById('inputAnggaranMakan').value = initialAnggaran;
            document.getElementById('inputRiwayatPenyakit').value = initialRiwayatPenyakit;
            document.getElementById('inputPreferensi').value = initialPreferensi;
        }
    }

    // --- KALKULASI BMI & BMR ---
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

        const tinggi = parseFloat(document.getElementById('inputTinggiHidden').value) || 170;
        const berat = parseFloat(document.getElementById('inputBeratHidden').value) || 62;
        const tinggiM = tinggi / 100;
        const bmi = berat / (tinggiM * tinggiM);

        let statusBmi = 'Normal (Ideal)';
        if (bmi < 18.5) statusBmi = 'Kurus';
        else if (bmi > 27) statusBmi = 'Obesitas';
        else if (bmi > 25) statusBmi = 'Gemuk';

        document.getElementById('badgeBmiLive').textContent = 'BMI ' + bmi.toFixed(1) + ' • ' + statusBmi;

        const minIdeal = Math.round(18.5 * tinggiM * tinggiM);
        const maxIdeal = Math.round(25 * tinggiM * tinggiM);
        document.getElementById('labelBeratIdeal').textContent = 'Ideal: ' + minIdeal + '–' + maxIdeal + ' kg';

        const faktorMap = { ringan: 1.375, sedang: 1.55, berat: 1.725 };
        const faktor = faktorMap[selectedAktivitas] || 1.55;
        const offsetGender = selectedGender === 'Perempuan' ? -161 : 5;
        const selisih = bmi < 18.5 ? 400 : (bmi > 25 ? -500 : 0);
        document.getElementById('labelTujuan').textContent = selisih > 0 ? 'Naikkan berat' : (selisih < 0 ? 'Turunkan berat' : 'Pertahankan');
        const kalori = Math.max(Math.round(((10 * berat) + (6.25 * tinggi) - (5 * umur) + offsetGender) * faktor) + selisih, 1200);

        document.getElementById('liveKaloriTarget').textContent = kalori.toLocaleString('id-ID');
        document.getElementById('liveKarbo').textContent = Math.round((kalori * 0.55) / 4) + ' g';
        document.getElementById('liveProtein').textContent = Math.round((kalori * 0.15) / 4) + ' g';
        document.getElementById('liveLemak').textContent = Math.round((kalori * 0.30) / 9) + ' g';
    }

    window.addEventListener('DOMContentLoaded', function () {
        pilihGender(selectedGender, false);
        pilihAktivitas(selectedAktivitas, true);
        renderAlergiChips();
        hitungSemuaMetrik();
    });
</script>
@endsection
