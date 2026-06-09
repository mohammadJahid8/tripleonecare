<x-filament-panels::page>
    @if (! $showingPreview)
        <form wire:submit="parse" class="space-y-6">
            {{ $this->form }}

            <div class="flex justify-end gap-3">
                <x-filament::button type="submit" icon="heroicon-o-magnifying-glass">
                    Preview
                </x-filament::button>
            </div>
        </form>
    @else
        @php
            $valid = $this->getValidRowCount();
            $invalid = $this->getInvalidRowCount();
        @endphp

        <div class="space-y-6">
            <div class="flex items-center gap-4">
                <x-filament::badge color="success" size="lg">
                    {{ $valid }} valid {{ \Illuminate\Support\Str::plural('row', $valid) }}
                </x-filament::badge>
                @if ($invalid > 0)
                    <x-filament::badge color="danger" size="lg">
                        {{ $invalid }} invalid {{ \Illuminate\Support\Str::plural('row', $invalid) }}
                    </x-filament::badge>
                @endif
            </div>

            <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-white/10">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-white/10 text-sm">
                    <thead class="bg-gray-50 dark:bg-white/5">
                        <tr>
                            <th class="px-3 py-2 text-left font-semibold">Line</th>
                            <th class="px-3 py-2 text-left font-semibold">Status</th>
                            <th class="px-3 py-2 text-left font-semibold">Title</th>
                            <th class="px-3 py-2 text-left font-semibold">Instructor</th>
                            <th class="px-3 py-2 text-left font-semibold">Region</th>
                            <th class="px-3 py-2 text-left font-semibold">Start</th>
                            <th class="px-3 py-2 text-left font-semibold">End</th>
                            <th class="px-3 py-2 text-left font-semibold">Errors</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                        @foreach ($previewRows as $row)
                            <tr class="{{ $row->isValid() ? '' : 'bg-red-50/60 dark:bg-red-500/10' }}">
                                <td class="px-3 py-2 align-top">{{ $row->line }}</td>
                                <td class="px-3 py-2 align-top">
                                    @if ($row->isValid())
                                        <x-filament::badge color="success">OK</x-filament::badge>
                                    @else
                                        <x-filament::badge color="danger">Error</x-filament::badge>
                                    @endif
                                </td>
                                <td class="px-3 py-2 align-top">{{ $row->title }}</td>
                                <td class="px-3 py-2 align-top">{{ $row->instructorEmail }}</td>
                                <td class="px-3 py-2 align-top">{{ $row->regionName }}</td>
                                <td class="px-3 py-2 align-top">{{ $row->startsAtRaw }}</td>
                                <td class="px-3 py-2 align-top">{{ $row->endsAtRaw }}</td>
                                <td class="px-3 py-2 align-top text-red-600 dark:text-red-400">
                                    @if (! $row->isValid())
                                        <ul class="list-disc list-inside space-y-0.5">
                                            @foreach ($row->errors as $err)
                                                <li>{{ $err }}</li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="flex justify-end gap-3">
                <x-filament::button color="gray" wire:click="cancelPreview">
                    Cancel
                </x-filament::button>
                <x-filament::button
                    color="primary"
                    icon="heroicon-o-cloud-arrow-up"
                    wire:click="commit"
                    :disabled="$valid === 0"
                >
                    Import {{ $valid }} valid {{ \Illuminate\Support\Str::plural('row', $valid) }}
                </x-filament::button>
            </div>
        </div>
    @endif
</x-filament-panels::page>
