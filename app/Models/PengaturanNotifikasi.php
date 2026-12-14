<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengaturanNotifikasi extends Model
{
    public const FREKUENSI = [
        'setiap_hari' => 'Setiap hari',
        'hari_kerja' => 'Hari kerja (Senin–Jumat)',
        'sekali' => 'Sekali',
    ];

    protected $fillable = ['user_id', 'jenis_pengingat', 'waktu', 'metode', 'status', 'frekuensi'];

    public function labelFrekuensi(): string
    {
        return self::FREKUENSI[$this->frekuensi ?? 'setiap_hari'] ?? self::FREKUENSI['setiap_hari'];
    }

    // Halaman yang dibuka dari pengingat, ditebak dari nama pengingat
    public function urlTujuan(): string
    {
        $nama = strtolower($this->jenis_pengingat ?? '');

        return match (true) {
            str_contains($nama, 'konsultasi') => route('konsultasi.index', [], false),
            str_contains($nama, 'kesehatan') || str_contains($nama, 'berat') || str_contains($nama, 'kalori') => route('kesehatan.create', [], false),
            default => route('kesehatan.rekomendasi', [], false),
        };
    }
}
