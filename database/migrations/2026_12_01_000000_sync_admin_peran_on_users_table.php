<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->where('role', 'admin')->update(['peran' => 'Admin']);
    }

    // Nilai peran lama memang salah, jadi tidak dikembalikan
    public function down(): void {}
};
