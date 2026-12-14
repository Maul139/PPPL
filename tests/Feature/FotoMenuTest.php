<?php

namespace Tests\Feature;

use App\Models\MenuKantin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FotoMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_canteen_uploads_and_removes_menu_photo(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create(['role' => 'kantin']));
        $data = ['nama_menu' => 'Soto', 'kategori' => 'makanan', 'kalori' => 300, 'harga' => 10000,
            'nama_kantin' => '', 'lokasi_kantin' => '', 'nilai_gizi' => ''];

        $this->post(route('kantin.menu.store'), $data + ['foto' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')])
            ->assertSessionHasErrors('foto');

        // create() dipakai agar tes tidak butuh ekstensi GD
        $this->post(route('kantin.menu.store'), $data + ['foto' => UploadedFile::fake()->create('a.jpg', 10, 'image/jpeg')])
            ->assertSessionHasNoErrors();
        $menu = MenuKantin::sole();
        Storage::disk('public')->assertExists($menu->foto);
        $this->get(route('kantin.dashboard', ['status' => 'Menunggu Verifikasi']))->assertSee('storage/'.$menu->foto);

        $this->delete(route('kantin.menu.destroy', $menu->id));
        Storage::disk('public')->assertMissing($menu->foto);
    }
}
