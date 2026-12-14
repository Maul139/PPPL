<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Frekuensi pengingat sesuai sequence diagram FR7: setiap_hari, hari_kerja, atau sekali
        Schema::table('pengaturan_notifikasis', function (Blueprint $table) {
            $table->string('frekuensi', 20)->default('setiap_hari');
        });
    }

    public function down(): void
    {
        Schema::table('pengaturan_notifikasis', function (Blueprint $table) {
            $table->dropColumn('frekuensi');
        });
    }
};
