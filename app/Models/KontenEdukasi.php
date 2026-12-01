<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KontenEdukasi extends Model
{
    protected $fillable = ['ahli_gizi_id', 'judul', 'isi', 'jenis', 'status', 'tanggal_publikasi'];

    public function scopeTerbit($query)
    {
        return $query->where('status', 'Terbit')->whereDate('tanggal_publikasi', '<=', now('Asia/Jakarta')->toDateString());
    }
}
