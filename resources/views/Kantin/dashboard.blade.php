<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Pihak Kantin - NutriCare</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen">
    <nav class="bg-emerald-900 text-white px-6 py-4 flex items-center justify-between shadow">
        <div class="font-extrabold text-lg">NutriCare • Panel Pihak Kantin</div>
        <div class="flex items-center gap-4 text-xs font-semibold">
            <span>{{ Auth::user()->name }}</span>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="bg-rose-600 hover:bg-rose-700 px-3 py-1.5 rounded-lg">Logout</button>
            </form>
        </div>
    </nav>

    <main class="max-w-6xl mx-auto p-6 space-y-6">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900">Manajemen Menu Sehat Kantin</h1>
            <p class="text-xs text-slate-500 mt-1">Tambahkan daftar menu beserta estimasi kalori dan nilai gizi untuk diverifikasi oleh Ahli Gizi.</p>
        </div>

        @if(session('success'))
            <div class="bg-emerald-100 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-2xl text-xs font-semibold">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="bg-rose-100 border border-rose-200 text-rose-800 px-4 py-3 rounded-2xl text-xs font-semibold">
                {{ $errors->first() }}
            </div>
        @endif

        <!-- Form Tambah Menu -->
        <section class="bg-white p-6 rounded-3xl border border-slate-200 shadow-sm">
            <h2 class="text-sm font-extrabold text-slate-800 mb-4">Tambah Menu Baru</h2>
            <form action="{{ route('kantin.menu.store') }}" method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
                @csrf
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Nama Menu</label>
                    <input type="text" name="nama_menu" required placeholder="Contoh: Nasi Merah Ayam Panggang"
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Kategori</label>
                    <select name="kategori" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5">
                        <option value="makanan">Makanan</option>
                        <option value="minuman">Minuman</option>
                        <option value="camilan">Camilan</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Kalori (kkal)</label>
                    <input type="number" name="kalori" min="0" required placeholder="450"
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Harga (Rp)</label>
                    <input type="number" name="harga" min="0" required placeholder="15000"
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Nama Stan / Kantin</label>
                    <input type="text" name="nama_kantin" value="{{ Auth::user()->name }}"
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Lokasi Kantin</label>
                    <input type="text" name="lokasi_kantin" placeholder="Kantin Pusat ITS / Kantin Sistem Informasi"
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5">
                </div>
                <div class="md:col-span-3">
                    <label class="block font-bold text-slate-600 mb-1">Komposisi / Nilai Gizi</label>
                    <input type="text" name="nilai_gizi" placeholder="Protein 28g, Karbohidrat 45g, Lemak 9g, Serat 6g"
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5">
                </div>
                <div class="md:col-span-3">
                    <label class="block font-bold text-slate-600 mb-1">Deskripsi Singkat</label>
                    <textarea name="deskripsi" rows="2" placeholder="Keterangan bahan atau cara pengolahan menu..."
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2"></textarea>
                </div>
                <div class="md:col-span-3 flex justify-end">
                    <button type="submit" class="bg-emerald-800 hover:bg-emerald-900 text-white font-bold px-5 py-2.5 rounded-xl transition">
                        Simpan Menu
                    </button>
                </div>
            </form>
        </section>

        <!-- Daftar Menu Kantin -->
        <section class="grid grid-cols-1 md:grid-cols-2 gap-5">
            @forelse($menus as $menu)
                <div class="bg-white p-5 rounded-3xl border border-slate-200 shadow-sm space-y-3">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">
                                {{ $menu->nama_kantin ?? 'Kantin Kampus' }} • {{ $menu->lokasi_kantin ?? 'ITS' }}
                            </span>
                            <h3 class="text-base font-extrabold text-slate-900">{{ $menu->nama_menu }}</h3>
                            <p class="text-xs font-bold text-slate-600">Rp {{ number_format($menu->harga, 0, ',', '.') }} • {{ $menu->kalori }} kkal</p>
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

                    <p class="text-xs text-slate-600"><span class="font-bold">Nilai Gizi:</span> {{ $menu->nilai_gizi ?? '-' }}</p>
                    @if($menu->ulasan_gizi)
                        <div class="bg-emerald-50 border border-emerald-100 rounded-xl p-2.5 text-[11px] text-emerald-900">
                            <span class="font-bold">Ulasan Ahli Gizi:</span> {{ $menu->ulasan_gizi }}
                        </div>
                    @endif

                    <div class="flex justify-end pt-2 border-t border-slate-100">
                        <form action="{{ route('kantin.menu.destroy', $menu->id) }}" method="POST" onsubmit="return confirm('Hapus menu ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-rose-600 hover:underline text-xs font-bold">Hapus Menu</button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="col-span-2 bg-white p-8 rounded-3xl border border-slate-200 text-center text-xs text-slate-400">
                    Belum ada menu yang terdaftar. Tambahkan menu pertamamu di form atas.
                </div>
            @endforelse
        </section>
    </main>
</body>
</html>
