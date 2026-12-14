<?php

namespace App\Http\Controllers;

use App\Models\DataKesehatan;
use App\Support\Rekomendasi;

// FR9 Dashboard Ahli Gizi. Control object di sequence diagram FR9: "Ambil Data Agregat", "Analisis Tren",
// "Tampilkan Grafik". Menyusun ringkasan status gizi, insight, sebaran aktivitas, dan tren IMT mahasiswa.
class DashboardGiziController extends Controller
{
    public function index()
    {
        $riwayatMahasiswa = DataKesehatan::with('user')->orderByDesc('tanggal_input')->orderByDesc('id')->get();

        // Hanya catatan berisi pengukuran (IMT valid) yang ikut dianalisis
        $terukur = $riwayatMahasiswa->filter(fn ($d) => $d->imt > 0);

        // Ringkasan kolektif memakai pengukuran terbaru tiap mahasiswa
        $terbaru = $terukur->unique('user_id');
        $statusGizi = $terbaru->countBy(fn ($d) => $d->status_gizi);
        $insight = $terbaru->isEmpty() ? null : [
            'jumlah' => $terbaru->count(),
            'rataImt' => round($terbaru->avg->imt, 1),
            'beralergi' => (int) round($terbaru->filter(fn ($d) => filled($d->alergi))->count() / $terbaru->count() * 100),
        ];

        // Kalimat insight untuk mendukung keputusan edukasi atau konsultasi (FR-29)
        $kalimat = $insight ? $statusGizi->except('Normal')->map(fn ($n, $status) => round($n / $insight['jumlah'] * 100).'% mahasiswa berstatus gizi '.$status)->values()->all() : [];
        if ($insight && $insight['beralergi'] > 0) {
            $kalimat[] = $insight['beralergi'].'% mahasiswa memiliki alergi makanan';
        }

        // Sebaran tingkat aktivitas dari catatan terbaru tiap mahasiswa; kosong dihitung 'sedang' seperti rumus kalori
        $aktivitas = collect(Rekomendasi::FAKTOR_AKTIVITAS)->map(fn () => 0)
            ->merge($riwayatMahasiswa->unique('user_id')->countBy(fn ($d) => Rekomendasi::tingkatAktivitas($d->aktivitas_harian)));
        $totalAktivitas = $aktivitas->sum();
        if ($totalAktivitas > 0 && $aktivitas['ringan'] > 0) {
            $kalimat[] = round($aktivitas['ringan'] / $totalAktivitas * 100).'% mahasiswa beraktivitas ringan';
        }

        // Rata-rata IMT seluruh mahasiswa per bulan (FR-28)
        $tren = $terukur->groupBy(fn ($d) => \Carbon\Carbon::parse($d->tanggal_input)->format('Y-m'))
            ->map(fn ($g) => round($g->avg->imt, 1))->sortKeys();

        return view('Gizi.dashboard', compact('riwayatMahasiswa', 'statusGizi', 'insight', 'kalimat', 'tren', 'aktivitas', 'totalAktivitas'));
    }
}
