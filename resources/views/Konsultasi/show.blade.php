@extends('layouts.app')
@section('judul', 'Ruang Sesi Konsultasi')

@section('isi')
@php
    $gizi = Auth::user()->role === 'ahli_gizi';
    $jamSelesai = $sesi->slot?->jam_selesai ? ' – ' . substr($sesi->slot->jam_selesai, 0, 5) : '';
    $fase = $sesi->status === 'Terjadwal' ? $sesi->fase() : null;
    $labelFase = ['belum' => 'Belum dimulai', 'berlangsung' => 'Sedang berlangsung', 'lewat' => 'Waktu sesi berakhir'][$fase] ?? null;
    $statusBadge = match($sesi->status) {
        'Terjadwal'  => 'bg-emerald-100 text-emerald-800',
        'Selesai'    => 'bg-sky-100 text-sky-800',
        'Terlewat'   => 'bg-stone-200 text-stone-700',
        'Dibatalkan' => 'bg-rose-100 text-rose-700',
        default      => 'bg-stone-100 text-stone-700',
    };
@endphp

<div class="space-y-4">
    <!-- 1. HEADER INFORMASI SESI & AKSI (FR4 & FR6) -->
    <section class="card space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-stone-200/70">
            <a href="{{ route('konsultasi.index') }}" class="text-[11px] font-extrabold hover:underline" style="color: #305048;">
                ← Kembali ke Daftar Konsultasi
            </a>
            <span class="px-3 py-1 rounded-full text-[10px] font-extrabold {{ $statusBadge }}">
                Status: {{ $sesi->status }}{{ $labelFase ? ' • '.$labelFase : '' }}
            </span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
            <div class="p-3 rounded-2xl bg-nutri-canvas/60 border border-stone-200/70">
                <span class="block text-[10px] font-bold text-stone-400 uppercase">Ahli Gizi</span>
                <span class="font-extrabold text-stone-900">{{ $sesi->slot?->ahliGizi?->name ?? '-' }}</span>
            </div>
            <div class="p-3 rounded-2xl bg-nutri-canvas/60 border border-stone-200/70">
                <span class="block text-[10px] font-bold text-stone-400 uppercase">Mahasiswa</span>
                <span class="font-extrabold text-stone-900">{{ $sesi->mahasiswa?->name ?? '-' }}</span>
            </div>
            <div class="p-3 rounded-2xl bg-nutri-canvas/60 border border-stone-200/70">
                <span class="block text-[10px] font-bold text-stone-400 uppercase">Jadwal Sesi</span>
                <span class="font-extrabold text-stone-900">
                    {{ \Carbon\Carbon::parse($sesi->tanggal)->format('d M Y') }} • {{ substr($sesi->jadwal, 0, 5) }}{{ $jamSelesai }} WIB
                </span>
            </div>
        </div>

        <!-- Tombol Aksi Sesi (Video Call, Progres Mahasiswa untuk Ahli Gizi, & Batalkan Sesi) -->
        <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
            <div class="flex flex-wrap items-center gap-2">
                @if($fase === 'berlangsung' && $sesi->slot?->tautan)
                    <a href="{{ $sesi->slot->tautan }}" target="_blank" rel="noopener" class="btn">
                        Gabung Video Call ↗
                    </a>
                @endif

                @if($gizi && $sesi->status !== 'Dibatalkan')
                    <a href="{{ route('gizi.progres', $sesi->mahasiswa_id) }}"
                       class="px-3.5 py-2 rounded-xl border border-stone-200 bg-white font-bold text-xs hover:bg-stone-50"
                       style="color: #305048;">
                        Lihat Progres Kesehatan Mahasiswa →
                    </a>
                @endif
            </div>

            @if($sesi->status === 'Terjadwal')
                <form action="{{ route('konsultasi.batal', $sesi->id) }}" method="POST"
                      onsubmit="return confirm('Yakin ingin membatalkan sesi konsultasi ini?')">
                    @csrf
                    @method('PATCH')
                    <button type="submit"
                            class="px-3.5 py-2 rounded-xl bg-rose-50 border border-rose-200 text-rose-600 font-bold text-xs hover:bg-rose-100 transition">
                        Batalkan Sesi
                    </button>
                </form>
            @endif
        </div>
    </section>

    <!-- 2. RUANG PERCAKAPAN / CHAT KONSULTASI (FR4) -->
    <section class="card space-y-3">
        <div class="flex items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-extrabold text-stone-900">Percakapan Konsultasi</h2>
                <p class="text-[11px] text-stone-500">Diskusikan keluhan gizi, target kalori, atau pola makan Anda.</p>
            </div>
            @if($sesi->status === 'Terjadwal')
                <a href="{{ route('konsultasi.show', $sesi->id) }}"
                   class="px-3 py-1.5 rounded-xl bg-stone-100 hover:bg-stone-200/80 text-[11px] font-bold text-stone-700 transition">
                    ↻ Muat Ulang Chat
                </a>
            @endif
        </div>

        {{-- [CATATAN BELAJAR] Bubble chat otomatis rata kanan jika pengirim adalah user yang sedang login --}}
        <div id="chatContainer" class="max-h-96 overflow-y-auto space-y-2.5 p-3.5 rounded-2xl bg-nutri-canvas/70 border border-stone-200/70">
            @forelse($sesi->pesan as $p)
                @php($isMe = (int) $p->pengirim_id === (int) Auth::id())

                <div class="flex flex-col {{ $isMe ? 'items-end' : 'items-start' }}">
                    <span class="text-[10px] font-bold text-stone-400 mb-1 px-1">
                        {{ $isMe ? 'Anda' : ($p->pengirim?->name ?? 'Pengguna') }}
                        @if($p->created_at)
                            • {{ $p->created_at->format('H:i') }}
                        @endif
                    </span>

                    <div class="max-w-[85%] sm:max-w-[70%] rounded-2xl px-3.5 py-2.5 text-xs leading-relaxed shadow-sm {{ $isMe ? 'text-white rounded-br-sm' : 'text-stone-800 rounded-bl-sm border border-amber-900/10' }}"
                         style="background-color: {{ $isMe ? '#305048' : '#F6E4CA' }};">
                        <p class="whitespace-pre-line break-words">{{ $p->isi }}</p>
                    </div>
                </div>
            @empty
                <div class="py-8 text-center text-stone-400">
                    Belum ada pesan di sesi ini. Mulai percakapan dengan mengirim pesan di bawah.
                </div>
            @endforelse
        </div>

        @if($fase === 'berlangsung')
            <form action="{{ route('konsultasi.pesan', $sesi->id) }}" method="POST" class="flex items-center gap-2 pt-1">
                @csrf
                <input class="input flex-1" type="text" name="isi" maxlength="2000"
                       aria-label="Tulis pesan konsultasi"
                       placeholder="Tulis pesan untuk {{ $gizi ? 'mahasiswa' : 'ahli gizi' }}..." required>
                <button type="submit" class="btn whitespace-nowrap">Kirim →</button>
            </form>
        @else
            <div class="p-3 rounded-xl bg-stone-100 text-center text-[11px] font-semibold text-stone-500">
                @if($fase === 'belum')
                    Chat dan video call dibuka pukul <b>{{ $sesi->waktuMulai()->subMinutes(\App\Models\SesiKonsultasi::BUKA_SEBELUM_MENIT)->format('H:i') }} WIB</b> ({{ \App\Models\SesiKonsultasi::BUKA_SEBELUM_MENIT }} menit sebelum sesi).
                @elseif($fase === 'lewat')
                    Waktu sesi sudah berakhir. Pengiriman pesan baru telah ditutup.
                @else
                    Sesi ini sudah berstatus <b>{{ $sesi->status }}</b>. Pengiriman pesan baru telah ditutup.
                @endif
            </div>
        @endif
    </section>

    <!-- 3. CATATAN & REKOMENDASI EVALUASI AHLI GIZI (FR6) -->
    <section class="card space-y-3">
        <div>
            <span class="text-[10px] font-extrabold uppercase tracking-wider" style="color: #305048;">Hasil Evaluasi</span>
            <h2 class="text-sm font-extrabold text-stone-900">Catatan &amp; Rekomendasi Ahli Gizi</h2>
        </div>

        <div class="space-y-2.5">
            @forelse($sesi->catatan as $c)
                <div class="rounded-2xl border border-amber-900/15 p-4 space-y-2" style="background-color: #F6E4CA;">
                    <div class="flex items-center justify-between">
                        <span class="text-[10px] font-extrabold uppercase tracking-wider" style="color: #305048;">
                            Ringkasan Konsultasi
                        </span>
                        <span class="text-[10px] font-bold text-stone-500">
                            {{ \Carbon\Carbon::parse($c->tanggal)->format('d M Y') }}
                        </span>
                    </div>

                    <div>
                        <span class="block text-[10px] font-bold text-stone-500">Catatan Kondisi:</span>
                        <p class="text-xs font-semibold text-stone-800 whitespace-pre-line">{{ $c->isi_catatan }}</p>
                    </div>

                    <div class="pt-2 border-t border-amber-900/10">
                        <span class="block text-[10px] font-bold" style="color: #305048;">Rekomendasi Pola Makan:</span>
                        <p class="text-xs font-bold text-stone-900 whitespace-pre-line">{{ $c->rekomendasi }}</p>
                    </div>
                </div>
            @empty
                <div class="py-5 text-center text-stone-400 bg-stone-50 rounded-2xl">
                    Belum ada catatan evaluasi dari ahli gizi untuk sesi ini.
                </div>
            @endforelse
        </div>

        <!-- Form Pengisian Catatan Khusus Ahli Gizi -->
        @if($gizi && $sesi->status !== 'Dibatalkan' && $fase !== 'belum')
            <form action="{{ route('konsultasi.catatan', $sesi->id) }}" method="POST" class="space-y-2.5 pt-3 border-t border-stone-200/70">
                @csrf
                <div>
                    <label class="block text-[11px] font-bold text-stone-600 mb-1">Catatan Konsultasi *</label>
                    <textarea class="input" name="isi_catatan" rows="2" placeholder="Tuliskan hasil evaluasi kondisi gizi mahasiswa..." required></textarea>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-stone-600 mb-1">Rekomendasi Gizi *</label>
                    <textarea class="input" name="rekomendasi" rows="2" placeholder="Tuliskan saran menu, target kalori, atau pantangan..." required></textarea>
                </div>
                <button type="submit" class="btn">Simpan Catatan &amp; Selesaikan Sesi</button>
            </form>
        @endif
    </section>
</div>

<script>
    // Otomatis gulir area chat ke pesan paling bawah saat halaman dibuka
    window.addEventListener('DOMContentLoaded', function () {
        const chatBox = document.getElementById('chatContainer');
        if (chatBox) {
            chatBox.scrollTop = chatBox.scrollHeight;
        }
    });
</script>
@endsection
