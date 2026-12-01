<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu Sehat Kantin - NutriCare</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen">
    <nav class="bg-emerald-900 text-white px-6 py-4 flex items-center justify-between shadow">
        <div class="font-extrabold text-lg">NutriCare</div>
        <div class="flex items-center gap-4 text-xs font-semibold">
            <a href="{{ route('kesehatan.index') }}" class="hover:underline">Dashboard & Riwayat</a>
            <a href="{{ route('kesehatan.kantin') }}" class="bg-emerald-700 px-3 py-1.5 rounded-lg">Menu Sehat Kantin</a>
            <a href="{{ route('kesehatan.create') }}" class="hover:underline">+ Input Data</a>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="bg-rose-600 hover:bg-rose-700 px-3 py-1.5 rounded-lg">Logout</button>
            </form>
        </div>
    </nav>

    <main class="max-w-6xl mx-auto p-6 space-y-6">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900">Menu Sehat Kantin Terverifikasi</h1>
            <p class="text-xs text-slate-500 mt-1">Daftar menu kantin kampus yang telah diperiksa dan direkomendasikan oleh Ahli Gizi NutriCare.</p>
        </div>

        <div class="flex gap-2 overflow-x-auto">
            @foreach(['' => 'Semua', 'makanan' => 'Makanan', 'minuman' => 'Minuman', 'camilan' => 'Camilan'] as $nilai => $label)
                <a href="{{ route('kesehatan.kantin', $nilai ? ['kategori' => $nilai] : []) }}"
                   class="px-4 py-1.5 rounded-xl text-xs font-semibold border {{ request('kategori', '') == $nilai ? 'bg-emerald-800 text-white border-emerald-800' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-100' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @forelse($menus as $menu)
                @php
                    $teksMenu = strtolower($menu->nama_menu . ' ' . ($menu->deskripsi ?? '') . ' ' . ($menu->nilai_gizi ?? ''));
                    $kenaAlergi = collect($userAlergi)->first(fn($a) => $a !== '' && str_contains($teksMenu, $a));
                @endphp

                <div class="bg-white p-5 rounded-3xl border border-slate-200 shadow-sm flex flex-col justify-between space-y-4">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="bg-emerald-100 text-emerald-800 text-[10px] font-extrabold px-2.5 py-1 rounded-full">
                                ✓ Terverifikasi Ahli Gizi
                            </span>
                            <span class="text-[11px] font-semibold text-slate-400">
                                {{ $menu->nama_kantin ?? 'Kantin Kampus' }}
                            </span>
                        </div>

                        <div>
                            <h2 class="text-base font-extrabold text-slate-900">{{ $menu->nama_menu }}</h2>
                            <p class="text-xs text-slate-500">{{ $menu->lokasi_kantin ?? 'Lingkungan Kampus ITS' }}</p>
                        </div>

                        @if($kenaAlergi)
                            <div class="bg-rose-50 border border-rose-200 text-rose-700 px-3 py-2 rounded-xl text-[11px] font-bold">
                                ⚠️ Perhatian: Mengandung bahan terkait alergi kamu ({{ ucfirst($kenaAlergi) }}).
                            </div>
                        @endif

                        <!-- Kotak Kategori, Kalori & Nilai Gizi -->
                        <div class="bg-slate-50 p-3 rounded-2xl border border-slate-100 text-xs space-y-1.5">
                            <div class="flex items-center justify-between">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-amber-100 text-amber-800">
                                    {{ ucfirst($menu->kategori ?? 'makanan') }}
                                </span>
                                <span class="font-extrabold text-emerald-700">
                                    🔥 {{ $menu->kalori ?? 0 }} kkal
                                </span>
                            </div>
                            <p class="text-slate-600 pt-1">
                                <span class="font-bold text-slate-700">Nilai Gizi:</span> {{ $menu->nilai_gizi ?? '-' }}
                            </p>
                            @if($menu->deskripsi)
                                <p class="text-slate-500 text-[11px]">{{ $menu->deskripsi }}</p>
                            @endif
                        </div>

                        <div class="bg-emerald-50/70 p-3 rounded-2xl border border-emerald-100 text-xs">
                            <span class="block text-[10px] font-bold uppercase text-emerald-700">Ulasan Ahli Gizi</span>
                            <p class="text-slate-700 mt-0.5 italic">
                                {{ $menu->ulasan_gizi ?: 'Belum ada ulasan dari ahli gizi.' }}
                            </p>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-between">
                        <div>
                            <span class="text-[10px] text-slate-400 block">Estimasi Harga</span>
                            <span class="text-sm font-extrabold text-emerald-800">Rp {{ number_format($menu->harga, 0, ',', '.') }}</span>
                        </div>
                        @if($menu->tanggal_verifikasi)
                            <span class="text-[10px] text-slate-400">
                                Verifikasi: {{ \Carbon\Carbon::parse($menu->tanggal_verifikasi)->format('d M Y') }}
                            </span>
                        @endif
                    </div>
                </div>
            @empty
                <div class="col-span-full bg-white p-10 rounded-3xl border border-slate-200 text-center space-y-2">
                    <p class="text-sm font-extrabold text-slate-700">Menu Kantin Belum Tersedia</p>
                    <p class="text-xs text-slate-500">Belum ada menu kantin yang diverifikasi oleh Ahli Gizi saat ini.</p>
                </div>
            @endforelse
        </div>
    </main>
</body>
</html>
