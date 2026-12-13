@extends('layouts.app')
@section('judul', 'Dashboard & Pelacakan Kesehatan')

@section('isi')
@php
    $persenKalori = $targetKalori > 0 ? min(round(($kaloriTerkonsumsi / $targetKalori) * 100), 100) : 0;
    $keliling = 2 * pi() * 54;
    $offset = $keliling - ($persenKalori / 100) * $keliling;
@endphp

<!-- Notifikasi Prompt UC02 jika data kesehatan belum lengkap -->
@if($profilBelumLengkap)
<div class="rounded-2xl border border-amber-900/20 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
     style="background-color: #F6E4CA;">
    <div>
        <span class="text-[11px] font-extrabold uppercase tracking-wider" style="color: #305048;">Perhatian</span>
        <p class="text-xs font-bold text-stone-800 mt-0.5">Lengkapi data kesehatan Anda agar rekomendasi menu &amp; target kalori akurat.</p>
    </div>
    <a href="{{ route('kesehatan.create') }}" class="btn text-center whitespace-nowrap">
        Lengkapi Sekarang →
    </a>
</div>
@endif

@if(! empty($pengingat))
<div class="rounded-2xl border border-amber-900/20 p-4" style="background-color: #F6E4CA;">
    <span class="text-[11px] font-extrabold uppercase tracking-wider" style="color: #305048;">Pengingat</span>
    <ul class="mt-1 space-y-0.5 text-xs font-bold text-stone-800">
        @foreach($pengingat as $p)<li>• {{ $p }}</li>@endforeach
    </ul>
</div>
@endif

<!-- Banner Artikel Edukasi Terbaru ala Slide 8 Figma -->
<div class="rounded-3xl p-4 sm:p-5 border border-amber-900/10 shadow-sm flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4"
     style="background-color: #EFD1A9;">
    <div class="flex items-center gap-3.5">
        <div class="w-14 h-14 rounded-2xl flex items-center justify-center text-white shrink-0 shadow-sm"
             style="background-color: #305048;">
            <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
            </svg>
        </div>
        <div>
            <span class="text-[10px] font-extrabold uppercase tracking-wider" style="color: #305048;">Edukasi Gizi Harian</span>
            <h2 class="text-sm font-extrabold text-stone-900 mt-0.5">
                {{ $artikelTerbaru->judul ?? 'Pola Makan Seimbang untuk Mahasiswa Aktif' }}
            </h2>
            <p class="text-[11px] text-stone-700 line-clamp-1 mt-0.5">
                {{ $artikelTerbaru->konten ?? 'Pelajari cara menjaga asupan protein, serat, dan energi harian di sela jadwal kuliah.' }}
            </p>
        </div>
    </div>
    <a href="{{ route('edukasi.index') }}"
       class="px-4 py-2 rounded-xl bg-white/85 hover:bg-white text-xs font-extrabold whitespace-nowrap transition"
       style="color: #305048;">
        Baca Artikel →
    </a>
</div>

