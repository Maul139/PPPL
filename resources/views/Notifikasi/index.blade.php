@extends('layouts.app')
@section('judul', 'Sistem Notifikasi & Pengingat')

@section('isi')
@php
    // [CATATAN BELAJAR] Ambil variabel $pengaturan yang dikirim oleh NotifikasiController@index
    $daftarPengingat = $pengaturan ?? $notifikasis ?? collect();
@endphp

<div class="space-y-4">
    <!-- 1. NOTIFIKASI (isi angka di lonceng) -->
    @php $notifikasi = \App\Support\Pengingat::untuk(Auth::user()); @endphp
    <section class="card space-y-2">
        <h3 class="text-xs font-extrabold uppercase tracking-wider text-stone-800">Notifikasi ({{ count($notifikasi) }})</h3>
        @forelse($notifikasi as $pesan)
            @php
                $tujuan = match(true) {
                    str_starts_with($pesan, 'Konsultasi') => route('konsultasi.index'),
                    str_starts_with($pesan, 'Konten edukasi') => route('edukasi.index'),
                    str_starts_with($pesan, 'Perbarui') => route('kesehatan.create'),
                    default => route('kesehatan.rekomendasi'),
                };
            @endphp
            <a href="{{ $tujuan }}" class="block rounded-2xl border border-amber-900/15 p-3.5 text-xs font-extrabold text-stone-900" style="background-color: #F6E4CA;">
                {{ $pesan }} →
            </a>
        @empty
            <p class="text-[11px] text-stone-500">Tidak ada notifikasi baru.</p>
        @endforelse
    </section>

    <!-- 2. FORM TAMBAH PENGINGAT JADWAL (Sesuai NotifikasiController@store) -->
    <section class="card space-y-3">
        <div>
            <h3 class="text-xs font-extrabold uppercase tracking-wider text-stone-800">Atur Pengingat Jadwal</h3>
            <p class="text-[11px] text-stone-500">Klik tombol preset cepat di bawah atau ketik nama pengingat Anda sendiri.</p>
        </div>

        <!-- Tombol Preset Cepat -->
        <div class="flex flex-wrap gap-2">
            <button type="button" onclick="isiPreset('Jadwal Sarapan Sehat', '07:00')"
                    class="px-3 py-1.5 rounded-full text-[11px] font-bold border border-amber-900/15 hover:opacity-90 transition"
                    style="background-color: #EFD1A9; color: #305048;">
                + Sarapan (07:00)
            </button>
            <button type="button" onclick="isiPreset('Jadwal Makan Siang', '12:30')"
                    class="px-3 py-1.5 rounded-full text-[11px] font-bold border border-amber-900/15 hover:opacity-90 transition"
                    style="background-color: #EFD1A9; color: #305048;">
                + Makan Siang (12:30)
            </button>
            <button type="button" onclick="isiPreset('Jadwal Makan Malam', '19:00')"
                    class="px-3 py-1.5 rounded-full text-[11px] font-bold border border-amber-900/15 hover:opacity-90 transition"
                    style="background-color: #EFD1A9; color: #305048;">
                + Makan Malam (19:00)
            </button>
            <button type="button" onclick="isiPreset('Update Data Kesehatan', '20:30')"
                    class="px-3 py-1.5 rounded-full text-[11px] font-bold bg-stone-200/80 text-stone-700 hover:bg-stone-300/70 transition">
                + Update Kesehatan (20:30)
            </button>
        </div>

        <form action="{{ route('notifikasi.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 pt-1">
            @csrf
            <div class="sm:col-span-7">
                <input type="text" id="presetJenisPengingat" name="jenis_pengingat"
                       value="{{ old('jenis_pengingat') }}" maxlength="100" required
                       placeholder="Jenis / nama pengingat (misal: Jadwal Makan Siang)" class="input">
            </div>
            <div class="sm:col-span-3">
                <input type="time" id="presetWaktu" name="waktu"
                       value="{{ old('waktu', '12:00') }}" required class="input">
            </div>
            <div class="sm:col-span-2">
                <button type="submit" class="btn w-full h-full">Simpan</button>
            </div>
        </form>
    </section>

    <!-- 3. DAFTAR PENGINGAT TERSIMPAN ($pengaturan) -->
    <section class="card space-y-3">
        <div class="flex items-center justify-between">
            <h3 class="text-xs font-extrabold uppercase tracking-wider text-stone-800">Daftar Pengingat Anda</h3>
            <span class="text-[11px] font-bold text-stone-400">{{ $daftarPengingat->count() }} Pengingat</span>
        </div>

        <div class="space-y-2.5">
            @forelse($daftarPengingat as $notif)
                @php
                    $namaPengingat = $notif->jenis_pengingat ?? 'Pengingat Kesehatan';
                    $waktu = $notif->waktu ? substr($notif->waktu, 0, 5) : '-';
                    $metode = $notif->metode ?? 'Pop-up';
                    $aktif = ($notif->status ?? 'Aktif') === 'Aktif';

                    $lower = strtolower($namaPengingat);
                    $targetUrl = match(true) {
                        str_contains($lower, 'konsultasi') => route('konsultasi.index'),
                        str_contains($lower, 'kesehatan') || str_contains($lower, 'berat') || str_contains($lower, 'kalori') => route('kesehatan.create'),
                        default => route('kesehatan.rekomendasi'),
                    };
                @endphp

                <div class="rounded-2xl border border-stone-200/80 p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 {{ $aktif ? 'bg-white' : 'bg-stone-100/70 opacity-70' }}">
                    <div class="flex items-center gap-3">
                        <div class="px-3 py-2 rounded-xl text-center shrink-0 font-extrabold text-xs text-white"
                             style="background-color: {{ $aktif ? '#305048' : '#9CA3AF' }};">
                            {{ $waktu }}
                        </div>
                        <div>
                            <span class="text-[10px] font-extrabold uppercase tracking-wider" style="color: #305048;">
                                Notifikasi {{ $metode }}
                            </span>
                            <h4 class="text-xs font-extrabold text-stone-900">{{ $namaPengingat }}</h4>
                            <a href="{{ $targetUrl }}" class="text-[11px] font-bold hover:underline" style="color: #305048;">
                                Buka Halaman Terkait →
                            </a>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2">
                        <form action="{{ route('notifikasi.toggle', $notif->id) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <button type="submit"
                                    class="px-3 py-1.5 rounded-xl text-[11px] font-bold border transition {{ $aktif ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-white border-stone-200 text-stone-600' }}">
                                {{ $aktif ? 'Aktif' : 'Nonaktif' }}
                            </button>
                        </form>

                        <form action="{{ route('notifikasi.destroy', $notif->id) }}" method="POST" onsubmit="return confirm('Hapus pengingat ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="px-3 py-1.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-600 text-[11px] font-bold hover:bg-rose-100">
                                Hapus
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="py-6 text-center text-stone-400 bg-stone-50 rounded-2xl">
                    Belum ada pengingat khusus. Gunakan tombol preset di atas untuk menambahkan jadwal makan atau update kesehatan.
                </div>
            @endforelse
        </div>
    </section>
</div>

<script>
    function isiPreset(jenisPengingat, waktu) {
        document.getElementById('presetJenisPengingat').value = jenisPengingat;
        document.getElementById('presetWaktu').value = waktu;
    }
</script>
@endsection
