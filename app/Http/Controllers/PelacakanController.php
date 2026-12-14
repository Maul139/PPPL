<?php

namespace App\Http\Controllers;

use App\Models\DataKesehatan;
use App\Support\Rekomendasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// FR5 Pelacakan Kesehatan. Control object di sequence diagram FR5: "Ambil Data Historis", "Tampilkan Grafik".
// Menampilkan riwayat, grafik, target kalori, dan pengingat mahasiswa.
class PelacakanController extends Controller
{
    public function index(Request $request)
    {
        $userId  = Auth::id();
        $rentang = $request->query('rentang', '7');
        $jenis   = $request->query('jenis', 'semua');

        // Record biodata awal (berat_badan = 0) bukan log fisik: tidak tampil di tabel riwayat maupun grafik
        $semuaRiwayat = DataKesehatan::where('user_id', $userId)
            ->where('berat_badan', '>', 0)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $terbaru = $semuaRiwayat->first();
        $profilBelumLengkap = ! $terbaru || ! $terbaru->tinggi_badan || ! $terbaru->berat_badan;

        // Filter rentang waktu grafik (FR5)
        $queryGrafik = DataKesehatan::where('user_id', $userId)->where('berat_badan', '>', 0);
        if ($rentang === '30') {
            $queryGrafik->where('created_at', '>=', now()->subDays(30));
        }

        $koleksiGrafik = $queryGrafik->orderByDesc('created_at')->get();
        if ($rentang === '7') {
            $koleksiGrafik = $koleksiGrafik->take(7);
        }
        $riwayatGrafik = $koleksiGrafik->reverse()->values();

        // Target kalori harian memakai biodata terbaru (tanggal lahir, gender, aktivitas) + TB/BB fisik terbaru,
        // rumus yang sama dengan dasar rekomendasi menu kantin
        $profil = DataKesehatan::profilGabungan($userId);
        $targetKalori = Rekomendasi::kebutuhanKalori($profil);

        $sarapan = (int) ($terbaru->sarapan_kkal ?? 0);
        $siang   = (int) ($terbaru->siang_kkal ?? 0);
        $malam   = (int) ($terbaru->malam_kkal ?? 0);
        $kaloriTerkonsumsi = (int) ($terbaru->kalori_harian ?? ($sarapan + $siang + $malam));

        $karbo   = (int) ($terbaru->karbo_gram ?? round(($kaloriTerkonsumsi * 0.55) / 4));
        $protein = (int) ($terbaru->protein_gram ?? round(($kaloriTerkonsumsi * 0.15) / 4));
        $lemak   = (int) ($terbaru->lemak_gram ?? round(($kaloriTerkonsumsi * 0.30) / 9));

        $artikelTerbaru = class_exists(\App\Models\EdukasiGizi::class)
            ? \App\Models\EdukasiGizi::latest()->first()
            : null;

        $rekomendasiGizi = class_exists(\App\Models\RekomendasiGizi::class)
            ? \App\Models\RekomendasiGizi::where('mahasiswa_id', $userId)->latest()->get()
            : collect();

        return view('Kesehatan.riwayat', [
            'riwayat'            => $semuaRiwayat,
            'terbaru'            => $terbaru,
            'profilBelumLengkap' => $profilBelumLengkap,
            'riwayatGrafik'      => $riwayatGrafik,
            'rentang'            => $rentang,
            'jenis'              => $jenis,
            'targetKalori'       => $targetKalori,
            'kaloriTerkonsumsi'  => $kaloriTerkonsumsi,
            'sarapan'            => $sarapan,
            'siang'              => $siang,
            'malam'              => $malam,
            'karbo'              => $karbo,
            'protein'            => $protein,
            'lemak'              => $lemak,
            'artikelTerbaru'     => $artikelTerbaru,
            'rekomendasiGizi'    => $rekomendasiGizi,
            'pengingat'          => \App\Support\Pengingat::untuk(Auth::user()),
        ]);
    }
}
