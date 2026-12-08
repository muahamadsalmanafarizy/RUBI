@props(['judul' => null, 'jumlah' => null, 'keterangan' => null])

<div class="card-pad">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            @if ($judul)
                <h2 class="text-base font-bold text-ink-900">{{ $judul }}</h2>
            @endif
            @if ($keterangan)
                <p class="mt-0.5 text-xs text-ink-600">{{ $keterangan }}</p>
            @endif
        </div>
        @if (! is_null($jumlah))
            <span class="badge-grey">{{ $jumlah }} butir</span>
        @endif
    </div>
    <div class="mt-4">
        {{ $slot }}
    </div>
</div>