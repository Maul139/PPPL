@extends('layouts.app')
@section('judul', 'Edukasi Gizi')

@section('isi')
@php
    $gizi = $gizi ?? (Auth::user()->role === 'ahli_gizi');

    // [CATATAN BELAJAR] Ambil koleksi artikel secara fleksibel apapun nama variabel dari Controller
    $daftarEdukasi = $konten ?? $edukasi ?? $edukasis ?? $artikel ?? $artikels ?? $items ?? collect();

    // Daftar ID artikel tersimpan jika dikirim dari database (misal relasi pivot user_edukasi)
    $savedIdsDb = collect($tersimpan ?? $savedIds ?? $bookmarks ?? [])->map(fn ($id) => (int) $id)->all();
    $hasRouteSimpan = \Illuminate\Support\Facades\Route::has('edukasi.simpan');
@endphp

<div class="space-y-4">
    <!-- FORM TAMBAH ARTIKEL KHUSUS AHLI GIZI (Tetap aman untuk role Ahli Gizi) -->
    @if($gizi && \Illuminate\Support\Facades\Route::has('edukasi.store'))
        <section class="card space-y-3">
            <div>
                <span class="text-[10px] font-extrabold uppercase tracking-wider" style="color: #305048;">Panel Ahli Gizi</span>
                <h2 class="text-sm font-extrabold text-stone-900">Publikasikan Tips &amp; Edukasi Gizi</h2>
            </div>

            <form action="{{ route('edukasi.store') }}" method="POST" class="space-y-2.5">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-bold text-stone-600 mb-1">Judul Edukasi *</label>
                        <input type="text" name="judul" required placeholder="Contoh: Cara Mengatur Porsi Karbohidrat Saat Kuliah" class="input">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-stone-600 mb-1">Jenis Konten *</label>
                        <select name="jenis" class="input" required>
                            @foreach(['Artikel', 'Video', 'Infografis'] as $jenis)
                                <option value="{{ $jenis }}">{{ $jenis }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-[11px] font-bold text-stone-600 mb-1">Status *</label>
                        <select name="status" class="input" required>
                            <option value="Terbit">Terbitkan</option>
                            <option value="Draft">Simpan sebagai Draft</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-stone-600 mb-1">Jadwal Tayang (kosong = langsung tayang)</label>
                        <input type="date" name="tanggal_publikasi" min="{{ now('Asia/Jakarta')->toDateString() }}" class="input">
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-bold text-stone-600 mb-1">Isi Artikel / Tips Gizi *</label>
                    <textarea name="isi" rows="3" required placeholder="Tuliskan penjelasan lengkap dan saran praktis untuk mahasiswa..." class="input"></textarea>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="btn">+ Terbitkan Edukasi</button>
                </div>
            </form>
        </section>
    @endif

    <!-- HEADER KATALOG, PENCARIAN & FILTER TERSIMPAN (FR8) -->
    <section class="card space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <span class="text-[10px] font-extrabold uppercase tracking-wider" style="color: #305048;">Literasi Nutrisi</span>
                <h2 class="text-sm font-extrabold text-stone-900">Tips &amp; Artikel Edukasi Gizi</h2>
                <p class="text-[11px] text-stone-500">Pelajari panduan gizi seimbang dari ahli gizi dan simpan tips favorit Anda.</p>
            </div>

            <!-- Tab Filter Semua vs Tersimpan -->
            <div class="inline-flex p-1 rounded-2xl bg-nutri-canvas border border-stone-200/80 self-start sm:self-auto">
                <button type="button" id="tabSemua" onclick="setFilterTab('semua')"
                        class="px-3 py-1.5 rounded-xl text-[11px] font-extrabold text-white transition"
                        style="background-color: #305048;">
                    Semua ({{ $daftarEdukasi->count() }})
                </button>
                <button type="button" id="tabTersimpan" onclick="setFilterTab('tersimpan')"
                        class="px-3 py-1.5 rounded-xl text-[11px] font-extrabold text-stone-600 hover:text-stone-900 transition">
                    Tersimpan (<span id="savedCountBadge">{{ count($savedIdsDb) }}</span>)
                </button>
            </div>
        </div>

        <!-- Kolom Pencarian Cepat -->
        <div class="flex flex-col sm:flex-row gap-2">
            <input type="text" id="searchEdukasiInput" onkeyup="applyEdukasiFilter()"
                   placeholder="Cari judul tips gizi, kategori, atau kata kunci..."
                   class="input flex-1">
        </div>
    </section>

    <!-- DAFTAR KARTU ARTIKEL EDUKASI GIZI (FR8) -->
    <section id="edukasiGrid" class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
        @forelse($daftarEdukasi as $item)
            @php
                $judul = $item->judul ?? $item->title ?? 'Tips Gizi Sehat';
                $kategori = $item->kategori ?? $item->category ?? 'Gizi Seimbang';
                $isiLengkap = $item->isi ?? $item->konten ?? $item->deskripsi ?? $item->content ?? '';
                $penulis = $item->penulis?->name ?? $item->ahliGizi?->name ?? $item->user?->name ?? 'Ahli Gizi NutriCare';
                $tanggal = $item->created_at ? $item->created_at->format('d M Y') : ($item->tanggal ?? 'Terbaru');
                $isSavedDb = in_array((int) $item->id, $savedIdsDb, true);
            @endphp

            <article class="edukasi-card card flex flex-col justify-between gap-3.5 hover:border-amber-900/25 transition"
                     data-id="{{ $item->id }}"
                     data-saved="{{ $isSavedDb ? '1' : '0' }}"
                     data-search="{{ strtolower($judul . ' ' . $kategori . ' ' . $penulis . ' ' . \Illuminate\Support\Str::limit($isiLengkap, 200)) }}">

                <div class="space-y-2.5">
                    <!-- Badge Kategori & Tanggal -->
                    <div class="flex items-center justify-between gap-2">
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold"
                              style="background-color: #EFD1A9; color: #305048;">
                            {{ $kategori }}
                        </span>
                        @if(in_array($item->id, $baru, true))
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-600 text-white">Baru</span>
                        @endif
                        <span class="text-[10px] font-semibold text-stone-400">
                            {{ $tanggal }}
                        </span>
                    </div>

                    <!-- Judul & Ringkasan -->
                    <div>
                        <h3 class="text-sm font-extrabold text-stone-900 leading-snug">
                            {{ $judul }}
                        </h3>
                        <p class="text-[11px] font-semibold text-stone-500 mt-0.5">
                            Oleh {{ $penulis }}
                        </p>
                    </div>

                    <p class="text-xs text-stone-600 leading-relaxed">
                        {{ \Illuminate\Support\Str::limit(strip_tags($isiLengkap), 150) }}
                    </p>

                    {{-- [CATATAN BELAJAR] Menyimpan teks utuh secara aman di DOM agar modal bebas bug karakter kutip/enter --}}
                    <div class="edukasi-full-text hidden">{{ $isiLengkap }}</div>
                </div>

                <!-- Baris Tombol Aksi: Baca Penuh, Simpan, & Hapus (jika Ahli Gizi) -->
                <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-stone-200/70">
                    <button type="button" onclick="bukaModalEdukasi(this)"
                            data-id="{{ $item->id }}"
                            data-judul="{{ $judul }}"
                            data-kategori="{{ $kategori }}"
                            data-penulis="{{ $penulis }}"
                            data-tanggal="{{ $tanggal }}"
                            class="btn">
                        Baca Selengkapnya →
                    </button>

                    <div class="flex items-center gap-1.5">
                        @if($hasRouteSimpan)
                            <form action="{{ route('edukasi.simpan', $item->id) }}" method="POST">
                                @csrf
                                <button type="submit"
                                        class="px-3 py-2 rounded-xl text-[11px] font-extrabold border transition {{ $isSavedDb ? 'border-amber-900/20' : 'bg-white border-stone-200 text-stone-600 hover:bg-stone-50' }}"
                                        style="{{ $isSavedDb ? 'background-color: #F6E4CA; color: #305048;' : '' }}">
                                    {{ $isSavedDb ? '★ Tersimpan' : '☆ Simpan' }}
                                </button>
                            </form>
                        @else
                            <button type="button" onclick="toggleSimpanLokal({{ $item->id }})"
                                    class="btn-simpan-lokal px-3 py-2 rounded-xl text-[11px] font-extrabold border bg-white border-stone-200 text-stone-600 hover:bg-stone-50 transition"
                                    data-id="{{ $item->id }}">
                                ☆ Simpan
                            </button>
                        @endif

                        @if($gizi && \Illuminate\Support\Facades\Route::has('edukasi.destroy'))
                            <form action="{{ route('edukasi.destroy', $item->id) }}" method="POST"
                                  onsubmit="return confirm('Hapus artikel edukasi ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="px-2.5 py-2 rounded-xl bg-rose-50 border border-rose-200 text-rose-600 text-[11px] font-bold hover:bg-rose-100">
                                    Hapus
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </article>
        @empty
            <div class="md:col-span-2 card py-10 text-center space-y-2">
                <p class="text-xs font-extrabold text-stone-700">Belum Ada Artikel Edukasi Gizi</p>
                <p class="text-[11px] text-stone-400">
                    Tips dan panduan nutrisi dari ahli gizi akan tampil di halaman ini setelah dipublikasikan.
                </p>
            </div>
        @endforelse
    </section>

    <!-- Pesan Kosong Saat Filter Tidak Menemukan Hasil -->
    <div id="edukasiEmptyFilter" class="hidden card py-8 text-center text-stone-400">
        Tidak ada artikel edukasi yang cocok dengan pencarian atau filter Anda.
    </div>
</div>

<!-- MODAL BACA ARTIKEL PENUH (FR8) -->
<div id="modalEdukasi" class="fixed inset-0 z-50 hidden items-center justify-center bg-stone-900/50 backdrop-blur-xs p-4">
    <div class="bg-white w-full max-w-xl max-h-[85vh] rounded-3xl shadow-xl border border-stone-200 flex flex-col overflow-hidden">
        <!-- Header Modal -->
        <div class="px-5 py-4 border-b border-stone-200/80 flex items-start justify-between gap-3" style="background-color: #F6E4CA;">
            <div class="space-y-1">
                <span id="modalKategori" class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-extrabold text-white"
                      style="background-color: #305048;">
                    Kategori
                </span>
                <h3 id="modalJudul" class="text-sm sm:text-base font-extrabold text-stone-900 leading-snug">
                    Judul Artikel
                </h3>
                <p id="modalMeta" class="text-[11px] font-semibold text-stone-600">
                    Oleh Ahli Gizi
                </p>
            </div>

            <button type="button" onclick="tutupModalEdukasi()" aria-label="Tutup modal"
                    class="w-8 h-8 rounded-full bg-white/80 hover:bg-white text-stone-700 font-extrabold text-xs flex items-center justify-center shrink-0">
                ✕
            </button>
        </div>

        <!-- Isi Artikel Penuh -->
        <div class="p-5 overflow-y-auto space-y-3 text-xs text-stone-700 leading-relaxed">
            <div id="modalIsi" class="whitespace-pre-line"></div>
        </div>

        <!-- Footer Modal -->
        <div class="px-5 py-3.5 border-t border-stone-200/80 bg-stone-50 flex flex-wrap items-center justify-between gap-2">
            <button type="button" id="modalSalinBtn" onclick="salinTautanEdukasi()"
                    class="px-3.5 py-2 rounded-xl bg-white border border-stone-200 text-[11px] font-extrabold hover:bg-stone-100 transition"
                    style="color: #305048;">
                Salin Tautan Halaman
            </button>

            <button type="button" onclick="tutupModalEdukasi()" class="btn">
                Selesai Membaca
            </button>
        </div>
    </div>
</div>

<script>
    const STORAGE_KEY_EDUKASI = 'nutricare_saved_edukasi_{{ Auth::id() }}';
    const HAS_DB_SIMPAN = {{ $hasRouteSimpan ? 'true' : 'false' }};
    let activeTab = 'semua';

    function getSavedIdsLokal() {
        try {
            return JSON.parse(localStorage.getItem(STORAGE_KEY_EDUKASI) || '[]').map(Number);
        } catch (e) {
            return [];
        }
    }

    function syncSavedState() {
        if (!HAS_DB_SIMPAN) {
            const savedIds = getSavedIdsLokal();
            document.querySelectorAll('.edukasi-card').forEach(function (card) {
                const id = Number(card.getAttribute('data-id'));
                const isSaved = savedIds.includes(id);
                card.setAttribute('data-saved', isSaved ? '1' : '0');

                const btn = card.querySelector('.btn-simpan-lokal');
                if (btn) {
                    btn.textContent = isSaved ? '★ Tersimpan' : '☆ Simpan';
                    btn.style.backgroundColor = isSaved ? '#F6E4CA' : '#FFFFFF';
                    btn.style.color = isSaved ? '#305048' : '#57534E';
                    btn.style.borderColor = isSaved ? 'rgba(120, 53, 15, 0.2)' : '#E7E5E4';
                }
            });

            const badge = document.getElementById('savedCountBadge');
            if (badge) badge.textContent = savedIds.length;
        }
    }

    function toggleSimpanLokal(id) {
        const savedIds = getSavedIdsLokal();
        const idx = savedIds.indexOf(Number(id));
        if (idx >= 0) {
            savedIds.splice(idx, 1);
        } else {
            savedIds.push(Number(id));
        }
        localStorage.setItem(STORAGE_KEY_EDUKASI, JSON.stringify(savedIds));
        syncSavedState();
        applyEdukasiFilter();
    }

    function setFilterTab(tab) {
        activeTab = tab;
        const tabSemua = document.getElementById('tabSemua');
        const tabTersimpan = document.getElementById('tabTersimpan');

        if (tab === 'semua') {
            tabSemua.style.backgroundColor = '#305048';
            tabSemua.classList.add('text-white');
            tabSemua.classList.remove('text-stone-600');
            tabTersimpan.style.backgroundColor = 'transparent';
            tabTersimpan.classList.remove('text-white');
            tabTersimpan.classList.add('text-stone-600');
        } else {
            tabTersimpan.style.backgroundColor = '#305048';
            tabTersimpan.classList.add('text-white');
            tabTersimpan.classList.remove('text-stone-600');
            tabSemua.style.backgroundColor = 'transparent';
            tabSemua.classList.remove('text-white');
            tabSemua.classList.add('text-stone-600');
        }

        applyEdukasiFilter();
    }

    function applyEdukasiFilter() {
        const keyword = (document.getElementById('searchEdukasiInput').value || '').toLowerCase();
        const cards = document.querySelectorAll('.edukasi-card');
        let visibleCount = 0;

        cards.forEach(function (card) {
            const text = card.getAttribute('data-search') || '';
            const isSaved = card.getAttribute('data-saved') === '1';
            const matchKeyword = text.includes(keyword);
            const matchTab = activeTab === 'semua' || isSaved;

            if (matchKeyword && matchTab) {
                card.style.display = '';
                visibleCount++;
            } else {
                card.style.display = 'none';
            }
        });

        const emptyNotice = document.getElementById('edukasiEmptyFilter');
        if (emptyNotice) {
            emptyNotice.classList.toggle('hidden', cards.length === 0 || visibleCount > 0);
        }
    }

    function bukaModalEdukasi(btn) {
        const card = btn.closest('.edukasi-card');
        const fullText = card ? card.querySelector('.edukasi-full-text').textContent : '';

        document.getElementById('modalKategori').textContent = btn.getAttribute('data-kategori');
        document.getElementById('modalJudul').textContent = btn.getAttribute('data-judul');
        document.getElementById('modalMeta').textContent = 'Oleh ' + btn.getAttribute('data-penulis') + ' • ' + btn.getAttribute('data-tanggal');
        document.getElementById('modalIsi').textContent = fullText;

        const modal = document.getElementById('modalEdukasi');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function tutupModalEdukasi() {
        const modal = document.getElementById('modalEdukasi');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function salinTautanEdukasi() {
        navigator.clipboard.writeText(window.location.href).then(function () {
            const btn = document.getElementById('modalSalinBtn');
            const asli = btn.textContent;
            btn.textContent = '✓ Tautan Tersalin';
            setTimeout(() => { btn.textContent = asli; }, 2000);
        });
    }

    window.addEventListener('DOMContentLoaded', function () {
        syncSavedState();
    });
</script>
@endsection
