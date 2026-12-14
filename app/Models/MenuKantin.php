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

    protected static function booted(): void
    {
        // File ikut terhapus, dari halaman Kantin maupun Admin
        static::deleted(fn (self $menu) => $menu->foto && Storage::disk('public')->delete($menu->foto));
    }

    // Menu tanpa pemilik dicocokkan dari nama kantinnya ("Pengelola Kantin X" -> "... X").
    // Sisanya masuk akun umum "Pengelola Kantin ITS".
    public static function pasangPemilik(): void
    {
        $akun = User::where('role', 'kantin')->orderBy('id')->get();
        $umum = $akun->firstWhere('name', 'Pengelola Kantin ITS');

        foreach ($akun as $u) {
            $nama = trim(str_replace(['Pengelola', 'Kantin'], '', $u->name));
            if ($u->isNot($umum) && $nama !== '') {
                static::whereNull('user_id')->where('nama_kantin', 'like', "%{$nama}%")->update(['user_id' => $u->id]);
            }
        }
        if ($umum) {
            static::whereNull('user_id')->update(['user_id' => $umum->id]);
        }
    }
}
