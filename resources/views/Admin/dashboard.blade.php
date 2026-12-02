<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NutriCare - Dashboard Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="bg-gray-100 p-4 sm:p-6 min-h-screen">

    <div class="max-w-6xl mx-auto space-y-6">

        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-4 bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
            <div>
                <h1 class="text-2xl font-bold text-emerald-800">Dashboard Admin NutriCare</h1>
                <p class="text-gray-500 text-xs mt-0.5">Sistem Manajemen & Log Audit</p>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('admin.akun.index') }}" class="bg-slate-100 hover:bg-slate-200 text-slate-700 px-4 py-2.5 rounded-xl text-xs font-bold transition">Manajemen Akun</a>
                <a href="{{ route('admin.log') }}" class="bg-slate-100 hover:bg-slate-200 text-slate-700 px-4 py-2.5 rounded-xl text-xs font-bold transition">Log Audit</a>
                <a href="{{ route('admin.menu.index') }}" class="bg-emerald-800 hover:bg-emerald-900 text-white px-4 py-2 rounded-xl text-xs font-semibold transition shadow-sm">
                    Kelola Menu Kantin
                </a>

                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-xl text-xs font-semibold transition shadow-sm">
                        Logout
                    </button>
                </form>
            </div>
        </div>

        @if(session('success'))
            <div class="bg-emerald-100 border border-emerald-400 text-emerald-700 px-4 py-3 rounded-xl text-xs font-medium">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-xl text-xs space-y-1">
                @foreach($errors->all() as $error)
                    <p>• {{ $error }}</p>
                @endforeach
            </div>
        @endif


        <!-- 1. Statistik Summary Cards -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-100">
                <p class="text-xs text-gray-500 font-medium">Mahasiswa Terdaftar</p>
                <h3 class="text-2xl font-bold text-emerald-800 mt-1">{{ $totalMahasiswa }}</h3>
            </div>
            <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-100">
                <p class="text-xs text-gray-500 font-medium">Ahli Gizi</p>
                <h3 class="text-2xl font-bold text-emerald-800 mt-1">{{ $totalGizi }}</h3>
            </div>
            <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-100">
                <p class="text-xs text-gray-500 font-medium">Rekam Kesehatan</p>
                <h3 class="text-2xl font-bold text-emerald-800 mt-1">{{ $totalKesehatan }}</h3>
            </div>
            <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-100">
                <p class="text-xs text-gray-500 font-medium">Menu Kantin</p>
                <h3 class="text-2xl font-bold text-emerald-800 mt-1">{{ $totalMenu }}</h3>
            </div>
        </div>

        <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 text-xs space-y-3">
            <h2 class="text-base font-bold text-gray-800">Statistik Penggunaan</h2>
            <form method="GET" class="flex flex-wrap items-end gap-2">
                <label class="font-semibold">Dari<input type="date" name="dari" value="{{ $dari }}" class="block border rounded-lg p-2"></label>
                <label class="font-semibold">Sampai<input type="date" name="sampai" value="{{ $sampai }}" class="block border rounded-lg p-2"></label>
                <button class="bg-emerald-800 text-white px-4 py-2 rounded-lg font-semibold">Terapkan</button>
            </form>
            @if($statistik['Pengguna aktif'] === 0 && $statistik['Sesi konsultasi'] === 0)
                <p class="text-gray-400">Tidak ada aktivitas pada periode ini.</p>
            @endif
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                @foreach($statistik as $label => $nilai)
                    <div class="bg-gray-50 p-3 rounded-xl"><p class="text-gray-500">{{ $label }}</p><p class="text-xl font-bold text-emerald-800">{{ $nilai }}</p></div>
                @endforeach
            </div>
        </div>

        <!-- 2. Log Pengguna / Aktivitas Audit Terbaru -->
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
            <h2 class="text-base font-bold text-gray-800 mb-4">Log Pengguna Terbaru</h2>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-emerald-50 text-emerald-900 text-xs font-semibold uppercase border-b border-emerald-100">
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

    </div>
</body>
</html>
