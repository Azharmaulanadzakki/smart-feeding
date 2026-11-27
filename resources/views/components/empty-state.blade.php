@props(['icon' => 'layers', 'title', 'description' => null])

<div class="flex flex-col items-center justify-center px-6 py-14 text-center">
    <span class="mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-canvas text-muted">
        <x-icon :name="$icon" :size="22" />
    </span>

    <p class="font-medium text-navy">{{ $title }}</p>

    @if ($description)
        <p class="mt-1 max-w-sm text-sm text-muted">{{ $description }}</p>
    @endif

    @isset($action)
        <div class="mt-4">{{ $action }}</div>
    @endisset
</div>
