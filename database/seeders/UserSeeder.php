<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(['email' => 'mahasiswa@gmail.com'], [
            'name' => 'Mahasiswa Test',
            'password' => Hash::make('password123'),
            'role' => 'mahasiswa',
            'peran' => 'Mahasiswa',
        ]);

        User::updateOrCreate(['email' => 'gizi@gmail.com'], [
            'name' => 'Ahli Gizi Test',
            'password' => Hash::make('password123'),
            'role' => 'ahli_gizi',
            'peran' => 'Ahli Gizi',
        ]);

        User::updateOrCreate(['email' => 'kantin@gmail.com'], [
            'name' => 'Pengelola Kantin ITS',
            'password' => Hash::make('password123'),
            'role' => 'kantin',
            'peran' => 'Pihak Kantin',
        ]);

        User::updateOrCreate(['email' => 'admin@gmail.com'], [
            'name' => 'Admin Sistem',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'peran' => 'Admin',
        ]);
    }
}
