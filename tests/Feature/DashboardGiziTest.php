<?php

namespace Tests\Feature;

use App\Models\DataKesehatan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardGiziTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_collective_charts_and_insight(): void
    {
        $gizi = User::factory()->create(['role' => 'ahli_gizi']);
        foreach ([[170, 50, 'Udang'], [170, 60, null], [170, 85, null], [170, 62, null]] as [$tb, $bb, $alergi]) {
            DataKesehatan::create([
                'user_id' => User::factory()->create(['role' => 'mahasiswa'])->id,
                'tinggi_badan' => $tb, 'berat_badan' => $bb, 'alergi' => $alergi,
                'tanggal_input' => now()->toDateString(),
            ]);
        }

        $this->actingAs($gizi)->get(route('gizi.dashboard'))->assertOk()
            ->assertSee('4 mahasiswa')->assertSee('chartStatusGizi')->assertSee('chartTrenImt')
            ->assertSee('25% mahasiswa berstatus gizi Kurus')->assertSee('25% mahasiswa memiliki alergi')
            ->assertDontSee('Beri Rekomendasi');
    }

    public function test_dashboard_without_data_shows_message(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'ahli_gizi']))->get(route('gizi.dashboard'))
            ->assertOk()->assertSee('Data belum cukup untuk dianalisis.');
    }
}
