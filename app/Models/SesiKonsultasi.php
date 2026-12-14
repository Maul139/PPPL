<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class SesiKonsultasi extends Model
{
    protected $fillable = ['jadwal_id', 'mahasiswa_id', 'tanggal', 'jadwal', 'media', 'status'];

    // Ruang sesi dibuka sebelum jam mulai dan ditutup beberapa menit setelah jam selesai
    public const BUKA_SEBELUM_MENIT = 10;
    public const TUTUP_SESUDAH_MENIT = 15;

    public function waktuMulai(): Carbon
    {
        return Carbon::parse(Carbon::parse($this->tanggal)->toDateString().' '.$this->jadwal, 'Asia/Jakarta');
    }

    public function waktuSelesai(): Carbon
    {
        $jam = $this->slot?->jam_selesai;

        return $jam
            ? Carbon::parse(Carbon::parse($this->tanggal)->toDateString().' '.$jam, 'Asia/Jakarta')
            : $this->waktuMulai()->addMinutes(45);
    }

    // 'belum' | 'berlangsung' | 'lewat'
    public function fase(): string
    {
        $kini = now('Asia/Jakarta');

        return match (true) {
            $kini->lt($this->waktuMulai()->subMinutes(self::BUKA_SEBELUM_MENIT)) => 'belum',
            $kini->gt($this->waktuSelesai()->addMinutes(self::TUTUP_SESUDAH_MENIT)) => 'lewat',
            default => 'berlangsung',
        };
    }

    // Tanpa cron: sesi yang waktunya sudah habis ditutup saat daftarnya dibuka.
    // Ada chat = Selesai, tanpa chat sama sekali = Terlewat.
    public static function tutupYangLewat(): void
    {
        static::with('slot')->where('status', 'Terjadwal')
            ->whereDate('tanggal', '<=', now('Asia/Jakarta')->toDateString())->get()
            ->filter(fn (self $s) => $s->fase() === 'lewat')
            ->each(fn (self $s) => $s->update(['status' => $s->pesan()->exists() ? 'Selesai' : 'Terlewat']));
    }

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
