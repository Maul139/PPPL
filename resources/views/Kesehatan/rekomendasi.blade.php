@extends('layouts.app')
@section('judul', 'Rekomendasi Menu Personal')

@section('isi')
<div class="space-y-4">
    <!-- Header & Search Bar ala Slide 10 Figma -->
    <div class="card space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-extrabold text-stone-900">Mau makan apa hari ini?</h2>
                <p class="text-[11px] text-stone-500">
                    Disesuaikan otomatis dengan profil kesehatan
                    @if($kebutuhanKalori)
                        • <span class="font-bold" style="color: #305048;">Target {{ number_format($kebutuhanKalori) }} kkal/hari (aktivitas {{ \App\Support\Rekomendasi::tingkatAktivitas($terbaru->aktivitas_harian) }})</span>
                    @endif
                    @if($terbaru?->alergi && $terbaru->alergi !== '-')
                        • <span class="font-bold text-rose-700">Bebas alergi: {{ $terbaru->alergi }}</span>
                    @endif
                    @if($anggaranUser && ! $tampilSemua)
                        • <span class="font-bold" style="color: #305048;">Budget harian: Rp {{ number_format($anggaranUser, 0, ',', '.') }}</span>
                    @endif
                </p>
            </div>

            @if(! $terbaru)
                <a href="{{ route('kesehatan.create') }}" class="btn whitespace-nowrap">Lengkapi Data Kesehatan</a>
            @endif
        </div>

        <!-- Search & Filter Waktu Makan (Sarapan, Makan Siang, Makan Malam) -->
        <form method="GET" action="{{ route('kesehatan.rekomendasi') }}" class="space-y-3">
            <div class="flex gap-2">
                <input type="text" name="q" value="{{ $kataKunci }}" placeholder="Cari menu atau kandungan gizi..."
                       class="input flex-1">
                <input type="number" name="anggaran" value="{{ $anggaranUser }}" placeholder="Budget Rp"
                       class="input w-32">
                <button type="submit" class="btn">Cari</button>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @foreach(['semua' => 'Semua Menu', 'sarapan' => 'Sarapan', 'siang' => 'Makan Siang', 'malam' => 'Makan Malam'] as $key => $label)
                    <a href="{{ route('kesehatan.rekomendasi', array_merge(request()->query(), ['waktu' => $key])) }}"
                       class="px-3.5 py-1.5 rounded-full text-[11px] font-bold transition {{ $waktuMakan === $key ? 'text-white' : 'bg-stone-200/80 text-stone-700 hover:bg-stone-300/70' }}"
                       style="{{ $waktuMakan === $key ? 'background-color: #305048;' : '' }}">
                        {{ $label }}
                    </a>
                @endforeach

                @if($anggaranUser)
                    <a href="{{ route('kesehatan.rekomendasi', array_merge(request()->query(), ['semua_harga' => $tampilSemua ? 0 : 1])) }}"
                       class="ml-auto text-[11px] font-bold hover:underline" style="color: #305048;">
                        {{ $tampilSemua ? 'Aktifkan Filter Budget' : 'Tampilkan Semua Harga' }}
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Daftar Kartu Menu ala Slide 10 Figma -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @forelse($menus as $menu)
            @php $tersimpan = in_array($menu->id, $savedIds, true); @endphp
            <div class="rounded-3xl p-4 border border-amber-900/10 shadow-sm flex items-center justify-between gap-3.5"
                 style="background-color: #EFD1A9;">
                <!-- Ikon / Visual Porsi -->
                <div class="w-16 h-16 rounded-2xl bg-white/90 flex flex-col items-center justify-center shrink-0 text-center shadow-sm">
                    <span class="text-xs font-extrabold" style="color: #305048;">{{ $menu->kalori }}</span>
                    <span class="text-[9px] font-bold text-stone-500 uppercase">kkal</span>
                </div>

                <!-- Detail Menu & Nutrisi (FR-09) -->
                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-1.5">
                        <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold uppercase bg-white/80" style="color: #305048;">
                            {{ ucfirst($menu->kategori ?? 'makanan') }}
                        </span>
                        <span class="text-[10px] font-semibold text-stone-700 truncate">
                            {{ $menu->nama_kantin ?? 'Kantin Kampus' }}
                        </span>
                        @if(in_array($menu->id, $rekomendasiIds, true))
                            <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold text-white" style="background-color: #305048;">★ Rekomendasi</span>
                        @endif
                    </div>

                    <h3 class="text-sm font-extrabold text-stone-900 mt-1 truncate">{{ $menu->nama_menu }}</h3>
                    <p class="text-[11px] text-stone-700 line-clamp-1 mt-0.5">{{ $menu->nilai_gizi ?? ($menu->kalori . ' kkal seimbang') }}</p>

                    <div class="flex items-center justify-between mt-2.5 pt-2 border-t border-amber-900/10">
                        <span class="text-xs font-extrabold" style="color: #305048;">
                            Rp {{ number_format($menu->harga, 0, ',', '.') }}
                        </span>

                        <form action="{{ route('kesehatan.rekomendasi.simpan', $menu->id) }}" method="POST">
                            @csrf
                            <button type="submit"
                                    class="px-3 py-1 rounded-xl text-[11px] font-bold transition {{ $tersimpan ? 'text-white' : 'bg-white/90 hover:bg-white text-stone-800' }}"
                                    style="{{ $tersimpan ? 'background-color: #305048;' : '' }}">
                                {{ $tersimpan ? '✓ Tersimpan' : '+ Simpan Menu' }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-2 card text-center py-8 space-y-2">
                <p class="text-xs font-bold text-stone-700">Tidak ada menu yang cocok dengan filter budget atau alergi saat ini.</p>
                @if($anggaranUser && ! $tampilSemua)
                    <a href="{{ route('kesehatan.rekomendasi', ['semua_harga' => 1]) }}" class="btn inline-block">
                        Lihat Semua Menu Tanpa Batas Budget
                    </a>
                @endif
            </div>
        @endforelse
    </div>
</div>
@endsection
