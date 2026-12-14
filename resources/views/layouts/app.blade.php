<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NutriCare - @yield('judul')</title>

    {{-- [CATATAN BELAJAR 1: SUMBER FONT]
         Tiga baris <link> di bawah ini bertugas memuat font "Plus Jakarta Sans"
         dengan ketebalan Regular (400), Medium (500), SemiBold (600), Bold (700), dan ExtraBold (800). --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>

    {{-- [CATATAN BELAJAR 2: DAFTARKAN KE TAILWIND]
         Mengganti font default "font-sans" milik Tailwind menjadi Plus Jakarta Sans. --}}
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

    <style>
        {{-- [CATATAN BELAJAR 3: PAKSA KE SELURUH ELEMEN HTML & FORM]
             Memastikan seluruh teks, input, select, dan button langsung memakai Plus Jakarta Sans. --}}
        html, body, input, select, textarea, button {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }

        .input {
            width: 100%;
            background: #E5E7EB;
            border: 1px solid transparent;
            border-radius: 0.85rem;
            padding: 0.65rem 0.9rem;
            font-size: 0.75rem;
            color: #1F2937;
            transition: all .15s;
        }
        /* Safari mengabaikan padding pada select bawaan, jadi tampilannya disamakan dengan input */
        select.input {
            -webkit-appearance: none;
            appearance: none;
            padding-right: 2.25rem;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='%2357534e'%3E%3Cpath d='M5.5 7.5 10 12l4.5-4.5'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 0.75rem center;
            background-size: 1rem;
        }
        .input:focus {
            outline: none;
            background-color: #FFFFFF;
            border-color: #305048;
            box-shadow: 0 0 0 2px rgba(48, 80, 72, 0.15);
        }
        .btn {
            background: #305048;
            color: #FFFFFF;
            border-radius: 0.85rem;
            padding: 0.6rem 1.15rem;
            font-weight: 700;
            font-size: 0.75rem;
            transition: background .15s;
        }
        .btn:hover { background: #1F3A33; }
        .card {
            background: #FFFFFF;
            border: 1px solid #E7E5E4;
            border-radius: 1.25rem;
            padding: 1.25rem;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.03);
        }

        /* Sidebar Desktop Expandable (Strip Tiga) */
        #desktopSidebar {
            width: 5rem;
            transition: width 0.2s ease;
        }
        #desktopSidebar.sidebar-expanded {
            width: 15rem;
        }
        #desktopSidebar .sidebar-label {
            display: none;
        }
        #desktopSidebar.sidebar-expanded .sidebar-label {
            display: inline-block;
        }
        #desktopSidebar .nav-item {
            justify-content: center;
            padding-left: 0;
            padding-right: 0;
        }
        #desktopSidebar.sidebar-expanded .nav-item {
            justify-content: flex-start;
            padding-left: 0.875rem;
            padding-right: 0.875rem;
        }
    </style>
