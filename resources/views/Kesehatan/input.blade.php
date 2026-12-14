@extends('layouts.app')
@php
    // Halaman yang sama dipakai untuk edit: $data = catatan yang diubah
    $data = $data ?? null;
    $isi = $data ?? $terbaru;
@endphp
@section('judul', $data ? 'Edit Data Kesehatan Harian' : 'Input Data Kesehatan Harian')

@section('isi')
<div class="max-w-lg mx-auto space-y-4">
    @if(! $data)
    <!-- Banner Ringkasan Biodata Tersimpan -->
    <div class="rounded-2xl p-3.5 border border-amber-900/15 flex items-center justify-between gap-3"
         style="background-color: #F6E4CA;">
        <div class="text-[11px] text-stone-800">
            <span class="font-extrabold block" style="color: #305048;">Parameter Biodata Otomatis Terpakai</span>
            <span>
                TB {{ $terbaru?->tinggi_badan ?? '-' }} cm •
                Alergi: {{ $terbaru?->alergi ?: 'Tidak ada' }} •
                Budget: {{ $terbaru?->anggaran_makan ? 'Rp ' . number_format($terbaru->anggaran_makan, 0, ',', '.') : '-' }}
            </span>
        </div>
        <a href="{{ route('kesehatan.biodata') }}" class="text-[11px] font-extrabold underline shrink-0" style="color: #305048;">
            Lihat Profil
        </a>
    </div>
    @endif

    <form action="{{ $data ? route('kesehatan.update', $data->id) : route('kesehatan.store') }}" method="POST" class="card space-y-4">
        @csrf
        @if($data) @method('PUT') @endif
        <input type="hidden" name="mode_input" value="harian">

        <div>
            <span class="text-[10px] font-extrabold uppercase tracking-wider" style="color: #305048;">Pelacakan Harian</span>
            <h2 class="text-sm font-extrabold text-stone-900">{{ $data ? 'Edit Catatan Tanggal '.$data->created_at?->format('d M Y') : 'Catat Fisik & Asupan Kalori Hari Ini' }}</h2>
        </div>

        <!-- Tinggi Badan & Berat Badan Selalu Tampil -->
        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="block text-[11px] font-bold text-stone-700 mb-1">Tinggi Badan (cm) *</label>
                <input type="number" step="0.1" name="tinggi_badan" required
                       value="{{ old('tinggi_badan', $isi?->tinggi_badan) }}"
                       placeholder="170" class="input font-extrabold text-sm">
            </div>

            <div>
                <label class="block text-[11px] font-bold text-stone-700 mb-1">Berat Badan (kg) *</label>
                <input type="number" step="0.1" name="berat_badan" required
                       value="{{ old('berat_badan', $isi?->berat_badan) }}"
                       placeholder="71" class="input font-extrabold text-sm">
            </div>
        </div>

        <!-- Asupan Kalori 3 Waktu Makan -->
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
                           value="{{ old('sarapan_kkal', $data?->sarapan_kkal) }}" oninput="hitungTotalMeal()"
                           placeholder="450" class="input">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-stone-500 mb-1">Makan Siang</label>
                    <input type="number" id="mealSiang" name="siang_kkal" min="0"
                           value="{{ old('siang_kkal', $data?->siang_kkal) }}" oninput="hitungTotalMeal()"
                           placeholder="650" class="input">
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-stone-500 mb-1">Makan Malam</label>
                    <input type="number" id="mealMalam" name="malam_kkal" min="0"
                           value="{{ old('malam_kkal', $data?->malam_kkal) }}" oninput="hitungTotalMeal()"
                           placeholder="500" class="input">
                </div>
            </div>
        </div>

        <div>
            <label class="block text-[11px] font-bold text-stone-700 mb-1">Catatan Harian (Opsional)</label>
            <input type="text" name="catatan" value="{{ old('catatan', $data?->catatan) }}"
                   placeholder="Misal: Olahraga sore 30 menit, minum air 2L" class="input">
        </div>

        <button type="submit" class="btn w-full py-3.5 text-xs shadow-md">
            {{ $data ? 'Simpan Perubahan' : 'Simpan Data Harian →' }}
        </button>
        @if($data)
            <a href="{{ route('kesehatan.index') }}" class="block text-center text-[11px] font-bold text-stone-500 hover:text-stone-800">Batal</a>
        @endif
    </form>
</div>

<script>
    function hitungTotalMeal() {
        const s = parseInt(document.getElementById('mealSarapan').value) || 0;
        const si = parseInt(document.getElementById('mealSiang').value) || 0;
        const m = parseInt(document.getElementById('mealMalam').value) || 0;
        document.getElementById('badgeTotalKaloriHarian').textContent = 'Total: ' + (s + si + m).toLocaleString('id-ID') + ' kkal';
    }

    window.addEventListener('DOMContentLoaded', function () {
        hitungTotalMeal();
    });
</script>
@endsection
