<?php

namespace Tests\Feature;

use App\Models\DataKesehatan;
use App\Models\JadwalKonsultasi;
use App\Models\MenuKantin;
use App\Models\SesiKonsultasi;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_is_idempotent_and_feeds_every_role(): void
    {
        Storage::fake('public');
        $this->seed(DemoSeeder::class);
        $hitung = fn () => [User::count(), DataKesehatan::count(), MenuKantin::count(), SesiKonsultasi::count()];
        $pertama = $hitung();
        $this->seed(DemoSeeder::class);

        $this->assertSame($pertama, $hitung());
        // Semua menu demo berfoto, dan filenya benar-benar tersimpan
        $this->assertSame(0, MenuKantin::whereNull('foto')->count());
        foreach (MenuKantin::pluck('foto') as $foto) {
            Storage::disk('public')->assertExists($foto);
        }
        $this->assertSame(16, User::count());
        $this->assertSame(15, MenuKantin::count());

        // Semua akun gizi dan kantin bisa login dan dashboard-nya terbuka
        foreach (['gizi2' => 'ahli_gizi', 'gizi3' => 'ahli_gizi', 'kantin2' => 'kantin', 'kantin3' => 'kantin'] as $nama => $role) {
            $user = User::where('email', "{$nama}@gmail.com")->firstOrFail();
            $this->assertSame($role, $user->role);
            $this->actingAs($user)->get($role === 'kantin' ? route('kantin.dashboard') : route('gizi.dashboard'))->assertOk();
        }
        $this->assertSame(3, User::where('role', 'ahli_gizi')->count());
        $this->assertSame(3, User::where('role', 'kantin')->count());
        $this->actingAs(User::where('email', 'gizi2@gmail.com')->first())->get(route('konsultasi.index'))->assertOk()->assertSee('Masuk Ruang Chat');
        $this->actingAs(User::where('email', 'kantin3@gmail.com')->first())->get(route('kantin.dashboard'))->assertSee('Soto Ayam Bening');
        $this->get(route('kantin.dashboard', ['status' => 'Ditolak']))->assertSee('Kalori terlalu tinggi');
        auth()->logout();

        // gizi@gmail.com tidak punya jadwal; mahasiswa utama berkonsultasi dengan Rina dan Budi
        $mhs = User::where('email', 'mahasiswa@gmail.com')->first();
        $this->assertSame(0, JadwalKonsultasi::where('ahli_gizi_id', User::where('email', 'gizi@gmail.com')->value('id'))->count());
        $this->assertSame(2, SesiKonsultasi::where('mahasiswa_id', $mhs->id)->with('slot')->get()->pluck('slot.ahli_gizi_id')->unique()->count());
        $halaman = $this->actingAs($mhs)->get(route('konsultasi.index'));
        $halaman->assertSee('Rina Kusuma')->assertSee('Budi Santoso')->assertDontSee('Ahli Gizi Test');
        auth()->logout();

        // Akun mengikuti pola mahasiswa2@gmail.com dst
        $this->post('/login', ['email' => 'mahasiswa2@gmail.com', 'password' => 'password123', 'role' => 'mahasiswa'])
            ->assertRedirect(route('kesehatan.index'));
        $this->post('/logout');

        $this->actingAs(User::where('email', 'gizi@gmail.com')->first())->get(route('gizi.dashboard'))->assertOk()
            ->assertSee('9 mahasiswa')->assertSee('chartStatusGizi')
            ->assertSee('% mahasiswa berstatus gizi Kurus')->assertSee('% mahasiswa berstatus gizi Obesitas');

        $mahasiswa = User::where('email', 'mahasiswa@gmail.com')->first();
        $this->actingAs($mahasiswa)->get(route('kesehatan.kantin'))->assertOk()
            ->assertSee('Nasi Ayam Bakar Dada')->assertDontSee('Mie Goreng Spesial')->assertDontSee('Gorengan Campur')
            ->assertSee('Mengandung bahan alergi kamu (Udang)');
        $this->get(route('notifikasi.index'))->assertOk()->assertSee('Konsultasi pada');
        $this->get(route('edukasi.index'))->assertOk()->assertSee('5 Tips Sarapan Sehat')->assertDontSee('Jajan Sehat di Kantin Kampus');
        $this->get(route('konsultasi.index'))->assertOk()->assertSee('Masuk Ruang Chat');
    }
}
