<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NutriCare - Pilih Peran</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body style="font-family: 'Plus Jakarta Sans', sans-serif; background-color: #F1EEEE;"
      class="text-stone-800 antialiased min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-sm bg-white rounded-3xl shadow-lg shadow-stone-200/70 px-8 py-12 text-center">

        <!-- Logo Perisai NUTRICARE -->
        <div class="w-20 h-20 rounded-3xl mx-auto mb-3 flex items-center justify-center" style="background-color: #305048;">
            <svg class="w-11 h-11 text-white" viewBox="0 0 24 24" fill="currentColor">
                <path d="M12 2L4 5v6.09c0 5.05 3.41 9.76 8 10.91 4.59-1.15 8-5.86 8-10.91V5l-8-3zm-1 14.5c-2.2-.5-3.5-2.3-3.5-4.5 2.2.5 3.5 2.3 3.5 4.5zm2 0c0-2.2 1.3-4 3.5-4.5 0 2.2-1.3 4-3.5 4.5z"/>
            </svg>
        </div>

        <h1 class="text-2xl font-extrabold tracking-wide" style="color: #305048;">NUTRICARE</h1>
        <p class="text-xs font-bold text-stone-800 mt-5 mb-5">Apakah kamu Mahasiswa atau Ahli gizi</p>

        <div class="space-y-3">
            <a href="{{ route('login.role', ['role' => 'mahasiswa']) }}"
               style="background-color: #305048;"
               class="block w-full py-3 rounded-xl text-white text-xs font-bold shadow-sm hover:opacity-95 transition">
                Mahasiswa
            </a>

            <a href="{{ route('login.role', ['role' => 'ahli_gizi']) }}"
               style="background-color: #305048;"
               class="block w-full py-3 rounded-xl text-white text-xs font-bold shadow-sm hover:opacity-95 transition">
                Ahli gizi
            </a>
        </div>

        <!-- Opsi Login Pengelola Sistem & Kantin -->
        <div class="mt-8 pt-5 border-t border-stone-100 space-y-2">
            <p class="text-[10px] font-semibold uppercase tracking-wider text-stone-400">Akses Pengelola</p>
            <div class="flex flex-col sm:flex-row items-center justify-center gap-2 text-[11px] font-bold">
                <a href="{{ route('login.role', ['role' => 'admin']) }}"
                   class="w-full sm:w-auto px-3.5 py-2 rounded-xl bg-stone-100 hover:bg-[#EFD1A9]/60 text-stone-700 hover:text-[#305048] transition">
                    Login sebagai Admin
                </a>
                <a href="{{ route('login.role', ['role' => 'kantin']) }}"
                   class="w-full sm:w-auto px-3.5 py-2 rounded-xl bg-stone-100 hover:bg-[#EFD1A9]/60 text-stone-700 hover:text-[#305048] transition">
                    Login sebagai Pihak Kantin
                </a>
            </div>
        </div>
    </div>
</body>
</html>
