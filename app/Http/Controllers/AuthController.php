<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\LogAudit;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showRoleLogin($role)
    {
        abort_unless(in_array($role, ['mahasiswa', 'ahli_gizi', 'admin'], true), 404);

        return view('Auth.loginrole', compact('role'));
    }

    public function showRoleRegister($role)
    {
        abort_unless(in_array($role, ['mahasiswa', 'ahli_gizi'], true), 404);

        return view('Auth.registerrole', compact('role'));
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
            'role' => ['sometimes', 'required', 'in:mahasiswa,ahli_gizi,admin'],
        ]);

        if (Auth::attempt($credentials)) {
            if (! Auth::user()->bolehMasuk()) {
                Auth::logout();

                return back()->withErrors([
                    'email' => 'Akun belum terverifikasi atau dinonaktifkan. Hubungi Admin.',
                ])->onlyInput('email');
            }

            $request->session()->regenerate();

            $user = Auth::user();
            LogAudit::catat($user->id, 'login');

            if ($user->role === 'mahasiswa') {
                return redirect()->route('kesehatan.index');
            } elseif ($user->role === 'ahli_gizi') {
                return redirect()->route('gizi.dashboard');
            } elseif ($user->role === 'admin') {
                return redirect()->route('admin.dashboard');
            }

            return redirect('/');
        }

        return back()->withErrors([
            'email' => 'Email, password, atau peran akun tidak sesuai.',
        ])->onlyInput('email');
    }

    public function register(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:6',
            'role'     => 'required|in:mahasiswa,ahli_gizi',
        ]);

        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
            'role'     => $request->role,
            'peran'    => ucwords(str_replace('_', ' ', $request->role)),
        ]);

        // Akun ahli gizi harus diverifikasi admin sebelum bisa dipakai
        if ($user->role === 'ahli_gizi') {
            $user->forceFill(['status_verifikasi' => 'Menunggu Verifikasi'])->save();

            return redirect()->route('login.role', 'ahli_gizi')
                ->with('success', 'Registrasi berhasil. Tunggu verifikasi admin sebelum login.');
        }

        Auth::login($user);

        return redirect()->route('kesehatan.create');
    }

    public function logout(Request $request)
    {
        if (Auth::check()) {
            LogAudit::catat(Auth::id(), 'logout');
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landing');
    }
}
