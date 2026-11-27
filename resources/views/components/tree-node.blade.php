@props(['node'])

<li class="relative pl-4">
    <span class="absolute left-0 top-[0.6rem] h-1.5 w-1.5 -translate-x-[3px] rounded-full bg-primary"></span>

    <div class="flex flex-wrap items-center gap-2 py-1">
        <span class="text-sm font-medium text-navy">{{ $node['label'] }}</span>
        <span class="font-mono text-[10px] text-muted">{{ $node['id'] }}</span>

        @if (! empty($node['data']['type']))
            <span class="rounded bg-canvas px-1.5 py-0.5 text-[10px] uppercase tracking-wide text-muted">
                {{ $node['data']['type'] }}
            </span>
        @endif
    </div>

    @if (! empty($node['children']))
        <ul class="border-l border-line">
            @foreach ($node['children'] as $child)
                <x-tree-node :node="$child" />
            @endforeach
        </ul>
    @endif
</li>
