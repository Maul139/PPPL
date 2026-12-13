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
                <a href="{{ route('kesehatan.kantin', ['kategori' => $key]) }}"
                   class="px-3.5 py-1.5 rounded-full text-[11px] font-bold transition {{ $kategori === $key ? 'text-white' : 'bg-stone-200/80 text-stone-700' }}"
                   style="{{ $kategori === $key ? 'background-color: #305048;' : '' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
    </div>

    <!-- Daftar Menu Kantin (FR-40) -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @forelse($menus as $menu)
            <div class="card space-y-2.5">
                @if($menu->foto)
                    <img src="{{ asset('storage/'.$menu->foto) }}" alt="Foto {{ $menu->nama_menu }}" class="w-full h-40 object-cover rounded-xl">
                @endif
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <span class="text-[10px] font-extrabold uppercase tracking-wider" style="color: #305048;">
                            {{ $menu->nama_kantin ?? 'Kantin Kampus' }} • {{ $menu->lokasi_kantin ?? 'ITS' }}
                        </span>
                        <h3 class="text-sm font-extrabold text-stone-900 mt-0.5">{{ $menu->nama_menu }}</h3>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold"
                          style="background-color: #EFD1A9; color: #305048;">
                        {{ $menu->kalori }} kkal
                    </span>
                </div>

                <p class="text-[11px] text-stone-600"><span class="font-bold">Nilai Gizi:</span> {{ $menu->nilai_gizi ?? '-' }}</p>

                @if($alergiMenu[$menu->id] ?? '')
                    <div class="p-2.5 rounded-xl text-[11px] font-bold bg-rose-100 text-rose-800">
                        ⚠ Mengandung bahan alergi kamu ({{ $alergiMenu[$menu->id] }})
                    </div>
                @endif

                @if($menu->ulasan_gizi)
                    <div class="p-2.5 rounded-xl text-[11px]" style="background-color: #F6E4CA; color: #305048;">
                        <span class="font-bold">Catatan Ahli Gizi:</span> {{ $menu->ulasan_gizi }}
                    </div>
                @endif

                <div class="pt-2 border-t border-stone-100 flex items-center justify-between">
                    <span class="text-xs font-extrabold text-stone-900">Rp {{ number_format($menu->harga, 0, ',', '.') }}</span>
                    <span class="text-[10px] font-bold uppercase text-stone-400">{{ $menu->kategori }}</span>
                </div>
            </div>
        @empty
            <div class="col-span-2 card text-center py-8 text-stone-400">
                Menu kantin belum tersedia saat ini.
            </div>
        @endforelse
    </div>

    <!-- Histori Menu Sehat yang Pernah Direkomendasikan (FR-41) -->
    <section class="card space-y-3">
        <h3 class="text-xs font-extrabold uppercase tracking-wider text-stone-700">Histori Menu Sehat yang Pernah Direkomendasikan</h3>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            @forelse($historiMenu as $hist)
                <div class="p-3 rounded-2xl bg-stone-50 border border-stone-200/70 space-y-1">
                    <h4 class="text-xs font-extrabold text-stone-900">{{ $hist->menu->nama_menu }}</h4>
                    <p class="text-[10px] text-stone-500">
                        {{ \Carbon\Carbon::parse($hist->tanggal_pembuatan)->format('d M Y') }} • {{ $hist->menu->kalori }} kkal • Rp {{ number_format($hist->estimasi_biaya, 0, ',', '.') }}
                    </p>
                    @if($hist->menu->ulasan_gizi)
                        <p class="text-[11px] text-stone-700 line-clamp-2">{{ $hist->menu->ulasan_gizi }}</p>
                    @endif
                </div>
            @empty
                <p class="sm:col-span-3 text-center text-stone-400 py-3">Belum ada riwayat. Buka halaman Rekomendasi untuk mendapatkan menu sehat pilihan.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection
