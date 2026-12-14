<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LaporanBantuan extends Model
{
    protected $fillable = ['user_id', 'fitur', 'status'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function pesan()
    {
        return $this->hasMany(PesanBantuan::class, 'laporan_id')->orderBy('id');
    }
}
