@props(['size' => 'md'])

@php
    $classes = match($size) {
        'xs' => 'h-6 w-6',
        'sm' => 'h-8 w-8',
        'lg' => 'h-16 w-16',
        'xl' => 'h-20 w-20',
        default => 'h-11 w-11',
    };
@endphp

<img src="{{ asset('images/logo.png') }}"
     alt="Logo RUBI"
     {{ $attributes->merge(['class' => "$classes object-contain inline-block drop-shadow-sm"]) }}>
