@extends('layouts.app')
@section('judul', 'Verifikasi Menu Kantin')

@section('isi')
    <div>
        <h2 class="text-sm font-extrabold text-stone-900">Verifikasi Menu Sehat Kantin</h2>
        <p class="text-xs text-stone-500 mt-1">Tinjau kalori dan nilai gizi menu dari Pihak Kantin, berikan ulasan gizi, dan tentukan kelayakan tampil untuk mahasiswa.</p>
    </div>

    <div class="flex flex-wrap gap-2">
        @foreach(['Menunggu Verifikasi' => 'Perlu Diverifikasi', 'Terverifikasi' => 'Terverifikasi', 'Ditolak' => 'Ditolak'] as $key => $label)
            <a href="{{ route('gizi.menu.index', ['status' => $key]) }}"
               class="px-3.5 py-1.5 rounded-full text-[11px] font-bold transition {{ $status === $key ? 'text-white' : 'bg-stone-200/80 text-stone-700' }}"
               style="{{ $status === $key ? 'background-color: #305048;' : '' }}">
                {{ $label }} ({{ $jumlah[$key] ?? 0 }})
            </a>
        @endforeach
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
        @forelse($menus as $menu)
            <div class="card space-y-3">
                @if($menu->foto)
                    <img src="{{ asset('storage/'.$menu->foto) }}" alt="Foto {{ $menu->nama_menu }}" class="w-full object-cover rounded-xl" style="aspect-ratio: 4 / 3;">
                @endif
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-nutri-green">
                            {{ $menu->nama_kantin ?? 'Kantin Kampus' }} • {{ $menu->lokasi_kantin ?? 'ITS' }}
                        </span>
                        <h3 class="text-sm font-extrabold text-stone-900 mt-0.5">{{ $menu->nama_menu }}</h3>
                        <p class="text-xs font-bold text-stone-600 mt-1">Rp {{ number_format($menu->harga, 0, ',', '.') }}</p>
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

                <div class="bg-nutri-canvas p-3 rounded-2xl text-xs space-y-1.5">
                    <div class="flex items-center justify-between">
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-amber-100 text-amber-800">
                            {{ ucfirst($menu->kategori ?? 'makanan') }}
                        </span>
                        <span class="font-extrabold text-nutri-green">
                            🔥 {{ $menu->kalori ?? 0 }} kkal
                        </span>
                    </div>
                    <p class="text-stone-600 pt-1">
                        <span class="font-bold text-stone-700">Nilai Gizi:</span> {{ $menu->nilai_gizi ?? '-' }}
                    </p>
                    @if($menu->deskripsi)
                        <p class="text-stone-500 text-[11px]">{{ $menu->deskripsi }}</p>
                    @endif
                    @if($menu->tanggal_verifikasi)
                        <p class="text-[11px] text-stone-400 pt-1">Diverifikasi pada: {{ \Carbon\Carbon::parse($menu->tanggal_verifikasi)->format('d M Y') }}</p>
                    @endif
                </div>

                <form action="{{ Route::has('gizi.menu.verifikasi') ? route('gizi.menu.verifikasi', $menu->id) : url('/gizi/menu-kantin/' . $menu->id . '/verifikasi') }}"
                      method="POST" class="space-y-3">
                    @csrf
                    @method('PATCH')

                    <div>
                        <label class="block text-[11px] font-bold text-stone-600 mb-1">Ulasan / Saran Ahli Gizi (wajib diisi jika ditolak)</label>
                        <textarea name="ulasan_gizi" rows="2" placeholder="Contoh: Tinggi protein. Jika ditolak: terlalu berminyak, coba dipanggang." {{ $menu->status_verifikasi === 'Ditolak' ? 'required' : '' }}
                            class="input">{{ $menu->ulasan_gizi }}</textarea>
                    </div>

                    <div class="flex items-center gap-2">
                        <select name="status_verifikasi" class="input flex-1 min-w-0"
                                onchange="this.form.ulasan_gizi.required = this.value === 'Ditolak'">
                            <option value="Terverifikasi" {{ $menu->status_verifikasi === 'Terverifikasi' ? 'selected' : '' }}>Terverifikasi (Tampilkan ke Mahasiswa)</option>
                            <option value="Ditolak" {{ $menu->status_verifikasi === 'Ditolak' ? 'selected' : '' }}>Kembalikan ke Kantin (Perlu Revisi)</option>
                        </select>

                        <button type="submit" class="btn shrink-0">
                            Simpan Verifikasi
                        </button>
                    </div>
                </form>
            </div>
        @empty
            <div class="card md:col-span-2 text-center text-stone-400">
                {{ $status === 'Menunggu Verifikasi' ? 'Tidak ada menu yang menunggu verifikasi.' : 'Belum ada menu dengan status ini.' }}
            </div>
        @endforelse
    </div>
@endsection
