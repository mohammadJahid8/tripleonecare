<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">
            Integrations
        </x-slot>
        <x-slot name="description">
            Third-party API credentials. Stored encrypted; super admin only.
        </x-slot>

        {{ $this->form }}
    </x-filament::section>
</x-filament-panels::page>
