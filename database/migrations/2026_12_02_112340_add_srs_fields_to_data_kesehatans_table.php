<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('data_kesehatans')) {
            Schema::table('data_kesehatans', function (Blueprint $table) {
                $kolom = [
                    'tempat_lahir'     => fn () => $table->string('tempat_lahir', 100)->nullable(),
                    'tanggal_lahir'    => fn () => $table->date('tanggal_lahir')->nullable(),
                    'umur'             => fn () => $table->integer('umur')->nullable(),
                    'riwayat_penyakit' => fn () => $table->text('riwayat_penyakit')->nullable(),
                    'anggaran_makan'   => fn () => $table->integer('anggaran_makan')->nullable(),
                    'kalori_harian'    => fn () => $table->integer('kalori_harian')->nullable(),
                    'energi_harian'    => fn () => $table->integer('energi_harian')->nullable(),
                    'sarapan_kkal'     => fn () => $table->integer('sarapan_kkal')->nullable(),
                    'siang_kkal'       => fn () => $table->integer('siang_kkal')->nullable(),
                    'malam_kkal'       => fn () => $table->integer('malam_kkal')->nullable(),
                    'karbo_gram'       => fn () => $table->integer('karbo_gram')->nullable(),
                    'protein_gram'     => fn () => $table->integer('protein_gram')->nullable(),
                    'lemak_gram'       => fn () => $table->integer('lemak_gram')->nullable(),
                ];

                foreach ($kolom as $nama => $definisi) {
                    if (! Schema::hasColumn('data_kesehatans', $nama)) {
                        $definisi();
                    }
                }
            });
        }
    }

    public function down(): void
    {
        //
    }
};