<!-- Grid Services ala Slide 8 Figma -->
<section class="card">
    <div class="flex items-center justify-between mb-3">
        <h3 class="text-xs font-extrabold uppercase tracking-wider text-stone-700">Services</h3>
    </div>

    <div class="grid grid-cols-3 sm:grid-cols-6 gap-3 text-center">
        <a href="{{ route('konsultasi.index') }}" class="group flex flex-col items-center gap-1.5">
            <div class="w-14 h-14 rounded-2xl flex items-center justify-center text-white shadow-sm group-hover:scale-105 transition"
                 style="background-color: #305048;">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                </svg>
            </div>
            <span class="text-[11px] font-bold text-stone-700">Konsultasi</span>
        </a>

        <a href="{{ route('kesehatan.create') }}" class="group flex flex-col items-center gap-1.5">
            <div class="w-14 h-14 rounded-2xl flex items-center justify-center text-white shadow-sm group-hover:scale-105 transition"
                 style="background-color: #305048;">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
            </div>
            <span class="text-[11px] font-bold text-stone-700">Input Data</span>
        </a>

        <a href="{{ route('kesehatan.rekomendasi') }}" class="group flex flex-col items-center gap-1.5">
            <div class="w-14 h-14 rounded-2xl flex items-center justify-center text-white shadow-sm group-hover:scale-105 transition"
                 style="background-color: #305048;">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                </svg>
            </div>
            <span class="text-[11px] font-bold text-stone-700">Rekomendasi</span>
        </a>

        <a href="{{ route('kesehatan.kantin') }}" class="group flex flex-col items-center gap-1.5">
            <div class="w-14 h-14 rounded-2xl flex items-center justify-center text-white shadow-sm group-hover:scale-105 transition"
                 style="background-color: #305048;">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h18v4H3V3zm2 4h14v12a2 2 0 01-2 2H7a2 2 0 01-2-2V7z"/>
                </svg>
            </div>
            <span class="text-[11px] font-bold text-stone-700">Menu Kantin</span>
        </a>

        <a href="{{ route('notifikasi.index') }}" class="group flex flex-col items-center gap-1.5">
            <div class="w-14 h-14 rounded-2xl flex items-center justify-center text-white shadow-sm group-hover:scale-105 transition"
                 style="background-color: #305048;">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <span class="text-[11px] font-bold text-stone-700">Pengingat</span>
        </a>

        <a href="{{ route('edukasi.index') }}" class="group flex flex-col items-center gap-1.5">
            <div class="w-14 h-14 rounded-2xl flex items-center justify-center text-white shadow-sm group-hover:scale-105 transition"
                 style="background-color: #305048;">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2"/>
                </svg>
            </div>
            <span class="text-[11px] font-bold text-stone-700">Edukasi</span>
        </a>
    </div>
</section>

