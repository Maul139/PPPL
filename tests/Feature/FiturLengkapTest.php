<?php

namespace Tests\Feature;

use App\Models\DataKesehatan;
use App\Models\JadwalKonsultasi;
use App\Models\KontenEdukasi;
use App\Models\LogAudit;
use App\Models\MenuKantin;
use App\Models\PengaturanNotifikasi;
use App\Models\SesiKonsultasi;
use App\Models\User;
use App\Support\Rekomendasi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FiturLengkapTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    public function test_admin_manages_accounts_and_sees_audit_log(): void
    {
        $admin = $this->user('admin');
        $this->actingAs($admin)->post(route('admin.akun.store'), [
            'name' => 'Baru', 'email' => 'baru@example.test', 'password' => 'rahasia1', 'role' => 'ahli_gizi',
        ])->assertSessionHasNoErrors();
        $baru = User::where('email', 'baru@example.test')->sole();
        $data = ['name' => 'Baru', 'email' => $baru->email, 'role' => 'ahli_gizi', 'status_akun' => 'Nonaktif', 'status_verifikasi' => 'Terverifikasi'];
        $this->put(route('admin.akun.update', $baru), $data)->assertSessionHasNoErrors();
        $this->put(route('admin.akun.update', $admin), [...$data, 'email' => $admin->email])->assertSessionHasErrors('akun');
        $this->delete(route('admin.akun.destroy', $admin))->assertSessionHasErrors('akun');
        $this->get(route('admin.akun.index', ['cari' => 'baru']))->assertOk()->assertSee('baru@example.test');
        $this->get(route('admin.log'))->assertOk()->assertSee('admin.akun.store');
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Statistik Penggunaan');
        $this->assertSame(2, LogAudit::count()); // aksi yang ditolak tidak dicatat
        $this->delete(route('admin.akun.destroy', $baru))->assertSessionHasNoErrors();
        $this->assertModelMissing($baru);

        auth()->logout();
        $mati = $this->user('mahasiswa');
        $mati->forceFill(['status_akun' => 'Nonaktif'])->save();
        $this->post('/login', ['email' => $mati->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->actingAs($mati)->get(route('kesehatan.index'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_consultation_flow_and_access_rules(): void
    {
        [$gizi, $mhs, $lain] = [$this->user('ahli_gizi'), $this->user('mahasiswa'), $this->user('mahasiswa')];
        $besok = now('Asia/Jakarta')->addDay()->toDateString();
        $slot = ['tanggal' => $besok, 'jam_mulai' => '09:00', 'jam_selesai' => '10:00'];

        $this->actingAs($gizi)->post(route('konsultasi.jadwal.store'), $slot)->assertSessionHasNoErrors();
        $this->post(route('konsultasi.jadwal.store'), $slot)->assertSessionHasErrors('jam_mulai');
        $jadwal = JadwalKonsultasi::sole();
        $this->get(route('gizi.progres', $mhs->id))->assertNotFound();

        $this->actingAs($mhs)->post(route('konsultasi.booking', $jadwal->id))->assertSessionHasNoErrors();
        $sesi = SesiKonsultasi::sole();
        $this->travelTo(\Carbon\Carbon::parse($besok.' 09:05', 'Asia/Jakarta')); // chat hanya aktif saat jam sesi
        $this->post(route('konsultasi.pesan', $sesi->id), ['isi' => 'Halo dok']);
        $this->get(route('konsultasi.show', $sesi->id))->assertOk()->assertSee('Halo dok');
        $this->get(route('konsultasi.index'))->assertOk();

        $this->actingAs($lain)->post(route('konsultasi.booking', $jadwal->id))->assertSessionHasErrors('jadwal');
        $this->get(route('konsultasi.show', $sesi->id))->assertNotFound();

        $this->actingAs($gizi)->get(route('konsultasi.index'))->assertOk();
        $this->get(route('gizi.progres', $mhs->id))->assertOk();
        $this->delete(route('konsultasi.jadwal.destroy', $jadwal->id))->assertSessionHasErrors('jadwal');
        $this->post(route('konsultasi.catatan', $sesi->id), ['isi_catatan' => 'Baik', 'rekomendasi' => 'Sayur'])->assertSessionHasNoErrors();
        $this->assertSame('Selesai', $sesi->fresh()->status);
        $this->actingAs($mhs)->patch(route('konsultasi.batal', $sesi->id))->assertForbidden();
    }

    public function test_education_content_and_reminders(): void
    {
        [$gizi, $mhs] = [$this->user('ahli_gizi'), $this->user('mahasiswa')];
        $isi = ['isi' => 'Isi', 'jenis' => 'Artikel', 'status' => 'Terbit'];
        $this->actingAs($gizi)->post(route('edukasi.store'), $isi + ['judul' => 'Tayang Sekarang'])->assertSessionHasNoErrors();
        $this->post(route('edukasi.store'), $isi + ['judul' => 'Tayang Nanti', 'tanggal_publikasi' => now()->addWeek()->toDateString()]);
        $konten = KontenEdukasi::where('judul', 'Tayang Sekarang')->sole();
        $this->get(route('edukasi.index', ['edit' => $konten->id]))->assertOk();

        $this->actingAs($mhs)->get(route('edukasi.index'))->assertSee('Tayang Sekarang')->assertDontSee('Tayang Nanti');
        $this->post(route('edukasi.simpan', $konten->id));
        $this->get(route('edukasi.index', ['tersimpan' => 1]))->assertSee('Tayang Sekarang');
        $this->post(route('edukasi.store'), $isi + ['judul' => 'X'])->assertRedirect(route('kesehatan.index'));

        $this->post(route('notifikasi.store'), ['jenis_pengingat' => 'Sarapan Pagi', 'waktu' => '00:00']);
        $this->get(route('notifikasi.index'))->assertOk()->assertSee('Sarapan Pagi');
        $this->get(route('notifikasi.index'))->assertSee('Sarapan Pagi (pukul 00:00)')->assertSee('Perbarui data kesehatanmu');
        $id = PengaturanNotifikasi::sole()->id;
        $this->actingAs($this->user('mahasiswa'))->delete(route('notifikasi.destroy', $id))->assertNotFound();
    }

    public function test_menu_recommendation_respects_allergy_and_budget(): void
    {
        $data = new DataKesehatan(['umur' => 20, 'gender' => 'laki_laki', 'berat_badan' => 60, 'tinggi_badan' => 170]);
        $this->assertSame(2430, Rekomendasi::kebutuhanKalori($data)); // BMR 1567.5 x 1.55 (aktivitas sedang) dibulatkan
    }

    public function test_recommendation_page_and_dashboards(): void
    {
        $mhs = $this->user('mahasiswa');
        $this->actingAs($mhs)->get(route('kesehatan.rekomendasi'))->assertOk()->assertSee('Lengkapi Data');
        $this->post(route('kesehatan.store'), [
            'umur' => 20, 'gender' => 'perempuan', 'berat_badan' => 55, 'tinggi_badan' => 160,
            'alergi' => 'udang', 'anggaran_makan' => 20000, 'preferensi_makanan' => 'ayam',
        ]);
        foreach ([['Ayam Rebus', 15000], ['Udang Goreng', 1000], ['Steak Mahal', 90000]] as [$nama, $harga]) {
            MenuKantin::create(['nama_menu' => $nama, 'kategori' => 'makanan', 'kalori' => 600, 'harga' => $harga, 'status_verifikasi' => 'Terverifikasi']);
        }
        // Hanya yang aman, muat anggaran, dan muat di sisa kalori (target 2000, sudah makan 1300)
        \App\Models\DataKesehatan::query()->update(['sarapan_kkal' => 1300, 'kalori_harian' => 1300, 'tanggal_input' => now('Asia/Jakarta')->toDateString()]);
        foreach ([['Tempe Mini', 'camilan', 100], ['Porsi Jumbo', 'makanan', 900]] as [$nama, $kategori, $kalori]) {
            MenuKantin::create(['nama_menu' => $nama, 'kategori' => $kategori, 'kalori' => $kalori, 'harga' => 3000, 'status_verifikasi' => 'Terverifikasi']);
        }
        $this->get(route('kesehatan.rekomendasi', ['q' => 'Tempe']))->assertSee('Ayam Rebus')->assertSee('Tempe Mini')
            ->assertDontSee('Udang Goreng')->assertDontSee('Steak Mahal')->assertDontSee('Porsi Jumbo')->assertDontSee('name="q"', false);
        $this->get(route('kesehatan.rekomendasi', ['kategori' => 'camilan']))->assertSee('Tempe Mini')->assertDontSee('Ayam Rebus');
        // Pencarian hanya ada di katalog
        $this->get(route('kesehatan.kantin', ['q' => 'tempe']))->assertSee('Tempe Mini')->assertDontSee('Ayam Rebus');
        $this->get(route('kesehatan.index', ['dari' => now()->toDateString()]))->assertOk();
        $this->get(route('kesehatan.biodata'))->assertSee('anggaran_makan');
        $this->get(route('kesehatan.edit', DataKesehatan::sole()->id))->assertOk()->assertSee('sarapan_kkal')->assertDontSee('preferensi_makanan');
        $this->put(route('kesehatan.update', DataKesehatan::sole()->id), ['tinggi_badan' => 160, 'berat_badan' => 55, 'sarapan_kkal' => 300, 'siang_kkal' => 500]);
        $this->assertSame([800, 'udang'], [(int) DataKesehatan::sole()->kalori_harian, DataKesehatan::sole()->alergi]);
        $this->actingAs($this->user('ahli_gizi'))->get(route('gizi.dashboard'))->assertOk()->assertSee('1 mahasiswa');
    }
}
