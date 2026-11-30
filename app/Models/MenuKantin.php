<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MenuKantin extends Model
{
    use HasFactory;

    protected $table = 'menu_kantins';

    protected $fillable = [
        'nama_menu',
        'nama_kantin',
        'lokasi_kantin',
        'kategori',
        'nilai_gizi',
        'kalori',
        'harga',
        'deskripsi',
        'status_verifikasi',
        'tanggal_verifikasi',
        'ulasan_gizi',
    ];
}