<!-- Ringkasan Kalori, Food Diary & Nutrition ala Slide 11 Figma -->
<section class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <!-- Donut Ring Kalori -->
    <div class="card flex flex-col items-center justify-center text-center">
        <div class="relative w-36 h-36 flex items-center justify-center">
            <svg class="w-36 h-36 -rotate-90" viewBox="0 0 128 128">
                <circle cx="64" cy="64" r="54" stroke="#E5E7EB" stroke-width="11" fill="none" />
                <circle cx="64" cy="64" r="54" stroke="#305048" stroke-width="11" fill="none"
                        stroke-linecap="round"
                        stroke-dasharray="{{ $keliling }}"
                        stroke-dashoffset="{{ $offset }}" />
            </svg>
            <div class="absolute inset-0 flex flex-col items-center justify-center">
                <span class="text-xl font-extrabold text-stone-900">{{ number_format($kaloriTerkonsumsi) }}</span>
                <span class="text-[11px] font-bold text-stone-600">Calories</span>
                <span class="text-[10px] text-stone-400">of {{ number_format($targetKalori) }} Kcal</span>
            </div>
        </div>

        <div class="grid grid-cols-3 gap-2 w-full mt-4 pt-3 border-t border-stone-100 text-center">
            <div>
                <span class="block text-[10px] text-stone-400 font-semibold">IMT Terkini</span>
                <span class="text-xs font-extrabold text-stone-800">{{ $terbaru->imt ?? '-' }} ({{ $terbaru->kategori_imt ?? '-' }})</span>
            </div>
            <div>
                <span class="block text-[10px] text-stone-400 font-semibold">Berat / Tinggi</span>
                <span class="text-xs font-extrabold text-stone-800">{{ $terbaru->berat_badan ?? '-' }} kg / {{ $terbaru->tinggi_badan ?? '-' }} cm</span>
            </div>
            <div>
                <span class="block text-[10px] text-stone-400 font-semibold">Anggaran</span>
                <span class="text-xs font-extrabold" style="color: #305048;">
                    {{ $terbaru?->anggaran_makan ? 'Rp ' . number_format($terbaru->anggaran_makan, 0, ',', '.') : 'Belum diatur' }}
                </span>
            </div>
        </div>
    </div>

    <!-- Food Diary & Nutrition Progress Bars (Slide 11) -->
    <div class="card space-y-4">
        <div>
            <h3 class="text-xs font-extrabold text-stone-900 mb-2">Food Diary</h3>
            <div class="space-y-2 text-white font-bold text-[11px]">
                <div class="flex items-center justify-between px-3.5 py-2 rounded-xl" style="background-color: #305048;">
                    <span>Sarapan</span>
                    <span>{{ $sarapan }} Kcal</span>
                </div>
                <div class="flex items-center justify-between px-3.5 py-2 rounded-xl" style="background-color: #305048;">
                    <span>Makan Siang</span>
                    <span>{{ $siang }} Kcal</span>
                </div>
                <div class="flex items-center justify-between px-3.5 py-2 rounded-xl" style="background-color: #305048;">
                    <span>Makan Malam</span>
                    <span>{{ $malam }} Kcal</span>
                </div>
            </div>
        </div>

        <div>
            <h3 class="text-xs font-extrabold text-stone-900 mb-2">Nutrition</h3>
            <div class="space-y-2.5 text-[11px]">
                <div>
                    <div class="flex justify-between font-semibold text-stone-700 mb-1">
                        <span>Karbohidrat</span><span>{{ $karbo }} g</span>
                    </div>
                    <div class="w-full h-2 bg-stone-200 rounded-full overflow-hidden">
                        <div class="h-full rounded-full" style="background-color: #305048; width: {{ min(round(($karbo / 300) * 100), 100) }}%"></div>
                    </div>
                </div>
                <div>
                    <div class="flex justify-between font-semibold text-stone-700 mb-1">
                        <span>Protein</span><span>{{ $protein }} g</span>
                    </div>
                    <div class="w-full h-2 bg-stone-200 rounded-full overflow-hidden">
                        <div class="h-full rounded-full" style="background-color: #305048; width: {{ min(round(($protein / 120) * 100), 100) }}%"></div>
                    </div>
                </div>
                <div>
                    <div class="flex justify-between font-semibold text-stone-700 mb-1">
                        <span>Lemak</span><span>{{ $lemak }} g</span>
                    </div>
                    <div class="w-full h-2 bg-stone-200 rounded-full overflow-hidden">
                        <div class="h-full rounded-full" style="background-color: #305048; width: {{ min(round(($lemak / 80) * 100), 100) }}%"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Pelacakan Kesehatan Visual dengan Filter Rentang & Jenis Grafik (FR-15, FR-16, FR-17) -->
