<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NutriCare - Personal Health & Nutrition Ecosystem</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                    },
                    colors: {
                        nutri: {
                            beige: '#EFD1A9',
                            cream: '#F6E4CA',
                            green: '#305048',
                            dark: '#1F3A33',
                            canvas: '#F1EEEE',
                        }
                    }
                }
            }
        }
    </script>
</head>
<body class="font-sans bg-nutri-canvas text-stone-800 antialiased selection:bg-nutri-green selection:text-white min-h-screen flex flex-col justify-between">

    <!-- Top Navigation -->
    <header class="w-full bg-nutri-beige/90 border-b border-amber-900/10">
        <div class="max-w-5xl mx-auto px-6 py-4 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-nutri-green rounded-2xl flex items-center justify-center text-white shadow-sm">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M12 2L4 5v6.09c0 5.05 3.41 9.76 8 10.91 4.59-1.15 8-5.86 8-10.91V5l-8-3zm-1 14.5c-2.2-.5-3.5-2.3-3.5-4.5 2.2.5 3.5 2.3 3.5 4.5zm2 0c0-2.2 1.3-4 3.5-4.5 0 2.2-1.3 4-3.5 4.5z"/>
                    </svg>
                </div>
                <div>
                    <span class="text-base font-extrabold tracking-wide text-nutri-green block leading-none">NUTRICARE</span>
                    <span class="text-[10px] font-bold text-stone-700 tracking-wider uppercase">Campus Health System</span>
                </div>
            </div>

            <a href="{{ route('pilihrole') }}"
               class="inline-flex items-center gap-2 px-5 py-2.5 bg-nutri-green hover:bg-nutri-dark text-white font-bold text-xs rounded-xl shadow-sm transition">
                <span>Masuk Akun</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                </svg>
            </a>
        </div>
    </header>

    <!-- Main Hero Section -->
    <main class="w-full max-w-5xl mx-auto px-6 py-10 my-auto">
        <div class="bg-white rounded-3xl border border-stone-200/80 p-8 sm:p-14 text-center shadow-lg shadow-stone-200/60 relative overflow-hidden">

            <!-- Aksentuasi Lembut -->
            <div class="absolute -top-24 -left-24 w-64 h-64 bg-nutri-beige/40 rounded-full blur-3xl pointer-events-none"></div>
            <div class="absolute -bottom-24 -right-24 w-64 h-64 bg-nutri-green/10 rounded-full blur-3xl pointer-events-none"></div>

            <!-- Hero Badge -->
            <div class="inline-flex items-center gap-2 px-4 py-1.5 bg-nutri-cream border border-amber-900/15 text-nutri-green rounded-full text-xs font-bold mb-6">
                <span class="w-2 h-2 rounded-full bg-nutri-green"></span>
                Platform Monitoring Kesehatan Kampus
            </div>

            <!-- Heading -->
            <h1 class="text-3xl sm:text-5xl font-extrabold text-stone-900 tracking-tight leading-tight max-w-3xl mx-auto">
                Pantau Kesehatan &amp; Rekomendasi Gizi Personal Mahasiswa
            </h1>

            <p class="text-sm sm:text-base text-stone-600 font-normal max-w-2xl mx-auto mt-4 leading-relaxed">
                Kelola Indeks Massa Tubuh (IMT), dapatkan masukan menu harian dari Ahli Gizi terlisensi, dan pantau nutrisi menu kantin kampus secara terukur.
            </p>

            <!-- Call To Action -->
            <div class="mt-8 flex flex-col sm:flex-row items-center justify-center gap-3">
                <a href="{{ route('pilihrole') }}"
                   class="w-full sm:w-auto px-9 py-3.5 bg-nutri-green hover:bg-nutri-dark text-white font-bold text-xs tracking-wider uppercase rounded-xl shadow-md transition">
                    Mulai Sekarang
                </a>
            </div>

            <!-- Highlights Grid (3 Kartu Lengkap) -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mt-12 pt-10 border-t border-stone-200/70 text-left">
                <div class="p-5 rounded-2xl bg-nutri-canvas/70 border border-stone-200/70">
                    <div class="w-9 h-9 rounded-xl bg-nutri-beige text-nutri-green flex items-center justify-center mb-3">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                        </svg>
                    </div>
                    <h4 class="text-xs font-extrabold text-stone-900">Pelacakan Kalori &amp; IMT</h4>
                    <p class="text-[11px] text-stone-600 mt-1 leading-relaxed">Visualisasi tren berat badan, asupan kalori, dan indeks massa tubuh otomatis.</p>
                </div>

                <div class="p-5 rounded-2xl bg-nutri-canvas/70 border border-stone-200/70">
                    <div class="w-9 h-9 rounded-xl bg-nutri-beige text-nutri-green flex items-center justify-center mb-3">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <h4 class="text-xs font-extrabold text-stone-900">Rekomendasi Ahli Gizi</h4>
                    <p class="text-[11px] text-stone-600 mt-1 leading-relaxed">Konsultasi dan saran menu harian langsung dari pakar gizi kampus.</p>
                </div>

                <div class="p-5 rounded-2xl bg-nutri-canvas/70 border border-stone-200/70">
                    <div class="w-9 h-9 rounded-xl bg-nutri-beige text-nutri-green flex items-center justify-center mb-3">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h18v4H3V3zm2 4h14v12a2 2 0 01-2 2H7a2 2 0 01-2-2V7z"/>
                        </svg>
                    </div>
                    <h4 class="text-xs font-extrabold text-stone-900">Katalog Menu Kantin</h4>
                    <p class="text-[11px] text-stone-600 mt-1 leading-relaxed">Informasi kandungan kalori, nilai gizi, dan harga setiap porsi menu kantin.</p>
                </div>
            </div>

        </div>
    </main>

    <!-- Footer -->
    <footer class="w-full max-w-5xl mx-auto px-6 py-5 text-center">
        <p class="text-xs text-stone-500 font-medium">&copy; 2026 NutriCare Ecosystem. Designed for Campus Wellness.</p>
    </footer>

</body>
</html>
