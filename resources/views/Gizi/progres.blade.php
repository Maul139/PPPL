@extends('layouts.app')
@section('judul', 'Progres Mahasiswa')
@section('isi')
    <div class="card overflow-x-auto">
        <h2 class="font-bold mb-2">{{ $mahasiswa->name }}</h2>
        <table class="w-full text-left">
            <tr class="border-b font-bold"><th class="p-2">Tanggal</th><th class="p-2">Berat (kg)</th><th class="p-2">Tinggi (cm)</th><th class="p-2">IMT</th><th class="p-2">Alergi</th></tr>
            @forelse($data as $d)
                <tr class="border-b"><td class="p-2">{{ $d->tanggal_input }}</td><td class="p-2">{{ $d->berat_badan }}</td><td class="p-2">{{ $d->tinggi_badan }}</td><td class="p-2">{{ $d->imt }}</td><td class="p-2">{{ $d->alergi ?? '-' }}</td></tr>
            @empty
                <tr><td colspan="5" class="p-2">Belum ada data.</td></tr>
            @endforelse
        </table>
    </div>
@endsection