<section class="card space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h3 class="text-sm font-extrabold text-stone-900">Pelacakan Kesehatan Visual</h3>
            <p class="text-[11px] text-stone-500">Tren berat badan, IMT, asupan kalori, dan tingkat energi harian.</p>
        </div>

        <form method="GET" action="{{ route('kesehatan.index') }}" class="flex flex-wrap items-center gap-2">
            <select name="jenis" onchange="this.form.submit()" class="bg-stone-100 border border-stone-200 rounded-xl px-3 py-1.5 text-[11px] font-bold text-stone-700">
                <option value="semua" {{ $jenis === 'semua' ? 'selected' : '' }}>Semua Grafik</option>
                <option value="berat_imt" {{ $jenis === 'berat_imt' ? 'selected' : '' }}>Berat Badan &amp; IMT</option>
                <option value="energi_kalori" {{ $jenis === 'energi_kalori' ? 'selected' : '' }}>Energi Harian &amp; Kalori</option>
            </select>

            <select name="rentang" onchange="this.form.submit()" class="bg-stone-100 border border-stone-200 rounded-xl px-3 py-1.5 text-[11px] font-bold text-stone-700">
                <option value="7" {{ $rentang === '7' ? 'selected' : '' }}>7 Entri Terakhir</option>
                <option value="30" {{ $rentang === '30' ? 'selected' : '' }}>30 Hari Terakhir</option>
                <option value="all" {{ $rentang === 'all' ? 'selected' : '' }}>Semua Riwayat</option>
            </select>
        </form>
    </div>

    @if($riwayatGrafik->isEmpty())
        <div class="p-6 text-center rounded-2xl bg-stone-50 border border-stone-200/70 text-stone-500">
            Belum ada data historis, silakan input data kesehatan terlebih dahulu.
        </div>
    @else
        <div class="grid grid-cols-1 {{ $jenis === 'semua' ? 'md:grid-cols-2' : '' }} gap-4">
            {{-- Wadah tinggi tetap + min-w-0: canvas tidak melebar/menumpuk di grid 2 kolom --}}
            @if($jenis === 'semua' || $jenis === 'berat_imt')
                <div class="min-w-0 p-3.5 rounded-2xl bg-stone-50 border border-stone-200/70">
                    <h4 class="text-[11px] font-extrabold text-stone-700 mb-2">Tren Berat Badan (kg) &amp; IMT</h4>
                    <div class="relative h-64 w-full">
                        <canvas id="chartBeratImt"></canvas>
                    </div>
                </div>
            @endif

            @if($jenis === 'semua' || $jenis === 'energi_kalori')
                <div class="min-w-0 p-3.5 rounded-2xl bg-stone-50 border border-stone-200/70">
                    <h4 class="text-[11px] font-extrabold text-stone-700 mb-2">Tren Energi Harian (1–10) &amp; Kalori (kkal)</h4>
                    <div class="relative h-64 w-full">
                        <canvas id="chartEnergiKalori"></canvas>
                    </div>
                </div>
            @endif
        </div>
    @endif
</section>

<!-- Catatan / Rekomendasi dari Ahli Gizi -->
@if($rekomendasiGizi->isNotEmpty())
<section class="card space-y-2.5">
    <h3 class="text-xs font-extrabold uppercase tracking-wider text-stone-700">Catatan Evaluasi Ahli Gizi</h3>
    @foreach($rekomendasiGizi as $rek)
        <div class="p-3.5 rounded-2xl border border-amber-900/10" style="background-color: #F6E4CA;">
            <p class="text-xs font-semibold text-stone-800">{{ $rek->rekomendasi ?? $rek->catatan ?? '-' }}</p>
            <span class="block text-[10px] text-stone-500 mt-1">{{ $rek->created_at?->format('d M Y H:i') }}</span>
        </div>
    @endforeach
</section>
@endif

{{-- =======================================================================
     [CATATAN BELAJAR - BAGIAN YANG DIGANTI]
     Mengubah tampilan Riwayat Pencatatan Kesehatan menjadi responsif:
     - HP / Jendela Browser Minimize (< 640px)  -> Card per 1 baris (sm:hidden)
     - Tablet (≥ 640px) / Laptop / Desktop    -> Tetap Tabel (hidden sm:block)
     ======================================================================= --}}
