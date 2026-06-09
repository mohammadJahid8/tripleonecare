<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">
            General Settings
        </x-slot>
        <x-slot name="description">
            Site identity — name, description, logo, favicon.
        </x-slot>

        {{ $this->form }}
    </x-filament::section>
</x-filament-panels::page>
