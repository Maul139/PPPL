<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Menu Kantin - NutriCare</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen">
    <nav class="bg-emerald-900 text-white px-6 py-4 flex items-center justify-between shadow">
        <div class="font-extrabold text-lg">NutriCare • Panel Ahli Gizi</div>
        <div class="flex items-center gap-4 text-xs font-semibold">
            <a href="{{ Route::has('gizi.dashboard') ? route('gizi.dashboard') : url('/gizi/dashboard') }}" class="hover:underline">
                Dashboard Mahasiswa
            </a>
            <a href="{{ Route::has('gizi.menu.index') ? route('gizi.menu.index') : url('/gizi/menu-kantin') }}" class="bg-emerald-700 px-3 py-1.5 rounded-lg">
                Verifikasi Menu Kantin
            </a>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="bg-rose-600 hover:bg-rose-700 px-3 py-1.5 rounded-lg">Logout</button>
            </form>
        </div>
    </nav>

    <main class="max-w-6xl mx-auto p-6 space-y-6">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900">Verifikasi Menu Sehat Kantin (FR12)</h1>
            <p class="text-xs text-slate-500 mt-1">Tinjau kalori dan nilai gizi menu dari Pihak Kantin, berikan ulasan gizi, dan tentukan kelayakan tampil untuk mahasiswa.</p>
        </div>

        @if(session('success'))
            <div class="bg-emerald-100 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-2xl text-xs font-semibold">
                {{ session('success') }}
            </div>
        @endif

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            @forelse($menus as $menu)
                <div class="bg-white p-5 rounded-3xl border border-slate-200 shadow-sm space-y-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">
                                {{ $menu->nama_kantin ?? 'Kantin Kampus' }} • {{ $menu->lokasi_kantin ?? 'ITS' }}
                            </span>
                            <h2 class="text-base font-extrabold text-slate-900 mt-0.5">{{ $menu->nama_menu }}</h2>
                            <p class="text-xs font-bold text-slate-600 mt-1">Rp {{ number_format($menu->harga, 0, ',', '.') }}</p>
                        </div>

                        @php
                            $badge = match($menu->status_verifikasi) {
                                'Terverifikasi' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                                'Ditolak'       => 'bg-rose-100 text-rose-800 border-rose-200',
                                default         => 'bg-amber-100 text-amber-800 border-amber-200',
                            };
                        @endphp
                        <span class="px-3 py-1 rounded-full text-[11px] font-bold border {{ $badge }}">
                            {{ $menu->status_verifikasi ?? 'Menunggu Verifikasi' }}
                        </span>
                    </div>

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
                        @if($menu->tanggal_verifikasi)
                            <p class="text-[11px] text-slate-400 pt-1">Diverifikasi pada: {{ \Carbon\Carbon::parse($menu->tanggal_verifikasi)->format('d M Y') }}</p>
                        @endif
                    </div>

                    <form action="{{ Route::has('gizi.menu.verifikasi') ? route('gizi.menu.verifikasi', $menu->id) : url('/gizi/menu-kantin/' . $menu->id . '/verifikasi') }}"
                          method="POST" class="space-y-3">
                        @csrf
                        @method('PATCH')

                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1">Ulasan / Rekomendasi Ahli Gizi</label>
                            <textarea name="ulasan_gizi" rows="2" placeholder="Contoh: Tinggi protein, cocok untuk pemulihan energi kuliah siang..."
                                class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs focus:outline-none focus:ring-2 focus:ring-emerald-600">{{ $menu->ulasan_gizi }}</textarea>
                        </div>

                        <div class="flex items-center gap-2">
                            <select name="status_verifikasi" class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-semibold">
                                <option value="Terverifikasi" {{ $menu->status_verifikasi === 'Terverifikasi' ? 'selected' : '' }}>Terverifikasi (Tampilkan ke Mahasiswa)</option>
                                <option value="Ditolak" {{ $menu->status_verifikasi === 'Ditolak' ? 'selected' : '' }}>Kembalikan ke Admin (Perlu Revisi)</option>
                            </select>

                            <button type="submit" class="bg-emerald-800 hover:bg-emerald-900 text-white px-4 py-2 rounded-xl text-xs font-bold transition ml-auto">
                                Simpan Verifikasi
                            </button>
                        </div>
                    </form>
                </div>
            @empty
                <div class="col-span-2 bg-white p-8 rounded-3xl border border-slate-200 text-center text-xs text-slate-400">
                    Belum ada data menu kantin yang diinput oleh Admin.
                </div>
            @endforelse
        </div>
    </main>
</body>
</html>
