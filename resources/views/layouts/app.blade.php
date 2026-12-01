<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NutriCare - @yield('judul')</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .input { width: 100%; border: 1px solid #d1d5db; border-radius: .5rem; padding: .5rem; }
        .btn { background: #065f46; color: #fff; border-radius: .5rem; padding: .5rem 1rem; font-weight: 600; }
        .card { background: #fff; border: 1px solid #f3f4f6; border-radius: 1rem; padding: 1.25rem; }
    </style>
</head>
<body class="bg-gray-100 p-4 sm:p-6 min-h-screen text-xs text-gray-700">
    <div class="max-w-5xl mx-auto space-y-4">
        <div class="card flex justify-between items-center gap-3">
            <h1 class="text-xl font-bold text-emerald-800">@yield('judul')</h1>
            <div class="flex items-center gap-3">
                <a class="underline font-semibold" href="{{ route(['mahasiswa' => 'kesehatan.index', 'ahli_gizi' => 'gizi.dashboard', 'admin' => 'admin.dashboard'][Auth::user()->role]) }}">← Dashboard</a>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button class="bg-red-500 text-white px-3 py-2 rounded-lg font-semibold">Logout</button>
                </form>
            </div>
        </div>

        @if(session('success'))
            <div role="status" class="bg-emerald-100 text-emerald-800 px-4 py-3 rounded-xl">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div role="alert" class="bg-red-100 text-red-700 px-4 py-3 rounded-xl">
                @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif

        @yield('isi')
    </div>
</body>
</html>
