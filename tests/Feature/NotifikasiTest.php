<?php

namespace Tests\Feature;

use App\Models\DataKesehatan;
use App\Models\JadwalKonsultasi;
use App\Models\Notifikasi;
use App\Models\PengaturanNotifikasi;
use App\Models\SesiKonsultasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class NotifikasiTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    public function test_reminders_become_stored_notifications_once_per_day(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-14 05:00:00', 'UTC')); // Senin 12:00 WIB
        $mhs = $this->user('mahasiswa');
        PengaturanNotifikasi::create(['user_id' => $mhs->id, 'jenis_pengingat' => 'Makan Siang', 'waktu' => '11:00:00', 'frekuensi' => 'setiap_hari']);
        $gizi = $this->user('ahli_gizi');
        $jadwal = JadwalKonsultasi::create(['ahli_gizi_id' => $gizi->id, 'tanggal' => '2026-12-15', 'jam_mulai' => '09:00:00', 'jam_selesai' => '10:00:00', 'availability' => 'Dipesan']);
        SesiKonsultasi::create(['jadwal_id' => $jadwal->id, 'mahasiswa_id' => $mhs->id, 'tanggal' => '2026-12-15', 'jadwal' => '09:00:00', 'status' => 'Terjadwal']);

        // Halaman pelacakan tetap menampilkan teks pengingat lama
        $this->actingAs($mhs)->get(route('kesehatan.index'))->assertOk()
            ->assertSee('Makan Siang (pukul 11:00)')->assertSee('Konsultasi pada')->assertSee('Perbarui data kesehatanmu');
        $this->get(route('kesehatan.rekomendasi'))->assertOk();

        $this->assertSame(
            ['pengingat', Notifikasi::PENGINGAT_KONSULTASI, Notifikasi::PENGINGAT_DATA],
            Notifikasi::where('user_id', $mhs->id)->orderBy('id')->pluck('jenis')->all()
        );
        $this->assertSame('Konsultasi besok', Notifikasi::where('jenis', Notifikasi::PENGINGAT_KONSULTASI)->value('judul'));

        // Hari berikutnya: H konsultasi dan pengingat harian dibuat lagi
        Carbon::setTestNow(Carbon::parse('2026-12-15 05:00:00', 'UTC'));
        $this->get(route('notifikasi.pusat'))->assertOk()->assertSee('Konsultasi hari ini');
        $this->assertSame(6, Notifikasi::where('user_id', $mhs->id)->count());
    }

    public function test_frequency_weekdays_and_once(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-19 05:00:00', 'UTC')); // Sabtu
        $mhs = $this->user('mahasiswa');
        DataKesehatan::unguarded(fn () => DataKesehatan::create(['user_id' => $mhs->id, 'tinggi_badan' => 170, 'berat_badan' => 60, 'tanggal_input' => '2026-12-19']));
        $this->actingAs($mhs)->post(route('notifikasi.store'), ['jenis_pengingat' => 'Sarapan', 'waktu' => '07:00', 'frekuensi' => 'hari_kerja'])->assertSessionHasNoErrors();
        $this->post(route('notifikasi.store'), ['jenis_pengingat' => 'Minum Vitamin', 'waktu' => '07:00', 'frekuensi' => 'sekali']);
        $this->post(route('notifikasi.store'), ['jenis_pengingat' => 'X', 'waktu' => '07:00', 'frekuensi' => 'tiap_jam'])->assertSessionHasErrors('frekuensi');

        $this->get(route('notifikasi.index'))->assertOk()->assertSee('Hari kerja (Senin–Jumat)');
        $this->get(route('kesehatan.index'))->assertDontSee('Sarapan (pukul')->assertSee('Minum Vitamin (pukul 07:00)');

        Carbon::setTestNow(Carbon::parse('2026-12-21 05:00:00', 'UTC')); // Senin
        $this->get(route('kesehatan.index'))->assertSee('Sarapan (pukul 07:00)')->assertDontSee('Minum Vitamin');
        $this->assertSame(1, Notifikasi::where('judul', 'Minum Vitamin')->count());
    }

    public function test_consultation_actions_notify_student_and_read_flow(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-14 01:00:00', 'UTC'));
        [$mhs, $gizi] = [$this->user('mahasiswa'), $this->user('ahli_gizi')];
        $buat = fn () => JadwalKonsultasi::create(['ahli_gizi_id' => $gizi->id, 'tanggal' => '2026-12-14', 'jam_mulai' => '10:00:00', 'jam_selesai' => '11:00:00', 'availability' => 'Tersedia']);

        $this->actingAs($mhs)->post(route('konsultasi.booking', $buat()->id))->assertSessionHasNoErrors();
        $sesi = SesiKonsultasi::sole();
        $this->patch(route('konsultasi.batal', $sesi->id));

        $jadwal2 = $buat();
        $this->post(route('konsultasi.booking', $jadwal2->id));
        $sesi2 = SesiKonsultasi::latest('id')->first();
        Carbon::setTestNow(Carbon::parse('2026-12-14 03:05:00', 'UTC')); // sesi berlangsung
        $this->actingAs($gizi)->post(route('konsultasi.catatan', $sesi2->id), ['isi_catatan' => 'Baik', 'rekomendasi' => 'Sayur'])->assertSessionHasNoErrors();

        $jenis = Notifikasi::where('user_id', $mhs->id)->whereNull('kunci')->orderBy('id')->pluck('jenis')->all();
        $this->assertSame([Notifikasi::KONSULTASI_DIJADWALKAN, Notifikasi::KONSULTASI_DIBATALKAN, Notifikasi::KONSULTASI_DIJADWALKAN, Notifikasi::CATATAN_KONSULTASI], $jenis);
        $this->assertSame(0, Notifikasi::where('user_id', $gizi->id)->count());

        // Lonceng hanya untuk mahasiswa, dengan jumlah belum dibaca
        $this->get(route('konsultasi.index'))->assertDontSee('belum dibaca');
        $halaman = $this->actingAs($mhs)->get(route('notifikasi.pusat'))->assertOk()->assertSee('Catatan konsultasi tersedia');
        $halaman->assertSee(Notifikasi::where('user_id', $mhs->id)->belumDibaca()->count().' belum dibaca');

        $catatan = Notifikasi::where('jenis', Notifikasi::CATATAN_KONSULTASI)->sole();
        $this->post(route('notifikasi.buka', $catatan->id))->assertRedirect(route('konsultasi.show', $sesi2->id, false));
        $this->assertNotNull($catatan->fresh()->dibaca_pada);

        $batal = Notifikasi::where('jenis', Notifikasi::KONSULTASI_DIBATALKAN)->sole();
        $this->patch(route('notifikasi.baca', $batal->id));
        $this->assertNotNull($batal->fresh()->dibaca_pada);

        $this->patch(route('notifikasi.baca.semua'));
        $this->assertSame(0, Notifikasi::where('user_id', $mhs->id)->belumDibaca()->count());

        // Notifikasi milik orang lain tidak bisa dibuka
        $this->actingAs($this->user('mahasiswa'))->post(route('notifikasi.buka', $catatan->id))->assertNotFound();
    }
}
