<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DataKesehatanController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\GiziController;
use App\Http\Controllers\AkunController;
use App\Http\Controllers\KonsultasiController;
use App\Http\Controllers\EdukasiController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\KantinController;
use App\Http\Controllers\BantuanController;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return view('landing');
})->name('landing');

Route::get('/pilihrole', function () {
    return view('Auth.roleselect');
})->name('pilihrole');

// Nama 'login' dipakai middleware auth untuk mengarahkan tamu
Route::redirect('/login', '/pilihrole')->name('login');
Route::get('/login/{role}', [AuthController::class, 'showRoleLogin'])->name('login.role');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');

Route::get('/register/{role}', [AuthController::class, 'showRoleRegister'])->name('register.role');
Route::post('/register', [AuthController::class, 'register'])->name('register.post');

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');


/*
|--------------------------------------------------------------------------
| Protected Routes (Wajib Login & Disesuaikan Per Role)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'catat'])->group(function () {

    // Help, FAQ, dan Helpdesk untuk semua peran
    Route::middleware(['role:mahasiswa,ahli_gizi,admin,kantin'])->group(function () {
        Route::get('/bantuan', [BantuanController::class, 'index'])->name('bantuan.index');
        Route::post('/bantuan', [BantuanController::class, 'store'])->name('bantuan.store');
        Route::get('/bantuan/{id}', [BantuanController::class, 'show'])->whereNumber('id')->name('bantuan.show');
        Route::post('/bantuan/{id}/pesan', [BantuanController::class, 'kirimPesan'])->whereNumber('id')->name('bantuan.pesan');
        Route::patch('/bantuan/{id}/selesai', [BantuanController::class, 'selesai'])->whereNumber('id')->name('bantuan.selesai');
    });

    // Dipakai bersama mahasiswa dan ahli gizi
    Route::middleware(['role:mahasiswa,ahli_gizi'])->group(function () {
        Route::get('/konsultasi', [KonsultasiController::class, 'index'])->name('konsultasi.index');
        Route::get('/konsultasi/{id}', [KonsultasiController::class, 'show'])->whereNumber('id')->name('konsultasi.show');
        Route::post('/konsultasi/{id}/pesan', [KonsultasiController::class, 'kirimPesan'])->whereNumber('id')->name('konsultasi.pesan');
        Route::patch('/konsultasi/{id}/batal', [KonsultasiController::class, 'batal'])->whereNumber('id')->name('konsultasi.batal');
        Route::get('/edukasi', [EdukasiController::class, 'index'])->name('edukasi.index');
    });

    // Route khusus Mahasiswa
    Route::middleware(['role:mahasiswa'])->group(function () {

        Route::get('/kesehatan/biodata', [DataKesehatanController::class, 'biodata'])->name('kesehatan.biodata');
        Route::post('/kesehatan/biodata', [DataKesehatanController::class, 'storeBiodata'])->name('kesehatan.biodata.store');
        Route::get('/kesehatan/input', [DataKesehatanController::class, 'create'])->name('kesehatan.create');
        Route::post('/kesehatan/store', [DataKesehatanController::class, 'store'])->name('kesehatan.store');
        Route::get('/kesehatan/riwayat', [DataKesehatanController::class, 'index'])->name('kesehatan.index');
        Route::get('/kesehatan/kantin', [DataKesehatanController::class, 'kantin'])->name('kesehatan.kantin');

        Route::get('/kesehatan/{id}/edit', [DataKesehatanController::class, 'edit'])->whereNumber('id')->name('kesehatan.edit');
        Route::put('/kesehatan/{id}', [DataKesehatanController::class, 'update'])->whereNumber('id')->name('kesehatan.update');
        Route::delete('/kesehatan/{id}', [DataKesehatanController::class, 'destroy'])->whereNumber('id')->name('kesehatan.destroy');

        Route::get('/kesehatan/rekomendasi', [DataKesehatanController::class, 'rekomendasi'])->name('kesehatan.rekomendasi');

        Route::post('/konsultasi/jadwal/{id}/pesan-sesi', [KonsultasiController::class, 'booking'])->whereNumber('id')->name('konsultasi.booking');
        Route::post('/edukasi/{id}/simpan', [EdukasiController::class, 'simpan'])->whereNumber('id')->name('edukasi.simpan');

        Route::get('/pengingat', [NotifikasiController::class, 'index'])->name('notifikasi.index');
        Route::post('/pengingat', [NotifikasiController::class, 'store'])->name('notifikasi.store');
        Route::patch('/pengingat/{id}', [NotifikasiController::class, 'toggle'])->whereNumber('id')->name('notifikasi.toggle');
        Route::delete('/pengingat/{id}', [NotifikasiController::class, 'destroy'])->whereNumber('id')->name('notifikasi.destroy');
    });

    // Route khusus Ahli Gizi
    Route::middleware(['role:ahli_gizi'])->group(function () {
        Route::get('/gizi/dashboard', [GiziController::class, 'index'])->name('gizi.dashboard');
        Route::get('/gizi/mahasiswa/{id}', [GiziController::class, 'progres'])->whereNumber('id')->name('gizi.progres');

        Route::post('/konsultasi/jadwal', [KonsultasiController::class, 'storeJadwal'])->name('konsultasi.jadwal.store');
        Route::delete('/konsultasi/jadwal/{id}', [KonsultasiController::class, 'destroyJadwal'])->whereNumber('id')->name('konsultasi.jadwal.destroy');
        Route::post('/konsultasi/{id}/catatan', [KonsultasiController::class, 'catatan'])->whereNumber('id')->name('konsultasi.catatan');

        Route::post('/edukasi', [EdukasiController::class, 'store'])->name('edukasi.store');
        Route::put('/edukasi/{id}', [EdukasiController::class, 'update'])->whereNumber('id')->name('edukasi.update');
        Route::delete('/edukasi/{id}', [EdukasiController::class, 'destroy'])->whereNumber('id')->name('edukasi.destroy');

        Route::get('/gizi/menu-kantin', [GiziController::class, 'menuKantin'])->name('gizi.menu.index');
        Route::patch('/gizi/menu-kantin/{id}/verifikasi', [GiziController::class, 'verifikasiMenu'])->whereNumber('id')->name('gizi.menu.verifikasi');
    });

    // Route khusus Admin
    Route::middleware(['role:admin'])->group(function () {
        Route::get('/admin/dashboard', [AdminController::class, 'index'])->name('admin.dashboard');
        Route::get('/admin/akun', [AkunController::class, 'index'])->name('admin.akun.index');
        Route::post('/admin/akun', [AkunController::class, 'store'])->name('admin.akun.store');
        Route::put('/admin/akun/{user}', [AkunController::class, 'update'])->whereNumber('user')->name('admin.akun.update');
        Route::delete('/admin/akun/{user}', [AkunController::class, 'destroy'])->whereNumber('user')->name('admin.akun.destroy');
        Route::get('/admin/log', [AdminController::class, 'log'])->name('admin.log');
    });

    // Route khusus Pihak Kantin
    Route::middleware(['role:kantin'])->group(function () {
        Route::get('/kantin/dashboard', [KantinController::class, 'index'])->name('kantin.dashboard');
        Route::post('/kantin/menu/store', [KantinController::class, 'store'])->name('kantin.menu.store');
        Route::put('/kantin/menu/update/{id}', [KantinController::class, 'update'])->whereNumber('id')->name('kantin.menu.update');
        Route::delete('/kantin/menu/delete/{id}', [KantinController::class, 'destroy'])->whereNumber('id')->name('kantin.menu.destroy');
    });

});
