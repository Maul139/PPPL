<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('account:reset-password {email}', function () {
    $user = \App\Models\User::where('email', $this->argument('email'))->first();

    if (! $user) {
        $this->error('Akun tidak ditemukan.');
        return 1;
    }

    $password = $this->secret('Password baru (minimal 6 karakter)');
    $confirmation = $this->secret('Ulangi password baru');

    $validator = \Illuminate\Support\Facades\Validator::make([
        'password' => $password,
        'password_confirmation' => $confirmation,
    ], ['password' => 'required|string|min:6|confirmed']);

    if ($validator->fails()) {
        $this->error('Password harus minimal 6 karakter dan kedua isian harus sama.');
        return 1;
    }

    $user->password = $password;
    $user->setRememberToken(\Illuminate\Support\Str::random(60));
    $user->save();

    $this->info('Password berhasil diubah.');
    return 0;
})->purpose('Ubah password akun melalui terminal tanpa email');
