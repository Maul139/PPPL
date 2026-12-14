<?php

namespace Tests\Feature;

use App\Models\DataKesehatan;
use App\Models\JadwalKonsultasi;
use App\Models\MenuKantin;
use App\Models\RekomendasiMenu;
use App\Models\SesiKonsultasi;
use App\Models\User;
use App\Support\Rekomendasi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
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

        $this->actingAs($mhs)->post(route('biodata.store'), [
            'jenis_kelamin' => 'Laki-laki', 'tanggal_lahir' => now()->subYears(20)->subDay()->toDateString(), 'aktivitas_harian' => 'berat',
        ])->assertSessionHasNoErrors();
        $this->travel(1)->minutes();
        $this->post(route('kesehatan.store'), ['tinggi_badan' => 170, 'berat_badan' => 60])->assertSessionHasNoErrors();

        $this->get(route('kesehatan.index'))->assertOk()->assertViewHas('targetKalori', 2704)->assertSee('of 2,704 Kcal');
        $this->get(route('kesehatan.rekomendasi'))->assertOk()
            ->assertViewHas('kebutuhanKalori', 2704)->assertSee('Target 2,704 kkal/hari (aktivitas berat)');
        // Rekomendasi dihitung otomatis oleh sistem, tidak lagi disimpan sebagai histori
        $this->assertSame(0, RekomendasiMenu::count());

        // Ganti aktivitas lewat biodata: target di kedua halaman ikut berubah tanpa log fisik baru
        $this->post(route('biodata.store'), ['jenis_kelamin' => 'Laki-laki', 'tanggal_lahir' => now()->subYears(20)->subDay()->toDateString(), 'aktivitas_harian' => 'ringan']);
        $this->get(route('kesehatan.index'))->assertViewHas('targetKalori', 2155);
        $this->get(route('kesehatan.rekomendasi'))->assertViewHas('kebutuhanKalori', 2155);

        $this->post(route('biodata.store'), ['aktivitas_harian' => 'ekstrem'])->assertSessionHasErrors('aktivitas_harian');
    }

    public function test_biodata_mahasiswa_disimpan_tanpa_menduplikasi_log_fisik(): void
    {
        $mhs = $this->user('mahasiswa');
        $this->assertSame(url('/biodata'), route('biodata.index'));
        $this->assertSame(route('biodata.index'), route('biodata.create'));

        $this->actingAs($mhs)->get(route('biodata.create'))->assertOk()
            ->assertSee('Identitas Mahasiswa')->assertSee('Parameter Fisik')->assertSee('1.375x')->assertSee('1.725x')
            ->assertSee('Estimasi Target Kalori')->assertSee('Alergi &amp; Pantangan', false)->assertSee('anggaran_makan')
            ->assertSee(route('kesehatan.create'))->assertSee('Isi TB &amp; BB Sekarang', false);

        $biodata = [
            'tanggal_lahir' => now()->subYears(21)->subDay()->toDateString(), 'jenis_kelamin' => 'Perempuan',
            'aktivitas_harian' => 'ringan', 'alergi' => 'Kacang, Udang', 'anggaran_makan' => 30000, 'riwayat_penyakit' => 'Maag',
        ];
        $this->post(route('biodata.store'), $biodata)->assertRedirect(route('biodata.index'))->assertSessionHasNoErrors();

        // Belum ada record: dibuat record biodata awal tanpa pengukuran fisik
        $awal = DataKesehatan::sole();
        $this->assertEquals(0, $awal->tinggi_badan);
        $this->assertEquals(0, $awal->berat_badan);
        $this->assertSame(21, (int) $awal->umur);
        $this->assertSame('perempuan', $awal->gender);
        $this->assertSame(now('Asia/Jakarta')->toDateString(), \Carbon\Carbon::parse($awal->tanggal_input)->toDateString());

        // Record biodata awal tidak tampil di riwayat/grafik, profil dianggap belum lengkap
        $this->get(route('kesehatan.index'))->assertOk()
            ->assertViewHas('riwayat', fn ($r) => $r->isEmpty())
            ->assertViewHas('riwayatGrafik', fn ($r) => $r->isEmpty())
            ->assertViewHas('profilBelumLengkap', true);
        // ...dan tidak ikut dianalisis di dashboard ahli gizi
        $gizi = $this->user('ahli_gizi');
        $this->actingAs($gizi)->get(route('gizi.dashboard'))->assertSee('Data belum cukup untuk dianalisis.');

        // Simpan ulang biodata: record yang sama diperbarui
        $this->actingAs($mhs)->post(route('biodata.store'), ['aktivitas_harian' => 'sedang'] + $biodata);
        $this->assertSame(1, DataKesehatan::count());
        $this->assertSame('sedang', DataKesehatan::sole()->aktivitas_harian);

        // Halaman input menampilkan banner biodata aktif; log fisik baru mewarisi biodata
        $this->get(route('kesehatan.create'))->assertOk()->assertSee('Biodata aktif')->assertSee('Kacang, Udang')
            ->assertSee('sarapan_kkal')->assertSee('energi_harian')->assertSee(route('biodata.create'));
        $this->travel(1)->minutes();
        $this->post(route('kesehatan.store'), [
            'tinggi_badan' => 160, 'berat_badan' => 55, 'sarapan_kkal' => 400, 'siang_kkal' => 600, 'malam_kkal' => 500,
            'energi_harian' => 7, 'catatan' => 'Jalan pagi',
        ])->assertRedirect(route('kesehatan.index'));

        $log = DataKesehatan::where('berat_badan', '>', 0)->sole();
        $this->assertSame(1500, (int) $log->kalori_harian);
        $this->assertSame(7, (int) $log->energi_harian);
        $this->assertSame('Kacang, Udang', $log->alergi);
        $this->assertSame('perempuan', $log->gender);
        $this->assertSame('sedang', $log->aktivitas_harian);
        $this->assertSame(30000, (int) $log->anggaran_makan);
        $this->assertSame('Maag', $log->riwayat_penyakit);
        $this->assertSame(21, (int) $log->umur);

        $this->get(route('kesehatan.index'))->assertViewHas('riwayat', fn ($r) => $r->count() === 1)
            ->assertViewHas('profilBelumLengkap', false);
        $this->get(route('biodata.index'))->assertSee('160')->assertSee('55')->assertSee('Catat TB &amp; BB Baru', false);

        // Ubah biodata setelah ada log: log terbaru diperbarui, tidak ada log fisik baru
        $this->travel(1)->minutes();
        $this->post(route('biodata.store'), ['alergi' => 'Telur'] + $biodata);
        $this->assertSame(2, DataKesehatan::count());
        $this->assertSame('Telur', $log->fresh()->alergi);
        $this->assertEquals(55, $log->fresh()->berat_badan);

        // Log berikutnya cukup BB saja: TB diwarisi dari log fisik terakhir
        $this->post(route('kesehatan.store'), ['berat_badan' => 54])->assertSessionHasNoErrors();
        $this->assertEquals(160, DataKesehatan::latest('id')->first()->tinggi_badan);
        $this->assertSame('Telur', DataKesehatan::latest('id')->first()->alergi);

        $this->post(route('biodata.store'), ['tanggal_lahir' => now()->addDay()->toDateString()])->assertSessionHasErrors('tanggal_lahir');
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

    public function test_hanya_ahli_gizi_yang_menunggu_verifikasi_admin(): void
    {
        // Alur verifikasi akun kantin oleh Ahli Gizi sudah dihapus
        $this->assertFalse(Route::has('gizi.kantin.index'));
        $this->assertFalse(Route::has('gizi.kantin.verifikasi'));
        $this->assertFileDoesNotExist(resource_path('views/Gizi/akun_kantin.blade.php'));
        $this->actingAs($this->user('ahli_gizi'))->get('/gizi/akun-kantin')->assertNotFound();
        $this->get(route('gizi.dashboard'))->assertDontSee('Akun Kantin');
        auth()->logout();

        // Kantin langsung terverifikasi dan masuk ke dashboard kantin
        $this->post('/register', ['name' => 'Kantin Baru', 'email' => 'kantin.baru@example.test', 'password' => 'password123', 'role' => 'kantin'])
            ->assertRedirect(route('kantin.dashboard'));
        $kantin = User::where('email', 'kantin.baru@example.test')->sole();
        $this->assertAuthenticatedAs($kantin);
        $this->assertSame('Terverifikasi', $kantin->status_verifikasi);
        $this->assertSame('Aktif', $kantin->status_akun);
        $this->post('/logout');
        $this->post('/login', ['email' => $kantin->email, 'password' => 'password123', 'role' => 'kantin'])->assertRedirect(route('kantin.dashboard'));
        $this->post('/logout');

        // Mahasiswa juga langsung aktif dan diarahkan ke input kesehatan
        $this->post('/register', ['name' => 'Mhs Baru', 'email' => 'mhs.baru@example.test', 'password' => 'password123', 'role' => 'mahasiswa'])
            ->assertRedirect(route('kesehatan.create'));
        $this->assertSame('Terverifikasi', User::where('email', 'mhs.baru@example.test')->value('status_verifikasi'));
        $this->post('/logout');

        // Ahli gizi menunggu verifikasi Admin
        $this->post('/register', ['name' => 'Gizi Baru', 'email' => 'gizi.baru@example.test', 'password' => 'password123', 'role' => 'ahli_gizi'])
            ->assertRedirect(route('login.role', 'ahli_gizi'))
            ->assertSessionHas('success', fn ($pesan) => str_contains($pesan, 'menunggu verifikasi Admin'));
        $this->assertGuest();
        $gizi = User::where('email', 'gizi.baru@example.test')->sole();
        $this->assertSame('Menunggu Verifikasi', $gizi->status_verifikasi);

        $login = ['email' => $gizi->email, 'password' => 'password123', 'role' => 'ahli_gizi'];
        $this->post('/login', $login)->assertSessionHasErrors(['email' => 'Akun belum terverifikasi atau dinonaktifkan. Hubungi Admin.']);
        $this->assertGuest();

        // Admin memverifikasi lewat Manajemen Akun
        $this->actingAs($this->user('admin'))->put(route('admin.akun.update', $gizi->id), [
            'name' => $gizi->name, 'email' => $gizi->email, 'role' => 'ahli_gizi',
            'status_akun' => 'Aktif', 'status_verifikasi' => 'Terverifikasi',
        ])->assertSessionHasNoErrors();
        auth()->logout();
        $this->post('/login', $login)->assertRedirect(route('gizi.dashboard'));
        $this->post('/logout');

        // Akun yang dinonaktifkan Admin mendapat pesan umum yang sama
        $kantin->forceFill(['status_akun' => 'Nonaktif'])->save();
        $this->post('/login', ['email' => $kantin->email, 'password' => 'password123', 'role' => 'kantin'])
            ->assertSessionHasErrors(['email' => 'Akun belum terverifikasi atau dinonaktifkan. Hubungi Admin.']);
    }

    public function test_admin_crud_menu_kantin_dengan_foto(): void
    {
        Storage::fake('public');
        $isi = ['nama_menu' => 'Gado-gado', 'nama_kantin' => 'Kantin Pusat', 'lokasi_kantin' => 'Gedung A',
            'kategori' => 'makanan', 'kalori' => 400, 'nilai_gizi' => 'Protein 15g', 'harga' => 12000, 'deskripsi' => 'Sayur rebus saus kacang'];

        // Selain admin tidak bisa memakai route CRUD admin
        $this->actingAs($this->user('kantin'))->post(route('admin.menu.store'), $isi)->assertRedirect(route('kantin.dashboard'));
        $this->assertSame(0, MenuKantin::count());

        $admin = $this->user('admin');
        $this->actingAs($admin)->get(route('admin.menu.index'))->assertOk()
            ->assertSee('+ Tambah Menu Kantin')->assertSee('enctype="multipart/form-data"', false)
            ->assertSee(route('admin.menu.store'))->assertSee(route('admin.menu.index'));

        $this->post(route('admin.menu.store'), ['foto' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')] + $isi)
            ->assertSessionHasErrors('foto');
        $this->post(route('admin.menu.store'), ['nama_menu' => ''] + $isi)->assertSessionHasErrors('nama_menu');

        // create() dipakai agar tes tidak butuh ekstensi GD
        $this->post(route('admin.menu.store'), ['foto' => UploadedFile::fake()->create('a.jpg', 10, 'image/jpeg')] + $isi)
            ->assertRedirect(route('admin.menu.index'))->assertSessionHasNoErrors();
        $menu = MenuKantin::sole();
        $this->assertSame('Menunggu Verifikasi', $menu->status_verifikasi);
        $this->assertSame('Kantin Pusat', $menu->nama_kantin);
        $this->assertStringStartsWith('menu/', $menu->foto);
        Storage::disk('public')->assertExists($menu->foto);

        $this->get(route('admin.menu.index'))->assertSee('Gado-gado')->assertSee('storage/'.$menu->foto)
            ->assertSee(route('admin.menu.update', $menu->id))->assertSee(route('admin.menu.destroy', $menu->id))
            ->assertSee('Edit')->assertSee('Hapus');

        // Menu yang sudah diverifikasi lalu diubah Admin kembali menunggu verifikasi; foto lama diganti
        $menu->forceFill(['status_verifikasi' => 'Terverifikasi', 'tanggal_verifikasi' => now()->toDateString()])->save();
        $fotoLama = $menu->foto;
        $this->put(route('admin.menu.update', $menu->id), ['nama_menu' => 'Gado-gado Spesial', 'harga' => 15000,
            'foto' => UploadedFile::fake()->create('b.png', 10, 'image/png')] + $isi)
            ->assertRedirect(route('admin.menu.index'))->assertSessionHasNoErrors();
        $menu->refresh();
        $this->assertSame('Gado-gado Spesial', $menu->nama_menu);
        $this->assertEquals(15000, $menu->harga);
        $this->assertSame('Menunggu Verifikasi', $menu->status_verifikasi);
        $this->assertNull($menu->tanggal_verifikasi);
        $this->assertNotSame($fotoLama, $menu->foto);
        Storage::disk('public')->assertMissing($fotoLama);
        Storage::disk('public')->assertExists($menu->foto);

        // Ubah tanpa foto baru: foto tetap; hapus_foto menghapusnya
        $this->put(route('admin.menu.update', $menu->id), $isi);
        $this->assertSame($menu->foto, $menu->fresh()->foto);
        $fotoSekarang = $menu->foto;
        $this->put(route('admin.menu.update', $menu->id), ['hapus_foto' => 1] + $isi);
        $this->assertNull($menu->fresh()->foto);
        Storage::disk('public')->assertMissing($fotoSekarang);

        // Menu menunggu verifikasi muncul untuk Ahli Gizi
        $this->actingAs($this->user('ahli_gizi'))->get(route('gizi.menu.index'))->assertSee('Gado-gado');

        $this->actingAs($admin)->put(route('admin.menu.update', $menu->id), ['foto' => UploadedFile::fake()->create('c.webp', 10, 'image/webp')] + $isi);
        $fotoAkhir = $menu->fresh()->foto;
        $this->delete(route('admin.menu.destroy', $menu->id))->assertRedirect(route('admin.menu.index'));
        $this->assertModelMissing($menu);
        Storage::disk('public')->assertMissing($fotoAkhir);
        $this->delete(route('admin.menu.destroy', 999))->assertNotFound();
    }

    public function test_dashboard_gizi_rekomendasi_otomatis_dan_tombol_progres(): void
    {
        $this->assertFalse(Route::has('gizi.rekomendasi.store'));
        $gizi = $this->user('ahli_gizi');
        [$klien, $lain] = [$this->user('mahasiswa'), $this->user('mahasiswa')];
        foreach ([$klien, $lain] as $mhs) {
            DataKesehatan::create(['user_id' => $mhs->id, 'tinggi_badan' => 165, 'berat_badan' => 55, 'tanggal_input' => now()->toDateString(), 'alergi' => 'Udang']);
        }
        // Record biodata awal (berat 0) tidak ikut rata-rata IMT
        DataKesehatan::create(['user_id' => $this->user('mahasiswa')->id, 'tinggi_badan' => 0, 'berat_badan' => 0, 'tanggal_input' => now()->toDateString()]);

        $jadwal = JadwalKonsultasi::create(['ahli_gizi_id' => $gizi->id, 'tanggal' => now()->addDay()->toDateString(),
            'jam_mulai' => '09:00:00', 'jam_selesai' => '09:45:00', 'availability' => 'Dipesan']);
        SesiKonsultasi::create(['jadwal_id' => $jadwal->id, 'mahasiswa_id' => $klien->id, 'tanggal' => $jadwal->tanggal, 'jadwal' => $jadwal->jam_mulai, 'status' => 'Terjadwal']);
        MenuKantin::create(['nama_menu' => 'Baru', 'kategori' => 'makanan', 'kalori' => 300, 'harga' => 8000, 'status_verifikasi' => 'Menunggu Verifikasi']);

        $this->actingAs($gizi)->get(route('gizi.dashboard'))->assertOk()
            ->assertViewHas('insight', fn ($i) => $i['jumlah'] === 2 && $i['rataImt'] == 20.2)
            ->assertViewHas('menuMenunggu', 1)
            ->assertSee('2 mahasiswa')->assertSee('Verifikasi Menu Kantin')->assertSee('Jadwal Konsultasi')->assertSee('Edukasi Gizi')
            ->assertSee('Daftar Rekam Kesehatan Mahasiswa')->assertSee('cariMahasiswa')
            ->assertSee('chartStatusGizi')->assertSee('chartTrenImt')->assertSee('chartAktivitas')
            ->assertSee(route('gizi.progres', $klien->id))->assertDontSee(route('gizi.progres', $lain->id))
            ->assertDontSee('Beri Rekomendasi')->assertDontSee('Edit Rekomendasi');
        $this->get(route('gizi.progres', $klien->id))->assertOk();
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
