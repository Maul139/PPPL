<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class KontenEdukasi extends Model
{
    protected $fillable = ['ahli_gizi_id', 'judul', 'isi', 'jenis', 'status', 'tanggal_publikasi'];

    // Konten yang tayang sejak mahasiswa mendaftar dan belum pernah ia lihat
    public function scopeBelumDilihat($query, User $user)
    {
        return $query->terbit()
            ->when($user->created_at, fn ($q, $sejak) => $q->whereDate('tanggal_publikasi', '>=', $sejak->copy()->timezone('Asia/Jakarta')->toDateString()))
            ->whereNotIn('id', DB::table('konten_dilihats')->where('user_id', $user->id)->select('konten_id'));
    }

    public function scopeTerbit($query)
    {
        return $query->where('status', 'Terbit')->whereDate('tanggal_publikasi', '<=', now('Asia/Jakarta')->toDateString());
    }
}
