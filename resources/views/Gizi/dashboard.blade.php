@extends('layouts.app')
@section('judul', 'Dashboard Ahli Gizi')

@section('isi')
@php
    $badgeStatus = fn ($status) => match ($status) {
        'Normal'   => 'bg-emerald-100 text-emerald-800',
        'Kurus'    => 'bg-sky-100 text-sky-800',
        'Gemuk'    => 'bg-amber-100 text-amber-800',
        default    => 'bg-rose-100 text-rose-800',
    };
@endphp

<div class="space-y-4">
    {{-- 1. BANNER UTAMA AHLI GIZI --}}
    <section class="rounded-3xl p-5 sm:p-6 border border-amber-900/10 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4"
             style="background-color: #EFD1A9;">
        <div class="flex items-center gap-4 min-w-0">
            <div class="w-14 h-14 rounded-2xl flex items-center justify-center text-white text-lg font-extrabold shrink-0 shadow-sm"
                 style="background-color: #305048;">
                {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
            </div>
            <div class="min-w-0">
                <span class="text-[10px] font-extrabold uppercase tracking-wider" style="color: #305048;">Dashboard Ahli Gizi</span>
                <h2 class="text-base sm:text-lg font-extrabold text-stone-900 truncate">Halo, {{ Auth::user()->name }}</h2>
                <p class="text-[11px] text-stone-700 mt-0.5">Pantau status gizi mahasiswa dan tinjau menu kantin yang menunggu verifikasi.</p>
            </div>
        </div>

        <a href="{{ route('gizi.menu.index') }}"
           class="relative inline-flex items-center justify-center gap-2 px-4 py-3 rounded-2xl text-xs font-extrabold text-white shadow-md whitespace-nowrap transition hover:opacity-90"
           style="background-color: #305048;">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            Verifikasi Menu Kantin
            <span class="min-w-[22px] h-[22px] px-1.5 rounded-full text-[10px] leading-[22px] text-center font-extrabold {{ $menuMenunggu > 0 ? 'bg-rose-600 text-white' : 'bg-white/25 text-white' }}"
                  title="{{ $menuMenunggu }} menu menunggu verifikasi">
                {{ $menuMenunggu }}
            </span>
        </a>
    </section>

    {{-- 2. PANEL SERVICES --}}
    <section class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        @foreach([
            ['route' => 'konsultasi.index', 'judul' => 'Jadwal Konsultasi', 'desc' => 'Atur slot dan sesi konsultasi mahasiswa',
             'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>'],
            ['route' => 'gizi.menu.index', 'judul' => 'Verifikasi Menu', 'desc' => $menuMenunggu.' menu menunggu ditinjau',
             'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>'],
            ['route' => 'edukasi.index', 'judul' => 'Edukasi Gizi', 'desc' => 'Kelola artikel dan konten edukasi',
             'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>'],
        ] as $layanan)
            <a href="{{ route($layanan['route']) }}" class="card flex items-center gap-3 hover:border-nutri-green/40 hover:shadow-md transition">
                <span class="w-11 h-11 rounded-2xl flex items-center justify-center shrink-0" style="background-color: #F6E4CA; color: #305048;">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">{!! $layanan['icon'] !!}</svg>
                </span>
                <span class="min-w-0">
                    <span class="block text-xs font-extrabold text-stone-900">{{ $layanan['judul'] }}</span>
                    <span class="block text-[11px] text-stone-500 truncate">{{ $layanan['desc'] }}</span>
                </span>
            </a>
        @endforeach
    </section>

    {{-- 3. RINGKASAN STATUS GIZI (3 grafik Chart.js) --}}
    <section class="card space-y-4">
        <div>
            <h2 class="text-sm font-extrabold text-stone-900">Ringkasan Status Gizi</h2>
            <p class="text-[11px] text-stone-500">Dihitung dari pengukuran fisik terbaru tiap mahasiswa.</p>
        </div>

        @if($insight)
            <div class="grid grid-cols-3 gap-2.5 text-center">
                <div class="rounded-2xl p-3" style="background-color: #F6E4CA;">
                    <span class="block text-[10px] font-bold text-stone-600">Mahasiswa</span>
                    <span class="block text-lg font-extrabold" style="color: #305048;">{{ $insight['jumlah'] }}</span>
                </div>
                <div class="rounded-2xl p-3" style="background-color: #F6E4CA;">
                    <span class="block text-[10px] font-bold text-stone-600">Rata-rata IMT</span>
                    <span class="block text-lg font-extrabold" style="color: #305048;">{{ $insight['rataImt'] }}</span>
                </div>
                <div class="rounded-2xl p-3" style="background-color: #F6E4CA;">
                    <span class="block text-[10px] font-bold text-stone-600">Memiliki Alergi</span>
                    <span class="block text-lg font-extrabold" style="color: #305048;">{{ $insight['beralergi'] }}%</span>
                </div>
            </div>

            <p class="text-stone-700">{{ $insight['jumlah'] }} mahasiswa, rata-rata IMT {{ $insight['rataImt'] }}, {{ $insight['beralergi'] }}% memiliki alergi.</p>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="rounded-2xl border border-stone-200/80 p-3"><canvas id="chartStatusGizi" height="170"></canvas></div>
                <div class="rounded-2xl border border-stone-200/80 p-3"><canvas id="chartTrenImt" height="170"></canvas></div>
            </div>

            @if($kalimat)
                <ul class="list-disc pl-5 space-y-0.5 text-stone-700">
                    @foreach($kalimat as $k)<li>{{ $k }}</li>@endforeach
                </ul>
            @endif
        @else
            <p class="text-gray-400">Data belum cukup untuk dianalisis.</p>
        @endif

        <div class="pt-4 border-t border-stone-100 space-y-3">
            <h3 class="text-xs font-extrabold text-stone-900">Analisis Tingkat Aktivitas Mahasiswa</h3>
            @if($totalAktivitas > 0)
                <p>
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
    </section>

    {{-- 4. DAFTAR REKAM KESEHATAN MAHASISWA --}}
    <section class="card space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-extrabold text-stone-900">Daftar Rekam Kesehatan Mahasiswa</h2>
                <p class="text-[11px] text-stone-500">Pengukuran dan biodata terbaru. Tombol Progres tersedia untuk mahasiswa yang berkonsultasi dengan Anda.</p>
            </div>
            <label class="relative sm:w-64">
                <span class="sr-only">Cari nama mahasiswa</span>
                <svg class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-stone-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/>
                </svg>
                <input type="search" id="cariMahasiswa" placeholder="Cari nama mahasiswa..." autocomplete="off" class="input pl-9">
            </label>
        </div>

        {{-- Tampilan card untuk layar kecil --}}
        <div class="space-y-3 md:hidden">
            @forelse($rekamMahasiswa as $item)
                @php $nama = $item->user->name ?? 'Mahasiswa #'.$item->user_id; @endphp
                <div class="rekam-item rounded-2xl border border-stone-200/80 bg-nutri-canvas/60 p-3.5 space-y-2.5" data-nama="{{ strtolower($nama) }}">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-xs font-extrabold text-nutri-green truncate">{{ $nama }}</p>
                            <p class="text-[10px] text-stone-500">{{ \Carbon\Carbon::parse($item->tanggal_input)->format('d M Y') }}</p>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold shrink-0 {{ $badgeStatus($item->status_gizi) }}">
                            IMT {{ $item->imt }} • {{ $item->status_gizi }}
                        </span>
                    </div>
                    <div class="grid grid-cols-2 gap-2 text-[11px]">
                        <div class="bg-white rounded-xl p-2 border border-stone-100">
                            <span class="block text-[10px] text-stone-400 font-semibold">TB / BB</span>
                            <span class="font-bold text-stone-800">{{ $item->tinggi_badan }} cm / {{ $item->berat_badan }} kg</span>
                        </div>
                        <div class="bg-white rounded-xl p-2 border border-stone-100">
                            <span class="block text-[10px] text-stone-400 font-semibold">Umur / Gender</span>
                            <span class="font-bold text-stone-800">{{ $item->umur ? $item->umur.' th' : '-' }} / {{ $item->jenis_kelamin ?? '-' }}</span>
                        </div>
                        <div class="col-span-2 bg-white rounded-xl p-2 border border-stone-100">
                            <p><span class="font-semibold">Aktivitas:</span> {{ ucfirst(\App\Support\Rekomendasi::tingkatAktivitas($item->aktivitas_harian)) }}</p>
                            <p><span class="font-semibold">Alergi:</span> {{ $item->alergi ?: '-' }}</p>
                            <p><span class="font-semibold">Penyakit:</span> {{ $item->riwayat_penyakit ?: '-' }}</p>
                        </div>
                    </div>
                    @if(in_array((int) $item->user_id, $mahasiswaKonsultasi, true))
                        <a href="{{ route('gizi.progres', $item->user_id) }}" class="btn block text-center">Progres</a>
                    @endif
                </div>
            @empty
                <p class="p-6 text-center text-gray-400">Belum ada data mahasiswa yang masuk.</p>
            @endforelse
        </div>

        {{-- Tampilan tabel untuk desktop --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-nutri-cream text-nutri-green text-[10px] font-extrabold uppercase border-b border-stone-200">
                        <th class="p-3">Tanggal</th>
                        <th class="p-3">Mahasiswa</th>
                        <th class="p-3">Fisik</th>
                        <th class="p-3">IMT / Status</th>
                        <th class="p-3">Biodata</th>
                        <th class="p-3">Alergi & Penyakit</th>
                        <th class="p-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-xs text-gray-700">
                    @forelse($rekamMahasiswa as $item)
                        @php $nama = $item->user->name ?? 'Mahasiswa #'.$item->user_id; @endphp
                        <tr class="rekam-item hover:bg-gray-50 transition" data-nama="{{ strtolower($nama) }}">
                            <td class="p-3 font-medium whitespace-nowrap">{{ \Carbon\Carbon::parse($item->tanggal_input)->format('d M Y') }}</td>
                            <td class="p-3 font-semibold text-nutri-green">{{ $nama }}</td>
                            <td class="p-3 whitespace-nowrap">{{ $item->tinggi_badan }} cm / {{ $item->berat_badan }} kg</td>
                            <td class="p-3 whitespace-nowrap">
                                <span class="font-bold">{{ $item->imt }}</span>
                                <span class="ml-1 px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $badgeStatus($item->status_gizi) }}">
                                    {{ $item->status_gizi }}
                                </span>
                            </td>
                            <td class="p-3">
                                <p>{{ $item->umur ? $item->umur.' th' : '-' }} • {{ $item->jenis_kelamin ?? '-' }}</p>
                                <p class="text-[11px] text-stone-500">Aktivitas {{ \App\Support\Rekomendasi::tingkatAktivitas($item->aktivitas_harian) }}</p>
                            </td>
                            <td class="p-3">
                                <p><span class="font-semibold">Alergi:</span> {{ $item->alergi ?: '-' }}</p>
                                <p><span class="font-semibold">Penyakit:</span> {{ $item->riwayat_penyakit ?: '-' }}</p>
                            </td>
                            <td class="p-3 text-right">
                                @if(in_array((int) $item->user_id, $mahasiswaKonsultasi, true))
                                    <a href="{{ route('gizi.progres', $item->user_id) }}" class="btn inline-block whitespace-nowrap">Progres</a>
                                @else
                                    <span class="text-[10px] text-stone-400">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-6 text-center text-gray-400">Belum ada data mahasiswa yang masuk.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <p id="rekamKosong" class="hidden p-4 text-center text-stone-400">Tidak ada mahasiswa dengan nama tersebut.</p>
    </section>
</div>

<script>
    (function () {
        const input = document.getElementById('cariMahasiswa');
        const kosong = document.getElementById('rekamKosong');
        const items = document.querySelectorAll('.rekam-item');
        if (!input || !items.length) return;

        input.addEventListener('input', function () {
            const kata = this.value.trim().toLowerCase();
            let tampil = 0;
            items.forEach(function (el) {
                const cocok = el.dataset.nama.includes(kata);
                el.classList.toggle('hidden', !cocok);
                if (cocok) tampil++;
            });
            kosong.classList.toggle('hidden', tampil > 0);
        });
    })();
</script>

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
