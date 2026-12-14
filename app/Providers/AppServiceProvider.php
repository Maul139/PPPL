<?php

namespace App\Providers;

use App\Models\Notifikasi;
use App\Support\Pengingat;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Notifikasi in-app mahasiswa (FR7): setiap halaman yang memakai layout membuat pengingat yang
        // jatuh tempo (tanpa scheduler) lalu mengirim jumlah belum dibaca untuk ikon lonceng.
        View::composer('layouts.app', function ($view) {
            $user = Auth::user();
            if ($user?->role !== 'mahasiswa') {
                return;
            }

            Pengingat::simpanSebagaiNotifikasi($user);
            $view->with('notifBelumDibaca', Notifikasi::where('user_id', $user->id)->belumDibaca()->count());
        });
    }
}
