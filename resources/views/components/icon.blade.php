@props(['name' => 'circle-check', 'size' => 18, 'strokeWidth' => 1.75])

@php
    $path = \App\Support\LucideIcons::PATHS[$name] ?? \App\Support\LucideIcons::PATHS['circle-check'];
@endphp

<svg
    {{ $attributes->merge(['class' => 'shrink-0']) }}
    width="{{ $size }}"
    height="{{ $size }}"
    viewBox="0 0 24 24"
    fill="none"
    stroke="currentColor"
    stroke-width="{{ $strokeWidth }}"
    stroke-linecap="round"
    stroke-linejoin="round"
    aria-hidden="true"
>{!! $path !!}</svg>
