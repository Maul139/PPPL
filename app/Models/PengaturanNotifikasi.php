<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengaturanNotifikasi extends Model
{
    protected $fillable = ['user_id', 'jenis_pengingat', 'waktu', 'metode', 'status'];
}
