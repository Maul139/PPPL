<?php

namespace App\Http\Controllers;

use App\Models\MenuKantin;
use App\Models\LogAudit;

// Fitur pendukung admin: log audit aktivitas dan daftar menu kantin (lihat saja).
// Statistik FR11 ada di StatistikController, manajemen akun FR10 ada di AkunController.
class AdminController extends Controller
{
    public function log()
    {
        $logs = LogAudit::with('user')->orderByDesc('waktu')->orderByDesc('id')->paginate(30);

        return view('Admin.log', compact('logs'));
    }

    public function menu()
    {
        $menus = MenuKantin::orderBy('created_at', 'desc')->get();

        return view('Admin.menu', compact('menus'));
    }
}
