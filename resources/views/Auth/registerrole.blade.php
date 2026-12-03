<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NutriCare - Registrasi</title>

    {{-- [CATATAN BELAJAR] Muat & terapkan Plus Jakarta Sans untuk halaman standalone --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        html, body, input, button {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
    </style>
</head>
<body style="background-color: #F1EEEE;" class="min-h-screen flex items-center justify-center p-4 text-stone-800">
    <div class="w-full max-w-sm bg-white rounded-3xl shadow-lg shadow-stone-200/70 p-7 sm:p-8">

        <div class="flex items-center justify-between mb-8">
            <div class="flex items-center gap-2">
                <div class="w-7 h-7 rounded-lg flex items-center justify-center text-white" style="background-color: #305048;">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M12 2L4 5v6.09c0 5.05 3.41 9.76 8 10.91 4.59-1.15 8-5.86 8-10.91V5l-8-3zm-1 14.5c-2.2-.5-3.5-2.3-3.5-4.5 2.2.5 3.5 2.3 3.5 4.5zm2 0c0-2.2 1.3-4 3.5-4.5 0 2.2-1.3 4-3.5 4.5z"/>
                    </svg>
                </div>
                <span class="text-xs font-extrabold tracking-wider" style="color: #305048;">NUTRICARE</span>
            </div>

            <a href="{{ route('login.role', ['role' => $role]) }}" class="text-[11px] font-semibold text-stone-400 hover:text-stone-700">
                ← Kembali
            </a>
        </div>

        <h2 class="text-center font-extrabold text-stone-900 mb-6 text-base">
            {{ [
                'mahasiswa' => 'Daftar Sebagai Mahasiswa',
                'ahli_gizi' => 'Daftar Sebagai Ahli Gizi',
                'kantin'    => 'Daftar Sebagai Pihak Kantin',
            ][$role] ?? 'Registrasi Akun' }}
        </h2>

        @if($errors->any())
            <div class="bg-rose-100 border border-rose-300 text-rose-800 px-4 py-2.5 rounded-xl text-xs mb-4 font-medium">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('register.post') }}" method="POST" class="space-y-3.5">
            @csrf
            <input type="hidden" name="role" value="{{ $role }}">

            <div>
                <input type="text" name="name" value="{{ old('name') }}"
                       placeholder="{{ $role === 'ahli_gizi' ? 'Nama lengkap beserta gelar' : ($role === 'kantin' ? 'Nama Stan / Kantin' : 'Nama Lengkap') }}"
                       class="w-full bg-stone-200/80 text-stone-800 rounded-xl px-4 py-3 text-xs focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#305048]" required>
            </div>

            <div>
                <input type="email" name="email" value="{{ old('email') }}"
                       placeholder="Email"
                       class="w-full bg-stone-200/80 text-stone-800 rounded-xl px-4 py-3 text-xs focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#305048]" required>
            </div>

            <div>
                <input type="password" name="password" placeholder="Password (minimal 6 karakter)"
                       class="w-full bg-stone-200/80 text-stone-800 rounded-xl px-4 py-3 text-xs focus:outline-none focus:bg-white focus:ring-2 focus:ring-[#305048]" required>
            </div>

            <button type="submit" style="background-color: #305048;"
                    class="w-full hover:opacity-95 text-white font-bold py-3 rounded-xl text-xs transition shadow-sm mt-2">
                Sign up
            </button>
        </form>

        <div class="text-center mt-6">
            <p class="text-xs text-stone-500">
                Sudah punya akun?
                <a href="{{ route('login.role', ['role' => $role]) }}" class="font-bold hover:underline" style="color: #305048;">Log in</a>
            </p>
        </div>

    </div>
</body>
</html>
