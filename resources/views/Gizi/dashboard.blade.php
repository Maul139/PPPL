@extends('layouts.app')
@section('judul', 'Dashboard Ahli Gizi')

@section('isi')
<div class="space-y-4">
    <div class="card">
        <h2 class="text-sm font-extrabold text-stone-900 mb-3">Ringkasan Status Gizi</h2>
        @if($insight)
            <p class="mb-3">{{ $insight['jumlah'] }} mahasiswa, rata-rata IMT {{ $insight['rataImt'] }}, {{ $insight['beralergi'] }}% memiliki alergi.</p>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-3">
                <div><canvas id="chartStatusGizi" height="170"></canvas></div>
                <div><canvas id="chartTrenImt" height="170"></canvas></div>
            </div>

            @if($kalimat)
                <ul class="list-disc pl-5 space-y-0.5 text-stone-700">
                    @foreach($kalimat as $k)<li>{{ $k }}</li>@endforeach
                </ul>
            @endif
        @else
            <p class="text-gray-400">Data belum cukup untuk dianalisis.</p>
        @endif
    </div>

    <div class="card">
        <h2 class="text-sm font-extrabold text-stone-900 mb-3">Analisis Tingkat Aktivitas Mahasiswa</h2>
        @if($totalAktivitas > 0)
            <p class="mb-3">
                Dari catatan terbaru {{ $totalAktivitas }} mahasiswa:
                @foreach($aktivitas as $tingkat => $jumlah)
                    <span class="font-semibold">{{ ucfirst($tingkat) }} {{ $jumlah }} ({{ round($jumlah / $totalAktivitas * 100) }}%)</span>@if(! $loop->last), @endif
                @endforeach
            </p>
            <div class="relative h-56">
                <canvas id="chartAktivitas" aria-label="Sebaran tingkat aktivitas mahasiswa" role="img"></canvas>
            </div>
        @else
            <p class="text-gray-400">Belum ada data aktivitas mahasiswa.</p>
        @endif
    </div>

    <div class="card">
        <h2 class="text-sm font-extrabold text-stone-900 mb-4">Rekam Kesehatan Mahasiswa</h2>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-nutri-cream text-nutri-green text-[10px] font-extrabold uppercase border-b border-stone-200">
                        <th class="p-3">Tanggal</th>
                        <th class="p-3">Mahasiswa</th>
                        <th class="p-3">Fisik</th>
                        <th class="p-3">IMT / Status</th>
                        <th class="p-3">Alergi & Penyakit</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-xs text-gray-700">
                    @forelse($riwayatMahasiswa as $item)
                        <tr class="hover:bg-gray-50 transition">
                            <td class="p-3 font-medium">{{ \Carbon\Carbon::parse($item->tanggal_input)->format('d M Y') }}</td>
                            <td class="p-3 font-semibold text-nutri-green">{{ $item->user->name ?? 'Mahasiswa #'.$item->user_id }}</td>
                            <td class="p-3">{{ $item->tinggi_badan }} cm / {{ $item->berat_badan }} kg</td>
                            <td class="p-3">
                                <span class="font-bold">{{ $item->imt }}</span>
                                <span class="ml-1 px-2 py-0.5 rounded-full text-[10px] font-semibold
                                    {{ $item->status_gizi == 'Normal' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                    {{ $item->status_gizi }}
                                </span>
                            </td>
                            <td class="p-3">
                                <p><span class="font-semibold">Alergi:</span> {{ $item->alergi ?? '-' }}</p>
                                <p><span class="font-semibold">Penyakit:</span> {{ $item->riwayat_penyakit ?? '-' }}</p>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="p-6 text-center text-gray-400">Belum ada data mahasiswa yang masuk.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@if($insight || $totalAktivitas > 0)
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
@endif
@if($insight)
<script>
    new Chart(document.getElementById('chartStatusGizi'), {
        type: 'doughnut',
        data: {
            labels: @json($statusGizi->keys()),
            datasets: [{ data: @json($statusGizi->values()), backgroundColor: ['#305048', '#EFD1A9', '#D97706', '#BE123C'] }]
        },
        options: { plugins: { title: { display: true, text: 'Status Gizi Terbaru (jumlah mahasiswa)' } } }
    });
    new Chart(document.getElementById('chartTrenImt'), {
        type: 'line',
        data: {
            labels: @json($tren->keys()),
            datasets: [{ label: 'Rata-rata IMT', data: @json($tren->values()), borderColor: '#305048', tension: 0.3 }]
        },
        options: { plugins: { title: { display: true, text: 'Tren Rata-rata IMT per Bulan' }, legend: { display: false } } }
    });
</script>
@endif
@if($totalAktivitas > 0)
<script>
    new Chart(document.getElementById('chartAktivitas'), {
        type: 'bar',
        data: {
            labels: ['Ringan (x1.375)', 'Sedang (x1.55)', 'Berat (x1.725)'],
            datasets: [{
                label: 'Jumlah mahasiswa',
                data: @json($aktivitas->values()),
                backgroundColor: ['#EFD1A9', '#305048', '#D97706'],
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { title: { display: true, text: 'Sebaran Tingkat Aktivitas (catatan terbaru)' }, legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
        }
    });
</script>
@endif
@endsection
