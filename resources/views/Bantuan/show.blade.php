@extends('layouts.app')
@section('judul', 'Helpdesk')

@section('isi')
<section class="card space-y-3">
    <a href="{{ route('bantuan.index') }}" class="text-[11px] font-extrabold text-nutri-green hover:underline">← Kembali ke Bantuan</a>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-sm font-extrabold text-stone-900">{{ $laporan->fitur }} • {{ $laporan->user?->name }}</h2>
        <span class="text-[11px] font-bold text-stone-500">{{ $laporan->status }}</span>
    </div>

    <div class="space-y-2.5">
        @foreach($laporan->pesan as $p)
            <div class="rounded-2xl p-3 border border-stone-200 {{ (int) $p->pengirim_id === Auth::id() ? 'bg-nutri-canvas ml-8' : 'bg-white mr-8' }}">
                <span class="block text-[10px] font-bold text-stone-400">{{ $p->pengirim?->name }} • {{ $p->created_at->timezone('Asia/Jakarta')->format('d M H:i') }}</span>
                <p class="whitespace-pre-line break-words">{{ $p->isi }}</p>
            </div>
        @endforeach
    </div>

    <form action="{{ route('bantuan.pesan', $laporan->id) }}" method="POST" class="flex gap-2">
        @csrf
        <input class="input flex-1" name="isi" maxlength="2000" aria-label="Balasan" placeholder="Tulis balasan..." required>
        <button type="submit" class="btn">Kirim</button>
    </form>

    <div class="flex gap-3">
        <a href="{{ route('bantuan.show', $laporan->id) }}" class="text-[11px] font-bold text-stone-600 hover:underline">↻ Muat ulang</a>
        @if($laporan->status !== 'Selesai')
            <form action="{{ route('bantuan.selesai', $laporan->id) }}" method="POST">
                @csrf
                @method('PATCH')
                <button type="submit" class="text-[11px] font-bold text-nutri-green hover:underline">Tandai selesai</button>
            </form>
        @endif
    </div>
</section>
@endsection
