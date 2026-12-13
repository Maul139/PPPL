<?php

namespace App\Support;

use App\Models\DataKesehatan;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class Rekomendasi
{
    public const FAKTOR_AKTIVITAS = [
        'ringan' => 1.375,
        'sedang' => 1.55,
        'berat'  => 1.725,
    ];

    // Nilai kosong atau tidak dikenal dianggap 'sedang', sama dengan default form input
    public static function tingkatAktivitas(?string $aktivitas): string
    {
        $tingkat = strtolower(trim((string) $aktivitas));

        return array_key_exists($tingkat, self::FAKTOR_AKTIVITAS) ? $tingkat : 'sedang';
    }

    public static function faktorAktivitas(?string $aktivitas): float
    {
        return self::FAKTOR_AKTIVITAS[self::tingkatAktivitas($aktivitas)];
    }

    // Mifflin-St Jeor x faktor aktivitas mahasiswa. Dipakai halaman riwayat dan rekomendasi menu
    // supaya target kalori yang tampil sama dengan dasar rekomendasi.
    public static function kebutuhanKalori(?DataKesehatan $data): int
    {
        $berat  = (float) ($data->berat_badan ?? 60);
        $tinggi = (float) ($data->tinggi_badan ?? 165);
        $umur   = $data?->tanggal_lahir
            ? Carbon::parse($data->tanggal_lahir)->age
            : (int) ($data->umur ?? 20);

        // jenis_kelamin adalah accessor dari kolom gender ('laki_laki'/'perempuan')
        $offsetGender = $data?->jenis_kelamin === 'Perempuan' ? -161 : 5;
        $bmr = 10 * $berat + 6.25 * $tinggi - 5 * $umur + $offsetGender;

        return max((int) round($bmr * self::faktorAktivitas($data?->aktivitas_harian)), 1200);
    }

    public static function alergi(?string $teks): array
    {
        return array_values(array_filter(array_map('trim', explode(',', strtolower($teks ?? '')))));
    }

    // Tiga menu: aman dari alergi, total harga dalam anggaran harian, kalori mendekati sepertiga kebutuhan
    public static function menuHarian(Collection $menus, int $kalori, ?float $anggaran, array $alergi, ?string $preferensi): Collection
    {
        $suka = self::alergi($preferensi);
        $teks = fn ($m) => strtolower($m->nama_menu.' '.$m->deskripsi.' '.$m->nilai_gizi);
        $cocok = fn ($m, array $kata) => collect($kata)->contains(fn ($k) => str_contains($teks($m), $k));

        $urut = $menus->reject(fn ($m) => $cocok($m, $alergi))
            ->sortBy(fn ($m) => abs($m->kalori - $kalori / 3) - ($cocok($m, $suka) ? 100 : 0));

        $sisa = $anggaran ?: INF;
        $pilih = collect();

        // shortcut: pemilihan greedy, bukan kombinasi optimal
        foreach ($urut as $menu) {
            if ($pilih->count() < 3 && $menu->harga <= $sisa) {
                $pilih->push($menu);
                $sisa -= $menu->harga;
            }
        }

        return $pilih;
    }
}
