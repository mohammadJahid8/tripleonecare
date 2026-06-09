<div class="flex items-center gap-x-1 overflow-x-auto">
    @foreach ($tabs as $key => $tab)
        <button
            wire:click="$set('activeTab', '{{ $key }}')"
            type="button"
            @class([
                'fi-tabs-item flex items-center gap-x-2 whitespace-nowrap rounded-lg px-3 py-2 text-sm font-medium transition-colors duration-75 outline-none',
                'fi-active bg-gray-50 dark:bg-white/5 text-primary-600 dark:text-primary-400' => $activeTab === $key,
                'text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200' => $activeTab !== $key,
            ])
        >
            {{ $tab->getLabel() }}

            @if ($badge = $tab->getBadge())
                <x-filament::badge size="sm" :color="$activeTab === $key ? 'primary' : 'gray'">
                    {{ $badge }}
                </x-filament::badge>
            @endif
        </button>
    @endforeach
</div>
