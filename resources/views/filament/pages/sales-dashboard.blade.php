<x-filament-panels::page>
    <x-filament.page-hero
        label="TRIPLE ONE CARE · SALES"
        title="Sales Dashboard"
        subtitle="Pipeline, open deals, MTD performance."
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
        $deals = $this->getMyDeals();
        $activity = $this->getRecentActivity();
    @endphp

    <div class="home-panels">
        <section class="home-panel">
            <header class="home-panel__head">
                <div>
                    <p class="home-panel__eyebrow">Pipeline</p>
                    <h2 class="home-panel__title">My open deals</h2>
                </div>
                <span class="home-panel__count">{{ $deals->count() }}</span>
            </header>

            @if ($deals->isEmpty())
                <div class="home-panel__empty"><p>No open deals assigned to you.</p></div>
            @else
                <ul class="home-panel__list">
                    @foreach ($deals as $deal)
                        <li>
                            <a href="{{ $this->getDealUrl($deal) }}" class="home-row" wire:navigate>
                                <div class="home-row__main">
                                    <p class="home-row__title">{{ $deal->name }}</p>
                                    <p class="home-row__meta">
                                        @if ($deal->contact?->name)
                                            <span>{{ $deal->contact->name }}</span>
                                        @endif
                                        @if ($deal->stage?->name)
                                            <span class="home-chip" @if ($deal->stage->color) style="background-color: {{ $deal->stage->color }}1F; color: {{ $deal->stage->color }};" @endif>{{ $deal->stage->name }}</span>
                                        @endif
                                    </p>
                                </div>
                                <div class="home-row__side">
                                    <span class="home-row__value">
                                        @if ($deal->value)
                                            ${{ number_format((float) $deal->value, 0) }}
                                        @else
                                            —
                                        @endif
                                    </span>
                                    @if ($deal->expected_close_at)
                                        <span class="home-row__date {{ $deal->expected_close_at->isPast() ? 'is-overdue' : 'is-muted' }}">
                                            {{ $deal->expected_close_at->format('d M') }}
                                        </span>
                                    @endif
                                </div>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="home-panel">
            <header class="home-panel__head">
                <div>
                    <p class="home-panel__eyebrow">Activity</p>
                    <h2 class="home-panel__title">Recent CRM activity</h2>
                </div>
                <span class="home-panel__count">{{ $activity->count() }}</span>
            </header>

            @if ($activity->isEmpty())
                <div class="home-panel__empty"><p>No recent activity logged.</p></div>
            @else
                <ul class="home-feed">
                    @foreach ($activity as $event)
                        <li class="home-feed__item">
                            <span class="home-feed__dot"></span>
                            <div class="home-feed__body">
                                <p class="home-feed__title">{{ $event->title }}</p>
                                <p class="home-feed__meta">
                                    @if ($event->type)
                                        <span class="home-chip home-chip--neutral">{{ $event->type->getLabel() ?? ucfirst($event->type->value) }}</span>
                                    @endif
                                    @if ($event->user?->name)
                                        <span>{{ $event->user->name }}</span>
                                    @endif
                                    <span>·</span>
                                    <span>{{ $event->occurred_at?->diffForHumans() }}</span>
                                </p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</x-filament-panels::page>
