@extends('layouts.app')
@section('judul', 'Pengaturan Pengingat')
@section('isi')
    <p>Pengingat muncul di dashboard setelah jamnya tiba (WIB).</p>
    <form action="{{ route('notifikasi.store') }}" method="POST" class="card grid sm:grid-cols-3 gap-2 items-end">
        @csrf
        <label>Pengingat<input class="input" name="jenis_pengingat" placeholder="Makan siang" maxlength="100" required></label>
        <label>Waktu<input class="input" type="time" name="waktu" required></label>
        <button class="btn">Tambah</button>
    </form>
    <div class="card space-y-2">
        @forelse($pengaturan as $p)
            <div class="flex justify-between items-center border-b pb-2">
                <span>{{ substr($p->waktu, 0, 5) }} · {{ $p->jenis_pengingat }} · {{ $p->status }}</span>
                <div class="flex gap-3">
                    <form action="{{ route('notifikasi.toggle', $p->id) }}" method="POST">@csrf @method('PATCH')<button class="underline">{{ $p->status === 'Aktif' ? 'Matikan' : 'Aktifkan' }}</button></form>
                    <form action="{{ route('notifikasi.destroy', $p->id) }}" method="POST">@csrf @method('DELETE')<button class="text-red-600 font-semibold">Hapus</button></form>
                </div>
            </div>
        @empty
            <p>Belum ada pengingat.</p>
        @endforelse
    </div>
@endsection
