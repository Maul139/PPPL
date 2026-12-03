@extends('layouts.app')
@section('judul', 'Edit Data Kesehatan')

@section('isi')
<div class="max-w-lg mx-auto card space-y-5">
    <div class="flex items-center justify-between gap-2 pb-3 border-b border-stone-200/70">
        <div>
            <span class="text-[10px] font-extrabold uppercase tracking-wider" style="color: #305048;">Perbarui Catatan</span>
            <h2 class="text-sm font-extrabold text-stone-900 mt-0.5">
                Edit Data Tanggal {{ $data->created_at?->format('d M Y') }}
            </h2>
        </div>
        <a href="{{ route('kesehatan.index') }}" class="text-[11px] font-bold text-stone-500 hover:text-stone-800">
            ← Kembali
        </a>
    </div>

    <form action="{{ route('kesehatan.update', $data->id) }}" method="POST" class="space-y-3">
        @csrf
        @method('PUT')

        {{-- [CATATAN BELAJAR] Berat & tinggi wajib diisi agar IMT otomatis dihitung ulang di Controller --}}
        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="block text-[11px] font-bold text-stone-600 mb-1">Tinggi Badan (Cm) *</label>
                <input type="number" step="0.1" name="tinggi_badan" required
                       value="{{ old('tinggi_badan', $data->tinggi_badan) }}" class="input">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-stone-600 mb-1">Berat Badan (Kg) *</label>
                <input type="number" step="0.1" name="berat_badan" required
                       value="{{ old('berat_badan', $data->berat_badan) }}" class="input">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-[11px] font-bold text-stone-600 mb-1">Alergi Makanan</label>
                <input type="text" name="alergi"
                       value="{{ old('alergi', $data->alergi) }}"
                       placeholder="Contoh: udang, kacang" class="input">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-stone-600 mb-1">Riwayat Penyakit</label>
                <input type="text" name="riwayat_penyakit"
                       value="{{ old('riwayat_penyakit', $data->riwayat_penyakit) }}"
                       placeholder="Contoh: Maag / Tidak ada" class="input">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-[11px] font-bold text-stone-600 mb-1">Aktivitas Harian</label>
                <select name="aktivitas_harian" class="input">
                    <option value="ringan" {{ old('aktivitas_harian', $data->aktivitas_harian) === 'ringan' ? 'selected' : '' }}>Ringan</option>
                    <option value="sedang" {{ old('aktivitas_harian', $data->aktivitas_harian) === 'sedang' ? 'selected' : '' }}>Sedang</option>
                    <option value="berat" {{ old('aktivitas_harian', $data->aktivitas_harian) === 'berat' ? 'selected' : '' }}>Berat</option>
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-stone-600 mb-1">Anggaran Makan Harian (Rp)</label>
                <input type="number" name="anggaran_makan" min="0" step="1000"
                       value="{{ old('anggaran_makan', $data->anggaran_makan) }}" class="input">
            </div>
        </div>

        <div>
            <label class="block text-[11px] font-bold text-stone-600 mb-1">Preferensi Makanan</label>
            <input type="text" name="preferensi_makanan"
                   value="{{ old('preferensi_makanan', $data->preferensi_makanan) }}" class="input">
        </div>

        {{-- [CATATAN BELAJAR] Kolom kalori & energi harian agar grafik FR-16 ikut ter-update --}}
        <div class="grid grid-cols-2 gap-3 pt-2 border-t border-stone-200/70">
            <div>
                <label class="block text-[11px] font-bold text-stone-600 mb-1">Kalori Harian (kkal)</label>
                <input type="number" name="kalori_harian" min="0"
                       value="{{ old('kalori_harian', $data->kalori_harian) }}" class="input">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-stone-600 mb-1">Tingkat Energi (1–10)</label>
                <input type="number" name="energi_harian" min="1" max="10"
                       value="{{ old('energi_harian', $data->energi_harian) }}" class="input">
            </div>
        </div>

        <div>
            <label class="block text-[11px] font-bold text-stone-600 mb-1">Catatan Tambahan</label>
            <textarea name="catatan" rows="2" class="input">{{ old('catatan', $data->catatan) }}</textarea>
        </div>

        <div class="flex items-center justify-end gap-2 pt-2">
            <a href="{{ route('kesehatan.index') }}"
               class="px-4 py-2.5 rounded-xl bg-stone-200/80 text-stone-700 font-bold text-xs">
                Batal
            </a>
            <button type="submit" class="btn">
                Simpan Perubahan
            </button>
        </div>
    </form>
</div>
@endsection
