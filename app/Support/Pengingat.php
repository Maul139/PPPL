<?php

namespace App\Support;

use App\Models\DataKesehatan;
use App\Models\Notifikasi;
use App\Models\PengaturanNotifikasi;
use App\Models\SesiKonsultasi;
use App\Models\User;

// FR7 Pengingat. Control object di sequence diagram FR7: "Deteksi & Kirim Pengingat", bersama NotifikasiController.
class Pengingat
{
    // shortcut: pengingat hanya tampil di dalam aplikasi, tambah push/email + scheduler jika harus terkirim saat aplikasi tertutup
    public static function untuk(User $user): array
    {
        return array_column(self::jatuhTempo($user), 'teks');
    }

    // Pengingat a-c disimpan sebagai notifikasi saat mahasiswa membuka aplikasi; kunci mencegah dobel di hari yang sama
    public static function simpanSebagaiNotifikasi(User $user): void
    {
        foreach (self::jatuhTempo($user) as $item) {
            Notifikasi::kirimSekali($user->id, $item['kunci'], $item['jenis'], $item['judul'], $item['pesan'], $item['url']);
        }
    }

    // Daftar pengingat yang jatuh tempo hari ini: waktu makan, sesi konsultasi H-1/H, dan update data kesehatan
    public static function jatuhTempo(User $user): array
    {
        $kini = now('Asia/Jakarta');
        $hariIni = $kini->toDateString();
        $daftar = [];

        foreach (PengaturanNotifikasi::where('user_id', $user->id)->where('status', 'Aktif')
            ->where('waktu', '<=', $kini->format('H:i:s'))->orderBy('waktu')->get() as $item) {
            $frekuensi = $item->frekuensi ?? 'setiap_hari';
            if ($frekuensi === 'hari_kerja' && $kini->isWeekend()) {
                continue;
            }

            // Sekali: hanya berlaku di hari pertama pengingat itu terkirim
            $kunci = 'pengingat:'.$item->id.($frekuensi === 'sekali' ? '' : ':'.$hariIni);
            if ($frekuensi === 'sekali' && Notifikasi::where('user_id', $user->id)->where('kunci', $kunci)
                ->where('created_at', '<', $kini->copy()->startOfDay()->setTimezone(config('app.timezone')))->exists()) {
                continue;
            }

            $jam = substr($item->waktu, 0, 5);
            $daftar[] = [
                'teks' => $item->jenis_pengingat.' (pukul '.$jam.')',
                'kunci' => $kunci,
                'jenis' => Notifikasi::PENGINGAT,
                'judul' => $item->jenis_pengingat,
                'pesan' => 'Pengingat terjadwal pukul '.$jam.' WIB ('.strtolower($item->labelFrekuensi()).').',
                'url' => $item->urlTujuan(),
            ];
        }

        $besok = $kini->copy()->addDay()->toDateString();
        foreach (SesiKonsultasi::with('slot.ahliGizi')->where('mahasiswa_id', $user->id)->where('status', 'Terjadwal')
            ->whereDate('tanggal', '>=', $hariIni)
            ->whereDate('tanggal', '<=', $besok)->get() as $sesi) {
            $jam = substr($sesi->jadwal, 0, 5);
            $hariH = \Carbon\Carbon::parse($sesi->tanggal)->toDateString() === $hariIni;
            $daftar[] = [
                'teks' => 'Konsultasi pada '.$sesi->tanggal.' pukul '.$jam,
                'kunci' => 'konsultasi:'.$sesi->id.':'.($hariH ? 'H' : 'H-1'),
                'jenis' => Notifikasi::PENGINGAT_KONSULTASI,
                'judul' => $hariH ? 'Konsultasi hari ini' : 'Konsultasi besok',
                'pesan' => 'Sesi dengan '.($sesi->slot?->ahliGizi?->name ?? 'ahli gizi').' pukul '.$jam.' WIB.',
                'url' => route('konsultasi.show', $sesi->id, false),
            ];
        }

        $terakhir = DataKesehatan::where('user_id', $user->id)->max('tanggal_input');
        if (! $terakhir || $terakhir < $kini->copy()->subDays(7)->toDateString()) {
            $daftar[] = [
                'teks' => 'Perbarui data kesehatanmu.',
                'kunci' => 'data:'.$hariIni,
                'jenis' => Notifikasi::PENGINGAT_DATA,
                'judul' => 'Perbarui data kesehatanmu',
                'pesan' => $terakhir
                    ? 'Data kesehatanmu terakhir diisi '.\Carbon\Carbon::parse($terakhir)->translatedFormat('d M Y').'. Isi lagi agar rekomendasi tetap akurat.'
                    : 'Kamu belum mengisi data kesehatan. Isi sekarang agar rekomendasi menu akurat.',
                'url' => route('kesehatan.create', [], false),
            ];
        }

        return $daftar;
    }
}
