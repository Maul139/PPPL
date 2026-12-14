<?php

namespace App\Http\Controllers;

use App\Models\LogAudit;
use App\Models\SesiKonsultasi;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

// FR10 Manajemen Akun. Control object di sequence diagram FR10: "Kelola Akun Pengguna".
// Admin membuat, mengubah, menonaktifkan, dan menghapus akun. "Catat Log Aktivitas" ada di middleware CatatAktivitas.
class AkunController extends Controller
{
    private const PERAN = ['mahasiswa' => 'Mahasiswa', 'ahli_gizi' => 'Ahli Gizi', 'admin' => 'Admin', 'kantin' => 'Pihak Kantin',];

    public function index(Request $request)
    {
        $cari = strtolower((string) $request->query('cari'));
        $users = User::when($cari !== '', fn ($q) => $q->where(fn ($w) => $w
                ->whereRaw('lower(name) like ?', ["%$cari%"])
                ->orWhereRaw('lower(email) like ?', ["%$cari%"])))
            ->orderBy('name')->paginate(20)->withQueryString();

        return view('Admin.akun', ['users' => $users, 'peran' => self::PERAN]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules() + ['password' => 'required|string|min:6']);

        // Akun buatan admin langsung aktif dan terverifikasi
        User::create($data + ['peran' => self::PERAN[$data['role']]]);

        return back()->with('success', 'Akun berhasil dibuat.');
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate($this->rules($user) + [
            'status_akun' => 'required|in:Aktif,Nonaktif',
            'status_verifikasi' => 'required|in:Terverifikasi,Menunggu Verifikasi',
            'password' => 'nullable|string|min:6',
        ]);

        if ($user->is(Auth::user()) && ($data['role'] !== 'admin' || $data['status_akun'] !== 'Aktif' || $data['status_verifikasi'] !== 'Terverifikasi')) {
            return back()->withErrors(['akun' => 'Kamu tidak bisa menurunkan atau menonaktifkan akunmu sendiri.']);
        }

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->forceFill($data + ['peran' => self::PERAN[$data['role']]])->save();

        return back()->with('success', 'Akun berhasil diperbarui.');
    }

    public function destroy(User $user)
    {
        if ($user->is(Auth::user())) {
            return back()->withErrors(['akun' => 'Kamu tidak bisa menghapus akunmu sendiri.']);
        }

        // Menghapus akun ikut menghapus datanya, jadi akun berriwayat cukup dinonaktifkan
        $punyaRiwayat = LogAudit::where('user_id', $user->id)->exists()
            || SesiKonsultasi::where('mahasiswa_id', $user->id)
                ->orWhereHas('slot', fn ($q) => $q->where('ahli_gizi_id', $user->id))->exists();

        if ($punyaRiwayat) {
            return back()->withErrors(['akun' => 'Akun ini punya riwayat aktivitas. Nonaktifkan saja agar riwayat tidak hilang.']);
        }

        $user->delete();

        return back()->with('success', 'Akun berhasil dihapus.');
    }

    private function rules(?User $user = null): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'role' => 'required|in:mahasiswa,ahli_gizi,admin,kantin',
        ];
    }
}
