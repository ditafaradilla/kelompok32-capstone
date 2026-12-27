{{-- <x-ui::select name="sort" label="Urutkan" :options="['nilai' => 'Label']" selected="nilai" /> --}}
@props(['options' => [], 'selected' => null, 'label' => null])
<select aria-label="{{ $label }}" {{ $attributes->class('h-11 neu rounded-full border border-ui-border pl-3 pr-9 text-ui-small font-medium text-ui-foreground cursor-pointer focus:outline-none focus:ring-2 focus:ring-ui-primary') }}>
    @foreach($options as $value => $text)
        <option value="{{ $value }}" @selected((string) $value === (string) $selected)>{{ $text }}</option>
    @endforeach
</select>
