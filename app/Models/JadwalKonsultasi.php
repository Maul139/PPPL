<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JadwalKonsultasi extends Model
{
    protected $fillable = ['ahli_gizi_id', 'tanggal', 'jam_mulai', 'jam_selesai', 'availability', 'tautan'];

    public function ahliGizi()
    {
        return $this->belongsTo(User::class, 'ahli_gizi_id');
    }
}
