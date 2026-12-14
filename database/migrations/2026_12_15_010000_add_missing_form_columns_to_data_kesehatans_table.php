<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Isian form yang selama ini terbuang karena kolomnya tidak ada.
    // hasColumn: database bersama bisa saja sudah punya kolomnya
    public function up(): void
    {
        foreach (['aktivitas_harian', 'catatan'] as $kolom) {
            if (! Schema::hasColumn('data_kesehatans', $kolom)) {
                Schema::table('data_kesehatans', fn (Blueprint $table) => $table->string($kolom, 500)->nullable());
            }
        }
    }

    public function down(): void
    {
        Schema::table('data_kesehatans', fn (Blueprint $table) => $table->dropColumn(['aktivitas_harian', 'catatan']));
    }
};
