<x-filament-panels::page>
    <x-filament.page-hero
        :label="strtoupper($this->getBrandName()) . ' · ADMIN'"
        :title="$this->getGreeting()"
    />

    {{-- Tabs strip --}}
    <nav class="home-tabs" aria-label="Dashboard sections">
        @foreach ($this->getTabs() as $t)
            <button
                type="button"
                wire:click="setTab('{{ $t['key'] }}')"
                class="home-tab {{ $this->tab === $t['key'] ? 'is-active' : '' }}"
            >
                <x-filament::icon :icon="$t['icon']" class="home-tab__icon" />
                <span>{{ $t['label'] }}</span>
            </button>
        @endforeach
    </nav>

    @if ($this->tab === 'overview')
        @include('filament.pages.partials.dashboard-overview')
    @elseif ($this->tab === 'timesheets')
        @include('filament.pages.partials.dashboard-timesheets')
    @elseif ($this->tab === 'sales')
        @include('filament.pages.partials.dashboard-sales')
    @elseif ($this->tab === 'aed')
        @include('filament.pages.partials.dashboard-aed')
    @elseif ($this->tab === 'fak')
        @include('filament.pages.partials.dashboard-fak')
    @elseif ($this->tab === 'warehouse')
        @include('filament.pages.partials.dashboard-warehouse')
    @endif
</x-filament-panels::page>
