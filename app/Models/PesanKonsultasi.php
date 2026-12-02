<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PesanKonsultasi extends Model
{
    protected $fillable = ['sesi_id', 'pengirim_id', 'isi'];

    public function pengirim()
    {
        return $this->belongsTo(User::class, 'pengirim_id');
    }
}
