@extends('pdf._layout', ['title' => 'FAK Audit #' . $audit->id])

@section('content')
    @php $loc = $instance?->customerLocation; @endphp
    <h2>Customer</h2>
    <table class="kv">
        <tr><td>Company</td><td>{{ $loc?->contact?->name ?? $loc?->name ?? '—' }}</td></tr>
        <tr><td>Address</td><td>{{ collect([$loc?->address_line, $loc?->city, $loc?->postcode])->filter()->implode(', ') ?: '—' }}</td></tr>
        <tr><td>Contact name</td><td>{{ $loc?->contact_person ?? '—' }}</td></tr>
        <tr><td>Contact number</td><td>{{ $loc?->contact_phone ?? '—' }}</td></tr>
        <tr><td>Contact email</td><td>{{ $loc?->contact_email ?? '—' }}</td></tr>
    </table>

    <h2>Kit instance</h2>
    <table class="kv">
        <tr><td>Kit type</td><td>{{ $instance?->kitType?->name ?? '—' }}</td></tr>
        <tr><td>Kit code</td><td>{{ $instance?->kitType?->code ?? '—' }}</td></tr>
        <tr><td>Kit name / location</td><td>{{ trim(($instance?->name ?? '').' '.($loc?->name ? '· '.$loc->name : '')) ?: '—' }}</td></tr>
        <tr><td>Region</td><td>{{ $instance?->region?->name ?? '—' }}</td></tr>
        <tr><td>Serial</td><td>{{ $instance?->serial ?? '—' }}</td></tr>
    </table>

    <h2>Audit</h2>
    <table class="kv">
        <tr><td>Audit date</td><td>{{ $audit->audit_date?->format('d M Y') ?? '—' }}</td></tr>
        <tr><td>Auditor</td><td>{{ $audit->auditor?->name ?? '—' }}</td></tr>
        <tr><td>Audit frequency</td><td>{{ $audit->audit_frequency_months ? $audit->audit_frequency_months.' months' : '—' }}</td></tr>
        <tr><td>Time start / finish</td><td>{{ ($audit->time_start ?? '—').' – '.($audit->time_finish ?? '—') }}</td></tr>
        <tr><td>Next audit date</td><td>{{ $audit->next_audit_date?->format('d M Y') ?? '—' }}</td></tr>
    </table>

    <h2>Items</h2>
    @php $items = $audit->items ?? collect(); @endphp
    @if ($items->isEmpty())
        <p>No items recorded for this audit.</p>
    @else
        <table class="list">
            <thead>
                <tr>
                    <th>Item</th>
                    <th class="center">Required</th>
                    <th class="center">Order</th>
                    <th class="center">Warehouse</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($items as $item)
                    @php
                        $action = (string) $item->action;
                        $badge = match ($action) {
                            'requires_warehouse_replacement' => 'danger',
                            'replaced_on_site' => 'warning',
                            'ok' => 'success',
                            default => 'gray',
                        };
                        $label = match ($action) {
                            'requires_warehouse_replacement' => 'Warehouse to Stock',
                            'replaced_on_site' => 'Replaced on site',
                            'ok' => 'OK',
                            default => $action,
                        };
                    @endphp
                    <tr>
                        <td>{{ $item->item_name }}</td>
                        <td class="center">{{ $item->required_qty }}</td>
                        <td class="center">{{ $item->qty_found }}</td>
                        <td class="center">{{ $item->warehouse_qty }}</td>
                        <td><span class="badge badge-{{ $badge }}">{{ $label }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if (! empty($audit->notes))
        <h2>Notes</h2>
        <p>{{ $audit->notes }}</p>
    @endif

    @if (! empty($audit->photos))
        <h2>Photos</h2>
        <div class="photos">
            @foreach ($audit->photos as $photo)
                @php $path = storage_path('app/public/' . $photo); @endphp
                @if (file_exists($path))
                    <img src="{{ $path }}" alt="Photo">
                @endif
            @endforeach
        </div>
    @endif
@endsection
