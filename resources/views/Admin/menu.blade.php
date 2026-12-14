@extends('layouts.app')
@section('judul', 'Menu Kantin Kampus')

@section('isi')
<div class="card space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-sm font-extrabold text-stone-900">Katalog Menu Kantin Kampus</h2>
            <p class="text-[11px] text-stone-500">Menu yang ditambah atau diubah Admin akan menunggu verifikasi Ahli Gizi sebelum tampil ke mahasiswa.</p>
        </div>
        <button type="button" class="btn whitespace-nowrap" onclick="bukaModalMenu()">+ Tambah Menu Kantin</button>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-nutri-cream text-nutri-green text-[10px] font-extrabold uppercase border-b border-stone-200">
                    <th class="p-3">Foto</th>
                    <th class="p-3">Menu & Stan Kantin</th>
                    <th class="p-3">Kategori</th>
                    <th class="p-3">Kalori & Nilai Gizi</th>
                    <th class="p-3">Harga (Rp)</th>
                    <th class="p-3">Status Verifikasi</th>
                    <th class="p-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 text-xs text-gray-700">
                @forelse($menus as $menu)
                    <tr class="hover:bg-gray-50 transition">
                        <td class="p-3">
                            @if($menu->foto)
                                <img src="{{ asset('storage/'.$menu->foto) }}" alt="Foto {{ $menu->nama_menu }}" class="w-14 h-14 object-cover rounded-lg">
                            @else
                                <div class="w-14 h-14 rounded-lg bg-stone-100 flex items-center justify-center text-[9px] font-bold text-stone-400 text-center">Tanpa foto</div>
                            @endif
                        </td>
                        <td class="p-3">
                            <p class="font-semibold text-gray-800">{{ $menu->nama_menu }}</p>
                            <p class="text-[11px] text-nutri-green font-medium">{{ $menu->nama_kantin ?? 'Kantin Kampus ITS' }}</p>
                            <p class="text-[11px] text-gray-400">{{ $menu->lokasi_kantin ?? '-' }}</p>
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
                        <td class="p-3 font-medium whitespace-nowrap">Rp {{ number_format($menu->harga, 0, ',', '.') }}</td>
                        <td class="p-3">
                            @php
                                $status = $menu->status_verifikasi ?? 'Menunggu Verifikasi';
                                $badgeClass = match($status) {
                                    'Terverifikasi' => 'bg-emerald-100 text-emerald-700',
                                    'Ditolak'       => 'bg-red-100 text-red-700',
                                    default         => 'bg-amber-100 text-amber-700',
                                };
                            @endphp
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold whitespace-nowrap {{ $badgeClass }}">
                                {{ $status }}
                            </span>
                            @if($menu->ulasan_gizi)
                                <p class="text-[10px] text-gray-500 mt-1 max-w-[180px] truncate" title="{{ $menu->ulasan_gizi }}">
                                    Catatan: {{ $menu->ulasan_gizi }}
                                </p>
                            @endif
                        </td>
                        <td class="p-3">
                            <div class="flex justify-end gap-1.5">
                                <button type="button"
                                        class="px-3 py-1.5 rounded-xl text-[11px] font-bold bg-nutri-cream text-nutri-green hover:bg-nutri-beige transition"
                                        data-menu="{{ json_encode($menu->only(['nama_menu', 'nama_kantin', 'lokasi_kantin', 'kategori', 'kalori', 'nilai_gizi', 'harga', 'deskripsi']) + ['foto' => $menu->foto ? asset('storage/'.$menu->foto) : null]) }}"
                                        data-action="{{ route('admin.menu.update', $menu->id) }}"
                                        onclick="bukaModalMenu(this)">
                                    Edit
                                </button>
                                <form action="{{ route('admin.menu.destroy', $menu->id) }}" method="POST"
                                      onsubmit="return confirm('Hapus menu {{ addslashes($menu->nama_menu) }}? Foto menu juga ikut terhapus.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-1.5 rounded-xl text-[11px] font-bold bg-rose-100 text-rose-700 hover:bg-rose-200 transition">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="p-6 text-center text-gray-400">Belum ada menu kantin. Klik "+ Tambah Menu Kantin" untuk menambahkan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- MODAL TAMBAH / EDIT MENU --}}
