<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SesiKonsultasi extends Model
{
    protected $fillable = ['jadwal_id', 'mahasiswa_id', 'tanggal', 'jadwal', 'media', 'status'];

    // Nama relasi bukan 'jadwal' karena kolom jam sudah memakai nama itu
    public function slot()
    {
        return $this->belongsTo(JadwalKonsultasi::class, 'jadwal_id');
    }

    public function mahasiswa()
    {
        return $this->belongsTo(User::class, 'mahasiswa_id');
    }

    public function catatan()
    {
        return $this->hasMany(CatatanKonsultasi::class, 'konsultasi_id');
    }

    public function pesan()
    {
        return $this->hasMany(PesanKonsultasi::class, 'sesi_id');
    }
}
