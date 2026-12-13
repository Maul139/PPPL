<?php

namespace Database\Seeders;

use App\Models\CatatanKonsultasi;
use App\Models\DataKesehatan;
use App\Models\JadwalKonsultasi;
use App\Models\KontenEdukasi;
use App\Models\LogAudit;
use App\Models\MenuKantin;
use App\Models\PesanKonsultasi;
use App\Models\RekomendasiMenu;
use App\Models\SesiKonsultasi;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/**
 * Data demo untuk seluruh fitur. Aman dijalankan berulang:
 *   php artisan db:seed --class=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(UserSeeder::class);

        $utama = User::where('email', 'mahasiswa@gmail.com')->firstOrFail();
        $gizi = User::where('email', 'gizi@gmail.com')->firstOrFail();
        $admin = User::where('email', 'admin@gmail.com')->firstOrFail();

        $mahasiswa = [$utama->id => ['tinggi' => 160, 'berat' => 55, 'gender' => 'perempuan', 'lahir' => 2004, 'alergi' => 'Udang', 'anggaran' => 30000, 'suka' => 'Rendah gula']];
        foreach ($this->mahasiswaTambahan() as $i => $m) {
            $user = User::updateOrCreate(['email' => "mahasiswa{$i}@gmail.com"], [
                'name' => $m['nama'],
                'password' => Hash::make('password123'),
                'role' => 'mahasiswa',
                'peran' => 'Mahasiswa',
            ]);
            $mahasiswa[$user->id] = $m;
        }

        $this->dataKesehatan($mahasiswa);
        $this->menuKantin();
        $this->riwayatRekomendasi($utama);
        $this->edukasi($gizi, $utama);
        $this->pengingatDanLog($utama, $admin);
        $this->giziTambahan($utama);
        $this->kantinTambahan();
        $this->pemilikMenu();
        $this->call(FotoMenuSeeder::class);
    }

    private function buatAkun(string $email, string $nama, string $role, string $peran): User
    {
        return User::updateOrCreate(['email' => $email], [
            'name' => $nama,
            'password' => Hash::make('password123'),
            'role' => $role,
            'peran' => $peran,
        ]);
    }

    // Tinggi dan berat dipilih agar keempat status gizi (Kurus, Normal, Gemuk, Obesitas) muncul di dashboard
    private function mahasiswaTambahan(): array
    {
        return [
            2 => ['nama' => 'Aisyah Putri', 'tinggi' => 170, 'berat' => 52, 'gender' => 'perempuan', 'lahir' => 2003, 'alergi' => null, 'anggaran' => 25000, 'suka' => 'Ayam'],
            3 => ['nama' => 'Bagas Pratama', 'tinggi' => 172, 'berat' => 63, 'gender' => 'laki_laki', 'lahir' => 2004, 'alergi' => 'Kacang', 'anggaran' => 20000, 'suka' => 'Sayur'],
            4 => ['nama' => 'Citra Lestari', 'tinggi' => 160, 'berat' => 54, 'gender' => 'perempuan', 'lahir' => 2005, 'alergi' => null, 'anggaran' => 30000, 'suka' => 'Ikan'],
            5 => ['nama' => 'Dimas Nugroho', 'tinggi' => 170, 'berat' => 80, 'gender' => 'laki_laki', 'lahir' => 2003, 'alergi' => 'Udang, Kacang', 'anggaran' => 35000, 'suka' => 'Nasi'],
            6 => ['nama' => 'Eka Wulandari', 'tinggi' => 158, 'berat' => 75, 'gender' => 'perempuan', 'lahir' => 2004, 'alergi' => null, 'anggaran' => 20000, 'suka' => 'Tempe'],
            7 => ['nama' => 'Fajar Ramadhan', 'tinggi' => 175, 'berat' => 71, 'gender' => 'laki_laki', 'lahir' => 2002, 'alergi' => null, 'anggaran' => 40000, 'suka' => 'Daging'],
            8 => ['nama' => 'Gita Maharani', 'tinggi' => 165, 'berat' => 49, 'gender' => 'perempuan', 'lahir' => 2005, 'alergi' => 'Susu', 'anggaran' => 15000, 'suka' => 'Buah'],
            9 => ['nama' => 'Hendra Saputra', 'tinggi' => 168, 'berat' => 92, 'gender' => 'laki_laki', 'lahir' => 2003, 'alergi' => null, 'anggaran' => 25000, 'suka' => 'Mie'],
        ];
    }

    // 3 sampai 6 pengukuran per mahasiswa, tiap 3 minggu, berat bergeser pelan supaya tren IMT terbentuk
    private function dataKesehatan(array $mahasiswa): void
    {
        $kolom = array_flip(Schema::getColumnListing('data_kesehatans'));
        $n = 0;

        foreach ($mahasiswa as $userId => $m) {
            $jumlah = 3 + ($n++ % 4);
            for ($k = 0; $k < $jumlah; $k++) {
                $tanggal = now('Asia/Jakarta')->subDays(($jumlah - 1 - $k) * 21)->toDateString();
                $kalori = 1700 + ($userId % 5) * 150;
                $baris = [
                    'user_id' => $userId,
                    'tanggal' => $tanggal,
                    'tanggal_input' => $tanggal,
                    'tanggal_lahir' => $m['lahir'].'-06-15',
                    'umur' => (int) now()->format('Y') - $m['lahir'],
                    'gender' => $m['gender'],
                    'tinggi_badan' => $m['tinggi'],
                    'berat_badan' => $m['berat'] + ($k - $jumlah + 1) * 0.5,
                    'alergi' => $m['alergi'],
                    'preferensi_makanan' => $m['suka'],
                    'anggaran_makan' => $m['anggaran'],
                    'aktivitas_harian' => ['ringan', 'sedang', 'berat'][$userId % 3],
                    'kalori_harian' => $kalori,
                    'sarapan_kkal' => (int) ($kalori * 0.25),
                    'siang_kkal' => (int) ($kalori * 0.45),
                    'malam_kkal' => (int) ($kalori * 0.30),
                    'energi_harian' => 5 + ($k + $userId) % 5,
                ];

                DataKesehatan::unguarded(fn () => DataKesehatan::updateOrCreate(
                    ['user_id' => $userId, 'tanggal_input' => $tanggal],
                    array_intersect_key($baris, $kolom),
                ));
            }
        }
    }

    // Campuran terverifikasi, menunggu, dan ditolak; beberapa memuat bahan alergen untuk uji filter
    private function menuKantin(): void
    {
        $menu = [
            ['Nasi Ayam Bakar Dada', 'makanan', 450, 18000, 'Protein 35g, Karbo 45g, Lemak 12g', 'Dada ayam bakar tanpa kulit dengan nasi putih dan lalapan.', 'Terverifikasi', 'Tinggi protein, cocok untuk pemulihan energi.'],
            ['Gado-Gado Telur', 'makanan', 320, 14000, 'Serat 12g, Protein 14g', 'Sayur rebus, telur, dan lontong.', 'Terverifikasi', 'Kaya serat, bumbu kacang sebaiknya dipisah.'],
            ['Nasi Merah Ayam Panggang', 'makanan', 520, 16000, 'Protein 30g, Karbo 60g, Serat 6g', 'Nasi merah dengan ayam panggang dan tumis sayur.', 'Terverifikasi', 'Karbohidrat kompleks, indeks glikemik rendah.'],
            ['Pecel Sayur Tempe', 'makanan', 350, 12000, 'Serat 10g, Protein 15g', 'Sayur rebus dan tempe dengan bumbu kacang.', 'Terverifikasi', 'Murah dan bergizi, hati-hati bagi yang alergi kacang.'],
            ['Udang Saus Padang', 'makanan', 480, 22000, 'Protein 28g, Karbo 40g', 'Udang saus padang dengan nasi.', 'Terverifikasi', 'Protein baik, mengandung udang.'],
            ['Jus Alpukat Tanpa Gula', 'minuman', 180, 10000, 'Lemak sehat 14g, Serat 5g', 'Alpukat segar tanpa tambahan gula.', 'Terverifikasi', 'Lemak tak jenuh, tanpa gula tambahan.'],
            ['Es Teh Tawar', 'minuman', 5, 3000, 'Tanpa gula', 'Teh tawar dingin.', 'Terverifikasi', 'Pilihan minuman rendah kalori.'],
            ['Salad Buah Yoghurt', 'camilan', 150, 9000, 'Serat 4g, Protein 6g', 'Buah potong dengan yoghurt plain.', 'Terverifikasi', 'Camilan segar, mengandung susu.'],
            ['Mie Goreng Spesial', 'makanan', 650, 15000, 'Karbo 85g, Lemak 25g', 'Mie goreng dengan telur dan sawi.', 'Menunggu Verifikasi', null],
            ['Gorengan Campur', 'camilan', 400, 5000, 'Lemak 30g', 'Tahu, tempe, dan bakwan goreng.', 'Ditolak', 'Terlalu banyak minyak. Kurangi porsi dan gunakan minyak baru.'],
        ];

        foreach ($menu as $i => [$nama, $kategori, $kalori, $harga, $gizi, $deskripsi, $status, $ulasan]) {
            MenuKantin::updateOrCreate(['nama_menu' => $nama], [
                'kategori' => $kategori,
                'kalori' => $kalori,
                'harga' => $harga,
                'nilai_gizi' => $gizi,
                'deskripsi' => $deskripsi,
                'nama_kantin' => $i % 2 === 0 ? 'Kantin Pusat ITS' : 'Kantin Sistem Informasi',
                'lokasi_kantin' => 'Kampus ITS Sukolilo',
                'status_verifikasi' => $status,
                'tanggal_verifikasi' => $status === 'Menunggu Verifikasi' ? null : now()->subDays($i)->toDateString(),
                'ulasan_gizi' => $ulasan,
            ]);
        }
    }

    // Histori rekomendasi menu (FR-41) untuk mahasiswa utama: tiga menu terverifikasi pada tiga hari berbeda
    private function riwayatRekomendasi(User $mahasiswa): void
    {
        foreach (['Nasi Merah Ayam Panggang' => 1, 'Pecel Sayur Tempe' => 3, 'Jus Alpukat Tanpa Gula' => 6] as $nama => $hariLalu) {
            $menu = MenuKantin::where('nama_menu', $nama)->firstOrFail();
            RekomendasiMenu::updateOrCreate(
                ['mahasiswa_id' => $mahasiswa->id, 'menu_id' => $menu->id, 'tanggal_pembuatan' => now('Asia/Jakarta')->subDays($hariLalu)->toDateString()],
                ['kebutuhan_kalori' => 1900, 'nilai_gizi' => $menu->nilai_gizi, 'estimasi_biaya' => $menu->harga, 'kesesuaian_alergi' => 'Bebas dari: Udang', 'kesesuaian_preferensi' => 'Rendah gula'],
            );
        }
    }

    private function slot(User $gizi, int $hari, string $mulai, string $selesai, string $status, ?string $tautan = null): JadwalKonsultasi
    {
        return JadwalKonsultasi::updateOrCreate(
            ['ahli_gizi_id' => $gizi->id, 'tanggal' => now('Asia/Jakarta')->addDays($hari)->toDateString(), 'jam_mulai' => $mulai],
            ['jam_selesai' => $selesai, 'availability' => $status, 'tautan' => $tautan],
        );
    }

    // gizi2@ dan gizi3@gmail.com: slot sendiri, dan mahasiswa utama punya sesi dengan tiap ahli gizi
    private function giziTambahan(User $mahasiswa): void
    {
        $profil = [
            2 => ['Rina Kusuma, S.Gz', 'Terjadwal', 1, '14:00:00', '14:45:00'],
            3 => ['Budi Santoso, S.Gz', 'Selesai', -2, '11:00:00', '11:45:00'],
        ];

        foreach ($profil as $i => [$nama, $status, $hari, $mulai, $selesai]) {
            $gizi = $this->buatAkun("gizi{$i}@gmail.com", "Ahli Gizi {$nama}", 'ahli_gizi', 'Ahli Gizi');

            // Beberapa slot terbuka dalam seminggu ke depan, jamnya berbeda dari ahli gizi lain
            $this->slot($gizi, 2, $i === 2 ? '09:00:00' : '15:30:00', $i === 2 ? '09:45:00' : '16:15:00', 'Tersedia');
            $this->slot($gizi, 3, '13:30:00', '14:15:00', 'Tersedia', 'https://meet.google.com/demo-nutricare');
            $this->slot($gizi, 4, $i === 2 ? '10:30:00' : '08:00:00', $i === 2 ? '11:15:00' : '08:45:00', 'Tersedia');
            $this->slot($gizi, 6, '14:00:00', '14:45:00', 'Tersedia', 'https://meet.google.com/demo-nutricare');

            $jadwal = $this->slot($gizi, $hari, $mulai, $selesai, 'Dipesan');
            $sesi = SesiKonsultasi::updateOrCreate(['jadwal_id' => $jadwal->id], [
                'mahasiswa_id' => $mahasiswa->id, 'tanggal' => $jadwal->tanggal, 'jadwal' => $jadwal->jam_mulai, 'media' => 'Online', 'status' => $status,
            ]);
            // Sesi ini pernah diisi mahasiswa lain pada versi seeder sebelumnya; hapus obrolan yang bukan milik dua pihak sesi
            PesanKonsultasi::where('sesi_id', $sesi->id)->whereNotIn('pengirim_id', [$mahasiswa->id, $gizi->id])->delete();
            PesanKonsultasi::firstOrCreate(['sesi_id' => $sesi->id, 'pengirim_id' => $mahasiswa->id, 'isi' => 'Halo, saya ingin konsultasi soal pola makan saya.']);
            PesanKonsultasi::firstOrCreate(['sesi_id' => $sesi->id, 'pengirim_id' => $gizi->id, 'isi' => 'Halo, silakan ceritakan keluhan dan kebiasaan makanmu.']);

            if ($status === 'Selesai') {
                CatatanKonsultasi::firstOrCreate(['konsultasi_id' => $sesi->id], [
                    'tanggal' => $jadwal->tanggal,
                    'isi_catatan' => 'Asupan serat rendah, aktivitas fisik kurang.',
                    'rekomendasi' => 'Tambah sayur di tiap makan, kurangi gorengan dan minuman manis, jalan kaki 30 menit per hari.',
                ]);
            }

            KontenEdukasi::updateOrCreate(['judul' => "Tips Gizi dari Ahli Gizi {$nama}"], [
                'ahli_gizi_id' => $gizi->id,
                'isi' => 'Perbanyak air putih, sayur, dan buah. Batasi minuman manis dan makanan digoreng.',
                'jenis' => 'Artikel',
                'status' => 'Terbit',
                'tanggal_publikasi' => now('Asia/Jakarta')->subDays($i)->toDateString(),
            ]);
        }
    }

    // Menu demo dimiliki akun kantin sesuai nama stannya
    private function pemilikMenu(): void
    {
        foreach (['Kantin Pusat ITS' => 'kantin@gmail.com', 'Kantin Sistem Informasi' => 'kantin2@gmail.com', 'Kantin Teknik Kimia' => 'kantin3@gmail.com'] as $stan => $email) {
            MenuKantin::where('nama_kantin', $stan)->update(['user_id' => User::where('email', $email)->value('id')]);
        }
    }

    // kantin2@ dan kantin3@gmail.com: menu tambahan atas nama stan masing-masing
    private function kantinTambahan(): void
    {
        $this->buatAkun('kantin2@gmail.com', 'Pengelola Kantin Sistem Informasi', 'kantin', 'Pihak Kantin');
        $this->buatAkun('kantin3@gmail.com', 'Pengelola Kantin Teknik Kimia', 'kantin', 'Pihak Kantin');

        $menu = [
            ['Soto Ayam Bening', 'makanan', 300, 13000, 'Protein 22g, Karbo 30g', 'Soto ayam kuah bening dengan telur.', 'Terverifikasi', 'Kuah bening rendah lemak.'],
            ['Pepes Ikan Kembung', 'makanan', 380, 17000, 'Protein 30g, Omega-3', 'Ikan kembung bumbu kuning dibungkus daun pisang.', 'Terverifikasi', 'Sumber omega-3 yang baik.'],
            ['Smoothie Pisang Susu', 'minuman', 220, 11000, 'Protein 8g, Kalsium', 'Pisang dan susu segar tanpa gula tambahan.', 'Menunggu Verifikasi', null],
            ['Kentang Rebus Keju', 'camilan', 250, 8000, 'Karbo 35g, Lemak 8g', 'Kentang rebus dengan parutan keju.', 'Menunggu Verifikasi', null],
            ['Nasi Goreng Kecap Jumbo', 'makanan', 720, 16000, 'Karbo 100g, Lemak 28g', 'Nasi goreng porsi besar dengan kecap manis.', 'Ditolak', 'Kalori terlalu tinggi dan gula berlebih, kecilkan porsi.'],
        ];

        foreach ($menu as $i => [$nama, $kategori, $kalori, $harga, $gizi, $deskripsi, $status, $ulasan]) {
            MenuKantin::updateOrCreate(['nama_menu' => $nama], [
                'kategori' => $kategori,
                'kalori' => $kalori,
                'harga' => $harga,
                'nilai_gizi' => $gizi,
                'deskripsi' => $deskripsi,
                'nama_kantin' => 'Kantin Teknik Kimia',
                'lokasi_kantin' => 'Kampus ITS Sukolilo',
                'status_verifikasi' => $status,
                'tanggal_verifikasi' => $status === 'Menunggu Verifikasi' ? null : now()->subDays($i + 1)->toDateString(),
                'ulasan_gizi' => $ulasan,
            ]);
        }
    }

    private function edukasi(User $gizi, User $mahasiswa): void
    {
        $konten = [
            ['5 Tips Sarapan Sehat untuk Mahasiswa', 'Artikel', 'Terbit', now()->subDays(5), 'Sarapan membantu fokus kuliah. Pilih karbohidrat kompleks, protein, dan buah.'],
            ['Mengatur Porsi Karbohidrat Saat Kuliah', 'Infografis', 'Terbit', now(), 'Gunakan prinsip isi piringku: setengah piring sayur dan buah, seperempat karbohidrat, seperempat lauk.'],
            ['Jajan Sehat di Kantin Kampus', 'Video', 'Terbit', now()->addWeek(), 'Konten terjadwal: cara membaca nilai gizi menu kantin.'],
            ['Draft: Mengenal Alergi Makanan', 'Artikel', 'Draft', null, 'Masih disusun.'],
        ];

        $tersimpan = null;
        foreach ($konten as [$judul, $jenis, $status, $tanggal, $isi]) {
            $item = KontenEdukasi::updateOrCreate(['judul' => $judul], [
                'ahli_gizi_id' => $gizi->id,
                'isi' => $isi,
                'jenis' => $jenis,
                'status' => $status,
                'tanggal_publikasi' => $tanggal?->toDateString(),
            ]);
            $tersimpan ??= $item;
        }

        DB::table('konten_tersimpans')->insertOrIgnore(['user_id' => $mahasiswa->id, 'konten_id' => $tersimpan->id]);
    }

    private function pengingatDanLog(User $mahasiswa, User $admin): void
    {
        foreach ([['Pengingat Sarapan', '07:00:00'], ['Pengingat Makan Siang', '12:00:00'], ['Pengingat Minum Air', '15:00:00']] as [$jenis, $waktu]) {
            DB::table('pengaturan_notifikasis')->updateOrInsert(
                ['user_id' => $mahasiswa->id, 'jenis_pengingat' => $jenis],
                ['waktu' => $waktu, 'metode' => 'Pop-up', 'status' => 'Aktif', 'created_at' => now(), 'updated_at' => now()],
            );
        }

        foreach ([[$mahasiswa, 0], [$mahasiswa, 2], [$admin, 1]] as [$user, $hari]) {
            LogAudit::firstOrCreate([
                'user_id' => $user->id,
                'aktivitas' => 'login',
                'waktu' => now('Asia/Jakarta')->subDays($hari)->setTime(8, 0),
            ]);
        }
    }
}
