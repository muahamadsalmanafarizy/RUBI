<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar · RUBI</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-rubi-50 p-4">
    <div class="w-full max-w-sm">
        <div class="mb-7 text-center">
            <x-logo />
            <h1 class="mt-3 text-2xl font-bold text-ink-900">Daftar Akun</h1>
            <p class="mt-1 text-sm font-medium text-ink-500">Data Anda dicocokkan otomatis dengan rombel</p>
        </div>

        <div class="card-pad">
            <form method="POST" action="{{ route('register') }}" class="space-y-4">
                @csrf

                <x-input name="nama_lengkap" label="Nama Lengkap" placeholder="Sesuai nama di rapor" />
                <x-input name="nis" label="NIS" placeholder="Nomor Induk Siswa" inputmode="numeric" />

                <div>
                    <label class="label" for="id_rombel">Rombel <span class="text-rubi-600">*</span></label>
                    <select class="input" name="id_rombel" id="id_rombel" required>
                        <option value="">— Pilih Rombel —</option>
                        @foreach ($rombelList as $r)
                            <option value="{{ $r->id_rombel }}" @selected(old('id_rombel') == $r->id_rombel)>
                                {{ $r->nama }}
                            </option>
                        @endforeach
                    </select>
                    @error('id_rombel')<p class="mt-1 text-xs text-rubi-600 font-medium">{{ $message }}</p>@enderror
                </div>

                <x-input name="rayon" label="Rayon" placeholder="Contoh: Ciawi 1, Wikrama 2" required />
                <x-input name="password" type="password" label="Password" placeholder="Minimal 6 karakter" />
                <x-input name="password_confirmation" type="password" label="Ulangi Password" placeholder="Ketik ulang password" />

                <button type="submit" class="btn btn-primary w-full py-3">Daftar</button>
            </form>

            <p class="mt-5 text-center text-sm text-ink-600">
                Sudah punya akun?
                <a href="{{ route('login') }}" class="font-semibold text-rubi-600 hover:text-rubi-700">Masuk</a>
            </p>
        </div>

        <p class="mt-6 text-center text-xs leading-relaxed text-ink-500">
            Jika NIS terdaftar oleh guru, akun langsung aktif.<br>
            Jika belum, akun menunggu persetujuan guru.
        </p>
    </div>
</body>
</html>