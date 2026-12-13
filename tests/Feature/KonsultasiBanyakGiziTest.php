<?php

namespace Tests\Feature;

use App\Models\JadwalKonsultasi;
use App\Models\SesiKonsultasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KonsultasiBanyakGiziTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_picks_among_several_nutritionists_without_double_booking(): void
    {
        $mhs = User::factory()->create(['role' => 'mahasiswa']);
        $rina = User::factory()->create(['role' => 'ahli_gizi', 'name' => 'Rina']);
        $budi = User::factory()->create(['role' => 'ahli_gizi', 'name' => 'Budi']);
        $tanggal = now('Asia/Jakarta')->addDay()->toDateString();
        $slot = fn (User $g, string $mulai, string $selesai) => JadwalKonsultasi::create([
            'ahli_gizi_id' => $g->id, 'tanggal' => $tanggal, 'jam_mulai' => $mulai, 'jam_selesai' => $selesai, 'availability' => 'Tersedia',
        ]);
        [$rinaPagi, $budiPagi, $budiSiang] = [$slot($rina, '09:00:00', '09:45:00'), $slot($budi, '09:30:00', '10:15:00'), $slot($budi, '13:00:00', '13:45:00')];

        $this->actingAs($mhs)->get(route('konsultasi.index'))->assertOk()
            ->assertSee('Rina')->assertSee('Budi');

        $this->post(route('konsultasi.booking', $rinaPagi->id))->assertSessionHasNoErrors();
        $this->post(route('konsultasi.booking', $budiPagi->id))->assertSessionHasErrors('jadwal');
        $this->assertSame('Tersedia', $budiPagi->fresh()->availability);

        $this->post(route('konsultasi.booking', $budiSiang->id))->assertSessionHasNoErrors();
        $this->assertSame(2, SesiKonsultasi::where('mahasiswa_id', $mhs->id)->count());

        // Setelah sesi pagi dibatalkan, jam yang tadi bentrok boleh dipesan
        $this->patch(route('konsultasi.batal', SesiKonsultasi::where('jadwal_id', $rinaPagi->id)->value('id')));
        $this->post(route('konsultasi.booking', $budiPagi->id))->assertSessionHasNoErrors();
    }
}
