<?php

namespace Tests\Feature;

use App\Models\KontenEdukasi;
use App\Models\LaporanBantuan;
use App\Models\MenuKantin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BantuanDanNotifikasiTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    public function test_rejecting_a_menu_requires_a_suggestion_the_canteen_can_see(): void
    {
        $menu = MenuKantin::create(['nama_menu' => 'Ayam Goreng', 'kategori' => 'makanan', 'kalori' => 600, 'harga' => 15000, 'status_verifikasi' => 'Menunggu Verifikasi']);
        $this->actingAs($this->user('ahli_gizi'));

        $this->patch(route('gizi.menu.verifikasi', $menu->id), ['status_verifikasi' => 'Ditolak'])
            ->assertSessionHasErrors('ulasan_gizi');
        $this->patch(route('gizi.menu.verifikasi', $menu->id), ['status_verifikasi' => 'Ditolak', 'ulasan_gizi' => 'Terlalu berminyak'])
            ->assertSessionHasNoErrors();

        $kantin = $this->user('kantin');
        $menu->update(['user_id' => $kantin->id]);
        $this->actingAs($kantin)->get(route('kantin.dashboard', ['status' => 'Ditolak']))
            ->assertSee('Terlalu berminyak')->assertSee('Perbaiki');
    }

    public function test_student_is_notified_of_new_content_until_it_is_opened(): void
    {
        $gizi = $this->user('ahli_gizi');
        $siswa = $this->user('mahasiswa');
        KontenEdukasi::create(['ahli_gizi_id' => $gizi->id, 'judul' => 'Serat Harian', 'isi' => 'x', 'jenis' => 'Artikel', 'status' => 'Terbit', 'tanggal_publikasi' => now('Asia/Jakarta')->toDateString()]);

        $this->actingAs($siswa)->get(route('notifikasi.index'))->assertSee('Notifikasi (2)');
        $this->get(route('notifikasi.index'))->assertSee('Konten edukasi baru: Serat Harian');
        $this->get(route('edukasi.index'))->assertOk();
        $this->get(route('notifikasi.index'))->assertDontSee('Konten edukasi baru');
    }

    public function test_helpdesk_thread_is_private_to_reporter_and_admin(): void
    {
        $pelapor = $this->user('mahasiswa');

        foreach (['mahasiswa', 'ahli_gizi', 'admin', 'kantin'] as $role) {
            $this->actingAs($this->user($role))->get(route('bantuan.index'))->assertOk()->{$role === 'admin' ? 'assertDontSee' : 'assertSee'}('Pertanyaan yang Sering Diajukan');
        }

        $this->actingAs($pelapor)->post(route('bantuan.store'), ['fitur' => 'Konsultasi', 'isi' => 'Chat tidak terkirim']);
        $id = LaporanBantuan::sole()->id;

        $this->actingAs($this->user('mahasiswa'))->get(route('bantuan.show', $id))->assertNotFound();
        $this->actingAs($this->user('admin'))->post(route('bantuan.pesan', $id), ['isi' => 'Sedang dicek']);
        $this->patch(route('bantuan.selesai', $id));

        $this->actingAs($pelapor)->get(route('bantuan.show', $id))->assertSee('Sedang dicek')->assertSee('Selesai');
    }
    public function test_allergy_groups_exclude_their_ingredients(): void
    {
        $this->assertTrue(\App\Support\Rekomendasi::mengandung('Udang Bakar Madu', ['seafood']));
        $this->assertTrue(\App\Support\Rekomendasi::mengandung('Roti Keju', ['laktosa / susu']));
        $this->assertTrue(\App\Support\Rekomendasi::mengandung('Gado-gado', ['kacang']));
        $this->assertFalse(\App\Support\Rekomendasi::mengandung('Sayur disajikan hangat', ['seafood']));
    }

    public function test_calorie_target_follows_bmi_and_todays_intake(): void
    {
        $siswa = $this->user('mahasiswa');
        $this->actingAs($siswa)->post(route('kesehatan.store'), [
            'tinggi_badan' => 160, 'berat_badan' => 45, 'jenis_kelamin' => 'Perempuan',
            'tanggal_lahir' => now()->subYears(20)->subDay()->toDateString(), 'aktivitas_harian' => 'ringan',
        ])->assertSessionHasNoErrors();

        // BMR 1189 x 1.375 = 1635, kurus +400
        $data = \App\Models\DataKesehatan::where('user_id', $siswa->id)->sole();
        $this->assertSame(2035, \App\Support\Rekomendasi::targetKalori($data));

        $this->post(route('kesehatan.store'), ['mode_input' => 'harian', 'berat_badan' => 45, 'sarapan_kkal' => 500]);
        $asupan = \App\Support\Rekomendasi::asupanHariIni($siswa->id);
        $this->assertSame(500, $asupan['total']);

        // Sisa 2035 - 500 = 1535
        $this->get(route('kesehatan.rekomendasi'))->assertSee('Target 2,035 kkal')->assertSee('sisa 1,535 kkal');
    }

    public function test_biodata_completes_the_latest_record_without_adding_one(): void
    {
        $siswa = $this->user('mahasiswa');
        $this->actingAs($siswa)->post(route('kesehatan.store'), ['mode_input' => 'harian', 'tinggi_badan' => 160, 'berat_badan' => 45])
            ->assertRedirect(route('kesehatan.biodata'));

        $this->post(route('kesehatan.biodata.store'), ['jenis_kelamin' => 'Perempuan', 'aktivitas_harian' => 'ringan', 'preferensi_makanan' => 'ayam'])
            ->assertSessionHasNoErrors();

        $data = \App\Models\DataKesehatan::where('user_id', $siswa->id)->sole();
        $this->assertSame('Perempuan', $data->jenis_kelamin);
        $this->assertSame('ayam', $data->preferensi_makanan);
        $this->get(route('kesehatan.biodata'))->assertOk()->assertSee('Perbarui Data Fisik')->assertDontSee('sarapan_kkal');
    }

    public function test_chart_has_one_point_per_recorded_date(): void
    {
        $siswa = $this->user('mahasiswa');
        foreach ([['2026-01-02', 55, 400], ['2026-01-01', 54, null], ['2026-01-02', 56, null]] as [$tanggal, $berat, $kalori]) {
            \App\Models\DataKesehatan::create(['user_id' => $siswa->id, 'tinggi_badan' => 160, 'berat_badan' => $berat, 'tanggal_input' => $tanggal, 'kalori_harian' => $kalori]);
        }

        $grafik = $this->actingAs($siswa)->get(route('kesehatan.index'))->assertOk()->viewData('riwayatGrafik');
        $this->assertSame(['01 Jan', '02 Jan'], $grafik->pluck('tanggal')->all());
        $this->assertEquals([56, 400], [$grafik[1]['berat'], $grafik[1]['kalori']]);
    }

    public function test_long_schedule_is_split_into_one_student_slots(): void
    {
        $gizi = $this->user('ahli_gizi');
        $isi = ['tanggal' => now('Asia/Jakarta')->addDay()->toDateString(), 'jam_mulai' => '09:00', 'jam_selesai' => '12:10', 'durasi' => 30];

        $this->actingAs($gizi)->post(route('konsultasi.jadwal.store'), $isi)->assertSessionHasNoErrors();
        $slot = \App\Models\JadwalKonsultasi::orderBy('jam_mulai')->get();
        $this->assertCount(6, $slot);
        $this->assertSame(['09:00:00', '12:00:00'], [$slot->first()->jam_mulai, $slot->last()->jam_selesai]);

        $this->post(route('konsultasi.jadwal.store'), $isi)->assertSessionHasErrors('jam_mulai');
        $this->post(route('konsultasi.jadwal.store'), ['jam_mulai' => '13:00', 'jam_selesai' => '13:20'] + $isi)->assertSessionHasErrors('jam_selesai');
        $this->assertSame(6, \App\Models\JadwalKonsultasi::count());
    }

    public function test_past_consultations_are_closed_when_listed(): void
    {
        $this->travelTo(now('Asia/Jakarta')->setTime(12, 0));
        [$gizi, $mhs] = [$this->user('ahli_gizi'), $this->user('mahasiswa')];
        $buat = function (int $hari, bool $chat) use ($gizi, $mhs) {
            $tanggal = now('Asia/Jakarta')->addDays($hari)->toDateString();
            $slot = \App\Models\JadwalKonsultasi::create(['ahli_gizi_id' => $gizi->id, 'tanggal' => $tanggal, 'jam_mulai' => '09:00:00', 'jam_selesai' => '09:30:00', 'availability' => 'Dipesan']);
            $sesi = \App\Models\SesiKonsultasi::create(['jadwal_id' => $slot->id, 'mahasiswa_id' => $mhs->id, 'tanggal' => $tanggal, 'jadwal' => '09:00:00', 'status' => 'Terjadwal']);
            if ($chat) {
                $sesi->pesan()->create(['pengirim_id' => $mhs->id, 'isi' => 'Halo']);
            }

            return $sesi;
        };
        [$diam, $ramai, $besok] = [$buat(-2, false), $buat(-1, true), $buat(1, false)];

        $this->actingAs($mhs)->get(route('konsultasi.index'))->assertOk();
        $this->assertSame(['Terlewat', 'Selesai', 'Terjadwal'], [$diam->fresh()->status, $ramai->fresh()->status, $besok->fresh()->status]);
    }

    public function test_slots_that_already_started_are_not_offered(): void
    {
        $this->travelTo(now('Asia/Jakarta')->setTime(12, 0));
        $gizi = $this->user('ahli_gizi');
        foreach (['09:00:00' => '09:30:00', '15:00:00' => '15:30:00'] as $mulai => $selesai) {
            \App\Models\JadwalKonsultasi::create(['ahli_gizi_id' => $gizi->id, 'tanggal' => now('Asia/Jakarta')->toDateString(), 'jam_mulai' => $mulai, 'jam_selesai' => $selesai, 'availability' => 'Tersedia']);
        }

        $jadwal = $this->actingAs($this->user('mahasiswa'))->get(route('konsultasi.index'))->viewData('jadwal');
        $this->assertSame(['15:00:00'], $jadwal->pluck('jam_mulai')->all());
    }

    public function test_values_that_postgres_would_reject_fail_validation(): void
    {
        $menu = ['nama_menu' => 'Uji', 'kategori' => 'makanan', 'kalori' => '12.5', 'harga' => '99999999999'];
        $this->actingAs($this->user('kantin'))->post(route('kantin.menu.store'), $menu)
            ->assertSessionHasErrors(['kalori', 'harga']);
        $this->actingAs($this->user('mahasiswa'))->post(route('kesehatan.store'), ['tinggi_badan' => 170, 'berat_badan' => 60, 'riwayat_penyakit' => str_repeat('a', 300)])
            ->assertSessionHasErrors('riwayat_penyakit');
    }

    public function test_upcoming_consultation_is_listed_before_manual_reminders(): void
    {
        $this->travelTo(now('Asia/Jakarta')->setTime(12, 0));
        [$gizi, $mhs] = [$this->user('ahli_gizi'), $this->user('mahasiswa')];
        $besok = now('Asia/Jakarta')->addDay()->toDateString();
        \App\Models\PengaturanNotifikasi::create(['user_id' => $mhs->id, 'jenis_pengingat' => 'Sarapan', 'waktu' => '07:00:00', 'metode' => 'Pop-up', 'status' => 'Aktif']);
        $slot = \App\Models\JadwalKonsultasi::create(['ahli_gizi_id' => $gizi->id, 'tanggal' => $besok, 'jam_mulai' => '09:00:00', 'jam_selesai' => '09:30:00', 'availability' => 'Dipesan']);
        \App\Models\SesiKonsultasi::create(['jadwal_id' => $slot->id, 'mahasiswa_id' => $mhs->id, 'tanggal' => $besok, 'jadwal' => '09:00:00', 'status' => 'Terjadwal']);

        $this->assertStringStartsWith('Konsultasi pada', \App\Support\Pengingat::untuk($mhs)[0]);
    }

}
