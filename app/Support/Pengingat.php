<?php

namespace App\Support;

use App\Models\DataKesehatan;
use App\Models\KontenEdukasi;
use App\Models\PengaturanNotifikasi;
use App\Models\SesiKonsultasi;
use App\Models\User;

class Pengingat
{
    // shortcut: pengingat hanya tampil di dalam aplikasi, tambah push/email + scheduler jika harus terkirim saat aplikasi tertutup
    public static function untuk(User $user): array
    {
        $kini = now('Asia/Jakarta');
        $pesan = [];

        // Konsultasi paling atas supaya tidak tertutup guliran di dashboard
        SesiKonsultasi::tutupYangLewat();
        foreach (SesiKonsultasi::where('mahasiswa_id', $user->id)->where('status', 'Terjadwal')
            ->whereDate('tanggal', '>=', $kini->toDateString())
            ->whereDate('tanggal', '<=', $kini->copy()->addDay()->toDateString())
            ->orderBy('tanggal')->orderBy('jadwal')->get() as $sesi) {
            $pesan[] = 'Konsultasi pada '.$sesi->tanggal.' pukul '.substr($sesi->jadwal, 0, 5);
        }

        foreach (PengaturanNotifikasi::where('user_id', $user->id)->where('status', 'Aktif')
            ->where('waktu', '<=', $kini->format('H:i:s'))->orderBy('waktu')->get() as $item) {
            $pesan[] = $item->jenis_pengingat.' (pukul '.substr($item->waktu, 0, 5).')';
        }

        $terakhir = DataKesehatan::where('user_id', $user->id)->max('tanggal_input');
        if (! $terakhir || $terakhir < $kini->copy()->subDays(7)->toDateString()) {
            $pesan[] = 'Perbarui data kesehatanmu.';
        }

        foreach (KontenEdukasi::belumDilihat($user)->latest('tanggal_publikasi')->get() as $konten) {
            $pesan[] = 'Konten edukasi baru: '.$konten->judul;
        }

        return $pesan;
    }
}
