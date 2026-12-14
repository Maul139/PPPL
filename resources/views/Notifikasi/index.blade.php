@extends('layouts.app')
@section('judul', 'Notifikasi')

@section('isi')
@php
    // Label dan warna ikon per jenis notifikasi (NotifikasiController@index)
    $gayaJenis = [
        \App\Models\Notifikasi::PENGINGAT              => ['Pengingat Jadwal', '#305048'],
        \App\Models\Notifikasi::PENGINGAT_KONSULTASI   => ['Pengingat Konsultasi', '#305048'],
        \App\Models\Notifikasi::PENGINGAT_DATA         => ['Update Data Kesehatan', '#92400E'],
        \App\Models\Notifikasi::KONSULTASI_DIJADWALKAN => ['Konsultasi', '#047857'],
        \App\Models\Notifikasi::KONSULTASI_DIBATALKAN  => ['Konsultasi', '#BE123C'],
        \App\Models\Notifikasi::CATATAN_KONSULTASI     => ['Catatan Ahli Gizi', '#047857'],
    ];
    $adaBelumDibaca = $notifikasi->contains(fn ($n) => ! $n->dibaca_pada);
@endphp

<section class="card space-y-3">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <div>
            <span class="text-[10px] font-extrabold uppercase tracking-wider" style="color: #305048;">Pusat Notifikasi</span>
            <h2 class="text-sm font-extrabold text-stone-900">Notifikasi Anda</h2>
            <p class="text-[11px] text-stone-500">Atur jam pengingat makan di halaman
                <a href="{{ route('notifikasi.index') }}" class="font-bold hover:underline" style="color: #305048;">Pengingat</a>.
            </p>
        </div>

        @if($adaBelumDibaca)
            <form action="{{ route('notifikasi.baca.semua') }}" method="POST">
                @csrf
                @method('PATCH')
                <button type="submit" class="px-3 py-1.5 rounded-xl bg-white border border-stone-200 font-bold text-[11px]" style="color: #305048;">
                    Tandai semua dibaca
                </button>
            </form>
        @endif
    </div>

    <div class="space-y-2.5">
        @forelse($notifikasi as $n)
            @php
                [$label, $warna] = $gayaJenis[$n->jenis] ?? ['Notifikasi', '#305048'];
                $baru = ! $n->dibaca_pada;
            @endphp

            <div class="rounded-2xl border p-3.5 flex items-start justify-between gap-3 {{ $baru ? 'border-amber-900/15' : 'border-stone-200/80 bg-white' }}"
                 @if($baru) style="background-color: #F6E4CA;" @endif>
                <form action="{{ route('notifikasi.buka', $n->id) }}" method="POST" class="flex-1 min-w-0">
                    @csrf
                    <button type="submit" class="w-full text-left flex items-start gap-3">
                        <span class="mt-1 w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $baru ? $warna : '#D6D3D1' }};"></span>
                        <span class="min-w-0">
                            <span class="block text-[10px] font-extrabold uppercase tracking-wider" style="color: {{ $warna }};">{{ $label }}</span>
                            <span class="block text-xs font-extrabold text-stone-900">{{ $n->judul }}</span>
                            <span class="block text-[11px] text-stone-600 mt-0.5">{{ $n->pesan }}</span>
                            <span class="block text-[10px] font-semibold text-stone-400 mt-1">
                                {{ $n->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB
                                @if($n->url) • <span style="color: #305048;">Buka halaman terkait →</span>@endif
                            </span>
                        </span>
                    </button>
                </form>

                @if($baru)
                    <form action="{{ route('notifikasi.baca', $n->id) }}" method="POST" class="shrink-0">
                        @csrf
                        @method('PATCH')
                        <button type="submit" title="Tandai dibaca"
                                class="px-2.5 py-1 rounded-xl bg-white border border-stone-200 text-[10px] font-bold text-stone-600 hover:bg-stone-50">
                            Tandai dibaca
                        </button>
                    </form>
                @endif
            </div>
        @empty
            <div class="py-6 text-center text-stone-400 bg-stone-50 rounded-2xl">
                Belum ada notifikasi. Pengingat makan, jadwal konsultasi, dan update data kesehatan akan muncul di sini.
            </div>
        @endforelse
    </div>

    @if($notifikasi->hasPages())
        <div class="pt-1">{{ $notifikasi->links() }}</div>
    @endif
</section>
@endsection
