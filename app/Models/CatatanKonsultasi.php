<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CatatanKonsultasi extends Model
{
    protected $fillable = ['konsultasi_id', 'isi_catatan', 'tanggal', 'rekomendasi'];
}
