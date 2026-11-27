@props(['label', 'value', 'icon' => 'gauge', 'hint' => null, 'tone' => 'primary'])

@php
    $toneClasses = match ($tone) {
        'success' => 'bg-success/10 text-success',
        'warning' => 'bg-warning/10 text-warning',
        'danger' => 'bg-danger/10 text-danger',
        'neutral' => 'bg-slate-100 text-muted',
        default => 'bg-primary-soft text-primary',
    };
@endphp

<div {{ $attributes->merge(['class' => 'card p-5']) }}>
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="stat-label">{{ $label }}</p>
            <p class="stat-value mt-1.5">{{ $value }}</p>

            @if ($hint)
                <p class="mt-1 text-xs text-muted">{{ $hint }}</p>
            @endif
        </div>

        <span class="flex h-9 w-9 items-center justify-center rounded-lg {{ $toneClasses }}">
            <x-icon :name="$icon" :size="18" />
        </span>
    </div>
</div>
