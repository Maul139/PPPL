@extends('layouts.app')
@section('judul', 'Dashboard Admin')

@section('isi')
<!-- 1. Statistik Summary Cards -->
<div class="grid grid-cols-2 md:grid-cols-4 gap-4">
    <div class="card">
        <p class="text-xs text-gray-500 font-medium">Mahasiswa Terdaftar</p>
        <h3 class="text-2xl font-bold text-nutri-green mt-1">{{ $totalMahasiswa }}</h3>
    </div>
    <div class="card">
        <p class="text-xs text-gray-500 font-medium">Ahli Gizi</p>
        <h3 class="text-2xl font-bold text-nutri-green mt-1">{{ $totalGizi }}</h3>
    </div>
    <div class="card">
        <p class="text-xs text-gray-500 font-medium">Rekam Kesehatan</p>
        <h3 class="text-2xl font-bold text-nutri-green mt-1">{{ $totalKesehatan }}</h3>
    </div>
    <div class="card">
        <p class="text-xs text-gray-500 font-medium">Menu Kantin</p>
        <h3 class="text-2xl font-bold text-nutri-green mt-1">{{ $totalMenu }}</h3>
    </div>
</div>

<div class="card text-xs space-y-3">
    <h2 class="text-sm font-extrabold text-stone-900">Statistik Penggunaan</h2>
    <form method="GET" class="flex flex-wrap items-end gap-2">
        <label class="font-semibold">Dari<input type="date" name="dari" value="{{ $dari }}" class="input block"></label>
        <label class="font-semibold">Sampai<input type="date" name="sampai" value="{{ $sampai }}" class="input block"></label>
        <button class="btn">Terapkan</button>
    </form>
    @if($statistik['Pengguna aktif'] === 0 && $statistik['Sesi konsultasi'] === 0)
        <p class="text-gray-400">Tidak ada aktivitas pada periode ini.</p>
    @endif
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
        @foreach($statistik as $label => $nilai)
            <div class="bg-gray-50 p-3 rounded-xl"><p class="text-gray-500">{{ $label }}</p><p class="text-xl font-bold text-nutri-green">{{ $nilai }}</p></div>
        @endforeach
    </div>
</div>

<!-- 2. Log Pengguna / Aktivitas Audit Terbaru -->
<div class="card">
    <h2 class="text-sm font-extrabold text-stone-900 mb-4">Log Pengguna Terbaru</h2>

    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-nutri-cream text-nutri-green text-[10px] font-extrabold uppercase border-b border-stone-200">
                    <th class="p-3">Nama</th>
                    <th class="p-3">Email</th>
                    <th class="p-3">Role</th>
                    <th class="p-3">Waktu Terdaftar</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 text-xs text-gray-700">
                @forelse($recentUsers as $u)
                    <tr class="hover:bg-gray-50 transition">
                        <td class="p-3 font-semibold text-gray-800">{{ $u->name }}</td>
                        <td class="p-3">{{ $u->email }}</td>
                        <td class="p-3">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold
                                {{ $u->role == 'admin' ? 'bg-purple-100 text-purple-700' : ($u->role == 'ahli_gizi' ? 'bg-blue-100 text-blue-700' : 'bg-emerald-100 text-emerald-700') }}">
                                {{ ucfirst($u->role) }}
                            </span>
                        </td>
                        <td class="p-3 text-gray-500">{{ $u->created_at->diffForHumans() }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="p-4 text-center text-gray-400">Belum ada log pengguna.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
