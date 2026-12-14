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
        'sarapan_kkal',
        'siang_kkal',
        'malam_kkal',
        'karbo_gram',
        'protein_gram',
        'lemak_gram',
        'catatan',
    ];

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

    // Kategori tidak disimpan; selalu dihitung dari IMT
    public function getKategoriImtAttribute(): ?string
    {
        return $this->imt > 0 ? $this->status_gizi : null;
    }

    public function getStatusGiziAttribute()
    {
        return \App\Support\Rekomendasi::statusGizi((float) $this->imt);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
