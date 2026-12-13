<?php

namespace Tests\Feature;

use App\Models\JadwalKonsultasi;
use App\Models\PesanKonsultasi;
use App\Models\SesiKonsultasi;
use App\Models\User;
use Database\Seeders\HapusJadwalAhliGiziTestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HapusJadwalAhliGiziTestSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_removes_only_the_test_nutritionists_schedule(): void
    {
        $uji = User::factory()->create(['role' => 'ahli_gizi', 'email' => 'gizi@gmail.com']);
        $lain = User::factory()->create(['role' => 'ahli_gizi']);
        $mhs = User::factory()->create(['role' => 'mahasiswa']);
        $buat = fn (User $g, string $mulai) => JadwalKonsultasi::create([
            'ahli_gizi_id' => $g->id, 'tanggal' => now()->addDay()->toDateString(), 'jam_mulai' => $mulai, 'jam_selesai' => '23:00:00', 'availability' => 'Dipesan',
        ]);
        $milikUji = $buat($uji, '09:00:00');
        $milikLain = $buat($lain, '10:00:00');
        foreach ([$milikUji, $milikLain] as $jadwal) {
            $sesi = SesiKonsultasi::create(['jadwal_id' => $jadwal->id, 'mahasiswa_id' => $mhs->id, 'tanggal' => $jadwal->tanggal, 'jadwal' => $jadwal->jam_mulai, 'status' => 'Terjadwal']);
            PesanKonsultasi::create(['sesi_id' => $sesi->id, 'pengirim_id' => $mhs->id, 'isi' => 'Halo']);
        }

        $this->seed(HapusJadwalAhliGiziTestSeeder::class);
        $this->seed(HapusJadwalAhliGiziTestSeeder::class); // aman diulang

        $this->assertSame(0, JadwalKonsultasi::where('ahli_gizi_id', $uji->id)->count());
        $this->assertSame(1, JadwalKonsultasi::where('ahli_gizi_id', $lain->id)->count());
        $this->assertSame(1, SesiKonsultasi::count());
        $this->assertSame(1, PesanKonsultasi::count());
        $this->assertModelExists($uji);

        $this->actingAs($mhs)->get(route('konsultasi.index'))->assertOk()->assertDontSee($uji->name);
    }

    public function test_does_nothing_when_account_is_missing(): void
    {
        $this->seed(HapusJadwalAhliGiziTestSeeder::class);

        $this->assertSame(0, JadwalKonsultasi::count());
    }
}
