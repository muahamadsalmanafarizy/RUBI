@props(['type' => 'success'])

@php
    $warna = match ($type) {
        'error' => 'border-rubi-200 bg-rubi-50 text-rubi-800',
        'warning' => 'border-amber-200 bg-amber-50 text-amber-800',
        default => 'border-emerald-200 bg-emerald-50 text-emerald-800',
    };
@endphp

<div class="mb-4 rounded-xl border px-4 py-3 text-sm font-medium {{ $warna }}" role="alert">
    {{ $slot }}
</div>