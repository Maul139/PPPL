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

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
