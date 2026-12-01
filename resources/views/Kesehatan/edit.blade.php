<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Data Kesehatan - NutriCare</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 p-4 text-slate-800">
    <main class="mx-auto max-w-xl rounded-2xl bg-white p-6 shadow-sm">
        <h1 class="text-xl font-bold text-emerald-800">Edit Data Kesehatan</h1>
        <p class="mb-5 text-sm text-slate-600">Catatan {{ \Carbon\Carbon::parse($record->tanggal_input)->format('d M Y') }}</p>

        <form method="POST" action="{{ route('kesehatan.update', $record) }}" class="grid gap-4 sm:grid-cols-2">
            @csrf
            @method('PUT')
            @foreach([
                'tinggi_badan' => ['Tinggi badan (cm)', 'number', 'any', true],
                'berat_badan' => ['Berat badan (kg)', 'number', 'any', true],
                'alergi' => ['Alergi', 'text', null, false],
                'umur' => ['Umur', 'number', '1', false],
                'preferensi_makanan' => ['Preferensi makanan', 'text', null, false],
                'anggaran_makan' => ['Anggaran makan per hari (Rp)', 'number', 'any', false],
            ] + ($record->isBiodata() ? [
                'riwayat_penyakit' => ['Riwayat penyakit', 'text', null, false],
            ] : [
                'gaya_hidup' => ['Gaya hidup', 'text', null, false],
            ]) as $field => [$label, $type, $step, $required])
                <label class="block text-sm font-medium">
                    {{ $label }}
                    <input name="{{ $field }}" type="{{ $type }}" value="{{ old($field, $record->{$field}) }}"
                           @if($step) step="{{ $step }}" min="0" @else maxlength="255" @endif
                           @required($required) class="mt-1 block w-full rounded-lg border border-slate-300 p-2">
                    @error($field)
                        <span role="alert" class="text-red-700">{{ $message }}</span>
                    @enderror
                </label>
            @endforeach

            <fieldset aria-label="Jenis kelamin" class="sm:col-span-2">
                <div class="grid grid-cols-2 gap-2">
                    @foreach(['laki_laki' => 'Laki-laki', 'perempuan' => 'Perempuan'] as $value => $label)
                        <label class="cursor-pointer">
                            <input type="radio" name="gender" value="{{ $value }}" class="peer sr-only"
                                   @checked(old('gender', $record->gender) === $value)>
                            <span class="block w-full rounded-lg border border-slate-300 p-2 text-center text-sm font-medium text-slate-800 peer-checked:border-emerald-700 peer-checked:bg-emerald-100 peer-checked:text-emerald-800 peer-checked:ring-1 peer-checked:ring-inset peer-checked:ring-emerald-700 peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-500">
                                {{ $label }}
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('gender')
                    <span role="alert" class="text-sm text-red-700">{{ $message }}</span>
                @enderror
            </fieldset>

            <div class="flex items-center gap-4 sm:col-span-2">
                <button class="rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white">Simpan Perubahan</button>
                <a href="{{ route('kesehatan.index') }}" class="text-sm text-slate-700">Batal</a>
            </div>
        </form>
    </main>
</body>
</html>
