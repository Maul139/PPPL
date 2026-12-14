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
                    @if($terbaru?->alergi && $terbaru->alergi !== '-')
                        • <span class="font-bold text-rose-700">Bebas alergi: {{ $terbaru->alergi }}</span>
                    @endif
                    @if($terbaru?->anggaran_makan)
                        • <span class="font-bold" style="color: #305048;">Budget harian: Rp {{ number_format($terbaru->anggaran_makan, 0, ',', '.') }}</span>
                    @endif
                </p>
            </div>

            @if(! $terbaru)
                <a href="{{ route('kesehatan.create') }}" class="btn whitespace-nowrap">Lengkapi Data Kesehatan</a>
            @endif
        </div>

        @if($terbaru)
            <div class="flex flex-wrap items-center gap-2">
                @foreach(['semua' => 'Semua', 'makanan' => 'Makanan', 'minuman' => 'Minuman', 'camilan' => 'Camilan'] as $key => $label)
                    <a href="{{ route('kesehatan.rekomendasi', ['kategori' => $key]) }}"
                       class="px-3.5 py-1.5 rounded-full text-[11px] font-bold transition {{ $kategori === $key ? 'text-white' : 'bg-stone-200/80 text-stone-700 hover:bg-stone-300/70' }}"
                       style="{{ $kategori === $key ? 'background-color: #305048;' : '' }}">
                        {{ $label }}
                    </a>
                @endforeach
                <a href="{{ route('kesehatan.kantin') }}" class="ml-auto text-[11px] font-bold hover:underline" style="color: #305048;">Cari di Katalog Menu →</a>
            </div>
        @endif
    </div>

    @if($gizi)
        <div class="card space-y-1">
            <p class="text-xs font-extrabold text-stone-900">IMT {{ $gizi['imt'] }} ({{ $gizi['status'] }}) • Target {{ number_format($gizi['target']) }} kkal/hari</p>
            <p class="text-[11px] text-stone-600">Sudah dimakan hari ini {{ number_format($gizi['asupan']['total']) }} kkal, <b>sisa {{ number_format($gizi['sisa']) }} kkal</b>. Hanya menu yang muat di sisa itu yang ditampilkan.</p>
            @if($gizi['peringatan'])
                <p class="text-[11px] font-bold text-rose-700">{{ $gizi['peringatan'] }} <a href="{{ route('konsultasi.index') }}" class="underline">Konsultasi dengan ahli gizi</a>.</p>
            @endif
        </div>
    @endif

    <!-- Daftar Kartu Menu ala Slide 10 Figma -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @forelse($menus as $menu)
            @include('Kesehatan._kartu_menu')
        @empty
            <div class="col-span-2 card text-center py-8 space-y-2">
                <p class="text-xs font-bold text-stone-700">{{ ! $terbaru ? 'Isi data kesehatan dulu supaya rekomendasi bisa dihitung.' : 'Belum ada menu yang muat di sisa kalori dan anggaranmu.' }}</p>
                <a href="{{ route('kesehatan.kantin') }}" class="btn inline-block">Lihat Katalog Menu</a>
            </div>
        @endforelse
    </div>
</div>
@endsection
