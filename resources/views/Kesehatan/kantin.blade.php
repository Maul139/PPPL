<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu Sehat Kantin - NutriCare</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen"
      x-data="{ kategoriAktif: 'semua', cari: '' }">

    <!-- Navbar Mahasiswa -->
    <nav class="bg-emerald-900 text-white px-6 py-4 flex flex-wrap items-center justify-between gap-3 shadow">
        <div class="font-extrabold text-lg tracking-tight">NutriCare • Kantin Sehat Kampus</div>
        <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
            <a href="{{ Route::has('kesehatan.index') ? route('kesehatan.index') : url('/kesehatan') }}"
               class="hover:bg-emerald-800 px-3 py-1.5 rounded-lg transition">
                Dashboard & Riwayat
            </a>
            <a href="{{ Route::has('kesehatan.kantin') ? route('kesehatan.kantin') : url('/kesehatan/kantin') }}"
               class="bg-emerald-700 px-3 py-1.5 rounded-lg">
                Menu Sehat Kantin
            </a>
            @if(Route::has('kesehatan.rekomendasi'))
                <a href="{{ route('kesehatan.rekomendasi') }}" class="hover:bg-emerald-800 px-3 py-1.5 rounded-lg transition">
                    Rekomendasi Gizi
                </a>
            @endif
            <form action="{{ route('logout') }}" method="POST" class="inline">
                @csrf
                <button type="submit" class="bg-rose-600 hover:bg-rose-700 px-3 py-1.5 rounded-lg transition">
                    Logout
                </button>
            </form>
        </div>
    </nav>

    <main class="max-w-6xl mx-auto p-6 space-y-6">
        <!-- Header & Filter -->
        <div class="bg-white p-6 rounded-3xl border border-slate-200 shadow-sm flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h1 class="text-xl font-extrabold text-slate-900">Katalog Menu Sehat Kantin Terverifikasi</h1>
                <p class="text-xs text-slate-500 mt-1">
                    Seluruh menu di bawah ini telah diperiksa nilai gizinya dan direkomendasikan oleh Ahli Gizi NutriCare.
                </p>
            </div>

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                <input type="text" x-model="cari" placeholder="Cari nama menu atau stan..."
                       class="bg-slate-100 border border-slate-200 rounded-xl px-3.5 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-emerald-600">

                <div class="flex items-center gap-1 bg-slate-100 p-1 rounded-xl text-xs font-semibold">
                    <button type="button" @click="kategoriAktif = 'semua'"
                            :class="kategoriAktif === 'semua' ? 'bg-emerald-800 text-white' : 'text-slate-600 hover:text-slate-900'"
                            class="px-3 py-1.5 rounded-lg transition">Semua</button>
                    <button type="button" @click="kategoriAktif = 'makanan'"
                            :class="kategoriAktif === 'makanan' ? 'bg-emerald-800 text-white' : 'text-slate-600 hover:text-slate-900'"
                            class="px-3 py-1.5 rounded-lg transition">Makanan</button>
                    <button type="button" @click="kategoriAktif = 'minuman'"
                            :class="kategoriAktif === 'minuman' ? 'bg-emerald-800 text-white' : 'text-slate-600 hover:text-slate-900'"
                            class="px-3 py-1.5 rounded-lg transition">Minuman</button>
                    <button type="button" @click="kategoriAktif = 'camilan'"
                            :class="kategoriAktif === 'camilan' ? 'bg-emerald-800 text-white' : 'text-slate-600 hover:text-slate-900'"
                            class="px-3 py-1.5 rounded-lg transition">Camilan</button>
                </div>
            </div>
        </div>

        @php
            $daftarAlergi = $userAlergi ?? [];
        @endphp

        <!-- Grid Kartu Menu Kantin -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @forelse($menus as $menu)
                @php
                    $kategoriMenu = strtolower($menu->kategori ?? 'makanan');
                    $teksPencarian = strtolower($menu->nama_menu . ' ' . ($menu->nama_kantin ?? '') . ' ' . ($menu->lokasi_kantin ?? ''));
                    $teksAlergi = strtolower($menu->nama_menu . ' ' . ($menu->deskripsi ?? '') . ' ' . ($menu->nilai_gizi ?? ''));
                    $kenaAlergi = collect($daftarAlergi)->first(fn($a) => $a !== '' && str_contains($teksAlergi, strtolower($a)));
                @endphp

                <div x-show="(kategoriAktif === 'semua' || kategoriAktif === '{{ $kategoriMenu }}') && '{{ addslashes($teksPencarian) }}'.includes(cari.toLowerCase())"
                     class="bg-white p-5 rounded-3xl border border-slate-200 shadow-sm flex flex-col justify-between space-y-4">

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

                        <!-- Info Kategori, Kalori & Nilai Gizi -->
                        <div class="bg-slate-50 p-3 rounded-2xl border border-slate-100 text-xs space-y-1.5">
                            <div class="flex items-center justify-between">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-amber-100 text-amber-800">
                                    {{ ucfirst($menu->kategori ?? 'Makanan') }}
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

                        <!-- Ulasan Ahli Gizi -->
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
                            <span class="text-sm font-extrabold text-emerald-800">
                                Rp {{ number_format($menu->harga, 0, ',', '.') }}
                            </span>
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
