@extends('layouts.app')
@section('judul', 'Rekomendasi Menu Harian')
@section('isi')
    @if(! $kalori)
        <div class="card">Lengkapi data kesehatan (termasuk umur dan jenis kelamin) terlebih dahulu.
            <a class="underline font-semibold" href="{{ route('kesehatan.create') }}">Isi data</a></div>
    @else
        <div class="card">
            <p>Perkiraan kebutuhan: <b>{{ $kalori }} kkal/hari</b> · Anggaran: {{ $terbaru->anggaran_makan ? 'Rp '.number_format($terbaru->anggaran_makan, 0, ',', '.') : 'belum diisi' }}</p>
            <p>Total rekomendasi: {{ $menus->sum('kalori') }} kkal · Rp {{ number_format($menus->sum('harga'), 0, ',', '.') }}</p>
            <p class="text-gray-500 mt-1">Perkiraan otomatis, bukan saran medis. Alergi dicocokkan dari teks menu, jadi tetap tanyakan ke kantin.</p>
        </div>
        @forelse($menus as $m)
            <div class="card"><h2 class="font-bold text-sm">{{ $m->nama_menu }}</h2>
                <p>{{ $m->nama_kantin }} · {{ $m->kalori }} kkal · Rp {{ number_format($m->harga, 0, ',', '.') }}</p>
                <p>Nilai gizi: {{ $m->nilai_gizi ?? '-' }}</p></div>
        @empty
            <div class="card">Tidak ada menu yang cocok. Coba sesuaikan anggaran atau preferensi.</div>
        @endforelse
    @endif
@endsection
