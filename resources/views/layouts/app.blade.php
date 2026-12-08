<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('judul', 'Dashboard') · RUBI</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen">
    <div class="flex min-h-screen">
        @include('layouts.sidebar')

        <div class="flex min-w-0 flex-1 flex-col">
            @include('layouts.topbar')

            <main class="flex-1 p-4 sm:p-6 lg:p-8">
                <div class="mx-auto max-w-7xl">
                    @if (session('sukses'))
                        <x-flash>{{ session('sukses') }}</x-flash>
                    @endif

                    @if ($errors->any() && ! $errors->has('nama'))
                        <x-flash type="error">
                            {{ $errors->first() }}
                            @if ($errors->count() > 1)
                                <ul class="mt-1 list-inside list-disc text-xs">
                                    @foreach ($errors->all() as $e)
                                        <li>{{ $e }}</li>
                                    @endforeach
                                </ul>
                            @endif
                        </x-flash>
                    @endif

                    @yield('konten')
                </div>
            </main>
        </div>
    </div>

    @stack('script')
</body>
</html>