<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PesanBantuan extends Model
{
    protected $fillable = ['laporan_id', 'pengirim_id', 'isi'];

    public function pengirim()
    {
        return $this->belongsTo(User::class, 'pengirim_id');
    }
}
