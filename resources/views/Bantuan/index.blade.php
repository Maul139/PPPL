@extends('layouts.app')
@section('judul', 'Help, FAQ & Helpdesk')

@section('isi')
@php
    $peran = Auth::user()->role;
    $panduan = match($peran) {
        'ahli_gizi' => [
            'Membuka jadwal konsultasi' => 'Buka Jadwal Konsultasi, isi tanggal serta jam, lalu tekan Tambah Jadwal.',
            'Verifikasi menu kantin' => 'Buka Menu Kantin, pilih Terverifikasi atau Kembalikan ke Kantin. Saran perbaikan wajib diisi jika menu ditolak.',
            'Menerbitkan edukasi' => 'Buka Edukasi Gizi, isi judul dan isi konten, lalu pilih Terbitkan. Mahasiswa mendapat notifikasi.',
        ],
        'admin' => [
            'Mengelola akun' => 'Buka Manajemen Akun untuk menambah, mengubah, menonaktifkan, atau memverifikasi akun.',
            'Menjawab Helpdesk' => 'Semua laporan pengguna muncul di bagian bawah halaman ini.',
            'Memantau aktivitas' => 'Buka Log Audit untuk melihat aktivitas pengguna.',
        ],
        'kantin' => [
            'Menambah menu' => 'Isi formulir Tambah Menu Baru. Menu tampil ke mahasiswa setelah diverifikasi ahli gizi.',
            'Menu ditolak' => 'Baca saran ahli gizi pada kartu menu, tekan Perbaiki & ajukan ulang.',
        ],
        default => [
            'Mengisi data kesehatan' => 'Buka Biodata & Input, isi tinggi, berat, aktivitas, alergi, dan anggaran, lalu simpan.',
            'Menjadwalkan konsultasi' => 'Buka Konsultasi, pilih jadwal ahli gizi yang tersedia, lalu tekan Pesan Sesi Konsultasi.',
            'Melihat rekomendasi menu' => 'Buka Rekomendasi. Menu disesuaikan dengan kebutuhan kalori, alergi, dan anggaranmu.',
            'Mengatur pengingat' => 'Buka Pengingat, pilih preset atau tulis sendiri, atur jamnya, lalu simpan.',
        ],
    };
    $faq = [
        'Saya tidak bisa login. Kenapa?' => 'Periksa email, kata sandi, dan peran yang dipilih. Akun ahli gizi harus diverifikasi admin dulu.',
        'Saya lupa kata sandi.' => 'Hubungi admin untuk mengatur ulang kata sandimu.',
        'Mengapa rekomendasi menu kosong?' => 'Lengkapi data kesehatan, atau naikkan anggaran makan. Menu yang mengandung alergenmu disembunyikan.',
        'Kapan chat konsultasi bisa dipakai?' => 'Mulai 10 menit sebelum jadwal sampai 15 menit setelah sesi berakhir.',
        'Bagaimana mengubah profil kesehatan?' => 'Buka Biodata & Input, ubah datanya, lalu simpan.',
    ];
@endphp

<div class="space-y-4">
    @foreach(['Panduan Penggunaan' => $panduan, 'Pertanyaan yang Sering Diajukan (FAQ)' => $faq] as $judul => $daftar)
        <section class="card space-y-2">
            <h2 class="text-sm font-extrabold text-stone-900">{{ $judul }}</h2>
            @foreach($daftar as $tanya => $jawab)
                <details class="rounded-2xl border border-stone-200 p-3">
                    <summary class="cursor-pointer font-bold">{{ $tanya }}</summary>
                    <p class="mt-2 text-stone-600">{{ $jawab }}</p>
                </details>
            @endforeach
        </section>
    @endforeach

    @unless($admin)
        <section class="card space-y-2.5">
            <h2 class="text-sm font-extrabold text-stone-900">Helpdesk</h2>
            <p class="text-[11px] text-stone-500">Laporkan fitur yang bermasalah, atau pilih "Chat Admin" untuk bertanya langsung.</p>
            <form action="{{ route('bantuan.store') }}" method="POST" class="space-y-2.5">
                @csrf
                <select name="fitur" class="input" aria-label="Fitur yang bermasalah">
                    @foreach($fitur as $f)<option @selected(old('fitur') === $f)>{{ $f }}</option>@endforeach
                </select>
                <textarea name="isi" rows="3" maxlength="2000" class="input" aria-label="Pesan" placeholder="Ceritakan kendalamu..." required>{{ old('isi') }}</textarea>
                <button type="submit" class="btn">Kirim</button>
            </form>
        </section>
    @endunless

    <section class="card space-y-2">
        <h2 class="text-sm font-extrabold text-stone-900">{{ $admin ? 'Laporan Masuk' : 'Laporan Saya' }}</h2>
        @forelse($laporan as $l)
            <a href="{{ route('bantuan.show', $l->id) }}" class="flex items-center justify-between gap-2 rounded-2xl border border-stone-200 p-3 hover:bg-stone-50">
                <span class="font-bold">{{ $l->fitur }}@if($admin) • {{ $l->user?->name }}@endif</span>
                <span class="text-[11px] text-stone-500">{{ $l->status }} • {{ $l->updated_at->timezone('Asia/Jakarta')->format('d M H:i') }}</span>
            </a>
        @empty
            <p class="text-stone-400">Belum ada laporan.</p>
        @endforelse
        {{ $laporan->links() }}
    </section>
</div>
@endsection
