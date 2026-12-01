@extends('layouts.app')
@section('judul', 'Log Audit')
@section('isi')
    <div class="card overflow-x-auto">
        <table class="w-full text-left">
            <tr class="border-b font-bold"><th class="p-2">Waktu (WIB)</th><th class="p-2">Pengguna</th><th class="p-2">Aktivitas</th></tr>
            @forelse($logs as $log)
                <tr class="border-b"><td class="p-2">{{ $log->waktu->timezone('Asia/Jakarta')->format('d M Y H:i') }}</td><td class="p-2">{{ $log->user?->email }}</td><td class="p-2">{{ $log->aktivitas }}</td></tr>
            @empty
                <tr><td colspan="3" class="p-2">Belum ada aktivitas.</td></tr>
            @endforelse
        </table>
    </div>
    {{ $logs->links() }}
@endsection
