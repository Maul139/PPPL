@extends('layouts.app')
@section('judul', 'Dashboard Kantin')

@section('isi')
    <div>
        <h2 class="text-sm font-extrabold text-stone-900">Manajemen Menu Sehat Kantin</h2>
        <p class="text-xs text-stone-500 mt-1">Tambahkan daftar menu beserta estimasi kalori dan nilai gizi untuk diverifikasi oleh Ahli Gizi.</p>
    </div>

    <!-- Form Tambah Menu -->
    <section class="card">
        <h2 class="text-sm font-extrabold text-stone-800 mb-4">Tambah Menu Baru</h2>
        <form action="{{ route('kantin.menu.store') }}" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
            @csrf
            <div>
                <label class="block font-bold text-stone-600 mb-1">Nama Menu</label>
                <input type="text" name="nama_menu" required placeholder="Contoh: Nasi Merah Ayam Panggang"
                    class="input">
            </div>
            <div>
                <label class="block font-bold text-stone-600 mb-1">Kategori</label>
                <select name="kategori" class="input">
                    <option value="makanan">Makanan</option>
                    <option value="minuman">Minuman</option>
                    <option value="camilan">Camilan</option>
                </select>
            </div>
            <div>
                <label class="block font-bold text-stone-600 mb-1">Kalori (kkal)</label>
                <input type="number" name="kalori" min="0" required placeholder="450"
                    class="input">
            </div>
            <div>
                <label class="block font-bold text-stone-600 mb-1">Harga (Rp)</label>
                <input type="number" name="harga" min="0" required placeholder="15000"
                    class="input">
            </div>
            <div>
                <label class="block font-bold text-stone-600 mb-1">Nama Stan / Kantin</label>
                <input type="text" name="nama_kantin" value="{{ Auth::user()->name }}"
                    class="input">
            </div>
            <div>
                <label class="block font-bold text-stone-600 mb-1">Lokasi Kantin</label>
                <input type="text" name="lokasi_kantin" placeholder="Kantin Pusat ITS / Kantin Sistem Informasi"
                    class="input">
            </div>
            <div class="md:col-span-3">
                <label class="block font-bold text-stone-600 mb-1">Komposisi / Nilai Gizi</label>
                <input type="text" name="nilai_gizi" placeholder="Protein 28g, Karbohidrat 45g, Lemak 9g, Serat 6g"
                    class="input">
            </div>
            <div class="md:col-span-3">
                <label class="block font-bold text-stone-600 mb-1">Deskripsi Singkat</label>
                <textarea name="deskripsi" rows="2" placeholder="Keterangan bahan atau cara pengolahan menu..."
                    class="input"></textarea>
            </div>
            <div class="md:col-span-3">
                <label for="foto" class="block font-bold text-stone-600 mb-1">Foto Menu (opsional, JPG/PNG/WEBP, maks 2 MB)</label>
                <input id="foto" type="file" name="foto" accept="image/jpeg,image/png,image/webp" class="input">
            </div>
            <div class="md:col-span-3 flex justify-end">
                <button type="submit" class="btn">
                    Simpan Menu
                </button>
            </div>
        </form>
    </section>

    <div class="flex flex-wrap gap-2">
        @foreach(['Terverifikasi' => 'Terverifikasi', 'Menunggu Verifikasi' => 'Menunggu', 'Ditolak' => 'Ditolak'] as $key => $label)
            <a href="{{ route('kantin.dashboard', ['status' => $key]) }}"
               class="px-3.5 py-1.5 rounded-full text-[11px] font-bold transition {{ $status === $key ? 'text-white' : 'bg-stone-200/80 text-stone-700' }}"
               style="{{ $status === $key ? 'background-color: #305048;' : '' }}">
                {{ $label }} ({{ $jumlah[$key] ?? 0 }})
            </a>
        @endforeach
    </div>

    <!-- Daftar Menu Kantin -->
    <section class="grid grid-cols-1 md:grid-cols-2 gap-5">
        @forelse($menus as $menu)
            <div class="card space-y-3">
                @if($menu->foto)
                    <img src="{{ asset('storage/'.$menu->foto) }}" alt="Foto {{ $menu->nama_menu }}" class="w-full object-cover rounded-xl" style="aspect-ratio: 4 / 3;">
                @endif
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <span class="block truncate text-[11px] font-bold uppercase tracking-wider text-nutri-green">
                            {{ $menu->nama_kantin ?? 'Kantin Kampus' }} • {{ $menu->lokasi_kantin ?? 'ITS' }}
                        </span>
                        <h3 class="truncate text-base font-extrabold text-stone-900" title="{{ $menu->nama_menu }}">{{ $menu->nama_menu }}</h3>
                        <p class="text-xs font-bold text-stone-600">Rp {{ number_format($menu->harga, 0, ',', '.') }} • {{ $menu->kalori }} kkal</p>
                    </div>
                    @php
                        $badge = match($menu->status_verifikasi) {
                            'Terverifikasi' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                            'Ditolak'       => 'bg-rose-100 text-rose-800 border-rose-200',
                            default         => 'bg-amber-100 text-amber-800 border-amber-200',
                        };
                    @endphp
                    <span class="shrink-0 whitespace-nowrap px-3 py-1 rounded-full text-[11px] font-bold border {{ $badge }}">
                        {{ $menu->status_verifikasi ?? 'Menunggu Verifikasi' }}
                    </span>
                </div>

                <p class="truncate text-xs text-stone-600" title="{{ $menu->nilai_gizi }}"><span class="font-bold">Nilai Gizi:</span> {{ $menu->nilai_gizi ?? '-' }}</p>
                @php
                    $ditolak = $menu->status_verifikasi === 'Ditolak';
                @endphp
                <div class="rounded-xl border p-2.5 text-[11px] h-16 overflow-y-auto {{ $ditolak ? 'bg-rose-50 border-rose-200 text-rose-800' : 'bg-emerald-50 border-emerald-100 text-nutri-green' }}">
                    <span class="font-bold">{{ $ditolak ? 'Ditolak. Saran Ahli Gizi:' : 'Ulasan Ahli Gizi:' }}</span> {{ $menu->ulasan_gizi ?: 'Belum ada ulasan.' }}
                </div>

                <details class="rounded-xl border border-stone-200 p-2.5">
                    <summary class="cursor-pointer text-xs font-bold text-nutri-green">{{ $menu->status_verifikasi === 'Ditolak' ? 'Perbaiki & ajukan ulang' : 'Edit menu' }}</summary>
                    <form action="{{ route('kantin.menu.update', $menu->id) }}" method="POST" enctype="multipart/form-data" class="grid grid-cols-2 gap-2 mt-2 text-[11px] font-bold text-stone-600">
                        @csrf
                        @method('PUT')
                        <label class="col-span-2">Nama menu
                            <input class="input" type="text" name="nama_menu" value="{{ $menu->nama_menu }}" required>
                        </label>
                        <label class="col-span-2">Kategori
                            <select class="input" name="kategori">
                                @foreach(['makanan', 'minuman', 'camilan'] as $k)
                                    <option value="{{ $k }}" @selected($menu->kategori === $k)>{{ ucfirst($k) }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>Kalori (kkal)
                            <input class="input" type="number" name="kalori" min="0" value="{{ $menu->kalori }}" required>
                        </label>
                        <label>Harga (Rp)
                            <input class="input" type="number" name="harga" min="0" value="{{ (int) $menu->harga }}" required>
                        </label>
                        <input type="hidden" name="nama_kantin" value="{{ $menu->nama_kantin }}">
                        <input type="hidden" name="lokasi_kantin" value="{{ $menu->lokasi_kantin }}">
                        <label class="col-span-2">Nilai gizi
                            <input class="input" type="text" name="nilai_gizi" value="{{ $menu->nilai_gizi }}">
                        </label>
                        <label class="col-span-2">Deskripsi
                            <textarea class="input" name="deskripsi" rows="2">{{ $menu->deskripsi }}</textarea>
                        </label>
                        <label class="col-span-2">Ganti foto (opsional, maks 2 MB)
                            <input class="input" type="file" name="foto" accept="image/jpeg,image/png,image/webp">
                        </label>
                        <p class="col-span-2 font-normal text-stone-500">Ubah harga atau foto langsung berlaku. Ubah nama, kategori, kalori, gizi, atau deskripsi harus diverifikasi ulang dan menu disembunyikan dulu dari mahasiswa.</p>
                        <button type="submit" class="btn col-span-2">{{ $menu->status_verifikasi === 'Ditolak' ? 'Ajukan Ulang' : 'Simpan Perubahan' }}</button>
                    </form>
                </details>

                <div class="flex justify-end pt-2 border-t border-stone-100">
                    <form action="{{ route('kantin.menu.destroy', $menu->id) }}" method="POST" onsubmit="return confirm('Hapus menu ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-rose-600 hover:underline text-xs font-bold">Hapus Menu</button>
                    </form>
                </div>
            </div>
        @empty
            <div class="card md:col-span-2 text-center text-stone-400">
                Belum ada menu dengan status ini.
            </div>
        @endforelse
    </section>
@endsection