<section class="card space-y-3">
    <div class="flex items-center justify-between gap-2">
        <div>
            <h3 class="text-xs font-extrabold uppercase tracking-wider text-stone-800">Riwayat Pencatatan Kesehatan</h3>
            <p class="text-[11px] text-stone-500 hidden sm:block">Catatan perkembangan berat badan, IMT, dan asupan harian.</p>
        </div>
        <a href="{{ route('kesehatan.create') }}" class="btn whitespace-nowrap">+ Input Baru</a>
    </div>

    {{-- [CATATAN BELAJAR 1]
         Class "sm:hidden" membuat blok card ini HANYA muncul di layar kecil (< 640px, HP/minimize),
         dan otomatis menghilang di layar Tablet (≥ 640px) maupun Desktop/Maximize. --}}
    <div class="space-y-3 sm:hidden">
        @forelse($riwayat as $item)
            <div class="rounded-2xl border border-stone-200/80 bg-nutri-canvas/60 p-3.5 space-y-3">
                <!-- Header Kartu: Tanggal & Badge IMT -->
                <div class="flex items-center justify-between gap-2 pb-2 border-b border-stone-200/70">
                    <span class="text-xs font-extrabold text-stone-900">
                        {{ $item->created_at?->format('d M Y') }}
                    </span>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold"
                          style="background-color: #EFD1A9; color: #305048;">
                        IMT {{ $item->imt }} • {{ $item->kategori_imt }}
                    </span>
                </div>

                <!-- Isi Kartu: Grid 2 Kolom Rapi -->
                <div class="grid grid-cols-2 gap-2.5 text-[11px]">
                    <div class="bg-white rounded-xl p-2.5 border border-stone-100">
                        <span class="block text-[10px] text-stone-400 font-semibold">Berat / Tinggi</span>
                        <span class="font-extrabold text-stone-800">{{ $item->berat_badan }} kg / {{ $item->tinggi_badan }} cm</span>
                    </div>

                    <div class="bg-white rounded-xl p-2.5 border border-stone-100">
                        <span class="block text-[10px] text-stone-400 font-semibold">Anggaran Makan</span>
                        <span class="font-extrabold text-stone-800">
                            {{ $item->anggaran_makan ? 'Rp ' . number_format($item->anggaran_makan, 0, ',', '.') : '-' }}
                        </span>
                    </div>

                    <div class="col-span-2 bg-white rounded-xl p-2.5 border border-stone-100">
                        <span class="block text-[10px] text-stone-400 font-semibold">Kalori &amp; Energi</span>
                        <span class="font-extrabold text-stone-800">
                            {{ $item->kalori_harian ?? '-' }} kkal • Energi {{ $item->energi_harian ?? '-' }}/10
                        </span>
                    </div>
                </div>

                <!-- Footer Kartu: Tombol Aksi -->
                <div class="flex items-center justify-end gap-2 pt-1">
                    <a href="{{ route('kesehatan.edit', $item->id) }}"
                       class="px-3 py-1.5 rounded-xl bg-white border border-stone-200 text-[11px] font-bold hover:bg-stone-50"
                       style="color: #305048;">
                        Edit
                    </a>
                    <form action="{{ route('kesehatan.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Hapus riwayat ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                                class="px-3 py-1.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-600 text-[11px] font-bold hover:bg-rose-100">
                            Hapus
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <div class="py-6 text-center text-stone-400 bg-stone-50 rounded-2xl">
                Belum ada data kesehatan tersimpan.
            </div>
        @endforelse
    </div>

    {{-- [CATATAN BELAJAR 2]
         Class "hidden sm:block" menyembunyikan tabel ini di HP/minimize, dan menampilkannya
         sebagai tabel di Tablet (≥ 640px), Laptop, dan Desktop/Maximize.
         Class "min-w-[640px]" + "whitespace-nowrap" mencegah teks kolom terpotong ke bawah. --}}
    <div class="hidden sm:block overflow-x-auto">
        <table class="w-full min-w-[640px] text-left border-collapse">
            <thead>
                <tr class="border-b border-stone-200 text-[11px] text-stone-500 uppercase tracking-wider">
                    <th class="py-2.5 pr-3 whitespace-nowrap">Tanggal</th>
                    <th class="py-2.5 px-3 whitespace-nowrap">BB / TB</th>
                    <th class="py-2.5 px-3 whitespace-nowrap">IMT</th>
                    <th class="py-2.5 px-3 whitespace-nowrap">Kalori &amp; Energi</th>
                    <th class="py-2.5 px-3 whitespace-nowrap">Anggaran</th>
                    <th class="py-2.5 pl-3 text-right whitespace-nowrap">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @forelse($riwayat as $item)
                    <tr class="hover:bg-stone-50/80 transition">
                        <td class="py-3 pr-3 font-semibold whitespace-nowrap">{{ $item->created_at?->format('d M Y') }}</td>
                        <td class="py-3 px-3 whitespace-nowrap">{{ $item->berat_badan }} kg / {{ $item->tinggi_badan }} cm</td>
                        <td class="py-3 px-3 font-bold whitespace-nowrap" style="color: #305048;">
                            {{ $item->imt }} ({{ $item->kategori_imt }})
                        </td>
                        <td class="py-3 px-3 whitespace-nowrap">
                            {{ $item->kalori_harian ?? '-' }} kkal • Energi {{ $item->energi_harian ?? '-' }}/10
                        </td>
                        <td class="py-3 px-3 whitespace-nowrap">
                            {{ $item->anggaran_makan ? 'Rp ' . number_format($item->anggaran_makan, 0, ',', '.') : '-' }}
                        </td>
                        <td class="py-3 pl-3 text-right space-x-2 whitespace-nowrap">
                            <a href="{{ route('kesehatan.edit', $item->id) }}" class="font-bold hover:underline" style="color: #305048;">Edit</a>
                            <form action="{{ route('kesehatan.destroy', $item->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus riwayat ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-rose-600 font-bold hover:underline">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-6 text-center text-stone-400">Belum ada data kesehatan tersimpan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

