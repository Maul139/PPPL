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
        $this->get('/kesehatan/input')->assertOk();
        $this->post('/kesehatan/store', ['tinggi_badan' => 0, 'berat_badan' => 62])
            ->assertSessionHasErrors('tinggi_badan');
        $this->post('/kesehatan/store', ['tinggi_badan' => 170, 'berat_badan' => 62, 'umur' => 21, 'gender' => 'perempuan'])
            ->assertRedirect(route('kesehatan.index'));

        $this->assertDatabaseHas('data_kesehatans', ['umur' => 21, 'gender' => 'perempuan', 'jenis_catatan' => 'rutin']);
        $this->get('/kesehatan/riwayat')->assertOk()->assertSee('21.5');
        $this->get('/kesehatan/export-pdf')->assertOk();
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
        $this->from('/gizi/dashboard')->post(route('gizi.rekomendasi.store', $record), [
            'catatan_gizi' => 'Konsumsi makanan seimbang.',
            'rekomendasi_menu' => 'Nasi dan sayur',
        ])->assertRedirect(route('gizi.dashboard'));
        $this->actingAs($student)->get('/kesehatan/riwayat')->assertOk()->assertSee('Nasi dan sayur');
    }

    public function test_admin_can_manage_menus_but_cannot_register_publicly(): void
    {
        $this->post('/register', [
            'name' => 'Admin',
            'email' => 'admin@example.test',
            'password' => 'password123',
            'role' => 'admin',
        ])->assertSessionHasErrors('role');
        $this->assertGuest();

        $this->get('/pilihrole')->assertSee(route('login.role', 'admin'));
        $this->get('/login/admin')->assertOk()->assertSee('Sebagai Admin')->assertDontSee('Sign up');
        $this->get('/register/admin')->assertNotFound();

        $admin = User::factory()->create(['role' => 'admin']);
        $this->post('/login', ['email' => $admin->email, 'password' => 'password', 'role' => 'admin'])
            ->assertRedirect(route('admin.dashboard'));
        $menu = ['nama_menu' => "Nasi 'Spesial'", 'kategori' => 'makanan', 'kalori' => 350, 'harga' => 12000];
        $this->from('/admin/dashboard')->post(route('admin.menu.store'), $menu)
            ->assertRedirect(route('admin.dashboard'));

        $saved = MenuKantin::sole();
        $this->get('/admin/dashboard')->assertOk()->assertSee(route('admin.menu.index'))->assertDontSee('Spesial');
        $this->get(route('admin.menu.index'))->assertOk()->assertSee('Spesial');
        $this->from('/admin/dashboard')->put(route('admin.menu.update', $saved), [
            ...$menu, 'harga' => 14000,
        ])->assertRedirect(route('admin.dashboard'));
        $this->assertDatabaseHas('menu_kantins', ['id' => $saved->id, 'harga' => 14000]);

        $this->from('/admin/dashboard')->delete(route('admin.menu.destroy', $saved))
            ->assertRedirect(route('admin.dashboard'));
        $this->assertModelMissing($saved);
    }

    public function test_menu_is_shown_to_students_only_after_verification(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $gizi = User::factory()->create(['role' => 'ahli_gizi']);
        $student = User::factory()->create(['role' => 'mahasiswa']);
        DataKesehatan::create([
            'user_id' => $student->id, 'tinggi_badan' => 170, 'berat_badan' => 60,
            'alergi' => 'Udang, Kacang', 'tanggal_input' => now()->toDateString(),
        ]);

        $menu = ['nama_menu' => 'Gado Kacang', 'kategori' => 'makanan', 'kalori' => 300, 'harga' => 10000];
        $this->actingAs($admin)->post(route('admin.menu.store'), $menu);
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

        $this->actingAs($student)->get(route('kesehatan.kantin'))
            ->assertSee('Gado Kacang')->assertSee('Tinggi serat')->assertSee('alergi kamu (Kacang)');
        $this->get(route('kesehatan.kantin', ['kategori' => 'minuman']))->assertDontSee('Gado Kacang');

        $this->actingAs($admin)->put(route('admin.menu.update', $saved), $menu);
        $this->assertSame('Menunggu Verifikasi', $saved->fresh()->status_verifikasi);
    }
}
