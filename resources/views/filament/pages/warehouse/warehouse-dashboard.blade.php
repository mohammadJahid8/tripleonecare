<x-filament-panels::page>
    <x-filament.page-hero
        label="TRIPLE ONE CARE · WAREHOUSE"
        title="Warehouse Dashboard"
        subtitle="Stock, replacements, dispatch queue."
    />

    <div class="home-tiles home-tiles--four">
        @foreach ($this->getTiles() as $tile)
            <div class="home-tile">
                <div class="home-tile__top">
                    <span class="home-tile__icon-wrap">
                        <x-filament::icon :icon="$tile['icon']" class="home-tile__icon" />
                    </span>
                </div>
                <h3 class="home-tile__label">{{ $tile['label'] }}</h3>
                <div class="home-tile__value">{{ $tile['value'] }}</div>
                <p class="home-tile__sub">{{ $tile['sub'] }}</p>
            </div>
        @endforeach
    </div>

    @php
        $fakQueue = $this->getFakQueue();
        $aedExpiring = $this->getAedExpiring();
    @endphp

    <div class="home-panels">
        <section class="home-panel">
            <header class="home-panel__head">
                <div>
                    <p class="home-panel__eyebrow">Dispatch</p>
                    <h2 class="home-panel__title">FAK replacement queue</h2>
                </div>
                <span class="home-panel__count">{{ $fakQueue->count() }}</span>
            </header>

            @if ($fakQueue->isEmpty())
                <div class="home-panel__empty"><p>Queue is clear — no FAK items pending.</p></div>
            @else
                <ul class="home-panel__list">
                    @foreach ($fakQueue as $item)
                        <li>
                            <div class="home-row">
                                <div class="home-row__main">
                                    <p class="home-row__title">{{ $item->item_name }}</p>
                                    <p class="home-row__meta">
                                        @if ($item->audit?->kitInstance?->kitType?->name)
                                            <span>{{ $item->audit->kitInstance->kitType->name }}</span>
                                        @endif
                                        @if ($item->audit?->kitInstance?->customerLocation?->name)
                                            <span>· {{ $item->audit->kitInstance->customerLocation->name }}</span>
                                        @endif
                                    </p>
                                </div>
                                <div class="home-row__side">
                                    <span class="home-row__value">{{ $item->required_qty }}</span>
                                    <span class="home-row__date is-muted">required</span>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="home-panel">
            <header class="home-panel__head">
                <div>
                    <p class="home-panel__eyebrow">Next 60 days</p>
                    <h2 class="home-panel__title">AED consumables expiring</h2>
                </div>
                <span class="home-panel__count">{{ $aedExpiring->count() }}</span>
            </header>

            @if ($aedExpiring->isEmpty())
                <div class="home-panel__empty"><p>No AED consumables expiring soon.</p></div>
            @else
                <ul class="home-panel__list">
                    @foreach ($aedExpiring as $consumable)
                        <li>
                            <div class="home-row">
                                <div class="home-row__main">
                                    <p class="home-row__title">
                                        {{ ucfirst($consumable->kind) }} · {{ trim(($consumable->device?->manufacturer ?? '').' '.($consumable->device?->model ?? '')) ?: 'AED' }}
                                    </p>
                                    <p class="home-row__meta">
                                        @if ($consumable->device?->serial)
                                            <span>SN {{ $consumable->device->serial }}</span>
                                        @endif
                                        @if ($consumable->device?->customerLocation?->name)
                                            <span>· {{ $consumable->device->customerLocation->name }}</span>
                                        @endif
                                    </p>
                                </div>
                                <div class="home-row__side">
                                    @php
                                        $daysLeft = $consumable->expiry_date ? now()->startOfDay()->diffInDays($consumable->expiry_date, false) : null;
                                        $dateClass = match (true) {
                                            $daysLeft === null => 'is-muted',
                                            $daysLeft < 0 => 'is-overdue',
                                            $daysLeft <= 14 => '',
                                            default => 'is-muted',
                                        };
                                    @endphp
                                    <span class="home-row__date {{ $dateClass }}">
                                        {{ $consumable->expiry_date?->format('d M') ?? '—' }}
                                    </span>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</x-filament-panels::page>
