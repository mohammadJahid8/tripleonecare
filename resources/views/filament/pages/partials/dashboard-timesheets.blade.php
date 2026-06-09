{{-- Timesheets tab — manager review of submitted timesheets --}}
@php
    $breakdown = $this->getTimesheetCostedToBreakdown();
    $breakdownTotal = collect($breakdown)->sum('hours');
    $reviewed = $this->getRecentlyReviewedTimesheets();
@endphp

<div class="home-tiles home-tiles--four">
    @foreach ($this->getTimesheetTiles() as $tile)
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

<div class="home-panels">
    <section class="home-panel">
        <header class="home-panel__head">
            <div>
                <p class="home-panel__eyebrow">{{ now()->format('F Y') }}</p>
                <h2 class="home-panel__title">Hours by Costed To</h2>
            </div>
            <span class="home-panel__count">{{ number_format($breakdownTotal, 1) }} h</span>
        </header>

        @if ($breakdownTotal <= 0)
            <div class="home-panel__empty"><p>No hours logged this month yet.</p></div>
        @else
            <ul class="home-panel__list">
                @foreach ($breakdown as $row)
                    @if ($row['hours'] > 0)
                        <li>
                            <div class="home-row">
                                <div class="home-row__main">
                                    <p class="home-row__title">{{ $row['label'] }}</p>
                                </div>
                                <div class="home-row__side">
                                    <span class="home-row__date">{{ number_format($row['hours'], 1) }} h</span>
                                </div>
                            </div>
                        </li>
                    @endif
                @endforeach
            </ul>
        @endif
    </section>

    <section class="home-panel">
        <header class="home-panel__head">
            <div>
                <p class="home-panel__eyebrow">History</p>
                <h2 class="home-panel__title">Recently reviewed</h2>
            </div>
            <span class="home-panel__count">{{ $reviewed->count() }}</span>
        </header>

        @if ($reviewed->isEmpty())
            <div class="home-panel__empty"><p>No timesheets reviewed yet.</p></div>
        @else
            <ul class="home-panel__list">
                @foreach ($reviewed as $timesheet)
                    <li>
                        <a href="{{ $this->getTimesheetUrl($timesheet) }}" class="home-row" wire:navigate>
                            <div class="home-row__main">
                                <p class="home-row__title">{{ $timesheet->user?->name ?? 'Unknown staff' }}</p>
                                <p class="home-row__meta">
                                    <span>{{ number_format((float) $timesheet->entries_sum_worked_hours, 1) }} h</span>
                                    @if ($timesheet->reviewer?->name)
                                        <span>· by {{ $timesheet->reviewer->name }}</span>
                                    @endif
                                </p>
                            </div>
                            <div class="home-row__side">
                                <x-filament::badge :color="$timesheet->status->getColor()">
                                    {{ $timesheet->status->getLabel() }}
                                </x-filament::badge>
                                <span class="home-row__date is-muted">
                                    {{ $timesheet->reviewed_at?->format('d M') ?? '—' }}
                                </span>
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>

<div class="mt-6">
    @livewire(\App\Filament\Widgets\SubmittedTimesheetsWidget::class)
</div>
