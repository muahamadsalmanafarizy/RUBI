@props(['label', 'value' => null, 'hint' => null, 'icon' => null])

<div class="card-pad">
    <div class="flex items-start justify-between gap-3">
        <div>
            <p class="text-xs font-medium uppercase tracking-wide text-ink-600">{{ $label }}</p>
            <p class="mt-1.5 text-2xl font-bold text-ink-900">{{ $value ?? '—' }}</p>
            @if ($hint)
                <p class="mt-1 text-xs text-ink-500">{{ $hint }}</p>
            @endif
        </div>
        @if ($icon)
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-rubi-50 text-rubi-600">
                {!! $icon !!}
            </span>
        @endif
    </div>
</div>