<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DataKesehatan extends Model
{
    use HasFactory;

    protected $table = 'data_kesehatans';

    protected $fillable = [
        'user_id',
        'tanggal',
        'tanggal_input',
        'ttl',
        'gender',
        'jenis_catatan',
        'gaya_hidup',
        'catatan_gizi',
        'rekomendasi_menu',
        'tempat_lahir',
        'tanggal_lahir',
        'umur',
        'tinggi_badan',
        'berat_badan',
        'imt',
        'kategori_imt',
        'alergi',
        'riwayat_penyakit',
        'aktivitas_harian',
        'preferensi_makanan',
        'anggaran_makan',
        'kalori_harian',
        'energi_harian',
        'sarapan_kkal',
        'siang_kkal',
        'malam_kkal',
        'karbo_gram',
        'protein_gram',
        'lemak_gram',
        'catatan',
    ];

    // Record biodata awal disimpan dengan berat_badan = 0, jadi log fisik yang valid selalu > 0
    public function scopeFisikValid($query)
    {
        return $query->where('berat_badan', '>', 0);
    }

    // Profil gabungan untuk perhitungan kalori/rekomendasi: biodata terbaru (tanggal lahir, gender,
    // aktivitas, alergi, anggaran) ditambah tinggi & berat dari log fisik valid terbaru.
    public static function profilGabungan(int $userId): ?self
    {
        return static::gabungkan(
            static::where('user_id', $userId)->latest()->latest('id')->first(),
            static::where('user_id', $userId)->fisikValid()->latest()->latest('id')->first(),
        );
    }

    public static function gabungkan(?self $biodata, ?self $fisik): ?self
    {
        if (! $biodata) {
            return $fisik;
        }

        $profil = clone $biodata;
        // Tanpa log fisik, TB/BB dikosongkan agar rumus kalori memakai nilai bawaan, bukan 0
        $profil->tinggi_badan = $fisik?->tinggi_badan;
        $profil->berat_badan  = $fisik?->berat_badan;

        return $profil;
    }

    public function isBiodata(): bool
    {
        if ($this->jenis_catatan !== null) {
            return $this->jenis_catatan === 'biodata';
        }

        return $this->ttl !== null || $this->umur !== null || $this->riwayat_penyakit !== null || $this->gender !== null;
    }

    // Form memakai 'Laki-laki'/'Perempuan'; database menyimpan di kolom gender
    public function getJenisKelaminAttribute(): ?string
    {
        return match ($this->gender) {
            'laki_laki' => 'Laki-laki',
            'perempuan' => 'Perempuan',
            default => null,
        };
    }

    public function getImtAttribute()
    {
        if ($this->tinggi_badan > 0) {
            $tinggiMeter = $this->tinggi_badan / 100;
            return round($this->berat_badan / ($tinggiMeter * $tinggiMeter), 1);
        }
        return 0;
    }

    public function getStatusGiziAttribute()
    {
        $imt = $this->imt;
        if ($imt < 18.5) return 'Kurus';
        if ($imt <= 24.9) return 'Normal';
        if ($imt <= 29.9) return 'Gemuk';
        return 'Obesitas';
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
