<?php

namespace App\Http\Middleware;

use App\Models\LogAudit;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// FR10 Manajemen Akun. Control object di sequence diagram FR10: "Catat Log Aktivitas".
class CatatAktivitas
{
    // Mencatat setiap perubahan data yang berhasil oleh pengguna yang login
    public function handle(Request $request, Closure $next): Response
    {
        $userId = $request->user()?->id;
        $response = $next($request);

        $gagal = $response->getStatusCode() >= 400 || $request->session()->has('errors');

        if ($userId && ! $request->isMethodSafe() && ! $gagal) {
            LogAudit::catat($userId, trim($request->route()->getName().' '.implode(',', array_map(
                fn ($p) => is_object($p) ? $p->getKey() : $p, $request->route()->parameters()
            ))));
        }

        return $response;
    }
}
