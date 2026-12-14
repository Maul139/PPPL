<?php

namespace App\Support;

use App\Models\DataKesehatan;
use Illuminate\Support\Collection;

class Rekomendasi
{
    private const AKTIVITAS = ['ringan' => 1.375, 'sedang' => 1.55, 'berat' => 1.725];

    // Mifflin-St Jeor x faktor aktivitas. null jika umur atau jenis kelamin belum diisi
    public static function kebutuhanKalori(DataKesehatan $data): ?int
    {
        // Form sekarang menyimpan jenis_kelamin ('Laki-laki'/'Perempuan'); gender adalah kolom lama
        $kelamin = strtolower((string) ($data->jenis_kelamin ?: $data->gender));
        if (! $data->umur || $kelamin === '') {
            return null;
        }

        $bmr = 10 * $data->berat_badan + 6.25 * $data->tinggi_badan - 5 * $data->umur
            + (in_array($kelamin, ['laki-laki', 'laki_laki'], true) ? 5 : -161);

        return (int) round($bmr * (self::AKTIVITAS[$data->aktivitas_harian] ?? self::AKTIVITAS['sedang']));
    }

    // Batas IMT Indonesia (Permenkes 41/2014)
    public static function statusGizi(float $imt): string
    {
        return match (true) {
            $imt < 18.5 => 'Kurus',
            $imt <= 25.0 => 'Normal',
            $imt <= 27.0 => 'Gemuk',
            default => 'Obesitas',
        };
    }

    // Target harian: IMT menentukan tujuan (naik, tetap, atau turun)
    public static function targetKalori(?DataKesehatan $data): int
    {
        if (! $data) {
            return 2000;
        }

        $selisih = match (self::statusGizi((float) $data->imt)) {
            'Kurus' => 400,
            'Normal' => 0,
            default => -500,
        };

        return max((self::kebutuhanKalori($data) ?? 2000) + $selisih, 1200);
    }

    // Asupan hari ini per waktu makan; tiap isian memakai catatan terbaru yang mengisinya
    public static function asupanHariIni(int $userId): array
    {
        $catatan = DataKesehatan::where('user_id', $userId)
            ->whereDate('tanggal_input', now('Asia/Jakarta')->toDateString())
            ->orderByDesc('id')->get();

        $makan = [];
        foreach (['sarapan', 'siang', 'malam'] as $waktu) {
            $makan[$waktu] = (int) $catatan->pluck($waktu.'_kkal')->filter()->first();
        }
        $total = array_sum($makan) ?: (int) $catatan->pluck('kalori_harian')->filter()->first();

        return $makan + ['total' => $total];
    }

    // Saran konsultasi bila setelah 30 hari berat tidak bergerak ke arah tujuan
    public static function peringatanBulanan(DataKesehatan $terbaru): ?string
    {
        $lama = DataKesehatan::where('user_id', $terbaru->user_id)
            ->whereDate('tanggal_input', '<=', now('Asia/Jakarta')->subDays(30)->toDateString())
            ->orderByDesc('tanggal_input')->orderByDesc('id')->first();
        if (! $lama) {
            return null;
        }

        return match (true) {
            self::statusGizi((float) $terbaru->imt) === 'Kurus' && $terbaru->berat_badan <= $lama->berat_badan => 'Berat badanmu belum naik dalam 30 hari.',
            in_array(self::statusGizi((float) $terbaru->imt), ['Gemuk', 'Obesitas'], true) && $terbaru->berat_badan >= $lama->berat_badan => 'Berat badanmu belum turun dalam 30 hari.',
            default => null,
        };
    }

    // Kata bahan untuk tiap alergi: "Seafood" juga harus menyingkirkan menu "Udang Bakar"
    private const BAHAN = [
        'seafood' => ['udang', 'cumi', 'ikan', 'kepiting', 'kerang', 'tuna', 'salmon', 'lele', 'tongkol', 'bandeng'],
        'susu' => ['susu', 'keju', 'yogurt', 'yoghurt', 'mentega', 'butter', 'krim', 'cream', 'milk'],
        'kacang' => ['kacang', 'almond', 'mete', 'pecel', 'gado', 'ketoprak'],
        'gluten' => ['gandum', 'terigu', 'roti', 'mie', 'pasta', 'spaghetti', 'biskuit', 'kue'],
        'telur' => ['telur', 'mayones', 'mayonnaise', 'omelet'],
    ];

    public static function mengandung(string $teks, iterable $alergi): bool
    {
        $teks = strtolower($teks);

        foreach ($alergi as $a) {
            if (str_contains($teks, $a)) {
                return true;
            }
            foreach (self::BAHAN as $jenis => $bahan) {
                // Batas kata, supaya "ikan" tidak cocok dengan "disajikan"
                if (str_contains($a, $jenis) && preg_match('/\b('.implode('|', $bahan).')\b/', $teks)) {
                    return true;
                }
            }
        }

        return false;
    }

    public static function alergi(?string $teks): array
    {
        return array_values(array_diff(array_filter(array_map('trim', explode(',', strtolower($teks ?? '')))), ['-', 'tidak ada']));
    }

    // Hanya menu yang sesuai kebutuhan: aman dari alergi, muat anggaran, dan kalorinya tidak melebihi sisa hari ini.
    // Yang disukai di atas; lalu kalori besar dulu, kecuali yang perlu menurunkan berat (kecil dulu).
    public static function menuSesuai(Collection $menus, int $sisaKalori, ?float $anggaran, array $alergi, ?string $preferensi, bool $turunkanBerat): Collection
    {
        $suka = self::alergi($preferensi);
        $teks = fn ($m) => strtolower($m->nama_menu.' '.$m->deskripsi.' '.$m->nilai_gizi);

        return $menus
            ->filter(fn ($m) => $m->kalori <= $sisaKalori
                && (! $anggaran || $m->harga <= $anggaran)
                && ! self::mengandung($teks($m), $alergi))
            ->sortBy(fn ($m) => [
                collect($suka)->contains(fn ($k) => str_contains($teks($m), $k)) ? 0 : 1,
                $turunkanBerat ? $m->kalori : -$m->kalori,
            ])
            ->values();
    }
}
