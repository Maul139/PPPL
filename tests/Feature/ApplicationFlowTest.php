<?php

namespace Tests\Feature;

use App\Models\DataKesehatan;
use App\Models\MenuKantin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApplicationFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_registers_and_records_health_data(): void
    {
        foreach (['/', '/pilihrole', '/login/mahasiswa', '/register/mahasiswa'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/login')->assertRedirect('/pilihrole');

        $this->post('/register', [
            'name' => "Nur 'Aini",
            'email' => 'student@example.test',
            'password' => 'password123',
            'role' => 'mahasiswa',
        ])->assertRedirect(route('kesehatan.create'));

        $this->get('/biodata')->assertNotFound();
        $this->get('/kesehatan/input')->assertOk()->assertSee('tinggi_badan')->assertDontSee('tanggal_lahir');
        $this->get('/kesehatan/biodata')->assertRedirect(route('kesehatan.create'));
        $this->post('/kesehatan/store', ['tinggi_badan' => 0, 'berat_badan' => 62])
            ->assertSessionHasErrors('tinggi_badan');
        $this->post('/kesehatan/store', ['tinggi_badan' => 170, 'berat_badan' => 62, 'tanggal_lahir' => now()->subYears(21)->subDay()->toDateString(), 'jenis_kelamin' => 'Perempuan'])
            ->assertRedirect(route('kesehatan.biodata'));

        $this->assertDatabaseHas('data_kesehatans', ['umur' => 21, 'gender' => 'perempuan']);
        $this->get('/kesehatan/riwayat')->assertOk()->assertSee('21.5');
        $this->get('/kesehatan/kantin?kategori=makanan')->assertOk();
        $this->get('/admin/dashboard')->assertRedirect(route('kesehatan.index'));
        $this->post('/logout')->assertRedirect(route('landing'));
        $this->get('/kesehatan/riwayat')->assertRedirect(route('login'));
    }

    public function test_student_can_only_edit_and_delete_their_own_health_record(): void
    {
        $student = User::factory()->create(['role' => 'mahasiswa']);
        $other = User::factory()->create(['role' => 'mahasiswa']);
        $fields = ['tinggi_badan' => 170, 'berat_badan' => 60, 'tanggal_input' => '2026-11-20'];
        $own = DataKesehatan::create($fields + ['user_id' => $student->id]);
        $foreign = DataKesehatan::create($fields + ['user_id' => $other->id]);
        $changes = ['tinggi_badan' => 170, 'berat_badan' => 65];

        $this->actingAs($student);
        $this->get(route('kesehatan.edit', $own))->assertOk()->assertSee('Simpan Perubahan');
        $this->get(route('kesehatan.edit', $foreign))->assertNotFound();
        $this->put(route('kesehatan.update', $foreign), $changes)->assertNotFound();
        $this->delete(route('kesehatan.destroy', $foreign))->assertNotFound();

        $this->put(route('kesehatan.update', $own), $changes)->assertRedirect(route('kesehatan.index'));
        $this->get(route('kesehatan.index'))->assertOk()->assertSee('65 kg');
        $this->delete(route('kesehatan.destroy', $own))->assertRedirect(route('kesehatan.index'));
        $this->assertModelMissing($own);
        $this->assertDatabaseHas('data_kesehatans', ['id' => $foreign->id, 'berat_badan' => 60]);
    }

    public function test_nutritionist_registers_and_saves_recommendations(): void
    {
        $student = User::factory()->create(['name' => "Nur 'Aini", 'role' => 'mahasiswa']);
        $record = DataKesehatan::create([
            'user_id' => $student->id,
            'tinggi_badan' => 170,
            'berat_badan' => 60,
            'tanggal_input' => now()->toDateString(),
        ]);

        $this->get('/login/ahli_gizi')->assertOk();
        $this->get('/register/ahli_gizi')->assertOk();
        $this->post('/register', [
            'name' => 'Ahli Gizi',
            'email' => 'gizi@example.test',
            'password' => 'password123',
            'role' => 'ahli_gizi',
        ])->assertRedirect(route('login.role', 'ahli_gizi'));
        $this->assertGuest();
        $login = ['email' => 'gizi@example.test', 'password' => 'password123', 'role' => 'ahli_gizi'];
        $this->post('/login', $login)->assertSessionHasErrors('email');
        User::where('email', $login['email'])->sole()->forceFill(['status_verifikasi' => 'Terverifikasi'])->save();
        $this->post('/login', $login)->assertRedirect(route('gizi.dashboard'));

        $this->get('/gizi/dashboard')->assertOk();
        $this->post('/gizi/rekomendasi/'.$record->id)->assertNotFound();
    }

    public function test_admin_has_no_menu_page_and_cannot_register_publicly(): void
    {
        $this->post('/register', [
            'name' => 'Admin',
            'email' => 'admin@example.test',
            'password' => 'password123',
            'role' => 'admin',
        ])->assertSessionHasErrors('role');
        $this->assertGuest();

        $this->get('/pilihrole')->assertSee(route('login.role', 'admin'));
        $this->get('/login/admin')->assertOk()->assertSee('sebagai Admin')->assertDontSee('Sign up');
        $this->get('/register/admin')->assertNotFound();

        $admin = User::factory()->create(['role' => 'admin']);
        $this->post('/login', ['email' => $admin->email, 'password' => 'password', 'role' => 'admin'])
            ->assertRedirect(route('admin.dashboard'));
        MenuKantin::create(['nama_menu' => "Nasi 'Spesial'", 'kategori' => 'makanan', 'kalori' => 350, 'harga' => 12000]);
        $this->get('/admin/dashboard')->assertOk()->assertDontSee('Spesial');
        $this->get('/admin/menu')->assertNotFound();
        $this->post('/admin/menu/store')->assertNotFound();
    }

    public function test_menu_is_shown_to_students_only_after_verification(): void
    {
        $kantin = User::factory()->create(['role' => 'kantin']);
        $gizi = User::factory()->create(['role' => 'ahli_gizi']);
        $student = User::factory()->create(['role' => 'mahasiswa']);
        DataKesehatan::create([
            'user_id' => $student->id, 'tinggi_badan' => 170, 'berat_badan' => 60,
            'alergi' => 'Udang, Kacang', 'tanggal_input' => now()->toDateString(),
        ]);

        $menu = ['nama_menu' => 'Gado Kacang', 'kategori' => 'makanan', 'kalori' => 300, 'harga' => 10000,
            'nama_kantin' => '', 'lokasi_kantin' => '', 'nilai_gizi' => ''];
        $this->actingAs($kantin)->post(route('kantin.menu.store'), $menu);
        $saved = MenuKantin::sole();
        $this->assertSame('Menunggu Verifikasi', $saved->status_verifikasi);
        $this->actingAs($student)->get(route('kesehatan.kantin'))->assertDontSee('Gado Kacang');
        $this->patch(route('gizi.menu.verifikasi', $saved), ['status_verifikasi' => 'Terverifikasi'])
            ->assertRedirect(route('kesehatan.index'));

        $this->actingAs($gizi)->get(route('gizi.dashboard'))->assertSee(route('gizi.menu.index'));
        $this->get(route('gizi.menu.index'))->assertOk()->assertSee('Gado Kacang');
        $this->patch(route('gizi.menu.verifikasi', $saved), ['status_verifikasi' => 'Asal'])
            ->assertSessionHasErrors('status_verifikasi');
        $this->patch(route('gizi.menu.verifikasi', $saved), [
            'status_verifikasi' => 'Terverifikasi', 'ulasan_gizi' => 'Tinggi serat',
        ])->assertSessionHasNoErrors();

        // Yang sudah diproses pindah ke tab statusnya
        $this->get(route('gizi.menu.index'))->assertDontSee('Gado Kacang');
        $this->get(route('gizi.menu.index', ['status' => 'Terverifikasi']))->assertSee('Gado Kacang');

        $this->actingAs($student)->get(route('kesehatan.kantin'))
            ->assertSee('Gado Kacang')->assertSee('Tinggi serat')->assertSee('alergi kamu (Kacang)');
        $this->get(route('kesehatan.kantin', ['kategori' => 'minuman']))->assertSee('Menu kantin belum tersedia');

        // Ubah harga saja: tetap terverifikasi. Ubah kalori: dinilai ulang
        $this->actingAs($kantin)->put(route('kantin.menu.update', $saved->id), ['harga' => 12000] + $menu);
        $this->assertSame('Terverifikasi', $saved->fresh()->status_verifikasi);

        // Kantin lain tidak bisa melihat, mengubah, atau menghapusnya
        $this->actingAs(User::factory()->create(['role' => 'kantin']));
        $this->get(route('kantin.dashboard'))->assertDontSee('Gado Kacang');
        $this->put(route('kantin.menu.update', $saved->id), $menu)->assertNotFound();
        $this->delete(route('kantin.menu.destroy', $saved->id))->assertNotFound();

        $this->actingAs($kantin)->put(route('kantin.menu.update', $saved->id), ['kalori' => 350] + $menu);
        $this->assertSame('Menunggu Verifikasi', $saved->fresh()->status_verifikasi);
    }
}
