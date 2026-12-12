<?php

namespace App\Support;

use App\Models\DataKesehatan;
use Illuminate\Support\Collection;

class Rekomendasi
{
    // Mifflin-St Jeor. null jika umur atau jenis kelamin belum diisi
    public static function kebutuhanKalori(DataKesehatan $data): ?int
    {
        // Form sekarang menyimpan jenis_kelamin ('Laki-laki'/'Perempuan'); gender adalah kolom lama
        $kelamin = strtolower((string) ($data->jenis_kelamin ?: $data->gender));
        if (! $data->umur || $kelamin === '') {
            return null;
        }

        $bmr = 10 * $data->berat_badan + 6.25 * $data->tinggi_badan - 5 * $data->umur
            + (in_array($kelamin, ['laki-laki', 'laki_laki'], true) ? 5 : -161);

        // shortcut: faktor aktivitas tetap (ringan), ganti jika gaya hidup dibuat berupa pilihan
        return (int) round($bmr * 1.375);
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
