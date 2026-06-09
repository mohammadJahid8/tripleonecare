<div class="px-3 py-2">
    <a
        href="{{ $url }}"
        @class([
            'fi-sidebar-item flex items-center gap-x-3 rounded-lg px-3 py-2 text-sm font-medium text-gray-500 transition-colors duration-75 hover:bg-gray-100 hover:text-gray-700 dark:text-gray-400 dark:hover:bg-white/5 dark:hover:text-gray-200',
        ])
    >
        <x-filament::icon
            icon="heroicon-o-cog-6-tooth"
            class="h-5 w-5"
        />
        <span>Settings</span>
    </a>
</div>
