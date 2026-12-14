<?php

use App\Models\MenuKantin;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    // Menu yang sudah ada dipasangkan ke akun kantinnya
    public function up(): void
    {
        MenuKantin::pasangPemilik();
    }

    public function down(): void {}
};
