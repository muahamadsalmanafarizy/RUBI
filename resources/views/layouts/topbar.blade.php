<header class="sticky top-0 z-30 border-b border-krem-200 bg-white/85 backdrop-blur">
    <div class="flex items-center gap-3 px-4 py-3 sm:px-6 lg:px-8">
        <button type="button"
                onclick="document.getElementById('rubi-sidebar').classList.remove('hidden');document.getElementById('rubi-sidebar').classList.remove('-translate-x-full')"
                class="rounded-lg p-2 text-ink-700 hover:bg-krem-100 lg:hidden" aria-label="Buka menu">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>

        <div class="min-w-0 flex-1">
            <h1 class="truncate text-lg font-bold text-ink-900">@yield('halaman', 'Dashboard')</h1>
            @hasSection('subjudul')
                <p class="truncate text-xs text-ink-600">@yield('subjudul')</p>
            @endif
        </div>

        <div class="flex shrink-0 items-center gap-2">
            @yield('aksi-halaman')
            <span class="hidden items-center gap-2 rounded-xl bg-krem-100 px-3 py-1.5 text-xs font-medium text-ink-700 sm:inline-flex">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" d="M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                {{ now()->translatedFormat('d M Y · H:i') }}
            </span>
        </div>
    </div>
</header>