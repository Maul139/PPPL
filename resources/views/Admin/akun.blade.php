@extends('layouts.app')
@section('judul', 'Manajemen Akun')
@section('isi')
    <details class="card">
        <summary class="font-bold cursor-pointer">+ Tambah Akun</summary>
        <form action="{{ route('admin.akun.store') }}" method="POST" class="grid sm:grid-cols-2 gap-2 mt-3">
            @csrf
            <input class="input" name="name" placeholder="Nama" aria-label="Nama" required>
            <input class="input" type="email" name="email" placeholder="Email" aria-label="Email" required>
            <input class="input" type="password" name="password" placeholder="Password (min. 6)" aria-label="Password" minlength="6" required autocomplete="new-password">
            <select class="input" name="role" aria-label="Peran">
                @foreach($peran as $nilai => $label)<option value="{{ $nilai }}">{{ $label }}</option>@endforeach
            </select>
            <button class="btn">Buat Akun</button>
        </form>
    </details>

    <form method="GET" class="flex gap-2">
        <input class="input" name="cari" value="{{ request('cari') }}" placeholder="Cari nama atau email" aria-label="Cari akun">
        <button class="btn">Cari</button>
    </form>

    @forelse($users as $user)
        <details class="card">
            <summary class="cursor-pointer">
                <span class="font-bold">{{ $user->name }}</span> · {{ $user->email }} · {{ $peran[$user->role] ?? $user->role }}
                · {{ $user->status_akun }} · {{ $user->status_verifikasi }}
            </summary>
            <form action="{{ route('admin.akun.update', $user) }}" method="POST" class="grid sm:grid-cols-2 gap-2 mt-3">
                @csrf @method('PUT')
                <input class="input" name="name" value="{{ $user->name }}" aria-label="Nama" required>
                <input class="input" type="email" name="email" value="{{ $user->email }}" aria-label="Email" required>
                <select class="input" name="role" aria-label="Peran">
                    @foreach($peran as $nilai => $label)<option value="{{ $nilai }}" @selected($user->role === $nilai)>{{ $label }}</option>@endforeach
                </select>
                <select class="input" name="status_akun" aria-label="Status akun">
                    @foreach(['Aktif', 'Nonaktif'] as $s)<option @selected($user->status_akun === $s)>{{ $s }}</option>@endforeach
                </select>
                <select class="input" name="status_verifikasi" aria-label="Status verifikasi">
                    @foreach(['Terverifikasi', 'Menunggu Verifikasi'] as $s)<option @selected($user->status_verifikasi === $s)>{{ $s }}</option>@endforeach
                </select>
                <input class="input" type="password" name="password" placeholder="Password baru (kosongkan jika tetap)" aria-label="Password baru" minlength="6" autocomplete="new-password">
                <button class="btn">Simpan</button>
            </form>
            <form action="{{ route('admin.akun.destroy', $user) }}" method="POST" class="mt-2" onsubmit="return confirm('Hapus akun ini beserta datanya?')">
                @csrf @method('DELETE')
                <button class="text-red-600 font-semibold">Hapus akun</button>
            </form>
        </details>
    @empty
        <div class="card">Akun tidak ditemukan.</div>
    @endforelse
    {{ $users->links() }}
@endsection
