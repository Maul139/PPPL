@extends('layouts.app')
@section('judul', 'Sesi Konsultasi')
@section('isi')
    @php($gizi = Auth::user()->role === 'ahli_gizi')
    <div class="card space-y-1">
        <a class="underline" href="{{ route('konsultasi.index') }}">← Semua sesi</a>
        <p>{{ $sesi->tanggal }} {{ substr($sesi->jadwal, 0, 5) }} · <b>{{ $sesi->status }}</b></p>
        <p>Mahasiswa: {{ $sesi->mahasiswa?->name }} · Ahli Gizi: {{ $sesi->slot->ahliGizi?->name }}</p>
        @if($gizi && $sesi->status !== 'Dibatalkan')
            <a class="underline font-semibold" href="{{ route('gizi.progres', $sesi->mahasiswa_id) }}">Lihat progres mahasiswa</a>
        @endif
        @if($sesi->status === 'Terjadwal')
            @if($sesi->slot->tautan)
                <p><a class="underline font-semibold" href="{{ $sesi->slot->tautan }}" target="_blank" rel="noopener">Gabung video call</a></p>
            @endif
            <form action="{{ route('konsultasi.batal', $sesi->id) }}" method="POST" onsubmit="return confirm('Batalkan sesi ini?')">
                @csrf @method('PATCH')
                <button class="text-red-600 font-semibold">Batalkan sesi</button>
            </form>
        @endif
    </div>

    <div class="card space-y-2">
        <h2 class="font-bold">Chat</h2>
        @forelse($sesi->pesan as $p)
            <p><b>{{ $p->pengirim?->name }}:</b> <span class="whitespace-pre-line break-words">{{ $p->isi }}</span></p>
        @empty
            <p>Belum ada pesan.</p>
        @endforelse
        @if($sesi->status === 'Terjadwal')
            {{-- shortcut: chat perlu dimuat ulang manual, pakai websocket jika harus real-time --}}
            <form action="{{ route('konsultasi.pesan', $sesi->id) }}" method="POST" class="flex gap-2">
                @csrf
                <input class="input" name="isi" maxlength="2000" aria-label="Pesan" placeholder="Tulis pesan" required>
                <button class="btn">Kirim</button>
            </form>
            <a class="underline" href="{{ route('konsultasi.show', $sesi->id) }}">Muat ulang pesan</a>
        @endif
    </div>

    <div class="card space-y-2">
        <h2 class="font-bold">Catatan Ahli Gizi</h2>
        @forelse($sesi->catatan as $c)
            <div class="border-b pb-2"><p class="font-semibold">{{ $c->tanggal }}</p><p class="whitespace-pre-line">{{ $c->isi_catatan }}</p><p class="whitespace-pre-line">Rekomendasi: {{ $c->rekomendasi }}</p></div>
        @empty
            <p>Belum ada catatan.</p>
        @endforelse
        @if($gizi && $sesi->status !== 'Dibatalkan')
            <form action="{{ route('konsultasi.catatan', $sesi->id) }}" method="POST" class="space-y-2">
                @csrf
                <textarea class="input" name="isi_catatan" aria-label="Catatan" placeholder="Catatan konsultasi" required></textarea>
                <textarea class="input" name="rekomendasi" aria-label="Rekomendasi" placeholder="Rekomendasi" required></textarea>
                <button class="btn">Simpan dan selesaikan sesi</button>
            </form>
        @endif
    </div>
@endsection
