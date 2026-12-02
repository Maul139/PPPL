@extends('layouts.app')
@section('judul', 'Konsultasi Gizi')
@section('isi')
    @if($gizi)
        <form action="{{ route('konsultasi.jadwal.store') }}" method="POST" class="card grid sm:grid-cols-4 gap-2">
            @csrf
            <label>Tanggal<input class="input" type="date" name="tanggal" required></label>
            <label>Mulai<input class="input" type="time" name="jam_mulai" required></label>
            <label>Selesai<input class="input" type="time" name="jam_selesai" required></label>
            <label>Link video call (opsional)<input class="input" type="url" name="tautan" placeholder="https://"></label>
            <button class="btn">Tambah Jadwal</button>
        </form>
    @endif

    <div class="card space-y-2">
        <h2 class="font-bold">{{ $gizi ? 'Jadwal Saya' : 'Jadwal Tersedia' }}</h2>
        @forelse($jadwal as $j)
            <div class="flex justify-between items-center border-b pb-2">
                <span>{{ $j->tanggal }} {{ substr($j->jam_mulai, 0, 5) }}–{{ substr($j->jam_selesai, 0, 5) }} · {{ $gizi ? $j->availability : $j->ahliGizi?->name }}</span>
                <form action="{{ $gizi ? route('konsultasi.jadwal.destroy', $j->id) : route('konsultasi.booking', $j->id) }}" method="POST">
                    @csrf
                    @if($gizi)
                        @method('DELETE')
                        <button class="text-red-600 font-semibold">Hapus</button>
                    @else
                        <button class="btn">Pesan</button>
                    @endif
                </form>
            </div>
        @empty
            <p>Belum ada jadwal. Coba lagi nanti.</p>
        @endforelse
    </div>

    <div class="card space-y-2">
        <h2 class="font-bold">Sesi dan Riwayat</h2>
        @forelse($sesi as $s)
            <a class="flex justify-between border-b pb-2 hover:underline" href="{{ route('konsultasi.show', $s->id) }}">
                <span>{{ $s->tanggal }} {{ substr($s->jadwal, 0, 5) }} · {{ $gizi ? $s->mahasiswa?->name : $s->slot?->ahliGizi?->name }}</span>
                <span class="font-semibold">{{ $s->status }}</span>
            </a>
        @empty
            <p>Belum ada data konsultasi.</p>
        @endforelse
    </div>
@endsection
