<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notifikasi extends Model
{
    // Semua pengaturan pengingat mahasiswa (namanya diketik bebas, jadi tidak dipecah per preset)
    public const PENGINGAT = 'pengingat';
    public const PENGINGAT_KONSULTASI = 'pengingat_konsultasi';
    public const PENGINGAT_DATA = 'pengingat_data';
    public const KONSULTASI_DIJADWALKAN = 'konsultasi_dijadwalkan';
    public const KONSULTASI_DIBATALKAN = 'konsultasi_dibatalkan';
    public const CATATAN_KONSULTASI = 'catatan_konsultasi';

    protected $fillable = ['user_id', 'jenis', 'judul', 'pesan', 'url', 'kunci', 'dibaca_pada'];

    protected $casts = ['dibaca_pada' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeBelumDibaca($query)
    {
        return $query->whereNull('dibaca_pada');
    }

    // Notifikasi dari aksi (booking, batal, catatan) selalu dibuat baru
    public static function kirim(int $userId, string $jenis, string $judul, string $pesan, ?string $url = null): self
    {
        return static::create(compact('jenis', 'judul', 'pesan', 'url') + ['user_id' => $userId]);
    }

    // Pengingat otomatis: kunci yang sama untuk user yang sama diabaikan, jadi tidak dobel
    public static function kirimSekali(int $userId, string $kunci, string $jenis, string $judul, string $pesan, ?string $url = null): void
    {
        $kini = now();
        static::query()->insertOrIgnore(compact('kunci', 'jenis', 'judul', 'pesan', 'url') + [
            'user_id' => $userId, 'created_at' => $kini, 'updated_at' => $kini,
        ]);
    }

    public function tandaiDibaca(): void
    {
        if (! $this->dibaca_pada) {
            $this->update(['dibaca_pada' => now()]);
        }
    }
}
