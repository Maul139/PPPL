<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('konten_dilihats', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('konten_id')->constrained('konten_edukasis')->cascadeOnDelete();
            $table->primary(['user_id', 'konten_id']);
        });

        Schema::create('laporan_bantuans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('fitur');
            $table->string('status')->default('Terbuka');
            $table->timestamps();
        });

        Schema::create('pesan_bantuans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laporan_id')->constrained('laporan_bantuans')->cascadeOnDelete();
            $table->foreignId('pengirim_id')->constrained('users')->cascadeOnDelete();
            $table->text('isi');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesan_bantuans');
        Schema::dropIfExists('laporan_bantuans');
        Schema::dropIfExists('konten_dilihats');
    }
};
