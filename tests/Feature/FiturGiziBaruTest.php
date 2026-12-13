<?php

namespace Tests\Feature;

use App\Models\DataKesehatan;
use App\Models\MenuKantin;
use App\Models\RekomendasiMenu;
use App\Models\User;
use App\Support\Rekomendasi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FiturGiziBaruTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    public function test_kebutuhan_kalori_memakai_faktor_aktivitas_mahasiswa(): void
    {
        $dasar = ['umur' => 20, 'gender' => 'laki_laki', 'berat_badan' => 60, 'tinggi_badan' => 170]; // BMR 1567.5
        $harapan = ['ringan' => 2155, 'sedang' => 2430, 'berat' => 2704];

        foreach ($harapan as $aktivitas => $kalori) {
            $this->assertSame($kalori, Rekomendasi::kebutuhanKalori(new DataKesehatan($dasar + ['aktivitas_harian' => $aktivitas])));
        }
        // Kosong atau nilai lama di luar pilihan dihitung 'sedang', sama dengan default form
        $this->assertSame(2430, Rekomendasi::kebutuhanKalori(new DataKesehatan($dasar)));
        $this->assertSame(2430, Rekomendasi::kebutuhanKalori(new DataKesehatan($dasar + ['aktivitas_harian' => 'Sedang (Olahraga 2x seminggu)'])));
        $this->assertSame(1.725, Rekomendasi::faktorAktivitas(' Berat '));
    }

    public function test_rekomendasi_konsisten_dengan_target_kalori_di_riwayat(): void
    {
        $mhs = $this->user('mahasiswa');
        MenuKantin::create(['nama_menu' => 'Ayam Rebus', 'kategori' => 'makanan', 'kalori' => 600, 'harga' => 15000, 'status_verifikasi' => 'Terverifikasi']);

        $this->actingAs($mhs)->post(route('kesehatan.store'), [
            'tinggi_badan' => 170, 'berat_badan' => 60, 'jenis_kelamin' => 'Laki-laki',
            'tanggal_lahir' => now()->subYears(20)->subDay()->toDateString(), 'aktivitas_harian' => 'berat',
        ])->assertSessionHasNoErrors();

        $this->get(route('kesehatan.index'))->assertOk()->assertViewHas('targetKalori', 2704)->assertSee('of 2,704 Kcal');
        $this->get(route('kesehatan.rekomendasi'))->assertOk()
            ->assertViewHas('kebutuhanKalori', 2704)->assertSee('Target 2,704 kkal/hari (aktivitas berat)');
        $this->assertEquals(2704, RekomendasiMenu::sole()->kebutuhan_kalori);

        // Ganti aktivitas lewat log harian: target di kedua halaman ikut berubah
        $this->travel(1)->minutes();
        $this->post(route('kesehatan.store'), ['mode_input' => 'harian', 'berat_badan' => 60, 'aktivitas_harian' => 'ringan']);
        $this->get(route('kesehatan.index'))->assertViewHas('targetKalori', 2155);
        $this->get(route('kesehatan.rekomendasi'))->assertViewHas('kebutuhanKalori', 2155);

        $this->post(route('kesehatan.store'), ['berat_badan' => 60, 'aktivitas_harian' => 'ekstrem'])
            ->assertSessionHasErrors('aktivitas_harian');
    }

    public function test_dashboard_gizi_menampilkan_sebaran_aktivitas_dari_catatan_terbaru(): void
    {
        $catat = fn (User $u, ?string $aktivitas, string $tanggal) => DataKesehatan::create([
            'user_id' => $u->id, 'tinggi_badan' => 170, 'berat_badan' => 60,
            'aktivitas_harian' => $aktivitas, 'tanggal_input' => $tanggal,
        ]);
        [$a, $b, $c, $d] = [$this->user('mahasiswa'), $this->user('mahasiswa'), $this->user('mahasiswa'), $this->user('mahasiswa')];
        $catat($a, 'berat', now()->subDays(5)->toDateString());
        $catat($a, 'ringan', now()->toDateString()); // hanya catatan terbaru yang dihitung
        $catat($b, 'ringan', now()->toDateString());
        $catat($c, 'berat', now()->toDateString());
        $catat($d, null, now()->toDateString()); // kosong dihitung sedang

        $this->actingAs($this->user('ahli_gizi'))->get(route('gizi.dashboard'))->assertOk()
            ->assertViewHas('aktivitas', fn ($s) => $s->all() === ['ringan' => 2, 'sedang' => 1, 'berat' => 1])
            ->assertViewHas('totalAktivitas', 4)
            ->assertSee('Analisis Tingkat Aktivitas Mahasiswa')->assertSee('chartAktivitas')
            ->assertSee('50% mahasiswa beraktivitas ringan');
    }

    public function test_dashboard_gizi_tanpa_data_aktivitas(): void
    {
        $this->actingAs($this->user('ahli_gizi'))->get(route('gizi.dashboard'))->assertOk()
            ->assertSee('Belum ada data aktivitas mahasiswa.')->assertDontSee('chartAktivitas');
    }

    public function test_fitur_export_pdf_sudah_dihapus(): void
    {
        $this->assertFalse(Route::has('kesehatan.pdf'));
        $this->assertFileDoesNotExist(resource_path('views/Kesehatan/pdf.blade.php'));

        $mhs = $this->user('mahasiswa');
        DataKesehatan::create(['user_id' => $mhs->id, 'tinggi_badan' => 170, 'berat_badan' => 60, 'tanggal_input' => now()->toDateString()]);
        $this->actingAs($mhs)->get(route('kesehatan.index'))->assertOk()->assertDontSee('PDF')->assertDontSee('export-pdf');
        $this->get('/kesehatan/export-pdf')->assertNotFound();
    }

    public function test_kantin_hanya_bisa_mengubah_dan_menghapus_menu_miliknya(): void
    {
        $this->assertTrue(Schema::hasColumn('menu_kantins', 'user_id'));
        [$pemilik, $lain] = [$this->user('kantin'), $this->user('kantin')];
        $isi = ['nama_menu' => 'Soto', 'kategori' => 'makanan', 'kalori' => 300, 'harga' => 10000,
            'nama_kantin' => '', 'lokasi_kantin' => '', 'nilai_gizi' => ''];

        $this->actingAs($pemilik)->post(route('kantin.menu.store'), $isi)->assertSessionHasNoErrors();
        $menu = MenuKantin::sole();
        $this->assertSame($pemilik->id, (int) $menu->user_id);
        $this->get(route('kantin.dashboard'))->assertSee(route('kantin.menu.destroy', $menu->id));

        $this->actingAs($lain)->get(route('kantin.dashboard'))->assertOk()
            ->assertSee('Soto')->assertDontSee(route('kantin.menu.destroy', $menu->id))->assertSee('Milik '.$pemilik->name);
        $this->put(route('kantin.menu.update', $menu->id), ['nama_menu' => 'Diambil Alih'] + $isi)->assertForbidden();
        $this->delete(route('kantin.menu.destroy', $menu->id))->assertForbidden();
        $this->assertSame('Soto', $menu->fresh()->nama_menu);

        // Menu lama tanpa pemilik tidak bisa diubah akun kantin mana pun
        $tanpaPemilik = MenuKantin::create(['nama_menu' => 'Lama', 'kategori' => 'makanan', 'kalori' => 200, 'harga' => 5000]);
        $this->delete(route('kantin.menu.destroy', $tanpaPemilik->id))->assertForbidden();

        $this->actingAs($pemilik)->put(route('kantin.menu.update', $menu->id), ['nama_menu' => 'Soto Bening'] + $isi)->assertSessionHasNoErrors();
        $this->assertSame('Soto Bening', $menu->fresh()->nama_menu);
        $this->delete(route('kantin.menu.destroy', $menu->id))->assertSessionHasNoErrors();
        $this->assertModelMissing($menu);
    }

    public function test_akun_kantin_harus_diverifikasi_ahli_gizi_sebelum_login(): void
    {
        $this->post('/register', ['name' => 'Kantin Baru', 'email' => 'kantin.baru@example.test', 'password' => 'password123', 'role' => 'kantin'])
            ->assertRedirect(route('login.role', 'kantin'))->assertSessionHas('success', 'Registrasi berhasil. Tunggu verifikasi Ahli Gizi sebelum login.');
        $this->assertGuest();
        $akun = User::where('email', 'kantin.baru@example.test')->sole();
        $this->assertSame('Menunggu Verifikasi', $akun->status_verifikasi);

        $login = ['email' => $akun->email, 'password' => 'password123', 'role' => 'kantin'];
        $this->post('/login', $login)->assertSessionHasErrors(['email' => 'Akun kantin belum diverifikasi Ahli Gizi. Tunggu verifikasi sebelum login.']);
        $this->assertGuest();

        // Mahasiswa dan kantin tidak bisa membuka halaman verifikasi
        $this->actingAs($this->user('mahasiswa'))->get(route('gizi.kantin.index'))->assertRedirect(route('kesehatan.index'));
        $this->patch(route('gizi.kantin.verifikasi', $akun->id), ['status_verifikasi' => 'Terverifikasi'])->assertRedirect(route('kesehatan.index'));

        $gizi = $this->user('ahli_gizi');
        $this->actingAs($gizi)->get(route('gizi.dashboard'))->assertSee(route('gizi.kantin.index'));
        $this->get(route('gizi.kantin.index'))->assertOk()->assertSee('Menunggu Verifikasi (1)')->assertSee('kantin.baru@example.test');
        $this->patch(route('gizi.kantin.verifikasi', $akun->id), ['status_verifikasi' => 'Asal'])->assertSessionHasErrors('status_verifikasi');
        // Hanya akun kantin yang bisa diverifikasi lewat halaman ini
        $this->patch(route('gizi.kantin.verifikasi', $this->user('mahasiswa')->id), ['status_verifikasi' => 'Terverifikasi'])->assertNotFound();
        $this->patch(route('gizi.kantin.verifikasi', $akun->id), ['status_verifikasi' => 'Terverifikasi'])->assertSessionHasNoErrors();
        $this->assertSame('Terverifikasi', $akun->fresh()->status_verifikasi);
        auth()->logout();

        $this->post('/login', $login)->assertRedirect(route('kantin.dashboard'));
        $this->post('/logout');

        // Verifikasi bisa dicabut lagi oleh ahli gizi
        $this->actingAs($gizi)->patch(route('gizi.kantin.verifikasi', $akun->id), ['status_verifikasi' => 'Menunggu Verifikasi']);
        auth()->logout();
        $this->post('/login', $login)->assertSessionHasErrors('email');
    }

    public function test_grafik_riwayat_memakai_sumbu_terpisah_dan_null_untuk_nilai_kosong(): void
    {
        $mhs = $this->user('mahasiswa');
        DataKesehatan::create(['user_id' => $mhs->id, 'tinggi_badan' => 170, 'berat_badan' => 60, 'tanggal_input' => now()->toDateString()]);

        $html = $this->actingAs($mhs)->get(route('kesehatan.index'))->assertOk()->getContent();

        $this->assertStringContainsString('const dataKalori = [null]', $html);
        $this->assertStringContainsString('const dataEnergi = [null]', $html);
        $this->assertStringContainsString("label: 'IMT', data: dataImt", $html);
        $this->assertMatchesRegularExpression("/label: 'IMT'[^\n]*yAxisID: 'y1'/", $html);
        $this->assertMatchesRegularExpression("/label: 'Berat Badan \\(kg\\)'[^\n]*fill: false/", $html);
        $this->assertMatchesRegularExpression("/label: 'Tingkat Energi \\(1-10\\)'[^\n]*order: 1/", $html);
        $this->assertStringContainsString('maintainAspectRatio: false', $html);
        $this->assertSame(2, substr_count($html, '<div class="relative h-64 w-full">'));
    }
}
