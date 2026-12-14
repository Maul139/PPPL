<?php

namespace Tests\Feature;

use App\Models\MenuKantin;
use App\Models\User;
use Database\Seeders\FotoMenuSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FotoMenuSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_attaches_demo_photos_without_overwriting_real_uploads(): void
    {
        Storage::fake('public');
        $buat = fn (string $nama, ?string $foto = null) => MenuKantin::create([
            'nama_menu' => $nama, 'kategori' => 'makanan', 'kalori' => 300, 'harga' => 10000, 'status_verifikasi' => 'Terverifikasi', 'foto' => $foto,
        ]);
        $soto = $buat('Soto Ayam Bening');
        $unggahan = $buat('Gado-Gado Telur', 'menu/upload-asli.jpg');
        $asing = $buat('Menu Tanpa Foto Demo');

        $this->seed(FotoMenuSeeder::class);
        $this->seed(FotoMenuSeeder::class); // aman diulang

        $this->assertSame('menu/seed-soto-ayam-bening.jpg', $soto->fresh()->foto);
        Storage::disk('public')->assertExists('menu/seed-soto-ayam-bening.jpg');
        $this->assertSame('menu/upload-asli.jpg', $unggahan->fresh()->foto);
        $this->assertNull($asing->fresh()->foto);

        $kantin = User::factory()->create(['role' => 'kantin']);
        $soto->update(['user_id' => $kantin->id]);
        $this->actingAs($kantin)->get(route('kantin.dashboard'))
            ->assertSee('storage/menu/seed-soto-ayam-bening.jpg');
    }

    public function test_every_demo_menu_has_a_valid_jpeg(): void
    {
        $berkas = glob(database_path('seeders/images/menu/*.jpg'));
        $this->assertCount(32, $berkas);
        foreach ($berkas as $f) {
            $this->assertSame('image/jpeg', mime_content_type($f), $f);
            $this->assertLessThan(500_000, filesize($f));
        }
    }
}
