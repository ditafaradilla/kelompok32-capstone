{{-- <x-ui::page-header title="..." description="..."> meta di kanan </x-ui::page-header> --}}
@props(['title', 'description' => null])
<div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2">
    <div class="space-y-1">
        <h1 class="text-ui-title font-semibold text-ui-foreground">{{ $title }}</h1>
        @if($description)
            <p class="text-ui-body text-ui-secondary">{{ $description }}</p>
        @endif
    </div>
    @if($slot->isNotEmpty())
        <div class="text-ui-small text-ui-muted tabular-nums">{{ $slot }}</div>
    @endif
</div>