<div id="modalMenu" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/40 p-4" role="dialog" aria-modal="true" aria-labelledby="judulModalMenu">
    <div class="bg-white rounded-3xl w-full max-w-2xl max-h-[90vh] overflow-y-auto p-5 sm:p-6 shadow-xl">
        <div class="flex items-center justify-between mb-4">
            <h3 id="judulModalMenu" class="text-sm font-extrabold text-stone-900">Tambah Menu Kantin</h3>
            <button type="button" onclick="tutupModalMenu()" aria-label="Tutup" class="w-8 h-8 rounded-full hover:bg-stone-100 text-stone-500 text-lg leading-none">&times;</button>
        </div>

        <form id="formMenu" action="{{ route('admin.menu.store') }}" method="POST" enctype="multipart/form-data"
              data-store="{{ route('admin.menu.store') }}" class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
            @csrf
            <input type="hidden" name="_method" id="formMenuMethod" value="POST" disabled>

            <div class="md:col-span-2">
                <label for="fNamaMenu" class="block font-bold text-stone-600 mb-1">Nama Menu *</label>
                <input id="fNamaMenu" type="text" name="nama_menu" required maxlength="255" class="input" placeholder="Contoh: Nasi Merah Ayam Panggang">
            </div>
            <div>
                <label for="fNamaKantin" class="block font-bold text-stone-600 mb-1">Nama Stan / Kantin</label>
                <input id="fNamaKantin" type="text" name="nama_kantin" maxlength="100" class="input" placeholder="Kantin Kampus ITS">
            </div>
            <div>
                <label for="fLokasi" class="block font-bold text-stone-600 mb-1">Lokasi Kantin</label>
                <input id="fLokasi" type="text" name="lokasi_kantin" maxlength="150" class="input" placeholder="Kampus ITS Sukolilo">
            </div>
            <div>
                <label for="fKategori" class="block font-bold text-stone-600 mb-1">Kategori *</label>
                <select id="fKategori" name="kategori" class="input">
                    <option value="makanan">Makanan</option>
                    <option value="minuman">Minuman</option>
                    <option value="camilan">Camilan</option>
                </select>
            </div>
            <div>
                <label for="fKalori" class="block font-bold text-stone-600 mb-1">Kalori (kkal) *</label>
                <input id="fKalori" type="number" name="kalori" min="0" required class="input" placeholder="450">
            </div>
            <div>
                <label for="fHarga" class="block font-bold text-stone-600 mb-1">Harga (Rp) *</label>
                <input id="fHarga" type="number" name="harga" min="0" required class="input" placeholder="15000">
            </div>
            <div>
                <label for="fNilaiGizi" class="block font-bold text-stone-600 mb-1">Nilai Gizi</label>
                <input id="fNilaiGizi" type="text" name="nilai_gizi" maxlength="255" class="input" placeholder="Protein 28g, Karbo 45g, Lemak 9g">
            </div>
            <div class="md:col-span-2">
                <label for="fDeskripsi" class="block font-bold text-stone-600 mb-1">Deskripsi</label>
                <textarea id="fDeskripsi" name="deskripsi" rows="2" class="input" placeholder="Keterangan bahan atau cara pengolahan menu..."></textarea>
            </div>
            <div class="md:col-span-2 space-y-2">
                <label for="fFoto" class="block font-bold text-stone-600">Foto Menu (opsional, JPG/PNG/WEBP, maks 2 MB)</label>
                <div id="fotoSaatIni" class="hidden items-center gap-3">
                    <img id="fotoSaatIniImg" src="" alt="Foto menu saat ini" class="w-16 h-16 object-cover rounded-lg">
                    <label class="flex items-center gap-1.5 text-[11px] text-stone-600">
                        <input type="checkbox" name="hapus_foto" value="1" id="fHapusFoto"> Hapus foto saat ini
                    </label>
                </div>
                <input id="fFoto" type="file" name="foto" accept="image/jpeg,image/png,image/webp" class="input">
                <p id="catatanFoto" class="hidden text-[10px] text-stone-400">Unggah file baru untuk mengganti foto saat ini.</p>
            </div>

            <div class="md:col-span-2 flex justify-end gap-2 pt-2">
                <button type="button" onclick="tutupModalMenu()" class="px-4 py-2 rounded-xl text-xs font-bold bg-stone-100 text-stone-700 hover:bg-stone-200">Batal</button>
                <button type="submit" id="tombolSimpanMenu" class="btn">Simpan Menu</button>
            </div>
        </form>
    </div>
</div>

<script>
    const modalMenu = document.getElementById('modalMenu');
    const formMenu = document.getElementById('formMenu');
    let pemicuModal = null;

    function bukaModalMenu(tombol) {
        pemicuModal = tombol || document.activeElement;
        formMenu.reset();

        const method = document.getElementById('formMenuMethod');
        const fotoSaatIni = document.getElementById('fotoSaatIni');
        const data = tombol ? JSON.parse(tombol.dataset.menu) : null;

        if (data) {
            formMenu.action = tombol.dataset.action;
            method.value = 'PUT';
            method.disabled = false;
            document.getElementById('judulModalMenu').textContent = 'Edit Menu Kantin';
            document.getElementById('tombolSimpanMenu').textContent = 'Simpan Perubahan';
            document.getElementById('fNamaMenu').value = data.nama_menu ?? '';
            document.getElementById('fNamaKantin').value = data.nama_kantin ?? '';
            document.getElementById('fLokasi').value = data.lokasi_kantin ?? '';
            document.getElementById('fKategori').value = data.kategori ?? 'makanan';
            document.getElementById('fKalori').value = data.kalori ?? '';
            document.getElementById('fHarga').value = data.harga ?? '';
            document.getElementById('fNilaiGizi').value = data.nilai_gizi ?? '';
            document.getElementById('fDeskripsi').value = data.deskripsi ?? '';

            fotoSaatIni.classList.toggle('hidden', !data.foto);
            fotoSaatIni.classList.toggle('flex', !!data.foto);
            document.getElementById('fotoSaatIniImg').src = data.foto || '';
            document.getElementById('catatanFoto').classList.toggle('hidden', !data.foto);
        } else {
            formMenu.action = formMenu.dataset.store;
            method.value = 'POST';
            method.disabled = true;
            document.getElementById('judulModalMenu').textContent = 'Tambah Menu Kantin';
            document.getElementById('tombolSimpanMenu').textContent = 'Simpan Menu';
            fotoSaatIni.classList.add('hidden');
            fotoSaatIni.classList.remove('flex');
            document.getElementById('catatanFoto').classList.add('hidden');
        }

        modalMenu.classList.remove('hidden');
        modalMenu.classList.add('flex');
        document.getElementById('fNamaMenu').focus();
    }

    function tutupModalMenu() {
        modalMenu.classList.add('hidden');
        modalMenu.classList.remove('flex');
        if (pemicuModal && pemicuModal.focus) pemicuModal.focus();
    }

    modalMenu.addEventListener('click', function (e) {
        if (e.target === modalMenu) tutupModalMenu();
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !modalMenu.classList.contains('hidden')) tutupModalMenu();
    });
</script>
@endsection
