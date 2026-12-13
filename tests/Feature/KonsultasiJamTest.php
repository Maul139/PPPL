<?php

namespace Tests\Feature;

use App\Models\JadwalKonsultasi;
use App\Models\SesiKonsultasi;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KonsultasiJamTest extends TestCase
{
    use RefreshDatabase;

    private function pada(string $jam): void
    {
        $this->travelTo(Carbon::parse("2026-12-20 $jam", 'Asia/Jakarta'));
    }

    public function test_session_is_only_usable_during_its_time_window(): void
    {
        $this->pada('08:00');
        $gizi = User::factory()->create(['role' => 'ahli_gizi']);
        $mhs = User::factory()->create(['role' => 'mahasiswa']);
        $jadwal = JadwalKonsultasi::create([
            'ahli_gizi_id' => $gizi->id, 'tanggal' => '2026-12-20', 'jam_mulai' => '10:00:00', 'jam_selesai' => '10:45:00',
            'availability' => 'Tersedia', 'tautan' => 'https://meet.example/abc',
        ]);
        $this->actingAs($mhs)->post(route('konsultasi.booking', $jadwal->id))->assertSessionHasNoErrors();
        $sesi = SesiKonsultasi::sole();
        $kirim = fn () => $this->actingAs($mhs)->post(route('konsultasi.pesan', $sesi->id), ['isi' => 'Halo']);
        $catat = fn () => $this->actingAs($gizi)->post(route('konsultasi.catatan', $sesi->id), ['isi_catatan' => 'Baik', 'rekomendasi' => 'Sayur']);

        // Jauh sebelum sesi: ruang bisa dilihat, tapi chat, video call, dan catatan terkunci
        $this->actingAs($mhs)->get(route('konsultasi.show', $sesi->id))->assertOk()
            ->assertSee('Belum dimulai')->assertSee('dibuka pukul')->assertSee('09:50 WIB')->assertDontSee('meet.example');
        $kirim()->assertSessionHasErrors('isi');
        $catat()->assertSessionHasErrors('isi_catatan');
        $this->assertSame('Terjadwal', $sesi->fresh()->status);
        $this->assertSame(0, $sesi->pesan()->count());

        // 10 menit sebelum jam mulai ruang terbuka
        $this->pada('09:49');
        $kirim()->assertSessionHasErrors('isi');
        $this->pada('09:50');
        $this->actingAs($mhs)->get(route('konsultasi.show', $sesi->id))->assertSee('Sedang berlangsung')->assertSee('meet.example');
        $kirim()->assertSessionHasNoErrors();

        // Lewat jam selesai + 15 menit chat tertutup, catatan tetap bisa diisi
        $this->pada('11:00');
        $kirim()->assertSessionHasNoErrors();
        $this->pada('11:01');
        $kirim()->assertSessionHasErrors('isi');
        $this->actingAs($mhs)->get(route('konsultasi.show', $sesi->id))->assertSee('Waktu sesi berakhir')->assertDontSee('meet.example');
        $this->assertSame(2, $sesi->pesan()->count());
        $catat()->assertSessionHasNoErrors();
        $this->assertSame('Selesai', $sesi->fresh()->status);
    }

    public function test_slot_whose_start_time_has_passed_cannot_be_booked(): void
    {
        $this->pada('12:00');
        $gizi = User::factory()->create(['role' => 'ahli_gizi']);
        $mhs = User::factory()->create(['role' => 'mahasiswa']);
        $buat = fn (string $mulai) => JadwalKonsultasi::create([
            'ahli_gizi_id' => $gizi->id, 'tanggal' => '2026-12-20', 'jam_mulai' => $mulai, 'jam_selesai' => '23:00:00', 'availability' => 'Tersedia',
        ]);
        [$lewat, $nanti] = [$buat('09:00:00'), $buat('15:00:00')];

        $this->actingAs($mhs)->post(route('konsultasi.booking', $lewat->id))->assertSessionHasErrors('jadwal');
        $this->post(route('konsultasi.booking', $nanti->id))->assertSessionHasNoErrors();
        $this->assertSame(1, SesiKonsultasi::count());
    }
}
