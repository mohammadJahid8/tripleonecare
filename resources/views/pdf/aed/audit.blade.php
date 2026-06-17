@php
    use App\Support\ExpiryColor;

    $title = 'AED Audit #' . $audit->id . ' — ' . ($device->serial ?? '');
    $logoPath = public_path('images/triple_one_care_130px.png');
    $logoEmbed = file_exists($logoPath)
        ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
        : null;

    $joulesRaw = trim((string) ($audit->joules_test_result ?? ''));
    $joulesUpper = strtoupper($joulesRaw);
    $joulesPillBg = match (true) {
        $joulesUpper === 'PASS' => '#d1fae5',
        $joulesUpper === 'FAIL' => '#fee2e2',
        $joulesRaw === '' => '#e5e7eb',
        default => '#fef3c7',
    };
    $joulesPillFg = match (true) {
        $joulesUpper === 'PASS' => '#065f46',
        $joulesUpper === 'FAIL' => '#991b1b',
        $joulesRaw === '' => '#374151',
        default => '#92400e',
    };
    $joulesPillLabel = $joulesRaw === '' ? '—' : $joulesUpper;

    $expiryPalette = [
        'danger' => ['bg' => '#fee2e2', 'fg' => '#991b1b'],
        'warning' => ['bg' => '#fef3c7', 'fg' => '#92400e'],
        'success' => ['bg' => '#d1fae5', 'fg' => '#065f46'],
        'gray' => ['bg' => '#e5e7eb', 'fg' => '#374151'],
    ];

    $snapshot = $audit->consumablesAtTimeOfAudit ?? collect();
    $hasNotes = filled($audit->notes ?? null);
    $photos = collect($audit->photos ?? [])
        ->filter(fn ($photo) => is_string($photo) && file_exists(storage_path('app/public/' . $photo)))
        ->values();
    $hasPhotos = $photos->isNotEmpty();

    $auditNumber = str_pad((string) $audit->id, 5, '0', STR_PAD_LEFT);
    $auditDateLabel = $audit->audit_date?->format('d M Y') ?? '—';
    $generatedLabel = now()->format('d M Y H:i');
    $auditorName = $audit->auditor?->name ?? 'Triple One Care';

    $namedPhotos = collect([
        'Evidence of Joules Test' => $audit->joules_photo ?? null,
        'Battery' => $audit->battery_photo ?? null,
        'Pads' => $audit->pads_photo ?? null,
        'AED — Front' => $audit->aed_front_photo ?? null,
        'AED — Back' => $audit->aed_back_photo ?? null,
    ])->filter(fn ($p) => is_string($p) && file_exists(storage_path('app/public/' . $p)));
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <style>
        @page { margin: 110px 0 70px 0; }
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 11px;
            color: #1f2937;
            line-height: 1.45;
        }
        .page { padding: 0 36px; }

        /* Letterhead header (fixed) */
        .lh-header {
            position: fixed;
            top: -110px;
            left: 0;
            right: 0;
            height: 110px;
        }
        .lh-header .yellow-bar { height: 14px; background: #f9c81d; width: 30%; }
        .lh-header .gray-strip { background: #f5f5f7; height: 28px; margin-top: 12px; }
        .lh-header .logo-wrap {
            position: absolute;
            top: 0;
            right: 32px;
            width: 110px;
            text-align: right;
        }
        .lh-header .logo-wrap img { width: 100px; height: auto; }

        /* Letterhead footer (fixed) */
        .lh-footer {
            position: fixed;
            bottom: -70px;
            left: 0;
            right: 0;
            height: 70px;
        }
        .lh-footer .footer-text {
            text-align: center;
            font-size: 10px;
            font-weight: bold;
            color: #2a2769;
            padding: 12px 0 8px 0;
            letter-spacing: 0.3px;
        }
        .lh-footer .yellow-bar { height: 14px; background: #f9c81d; width: 100%; }

        /* Document title block */
        .doc-title {
            margin: 4px 0 18px 0;
            padding-bottom: 10px;
            border-bottom: 2px solid #f9c81d;
        }
        .doc-title table { width: 100%; border-collapse: collapse; }
        .doc-title td { vertical-align: top; padding: 0; }
        .doc-title .eyebrow {
            font-size: 9px;
            letter-spacing: 1.8px;
            color: #f9c81d;
            text-transform: uppercase;
            font-weight: bold;
        }
        .doc-title h1 {
            margin: 4px 0 0 0;
            color: #2a2769;
            font-size: 19px;
            font-weight: bold;
        }
        .doc-title .meta-right { text-align: right; font-size: 10px; color: #6b7280; }
        .doc-title .meta-right .audit-number {
            font-size: 16px;
            font-weight: bold;
            color: #2a2769;
            letter-spacing: 0.5px;
        }
        .doc-title .meta-right .audit-date { margin-top: 2px; }

        /* Section heading */
        h2 {
            font-size: 11px;
            font-weight: bold;
            color: #2A2769;
            margin: 18px 0 8px 0;
            padding: 0 0 4px 0;
            border-bottom: 2px solid #F9C81D;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        /* Card */
        .card {
            border: 1px solid #e5e7eb;
            border-radius: 4px;
            padding: 12px 14px;
            background: #ffffff;
        }

        /* 2-column key/value grid via table */
        table.kv-grid { width: 100%; border-collapse: collapse; }
        table.kv-grid td { padding: 5px 8px; vertical-align: top; width: 50%; }
        table.kv-grid .kv-label {
            font-size: 9px;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 2px;
        }
        table.kv-grid .kv-value {
            font-size: 11px;
            color: #1f2937;
            font-weight: bold;
        }

        /* Pill */
        .pill {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 10px;
            font-size: 10px;
            font-weight: bold;
            letter-spacing: 0.5px;
        }

        /* Consumables table */
        table.consumables {
            width: 100%;
            border-collapse: collapse;
            font-size: 10px;
            margin-top: 4px;
        }
        table.consumables thead th {
            background: #2A2769;
            color: #ffffff;
            text-align: left;
            padding: 8px 10px;
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: bold;
            border: 0;
        }
        table.consumables tbody td {
            padding: 7px 10px;
            border-bottom: 1px solid #e5e7eb;
            vertical-align: middle;
        }
        table.consumables tbody tr:nth-child(even) td { background: #fafafa; }
        .expiry-cell { font-weight: bold; }

        /* Notes */
        .notes-body {
            background: #fafafa;
            border: 1px solid #e5e7eb;
            border-left: 3px solid #F9C81D;
            padding: 10px 12px;
            color: #1f2937;
            font-size: 11px;
            white-space: pre-wrap;
        }

        /* Photos grid (2-up) */
        table.photos { width: 100%; border-collapse: separate; border-spacing: 8px; margin-top: 4px; }
        table.photos td {
            width: 50%;
            border: 1px solid #e5e7eb;
            padding: 6px;
            text-align: center;
            vertical-align: middle;
            background: #ffffff;
        }
        table.photos img { max-width: 100%; max-height: 220px; }

        .empty {
            color: #6b7280;
            font-style: italic;
            padding: 6px 2px;
        }

    </style>
</head>
<body>
    <div class="lh-header">
        <div class="yellow-bar"></div>
        <div class="gray-strip"></div>
        @if ($logoEmbed)
            <div class="logo-wrap">
                <img src="{{ $logoEmbed }}" alt="Triple One Care">
            </div>
        @endif
    </div>

    <div class="lh-footer">
        <div class="footer-text">
            www.tripleonecare.nz &nbsp;|&nbsp; info@tripleonecare.nz &nbsp;|&nbsp; 0800 487 475
        </div>
        <div class="yellow-bar"></div>
    </div>

    <div class="page">
        <div class="doc-title">
            <table>
                <tr>
                    <td>
                        <div class="eyebrow">AED Compliance Report</div>
                        <h1>Audit Certificate</h1>
                    </td>
                    <td class="meta-right">
                        <div class="audit-number">#{{ $auditNumber }}</div>
                        <div class="audit-date">Audited {{ $auditDateLabel }}</div>
                    </td>
                </tr>
            </table>
        </div>
        <h2>Device</h2>
        <div class="card">
            <table class="kv-grid">
                <tr>
                    <td>
                        <div class="kv-label">Manufacturer</div>
                        <div class="kv-value">{{ $device->manufacturer ?? '—' }}</div>
                    </td>
                    <td>
                        <div class="kv-label">Model</div>
                        <div class="kv-value">{{ $device->model ?? '—' }}</div>
                    </td>
                </tr>
                <tr>
                    <td>
                        <div class="kv-label">Serial number</div>
                        <div class="kv-value">{{ $device->serial ?? '—' }}</div>
                    </td>
                    <td>
                        <div class="kv-label">Year manufactured</div>
                        <div class="kv-value">{{ $device->manufactured_year ?? '—' }}</div>
                    </td>
                </tr>
                <tr>
                    <td>
                        <div class="kv-label">Customer location</div>
                        <div class="kv-value">{{ $device->customerLocation?->name ?? '—' }}</div>
                    </td>
                    <td>
                        <div class="kv-label">Region</div>
                        <div class="kv-value">{{ $device->region?->name ?? '—' }}</div>
                    </td>
                </tr>
            </table>
        </div>

        <h2>Audit Summary</h2>
        <div class="card">
            <table class="kv-grid">
                <tr>
                    <td>
                        <div class="kv-label">Audit date</div>
                        <div class="kv-value">{{ $auditDateLabel }}</div>
                    </td>
                    <td>
                        <div class="kv-label">Auditor</div>
                        <div class="kv-value">{{ $auditorName }}</div>
                    </td>
                </tr>
                <tr>
                    <td>
                        <div class="kv-label">Joules test result</div>
                        <div class="kv-value">
                            <span class="pill" style="background: {{ $joulesPillBg }}; color: {{ $joulesPillFg }};">
                                {{ $joulesPillLabel }}
                            </span>
                        </div>
                    </td>
                    <td>
                        <div class="kv-label">Next audit due</div>
                        <div class="kv-value">{{ $audit->next_audit_date?->format('d M Y') ?? '—' }}</div>
                    </td>
                </tr>
            </table>
        </div>

        <h2>Physical Conditions</h2>
        <div class="card">
            <table class="kv-grid">
                <tr>
                    <td><div class="kv-label">Device condition</div><div class="kv-value">{{ $audit->device_condition?->getLabel() ?? '—' }}</div></td>
                    <td><div class="kv-label">Device storage</div><div class="kv-value">{{ $audit->device_storage?->getLabel() ?? '—' }}</div></td>
                </tr>
                <tr>
                    <td><div class="kv-label">Battery lot / serial</div><div class="kv-value">{{ $audit->battery_lot_serial ?? '—' }}</div></td>
                    <td><div class="kv-label">Battery expiry</div><div class="kv-value">{{ $audit->battery_expiry_date?->format('d M Y') ?? '—' }}@if($audit->battery_expired_or_expiring) · {{ $audit->battery_expired_or_expiring->getLabel() }}@endif</div></td>
                </tr>
                <tr>
                    <td><div class="kv-label">Pads lot no</div><div class="kv-value">{{ $audit->pads_lot_no ?? '—' }}</div></td>
                    <td><div class="kv-label">Pads expiry</div><div class="kv-value">{{ $audit->pads_expiry_date?->format('d M Y') ?? '—' }}@if($audit->pads_expired_or_expiring) · {{ $audit->pads_expired_or_expiring->getLabel() }}@endif</div></td>
                </tr>
                @if ($audit->additional_pads === \App\Enums\YesNo::Yes)
                <tr>
                    <td><div class="kv-label">Additional pads lot no</div><div class="kv-value">{{ $audit->additional_pads_lot_no ?? '—' }}</div></td>
                    <td><div class="kv-label">Additional pads expiry</div><div class="kv-value">{{ $audit->additional_pads_expiry_date?->format('d M Y') ?? '—' }}</div></td>
                </tr>
                @endif
                <tr>
                    <td><div class="kv-label">Monthly checks</div><div class="kv-value">{{ $audit->monthly_checks?->getLabel() ?? '—' }}</div></td>
                    <td><div class="kv-label">Signage</div><div class="kv-value">{{ $audit->signage?->getLabel() ?? '—' }}</div></td>
                </tr>
            </table>
        </div>

        <h2>Test Completion</h2>
        <div class="card">
            <table class="kv-grid">
                <tr>
                    <td><div class="kv-label">Overall test result</div><div class="kv-value">{{ $audit->overall_test_result?->getLabel() ?? '—' }}</div></td>
                    <td><div class="kv-label">Status indicator</div><div class="kv-value">{{ $audit->status_indicator?->getLabel() ?? '—' }}</div></td>
                </tr>
                <tr>
                    <td><div class="kv-label">Audible alerts</div><div class="kv-value">{{ $audit->audible_alerts?->getLabel() ?? '—' }}</div></td>
                    <td><div class="kv-label">Recorded joules</div><div class="kv-value">{{ $audit->recorded_joules ?? '—' }}</div></td>
                </tr>
                <tr>
                    <td><div class="kv-label">AED kit complete</div><div class="kv-value">{{ $audit->aed_kit_complete?->getLabel() ?? '—' }}</div></td>
                    <td><div class="kv-label">Consumables replaced</div><div class="kv-value">{{ $audit->consumables_replaced?->getLabel() ?? '—' }}</div></td>
                </tr>
                <tr>
                    <td><div class="kv-label">Next test due label</div><div class="kv-value">{{ $audit->next_test_due_label?->getLabel() ?? '—' }}</div></td>
                    <td><div class="kv-label">Testing location</div><div class="kv-value">{{ $audit->testing_location ?? '—' }}</div></td>
                </tr>
            </table>
        </div>

        @if ($namedPhotos->isNotEmpty())
        <h2>Test Photos</h2>
        <table class="photos">
            @foreach ($namedPhotos->chunk(2) as $row)
                <tr>
                    @foreach ($row as $label => $photo)
                        <td>
                            <div style="font-size:9px;color:#6b7280;text-transform:uppercase;margin-bottom:4px;">{{ $label }}</div>
                            <img src="{{ storage_path('app/public/' . $photo) }}" alt="{{ $label }}">
                        </td>
                    @endforeach
                    @if ($row->count() < 2)
                        <td style="border: 0; background: transparent;"></td>
                    @endif
                </tr>
            @endforeach
        </table>
        @endif

        <h2>Consumables at Time of Audit</h2>
        @if ($snapshot->isEmpty())
            <div class="card empty">No consumables snapshot recorded.</div>
        @else
            <table class="consumables">
                <thead>
                    <tr>
                        <th style="width: 22%;">Kind</th>
                        <th style="width: 28%;">Serial</th>
                        <th style="width: 28%;">Expiry</th>
                        <th style="width: 22%;">Tidy sale #</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($snapshot as $consumable)
                        @php
                            $expiry = $consumable->expiry_date ?? null;
                            $colorKey = ExpiryColor::forDate($expiry);
                            $palette = $expiryPalette[$colorKey] ?? $expiryPalette['gray'];
                            $expiryDateLabel = $expiry?->format('d M Y') ?? '—';
                            $expiryStateLabel = ExpiryColor::forDateLabel($expiry);
                        @endphp
                        <tr>
                            <td>{{ ucfirst((string) $consumable->kind) }}</td>
                            <td>{{ $consumable->serial ?? '—' }}</td>
                            <td class="expiry-cell" style="background: {{ $palette['bg'] }}; color: {{ $palette['fg'] }};">
                                {{ $expiryDateLabel }}
                                @if ($expiry !== null)
                                    <span style="font-weight: normal; opacity: 0.85;">· {{ $expiryStateLabel }}</span>
                                @endif
                            </td>
                            <td>{{ $consumable->tidy_sale_number ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        @if ($hasNotes)
            <h2>Auditor Notes</h2>
            <div class="notes-body">{{ $audit->notes }}</div>
        @endif

        @if ($hasPhotos)
            <h2>Photos</h2>
            <table class="photos">
                @foreach ($photos->chunk(2) as $row)
                    <tr>
                        @foreach ($row as $photo)
                            <td>
                                <img src="{{ storage_path('app/public/' . $photo) }}" alt="Audit photo">
                            </td>
                        @endforeach
                        @if ($row->count() < 2)
                            <td style="border: 0; background: transparent;"></td>
                        @endif
                    </tr>
                @endforeach
            </table>
        @endif
    </div>
</body>
</html>
