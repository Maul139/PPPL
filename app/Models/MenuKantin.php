<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class MenuKantin extends Model
{
    use HasFactory;

    protected $table = 'menu_kantins';

    protected $fillable = [
        'user_id',
        'nama_menu',
        'kategori',
        'kalori',
        'harga',
        'deskripsi',
        'nama_kantin',
        'lokasi_kantin',
        'nilai_gizi',
        'status_verifikasi',
        'tanggal_verifikasi',
        'ulasan_gizi',
        'foto',
    ];

    // Akun kantin pemilik menu
    public function pemilik()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function milik(?User $user): bool
    {
        return $user !== null && $this->user_id !== null && (int) $this->user_id === (int) $user->id;
    }

    protected static function booted(): void
    {
        // File ikut terhapus, dari halaman Kantin maupun Admin
        static::deleted(fn (self $menu) => $menu->foto && Storage::disk('public')->delete($menu->foto));
    }
}
