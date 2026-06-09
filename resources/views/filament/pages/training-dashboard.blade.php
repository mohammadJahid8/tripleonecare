<x-filament-panels::page>
    <x-filament.page-hero
        label="TRIPLE ONE CARE · TRAINING"
        title="Digital Assessment"
        subtitle="External digital training platform."
    />

    @php
        $url = $this->getTrainingPlatformUrl();
        $label = $this->getTrainingPlatformLabel();
    @endphp

    <x-filament::section>
        <x-slot name="heading">External Digital Platform</x-slot>
        <x-slot name="description">
            Launch the external digital training platform used by Triple One Care staff.
        </x-slot>

        @if ($url)
            <div class="flex items-center gap-4">
                <a
                    href="{{ $url }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-2 rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500"
                >
                    {{ $label }}
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="size-4">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                    </svg>
                </a>
                <span class="text-sm text-gray-500">{{ $url }}</span>
            </div>
        @else
            <div class="rounded-md border border-yellow-200 bg-yellow-50 p-3 text-sm text-yellow-800">
                No external training platform URL configured.
                Set <code>training_platform_url</code> in <strong>Settings → General</strong>.
            </div>
        @endif
    </x-filament::section>
</x-filament-panels::page>
