@props(['name', 'label' => null, 'value' => null])

@php
    $hasError = $errors->has($name);
    $currentValue = old($name, $value);
@endphp

<div class="{{ $hasError ? 'input-error' : '' }}">
    @if ($label)
        <label class="label" for="{{ $name }}">{{ $label }}</label>
    @endif

    @if (isset($attributes['type']) && $attributes['type'] === 'textarea')
        <textarea name="{{ $name }}" id="{{ $name }}"
            {{ $attributes->except('type')->merge(['class' => 'input']) }}>{{ $currentValue }}</textarea>
    @elseif (isset($attributes['type']) && $attributes['type'] === 'select')
        <select name="{{ $name }}" id="{{ $name }}"
            {{ $attributes->except('type')->merge(['class' => 'input']) }}>
            {{ $slot }}
        </select>
    @else
        <input type="{{ $attributes->get('type', 'text') }}" name="{{ $name }}" id="{{ $name }}"
            value="{{ $currentValue }}" {{ $attributes->merge(['class' => 'input']) }}>
    @endif

    @if ($hasError)
        <p class="mt-1.5 text-xs font-medium text-rubi-600">{{ $errors->first($name) }}</p>
    @endif
</div>