@if($riwayatGrafik->isNotEmpty())
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    // Nilai kosong dikirim sebagai null (bukan 0) agar tidak tergambar sebagai penurunan palsu
    const labels = @json($riwayatGrafik->map(fn($r) => $r->created_at?->format('d M') ?? '-'));
    const dataBerat = @json($riwayatGrafik->map(fn($r) => $r->berat_badan !== null ? (float) $r->berat_badan : null));
    const dataImt = @json($riwayatGrafik->map(fn($r) => $r->imt > 0 ? $r->imt : null));
    const dataKalori = @json($riwayatGrafik->map(fn($r) => $r->kalori_harian));
    const dataEnergi = @json($riwayatGrafik->map(fn($r) => $r->energi_harian));

    const opsiDasar = {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        plugins: { legend: { labels: { font: { size: 11 } } } }
    };

    const elBerat = document.getElementById('chartBeratImt');
    if (elBerat) {
        // Berat dan IMT punya satuan berbeda: masing-masing di sumbu Y sendiri, tanpa area fill yang menutupi garis IMT
        new Chart(elBerat, {
            type: 'line',
            data: {
                labels,
                datasets: [
                    { label: 'Berat Badan (kg)', data: dataBerat, borderColor: '#305048', backgroundColor: '#305048', tension: 0.35, fill: false, spanGaps: true, yAxisID: 'y', order: 2 },
                    { label: 'IMT', data: dataImt, borderColor: '#D97706', backgroundColor: '#D97706', borderDash: [6, 4], tension: 0.35, fill: false, spanGaps: true, yAxisID: 'y1', order: 1 }
                ]
            },
            options: {
                ...opsiDasar,
                scales: {
                    y: { position: 'left', title: { display: true, text: 'kg' } },
                    y1: { position: 'right', title: { display: true, text: 'IMT' }, grid: { drawOnChartArea: false } }
                }
            }
        });
    }

    const elEnergi = document.getElementById('chartEnergiKalori');
    if (elEnergi) {
        // order lebih kecil digambar paling atas: garis energi selalu di depan batang kalori
        new Chart(elEnergi, {
            type: 'bar',
            data: {
                labels,
                datasets: [
                    { label: 'Asupan Kalori (kkal)', data: dataKalori, backgroundColor: '#EFD1A9', borderRadius: 6, yAxisID: 'y', order: 2 },
                    { label: 'Tingkat Energi (1-10)', data: dataEnergi, type: 'line', borderColor: '#305048', backgroundColor: '#305048', tension: 0.35, spanGaps: true, yAxisID: 'y1', order: 1 }
                ]
            },
            options: {
                ...opsiDasar,
                scales: {
                    y: { beginAtZero: true, position: 'left', title: { display: true, text: 'kkal' } },
                    y1: { beginAtZero: true, min: 0, max: 10, position: 'right', title: { display: true, text: 'Energi' }, grid: { drawOnChartArea: false } }
                }
            }
        });
    }
</script>
@endif
@endsection