</head>
<body class="font-sans bg-nutri-canvas text-stone-800 min-h-screen flex pb-20 md:pb-0">
    @php
        $role = Auth::user()->role ?? 'mahasiswa';
        $homeRoute = match($role) {
            'ahli_gizi' => 'gizi.dashboard',
            'admin'     => 'admin.dashboard',
            'kantin'    => 'kantin.dashboard',
            default     => 'kesehatan.index',
        };

        $navItems = match($role) {
            'mahasiswa' => [
                [
                    'label'  => 'Beranda',
                    'route'  => 'kesehatan.index',
                    'active' => request()->routeIs('kesehatan.index'),
                    'mobile' => true,
                    'icon'   => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>',
                ],
                [
                    'label'  => 'Konsultasi',
                    'route'  => 'konsultasi.index',
                    'active' => request()->routeIs('konsultasi.*'),
                    'mobile' => true,
                    'icon'   => '<path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>',
                ],
                [
                    'label'  => 'Rekomendasi',
                    'route'  => 'kesehatan.rekomendasi',
                    'active' => request()->routeIs('kesehatan.rekomendasi'),
                    'mobile' => true,
                    'icon'   => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>',
                ],
                [
                    'label'  => 'Menu Kantin',
                    'route'  => 'kesehatan.kantin',
                    'active' => request()->routeIs('kesehatan.kantin'),
                    'mobile' => true,
                    'icon'   => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 3h18v4H3V3zm2 4h14v12a2 2 0 01-2 2H7a2 2 0 01-2-2V7z"/>',
                ],
                [
                    'label'  => 'Biodata',
                    'route'  => 'kesehatan.biodata',
                    'active' => request()->routeIs('kesehatan.biodata*'),
                    'mobile' => true,
                    'icon'   => '<path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>',
                ],
                [
                    'label'  => 'Edukasi Gizi',
                    'route'  => 'edukasi.index',
                    'active' => request()->routeIs('edukasi.*'),
                    'mobile' => false,
                    'icon'   => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>',
                ],
                [
                    'label'  => 'Pengingat',
                    'route'  => 'notifikasi.index',
                    'active' => request()->routeIs('notifikasi.*'),
                    'mobile' => false,
                    'icon'   => '<path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>',
                ],
            ],
            'ahli_gizi' => [
                [
                    'label'  => 'Dashboard',
                    'route'  => 'gizi.dashboard',
                    'active' => request()->routeIs('gizi.dashboard', 'gizi.progres'),
                    'mobile' => true,
                    'icon'   => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>',
                ],
                [
                    'label'  => 'Jadwal Konsultasi',
                    'route'  => 'konsultasi.index',
                    'active' => request()->routeIs('konsultasi.*'),
                    'mobile' => true,
                    'icon'   => '<path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>',
                ],
                [
                    'label'  => 'Menu Kantin',
                    'route'  => 'gizi.menu.index',
                    'active' => request()->routeIs('gizi.menu.*'),
                    'mobile' => true,
                    'icon'   => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>',
                ],
                [
                    'label'  => 'Edukasi Gizi',
                    'route'  => 'edukasi.index',
                    'active' => request()->routeIs('edukasi.*'),
                    'mobile' => true,
                    'icon'   => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>',
                ],
            ],
            'admin' => [
                [
                    'label'  => 'Dashboard',
                    'route'  => 'admin.dashboard',
                    'active' => request()->routeIs('admin.dashboard'),
                    'mobile' => true,
                    'icon'   => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>',
                ],
                [
                    'label'  => 'Manajemen Akun',
                    'route'  => 'admin.akun.index',
                    'active' => request()->routeIs('admin.akun.*'),
                    'mobile' => true,
                    'icon'   => '<path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>',
                ],
                [
                    'label'  => 'Log Audit',
                    'route'  => 'admin.log',
                    'active' => request()->routeIs('admin.log'),
                    'mobile' => true,
                    'icon'   => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>',
                ],
            ],
            default => [
                [
                    'label'  => 'Dashboard Kantin',
                    'route'  => 'kantin.dashboard',
                    'active' => request()->routeIs('kantin.dashboard'),
                    'mobile' => true,
                    'icon'   => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 3h18v4H3V3zm2 4h14v12a2 2 0 01-2 2H7a2 2 0 01-2-2V7z"/>',
                ],
            ],
        };
        $navItems[] = [
            'label'  => 'Bantuan',
            'route'  => 'bantuan.index',
            'active' => request()->routeIs('bantuan.*'),
            'mobile' => false,
            'icon'   => '<path stroke-linecap="round" stroke-linejoin="round" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>',
        ];
        $jumlahKontenBaru = $role === 'mahasiswa' ? \App\Models\KontenEdukasi::belumDilihat(Auth::user())->count() : 0;
    @endphp

    <!-- SIDEBAR KIRI KHUSUS DESKTOP / FULL (Expandable dengan Strip Tiga) -->
    <aside id="desktopSidebar"
           class="hidden md:flex flex-col justify-between bg-nutri-beige border-r border-amber-900/10 sticky top-0 h-screen shrink-0 z-40 px-3 py-4">
        <div class="space-y-5">
            <!-- Tombol Strip Tiga + Brand -->
            <div class="flex items-center gap-3 px-1">
                <button type="button" id="sidebarToggle" aria-label="Buka atau tutup menu samping"
                        class="w-11 h-11 rounded-2xl bg-white/75 hover:bg-white flex items-center justify-center text-nutri-green shrink-0 transition shadow-sm">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>

                <a href="{{ route($homeRoute) }}" class="sidebar-label flex items-center gap-2 overflow-hidden">
                    <span class="text-sm font-extrabold tracking-wider text-nutri-green whitespace-nowrap">NUTRICARE</span>
                </a>
            </div>

            <!-- Daftar Menu Navigasi Sidebar -->
            <nav class="space-y-1.5">
                @foreach($navItems as $item)
                    <a href="{{ route($item['route']) }}"
                       title="{{ $item['label'] }}"
                       class="nav-item flex items-center gap-3 h-11 rounded-2xl text-xs font-bold transition {{ $item['active'] ? 'bg-nutri-green text-white shadow-sm' : 'text-nutri-green/80 hover:bg-white/65 hover:text-nutri-green' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            {!! $item['icon'] !!}
                        </svg>
                        <span class="sidebar-label truncate">{{ $item['label'] }}</span>
                        @if($item['route'] === 'edukasi.index' && $jumlahKontenBaru)
                            <span class="sidebar-label px-1.5 rounded-full bg-rose-600 text-white text-[10px]">{{ $jumlahKontenBaru }}</span>
                        @endif
                    </a>
                @endforeach
            </nav>
        </div>

        <!-- Tombol Logout di Bawah Sidebar -->
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" title="Logout"
                    class="nav-item w-full flex items-center gap-3 h-11 rounded-2xl text-xs font-bold text-rose-800 hover:bg-rose-100/80 transition">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                </svg>
                <span class="sidebar-label truncate">Logout</span>
            </button>
        </form>
    </aside>

    <!-- AREA UTAMA (Top Header + Konten) -->
    <div class="flex-1 flex flex-col min-w-0">
        <!-- Top Header Ringkas -->
        <header class="bg-nutri-beige/90 md:bg-white/80 backdrop-blur border-b border-amber-900/10 md:border-stone-200/80 sticky top-0 z-30">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 py-3 flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5 min-w-0">
                    <a href="{{ route($homeRoute) }}" class="md:hidden w-8 h-8 rounded-xl bg-nutri-green flex items-center justify-center text-white shrink-0">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M12 2L4 5v6.09c0 5.05 3.41 9.76 8 10.91 4.59-1.15 8-5.86 8-10.91V5l-8-3zm-1 14.5c-2.2-.5-3.5-2.3-3.5-4.5 2.2.5 3.5 2.3 3.5 4.5zm2 0c0-2.2 1.3-4 3.5-4.5 0 2.2-1.3 4-3.5 4.5z"/>
                        </svg>
                    </a>
                    <div class="truncate">
                        <span class="md:hidden block text-[10px] font-extrabold tracking-wider text-nutri-green leading-none">NUTRICARE</span>
                        <h1 class="text-xs sm:text-sm font-extrabold text-stone-900 truncate">@yield('judul')</h1>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <a href="{{ route('bantuan.index') }}" aria-label="Bantuan" title="Help, FAQ & Helpdesk"
                       class="w-9 h-9 rounded-full bg-white md:bg-nutri-canvas hover:bg-nutri-beige/70 flex items-center justify-center text-nutri-green font-extrabold transition">?</a>
                    @if($role === 'mahasiswa')
                        <a href="{{ route('notifikasi.index') }}" aria-label="Pengingat & Notifikasi" title="Pengingat & Notifikasi"
                           class="relative w-9 h-9 rounded-full bg-white md:bg-nutri-canvas hover:bg-nutri-beige/70 flex items-center justify-center text-nutri-green transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                            </svg>
                            @if($jumlahKontenBaru)
                                <span class="absolute -top-1 -right-1 min-w-4 h-4 px-1 rounded-full bg-rose-600 text-white text-[10px] font-bold flex items-center justify-center">{{ $jumlahKontenBaru }}</span>
                            @endif
                        </a>
                    @endif

                    <div class="hidden sm:flex items-center gap-2 px-3 py-1.5 rounded-full text-xs font-bold text-nutri-green"
                         style="background-color: #F6E4CA;">
                        <span>Hi, {{ strtok(Auth::user()->name, ' ') }}!</span>
                    </div>

                    <form action="{{ route('logout') }}" method="POST" class="md:hidden">
                        @csrf
                        <button type="submit" aria-label="Logout" title="Logout"
                                class="w-9 h-9 rounded-full bg-nutri-green text-white flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                            </svg>
                        </button>
                    </form>
                </div>
            </div>
        </header>

        <!-- Konten Utama -->
        <main class="w-full max-w-5xl mx-auto px-4 sm:px-6 pt-5 pb-8 space-y-4 text-xs">
            @if(session('success'))
                <div role="status" class="bg-emerald-100 border border-emerald-200 text-emerald-900 px-4 py-3 rounded-2xl font-semibold">
                    {{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div role="alert" class="bg-rose-100 border border-rose-200 text-rose-800 px-4 py-3 rounded-2xl font-semibold">
                    @foreach($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            @yield('isi')
        </main>
    </div>

    <!-- BOTTOM BAR KHUSUS HP / MINIMIZE (Hanya Ikon Tanpa Tulisan) -->
    <nav aria-label="Navigasi Bawah" class="fixed bottom-0 inset-x-0 md:hidden bg-nutri-beige/95 backdrop-blur border-t border-amber-900/15 z-40">
        <div class="max-w-md mx-auto px-3 py-2 flex items-center justify-around">
            @foreach($navItems as $item)
                @if($item['mobile'])
                    <a href="{{ route($item['route']) }}"
                       aria-label="{{ $item['label'] }}"
                       title="{{ $item['label'] }}"
                       class="w-11 h-11 rounded-2xl flex items-center justify-center transition {{ $item['active'] ? 'bg-nutri-green text-white shadow-sm' : 'text-nutri-green/75 hover:bg-white/60 hover:text-nutri-green' }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24">
                            {!! $item['icon'] !!}
                        </svg>
                    </a>
                @endif
            @endforeach
        </div>
    </nav>

    <script>
        (function () {
            const sidebar = document.getElementById('desktopSidebar');
            const toggleBtn = document.getElementById('sidebarToggle');
            if (!sidebar || !toggleBtn) return;

            if (localStorage.getItem('nutricare_sidebar_expanded') === '1') {
                sidebar.classList.add('sidebar-expanded');
            }

            toggleBtn.addEventListener('click', function () {
                sidebar.classList.toggle('sidebar-expanded');
                localStorage.setItem(
                    'nutricare_sidebar_expanded',
                    sidebar.classList.contains('sidebar-expanded') ? '1' : '0'
                );
            });
        })();

        {{-- [CATATAN BELAJAR 4: FONT UNTUK GRAFIK CHART.JS]
             Menyamakan font label di dalam canvas Chart.js menjadi Plus Jakarta Sans. --}}
        window.addEventListener('DOMContentLoaded', function () {
            if (window.Chart) {
                Chart.defaults.font.family = "'Plus Jakarta Sans', sans-serif";
            }
        });
    </script>
</body>
</html>
