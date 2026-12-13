<?php

namespace Database\Seeders;

use App\Models\MenuKantin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Memasang foto demo ke menu kantin yang sudah ada. Foto ada di database/seeders/images/menu
 * (sumber dan lisensi di CREDITS.md), diberi nama sesuai slug nama menu.
 * Foto yang diunggah sungguhan lewat aplikasi tidak ditimpa. Aman dijalankan berulang:
 *   php artisan db:seed --class=FotoMenuSeeder
 */
class FotoMenuSeeder extends Seeder
{
    public function run(): void
    {
        $terpasang = 0;

        foreach (MenuKantin::all() as $menu) {
            $slug = Str::slug($menu->nama_menu);
            $sumber = database_path("seeders/images/menu/{$slug}.jpg");

            // Menu tanpa foto demo, atau yang fotonya diunggah sungguhan, dilewati
            if (! is_file($sumber) || ($menu->foto && ! str_starts_with($menu->foto, 'menu/seed-'))) {
                continue;
            }

            $tujuan = "menu/seed-{$slug}.jpg";
            Storage::disk('public')->put($tujuan, file_get_contents($sumber));
            $menu->update(['foto' => $tujuan]);
            $terpasang++;
        }

        $this->command?->info("{$terpasang} foto menu terpasang.");
    }
}
