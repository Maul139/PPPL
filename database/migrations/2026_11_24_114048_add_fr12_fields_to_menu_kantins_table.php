<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menu_kantins', function (Blueprint $table) {
            if (!Schema::hasColumn('menu_kantins', 'nama_kantin')) {
                $table->string('nama_kantin')->nullable()->after('nama_menu');
            }
            if (!Schema::hasColumn('menu_kantins', 'lokasi_kantin')) {
                $table->string('lokasi_kantin')->nullable()->after('nama_kantin');
            }
            if (!Schema::hasColumn('menu_kantins', 'nilai_gizi')) {
                $table->string('nilai_gizi')->nullable();
            }
            if (!Schema::hasColumn('menu_kantins', 'status_verifikasi')) {
                $table->string('status_verifikasi')->default('Menunggu Verifikasi');
            }
            if (!Schema::hasColumn('menu_kantins', 'tanggal_verifikasi')) {
                $table->date('tanggal_verifikasi')->nullable();
            }
            if (!Schema::hasColumn('menu_kantins', 'ulasan_gizi')) {
                $table->text('ulasan_gizi')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('menu_kantins', function (Blueprint $table) {
            $table->dropColumn([
                'nama_kantin',
                'lokasi_kantin',
                'nilai_gizi',
                'status_verifikasi',
                'tanggal_verifikasi',
                'ulasan_gizi',
            ]);
        });
    }
};
