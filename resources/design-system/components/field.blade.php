{{-- Kolom formulir berlabel. <x-ui::field label="Email" name="email" icon="mail" type="email" /> --}}
@props(['label', 'name', 'icon', 'type' => 'text'])
<div>
    <label for="{{ $name }}" class="mb-1.5 block text-ui-small font-semibold">{{ $label }}</label>
    <div class="relative">
        <span class="material-symbols-outlined pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-[18px] text-ui-muted">{{ $icon }}</span>
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" {{ $attributes->class(['neu-in h-12 w-full rounded-full border border-ui-border pl-11 text-ui-body focus:outline-none focus:ring-2 focus:ring-ui-primary', 'pr-12' => $type === 'password', 'pr-4' => $type !== 'password']) }}>
        @if($type === 'password')
            <button type="button" data-lihat aria-label="Tampilkan password" class="absolute right-2 top-1/2 flex h-9 w-9 -translate-y-1/2 cursor-pointer items-center justify-center rounded-full text-ui-muted hover:text-ui-foreground">
                <span class="material-symbols-outlined text-[18px]">visibility</span>
            </button>
        @endif
    </div>
</div>
