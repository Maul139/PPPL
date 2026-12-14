<?php

namespace Database\Seeders;

use App\Models\MenuKantin;
use Illuminate\Database\Seeder;

/**
 * Menu contoh tambahan untuk menguji urutan rekomendasi (kalori, harga, alergi bervariasi), lalu pasang fotonya.
 * Hanya menambah menu yang namanya belum ada. Nilai kalori dan gizi adalah perkiraan.
 *   php artisan db:seed --class=MenuTambahanSeeder
 */
class MenuTambahanSeeder extends Seeder
{
    public function run(): void
    {
        $menu = [
            ['Ayam Geprek Nasi', 'makanan', 750, 17000, 'Protein 32g, Karbo 80g, Lemak 32g', 'Ayam goreng tepung dengan sambal dan nasi.'],
            ['Nasi Uduk Komplit', 'makanan', 680, 16000, 'Protein 22g, Karbo 85g, Lemak 26g', 'Nasi santan dengan ayam goreng, telur, dan sambal kacang.'],
            ['Sop Buntut', 'makanan', 560, 28000, 'Protein 38g, Karbo 30g, Lemak 30g', 'Kuah kaldu dengan buntut sapi dan nasi.'],
            ['Ketoprak', 'makanan', 430, 13000, 'Protein 14g, Karbo 60g, Serat 6g', 'Lontong, tahu, bihun, dan bumbu kacang.'],
            ['Bubur Ayam', 'makanan', 370, 11000, 'Protein 18g, Karbo 45g, Lemak 10g', 'Bubur nasi dengan ayam suwir.'],
            ['Roti Bakar Cokelat', 'camilan', 320, 10000, 'Protein 8g, Karbo 45g, Lemak 12g', 'Roti bakar dengan cokelat dan keju.'],
            ['Siomay Ikan', 'camilan', 260, 12000, 'Protein 14g, Karbo 25g, Lemak 10g', 'Siomay ikan dengan bumbu kacang.'],
            ['Susu Kedelai', 'minuman', 130, 6000, 'Protein 7g, Lemak 4g', 'Susu kedelai dingin, sedikit gula.'],
            ['Pisang Rebus', 'camilan', 110, 5000, 'Serat 3g, Karbo 28g', 'Pisang kepok rebus tanpa tambahan gula.'],
        ];

        foreach ($menu as [$nama, $kategori, $kalori, $harga, $gizi, $deskripsi]) {
            MenuKantin::firstOrCreate(['nama_menu' => $nama], [
                'kategori' => $kategori,
                'kalori' => $kalori,
                'harga' => $harga,
                'nilai_gizi' => $gizi,
                'deskripsi' => $deskripsi,
                'nama_kantin' => 'Kantin Pusat ITS',
                'lokasi_kantin' => 'Kampus ITS Sukolilo',
                'status_verifikasi' => 'Terverifikasi',
                'tanggal_verifikasi' => now('Asia/Jakarta')->toDateString(),
            ]);
        }

        // Catatan contoh ahli gizi; hanya mengisi yang masih kosong
        $catatan = [
            'Ayam Geprek Nasi' => 'Tinggi protein, tetapi gorengan dan kalorinya besar. Batasi bila sedang menurunkan berat.',
            'Nasi Uduk Komplit' => 'Padat energi karena santan. Cocok sebelum aktivitas berat, mengandung telur dan kacang.',
            'Sop Buntut' => 'Protein tinggi, lemaknya juga tinggi. Sisihkan lapisan minyak pada kuah.',
            'Ketoprak' => 'Cukup mengenyangkan dan berserat. Mengandung kacang.',
            'Bubur Ayam' => 'Mudah dicerna, cocok untuk sarapan. Kurangi kerupuk dan kecap.',
            'Roti Bakar Cokelat' => 'Camilan tinggi gula, sebaiknya sesekali. Mengandung gluten dan susu.',
            'Siomay Ikan' => 'Sumber protein ikan. Bumbu kacang secukupnya.',
            'Susu Kedelai' => 'Protein nabati, bebas laktosa. Pilih yang rendah gula.',
            'Pisang Rebus' => 'Camilan tinggi serat dan kalium tanpa minyak.',
        ];
        foreach ($catatan as $nama => $isi) {
            MenuKantin::where('nama_menu', $nama)->where('status_verifikasi', 'Terverifikasi')
                ->whereNull('ulasan_gizi')->update(['ulasan_gizi' => $isi]);
        }

        MenuKantin::pasangPemilik();
        $this->call(FotoMenuSeeder::class);
    }
}
