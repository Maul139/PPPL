<?php

namespace Tests\Feature;

use App\Models\DataKesehatan;
use App\Models\MenuKantin;
use App\Models\RekomendasiMenu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HistoriMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_recommended_menus_are_stored_per_student_and_listed_as_history(): void
    {
        [$a, $b] = [User::factory()->create(['role' => 'mahasiswa']), User::factory()->create(['role' => 'mahasiswa'])];
        foreach ([$a, $b] as $u) {
            DataKesehatan::create(['user_id' => $u->id, 'tinggi_badan' => 165, 'berat_badan' => 55, 'anggaran_makan' => 30000, 'tanggal_input' => now()->toDateString(), 'alergi' => 'Udang']);
        }
        $menu = fn (string $nama, string $status, int $harga = 10000) => MenuKantin::create([
            'nama_menu' => $nama, 'kategori' => 'makanan', 'kalori' => 500, 'harga' => $harga, 'status_verifikasi' => $status, 'nilai_gizi' => 'Protein 20g',
        ]);
        $menu('Ayam Sehat', 'Terverifikasi');
        $menu('Menu Ditolak', 'Ditolak');
        $menu('Udang Bakar', 'Terverifikasi');

        $this->actingAs($a)->get(route('kesehatan.kantin'))->assertOk()->assertSee('Belum ada riwayat');

        $this->get(route('kesehatan.rekomendasi'))->assertOk()->assertSee('Ayam Sehat');
        $this->get(route('kesehatan.rekomendasi')); // dibuka lagi di hari yang sama tidak menggandakan
        $this->assertSame(1, RekomendasiMenu::where('mahasiswa_id', $a->id)->count());

        // Pencarian atau filter waktu bukan rekomendasi bawaan, jadi tidak dicatat
        $this->get(route('kesehatan.rekomendasi', ['q' => 'Ayam']));
        $this->get(route('kesehatan.rekomendasi', ['waktu' => 'siang']));
        $this->assertSame(1, RekomendasiMenu::count());

        $halaman = $this->get(route('kesehatan.kantin'))->assertOk()->assertSee('Histori Menu Sehat yang Pernah Direkomendasikan');
        $this->assertSame(2, substr_count($halaman->getContent(), 'Ayam Sehat')); // katalog + histori
        $halaman->assertDontSee('Menu Ditolak');
        $this->assertSame(1, substr_count($halaman->getContent(), 'Udang Bakar')); // hanya katalog (dengan peringatan alergi), bukan histori

        // Histori milik mahasiswa lain tidak bocor
        $this->actingAs($b)->get(route('kesehatan.kantin'))->assertSee('Belum ada riwayat');

        // Menu yang kemudian ditolak tidak lagi tampil di histori
        MenuKantin::where('nama_menu', 'Ayam Sehat')->update(['status_verifikasi' => 'Ditolak']);
        $this->actingAs($a)->get(route('kesehatan.kantin'))->assertDontSee('Ayam Sehat');
    }
}
