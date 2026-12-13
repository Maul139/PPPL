@extends('layouts.app')
@section('judul', 'Verifikasi Akun Kantin')

@section('isi')
    <div>
        <h2 class="text-sm font-extrabold text-stone-900">Verifikasi Akun Pihak Kantin</h2>
        <p class="text-xs text-stone-500 mt-1">Akun kantin yang mendaftar sendiri baru bisa login setelah diverifikasi Ahli Gizi.</p>
    </div>

    @foreach(['Menunggu Verifikasi' => $menunggu, 'Terverifikasi' => $terverifikasi] as $judul => $daftar)
        <section class="card space-y-3">
            <h3 class="text-xs font-extrabold uppercase tracking-wider text-stone-700">{{ $judul }} ({{ $daftar->count() }})</h3>

            @forelse($daftar as $akun)
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 p-3 rounded-2xl bg-nutri-canvas/70 border border-stone-200/70">
                    <div>
                        <p class="text-sm font-bold text-stone-900">{{ $akun->name }}</p>
                        <p class="text-[11px] text-stone-500">{{ $akun->email }} · daftar {{ $akun->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i') }}</p>
                    </div>

                    <form action="{{ route('gizi.kantin.verifikasi', $akun->id) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        @if($akun->status_verifikasi === 'Terverifikasi')
                            <input type="hidden" name="status_verifikasi" value="Menunggu Verifikasi">
                            <button type="submit" class="text-rose-600 hover:underline text-xs font-bold"
                                    onclick="return confirm('Cabut verifikasi akun ini? Akun tidak bisa login sampai diverifikasi lagi.')">
                                Cabut Verifikasi
                            </button>
                        @else
                            <input type="hidden" name="status_verifikasi" value="Terverifikasi">
                            <button type="submit" class="btn">Verifikasi Akun</button>
                        @endif
                    </form>
                </div>
            @empty
                <p class="text-xs text-stone-400">Tidak ada akun.</p>
            @endforelse
        </section>
    @endforeach
@endsection
