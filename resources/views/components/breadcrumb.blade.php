@props(['items' => []])

<nav aria-label="Breadcrumb" class="mb-1.5 flex flex-wrap items-center gap-1 text-xs text-muted">
    <a href="{{ route('dashboard') }}" class="transition-colors hover:text-primary">Dashboard</a>

    @foreach ($items as $item)
        <x-icon name="chevron-right" :size="12" class="text-slate-300" />

        @if (! empty($item['url']))
            <a href="{{ $item['url'] }}" class="transition-colors hover:text-primary">{{ $item['label'] }}</a>
        @else
            <span class="font-medium text-ink">{{ $item['label'] }}</span>
        @endif
    @endforeach
</nav>
