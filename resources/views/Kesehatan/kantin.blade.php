@extends('layouts.app')
@section('judul', 'Katalog Menu Sehat Kantin')

@section('isi')
<div class="space-y-5">
    <!-- Filter Kategori -->
    <div class="card flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-sm font-extrabold text-stone-900">Menu Sehat Kantin Terverifikasi</h2>
            <p class="text-[11px] text-stone-500">Daftar menu kantin kampus yang telah ditinjau nilai gizinya.</p>
        </div>

        <div class="flex flex-wrap gap-2">
            @foreach(['semua' => 'Semua', 'makanan' => 'Makanan', 'minuman' => 'Minuman', 'camilan' => 'Camilan'] as $key => $label)
                <a href="{{ route('kesehatan.kantin', array_filter(['kategori' => $key, 'q' => $kataKunci])) }}"
                   class="px-3.5 py-1.5 rounded-full text-[11px] font-bold transition {{ $kategori === $key ? 'text-white' : 'bg-stone-200/80 text-stone-700' }}"
                   style="{{ $kategori === $key ? 'background-color: #305048;' : '' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
    </div>

    <form method="GET" action="{{ route('kesehatan.kantin') }}" class="flex gap-2">
        <input type="hidden" name="kategori" value="{{ $kategori }}">
        <input type="text" name="q" value="{{ $kataKunci }}" placeholder="Cari menu, kantin, atau kandungan gizi..." class="input flex-1">
        <button type="submit" class="btn">Cari</button>
    </form>

    <!-- Daftar Menu Kantin (FR-40) -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @forelse($menus as $menu)
            @include('Kesehatan._kartu_menu')
        @empty
            <div class="col-span-2 card text-center py-8 text-stone-400">
                {{ $kataKunci === '' ? 'Menu kantin belum tersedia saat ini.' : 'Tidak ada menu yang cocok dengan pencarian.' }}
            </div>
        @endforelse
    </div>
</div>
@endsection
