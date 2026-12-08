@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination Navigation" class="flex items-center justify-between pt-4 border-t border-krem-200">
        <div class="flex flex-1 justify-between sm:hidden">
            @if ($paginator->onFirstPage())
                <span class="btn btn-secondary btn-sm opacity-50 cursor-not-allowed">« Sebelumnya</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="btn btn-secondary btn-sm">« Sebelumnya</a>
            @endif

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="btn btn-secondary btn-sm">Selanjutnya »</a>
            @else
                <span class="btn btn-secondary btn-sm opacity-50 cursor-not-allowed">Selanjutnya »</span>
            @endif
        </div>

        <div class="hidden sm:flex sm:flex-1 sm:items-center sm:justify-between">
            <div>
                <p class="text-xs text-ink-600">
                    Menampilkan
                    <span class="font-semibold text-ink-900">{{ $paginator->firstItem() ?? 0 }}</span>
                    sampai
                    <span class="font-semibold text-ink-900">{{ $paginator->lastItem() ?? 0 }}</span>
                    dari
                    <span class="font-semibold text-ink-900">{{ $paginator->total() }}</span>
                    data
                </p>
            </div>

            <div>
                <span class="inline-flex items-center gap-1">
                    {{-- Previous Page Link --}}
                    @if ($paginator->onFirstPage())
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-krem-200 bg-white text-xs font-semibold text-ink-400 opacity-50 cursor-not-allowed">‹</span>
                    @else
                        <a href="{{ $paginator->previousPageUrl() }}" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-krem-300 bg-white text-xs font-semibold text-ink-700 hover:bg-krem-50 hover:text-ink-900 transition">‹</a>
                    @endif

                    {{-- Pagination Elements --}}
                    @foreach ($elements as $element)
                        @if (is_string($element))
                            <span class="inline-flex h-8 w-8 items-center justify-center text-xs font-semibold text-ink-500">{{ $element }}</span>
                        @endif

                        @if (is_array($element))
                            @foreach ($element as $page => $url)
                                @if ($page == $paginator->currentPage())
                                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-rubi-600 text-xs font-bold text-white shadow-sm">{{ $page }}</span>
                                @else
                                    <a href="{{ $url }}" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-krem-300 bg-white text-xs font-semibold text-ink-700 hover:bg-krem-50 hover:text-ink-900 transition">{{ $page }}</a>
                                @endif
                            @endforeach
                        @endif
                    @endforeach

                    {{-- Next Page Link --}}
                    @if ($paginator->hasMorePages())
                        <a href="{{ $paginator->nextPageUrl() }}" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-krem-300 bg-white text-xs font-semibold text-ink-700 hover:bg-krem-50 hover:text-ink-900 transition">›</a>
                    @else
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-krem-200 bg-white text-xs font-semibold text-ink-400 opacity-50 cursor-not-allowed">›</span>
                    @endif
                </span>
            </div>
        </div>
    </nav>
@endif
