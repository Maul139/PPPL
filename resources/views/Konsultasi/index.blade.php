@extends('layouts.app')
@section('judul', 'Konsultasi Gizi')

@section('isi')
@php
    // [CATATAN BELAJAR - FR6] Pisahkan sesi aktif (Terjadwal) dan riwayat (Selesai / Dibatalkan)
    $sesiAktif = $sesi->where('status', 'Terjadwal')->sortBy(fn ($s) => $s->waktuMulai()); // terdekat di atas
    $riwayatSesi = $sesi->where('status', '!=', 'Terjadwal');
@endphp

<div class="space-y-4">
    <!-- FORM TAMBAH JADWAL KHUSUS AHLI GIZI (Tetap dipertahankan agar role Ahli Gizi tidak rusak) -->
    @if($gizi)
        <section class="card space-y-3">
            <div>
                <span class="text-[10px] font-extrabold uppercase tracking-wider" style="color: #305048;">Panel Ahli Gizi</span>
                <h2 class="text-sm font-extrabold text-stone-900">Buka Jadwal Konsultasi Baru</h2>
            </div>

            <form action="{{ route('konsultasi.jadwal.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5 items-end">
                @csrf
                <div>
                    <label class="block text-[11px] font-bold text-stone-600 mb-1">Tanggal *</label>
                    <input class="input" type="date" name="tanggal" min="{{ now('Asia/Jakarta')->toDateString() }}" required>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-stone-600 mb-1">Jam Mulai *</label>
                    <input class="input" type="time" name="jam_mulai" required>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-stone-600 mb-1">Jam Selesai *</label>
                    <input class="input" type="time" name="jam_selesai" required>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-stone-600 mb-1">Durasi per Mahasiswa *</label>
                    <select class="input" name="durasi">
                        @foreach([15, 30, 45, 60] as $menit)
                            <option value="{{ $menit }}" @selected($menit === 30)>{{ $menit }} menit</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-stone-600 mb-1">Link Video Call (Opsional)</label>
                    <input class="input" type="url" name="tautan" placeholder="https://meet.google.com/...">
                </div>
                <div>
                    <button type="submit" class="btn w-full">+ Tambah Jadwal</button>
                </div>
            </form>
        </section>
    @endif

    <!-- 1. JADWAL MENDATANG / SESI AKTIF (FR4 & FR6) -->
    <section class="card space-y-3">
        <div class="flex items-center justify-between gap-2">
            <div>
                <span class="text-[10px] font-extrabold uppercase tracking-wider" style="color: #305048;">Sesi Aktif</span>
                <h2 class="text-sm font-extrabold text-stone-900">Jadwal Konsultasi Mendatang</h2>
            </div>
            <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold"
                  style="background-color: #EFD1A9; color: #305048;">
                {{ $sesiAktif->count() }} Terjadwal
            </span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            @forelse($sesiAktif as $s)
                @php
                    $namaPartner = $gizi ? ($s->mahasiswa?->name ?? 'Mahasiswa') : ($s->slot?->ahliGizi?->name ?? 'Ahli Gizi');
                    $jamSelesai = $s->slot?->jam_selesai ? ' – ' . substr($s->slot->jam_selesai, 0, 5) : '';
                @endphp

                <div class="rounded-2xl border border-amber-900/15 p-4 flex flex-col justify-between gap-3"
                     style="background-color: #F6E4CA;">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-2xl flex items-center justify-center text-white font-extrabold text-xs shrink-0"
                                 style="background-color: #305048;">
                                {{ strtoupper(substr($namaPartner, 0, 2)) }}
                            </div>
                            <div>
                                <span class="text-[10px] font-extrabold uppercase tracking-wider" style="color: #305048;">
                                    {{ $gizi ? 'Mahasiswa' : 'Ahli Gizi' }}
                                </span>
                                <h3 class="text-xs font-extrabold text-stone-900">{{ $namaPartner }}</h3>
                                <p class="text-[11px] font-semibold text-stone-700 mt-0.5">
                                    {{ \Carbon\Carbon::parse($s->tanggal)->format('d M Y') }} • {{ substr($s->jadwal, 0, 5) }}{{ $jamSelesai }} WIB
                                </p>
                            </div>
                        </div>

                        <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-extrabold">
                            {{ $s->status }}
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-amber-900/10">
                        <a href="{{ route('konsultasi.show', $s->id) }}" class="btn">
                            Masuk Ruang Chat →
                        </a>

                        @if($s->slot?->tautan && $s->fase() === 'berlangsung')
                            <a href="{{ $s->slot->tautan }}" target="_blank" rel="noopener"
                               class="px-3 py-2 rounded-xl bg-white text-[11px] font-extrabold hover:bg-stone-50 transition"
                               style="color: #305048;">
                                Video Call ↗
                            </a>
                        @endif
                    </div>
                </div>
            @empty
                <div class="md:col-span-2 py-5 px-4 text-center rounded-2xl bg-stone-50 border border-stone-200/70 text-stone-500">
                    Belum ada jadwal konsultasi aktif. Silakan pilih jadwal ahli gizi yang tersedia di bawah.
                </div>
            @endforelse
        </div>
    </section>

    <!-- 2. PILIH & PESAN JADWAL KONSULTASI TERSEDIA (FR4) -->
    <section class="card space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <span class="text-[10px] font-extrabold uppercase tracking-wider" style="color: #305048;">Booking Sesi</span>
                <h2 class="text-sm font-extrabold text-stone-900">
                    {{ $gizi ? 'Daftar Slot Jadwal Saya' : 'Pilih Jadwal Ahli Gizi Tersedia' }}
                </h2>
            </div>

            @if(!$gizi && $jadwal->isNotEmpty())
                <input type="text" id="filterJadwalInput" onkeyup="filterJadwal()"
                       placeholder="Cari nama ahli gizi atau tanggal..."
                       class="input sm:w-64">
            @endif
        </div>

        <div id="daftarJadwalGrid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
            @forelse($jadwal as $j)
                @php
                    $namaDokter = $j->ahliGizi?->name ?? 'Ahli Gizi';
                    $tanggalFormatted = \Carbon\Carbon::parse($j->tanggal)->format('d M Y');
                @endphp

                <div class="jadwal-card rounded-2xl border border-stone-200/80 bg-nutri-canvas/50 p-3.5 flex flex-col justify-between gap-3"
                     data-search="{{ strtolower($namaDokter . ' ' . $tanggalFormatted . ' ' . $j->tanggal) }}">
                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold"
                                  style="background-color: #EFD1A9; color: #305048;">
                                {{ $tanggalFormatted }}
                            </span>
                            <span class="text-[10px] font-bold {{ $j->availability === 'Tersedia' ? 'text-emerald-700' : 'text-amber-700' }}">
                                ● {{ $j->availability }}
                            </span>
                        </div>

                        <div>
                            <h3 class="text-xs font-extrabold text-stone-900">
                                {{ $gizi ? 'Slot Praktik Anda' : $namaDokter }}
                            </h3>
                            <p class="text-[11px] font-semibold text-stone-600 mt-0.5">
                                Pukul {{ substr($j->jam_mulai, 0, 5) }} – {{ substr($j->jam_selesai, 0, 5) }} WIB
                            </p>
                        </div>

                        <div class="text-[10px] font-semibold text-stone-500">
                            Metode: {{ $j->tautan ? 'Chat & Video Call' : 'Chat Konsultasi' }}
                        </div>
                    </div>

                    <form action="{{ $gizi ? route('konsultasi.jadwal.destroy', $j->id) : route('konsultasi.booking', $j->id) }}"
                          method="POST"
                          onsubmit="return confirm('{{ $gizi ? 'Hapus slot jadwal ini?' : 'Konfirmasi pemesanan jadwal konsultasi ini?' }}')">
                        @csrf
                        @if($gizi)
                            @method('DELETE')
                            <button type="submit"
                                    class="w-full py-2 rounded-xl bg-rose-50 border border-rose-200 text-rose-600 font-bold text-xs hover:bg-rose-100 transition">
                                Hapus Jadwal
                            </button>
                        @else
                            <button type="submit" class="btn w-full">
                                Pesan Sesi Konsultasi
                            </button>
                        @endif
                    </form>
                </div>
            @empty
                <div class="sm:col-span-2 lg:col-span-3 py-6 text-center text-stone-400 bg-stone-50 rounded-2xl">
                    Belum ada jadwal konsultasi tersedia saat ini. Silakan cek kembali nanti.
                </div>
            @endforelse
        </div>
    </section>

    <!-- 3. RIWAYAT KONSULTASI & CATATAN EVALUASI (FR6) -->
    <section class="card space-y-3">
        <div>
            <span class="text-[10px] font-extrabold uppercase tracking-wider" style="color: #305048;">Arsip Sesi</span>
            <h2 class="text-sm font-extrabold text-stone-900">Riwayat Konsultasi</h2>
        </div>

        <div class="space-y-2.5">
            @forelse($riwayatSesi as $s)
                @php
                    $namaPartner = $gizi ? ($s->mahasiswa?->name ?? 'Mahasiswa') : ($s->slot?->ahliGizi?->name ?? 'Ahli Gizi');
                    $isSelesai = $s->status === 'Selesai';
                @endphp

                <a href="{{ route('konsultasi.show', $s->id) }}"
                   class="block rounded-2xl border border-stone-200/80 bg-white hover:bg-stone-50 p-3.5 transition">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-xs font-extrabold text-stone-900">{{ $namaPartner }}</h3>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $isSelesai ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-700' }}">
                                    {{ $s->status }}
                                </span>
                            </div>
                            <p class="text-[11px] text-stone-500 mt-0.5">
                                {{ \Carbon\Carbon::parse($s->tanggal)->format('d M Y') }} • Pukul {{ substr($s->jadwal, 0, 5) }} WIB
                            </p>
                        </div>

                        <span class="text-[11px] font-extrabold whitespace-nowrap" style="color: #305048;">
                            {{ $isSelesai ? 'Lihat Chat & Catatan Ahli Gizi →' : 'Lihat Detail →' }}
                        </span>
                    </div>
                </a>
            @empty
                <div class="py-5 text-center text-stone-400 bg-stone-50 rounded-2xl">
                    Belum ada riwayat sesi konsultasi sebelumnya.
                </div>
            @endforelse
        </div>
    </section>
</div>

<script>
    // [CATATAN BELAJAR] Filter pencarian cepat jadwal berdasarkan nama ahli gizi atau tanggal
    function filterJadwal() {
        const keyword = document.getElementById('filterJadwalInput').value.toLowerCase();
        document.querySelectorAll('.jadwal-card').forEach(function (card) {
            const text = card.getAttribute('data-search') || '';
            card.style.display = text.includes(keyword) ? '' : 'none';
        });
    }
</script>
@endsection
