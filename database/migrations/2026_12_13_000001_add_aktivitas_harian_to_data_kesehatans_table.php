<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('data_kesehatans', 'aktivitas_harian')) {
            return;
        }

        // Form sudah mengirim aktivitas_harian, tetapi kolomnya belum ada sehingga pilihan mahasiswa terbuang
        Schema::table('data_kesehatans', function (Blueprint $table) {
            $table->string('aktivitas_harian', 20)->nullable();
        });

        // Isi dari kolom lama gaya_hidup jika diawali ringan/sedang/berat, mis. "Sedang (Olahraga 2x seminggu)"
        foreach (['ringan', 'sedang', 'berat'] as $tingkat) {
            DB::table('data_kesehatans')->whereNull('aktivitas_harian')
                ->whereRaw('LOWER(gaya_hidup) LIKE ?', [$tingkat.'%'])
                ->update(['aktivitas_harian' => $tingkat]);
        }
    }

    public function down(): void
    {
        Schema::table('data_kesehatans', function (Blueprint $table) {
            $table->dropColumn('aktivitas_harian');
        });
    }
};
