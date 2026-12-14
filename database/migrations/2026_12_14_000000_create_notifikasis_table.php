<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Notifikasi in-app mahasiswa (FR7). Tanpa push, FCM, atau email.
        Schema::create('notifikasis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('jenis', 50);
            $table->string('judul');
            $table->text('pesan');
            $table->string('url')->nullable();
            // Penanda pengingat otomatis agar tidak dobel di hari yang sama; null untuk notifikasi dari aksi
            $table->string('kunci')->nullable();
            $table->timestamp('dibaca_pada')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'kunci']);
            $table->index(['user_id', 'dibaca_pada']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifikasis');
    }
};
