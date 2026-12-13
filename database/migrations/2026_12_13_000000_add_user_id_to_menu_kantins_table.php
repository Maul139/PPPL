<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menu_kantins', function (Blueprint $table) {
            // Akun kantin pemilik menu. Menu lama tanpa pemilik tetap tampil, tetapi tidak bisa diubah akun kantin mana pun
            $table->foreignId('user_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('menu_kantins', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });
    }
};
