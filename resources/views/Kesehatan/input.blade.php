@extends('layouts.app')
@section('judul', 'Input Log Kesehatan Harian')

@section('isi')
@php
    $umurBiodata = $biodata?->tanggal_lahir ? \Carbon\Carbon::parse($biodata->tanggal_lahir)->age : $biodata?->umur;
    $energiDefault = (int) old('energi_harian', 8);
@endphp

<div class="max-w-xl mx-auto space-y-4">
    <!-- BANNER RINGKASAN BIODATA AKTIF -->
    <div class="rounded-2xl p-3.5 border border-amber-900/15 flex items-center justify-between gap-3" style="background-color: #F6E4CA;">
        <div class="text-[11px] text-stone-800 min-w-0">
            <span class="font-extrabold block" style="color: #305048;">Biodata aktif (otomatis diwarisi log ini)</span>
            @if($biodata)
                <span>
                    {{ $umurBiodata ? $umurBiodata.' th' : 'Umur -' }} •
                    {{ $biodata->jenis_kelamin ?? '-' }} •
                    Aktivitas {{ \App\Support\Rekomendasi::tingkatAktivitas($biodata->aktivitas_harian) }} •
                    Alergi: {{ $biodata->alergi ?: 'Tidak ada' }} •
                    Budget: {{ $biodata->anggaran_makan ? 'Rp '.number_format($biodata->anggaran_makan, 0, ',', '.') : '-' }}
                </span>
            @else
                <span>Biodata belum diisi. Lengkapi agar target kalori dan rekomendasi menu akurat.</span>
            @endif
        </div>
        <a href="{{ route('biodata.create') }}" class="text-[11px] font-extrabold underline shrink-0" style="color: #305048;">
            {{ $biodata ? 'Ubah Biodata' : 'Isi Biodata' }}
        </a>
    </div>

    <form action="{{ route('kesehatan.store') }}" method="POST" class="space-y-4">
        @csrf
        <input type="hidden" id="inputEnergiHidden" name="energi_harian" value="{{ $energiDefault }}">

        <!-- TB & BB -->
        <section class="card space-y-3.5">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <span class="text-[10px] font-extrabold uppercase tracking-wider" style="color: #305048;">Catatan Harian</span>
                    <h2 class="text-sm font-extrabold text-stone-900">Tinggi &amp; Berat Badan Hari Ini</h2>
                </div>
                <span id="badgeBmiLive" class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800">BMI --</span>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div class="p-3 rounded-2xl bg-nutri-canvas/70 border border-stone-200/70">
                    <label for="inputTinggi" class="block text-[10px] font-bold text-stone-500 mb-1">Tinggi Badan {{ $fisik ? '' : '*' }}</label>
                    <div class="flex items-baseline gap-1">
                        <input type="number" step="0.1" min="50" max="250" id="inputTinggi" name="tinggi_badan" {{ $fisik ? '' : 'required' }}
                               value="{{ old('tinggi_badan', $fisik->tinggi_badan ?? '') }}" oninput="hitungBmi()" placeholder="170"
                               class="w-full bg-transparent text-xl font-extrabold text-stone-900 focus:outline-none">
                        <span class="text-xs font-bold text-stone-400">cm</span>
                    </div>
                </div>
                <div class="p-3 rounded-2xl bg-nutri-canvas/70 border border-stone-200/70">
                    <label for="inputBerat" class="block text-[10px] font-bold text-stone-500 mb-1">Berat Badan *</label>
                    <div class="flex items-baseline gap-1">
                        <input type="number" step="0.1" min="20" max="300" id="inputBerat" name="berat_badan" required
                               value="{{ old('berat_badan', $fisik->berat_badan ?? '') }}" oninput="hitungBmi()" placeholder="62"
                               class="w-full bg-transparent text-xl font-extrabold text-stone-900 focus:outline-none">
                        <span class="text-xs font-bold text-stone-400">kg</span>
                    </div>
                </div>
            </div>
        </section>

        <!-- KALORI 3 WAKTU MAKAN -->
        <section class="card space-y-2.5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-extrabold text-stone-900">Asupan Kalori Hari Ini (kkal)</span>
                <span id="badgeTotalKaloriHarian" class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold"
                      style="background-color: #EFD1A9; color: #305048;" aria-live="polite">
                    Total: 0 kkal
                </span>
            </div>

            <div class="grid grid-cols-3 gap-2.5">
                @foreach(['sarapan_kkal' => ['Sarapan', 'mealSarapan', 450], 'siang_kkal' => ['Makan Siang', 'mealSiang', 650], 'malam_kkal' => ['Makan Malam', 'mealMalam', 500]] as $nama => [$label, $id, $contoh])
                    <div>
                        <label for="{{ $id }}" class="block text-[10px] font-bold text-stone-500 mb-1">{{ $label }}</label>
                        <input type="number" id="{{ $id }}" name="{{ $nama }}" min="0" max="5000"
                               value="{{ old($nama) }}" oninput="hitungTotalMeal()" placeholder="{{ $contoh }}" class="input meal-input">
                    </div>
                @endforeach
            </div>
        </section>

        <!-- SKALA ENERGI 1-10 -->
        <section class="card space-y-2">
            <div class="flex items-center justify-between">
                <span id="judulEnergi" class="text-xs font-extrabold text-stone-900">Tingkat Energi &amp; Kebugaran</span>
                <span id="labelSkalaEnergi" class="text-xs font-extrabold" style="color: #305048;">{{ $energiDefault }} / 10</span>
            </div>

            <div class="grid grid-cols-10 gap-1" role="radiogroup" aria-labelledby="judulEnergi">
                @for($i = 1; $i <= 10; $i++)
                    <button type="button" onclick="pilihEnergi({{ $i }})" data-energi="{{ $i }}" role="radio" aria-label="Energi {{ $i }}"
                            class="energi-btn py-2 rounded-xl text-xs font-extrabold border transition">
                        {{ $i }}
                    </button>
                @endfor
            </div>
            <div class="flex justify-between text-[10px] text-stone-400 font-semibold">
                <span>1 (Sangat Lelah)</span>
                <span>10 (Sangat Bugar)</span>
            </div>
        </section>

        <!-- CATATAN HARIAN -->
        <section class="card">
            <label for="inputCatatan" class="block text-[11px] font-bold text-stone-700 mb-1">Catatan Harian (opsional)</label>
            <textarea id="inputCatatan" name="catatan" rows="2" maxlength="500" class="input"
                      placeholder="Misal: Olahraga sore 30 menit, minum air 2L">{{ old('catatan') }}</textarea>
        </section>

        <button type="submit" class="btn w-full py-3.5 text-xs shadow-md">Simpan Log Harian →</button>
    </form>
