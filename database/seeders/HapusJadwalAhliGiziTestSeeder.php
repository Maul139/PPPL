<?php

namespace Database\Seeders;

use App\Models\JadwalKonsultasi;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Menghapus semua jadwal konsultasi milik akun "Ahli Gizi Test" (gizi@gmail.com) agar tidak tampil saat demo.
 * Sesi, chat, dan catatan konsultasi yang terkait ikut terhapus (foreign key cascade).
 * Akunnya sendiri tidak dihapus. Aman dijalankan berulang:
 *   php artisan db:seed --class=HapusJadwalAhliGiziTestSeeder
 */
class HapusJadwalAhliGiziTestSeeder extends Seeder
{
    public function run(): void
    {
        $id = User::where('email', 'gizi@gmail.com')->value('id');
        $dihapus = $id ? JadwalKonsultasi::where('ahli_gizi_id', $id)->delete() : 0;

        $this->command?->info("{$dihapus} jadwal konsultasi milik gizi@gmail.com dihapus.");
    }
}
