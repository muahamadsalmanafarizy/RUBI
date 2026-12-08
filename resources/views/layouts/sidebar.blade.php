@php
    $role = auth('guru')->check() ? 'guru' : 'siswa';
    $user = auth($role)->user();

    $menuSiswa = [
        ['route' => 'siswa.dashboard', 'label' => 'Dashboard', 'icon' => 'M3 12l9-9 9 9M5 10v10a1 1 0 001 1h3a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1h3a1 1 0 001-1V10'],
        ['route' => 'siswa.ujian', 'label' => 'Ujian Harian', 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4'],
        ['route' => 'siswa.materi', 'label' => 'Materi', 'icon' => 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253'],
        ['route' => 'siswa.profil', 'label' => 'Profil Saya', 'icon' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'],
    ];

    $menuGuru = [
        ['route' => 'guru.dashboard', 'label' => 'Dashboard', 'icon' => 'M3 12l9-9 9 9M5 10v10a1 1 0 001 1h3a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1h3a1 1 0 001-1V10'],
        ['route' => 'guru.ujian.index', 'label' => 'Manajemen Ujian', 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2'],
        ['route' => 'guru.absensi', 'label' => 'Absensi', 'icon' => 'M9 12l2 2 4-4M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z'],
        ['route' => 'guru.rekap', 'label' => 'Rekap Nilai', 'icon' => 'M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
        ['route' => 'guru.rombel', 'label' => 'Rombel & Siswa', 'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z'],
        ['route' => 'guru.materi', 'label' => 'Materi', 'icon' => 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253'],
        ['route' => 'guru.import', 'label' => 'Import Excel', 'icon' => 'M12 10v6m0 0l-3-3m3 3l3-3M4 21h16a1 1 0 001-1V8a1 1 0 00-1-1h-6M4 21V8a1 1 0 011-1h6M8 3h8a1 1 0 011 1v4H7V4a1 1 0 011-1z'],
        ['route' => 'guru.profil', 'label' => 'Profil Saya', 'icon' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'],
    ];

    $menu = $role === 'guru' ? $menuGuru : $menuSiswa;
@endphp

<aside class="hidden w-64 shrink-0 flex-col border-r border-krem-200 bg-white lg:flex">
    <div class="flex items-center gap-2.5 px-5 py-5">
        <x-logo size="sm" />
        <div>
            <p class="text-lg font-bold leading-none text-ink-900">
                RUBI
            </p>
            <p class="mt-1 text-[11px] font-medium text-ink-500">Ruang Belajar & Ujian</p>
        </div>
    </div>

    <nav class="flex-1 space-y-1 overflow-y-auto px-3 pb-4">
        @foreach ($menu as $item)
            @php $aktif = request()->routeIs($item['route']); @endphp
            <a href="{{ route($item['route']) }}"
               class="nav-link {{ $aktif ? 'nav-link-active' : '' }}">
                <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                </svg>
                {{ $item['label'] }}
            </a>
        @endforeach
    </nav>

    <div class="border-t border-krem-200 p-3">
        <a href="{{ route($role.'.profil') }}" class="flex items-center gap-3 rounded-xl px-2 py-2 hover:bg-krem-100">
            @if ($user->foto_profile)
                <img src="{{ asset('storage/' . $user->foto_profile) }}" alt="Foto Profile" class="h-9 w-9 rounded-full object-cover border border-rubi-200">
            @else
                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-rubi-50 text-sm font-bold text-rubi-700">
                    {{ mb_substr($user->nama ?? $user->nama_lengkap ?? '?', 0, 1) }}
                </span>
            @endif
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-semibold text-ink-900">{{ $user->nama ?? $user->nama_lengkap }}</p>
                <p class="truncate text-xs capitalize text-ink-500">{{ $role }}</p>
            </div>
        </a>
        <form method="POST" action="{{ route('logout') }}" class="mt-1">
            @csrf
            <button type="submit" class="nav-link w-full">
                <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                </svg>
                Keluar
            </button>
        </form>
    </div>
</aside>

<div id="rubi-sidebar"
     class="fixed inset-y-0 left-0 z-50 hidden w-64 -translate-x-full flex-col border-r border-krem-200 bg-white transition-transform lg:hidden">
    <div class="flex items-center justify-between px-5 py-5">
        <div class="flex items-center gap-2.5">
            <x-logo size="sm" />
            <p class="text-lg font-bold text-ink-900">RUBI</p>
        </div>
        <button type="button" onclick="document.getElementById('rubi-sidebar').classList.add('hidden')"
                class="rounded-lg p-1.5 text-ink-600 hover:bg-krem-100" aria-label="Tutup menu">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </div>
    <nav class="flex-1 space-y-1 overflow-y-auto px-3 pb-4">
        @foreach ($menu as $item)
            <a href="{{ route($item['route']) }}"
               class="nav-link {{ request()->routeIs($item['route']) ? 'nav-link-active' : '' }}">
                <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                </svg>
                {{ $item['label'] }}
            </a>
        @endforeach
    </nav>
</div>