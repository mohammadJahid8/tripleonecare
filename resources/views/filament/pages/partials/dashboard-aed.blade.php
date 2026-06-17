{{-- AED tab --}}
<div class="home-tiles">
    @foreach ($this->getAedTiles() as $tile)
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
    $needingAudit = $this->getAedDevicesNeedingAudit();
    $upcoming = $this->getAedUpcomingAudits();
    $recent = $this->getAedRecentAudits();
@endphp

<div class="home-panels">
    <section class="home-panel">
        <header class="home-panel__head">
            <div>
                <p class="home-panel__eyebrow">Action needed</p>
                <h2 class="home-panel__title">Devices needing audit</h2>
            </div>
            <a href="{{ $this->getAedDevicesNeedingAuditUrl() }}" class="home-panel__count" wire:navigate>{{ $needingAudit->count() }}</a>
        </header>

        @if ($needingAudit->isEmpty())
            <div class="home-panel__empty"><p>No devices are overdue for audit.</p></div>
        @else
            <ul class="home-panel__list">
                @foreach ($needingAudit as $device)
                    <li>
                        <a href="{{ $this->getAedDeviceUrl($device) }}" class="home-row" wire:navigate>
                            <div class="home-row__main">
                                <p class="home-row__title">
                                    {{ trim(($device->manufacturer ?? '').' '.($device->model ?? '')) ?: ($device->serial ?? '—') }}
                                </p>
                                <p class="home-row__meta">
                                    @if ($device->serial)
                                        <span>SN {{ $device->serial }}</span>
                                    @endif
                                    @if ($device->customerLocation?->name)
                                        <span>· {{ $device->customerLocation->name }}</span>
                                    @endif
                                </p>
                            </div>
                            <div class="home-row__side">
                                <span class="home-row__date is-overdue">due</span>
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
                <p class="home-panel__eyebrow">Next 90 days</p>
                <h2 class="home-panel__title">Upcoming AED audits</h2>
            </div>
            <span class="home-panel__count">{{ $upcoming->count() }}</span>
        </header>

        @if ($upcoming->isEmpty())
            <div class="home-panel__empty"><p>No AED audits due in the next 90 days.</p></div>
        @else
            <ul class="home-panel__list">
                @foreach ($upcoming as $audit)
                    <li>
                        <a href="{{ $this->getAedAuditUrl($audit) }}" class="home-row" wire:navigate>
                            <div class="home-row__main">
                                <p class="home-row__title">
                                    {{ trim(($audit->device?->manufacturer ?? '').' '.($audit->device?->model ?? '')) ?: ($audit->device?->serial ?? '—') }}
                                </p>
                                <p class="home-row__meta">
                                    @if ($audit->device?->serial)
                                        <span>SN {{ $audit->device->serial }}</span>
                                    @endif
                                    @if ($audit->device?->customerLocation?->name)
                                        <span>· {{ $audit->device->customerLocation->name }}</span>
                                    @endif
                                </p>
                            </div>
                            <div class="home-row__side">
                                @php
                                    $daysLeft = $audit->next_audit_date ? now()->startOfDay()->diffInDays($audit->next_audit_date, false) : null;
                                    $dateClass = match (true) {
                                        $daysLeft === null => 'is-muted',
                                        $daysLeft < 0 => 'is-overdue',
                                        $daysLeft <= 14 => '',
                                        default => 'is-muted',
                                    };
                                @endphp
                                <span class="home-row__date {{ $dateClass }}">
                                    {{ $audit->next_audit_date?->format('d M') ?? '—' }}
                                </span>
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
                <p class="home-panel__eyebrow">History</p>
                <h2 class="home-panel__title">Recent AED audits</h2>
            </div>
            <span class="home-panel__count">{{ $recent->count() }}</span>
        </header>

        @if ($recent->isEmpty())
            <div class="home-panel__empty"><p>No audits logged yet.</p></div>
        @else
            <ul class="home-panel__list">
                @foreach ($recent as $audit)
                    <li>
                        <a href="{{ $this->getAedAuditUrl($audit) }}" class="home-row" wire:navigate>
                            <div class="home-row__main">
                                <p class="home-row__title">
                                    {{ trim(($audit->device?->manufacturer ?? '').' '.($audit->device?->model ?? '')) ?: ($audit->device?->serial ?? '—') }}
                                </p>
                                <p class="home-row__meta">
                                    @if ($audit->device?->serial)
                                        <span>SN {{ $audit->device->serial }}</span>
                                    @endif
                                    @if ($audit->auditor?->name)
                                        <span>· {{ $audit->auditor->name }}</span>
                                    @endif
                                </p>
                            </div>
                            <div class="home-row__side">
                                <span class="home-row__date is-muted">
                                    {{ $audit->audit_date?->format('d M Y') ?? '—' }}
                                </span>
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
