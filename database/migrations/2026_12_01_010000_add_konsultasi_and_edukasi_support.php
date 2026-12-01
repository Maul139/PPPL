<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jadwal_konsultasis', function (Blueprint $table) {
            $table->string('tautan')->nullable(); // link video call
        });

        Schema::create('pesan_konsultasis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sesi_id')->constrained('sesi_konsultasis')->cascadeOnDelete();
            $table->foreignId('pengirim_id')->constrained('users')->cascadeOnDelete();
            $table->text('isi');
            $table->timestamps();
        });

        Schema::create('konten_tersimpans', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('konten_id')->constrained('konten_edukasis')->cascadeOnDelete();
            $table->primary(['user_id', 'konten_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('konten_tersimpans');
        Schema::dropIfExists('pesan_konsultasis');
        Schema::table('jadwal_konsultasis', fn (Blueprint $table) => $table->dropColumn('tautan'));
    }
};