</div>

<script>
    function hitungBmi() {
        const tinggi = parseFloat(document.getElementById('inputTinggi').value);
        const berat = parseFloat(document.getElementById('inputBerat').value);
        const badge = document.getElementById('badgeBmiLive');
        if (!tinggi || !berat) { badge.textContent = 'BMI --'; return; }
        const tM = tinggi / 100;
        const bmi = berat / (tM * tM);
        let status = 'Normal';
        if (bmi < 18.5) status = 'Kurus';
        else if (bmi >= 30) status = 'Obesitas';
        else if (bmi >= 25) status = 'Gemuk';
        badge.textContent = 'BMI ' + bmi.toFixed(1) + ' • ' + status;
    }

    function hitungTotalMeal() {
        let total = 0;
        document.querySelectorAll('.meal-input').forEach(el => total += parseInt(el.value) || 0);
        document.getElementById('badgeTotalKaloriHarian').textContent = 'Total: ' + total.toLocaleString('id-ID') + ' kkal';
    }

    function pilihEnergi(nilai) {
        document.getElementById('inputEnergiHidden').value = nilai;
        document.getElementById('labelSkalaEnergi').textContent = nilai + ' / 10';
        document.querySelectorAll('.energi-btn').forEach(btn => {
            const aktif = parseInt(btn.dataset.energi) === nilai;
            btn.style.backgroundColor = aktif ? '#305048' : '#F5F5F4';
            btn.style.color = aktif ? '#FFFFFF' : '#44403C';
            btn.style.borderColor = aktif ? '#305048' : '#E7E5E4';
            btn.setAttribute('aria-checked', aktif ? 'true' : 'false');
        });
    }

    window.addEventListener('DOMContentLoaded', function () {
        pilihEnergi(parseInt(document.getElementById('inputEnergiHidden').value) || 8);
        hitungBmi();
        hitungTotalMeal();
    });
</script>
@endsection
