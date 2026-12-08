<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · RUBI</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-rubi-50 p-4">
    <div class="w-full max-w-sm">
        <div class="mb-7 text-center">
            <x-logo />
            <h1 class="mt-3 text-2xl font-bold text-ink-900">
                RUBI
            </h1>
            <p class="mt-1 text-sm font-medium text-ink-500">Ruang Belajar &amp; Ujian</p>
        </div>

        <div class="card-pad">
            @if (session('sukses'))
                <x-flash>{{ session('sukses') }}</x-flash>
            @endif

            @if ($errors->any())
                <x-flash type="error">{{ $errors->first() }}</x-flash>
            @endif

            <form id="login-form" method="POST" action="{{ route('login') }}" class="space-y-4">
                @csrf

                <div>
                    <span class="label">Masuk sebagai</span>
                    <div class="grid grid-cols-2 gap-2 rounded-xl bg-krem-200 p-1">
                        @foreach (['siswa' => 'Siswa', 'guru' => 'Guru'] as $val => $txt)
                            <label class="cursor-pointer">
                                <input type="radio" name="role" value="{{ $val }}" class="peer sr-only"
                                       @checked(old('role', 'siswa') === $val)>
                                <span class="block rounded-lg py-2 text-center text-sm font-semibold text-ink-700
                                             transition peer-checked:bg-white peer-checked:text-rubi-700
                                             peer-checked:shadow-sm">
                                    {{ $txt }}
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label class="label" for="nama" id="label-nama">Nama Lengkap</label>
                    <input class="input @error('nama') input-error @enderror"
                           type="text" name="nama" id="nama" value="{{ old('nama') }}"
                           placeholder="Nama Lengkap" required autofocus>
                    @error('nama')
                        <p class="mt-1.5 text-xs font-medium text-rubi-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="label" for="password">Password</label>
                    <input class="input @error('password') input-error @enderror"
                           type="password" name="password" id="password"
                           placeholder="Password" required>
                    @error('password')
                        <p class="mt-1.5 text-xs font-medium text-rubi-600">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="btn btn-primary w-full py-3">Masuk</button>
            </form>

            <p class="mt-5 text-center text-sm text-ink-600">
                Belum punya akun?
                <a href="{{ route('register') }}" class="font-semibold text-rubi-600 hover:text-rubi-700">Daftar di sini</a>
            </p>
        </div>
    </div>

    <script>
    // Label & placeholder menyesuaikan role yang dipilih.
    const label = document.getElementById('label-nama');
    const input = document.getElementById('nama');
    const konfigurasi = {
        siswa: { label: 'Nama Lengkap / NIS', placeholder: 'Nama Lengkap atau NIS' },
        guru: { label: 'Email', placeholder: 'Email guru' },
    };
    function syncRole() {
        const role = document.querySelector('input[name=role]:checked')?.value || 'siswa';
        label.textContent = konfigurasi[role].label;
        input.placeholder = konfigurasi[role].placeholder;
    }
    document.querySelectorAll('input[name=role]').forEach((r) => r.addEventListener('change', syncRole));
    syncRole();
    </script>
</body>
</html>