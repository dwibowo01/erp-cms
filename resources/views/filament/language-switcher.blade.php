@php
    $locales = ['id' => 'Bahasa Indonesia', 'en' => 'English'];
    $current = app()->getLocale();
@endphp

<x-filament::dropdown placement="bottom-end">
    <x-slot name="trigger">
        <x-filament::button color="gray" size="sm" icon="heroicon-m-language" outlined>
            {{ strtoupper($current) }}
        </x-filament::button>
    </x-slot>

    <x-filament::dropdown.list>
        @foreach ($locales as $code => $label)
            <x-filament::dropdown.list.item
                tag="a"
                :href="route('locale.switch', $code)"
                :color="$code === $current ? 'primary' : 'gray'"
            >
                {{ $label }}
            </x-filament::dropdown.list.item>
        @endforeach
    </x-filament::dropdown.list>
</x-filament::dropdown>
