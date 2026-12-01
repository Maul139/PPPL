@extends('layouts.app')
@section('judul', 'Edukasi Gizi')
@section('isi')
    @if($gizi)
        <form action="{{ $edit ? route('edukasi.update', $edit->id) : route('edukasi.store') }}" method="POST" class="card space-y-2">
            @csrf
            @if($edit) @method('PUT') @endif
            <h2 class="font-bold">{{ $edit ? 'Edit Konten' : 'Tulis Konten' }}</h2>
            <input class="input" name="judul" value="{{ old('judul', $edit?->judul) }}" placeholder="Judul" aria-label="Judul" required>
            <textarea class="input" name="isi" rows="5" placeholder="Isi (untuk video atau infografis, tempel tautannya)" aria-label="Isi" required>{{ old('isi', $edit?->isi) }}</textarea>
            <div class="grid sm:grid-cols-3 gap-2">
                <label>Jenis<select class="input" name="jenis">@foreach(['Artikel', 'Video', 'Infografis'] as $v)<option @selected(old('jenis', $edit?->jenis) === $v)>{{ $v }}</option>@endforeach</select></label>
                <label>Status<select class="input" name="status">@foreach(['Terbit', 'Draft'] as $v)<option @selected(old('status', $edit?->status) === $v)>{{ $v }}</option>@endforeach</select></label>
                <label>Tanggal tayang (kosong = hari ini)<input class="input" type="date" name="tanggal_publikasi" value="{{ old('tanggal_publikasi', $edit?->tanggal_publikasi) }}"></label>
            </div>
            <button class="btn">Simpan</button>
        </form>
    @else
        <div class="flex gap-3 font-semibold">
            <a class="underline" href="{{ route('edukasi.index') }}">Semua</a>
            <a class="underline" href="{{ route('edukasi.index', ['tersimpan' => 1]) }}">Tersimpan</a>
        </div>
    @endif

    @forelse($konten as $k)
        <article class="card space-y-2">
            <h2 class="font-bold text-sm">{{ $k->judul }}</h2>
            <p class="text-gray-500">{{ $k->jenis }} · {{ $k->tanggal_publikasi ?? 'Belum tayang' }} @if($gizi) · {{ $k->status }} @endif</p>
            <p class="whitespace-pre-line break-words">{{ $k->isi }}</p>
            @if($gizi)
                <div class="flex gap-3">
                    <a class="underline" href="{{ route('edukasi.index', ['edit' => $k->id]) }}">Edit</a>
                    <form action="{{ route('edukasi.destroy', $k->id) }}" method="POST" onsubmit="return confirm('Hapus konten ini?')">
                        @csrf @method('DELETE')
                        <button class="text-red-600 font-semibold">Hapus</button>
                    </form>
                </div>
            @else
                <form action="{{ route('edukasi.simpan', $k->id) }}" method="POST">
                    @csrf
                    <button class="btn">{{ in_array($k->id, $tersimpan) ? 'Hapus dari tersimpan' : 'Simpan' }}</button>
                </form>
            @endif
        </article>
    @empty
        <div class="card">Belum ada konten.</div>
    @endforelse
@endsection
