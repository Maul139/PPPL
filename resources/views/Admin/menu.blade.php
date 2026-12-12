@extends('layouts.app')
@section('judul', 'Menu Kantin Kampus')

@section('isi')
<!-- Katalog Menu Kantin (hanya lihat) -->
<div class="card">
    <h2 class="text-sm font-extrabold text-stone-900 mb-4">Katalog Menu Kantin Campus</h2>

    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-nutri-cream text-nutri-green text-[10px] font-extrabold uppercase border-b border-stone-200">
                    <th class="p-3">Menu & Stan Kantin</th>
                    <th class="p-3">Kategori</th>
                    <th class="p-3">Kalori & Nilai Gizi</th>
                    <th class="p-3">Harga (Rp)</th>
                    <th class="p-3">Status Verifikasi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 text-xs text-gray-700">
                @forelse($menus as $menu)
                    <tr class="hover:bg-gray-50 transition">
                        <td class="p-3">
                            @if($menu->foto)
                                <img src="{{ asset('storage/'.$menu->foto) }}" alt="Foto {{ $menu->nama_menu }}" class="w-16 h-16 object-cover rounded-lg mb-1">
                            @endif
                            <p class="font-semibold text-gray-800">{{ $menu->nama_menu }}</p>
                            <p class="text-[11px] text-nutri-green font-medium">{{ $menu->nama_kantin ?? 'Kantin Kampus ITS' }}</p>
                            @if($menu->deskripsi)
                                <p class="text-[11px] text-gray-400 max-w-xs truncate mt-0.5">{{ $menu->deskripsi }}</p>
                            @endif
                        </td>
                        <td class="p-3">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold
                                {{ $menu->kategori == 'makanan' ? 'bg-blue-100 text-blue-700' : ($menu->kategori == 'minuman' ? 'bg-amber-100 text-amber-700' : 'bg-purple-100 text-purple-700') }}">
                                {{ ucfirst($menu->kategori) }}
                            </span>
                        </td>
                        <td class="p-3">
                            <p class="font-semibold text-gray-800">{{ $menu->kalori }} kKal</p>
                            <p class="text-[11px] text-gray-500 max-w-[180px] truncate">{{ $menu->nilai_gizi ?? '-' }}</p>
                        </td>
                        <td class="p-3 font-medium">Rp {{ number_format($menu->harga, 0, ',', '.') }}</td>
                        <td class="p-3">
                            @php
                                $status = $menu->status_verifikasi ?? 'Menunggu Verifikasi';
                                $badgeClass = match($status) {
                                    'Terverifikasi' => 'bg-emerald-100 text-emerald-700',
                                    'Ditolak'       => 'bg-red-100 text-red-700',
                                    default         => 'bg-amber-100 text-amber-700',
                                };
                            @endphp
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold {{ $badgeClass }}">
                                {{ $status }}
                            </span>
                            @if($menu->ulasan_gizi)
                                <p class="text-[10px] text-gray-500 mt-1 max-w-[180px] truncate" title="{{ $menu->ulasan_gizi }}">
                                    Catatan: {{ $menu->ulasan_gizi }}
                                </p>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="p-6 text-center text-gray-400">Belum ada menu kantin dari pihak kantin.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
