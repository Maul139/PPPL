<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rekomendasi_menus', function (Blueprint $table) {
            // Menu kantin yang direkomendasikan; satu baris per mahasiswa, menu, dan hari (FR-41)
            $table->foreignId('menu_id')->nullable()->constrained('menu_kantins')->cascadeOnDelete();
            $table->unique(['mahasiswa_id', 'menu_id', 'tanggal_pembuatan']);
        });
    }

    public function down(): void
    {
        Schema::table('rekomendasi_menus', function (Blueprint $table) {
            $table->dropUnique(['mahasiswa_id', 'menu_id', 'tanggal_pembuatan']);
            $table->dropConstrainedForeignId('menu_id');
        });
    }
};
